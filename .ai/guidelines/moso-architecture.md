# Moso: Arsitektur CMS Portal Berita Pemerintah

CMS portal berita untuk dinas di Kota Singkawang, dengan Pluggable Themes, Drag & Drop Page Builder, integrasi Media Center Kota, dan modul kepatuhan (PPID, Standar Pelayanan/Ombudsman, E-SAKIP).

## Konvensi umum

- Teks yang dilihat pengguna (UI, pesan validasi, notifikasi) memakai Bahasa Indonesia. Identifier kode (kelas, method, kolom, route name) memakai Bahasa Inggris.
- Zona waktu aplikasi `Asia/Pontianak` (WIB).
- Selalu cek `search-docs` (Laravel Boost) sebelum memakai fitur framework. Jangan menebak API Laravel 13, Inertia 3, Tailwind 4, atau Pest 4.

## Lokasi kode

| Area                                  | Lokasi                                                                                                                                                                              |
| ------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Route panel admin                     | `routes/admin.php`: prefix `/admin`, nama `admin.*`, middleware `auth` + `verified`                                                                                                 |
| Route API publik read-only            | `routes/api.php`, prefix `/api/v1`                                                                                                                                                  |
| Controller admin / API / situs publik | `app/Http/Controllers/{Admin,Api/V1,Site}`                                                                                                                                          |
| Enum status dan kategori              | `app/Enums` (string-backed, dengan method `label()` berbahasa Indonesia)                                                                                                            |
| Logika domain                         | `app/Services/{Storage,Content,MediaCenter,SatuData,Jdih,News,PageBuilder,Workflow}`                                                                                                |
| Halaman Inertia admin                 | `resources/js/pages/admin/**` (memakai komponen shadcn-vue di `resources/js/components/ui`)                                                                                         |
| Page Builder (editor)                 | `resources/js/Builder/` + Pinia store `resources/js/stores/builder.ts`                                                                                                              |
| Renderer publik                       | `resources/js/Core/PageRenderer.vue`                                                                                                                                                |
| Tema                                  | `resources/js/Themes/{NamaTema}/{Layouts,Components,Views,Partials}` + `theme.css`                                                                                                  |
| Halaman situs publik                  | `resources/js/pages/site/*` (memuat `Layouts/SiteLayout` dan `Views/*` tema aktif lewat `Core/themes.ts`)                                                                           |
| Widget aksesibilitas                  | `packages/a11y-widget` (workspace npm `@moso/a11y-widget`, Web Component vanilla TS, tes `npm run test:widget`); dipasang di halaman `site/*` oleh `resources/js/lib/a11yWidget.ts` |
| Login SSO (OIDC)                      | `App\Services\Sso\{OidcClient,SsoAccountLinker,SsoConfig}`, `Auth\SsoController`, `config/sso.php`, tabel `sso_identities`; panduan `docs/SSO-ROADMAP.md`                           |
| Deploy (Docker)                       | `Dockerfile` (Octane + FrankenPHP PHP 8.5, image SSR), `docker/deploy/{app,keycloak}`; panduan `docs/DEPLOY.md`. `docker/compose.yaml` hanya untuk pengembangan lokal               |

## Page Builder

- `pages.content_blocks` adalah array JSON berisi blok: `{ "id": "uuid", "type": "NamaBlok", "props": { ... } }`.
- Tipe blok wajib terdaftar di `App\Services\PageBuilder\BlockRegistry`, beserta aturan validasi props-nya. Blok yang tidak terdaftar ditolak saat disimpan.
- Data dinamis (berita, agenda, layanan) **tidak** disimpan di JSON. Data itu disuntikkan saat render oleh `BlockHydrator` ke key `data`.
- Komponen tema untuk blok harus bernama sama dengan `type` dan berada di `Themes/{Tema}/Components/{type}.vue`.
- Susunan editor (`resources/js/Builder/`) mengikuti **lebar area editor**, bukan breakpoint viewport: `useBuilderLayout` memberi `one` (<48rem: palet dilipat, pengaturan blok di panel geser), `two` (<64rem: kanvas + pengaturan blok, palet dilipat) atau `three`. Sidebar admin memakai 16rem sehingga breakpoint viewport menyesatkan. Elemen `grid` tanpa `grid-cols-*` melebar mengikuti isi paling lebar: beri `grid-cols-1` dan `min-w-0` pada grid dan item yang memuat daftar yang bisa digeser.
- Tema hanya dikompilasi bila terdaftar di `VITE_THEMES` (plugin `vite/plugins/themes.ts`, modul `virtual:themes`). `config/themes.php` membaca variabel yang sama; `pages.theme` divalidasi terhadapnya. Font tema didaftarkan di opsi `fonts` `vite.config.ts` dan aliasnya di `config/themes.php` → `fonts`; nama dan deskripsi untuk pilihan di Pengaturan di `config/themes.php` → `labels`. Tema aktif situs (`theme.active`) diatur lewat `SettingController@updateTheme` (bukan editor teks bebas) dan divalidasi terhadap `themes.enabled`.
- TemaSingkawang memakai subset IDDS: `idds.css` dihasilkan `npm run idds:subset` (jangan diedit tangan, dijaga `npm run idds:check`), dan kontras paletnya dijaga `npm run theme:contrast`. Detail di `docs/DESIGN-SINGKAWANG.md`.
- TemaLangit (biru langit + kuning, berikon, beranimasi) tidak memakai IDDS: murni Tailwind dengan token di `theme.css`, gerak lewat `v-reveal` (`Partials/reveal.ts`) dan class `lg-*`. Kontrasnya dijaga `npm run theme:contrast -- TemaLangit`; detail di `docs/DESIGN-LANGIT.md`. Kelengkapan setiap tema (10 komponen blok, views, config) dijaga `tests/Feature/Themes/ThemeCompletenessTest.php`.
- TemaTidayu ("Singkawang TIDAYU": gading, merah lampion, emas, zamrud, ulin; judul serif Playfair Display) juga murni Tailwind dengan token di `theme.css`; gerak lewat `v-reveal` dan class `td-*`. Mode Malam Festival memasang `html[data-festival=malam]` (`Partials/festival.ts`) dan elemen berubah lewat varian `malam:`. `bg-canvas` = latar halaman, `bg-paper` = kartu. Pembatas ornamen `td-manik`/`td-rebung` adalah CSS mask (warna dari `text-*`); SVG di `.vue` memakai `fill-*`/`stroke-*`, bukan hex. Kontras: `npm run theme:contrast -- TemaTidayu`. Desain: `docs/DESIGN-TIDAYU.md`.
- Data situs untuk tema (nama, logo, kontak, menu, `links`, `version`) hanya lewat `App\Support\SiteContext`; tautan dari pengaturan wajib lolos `SafeUrl`. `version` dibaca dari `package.json` (`App\Support\AppVersion`) dan ditampilkan di footer tema.
- Blok `NewsGridHybrid` menggabungkan artikel lokal dengan Media Center bila `props.fetch_media_center = true`. Kata kunci diambil dari `props.media_center_keyword`.
- Menambah tipe blok baru: buat kelas di `app/Services/PageBuilder/Blocks` (turunan `AbstractBlock`), daftarkan di `BlockRegistry::BLOCKS`, tambahkan tipenya di `resources/js/types/blocks.ts`, ikon/ringkasan di `resources/js/Builder/blockDefinitions.ts`, inspector di `resources/js/Builder/inspectors`, dan komponen tema dengan nama yang sama. Nilai bawaan props hanya didefinisikan di server (`defaults()`).
- Blok `SatuDataDatasets` (CKAN Satu Data) dan `JdihProdukHukum` (API JDIH DPRD) memakai pola yang sama dengan Media Center: hanya lewat `App\Services\SatuData\SatuDataApiService` dan `App\Services\Jdih\JdihApiService` (Http facade, host dari `config/satudata.php` dan `config/jdih.php`, tidak mengikuti redirect, cache stale-while-revalidate, tidak pernah melempar ke pemanggil). Slug dan ID divalidasi dengan pola ketat, teks jadi teks polos lewat `App\Services\Content\PlainText`, dan tautan dirakit server, bukan diambil dari respons. Cache dijaga `satudata:warm` dan `jdih:warm`.
- Blok `DokumenTerbaru` (PPID dan/atau E-SAKIP), `Pengumuman`, dan `Faq` hanya memakai data lokal. `DokumenTerbaru` mengisi dokumen terbit saat render (hydrate) dan tidak pernah menautkan path storage: unduhan lewat route `documents.*.download`. `Pengumuman` menghitung `active` di server (kedaluwarsa sampai akhir hari zona waktu aplikasi); tema merender nol bila `data.active === false`. Isi `Pengumuman` dan jawaban `Faq` adalah teks polos yang ditampilkan dengan `{{ }}` (whitespace-pre-line), tanpa HTML. `Faq` memakai `<details>` asli. Tautan `Pengumuman` wajib lolos `SafeUrl`.
- Blok `GaleriFoto`, `ProfilPimpinan`, `TautanTerkait`, dan `AngkaKunci` juga tanpa sumber luar. Foto (galeri dan profil) disimpan sebagai path dengan pola `HeroBannerBlock::IMAGE_PATH_PATTERN` (folder Pustaka Media), bukan URL; URL dirakit saat render di `hydrate()` (`data.images` sejajar dengan `props.items`, `data.photo_url`), dan path tidak valid menjadi `null` sehingga tema melewatinya. Teks alternatif foto galeri wajib (validasi server), sedangkan foto profil boleh kosong dan tema memakai "Foto {nama}". Inspector memakai `BlockImageField.vue` (unggah, pilih dari pustaka, alt) agar pola foto tidak ditulis ulang. `TautanTerkait` memakai kartu bertulisan dengan ikon dari daftar tertutup (`ICONS`), tanpa logo pihak ketiga; semua alamat lolos `SafeUrl`. `AngkaKunci` nilainya teks bebas yang diisi manual (bukan penghitung otomatis) dan `note` memuat periode atau sumber. Semua teks pengelola ditampilkan dengan `{{ }}` (tanpa HTML). Galeri, daftar angka, dan daftar tautan memakai `<ul>` (bukan `<dl>`) agar lolos axe.
- Integrasi Media Center hanya lewat `App\Services\MediaCenter\MediaCenterApiService` (Http facade, cache stale-while-revalidate, tidak pernah melempar ke pemanggil). Berita dari mana pun dinormalisasi menjadi `App\Services\News\NewsItem` (teks polos).

## Octane (produksi)

- Produksi berjalan di Laravel Octane (FrankenPHP): aplikasi di-boot sekali per worker. Jangan menyimpan data per-request (request, user, config) di singleton atau properti static; pakai helper `request()`/`config()` di dalam method, atau binding `scoped`.
- Pengembangan lokal dan tes tetap memakai `php artisan serve`/Pest biasa; perilaku khusus Octane diuji di image Docker.

## Storage

- Unggahan publik ke disk `s3`. File privat ke disk `s3_private`, diakses lewat `temporaryUrl()`.
- Jangan pernah memakai ACL per objek (`visibility` public / `setVisibility`), karena Garage tidak mendukungnya. Lihat `docs/STORAGE-S3.md`.
- Unggahan gambar wajib lewat `App\Services\Storage\SecureUploadService`. Gambar di disk `s3` otomatis tercatat di pustaka media (tabel `media`, kecuali logo); `SecureUploadService::delete()` tidak menghapus berkas yang tercatat di sana. Berkas pustaka hanya dihapus dari menu Media setelah `MediaUsage` memastikan tidak dipakai. Tempat baru yang menyimpan path gambar publik harus ditambahkan ke `MediaUsage`.
- Dokumen PDF (PPID, E-SAKIP) wajib lewat `App\Services\Storage\SecureDocumentService`: selalu ke `s3_private`, lalu disajikan lewat route `documents.*` (publik, hanya bila terbit) atau aksi `file` di admin (dicek Policy). Jangan pernah mengirim path storage ke API atau frontend.

## Modul kepatuhan dan API publik

- PPID (`PublicDocument`, kategori `PublicDocumentCategory`), Standar Pelayanan (`Service`), E-SAKIP (`ESakip`, tabel `e_sakip`, kolom berkas `file_path_s3`), dan Menu (`Menu`, adjacency list, maks. 3 tingkat, tree via `Menu::treeFor()`).
- API publik read-only di `routes/api.php` (`/api/v1`, nama `api.v1.*`): hanya data terbit, middleware `throttle:api` + `cache.headers` (ETag), respons lewat API Resource di `app/Http/Resources` dengan field yang di-whitelist.

## Peran dan workflow artikel

- Role (spatie/laravel-permission): Super Admin, Approver, Editor, Penulis, Kontributor (permission bawaan di `PermissionName::defaultsByRole()`; jalankan `db:seed --class=RolesAndPermissionsSeeder` sesudah mengubahnya). Super Admin melewati semua Gate lewat `Gate::before`.
- Status artikel (`App\Enums\ArticleStatus`): `draft` → `submitted` → `ready_to_publish` | `revision_required` → `published` (lalu `archived`).
- Transisi status hanya lewat `App\Services\Workflow\ArticleWorkflow` (endpoint `admin.articles.transitions.store`), dan setiap transisi dicatat di `article_comments` serta log `audit`. Kolom `status` sengaja tidak fillable.
- Peta transisi ada di `App\Enums\ArticleAction` (`fromStatuses()`, `to()`); hak aksi dicek ability `ArticlePolicy` dengan nama `ArticleAction::ability()`. Tombol aksi di UI (`resources/js/Admin/Workflow/ActionButtons.vue`) hanya menampilkan daftar dari `ArticleWorkflow::availableActions()`, tidak pernah dihitung di frontend.
- Alur penerbitan dipilih Super Admin (`App\Enums\ArticleWorkflowMode`, setting `articles.workflow`). **Sederhana** (bawaan, seperti WordPress): Editor dan Approver menerbitkan semua artikel langsung dari form, Penulis menerbitkan miliknya, Kontributor diterbitkan Editor. **Bertahap**: prinsip empat mata, penulis tidak boleh menyetujui atau menerbitkan artikelnya sendiri, dan artikel terbit hanya diubah pemegang hak terbitkan. Tanggal terbit boleh lampau (kegiatan lama) atau mendatang (dijadwalkan).
- Jejak audit keamanan lewat `App\Support\AuditLog` (channel `audit`; di tes diarahkan ke `null`). Listener di `app/Listeners` dicatat otomatis lewat event discovery. Jangan pernah mencatat password, token, atau isi konten.
