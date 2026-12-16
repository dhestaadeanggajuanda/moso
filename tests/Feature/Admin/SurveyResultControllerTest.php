<?php

use App\Enums\RoleName;
use App\Enums\SurveyPeriod;
use App\Models\Media;
use App\Models\SurveyResult;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    fakePrivateDisk();
});

function resultPayload(array $override = []): array
{
    return array_replace([
        'year' => 2026,
        'period' => 'semester-1',
        'title' => 'Indeks Kepuasan Masyarakat Semester I Tahun 2026',
        'published_on' => '2026-07-01',
        'ikm' => '83.45',
        'highlights' => "Layanan cepat\nPetugas ramah",
        'is_published' => '1',
    ], $override);
}

it('lets the roles with the permission open the list and forbids the others', function (RoleName $role, bool $allowed) {
    SurveyResult::factory()->create();

    $response = $this->actingAs(userWithRole($role))->get(route('admin.survey-results.index'));

    $allowed ? $response->assertOk() : $response->assertForbidden();
})->with([
    'editor' => [RoleName::Editor, true],
    'approver' => [RoleName::Approver, true],
    'penulis' => [RoleName::Penulis, false],
    'kontributor' => [RoleName::Kontributor, false],
]);

it('forbids a kontributor from creating results', function () {
    $this->actingAs(userWithRole(RoleName::Kontributor))
        ->post(route('admin.survey-results.store'), resultPayload())
        ->assertForbidden();

    expect(SurveyResult::query()->count())->toBe(0);
});

it('stores a result with its summary lines, the IKM, and a private PDF', function () {
    $user = userWithRole(RoleName::Editor);

    $this->actingAs($user)
        ->post(route('admin.survey-results.store'), resultPayload(['file' => fakePdf('laporan.pdf')]))
        ->assertRedirect(route('admin.survey-results.index'));

    $result = SurveyResult::query()->sole();

    expect($result->period)->toBe(SurveyPeriod::Semester1)
        ->and($result->ikm)->toBe(83.45)
        ->and($result->highlights)->toBe(['Layanan cepat', 'Petugas ramah'])
        ->and($result->is_published)->toBeTrue()
        ->and($result->published_on?->toDateString())->toBe('2026-07-01')
        ->and($result->created_by)->toBe($user->id)
        ->and($result->file_path_s3)->toStartWith('survey-results/')
        ->and($result->file_size)->toBeGreaterThan(0);
    Storage::disk('s3_private')->assertExists($result->file_path_s3);
});

it('uses today as the publish date when a published result has none', function () {
    $this->actingAs(userWithRole(RoleName::Editor))
        ->post(route('admin.survey-results.store'), resultPayload(['published_on' => '']))
        ->assertRedirect();

    expect(SurveyResult::query()->sole()->published_on?->toDateString())->toBe(now()->toDateString());
});

it('picks the infographic from the media library and requires alt text for it', function () {
    $media = Media::factory()->create(['path' => 'media/2026/12/abc.webp']);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->post(route('admin.survey-results.store'), resultPayload(['media_id' => $media->id]))
        ->assertInvalid(['image_alt']);

    expect(SurveyResult::query()->count())->toBe(0);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->post(route('admin.survey-results.store'), resultPayload(['media_id' => $media->id, 'image_alt' => 'Grafik IKM per unsur']))
        ->assertRedirect();

    $result = SurveyResult::query()->sole();

    expect($result->image_path)->toBe('media/2026/12/abc.webp')
        ->and($result->image_alt)->toBe('Grafik IKM per unsur');
});

it('does not take the image path from the form input', function () {
    $this->actingAs(userWithRole(RoleName::Editor))
        ->post(route('admin.survey-results.store'), resultPayload([
            'image_path' => '../../etc/passwd',
            'file_path_s3' => 'rahasia/berkas.pdf',
            'file_size' => 999,
            'created_by' => 1,
        ]))
        ->assertRedirect();

    $result = SurveyResult::query()->sole();

    expect($result->image_path)->toBeNull()
        ->and($result->file_path_s3)->toBeNull()
        ->and($result->file_size)->toBe(0);
});

it('rejects invalid input', function (array $override, array $invalid) {
    $this->actingAs(userWithRole(RoleName::Editor))
        ->post(route('admin.survey-results.store'), resultPayload($override))
        ->assertInvalid($invalid);

    expect(SurveyResult::query()->count())->toBe(0);
})->with([
    'periode tak dikenal' => [['period' => 'bulanan'], ['period']],
    'tahun di luar rentang' => [['year' => 1990], ['year']],
    'IKM di atas 100' => [['ikm' => '100.5'], ['ikm']],
    'IKM negatif' => [['ikm' => '-1'], ['ikm']],
    'IKM bukan angka' => [['ikm' => 'baik'], ['ikm']],
    'IKM tiga desimal' => [['ikm' => '83.456'], ['ikm']],
    'judul kosong' => [['title' => ''], ['title']],
    'butir ringkasan terlalu panjang' => [['highlights' => str_repeat('a', 301)], ['highlights.0']],
    'terlalu banyak butir ringkasan' => [['highlights' => implode("\n", range(1, 9))], ['highlights']],
    'gambar pustaka tak ada' => [['media_id' => 999999], ['media_id']],
    'terbit tanpa isi' => [['ikm' => '', 'highlights' => ''], ['is_published']],
]);

it('rejects a file that is not a real PDF', function () {
    $fake = UploadedFile::fake()->createWithContent('laporan.pdf', 'bukan pdf sungguhan');

    $this->actingAs(userWithRole(RoleName::Editor))
        ->post(route('admin.survey-results.store'), resultPayload(['file' => $fake]))
        ->assertInvalid(['file']);

    expect(SurveyResult::query()->count())->toBe(0);
});

it('allows a draft without any content', function () {
    $this->actingAs(userWithRole(RoleName::Editor))
        ->post(route('admin.survey-results.store'), resultPayload(['ikm' => '', 'highlights' => '', 'is_published' => '0']))
        ->assertRedirect();

    expect(SurveyResult::query()->sole()->is_published)->toBeFalse();
});

it('updates a result, replaces the PDF and deletes the old file', function () {
    $result = SurveyResult::factory()->withPdf()->create();
    Storage::disk('s3_private')->put($result->file_path_s3, '%PDF-lama');
    $oldPath = $result->file_path_s3;

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.survey-results.update', $result), resultPayload(['file' => fakePdf('baru.pdf'), 'title' => 'Judul baru']))
        ->assertRedirect(route('admin.survey-results.index'));

    $result->refresh();

    expect($result->title)->toBe('Judul baru')
        ->and($result->file_path_s3)->not->toBe($oldPath);
    Storage::disk('s3_private')->assertMissing($oldPath);
    Storage::disk('s3_private')->assertExists($result->file_path_s3);
});

it('removes the PDF and the image without touching the library file', function () {
    Storage::fake('s3');
    Storage::disk('s3')->put('media/2026/12/pustaka.webp', 'gambar');
    $result = SurveyResult::factory()->withPdf()->withImage()->create(['image_path' => 'media/2026/12/pustaka.webp']);
    Storage::disk('s3_private')->put($result->file_path_s3, '%PDF-x');
    $pdfPath = $result->file_path_s3;

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.survey-results.update', $result), resultPayload(['remove_file' => '1', 'remove_image' => '1']))
        ->assertRedirect();

    $result->refresh();

    expect($result->file_path_s3)->toBeNull()
        ->and($result->file_size)->toBe(0)
        ->and($result->image_path)->toBeNull()
        ->and($result->image_alt)->toBeNull();
    Storage::disk('s3_private')->assertMissing($pdfPath);
    Storage::disk('s3')->assertExists('media/2026/12/pustaka.webp');
});

it('keeps the existing image and requires its alt text on update', function () {
    $result = SurveyResult::factory()->withImage('Teks lama')->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.survey-results.update', $result), resultPayload(['image_alt' => '']))
        ->assertInvalid(['image_alt']);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.survey-results.update', $result), resultPayload(['image_alt' => 'Teks baru']))
        ->assertRedirect();

    expect($result->refresh()->image_alt)->toBe('Teks baru');
});

it('deletes a result together with its PDF', function () {
    $result = SurveyResult::factory()->withPdf()->create();
    Storage::disk('s3_private')->put($result->file_path_s3, '%PDF-x');

    $this->actingAs(userWithRole(RoleName::Editor))
        ->delete(route('admin.survey-results.destroy', $result))
        ->assertRedirect(route('admin.survey-results.index'));

    expect(SurveyResult::query()->count())->toBe(0);
    Storage::disk('s3_private')->assertMissing($result->file_path_s3);
});

it('previews the PDF for managers even when the result is not published', function () {
    $result = SurveyResult::factory()->withPdf()->create(['is_published' => false]);
    Storage::disk('s3_private')->put($result->file_path_s3, '%PDF-x');

    $this->actingAs(userWithRole(RoleName::Editor))
        ->get(route('admin.survey-results.file', $result))
        ->assertRedirect();

    $this->actingAs(userWithRole(RoleName::Kontributor))
        ->get(route('admin.survey-results.file', $result))
        ->assertForbidden();
});

it('filters the admin list by year and exposes the computed quality', function () {
    SurveyResult::factory()->create(['year' => 2025, 'ikm' => 90.00, 'title' => 'Tahun 2025']);
    SurveyResult::factory()->create(['year' => 2026, 'ikm' => 70.00, 'title' => 'Tahun 2026']);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->get(route('admin.survey-results.index', ['year' => 2025]))
        ->assertInertia(fn ($page) => $page
            ->component('admin/survey-results/Index')
            ->has('results.data', 1)
            ->where('results.data.0.title', 'Tahun 2025')
            ->where('results.data.0.quality', 'A'));
});
