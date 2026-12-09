-- =====================================================================
-- 11 · CU27 · Certificados de finalización de taller (esquema mitsu)
-- ---------------------------------------------------------------------
-- Agrega configuración, permiso, secuencia, tabla, índice único parcial,
-- trigger de reglas, funciones PL/pgSQL, privilegios para mitsu_app y RLS.
-- Se puede ejecutar más de una vez sin alterar datos existentes.
--
--   php Bakend/database/ejecutar.php 11_certificados.sql
-- =====================================================================

set search_path = mitsu, extensions, public;

-- ---------------------------------------------------------------------
-- Parámetro de configuración
-- ---------------------------------------------------------------------
insert into configuracion (clave, valor, descripcion) values
    ('MIN_CLASES_CERTIFICADO', '4', 'Mínimo de clases asistidas por taller para emitir certificado de finalización')
on conflict (clave) do nothing;

-- ---------------------------------------------------------------------
-- Permiso del módulo P2 Clases y asignación a ADMINISTRADOR y ADMINISTRATIVO
-- ---------------------------------------------------------------------
insert into permiso (codigo, descripcion, modulo) values
    ('certificados.gestionar', 'Emitir, consultar y anular certificados de finalización de taller', 'P2 Clases')
on conflict (codigo) do nothing;

insert into rolpermiso (rol_id, permiso_id)
select r.id, p.id
  from rol r
 cross join permiso p
 where r.nombre in ('ADMINISTRADOR', 'ADMINISTRATIVO')
   and p.codigo = 'certificados.gestionar'
on conflict do nothing;

-- ---------------------------------------------------------------------
-- Secuencia y tabla de certificados
-- ---------------------------------------------------------------------
create sequence if not exists seq_certificado;

create table if not exists certificado (
    id               serial        primary key,
    codigo           varchar(12)   not null unique,
    alumno_id        integer       not null references alumno (id),
    taller_id        smallint      not null references taller (id),
    clases_asistidas smallint      not null check (clases_asistidas > 0),
    horas_totales    numeric(6,2)  not null check (horas_totales > 0),
    emitido_por      integer       not null references usuario (id),
    emitido_en       timestamptz   not null default now(),
    estado           varchar(10)   not null default 'VIGENTE' check (estado in ('VIGENTE', 'ANULADO')),
    motivo_anulacion varchar(255),
    anulado_por      integer       references usuario (id),
    anulado_en       timestamptz,
    check (estado <> 'ANULADO' or (motivo_anulacion is not null and length(trim(motivo_anulacion)) >= 5 and anulado_por is not null))
);

create unique index if not exists ux_certificado_vigente
    on certificado (alumno_id, taller_id)
    where estado = 'VIGENTE';

create index if not exists ix_certificado_emitido
    on certificado (emitido_en desc);

-- ---------------------------------------------------------------------
-- Trigger de reglas: código correlativo, bloqueo de anulados y marca de tiempo
-- ---------------------------------------------------------------------
create or replace function mitsu.tg_certificado_reglas()
returns trigger
language plpgsql
set search_path = mitsu, public
as $$
begin
    if tg_op = 'INSERT' then
        new.codigo := 'CT-' || lpad(nextval('mitsu.seq_certificado')::text, 6, '0');
        new.estado := 'VIGENTE';
        if new.emitido_en is null then
            new.emitido_en := now();
        end if;
        return new;
    end if;

    if old.estado = 'ANULADO' then
        raise exception 'El certificado % ya está anulado y no se puede modificar.', old.codigo;
    end if;

    -- El código correlativo nunca cambia tras la emisión
    new.codigo := old.codigo;

    if new.estado = 'ANULADO' and old.estado <> 'ANULADO' then
        new.anulado_en := now();
    end if;

    return new;
end $$;

drop trigger if exists tg_certificado_reglas on certificado;
create trigger tg_certificado_reglas
    before insert or update on certificado
    for each row execute function mitsu.tg_certificado_reglas();

-- ---------------------------------------------------------------------
-- Función: emitir certificado (idempotente si ya existe uno VIGENTE)
-- ---------------------------------------------------------------------
create or replace function mitsu.fn_emitir_certificado(
    p_alumno  integer,
    p_taller  smallint,
    p_usuario integer
)
returns integer
language plpgsql
set search_path = mitsu, public
as $$
declare
    v_taller    taller%rowtype;
    v_cert_id   integer;
    v_minimo    integer;
    v_asistidas smallint;
    v_horas     numeric(6,2);
begin
    -- Bloquea al alumno para evitar emisiones simultáneas duplicadas
    perform 1
      from alumno a
      join usuario u on u.id = a.usuario_id
     where a.id = p_alumno
       and a.estado = 'ACTIVO'
       and u.estado = 'ACTIVO'
       for update of a;

    if not found then
        raise exception 'El alumno no existe o no está activo.';
    end if;

    select * into v_taller
      from taller
     where id = p_taller;

    if not found then
        raise exception 'El taller seleccionado no existe.';
    end if;

    -- Idempotencia: si ya tiene un certificado VIGENTE para ese taller, devuelve su id
    select id into v_cert_id
      from certificado
     where alumno_id = p_alumno
       and taller_id = p_taller
       and estado = 'VIGENTE';

    if v_cert_id is not null then
        return v_cert_id;
    end if;

    -- Mínimo de clases desde configuración (por defecto 4)
    select coalesce(nullif(trim(valor), '')::integer, 4) into v_minimo
      from configuracion
     where clave = 'MIN_CLASES_CERTIFICADO';
    v_minimo := greatest(1, coalesce(v_minimo, 4));

    -- Cuenta las reservas efectivamente asistidas en el taller
    select count(*)::smallint into v_asistidas
      from reserva r
      join sesion_clase s on s.id = r.sesion_id
      join horario h on h.id = s.horario_id
     where r.alumno_id = p_alumno
       and h.taller_id = p_taller
       and r.estado = 'ASISTIO';

    if v_asistidas < v_minimo then
        raise exception 'El alumno tiene % asistencia(s) en "%" y se requieren al menos % para emitir el certificado.',
            v_asistidas, v_taller.nombre, v_minimo;
    end if;

    v_horas := round((v_asistidas::numeric * v_taller.duracion_min) / 60.0, 2);

    insert into certificado (alumno_id, taller_id, clases_asistidas, horas_totales, emitido_por)
    values (p_alumno, p_taller, v_asistidas, v_horas, p_usuario)
    returning id into v_cert_id;

    return v_cert_id;
end $$;

-- ---------------------------------------------------------------------
-- Función: anular certificado con motivo obligatorio
-- ---------------------------------------------------------------------
create or replace function mitsu.fn_anular_certificado(
    p_certificado integer,
    p_usuario     integer,
    p_motivo      text
)
returns void
language plpgsql
set search_path = mitsu, public
as $$
declare
    c certificado%rowtype;
begin
    select * into c
      from certificado
     where id = p_certificado
       for update;

    if not found then
        raise exception 'El certificado no existe.';
    end if;

    if c.estado = 'ANULADO' then
        raise exception 'El certificado % ya estaba anulado.', c.codigo;
    end if;

    if length(trim(coalesce(p_motivo, ''))) < 5 then
        raise exception 'Escriba el motivo de la anulación (mínimo 5 caracteres).';
    end if;

    update certificado
       set estado           = 'ANULADO',
           motivo_anulacion = left(trim(p_motivo), 255),
           anulado_por      = p_usuario
     where id = p_certificado;
end $$;

-- ---------------------------------------------------------------------
-- Privilegios para mitsu_app y seguridad a nivel de fila (RLS)
-- ---------------------------------------------------------------------
grant select, insert, update on certificado to mitsu_app;
revoke delete on certificado from mitsu_app;
grant usage, select on sequence certificado_id_seq, seq_certificado to mitsu_app;
grant execute on function mitsu.tg_certificado_reglas() to mitsu_app;
grant execute on function mitsu.fn_emitir_certificado(integer, smallint, integer) to mitsu_app;
grant execute on function mitsu.fn_anular_certificado(integer, integer, text) to mitsu_app;

alter table certificado enable row level security;
drop policy if exists app_acceso on certificado;
create policy app_acceso on certificado
    for all to mitsu_app
    using (true)
    with check (true);
