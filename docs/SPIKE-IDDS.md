# Hasil spike IDDS untuk TemaSingkawang

Tanggal: 2026-12-10. Paket: `@idds/vue` 1.6.70 (MIT, peer `vue ^3.4`, dependensi `@floating-ui/vue`, `@idds/styles`, `clsx`). Versi dikunci persis di `package.json`.

**Keputusan: GO**, dengan satu perubahan pendekatan setelah spike (lihat "Pembaruan"). Semua gerbang teknis lulus.

## Yang diuji dan hasilnya

| Gerbang                                                                          | Hasil                                                                                                                                                                           |
| -------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Build klien (`npm run build`) dengan `VITE_THEMES=TemaModern,TemaSingkawang`     | Lulus                                                                                                                                                                           |
| Build SSR (`vp build --ssr`)                                                     | Lulus                                                                                                                                                                           |
| Render server (server SSR Inertia, payload `site/Show` bertema `TemaSingkawang`) | Lulus: Button, Card, Badge, Alert, Pagination, SelectDropdown, Accordion, Breadcrumb, Chip, Avatar, DatePicker, Skeleton, Tooltip, TextField terender tanpa `window`/`document` |
| CSS bocor ke panel admin atau TemaModern                                         | Tidak. `app.css` dan CSS TemaModern tidak memuat selector `.ina-`                                                                                                               |
| Utilitas Tailwind mengalahkan gaya IDDS                                          | Ya (diukur lewat computed style di Chromium)                                                                                                                                    |
| Tombol polos Tailwind tidak dirusak reset IDDS                                   | Ya                                                                                                                                                                              |
| Font Inter IDDS menimpa font tema                                                | Tidak, setelah `body` diatur ulang di layer `components`                                                                                                                        |
| Permintaan ke Google Fonts atau CDN                                              | Tidak ada. `@import` Google Fonts di `index.css` IDDS tidak muncul di CSS hasil build                                                                                           |
| Kebutuhan CSP                                                                    | Tidak ada pelonggaran. SSR hanya menghasilkan satu atribut `style`, dan `style-src` repo sudah `'unsafe-inline'`                                                                |
| Hook instalasi paket                                                             | Tidak ada; `.npmrc` juga `ignore-scripts=true`                                                                                                                                  |

## Keputusan teknis (wajib dipertahankan)

1. **CSS IDDS harus di-layer.** `index.css` IDDS tanpa layer akan mengalahkan semua layer Tailwind. `theme.css` memakai:

    ```css
    @layer theme, base, idds, components, utilities;
    @import 'tailwindcss' source(none);
    @import '@idds/vue/index.css' layer(idds);
    ```

    `idds` harus di antara `base` dan `components`. Sebelum `base`, reset `button` preflight Tailwind merusak `.ina-button`. Setelah `components` atau `utilities`, ia mengalahkan class Tailwind di template.

2. **Atribut `data-theme="light"` wajib ada di leluhur.** Token semantik IDDS (`--ina-background-primary`, dst.) hanya didefinisikan di `[data-theme=light]`. Layout tema memasangnya di elemen akar. Komponen yang di-teleport ke `<body>` (Modal, Drawer, Tooltip, Toast) tidak berada di dalam akar itu, jadi bila dipakai, atribut dipasang di `<html>` lewat `app.blade.php` khusus halaman situs.

3. **Jangan pakai IDDS `Pagination` untuk berita, PPID, dan SAKIP.** Ia dikendalikan `v-model` di sisi klien, sedangkan moso memakai tautan server (`?page=`). Tema memakai tautan biasa bergaya IDDS.

4. **Jangan andalkan `@import` Google Fonts hilang secara kebetulan.** Hasil build memang bersih, tetapi QA (Langkah 8) harus memeriksa ulang bahwa CSS hasil build tidak memuat `googleapis`.

## Biaya

- CSS TemaSingkawang: 299 KB mentah, sekitar 40 KB gzip (TemaModern 46 KB mentah). Hanya halaman bertema ini yang memuatnya. Bila anggaran Lighthouse terlampaui, buang aturan komponen IDDS yang tak dipakai saat build.
- JS klien: sekitar 49 KB (belum gzip) untuk lima komponen IDDS; bertambah seiring komponen yang dipakai.

## Belum teruji (diuji saat tema dibangun)

- **Hidrasi di klien.** Server SSR lulus, tetapi tidak ada uji peramban penuh dengan aplikasi berjalan. Uji dengan satu halaman bertema `TemaSingkawang` di instance `moso`, lalu cek konsol bebas peringatan hidrasi.
- **Kekakuan tata letak komponen.** Di spike, `Badge` merentang penuh di dalam `Card` dan `Card` bertinggi besar. Setiap komponen IDDS yang dipakai diperiksa dan diatur lewat props/class sebelum dipakai di blok.

## Pembaruan setelah tema dibangun

Spike memakai `index.css` IDDS utuh di dalam `@layer idds`. Itu bekerja, tetapi pengukuran lebih lanjut mengubah keputusan:

1. **Tidak lagi mengimpor `index.css` utuh.** Dari 40 komponen IDDS, hanya `Badge` yang aksesibel dan cocok untuk portal konten (`Breadcrumb`, `Alert`, `Pagination`, dan `Button` tidak: alasannya di `docs/DESIGN-SINGKAWANG.md`). Mengirim 299 KB CSS (40 KB gzip) untuk satu komponen tidak sepadan. Skrip `npm run idds:subset` menghasilkan `idds.css` berisi token dan komponen yang dipakai (sekitar 15 KB). CSS tema akhir: 66 KB mentah, 13 KB gzip.
2. **Reset global IDDS ikut hilang** (`body`, `button`, `input`), sehingga tambalan font Inter tidak diperlukan lagi.
3. **Layer tetap penting.** `idds.css` tetap diimpor dengan `layer(idds)` di antara `base` dan `components`.
4. **Efek samping `@idds/vue`**: memasang `data-theme="light"` pada `<html>` saat dimuat di peramban. Tidak berbahaya, terbatas pada halaman TemaSingkawang.
5. **Hidrasi diuji** (sebelumnya "belum teruji"): 0 galat konsol dan 0 permintaan ke luar host pada halaman yang dihidrasi penuh.
6. `data-theme="light"` dipasang di akar layout, dan komponen IDDS yang di-teleport tidak dipakai, jadi `app.blade.php` tidak diubah.
