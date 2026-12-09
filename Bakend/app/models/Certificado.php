<?php
/**
 * CERTIFICADO · Certificados de finalización de taller (CU27).
 * Todas las consultas usan PDO parametrizado sobre el esquema mitsu.
 */

declare(strict_types=1);

final class Certificado
{
    /**
     * Lista talleres con asistencias por alumno, horas estimadas, mínimo requerido
     * y si ya cuenta con un certificado VIGENTE.
     *
     * @param int|null $alumnoId Filtra a un alumno específico (portal del alumno) o null para todos.
     * @param array    $filtros  Filtros opcionales para el panel: q, taller_id, estado.
     */
    public static function elegibles(?int $alumnoId = null, array $filtros = []): array
    {
        $p = ['a' => $alumnoId];
        $where = [];

        if (!empty($filtros['q'])) {
            $where[] = "(normalizar(u.nombre || ' ' || u.apellido) like '%' || normalizar(:q) || '%'
                         or normalizar(t.nombre) like '%' || normalizar(:q) || '%'
                         or coalesce(a.ci, '') like :q || '%'
                         or coalesce(cv.codigo, '') ilike '%' || :q || '%')";
            $p['q'] = $filtros['q'];
        }
        if (!empty($filtros['taller_id'])) {
            $where[] = 'p.taller_id = :taller_id';
            $p['taller_id'] = (int) $filtros['taller_id'];
        }
        if (!empty($filtros['estado'])) {
            $where[] = match ($filtros['estado']) {
                'VIGENTE'     => 'cv.id is not null',
                'ELEGIBLE'    => 'cv.id is null and coalesce(asist.asistencias, 0) >= cfg.minimo',
                'EN_PROGRESO' => 'cv.id is null and coalesce(asist.asistencias, 0) < cfg.minimo',
                default       => '1 = 1',
            };
        }

        $sqlWhere = $where ? 'where ' . implode(' and ', $where) : '';

        return Database::filas(
            "with cfg as (
                select greatest(1, coalesce((select nullif(trim(valor), '')::integer
                                               from configuracion
                                              where clave = 'MIN_CLASES_CERTIFICADO'), 4)) as minimo
            ),
            asist as (
                select r.alumno_id,
                       h.taller_id,
                       count(*)::integer as asistencias,
                       min(s.fecha) as primera_clase,
                       max(s.fecha) as ultima_clase
                  from reserva r
                  join sesion_clase s on s.id = r.sesion_id
                  join horario h on h.id = s.horario_id
                 where r.estado = 'ASISTIO'
                   and (cast(:a as integer) is null or r.alumno_id = :a)
                 group by r.alumno_id, h.taller_id
            ),
            pares as (
                select alumno_id, taller_id from asist
                union
                select c.alumno_id, c.taller_id
                  from certificado c
                 where cast(:a as integer) is null or c.alumno_id = :a
            )
            select p.alumno_id,
                   u.nombre || ' ' || u.apellido as alumno,
                   a.ci as alumno_ci,
                   u.correo as alumno_correo,
                   a.nivel as alumno_nivel,
                   a.estado as alumno_estado,
                   p.taller_id,
                   t.nombre as taller,
                   t.nivel as taller_nivel,
                   t.duracion_min,
                   coalesce(asist.asistencias, 0) as asistencias,
                   cfg.minimo as minimo_requerido,
                   round((coalesce(asist.asistencias, 0) * t.duracion_min) / 60.0, 2) as horas_estimadas,
                   asist.primera_clase,
                   asist.ultima_clase,
                   case when coalesce(asist.asistencias, 0) >= cfg.minimo then 1 else 0 end as elegible,
                   cv.id as certificado_id,
                   cv.codigo,
                   cv.estado as certificado_estado,
                   cv.clases_asistidas as clases_certificadas,
                   cv.horas_totales as horas_certificadas,
                   cv.emitido_en,
                   (select count(*)
                      from certificado ca
                     where ca.alumno_id = p.alumno_id
                       and ca.taller_id = p.taller_id
                       and ca.estado = 'ANULADO') as anulados_count
              from pares p
             cross join cfg
              join alumno a on a.id = p.alumno_id
              join usuario u on u.id = a.usuario_id
              join taller t on t.id = p.taller_id
              left join asist on asist.alumno_id = p.alumno_id and asist.taller_id = p.taller_id
              left join certificado cv on cv.alumno_id = p.alumno_id
                                      and cv.taller_id = p.taller_id
                                      and cv.estado = 'VIGENTE'
             $sqlWhere
             order by (cv.id is null and coalesce(asist.asistencias, 0) >= cfg.minimo) desc,
                      (cv.id is not null) desc,
                      coalesce(asist.asistencias, 0) desc,
                      u.nombre, u.apellido, t.nombre",
            $p
        );
    }

    /** Lista certificados anulados para auditoría y visualización en el panel. */
    public static function anulados(array $filtros = []): array
    {
        $w = ["c.estado = 'ANULADO'"];
        $p = [];

        if (!empty($filtros['q'])) {
            $w[] = "(normalizar(ua.nombre || ' ' || ua.apellido) like '%' || normalizar(:q) || '%'
                     or normalizar(t.nombre) like '%' || normalizar(:q) || '%'
                     or c.codigo ilike '%' || :q || '%')";
            $p['q'] = $filtros['q'];
        }
        if (!empty($filtros['taller_id'])) {
            $w[] = 'c.taller_id = :taller_id';
            $p['taller_id'] = (int) $filtros['taller_id'];
        }

        return Database::filas(
            "select c.id, c.codigo, c.alumno_id, c.taller_id, c.clases_asistidas, c.horas_totales,
                    c.emitido_en, c.estado, c.motivo_anulacion, c.anulado_en,
                    ua.nombre || ' ' || ua.apellido as alumno, a.ci as alumno_ci,
                    t.nombre as taller,
                    uan.nombre || ' ' || uan.apellido as anulado_por_nombre
               from certificado c
               join alumno a on a.id = c.alumno_id
               join usuario ua on ua.id = a.usuario_id
               join taller t on t.id = c.taller_id
               left join usuario uan on uan.id = c.anulado_por
              where " . implode(' and ', $w) . '
              order by c.anulado_en desc, c.id desc',
            $p
        );
    }

    /** Emite un certificado invocando la función PL/pgSQL (idempotente si ya existe VIGENTE). */
    public static function emitir(int $alumnoId, int $tallerId, int $usuarioId): int
    {
        return (int) Auth::transaccion(fn() => Database::valor(
            'select mitsu.fn_emitir_certificado(:a, cast(:t as smallint), :u)',
            ['a' => $alumnoId, 't' => $tallerId, 'u' => $usuarioId]
        ));
    }

    /**
     * Obtiene el detalle completo de un certificado por id o por código correlativo,
     * incluyendo alumno, taller y las maestras que dictaron las sesiones asistidas.
     */
    public static function obtenerDetalle(?int $id = null, ?string $codigo = null): ?array
    {
        if ($id !== null && $id > 0) {
            $where = 'c.id = :id';
            $params = ['id' => $id];
        } elseif ($codigo !== null && trim($codigo) !== '') {
            $where = 'upper(c.codigo) = upper(:codigo)';
            $params = ['codigo' => trim($codigo)];
        } else {
            return null;
        }

        $cert = Database::fila(
            "select c.*,
                    ua.nombre || ' ' || ua.apellido as alumno,
                    ua.correo as alumno_correo,
                    a.ci as alumno_ci,
                    a.nivel as alumno_nivel,
                    t.nombre as taller,
                    t.descripcion as taller_descripcion,
                    t.nivel as taller_nivel,
                    t.publico as taller_publico,
                    t.duracion_min,
                    ue.nombre || ' ' || ue.apellido as emitido_por_nombre,
                    uan.nombre || ' ' || uan.apellido as anulado_por_nombre,
                    (select min(s.fecha)
                       from reserva r
                       join sesion_clase s on s.id = r.sesion_id
                       join horario h on h.id = s.horario_id
                      where r.alumno_id = c.alumno_id
                        and h.taller_id = c.taller_id
                        and r.estado = 'ASISTIO') as fecha_inicio,
                    (select max(s.fecha)
                       from reserva r
                       join sesion_clase s on s.id = r.sesion_id
                       join horario h on h.id = s.horario_id
                      where r.alumno_id = c.alumno_id
                        and h.taller_id = c.taller_id
                        and r.estado = 'ASISTIO') as fecha_fin
               from certificado c
               join alumno a on a.id = c.alumno_id
               join usuario ua on ua.id = a.usuario_id
               join taller t on t.id = c.taller_id
               join usuario ue on ue.id = c.emitido_por
               left join usuario uan on uan.id = c.anulado_por
              where $where",
            $params
        );

        if (!$cert) {
            return null;
        }

        $maestras = Database::filas(
            "select distinct um.nombre || ' ' || um.apellido as nombre, m.especialidad
               from reserva r
               join sesion_clase s on s.id = r.sesion_id
               join horario h on h.id = s.horario_id
               join maestra m on m.id = s.maestra_id
               join usuario um on um.id = m.usuario_id
              where r.alumno_id = :a
                and h.taller_id = :t
                and r.estado = 'ASISTIO'
              order by nombre",
            ['a' => (int) $cert['alumno_id'], 't' => (int) $cert['taller_id']]
        );

        $cert['maestras_lista'] = $maestras;
        $cert['maestras'] = implode(', ', array_column($maestras, 'nombre'));

        return $cert;
    }

    /** Anula un certificado con motivo obligatorio mediante la función PL/pgSQL. */
    public static function anular(int $certificadoId, int $usuarioId, string $motivo): void
    {
        Auth::transaccion(fn() => Database::query(
            'select mitsu.fn_anular_certificado(:c, :u, :m)',
            ['c' => $certificadoId, 'u' => $usuarioId, 'm' => $motivo]
        ));
    }
}
