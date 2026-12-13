<?php

use App\Enums\RoleName;
use App\Models\Page;
use App\Services\PageBuilder\BlockRegistry;
use Illuminate\Support\Str;

/**
 * Inspector Page Builder memindahkan item dengan tombol Naik/Turun. Urutan itu hanya
 * berarti bila server menyimpannya persis seperti dikirim (tidak diurut ulang,
 * diacak, atau digeser saat item kosong dibuang).
 *
 * @return array<string, array{0: string, 1: string, 2: list<mixed>, 3?: array<string, mixed>}>
 */
function orderedListCases(): array
{
    $path = fn (string $name): string => "media/2026/12/0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e1{$name}.webp";

    return [
        'Faq' => ['Faq', 'items', [
            ['question' => 'Zeta?', 'answer' => 'Jawaban zeta.'],
            ['question' => 'Alfa?', 'answer' => 'Jawaban alfa.'],
            ['question' => 'Mu?', 'answer' => 'Jawaban mu.'],
        ]],
        'TautanTerkait' => ['TautanTerkait', 'items', [
            ['label' => 'Zeta', 'url' => 'https://zeta.example.go.id', 'description' => null, 'icon' => 'situs'],
            ['label' => 'Alfa', 'url' => 'https://alfa.example.go.id', 'description' => 'Ket', 'icon' => 'data'],
            ['label' => 'Mu', 'url' => 'https://mu.example.go.id', 'description' => null, 'icon' => 'hukum'],
        ]],
        'AksesCepat' => ['AksesCepat', 'items', [
            ['label' => 'Zeta', 'url' => '/layanan', 'icon' => 'layanan'],
            ['label' => 'Alfa', 'url' => '/ppid', 'icon' => 'dokumen'],
            ['label' => 'Mu', 'url' => 'https://mu.example.go.id', 'icon' => 'kontak'],
        ]],
        'AngkaKunci' => ['AngkaKunci', 'items', [
            ['value' => '90%', 'label' => 'Zeta', 'description' => null, 'icon' => 'kepuasan'],
            ['value' => '12', 'label' => 'Alfa', 'description' => 'Ket', 'icon' => 'data'],
            ['value' => '7', 'label' => 'Mu', 'description' => null, 'icon' => 'waktu'],
        ]],
        'GaleriFoto' => ['GaleriFoto', 'items', [
            ['image_path' => $path('1'), 'image_alt' => 'Zeta', 'caption' => null],
            ['image_path' => $path('2'), 'image_alt' => 'Alfa', 'caption' => 'Ket'],
            ['image_path' => $path('3'), 'image_alt' => 'Mu', 'caption' => null],
        ]],
        'HeroSlider' => ['HeroSlider', 'slides', [
            ['heading' => 'Zeta', 'subheading' => null, 'cta_label' => null, 'cta_url' => null, 'image_path' => null, 'image_alt' => null],
            ['heading' => 'Alfa', 'subheading' => 'Sub', 'cta_label' => 'Lihat', 'cta_url' => '/layanan', 'image_path' => null, 'image_alt' => null],
            ['heading' => 'Mu', 'subheading' => null, 'cta_label' => null, 'cta_url' => null, 'image_path' => null, 'image_alt' => null],
        ]],
        // Nama dan jabatan wajib diisi blok ini; bukan bagian dari daftar yang diuji.
        'ProfilPimpinan (misi)' => ['ProfilPimpinan', 'missions', ['Zeta', 'Alfa', 'Mu'], ['name' => 'Drs. Contoh', 'position' => 'Kepala Dinas']],
    ];
}

it('stores list items in exactly the order the editor sent, including after a move', function (string $type, string $key, array $items, array $required = []) {
    $page = Page::factory()->create();
    $editor = userWithRole(RoleName::Editor);
    $defaults = [...app(BlockRegistry::class)->get($type)->defaults(), ...$required];
    $id = (string) Str::uuid();

    $save = function (array $list) use ($page, $editor, $defaults, $type, $key, $id): array {
        $this->actingAs($editor)
            ->put(route('admin.pages.blocks.update', $page), [
                'blocks' => [['id' => $id, 'type' => $type, 'props' => [...$defaults, $key => $list]]],
            ])
            ->assertRedirect(route('admin.pages.builder', $page));

        return $page->fresh()->content_blocks[0]['props'][$key];
    };

    // Urutan sengaja bukan urutan abjad atau urutan bawaan.
    expect($save($items))->toBe($items);

    // Naikkan item terakhir satu langkah, lalu turunkan item pertama satu langkah.
    $moved = [$items[0], $items[2], $items[1]];
    expect($save($moved))->toBe($moved);

    $reversed = array_reverse($items);
    expect($save($reversed))->toBe($reversed);
})->with(orderedListCases());

it('does not let a client-only sort key or position leak into saved list items', function () {
    $page = Page::factory()->create();
    $items = [
        ['label' => 'B', 'url' => 'https://b.example.go.id', 'description' => null, 'icon' => 'situs', 'position' => 0, '_key' => 7],
        ['label' => 'A', 'url' => 'https://a.example.go.id', 'description' => null, 'icon' => 'situs', 'position' => 1, '_key' => 3],
    ];

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), [
            'blocks' => [['id' => (string) Str::uuid(), 'type' => 'TautanTerkait', 'props' => ['title' => null, 'items' => $items]]],
        ])
        ->assertRedirect();

    expect($page->fresh()->content_blocks[0]['props']['items'])->toBe([
        ['label' => 'B', 'url' => 'https://b.example.go.id', 'description' => null, 'icon' => 'situs'],
        ['label' => 'A', 'url' => 'https://a.example.go.id', 'description' => null, 'icon' => 'situs'],
    ]);
});
