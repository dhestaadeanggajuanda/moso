<?php

/*
|--------------------------------------------------------------------------
| Integrasi JDIH DPRD Kota Singkawang
|--------------------------------------------------------------------------
|
| Daftar produk hukum diambil dari API publik JDIH (api_url); tautan untuk
| pengunjung mengarah ke situs JDIH (site_url). Permintaan keluar hanya pernah
| dikirim ke api_url ini (anti-SSRF, OWASP A01). Filter jenis dan status dari
| blok Page Builder divalidasi ketat dan tidak pernah berupa URL.
|
*/

return [

    'api_url' => rtrim((string) env('JDIH_API_URL', 'https://jdih.dprd.singkawangkota.go.id/api/v1'), '/'),

    'site_url' => rtrim((string) env('JDIH_SITE_URL', 'https://jdih.dprd.singkawangkota.go.id'), '/'),

    'timeout' => (int) env('JDIH_TIMEOUT', 5),

    'connect_timeout' => (int) env('JDIH_CONNECT_TIMEOUT', 3),

    // Stale-while-revalidate: segar 15 menit, boleh disajikan basi sampai 6 jam.
    'cache' => [
        'fresh' => (int) env('JDIH_CACHE_FRESH', 900),
        'stale' => (int) env('JDIH_CACHE_STALE', 21600),
    ],

    // Batas jumlah dokumen per permintaan.
    'max_items' => 10,

];
