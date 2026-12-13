# TemaTidayu ("Singkawang TIDAYU")

Tema publik keempat moso: warisan budaya **Tionghoa, Dayak, dan Melayu** dalam satu bahasa visual editorial. Putih gading hangat, merah lampion, emas, hijau zamrud, dan hitam kayu ulin, dengan judul serif (Playfair Display) dan isi Plus Jakarta Sans. Netral terhadap dinas: nama, logo, kontak, dan menu diambil dari Pengaturan, sama seperti tema lain. Situs tanpa logo menampilkan lambang Tidayu bawaan (`TidayuMark.vue`).

- Desain, palet, kontras, gerak, dan Mode Malam Festival: [`docs/DESIGN-TIDAYU.md`](../../../../docs/DESIGN-TIDAYU.md).
- Aturan kerja tim magang: `docs/SOP-FRONTEND.md` (berlaku juga di sini).

## Mengaktifkan

1. `VITE_THEMES=TemaModern,TemaTidayu` (tema pertama = bawaan), lalu `npm run build` atau build ulang image. Font Playfair Display diunduh saat build lalu disajikan dari origin sendiri.
2. **Pengaturan situs → Tema situs**, atau kolom Tema di form halaman.

## Isi folder

| Folder / file            | Isi                                                                                                                                                                                                           |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `theme.css`              | Token desain (`@theme` Tailwind 4), varian `malam:`, gaya dasar, pembatas ornamen (`td-manik`, `td-rebung`), dan gerak (`td-*`, `[data-reveal]`). Hanya diubah lewat review.                                  |
| `Layouts/SiteLayout.vue` | Kerangka halaman: skip link, header kaca lengket, isi, garis Pucuk Rebung, footer.                                                                                                                            |
| `Components/`            | Satu komponen per tipe blok Page Builder, namanya sama dengan `type` blok (17 komponen).                                                                                                                      |
| `Views/`                 | Berita (indeks dan detail, dengan tombol bagikan), layanan (daftar dan detail), PPID, E-SAKIP, dan halaman galat (404, 403, 429, 500, 503).                                                                   |
| `Partials/`              | Header, footer, kartu, badge sumber, format tanggal WIB, `HeroTidayu.vue` (komposisi SVG), `CardArt.vue` (ilustrasi kartu), `Ornamen.vue`, `DetailDialog.vue`, `festival.ts`, dan direktif gerak `reveal.ts`. |

## Aturan singkat

- Props dan logika `<script setup>` adalah kontrak dengan halaman inti. Perubahan tampilan cukup di `<template>` dan class Tailwind.
- Tanpa kode warna mentah di `.vue`/`.ts` (dijaga `ThemeCompletenessTest`); pakai token (`bg-brand-700`, `text-ink-muted`, `rounded-card`). SVG memakai class `fill-*`/`stroke-*` atau `currentColor`.
- Emas terang (`gold-400` sampai `gold-600`) tidak lolos kontras untuk teks: teks emas memakai `gold-700`. Warna terang hanya untuk bidang, garis, dan hiasan.
- `bg-canvas` = latar halaman (gading), `bg-paper` = kartu putih. Jangan dicampur.
- Teks dari luar (berita, dataset, produk hukum) selalu `{{ }}`, tidak pernah `v-html`.
- Gerak hanya `transform` dan `opacity`, wajib mati saat `prefers-reduced-motion` dan "Hentikan animasi". Pakai `v-reveal` atau class `td-*`.
- Mode Malam Festival: elemen yang berubah memakai varian `malam:` (mis. `malam:bg-malam`), bukan skrip.
- Ikon dari `@lucide/vue`, selalu `aria-hidden="true"` bila hanya hiasan.

## Pemeriksaan

```bash
npm run theme:contrast -- TemaTidayu   # kontras semua pasangan warna, dari theme.css
```
