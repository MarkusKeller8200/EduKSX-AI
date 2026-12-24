// Icon von EduKSX-AI aus @eduksx/ui übernehmen – dieses Repo hält keine eigenen
// Kopien (KONZEPT-MARKE §6 in EduKSX-UI). Erzeugt die Dateien mit festen Pfaden (Favicon, Web-Manifest); sie stehen in
// .gitignore. Aufruf: node scripts/eduksx-icons.mjs (läuft vor «build» und «dev»).
import { copyFileSync, mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const icons = resolve(root, 'node_modules/@eduksx/ui/icons');

// Kachel dunkel: auf hellen und dunklen Tab-Leisten gut sichtbar
const files = [
    ['ico/eduksx-ai.ico', 'public/favicon.ico'],
    ['svg/eduksx-ai-tile-dark.svg', 'public/favicon.svg'],
    ['png/192/eduksx-ai-tile-dark.png', 'public/apple-touch-icon.png'],
    ['png/192/eduksx-ai-tile-dark.png', 'public/icon-192.png'],
    ['png/512/eduksx-ai-tile-dark.png', 'public/icon-512.png'],
    ['png/512/eduksx-ai-maskable-dark.png', 'public/icon-maskable-512.png'],
];

for (const [source, target] of files) {
    const path = resolve(root, target);
    mkdirSync(dirname(path), { recursive: true });
    copyFileSync(resolve(icons, source), path);
}
console.log(
    `EduKSX-Icons aus @eduksx/ui → ${files.map(([, target]) => target).join(', ')}`,
);
