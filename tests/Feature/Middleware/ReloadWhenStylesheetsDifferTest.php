<?php

use App\Enums\RoleName;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ReloadWhenStylesheetsDiffer;
use App\Models\Page;
use App\Support\Settings;
use App\Support\ThemeResolver;

/**
 * Versi aset yang sama dengan yang dihitung server; versi lain dijawab 409 oleh Inertia sendiri,
 * sehingga tes pemuatan ulang di bawah tidak bisa dibedakan dari ketidakcocokan versi.
 */
function inertiaVersion(): string
{
    return (string) app(HandleInertiaRequests::class)->version(request());
}

/**
 * Header yang dikirim klien Inertia untuk kunjungan di dalam aplikasi satu halaman.
 */
function inertiaVisit(string $styles): array
{
    return [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => inertiaVersion(),
        ReloadWhenStylesheetsDiffer::HEADER => $styles,
    ];
}

beforeEach(function () {
    config(['themes.enabled' => ['TemaModern', 'TemaSingkawang'], 'themes.default' => 'TemaModern']);
});

it('computes one group for the admin panel and one per theme for the public site', function () {
    expect(ReloadWhenStylesheetsDiffer::group('admin/articles/Index', null))->toBe('app')
        ->and(ReloadWhenStylesheetsDiffer::group('auth/Login', 'TemaModern'))->toBe('app')
        ->and(ReloadWhenStylesheetsDiffer::group('site/Home', 'TemaSingkawang'))->toBe('site:TemaSingkawang');
});

it('forces a full page load when an admin page leads to the public site', function () {
    $page = Page::factory()->published()->create();

    $this->actingAs(userWithRole(RoleName::Editor))
        ->get(route('site.pages.show', $page), inertiaVisit('app'))
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', route('site.pages.show', $page));
});

it('forces a full page load when a public page leads to the login page', function () {
    $this->get(route('login'), inertiaVisit('site:TemaModern'))
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', route('login'));
});

it('forces a full page load between two public pages that use different themes', function () {
    $modern = Page::factory()->published()->create(['theme' => 'TemaModern']);
    $singkawang = Page::factory()->published()->create(['theme' => 'TemaSingkawang']);

    $this->get(route('site.pages.show', $singkawang), inertiaVisit('site:TemaModern'))
        ->assertStatus(409);

    $this->get(route('site.pages.show', $modern), inertiaVisit('site:TemaModern'))
        ->assertOk()
        ->assertHeader('X-Inertia');
});

it('keeps single-page navigation inside the same group', function () {
    $this->actingAs(userWithRole(RoleName::Editor))
        ->get(route('admin.articles.index'), inertiaVisit('app'))
        ->assertOk()
        ->assertHeader('X-Inertia');
});

it('leaves requests alone when the client does not announce its stylesheets', function () {
    $page = Page::factory()->published()->create();

    $this->get(route('site.pages.show', $page), [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => inertiaVersion(),
    ])->assertOk();
});

it('does not interfere with normal page loads', function () {
    $page = Page::factory()->published()->create();

    $this->get(route('site.pages.show', $page), [ReloadWhenStylesheetsDiffer::HEADER => 'app'])
        ->assertOk();
});

it('uses the theme chosen in settings when comparing', function () {
    app(Settings::class)->put(ThemeResolver::SETTING_KEY, 'TemaSingkawang');
    $page = Page::factory()->published()->create(['theme' => null]);

    $this->get(route('site.pages.show', $page), inertiaVisit('site:TemaModern'))->assertStatus(409);
    $this->get(route('site.pages.show', $page), inertiaVisit('site:TemaSingkawang'))->assertOk();
});
