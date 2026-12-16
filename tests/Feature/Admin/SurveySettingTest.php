<?php

use App\Enums\RoleName;
use App\Enums\SurveyProvider;
use App\Models\Setting;
use App\Support\Settings;
use Illuminate\Support\Facades\Log;
use Inertia\Testing\AssertableInertia as Assert;

const KODE_ADMIN = 'KodeSintetisUji_123-abc';

beforeEach(function () {
    $this->withoutVite();
    config([
        'app.url' => 'https://dev-dukcapil.singkawangkota.go.id',
        'security.csp.frame_src' => ['https://surveidigital.spbe.go.id'],
    ]);
});

function superAdmin()
{
    return userWithRole(RoleName::SuperAdmin);
}

function embedAdmin(string $query = '/?jenis_layanan=Layanan Kependudukan'): string
{
    return 'https://surveidigital.spbe.go.id/embed/survey/'.KODE_ADMIN.'/embed/view'.$query;
}

it('shows the current survey setup on the settings page and keeps it out of the free-text list', function () {
    $settings = app(Settings::class);
    $settings->put(SurveyProvider::PROVIDER_KEY, 'link');
    $settings->put(SurveyProvider::LINK_URL_KEY, 'https://forms.contoh.go.id/survei');

    $this->actingAs(superAdmin())
        ->get(route('admin.settings.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/settings/Index')
            ->where('survey.provider', 'link')
            ->where('survey.link_url', 'https://forms.contoh.go.id/survei')
            ->where('survey.spbe_allowed', true)
            ->where('survey.spbe_host', 'surveidigital.spbe.go.id')
            ->where('survey.public_url', route('site.survey.show'))
            ->where('survey.options.0.value', 'none')
            ->where('settings', []));
});

it('reports that SPBE is not allowed yet when the instance has not listed the host', function () {
    config(['security.csp.frame_src' => []]);

    $this->actingAs(superAdmin())
        ->get(route('admin.settings.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('survey.provider', 'none')
            ->where('survey.spbe_allowed', false));
});

it('forbids every role except super admin', function (RoleName $role) {
    $this->actingAs(userWithRole($role))
        ->put(route('admin.settings.survey.update'), ['provider' => 'none'])
        ->assertForbidden();

    expect(Setting::query()->count())->toBe(0);
})->with([RoleName::Approver, RoleName::Editor, RoleName::Kontributor]);

it('saves the SPBE address rebuilt in canonical form, never the raw input', function () {
    $this->actingAs(superAdmin())
        ->put(route('admin.settings.survey.update'), [
            'provider' => 'spbe',
            'spbe_url' => '  '.embedAdmin().'  ',
            'link_url' => '',
        ])
        ->assertRedirect(route('admin.settings.index'));

    $settings = app(Settings::class);

    expect($settings->get(SurveyProvider::PROVIDER_KEY))->toBe('spbe')
        ->and($settings->get(SurveyProvider::SPBE_URL_KEY))->toBe(embedAdmin('/?jenis_layanan=Layanan%20Kependudukan'))
        ->and($settings->get(SurveyProvider::LINK_URL_KEY))->toBeNull();
});

it('keeps the address of the provider that is not selected', function () {
    $this->actingAs(superAdmin())->put(route('admin.settings.survey.update'), [
        'provider' => 'spbe',
        'spbe_url' => embedAdmin('/'),
        'link_url' => 'https://forms.contoh.go.id/survei',
    ])->assertRedirect();

    $this->actingAs(superAdmin())->put(route('admin.settings.survey.update'), [
        'provider' => 'link',
        'spbe_url' => embedAdmin('/'),
        'link_url' => 'https://forms.contoh.go.id/survei',
    ])->assertRedirect();

    $settings = app(Settings::class);

    expect($settings->get(SurveyProvider::PROVIDER_KEY))->toBe('link')
        ->and($settings->get(SurveyProvider::SPBE_URL_KEY))->toBe(embedAdmin('/'));
});

it('turns the survey off and stores no provider', function () {
    app(Settings::class)->put(SurveyProvider::PROVIDER_KEY, 'link');

    $this->actingAs(superAdmin())
        ->put(route('admin.settings.survey.update'), ['provider' => 'none', 'spbe_url' => '', 'link_url' => ''])
        ->assertRedirect();

    expect(app(Settings::class)->get(SurveyProvider::PROVIDER_KEY))->toBeNull()
        ->and(SurveyProvider::current())->toBeNull();
});

it('rejects invalid survey input', function (array $input, array $invalidKeys) {
    $this->actingAs(superAdmin())
        ->put(route('admin.settings.survey.update'), $input)
        ->assertInvalid($invalidKeys);

    expect(Setting::query()->count())->toBe(0);
})->with([
    'penyedia tak dikenal' => [['provider' => 'wordpress'], ['provider']],
    'penyedia kosong' => [['provider' => ''], ['provider']],
    'spbe tanpa alamat' => [['provider' => 'spbe', 'spbe_url' => ''], ['spbe_url']],
    'link tanpa alamat' => [['provider' => 'link', 'link_url' => ''], ['link_url']],
    'spbe host lain' => [['provider' => 'spbe', 'spbe_url' => 'https://contoh.id/embed/survey/'.KODE_ADMIN.'/embed/view/'], ['spbe_url']],
    'spbe http' => [['provider' => 'spbe', 'spbe_url' => 'http://surveidigital.spbe.go.id/embed/survey/'.KODE_ADMIN.'/embed/view/'], ['spbe_url']],
    'alamat spbe rusak walau penyedia lain' => [['provider' => 'none', 'spbe_url' => 'bukan-alamat'], ['spbe_url']],
    'link http' => [['provider' => 'link', 'link_url' => 'http://forms.contoh.go.id/survei'], ['link_url']],
    'link javascript' => [['provider' => 'link', 'link_url' => 'javascript:alert(1)'], ['link_url']],
    'link berspasi' => [['provider' => 'link', 'link_url' => 'https://contoh.id/a b'], ['link_url']],
    'link kredensial' => [['provider' => 'link', 'link_url' => 'https://pengguna@contoh.id/survei'], ['link_url']],
    'link terlalu panjang' => [['provider' => 'link', 'link_url' => 'https://contoh.id/'.str_repeat('a', 500)], ['link_url']],
]);

it('refuses to save SPBE until the server allows the host, and says who must fix it', function () {
    config(['security.csp.frame_src' => []]);

    $this->actingAs(superAdmin())
        ->put(route('admin.settings.survey.update'), ['provider' => 'spbe', 'spbe_url' => embedAdmin('/')])
        ->assertInvalid(['spbe_url' => 'CSP_FRAME_SRC']);

    expect(Setting::query()->count())->toBe(0);
});

it('still saves another provider while the SPBE host is not allowed', function () {
    config(['security.csp.frame_src' => []]);

    $this->actingAs(superAdmin())
        ->put(route('admin.settings.survey.update'), ['provider' => 'link', 'link_url' => 'https://forms.contoh.go.id/survei', 'spbe_url' => embedAdmin('/')])
        ->assertRedirect(route('admin.settings.index'));

    expect(app(Settings::class)->get(SurveyProvider::PROVIDER_KEY))->toBe('link');
});

it('does not log the embed address, only the chosen provider', function () {
    // Pengguna dibuat dulu: pembuatan peran ikut menulis ke log audit.
    $admin = superAdmin();

    Log::shouldReceive('channel')->with('audit')->andReturnSelf();
    Log::shouldReceive('info')->once()->withArgs(function (string $event, array $context) {
        return $event === 'settings.survey_changed'
            && $context['provider'] === 'spbe'
            && ! str_contains(json_encode($context), KODE_ADMIN);
    });

    $this->actingAs($admin)
        ->put(route('admin.settings.survey.update'), ['provider' => 'spbe', 'spbe_url' => embedAdmin('/')])
        ->assertRedirect();
});

it('cannot be changed through the generic settings form', function (string $key) {
    $this->actingAs(superAdmin())
        ->put(route('admin.settings.update'), ['settings' => [['key' => $key, 'value' => 'https://contoh.id']]])
        ->assertInvalid(['settings.0.key']);

    expect(Setting::query()->count())->toBe(0);
})->with(SurveyProvider::settingKeys());
