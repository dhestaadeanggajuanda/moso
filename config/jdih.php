<?php

/*
|--------------------------------------------------------------------------
| Integrasi JDIH Kota Singkawang
|--------------------------------------------------------------------------
|
| Daftar produk hukum diambil dari feed JSON publik JDIH (feed_url); tautan untuk
| pengunjung mengarah ke situs JDIH (site_url). Permintaan keluar hanya pernah
| dikirim ke feed_url ini (anti-SSRF, OWASP A01). Filter jenis dan status dari
| blok Page Builder divalidasi ketat dan tidak pernah berupa URL, dan tautan dokumen
| hanya diterima bila asalnya (skema, host, port) sama dengan site_url.
|
*/

return [

    // Feed seluruh dokumen (satu berkas JSON, tanpa paginasi dan tanpa filter di sisi server).
    'feed_url' => (string) env('JDIH_FEED_URL', 'https://jdih.singkawangkota.go.id/feed/document.json'),

    'site_url' => rtrim((string) env('JDIH_SITE_URL', 'https://jdih.singkawangkota.go.id'), '/'),

    // Feed berukuran sekitar 800 KB (60 KB terkompresi), jadi waktu tunggunya lebih longgar daripada API kecil.
    'timeout' => (int) env('JDIH_TIMEOUT', 8),

    'connect_timeout' => (int) env('JDIH_CONNECT_TIMEOUT', 3),

    // Respons yang lebih besar dari ini ditolak (feed salah alamat atau berubah bentuk).
    'max_bytes' => (int) env('JDIH_MAX_BYTES', 8_000_000),

    // Stale-while-revalidate: segar 15 menit, boleh disajikan basi sampai 6 jam.
    'cache' => [
        'fresh' => (int) env('JDIH_CACHE_FRESH', 900),
        'stale' => (int) env('JDIH_CACHE_STALE', 21600),
    ],

    // Batas jumlah dokumen per permintaan.
    'max_items' => 10,

    // Feed JDIH mencampur peraturan dengan buku, majalah, putusan, dan dokumen pembentukan peraturan.
    // Blok "Semua jenis" hanya menampilkan peraturan, jadi jenis (kode, huruf kecil) di bawah ini
    // dilewati; jenis ini tetap bisa dipilih eksplisit di blok. Pisahkan dengan koma di env.
    'exclude_types' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'JDIH_EXCLUDE_TYPES',
        'naskah-akademik,rancangan-peraturan-perundang-undangan,analisis-dan-evaluasi,deklarasi,'
        .'buku-hukum,majalah-hukum,artikel-hukum,artikel-ilmiah,koleksi-langka,'
        .'putusan-mahkamah-agung,pengadilan-tata-usaha-negara',
    ))))),

];
