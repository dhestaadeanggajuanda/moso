<?php

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Page;
use App\Models\User;
use App\Support\Settings;
use App\Support\SiteErrorPage;
use App\Support\ThemeResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function () {
    $this->withoutVite();
    config([
        'themes.enabled' => ['TemaModern', 'TemaLangit'],
        'themes.default' => 'TemaModern',
        'app.debug' => false,
    ]);
});

it('renders a missing public address with the themed 404 page', function (string $path) {
    $this->get($path)
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('site/Error')
            ->where('status', 404)
            ->where('title', 'Halaman tidak ditemukan')
            ->where('theme', 'TemaModern')
            ->where('site.links.home', route('home')));
})->with([
    'unknown page slug' => '/halaman-yang-tidak-ada',
    'unknown article' => '/berita/tidak-ada',
    'unknown service' => '/layanan/tidak-ada',
    'unknown multi-segment path' => '/agenda/tidak/ada',
]);

it('follows the active theme setting on the error page', function () {
    app(Settings::class)->put(ThemeResolver::SETTING_KEY, 'TemaLangit');

    $this->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->where('theme', 'TemaLangit'));
});

it('themes the 404 of pages and articles that are not public', function () {
    $draftPage = Page::factory()->create(['slug' => 'masih-draf']);
    $draftArticle = Article::factory()->status(ArticleStatus::Draft)->create();

    $this->get('/'.$draftPage->slug)
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('site/Error'));
    $this->get(route('site.articles.show', $draftArticle))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('site/Error'));
});

it('answers client-side visits with an inertia 404 so the theme stays in place', function () {
    $this->get('/berita/tidak-ada', ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'])
        ->assertNotFound()
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'site/Error')
        ->assertJsonPath('props.status', 404);
});

it('keeps the default response for json requests', function () {
    $this->getJson('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertJsonMissingPath('component');
});

it('leaves admin and account addresses on the default 404', function (string $path) {
    $this->actingAs(User::factory()->create())
        ->get($path)
        ->assertNotFound()
        ->assertDontSee('Halaman tidak ditemukan');
})->with(['/admin/tidak-ada', '/settings/tidak-ada', '/user/tidak-ada']);

it('does not theme errors outside the public site', function (string $path) {
    expect(app(SiteErrorPage::class)->respond(Request::create($path, 'GET'), new Response('', 404)))->toBeNull();
})->with(['/admin/articles', '/settings/profile', '/dashboard', '/login', '/auth/sso/redirect', '/api/v1/x']);

it('themes the other public error statuses and keeps Retry-After', function (int $status, string $title) {
    $original = new Response('', $status, $status === 429 ? ['Retry-After' => '30'] : []);

    $themed = app(SiteErrorPage::class)->respond(Request::create('/berita', 'GET'), $original);

    expect($themed)->not->toBeNull()
        ->and($themed->getStatusCode())->toBe($status)
        ->and($themed->getContent())->toContain($title)
        ->and($themed->headers->get('Retry-After'))->toBe($status === 429 ? '30' : null);
})->with([
    [403, 'Akses ditolak'],
    [404, 'Halaman tidak ditemukan'],
    [429, 'Terlalu banyak permintaan'],
    [500, 'Terjadi gangguan di server'],
    [503, 'Situs sedang dalam pemeliharaan'],
]);

it('themes an unexpected server error on a public route', function () {
    Route::middleware('web')->get('/uji/rusak/x', fn () => throw new RuntimeException('boom'));

    $this->get('/uji/rusak/x')
        ->assertStatus(500)
        ->assertInertia(fn (Assert $page) => $page
            ->component('site/Error')
            ->where('status', 500)
            ->where('title', 'Terjadi gangguan di server'));
});

it('ignores statuses without a themed page and non-GET requests', function () {
    $themes = app(SiteErrorPage::class);

    expect($themes->respond(Request::create('/berita', 'GET'), new Response('', 418)))->toBeNull()
        ->and($themes->respond(Request::create('/berita', 'POST'), new Response('', 404)))->toBeNull();
});

it('leaves server errors to the debug page while debug is on', function () {
    config(['app.debug' => true]);

    $themes = app(SiteErrorPage::class);

    expect($themes->respond(Request::create('/berita', 'GET'), new Response('', 500)))->toBeNull()
        ->and($themes->respond(Request::create('/berita', 'GET'), new Response('', 404)))->not->toBeNull();
});

it('falls back to the default response when the theme cannot be rendered', function () {
    $this->mock(ThemeResolver::class)->shouldReceive('resolve')->andThrow(new RuntimeException('database down'));

    expect(app(SiteErrorPage::class)->respond(Request::create('/berita', 'GET'), new Response('', 500)))->toBeNull();
});
