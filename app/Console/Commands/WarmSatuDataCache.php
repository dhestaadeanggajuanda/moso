<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Services\SatuData\SatuDataApiService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('satudata:warm')]
#[Description('Perbarui cache dataset Satu Data untuk semua blok SatuDataDatasets di halaman terbit')]
class WarmSatuDataCache extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SatuDataApiService $satuData): int
    {
        $failures = 0;

        foreach ($this->targets() as ['organization' => $organization, 'limit' => $limit]) {
            $label = $organization ?? 'semua organisasi';

            try {
                $count = $satuData->refresh($organization, $limit);
                $this->components->info("{$label} ({$limit}): {$count} dataset");
            } catch (Throwable $e) {
                $failures++;
                report($e);
                $this->components->warn("{$label}: gagal, cache lama dipertahankan");
            }
        }

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Kombinasi organisasi dan jumlah yang unik dari blok SatuDataDatasets di halaman terbit.
     *
     * @return list<array{organization: ?string, limit: int}>
     */
    private function targets(): array
    {
        $targets = [];

        foreach (Page::query()->published()->get(['id', 'content_blocks']) as $page) {
            foreach ($page->content_blocks as $block) {
                if ($block['type'] !== 'SatuDataDatasets') {
                    continue;
                }

                $props = $block['props'];
                $organization = is_string($props['organization'] ?? null) && $props['organization'] !== ''
                    ? $props['organization']
                    : null;
                $limit = (int) ($props['limit'] ?? 6);

                $targets[($organization ?? '_all').":{$limit}"] = ['organization' => $organization, 'limit' => $limit];
            }
        }

        return array_values($targets);
    }
}
