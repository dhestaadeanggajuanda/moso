# TemaLangit

Tema publik ketiga moso: biru langit yang cerah dengan aksen kuning matahari, sudut membulat, ikon di setiap bagian, dan gerak halus. Dibuat supaya ringan dibaca dan ramah di ponsel. Netral terhadap dinas: nama, logo, kontak, dan menu diambil dari Pengaturan, sama seperti tema lain.

- Desain, palet, kontras, dan gerak: [`docs/DESIGN-LANGIT.md`](../../../../docs/DESIGN-LANGIT.md).
- Aturan kerja tim magang: `docs/SOP-FRONTEND.md` (berlaku juga di sini).

## Mengaktifkan

1. `VITE_THEMES=TemaModern,TemaLangit` (tema pertama = bawaan), lalu `npm run build` atau build ulang image.
2. **Pengaturan situs → Tema situs**, atau kolom Tema di form halaman.

## Isi folder

| Folder / file            | Isi                                                                                                                                         |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------- |
| `theme.css`              | Token desain (`@theme` Tailwind 4), gaya dasar, dan gerak (`lg-*`, `[data-reveal]`). Hanya diubah lewat review.                             |
| `Layouts/SiteLayout.vue` | Kerangka halaman: skip link, header lengket, isi, tepi awan, footer.                                                                        |
| `Components/`            | Satu komponen per tipe blok Page Builder, namanya sama dengan `type` blok (10 komponen).                                                    |
| `Views/`                 | Berita (indeks dan detail, dengan tombol bagikan), layanan (daftar dan detail), PPID, E-SAKIP, dan halaman galat (404, 403, 429, 500, 503). |
| `Partials/`              | Header, footer, kartu, badge sumber, format tanggal WIB, hiasan (`HeroDekor.vue`, `OrnamentAwan.vue`), dan direktif gerak `reveal.ts`.      |

## Aturan singkat

- Props dan logika `<script setup>` adalah kontrak dengan halaman inti. Perubahan tampilan cukup di `<template>` dan class Tailwind.
- Tanpa kode warna mentah; pakai token (`bg-brand-100`, `text-ink-muted`, `rounded-card`). Warna langit terang (`brand-300` sampai `brand-500`) tidak lolos kontras untuk teks: teks dan tautan memakai `brand-700` ke atas.
- Teks dari luar (berita, dataset, produk hukum) selalu `{{ }}`, tidak pernah `v-html`.
- Gerak hanya `transform` dan `opacity`, wajib mati saat `prefers-reduced-motion` dan "Hentikan animasi". Pakai `v-reveal` atau class `lg-*`; jangan menulis animasi baru tanpa itu.
- Ikon dari `@lucide/vue`, selalu `aria-hidden="true"` bila hanya hiasan.

## Pemeriksaan

```bash
npm run theme:contrast -- TemaLangit   # kontras semua pasangan warna, dari theme.css
```
