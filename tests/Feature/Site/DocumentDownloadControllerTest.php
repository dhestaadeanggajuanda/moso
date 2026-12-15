<?php

use App\Enums\RoleName;
use App\Models\BlockFile;
use App\Models\ESakip;
use App\Models\Page;
use App\Models\PublicDocument;
use Illuminate\Support\Str;

beforeEach(function () {
    fakePrivateDisk();
});

it('redirects a published ppid document to a signed inline url', function () {
    $document = PublicDocument::factory()->published()->create([
        'title' => 'Daftar Informasi Publik',
        'file_path' => 'ppid/2026/10/abc.pdf',
    ]);

    $this->get(route('documents.ppid.download', $document->slug))
        ->assertRedirect('https://signed.test/ppid/2026/10/abc.pdf?disposition='
            .rawurlencode('inline; filename="daftar-informasi-publik.pdf"'));
});

it('hides unpublished documents behind a 404', function () {
    $document = PublicDocument::factory()->create();
    $sakip = ESakip::factory()->create();

    $this->get(route('documents.ppid.download', $document->slug))->assertNotFound();
    $this->get(route('documents.sakip.download', $sakip))->assertNotFound();
});

it('redirects a published sakip document to a signed url', function () {
    $sakip = ESakip::factory()->published()->create([
        'year' => 2025,
        'document_type' => 'lkjip',
        'file_path_s3' => 'sakip/2026/10/xyz.pdf',
    ]);

    $this->get(route('documents.sakip.download', $sakip))
        ->assertRedirectContains('https://signed.test/sakip/2026/10/xyz.pdf')
        ->assertRedirectContains(rawurlencode('filename="sakip-2025-lkjip.pdf"'));
});

/**
 * Halaman yang memuat blok PDF untuk berkas tertentu.
 */
function pageWithPdf(BlockFile $file, bool $published = true, array $extra = []): Page
{
    $factory = $published ? Page::factory()->published() : Page::factory();

    return $factory->create(['content_blocks' => [
        ['id' => (string) Str::uuid(), 'type' => 'BerkasTunggal', 'props' => [
            'kind' => 'pdf', 'title' => null, 'description' => null, 'image_path' => null, 'image_alt' => null, 'file_id' => $file->uuid,
        ]],
    ], ...$extra]);
}

it('opens a block pdf through a signed inline url while a published page uses it', function () {
    $file = BlockFile::factory()->create(['name' => 'Brosur Layanan 2026', 'path' => 'berkas-halaman/2026/12/abc.pdf']);
    pageWithPdf($file);

    $this->get(route('documents.block.download', $file->uuid))
        ->assertRedirect('https://signed.test/berkas-halaman/2026/12/abc.pdf?disposition='
            .rawurlencode('inline; filename="brosur-layanan-2026.pdf"'));
});

it('hides a block pdf unless a published page still uses it', function (Closure $arrange, int $pages) {
    $file = BlockFile::factory()->create();
    $arrange($file);

    // Persiapan benar-benar jalan: kasus selain "tidak dipakai" membuat tepat satu halaman.
    expect(Page::query()->withTrashed()->count())->toBe($pages);

    $this->get(route('documents.block.download', $file->uuid))->assertNotFound();
})->with([
    'tidak dipakai halaman mana pun' => [fn (BlockFile $file) => null, 0],
    'halaman masih draf' => [fn (BlockFile $file) => pageWithPdf($file, published: false), 1],
    'halaman diarsipkan' => [fn (BlockFile $file) => pageWithPdf($file)->delete(), 1],
    'blok sudah dihapus dari halaman' => [fn (BlockFile $file) => pageWithPdf($file)->update(['content_blocks' => []]), 1],
    'blok mengganti berkasnya' => [fn (BlockFile $file) => pageWithPdf($file)->update(['content_blocks' => [
        ['id' => (string) Str::uuid(), 'type' => 'BerkasTunggal', 'props' => ['kind' => 'pdf', 'file_id' => (string) Str::uuid()]],
    ]]), 1],
]);

it('lets page managers open a draft page pdf but nobody else', function (?RoleName $role, bool $allowed) {
    $file = BlockFile::factory()->create();
    pageWithPdf($file, published: false);
    $request = $role ? $this->actingAs(userWithRole($role)) : $this;

    $response = $request->get(route('documents.block.download', $file->uuid));

    $allowed ? $response->assertRedirectContains('https://signed.test/') : $response->assertNotFound();
})->with([
    'editor' => [RoleName::Editor, true],
    'kontributor' => [RoleName::Kontributor, false],
    'tamu' => [null, false],
]);

it('answers 404 for an unknown block pdf uuid and never serves by storage path', function () {
    $file = BlockFile::factory()->create();
    pageWithPdf($file);

    $this->get('/unduh/berkas/'.(string) Str::uuid())->assertNotFound();
    $this->get('/unduh/berkas/'.rawurlencode($file->path))->assertNotFound();
    $this->get('/unduh/berkas/'.$file->id)->assertNotFound();
});
