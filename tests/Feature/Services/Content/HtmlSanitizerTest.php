<?php

use App\Services\Content\HtmlSanitizer;

beforeEach(function () {
    config(['filesystems.disks.s3.url' => 'https://media.example.go.id/moso-public']);
});

it('removes dangerous markup', function (string $input, string $forbidden) {
    $output = (new HtmlSanitizer)->sanitize($input);

    expect($output)->not->toContain($forbidden);
})->with([
    'script tag' => ['<p>a</p><script>alert(1)</script>', '<script'],
    'event handler' => ['<img src="https://media.example.go.id/a.webp" onerror="alert(1)">', 'onerror'],
    'javascript url' => ['<a href="javascript:alert(1)">x</a>', 'javascript:'],
    'inline style' => ['<p style="position:fixed">x</p>', 'style='],
    'iframe' => ['<iframe src="https://evil.example"></iframe>', '<iframe'],
    'foreign image host' => ['<img src="https://evil.example/track.png">', 'evil.example'],
    'foreign image via srcset' => ['<img srcset="https://evil.example/track.png 1x">', 'evil.example'],
    'picture source srcset' => ['<picture><source srcset="https://evil.example/a.png"></picture>', 'evil.example'],
    'video poster' => ['<video poster="https://evil.example/p.png"></video>', 'evil.example'],
]);

it('keeps safe formatting and images from the public bucket', function () {
    $output = (new HtmlSanitizer)->sanitize(
        '<h2>Judul</h2><p><strong>Tebal</strong> <a href="https://singkawangkota.go.id">tautan</a></p>'
        .'<img src="https://media.example.go.id/moso-public/a.webp" alt="Foto">',
    );

    expect($output)
        ->toContain('<h2>Judul</h2>')
        ->toContain('<strong>Tebal</strong>')
        ->toContain('href="https://singkawangkota.go.id"')
        ->toContain('rel="noopener noreferrer"')
        ->toContain('src="https://media.example.go.id/moso-public/a.webp"');
});

it('keeps what the visual editor produces', function () {
    $html = '<h2>Rincian</h2><h3>Anak judul</h3><p><strong>Tebal</strong>, <em>miring</em>, dan <u>garis bawah</u>.</p>'
        .'<ul><li><p>Satu</p></li><li><p>Dua</p></li></ul><ol><li><p>Pertama</p></li></ol>'
        .'<blockquote><p>Kutipan</p></blockquote>'
        .'<img src="https://media.example.go.id/moso-public/articles/2026/12/a.webp" alt="Warga menerima paket">'
        .'<p><a href="https://singkawangkota.go.id/berita" rel="noopener noreferrer">tautan</a></p>';

    $output = (new HtmlSanitizer)->sanitize($html);

    expect($output)
        ->toContain('<h2>Rincian</h2>')
        ->toContain('<h3>Anak judul</h3>')
        ->toContain('<strong>Tebal</strong>')
        ->toContain('<em>miring</em>')
        ->toContain('<u>garis bawah</u>')
        ->toContain('<ul><li><p>Satu</p></li><li><p>Dua</p></li></ul>')
        ->toContain('<ol><li><p>Pertama</p></li></ol>')
        ->toContain('<blockquote><p>Kutipan</p></blockquote>')
        ->toContain('alt="Warga menerima paket"')
        ->toContain('src="https://media.example.go.id/moso-public/articles/2026/12/a.webp"')
        ->toContain('href="https://singkawangkota.go.id/berita"');
});

it('drops an image pasted into the editor from outside the public bucket', function () {
    $output = (new HtmlSanitizer)->sanitize('<p>Teks</p><img src="https://evil.example/x.png" alt="x"><img src="data:image/png;base64,AAAA" alt="y">');

    expect($output)->not->toContain('evil.example')->not->toContain('data:image');
});
