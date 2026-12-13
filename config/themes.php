<?php

/*
|--------------------------------------------------------------------------
| Pluggable Themes
|--------------------------------------------------------------------------
|
| Harus sama dengan yang dikompilasi Vite (vite/plugins/themes.ts membaca
| variabel yang sama). Tema pertama menjadi bawaan. Mengganti daftar ini
| membutuhkan `npm run build` ulang.
|
*/

$enabled = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('VITE_THEMES', 'TemaModern')),
), fn (string $name) => preg_match('/^[A-Z][A-Za-z0-9]*$/', $name) === 1));

return [

    'enabled' => $enabled !== [] ? $enabled : ['TemaModern'],

    'default' => $enabled[0] ?? 'TemaModern',

    /*
    | Alias font per tema, sesuai opsi `fonts` di vite.config.ts. Dirender
    | lewat @fonts hanya di halaman situs yang memakai tema tersebut.
    */
    'fonts' => [
        'TemaModern' => ['jakarta'],
        'TemaSingkawang' => ['jakarta'],
        'TemaLangit' => ['jakarta'],
        'TemaTidayu' => ['jakarta', 'playfair'],
    ],

    /*
    | Nama dan deskripsi tema untuk pilihan di Pengaturan situs.
    */
    'labels' => [
        'TemaModern' => [
            'label' => 'Modern',
            'description' => 'Biru pemerintah, resmi dan bersih. Tema bawaan.',
        ],
        'TemaSingkawang' => [
            'label' => 'Singkawang',
            'description' => 'Berbasis INA Digital Design System dengan nuansa Kota Singkawang: pesisir, perbukitan, dan lampion.',
        ],
        'TemaLangit' => [
            'label' => 'Langit',
            'description' => 'Biru langit yang cerah dengan aksen kuning, ikon di setiap bagian, dan animasi halus. Ringan dan ramah dibaca.',
        ],
        'TemaTidayu' => [
            'label' => 'Singkawang TIDAYU',
            'description' => 'Harmoni Tionghoa, Dayak, dan Melayu: putih gading, merah lampion, emas, dan zamrud dengan judul serif editorial serta Mode Malam Festival.',
        ],
    ],

];
