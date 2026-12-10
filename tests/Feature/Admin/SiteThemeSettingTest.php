<?php

use App\Enums\RoleName;
use App\Models\Page;
use App\Support\Settings;
use App\Support\ThemeResolver;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Tema situs: dipilih Super Admin di Pengaturan, bukan lewat kolom teks bebas.
 */
beforeEach(function () {
    config([
        'themes.enabled' => ['TemaModern', 'TemaSingkawang'],
        'themes.default' => 'TemaModern',
    ]);
});

it('lets a super admin switch the site theme', function () {
    $this->actingAs(userWithRole(RoleName::SuperAdmin))
        ->put(route('admin.settings.theme.update'), ['theme' => 'TemaSingkawang'])
        ->assertRedirect(route('admin.settings.index'));

    expect(app(Settings::class)->get(ThemeResolver::SETTING_KEY))->toBe('TemaSingkawang')
        ->and(app(ThemeResolver::class)->resolve())->toBe('TemaSingkawang');
});

it('serves public pages in the chosen theme', function () {
    app(Settings::class)->put(ThemeResolver::SETTING_KEY, 'TemaSingkawang');
    $page = Page::factory()->published()->create(['theme' => null]);

    $this->get(route('site.pages.show', $page))
        ->assertInertia(fn (Assert $inertia) => $inertia->where('theme', 'TemaSingkawang'));
});

it('refuses themes that are not compiled and everyone but a super admin', function () {
    $this->actingAs(userWithRole(RoleName::SuperAdmin))
        ->put(route('admin.settings.theme.update'), ['theme' => 'TemaTidakAda'])
        ->assertInvalid(['theme']);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->put(route('admin.settings.theme.update'), ['theme' => 'TemaSingkawang'])
        ->assertForbidden();

    expect(app(Settings::class)->get(ThemeResolver::SETTING_KEY))->toBeNull();
});

it('cannot be changed through the free text settings form', function () {
    $this->actingAs(userWithRole(RoleName::SuperAdmin))
        ->put(route('admin.settings.update'), [
            'settings' => [['key' => ThemeResolver::SETTING_KEY, 'value' => 'TemaSingkawang']],
        ])
        ->assertInvalid(['settings.0.key']);

    expect(app(Settings::class)->get(ThemeResolver::SETTING_KEY))->toBeNull();
});

it('offers the compiled themes on the settings page without listing the key as text', function () {
    app(Settings::class)->put(ThemeResolver::SETTING_KEY, 'TemaSingkawang');

    $this->actingAs(userWithRole(RoleName::SuperAdmin))
        ->get(route('admin.settings.index'))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->where('theme.active', 'TemaSingkawang')
            ->has('theme.options', 2)
            ->where('theme.options.0.value', 'TemaModern')
            ->where('theme.options.1.label', 'Singkawang')
            ->where('settings', fn ($settings) => collect($settings)->doesntContain('key', ThemeResolver::SETTING_KEY)));
});

it('falls back to the default theme when the stored theme is no longer compiled', function () {
    app(Settings::class)->put(ThemeResolver::SETTING_KEY, 'TemaSingkawang');
    config(['themes.enabled' => ['TemaModern']]);

    expect(app(ThemeResolver::class)->resolve())->toBe('TemaModern');
});
