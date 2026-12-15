<?php

namespace App\Console\Commands;

use App\Models\BlockFile;
use App\Services\Storage\SecureDocumentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('blockfiles:prune {--days=2 : Berkas yatim yang lebih muda dari ini dibiarkan (unggahan yang belum disimpan)}')]
#[Description('Hapus PDF blok halaman yang tidak lagi dimuat halaman mana pun (blok dihapus atau PDF diganti)')]
class PruneBlockFiles extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SecureDocumentService $documents): int
    {
        $days = max(1, (int) $this->option('days'));

        // Satu kali baca isi semua halaman (termasuk draf dan yang diarsipkan): berkas yang masih
        // dirujuk halaman mana pun tidak disentuh.
        $content = DB::table('pages')->select('content_blocks')->cursor()
            ->map(fn (object $row): string => (string) $row->content_blocks)
            ->implode("\n");

        $removed = 0;

        BlockFile::query()
            ->where('created_at', '<', now()->subDays($days))
            ->each(function (BlockFile $file) use ($content, $documents, &$removed): void {
                if (str_contains($content, $file->uuid)) {
                    return;
                }

                $documents->delete($file->path);
                $file->delete();
                $removed++;
            });

        $this->components->info("{$removed} PDF yatim dihapus.");

        return self::SUCCESS;
    }
}
