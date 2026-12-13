# Desain TemaTidayu ("Singkawang TIDAYU")

Tema publik keempat moso. Kode di `resources/js/Themes/TemaTidayu/`. Berangkat dari rancangan "Pesona Singkawang — Harmoni Tidayu" (portal budaya, pariwisata, dan kuliner), disesuaikan menjadi tema Page Builder yang netral terhadap dinas: isi datang dari blok dan Pengaturan, bukan teks yang tertanam di tema.

## Arah

- **Tiga budaya, tiga warna.** Merah lampion (Tionghoa), hijau zamrud (Melayu pesisir), hitam kayu ulin dan terakota (Dayak), diikat emas. Garis tiga warna di atas header, tiga titik di footer, dan aksen bergilir di kartu akses cepat ("tiga pilar") serta angka kunci.
- **Hierarki editorial.** Judul Playfair Display (serif) berukuran besar, isi Plus Jakarta Sans. Setiap judul bagian diikuti garis manik-manik Dayak.
- **Ornamen modular, tanpa gambar eksternal.** `HeroTidayu.vue` (lampion dan Awan Larat, perisai Talawang, Pucuk Rebung), pembatas `td-manik` (manik-manik Dayak) dan `td-rebung` (Pucuk Rebung songket), `CardArt.vue` (enam ilustrasi vektor pengganti foto di kartu berita), dan lambang `TidayuMark.vue` bila logo belum diunggah. Pembatas dibuat dengan CSS mask sehingga warnanya mengikuti token.
- **Bidang gelap editorial.** Blok Profil Pimpinan tampil di atas hitam ulin dengan tepi Pucuk Rebung emas, visi sebagai kutipan serif miring, dan watermark Awan Larat.
- **Gerak halus.** Judul hero naik pelan, kartu muncul bertahap saat di-scroll (`v-reveal`) dan terangkat saat disorot, lampion berdenyut pelan, awan melayang.

## Palet

Semua token di `theme.css`. Kontras dihitung `npm run theme:contrast -- TemaTidayu` (67 pasangan; ambang 4,5:1 untuk teks, 3:1 untuk ikon dan fokus; 0 masalah). Semua warna di dalam gamut sRGB.

| Peran                    | Token                                         | Nilai utama                           | Pemakaian                                                        |
| ------------------------ | --------------------------------------------- | ------------------------------------- | ---------------------------------------------------------------- |
| Merah Lampion (Tionghoa) | `brand-50` sampai `brand-900`                 | `brand-700` = #B91C1C (6,1:1)         | Tombol utama, tautan, penanda aktif                              |
| Hitam ulin (Dayak)       | `brand-950`, `ink`, `malam`                   | #1C1917                               | Judul, teks, bidang gelap                                        |
| Emas Kejayaan            | `gold-100` sampai `gold-600`, `gold-700`      | `gold-600` = #D97706; teks `gold-700` | Garis, ornamen, fokus. **Teks emas memakai `gold-700` (6,7:1).** |
| Hijau Zamrud (Melayu)    | `zamrud-50` sampai `zamrud-900`               | `zamrud-700` = #047857 (5,5:1)        | Badge Media Center, status gratis, aksen                         |
| Terakota (Dayak)         | `terakota-50`, `-100`, `-200`, `-700`, `-800` | `terakota-700` = #9A3412              | Pilar Dayak, perisai Talawang                                    |
| Gading dan kartu         | `canvas`, `mist`, `paper`, `line`             | #FAF8F5, #F5F1EA, #FFFFFF, #E7E5E4    | Latar halaman, bagian selang-seling, kartu, garis                |
| Mode Malam               | `malam`, `malam-2`, `malam-3`                 | #1C1917, #29221E, #3A2E27             | Hero malam, kartu bercahaya                                      |

Emas terang #D97706 hanya 3,0:1 di atas gading, jadi tidak dipakai untuk teks kecil. Aturan `bg-canvas` (latar) dan `bg-paper` (kartu) dipisah agar kartu putih terangkat dari latar gading.

## Mode Malam Festival

Tombol di header mengubah hero (banner utama, kepala halaman daftar dan detail, dan kartu komposisi) menjadi suasana malam lampion: latar hitam ulin, bintang kecil, dan aura emas di sekitar lampion. Perilakunya:

- Dipasang sebagai `html[data-festival="malam"]` dan dibaca varian CSS `malam:` di `theme.css`. Tidak ada gaya yang diganti lewat skrip.
- Pilihan disimpan di `localStorage` (`moso:tema-tidayu:malam`) dan dipulihkan setelah hidrasi. Tanpa JavaScript, halaman tampil dalam mode siang (konten tetap utuh). Sebelum hidrasi, pengguna mode malam melihat mode siang sesaat.
- Tombol `aria-pressed`; teks tombol tetap "Mode Malam Festival" (ikon bulan atau matahari menandai keadaan). Di bawah lebar 1280 px hanya ikon yang tampil, namanya tetap dibaca pembaca layar.
- Kontras pasangan malam (ivory dan emas di atas hitam ulin) 9,1:1 sampai 16,5:1.

## Interaksi

- **Galeri foto:** foto dibuka di dialog (`DetailDialog.vue`, berbasis `<dialog>` bawaan peramban): fokus terkurung, latar inert, `Esc` dan klik di luar panel menutup, fokus kembali ke foto yang dibuka.
- **Daftar layanan:** chip saring biaya (Semua, Gratis, Berbayar) muncul bila daftar memuat layanan gratis dan berbayar; berupa tombol `aria-pressed` dengan pengumuman jumlah lewat `aria-live`.
- **Karusel berita:** `li` tetap `listitem`; slide diberi `role="group"` di dalamnya.

## Aksesibilitas dan gerak

- axe-core (WCAG 2.0 sampai 2.2 AA dan best-practice): 0 pelanggaran pada beranda uji, halaman dengan slider dan karusel, daftar dan detail layanan, daftar dan detail berita, PPID, dan E-SAKIP, di 1280 px dan 375 px, mode siang dan malam.
- Gerak hanya `transform` dan `opacity`. `prefers-reduced-motion` dan "Hentikan animasi" di widget aksesibilitas (`html[data-a11y-motion=off]`) mematikan semua animasi; sudah diuji.
- Fokus keyboard: cincin dua warna (emas di luar, hitam ulin di dalam) yang terlihat di bidang terang maupun gelap.

## Font

Playfair Display (600 dan 700, normal dan miring) didaftarkan di `vite.config.ts` (alias `playfair`) dan `config/themes.php`, diunduh saat build dan disajikan dari origin sendiri; tidak ada request ke Google Fonts atau CDN. Plus Jakarta Sans dipakai bersama tema lain.

## Bagian yang dipakai bersama

Kontrak props dan logika `<script setup>` sama dengan tema lain (`ThemeCompletenessTest` memeriksa kelengkapan 17 blok, kerangka, tujuh tampilan (termasuk halaman galat), deskripsi di `config/themes.php`, dan tanpa warna mentah).
