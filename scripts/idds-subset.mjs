#!/usr/bin/env node
/**
 * Membuat subset CSS IDDS untuk TemaSingkawang.
 *
 * `@idds/vue/index.css` berukuran sekitar 300 KB dan memuat reset global
 * (body, button, input), tema merek instansi lain, mode gelap, serta gaya
 * semua komponen. Portal ini hanya memakai sebagian kecil. Skrip ini
 * mengambil: token (`:root` dan `[data-theme=light]`) dan komponen yang
 * terdaftar di COMPONENTS, serta @keyframes yang dirujuk. Sisanya dibuang,
 * termasuk @import Google Fonts.
 *
 * Pemakaian:
 *   npm run idds:subset           tulis resources/js/Themes/TemaSingkawang/idds.css
 *   npm run idds:subset -- --check  gagal bila berkas di repo tidak sama dengan hasil
 *
 * Menambah komponen IDDS ke tema: tambahkan awalan kelasnya di COMPONENTS
 * (mis. 'accordion' untuk `.ina-accordion*`), jalankan ulang, lalu commit hasilnya.
 */
import { readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const COMPONENTS = ['badge'];
const TOKEN_SELECTORS = new Set([':root', '[data-theme=light]']);
const OUTPUT = new URL(
    '../resources/js/Themes/TemaSingkawang/idds.css',
    import.meta.url,
);

const require = createRequire(import.meta.url);
const source = require.resolve('@idds/vue/index.css');
const { version } = JSON.parse(
    readFileSync(
        source.replace(/dist[\\/]index\.css$/, 'package.json'),
        'utf8',
    ),
);
const css = readFileSync(source, 'utf8').replace(/\/\*[\s\S]*?\*\//g, '');

/** Pecah teks CSS menjadi blok tingkat atas: { prelude, body } atau { statement }. */
function blocks(text) {
    const result = [];
    let depth = 0;
    let start = 0;
    let prelude = '';

    for (let i = 0; i < text.length; i++) {
        const char = text[i];

        if (char === '{') {
            if (depth === 0) {
                prelude = text.slice(start, i).trim();
                start = i + 1;
            }

            depth++;
        } else if (char === '}') {
            depth--;

            if (depth === 0) {
                result.push({ prelude, body: text.slice(start, i) });
                start = i + 1;
            }
        } else if (char === ';' && depth === 0) {
            result.push({ statement: text.slice(start, i).trim() });
            start = i + 1;
        }
    }

    return result;
}

function selectorAllowed(selector) {
    const trimmed = selector.trim();

    return (
        TOKEN_SELECTORS.has(trimmed) ||
        COMPONENTS.some(
            (name) =>
                trimmed === `.ina-${name}` ||
                trimmed.startsWith(`.ina-${name}`),
        )
    );
}

/** Selector berkomponen yang sama persis dengan awalan `.ina-badge` atau `.ina-badge__x`. */
function keepRule(prelude) {
    const kept = prelude.split(',').filter(selectorAllowed);

    return kept.length > 0 ? kept.join(',') : null;
}

const keyframes = new Map();
const kept = [];

for (const block of blocks(css)) {
    if (block.statement !== undefined) {
        continue; // @import Google Fonts dan sejenisnya
    }

    const { prelude, body } = block;

    if (prelude.startsWith('@keyframes')) {
        keyframes.set(
            prelude.replace('@keyframes', '').trim(),
            `${prelude}{${body}}`,
        );
    } else if (prelude.startsWith('@media')) {
        const inner = blocks(body)
            .filter((rule) => rule.prelude !== undefined)
            .map((rule) => ({
                selector: keepRule(rule.prelude),
                body: rule.body,
            }))
            .filter((rule) => rule.selector !== null)
            .map((rule) => `${rule.selector}{${rule.body}}`);

        if (inner.length > 0) {
            kept.push(`${prelude}{${inner.join('')}}`);
        }
    } else if (!prelude.startsWith('@')) {
        const selector = keepRule(prelude);

        if (selector !== null) {
            kept.push(`${selector}{${body}}`);
        }
    }
}

const body = kept.join('\n');
const usedKeyframes = [...keyframes.entries()]
    .filter(([name]) => new RegExp(`\\b${name}\\b`).test(body))
    .map(([, rule]) => rule);

const output = `/*
 * GENERATED, jangan diedit tangan. Perintah: npm run idds:subset
 * Sumber: @idds/vue ${version} (MIT). Isi: token (:root, [data-theme=light])
 * dan komponen: ${COMPONENTS.join(', ')}. Daftar komponen ada di scripts/idds-subset.mjs.
 */
${[body, ...usedKeyframes].join('\n')}
`;

if (process.argv.includes('--check')) {
    let current = '';

    try {
        current = readFileSync(OUTPUT, 'utf8');
    } catch {
        // berkas belum ada
    }

    if (current !== output) {
        console.error(
            'idds.css tidak sinkron dengan @idds/vue. Jalankan: npm run idds:subset',
        );
        process.exit(1);
    }

    console.log(`idds.css sinkron (@idds/vue ${version}).`);
} else {
    writeFileSync(OUTPUT, output);
    console.log(
        `Ditulis ${OUTPUT.pathname.split('/Themes/')[1]}: ${output.length} byte, ${kept.length} aturan, ${usedKeyframes.length} keyframes.`,
    );
}
