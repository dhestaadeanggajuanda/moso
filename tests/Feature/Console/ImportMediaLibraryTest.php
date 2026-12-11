<?php

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');
});

it('records old images that are not in the library yet', function () {
    Storage::disk('s3')->put('articles/2026/10/11111111-1111-1111-1111-111111111111.webp', 'abc');
    Storage::disk('s3')->put('agendas/2026/11/22222222-2222-2222-2222-222222222222.webp', 'abcdef');
    Storage::disk('s3')->put('articles/2026/10/catatan.txt', 'bukan gambar');
    Storage::disk('s3')->put('lain/2026/10/33333333-3333-3333-3333-333333333333.webp', 'folder tidak dikenal');

    $this->artisan('media:import')->assertSuccessful();

    $articles = Media::query()->where('folder', 'articles')->sole();
    $agendas = Media::query()->where('folder', 'agendas')->sole();

    expect(Media::query()->count())->toBe(2)
        ->and($articles->path)->toBe('articles/2026/10/11111111-1111-1111-1111-111111111111.webp')
        ->and($articles->size)->toBe(3)
        ->and($articles->name)->toBeNull()
        ->and($agendas->size)->toBe(6);
});

it('does not duplicate images that are already recorded', function () {
    $media = Media::factory()->create(['name' => 'Sudah ada']);
    Storage::disk('s3')->put($media->path, 'abc');

    $this->artisan('media:import')->assertSuccessful();
    $this->artisan('media:import')->assertSuccessful();

    expect(Media::query()->count())->toBe(1)->and(Media::query()->sole()->name)->toBe('Sudah ada');
});

it('only reports in dry-run mode', function () {
    Storage::disk('s3')->put('articles/2026/10/11111111-1111-1111-1111-111111111111.webp', 'abc');

    $this->artisan('media:import --dry-run')->expectsOutputToContain('1 gambar belum tercatat')->assertSuccessful();

    expect(Media::query()->count())->toBe(0);
});
