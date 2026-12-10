# Rencana: Integrasi Satu Data dan JDIH ke Moso (v3.9.0)

Disusun 9 Desember 2026 dari kode `moso` (v3.8.0, commit `96b5dab`), `satudata-skw`, dan `jdihdprd`.
Taruh berkas ini di `docs/PLAN-INTEGRASI-SATUDATA-JDIH.md` pada repo moso.

## Tujuan

Setiap situs dinas di Moso bisa menampilkan:

1. **Dataset terbaru dinas dari Satu Data** (CKAN), dengan tautan ke portal `satudata.singkawangkota.go.id`.
2. **Produk hukum terbaru dari JDIH DPRD**, dengan tautan ke `jdih.dprd.singkawangkota.go.id`.

Keduanya berupa blok Page Builder baru yang dipasang pengelola sendiri, mengikuti pola integrasi Media Center yang sudah ada. Hanya repo moso yang diubah.

## Keputusan desain

- **Diambil di server, bukan di browser.** Moso memanggil API dari PHP, lalu `BlockHydrator` menyuntikkan hasilnya ke `data`. Tidak ada perubahan CORS di JDIH atau CKAN, dan CSP Moso tidak perlu ditambah (tidak ada gambar atau fetch dari browser).
- **Satu Data: data dari CKAN, tautan ke portal.** Portal `satudata.singkawangkota.go.id` (Next.js) tidak punya API daftar dataset, karena ia sendiri membaca CKAN. Jadi ada dua alamat terpisah: alamat CKAN untuk mengambil data, dan alamat portal untuk tautan. URL dataset di portal: `{portal}/@{organisasi}/{nama-dataset}`. Daftar per dinas: `{portal}/search?org={organisasi}`.
- **JDIH: endpoint publik yang sudah ada.** `GET {api}/dokumen?tipe=peraturan&sort=terbaru&per_page=N`, filter opsional `jenis` dan `status`. Tautan dokumen: `{situs}/dokumen/{id}`.
- **Pola keamanan sama dengan Media Center** (lihat `.ai/guidelines/security-owasp.md`): base URL hanya dari config, slug dari props divalidasi regex, tidak mengikuti redirect, timeout pendek, teks dijadikan teks polos, URL tautan dirakit sendiri dari slug atau ID yang sudah divalidasi.
- **Tidak pernah memutus halaman.** Kegagalan dicatat di log, tidak di-cache, dan blok menerima daftar kosong. Cache memakai `Cache::flexible` (stale-while-revalidate).
- **Opt-in.** `DefaultHomePageSeeder` tidak diubah; blok hanya muncul bila pengelola menambahkannya.

## Langkah 0: Verifikasi endpoint dari server Moso

Jalankan dari host atau container Moso produksi (memastikan firewall keluar mengizinkan):

```bash
# CKAN (ganti host bila CKAN pindah setelah pengembangan Satu Data selesai)
curl -s "https://data.singkawangkota.go.id/api/3/action/package_search?rows=2&sort=metadata_modified%20desc" | head -c 600
curl -s "https://data.singkawangkota.go.id/api/3/action/organization_list?all_fields=true&limit=5" | head -c 600

# JDIH
curl -s "https://jdih.dprd.singkawangkota.go.id/api/v1/dokumen?tipe=peraturan&sort=terbaru&per_page=2" | head -c 600
curl -s "https://jdih.dprd.singkawangkota.go.id/api/v1/referensi/jenis-peraturan" | head -c 600
```

Catat juga nama organisasi CKAN untuk tiap dinas (dipakai di props blok), dan pastikan `/dokumen?jenis=…` di situs JDIH memang membuka daftar tersaring.

## Langkah 1: Konfigurasi

| Berkas                       | Isi                                                                                                                                                                                                                                                          |
| ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `config/satudata.php` (baru) | `ckan_url` (`SATUDATA_CKAN_URL`, bawaan `https://data.singkawangkota.go.id`), `portal_url` (`SATUDATA_PORTAL_URL`, bawaan `https://satudata.singkawangkota.go.id`), `timeout` 5, `connect_timeout` 3, `cache.fresh` 900, `cache.stale` 21600, `max_items` 12 |
| `config/jdih.php` (baru)     | `api_url` (`JDIH_API_URL`, bawaan `https://jdih.dprd.singkawangkota.go.id/api/v1`), `site_url` (`JDIH_SITE_URL`, bawaan `https://jdih.dprd.singkawangkota.go.id`), timeout, cache, `max_items` 10                                                            |
| `.env.example`               | Variabel di atas, di samping `MEDIA_CENTER_BASE_URL`                                                                                                                                                                                                         |

## Langkah 2: Layanan pengambil data

### `App\Services\SatuData\SatuDataApiService`

- `latest(?string $organization, int $limit = 6): list<DatasetItem>`: `GET {ckan}/api/3/action/package_search` dengan `rows`, `sort=metadata_modified desc`, `include_private=false`, dan `fq=organization:"{org}"` bila diisi. Periksa `success === true`, baca `result.results`.
- `organizations(): list<array{name, title}>`: `organization_list?all_fields=true` per halaman 25 (`limit=25&offset=…`) sampai habis, cache 1 hari, untuk dropdown di inspector. CKAN membatasi `all_fields` diam-diam ke 25 (`ckan.group_and_organization_list_all_fields_max`), jadi `limit=100` saja menghilangkan sebagian organisasi (terbukti: 25 dari 31).
- `refresh(...)` untuk perintah warm (cache lama hanya diganti bila berhasil).
- `ORGANIZATION_PATTERN = '/^[a-z0-9_-]{2,100}$/'` (aturan nama CKAN).
- Klien HTTP: salin `client()` dari `MediaCenterApiService` (`withoutRedirecting`, `acceptJson`, User-Agent, retry hanya untuk error koneksi, 5xx, dan 429).

### `App\Services\SatuData\DatasetItem` (readonly, `fromArray`/`toArray`)

`id`, `title`, `description` (dari `notes`, markdown dibuang, teks polos maks. 220 karakter), `organization_title`, `formats` (unik, huruf besar, maks. 4, dari `resources[].format`), `resource_count`, `updated_at` (ISO 8601, zona `Asia/Pontianak`), `url` (`{portal}/@{organization.name}/{name}`, hanya bila kedua slug lolos pola).

### `App\Services\Jdih\JdihApiService`

- `latest(?string $jenis, ?string $status, int $limit = 5): list<LegalDocumentItem>`: `GET {api}/dokumen` dengan `tipe=peraturan`, `sort=terbaru`, `per_page`, dan `jenis`/`status` bila diisi. Baca `data`.
- `jenisOptions(): list<array{kode, nama}>`: `GET {api}/referensi/jenis-peraturan`, cache 1 hari.
- `refresh(...)` untuk perintah warm.
- `JENIS_PATTERN = '/^[a-z0-9-]{1,80}$/'` (sama dengan validasi API JDIH); `status` hanya `berlaku` atau `dicabut`.

### `App\Services\Jdih\LegalDocumentItem` (readonly)

`id` (hanya digit), `title`, `jenis`, `nomor`, `tahun`, `status`, `enacted_at` (dari `tanggal_penetapan`), `url` (`{site}/dokumen/{id}`).

## Langkah 3: Blok Page Builder

Ikuti urutan di `.ai/guidelines/moso-architecture.md` → "Menambah tipe blok baru".

| Bagian             | Satu Data                                                                               | JDIH                                                                                      |
| ------------------ | --------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------- |
| Kelas blok         | `Blocks/SatuDataDatasetsBlock.php`, type `SatuDataDatasets`                             | `Blocks/JdihProdukHukumBlock.php`, type `JdihProdukHukum`                                 |
| Label              | "Dataset Satu Data"                                                                     | "Produk Hukum JDIH"                                                                       |
| Props bawaan       | `title` "Data Terbuka", `limit` 6 (1 sampai 12), `columns` 3 (2/3), `organization` null | `title` "Produk Hukum Terbaru", `limit` 5 (1 sampai 10), `jenis` null, `status` "berlaku" |
| Hasil `hydrate()`  | `items`, `index_url` (`{portal}/search?org=…` atau `{portal}/search`)                   | `items`, `index_url` (`{site}/dokumen`, plus `?jenis=` bila ada)                          |
| Daftar di registry | `BlockRegistry::BLOCKS`                                                                 | `BlockRegistry::BLOCKS`                                                                   |

Lalu di frontend:

- `resources/js/types/blocks.ts`: tipe props dan data kedua blok.
- `resources/js/Builder/blockDefinitions.ts`: ikon (mis. `Database` dan `Scale` dari Lucide) dan ringkasan.
- `resources/js/Builder/inspectors/SatuDataDatasetsInspector.vue` (dropdown organisasi) dan `JdihProdukHukumInspector.vue` (dropdown jenis dan status).
- `PageBuilderController`: kirim `satudataOrganizations` dan `jdihJenisOptions` ke halaman `admin/pages/Builder`, seperti `categories` dan `mediaCenterModes`. Bila sumber tidak bisa dijangkau, kirim daftar kosong dan inspector menampilkan isian teks biasa.
- Tema `resources/js/Themes/TemaModern/Components/SatuDataDatasets.vue` dan `JdihProdukHukum.vue`:
    - Satu Data: kartu berisi judul, ringkasan, label format (CSV, XLSX, …), tanggal diperbarui, nama organisasi.
    - JDIH: daftar dengan jenis + nomor/tahun, judul, lencana status (Berlaku/Dicabut), tanggal penetapan.
    - Keduanya: tautan keluar diberi tanda ikon dan teks untuk pembaca layar ("membuka situs Satu Data"); bila `items` kosong, tampilkan kalimat singkat dan tombol ke `index_url`, jangan blok kosong.
    - Hanya merender props, tanpa memanggil API, dan netral terhadap dinas (aturan `.ai/guidelines/frontend-themes.md`).

## Langkah 4: Cache hangat terjadwal

- `app/Console/Commands/WarmSatuDataCache.php` (`satudata:warm`) dan `WarmJdihCache.php` (`jdih:warm`), meniru `WarmMediaCenterCache`: kumpulkan kombinasi props unik dari blok di halaman terbit, panggil `refresh()`.
- `routes/console.php`: jadwalkan keduanya `everyFifteenMinutes()->withoutOverlapping()`.

## Langkah 5: Tes dan pemeriksaan

Pest dengan `Http::fake()` (contoh di `tests/Feature/Services/MediaCenter` dan `tests/Feature/Console/WarmMediaCenterCacheTest.php`):

- Layanan: respons normal dinormalisasi benar; slug tidak valid ditolak tanpa permintaan keluar; error 500, timeout, atau `success: false` menghasilkan `[]` dan tidak di-cache; redirect tidak diikuti; HTML di judul atau deskripsi menjadi teks polos; URL tautan dirakit dari slug atau ID.
- Blok: `rules()` menolak props buruk, `normalize()` mengisi bawaan, `hydrate()` mengembalikan `items` dan `index_url`.
- Page Builder: halaman dengan kedua blok bisa disimpan dan dirender di situs publik.
- Perintah warm: hanya mengambil kombinasi dari halaman terbit; kegagalan mempertahankan cache lama.

Lalu jalankan `composer ci:check` (Pint, PHPStan, tes Pest, `npm run check`, `npm run types:check`, tes widget), dan cek aksesibilitas sesuai `docs/ACCESSIBILITY.md`.

## Langkah 6: Dokumentasi dan rilis

- `CHANGELOG.md`: bagian `[3.9.0]` (Ditambahkan: dua blok, dua layanan, dua perintah warm, variabel `.env`).
- `package.json`: versi `3.9.0`.
- `docs/DEPLOY.md`: variabel baru, dan catatan bahwa server Moso harus bisa menjangkau host CKAN dan JDIH.
- `.ai/guidelines/moso-architecture.md`: tambah `SatuData` dan `Jdih` di tabel "Lokasi kode" dan satu butir di bagian Page Builder.
- PR ke `main` dengan judul "feat: blok Satu Data dan JDIH di Page Builder (v3.9.0)".

## Kriteria selesai

- Pengelola bisa menambah kedua blok, memilih organisasi CKAN atau jenis peraturan dari dropdown, dan melihat hasilnya di pratinjau.
- Situs publik menampilkan data nyata; bila CKAN atau JDIH mati, halaman tetap terbuka dan blok menampilkan tautan ke sumber.
- Semua tes, PHPStan, Pint, dan pemeriksaan frontend lulus.

## Hal yang masih perlu dipastikan

1. Host CKAN final setelah pengembangan Satu Data (cukup ubah `SATUDATA_CKAN_URL`).
2. Nama organisasi CKAN untuk tiap dinas.
3. Apakah situs JDIH menerima `?jenis=` di halaman `/dokumen` (dipakai untuk "Lihat semua").

---

# Lampiran: Tema baru "TemaSingkawang" berbasis INA Digital Design System (IDDS)

Ditambahkan 10 Desember 2026 atas permintaan Dhesta. Masih tahap rencana. Dikerjakan **setelah** v3.9.0 (blok Satu Data dan JDIH), sebagai rilis terpisah (usulan v3.10.0), supaya kedua pekerjaan tidak saling menghambat.

## Tujuan

Tema publik kedua untuk situs perangkat daerah, di samping TemaModern. Komponennya memakai **IDDS** (`@idds/vue`, lisensi MIT), warnanya bernuansa **Kota Singkawang**, dan animasinya halus serta tetap aksesibel. Pengelola memilih tema ini per situs, dan backend, Page Builder, maupun data tidak berubah.

## Cakupan

- Folder baru `resources/js/Themes/TemaSingkawang/` dengan struktur sama seperti TemaModern: `theme.css`, `Layouts/`, `Components/`, `Views/`, `Partials/`, `README.md`.
- Satu komponen untuk **setiap tipe blok yang ada**: HeroBanner, HeroSlider, AksesCepat, LayananList, NewsGridHybrid, NewsCarousel, AgendaKegiatan, RichText, dan dua blok baru v3.9.0 (SatuDataDatasets, JdihProdukHukum). Jika satu komponen belum ada, `FallbackBlock` tetap menangani.
- Views: indeks dan detail berita, daftar dan detail layanan, PPID, E-SAKIP.
- Registrasi: `VITE_THEMES=TemaModern,TemaSingkawang`, `config/themes.php` → `fonts`, dan pilihan tema di pengaturan situs.
- Tidak menyentuh panel admin, yang tetap memakai shadcn-vue + reka-ui.

## Cara memasang IDDS tanpa merusak bagian lain

Temuan analisis: `@idds/vue/index.css` bersifat global (menata `body` dan font, tanpa `@layer`), memuat Inter dari Google Fonts, dan `idds.css` menimpa palet bawaan Tailwind (`blue`, `neutral`, …).

- **Hanya diimpor di `TemaSingkawang/theme.css`**, yang dikompilasi sebagai bundle CSS tema tersendiri. Admin dan TemaModern tidak ikut terpengaruh.
- **Jangan impor `@idds/vue/index.css` mentah.** Gunakan CSS per komponen atau salinan yang dibungkus `@layer components`. Hapus `@import` Google Fonts (sejalan dengan CSP dan kebijakan self-host font Moso).
- **Token brand sendiri.** Isi variabel `--ina-primary-*`, `--ina-secondary-*`, dan seterusnya dengan palet Singkawang di bawah, ganti `setBrandTheme('panrb')`, dan jangan pakai brand instansi pusat.
- **Komponen diimpor satu per satu** (`import { Button, Badge, Pagination } from '@idds/vue'`) agar bundle kecil.
- **Uji SSR Inertia** (`npm run build:ssr`) di awal (spike hari ke-1). Bila ada komponen IDDS yang menyentuh `window` saat render server, bungkus dengan `<ClientOnly>` atau ganti dengan komponen sendiri.
- **Font:** Plus Jakarta Sans tetap self-host (alias `jakarta`), dipetakan ke variabel font IDDS.

## Palet warna "nuansa Singkawang" (draf)

Diambil dari identitas kota: pesisir dan Pantai Pasir Panjang, perbukitan Gunung Poteng, serta lampion merah-emas Cap Go Meh dan semangat Tidayu (Tionghoa, Dayak, Melayu). **Harus dicocokkan dulu dengan warna lambang resmi Kota Singkawang (Perda lambang daerah) dan disetujui Diskominfo** sebelum dibekukan.

| Token                  | Peran                                        | Nuansa                               | Nilai awal (oklch)                   |
| ---------------------- | -------------------------------------------- | ------------------------------------ | ------------------------------------ |
| `laut-50…950`          | Warna utama: header, tautan, tombol          | Biru laut pesisir, sedikit kehijauan | `laut-700` ≈ `oklch(0.45 0.11 225)`  |
| `bukit-50…900`         | Sekunder: lencana, ilustrasi, aksen data     | Hijau perbukitan                     | `bukit-600` ≈ `oklch(0.52 0.12 155)` |
| `lampion-500…700`      | Aksen terbatas: sorotan, CTA khusus, ornamen | Merah lampion                        | `lampion-600` ≈ `oklch(0.55 0.2 27)` |
| `emas-200…400`         | Aksen hangat: garis hias, badge "terbaru"    | Emas                                 | `emas-400` ≈ `oklch(0.84 0.15 85)`   |
| `pasir`, `ink`, `line` | Latar, teks, garis                           | Krem pasir pantai dan tinta gelap    | `pasir` ≈ `oklch(0.98 0.012 85)`     |

Aturan pemakaian: merah lampion maksimal sekitar 10% permukaan (aksen, bukan latar besar), kontras teks minimal 4.5:1 (WCAG AA, cek tiap pasangan), dan status bahaya/galat tetap memakai token `negative` IDDS agar tidak tertukar dengan aksen budaya. Motif ornamen (pola awan atau kisi lampion) dibuat sebagai SVG tipis di hero dan footer, tidak di area isi.

## Animasi

Prinsipnya: halus, singkat, dan tidak menghalangi membaca.

| Tempat                      | Animasi                                                                            | Teknik                                                     |
| --------------------------- | ---------------------------------------------------------------------------------- | ---------------------------------------------------------- |
| Hero                        | Judul dan tombol muncul berurutan (fade + naik 8px), ornamen lampion berayun pelan | CSS `@keyframes`, sekali saat masuk                        |
| Blok saat di-scroll         | Kartu berita, layanan, dataset, dan produk hukum muncul bertahap (stagger 60ms)    | `useIntersectionObserver` (@vueuse, sudah ada) + class CSS |
| Kartu dan tombol            | Hover: naik 2px dan bayangan, ikon panah bergeser                                  | `transition` 150–200ms                                     |
| Angka statistik (Satu Data) | Hitung naik saat terlihat                                                          | `requestAnimationFrame`, hanya di klien                    |
| Pindah halaman              | Transisi lembut antarhalaman                                                       | View Transitions API (opsional, progresif)                 |
| Memuat data                 | Skeleton IDDS                                                                      | Komponen `Skeleton`                                        |

Wajib sesuai `docs/ACCESSIBILITY.md` dan `docs/SOP-FRONTEND.md`:

- Semua animasi mati di `prefers-reduced-motion: reduce` **dan** saat "Hentikan animasi" di widget aksesibilitas aktif.
- Hanya `transform` dan `opacity` (tanpa animasi layout) agar tetap mulus di ponsel murah.
- Konten tetap terlihat tanpa JavaScript dan SSR (animasi masuk hanya ditambahkan setelah hydrate). Tidak ada yang berkedip lebih dari 3 kali per detik.
- Karusel tetap punya tombol jeda, seperti di TemaModern.

## Tahapan dan perkiraan waktu

| No  | Tahap                 | Hasil                                                                                | Perkiraan |
| --- | --------------------- | ------------------------------------------------------------------------------------ | --------- |
| 1   | Spike teknis          | IDDS terpasang di bundle tema, CSS global ternetralisir, SSR lulus                   | 1 hari    |
| 2   | Token dan desain      | `theme.css` palet Singkawang, `DESIGN-SINGKAWANG.md`, cek kontras, persetujuan warna | 1–2 hari  |
| 3   | Kerangka              | `SiteLayout`, header, footer, navigasi ponsel, ornamen                               | 1–2 hari  |
| 4   | Komponen blok         | 10 komponen blok (8 lama + 2 baru)                                                   | 3–4 hari  |
| 5   | Views                 | Berita, layanan, PPID, E-SAKIP                                                       | 2 hari    |
| 6   | Animasi               | Lapisan animasi + reduced motion + widget                                            | 1–2 hari  |
| 7   | QA                    | Aksesibilitas (axe + manual), Lighthouse ponsel, uji per dinas, `composer ci:check`  | 1–2 hari  |
| 8   | Dokumentasi dan rilis | README tema, CHANGELOG, PR                                                           | 0,5 hari  |

**Total sekitar 2–3 minggu** untuk satu orang, setelah v3.9.0 selesai.

## Kriteria selesai

- Pengelola bisa memilih TemaSingkawang per situs. Semua blok Page Builder tampil benar, termasuk pratinjau di Builder.
- TemaModern dan panel admin tidak berubah sama sekali (dicek dengan tangkapan layar sebelum dan sesudah).
- Tidak ada request ke Google Fonts atau CDN luar, dan CSP tidak dilonggarkan.
- Lighthouse ponsel: Aksesibilitas ≥ 95, Performa ≥ 85. Semua animasi mati saat reduced motion dan saat widget "Hentikan animasi" aktif.

## Yang perlu dipastikan

1. Warna resmi lambang Kota Singkawang dan apakah ada pedoman identitas visual dari Pemkot atau Diskominfo.
2. Nama tema final (usulan: `TemaSingkawang`).
3. Apakah tema ini menjadi bawaan untuk situs baru atau hanya pilihan.
