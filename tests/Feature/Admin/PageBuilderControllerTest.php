<?php

use App\Enums\RoleName;
use App\Models\BlockFile;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Services\PageBuilder\Blocks\HeroBannerBlock;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $props
 * @return array{id: string, type: string, props: array<string, mixed>}
 */
function block(string $type, array $props = []): array
{
    return ['id' => (string) Str::uuid(), 'type' => $type, 'props' => $props];
}

/**
 * @return array<string, mixed>
 */
function newsGridProps(array $overrides = []): array
{
    return [
        'title' => 'Berita Sosial',
        'limit' => 6,
        'columns' => 3,
        'local_category' => null,
        'fetch_media_center' => true,
        'media_center_keyword' => 'sosial',
        'media_center_mode' => 'tag',
        ...$overrides,
    ];
}

it('forbids a kontributor from using the page builder', function () {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Kontributor))
        ->get(route('admin.pages.builder', $page))
        ->assertForbidden();
});

it('shows the builder with the registered block catalog', function () {
    config(['security.csp.frame_src' => ['https://sibale.singkawangkota.go.id']]);

    fakeSatuDataHost();
    fakeJdihHost();
    Http::fake([
        'ckan.test/*' => Http::response(ckanResponse([['name' => 'dinas-kesehatan', 'title' => 'Dinas Kesehatan']])),
        'jdih.test/*' => Http::response([jdihDocument(1, 'Perwal'), jdihDocument(2, 'Perwal dua')]),
    ]);
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->get(route('admin.pages.builder', $page))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('admin/pages/Builder')
            ->has('catalog', 19)
            ->where('catalog.1.type', 'NewsGridHybrid')
            ->where('catalog.1.defaults.fetch_media_center', false)
            ->where('catalog.8.type', 'SatuDataDatasets')
            ->where('catalog.9.type', 'JdihProdukHukum')
            ->where('catalog.10.type', 'DokumenTerbaru')
            ->where('catalog.11.type', 'Pengumuman')
            ->where('catalog.12.type', 'Faq')
            ->where('catalog.13.type', 'GaleriFoto')
            ->where('catalog.14.type', 'ProfilPimpinan')
            ->where('catalog.15.type', 'TautanTerkait')
            ->where('catalog.16.type', 'AngkaKunci')
            ->where('catalog.17.type', 'SematanHalaman')
            ->where('catalog.17.defaults.height', 600)
            ->where('catalog.18.type', 'BerkasTunggal')
            ->where('catalog.18.defaults.kind', 'gambar')
            ->where('embedSites', ['sibale.singkawangkota.go.id'])
            ->where('satudataOrganizations', [['value' => 'dinas-kesehatan', 'label' => 'Dinas Kesehatan']])
            ->where('jdihJenisOptions', [['value' => 'peraturan-walikota', 'label' => 'Peraturan Walikota (2)']]));
});

it('still opens the builder with empty dropdowns when Satu Data and JDIH are down', function () {
    fakeSatuDataHost();
    fakeJdihHost();
    Http::fake(['*' => Http::response([], 503)]);
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->get(route('admin.pages.builder', $page))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->has('catalog', 19)
            ->where('satudataOrganizations', [])
            ->where('jdihJenisOptions', []));
});

it('opens a JDIH block saved with the old "dicabut" status as "tidak-berlaku"', function () {
    fakeJdihHost();
    Http::fake(['jdih.test/*' => Http::response([], 503)]);
    $old = block('JdihProdukHukum', ['title' => null, 'limit' => 3, 'jenis' => 'peraturan-walikota', 'status' => 'dicabut']);
    $page = Page::factory()->create(['content_blocks' => [$old]]);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->get(route('admin.pages.builder', $page))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->where('blocks.0.props.status', 'tidak-berlaku')
            ->where('blocks.0.props.jenis', 'peraturan-walikota'));
});

it('stores SatuDataDatasets and JdihProdukHukum blocks and strips unknown props', function () {
    $page = Page::factory()->create();
    $satuData = block('SatuDataDatasets', [
        'title' => 'Data Terbuka', 'limit' => 4, 'columns' => 2, 'organization' => 'dinas-kesehatan', 'api_url' => 'https://evil.test',
    ]);
    $jdih = block('JdihProdukHukum', [
        'title' => null, 'limit' => 3, 'jenis' => 'peraturan-walikota', 'status' => null, 'site_url' => 'https://evil.test',
    ]);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [$satuData, $jdih]])
        ->assertRedirect(route('admin.pages.builder', $page));

    expect($page->fresh()->content_blocks)->toBe([
        ['id' => $satuData['id'], 'type' => 'SatuDataDatasets', 'props' => [
            'title' => 'Data Terbuka', 'limit' => 4, 'columns' => 2, 'organization' => 'dinas-kesehatan',
        ]],
        ['id' => $jdih['id'], 'type' => 'JdihProdukHukum', 'props' => [
            'title' => null, 'limit' => 3, 'jenis' => 'peraturan-walikota', 'status' => null,
        ]],
    ]);
});

it('stores DokumenTerbaru, Pengumuman, and Faq blocks and strips unknown props', function () {
    $page = Page::factory()->create();
    $dokumen = block('DokumenTerbaru', ['title' => 'Dokumen', 'source' => 'ppid', 'limit' => 3, 'url' => 'https://evil.test']);
    $pengumuman = block('Pengumuman', [
        'title' => 'Libur', 'body' => 'Kantor tutup.', 'level' => 'penting', 'link_label' => 'Selengkapnya',
        'link_url' => '/berita', 'expires_on' => '2026-12-31', 'html' => '<script>x</script>',
    ]);
    $faq = block('Faq', ['title' => null, 'items' => [
        ['question' => 'Jam layanan?', 'answer' => 'Senin sampai Jumat.', 'html' => '<b>x</b>'],
    ]]);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [$dokumen, $pengumuman, $faq]])
        ->assertRedirect(route('admin.pages.builder', $page));

    expect($page->fresh()->content_blocks)->toBe([
        ['id' => $dokumen['id'], 'type' => 'DokumenTerbaru', 'props' => ['title' => 'Dokumen', 'source' => 'ppid', 'limit' => 3]],
        ['id' => $pengumuman['id'], 'type' => 'Pengumuman', 'props' => [
            'title' => 'Libur', 'body' => 'Kantor tutup.', 'level' => 'penting', 'link_label' => 'Selengkapnya',
            'link_url' => '/berita', 'expires_on' => '2026-12-31',
        ]],
        ['id' => $faq['id'], 'type' => 'Faq', 'props' => [
            'title' => null, 'items' => [['question' => 'Jam layanan?', 'answer' => 'Senin sampai Jumat.']],
        ]],
    ]);
});

it('rejects invalid props of the document, announcement, and FAQ blocks', function (string $type, array $props, string $key) {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [block($type, $props)]])
        ->assertInvalid(["blocks.0.props.{$key}"]);

    expect($page->fresh()->content_blocks)->toBe([]);
})->with([
    'sumber dokumen asing' => ['DokumenTerbaru', ['title' => null, 'source' => 'rahasia', 'limit' => 3], 'source'],
    'jumlah dokumen 0' => ['DokumenTerbaru', ['title' => null, 'source' => 'ppid', 'limit' => 0], 'limit'],
    'pengumuman tautan javascript' => ['Pengumuman', ['title' => 'A', 'body' => 'B', 'level' => 'info', 'link_label' => 'Klik', 'link_url' => 'javascript:alert(1)', 'expires_on' => null], 'link_url'],
    'pengumuman tautan tanpa teks' => ['Pengumuman', ['title' => 'A', 'body' => 'B', 'level' => 'info', 'link_label' => null, 'link_url' => '/berita', 'expires_on' => null], 'link_label'],
    'pengumuman tingkat asing' => ['Pengumuman', ['title' => 'A', 'body' => 'B', 'level' => 'darurat', 'link_label' => null, 'link_url' => null, 'expires_on' => null], 'level'],
    'pengumuman tanggal salah' => ['Pengumuman', ['title' => 'A', 'body' => 'B', 'level' => 'info', 'link_label' => null, 'link_url' => null, 'expires_on' => '31/12/2026'], 'expires_on'],
    'pengumuman tanpa isi' => ['Pengumuman', ['title' => 'A', 'body' => '', 'level' => 'info', 'link_label' => null, 'link_url' => null, 'expires_on' => null], 'body'],
    'faq kosong' => ['Faq', ['title' => null, 'items' => []], 'items'],
    'faq jawaban kosong' => ['Faq', ['title' => null, 'items' => [['question' => 'Apa?', 'answer' => '']]], 'items.0.answer'],
    'faq pertanyaan kosong' => ['Faq', ['title' => null, 'items' => [['question' => '', 'answer' => 'Ini.']]], 'items.0.question'],
]);

it('stores GaleriFoto, ProfilPimpinan, TautanTerkait, and AngkaKunci blocks and strips unknown props', function () {
    $page = Page::factory()->create();
    $path = 'media/2026/12/0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e10.webp';
    $galeri = block('GaleriFoto', ['title' => null, 'columns' => 4, 'items' => [
        ['image_path' => $path, 'image_alt' => 'Kantor dinas', 'caption' => 'Gedung baru', 'url' => 'https://evil.test'],
    ]]);
    $profil = block('ProfilPimpinan', [
        'title' => 'Pimpinan', 'name' => 'Drs. Contoh', 'position' => 'Kepala Dinas', 'photo_path' => $path,
        'photo_alt' => null, 'greeting' => "Selamat datang.\n\nTerima kasih.", 'vision' => 'Visi.', 'missions' => ['Misi satu'],
        'html' => '<script>x</script>',
    ]);
    $tautan = block('TautanTerkait', ['title' => null, 'items' => [
        ['label' => 'SP4N-LAPOR!', 'url' => 'https://www.lapor.go.id', 'description' => null, 'icon' => 'pengaduan', 'logo' => 'x.png'],
    ]]);
    $angka = block('AngkaKunci', ['title' => 'Angka', 'note' => 'Data per Desember 2026', 'items' => [
        ['value' => '98%', 'label' => 'Puas', 'description' => null, 'icon' => 'kepuasan', 'html' => '<b>x</b>'],
    ]]);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [$galeri, $profil, $tautan, $angka]])
        ->assertRedirect(route('admin.pages.builder', $page));

    expect($page->fresh()->content_blocks)->toBe([
        ['id' => $galeri['id'], 'type' => 'GaleriFoto', 'props' => [
            'title' => null, 'columns' => 4,
            'items' => [['image_path' => $path, 'image_alt' => 'Kantor dinas', 'caption' => 'Gedung baru']],
        ]],
        ['id' => $profil['id'], 'type' => 'ProfilPimpinan', 'props' => [
            'title' => 'Pimpinan', 'name' => 'Drs. Contoh', 'position' => 'Kepala Dinas', 'photo_path' => $path,
            'photo_alt' => null, 'greeting' => "Selamat datang.\n\nTerima kasih.", 'vision' => 'Visi.', 'missions' => ['Misi satu'],
        ]],
        ['id' => $tautan['id'], 'type' => 'TautanTerkait', 'props' => [
            'title' => null,
            'items' => [['label' => 'SP4N-LAPOR!', 'url' => 'https://www.lapor.go.id', 'description' => null, 'icon' => 'pengaduan']],
        ]],
        ['id' => $angka['id'], 'type' => 'AngkaKunci', 'props' => [
            'title' => 'Angka', 'note' => 'Data per Desember 2026',
            'items' => [['value' => '98%', 'label' => 'Puas', 'description' => null, 'icon' => 'kepuasan']],
        ]],
    ]);
});

it('rejects invalid props of the gallery, profile, link, and key-number blocks', function (string $type, array $props, string $key) {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [block($type, $props)]])
        ->assertInvalid(["blocks.0.props.{$key}"]);

    expect($page->fresh()->content_blocks)->toBe([]);
})->with([
    'galeri tanpa teks alternatif' => ['GaleriFoto', ['title' => null, 'columns' => 3, 'items' => [['image_path' => 'media/2026/12/0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e10.webp', 'image_alt' => '', 'caption' => null]]], 'items.0.image_alt'],
    'galeri path asing' => ['GaleriFoto', ['title' => null, 'columns' => 3, 'items' => [['image_path' => 'https://evil.test/a.webp', 'image_alt' => 'A', 'caption' => null]]], 'items.0.image_path'],
    'galeri kolom salah' => ['GaleriFoto', ['title' => null, 'columns' => 7, 'items' => [['image_path' => 'media/2026/12/0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e10.webp', 'image_alt' => 'A', 'caption' => null]]], 'columns'],
    'profil tanpa nama' => ['ProfilPimpinan', ['title' => null, 'name' => '', 'position' => 'Kepala', 'photo_path' => null, 'photo_alt' => null, 'greeting' => null, 'vision' => null, 'missions' => []], 'name'],
    'profil foto asing' => ['ProfilPimpinan', ['title' => null, 'name' => 'A', 'position' => 'B', 'photo_path' => 'private/x.webp', 'photo_alt' => null, 'greeting' => null, 'vision' => null, 'missions' => []], 'photo_path'],
    'profil misi kosong' => ['ProfilPimpinan', ['title' => null, 'name' => 'A', 'position' => 'B', 'photo_path' => null, 'photo_alt' => null, 'greeting' => null, 'vision' => null, 'missions' => ['']], 'missions.0'],
    'tautan javascript' => ['TautanTerkait', ['title' => null, 'items' => [['label' => 'A', 'url' => 'javascript:alert(1)', 'description' => null, 'icon' => 'situs']]], 'items.0.url'],
    'tautan ikon asing' => ['TautanTerkait', ['title' => null, 'items' => [['label' => 'A', 'url' => '/x', 'description' => null, 'icon' => 'logo']]], 'items.0.icon'],
    'angka tanpa nilai' => ['AngkaKunci', ['title' => null, 'note' => null, 'items' => [['value' => '', 'label' => 'A', 'description' => null, 'icon' => 'data']]], 'items.0.value'],
    'angka tanpa label' => ['AngkaKunci', ['title' => null, 'note' => null, 'items' => [['value' => '1', 'label' => '', 'description' => null, 'icon' => 'data']]], 'items.0.label'],
]);

it('rejects Satu Data organizations and JDIH filters that are not plain slugs', function (string $type, string $prop, string $value) {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [block($type, [$prop => $value])]])
        ->assertInvalid(["blocks.0.props.{$prop}"]);

    expect($page->fresh()->content_blocks)->toBe([]);
})->with([
    'organisasi path' => ['SatuDataDatasets', 'organization', '../admin'],
    'organisasi url' => ['SatuDataDatasets', 'organization', 'https://evil.test'],
    'organisasi huruf besar' => ['SatuDataDatasets', 'organization', 'DINAS'],
    'jenis url' => ['JdihProdukHukum', 'jenis', 'https://evil.test'],
    'jenis huruf besar' => ['JdihProdukHukum', 'jenis', 'PERDA'],
    'status asing' => ['JdihProdukHukum', 'status', 'rahasia'],
]);

it('stores a NewsGridHybrid block with the media center flags and strips unknown props', function () {
    $page = Page::factory()->create();
    Category::factory()->create(['name' => 'Sosial']);
    $grid = block('NewsGridHybrid', newsGridProps(['local_category' => 'sosial', 'api_url' => 'https://evil.test']));

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [$grid]])
        ->assertRedirect(route('admin.pages.builder', $page));

    expect($page->fresh()->content_blocks)->toBe([[
        'id' => $grid['id'],
        'type' => 'NewsGridHybrid',
        'props' => newsGridProps(['local_category' => 'sosial']),
    ]]);
});

it('rejects unregistered block types', function () {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [block('IframeEmbed', ['src' => 'https://evil.test'])]])
        ->assertInvalid(['blocks.0.type' => 'Tipe blok tidak dikenal.']);

    expect($page->fresh()->content_blocks)->toBe([]);
});

it('rejects media center keywords that are not plain slugs', function (string $keyword) {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), [
            'blocks' => [block('NewsGridHybrid', newsGridProps(['media_center_keyword' => $keyword]))],
        ])
        ->assertInvalid(['blocks.0.props.media_center_keyword' => 'Kata kunci hanya boleh huruf kecil']);
})->with(['../wp-admin', 'sosial?per_page=100', 'https://evil.test', 'SOSIAL']);

it('requires a keyword when the media center is enabled', function () {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), [
            'blocks' => [block('NewsGridHybrid', newsGridProps(['media_center_keyword' => null]))],
        ])
        ->assertInvalid(['blocks.0.props.media_center_keyword' => 'Isi kata kunci Media Center']);
});

it('rejects unsafe call to action links', function () {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), [
            'blocks' => [block('HeroBanner', [
                'heading' => 'Halo', 'subheading' => null, 'variant' => 'primary',
                'cta_label' => 'Klik', 'cta_url' => 'javascript:alert(1)',
            ])],
        ])
        ->assertInvalid(['blocks.0.props.cta_url' => 'URL harus diawali "/"']);
});

it('sanitizes rich text before saving', function () {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), [
            'blocks' => [block('RichText', ['html' => '<p onclick="x()">Halo</p><script>alert(1)</script>'])],
        ])
        ->assertRedirect();

    expect($page->fresh()->content_blocks[0]['props']['html'])->toBe('<p>Halo</p>');
});

it('rejects duplicate block ids and too many blocks', function () {
    $page = Page::factory()->create();
    $text = block('RichText', ['html' => 'x']);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [$text, $text]])
        ->assertInvalid(['blocks.0.id']);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), [
            'blocks' => array_map(fn () => block('RichText', ['html' => 'x']), range(1, 51)),
        ])
        ->assertInvalid(['blocks' => 'maksimal 50 blok']);
});

it('uploads a banner photo as a re-encoded webp on the public disk', function () {
    Storage::fake('s3');
    $page = Page::factory()->create();

    $response = $this->actingAs(userWithRole(RoleName::Editor))
        ->post(route('admin.pages.builder.images', $page), [
            'image' => UploadedFile::fake()->image('kegiatan.jpg', 1200, 800),
        ])
        ->assertCreated();

    $path = $response->json('path');
    expect($path)->toMatch(HeroBannerBlock::IMAGE_PATH_PATTERN);
    Storage::disk('s3')->assertExists($path);
});

it('forbids a kontributor from uploading builder photos', function () {
    Storage::fake('s3');
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Kontributor))
        ->post(route('admin.pages.builder.images', $page), [
            'image' => UploadedFile::fake()->image('kegiatan.jpg', 1200, 800),
        ])
        ->assertForbidden();

    expect(Storage::disk('s3')->allFiles())->toBe([]);
});

it('rejects builder uploads that are not photos', function () {
    Storage::fake('s3');
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->postJson(route('admin.pages.builder.images', $page), [
            'image' => UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['image']);

    expect(Storage::disk('s3')->allFiles())->toBe([]);
});

it('rejects a banner photo path that the uploader did not produce', function () {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [
            block('HeroBanner', ['heading' => 'Halo', 'variant' => 'primary', 'show_search' => true, 'image_path' => 'private/sakip/laporan.pdf']),
        ]])
        ->assertInvalid(['blocks.0.props.image_path' => 'Foto banner tidak valid. Unggah ulang fotonya.']);
});

it('stores quick access links with only their label, url, and icon', function () {
    $page = Page::factory()->create();
    $links = block('AksesCepat', ['title' => null, 'items' => [
        ['label' => 'PPID', 'url' => '/ppid', 'icon' => 'dokumen', 'onclick' => 'alert(1)'],
        ['label' => 'Pengaduan', 'url' => 'https://www.lapor.go.id', 'icon' => 'pengaduan'],
    ]]);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [$links]])
        ->assertRedirect(route('admin.pages.builder', $page));

    expect($page->fresh()->content_blocks[0]['props']['items'])->toBe([
        ['label' => 'PPID', 'url' => '/ppid', 'icon' => 'dokumen'],
        ['label' => 'Pengaduan', 'url' => 'https://www.lapor.go.id', 'icon' => 'pengaduan'],
    ]);
});

it('rejects quick access links with unsafe urls or unknown icons', function () {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [
            block('AksesCepat', ['title' => null, 'items' => [
                ['label' => 'Klik', 'url' => 'javascript:alert(1)', 'icon' => 'roket'],
            ]]),
        ]])
        ->assertInvalid([
            'blocks.0.props.items.0.url' => 'URL harus diawali',
            'blocks.0.props.items.0.icon',
        ]);

    expect($page->fresh()->content_blocks)->toBe([]);
});

it('rejects unsafe slide links, too many slides, and an out-of-range interval', function () {
    $page = Page::factory()->create();
    $slide = fn (array $overrides = []) => ['heading' => 'Slide', 'subheading' => null, 'cta_label' => null, 'cta_url' => null, 'image_path' => null, 'image_alt' => null, ...$overrides];

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [
            block('HeroSlider', [
                'slides' => [$slide(['cta_label' => 'Klik', 'cta_url' => 'javascript:alert(1)'])],
                'autoplay' => true,
                'interval' => 2,
                'show_search' => false,
            ]),
            block('HeroSlider', [
                'slides' => array_fill(0, 6, $slide()),
                'autoplay' => false,
                'interval' => 7,
                'show_search' => false,
            ]),
        ]])
        ->assertInvalid([
            'blocks.0.props.slides.0.cta_url' => 'URL harus diawali',
            'blocks.0.props.interval',
            'blocks.1.props.slides' => 'Maksimal 5 slide.',
        ]);

    expect($page->fresh()->content_blocks)->toBe([]);
});

it('saves a banner and slides that use images picked from the media library, and protects those images from deletion', function () {
    Storage::fake('s3');
    $page = Page::factory()->create();
    $editor = userWithRole(RoleName::Editor);
    $fromArticle = Media::factory()->create(['path' => 'articles/2026/12/0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e10.webp']);
    $fromAgenda = Media::factory()->create(['folder' => 'agendas', 'path' => 'agendas/2026/12/1c8a3d5f-4d2e-4a8b-8b62-3a7d4c9e8f21.webp']);
    Storage::disk('s3')->put($fromArticle->path, 'a');
    Storage::disk('s3')->put($fromAgenda->path, 'b');
    $slide = ['heading' => 'Slide', 'subheading' => null, 'cta_label' => null, 'cta_url' => null, 'image_path' => $fromAgenda->path, 'image_alt' => 'Apel pagi'];

    $this->actingAs($editor)
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [
            block('HeroBanner', ['heading' => 'Halo', 'variant' => 'primary', 'show_search' => true, 'image_path' => $fromArticle->path, 'image_alt' => 'Warga']),
            block('HeroSlider', ['slides' => [$slide], 'autoplay' => false, 'interval' => 7, 'show_search' => false]),
        ]])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $paths = collect($page->fresh()->content_blocks)->flatMap(fn (array $b) => [$b['props']['image_path'] ?? null, $b['props']['slides'][0]['image_path'] ?? null])->filter()->values()->all();

    expect($paths)->toEqualCanonicalizing([$fromArticle->path, $fromAgenda->path]);

    foreach ([$fromArticle, $fromAgenda] as $media) {
        $this->actingAs($editor)->delete(route('admin.media.destroy', $media))->assertSessionHasErrors('media');
        Storage::disk('s3')->assertExists($media->path);
    }
});

it('stores a SematanHalaman block only for a site registered in CSP_FRAME_SRC', function () {
    config(['security.csp.frame_src' => ['https://sibale.singkawangkota.go.id']]);
    $page = Page::factory()->create();
    $sematan = block('SematanHalaman', [
        'title' => 'Grafik SiBale', 'show_title' => true, 'url' => 'https://sibale.singkawangkota.go.id/grafik',
        'height' => 720, 'sandbox' => 'allow-top-navigation',
    ]);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [$sematan]])
        ->assertRedirect(route('admin.pages.builder', $page));

    expect($page->fresh()->content_blocks)->toBe([
        ['id' => $sematan['id'], 'type' => 'SematanHalaman', 'props' => [
            'title' => 'Grafik SiBale', 'show_title' => true, 'url' => 'https://sibale.singkawangkota.go.id/grafik', 'height' => 720,
        ]],
    ]);
});

it('rejects a SematanHalaman block that points at an unregistered or unsafe address', function (string $url, string $key) {
    config(['security.csp.frame_src' => ['https://sibale.singkawangkota.go.id']]);
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [block('SematanHalaman', [
            'title' => 'Grafik', 'show_title' => true, 'url' => $url, 'height' => 600,
        ])]])
        ->assertInvalid(["blocks.0.props.{$key}"]);

    expect($page->fresh()->content_blocks)->toBe([]);
})->with([
    'situs belum terdaftar' => ['https://evil.example/grafik', 'url'],
    'http' => ['http://sibale.singkawangkota.go.id/grafik', 'url'],
    'javascript' => ['javascript:alert(1)', 'url'],
    'kredensial menyamar' => ['https://sibale.singkawangkota.go.id@evil.example/', 'url'],
]);

it('lets an editor add an empty SematanHalaman block without blocking the page save', function () {
    $page = Page::factory()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [block('SematanHalaman', [
            'title' => '', 'show_title' => true, 'url' => '', 'height' => 600,
        ])]])
        ->assertRedirect(route('admin.pages.builder', $page));
});

it('stores a BerkasTunggal image block and a pdf block, dropping the fields of the other kind', function () {
    $page = Page::factory()->create();
    $path = 'media/2026/12/0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e10.webp';
    $file = BlockFile::factory()->create();
    $gambar = block('BerkasTunggal', [
        'kind' => 'gambar', 'title' => 'Bagan', 'description' => 'Per Desember 2026', 'image_path' => $path,
        'image_alt' => 'Bagan struktur organisasi', 'file_id' => $file->uuid, 'html' => '<script>x</script>',
    ]);
    $pdf = block('BerkasTunggal', [
        'kind' => 'pdf', 'title' => 'Brosur', 'description' => null, 'image_path' => $path, 'image_alt' => 'sisa', 'file_id' => $file->uuid,
    ]);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [$gambar, $pdf]])
        ->assertRedirect(route('admin.pages.builder', $page));

    expect($page->fresh()->content_blocks)->toBe([
        ['id' => $gambar['id'], 'type' => 'BerkasTunggal', 'props' => [
            'kind' => 'gambar', 'title' => 'Bagan', 'description' => 'Per Desember 2026', 'image_path' => $path,
            'image_alt' => 'Bagan struktur organisasi', 'file_id' => null,
        ]],
        ['id' => $pdf['id'], 'type' => 'BerkasTunggal', 'props' => [
            'kind' => 'pdf', 'title' => 'Brosur', 'description' => null, 'image_path' => null, 'image_alt' => null, 'file_id' => $file->uuid,
        ]],
    ]);
});

it('rejects invalid BerkasTunggal props', function (array $props, string $key) {
    $page = Page::factory()->create();
    $base = ['kind' => 'gambar', 'title' => null, 'description' => null, 'image_path' => null, 'image_alt' => null, 'file_id' => null];

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.pages.blocks.update', $page), ['blocks' => [block('BerkasTunggal', [...$base, ...$props])]])
        ->assertInvalid(["blocks.0.props.{$key}"]);

    expect($page->fresh()->content_blocks)->toBe([]);
})->with([
    'gambar tanpa teks alternatif' => [['image_path' => 'media/2026/12/0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e10.webp'], 'image_alt'],
    'path gambar asing' => [['image_path' => 'https://evil.test/a.webp', 'image_alt' => 'A'], 'image_path'],
    'pdf yang tidak ada' => [['kind' => 'pdf', 'file_id' => '0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e10'], 'file_id'],
    'pdf berupa path penyimpanan' => [['kind' => 'pdf', 'file_id' => 'berkas-halaman/2026/12/x.pdf'], 'file_id'],
    'jenis asing' => [['kind' => 'video'], 'kind'],
]);
