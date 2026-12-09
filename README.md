# Mitsü · Sistema de Información para la Gestión Integral del Taller de Cerámica Mitsü

Sistema web para un taller de cerámica de Santa Cruz (Bolivia) que **dicta clases** de modelado y torno y **vende piezas** hechas a mano: reservas con cupo, asistencia, inventario de arcilla y esmaltes, compras a proveedores, venta en caja con nota de venta y arqueo.

| | |
|---|---|
| **Universidad** | Universidad Autónoma Gabriel René Moreno (UAGRM) · FICCT |
| **Materia** | Ingeniería en Requisitos y Modelado |
| **Docente** | M.Sc. Ing. Angélica Garzón Cuéllar |
| **Grupo** | 4 |
| **Integrantes** | Baqueros Hurtado Marco Antonio Junior · Estaca Paco Sergio · Miranda Soria Mauricio · Santeyana Durán Sarah Nicol |
| **Metodología** | Proceso Unificado (PUDS) en 4 ciclos · UML |
| **Sistema en línea** | https://taller-mitsu-ceramica.vercel.app |
| **Repositorio** | https://github.com/Kato-001/taller-mitsu-ceramica |

---

## Cuentas de prueba

Contraseñas **inventadas solo para la demostración** (no son de personas reales).

| Rol | Correo | Contraseña | Qué puede hacer |
|---|---|---|---|
| Administrador | `admin@mitsu.test` | `Admin2026!` | Todo: usuarios, roles, bitácora, configuración, talleres, maestras, inventario, ventas y anulaciones |
| Administrativo | `ventas@mitsu.test` | `Ventas2026!` | Reservas, alumnos, asistencia, materiales, compras, piezas, ventas y caja |
| Maestra | `maestra@mitsu.test` | `Maestra2026!` | Sus clases y la asistencia de sus alumnos |
| Alumno | `alumno@mitsu.test` | `Alumno2026!` | Portal: reservar y cancelar clases, ver su historial, comprar en la tienda |
| Cliente | `cliente@mitsu.test` | `Cliente2026!` | Tienda en línea: carrito, pago con QR, tarjeta o PayPal, sus pedidos y comprobantes |

La página principal (`/`) es la **tienda pública**: cualquier visitante ve las piezas y las clases sin iniciar sesión. Para pagar se ingresa con correo y contraseña (o con Google) y el comprobante queda en **Mis pedidos** (y llega al correo cuando el SMTP está configurado). Las cuentas de alumno se crean en **/registro** y las de cliente en **/tienda/registro**.

**Pasarela de pago, exportador y comando de voz (modo demostración, sin cobro real):** QR bancario del taller (botones **Pago realizado** / **Pago no realizado** que simulan la respuesta del banco, o **Ya pagué** para que el taller confirme el depósito), tarjeta (`4242 4242 4242 4242` aprobada · `4000 0000 0000 0002` rechazada, cualquier fecha futura y CVV) y PayPal (sandbox simulado). De la tarjeta solo se guardan la marca y los 4 últimos dígitos.

**Stock:** al crear el pedido las piezas se descuentan y quedan reservadas 30 minutos; si el pago se aprueba se quedan descontadas y si el pedido se cancela o vence, vuelven a la tienda.

**Recuperar contraseña sin correo configurado:** en **/recuperar** se escribe el correo de la cuenta y el código de 6 dígitos aparece en la pantalla con un botón **Copiar** para pegarlo. Con el SMTP configurado, el código se envía por correo.

---

## Ciclos del proyecto (PUDS)

| Ciclo | Paquetes | Casos de uso | Estado |
|---|---|---|---|
| **I** | P1 Seguridad y configuración | CU01 Iniciar/cerrar sesión · CU02 Recuperar contraseña · CU03 Gestionar usuarios · CU04 Roles y permisos · CU05 Bitácora · CU06 Configuración y catálogos | ✅ |
| **II** | P2 Clases y reservas | CU07 Maestras · CU08 Talleres · CU09 Horarios y calendario · CU10 Reservar clase · CU11 Asistencia · CU12 Alumnos y portal | ✅ |
| **III** | P3 Inventario y compras · P4 Ventas, caja y tienda | CU13 Materiales · CU14 Proveedores · CU15 Compras · CU16 Consumo, merma y alertas · CU17 Piezas · CU18 Venta en caja · CU19 Caja y arqueo · CU20 Comprar en la tienda en línea · CU21 Pagar en línea (QR, tarjeta, PayPal) · CU22 Gestionar pedidos web | ✅ |
| **IV** | P5 Reportes y calidad del servicio | CU23 Consultar información con filtros · CU24 Generar y exportar reportes (PDF, Excel, CSV) · CU25 Consultar por comando de voz · CU26 Calificar el servicio | ✅ |

```mermaid
flowchart LR
    I["Ciclo I<br/>Seguridad"] --> II["Ciclo II<br/>Clases y reservas"] --> III["Ciclo III<br/>Inventario y ventas"] --> IV["Ciclo IV<br/>Reportes y calidad"]
```

```mermaid
flowchart TB
    R["Requisitos<br/>actores y casos de uso"] --> A["Análisis<br/>paquetes, comunicación, clases"]
    A --> D["Diseño<br/>despliegue, capas, datos, secuencia"]
    D --> Im["Implementación<br/>componentes, código"]
    Im --> P["Pruebas<br/>rutas, roles, reglas de negocio"]
    P -->|siguiente ciclo| R
```

---

## Tecnología

- **PHP 8.3 sin framework** con un MVC propio (controlador frontal, Router, Auth, Validator, View…).
- **PostgreSQL 17 en Supabase** (esquema propio `mitsu`, región `sa-east-1`), acceso con **PDO `pdo_pgsql`**.
- **Vercel** con el runtime `vercel-php@0.7.4` (región `gru1`, São Paulo).
- HTML5, CSS3 y JavaScript sin librerías. Diseño adaptable a celulares y modo oscuro.

### Estructura de carpetas

```
Taller-Mitsu_Proyecto Final/
├── Bakend/                 Lógica del sistema y base de datos (lo que el usuario no ve)
│   ├── app/
│   │   ├── bootstrap.php   Arranque: entorno, carga de clases, errores y sesión
│   │   ├── core/           Router, Auth, Session (en BD), Csrf, Validator, View, Database, Mailer, helpers
│   │   ├── controllers/    Un controlador por grupo de casos de uso
│   │   ├── models/         Consultas SQL parametrizadas (un modelo por entidad)
│   │   └── services/       Pasarela de pago, exportador y comando de voz
│   └── database/           Scripts SQL de PostgreSQL (01 a 07) y ejecutar.php para instalarlos
├── Frontend/               Lo que ve el usuario
│   ├── views/              Pantallas por paquete: P1_Seguridad, P2_Clases, P3_Inventario, P4_Ventas, P5_Reportes, Tienda
│   └── public/             Archivos que el navegador descarga tal cual: CSS, JavaScript, fotos y favicon
├── Docs/                   Informe, capturas, diagramas, pruebas, guion y sugerencias (ver «Documentación»)
├── api/index.php           Entrada de todas las peticiones (Vercel exige que esté en la carpeta api/)
└── router.php · .htaccess · vercel.json · .env.example · README.md
```

- **Bakend** decide *qué* pasa: verifica permisos, aplica las reglas y guarda en la base de datos.
- **Frontend** decide *cómo se ve*: las pantallas (`views`) y sus estilos, scripts e imágenes (`public`). `public` es necesaria: es la única carpeta que el navegador puede descargar directamente; el resto queda oculto.
- **Los casos de uso no son una carpeta**: cada uno se reparte entre un controlador (Bakend) y sus pantallas (Frontend), y se documenta en `Docs` (fichas y diagramas). Los usuarios y roles se guardan en la base de datos.

---

## Seguridad

- Contraseñas con `password_hash()` / `password_verify()`; sesión regenerada al ingresar.
- Sesiones guardadas en la tabla `sesion` (cada petición en Vercel puede caer en otra instancia); cookies `HttpOnly`, `SameSite=Lax` y `Secure`.
- Token **CSRF** en todo POST, escape de toda salida con `e()` (XSS) y **100 % de consultas parametrizadas**.
- Permisos por rol (`rol`, `permiso`, `rolpermiso`) verificados en el servidor en cada acción con `Auth::requerir()`.
- Bloqueo tras 5 intentos fallidos por IP en 10 minutos; recuperación con código de 6 dígitos (hash, 15 minutos, 5 intentos, misma respuesta aunque el correo no exista). Sin SMTP el código se muestra en pantalla: es solo para la demostración, en producción debe configurarse el correo.
- Páginas de error 403, 404, 419 y 500; entrada que no sea UTF-8 se rechaza.
- Usuario de base de datos de **mínimo privilegio** (`mitsu_app`: solo SELECT, INSERT, UPDATE, DELETE y EXECUTE) y **RLS** activado en todo el esquema.
- **Bitácora** de operaciones con usuario, acción, módulo, IP y fecha.

## Reglas de negocio en la base de datos (triggers)

- El stock de materiales y piezas **nunca es negativo** (`CHECK` + trigger) y solo cambia con movimientos (kardex).
- El precio se **copia** al detalle al vender; los totales los calcula la base de datos.
- La venta descuenta stock dentro de una **transacción** con `SELECT … FOR UPDATE`; solo se vende con **caja abierta**.
- Un alumno no reserva dos veces la misma clase, ni sin cupo, ni en clases pasadas o canceladas.
- Una maestra no tiene dos horarios que se crucen (`EXCLUDE` con `btree_gist`).
- Nombres únicos sin importar mayúsculas ni tildes (`normalizar()` con `unaccent`).
- Nada con historial se borra: se **desactiva**; ventas y compras se **anulan con motivo** y quedan en la bitácora.

---

## Instalación local

Requisitos: PHP 8.3 con `pdo_pgsql` (Laragon o XAMPP lo traen) y una base PostgreSQL (Supabase o local).

```bash
cp .env.example .env            # en Windows: copy .env.example .env
# Complete DATABASE_URL (usuario mitsu_app) y DB_OWNER_URL (dueño del esquema)

# Instalar la base de datos (en este orden)
php Bakend/database/ejecutar.php 01_esquema.sql 02_reglas_negocio.sql 03_datos_iniciales.sql 06_procedimientos_triggers.sql 04_usuario_app.sql 07_tienda_pasarela.sql

# Base ya instalada antes del tipo de compra: solo agregar la columna y la nueva versión de fn_registrar_compra
php Bakend/database/ejecutar.php 08_tipo_compra.sql

# Ciclo IV (reportes guardados, calificaciones y permisos): ejecutar siempre, al final
php Bakend/database/ejecutar.php 09_reportes_calificaciones.sql

# Fecha límite de pago (compras a crédito) y CU27 certificados
php Bakend/database/ejecutar.php 10_fecha_limite_pago.sql 11_certificados.sql

# Levantar el sistema
php -S localhost:8000 router.php
```

Abrir http://localhost:8000. Con Laragon o XAMPP también funciona copiando la carpeta en `www` / `htdocs` (usa `.htaccess`).

### Pruebas automáticas

Con el servidor local levantado:

```bash
php Docs/Pruebas/probar_rutas.php   # todas las pantallas con cada rol + accesos prohibidos (403)
php Docs/Pruebas/probar_flujos.php  # ventas, anulación, compras, reservas, asistencia y validaciones
python Docs/Pruebas/probar_reportes.py   # ciclo IV: filtros, exportación, comando de voz y permisos
php Docs/Pruebas/probar_tienda.php  # tienda pública, carrito, pasarela (QR, QR simulado, tarjeta, PayPal), pedidos web y recuperación con código en pantalla
```

### Variables de entorno en Vercel

| Variable | Valor |
|---|---|
| `DATABASE_URL` | `postgresql://mitsu_app.<ref>:<clave>@aws-1-sa-east-1.pooler.supabase.com:6543/postgres?sslmode=require` |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM_NAME` | Gmail del taller con **contraseña de aplicación** (recuperar contraseña y enviar comprobantes). Opcional: sin ellas el código de recuperación se muestra en pantalla |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Credenciales OAuth de Google Cloud para "Continuar con Google" (URI de redirección: `https://<dominio>/auth/google/callback`) |

> Las claves reales **nunca** se suben a GitHub: van en `.env` (ignorado por Git) y en el panel de Vercel.

## Documentación (ciclos I a IV)

```
Docs/
├── Informe/                         Informe final en Word y PDF (APA 7) y los códigos QR del sistema y del repositorio
├── Capturas/
│   ├── Pagina/                      Vistas generales: tienda (computadora y celular), ingreso, panel y portal del alumno
│   └── Casos_de_uso/
│       ├── Ciclo_1_Seguridad/                     CU01 a CU06
│       ├── Ciclo_2_Clases_y_reservas/             CU07 a CU12
│       ├── Ciclo_3_Inventario_ventas_y_tienda/    CU13 a CU22
│       └── Ciclo_4_Reportes_y_calidad/            CU23 a CU26
├── Diagramas/
│   ├── 1_Ishikawa_y_modelo_de_negocio/   Árbol de problemas, Ishikawa paso a paso, diagramas de actividad y modelo de dominio
│   ├── 2_Casos_de_uso/                   Actores, diagrama general, por ciclo y uno por caso de uso
│   ├── 3_Analisis/                       Paquetes, comunicación y clases de análisis por caso de uso
│   ├── 4_Diseno/                         Despliegue, capas y secuencia por caso de uso
│   ├── 5_Datos/                          Diagrama relacional y de persistencia por paquete
│   └── 6_Implementacion/                 Componentes del sistema y de cada paquete
├── Pruebas/                         Pruebas automáticas del sistema (ver «Pruebas automáticas»)
├── Guion_Presentacion.html          Guion de la defensa: pasos por rol y caso de uso, datos de prueba y preguntas probables
└── Sugerencias_por_ciclo.md         Cambios que se pueden pedir en cada ciclo y dónde se harían
```

Las capturas se nombran con el caso de uso al que pertenecen (`CU18_punto_venta.png`) y los diagramas con su tipo y caso de uso (`sec_CU18.png` es la secuencia del CU18).

### Avisos

- Supabase gratis **pausa el proyecto tras 7 días sin uso**: entrar al panel de Supabase antes de presentar.
- Cada corrida de `Docs/Pruebas/probar_tienda.php` vende 4 piezas de prueba (Vasija Inti, Vaso Mejillas, Vasija Pajarito y Jarra Andina): si alguna queda agotada, reponer el stock en **Piezas → Kardex** con un movimiento de producción.
- Los datos de demostración (precios, stocks, proveedores, alumnos y ventas) son **estimados o ficticios**. Los horarios de las clases salen de la entrevista a la gerencia.
