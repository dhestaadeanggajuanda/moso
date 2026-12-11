<?php

use App\Enums\RoleName;
use App\Models\Agenda;
use App\Models\Article;
use App\Models\Media;
use App\Models\Page;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('s3');
});

/**
 * Berkas di bucket palsu beserta catatannya di pustaka.
 */
function libraryImage(array $attributes = []): Media
{
    $media = Media::factory()->create($attributes);
    Storage::disk('s3')->put($media->path, 'gambar');

    return $media;
}

describe('access', function () {
    it('keeps guests out', function () {
        $this->get(route('admin.media.index'))->assertRedirect(route('login'));
        $this->getJson(route('admin.media.picker'))->assertUnauthorized();
    });

    it('keeps out users without the media permission', function () {
        $nobody = User::factory()->create();

        $this->actingAs($nobody)->get(route('admin.media.index'))->assertForbidden();
        $this->actingAs($nobody)->getJson(route('admin.media.picker'))->assertForbidden();
        $this->actingAs($nobody)
            ->postJson(route('admin.media.store'), ['image' => UploadedFile::fake()->image('a.jpg', 400, 300)])
            ->assertForbidden();
    });
});

describe('store', function () {
    it('stores the image as webp, records it in the library, and returns the item', function () {
        $kontributor = userWithRole(RoleName::Kontributor);

        $response = $this->actingAs($kontributor)
            ->postJson(route('admin.media.store'), [
                'image' => UploadedFile::fake()->image("Penyerahan Bantuan\tRW 05.jpg", 2400, 1600),
            ])
            ->assertCreated()
            ->assertJsonPath('name', 'Penyerahan Bantuan RW 05')
            ->assertJsonPath('folder', 'media')
            ->assertJsonPath('width', 1920)
            ->assertJsonPath('uploader', $kontributor->name)
            ->assertJsonPath('can.delete', true);

        $media = Media::query()->sole();

        expect($media->uploaded_by)->toBe($kontributor->id)
            ->and($media->path)->toEndWith('.webp')
            ->and($media->size)->toBeGreaterThan(0)
            ->and($media->height)->toBe(1280)
            ->and($response->json('url'))->toContain($media->path);

        Storage::disk('s3')->assertExists($media->path);
    });

    it('lets the article editor file its uploads under articles', function () {
        $this->actingAs(userWithRole(RoleName::Kontributor))
            ->postJson(route('admin.media.store'), [
                'image' => UploadedFile::fake()->image('foto.jpg', 800, 600),
                'folder' => 'articles',
            ])
            ->assertCreated()
            ->assertJsonPath('folder', 'articles');

        expect(Media::query()->sole()->path)->toStartWith('articles/');
    });

    it('files uploads from the agenda form and the page builder under their own folders', function (string $folder) {
        $this->actingAs(userWithRole(RoleName::Editor))
            ->postJson(route('admin.media.store'), [
                'image' => UploadedFile::fake()->image('foto.jpg', 800, 600),
                'folder' => $folder,
            ])
            ->assertCreated()
            ->assertJsonPath('folder', $folder)
            ->assertJsonPath('path', Media::query()->sole()->path);
    })->with(['agendas', 'page-builder']);

    it('rejects an unknown folder', function () {
        $this->actingAs(userWithRole(RoleName::Kontributor))
            ->postJson(route('admin.media.store'), [
                'image' => UploadedFile::fake()->image('foto.jpg', 800, 600),
                'folder' => '../etc',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('folder');
    });

    it('rejects files that are not images', function () {
        $this->actingAs(userWithRole(RoleName::Kontributor))
            ->postJson(route('admin.media.store'), [
                'image' => UploadedFile::fake()->create('berkas.pdf', 100, 'application/pdf'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        expect(Media::query()->count())->toBe(0)->and(Storage::disk('s3')->allFiles())->toBeEmpty();
    });

    it('answers with a message and records nothing when the storage server does not answer', function () {
        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('put')->once()->andThrow(new RuntimeException('502 Bad Gateway'));
        Storage::set('s3', $disk);

        $this->actingAs(userWithRole(RoleName::Kontributor))
            ->postJson(route('admin.media.store'), ['image' => UploadedFile::fake()->image('foto.jpg', 800, 600)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image' => 'server S3 tidak menjawab']);

        expect(Media::query()->count())->toBe(0);
    });
});

describe('listing', function () {
    it('shows the library page with the newest images first', function () {
        $old = libraryImage(['name' => 'Lama', 'created_at' => now()->subDays(3)]);
        $new = libraryImage(['name' => 'Baru', 'created_at' => now()]);

        $this->actingAs(userWithRole(RoleName::Kontributor))
            ->get(route('admin.media.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/media/Index')
                ->has('media.data', 2)
                ->where('media.data.0.id', $new->id)
                ->where('media.data.1.id', $old->id)
                ->has('folders', 1)
                ->where('folders.0.value', 'articles'));
    });

    it('filters by search term and folder, treating LIKE wildcards literally', function () {
        libraryImage(['name' => 'Banjir di Sungai Wie', 'folder' => 'articles']);
        libraryImage(['name' => 'Diskon 100% warga', 'folder' => 'agendas', 'path' => 'agendas/2026/12/a.webp']);
        libraryImage(['name' => 'Rapat', 'alt' => 'Peserta rapat koordinasi']);

        $get = fn (array $query) => $this->actingAs(userWithRole(RoleName::Editor))
            ->getJson(route('admin.media.picker', $query))
            ->assertOk()
            ->json('data');

        expect($get(['q' => 'banjir']))->toHaveCount(1)
            ->and($get(['q' => 'koordinasi']))->toHaveCount(1)
            ->and($get(['q' => '%']))->toHaveCount(1)
            ->and($get(['q' => '_']))->toHaveCount(0)
            ->and($get(['folder' => 'agendas']))->toHaveCount(1)
            ->and($get([]))->toHaveCount(3);
    });

    it('paginates the picker', function () {
        Media::factory()->count(30)->create();

        $this->actingAs(userWithRole(RoleName::Editor))
            ->getJson(route('admin.media.picker'))
            ->assertOk()
            ->assertJsonCount(24, 'data')
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('total', 30);
    });
});

describe('update', function () {
    it('lets the uploader rename the image and set alt text', function () {
        $kontributor = userWithRole(RoleName::Kontributor);
        $media = libraryImage(['uploaded_by' => $kontributor->id]);

        $this->actingAs($kontributor)
            ->from(route('admin.media.index'))
            ->put(route('admin.media.update', $media), ['name' => ' Baksos RW 05 ', 'alt' => 'Warga menerima paket'])
            ->assertRedirect(route('admin.media.index'));

        expect($media->fresh()->name)->toBe('Baksos RW 05')
            ->and($media->fresh()->alt)->toBe('Warga menerima paket');
    });

    it('clears blank values', function () {
        $editor = userWithRole(RoleName::Editor);
        $media = libraryImage(['name' => 'Lama', 'alt' => 'Lama']);

        $this->actingAs($editor)->put(route('admin.media.update', $media), ['name' => '  ', 'alt' => ''])->assertRedirect();

        expect($media->fresh()->name)->toBeNull()->and($media->fresh()->alt)->toBeNull();
    });

    it('forbids a contributor from editing someone else\'s image, but not an editor', function () {
        $media = libraryImage(['uploaded_by' => userWithRole(RoleName::Kontributor)->id]);

        $this->actingAs(userWithRole(RoleName::Kontributor))
            ->put(route('admin.media.update', $media), ['name' => 'Ubahan'])
            ->assertForbidden();

        $this->actingAs(userWithRole(RoleName::Editor))
            ->put(route('admin.media.update', $media), ['name' => 'Ubahan editor'])
            ->assertRedirect();

        expect($media->fresh()->name)->toBe('Ubahan editor');
    });
});

describe('usage and destroy', function () {
    it('lists where an image is used and hides drafts of other authors from a contributor', function () {
        $media = libraryImage();
        $kontributor = userWithRole(RoleName::Kontributor);
        $own = Article::factory()->for($kontributor, 'author')->create(['title' => 'Artikel saya', 'image_path' => $media->path]);
        Article::factory()->create(['title' => 'Draf rahasia', 'body' => '<p><img src="https://x/'.$media->path.'"></p>']);
        Agenda::factory()->create(['title' => 'Rapat Besar', 'image_path' => $media->path]);
        $page = Page::factory()->create(['title' => 'Beranda', 'content_blocks' => [
            ['id' => 'a', 'type' => 'hero_banner', 'props' => ['image' => $media->path]],
        ]]);

        $usage = $this->actingAs($kontributor)
            ->getJson(route('admin.media.show', $media))
            ->assertOk()
            ->json('usage');

        $labels = collect($usage)->pluck('label')->all();

        expect($labels)->toContain('Artikel saya', 'Rapat Besar', 'Beranda', 'Artikel milik penulis lain')
            ->and($labels)->not->toContain('Draf rahasia')
            ->and(collect($usage)->firstWhere('label', 'Artikel saya')['url'])->toBe(route('admin.articles.edit', $own))
            ->and(collect($usage)->firstWhere('label', 'Beranda')['url'])->toBe(route('admin.pages.builder', $page))
            ->and(collect($usage)->firstWhere('label', 'Artikel milik penulis lain')['url'])->toBeNull();
    });

    it('deletes an unused image from the bucket and the library', function () {
        $kontributor = userWithRole(RoleName::Kontributor);
        $media = libraryImage(['uploaded_by' => $kontributor->id]);

        $this->actingAs($kontributor)->delete(route('admin.media.destroy', $media))->assertRedirect();

        expect(Media::query()->count())->toBe(0);
        Storage::disk('s3')->assertMissing($media->path);
    });

    it('refuses to delete an image that is still used and keeps the file', function () {
        $editor = userWithRole(RoleName::Editor);
        $media = libraryImage();
        Article::factory()->create(['title' => 'Berita Penting', 'body' => '<img src="https://x/'.$media->path.'" alt="a">']);

        $this->actingAs($editor)
            ->from(route('admin.media.index'))
            ->delete(route('admin.media.destroy', $media))
            ->assertRedirect(route('admin.media.index'))
            ->assertSessionHasErrors('media');

        expect(session('errors')->first('media'))->toContain('Gambar masih dipakai di Artikel "Berita Penting"');

        expect(Media::query()->count())->toBe(1);
        Storage::disk('s3')->assertExists($media->path);
    });

    it('counts soft-deleted articles as usage, because they can be restored', function () {
        $media = libraryImage();
        Article::factory()->create(['image_path' => $media->path])->delete();

        $this->actingAs(userWithRole(RoleName::Editor))
            ->delete(route('admin.media.destroy', $media))
            ->assertSessionHasErrors('media');

        Storage::disk('s3')->assertExists($media->path);
    });

    it('forbids a contributor from deleting someone else\'s image', function () {
        $media = libraryImage(['uploaded_by' => userWithRole(RoleName::Kontributor)->id]);

        $this->actingAs(userWithRole(RoleName::Kontributor))
            ->delete(route('admin.media.destroy', $media))
            ->assertForbidden();

        Storage::disk('s3')->assertExists($media->path);
    });
});

describe('article featured image from the library', function () {
    it('uses the library image without uploading again and keeps it when replaced', function () {
        $editor = userWithRole(RoleName::Editor);
        $media = libraryImage(['alt' => 'Warga menerima paket']);

        $this->actingAs($editor)
            ->post(route('admin.articles.store'), [
                'title' => 'Berita dengan gambar pustaka',
                'body' => '<p>Isi</p>',
                'media_id' => $media->id,
                'image_alt' => 'Warga menerima paket',
            ])
            ->assertRedirect();

        $article = Article::query()->sole();
        expect($article->image_path)->toBe($media->path)->and(Media::query()->count())->toBe(1);

        // Mengganti gambar utama tidak menghapus berkas pustaka (bisa dipakai tempat lain).
        $this->actingAs($editor)
            ->put(route('admin.articles.update', $article), [
                'title' => 'Berita dengan gambar pustaka',
                'body' => '<p>Isi</p>',
                'remove_image' => '1',
            ])
            ->assertRedirect();

        expect($article->fresh()->image_path)->toBeNull();
        Storage::disk('s3')->assertExists($media->path);
    });

    it('still requires alt text when the image comes from the library', function () {
        $this->actingAs(userWithRole(RoleName::Editor))
            ->post(route('admin.articles.store'), [
                'title' => 'Tanpa alt',
                'body' => '<p>Isi</p>',
                'media_id' => libraryImage()->id,
            ])
            ->assertInvalid(['image_alt']);
    });

    it('rejects a library image that does not exist', function () {
        $this->actingAs(userWithRole(RoleName::Editor))
            ->post(route('admin.articles.store'), [
                'title' => 'Gambar hilang',
                'body' => '<p>Isi</p>',
                'media_id' => 999999,
                'image_alt' => 'x',
            ])
            ->assertInvalid(['media_id']);
    });

    it('registers an image uploaded with the article in the library and keeps it after replacement', function () {
        $editor = userWithRole(RoleName::Editor);

        $this->actingAs($editor)
            ->post(route('admin.articles.store'), [
                'title' => 'Berita',
                'body' => '<p>Isi</p>',
                'image' => UploadedFile::fake()->image('Foto Utama.jpg', 800, 600),
                'image_alt' => 'Foto utama',
            ])
            ->assertRedirect();

        $article = Article::query()->sole();
        $first = Media::query()->where('path', $article->image_path)->sole();

        expect($first->name)->toBe('Foto Utama')->and($first->folder)->toBe('articles');

        $this->actingAs($editor)
            ->put(route('admin.articles.update', $article), [
                'title' => 'Berita',
                'body' => '<p>Isi</p>',
                'image' => UploadedFile::fake()->image('Baru.jpg', 800, 600),
                'image_alt' => 'Foto baru',
            ])
            ->assertRedirect();

        expect(Media::query()->count())->toBe(2);
        Storage::disk('s3')->assertExists($first->path);
    });
});
