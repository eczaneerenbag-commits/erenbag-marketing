// Shorts stüdyosunu tek, kendi kendine yeten bir HTML dosyasına derler (yazı tipleri ve betik içinde).
// Kullanım: npm run studyo:derle
import { build } from 'esbuild';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const kok = dirname(fileURLToPath(import.meta.url));
const nm = join(kok, '../../node_modules');
const latin =
    'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD';
const latinExt =
    'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF';
const yuz = (aile, dosya, agirlik, aralik) =>
    `@font-face{font-family:"${aile}";font-display:block;font-weight:${agirlik};src:url(data:font/woff2;base64,${readFileSync(join(nm, dosya)).toString('base64')}) format("woff2");unicode-range:${aralik}}`;

const fontlar = [
    yuz(
        'Space Grotesk',
        '@fontsource/space-grotesk/files/space-grotesk-latin-700-normal.woff2',
        700,
        latin,
    ),
    yuz(
        'Space Grotesk',
        '@fontsource/space-grotesk/files/space-grotesk-latin-ext-700-normal.woff2',
        700,
        latinExt,
    ),
    yuz(
        'Inter Variable',
        '@fontsource-variable/inter/files/inter-latin-wght-normal.woff2',
        '100 900',
        latin,
    ),
    yuz(
        'Inter Variable',
        '@fontsource-variable/inter/files/inter-latin-ext-wght-normal.woff2',
        '100 900',
        latinExt,
    ),
].join('\n');

const sonuc = await build({
    entryPoints: [join(kok, 'studyo.ts')],
    bundle: true,
    minify: true,
    format: 'iife',
    target: 'es2022',
    write: false,
    legalComments: 'none',
});
const betik = sonuc.outputFiles[0].text.replace(/<\/script/gi, '<\\/script');
const sayfa = readFileSync(join(kok, 'sayfa.html'), 'utf8')
    .replace('/*FONTLAR*/', fontlar)
    .replace('<!--BETIK-->', `<script>${betik}</script>`);
mkdirSync(join(kok, 'dist'), { recursive: true });
writeFileSync(join(kok, 'dist/shorts-studyosu.html'), sayfa);
console.log(
    `dist/shorts-studyosu.html · ${(sayfa.length / 1024).toFixed(0)} KB`,
);
