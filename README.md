# Financing — Panel de Presupuesto

Aplicación Laravel + Blade + Tailwind con PostgreSQL en Docker.

Incluye:
- **Inicio de sesión** (autenticación nativa de Laravel, sin registro público; app de un solo usuario)
- **Presupuesto planificado** (ingreso + sliders por subcategoría), guardado automático al cambiar
- **Presupuestos por mes** con selector e **historial mensual**
- **Libro de gastos** (transacciones individuales con fecha) y **detalle de cada gasto**

## Pantallas

| Pantalla | Ruta | Vista |
|----------|------|-------|
| Iniciar sesión | `GET /login` | `resources/views/auth/login.blade.php` |
| Inicio (resumen del mes) | `GET /` | `resources/views/mobile/home.blade.php` |
| Mis gastos — Categorías | `GET /gastos?tab=categorias` | `resources/views/mobile/expenses.blade.php` |
| Mis gastos — Facturas | `GET /gastos?tab=facturas` | `resources/views/mobile/expenses.blade.php` |
| Detalle de gasto | `GET /gastos/{id}` | `resources/views/mobile/expense-show.blade.php` |
| Historial mensual | `GET /historial` | `resources/views/mobile/history.blade.php` |
| Más (mes, ingreso, sliders, cerrar sesión) | `GET /mas` | `resources/views/mobile/more.blade.php` |
| Formularios (modales): carga automática, carga manual, ingreso | — | `resources/views/mobile/partials/modals.blade.php` |

Menú inferior con 4 pestañas: Inicio, Mis gastos, Historial y Más.

Funciones de IA (Google Gemini, solo en el servidor): botón **Sugerir categoría con IA** en los modales de carga manual y automática, y sección **Consejos de ahorro con IA** en la pantalla Más.

## Inicio de sesión y usuario demo

- Todas las rutas de la app requieren sesión (`auth`). Sin sesión se redirige a `/login`; las peticiones JSON reciben 401.
- `POST /login` tiene límite de 5 intentos por minuto (correo + IP) y responde 429 al superarlo. La sesión se regenera al entrar y se invalida al salir (`POST /logout`).
- No hay registro público. El usuario se crea con `Database\Seeders\DemoUserSeeder` (lo llama `DatabaseSeeder`), que lee del entorno:

```env
DEMO_USER_EMAIL=
DEMO_USER_NAME=
DEMO_USER_PASSWORD=
```

  Si falta alguna, el seeder no hace nada. Si el correo ya existe, actualiza nombre y contraseña. No se versionan credenciales.

```bash
php artisan db:seed --class=Database\\Seeders\\DemoUserSeeder
```

## Requisitos

- Docker Desktop en ejecución (Docker Compose v2)
- PHP 8.4+ en la imagen (Laravel 13)
- (Opcional en el host) Node.js 22+ para reconstruir assets con Vite

## Arranque rápido

```bash
# 1. Variables de entorno
cp .env.example .env
php artisan key:generate

# 2. Construir assets frontend (necesario porque el código se monta como volumen)
npm install
npm run build

# 3. Levantar contenedores (Nginx + PHP-FPM + PostgreSQL)
docker compose up -d --build
```

La app queda en **http://localhost:8080**

Al iniciar, el contenedor `app` espera a PostgreSQL, ejecuta `migrate` y `db:seed`.

### Solo PostgreSQL (desarrollo local con `php artisan serve`)

```bash
docker compose up -d postgres
# En .env: DB_HOST=127.0.0.1
php artisan migrate --seed
npm run dev
php artisan serve
```

## Libro de gastos y facturas

En el panel puedes:
1. Subir una **factura** (JPG, PNG o PDF).
2. El sistema lee el documento (OCR / texto PDF) y sugiere el **total** en COP.
3. Revisas categoría, fecha y monto, y registras el gasto.
4. La factura queda guardada en el disco **privado** (`storage/app/private/invoices`) y solo se ve con sesión iniciada, en `GET /facturas/{id}`.

Requiere Tesseract y Poppler en el contenedor `app` (ya incluidos en el Dockerfile).


## API interna (JSON, requiere sesión)

| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/budgets/{year}/{month}` | Redirige al inicio de ese mes |
| PUT | `/budgets/{year}/{month}` | Actualiza ingreso + allocations (422 con errores por campo) |
| POST | `/budgets/{year}/{month}/transactions` | Crea un gasto (422 con errores por campo) |
| DELETE | `/transactions/{id}` | Elimina un gasto y su factura privada |
| POST | `/invoices/parse` | Lee una factura y sugiere el total |
| GET | `/facturas/{id}` | Descarga/visualiza la factura (privada) |

## Funciones de IA (Google Gemini)

- **Sugerir categoría** (`POST /ia/categoria`): usa la descripción del gasto y, si hay factura, el texto OCR recortado y sin números largos ni correos. Nunca se envía la imagen. El servidor valida que el id devuelto exista.
- **Consejos de ahorro** (`GET /ia/consejos/{año}/{mes}`): solo cifras agregadas del mes (sin notas, facturas ni rutas); 3 a 5 consejos con aviso de "Generado por IA".
- Modelo por defecto: `gemini-3.8-flash` (cámbialo con `GEMINI_MODEL`). Endpoint `generateContent` con la clave en el encabezado `x-goog-api-key`.
- Sin clave o ante cualquier falla la app sigue funcionando y muestra un mensaje amable. Límite: 10 solicitudes por minuto por usuario.

```env
GEMINI_API_KEY=        # clave de https://aistudio.google.com/apikey (nunca en git)
GEMINI_MODEL=gemini-3.8-flash
GEMINI_TIMEOUT=15
GEMINI_THINKING_LEVEL=LOW
```

`docker-compose.yml` pasa estas variables al contenedor leyéndolas del `.env` del proyecto. Detalle de prompts, datos enviados y límites: `docs/informe/ia.md`.

## Seguridad

- Autenticación nativa de Laravel con límite de intentos, regeneración de sesión y cierre de sesión.
- Facturas en disco privado servidas por una ruta autenticada que verifica que el archivo exista (404 si no).
- La lectura de facturas no devuelve líneas de depuración ni guarda copias en `invoice-debug`. Los errores se responden con un mensaje genérico y se registran con `Log::error` sin nombre de archivo ni contenido.
- **Para la demo o el APK publicado:** `APP_ENV=production` y `APP_DEBUG=false`. `docker-compose.yml` ahora lee `APP_DEBUG` del `.env` con `false` por defecto (`${APP_DEBUG:-false}`); en desarrollo local pon `APP_DEBUG=true` en tu `.env`.
- La clave de Gemini solo existe en el servidor (`.env`), viaja por encabezado y no se registra en logs.

### Facturas antiguas (antes de esta versión)

Las facturas subidas antes quedaron en `storage/app/public/invoices` (accesibles por `/storage/...`). La app ya no las sirve desde ahí: hasta copiarlas, su detalle responde 404. Para copiarlas al disco privado:

```bash
php artisan invoices:copy-to-private --dry-run   # ver qué se copiaría
php artisan invoices:copy-to-private             # copiar (no borra los originales)
```

O a mano: copiar `storage/app/public/invoices/*` a `storage/app/private/invoices/`. Luego, si se decide, borrar los originales públicos manualmente.

## App Android (APK con Capacitor)

La app móvil es un APK hecho con **Capacitor 8.7.1** que abre este mismo servidor Laravel en un WebView (`server.url`). El servidor debe estar encendido y accesible desde el celular (misma WiFi).

```powershell
$env:CAP_SERVER_URL = 'http://192.168.X.X:8080'   # IP del PC en la WiFi
npm run cap:network                              # HTTP permitido solo para ese host
npx cap sync android                             # ver nota de Windows en docs/informe/apk-capacitor.md
cd android; .\gradlew.bat assembleDebug           # -> android/app/build/outputs/apk/debug/app-debug.apk
adb install -r app\build\outputs\apk\debug\app-debug.apk
```

- `appId` `co.edu.financing.app`; minSdk 24, targetSdk/compileSdk 36; AGP 8.13.0, Gradle 8.14.3, JDK 21.
- Requiere Android SDK (command-line tools) con `platforms;android-36`, `build-tools;35.0.0` y `platform-tools`, y `ANDROID_HOME` definido.
- Demo por HTTP: `network_security_config` limitado al host del servidor y `SESSION_SECURE_COOKIE=false`. El tráfico va sin cifrar; solo para redes de confianza.
- Si el servidor no responde se muestra `capacitor-www/index.html` ("No se pudo conectar al servidor…").

Guía completa (cambiar la IP, compilar, instalar, riesgos): `docs/informe/apk-capacitor.md`.

## Pruebas

```bash
docker run --rm -v "$PWD:/app" -w /app php:8.5-cli php vendor/bin/phpunit
```

Usan SQLite en memoria (`phpunit.xml`); no tocan la base PostgreSQL.

## Servicios Docker

| Servicio | Puerto | Rol |
|----------|--------|-----|
| `nginx` | 8080 | HTTP |
| `app` | 9000 (interno) | PHP-FPM + Laravel |
| `postgres` | 5432 | PostgreSQL 16 |

Credenciales por defecto: usuario/clave/db `financing`.

## Reconstruir assets

```bash
npm run build
# o
docker compose run --rm node
```

## Estructura de datos

- `categories` / `subcategories` — catálogo de gastos
- `budget_months` — ingreso por año/mes
- `budget_allocations` — montos planificados (sliders)
- `transactions` — gastos reales con fecha

El HTML estático `presupuesto-dashboard.html` se conserva solo como referencia.
