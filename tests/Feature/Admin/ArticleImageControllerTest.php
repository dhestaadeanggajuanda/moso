<?php

use App\Enums\RoleName;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');
});

it('requires login', function () {
    $this->postJson(route('admin.articles.images.store'), [
        'image' => UploadedFile::fake()->image('foto.jpg', 800, 600),
    ])->assertUnauthorized();
});

it('stores the image as webp on the public disk and returns its address', function () {
    $response = $this->actingAs(userWithRole(RoleName::Kontributor))
        ->postJson(route('admin.articles.images.store'), [
            'image' => UploadedFile::fake()->image('kegiatan-baksos.jpg', 2400, 1600),
        ])
        ->assertCreated()
        ->assertJsonStructure(['url']);

    $files = Storage::disk('s3')->allFiles('articles');

    expect($files)->toHaveCount(1)
        ->and($files[0])->toEndWith('.webp')
        ->and($response->json('url'))->toContain($files[0]);

    [$width] = getimagesizefromstring(Storage::disk('s3')->get($files[0]));
    expect($width)->toBe(1920);
});

it('rejects files that are not images', function () {
    $this->actingAs(userWithRole(RoleName::Kontributor))
        ->postJson(route('admin.articles.images.store'), [
            'image' => UploadedFile::fake()->create('berkas.pdf', 100, 'application/pdf'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('image');

    expect(Storage::disk('s3')->allFiles())->toBeEmpty();
});

it('requires an image', function () {
    $this->actingAs(userWithRole(RoleName::Kontributor))
        ->postJson(route('admin.articles.images.store'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('image');
});

it('answers with a message instead of a 500 when the storage server does not answer', function () {
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('put')->once()->andThrow(new RuntimeException('502 Bad Gateway'));
    Storage::set('s3', $disk);

    $this->actingAs(userWithRole(RoleName::Kontributor))
        ->postJson(route('admin.articles.images.store'), [
            'image' => UploadedFile::fake()->image('foto.jpg', 800, 600),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['image' => 'server S3 tidak menjawab']);
});
