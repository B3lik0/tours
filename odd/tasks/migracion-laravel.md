# Migración a Laravel: reservas de tours sobre el VPS con cPanel

Objetivo: reimplementar en Laravel el flujo ya validado en el prototipo Node (`tours-app`), para poder desplegarlo en el VPS con cPanel.
Rama de integración: `testing`. Estrategia de entrega: commits locales, merge local a `testing`, sin push a `main`. Ejecución: workers de OpenCode con el modelo `opencode-go/deepseek-v4.1-flash`, un worker nuevo por tarea (contexto limpio).

## Specs

- S1. Decisión de tecnología: "Migrar a Laravel (Recomendado)", tomada tras: "solo contamos con un vps con cpanel, se podria realizar las configuraciones ahi o migrarar de tecnologia a laravel?".
- S2. Restricciones del servidor: "no tengo acceso root; nada de informacion del vps mas que ram 15.44% y disk al 25%; sistema linux; node v22.23.5, php 8.4.28 y ofrece mysql". Implica: sin Docker en producción, sin procesos permanentes, MySQL.
- S3. Repositorio aparte: "mejor en otro repositorio, asi podemos mandar lo trabajado y que ahi parta de cero". Repo: `https://github.com/B3lik0/tours.git`.
- S4. Alcance funcional: el del `docs/PRD.md` (MVP: portada con tarjetas y recomendados, tour con selector de fecha, hora y participantes por categoría, carrito, login, pago con Stripe en MXN y USD, correo de confirmación, y el panel de administración). La ruta ya demostrada en el prototipo: login, carrito, hora y participantes, Stripe, webhook y correo.

## Decisiones por defecto (el usuario puede vetarlas)

- Laravel estable más reciente compatible con PHP 8.4; un solo proyecto en la raíz del repositorio.
- Front: Blade, Livewire y Alpine, con Tailwind compilado por Vite (los recursos se compilan en local o en CI y se suben compilados).
- Autenticación de Laravel (sin Supabase); roles con catálogo `rol`; Socialite para Google y Facebook más adelante.
- Carrito guardado en la sesión del servidor (cambia el PRD, que lo tenía en el navegador; se actualizará al confirmarlo).
- Stripe con `stripe-php` directo, sin Cashier (las órdenes son propias).
- Panel de administración: se evalúa Filament para acelerar el CRUD.
- Pruebas contra MySQL; entorno local con Docker (php-fpm, nginx, mysql); despliegue a cPanel por Git de cPanel o `rsync`, con cron para el programador de Laravel.
- Reglas de `AGENTS.md`: migraciones sin ENUM ni JSON relacional, tablas en singular, catálogos con `activo`.

## Tasks

| ID | Specs | Tarea | Depende de | Ruta | Estado | Commit |
|----|-------|-------|-----------|------|--------|--------|
| L0 | S1, S2 | Proyecto Laravel base, Livewire, Tailwind y Vite, pruebas, entorno local con Docker y `.env.example` | | delegada | hecha | 258186e (merge a testing) |
| L1 | S4 | Migraciones, modelos y seeders: catálogos, 3 tours de ejemplo, categorías y precios MXN y USD, salidas, recomendados, órdenes, pagos y bloqueos de cupo | L0 | delegada | hecha | 68e6bcf (merge a testing) |
| L2 | S4 | Sitio público: idiomas ES y EN, portada, página del tour, selector, moneda y carrito | L1 | delegada | hecha | merge feat/l2-public-site |
| L3 | S4 | Autenticación: registro, login, verificación, recuperación, roles y página de cuenta | L1 | delegada (en paralelo con L2) | hecha | merge feat/l3-auth |
| L4 | S4 | Checkout: cupo con bloqueo de filas, sesión de Stripe, webhook idempotente, pago tardío, programador | L2, L3 | delegada | hecha | merge feat/l4-checkout |
| L5 | S4 | Correo de confirmación y aviso interno, con reintento programado | L4 | delegada | hecha | merge feat/l5-correos |
| L6a | S4 | Panel (Filament): tours, categorías, precios con historial y amortización, salidas con generación en lote, advertencias, recomendados, auditoría | L3 | delegada (en paralelo con L4) | hecha | merge feat/l6a-admin-core |
| L6b | S4 | Panel: reservas, reembolsos, reprogramación, exportación CSV | L4, L6a | delegada | pendiente | |
| L6c | S4 | **CMS ligero (ADM-24 a ADM-27)**: migraciones `page`, `page_traduccion` y `site_setting`, editor de páginas y ajustes, sitio público leyendo de la base con respaldo en los archivos de traducción, y gestión del equipo | L6a | delegada | pendiente | |
| L5b | S4 | Ticket digital: resumen de reserva del pago, página de confirmación y correo con el mismo diseño | L5 | delegada | hecha | merge feat/l5b-ticket |
| L8a | S4 | Experiencia de reserva: calendario de fechas, horas como botones, popup al agregar al carrito y contador en vivo | L2 | delegada | en curso (`feat/l8a-booking-ux`) | |
| L8b | S4 | Cuenta del cliente: redirección al inicio, teléfono en la cuenta, nuevo diseño con modal de contraseña y "Mis reservas" | L3, L5b | delegada | en curso (`feat/l8b-customer-account`) | |
| L8c | S4 | Añadir al calendario (CAL-1): archivo `.ics` y enlace de Google Calendar en la confirmación, el detalle de reserva y el correo | L5b | delegada | en curso (`feat/l8c-calendar`) | |
| L7 | S2 | Guía y archivos de despliegue a cPanel, cron y comprobación de límites | L0 | delegada | pendiente | |

## Log

- L1 (2026-11-26, usuario): "solo contamos con un vps con cpanel, se podria realizar las configuraciones ahi o migrarar de tecnologia a laravel?"
- L2 (2026-11-26, usuario): "no tengo acceso root; nada de informacion del vps mas que ram 15.44% y disk al 25%; sistema linux; node v22.23.5, php 8.4.28 y ofrece mysql"
- L3 (2026-11-26, usuario): eligió "Migrar a Laravel (Recomendado)".
- L4 (2026-11-26, usuario): "mejor en otro repositorio, asi podemos mandar lo trabajado y que ahi parta de cero, sube un nivel cd .. y crea https://github.com/B3lik0/tours.git" y "si, copia lo base que tenemos". Se creó la carpeta `C:\xampp\htdocs\tours`, conectada a ese remoto, con el PRD adaptado a Laravel, `AGENTS.md` y este plan. El remoto estaba vacío y es público; no se ha subido nada.
- L6 (2026-11-26, usuario): "mejor con docker para las pruebas, para no herrar, de resto adelante, procura crear tareas para workers de opencode con las skills de orca". Decisión: entorno local y pruebas con Docker (PHP 8.4, MySQL 8), no el XAMPP local (PHP 8.5 local difiere del 8.4 de producción). El repo `tours` ya estaba registrado en Orca.
- L5 (2026-11-26): del prototipo Node se conoce: Stripe de prueba acepta MXN y USD; la API actual exige `allowed_payment_method_types` y no `payment_method_types`; la CLI de Stripe pide `--events`; el cupo se calcula con bloqueo de fila, bloqueos de 35 minutos y sesión de Stripe de 30; el pago tardío sin cupo se reembolsa solo.
- L7 (2026-11-26): L0 hecha por worker OpenCode en `feat/l0-base` (Laravel 13.44.1, Livewire 4.4.10, PHP 8.4.28 en Docker, pruebas contra MySQL: 2 pasan). Puertos locales por conflicto con otro proyecto: web 127.0.0.1:8090, MySQL 127.0.0.1:3308 (`WEB_PORT`, `DB_FORWARD_PORT`). Verificado por el coordinador: pruebas y HTTP 200. Incidente: el worker paró brevemente los contenedores de `presupuestos` antes de recibir la orden de no tocarlos; quedaron arriba de nuevo. Futuros specs deben prohibirlo explícitamente.
- L8 (2026-11-26): L1 hecha por worker OpenCode en `feat/l1-data-model` (6 migraciones, 34 modelos, seeders idempotentes con 3 tours demo, 14 pruebas verdes; verificado por el coordinador en stack aislado `-p tours_l1`). Supuestos del worker: pivote `tour_idioma`, FKs `*_codigo`, salidas demo desde mañana. Pendiente de decidir: `order.stripe_session_id` único y anulable.
- L9 (2026-11-26, usuario): "tambien contemplamos la parte de la gestion como un CMS?" y, tras verificar que el PRD solo cubría el contenido del tour, "si claro, amplica el L6 o el @docs/PRD.md para ello". Se agregó al PRD el CMS ligero (ADM-24 a ADM-28, entidades `page`, `page_traduccion`, `site_setting`) y se amplió L6. L2 deja las páginas legales y de contacto como textos provisionales en archivos de traducción; L6 las pasa a la base.
- L10 (2026-11-26): L2 (64 pruebas) y L3 (61) hechas por workers OpenCode en paralelo y mergeadas sin conflictos; integración: `require auth.php` en `routes/web.php`; suite completa 111 pruebas verdes, `/es`, `/en`, login y registro responden 200. Notas: las pruebas de L3 necesitan ese `require`; `SetAuthLocale` de L3 es redundante con `SetLocale` de L2 (unificar luego); L2 usa "adulto" = `age_from` >= categoría de referencia; el contador del carrito se actualiza al navegar; el stack local en Windows responde lento (~8 s por página, bind mount). Falta decidir en el PRD 6.4: carrito en sesión de servidor.
- L11 (2026-11-26, usuario): "dale". Se lanzan L4 y L6a en paralelo (workers OpenCode, worktrees `l4-checkout` y `l6a-admin-core`, stacks `tours_l4` y `tours_l6a`). L6 se divide en L6a (núcleo), L6b (reservas y reembolsos, tras L4) y L6c (CMS y equipo, tras L6a). Los workers no tienen claves de Stripe: las pruebas usan una pasarela falsa y firmas locales; la prueba real con Stripe en modo de prueba la hace el coordinador con las claves del usuario. Filament v5 se instala solo si resuelve con Laravel 13 y Livewire 4. Corrección L10: el encabezado público no distinguía sesión (fix/encabezado-sesion, 114 pruebas).
- L12 (2026-11-27, usuario): "retoma el trabajo, revisa o diles a los workers que continuen". L4 hecha por un worker de continuación (173 pruebas, pasarela falsa de Stripe, sin claves en el diff) y mergeada. Hueco encontrado: `estado_order_item` no tenía estado pendiente y L4 guardaba los ítems sin pagar como `cancelado`; se agregó `pendiente` al catálogo (CatalogSeeder: hay que correr el seeder de catálogos al desplegar) y `pagada_sin_cupo` los pasa a `cancelado`. Pendiente: prueba real con Stripe en modo de prueba (claves del usuario en .env) y teléfono del usuario (la tabla `users` no tiene teléfono).
- L13 (2026-11-27, usuario): "no vale la pena para el MVP, asi que dejalo fuera por ahora" (sobre añadir el ticket al calendario y a Apple Wallet); anotado en la Fase 2 del PRD. Otras decisiones del día: los workers no levantan Docker ni commitean (corren sus pruebas con el PHP del host contra el MySQL compartido `tours-db-1`, base `tours_test_<tarea>`, usuario `tours_worker`, y `APP_ENV=testing` obligatorio porque la máquina define `APP_ENV=development`); el diseño de ticket para el resumen de reserva, la página de confirmación y el correo es la tarea L5b. L5 hecha y mergeada (206 pruebas verdes; envío real a ZeptoMail comprobado). Pendiente: verificar y mergear L6a.
- L14 (2026-11-27): L6a (panel Filament v5) mergeada: 255 pruebas verdes con `intl` cargado. Para correr pruebas en el host con el panel hace falta `intl`: `php -d extension=intl vendor/bin/phpunit` (`artisan test` lanza un PHP hijo que no hereda el `-d`) o activar `extension=intl` en `C:\xampp\php\php.ini`. Tras instalar hay que correr `php artisan filament:assets` (los assets generados no se versionan). `composer.lock` se regeneró en el merge (L4 + L6a). Próximo: L5b (ticket, en curso), L6b (reservas y reembolsos), L6c (CMS y equipo), L7 (despliegue).
- L15 (2026-11-27, usuario): "quiero lo del calendario para el MVP". Cambia la decisión L13: el calendario (Google Calendar y `.ics`, sin cuentas ni certificados) entra al MVP como CAL-1; Apple Wallet (`.pkpass`) sigue en la Fase 2. Anotaciones del usuario sobre la UX (calendario de fechas, popup, teléfono en la cuenta, cuenta en dos columnas, "Mis reservas") agrupadas en L8a y L8b. Pendiente para después: cancelación por el cliente y voucher PDF.
