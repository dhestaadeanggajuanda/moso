<?php

use App\Enums\RoleName;
use App\Models\BlockFile;
use App\Models\Page;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    fakePrivateDisk();
});

it('stores an uploaded pdf in the private bucket and answers with the uuid only', function () {
    $page = Page::factory()->create();
    $editor = userWithRole(RoleName::Editor);

    $response = $this->actingAs($editor)
        ->postJson(route('admin.pages.builder.files', $page), ['file' => fakePdf('Brosur Layanan (final).pdf')])
        ->assertCreated()
        ->assertJsonStructure(['id', 'name', 'size']);

    $file = BlockFile::query()->sole();

    expect($response->json())->toBe(['id' => $file->uuid, 'name' => 'Brosur Layanan (final)', 'size' => $file->size])
        ->and($file->uploaded_by)->toBe($editor->id)
        ->and($file->path)->toStartWith('berkas-halaman/')->toEndWith('.pdf')
        ->and(Storage::disk('s3_private')->exists($file->path))->toBeTrue()
        ->and($response->getContent())->not->toContain($file->path)->not->toContain('berkas-halaman');
});

it('never uses the user supplied name as a path and cleans it for display', function (string $original, string $expected) {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->postJson(route('admin.pages.builder.files', $page), ['file' => fakePdf($original)])
        ->assertCreated()
        ->assertJsonPath('name', $expected);

    expect(BlockFile::query()->sole()->path)->toMatch('#^berkas-halaman/\d{4}/\d{2}/[0-9a-f-]{36}\.pdf$#');
})->with([
    'ekstensi dibuang' => ['laporan.pdf', 'laporan'],
    'path dibuang' => ['../../etc/passwd.pdf', 'passwd'],
    'tag html dibuang' => ['laporan <b>tebal</b> <img src=x onerror=alert(1)>.pdf', 'b img src=x onerror=alert(1)'],
    'hanya tag' => ['<>.pdf', 'Berkas PDF'],
    'karakter kontrol dibuang' => ["la\x00por\x1Fan.pdf", 'la por an'],
]);

it('shortens a very long file name', function () {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->postJson(route('admin.pages.builder.files', $page), ['file' => fakePdf(str_repeat('a', 300).'.pdf')])
        ->assertCreated();

    expect(mb_strlen(BlockFile::query()->sole()->name))->toBe(150);
});

it('rejects anything that is not a real pdf', function (UploadedFile $upload) {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->postJson(route('admin.pages.builder.files', $page), ['file' => $upload])
        ->assertJsonValidationErrors('file');

    expect(BlockFile::query()->count())->toBe(0);
})->with([
    'html bertopeng pdf' => fn () => UploadedFile::fake()->createWithContent('laporan.pdf', '<html><script>alert(1)</script></html>'),
    'gambar' => fn () => UploadedFile::fake()->image('foto.jpg'),
    'tanpa tanda pdf' => fn () => UploadedFile::fake()->createWithContent('laporan.pdf', 'bukan pdf'),
    'terlalu besar' => fn () => UploadedFile::fake()->create('besar.pdf', 20 * 1024 + 1, 'application/pdf'),
]);

it('answers in Indonesian with a single message per problem', function (UploadedFile $upload, string $message) {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->postJson(route('admin.pages.builder.files', $page), ['file' => $upload])
        ->assertJsonPath('errors.file', [$message]);
})->with([
    'html bertopeng pdf' => [fn () => UploadedFile::fake()->createWithContent('x.pdf', '<html></html>'), 'Berkas harus berupa dokumen PDF yang valid.'],
    'gambar' => [fn () => UploadedFile::fake()->image('foto.jpg'), 'Berkas harus berupa dokumen PDF.'],
    'terlalu besar' => [fn () => UploadedFile::fake()->create('besar.pdf', 20 * 1024 + 1, 'application/pdf'), 'Ukuran PDF maksimal 20 MB.'],
]);

it('requires a file', function () {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->postJson(route('admin.pages.builder.files', $page), [])
        ->assertJsonPath('errors.file', ['Pilih berkas PDF yang akan diunggah.']);
});

it('only lets people who can edit the page upload', function (?RoleName $role, int $status) {
    $page = Page::factory()->create();
    $request = $role ? $this->actingAs(userWithRole($role)) : $this;

    $request->postJson(route('admin.pages.builder.files', $page), ['file' => fakePdf()])->assertStatus($status);

    expect(BlockFile::query()->count())->toBe($status === 201 ? 1 : 0);
})->with([
    'editor' => [RoleName::Editor, 201],
    'penulis' => [RoleName::Penulis, 403],
    'kontributor' => [RoleName::Kontributor, 403],
    'tamu' => [null, 401],
]);

it('tells the builder the name and size of the pdf each block uses', function () {
    $file = BlockFile::factory()->create(['name' => 'Brosur', 'size' => 2048]);
    $other = BlockFile::factory()->create(['name' => 'Tidak dipakai']);
    $page = Page::factory()->create(['content_blocks' => [
        ['id' => (string) Str::uuid(), 'type' => 'BerkasTunggal', 'props' => [
            'kind' => 'pdf', 'title' => null, 'description' => null, 'image_path' => null, 'image_alt' => null, 'file_id' => $file->uuid,
        ]],
    ]]);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->get(route('admin.pages.builder', $page))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->where('blockFiles', [$file->uuid => ['name' => 'Brosur', 'size' => 2048]])
            ->missing('blockFiles.'.$other->uuid));
});
