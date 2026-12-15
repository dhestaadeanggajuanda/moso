<?php

use App\Models\BlockFile;
use App\Models\Media;
use App\Services\PageBuilder\Blocks\BerkasTunggalBlock;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

const BERKAS_GAMBAR = 'media/2026/12/0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e10.webp';

function berkas(array $override = []): array
{
    return array_replace([
        'kind' => 'gambar',
        'title' => 'Struktur organisasi',
        'description' => null,
        'image_path' => BERKAS_GAMBAR,
        'image_alt' => 'Bagan struktur organisasi dinas',
        'file_id' => null,
    ], $override);
}

it('keeps only the fields of the chosen kind', function () {
    $block = app(BerkasTunggalBlock::class);
    $uuid = (string) Str::uuid();

    expect($block->normalize(berkas(['file_id' => $uuid, 'html' => '<script>', 'title' => '  Bagan  ', 'description' => ''])))
        ->toBe(['kind' => 'gambar', 'title' => 'Bagan', 'description' => null, 'image_path' => BERKAS_GAMBAR, 'image_alt' => 'Bagan struktur organisasi dinas', 'file_id' => null])
        ->and($block->normalize(berkas(['kind' => 'pdf', 'file_id' => strtoupper($uuid)])))
        ->toBe(['kind' => 'pdf', 'title' => 'Struktur organisasi', 'description' => null, 'image_path' => null, 'image_alt' => null, 'file_id' => $uuid])
        ->and($block->normalize(berkas(['kind' => 'pdf', 'file_id' => '../../etc/passwd']))['file_id'])->toBeNull()
        ->and($block->normalize(berkas(['kind' => 'video']))['kind'])->toBe('gambar');
});

it('ships a valid default so a fresh block can be saved', function () {
    $block = app(BerkasTunggalBlock::class);

    expect(Validator::make($block->defaults(), $block->rules())->passes())->toBeTrue();
});

it('validates an image block', function (array $props, bool $valid) {
    $block = app(BerkasTunggalBlock::class);

    expect(Validator::make(berkas($props), $block->rules())->passes())->toBe($valid);
})->with([
    'gambar lengkap' => [[], true],
    'tanpa judul' => [['title' => null], true],
    'gambar tanpa teks alternatif' => [['image_alt' => ''], false],
    'teks alternatif terlalu panjang' => [['image_alt' => str_repeat('a', 161)], false],
    'path asing' => [['image_path' => 'https://evil.test/a.webp'], false],
    'path bukan webp' => [['image_path' => 'media/2026/12/0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e10.php'], false],
    'path traversal' => [['image_path' => 'media/../../etc/passwd'], false],
    'keterangan terlalu panjang' => [['description' => str_repeat('a', 301)], false],
    'judul terlalu panjang' => [['title' => str_repeat('a', 121)], false],
    'jenis tak dikenal' => [['kind' => 'video'], false],
    'jenis kosong' => [['kind' => ''], false],
    'blok kosong' => [['image_path' => null, 'image_alt' => null, 'title' => null], true],
    'sisa isian pdf diabaikan' => [['file_id' => 'bukan-uuid'], true],
]);

it('validates a pdf block against files that really exist', function () {
    $block = app(BerkasTunggalBlock::class);
    $file = BlockFile::factory()->create();
    $pdf = fn (array $o = []) => berkas(['kind' => 'pdf', 'image_path' => null, 'image_alt' => null, 'file_id' => $file->uuid, ...$o]);

    expect(Validator::make($pdf(), $block->rules())->passes())->toBeTrue()
        ->and(Validator::make($pdf(['file_id' => null]), $block->rules())->passes())->toBeTrue()
        ->and(Validator::make($pdf(['file_id' => (string) Str::uuid()]), $block->rules())->passes())->toBeFalse()
        ->and(Validator::make($pdf(['file_id' => 'berkas-halaman/2026/12/x.pdf']), $block->rules())->passes())->toBeFalse()
        // Sisa gambar yang rusak tidak menggagalkan blok PDF.
        ->and(Validator::make($pdf(['image_path' => 'https://evil.test/a.webp']), $block->rules())->passes())->toBeTrue();
});

it('hydrates an image with the size recorded in the media library', function () {
    Media::factory()->create(['path' => BERKAS_GAMBAR, 'width' => 1600, 'height' => 900]);

    $data = app(BerkasTunggalBlock::class)->hydrate(berkas());

    expect($data['file'])->toBeNull()
        ->and($data['image']['width'])->toBe(1600)
        ->and($data['image']['height'])->toBe(900)
        ->and($data['image']['url'])->toEndWith('/'.BERKAS_GAMBAR);
});

it('hydrates an image that is not in the library without a size', function () {
    $data = app(BerkasTunggalBlock::class)->hydrate(berkas());

    expect($data['image'])->toMatchArray(['width' => null, 'height' => null]);
});

it('hydrates a pdf with a relative download address and never exposes the storage path', function () {
    $file = BlockFile::factory()->create(['name' => 'Brosur layanan', 'size' => 123_456]);

    $data = app(BerkasTunggalBlock::class)->hydrate(berkas(['kind' => 'pdf', 'file_id' => $file->uuid]));

    expect($data)->toBe([
        'image' => null,
        'file' => ['name' => 'Brosur layanan', 'size' => 123456, 'url' => "/unduh/berkas/{$file->uuid}"],
    ])->and(json_encode($data))->not->toContain($file->path);
});

it('hydrates nothing for an empty, missing, or invalid file', function (array $props) {
    expect(app(BerkasTunggalBlock::class)->hydrate(berkas($props)))->toBeNull();
})->with([
    'gambar kosong' => [['image_path' => null, 'image_alt' => null]],
    'path gambar rusak' => [['image_path' => 'https://evil.test/a.webp']],
    'pdf tanpa berkas' => [['kind' => 'pdf', 'file_id' => null]],
    'pdf berkas tidak ada' => [['kind' => 'pdf', 'file_id' => '0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e10']],
]);
