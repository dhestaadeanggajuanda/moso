<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Services\Jdih\JdihApiService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('jdih:warm')]
#[Description('Perbarui cache produk hukum JDIH untuk semua blok JdihProdukHukum di halaman terbit')]
class WarmJdihCache extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(JdihApiService $jdih): int
    {
        $failures = 0;

        foreach ($this->targets() as ['jenis' => $jenis, 'status' => $status, 'limit' => $limit]) {
            $label = ($jenis ?? 'semua jenis').' / '.($status ?? 'semua status');

            try {
                $count = $jdih->refresh($jenis, $status, $limit);
                $this->components->info("{$label} ({$limit}): {$count} dokumen");
            } catch (Throwable $e) {
                $failures++;
                report($e);
                $this->components->warn("{$label}: gagal, cache lama dipertahankan");
            }
        }

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Kombinasi jenis, status, dan jumlah yang unik dari blok JdihProdukHukum di halaman terbit.
     *
     * @return list<array{jenis: ?string, status: ?string, limit: int}>
     */
    private function targets(): array
    {
        $targets = [];

        foreach (Page::query()->published()->get(['id', 'content_blocks']) as $page) {
            foreach ($page->content_blocks as $block) {
                if ($block['type'] !== 'JdihProdukHukum') {
                    continue;
                }

                $props = $block['props'];
                $jenis = is_string($props['jenis'] ?? null) && $props['jenis'] !== '' ? $props['jenis'] : null;
                $status = is_string($props['status'] ?? null) && $props['status'] !== '' ? $props['status'] : null;
                $limit = (int) ($props['limit'] ?? 5);

                $targets[($jenis ?? '_all').':'.($status ?? '_all').":{$limit}"] = [
                    'jenis' => $jenis,
                    'status' => $status,
                    'limit' => $limit,
                ];
            }
        }

        return array_values($targets);
    }
}
