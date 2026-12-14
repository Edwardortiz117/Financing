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
