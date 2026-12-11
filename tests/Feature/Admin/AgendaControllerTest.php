<?php

use App\Enums\RoleName;
use App\Models\Agenda;
use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('forbids a kontributor from managing agendas', function () {
    $this->actingAs(userWithRole(RoleName::Kontributor))
        ->post(route('admin.agendas.store'), ['title' => 'Rapat', 'start_at' => '2026-11-01 09:00'])
        ->assertForbidden();

    expect(Agenda::query()->count())->toBe(0);
});

it('unpublishes an agenda when the checkbox is left unchecked', function () {
    $agenda = Agenda::factory()->create(['is_published' => true]);

    // Form mengirim nilai tersembunyi "0" bila kotak centang kosong.
    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.agendas.update', $agenda), [
            'title' => $agenda->title,
            'start_at' => '2026-11-01T09:00',
            'is_published' => '0',
        ])
        ->assertRedirect(route('admin.agendas.index'));

    expect($agenda->fresh()->is_published)->toBeFalse();
});

it('rejects an end time before the start time', function () {
    $this->actingAs(userWithRole(RoleName::Editor))
        ->post(route('admin.agendas.store'), [
            'title' => 'Rapat koordinasi',
            'start_at' => '2026-11-01T09:00',
            'end_at' => '2026-11-01T08:00',
        ])
        ->assertInvalid(['end_at']);
});

/**
 * Berkas di bucket palsu beserta catatannya di pustaka.
 */
function agendaLibraryImage(): Media
{
    $media = Media::factory()->create(['folder' => 'agendas', 'path' => 'agendas/2026/12/'.fake()->uuid().'.webp']);
    Storage::disk('s3')->put($media->path, 'gambar');

    return $media;
}

describe('image from the media library', function () {
    beforeEach(function () {
        Storage::fake('s3');
    });

    it('creates an agenda with a library image without uploading again', function () {
        $media = agendaLibraryImage();

        $this->actingAs(userWithRole(RoleName::Editor))
            ->post(route('admin.agendas.store'), [
                'title' => 'Rapat koordinasi',
                'start_at' => '2026-11-01T09:00',
                'media_id' => $media->id,
            ])
            ->assertRedirect(route('admin.agendas.index'));

        expect(Agenda::query()->sole()->image_path)->toBe($media->path)
            ->and(Media::query()->count())->toBe(1);
    });

    it('swaps to a library image on update and keeps both files', function () {
        $editor = userWithRole(RoleName::Editor);
        $old = agendaLibraryImage();
        $new = agendaLibraryImage();
        $agenda = Agenda::factory()->create(['image_path' => $old->path]);

        $this->actingAs($editor)
            ->put(route('admin.agendas.update', $agenda), [
                'title' => $agenda->title,
                'start_at' => '2026-11-01T09:00',
                'media_id' => $new->id,
            ])
            ->assertRedirect(route('admin.agendas.index'));

        expect($agenda->fresh()->image_path)->toBe($new->path);
        Storage::disk('s3')->assertExists([$old->path, $new->path]);
    });

    it('prefers an uploaded file over a library choice', function () {
        $media = agendaLibraryImage();

        $this->actingAs(userWithRole(RoleName::Editor))
            ->post(route('admin.agendas.store'), [
                'title' => 'Rapat koordinasi',
                'start_at' => '2026-11-01T09:00',
                'media_id' => $media->id,
                'image' => UploadedFile::fake()->image('baru.jpg', 800, 600),
            ])
            ->assertRedirect();

        expect(Agenda::query()->sole()->image_path)->not->toBe($media->path)
            ->and(Media::query()->count())->toBe(2);
    });

    it('keeps the library file when the agenda image is removed', function () {
        $media = agendaLibraryImage();
        $agenda = Agenda::factory()->create(['image_path' => $media->path]);

        $this->actingAs(userWithRole(RoleName::Editor))
            ->put(route('admin.agendas.update', $agenda), [
                'title' => $agenda->title,
                'start_at' => '2026-11-01T09:00',
                'remove_image' => '1',
            ])
            ->assertRedirect();

        expect($agenda->fresh()->image_path)->toBeNull();
        Storage::disk('s3')->assertExists($media->path);
    });

    it('rejects a library image that does not exist', function () {
        $this->actingAs(userWithRole(RoleName::Editor))
            ->post(route('admin.agendas.store'), [
                'title' => 'Rapat koordinasi',
                'start_at' => '2026-11-01T09:00',
                'media_id' => 999999,
            ])
            ->assertInvalid(['media_id']);
    });

    it('lists the agenda that uses a library image in its usage', function () {
        $media = agendaLibraryImage();
        Agenda::factory()->create(['title' => 'Apel Pagi', 'image_path' => $media->path]);

        $this->actingAs(userWithRole(RoleName::Editor))
            ->delete(route('admin.media.destroy', $media))
            ->assertSessionHasErrors('media');

        Storage::disk('s3')->assertExists($media->path);
    });
});
