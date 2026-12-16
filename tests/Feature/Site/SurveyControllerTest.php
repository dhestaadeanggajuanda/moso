<?php

use App\Enums\SurveyProvider;
use App\Models\Page;
use App\Support\ReservedSlugs;
use App\Support\Settings;
use Inertia\Testing\AssertableInertia as Assert;

const KODE_SURVEI = 'KodeSintetisUji_123-abc';

beforeEach(function () {
    $this->withoutVite();
    config([
        'app.url' => 'https://dev-dukcapil.singkawangkota.go.id',
        'security.csp.frame_src' => ['https://surveidigital.spbe.go.id'],
    ]);
});

function setSurvey(?string $provider, ?string $spbe = null, ?string $link = null): void
{
    $settings = app(Settings::class);
    $settings->put(SurveyProvider::PROVIDER_KEY, $provider);
    $settings->put(SurveyProvider::SPBE_URL_KEY, $spbe);
    $settings->put(SurveyProvider::LINK_URL_KEY, $link);
}

function spbeEmbed(string $query = '/?jenis_layanan=Layanan%20Kependudukan'): string
{
    return 'https://surveidigital.spbe.go.id/embed/survey/'.KODE_SURVEI.'/embed/view'.$query;
}

it('opens the SPBE form in a dialog when the provider is SPBE and the host is allowed', function () {
    setSurvey('spbe', spbeEmbed());

    $this->get(route('site.survey.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('site/Survey')
            ->where('survey.mode', 'embed')
            ->where('survey.embed_url', spbeEmbed())
            ->where('survey.link_url', null)
            ->where('survey.host', 'surveidigital.spbe.go.id')
            ->where('site.links.survey', route('site.survey.show')));
});

it('adds the SPBE host to frame-src only when the instance allows it', function () {
    setSurvey('spbe', spbeEmbed());

    $this->get(route('site.survey.show'))
        ->assertHeader('Content-Security-Policy');

    expect($this->get(route('site.survey.show'))->headers->get('Content-Security-Policy'))
        ->toContain('frame-src')
        ->toContain('https://surveidigital.spbe.go.id');

    config(['security.csp.frame_src' => []]);

    expect($this->get(route('site.survey.show'))->headers->get('Content-Security-Policy'))
        ->not->toContain('surveidigital.spbe.go.id');
});

it('falls back to the closed state if the SPBE host stops being allowed after saving', function () {
    setSurvey('spbe', spbeEmbed());
    config(['security.csp.frame_src' => []]);

    $this->get(route('site.survey.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('survey.mode', 'closed')
            ->where('survey.embed_url', null))
        ->assertDontSee(KODE_SURVEI);
});

it('shows an outbound link for another survey provider', function () {
    setSurvey('link', null, 'https://forms.contoh.go.id/survei-layanan?x=1');

    $this->get(route('site.survey.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('survey.mode', 'link')
            ->where('survey.link_url', 'https://forms.contoh.go.id/survei-layanan?x=1')
            ->where('survey.embed_url', null)
            ->where('survey.host', 'forms.contoh.go.id'));
});

it('does not leak the address of the provider that is not selected', function () {
    setSurvey('link', spbeEmbed(), 'https://forms.contoh.go.id/survei');

    $this->get(route('site.survey.show'))
        ->assertInertia(fn (Assert $page) => $page->where('survey.mode', 'link')->where('survey.embed_url', null))
        ->assertDontSee(KODE_SURVEI);
});

it('stays open with a closed message when nothing is configured', function () {
    $this->get(route('site.survey.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('survey.mode', 'closed')
            ->where('survey.embed_url', null)
            ->where('survey.link_url', null)
            ->where('survey.host', null));
});

it('never exposes a stored value that fails validation', function (string $provider, string $stored) {
    setSurvey($provider, $provider === 'spbe' ? $stored : null, $provider === 'link' ? $stored : null);

    $this->get(route('site.survey.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('survey.mode', 'closed'));
})->with([
    'spbe host lain' => ['spbe', 'https://survei.contoh.id/embed/survey/'.KODE_SURVEI.'/embed/view/'],
    'spbe http' => ['spbe', 'http://surveidigital.spbe.go.id/embed/survey/'.KODE_SURVEI.'/embed/view/'],
    'spbe javascript' => ['spbe', 'javascript:alert(1)'],
    'link http' => ['link', 'http://forms.contoh.go.id/survei'],
    'link javascript' => ['link', 'javascript:alert(1)'],
    'link data' => ['link', 'data:text/html,<script>alert(1)</script>'],
    'link protocol-relative' => ['link', '//contoh.id/survei'],
    'link internal path' => ['link', '/dashboard'],
    'link kredensial' => ['link', 'https://pengguna@contoh.id/survei'],
    'link berspasi' => ['link', 'https://contoh.id/survei kepuasan'],
]);

it('does not embed the same origin as the application', function () {
    config(['security.csp.frame_src' => ['https://dev-dukcapil.singkawangkota.go.id']]);
    setSurvey('link', null, 'https://dev-dukcapil.singkawangkota.go.id/survei-lain');

    // Tautan keluar ke situs sendiri sah (tab baru), tetapi tidak pernah dibingkai.
    $this->get(route('site.survey.show'))
        ->assertInertia(fn (Assert $page) => $page->where('survey.mode', 'link')->where('survey.embed_url', null));
});

it('reserves the slug so a builder page cannot shadow the survey route', function () {
    expect(ReservedSlugs::LIST)->toContain('survei')
        ->and(ReservedSlugs::routePattern())->toContain('survei');

    setSurvey(null);
    Page::factory()->published()->create(['slug' => 'survei-warga', 'title' => 'Survei Warga']);

    $this->get('/survei')->assertInertia(fn (Assert $page) => $page->component('site/Survey'));
    $this->get('/survei-warga')->assertOk();
});
