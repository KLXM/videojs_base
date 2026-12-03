// Builds ../dist from src/videojs.js: ESM with code splitting (providers load on demand), minified, licences kept.
import { build } from 'esbuild';
import { cspPatches } from './csp-patches.mjs';
import { rmSync, mkdirSync, copyFileSync } from 'node:fs';

const out = new URL('../dist/', import.meta.url).pathname;
rmSync(out, { recursive: true, force: true });
mkdirSync(out, { recursive: true });

await build({
    entryPoints: { videojs: 'src/videojs.js' },
    outdir: out,
    bundle: true,
    splitting: true,
    format: 'esm',
    minify: true,
    target: ['es2022'],
    chunkNames: 'chunks/[name]-[hash]',
    legalComments: 'linked',
    loader: { '.css': 'text' },
    logLevel: 'info',
    plugins: [cspPatches()], // strict CSP: no <style>/style="" from Video.js, see csp-patches.mjs
});
// Stylesheet: only our layout and theme bridge – the skins bring their own CSS (tested: identical without the
// 170 KB skin sheets), aspect-ratio classes reserve the space before the elements upgrade
copyFileSync(new URL('src/videojs.css', import.meta.url), out + 'videojs.css');
