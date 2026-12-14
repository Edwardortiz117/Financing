// Genera android/app/src/main/res/xml/network_security_config.xml a partir de CAP_SERVER_URL.
// Permite HTTP sin cifrar SOLO hacia el host del servidor de la demo (más localhost y
// 10.0.2.2 del emulador); el resto del tráfico sigue exigiendo HTTPS.
// Uso (PowerShell):  $env:CAP_SERVER_URL = 'http://192.168.X.X:8080'; npm run cap:network
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const serverUrl = process.env.CAP_SERVER_URL || 'http://192.168.18.10:8080';

let host;
try {
    host = new URL(serverUrl).hostname;
} catch {
    console.error(`CAP_SERVER_URL no es una URL válida: ${serverUrl}`);
    process.exit(1);
}

const hosts = [...new Set([host, 'localhost', '10.0.2.2'])];
const domains = hosts
    .map((h) => `        <domain includeSubdomains="false">${h}</domain>`)
    .join('\n');

const xml = `<?xml version="1.0" encoding="utf-8"?>
<!-- Generado por scripts/cap-network-config.mjs. Demo ESEIT por HTTP en red local. -->
<!-- Riesgo: el tráfico hacia estos hosts viaja sin cifrar. Para producción usar HTTPS y borrar el domain-config. -->
<network-security-config>
    <base-config cleartextTrafficPermitted="false" />
    <domain-config cleartextTrafficPermitted="true">
${domains}
    </domain-config>
</network-security-config>
`;

const target = resolve(root, 'android/app/src/main/res/xml/network_security_config.xml');
mkdirSync(dirname(target), { recursive: true });
writeFileSync(target, xml);
console.log(`network_security_config.xml: HTTP permitido para ${hosts.join(', ')}`);
