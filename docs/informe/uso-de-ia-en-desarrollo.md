# Uso de IA en el desarrollo

Resumen de cómo se usó un asistente de IA (**Grok Bot, agente "SWE"**) en el análisis y en las fases A y B de este proyecto. Está escrito solo con lo que consta en las instrucciones recibidas y en los resultados de los comandos; no incluye nada que no esté registrado.

## Quién decide qué

- **Yeison** define el alcance, aprueba cada fase, elige las tecnologías, pone sus propias credenciales y hace los commits. Las instrucciones que llegaron al asistente prohibían explícitamente commit, push, pull, fetch, stash, reset y merge (solo se permitían `git status`, `git diff` y `git log`, más crear la rama `feature/apk-eseit`).
- El asistente propone, implementa dentro del alcance aprobado, ejecuta pruebas y reporta qué verificó y qué no.

## Cronología

1. **Análisis de solo lectura del repositorio (2026-12-14).** Instrucción: revisar el proyecto sin modificar, crear ni borrar nada, sin instalar dependencias, sin imprimir secretos y declarando "no verificado" lo que no se pudiera comprobar. Resultado: informe con qué hace la app, stack, pantallas, ausencia de IA y de autenticación, riesgos y checklist contra la consigna de ESEIT.
2. **Cambio de alcance.** Yeison decidió no migrar a low-code y mantener el código; el objetivo pasó a ser un APK instalable. El asistente propuso Capacitor cargando la web desplegada, y un plan por fases que Yeison aprobó.
3. **Fase A (login, pantallas, formularios, seguridad mínima, pruebas).** Instrucciones: autenticación nativa de Laravel sin paquetes, detalle de gasto, historial mensual, errores 422 por campo, confirmación al eliminar, facturas privadas, quitar `debug_lines` y copias de depuración, usuario demo desde variables de entorno (sin inventar credenciales), pruebas con SQLite en memoria, Pint y `npm run build`. Resultado reportado: 39 pruebas en verde en Docker (`php:8.5-cli`); Yeison hizo el commit `4621ed9`.
4. **Fase B (IA con Google Gemini).** Yeison escogió "Google Gemini Flash" y colocó él mismo `GEMINI_API_KEY` en su `.env`. Instrucciones: no leer ni imprimir la clave, usar el cliente HTTP de Laravel sin dependencias nuevas, verificar el nombre del modelo y el endpoint en la documentación oficial, enviar solo datos agregados para los consejos, tratar fallas con mensajes amables, pruebas con `Http::fake`, y como máximo una prueba de humo real.

## Decisiones tomadas durante el trabajo

| Decisión | Motivo |
|---|---|
| Modelo `gemini-3.8-flash` como valor por defecto | Es el modelo estable más reciente con nombre "Flash" en la documentación oficial consultada; configurable con `GEMINI_MODEL`. |
| Clave en encabezado `x-goog-api-key` | Indicado en las instrucciones y en la documentación; evita que quede en URLs o registros. |
| El texto OCR se guarda en la sesión del servidor | Así el navegador no reenvía contenido de facturas y se puede recortar y limpiar en un solo lugar. |
| Consejos solo con cifras agregadas | Requisito de privacidad dado por Yeison: sin facturas ni descripciones. |
| No ejecutar el comando de copia de facturas antiguas | Necesita leer la base PostgreSQL y el contenedor `php:8.5-cli` no tiene `pdo_pgsql`; Yeison indicó dejarlo para la fase D con Docker Compose. |
| No borrar ni mover las 8 copias de `invoice-debug` | Orden expresa de Yeison; solo se verificó que git las ignora. |

## Qué revisó una persona y qué no

- **Consta en las instrucciones:** Yeison aprobó el plan y cada fase, eligió el modelo, puso la clave, decidió sobre las facturas antiguas y las copias de depuración, y hizo el commit de la fase A.
- **No consta:** una revisión línea por línea del código generado por el asistente. Lo que sí hay son verificaciones automáticas (pruebas, Pint, build), cuyos resultados exactos están en el reporte de cada fase.
- **Sin verificar por nadie hasta ahora:** el comportamiento en un navegador o celular real y la respuesta real de Gemini (la única prueba de humo terminó en timeout; ver `docs/informe/ia.md`).

## Límites del uso de IA

El asistente no tuvo acceso al valor de la clave de Gemini ni al `.env`; la clave solo se leyó dentro del contenedor durante la prueba de humo, sin imprimirla. Tampoco hizo llamadas a Gemini en las pruebas automáticas. Los textos de este documento deben ser revisados por Yeison antes de entregarlos como parte del informe.
