<?php

namespace App\Services\PageBuilder;

use App\Services\PageBuilder\Blocks\AgendaKegiatanBlock;
use App\Services\PageBuilder\Blocks\AksesCepatBlock;
use App\Services\PageBuilder\Blocks\AngkaKunciBlock;
use App\Services\PageBuilder\Blocks\BerkasTunggalBlock;
use App\Services\PageBuilder\Blocks\DokumenTerbaruBlock;
use App\Services\PageBuilder\Blocks\FaqBlock;
use App\Services\PageBuilder\Blocks\GaleriFotoBlock;
use App\Services\PageBuilder\Blocks\HeroBannerBlock;
use App\Services\PageBuilder\Blocks\HeroSliderBlock;
use App\Services\PageBuilder\Blocks\JdihProdukHukumBlock;
use App\Services\PageBuilder\Blocks\LayananListBlock;
use App\Services\PageBuilder\Blocks\NewsCarouselBlock;
use App\Services\PageBuilder\Blocks\NewsGridHybridBlock;
use App\Services\PageBuilder\Blocks\PengumumanBlock;
use App\Services\PageBuilder\Blocks\ProfilPimpinanBlock;
use App\Services\PageBuilder\Blocks\RichTextBlock;
use App\Services\PageBuilder\Blocks\SatuDataDatasetsBlock;
use App\Services\PageBuilder\Blocks\SematanHalamanBlock;
use App\Services\PageBuilder\Blocks\TautanTerkaitBlock;
use Illuminate\Contracts\Container\Container;

/**
 * Whitelist tipe blok Page Builder (OWASP A08). Blok yang tidak terdaftar di
 * sini ditolak saat disimpan dan dilewati saat dirender.
 */
class BlockRegistry
{
    /**
     * @var list<class-string<BlockDefinition>>
     */
    private const BLOCKS = [
        HeroBannerBlock::class,
        NewsGridHybridBlock::class,
        AgendaKegiatanBlock::class,
        RichTextBlock::class,
        LayananListBlock::class,
        AksesCepatBlock::class,
        HeroSliderBlock::class,
        NewsCarouselBlock::class,
        SatuDataDatasetsBlock::class,
        JdihProdukHukumBlock::class,
        DokumenTerbaruBlock::class,
        PengumumanBlock::class,
        FaqBlock::class,
        GaleriFotoBlock::class,
        ProfilPimpinanBlock::class,
        TautanTerkaitBlock::class,
        AngkaKunciBlock::class,
        SematanHalamanBlock::class,
        BerkasTunggalBlock::class,
    ];

    /**
     * @var array<string, BlockDefinition>|null
     */
    private ?array $definitions = null;

    public function __construct(private Container $container) {}

    /**
     * @return array<string, BlockDefinition>
     */
    public function all(): array
    {
        if ($this->definitions === null) {
            $this->definitions = [];

            foreach (self::BLOCKS as $class) {
                $definition = $this->container->make($class);
                $this->definitions[$definition->type()] = $definition;
            }
        }

        return $this->definitions;
    }

    public function get(string $type): ?BlockDefinition
    {
        return $this->all()[$type] ?? null;
    }

    /**
     * @return list<string>
     */
    public function types(): array
    {
        return array_keys($this->all());
    }

    /**
     * Katalog blok untuk palet Page Builder.
     *
     * @return list<array{type: string, label: string, description: string, defaults: array<string, mixed>}>
     */
    public function catalog(): array
    {
        return array_values(array_map(fn (BlockDefinition $definition) => [
            'type' => $definition->type(),
            'label' => $definition->label(),
            'description' => $definition->description(),
            'defaults' => $definition->defaults(),
        ], $this->all()));
    }

    /**
     * Bentuk akhir blok yang disimpan: hanya id, type, dan props yang dikenal.
     *
     * @param  array<int, array{id: string, type: string, props?: array<string, mixed>}>  $blocks
     * @return list<array{id: string, type: string, props: array<string, mixed>}>
     */
    public function normalizeBlocks(array $blocks): array
    {
        $normalized = [];

        foreach ($blocks as $block) {
            $definition = $this->get($block['type']);

            if ($definition !== null) {
                $normalized[] = [
                    'id' => $block['id'],
                    'type' => $definition->type(),
                    'props' => $definition->normalize($block['props'] ?? []),
                ];
            }
        }

        return $normalized;
    }
}
