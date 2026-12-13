#!/usr/bin/env node
/**
 * Menguji kontras warna sebuah tema langsung dari theme.css.
 *
 * Setelah mengubah nilai di theme.css, jalankan skrip ini: ia membaca token `--color-*`,
 * menghitung rasio kontras WCAG untuk setiap pasangan teks dan latar yang
 * benar-benar dipakai template, lalu gagal (exit 1) bila ada yang di bawah
 * ambang atau warnanya di luar gamut sRGB (peramban akan memetakan ulang,
 * sehingga rasio sebenarnya berbeda dari hitungan).
 *
 * Pemakaian: npm run theme:contrast [-- NamaTema]   (bawaan: TemaSingkawang)
 *
 * Menambah pasangan: tambahkan di COMMON (berlaku untuk semua tema) atau di
 * THEME_PAIRS (khusus satu tema), [teks, latar, ambang].
 * Teks biasa 4.5, teks besar (>= 24px, atau >= 18.66px tebal) dan komponen UI 3.
 */
import { readFileSync } from 'node:fs';

const THEME = process.argv[2] ?? 'TemaSingkawang';

if (!/^[A-Z][A-Za-z0-9]*$/.test(THEME)) {
    console.error(`Nama tema tidak valid: ${THEME}`);
    process.exit(2);
}

const CSS = new URL(
    `../resources/js/Themes/${THEME}/theme.css`,
    import.meta.url,
);

/** [teks atau garis, latar, ambang minimum]. Nama = token tanpa awalan `--color-`. */
const COMMON = [
    // Teks isi
    ['ink', 'canvas', 4.5],
    ['ink', 'mist', 4.5],
    ['ink-muted', 'canvas', 4.5],
    ['ink-muted', 'mist', 4.5],
    // Tautan dan judul di bidang terang
    ['brand-700', 'canvas', 4.5],
    ['brand-700', 'mist', 4.5],
    ['brand-800', 'brand-50', 4.5],
    ['brand-950', 'canvas', 4.5],
    ['brand-950', 'mist', 4.5],
    ['brand-950', 'brand-100', 4.5],
    // Kotak pengumuman: info (brand-50) dan penting (gold-200)
    ['ink', 'brand-50', 4.5],
    ['brand-900', 'brand-50', 4.5],
    ['brand-950', 'brand-50', 4.5],
    ['ink', 'gold-200', 4.5],
    ['brand-900', 'gold-200', 4.5],
    ['brand-950', 'gold-200', 4.5],
    // Tombol utama (teks putih) dan tombol kuning
    ['canvas', 'brand-700', 4.5],
    ['canvas', 'brand-800', 4.5],
    ['brand-950', 'gold-400', 4.5],
    ['brand-950', 'gold-300', 4.5],
    // Badge dan penanda
    ['brand-700', 'brand-100', 4.5],
    ['local', 'local-soft', 4.5],
    ['mc', 'mc-soft', 4.5],
    ['ok', 'ok-soft', 4.5],
    ['ok', 'canvas', 4.5],
    // Tombol WhatsApp mengambang: ikon di atas hijau, dan hijau di atas halaman (>= 3:1)
    ['wa-ink', 'wa', 4.5],
    ['wa', 'canvas', 3],
    ['gold-700', 'canvas', 4.5],
    // Angka Kunci: nilai besar di kartu putih, serta ikon blok (hiasan, >= 3:1)
    ['brand-900', 'canvas', 4.5],
    ['brand-700', 'brand-50', 3],
    ['brand-800', 'brand-100', 3],
    ['brand-600', 'canvas', 3],
    // Fokus keyboard dan komponen UI (>= 3:1)
    ['brand-950', 'canvas', 3],
    ['brand-950', 'mist', 3],
    ['brand-700', 'canvas', 3],
];

const THEME_PAIRS = {
    TemaSingkawang: [
        ['brand-600', 'canvas', 4.5],
        ['brand-600', 'mist', 4.5],
        ['brand-700', 'canvas', 4.5],
        // Header, hero, dan footer (bidang gelap)
        ['canvas', 'brand-900', 4.5],
        ['canvas', 'brand-950', 4.5],
        ['brand-50', 'brand-950', 4.5],
        ['brand-100', 'brand-950', 4.5],
        ['brand-200', 'brand-950', 4.5],
        ['brand-300', 'brand-950', 4.5],
        ['brand-100', 'brand-900', 4.5],
        ['brand-200', 'brand-900', 4.5],
        ['gold-200', 'brand-950', 4.5],
        ['gold-300', 'brand-950', 4.5],
        // Aksen
        ['lampion-600', 'canvas', 4.5],
        ['lampion-700', 'canvas', 4.5],
        ['lampion-700', 'lampion-50', 4.5],
        ['gold-400', 'brand-950', 3],
    ],
    TemaTidayu: [
        // Kartu putih (paper) di atas latar gading
        ['ink', 'paper', 4.5],
        ['ink-muted', 'paper', 4.5],
        ['brand-700', 'paper', 4.5],
        ['brand-950', 'paper', 4.5],
        ['gold-700', 'paper', 4.5],
        ['gold-700', 'mist', 4.5],
        ['zamrud-700', 'paper', 4.5],
        ['zamrud-700', 'canvas', 4.5],
        ['zamrud-700', 'zamrud-50', 4.5],
        ['terakota-700', 'paper', 4.5],
        ['terakota-700', 'terakota-50', 4.5],
        ['brand-700', 'brand-50', 4.5],
        // Tombol utama (teks putih di merah lampion) dan teks di bidang gading
        ['paper', 'brand-700', 4.5],
        ['paper', 'brand-800', 4.5],
        ['canvas', 'brand-700', 4.5],
        // Mode Malam Festival, strip header, dan bidang gelap (ulin)
        ['canvas', 'malam', 4.5],
        ['paper', 'malam', 4.5],
        ['canvas', 'malam-2', 4.5],
        ['gold-300', 'malam', 4.5],
        ['gold-300', 'malam-2', 4.5],
        ['gold-300', 'malam-3', 4.5],
        ['gold-400', 'malam', 4.5],
        ['canvas', 'brand-950', 4.5],
        ['gold-300', 'brand-950', 4.5],
        ['gold-200', 'brand-950', 4.5],
        // Tombol dan chip aktif
        ['canvas', 'brand-950', 4.5],
        ['brand-950', 'gold-400', 4.5],
        // Cincin fokus: emas dan hitam ulin di atas bidang terang maupun gelap
        ['gold-400', 'malam', 3],
        // Tombol WhatsApp di atas halaman Mode Malam
        ['wa', 'malam', 3],
        ['brand-950', 'canvas', 3],
        ['brand-950', 'paper', 3],
        // Hiasan penting (ikon pilar) di atas chip pucat
        ['brand-700', 'brand-100', 3],
        ['terakota-700', 'terakota-100', 3],
        ['zamrud-700', 'zamrud-100', 3],
        ['gold-700', 'gold-100', 4.5],
    ],
    TemaLangit: [
        // Ikon dan tautan di bidang langit
        ['brand-600', 'canvas', 3],
        ['brand-600', 'brand-50', 3],
        ['brand-600', 'brand-100', 3],
        // Hero, header, dan footer terang
        ['ink', 'brand-100', 4.5],
        ['ink', 'brand-50', 4.5],
        ['ink-muted', 'brand-100', 4.5],
        ['ink-muted', 'brand-50', 4.5],
        ['brand-700', 'brand-50', 4.5],
        ['brand-800', 'brand-100', 4.5],
        ['brand-900', 'brand-100', 4.5],
        ['brand-950', 'brand-50', 4.5],
        // Chip kuning (tanggal agenda, ikon bagian, ikon akses cepat)
        ['brand-950', 'gold-200', 4.5],
        ['brand-900', 'gold-200', 4.5],
        ['brand-900', 'gold-300', 4.5],
        // Cincin fokus: kuning dan biru tua di atas langit
        ['gold-400', 'brand-950', 3],
    ],
};

const PAIRS = [...COMMON, ...(THEME_PAIRS[THEME] ?? [])];

const css = readFileSync(CSS, 'utf8');
console.log(`Tema: ${THEME}\n`);
const tokens = new Map(
    [...css.matchAll(/--color-([a-z0-9-]+):\s*([^;]+);/g)].map((m) => [
        m[1],
        m[2].trim(),
    ]),
);

/** Ikuti var(--color-x) sampai ketemu oklch(). */
function resolve(name, trail = []) {
    const value = tokens.get(name);

    if (value === undefined || trail.includes(name)) {
        throw new Error(`Token --color-${name} tidak ditemukan di theme.css`);
    }

    const ref = value.match(/^var\(--color-([a-z0-9-]+)\)$/);

    if (ref) {
        return resolve(ref[1], [...trail, name]);
    }

    const m = value.match(/^oklch\(([\d.]+) ([\d.]+) ([\d.]+)\)$/);

    if (!m) {
        throw new Error(`--color-${name}: format tidak dikenal (${value})`);
    }

    return { L: +m[1], C: +m[2], h: +m[3] };
}

function toLinearSrgb({ L, C, h }) {
    const a = C * Math.cos((h * Math.PI) / 180);
    const b = C * Math.sin((h * Math.PI) / 180);
    const l = (L + 0.3963377774 * a + 0.2158037573 * b) ** 3;
    const m = (L - 0.1055613458 * a - 0.0638541728 * b) ** 3;
    const s = (L - 0.0894841775 * a - 1.291485548 * b) ** 3;

    return [
        4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s,
        -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s,
        -0.0041960863 * l - 0.7034186147 * m + 1.707614701 * s,
    ];
}

const clamp = (x) => Math.min(1, Math.max(0, x));
const luminance = ([r, g, b]) =>
    0.2126 * clamp(r) + 0.7152 * clamp(g) + 0.0722 * clamp(b);
const inGamut = (rgb) => rgb.every((v) => v > -0.002 && v < 1.002);

function ratio(fg, bg) {
    const [hi, lo] = [luminance(fg), luminance(bg)].sort((x, y) => y - x);

    return (hi + 0.05) / (lo + 0.05);
}

let failures = 0;
const used = new Set(PAIRS.flat().filter((x) => typeof x === 'string'));
const outOfGamut = [...tokens.keys()].filter((name) => {
    try {
        return !inGamut(toLinearSrgb(resolve(name)));
    } catch {
        return false; // bukan warna (mis. rujukan ke nilai non-oklch)
    }
});

for (const [fg, bg, min] of PAIRS) {
    const value = ratio(toLinearSrgb(resolve(fg)), toLinearSrgb(resolve(bg)));
    const pass = value >= min;

    if (!pass) {
        failures++;
    }

    console.log(
        `${pass ? 'OK   ' : 'GAGAL'} ${fg.padEnd(11)} / ${bg.padEnd(11)} ${value.toFixed(2).padStart(6)}  (min ${min})`,
    );
}

if (outOfGamut.length > 0) {
    failures += outOfGamut.length;
    console.log(
        `\nGAGAL di luar gamut sRGB (turunkan chroma): ${outOfGamut.join(', ')}`,
    );
}

console.log(
    `\n${PAIRS.length} pasangan, ${used.size} token diperiksa, ${failures} masalah.`,
);
process.exit(failures > 0 ? 1 : 0);
