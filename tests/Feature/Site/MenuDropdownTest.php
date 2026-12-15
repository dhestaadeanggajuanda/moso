<?php

use App\Enums\MenuLocation;
use App\Http\Resources\MenuResource;
use App\Models\Menu;
use App\Models\Page;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Dropdown di header hanya muncul bila tema menerima `children` sebagai array.
 * Dulu `children` induk terbungkus {"data": [...]} di props Inertia, sehingga
 * `link.children.length` tidak terbaca dan submenu tidak pernah dirender.
 */
function menuTree(): array
{
    $profil = Menu::factory()->create(['label' => 'Profil', 'url' => null, 'page_id' => null, 'sort_order' => 1]);
    $struktur = Page::factory()->published()->create(['slug' => 'struktur-organisasi']);
    $visi = Page::factory()->published()->create(['slug' => 'visi-dan-misi']);

    Menu::factory()->childOf($profil)->create(['label' => 'Struktur Organisasi', 'url' => null, 'page_id' => $struktur->id, 'sort_order' => 1]);
    Menu::factory()->childOf($profil)->create(['label' => 'Visi dan Misi', 'url' => null, 'page_id' => $visi->id, 'sort_order' => 2]);

    return [$profil];
}

it('sends sub-menus to the theme as plain arrays, not a {data: [...]} wrapper', function () {
    $this->withoutVite();
    menuTree();
    Menu::factory()->create(['label' => 'Berita', 'url' => '/berita', 'sort_order' => 2]);

    $this->get('/berita')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('site.menus.header', 2)
            ->where('site.menus.header.0.label', 'Profil')
            ->where('site.menus.header.0.href', null)
            ->has('site.menus.header.0.children', 2)
            ->where('site.menus.header.0.children.0.label', 'Struktur Organisasi')
            ->where('site.menus.header.0.children.0.href', '/struktur-organisasi')
            ->where('site.menus.header.0.children.1.label', 'Visi dan Misi')
            ->where('site.menus.header.1.children', []));
});

it('keeps nesting arrays at every level', function () {
    $this->withoutVite();
    [$profil] = menuTree();
    $dokumen = Menu::factory()->childOf($profil)->create(['label' => 'Dokumen', 'url' => null, 'page_id' => null, 'sort_order' => 3]);
    Menu::factory()->childOf($dokumen)->create(['label' => 'Renstra', 'url' => '/renstra']);

    $tree = app(Menu::class)::treeFor(MenuLocation::Header, publicOnly: true);
    $resolved = MenuResource::collection($tree)->resolve(Request::create('/'));

    expect($resolved[0]['children'][2]['label'])->toBe('Dokumen')
        ->and($resolved[0]['children'][2]['href'])->toBeNull()
        ->and($resolved[0]['children'][2]['children'])->toBe([[
            'label' => 'Renstra', 'href' => '/renstra', 'open_in_new_tab' => false, 'children' => [],
        ]])
        ->and(json_encode($resolved))->not->toContain('"data"');
});

it('hides a group without destination when none of its sub-menus is visible', function () {
    $this->withoutVite();
    $group = Menu::factory()->create(['label' => 'Profil', 'url' => null, 'page_id' => null]);
    $draft = Page::factory()->create(['slug' => 'draf']);
    Menu::factory()->childOf($group)->create(['label' => 'Halaman draf', 'url' => null, 'page_id' => $draft->id]);
    Menu::factory()->childOf($group)->inactive()->create(['label' => 'Nonaktif', 'url' => '/x']);
    Menu::factory()->create(['label' => 'Kosong', 'url' => null, 'page_id' => null]);

    $this->get('/berita')->assertInertia(fn (Assert $page) => $page->has('site.menus.header', 0));
});

it('shows a group once one of its sub-menus becomes visible, and still lists it in the admin tree', function () {
    $this->withoutVite();
    $group = Menu::factory()->create(['label' => 'Profil', 'url' => null, 'page_id' => null]);
    Menu::factory()->childOf($group)->create(['label' => 'Sejarah', 'url' => '/sejarah']);

    $this->get('/berita')->assertInertia(fn (Assert $page) => $page
        ->has('site.menus.header', 1)
        ->where('site.menus.header.0.children.0.label', 'Sejarah'));

    // Pohon admin menyertakan semuanya, termasuk pengelompok tanpa sub-menu.
    $orphan = Menu::factory()->create(['label' => 'Kosong', 'url' => null, 'page_id' => null]);
    $adminTree = Menu::treeFor(MenuLocation::Header);

    expect($adminTree->pluck('id')->all())->toContain($group->id, $orphan->id);
});

it('hides the children of an inactive group', function () {
    $this->withoutVite();
    $group = Menu::factory()->inactive()->create(['label' => 'Profil', 'url' => null, 'page_id' => null]);
    Menu::factory()->childOf($group)->create(['label' => 'Sejarah', 'url' => '/sejarah']);

    $this->get('/berita')->assertInertia(fn (Assert $page) => $page->has('site.menus.header', 0));
});
