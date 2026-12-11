# Desain TemaLangit

Tema publik ketiga moso. Kode di `resources/js/Themes/TemaLangit/`. Dibuat dari nol (bukan modifikasi TemaModern atau TemaSingkawang) atas permintaan pengelola: lebih rapi, berikon, beranimasi, dan berwarna ramah pengguna.

## Arah

- **Biru langit + kuning matahari.** Lebih cerah dan ringan daripada biru tua TemaModern. Header, hero, dan footer terang; tidak ada bidang gelap besar kecuali foto banner dengan lapisan biru tua.
- **Ikon di setiap bagian.** Judul bagian memakai chip kuning berikon (Berita, Agenda, Layanan, Satu Data, JDIH), kartu layanan berikon, dan tautan akses cepat berchip kuning. Semua ikon `@lucide/vue`, hiasan saja (`aria-hidden`).
- **Sudut membulat dan bayangan lembut.** `--radius-card: 1.25rem`, tombol dan menu berbentuk pil.
- **Gerak halus.** Judul hero naik pelan, kartu muncul bertahap saat di-scroll (`v-reveal`), kartu terangkat saat disorot, awan dan matahari di hero melayang pelan.

## Palet

Semua token di `theme.css`. Kontras dihitung `npm run theme:contrast -- TemaLangit` (38 pasangan, ambang 4,5:1 untuk teks dan 3:1 untuk ikon dan fokus; hasil terakhir 0 masalah, terendah 4,30:1 untuk ikon `brand-600` di atas `brand-100`).

| Peran                       | Token                                        | Pemakaian                                                          |
| --------------------------- | -------------------------------------------- | ------------------------------------------------------------------ |
| Bidang langit               | `brand-50`, `brand-100`, `brand-200`         | Hero, footer, chip, latar bagian selang-seling (`mist`)            |
| Tautan dan tombol           | `brand-700` (teks 7,1:1), `brand-800`        | Tautan, tombol utama (teks putih)                                  |
| Judul                       | `brand-950`                                  | Judul dan teks tebal                                               |
| Warna terang (hanya hiasan) | `brand-300` sampai `brand-500`               | Garis, bayangan, ornamen. **Tidak untuk teks.**                    |
| Kuning matahari             | `gold-200` sampai `gold-400`                 | Tombol ajakan (teks `brand-950`), chip ikon, tanggal agenda, fokus |
| Teks dan bidang netral      | `ink`, `ink-muted`, `canvas`, `mist`, `line` | Isi, latar, garis pemisah                                          |

Semua warna di dalam gamut sRGB (peramban tidak memetakan ulang, jadi rasio kontras sama dengan hitungan). Saat mengubah warna terang, jalankan skrip kontras: ia juga gagal bila chroma keluar gamut.

## Aksesibilitas dan gerak

- axe-core 4.14 (WCAG 2.0 sampai 2.2 AA): 0 pelanggaran pada beranda, daftar dan detail layanan, daftar dan detail berita, PPID, dan E-SAKIP, di 1280 px dan 390 px.
- Gerak hanya `transform` dan `opacity`. `prefers-reduced-motion` dan "Hentikan animasi" di widget aksesibilitas (`html[data-a11y-motion=off]`) mematikan semua animasi dan menampilkan konten sepenuhnya; sudah diuji.
- Konten selalu terlihat tanpa JavaScript dan saat SSR: keadaan awal animasi (`data-reveal=pending`) baru dipasang di peramban setelah hidrasi, dan tidak untuk elemen yang sudah terlihat.
- Header lengket memakai `scroll-padding-top` agar tautan `#anchor` dan fokus keyboard tidak tertutup.

## Bagian yang dipakai bersama

`Core/ShareButtons.vue` (tombol bagikan berita) dan semua komponen di `resources/js/Core` memakai token umum, jadi otomatis mengikuti palet tema ini.
