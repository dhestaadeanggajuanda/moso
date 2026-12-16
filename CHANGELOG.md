# Changelog

Semua perubahan penting proyek ini dicatat di sini. Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan penomoran versi mengikuti [Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

## [4.6.0] - 2026-12-16

### Ditambahkan

- **Halaman Hasil Survei Kepuasan Masyarakat (`/survei/hasil`)** di keempat tema: nilai **IKM** (format `83,45`), **mutu pelayanan** (huruf A–D beserta keterangannya), ringkasan temuan sebagai daftar poin, **infografis** bergambar, dan tombol **unduh laporan lengkap (PDF)**, dikelompokkan per tahun (terbaru dulu; dalam satu tahun: tahunan, semester, lalu triwulan) dengan penyaring tahun (`?tahun=`; halaman terfilter ber-`noindex`). Hanya hasil yang diterbitkan yang tampil. Halaman `/survei` menampilkan tautan "Lihat hasil survei" bila sudah ada hasil terbit; `site.links.survey_results` tersedia untuk tema.
- **Pengelolaan di admin: menu "Hasil survei"** (daftar dengan filter tahun, tambah/ubah/hapus, pratinjau PDF termasuk untuk hasil yang belum terbit). Isian: tahun, periode (tahunan, semester I/II, triwulan I–IV), judul, tanggal terbit, nilai IKM, ringkasan (satu butir per baris, maks. 8 butir × 300 karakter), infografis dipilih dari **Pustaka Media** (teks alternatif wajib bila ada gambar), dan PDF. Hasil baru bisa disimpan sebagai draf; untuk diterbitkan minimal ada satu dari IKM, ringkasan, infografis, atau PDF.
- **Mutu dihitung dari nilai IKM, bukan diketik:** A (Sangat Baik) 88,31–100,00; B (Baik) 76,61–88,30; C (Kurang Baik) 65,00–76,60; D (Tidak Baik) di bawah 65,00, sesuai Tabel II Permenpan RB No. 14 Tahun 2017 (Berita Negara 708/2017), sehingga angka dan huruf tidak bisa saling bertentangan.
- **Permission baru `survey_results.manage`** (Super Admin, Approver, dan Editor). **Jalankan `RolesAndPermissionsSeeder` setelah migrasi** agar Approver dan Editor yang sudah ada mendapatkannya; Super Admin tidak perlu.
- **Laporan PDF disimpan privat** (disk `s3_private`, seperti E-SAKIP) dan diunduh lewat route aplikasi `unduh/hasil-survei/{id}` yang mengalihkan ke URL sementara; hanya untuk hasil yang terbit dan berpdf (selain itu 404). Infografis memakai berkas dari Pustaka Media (bucket publik) dan tidak ikut terhapus saat hasil survei dihapus.
- Tema wajib menyediakan `Views/SurveyResults.vue` (didaftarkan di `ThemeCompletenessTest`); halaman memakai tampilan cadangan bila tema belum punya.
- Migrasi baru `create_survey_results_table`: jalankan `php artisan migrate --force`.

## [4.5.0] - 2026-12-16

### Ditambahkan

- **Halaman Survei Kepuasan Masyarakat (`/survei`)** di keempat tema. Sumbernya dipilih Super Admin di **Pengaturan situs → Survei Kepuasan Masyarakat**: formulir **SPBE Survei Digital** yang dibuka di jendela (modal) di atas halaman, atau **tautan survei lain** yang dibuka di tab baru. Formulir SPBE baru dimuat saat tombol "Isi survei sekarang" ditekan, jadi pengunjung yang tidak membukanya tidak memanggil situs luar. Jendela memakai `<dialog>` bawaan peramban (fokus terkunci, Esc dan klik latar menutup, fokus kembali ke tombol, gulir latar dikunci) dan bingkainya bersandbox (`allow-scripts allow-same-origin allow-forms`, tanpa navigasi atas).
- **Alamat embed SPBE divalidasi ketat dan dirakit ulang:** hanya `https://surveidigital.spbe.go.id/embed/survey/<kode>/embed/view/` (tanpa kredensial, port, atau fragmen); nama layanan pada `jenis_layanan` boleh berspasi dan disimpan ter-encode. Host SPBE harus diizinkan admin server lewat `CSP_FRAME_SRC` (CSP tidak dilonggarkan secara global); tanpa itu pilihan SPBE ditolak saat disimpan dan Pengaturan menampilkan peringatan. Nilai tersimpan diperiksa ulang tiap halaman dibuka, jadi alamat yang tidak lagi lolos (mis. host dicabut dari `CSP_FRAME_SRC`) berubah menjadi keadaan "belum dibuka" alih-alih bingkai kosong.
- Halaman `/survei` selalu terbuka; bila belum diatur ia menampilkan "Survei belum dibuka" (dengan `noindex`) sehingga tautan di menu tidak berujung 404. `site.links.survey` tersedia untuk tema.
- Slug `survei` dicadangkan untuk halaman sistem (`ReservedSlugs`). Halaman Page Builder yang sudah memakai slug itu perlu diganti sebelum deploy.
- Tema wajib menyediakan `Views/SurveyShow.vue` (didaftarkan di `ThemeCompletenessTest`); halaman memakai tampilan cadangan bila tema belum punya.

## [4.4.0] - 2026-12-16

### Diubah

- **Produk hukum JDIH pindah sumber** dari API `jdih.dprd.singkawangkota.go.id` ke feed `https://jdih.singkawangkota.go.id/feed/document.json`. Feed berupa satu berkas JSON berisi seluruh dokumen (654 objek, sekitar 800 KB atau 60 KB terkompresi, tanpa paginasi, filter, maupun `304`), jadi penyaringan, pengurutan terbaru (tanggal penetapan, lalu pengundangan, lalu tahun, lalu ID), dan pembatasan jumlah kini dilakukan di moso. Feed diambil sekali lalu di-cache (segar 15 menit, boleh basi sampai 6 jam), hasil tiap kombinasi blok di-cache terpisah, dan `jdih:warm` mengambil feed sekali untuk semua blok.
- **Konfigurasi:** `JDIH_API_URL` diganti `JDIH_FEED_URL` (bawaan feed baru), `JDIH_SITE_URL` bawaannya kini `https://jdih.singkawangkota.go.id`, `JDIH_TIMEOUT` bawaan 8 detik, ditambah `JDIH_MAX_BYTES` dan `JDIH_EXCLUDE_TYPES`. Instance tanpa baris `JDIH_*` di `.env` otomatis memakai alamat baru; baris `JDIH_SITE_URL` yang masih menunjuk DPRD harus dihapus atau diganti (lihat `docs/DEPLOY.md` bagian 8).
- **Keamanan tetap:** permintaan hanya ke `JDIH_FEED_URL`, redirect tidak diikuti, timeout pendek, respons yang terlalu besar ditolak, teks jadi teks polos, kegagalan tidak di-cache dan blok tampil kosong dengan tautan ke JDIH. Tautan dokumen tidak diambil mentah dari feed: `/dokumen/{id}-{slug}` dirakit dari `idData` dan slug yang lolos pola ketat, dan hanya diterima bila asal tautan di feed (skema, host, port) sama dengan `JDIH_SITE_URL` dan `id` sama dengan `idData` (slug tidak bisa diturunkan dari judul; tautan `/dokumen/{id}` saja menghasilkan 404 di situs JDIH).
- Status dokumen kini **"Berlaku" dan "Tidak berlaku"** (sesuai feed; nilai tersimpan `tidak-berlaku`). Blok lama yang menyimpan `dicabut` otomatis dibaca sebagai `tidak-berlaku`, dan kode jenis lama seperti `peraturan-walikota` tetap cocok karena kode jenis adalah slug dari nama jenis di feed. Kode jenis lama yang tidak ada di feed baru (mis. `keputusan-dprd`) menampilkan daftar kosong dengan tautan ke JDIH.
- **"Semua jenis" hanya menampilkan peraturan** (sama dengan `tipe=peraturan` di API lama): feed JDIH mencampur peraturan dengan naskah akademik, rancangan, buku, majalah, dan putusan, yang dilewati kecuali dipilih eksplisit di dropdown jenis (daftar dilewati bisa diatur lewat `JDIH_EXCLUDE_TYPES`). Dropdown jenis kini diambil dari feed, lengkap dengan jumlah dokumen.
- Tombol "Lihat semua produk hukum" mengarah ke `/dokumen/peraturan` atau, bila blok memilih jenis, ke daftar JDIH yang disaring jenis itu.

### Diperbaiki

- Saat feed JDIH tidak terjangkau, setiap blok Produk Hukum di satu halaman mencoba ulang sendiri-sendiri (tiga percobaan per blok, masing-masing sampai timeout), sehingga halaman menunggu lama. Setelah satu pengambilan gagal, pengambilan berikutnya ditunda semenit; hanya blok pertama yang menunggu, dan cache lama tetap disajikan bila ada.
- Dropdown jenis peraturan di inspector blok tidak berganti menjadi isian teks saat daftar jenis tidak bisa dimuat bila blok sudah punya jenis tersimpan, sehingga editor tidak bisa mengisi kode jenis lain. Kini isian teks (dengan penjelasan) tampil setiap kali daftar dari sumber kosong.

## [4.3.0] - 2026-12-15

### Diperbaiki

- **Dropdown menu (submenu) tidak pernah tampil di situs publik.** `MenuResource` mengirim `children` sebagai koleksi resource yang terbungkus `{"data": [...]}` di props Inertia, sehingga `link.children.length` di header keempat tema selalu `undefined` dan induk seperti "Profil" hanya tampil sebagai tautan biasa. `children` kini selalu berupa array biasa di semua tingkat (API publik `/api/v1/menus` tidak berubah bentuknya). Tes regresi mengunci bentuk data di semua tingkat.
- Footer keempat tema kini menampilkan sub-menu (bersarang sampai tiga tingkat); sebelumnya hanya tingkat teratas.

### Ditambahkan

- **Item menu tanpa tujuan (kelompok).** Item boleh tanpa halaman maupun URL: di situs ia menjadi judul yang membuka daftar sub-menunya (mis. "Profil" → Struktur Organisasi, Visi dan Misi). Formulir menu mendapat pilihan "Tanpa tujuan (hanya membuka sub-menu)", dan pohon admin menandainya "Kelompok". Kelompok tanpa sub-menu yang tampil (draf, nonaktif, atau kosong) otomatis disembunyikan di situs, tetapi tetap terdaftar di admin.
- **Blok Sematan Halaman** di Page Builder untuk menampilkan halaman situs lain (mis. grafik atau dasbor yang berisi skrip) dalam bingkai. Skrip tetap tidak berjalan di halaman moso: ia berjalan di dalam bingkai bersandbox milik situs asalnya (tanpa `allow-top-navigation`, tidak bisa membaca halaman induk). Hanya situs yang didaftarkan admin server di `CSP_FRAME_SRC` yang diterima: divalidasi saat menyimpan (https saja, tanpa kredensial di URL, bukan host moso sendiri, pencocokan host/port mengikuti semantik CSP), diperiksa ulang saat dirender (host yang dicabut menjadi kartu penjelasan + tautan), dan menjadi satu-satunya tambahan `frame-src`. Judul wajib (nama bingkai untuk pembaca layar), tinggi 200 sampai 1600 px, selalu ada tautan "Buka … di tab baru". CSP global tidak dilonggarkan.
- `App\Support\EmbedOrigins` dan contoh `CSP_FRAME_SRC` di `.env.example`; catatan penggunaan di `docs/DEPLOY.md` bagian 10.
- **Blok Gambar atau PDF** (`BerkasTunggal`) di Page Builder untuk menampilkan satu gambar atau satu berkas PDF di halaman. Gambar dipilih atau diunggah lewat Pustaka Media (di-decode ulang menjadi WebP seperti blok gambar lain) dan tampil sebagai `<figure>` dengan teks alternatif wajib, judul, dan keterangan opsional. PDF diunggah langsung di inspector dan **disimpan di bucket privat** (`s3_private`) lewat `SecureDocumentService` (hanya PDF sungguhan: tanda tangan `%PDF-`, maksimal 20 MB), tidak masuk Pustaka Media. Di situs publik PDF tampil sebagai kartu berkas (ikon, judul, keterangan, ukuran) dengan tombol **Buka PDF** yang membuka tab baru; tanpa `<iframe>`, jadi CSP tidak dilonggarkan. Ada di keempat tema.
- Tabel `block_files` (uuid, nama tampilan, ukuran, pengunggah) dan rute unduh `/unduh/berkas/{uuid}` (throttle `downloads`): pengunjung hanya mendapat URL bertanda tangan 5 menit saat berkas dipakai halaman **terbit**; halaman draf atau diarsipkan menjawab 404 kecuali bagi pengguna yang boleh melihat daftar halaman. Path penyimpanan tidak pernah dikirim ke peramban.
- Perintah `blockfiles:prune` (terjadwal harian) menghapus PDF yang diunggah tetapi tidak lagi dipakai halaman mana pun (termasuk draf dan arsip) setelah 2 hari. Migrasi berjalan otomatis saat container `app` start.

## [4.2.0] - 2026-12-14

### Ditambahkan

- **Urutan item di inspector Page Builder** kini bisa diatur (tombol Naik, Turun, Hapus) di semua blok yang punya daftar item: Akses Cepat, Angka Kunci, dan misi di Profil Pimpinan (sebelumnya tidak bisa diurut), serta Tautan Terkait, Galeri Foto, FAQ, dan Banner Bergeser (sebelumnya masing-masing punya salinan sendiri dengan label berbeda).
- Satu pola bersama: `useListEditor`, `ListItemActions.vue`, dan `ListAddButton.vue` di `resources/js/Builder`. Nama tombol menyebut jenis, posisi, dan jumlah ("Naikkan tautan 2 dari 5"), tombol nonaktif di ujung daftar, tinggi 40 px, dan muat di panel pengaturan 20 rem maupun panel geser di ponsel.
- Setiap perubahan diumumkan ke pembaca layar ("Tautan 2 dipindah ke posisi 1 dari 5."). Fokus keyboard ikut item yang dipindah (beralih ke tombol arah sebaliknya saat item sampai di ujung), pindah ke isian item baru setelah Tambah, dan ke item di sekitarnya setelah Hapus. Petunjuk "3 dari 12 tautan" di bawah tombol Tambah menjelaskan batasnya.
- Tes: Vitest untuk logika urutan dan composable (`npm run test:js`, ikut `composer ci:check`), dan Pest yang mengunci bahwa server menyimpan urutan item persis seperti dikirim untuk ketujuh jenis blok.

### Diubah

- Item daftar di inspector memakai kunci stabil, bukan nomor urut, sehingga isian dan fokus ikut item saat dipindah.

## [4.1.0] - 2026-12-14

### Ditambahkan

- **Tombol WhatsApp mengambang** di kanan bawah semua halaman situs publik, satu komponen bersama (`resources/js/Core/WhatsAppFloat.vue`) untuk keempat tema. Target 56 px, `aria-label` menyebut bahwa tautan membuka tab baru, `target="_blank" rel="noopener noreferrer"`, menjauhi area aman layar. Denyut ringan hanya dua kali dan mati saat pengunjung memilih "kurangi gerak" atau menyalakan "Hentikan animasi". Tersembunyi bila nomor kosong atau bukan nomor seluler yang valid.
- Warna tombol lewat token `--color-wa` dan `--color-wa-ink` di tiap `theme.css` (hijau tua, bukan hijau resmi WhatsApp yang gagal kontras dengan teks putih), dengan pasangan baru di `npm run theme:contrast`.
- `App\Support\WhatsAppNumber`: satu-satunya tempat normalisasi nomor (buang karakter non-angka, `0812…` dan `+62 812…` menjadi `62812…`, tautan `https://wa.me/<nomor>`). `SiteContext` mengirim `contact.whatsapp` (`number`, `url`, `display`).
- Halaman Pengaturan: isian `contact.phone` kini berlabel **Nomor WhatsApp** dengan teks bantuan, dan memberi peringatan bila nomor yang tersimpan bukan nomor seluler (mis. telepon rumah dari data lama).

### Diubah

- **Widget aksesibilitas pindah ke kiri bawah** di situs publik (kanan bawah dipakai tombol WhatsApp). Tombol dan panel kini memakai `env(safe-area-inset-*)`. Paket `@moso/a11y-widget` tetap bawaan `bottom-right` untuk aplikasi lain.
- Tautan kontak di header, footer, menu ponsel, PPID, dan layanan memakai komponen bersama `Core/ContactPhone.vue`: nomor WhatsApp membuka `wa.me` di tab baru dengan ikon WhatsApp; nomor lama yang bukan nomor seluler tetap tampil sebagai teks dan tautan `tel:` seperti sebelumnya.
- Footer keempat tema diberi ruang bawah agar baris hak cipta dan versi tidak tertutup dua tombol sudut di layar sempit.
- Isian nomor kini divalidasi saat disimpan (hanya bila nilainya diubah, sehingga nomor lama non-WhatsApp tidak memblokir penyimpanan pengaturan lain). Key tetap `contact.phone`: tidak ada migrasi data.

## [4.0.0] - 2026-12-13

### Diubah

- **Nomor versi naik ke 4.0.0 tanpa perubahan kode aplikasi.** Tidak ada perubahan perilaku, konfigurasi, skema database, atau API; instance 3.20.0 dapat dipakai apa adanya dan tidak perlu migrasi.
- **Riwayat git ditulis ulang**: hash commit dan tag `v3.x` berubah, isi berkas sama persis. Salinan repo (clone) yang sudah ada perlu disinkronkan ulang: `git fetch origin --tags --force`, lalu `git reset --hard origin/main` (hanya bila tidak ada pekerjaan lokal yang belum dikirim).

### Ditambahkan

- `docs/PANDUAN-DEPLOY-PEMULA` (`.docx` dan `.md`): bagian **10.1 "CSS tidak termuat saat situs dibuka lewat HTTPS (reverse proxy)"**. Berisi gejala (CSP memblokir CSS `http://` pada halaman `https://`), penyebab (`X-Forwarded-Proto` tidak sampai atau `TRUSTED_PROXIES` tidak mencakup pengirim), pemeriksaan dengan `curl`, dan lima langkah perbaikan, tanpa melonggarkan CSP.

## [3.20.0] - 2026-12-13

### Diperbaiki

- **Halaman galat situs publik tidak mengikuti tema terpilih.** Alamat yang tidak ada (404), akses ditolak (403), terlalu banyak permintaan (429), galat server (500), dan pemeliharaan (503) tampil sebagai halaman polos bawaan Laravel ("Not Found") tanpa header, footer, font, dan warna tema. Lebih buruk, saat pengunjung mengeklik tautan internal ke halaman yang tidak ada, Inertia menampilkan halaman galat itu sebagai **modal HTML mentah** di atas halaman. Kini galat-galat itu dirender tema terpilih (`site/Error` dan `Views/ErrorPage` di tiap tema), dengan kode status HTTP yang benar, `Retry-After` pada 429, `noindex`, dan tautan kembali ke beranda, berita, dan layanan; pada 429 dan 5xx ada tombol "Muat ulang halaman". Panel admin, login, pengaturan akun, API, dan permintaan JSON tetap memakai penanganan bawaan, begitu pula galat server saat `APP_DEBUG=true` (agar jejak tumpukan tetap terlihat). Bila tema tidak bisa dirender (mis. database mati saat galat 500), yang tampil tetap halaman bawaan.

### Diubah

- **Setiap tema wajib menyediakan `Views/ErrorPage.vue`** (diperiksa `ThemeCompletenessTest`); tema pihak ketiga yang belum menyediakannya tetap aman karena `site/Error` punya tampilan cadangan.

### Ditambahkan

- **TemaTidayu ("Singkawang TIDAYU")** (`resources/js/Themes/TemaTidayu`): tema publik keempat bernuansa warisan Tionghoa, Dayak, dan Melayu. Putih gading hangat dengan merah lampion (#B91C1C), emas (#D97706), hijau zamrud (#047857), dan hitam kayu ulin (#1C1917); judul serif Playfair Display (self-host) dan isi Plus Jakarta Sans. Header kaca lengket dengan garis tiga warna, menu ponsel, dan tombol **Mode Malam Festival** yang mengubah hero menjadi suasana malam lampion dengan aura emas (disimpan di peramban, mati di `prefers-reduced-motion`). Hero berkomposisi SVG inline (lampion dan Awan Larat, perisai Talawang, Pucuk Rebung), pembatas manik-manik Dayak dan Pucuk Rebung songket, enam ilustrasi vektor pengganti foto di kartu berita, kartu akses cepat sebagai "tiga pilar" dengan aksen bergilir, dan Profil Pimpinan sebagai bidang gelap editorial dengan visi berupa kutipan. Interaksi: foto galeri dibuka di dialog aksesibel (Esc dan klik di luar menutup, fokus kembali) dan chip saring biaya (Semua, Gratis, Berbayar) di daftar layanan. Semua 17 blok Page Builder, halaman berita, layanan, PPID, dan E-SAKIP tersedia. Kontras 67 pasangan warna lolos `npm run theme:contrast -- TemaTidayu`, axe WCAG 2.2 AA bersih di mode siang dan malam. Bukan tema bawaan: aktifkan lewat `VITE_THEMES=TemaModern,TemaTidayu` (tema pertama = bawaan), build ulang image, lalu pilih di **Pengaturan situs → Tema situs** atau per halaman. Dokumen: `docs/DESIGN-TIDAYU.md`.
- Font **Playfair Display** didaftarkan di `vite.config.ts` (alias `playfair`) dan `config/themes.php`; hanya dimuat di situs yang memakai TemaTidayu.
- `npm run theme:contrast -- TemaTidayu`: pasangan kontras khusus TemaTidayu (kartu putih, Mode Malam, emas untuk teks).

## [3.19.0] - 2026-12-12

### Diperbaiki

- **Page Builder di ponsel dan layar sedang:** isi editor lebih lebar daripada layar (401 px di layar 390 px) dan dipotong tanpa bisa digulir, sehingga tombol "Simpan susunan", ikon hapus, dan kolom isian terpotong. Penyebabnya kolom grid tanpa batas lebar (`grid` tanpa `grid-cols-*` melebar mengikuti isi paling lebar, di sini deretan kartu palet) dan elemen grid tanpa `min-w-0`. Selain itu grid tiga kolom aktif mulai layar 1024 px padahal sidebar admin memakai 256 px: kolom susunan halaman hanya 88 px di 1024 px dan 344 px di 1280 px.
- Susunan editor kini mengikuti **lebar area editor**, bukan lebar layar: satu kolom di bawah 48rem, dua kolom (kanvas dan pengaturan blok; palet dilipat di atasnya) sampai 64rem, tiga kolom di atasnya. Kanvas tidak lagi lebih sempit dari ±420 px di layar mana pun.
- Di susunan satu kolom, pengaturan blok tidak lagi tersembunyi di bawah daftar blok (mengetuk blok tidak terlihat bereaksi): kini muncul di **panel geser** dengan tombol "Selesai", dan fokus pindah ke panel. Blok yang baru ditambahkan langsung terbuka isinya dan digulir ke tampilan.
- Palet blok di layar sempit berupa daftar dilipat ("Tambah blok") dengan satu ketukan per blok, bukan deretan kartu yang digeser menyamping dan bentrok dengan gestur geser jari. Tombol aksi blok dibesarkan menjadi 40 px dan boleh turun ke baris kedua; pegangan seret tidak lagi memicu gulir halaman.
- Kolom pengaturan blok di layar lebar bisa digulir sendiri (tinggi dibatasi setinggi layar) sehingga isian paling bawah di blok panjang tetap terjangkau.

### Ditambahkan

- **Versi moso di footer** ketiga tema publik ("Pemerintah Kota Singkawang · moso v3.18.1"). Nomor dibaca dari `package.json` oleh `App\Support\AppVersion` dan dikirim lewat `SiteContext` (`site.version`, `null` bila tidak terbaca sehingga footer tidak menampilkannya).

## [3.18.1] - 2026-12-12

### Diperbaiki

- **TemaModern, detail layanan:** daftar "Ringkasan layanan" memakai markup `<dl>` yang tidak valid (ikon dan `div` pembungkus langsung di dalam `dl`), dilaporkan axe sebagai `definition-list` dan `dlitem` (4 butir). Kini memakai pola `dl > div > dt + dd` seperti TemaSingkawang dan TemaLangit; tampilannya tidak berubah. Setelah perbaikan, axe WCAG 2.2 AA tidak menemukan pelanggaran di semua tampilan publik (beranda, berita, layanan, PPID, E-SAKIP) pada ketiga tema.
- **TemaModern, palet:** tiga token (`brand-50`, `gold-300`, `mc`; `local-soft` ikut karena merujuk `brand-50`) berada di luar gamut sRGB sehingga peramban memetakan ulang warnanya. Chroma diturunkan ke nilai tertinggi yang masih di dalam gamut (0,014 jadi 0,013; 0,13 jadi 0,129; 0,085 jadi 0,079), selisihnya tidak terlihat. `npm run theme:contrast -- TemaModern` kini lolos tanpa peringatan gamut; `DESIGN.md` disesuaikan.

## [3.18.0] - 2026-12-12

Empat blok Page Builder baru, tanpa integrasi luar: Galeri Foto, Profil Pimpinan, Tautan Terkait, dan Angka Kunci.

### Ditambahkan

- **Galeri Foto** (`GaleriFoto`): 1 sampai 12 foto dari unggahan atau Pustaka Media dalam 2, 3, atau 4 kolom (di desktop; 1 kolom di ponsel). **Teks alternatif wajib** untuk setiap foto dan tidak bisa disimpan kosong; keterangan opsional. Foto dimuat malas, tanpa lightbox. Foto yang path-nya tidak valid dilewati, dan blok tanpa satu pun foto valid tidak dirender.
- **Profil Pimpinan** (`ProfilPimpinan`): foto (opsional, ada penampung bila kosong), nama, jabatan, sambutan (baris kosong memisahkan paragraf), visi, dan sampai 10 misi. Semua teks polos. Teks alternatif foto kosong menjadi "Foto {nama}".
- **Tautan Terkait** (`TautanTerkait`): sampai 12 kartu tautan ke situs terkait (mis. SP4N-LAPOR!, JDIH, Satu Data) dengan ikon dari delapan pilihan dan keterangan singkat. Setiap alamat wajib lolos `SafeUrl`; tautan ke situs lain dibuka di tab baru dengan penanda untuk pembaca layar. Sengaja tanpa logo pihak ketiga (hak pakai dan ukuran belum diputuskan).
- **Angka Kunci** (`AngkaKunci`): sampai 6 angka penting yang **diisi manual** (nilai berupa teks bebas seperti "12.480", "98%", "Rp 1,2 M"), dengan label, keterangan, ikon, dan catatan periode atau sumber data. Tidak ada penghitung otomatis: angka dari data yang belum lengkap bisa menyesatkan, sedangkan angka manual punya penanggung jawab.
- Empat inspector di Page Builder, komponen `BlockImageField` bersama (unggah, pilih dari pustaka, teks alternatif; teks alternatif terisi dari pustaka bila masih kosong), ikon dan ringkasan di kanvas, serta komponen untuk TemaModern, TemaSingkawang, dan TemaLangit. `ThemeCompletenessTest` menjaga keempatnya ada di setiap tema.
- Pasangan warna Angka Kunci dan ikon blok ditambahkan ke `npm run theme:contrast`.

### Catatan

- Galeri Foto, Profil Pimpinan, dan Angka Kunci yang baru ditambahkan masih kosong (nama dan jabatan, foto dan teks alternatif, atau nilai dan label): halaman tidak bisa disimpan sebelum diisi, jadi tidak ada nama, foto, atau angka contoh yang terbit tanpa sengaja. Tautan Terkait diawali satu contoh nyata (SP4N-LAPOR!) yang bisa diganti atau dihapus.
- Beranda bawaan (`DefaultHomePageSeeder`) tidak berubah: blok baru bersifat pilihan.

## [3.17.0] - 2026-12-12

Tiga blok Page Builder baru, tanpa integrasi luar: Dokumen Terbaru, Pengumuman, dan FAQ.

### Ditambahkan

- **Dokumen Terbaru** (`DokumenTerbaru`): dokumen terbit terbaru dari Informasi Publik (PPID), E-SAKIP, atau keduanya (pilihan `source`), 1 sampai 10 dokumen, digabung dan diurutkan menurut tanggal terbit. Memakai baris dokumen tema yang sama dengan halaman PPID dan E-SAKIP. Berkas tidak pernah ditautkan langsung: unduhan lewat route aplikasi yang mengalihkan ke URL storage bertanda tangan. Tampil dengan baik saat belum ada dokumen, dan menyertakan tautan "Semua dokumen PPID" dan/atau "Semua dokumen E-SAKIP".
- **Pengumuman** (`Pengumuman`): kotak pengumuman di sebuah halaman, tingkat **Info** atau **Penting** (ikon dan label teks, bukan hanya warna), isi teks polos maksimal 500 karakter, tautan opsional (wajib lolos `SafeUrl`, teks dan alamat diisi berpasangan), dan **tanggal kedaluwarsa** opsional: blok tidak dirender setelah akhir hari itu (zona waktu aplikasi, dihitung di server).
- **FAQ** (`Faq`): sampai 20 pertanyaan dan jawaban teks polos (baris kosong memisahkan paragraf). Memakai `<details>` asli sehingga berfungsi tanpa JavaScript dan dapat dioperasikan keyboard. Blok baru berisi satu butir kosong: halaman tidak bisa disimpan sebelum diisi, jadi tidak ada teks contoh yang terbit tanpa sengaja.
- Tiga inspector di Page Builder (FAQ dengan tombol naikkan, turunkan, dan hapus per pertanyaan), ikon dan ringkasan di kanvas, dan komponen untuk TemaModern, TemaSingkawang, dan TemaLangit. `ThemeCompletenessTest` menjaga ketiganya ada di setiap tema.
- Pasangan warna kotak pengumuman ditambahkan ke `npm run theme:contrast`.

### Catatan

- Beranda bawaan (`DefaultHomePageSeeder`) tidak berubah: blok baru bersifat pilihan.
- `npm run theme:contrast -- TemaModern` melaporkan empat token di luar gamut sRGB (`brand-50`, `gold-300`, `local-soft`, `mc`); semua rasio kontras lolos. Palet TemaModern sengaja tidak diubah di rilis ini.

## [3.16.0] - 2026-12-12

Tema publik ketiga, **TemaLangit**.

### Ditambahkan

- **TemaLangit** (`resources/js/Themes/TemaLangit`): tema baru dari nol dengan biru langit yang cerah dan aksen kuning matahari. Header lengket yang terang, hero langit dengan matahari dan awan yang melayang pelan, tepi awan menuju footer, dan footer terang. Setiap judul bagian punya ikon dalam chip kuning (Berita, Agenda, Layanan, Satu Data, JDIH), kartu layanan berikon, tautan akses cepat berchip kuning, dan tanggal agenda berlatar kuning. Kartu muncul bertahap saat di-scroll dan terangkat saat disorot. Semua 10 blok Page Builder, halaman berita (dengan tombol bagikan), layanan, PPID, dan E-SAKIP tersedia. Bukan tema bawaan: aktifkan lewat `VITE_THEMES=TemaModern,TemaLangit` (tema pertama = bawaan), build ulang image, lalu pilih di **Pengaturan situs → Tema situs** atau per halaman.
- Gerak aman: hanya `transform` dan `opacity`, konten tetap terlihat penuh tanpa JavaScript dan saat SSR, dan semua animasi mati saat `prefers-reduced-motion` atau "Hentikan animasi" di widget aksesibilitas (diuji).
- `docs/DESIGN-LANGIT.md` (palet, peran warna, kontras, gerak) dan README tema.
- `tests/Feature/Themes/ThemeCompletenessTest.php`: setiap folder tema wajib punya komponen untuk setiap tipe blok, kerangka dan views, deskripsi di `config/themes.php`, serta tanpa kode warna mentah.

### Diubah

- `npm run theme:contrast` kini menerima nama tema (`npm run theme:contrast -- TemaLangit`; bawaan tetap TemaSingkawang) dengan daftar pasangan umum dan khusus tema. Untuk TemaLangit: 38 pasangan lolos, semua warna di dalam gamut sRGB.
- Hasil axe-core 4.14 (WCAG 2.0 sampai 2.2 AA) untuk TemaLangit: 0 pelanggaran pada beranda, daftar dan detail layanan, daftar dan detail berita, PPID, dan E-SAKIP di 1280 px dan 390 px.

## [3.15.0] - 2026-12-12

Halaman berita lebih ringkas dan bisa dibagikan ke media sosial.

### Ditambahkan

- **Tombol bagikan** di halaman detail berita (atas dan bawah artikel): WhatsApp, Facebook, X, Telegram, **Salin tautan**, dan tombol **Bagikan** bawaan ponsel bila peramban mendukungnya. Tautan jaringan berupa `<a>` biasa sehingga berfungsi tanpa JavaScript dan saat SSR; salin tautan punya cadangan untuk halaman tanpa izin clipboard dan mengumumkan "Tautan artikel disalin" ke pembaca layar. Komponennya satu, `Core/ShareButtons.vue`, dan memakai token warna umum sehingga ikut gaya tema mana pun (TemaModern, TemaSingkawang, dan tema berikutnya).
- Prop `article.url` (alamat lengkap artikel) dari `Site\ArticleController@show`. Dipakai tombol bagikan dan tag baru di `<head>`: `og:url`, `og:locale`, `rel="canonical"`, dan `twitter:card` (`summary_large_image` bila artikel punya gambar), supaya pratinjau saat dibagikan ke WhatsApp, Facebook, dan X rapi.

### Diubah

- **Detail berita lebih ringkas** di TemaModern dan TemaSingkawang: kolom baca 3xl (sebelumnya 4xl, gambar 5xl), judul lebih kecil (`text-2xl` ponsel sampai `text-4xl`), padding atas dan bawah dipangkas, kategori menjadi chip kecil sebaris dengan tanggal dan penulis, gambar utama berada di kolom yang sama dengan isi, dan jarak antarparagraf, judul bagian, serta garis pemisah di `.prose-moso` dirapatkan (juga berlaku untuk blok Teks Page Builder).

## [3.14.0] - 2026-12-12

Dashboard admin yang berisi ringkasan kerja, menggantikan halaman kerangka kosong bawaan starter kit.

### Ditambahkan

- **Dashboard** (`DashboardController`): kartu ringkasan yang menyesuaikan peran, dan tiap kartu hanya dihitung bila pengguna berhak melihatnya (sama dengan menu sidebar). Berisi: **Menunggu review** (Editor, Approver), **Siap terbit** (Approver), **Perlu revisi** (penulis melihat artikelnya sendiri; Editor bila ada), **Artikel terbit**, **jumlah Layanan** (total dan yang tampil di situs), **Agenda mendatang**, dan **Gambar di pustaka** beserta jumlah yang belum punya teks alternatif. Tiap kartu menaut ke daftar yang sudah tersaring.
- Daftar **artikel terbaru** (lima teratas) dengan jumlah per status yang menaut ke daftar tersaring, dan **agenda terdekat**. Kontributor dan Penulis hanya melihat artikelnya sendiri, sama seperti daftar Artikel.
- Tombol pintasan **Tulis artikel**, **Tambah agenda**, **Unggah gambar**, dan **Lihat situs** sesuai hak pengguna.
- Peringatan **aktifkan 2FA** dengan tautan ke pengaturan Keamanan bagi Super Admin dan Approver yang belum mengaktifkannya (halaman ini tidak termasuk yang dialihkan paksa).
- `ReviewQueue`: perhitungan antrean review/terbit dipindah dari `Admin\ArticleController` ke layanan bersama, dipakai daftar Artikel dan Dashboard.

### Dihapus

- Komponen `PlaceholderPattern` bawaan starter kit yang tidak dipakai lagi.

## [3.13.0] - 2026-12-11

Pemilih pustaka media kini juga ada di form Agenda dan blok banner Page Builder.

### Ditambahkan

- **Agenda**: tombol "Pilih gambar dari pustaka" di samping unggah berkas. Pilihan pustaka dikirim sebagai `media_id` (berkas unggahan tetap didahulukan, dan memilih berkas membatalkan pilihan pustaka). Mengganti atau menghapus gambar agenda tidak menghapus berkas pustaka.
- **Page Builder**: tombol "Pilih dari pustaka" di blok **Banner Utama** dan di tiap slide **Banner Bergeser**, hanya tampil bagi pemegang izin `media.upload`. Teks alternatif dari pustaka terisi bila kolomnya masih kosong (nama bawaan kamera tetap dibiarkan kosong). Unggah dari dalam pemilih memakai folder `agendas` (Agenda) atau `page-builder` (banner).
- Respons JSON pustaka kini menyertakan `path`, yang disimpan blok Page Builder.

### Diubah

- `HeroBannerBlock::IMAGE_PATH_PATTERN` menerima foto dari semua folder pustaka (`media`, `articles`, `agendas`, `page-builder`; daftarnya `Media::FOLDERS`), bukan hanya `page-builder`, supaya banner bisa memakai gambar yang sudah ada. Logo (`branding`), path privat, dan path bebas tetap ditolak. Tes menjaga pola dan `Media::FOLDERS` tetap sama.
- `POST /admin/media` menerima `folder` `agendas` dan `page-builder` selain `media` dan `articles`.
- Gambar banner yang dipakai di halaman Page Builder ikut dihitung di daftar pemakaian, jadi tidak bisa dihapus dari menu Media selama masih dipakai.

## [3.12.0] - 2026-12-11

Pustaka media: gambar yang pernah diunggah bisa dilihat, dipilih ulang, dan dikelola, tanpa mengunggah lagi.

### Ditambahkan

- **Menu Media (Pustaka media)** di panel admin: kotak gambar dengan pencarian (nama, teks alternatif) dan saringan jenis (Artikel, Agenda, Banner halaman, Unggahan pustaka), unggah beberapa gambar sekaligus, serta panel rincian untuk mengubah nama dan **teks alternatif**, menyalin alamat gambar, dan melihat **di mana gambar dipakai** (artikel termasuk yang sudah dihapus lunak, agenda, halaman Page Builder). Gambar yang masih dipakai **tidak bisa dihapus** dan pesan galatnya menyebut tempat pemakaiannya; yang tidak dipakai dihapus dari pustaka dan dari bucket.
- **Pemilih pustaka** (`MediaPicker`) di editor artikel (tombol "Sisipkan gambar dari pustaka media" di toolbar) dan di **Gambar utama** artikel ("Pilih gambar utama dari pustaka"). Teks alternatif yang sudah ditulis di pustaka ikut terisi; bila belum ada, diturunkan dari nama gambar. Unggah dari dalam pemilih langsung memilih gambar barunya.
- Setiap gambar publik yang diunggah lewat `SecureUploadService` (artikel, agenda, banner halaman, pustaka) otomatis tercatat di tabel baru `media` (path, folder, nama asli, ukuran, dimensi, pengunggah). Logo situs sengaja tidak dicatat. Kegagalan mencatat tidak menggagalkan unggahan.
- Izin baru `media.manage` (Editor dan Approver; Super Admin lewat `Gate::before`): mengubah dan menghapus gambar milik siapa pun. Izin `media.upload` yang sudah ada (Approver, Editor, Penulis, Kontributor) kini dipakai untuk melihat pustaka, mengunggah, dan mengubah atau menghapus **unggahan sendiri**. Isi pustaka (nama, gambar) terlihat oleh semua pemegang `media.upload`, karena bucketnya memang publik; judul artikel orang lain di daftar pemakaian disembunyikan dari yang tidak berhak menyuntingnya.
- Perintah `php artisan media:import [--dry-run]` mencatat gambar lama di bucket (folder `articles`, `agendas`, `page-builder`, `media`) ke pustaka. Aman dijalankan berulang dan tidak menggandakan catatan. Butuh izin `s3:ListBucket` yang sudah ada di kebijakan pengguna aplikasi.

### Diubah

- `POST /admin/articles/images` (`ArticleImageController`) diganti `POST /admin/media` dengan `folder=articles`; editor artikel memakai rute baru. Batasnya sama (30 unggahan per menit).
- **Mengganti gambar tidak lagi menghapus berkas lama dari bucket bila gambar itu tercatat di pustaka** (mis. mengganti gambar utama artikel atau gambar agenda), karena berkasnya mungkin dipakai di tempat lain. Berkas yang tidak tercatat (logo, berkas lama sebelum impor) tetap dihapus seperti sebelumnya. Bersihkan lewat menu Media.

### Saat memperbarui

Migrasi berjalan otomatis. Jalankan seeder peran sekali per instance agar `media.manage` terpasang, lalu impor gambar lama:

```bash
docker compose exec app php artisan db:seed --class=RolesAndPermissionsSeeder --force
docker compose exec app php artisan media:import
```

## [3.11.1] - 2026-12-11

Perbaikan tampilan halaman publik sesudah logout dan penjelasan kewajiban 2FA untuk Super Admin dan Approver.

### Diperbaiki

- **Halaman publik tampil tanpa gaya tema** (kartu berbingkai hitam polos, tautan "Lewati ke konten utama" terlihat di pojok kiri atas) setelah logout atau setelah menekan logo di halaman login. Kunjungan Inertia hanya mengganti isi halaman, bukan `<head>`, padahal panel admin dan halaman auth memuat `app.css` sedangkan situs publik memuat CSS tema. Klien kini mengirim `X-Moso-Styles` (kelompok CSS halaman yang tampil) dan middleware `ReloadWhenStylesheetsDiffer` menjawab dengan muat ulang penuh (`409` + `X-Inertia-Location`) bila halaman tujuan memakai kelompok lain, termasuk antartema berbeda. Terbukti di peramban: sebelum perbaikan hanya `app-*.css` yang termuat, sesudahnya `theme-*.css` ikut.
- **Pengguna baru bertipe Super Admin atau Approver "terjebak" di halaman Keamanan** tanpa penjelasan. Penyebabnya kewajiban 2FA untuk kedua peran itu, bukan kata sandi, tetapi pesan `two-factor-required` tidak pernah ditampilkan dan hilang setelah mengganti kata sandi. Halaman Keamanan sekarang menampilkan penjelasan berbahasa Indonesia dengan langkah mengaktifkan 2FA selama 2FA belum dikonfirmasi (dihitung dari status pengguna, bukan dari flash), dan menyebut bahwa mengganti kata sandi tidak diperlukan.

## [3.11.0] - 2026-12-11

Editor isi artikel ala WordPress, tanggal terbit dan teks alternatif gambar terisi otomatis, serta perbaikan error 500 saat penyimpanan gambar gagal.

### Ditambahkan

- **Editor isi artikel ala WordPress** (TipTap): tebal, miring, garis bawah, judul bagian (H2/H3), daftar berpoin dan bernomor, kutipan, tautan, urungkan dan ulangi, serta sisipkan gambar langsung dari tombol di toolbar. Tab **HTML** tetap ada untuk kontrol penuh. Isinya tetap disaring `HtmlSanitizer` di server, dan gambar hanya diterima dari bucket publik sendiri. Toolbar bisa dipakai dengan keyboard (`role="toolbar"`, `aria-pressed`) dan klik mouse tidak memutus fokus dari editor. Artikel lama yang memuat elemen yang tidak dikenal editor visual (tabel, video, figure, dan sejenisnya) dibuka langsung di tab HTML dengan peringatan, supaya elemen itu tidak hilang diam-diam saat disimpan.
- `POST /admin/articles/images` (`ArticleImageController`): unggah gambar untuk isi artikel. Diproses sama seperti gambar utama (WebP, metadata dibuang), dibatasi 30 permintaan per menit, dan memakai izin membuat artikel.
- Form artikel: **Tanggal terbit terisi otomatis dengan waktu sekarang** (zona waktu aplikasi, dari server). Bila tidak diubah, tombol Terbitkan memakai waktu saat tombol ditekan, bukan jam saat halaman dibuka.
- Form artikel: **Teks alternatif gambar utama terisi dari nama berkas** ("penyerahan-bantuan_RW-05.jpg" menjadi "Penyerahan bantuan RW 05"). Ketikan penulis tidak ditimpa. Nama bawaan kamera ("IMG_2026…") dibiarkan kosong karena tidak berarti bagi pembaca layar. Gambar di dalam isi artikel juga ditawari teks alternatif dari nama berkas sebelum disisipkan.
- **Ringkasan** diberi penjelasan di form (kartu daftar berita, paragraf pembuka, deskripsi mesin pencari). Bila dikosongkan, server mengisinya dari awal isi artikel (teks polos, maks. 200 karakter, dipotong di batas kata, judul bagian dilewati).

### Diperbaiki

- **Error 500 saat menerbitkan artikel dengan gambar** bila server S3 tidak menjawab (mis. `502 Bad Gateway` dari proxy atau WAF). Disk `s3` memakai `throw => true`, sehingga kegagalan `PutObject` menjadi pengecualian yang tidak ditangkap. Sekarang `SecureUploadService::storeImage` menangkapnya, mencatatnya lewat `report()`, dan menampilkan pesan di bawah kolom gambar; judul dan isi tetap di form, dan tidak ada artikel setengah jadi yang tersimpan.
- Isi artikel yang hanya berisi markup kosong dari editor (`<p></p>`, `&nbsp;`) kini ditolak dengan pesan "Isi artikel wajib diisi."; isi yang hanya berupa gambar tetap diterima.
- `docker/deploy/app/nginx-host.conf`: tambah `proxy_buffer_size 16k`, `proxy_buffers 8 16k`, dan `proxy_busy_buffers_size 32k`. Tanpa itu Nginx membalas `502` (`upstream sent too big header`) di halaman `/login` karena cookie sesi terenkripsi dan header keamanan melebihi penyangga bawaan; beranda tetap terbuka sehingga masalahnya baru ketahuan saat login pertama. Terbukti dengan Nginx sungguhan: `/login` 502 sebelum, 200 sesudah.

### Dokumentasi

- `docs/PANDUAN-DEPLOY-PEMULA.md` (dan versi Word `docs/PANDUAN-DEPLOY-PEMULA.docx`): panduan deploy untuk pemula, lima website satu per satu (Bapenda, Dishub, Dukcapil, Dinkes, Diskominfo) di server baru tanpa aaPanel, masing-masing dengan database dan Redis sendiri. Memuat pembuatan bucket, policy, dan user lewat konsol web RustFS (dengan gambar), `.env` dan compose per website, Nginx dan HTTPS, pemeriksaan akhir, serta cara memperbarui kode moso ke semua website yang sudah berjalan. Langkah-langkahnya dijalankan di server development, termasuk dua temuan: kolom Password konsol RustFS memotong diam-diam di 40 karakter, dan daftar bucket menulis "Private" untuk policy Custom.
- `docs/DEPLOY-PRODUKSI.md`: panduan deploy produksi manual untuk satu OPD satu website, satu database, dan satu pasang bucket. Memuat langkah membuat bucket, policy baca-publik, policy dan user per OPD di RustFS (`rc`), folder dan `.env` per OPD, proyek compose terpisah, reverse proxy, uji akses, cadangan, pembaruan, dan tabel masalah umum. Perintah S3 dan skrip ujinya sudah dijalankan pada RustFS 1.0.1.

## [3.10.0] - 2026-12-10

Tema publik kedua, **TemaSingkawang**, berbasis INA Digital Design System (IDDS) dengan nuansa Kota Singkawang, dan pilihan tema di Pengaturan situs. TemaModern, panel admin, dan semua blok Page Builder tidak berubah.

### Ditambahkan

- Tema **TemaSingkawang** (`resources/js/Themes/TemaSingkawang`): kerangka halaman, 10 komponen blok (semua tipe blok termasuk Satu Data dan JDIH), dan semua halaman (berita, artikel, layanan, detail layanan, PPID, E-SAKIP). Palet biru pesisir, hijau perbukitan, dan aksen lampion; ornamen lampion berayun, ombak, dan pola kisi; judul hero naik tanpa memudar, kartu muncul bertahap saat digulir. Semua gerak mati saat `prefers-reduced-motion` dan "Hentikan animasi" di widget aksesibilitas. **Palet masih sementara**, belum disetujui Diskominfo (`docs/DESIGN-SINGKAWANG.md`).
- Pilihan **Tema situs** di Pengaturan situs (Super Admin), tampil bila lebih dari satu tema dikompilasi. Menggantikan pengisian kunci `theme.active` sebagai teks bebas, yang kini ditolak karena salah ketik jatuh diam-diam ke tema bawaan. Perubahan dicatat di audit log (`settings.site_theme_changed`). Nama dan deskripsi tema di `config/themes.php` → `labels`.
- Ketergantungan `@idds/vue` 1.6.70 (MIT), versi dikunci. Hanya komponen `Badge` yang dipakai; komponen lain tidak dipakai karena tidak cocok untuk portal konten (alasan di dokumen desain).
- `npm run idds:subset` menghasilkan subset CSS IDDS (sekitar 15 KB dari 300 KB), `npm run idds:check` memastikannya sinkron, dan `npm run theme:contrast` menguji kontras semua pasangan warna langsung dari `theme.css`. Keduanya dijalankan oleh `composer ci:check`.
- `docs/DESIGN-SINGKAWANG.md` (desain, palet, kontras, bukti pengujian, cara mengganti palet) dan `docs/SPIKE-IDDS.md` (hasil uji kelayakan IDDS).

### Diubah

- `VITE_THEMES` kini punya contoh `TemaModern,TemaSingkawang` di `.env.example`. Bawaan tetap hanya `TemaModern`: TemaSingkawang tidak ikut terkompilasi sampai diaktifkan.

### Aksesibilitas

- TemaSingkawang lolos axe-core 4.14 (WCAG 2.0 sampai 2.2 AA) tanpa pelanggaran pada 7 jenis halaman di 1280 px dan 390 px, dan kontras setiap teks diukur langsung di peramban. Dua pola yang berasal dari TemaModern diperbaiki di tema baru: dua formulir pencarian di beranda kini punya nama berbeda, dan daftar ringkasan layanan memakai struktur `<dl>` yang valid. TemaModern belum diperbaiki.

## [3.9.0] - 2026-12-10

Dua blok Page Builder baru yang menampilkan data dari luar: dataset terbaru dari Satu Data dan produk hukum terbaru dari JDIH DPRD. Pola dan pengamanannya sama dengan berita Media Center: data diambil dari server, tidak pernah dari browser, dan kegagalan sumber tidak pernah memutus halaman.

### Ditambahkan

- Blok **Dataset Satu Data** (`SatuDataDatasets`): dataset terbaru dari CKAN Satu Data Kota Singkawang (urut waktu diperbarui), bisa dibatasi ke satu organisasi (dinas). Kartu menampilkan judul, ringkasan, label format (CSV, XLSX, ...), tanggal diperbarui, dan nama organisasi, dengan tautan ke halaman dataset di portal Satu Data dan ke daftar lengkapnya.
- Blok **Produk Hukum JDIH** (`JdihProdukHukum`): peraturan terbaru dari JDIH DPRD Kota Singkawang, bisa disaring per jenis peraturan dan status (Berlaku atau Dicabut). Daftar menampilkan jenis, nomor, dan tahun, judul, lencana status, dan tanggal penetapan, dengan tautan ke dokumen dan ke daftar lengkap di situs JDIH.
- Editor Page Builder: inspector untuk kedua blok dengan dropdown organisasi dan jenis peraturan yang diambil dari sumbernya (cache sehari). Bila sumber tidak terjangkau, dropdown berubah menjadi isian teks dan editor tetap terbuka; nilai yang sudah tersimpan tidak hilang bila tidak ada lagi di daftar.
- Layanan `App\Services\SatuData\SatuDataApiService` dan `App\Services\Jdih\JdihApiService`, dengan `config/satudata.php` dan `config/jdih.php`. Variabel `.env`: `SATUDATA_CKAN_URL`, `SATUDATA_PORTAL_URL`, `JDIH_API_URL`, `JDIH_SITE_URL` (serta `*_TIMEOUT`, `*_CONNECT_TIMEOUT`, dan `*_CACHE_FRESH`/`*_CACHE_STALE` bila perlu). Tautan dirakit server dari slug dan ID yang sudah divalidasi, bukan diambil dari respons sumber.
- Perintah `satudata:warm` dan `jdih:warm` (dijadwalkan tiap 15 menit) menjaga cache tetap segar untuk kombinasi yang dipakai halaman terbit. Cache lama hanya diganti bila pengambilan berhasil.
- Komponen tema `SatuDataDatasets` dan `JdihProdukHukum` di TemaModern. Tautan keluar membuka tab baru dan diberi keterangan untuk pembaca layar.
- `App\Services\Content\PlainText`: pengubah HTML dan markdown dari sumber luar menjadi teks polos, dipakai kedua layanan baru.

### Keamanan

- Permintaan keluar hanya ke host dari config, tanpa mengikuti redirect, dengan timeout pendek. Slug organisasi, kode jenis, dan status dari props blok divalidasi dengan pola ketat dan tidak pernah berupa URL; nilai yang tidak lolos tidak pernah mengirim permintaan.
- Judul dan deskripsi dari sumber luar selalu teks polos (tanpa HTML dan penanda markdown), sehingga aman dirender tanpa `v-html`.
- Kegagalan sumber (timeout, 5xx, `success: false`, bentuk respons salah) dicatat di log, tidak di-cache, dan menghasilkan blok kosong dengan tautan ke sumber.

## [3.8.0] - 2026-10-22

Penerbitan semudah WordPress (alur Sederhana, peran Penulis, tanggal terbit lampau, halaman teks), kelola pengguna, tampilan awal website, opsi MySQL dan Redis di host, dan asisten penulis berita. Asisten: draf berita atau liputan kegiatan disusun oleh layanan pusat moso-agentic dari judul, foto, dan deskripsi pendek. Fitur ini mati sampai `AGENTIC_ENABLED=true`.

### Ditambahkan

- Alur penerbitan **Sederhana** seperti WordPress, menjadi bawaan setiap website. Super Admin bisa menggantinya ke alur **Bertahap** (ajukan, setujui, terbitkan oleh orang lain) di Pengaturan → Alur penerbitan artikel; perubahannya dicatat di log audit (`settings.article_workflow_changed`).
    - Tombol **Terbitkan** langsung di form artikel, di samping Simpan draf. Penerbitan tetap lewat `ArticleWorkflow`, jadi riwayat, log audit, dan pemeriksaan penanda AI tetap berlaku.
    - Kolom **Tanggal terbit**: boleh tanggal lampau untuk kegiatan yang baru diberitakan, tanggal mendatang berarti dijadwalkan. Tanggal artikel terbit bisa dikoreksi.
    - Peran baru **Penulis** (seperti Author di WordPress): menulis dan menerbitkan artikelnya sendiri. Editor menjadi admin harian: menerbitkan dan mengubah semua artikel serta mengelola menu. Kontributor tetap perlu diterbitkan Editor.
- **Halaman teks**: saat membuat halaman, pilih Halaman teks (isi diketik langsung di form, cocok untuk Profil atau Visi Misi) atau Halaman blok (Page Builder). Isi halaman teks disimpan sebagai satu blok Teks dan disanitasi seperti di Page Builder.
- Tampilan awal untuk setiap website dinas: `db:seed` membuat beranda terbit (Banner, Akses Cepat, Layanan Publik, Berita Terkini, Agenda Kegiatan) dan menu header dasar bila belum ada, tanpa konten contoh, dan tidak pernah menimpa susunan admin (`DefaultHomePageSeeder`). Panduan tema baru dan dampak pembaruan di `docs/DEPLOY.md`.
- Override `docker/deploy/app/host-services.override.example.yaml`: instance dinas bisa memakai MySQL dan Redis yang terpasang di host (user MySQL dan user ACL Redis per dinas) sebagai ganti container bawaan. Panduan di `docs/DEPLOY.md`, bagian "MySQL dan Redis di host".
- Halaman admin "Pengguna" (`/admin/users`, Super Admin) untuk mengelola akun pegawai, karena registrasi publik mati dan login SSO tidak pernah membuat akun:
    - Daftar akun dengan pencarian nama/email, saringan peran dan status, serta penanda tertaut SSO dan 2FA.
    - Tambah akun (nama, email, peran) dengan akses awal: tautan atur kata sandi lewat email (`AccountCreated`, berlaku sesuai `auth.passwords.users.expire`), kata sandi awal, atau tanpa kata sandi (masuk lewat SSO, hanya bila SSO aktif). Akun yang dibuat Super Admin langsung berstatus email terverifikasi.
    - Ubah nama, email, dan peran; nonaktifkan atau aktifkan kembali akun; lihat dan lepas tautan SSO.
    - Menu "Pengguna" di sidebar (`auth.can.users`).
- Kolom `users.deactivated_at`. Akun dinonaktifkan, tidak dihapus, sehingga artikel dan jejak audit tetap menunjuk ke penulisnya.
- Tombol "Tulis dengan AI" di form artikel (`resources/js/Admin/AiDraft/AiDraftDialog.vue`):
    - Memakai bahan dari form (judul, ringkasan, foto yang dipilih atau gambar utama yang tersimpan) ditambah info tambahan opsional, untuk jenis "Berita atau pengumuman" atau "Liputan kegiatan".
    - Draf disusun asinkron di agentic. Browser menanyakan status tiap 2 detik dan menampilkan tahapnya ("Membaca foto…", "Mengingat berita sebelumnya…", "Menulis draf…", "Memeriksa fakta…").
    - Pratinjau hasil beserta daftar "Perlu dikonfirmasi". "Pakai draf ini" mengisi isi artikel, juga ringkasan, teks alternatif gambar, dan kategori bila masih kosong; isian yang sudah ada hanya ditimpa setelah dikonfirmasi. "Tulis ulang" menerima instruksi perbaikan.
    - Route `admin.articles.ai-drafts.store` (10 per menit) dan `admin.articles.ai-drafts.show` (60 per menit, untuk polling), tabel `article_ai_drafts`. Draf yang dipakai ditautkan ke artikel saat disimpan.
- Halaman admin "Asisten AI" (`/admin/assistant`, Super Admin) dengan tab Profil dinas (nama resmi, tugas, pejabat, program, kontak), Gaya tulisan (aturan hasil belajar yang bisa diubah, dikunci, atau direset), dan Status (koneksi, berita terindeks, draf 30 hari).
- Memori berita terbit: artikel yang diterbitkan, diubah saat terbit, diarsipkan, atau dihapus disalin ke agentic lewat antrean (event `ArticlePublished`/`ArticleUnpublished`, listener `SyncArticleToAgentic`). Perintah `php artisan agentic:sync-articles {--since=}` mengisi memori dari berita lama.
- Konfigurasi `config/agentic.php` dengan variabel `AGENTIC_ENABLED`, `AGENTIC_URL`, dan `AGENTIC_TOKEN`. Klien `App\Services\Agentic\AgenticClient` hanya memakai Http facade, tanpa dependensi baru.

### Diubah

- Alur Bertahap kini menerima tanggal terbit lampau saat menerbitkan (sebelumnya ditolak).
- Artikel yang isinya masih memuat penanda "[Perlu dikonfirmasi: …]" tidak bisa diajukan atau diterbitkan. Form artikel menampilkan peringatan selama penanda itu ada.
- Isi, ringkasan, teks alternatif, judul, dan kategori di form artikel kini terkontrol (v-model) dan tetap terkirim lewat `<Form>` seperti sebelumnya.

### Diperbaiki

- Pilihan dropdown (status halaman, tema, kategori PPID, jenis E-SAKIP, menu) kini ikut terkirim; sebelumnya form menolak dengan "status wajib diisi".

### Keamanan

- Prinsip empat mata kini bagian dari alur Bertahap. Di alur Sederhana (bawaan) Editor, Approver, dan Penulis menerbitkan tanpa persetujuan orang lain; hanya Super Admin yang bisa mengganti alur, dan setiap penerbitan tetap tercatat di riwayat artikel dan log audit.
- Akun nonaktif tidak bisa masuk lewat kata sandi, "ingat saya", passkey, maupun SSO, sesinya berakhir pada permintaan berikutnya, dan tautan reset kata sandi tidak dikirim (driver user provider `active-users` di `config/auth.php`). Login kata sandi tetap menjawab dengan pesan umum.
- `UserPolicy`: hanya Super Admin yang mengelola akun. Bila `users.manage` kelak diberikan ke role lain, pemegangnya tetap tidak bisa mengubah akun Super Admin atau memberi peran Super Admin. Super Admin tidak bisa mengubah perannya sendiri atau menonaktifkan akunnya sendiri.
- Log audit `user.created`, `user.updated` (hanya nama kolom), `user.deactivated`, `user.activated`, dan `sso.unlinked`, masing-masing dengan `actor_id`. Kata sandi tidak pernah dikirim ke browser, lewat email, atau ke log.
- Permintaan ke agentic hanya ke `AGENTIC_URL`, tanpa mengikuti redirect, dengan token per dinas. Foto dikirim sebagai byte (dibaca dari disk `s3` bila tidak ada unggahan baru), tidak pernah sebagai URL. Kegagalan tidak pernah memutus halaman, dan log hanya mencatat operasi dan status tanpa isi konten.
- HTML draf disanitasi ulang dengan `HtmlSanitizer` sebelum dikirim ke browser. Draf hanya bisa dibaca pemiliknya (404 untuk pengguna lain), penulis dikirim ke agentic sebagai HMAC ID, dan draf hanya ditautkan ke artikel bila milik pengguna yang sama.
- `php artisan security:check` memeriksa token agentic dan memastikan `AGENTIC_URL` memakai HTTPS kecuali mengarah ke jaringan privat.

## [3.7.0] - 2026-10-19

Deploy dengan Docker: Laravel Octane di FrankenPHP (PHP 8.5) untuk server aplikasi, dan Keycloak di server terpisah.

### Ditambahkan

- Deploy dengan Docker (panduan `docs/DEPLOY.md`):
    - `Dockerfile` multi-stage: Laravel Octane di FrankenPHP dengan PHP 8.5 (berjalan sebagai `www-data`), dan image terpisah untuk server SSR Inertia. Aset dan bundle SSR dibangun di dalam image.
    - `docker/deploy/app/compose.yaml`: app, queue worker, scheduler, SSR, MySQL 8.4, dan Redis 8 untuk server aplikasi. RustFS dan Keycloak di server terpisah lewat `.env`. Port hanya terikat ke `127.0.0.1` di belakang reverse proxy HTTPS.
    - `docker/deploy/keycloak/compose.yaml`: Keycloak 26 mode produksi dengan MySQL untuk server SSO terpisah, realm `moso` diimpor otomatis.
    - Contoh `.env` untuk kedua server, `php.ini` produksi, dan entrypoint yang membuat cache konfigurasi saat start dan menjalankan migrasi di container `app`.
- CI menguji PHP 8.3 dan 8.5, dan memastikan image produksi tetap bisa dibangun.
- Dependensi baru: `laravel/octane`.

### Diubah

- Realm Keycloak (`docker/keycloak/moso-realm.json`) kini mengambil URL portal dari `MOSO_APP_URL`, sehingga sama untuk lokal, server development, dan produksi.
- Alamat server SSR Inertia bisa diatur lewat `INERTIA_SSR_URL`.

### Keamanan

- Di Octane, daftar permission spatie di-reset setiap request, agar peran yang dicabut tidak masih berlaku di worker lain.

## [3.6.0] - 2026-10-19

Login SSO OpenID Connect untuk pegawai dinas, berjalan berdampingan dengan login lokal selama masa transisi.

### Ditambahkan

- Login SSO OpenID Connect (lihat `docs/SSO-ROADMAP.md`):
    - Tombol "Masuk dengan SSO" di halaman login, route `/auth/sso/redirect` dan `/auth/sso/callback`. Authorization Code + PKCE S256, `state` dan `nonce` sekali pakai, ID token divalidasi penuh (tanda tangan JWKS, `iss`, `aud`/`azp`, `exp`/`iat`, `nonce`), kunci IdP diambil ulang saat dirotasi. Berlaku untuk IdP OIDC apa pun lewat discovery.
    - Tabel `sso_identities`: akun ditautkan lewat klaim `sub`. Login pertama menautkan akun yang sudah ada bila IdP menyatakan email terverifikasi; akun tidak pernah dibuat otomatis, dan akun yang sudah tertaut tidak bisa diambil alih subject lain.
    - MFA di IdP (klaim `amr`/`acr`, `SSO_MFA_AMR`/`SSO_MFA_ACR`) menggantikan 2FA aplikasi; tanpa bukti MFA, 2FA aplikasi yang aktif tetap diminta.
    - Logout mengakhiri sesi di IdP (RP-initiated logout).
    - `SSO_LOCAL_LOGIN=false` mematikan login password, passkey, dan reset kata sandi setelah semua pegawai memakai SSO.
    - Log audit `sso.linked`, `sso.login`, `sso.authenticated`, dan `sso.failed` (tanpa token). `php artisan security:check` ikut memeriksa issuer HTTPS dan kredensial klien.
    - Keycloak lokal untuk pengembangan (profil Docker `sso`, realm `docker/keycloak/moso-realm.json`).
    - Dependensi baru: `firebase/php-jwt`.

### Diperbaiki

- Log audit di lingkungan tes tidak lagi jatuh ke logger darurat (`LOG_AUDIT_STACK=null` dibaca sebagai channel `null`).

## [3.5.0] - 2026-10-19

Fase 8: audit dan hardening OWASP Top 10:2025 untuk seluruh kode, termasuk perlindungan tautan reset kata sandi, pembatasan reset, akhir sesi lintas perangkat, dan penguncian artikel terbit untuk Approver.

### Ditambahkan

- Fase 8, audit dan hardening OWASP Top 10:2025 (laporan lengkap di `docs/SECURITY-OWASP.md`, bagian "Audit Fase 8"):
    - Perintah `php artisan security:check` untuk memeriksa konfigurasi produksi (APP_DEBUG, HTTPS, cookie sesi, CSP, HSTS, 2FA, registrasi publik). Keluar dengan kode gagal bila ada pemeriksaan wajib yang tidak lolos, sehingga bisa dipakai di skrip deploy.
    - Variabel `TRUSTED_PROXIES` (`config/trustedproxy.php`) untuk reverse proxy atau load balancer yang mengakhiri TLS, dan `TRUSTED_HOSTS` untuk host tambahan selain host `APP_URL`.

### Diubah

- Artikel yang sudah terbit atau diarsipkan kini hanya bisa diubah dan dihapus oleh Approver dan Super Admin. Editor tetap bisa mengubah artikel sampai statusnya siap terbit; koreksi artikel terbit lewat Approver. Penulis artikel tidak bisa mengubah isi artikelnya sendiri sesudah terbit (prinsip empat mata).
- Pesan sesudah meminta tautan reset kata sandi kini sama untuk email terdaftar maupun tidak.

### Keamanan

- Tautan reset kata sandi tidak bisa lagi diarahkan ke domain penyerang lewat header `Host`: hanya host `APP_URL` dan `TRUSTED_HOSTS` yang dilayani (host lain dibalas 400). Health check load balancer ke `/up` harus mengirim host publik atau didaftarkan di `TRUSTED_HOSTS`.
- Permintaan tautan reset dan penyimpanan kata sandi baru dibatasi (3 per menit per email, 10 per menit per IP), dan jawabannya tidak lagi membocorkan email mana yang terdaftar.
- Sesi di perangkat lain berakhir saat kata sandi diganti atau direset.
- Klien Media Center tidak lagi mengikuti redirect, dan tautan berita dengan kredensial atau port lain ditolak.
- `HtmlSanitizer` membuang atribut `srcset`/`imagesrcset`; pola tautan aman menolak backslash (`/\evil`).
- Route bertanda tangan `storage/{path}` milik disk lokal yang tidak dipakai dimatikan.

## [3.4.0] - 2026-10-19

Fase 7: widget aksesibilitas WCAG 2.2 buatan sendiri yang bisa dipasang lintas aplikasi, terpasang di situs publik moso.

### Ditambahkan

- Fase 7, widget aksesibilitas `packages/a11y-widget` (`@moso/a11y-widget`, workspace npm):
    - Web Component `<a11y-widget>` dengan Shadow DOM, TypeScript tanpa framework: ukuran teks, spasi teks (WCAG 1.4.12), font mudah dibaca dan ramah disleksia (Atkinson Hyperlegible dan OpenDyslexic, di-self-host dan baru dimuat saat dipilih), sorot tautan, kontras tinggi, skala abu-abu, warna terbalik, sembunyikan gambar, hentikan animasi (WCAG 2.2.2), kursor besar, panduan baca, bacakan teks (Web Speech API, `id-ID`, suara lokal diutamakan), dan atur ulang. Preferensi disimpan di `localStorage`, tanpa cookie dan tanpa permintaan ke server.
    - Widget sendiri memenuhi AA: dialog berlabel, fokus pindah ke judul saat dibuka, `Esc` menutup dan mengembalikan fokus ke pemicu, `aria-pressed`, pengumuman `aria-live`, target minimal 44px, dan panel selebar layar di ponsel.
    - Build ESM dan IIFE (`npm run build:widget`, sekitar 7,5 KB gzip; font dan lisensinya sebagai berkas terpisah) untuk dipasang di aplikasi lain dengan satu tag `<script>` berkonfigurasi `data-*`. API `mount`, `unmount`, `define`, dan event `a11y-change`.
    - Terpasang di situs publik moso (hanya halaman `site/*`; dilepas dan tampilan dipulihkan saat pindah ke halaman lain). Warna aksen mengikuti token TemaModern lewat `--a11y-accent`. HeroSlider berhenti bergeser otomatis dan NewsCarousel menggulir tanpa animasi saat "Hentikan animasi" aktif.
    - Pengujian Vitest + happy-dom (`npm run test:widget`), ikut dijalankan `composer ci:check`.
    - `docs/ACCESSIBILITY.md` (target WCAG 2.2 AA, kewajiban tema, cara pasang dan menguji widget) dan README paket.

## [3.3.0] - 2026-10-18

Fase 6: blok HeroSlider dan NewsCarousel yang aksesibel untuk TemaModern, serta SOP frontend untuk tim magang.

### Ditambahkan

- Fase 6, pelengkap TemaModern dan SOP magang:
    - Blok HeroSlider (Banner Bergeser): satu sampai lima slide berfoto dengan judul, subjudul, dan tombol. Bergeser manual; bergeser otomatis hanya bila diaktifkan (jeda 5–15 detik), dengan tombol jeda, berhenti saat kursor atau fokus di dalam, dan tidak bergerak saat pengguna memilih gerak dikurangi. Pola karusel WAI-ARIA, slide tidak aktif dibuat inert, dan panah kiri/kanan bekerja di kontrol.
    - Blok NewsCarousel (Karusel Berita): berita lokal dan Media Center dalam deret yang digeser dengan tombol, sentuhan, atau Tab; tidak pernah bergeser otomatis.
    - Inspector Page Builder untuk kedua blok; unggah foto blok kini memakai composable bersama `useBlockImageUpload`.
    - `docs/SOP-FRONTEND.md` (batas wewenang tim magang, mobile-first, token desain, daftar periksa WCAG 2.2 AA, aturan karusel, keamanan template, alur kerja) dan `Themes/TemaModern/README.md`.

## [3.2.0] - 2026-10-18

Fase 5 (alur persetujuan artikel dan jejak audit) serta situs publik lanjutan: halaman PPID, E-SAKIP, indeks berita, dan unggah logo.

### Ditambahkan

- Fase 5, alur persetujuan artikel:
    - Status artikel kini berpindah lewat `ArticleWorkflow`: ajukan, setujui (siap terbit), minta revisi (catatan wajib), terbitkan (bisa dijadwalkan), arsipkan, dan terbitkan ulang. Status dibaca ulang dengan row lock agar dua reviewer tidak menimpa satu sama lain.
    - Tabel `article_comments` menyimpan riwayat setiap perubahan status beserta catatannya, dan komentar diskusi antara penulis dan reviewer.
    - Halaman tinjau artikel di admin (`/admin/articles/{id}`): pratinjau isi, tombol aksi (`ActionButtons.vue`) yang dihitung Policy di server, riwayat, dan kolom komentar. Daftar artikel menampilkan antrean "Menunggu review" dan "Siap terbit" bagi reviewer.
    - Peran: Kontributor mengajukan artikelnya, Editor mereview, Approver menerbitkan dan mengarsipkan.
    - Jejak audit di channel log `audit`: transisi status, login, gagal login, lockout, logout, reset password, aktif/nonaktif 2FA, serta pemberian dan pencabutan peran/permission.
- Situs publik lanjutan:
    - Halaman Informasi Publik `/ppid`: dokumen terbit per kategori (berkala, serta merta, setiap saat) dengan jumlah per kategori, penjelasan UU 14/2008, dan paginasi.
    - Halaman E-SAKIP `/sakip`: dokumen terbit dikelompokkan per tahun dan diurutkan menurut siklus SAKIP (Renstra sampai LKjIP), dengan saringan tahun dan jenis dokumen.
    - Indeks berita `/berita`: berita dinas terbit, terbaru lebih dulu, 12 per halaman, dengan saringan kategori. Blok NewsGridHybrid mendapat tautan "Lihat semua berita" (mengikuti kategori blok), dan detail berita menautkan kembali ke indeks.
    - Unggah logo Pemkot dan logo dinas di halaman Pengaturan admin (JPG, PNG, atau WebP, maks. 2 MB), beserta tombol hapus logo.
    - `site.links` kini memuat `news`, `ppid`, dan `sakip`. Partial tema baru: `PageHero`, `PageNav`, `FilterChips`, dan `DocumentRow`.
- Terjemahan Bahasa Indonesia untuk pesan validasi, autentikasi, reset kata sandi, dan paginasi (`lang/id`, dengan cadangan `lang/en`).

### Diubah

- Tautan bawaan blok AksesCepat kini PPID, E-SAKIP, dan Pengaduan. Tile "Cari layanan" (yang menduplikasi kolom cari di banner) dan "Hubungi kami" dihapus dari bawaan; blok yang sudah tersimpan tidak berubah.
- Kepala halaman dan paginasi daftar layanan memakai partial tema bersama (`PageHero`, `PageNav`), tanpa perubahan tampilan.

### Dihapus

- Hapus akun sendiri dari Pengaturan profil. Sebelumnya fitur ini memicu error 500 bila pengguna masih punya artikel; akun kini hanya dikelola Super Admin.

### Diperbaiki

- Label blok AksesCepat tidak lagi meluap keluar petak. Empat tautan atau lebih kini tampil dua kolom di ponsel dan tablet, lalu empat kolom mulai lg. Sebelumnya empat kolom di semua lebar, dengan ruang label sekitar 60px di layar 360px. Tiga tautan tetap satu baris, dengan ikon di atas label sampai md (sebelumnya sm) agar label tidak terdesak ke padding di 640px. Ikon dalam satu baris kini sejajar, dan kata yang lebih lebar dari petak dibungkus di dalam petak.

### Keamanan

- Prinsip empat mata: penulis tidak boleh menyetujui atau menerbitkan artikelnya sendiri. Setiap aksi alur dicek ArticlePolicy di server, endpoint aksi dan komentar dibatasi 30/menit, dan aksi yang tidak lagi sesuai status ditolak alih-alih menimpa.
- Jejak audit tidak memuat password atau token; gagal login hanya mencatat email dan IP.
- Halaman PPID dan E-SAKIP hanya menampilkan dokumen terbit dan hanya mengirim tautan route unduhan, tidak pernah path storage.
- Logo hanya bisa diisi lewat unggahan (`SecureUploadService`: re-encode WebP, nama UUID, SVG ditolak), dicek Policy pengaturan dan dibatasi 20/menit. Formulir pengaturan teks menolak key `site.logo_*`. Saat logo diganti, hanya berkas hasil unggahan yang dihapus.

## [3.1.0] - 2026-10-18

Fase 2 sampai 4: modul kepatuhan dan API publik, integrasi Media Center dan Page Builder, serta renderer publik dengan tema TemaModern.

### Ditambahkan

- Fase 4, renderer publik dan tema:
    - Pluggable Themes: plugin Vite `virtual:themes` hanya mengompilasi tema di `VITE_THEMES` (JS dan CSS), alias `@theme`, dan `ThemeResolver` (tema halaman → `theme.active` → tema bawaan).
    - `Core/PageRenderer.vue` merender blok dengan `<component :is>` dari tema aktif; `BlockBoundary` mengisolasi blok yang gagal.
    - Situs publik: beranda (`site.home_page`), halaman Page Builder `/{slug}`, detail berita `/berita/{slug}`, serta daftar dan detail layanan `/layanan` dan `/layanan/{slug}` dengan pencarian. Halaman publik dirender server (Inertia SSR).
    - TemaModern: arah visual portal pemda standar yang dipoles modern (acuan jakarta.go.id). Header navy dengan slot logo Pemkot dan dinas, menu bertingkat (desktop dan ponsel), footer kontak dan pengaduan, blok HeroBanner, LayananList, NewsGridHybrid (badge Berita Dinas / Media Center), AgendaKegiatan, RichText, serta tampilan detail berita dan layanan. Font Plus Jakarta Sans di-self-host.
    - Blok baru LayananList (daftar layanan dengan kolom cari) dan AksesCepat (tautan berikon ke layanan, pengaduan, PPID, E-SAKIP, dan halaman penting lain, diatur pengelola).
    - HeroBanner kini punya foto latar (unggah dari editor), teks alternatif, dan kolom Cari layanan.
    - Pengaturan situs baru: `contact.hours`, `contact.complaint_url` (bawaan SP4N-LAPOR!), `site.logo_pemkot`, `site.logo_dinas`.
    - `PRODUCT.md` (konteks produk untuk skill impeccable).
- Fase 3, integrasi Media Center dan Page Builder:
    - `MediaCenterApiService` (Http facade) untuk WordPress REST API Media Center Kota, dengan mode tag, kategori, dan pencarian.
    - Cache stale-while-revalidate, retry hanya untuk GET, dan perintah `mediacenter:warm` terjadwal tiap 10 menit.
    - `HybridNewsAggregator` menggabungkan artikel lokal dengan berita Media Center: diurutkan per tanggal, judul ganda dibuang, dan berita lokal tetap tampil bila Media Center gagal.
    - Mesin Page Builder: `BlockRegistry` (whitelist blok HeroBanner, NewsGridHybrid, AgendaKegiatan, RichText), validasi props per tipe blok, dan `BlockHydrator` yang menyuntikkan data saat render.
    - Editor drag-and-drop `/admin/pages/{id}/builder` (vuedraggable@next + Pinia): palet blok, kanvas, dan inspector. Tersedia juga tombol Tambah, Naik, dan Turun sebagai alternatif seret.
    - Blok NewsGridHybrid menyimpan `fetch_media_center` dan `media_center_keyword` di `pages.content_blocks`.
- Fase 2, modul kepatuhan:
    - Dokumen PPID (`public_documents`): kategori berkala, serta merta, dan setiap saat.
    - Layanan/Standar Pelayanan (`services`): persyaratan, prosedur, jangka waktu, biaya, produk, dan saluran pengaduan.
    - E-SAKIP (`e_sakip`): Renstra, Renja, IKU, PK, Rencana Aksi, dan LKjIP.
- Menu Builder bertingkat (`menus`, maksimal 3 tingkat) untuk header dan footer. Item dapat menautkan halaman internal atau URL.
- Halaman admin untuk keempat modul, dengan pratinjau berkas untuk pengelola.
- Unggahan PDF ke bucket privat lewat `SecureDocumentService`, dan unduhan publik `/unduh/ppid/{slug}` serta `/unduh/sakip/{id}` lewat URL bertanda tangan.
- API publik read-only `/api/v1`: `services`, `services/{slug}`, `ppid`, `sakip`, dan `menus/{location}`. Hanya data terbit, dengan rate limit 60/menit, `Cache-Control` + ETag, dan API Resource yang hanya berisi field yang diizinkan.
- Data contoh Fase 2 di `DemoContentSeeder` (khusus lokal).

### Keamanan

- Halaman, artikel, dan layanan yang belum terbit (termasuk artikel terjadwal) dibalas 404 di situs publik.
- Tautan dari pengaturan (pengaduan, media sosial) hanya dikirim ke tema bila skemanya aman. Path foto banner dan logo dibatasi ke pola hasil unggahan.
- Unggah foto Page Builder lewat `SecureUploadService`, dicek Policy halaman dan dibatasi 20/menit.
- Slug sistem (`layanan`, `berita`, `unduh`, dan lainnya) tidak bisa dipakai halaman, baik diisi manual maupun dibuat otomatis.
- Permintaan ke Media Center hanya menuju base URL dari config, dengan kata kunci `^[a-z0-9-]{1,50}$` (anti-SSRF). Tautan dan gambar hanya diterima dari host Media Center, dan teksnya diubah menjadi teks polos.
- `content_blocks` divalidasi terhadap `BlockRegistry`: tipe asing ditolak, props asing dibuang, HTML blok teks disanitasi, dan tautan tombol dibatasi ke URL aman.
- CSP `img-src` mengizinkan host gambar Media Center saja (bukan untuk script).
- Dokumen yang belum terbit dibalas 404 di jalur publik. Path storage tidak pernah dikirim ke API atau frontend.
- Unggahan PDF diperiksa lewat MIME dan tanda tangan `%PDF-`. Nama unduhan dibentuk dari slug, bukan dari nama berkas pengguna.
- URL menu dibatasi ke `/...` atau `http(s)://`. Penyusunan menu juga dicegah membentuk siklus induk-anak.
- Rate limit unduhan dokumen: 30/menit per IP.

### Diperbaiki

- CI GitHub Actions memakai SQLite (`.env.example` menargetkan MySQL Docker lokal) dan menjalankan `composer audit:all`.
- Tes tidak lagi bergantung pada nilai `SECURITY_ENFORCE_2FA` di `.env`.

## [3.0.1] - 2026-10-17

Rilis pertama CMS Portal Berita Pemerintah berbasis Laravel 13 + Vue 3 (Fase 0 dan Fase 1).

### Ditambahkan

- Fondasi Laravel 13 dengan Vue Starter Kit resmi: Inertia 3, Vue 3 + TypeScript, Tailwind 4, shadcn-vue, Fortify, Wayfinder, dan Pest.
- Layanan development via Docker (`composer docker:up`): MySQL 8.4, RustFS (object storage S3), dan Mailpit, plus profil Garage sebagai alternatif.
- Disk `s3` (bucket publik baca-saja tanpa listing) dan `s3_private` (akses lewat `temporaryUrl`). Tidak memakai ACL per objek agar kompatibel dengan Garage.
- Model dan migrasi inti: `pages` (blok Page Builder dalam JSON), `categories` + pivot `article_category`, `articles` (dengan soft delete), `agendas`, dan `settings`.
- Panel admin di `/admin` untuk artikel, kategori, halaman, agenda, dan pengaturan situs. Antarmuka berbahasa Indonesia dan mobile-first.
- Role dan permission (spatie/laravel-permission): Super Admin, Approver, Editor, Kontributor. Seeder role, pengaturan bawaan, Super Admin, dan konten demo (khusus lokal).
- Laravel Boost beserta panduan proyek di `.ai/guidelines/` (arsitektur, aturan keamanan OWASP, aturan frontend dan tema).
- Dokumentasi: `docs/STORAGE-S3.md`, `docs/SECURITY-OWASP.md`, dan `docs/SSO-ROADMAP.md`.

### Keamanan

- Middleware `SecurityHeaders`: CSP berbasis nonce, HSTS di HTTPS, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, dan COOP.
- Registrasi publik dimatikan. Super Admin dan Approver wajib 2FA (`SECURITY_ENFORCE_2FA`).
- Otorisasi berbasis Policy di setiap aksi admin. Kontributor hanya bisa mengubah artikel miliknya selagi berstatus draf atau perlu revisi.
- Sanitasi HTML isi artikel di server (symfony/html-sanitizer).
- Unggahan gambar di-encode ulang ke WebP: metadata EXIF dibuang, nama file UUID, SVG ditolak.
- Nilai pengaturan rahasia disimpan terenkripsi dan tidak pernah dikirim ke browser. Session terenkripsi.
- Advisory npm tinypool (GHSA-5gmw-xhrv-c9v3) ditutup lewat `overrides`.

[Unreleased]: https://github.com/dhestaadeanggajuanda/moso/compare/v4.0.0...HEAD
[4.0.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.20.0...v4.0.0
[3.20.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.19.0...v3.20.0
[3.19.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.18.1...v3.19.0
[3.18.1]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.18.0...v3.18.1
[3.18.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.17.0...v3.18.0
[3.17.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.16.0...v3.17.0
[3.16.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.15.0...v3.16.0
[3.15.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.14.0...v3.15.0
[3.14.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.13.0...v3.14.0
[3.13.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.12.0...v3.13.0
[3.12.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.11.1...v3.12.0
[3.11.1]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.11.0...v3.11.1
[3.11.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.10.0...v3.11.0
[3.10.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.9.0...v3.10.0
[3.9.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.8.0...v3.9.0
[3.8.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.7.0...v3.8.0
[3.7.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.6.0...v3.7.0
[3.6.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.5.0...v3.6.0
[3.5.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.4.0...v3.5.0
[3.4.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.3.0...v3.4.0
[3.3.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.2.0...v3.3.0
[3.2.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.1.0...v3.2.0
[3.1.0]: https://github.com/dhestaadeanggajuanda/moso/compare/v3.0.1...v3.1.0
[3.0.1]: https://github.com/dhestaadeanggajuanda/moso/releases/tag/v3.0.1
