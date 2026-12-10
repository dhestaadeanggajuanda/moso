<?php

/*
|--------------------------------------------------------------------------
| Integrasi Satu Data Kota Singkawang (CKAN)
|--------------------------------------------------------------------------
|
| Data diambil dari CKAN (ckan_url); tautan untuk pengunjung mengarah ke
| portal Satu Data (portal_url). Permintaan keluar hanya pernah dikirim ke
| ckan_url ini (anti-SSRF, OWASP A01). Slug organisasi dari blok Page Builder
| divalidasi dengan SatuDataApiService::ORGANIZATION_PATTERN dan tidak pernah
| berupa URL.
|
*/

return [

    'ckan_url' => rtrim((string) env('SATUDATA_CKAN_URL', 'https://data.singkawangkota.go.id'), '/'),

    'portal_url' => rtrim((string) env('SATUDATA_PORTAL_URL', 'https://satudata.singkawangkota.go.id'), '/'),

    'timeout' => (int) env('SATUDATA_TIMEOUT', 5),

    'connect_timeout' => (int) env('SATUDATA_CONNECT_TIMEOUT', 3),

    // Stale-while-revalidate: segar 15 menit, boleh disajikan basi sampai 6 jam
    // sambil diperbarui di latar belakang.
    'cache' => [
        'fresh' => (int) env('SATUDATA_CACHE_FRESH', 900),
        'stale' => (int) env('SATUDATA_CACHE_STALE', 21600),
    ],

    // Batas jumlah dataset per permintaan.
    'max_items' => 12,

];
