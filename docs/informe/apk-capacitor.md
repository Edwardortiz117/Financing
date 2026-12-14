# APK con Capacitor (Fase C)

La app Android de Financing es un **cascarón nativo** hecho con Capacitor: abre el servidor
Laravel (el mismo que se ve en el navegador) dentro de un WebView. No hay una copia del
backend en el celular: **el servidor tiene que estar encendido y accesible desde el celular**.

## Versiones usadas (verificadas al compilar el 14 dic 2026)

| Componente | Versión | Dónde consta |
|---|---|---|
| Capacitor (`@capacitor/core`, `@capacitor/android`, `@capacitor/cli`) | 8.7.1 | `package.json` / `package-lock.json` |
| Android Gradle Plugin (AGP) | 8.13.0 | `android/build.gradle` |
| Gradle (wrapper) | 8.14.3 | `android/gradle/wrapper/gradle-wrapper.properties` |
| JDK | 21 (21.0.5) | `JAVA_HOME` |
| compileSdk / targetSdk | 36 / 36 | `android/variables.gradle` |
| minSdk | 24 (Android 7.0) | `android/variables.gradle` |
| Android SDK Platform | android-36 | SDK |
| Build-tools | 35.0.0 | SDK |
| Platform-tools (adb) | 37.0.3 | SDK |

¿Por qué Capacitor 8 y no 9? Capacitor 9 (la `latest` de npm en esta fecha) exige Node 24, y
el PC tiene Node 22.23.5. La rama 8 (`latest-8` = 8.7.1) pide Node >= 22 y usa AGP 8.13 /
Gradle 8.14.3, que corren sobre JDK 21.

## Archivos

- `capacitor.config.js`: `appId` `co.edu.financing.app`, `appName` "Financing",
  `webDir` `capacitor-www`, `server.url` tomado de `CAP_SERVER_URL`
  (por defecto `http://192.168.18.10:8080`), `server.cleartext: true`,
  `androidScheme: 'http'` y `errorPath: 'index.html'`.
  Es `.js` (no `.json`) para poder leer la variable de entorno; no se usa `.ts` porque
  exigiría instalar TypeScript.
- `capacitor-www/index.html`: página de respaldo "No se pudo conectar al servidor…".
- `scripts/cap-network-config.mjs` (`npm run cap:network`): genera
  `android/app/src/main/res/xml/network_security_config.xml` con el host de `CAP_SERVER_URL`.
- `android/`: proyecto nativo generado por `npx cap add android` (se versiona; los builds no,
  por `android/.gitignore` que genera Capacitor).

## Tráfico HTTP sin cifrar (solo demo)

El servidor de la demo corre por HTTP en la red local, y Android bloquea HTTP por defecto
desde Android 9. Se resolvió con un `network_security_config` **limitado**:

- `base-config cleartextTrafficPermitted="false"`: todo lo demás exige HTTPS.
- `domain-config cleartextTrafficPermitted="true"` solo para el host de `CAP_SERVER_URL`,
  `localhost` y `10.0.2.2` (emulador).
- Referenciado en `AndroidManifest.xml` con `android:networkSecurityConfig`.

`server.cleartext: true` de Capacitor además añade `android:usesCleartextTraffic="true"` al
manifiesto final; en Android 7.0+ (minSdk 24) esa marca se ignora cuando existe un
`network_security_config`, así que manda la configuración limitada.

**Riesgo:** en esa red la sesión, la contraseña del login y las facturas viajan sin cifrar; quien
esté en la misma WiFi podría leerlas. Es aceptable solo para una demo en una red de confianza.
Para publicar: servidor con HTTPS, quitar el `domain-config`, `server.cleartext: false` y
`SESSION_SECURE_COOKIE=true`.

## Sesión y CSRF en el WebView

El WebView abre directamente `http://IP:8080`, así que las cookies de Laravel son de primera
parte y el token CSRF de los formularios Blade funciona igual que en el navegador. Requisito:
`SESSION_SECURE_COOKIE=false` (o sin definir) en la demo HTTP; con `true` el navegador no
guarda la cookie de sesión por HTTP y el login falla con 419. Está documentado en `.env.example`.

## Cambiar la IP del servidor

La IP del PC en la WiFi puede cambiar (el 14 dic 2026 era `192.168.18.10`, interfaz "Wi-Fi 2").

1. Ver la IP actual (PowerShell):
   ```powershell
   Get-NetIPAddress -AddressFamily IPv4 | Where-Object InterfaceAlias -match 'Wi-Fi'
   ```
2. Definir la variable y regenerar la configuración (en la raíz del repo):
   ```powershell
   $env:CAP_SERVER_URL = 'http://192.168.X.X:8080'
   npm run cap:network
   npx cap sync android
   ```
3. Recompilar el APK (sección siguiente) e instalarlo de nuevo.

La URL queda guardada dentro del APK (`android/app/src/main/assets/capacitor.config.json`,
generado e ignorado por git), por eso hay que recompilar cada vez que cambie.

## Compilar

Requisitos: JDK 21, Android SDK (command-line tools) con `platforms;android-36`,
`build-tools;35.0.0` y `platform-tools`; variables de usuario `ANDROID_HOME` y
`ANDROID_SDK_ROOT` apuntando a `%LOCALAPPDATA%\Android\Sdk`; Node 22 y `npm install` hecho.

```powershell
cd android
.\gradlew.bat assembleDebug
```

Resultado: `android/app/build/outputs/apk/debug/app-debug.apk` (≈ 3,9 MB en la primera
compilación). La primera vez Gradle descarga su distribución y dependencias (unos 5 minutos).

## Instalar en el celular

- **Con cable (adb):** activar "Opciones de desarrollador" > "Depuración USB" y ejecutar
  `adb install -r android\app\build\outputs\apk\debug\app-debug.apk`.
- **Sin cable:** copiar el APK al celular (USB, Drive, WhatsApp…) y abrirlo; Android pedirá
  permitir "instalar apps de fuentes desconocidas".

Es un APK **de depuración** (firmado con la clave debug): sirve para la entrega y pruebas, no
para Play Store.

## Antes de abrir la app (fase D)

- Levantar el servidor (`docker compose up -d`) y comprobar que el puerto 8080 responde desde
  otro equipo de la red; puede requerir una regla de firewall de Windows para el puerto 8080.
- Celular y PC en la misma WiFi.
- `APP_DEBUG=false` para que no se vean trazas en el celular.

## Pendiente de verificar

- Abrir el APK en un celular real: login, cookies de sesión, CSRF y navegación (fase D).
- Selector de archivos del WebView: el `<input type="file">` tiene
  `accept="image/*,.pdf,application/pdf"`; si Android ofrece la cámara además de galería y
  archivos depende del WebView del equipo y no se ha probado en un dispositivo.
- La página de respaldo `errorPath` con el servidor apagado.

## Nota sobre `npx cap` en Windows

En este PC, `npm install` no deja `node_modules/signal-exit` (y otras dependencias compartidas)
porque las marca como de `@laravel/multiplex`, una dependencia opcional solo para macOS/Linux
que npm descarta en Windows. Por eso `npx cap` dentro del repo falla con
`Cannot find module 'signal-exit'`. Alternativa usada: ejecutar la CLI desde la caché de npx,
fuera del repo, y apuntarla al repo:

```powershell
# Una vez, desde una carpeta fuera del repo (descarga la CLI a la caché de npx):
cd $env:TEMP; npx --yes -p @capacitor/cli@8.7.1 cap --version
# Luego, en la raíz del repo, usar el binario de esa caché:
node "<ruta de la caché _npx>\node_modules\@capacitor\cli\bin\capacitor" sync android
```
