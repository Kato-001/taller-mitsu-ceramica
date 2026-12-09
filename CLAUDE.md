# Taller Mitsü · Guía para trabajar en el proyecto (personas e IA)

Sistema web del Taller de Cerámica Mitsü (UAGRM · INF342 · Grupo 4). PHP 8.3 sin framework (MVC propio) + PostgreSQL 17 (Supabase) + Vercel.
Sitio: https://taller-mitsu-ceramica.vercel.app · Repositorio: https://github.com/Kato-001/taller-mitsu-ceramica

## Cómo se publica (lo más importante)

| Qué cambia | ¿Se publica solo? | Qué hacer |
|---|---|---|
| Código (PHP, vistas, CSS, JS) | **Sí.** Al hacer `git push` a `main`, Vercel lo publica en 1–2 minutos | Nada más |
| Base de datos (tablas, columnas, funciones, permisos) | **No.** Supabase no lee GitHub | Ejecutar el script: `php Bakend/database/ejecutar.php NN_nombre.sql` |

Si se sube código que usa una tabla o columna nueva **sin ejecutar su script**, la página da **error 500**.
`ejecutar.php` necesita `DB_OWNER_URL` en el archivo `.env` (no está en GitHub: pídelo al dueño del repositorio por privado; nunca lo subas).

## Estructura

- `api/index.php` — todas las rutas (`$r->get(...)`, `$r->post(...)`). Una ruta nueva se agrega aquí.
- `Bakend/app/controllers/` — un controlador por grupo de casos de uso. Cada acción empieza con `Auth::requerir('permiso')`.
- `Bakend/app/models/` — acceso a datos con `Database::fila / filas / valor / query` y **siempre con parámetros** (`:nombre`), nunca concatenando datos del usuario.
- `Bakend/app/services/` — lógica que no es de una sola tabla (Pasarela, Exportador, ComandoVoz, CatalogoReportes, QrCode).
- `Bakend/app/core/` — Router, Auth, Validator, View, Database, helpers (`e()`, `entrada()`, `old()`, `error_campo()`, `bs()`, `fecha()`).
- `Frontend/views/P1_Seguridad … P5_Reportes, Tienda` — vistas por paquete. Todo dato se imprime con `e()`.
- `Frontend/public/assets/` — CSS y JS. `asset()` versiona por contenido, no hace falta limpiar caché.
- `Bakend/database/NN_*.sql` — scripts numerados. Un cambio de base **nuevo va en un script nuevo** con el siguiente número (hoy el último es `11_certificados.sql`), escrito para poder ejecutarse más de una vez (`if not exists`, `on conflict do nothing`, `drop … if exists`). `06_procedimientos_triggers.sql` no se vuelve a ejecutar en una base instalada.
- Esquema de la base: `mitsu`. La aplicación se conecta como `mitsu_app` (mínimo privilegio): toda tabla nueva necesita `grant` a `mitsu_app` y su política RLS `app_acceso` (ver el final de `09_…` o `11_…`).

## Receta para agregar un campo o detalle

1. Script SQL nuevo: `alter table … add column if not exists …` (+ `check` si tiene reglas). Agregar también la columna en `01_esquema.sql` para instalaciones nuevas.
2. Modelo: incluir la columna en el `insert`/`update`. Si la tabla se guarda con una función `fn_…` (compras, ventas, reservas, pedidos), agregar el parámetro a la función con `drop function if exists` de la firma anterior.
3. Controlador: leer con `entrada('campo')` y validar con `Validator` (`requerido`, `max`, `en`, `fecha`, `decimal`, `si`).
4. Vista del formulario: `value="<?= e(old('campo', $x['campo'] ?? '')) ?>"` y `<?= error_campo('campo') ?>`.
5. Lista y detalle: mostrar el dato.
6. Ejecutar el script en la base, probar en local (`php -S localhost:8000 router.php`) y luego `git push`.

Ejemplos completos en el historial: commit "Tipo de compra…" y "Fecha límite de pago en las compras a crédito (CU15)".

## Convenciones del equipo

- Al cambiar código existente, **dejar la versión anterior comentada** (`// Versión anterior (…):`) y marcar lo nuevo con `// agregado`.
- Textos de la interfaz en español, claros y sin tecnicismos.
- No borrar registros con historial: se desactivan (ACTIVO/INACTIVO) o se anulan con motivo.
- No subir `.env`, claves ni contraseñas reales.

## Cuentas de prueba

admin@mitsu.test / Admin2026! · ventas@mitsu.test / Ventas2026! · maestra@mitsu.test / Maestra2026! · alumno@mitsu.test / Alumno2026! · cliente@mitsu.test / Cliente2026!

## Notas

- El plan gratuito de Supabase se pausa tras ~7 días sin uso: si todo da error 500, entrar a supabase.com y pulsar **Restore project**.
- Pruebas: `Docs/Pruebas/` (`probar_reportes.py` funciona contra el sitio publicado).
