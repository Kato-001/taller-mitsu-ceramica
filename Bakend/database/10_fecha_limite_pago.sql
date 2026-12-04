-- =====================================================================
-- 10 · Fecha límite de pago en las compras a crédito (CU15)
-- ---------------------------------------------------------------------
-- Una compra A CRÉDITO guarda hasta cuándo hay que pagarla al proveedor.
-- Reglas:
--   · CREDITO: la fecha límite es obligatoria, desde el día de la compra
--     y como máximo 90 días después.
--   · CONTADO: no lleva fecha límite (se paga en el momento).
--
-- Para una base ya instalada. En una instalación nueva no hace falta:
-- 01_esquema.sql ya crea la columna y 06 ya trae la función con p_fecha_limite.
--
--   php Bakend/database/ejecutar.php 10_fecha_limite_pago.sql
-- =====================================================================

set search_path = mitsu, public;

-- 1) Nueva columna (puede quedar vacía en las compras al contado)
alter table compra add column if not exists fecha_limite date;

-- 2) Las compras a crédito que ya existían reciben 30 días de plazo
update compra set fecha_limite = fecha + 30 where tipo = 'CREDITO' and fecha_limite is null;

-- 3) Regla en la base: crédito con fecha entre el día de compra y 90 días después; contado sin fecha
alter table compra drop constraint if exists compra_fecha_limite_check;
alter table compra add constraint compra_fecha_limite_check check (
    (tipo = 'CONTADO' and fecha_limite is null)
    or (tipo = 'CREDITO' and fecha_limite between fecha and fecha + 90)
);

-- 4) La función cambia de parámetros: se quita la versión de 6 parámetros
drop function if exists mitsu.fn_registrar_compra(integer, integer, date, text, jsonb, text);

-- 5) Misma función que en 06_procedimientos_triggers.sql, con p_fecha_limite
create or replace function mitsu.fn_registrar_compra(
    p_usuario integer, p_proveedor integer, p_fecha date, p_observacion text, p_items jsonb,
    p_tipo text default 'CONTADO', p_fecha_limite date default null)
returns integer
language plpgsql
set search_path = mitsu, public
as $$
declare
    v_compra integer;
    v_numero varchar;
    v_item   record;
    v_mat    material%rowtype;
begin
    if p_items is null or jsonb_typeof(p_items) <> 'array' or jsonb_array_length(p_items) = 0 then
        raise exception 'Agregue al menos un material a la compra.';
    end if;
    if not exists (select 1 from proveedor where id = p_proveedor and estado = 'ACTIVO') then
        raise exception 'El proveedor no está activo.';
    end if;
    if p_fecha > hoy_bo() or p_fecha < hoy_bo() - 60 then
        raise exception 'La fecha de compra debe estar entre los últimos 60 días y hoy.';
    end if;

    if p_tipo is null or p_tipo not in ('CONTADO', 'CREDITO') then
        raise exception 'El tipo de compra debe ser CONTADO o CREDITO.';
    end if;

    -- Fecha límite de pago (agregado)
    if p_tipo = 'CREDITO' and (p_fecha_limite is null or p_fecha_limite < p_fecha or p_fecha_limite > p_fecha + 90) then
        raise exception 'La fecha límite de pago debe estar entre la fecha de la compra y 90 días después.';
    end if;

    insert into compra (proveedor_id, usuario_id, fecha, tipo, fecha_limite, observacion)
    values (p_proveedor, p_usuario, p_fecha, p_tipo,
            case when p_tipo = 'CREDITO' then p_fecha_limite end,   -- al contado no lleva fecha límite
            nullif(trim(coalesce(p_observacion, '')), ''))
    returning id, numero into v_compra, v_numero;

    for v_item in
        select (e->>'material_id')::integer as material_id,
               (e->>'cantidad')::numeric as cantidad,
               (e->>'costo')::numeric as costo
          from jsonb_array_elements(p_items) e
         order by 1
    loop
        select * into v_mat from material where id = v_item.material_id for update;
        if not found or v_mat.estado <> 'ACTIVO' then
            raise exception 'Uno de los materiales no existe o está inactivo.';
        end if;
        if v_item.cantidad is null or v_item.cantidad <= 0 or v_item.costo is null or v_item.costo < 0 then
            raise exception 'Cantidad y costo de "%" deben ser válidos.', v_mat.nombre;
        end if;

        insert into detalle_compra (compra_id, material_id, cantidad, costo_unitario)
        values (v_compra, v_mat.id, v_item.cantidad, v_item.costo);

        -- Costo promedio ponderado con el stock que había antes
        update material
           set costo_promedio = round((v_mat.stock * v_mat.costo_promedio + v_item.cantidad * v_item.costo)
                                      / (v_mat.stock + v_item.cantidad), 2)
         where id = v_mat.id;

        insert into movimiento_material (material_id, tipo, cantidad, motivo, compra_id, usuario_id)
        values (v_mat.id, 'ENTRADA', v_item.cantidad, 'Compra ' || v_numero, v_compra, p_usuario);
    end loop;
    return v_compra;
end $$;

grant execute on function mitsu.fn_registrar_compra(integer, integer, date, text, jsonb, text, date) to mitsu_app;
