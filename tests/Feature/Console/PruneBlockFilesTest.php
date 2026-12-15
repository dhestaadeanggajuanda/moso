<?php

use App\Models\BlockFile;
use App\Models\Page;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    fakePrivateDisk();
});

/**
 * Berkas lama (3 hari) yang berkasnya ada di bucket.
 */
function oldBlockFile(): BlockFile
{
    $file = BlockFile::factory()->create(['created_at' => now()->subDays(3)]);
    Storage::disk('s3_private')->put($file->path, '%PDF-1.4');

    return $file;
}

function pdfBlocks(BlockFile $file): array
{
    return [['id' => (string) Str::uuid(), 'type' => 'BerkasTunggal', 'props' => ['kind' => 'pdf', 'file_id' => $file->uuid]]];
}

it('deletes old pdfs that no page uses, from the bucket and the table', function () {
    $orphan = oldBlockFile();

    $this->artisan('blockfiles:prune')->expectsOutputToContain('1 PDF yatim dihapus.')->assertSuccessful();

    expect(BlockFile::query()->count())->toBe(0)
        ->and(Storage::disk('s3_private')->exists($orphan->path))->toBeFalse();
});

it('keeps pdfs that any page still uses, including drafts and archived pages', function (Closure $page) {
    $file = oldBlockFile();
    $page($file);

    $this->artisan('blockfiles:prune')->assertSuccessful();

    expect(BlockFile::query()->count())->toBe(1)
        ->and(Storage::disk('s3_private')->exists($file->path))->toBeTrue();
})->with([
    'halaman terbit' => fn (BlockFile $file) => Page::factory()->published()->create(['content_blocks' => pdfBlocks($file)]),
    'halaman draf' => fn (BlockFile $file) => Page::factory()->create(['content_blocks' => pdfBlocks($file)]),
    'halaman diarsipkan' => fn (BlockFile $file) => Page::factory()->create(['content_blocks' => pdfBlocks($file)])->delete(),
]);

it('leaves fresh uploads alone because the page may not be saved yet', function () {
    $fresh = BlockFile::factory()->create(['created_at' => now()->subHours(3)]);
    Storage::disk('s3_private')->put($fresh->path, '%PDF-1.4');

    $this->artisan('blockfiles:prune')->assertSuccessful();

    expect(BlockFile::query()->count())->toBe(1)
        ->and(Storage::disk('s3_private')->exists($fresh->path))->toBeTrue();
});

it('removes only the orphan when several files exist', function () {
    $kept = oldBlockFile();
    $orphan = oldBlockFile();
    Page::factory()->published()->create(['content_blocks' => pdfBlocks($kept)]);

    $this->artisan('blockfiles:prune')->assertSuccessful();

    expect(BlockFile::query()->pluck('uuid')->all())->toBe([$kept->uuid])
        ->and(Storage::disk('s3_private')->exists($orphan->path))->toBeFalse();
});

it('is scheduled daily', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains($event->command, 'blockfiles:prune'));

    expect($events)->toHaveCount(1)->and($events->first()->expression)->toBe('0 0 * * *');
});
