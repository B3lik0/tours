# tours

Sitio de reservas de tours, en Laravel, para desplegar en un VPS con cPanel.

- Requisitos del producto: [docs/PRD.md](docs/PRD.md)
- Reglas para agentes y convenciones: [AGENTS.md](AGENTS.md)
- Plan de la migración: [odd/tasks/migracion-laravel.md](odd/tasks/migracion-laravel.md)

Estado: base inicial, sin código. El prototipo en Node que valida el flujo de reserva y pago vive en el repositorio `tours-app`.

## Entorno local

Requisitos: Docker con Compose. El entorno levanta PHP 8.4 (FPM), nginx, MySQL 8 y un contenedor Node 22 bajo el perfil `tools`. Las pruebas se ejecutan contra MySQL, nunca contra SQLite.

1. Crear el archivo de entorno y levantar los servicios:

   ```sh
   cp .env.example .env
   docker compose up -d --build
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   ```

2. Instalar y compilar los recursos del front:

   ```sh
   docker compose run --rm node npm install
   docker compose run --rm node npm run build
   ```

3. Migrar la base de datos y ejecutar las pruebas:

   ```sh
   docker compose exec app php artisan migrate
   docker compose exec app php artisan test
   ```

- Sitio: http://127.0.0.1:8090
- MySQL: 127.0.0.1:3308 (usuario `tours`, contraseña `tours_dev`; bases `tours` y `tours_test`)
- Los puertos publicados se pueden cambiar con `WEB_PORT` y `DB_FORWARD_PORT` en `.env`.
- Para desarrollo del front, el servicio `node` también permite `docker compose run --rm node npm run dev`.
- Detener el entorno: `docker compose down` (agregar `-v` solo si se quiere borrar la base de datos local).

### Pruebas en paralelo

La suite completa tarda unos 11 minutos en serie. Los workers siguen usando el mismo comando de siempre (un archivo, una carpeta o un `--filter` no cambian):

```powershell
powershell -NoProfile -File scripts/phpunit-host.ps1 -TestDb tours_test_l13 tests/Feature/HomeTest.php
```

El coordinador puede correr toda la suite en serie o en paralelo. En ambos casos se respeta el mutex global, así que solo hay una corrida a la vez en la máquina:

```powershell
# Serie (el timeout por defecto de 300 s no alcanza para la suite completa)
powershell -NoProfile -File scripts/phpunit-host.ps1 -TestDb tours_test_main -All -TimeoutSeconds 1800

# Paralelo: 4 procesos por defecto; se permiten de 2 a 8
powershell -NoProfile -File scripts/phpunit-host.ps1 -TestDb tours_test_main -All -Parallel -Processes 4 -TimeoutSeconds 900
```

En paralelo, Laravel crea una base por proceso a partir de `-TestDb`: `tours_test_main_test_1`, `tours_test_main_test_2`, etc. Se crean solas cuando faltan, el esquema lo construyen los traits de siempre (`RefreshDatabase`, `DatabaseMigrations`) y se eliminan al terminar. La base recibida con `-TestDb` no se toca. Las vistas Blade compiladas van a una carpeta temporal única por corrida (`%TEMP%\tours-test-views-<id>\test_<n>`); el cache, la sesión, la cola y el correo ya son `array`/`sync`/`array`, `Storage::fake` agrega el token del proceso y las pruebas que escriben archivos usan nombres únicos.

Si una corrida paralela se mata a la mitad, pueden quedar bases `tours_test_*_test_<n>`. La siguiente corrida recrea las de los procesos que usa, pero los tokens huérfanos (por ejemplo, un `_test_6` de una corrida con 6 procesos) se borran a mano con el usuario `tours_worker`:

```powershell
php -r '$pdo = new PDO("mysql:host=127.0.0.1;port=3308", "tours_worker", "tours_dev"); foreach ($pdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN) as $db) { if (preg_match("/^tours_test_.+_test_[0-9]+$/", $db) === 1) { $pdo->exec("DROP DATABASE `" . $db . "`"); echo "Eliminada: " . $db . "\n"; } }'
```

Por seguridad, `tests/bootstrap.php` se niega a arrancar la suite, antes de tocar la base, si `DB_DATABASE` no empieza con `tours_test` o si `APP_ENV` no es `testing`; el mensaje explica cómo corregirlo (`APP_ENV=testing`, o el runner que ya lo exporta).

## Stripe local

Las claves de Stripe viven solo en el `.env` local y nunca se versionan; `.env.example` las mantiene vacías. Completa:

```sh
STRIPE_SECRET=tu_clave_secreta
STRIPE_WEBHOOK_SECRET=tu_secreto_de_firma
STRIPE_PUBLISHABLE_KEY=tu_clave_publica
```

Para recibir webhooks en local, reenvía los eventos con la CLI de Stripe usando el puerto `WEB_PORT` de tu `.env` (en el ejemplo, 8090):

```sh
stripe listen --events checkout.session.completed,checkout.session.expired,refund.failed --forward-to http://127.0.0.1:8090/stripe/webhook
```

El secreto de firma (`whsec_...`) que imprime `stripe listen` se copia en `STRIPE_WEBHOOK_SECRET`. También se puede consultar con `stripe listen --print-secret`.

Las pruebas automáticas nunca llaman a la API real: en el entorno `testing` se enlaza `FakeStripeGateway` y las firmas de los webhooks se calculan localmente con un secreto de prueba.

### Stripe en el VPS (producción)

En el servidor **no se usa `stripe listen`**: esa CLI solo reenvía eventos a una máquina local. En el VPS el webhook se registra una vez en el panel de Stripe.

1. En el Dashboard de Stripe (modo de prueba para QA, modo real para producción) ve a **Desarrolladores → Webhooks → Añadir endpoint**.
2. URL del endpoint: `https://TU_DOMINIO/stripe/webhook` (debe ser HTTPS y accesible desde internet).
3. Eventos a escuchar: `checkout.session.completed`, `checkout.session.expired` y `refund.failed`.
4. Copia el **secreto de firma** (`whsec_...`) del endpoint al `.env` del servidor como `STRIPE_WEBHOOK_SECRET`, junto con `STRIPE_SECRET` y `STRIPE_PUBLISHABLE_KEY` del mismo modo (prueba o real). No mezcles claves de prueba con un endpoint real.
5. Después de editar el `.env` en el servidor: `php artisan config:clear` (o `config:cache` si se usa caché de configuración).
6. Programador: una tarea de cron de cPanel cada minuto, `php /ruta/al/proyecto/artisan schedule:run`, necesaria para expirar bloqueos y órdenes, reintentar correos y reconciliar con Stripe.

Sin el webhook los pagos igualmente se confirman cuando el cliente vuelve a la página de éxito (se consulta la sesión a Stripe), pero **no** se procesarían las sesiones expiradas, los pagos que el cliente completa sin volver al sitio ni los reembolsos fallidos. El webhook y el cron son obligatorios en producción.


### Velocidad en Windows y recarga de PHP

En desarrollo PHP no comprueba la fecha de los archivos en cada petición (`docker/php/dev.ini`, `opcache.validate_timestamps=0`): en Windows esa comprobación sobre el bind mount hacía que cada página tardara de 4 a 10 s. La consecuencia es que **un cambio en código PHP no se ve hasta recargar PHP-FPM**:

```sh
docker compose exec app sh -c "kill -USR2 1"
```

Las vistas Blade y las traducciones se recompilan solas; solo el PHP (clases, rutas, configuración) necesita la recarga.
