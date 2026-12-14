// Configuración de Capacitor (Fase C, APK ESEIT).
// La app nativa es un "cascarón" que abre el servidor Laravel en un WebView.
// La URL del servidor sale de la variable de entorno CAP_SERVER_URL al ejecutar
// `npx cap sync android`; si no existe, se usa el valor por defecto de abajo.
// Cambiar la IP: ver docs/informe/apk-capacitor.md.
const serverUrl = process.env.CAP_SERVER_URL || 'http://192.168.18.10:8080';

const config = {
    appId: 'co.edu.financing.app',
    appName: 'Financing',
    // Carpeta mínima versionada con un index.html de respaldo (sin conexión).
    webDir: 'capacitor-www',
    server: {
        url: serverUrl,
        // Demo en red local por HTTP (sin TLS). Ver riesgos en docs/informe/apk-capacitor.md.
        cleartext: true,
        androidScheme: 'http',
        errorPath: 'index.html',
    },
    android: {
        allowMixedContent: false,
    },
};

// package.json usa "type": "module"; la CLI de Capacitor carga este archivo con
// require(), por eso se exporta también como "module.exports" (require(esm) de Node 22).
export { config as 'module.exports' };
export default config;
