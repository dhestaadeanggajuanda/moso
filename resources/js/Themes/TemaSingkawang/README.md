# TemaSingkawang

Tema publik berbasis INA Digital Design System (IDDS) dengan nuansa Kota Singkawang: biru pesisir, hijau perbukitan, dan aksen lampion. Netral terhadap dinas: nama, logo, kontak, dan menu diambil dari Pengaturan, sama seperti TemaModern.

- Desain, palet, kontras, gerak, dan bukti pengujian: [`docs/DESIGN-SINGKAWANG.md`](../../../../docs/DESIGN-SINGKAWANG.md).
- Aturan kerja tim magang: `docs/SOP-FRONTEND.md` (berlaku juga di sini).

> Palet **sementara**, belum disetujui Diskominfo. Lihat bagian "Mengganti palet" di dokumen desain.

## Mengaktifkan

1. `VITE_THEMES=TemaModern,TemaSingkawang` (tema pertama = bawaan), lalu `npm run build` atau build ulang image.
2. **Pengaturan situs → Tema situs**, atau kolom Tema di form halaman.

## Isi folder

| Folder / file            | Isi                                                                                                                            |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------------ |
| `theme.css`              | Palet, peran semantik, token IDDS, gaya dasar, gerak. Urutan layer (`theme, base, idds, components, utilities`) jangan diubah. |
| `idds.css`               | **Dihasilkan**, jangan diedit tangan: `npm run idds:subset`. Subset IDDS (token + komponen yang dipakai).                      |
| `Layouts/SiteLayout.vue` | Kerangka halaman: skip link, header, isi, ombak, footer. Memasang `data-theme="light"` untuk token IDDS.                       |
| `Components/`            | Satu komponen per tipe blok Page Builder, namanya sama dengan `type` blok (10 komponen).                                       |
| `Views/`                 | Berita (indeks dan detail), layanan (daftar dan detail), PPID, E-SAKIP.                                                        |
| `Partials/`              | Header, footer, kartu, badge sumber, format tanggal WIB, ornamen (`Ornament*.vue`), dan direktif gerak `reveal.ts`.            |

## Aturan singkat

- Props dan logika `<script setup>` adalah kontrak dengan halaman inti, sama seperti TemaModern. Perubahan tampilan cukup di `<template>` dan class Tailwind.
- Tanpa kode warna mentah; pakai peran semantik (`bg-brand-900`, `text-ink-muted`, `rounded-card`).
- Teks dari luar (berita, dataset, produk hukum) selalu `{{ }}`, tidak pernah `v-html`.
- Gerak hanya `transform` dan `opacity`, wajib mati saat `prefers-reduced-motion` dan "Hentikan animasi". Pakai `v-reveal` atau class `sk-*`, jangan menulis animasi baru tanpa itu.
- Komponen IDDS ditambah dengan memperbarui `COMPONENTS` di `scripts/idds-subset.mjs`. Periksa dulu markup aksesibilitasnya; beberapa komponen IDDS tidak cocok untuk portal konten (alasannya di dokumen desain).

## Pemeriksaan

```bash
npm run theme:contrast   # kontras semua pasangan warna, dari theme.css
npm run idds:check       # idds.css sinkron dengan versi IDDS terpasang
```
