<?php
/**
 * CU27 · Plantilla imprimible / PDF de certificado de finalización (A4 apaisado)
 * Renderizada sin layout principal para control exacto de impresión.
 * @var array $cert @var string $urlVerificar @var string $qrSvg @var string $volverUrl
 */
$anulado = $cert['estado'] === 'ANULADO';
$nombreTaller = config('NOMBRE_TALLER', 'Taller de Cerámica Mitsü');
$ciudad = config('CIUDAD', 'Santa Cruz de la Sierra, Bolivia');
$nivelTxt = NIVELES[$cert['taller_nivel']] ?? $cert['taller_nivel'];
$maestrasTxt = $cert['maestras'] !== '' ? $cert['maestras'] : 'Equipo docente · Taller Mitsü';
$clasesTxt = (int) $cert['clases_asistidas'] === 1 ? '1 clase presencial' : (int) $cert['clases_asistidas'] . ' clases presenciales';
$horasTxt = cantidad($cert['horas_totales']) . ' horas';
$periodo = '';
if (!empty($cert['fecha_inicio']) && !empty($cert['fecha_fin'])) {
    $periodo = $cert['fecha_inicio'] === $cert['fecha_fin']
        ? ' realizada el ' . fecha($cert['fecha_inicio'])
        : ' desarrolladas del ' . fecha($cert['fecha_inicio']) . ' al ' . fecha($cert['fecha_fin']);
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificado <?= e($cert['codigo']) ?> · <?= e($cert['alumno']) ?> · Mitsü</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --crema: #f7f3ee;
            --papel: #fffdfa;
            --papel-suave: #f9f3eb;
            --borde: #dfd1c2;
            --arcilla: #a8552f;
            --arcilla-osc: #7b3b1e;
            --salvia: #5f7f62;
            --tinta: #2b211c;
            --suave: #6c5b4f;
            --peligro: #c0392b;
            --serif: 'Fraunces', Georgia, 'Times New Roman', serif;
            --sans: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            --mono: 'JetBrains Mono', ui-monospace, monospace;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #e9dfd3;
            color: var(--tinta);
            font-family: var(--sans);
            -webkit-font-smoothing: antialiased;
        }

        /* Barra superior solo visible en pantalla */
        .barra-acciones {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            padding: 12px 24px;
            background: rgba(255, 253, 250, 0.94);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--borde);
        }
        .barra-acciones .grupo { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            height: 40px; padding: 0 16px; border-radius: 10px;
            border: 1px solid transparent; background: none; cursor: pointer;
            font: 600 14px/1 var(--sans); text-decoration: none; color: var(--tinta);
            transition: background .15s, border-color .15s, transform .12s;
        }
        .btn:active { transform: scale(.98); }
        .btn-primary {
            background: linear-gradient(135deg, #d48a5e 0%, #a8552f 55%, #6b4f3a 100%);
            color: #fff;
            box-shadow: 0 6px 16px -6px rgba(168, 85, 47, .55);
        }
        .btn-outline { border-color: #cfc0b1; background: var(--papel); }
        .btn-outline:hover { border-color: var(--arcilla); color: var(--arcilla); }
        .pill {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 11px; border-radius: 999px; font-size: 12.5px; font-weight: 700;
        }
        .pill-ok { background: rgba(63, 125, 78, .12); color: #3f7d4e; }
        .pill-danger { background: rgba(192, 57, 43, .12); color: var(--peligro); }

        .lienzo {
            padding: 28px 20px 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
        }

        /* Hoja A4 apaisada: 297mm x 210mm */
        .hoja {
            position: relative;
            width: 297mm;
            height: 210mm;
            background: radial-gradient(circle at 12% 14%, rgba(212, 138, 94, .11), transparent 44%),
                        radial-gradient(circle at 88% 86%, rgba(95, 127, 98, .10), transparent 42%),
                        var(--papel);
            box-shadow: 0 24px 60px -18px rgba(43, 33, 28, .28);
            overflow: hidden;
            padding: 11mm;
            display: flex;
        }

        /* Marco doble artesanal */
        .marco-ext {
            flex: 1;
            border: 2px solid var(--arcilla);
            padding: 3.5mm;
            display: flex;
            position: relative;
        }
        .marco-int {
            flex: 1;
            border: 1px solid var(--borde);
            background: rgba(255, 253, 250, .78);
            padding: 11mm 16mm 10mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }
        .esquina {
            position: absolute;
            width: 18px;
            height: 18px;
            border: 2.5px solid var(--arcilla-osc);
            pointer-events: none;
        }
        .esquina.tl { top: -1px; left: -1px; border-right: 0; border-bottom: 0; }
        .esquina.tr { top: -1px; right: -1px; border-left: 0; border-bottom: 0; }
        .esquina.bl { bottom: -1px; left: -1px; border-right: 0; border-top: 0; }
        .esquina.br { bottom: -1px; right: -1px; border-left: 0; border-top: 0; }

        /* Marca de agua ANULADO */
        .marca-anulado {
            position: absolute;
            inset: 0;
            display: grid;
            place-items: center;
            pointer-events: none;
            z-index: 5;
        }
        .marca-anulado span {
            font-family: var(--sans);
            font-size: 92pt;
            font-weight: 800;
            letter-spacing: 0.16em;
            color: rgba(192, 57, 43, 0.14);
            border: 10px solid rgba(192, 57, 43, 0.18);
            padding: 10px 36px;
            border-radius: 16px;
            transform: rotate(-22deg);
            user-select: none;
        }

        /* Encabezado */
        .cert-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            border-bottom: 1px solid var(--borde);
            padding-bottom: 6mm;
        }
        .marca-mitsu {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .sello-logo {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #d48a5e 0%, #a8552f 55%, #6b4f3a 100%);
            color: #fff;
        }
        .marca-mitsu strong {
            display: block;
            font-family: var(--serif);
            font-size: 18pt;
            line-height: 1.1;
            color: var(--tinta);
        }
        .marca-mitsu small {
            display: block;
            font-size: 9.5pt;
            color: var(--suave);
            margin-top: 2px;
        }
        .meta-codigo {
            text-align: right;
        }
        .meta-codigo .etiqueta {
            display: block;
            font-size: 8pt;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--suave);
        }
        .meta-codigo .num {
            display: inline-block;
            margin-top: 3px;
            padding: 3px 10px;
            border-radius: 7px;
            background: var(--papel-suave);
            border: 1px solid var(--borde);
            font-family: var(--mono);
            font-size: 12pt;
            font-weight: 700;
            color: var(--arcilla-osc);
        }
        .meta-codigo .fecha-em {
            display: block;
            margin-top: 4px;
            font-size: 8.5pt;
            color: var(--suave);
        }

        /* Cuerpo central */
        .cert-cuerpo {
            text-align: center;
            padding: 4mm 8mm;
            position: relative;
            z-index: 2;
        }
        .cert-kicker {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 10pt;
            font-weight: 700;
            letter-spacing: .22em;
            text-transform: uppercase;
            color: var(--arcilla);
            margin-bottom: 4mm;
        }
        .cert-kicker::before,
        .cert-kicker::after {
            content: '';
            width: 28px;
            height: 1px;
            background: var(--arcilla);
            opacity: .6;
        }
        .cert-otorga {
            margin: 0;
            font-size: 11.5pt;
            color: var(--suave);
            letter-spacing: .02em;
        }
        .cert-nombre {
            margin: 3mm 0 2mm;
            font-family: var(--serif);
            font-size: 32pt;
            font-weight: 600;
            line-height: 1.12;
            color: var(--tinta);
        }
        .cert-ci {
            margin: 0 0 5mm;
            font-size: 10pt;
            color: var(--suave);
            font-family: var(--mono);
        }
        .cert-texto {
            max-width: 215mm;
            margin: 0 auto;
            font-size: 12pt;
            line-height: 1.6;
            color: #3c3028;
        }
        .cert-taller {
            font-family: var(--serif);
            font-weight: 600;
            font-size: 14pt;
            color: var(--arcilla-osc);
        }
        .cert-chips {
            display: inline-flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 5mm;
        }
        .cert-chip {
            padding: 4px 12px;
            border-radius: 999px;
            background: var(--papel-suave);
            border: 1px solid var(--borde);
            font-size: 9.5pt;
            font-weight: 600;
            color: var(--tinta);
        }
        .cert-chip b { color: var(--arcilla-osc); }
        .aviso-anulado {
            margin: 4mm auto 0;
            max-width: 190mm;
            padding: 6px 14px;
            border-radius: 8px;
            background: rgba(192, 57, 43, .08);
            border: 1px solid rgba(192, 57, 43, .3);
            color: var(--peligro);
            font-size: 9.5pt;
            font-weight: 600;
        }

        /* Pie: firmas y QR */
        .cert-pie {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            align-items: end;
            gap: 12mm;
            padding-top: 5mm;
            border-top: 1px solid var(--borde);
            position: relative;
            z-index: 2;
        }
        .firma {
            text-align: center;
            padding: 0 6mm;
        }
        .firma-trazo {
            height: 13mm;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding-bottom: 2px;
        }
        .firma-linea {
            border-top: 1px solid #8b7766;
            padding-top: 5px;
        }
        .firma strong {
            display: block;
            font-family: var(--serif);
            font-size: 11.5pt;
            color: var(--tinta);
        }
        .firma small {
            display: block;
            font-size: 8.5pt;
            color: var(--suave);
            margin-top: 2px;
        }

        .qr-bloque {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 10px 6px 6px;
            border-radius: 10px;
            background: var(--papel);
            border: 1px solid var(--borde);
        }
        .qr-svg {
            line-height: 0;
            border-radius: 6px;
            overflow: hidden;
            border: 1px solid #ece2d7;
            background: #fffdfa;
            flex: none;
        }
        .qr-info {
            max-width: 44mm;
            text-align: left;
            font-size: 7.8pt;
            line-height: 1.38;
            color: var(--suave);
        }
        .qr-info strong {
            display: block;
            color: var(--tinta);
            font-size: 8.5pt;
            margin-bottom: 2px;
        }
        .qr-info .mono {
            font-family: var(--mono);
            font-size: 8pt;
            color: var(--arcilla-osc);
            font-weight: 700;
        }

        /* Responsive en pantallas pequeñas */
        @media screen and (max-width: 1180px) {
            .lienzo { overflow-x: auto; align-items: flex-start; }
        }

        /* Impresión A4 apaisada limpia */
        @page {
            size: A4 landscape;
            margin: 0;
        }
        @media print {
            html, body {
                width: 297mm;
                height: 210mm;
                background: #fff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print { display: none !important; }
            .lienzo { padding: 0 !important; display: block !important; }
            .hoja {
                width: 297mm;
                height: 210mm;
                box-shadow: none !important;
                page-break-after: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="barra-acciones no-print">
        <div class="grupo">
            <a href="<?= e($volverUrl) ?>" class="btn btn-outline"><?= icono('izquierda', 16) ?> Volver</a>
            <span class="pill <?= $anulado ? 'pill-danger' : 'pill-ok' ?>">
                <?= $anulado ? 'ANULADO' : 'VIGENTE' ?> · <?= e($cert['codigo']) ?>
            </span>
        </div>
        <div class="grupo">
            <a href="<?= e($urlVerificar) ?>" class="btn btn-outline" target="_blank" rel="noopener"><?= icono('escudo', 16) ?> Verificación pública</a>
            <button type="button" class="btn btn-primary" onclick="window.print()"><?= icono('imprimir', 16) ?> Imprimir / Descargar PDF</button>
        </div>
    </div>

    <div class="lienzo">
        <article class="hoja" aria-label="Certificado de finalización de taller">
            <?php if ($anulado): ?>
                <div class="marca-anulado" aria-hidden="true"><span>ANULADO</span></div>
            <?php endif; ?>

            <div class="marco-ext">
                <div class="marco-int">
                    <span class="esquina tl" aria-hidden="true"></span>
                    <span class="esquina tr" aria-hidden="true"></span>
                    <span class="esquina bl" aria-hidden="true"></span>
                    <span class="esquina br" aria-hidden="true"></span>

                    <header class="cert-top">
                        <div class="marca-mitsu">
                            <span class="sello-logo"><?= icono('vasija', 24) ?></span>
                            <div>
                                <strong><?= e($nombreTaller) ?></strong>
                                <small><?= e($ciudad) ?></small>
                            </div>
                        </div>
                        <div class="meta-codigo">
                            <span class="etiqueta">Código de registro</span>
                            <span class="num"><?= e($cert['codigo']) ?></span>
                            <span class="fecha-em">Emitido el <?= e(fecha($cert['emitido_en'])) ?></span>
                        </div>
                    </header>

                    <section class="cert-cuerpo">
                        <div class="cert-kicker">Certificado de finalización</div>
                        <p class="cert-otorga">Se confiere el presente certificado a:</p>
                        <h1 class="cert-nombre"><?= e($cert['alumno']) ?></h1>
                        <?php if (!empty($cert['alumno_ci'])): ?>
                            <p class="cert-ci">C.I. <?= e($cert['alumno_ci']) ?></p>
                        <?php endif; ?>

                        <p class="cert-texto">
                            Por haber completado satisfactoriamente el taller de
                            <span class="cert-taller">«<?= e($cert['taller']) ?>»</span>
                            (Nivel <?= e(mb_strtolower($nivelTxt)) ?>), acreditando
                            <strong><?= e($clasesTxt) ?></strong> con una carga horaria total de
                            <strong><?= e($horasTxt) ?></strong> de práctica cerámica<?= e($periodo) ?>.
                        </p>

                        <div class="cert-chips">
                            <span class="cert-chip"><b><?= (int) $cert['clases_asistidas'] ?></b> clases asistidas</span>
                            <span class="cert-chip"><b><?= e($horasTxt) ?></b> académicas</span>
                            <span class="cert-chip">Nivel <b><?= e($nivelTxt) ?></b></span>
                        </div>

                        <?php if ($anulado): ?>
                            <div class="aviso-anulado">
                                CERTIFICADO ANULADO el <?= e(fecha_hora($cert['anulado_en'])) ?> · Motivo: <?= e($cert['motivo_anulacion']) ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <footer class="cert-pie">
                        <div class="firma">
                            <div class="firma-trazo" aria-hidden="true">
                                <svg width="130" height="36" viewBox="0 0 130 36" fill="none" stroke="#6c5b4f" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 27 C22 10, 32 8, 36 22 C39 30, 48 16, 56 19 C64 22, 70 11, 79 18 C88 25, 102 14, 118 20"/>
                                </svg>
                            </div>
                            <div class="firma-linea">
                                <strong>Alessandra Civardi Soria</strong>
                                <small>Directora · <?= e($nombreTaller) ?></small>
                            </div>
                        </div>

                        <div class="firma">
                            <div class="firma-trazo" aria-hidden="true">
                                <svg width="130" height="36" viewBox="0 0 130 36" fill="none" stroke="#6c5b4f" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 24 C26 12, 34 26, 46 18 C56 11, 64 25, 76 17 C88 10, 98 24, 114 19"/>
                                </svg>
                            </div>
                            <div class="firma-linea">
                                <strong><?= e($maestrasTxt) ?></strong>
                                <small><?= count($cert['maestras_lista'] ?? []) > 1 ? 'Maestras del taller' : 'Maestra del taller' ?></small>
                            </div>
                        </div>

                        <div class="qr-bloque">
                            <div class="qr-svg"><?= $qrSvg ?></div>
                            <div class="qr-info">
                                <strong>Verificación oficial</strong>
                                Escanea el QR para validar la autenticidad en línea.<br>
                                <span class="mono"><?= e($cert['codigo']) ?></span>
                            </div>
                        </div>
                    </footer>
                </div>
            </div>
        </article>
    </div>
</body>
</html>
