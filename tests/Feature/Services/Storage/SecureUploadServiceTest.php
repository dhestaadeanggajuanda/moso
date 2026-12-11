<?php

use App\Models\Media;
use App\Models\User;
use App\Services\Storage\SecureUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('s3');
});

it('stores a re-encoded webp under a uuid name', function () {
    $path = (new SecureUploadService)->storeImage(UploadedFile::fake()->image('KTP warga.png', 640, 480), 'agendas');

    expect($path)->toMatch('#^agendas/\d{4}/\d{2}/[0-9a-f-]{36}\.webp$#');
    expect(getimagesizefromstring(Storage::disk('s3')->get($path))['mime'])->toBe('image/webp');
});

it('rejects a file that is not a decodable image', function () {
    $fake = UploadedFile::fake()->createWithContent('foto.jpg', '<?php echo "polyglot"; ?>');

    (new SecureUploadService)->storeImage($fake, 'articles');
})->throws(ValidationException::class);

it('refuses directories that could escape the upload root', function () {
    (new SecureUploadService)->storeImage(UploadedFile::fake()->image('a.jpg'), '../config');
})->throws(InvalidArgumentException::class);

it('records public uploads in the media library with a display name taken from the file name', function () {
    $user = User::factory()->create();
    test()->actingAs($user);

    $path = (new SecureUploadService)->storeImage(UploadedFile::fake()->image("Baksos\tRW 05.png", 640, 480), 'agendas');

    $media = Media::query()->sole();

    expect($media->path)->toBe($path)
        ->and($media->folder)->toBe('agendas')
        ->and($media->name)->toBe('Baksos RW 05')
        ->and($media->width)->toBe(640)
        ->and($media->height)->toBe(480)
        ->and($media->size)->toBe(strlen(Storage::disk('s3')->get($path)))
        ->and($media->uploaded_by)->toBe($user->id);
});

it('does not record logos or private uploads in the library', function () {
    Storage::fake('s3_private');
    $service = new SecureUploadService;

    $service->storeImage(UploadedFile::fake()->image('lambang.png', 300, 300), 'branding');
    $service->storeImage(UploadedFile::fake()->image('rahasia.png', 300, 300), 'ppid', 's3_private');

    expect(Media::query()->count())->toBe(0);
});

it('keeps a library file when a form replaces it, but deletes an unlisted one', function () {
    $service = new SecureUploadService;
    $listed = $service->storeImage(UploadedFile::fake()->image('a.png', 300, 300), 'agendas');
    $logo = $service->storeImage(UploadedFile::fake()->image('b.png', 300, 300), 'branding');

    $service->delete($listed);
    $service->delete($logo);

    Storage::disk('s3')->assertExists($listed);
    Storage::disk('s3')->assertMissing($logo);
});

it('still returns the stored path when recording in the library fails', function () {
    Schema::drop('media');

    $path = (new SecureUploadService)->storeImage(UploadedFile::fake()->image('a.png', 300, 300), 'agendas');

    Storage::disk('s3')->assertExists($path);
});
