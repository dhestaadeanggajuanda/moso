<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\PageBuilder\Blocks\HeroBannerBlock;
use App\Services\Storage\SecureUploadService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FileAttributes;
use League\Flysystem\StorageAttributes;
use Throwable;

#[Signature('media:import {--dry-run : Hanya tampilkan jumlahnya, jangan mencatat}')]
#[Description('Catat gambar lama di bucket publik (unggahan sebelum pustaka media ada) ke pustaka media')]
class ImportMediaLibrary extends Command
{
    /**
     * Folder di bucket publik yang dibuat SecureUploadService.
     */
    private const FOLDERS = ['articles', 'agendas', HeroBannerBlock::IMAGE_DIRECTORY, 'media'];

    public function handle(): int
    {
        $disk = Storage::disk(SecureUploadService::PUBLIC_DISK);
        $known = Media::query()->pluck('path')->flip();
        $added = 0;

        foreach (self::FOLDERS as $folder) {
            try {
                $files = $disk->getDriver()->listContents($folder, true);

                foreach ($files as $file) {
                    /** @var StorageAttributes $file */
                    if (! $file->isFile() || ! str_ends_with($file->path(), '.webp') || $known->has($file->path())) {
                        continue;
                    }

                    $added++;

                    if (! $this->option('dry-run')) {
                        // Nama asli tidak diketahui; ukuran dan tanggal diambil dari daftar objek (tanpa HEAD per berkas).
                        $uploadedAt = $file->lastModified();

                        Media::query()->forceCreate([
                            'path' => $file->path(),
                            'folder' => $folder,
                            'size' => $file instanceof FileAttributes ? $file->fileSize() : null,
                            'created_at' => $uploadedAt !== null ? CarbonImmutable::createFromTimestamp($uploadedAt) : now(),
                        ]);
                    }
                }
            } catch (Throwable $e) {
                report($e);
                $this->components->error("Folder {$folder} tidak bisa dibaca: {$e->getMessage()}");

                return self::FAILURE;
            }
        }

        $this->components->info($this->option('dry-run')
            ? "{$added} gambar belum tercatat (dry-run, tidak ada yang diubah)."
            : "{$added} gambar dicatat ke pustaka media.");

        return self::SUCCESS;
    }
}
