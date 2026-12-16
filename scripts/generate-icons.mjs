import { mkdir } from 'node:fs/promises';
import sharp from 'sharp';

const source = 'resources/icons/icon.svg';

await mkdir('public/icons', { recursive: true });

const targets = [
    ['public/icons/icon-192.png', 192],
    ['public/icons/icon-512.png', 512],
    ['public/icons/icon-maskable-512.png', 512],
    ['public/icons/apple-touch-icon.png', 180],
];

for (const [file, size] of targets) {
    await sharp(source, { density: 384 }).resize(size, size).png().toFile(file);
    console.log(`dibuat: ${file}`);
}