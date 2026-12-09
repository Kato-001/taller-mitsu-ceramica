<?php
/**
 * CU27 · Emitir y verificar certificado de finalización de taller.
 */

declare(strict_types=1);

final class CertificadoController extends Controlador
{
    /** Panel administrativo de certificados (requiere certificados.gestionar). */
    public function index(): void
    {
        Auth::requerir('certificados.gestionar');

        $f = [
            'q'      => entrada('q'),
            'taller' => entrada_int('taller'),
            'estado' => entrada('estado'),
        ];
        if (!in_array($f['estado'], ['', 'VIGENTE', 'ELEGIBLE', 'EN_PROGRESO', 'ANULADO'], true)) {
            $f['estado'] = '';
        }

        $todos = Certificado::elegibles(null);
        $anuladosTodos = Certificado::anulados();

        $resumen = [
            'vigentes'    => 0,
            'elegibles'   => 0,
            'en_progreso' => 0,
            'anulados'    => count($anuladosTodos),
        ];
        foreach ($todos as $row) {
            if (!empty($row['certificado_id'])) {
                $resumen['vigentes']++;
            } elseif (!empty($row['elegible'])) {
                $resumen['elegibles']++;
            } else {
                $resumen['en_progreso']++;
            }
        }

        $filtros = ['q' => $f['q'], 'taller_id' => $f['taller'], 'estado' => $f['estado']];
        $registros = $f['estado'] === 'ANULADO' ? [] : Certificado::elegibles(null, $filtros);
        $anulados = ($f['estado'] === '' || $f['estado'] === 'ANULADO')
            ? Certificado::anulados(['q' => $f['q'], 'taller_id' => $f['taller']])
            : [];

        $this->vista('P2_Clases/certificados', [
            'registros' => $registros,
            'anulados'  => $anulados,
            'resumen'   => $resumen,
            'talleres'  => Taller::todos(),
            'minimo'    => max(1, (int) config('MIN_CLASES_CERTIFICADO', '4')),
            'f'         => $f,
        ]);
    }

    /** Portal del alumno: progreso hacia certificados y descarga PDF. */
    public function portal(): void
    {
        $u = Auth::requerir('portal.alumno');
        $alumnoId = (int) ($u['alumno_id'] ?? 0);
        $alumno = $alumnoId > 0 ? Alumno::buscar($alumnoId) : null;
        if (!$alumno) {
            $this->noEncontrado();
        }

        $this->vista('P2_Clases/portal_certificados', [
            'alumno'   => $alumno,
            'talleres' => Certificado::elegibles($alumnoId),
            'minimo'   => max(1, (int) config('MIN_CLASES_CERTIFICADO', '4')),
        ]);
    }

    /**
     * Emite un certificado (POST con CSRF).
     * Si el usuario es ALUMNO usa obligatoriamente su propio alumno_id (previene IDOR).
     * Si es personal exige el permiso certificados.gestionar.
     */
    public function emitir(): void
    {
        $u = Auth::requerir();
        $esAlumno = ($u['rol'] === 'ALUMNO') || (!Auth::puede('certificados.gestionar') && Auth::puede('portal.alumno'));

        if ($esAlumno) {
            $alumnoId = (int) ($u['alumno_id'] ?? 0);
            if ($alumnoId < 1) {
                http_response_code(403);
                View::render('errors/403');
                exit;
            }
        } else {
            Auth::requerir('certificados.gestionar');
            $alumnoId = $this->id('alumno_id');
        }

        $tallerId = $this->id('taller_id');
        $certId = 0;

        if ($this->intentar(function () use ($alumnoId, $tallerId, $u, &$certId) {
            $certId = Certificado::emitir($alumnoId, $tallerId, (int) $u['id']);
        })) {
            $cert = Certificado::obtenerDetalle($certId);
            $detalle = $cert
                ? "{$cert['codigo']} · {$cert['alumno']} · {$cert['taller']} ({$cert['clases_asistidas']} clases, {$cert['horas_totales']} h)"
                : "Certificado #$certId";
            Bitacora::registrar('EMITIR_CERTIFICADO', 'CLASES', 'certificado', $certId, $detalle);
            flash('ok', $cert
                ? "Certificado {$cert['codigo']} generado para {$cert['alumno']} ({$cert['taller']})."
                : 'Certificado emitido correctamente.');
        }

        redirect($esAlumno ? '/portal/certificados' : '/certificados');
    }

    /** Vista imprimible / PDF del certificado (requiere sesión; el alumno solo ve los suyos). */
    public function ver(): void
    {
        $u = Auth::requerir();
        $id = entrada_int('id');
        $codigo = entrada('codigo');

        if (($id === null || $id < 1) && $codigo === '') {
            $this->noEncontrado();
        }

        $cert = Certificado::obtenerDetalle($id, $codigo !== '' ? $codigo : null) ?? $this->noEncontrado();
        $esAlumno = ($u['rol'] === 'ALUMNO');

        if ($esAlumno || !Auth::puede('certificados.gestionar')) {
            if ((int) $cert['alumno_id'] !== (int) ($u['alumno_id'] ?? 0)) {
                http_response_code(403);
                View::render('errors/403');
                exit;
            }
        }

        $urlVerificar = self::urlVerificacion((string) $cert['codigo']);

        $this->vista('P2_Clases/certificado_imprimir', [
            'cert'         => $cert,
            'urlVerificar' => $urlVerificar,
            'qrSvg'        => QrCode::svg($urlVerificar, 114),
            'volverUrl'    => ($esAlumno || !Auth::puede('certificados.gestionar')) ? '/portal/certificados' : '/certificados',
        ], '');
    }

    /** Verificación pública SIN sesión por parámetro ?codigo=CT-000001. */
    public function verificar(): void
    {
        $codigo = mb_strtoupper(entrada('codigo'));
        $buscado = $codigo !== '';
        $cert = $buscado ? Certificado::obtenerDetalle(null, $codigo) : null;

        $this->vista('P2_Clases/verificar_certificado', [
            'codigo'  => $codigo,
            'buscado' => $buscado,
            'cert'    => $cert,
        ], 'tienda');
    }

    /** Anula un certificado con motivo obligatorio (CSRF + permiso certificados.gestionar). */
    public function anular(): void
    {
        $u = Auth::requerir('certificados.gestionar');
        $id = $this->id();
        $cert = Certificado::obtenerDetalle($id) ?? $this->noEncontrado();
        $motivo = entrada('motivo');

        if (mb_strlen($motivo) < 5 || mb_strlen($motivo) > 255) {
            flash('error', 'Escriba el motivo de la anulación (5 a 255 caracteres).');
            redirect('/certificados');
        }

        if ($this->intentar(fn() => Certificado::anular($id, (int) $u['id'], $motivo))) {
            Bitacora::registrar(
                'ANULAR_CERTIFICADO',
                'CLASES',
                'certificado',
                $id,
                "{$cert['codigo']} · {$cert['alumno']} · {$cert['taller']}: $motivo"
            );
            flash('ok', "Certificado {$cert['codigo']} anulado.");
        }

        redirect('/certificados');
    }

    /** Construye la URL absoluta de verificación pública para el código QR. */
    private static function urlVerificacion(string $codigo): string
    {
        $proto = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            ? 'https'
            : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $proto . '://' . $host . url('/certificado/verificar', ['codigo' => $codigo]);
    }
}
