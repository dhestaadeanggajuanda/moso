# Desain TemaSingkawang

Tema publik kedua moso, berbasis INA Digital Design System (IDDS) dengan nuansa Kota Singkawang. Kode di `resources/js/Themes/TemaSingkawang/`. Dipilih per situs di **Pengaturan situs → Tema situs**, atau per halaman di form halaman.

> **Status palet: sementara.** Warna di bawah adalah draf dari identitas kota (pesisir, perbukitan, lampion Cap Go Meh) dan **belum dicocokkan dengan warna lambang resmi Kota Singkawang serta belum disetujui Diskominfo**. Mengganti warna hanya mengubah `theme.css`; lihat "Mengganti palet".

## Palet

Semua nilai ada di blok `@theme static` pada `theme.css`. Template tidak pernah memakai kode warna langsung, hanya peran semantik (tabel kedua).

### Laut (biru pesisir): header, tautan, tombol utama

| Token      | Nilai (oklch)            |
| ---------- | ------------------------ |
| `laut-50`  | `oklch(0.975 0.014 215)` |
| `laut-100` | `oklch(0.948 0.03 218)`  |
| `laut-200` | `oklch(0.9 0.055 220)`   |
| `laut-300` | `oklch(0.83 0.085 222)`  |
| `laut-400` | `oklch(0.73 0.105 224)`  |
| `laut-500` | `oklch(0.62 0.115 225)`  |
| `laut-600` | `oklch(0.53 0.101 225)`  |
| `laut-700` | `oklch(0.45 0.086 225)`  |
| `laut-800` | `oklch(0.385 0.077 227)` |
| `laut-900` | `oklch(0.32 0.066 229)`  |
| `laut-950` | `oklch(0.25 0.055 232)`  |

### Bukit (hijau perbukitan): lencana, status berhasil, aksen data

| Token       | Nilai (oklch)           |
| ----------- | ----------------------- |
| `bukit-50`  | `oklch(0.97 0.02 155)`  |
| `bukit-100` | `oklch(0.94 0.04 155)`  |
| `bukit-200` | `oklch(0.89 0.07 155)`  |
| `bukit-300` | `oklch(0.82 0.1 155)`   |
| `bukit-400` | `oklch(0.72 0.125 155)` |
| `bukit-500` | `oklch(0.62 0.13 155)`  |
| `bukit-600` | `oklch(0.52 0.12 155)`  |
| `bukit-700` | `oklch(0.44 0.105 155)` |
| `bukit-800` | `oklch(0.37 0.085 155)` |
| `bukit-900` | `oklch(0.3 0.065 155)`  |

### Lampion (merah): aksen terbatas

| Token         | Nilai (oklch)          |
| ------------- | ---------------------- |
| `lampion-50`  | `oklch(0.97 0.014 27)` |
| `lampion-100` | `oklch(0.93 0.034 27)` |
| `lampion-500` | `oklch(0.63 0.21 27)`  |
| `lampion-600` | `oklch(0.55 0.2 27)`   |
| `lampion-700` | `oklch(0.47 0.17 27)`  |

### Emas: garis hias, tombol sorotan, fokus keyboard

| Token      | Nilai (oklch)         |
| ---------- | --------------------- |
| `emas-200` | `oklch(0.94 0.08 92)` |
| `emas-300` | `oklch(0.9 0.128 90)` |
| `emas-400` | `oklch(0.84 0.15 85)` |
| `emas-700` | `oklch(0.5 0.11 70)`  |

### Peran semantik

Nama peran sama dengan TemaModern, sehingga struktur class template serupa.

| Peran                           | Dipetakan ke            | Dipakai untuk                            |
| ------------------------------- | ----------------------- | ---------------------------------------- |
| `brand-50…950`                  | `laut-50…950`           | Header, tautan, tombol, bidang gelap     |
| `gold-200/300/400/700`          | `emas-*`                | Tombol sorotan, garis hias, cincin fokus |
| `canvas`                        | krem sangat terang      | Latar halaman dan kartu                  |
| `mist`                          | pasir                   | Bidang selang-seling                     |
| `line`                          | pasir tua               | Garis dan batas                          |
| `ink`, `ink-muted`              | tinta laut gelap        | Teks isi dan teks sekunder               |
| `local`, `mc`, `ok` (+ `-soft`) | `laut-700`, `bukit-700` | Badge sumber berita dan status berhasil  |

## Aturan pemakaian

- Merah lampion hanya aksen: sekitar 10% permukaan atau kurang (garis header, lampion hero). Bukan latar besar.
- Status bahaya dan galat memakai token `negative` IDDS, bukan lampion, agar tidak tertukar dengan aksen budaya.
- Makna tidak boleh hanya lewat warna (WCAG 1.4.1): badge selalu berisi teks.
- Fokus keyboard: cincin dua warna (emas di luar, laut gelap di dalam), terlihat di bidang terang dan gelap.

## Kontras

Setiap pasangan teks dan latar yang dipakai template diuji oleh `npm run theme:contrast`, yang membaca `theme.css` langsung. Teks biasa minimal 4,5:1, teks besar dan komponen UI 3:1. Skrip juga menolak warna di luar gamut sRGB. Hasil terakhir: 39 pasangan, 0 masalah. Pasangan yang paling tipis: `brand-600` di atas `mist` (4,64).

Teks di atas foto hero tidak bisa diuji skrip (latar adalah gambar). Lapisan gradien gelap menjamin kontras: kasus terburuk (foto putih polos) di wilayah teks memberi putih 6,0 sampai 12,6 dan subjudul 5,2 sampai 10,9.

## Ornamen

Semua dekoratif: `aria-hidden`, tidak menerima fokus, dan `pointer-events-none`.

| Ornamen                                 | Tempat                                             | Berkas                         |
| --------------------------------------- | -------------------------------------------------- | ------------------------------ |
| Garis tiga warna (lampion, emas, bukit) | Paling atas header                                 | `Partials/SiteHeader.vue`      |
| Lampion berayun pelan                   | Hero (layar sedang ke atas)                        | `Partials/OrnamentLampion.vue` |
| Ombak pesisir                           | Dasar hero dan kepala halaman, sambungan ke footer | `Partials/OrnamentOmbak.vue`   |
| Pola kisi tipis                         | Latar hero tanpa foto, kepala halaman, footer      | `Partials/OrnamentKisi.vue`    |
| Batang emas                             | Di atas judul seksi                                | `Partials/SectionHeader.vue`   |

## Gerak

Hanya `transform` dan `opacity`. Konten selalu terlihat tanpa JavaScript.

| Tempat                             | Gerak                                                     | Teknik                                     |
| ---------------------------------- | --------------------------------------------------------- | ------------------------------------------ |
| Judul hero                         | Naik 10 px, **tanpa memudar** (judul biasanya elemen LCP) | `.sk-lift` (CSS)                           |
| Subjudul, pencarian, tombol hero   | Memudar dan naik, bertahap 120 sampai 300 ms              | `.sk-rise` (CSS)                           |
| Lampion                            | Berayun pelan, 6 detik                                    | `.sk-sway` (CSS)                           |
| Kartu dan baris di blok dan daftar | Muncul saat digulir, jeda 60 ms per indeks (maks 6)       | Direktif `v-reveal` (`Partials/reveal.ts`) |
| Kartu dan tombol                   | Hover naik 2 px dan bayangan                              | `transition`                               |

`v-reveal` baru menyembunyikan elemen **setelah hidrasi** dan hanya yang berada di bawah layar, sehingga tidak ada kedipan di bagian atas. Ia tidak berbuat apa pun bila `prefers-reduced-motion` aktif, widget "Hentikan animasi" aktif (`html[data-a11y-motion="off"]`), atau `IntersectionObserver` tidak ada.

## Pemakaian IDDS

IDDS dirancang untuk antarmuka aplikasi (formulir, modal). Portal ini hampir seluruhnya konten dengan formulir GET biasa, jadi hanya sebagian kecil IDDS yang cocok.

**Dipakai**

- **Token** (`--ina-*`): diisi ulang dengan palet Singkawang di `theme.css`, sehingga komponen IDDS apa pun yang ditambahkan kelak tampil dalam warna tema.
- **`Badge`**: status JDIH (Berlaku, Tidak berlaku) dan format dataset (XLSX, CSV). Semua varian sudah diukur kontrasnya (4,70 sampai 15,99).

**Tidak dipakai, dan alasannya**

- `Breadcrumb`: `aria-label="Breadcrumb"` (bukan bahasa Indonesia) dan tanpa `aria-current="page"`.
- `Alert`: selalu `role="alert"`, sehingga catatan statis ("sumber tidak terjangkau") diumumkan ke pembaca layar setiap halaman dimuat.
- `Pagination`: dikendalikan `v-model` di klien, sedangkan moso memakai tautan `?page=` dari server.
- `Button`: tidak punya mode tautan, sedangkan hampir semua tombol di portal adalah `<a href>`.

**Subset CSS.** `idds.css` dihasilkan `npm run idds:subset` dari `@idds/vue/index.css` (300 KB, memuat reset global, tema instansi lain, dan semua komponen). Subset hanya memuat token dan komponen yang dipakai (sekitar 15 KB) dan tanpa `@import` Google Fonts. Menambah komponen IDDS: tambahkan awalan kelasnya ke `COMPONENTS` di `scripts/idds-subset.mjs`, jalankan ulang, commit hasilnya. `npm run idds:check` (bagian dari `composer ci:check`) gagal bila berkas tidak sinkron dengan versi IDDS terpasang.

**Efek samping.** Saat dimuat di peramban, `@idds/vue` memasang `data-theme="light"` pada `<html>`. Tidak berbahaya (tema hanya mendefinisikan mode terang), dan hanya terjadi di halaman TemaSingkawang karena bundelnya dimuat malas oleh tema ini.

## Bukti pengujian

Dijalankan pada keluaran SSR dan halaman yang dihidrasi penuh di Chromium:

- axe-core 4.14 (WCAG 2.0 sampai 2.2 AA dan praktik terbaik) pada 7 halaman (beranda, berita, artikel, layanan, detail layanan, PPID, E-SAKIP) di 1280 px, dan beranda di 390 px: **0 pelanggaran**.
- Pengukur kontras per teks (latar digabung dari lapisan ke atas): 61 sampai 191 teks per halaman, **0 di bawah ambang**. Alat ini diuji dengan kasus yang sengaja salah dan terbukti menangkapnya.
- Hidrasi: 0 galat konsol, 0 permintaan gagal, **0 permintaan ke luar host** (tanpa Google Fonts atau CDN).
- Gerak: normal, `prefers-reduced-motion`, dan preferensi widget "Hentikan animasi" masing-masing diuji, termasuk gulir nyata.
- CSS panel admin dan TemaModern **byte-identik** dengan sebelum tema ini ada (nama berkas berhash isi tidak berubah).

## Mengganti palet

1. Ubah nilai di blok `@theme static` pada `theme.css` (cukup warna palet; peran mengikuti).
2. `npm run theme:contrast`. Perbaiki sampai 0 masalah.
3. `npm run build` dan periksa tampilan beranda, daftar berita, dan detail layanan.

## Belum dikerjakan

- Warna resmi lambang kota dan persetujuan Diskominfo (palet masih draf).
- Hitung naik angka statistik: blok Satu Data saat ini tidak menampilkan angka, jadi tidak ada yang dihitung.
- Transisi antarhalaman dengan View Transitions API (opsional di rencana).
- Mode gelap: tema hanya terang.
- Komponen `Skeleton`: data blok dimuat di server, jadi tidak ada keadaan memuat di klien.
- Teks hero di atas foto putih polos pada bagian kanan blok (gradien di sana lebih tipis) bisa di bawah 4,5:1; sama dengan TemaModern. Editor sebaiknya memilih foto yang tidak terlalu terang.
