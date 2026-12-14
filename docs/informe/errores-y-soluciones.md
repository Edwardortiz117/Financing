# Errores y soluciones — Fase A (rama `feature/apk-eseit`)

Registro breve para el informe técnico. Fecha: 2026-12-14.

| # | Problema encontrado | Causa | Solución |
|---|---------------------|-------|----------|
| 1 | Cualquiera con la URL podía ver y modificar todos los datos | No había autenticación; ninguna ruta usaba `auth` | Login nativo de Laravel (`AuthController`), todas las rutas bajo `auth`, `throttle:login` (5/min por correo+IP), regeneración de sesión y logout |
| 2 | No existía forma segura de crear el usuario | No hay registro y no se deben versionar credenciales | `DemoUserSeeder` lee `DEMO_USER_*` del entorno y no hace nada si faltan |
| 3 | Facturas accesibles públicamente en `/storage/invoices/...` | Se guardaban en el disco `public` | Se guardan en el disco `local` (privado) y se sirven por `GET /facturas/{id}` con sesión; 404 si el archivo no existe |
| 4 | Copias de cada factura analizada en `storage/app/private/invoice-debug` | Código de depuración en `InvoiceController::parse` | Se eliminó la copia; los 8 archivos ya existentes se dejaron intactos para que el responsable decida |
| 5 | `debug_lines` y `$e->getMessage()` llegaban al navegador | Respuesta de depuración en `InvoiceController` | Respuesta sin `debug_lines`; mensaje genérico y `Log::error` solo con clase de excepción, tipo MIME y tamaño |
| 6 | Los errores 422 no se mostraban: solo "No se pudo registrar el gasto." | El JS trataba todo error como genérico | `actions.js` muestra el primer error de cada campo bajo su input (`aria-invalid`), con mensajes en español definidos en los controladores |
| 7 | Validación sin mensajes en español | El proyecto no tiene carpeta `lang/` | Mensajes personalizados en cada `validate()` (sin agregar paquetes de traducción) |
| 8 | Borrar un gasto no pedía confirmación | Botón directo | `window.confirm` en la lista y `form[data-confirm]` en el detalle |
| 9 | `PUT /budgets/{year}/{month}` aceptaba cualquier año | Faltaba la validación que sí tenía `show` | Se añadió `abort_unless($year >= 2000 && $year <= 2100, 404)` |
| 10 | Con la nueva URL privada, el visor no sabía si la factura era PDF | `isPdfFile` miraba la extensión de la URL | `openInvoiceModal` recibe la bandera `invoice_is_pdf` del servidor |
| 11 | Las pruebas dependían de `public/build` | `@vite` exige el manifest | `withoutVite()` en `tests/TestCase.php` |
| 12 | PHP local de Windows sin `pdo_sqlite` | Extensión no habilitada | Las pruebas se ejecutaron en Docker `php:8.5-cli`, que sí la trae |
| 13 | `ExampleTest` esperaba 200 en `/` | Ahora `/` exige sesión | Se ajustó para esperar redirección a `/login` |
| 14 | Facturas antiguas en el disco público dejarían de verse | Cambio de disco | Comando opcional `invoices:copy-to-private` (copia, no borra); documentado en el README |

## Fase B — IA con Google Gemini

| # | Problema encontrado | Causa | Solución |
|---|---------------------|-------|----------|
| 15 | `docker-compose.yml` forzaba `APP_DEBUG: "true"` (tenía prioridad sobre `.env`) | Valor fijo para desarrollo | Ahora `${APP_DEBUG:-false}`: seguro por defecto y configurable desde `.env` |
| 16 | La clave de Gemini podía no llegar al contenedor | `compose` solo pasaba variables listadas | Se añadieron `GEMINI_API_KEY`, `GEMINI_MODEL`, `GEMINI_TIMEOUT` y `GEMINI_THINKING_LEVEL` con `${VAR:-valor}` (compose las lee del `.env`); `clear_env = no` en PHP-FPM ya las deja visibles |
| 17 | Dudas sobre el nombre vigente del modelo Flash | La documentación lista Gemini 3.x y 4 | Se verificó en ai.google.dev: `gemini-3.8-flash` (estable) como defecto, configurable |
| 18 | El texto OCR no debía viajar al navegador ni reenviarse | Se necesitaba para sugerir categoría | `/invoices/parse` lo guarda recortado en la sesión del servidor; el cliente solo envía `use_invoice` |
| 19 | El modelo puede devolver ids o textos inválidos | La salida de un LLM no es de confianza | Esquema JSON + validación: el id debe existir en la BD y los consejos se filtran, se recortan y se exigen 3 a 5 |
| 20 | Las pruebas podían llamar a Gemini con la clave real del `.env` montado | El contenedor lee el `.env` del repo | `TestCase` anula la clave y usa `Http::preventStrayRequests()`; `phpunit.xml` vacía `GEMINI_API_KEY` |
| 21 | **Prueba de humo real terminó en timeout** (~18 s, `ConnectionException`) | Red del contenedor correcta (DNS y TLS ok); probable lentitud por el razonamiento por defecto (medium) del modelo | Se añadió `thinkingLevel=LOW` (documentado para `gemini-3.8-flash`) y se registra el código de cURL. Pendiente repetir la prueba con autorización de Yeison |
| 22 | El comando `invoices:copy-to-private` no se pudo ejecutar | Lee la tabla `transactions` de PostgreSQL y el contenedor `php:8.5-cli` no trae `pdo_pgsql` | Se difiere a la fase D con Docker Compose levantado; los 4 originales siguen en `storage/app/public/invoices` |
| 23 | Riesgo de versionar las 8 copias de `invoice-debug` | Archivos con datos financieros | Verificado con `git check-ignore -v` (regla `*` de `storage/app/private/.gitignore`) y `git ls-files`: ignoradas y fuera de `git status`. No se borraron |

## Fase C — APK con Capacitor

| # | Problema encontrado | Causa | Solución |
|---|---------------------|-------|----------|
| 24 | Capacitor 9 (la `latest`) no instalable | Exige Node 24; el PC tiene Node 22.23.5 | Se usó la rama 8 (`latest-8` = 8.7.1, Node >= 22), con AGP 8.13.0 / Gradle 8.14.3 sobre JDK 21 |
| 25 | `sdkmanager` no instalaba `platforms;android-36` desde PowerShell | `sdkmanager.bat` corre en CMD, que corta el argumento en el `;`; además ahora está obsoleto y delega en la nueva CLI `android`, que ignoró `--package_file` | Se usó la CLI oficial `android.exe sdk install 'platforms;android-36' 'build-tools;35.0.0'` de las command-line tools. `sdkmanager --licenses` respondió que ya no hace falta |
| 26 | `npx cap` falla con `Cannot find module 'signal-exit'` | Bug de npm: dependencias compartidas con `@laravel/multiplex` (opcional, solo macOS/Linux) se descartan en Windows | Se ejecutó la misma CLI 8.7.1 desde la caché de npx (`npx -p @capacitor/cli@8.7.1` fuera del repo). No se tocó `@laravel/multiplex` |
| 27 | La URL del servidor debía venir de una variable | `capacitor.config.json` no lee variables y `.ts` exige TypeScript | `capacitor.config.js` con `process.env.CAP_SERVER_URL`; como `package.json` es `"type": "module"` y la CLI usa `require()`, se exporta como `'module.exports'` (require de ESM en Node 22) |
| 28 | Android bloquea HTTP sin cifrar | Política por defecto desde Android 9 | `network_security_config` generado por `npm run cap:network`: HTTP solo para el host de `CAP_SERVER_URL`, `localhost` y `10.0.2.2`. `usesCleartextTraffic=true` (lo añade Capacitor) se ignora en Android 7+ cuando hay esa configuración |
| 29 | Login por HTTP fallaría con cookie segura | Con `SESSION_SECURE_COOKIE=true` la cookie no se guarda por HTTP (419) | `SESSION_SECURE_COOKIE=false` documentado en `.env.example` para la demo |

## Fase D — Demo en red local

| # | Problema encontrado | Causa | Solución |
|---|---------------------|-------|----------|
| 30 | El usuario demo no existía | El contenedor `app` se creó antes de que Yeison corrigiera el `.env`; el seeder registró "faltan DEMO_USER_*" | `docker compose up -d --build` recreó `app`; el entrypoint corrió `migrate --force` ("Nothing to migrate") y `DemoUserSeeder` (DONE). Verificado con tinker: 1 usuario y existe el del `.env` (sin imprimir la contraseña) |
| 31 | `New-NetFirewallRule` falló: "Acceso denegado." | La sesión de PowerShell del agente no es administrador | No se escaló. Yeison debe ejecutarlo en PowerShell **como administrador**: `New-NetFirewallRule -DisplayName 'Financing demo 8080' -Direction Inbound -Protocol TCP -LocalPort 8080 -Profile Private -Action Allow` |
| 32 | La red Wi-Fi está en perfil **Public** ("FML ORTIZ 5G", interfaz "Wi-Fi 2") | Configuración de Windows | No se cambió. Una regla solo `Private` no aplica en perfil Public: Yeison decide si cambia la red a Privada (Configuración > Red > Wi-Fi > Perfil de red) |
| 33 | `http://192.168.18.10:8080/login` dio timeout la primera vez desde el PC | No era el firewall: nginx registró 499 (el cliente cerró). Las respuestas tardan 6–14 s (volumen montado desde Windows en Docker Desktop) | Con timeout de 20 s: `localhost`, `127.0.0.1` y `192.168.18.10` responden 200. Compose publica `0.0.0.0:8080->80` |
| 34 | Debug activo en la demo | `.env` tenía `APP_DEBUG=true` | Yeison puso `APP_DEBUG=false`; tras `docker compose up -d --force-recreate app`, `php artisan about` muestra Debug Mode OFF |
| 35 | Llamada real a Gemini sin respuesta útil | 1.er intento: timeout a 15 s (cURL 28). Reintento con `GEMINI_TIMEOUT=45`: HTTP **503** de Google a los 5,1 s (servicio no disponible/sobrecargado) | La app respondió el mensaje amable ("No pude sugerir una categoría…") y registró solo operación y status. No se hicieron más intentos (límite autorizado: uno + un reintento) |
| 36 | Las pruebas escriben en el `storage/logs/laravel.log` real | La suite monta el repo; aparecen líneas `testing.WARNING` | Solo ruido de log (respuestas falsas de `Http::fake`); pendiente aislar el log de pruebas si se quiere |

## Versiones de PHP (8.3 / 8.4 / 8.5)

- `composer.json` declara `"php": "^8.3"` y **no** tiene `config.platform` (su `config` solo trae `optimize-autoloader`, `preferred-install`, `sort-packages` y `allow-plugins`).
- `composer.lock` se resolvió con PHP >= 8.4: 16 paquetes Symfony 8.1 (`symfony/console`, `http-kernel`, `http-foundation`, `routing`, etc.) exigen `php >=8.4.1`. **En la práctica el lock no instala en PHP 8.3**, aunque `composer.json` diga `^8.3`.
- La imagen real es `php:8.4-fpm-bookworm` (Dockerfile); dentro del contenedor `app`: PHP 8.4.28, y `composer check-platform-reqs --lock` da `php 8.4.28 success` y todas las extensiones en success.
- Las pruebas se corrieron en `php:8.5-cli`: los paquetes del lock admiten 8.5 (ninguno pone techo por debajo) y la suite pasa (59 pruebas). Sirve como verificación de compatibilidad hacia arriba, no es el runtime de la demo.
- Recomendación (no aplicada, decide Yeison): subir `composer.json` a `"php": "^8.4"` o fijar `config.platform.php = 8.4.1` para que la restricción declarada coincida con el lock y con la imagen.
