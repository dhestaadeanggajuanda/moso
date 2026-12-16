<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleWorkflowMode;
use App\Enums\SiteLogo;
use App\Enums\SurveyProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ArticleWorkflowSettingRequest;
use App\Http\Requests\Admin\SettingsUpdateRequest;
use App\Http\Requests\Admin\SiteThemeSettingRequest;
use App\Http\Requests\Admin\SurveySettingRequest;
use App\Models\Setting;
use App\Support\AuditLog;
use App\Support\Settings;
use App\Support\SiteContext;
use App\Support\SpbeSurveyUrl;
use App\Support\SurveySettings;
use App\Support\ThemeResolver;
use App\Support\WhatsAppNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(Settings $settings, SiteContext $site, ThemeResolver $themes, SurveySettings $survey): Response
    {
        Gate::authorize('viewAny', Setting::class);

        return Inertia::render('admin/settings/Index', [
            'settings' => Setting::query()
                // Logo, alur artikel, dan tema diatur lewat bagiannya sendiri, bukan kolom teks.
                ->whereNotIn('key', [...SiteLogo::settingKeys(), ...SurveyProvider::settingKeys(), ArticleWorkflowMode::SETTING_KEY, ThemeResolver::SETTING_KEY])
                ->orderBy('key')
                ->get()
                ->map(fn (Setting $setting) => [
                    'key' => $setting->key,
                    // Nilai rahasia tidak pernah dikirim ke browser.
                    'value' => $setting->is_encrypted ? null : $settings->get($setting->key),
                    'is_encrypted' => $setting->is_encrypted,
                    'has_value' => $setting->value !== null && $setting->value !== '',
                ]),
            // Nomor lama yang bukan nomor seluler (mis. telepon rumah) tetap tampil sebagai teks,
            // tetapi widget WhatsApp tersembunyi; halaman admin memberi tahu pengelola.
            'whatsapp' => [
                'configured' => filled($settings->get('contact.phone')),
                'valid' => WhatsAppNumber::isValid($settings->get('contact.phone')),
            ],
            'logos' => array_map(fn (SiteLogo $logo) => [
                'slot' => $logo->value,
                'label' => $logo->label(),
                'url' => $site->logoUrl($logo->settingKey()),
            ], SiteLogo::cases()),
            'workflow' => [
                'mode' => ArticleWorkflowMode::current()->value,
                'options' => ArticleWorkflowMode::options(),
            ],
            'theme' => [
                'active' => $themes->resolve(),
                'options' => $themes->options(),
            ],
            'survey' => [
                'provider' => $survey->provider()->value ?? SurveyProvider::NONE,
                'options' => SurveyProvider::options(),
                'spbe_url' => $survey->spbeUrl(),
                'link_url' => $survey->linkUrl(),
                // Host SPBE yang belum diizinkan admin server tidak bisa dimuat peramban.
                'spbe_host' => SpbeSurveyUrl::HOST,
                'spbe_allowed' => $survey->spbeAllowed(),
                'public_url' => route('site.survey.show'),
            ],
        ]);
    }

    public function updateTheme(SiteThemeSettingRequest $request, Settings $settings): RedirectResponse
    {
        $theme = (string) $request->validated('theme');
        $settings->put(ThemeResolver::SETTING_KEY, $theme);

        AuditLog::record('settings.site_theme_changed', [
            'user_id' => $request->user()?->id,
            'theme' => $theme,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Tema situs diubah ke {$theme}."]);

        return to_route('admin.settings.index');
    }

    public function updateSurvey(SurveySettingRequest $request, Settings $settings): RedirectResponse
    {
        $provider = (string) $request->validated('provider');
        $link = trim((string) $request->validated('link_url'));

        $settings->put(SurveyProvider::PROVIDER_KEY, $provider === SurveyProvider::NONE ? null : $provider);
        $settings->put(SurveyProvider::SPBE_URL_KEY, $request->canonicalSpbeUrl());
        $settings->put(SurveyProvider::LINK_URL_KEY, $link === '' ? null : $link);

        // Alamat embed memuat kode survei: yang dicatat hanya penyedia yang dipilih.
        AuditLog::record('settings.survey_changed', [
            'user_id' => $request->user()?->id,
            'provider' => $provider,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan survei disimpan.']);

        return to_route('admin.settings.index');
    }

    public function updateWorkflow(ArticleWorkflowSettingRequest $request, Settings $settings): RedirectResponse
    {
        $mode = ArticleWorkflowMode::from((string) $request->validated('mode'));
        $settings->put(ArticleWorkflowMode::SETTING_KEY, $mode->value);

        AuditLog::record('settings.article_workflow_changed', [
            'user_id' => $request->user()?->id,
            'mode' => $mode->value,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Alur penerbitan diubah ke {$mode->label()}."]);

        return to_route('admin.settings.index');
    }

    public function update(SettingsUpdateRequest $request, Settings $settings): RedirectResponse
    {
        $existing = Setting::query()->pluck('value', 'key');

        foreach ($request->validated('settings') as $item) {
            $encrypted = (bool) ($item['is_encrypted'] ?? false);
            $value = $item['value'] ?? null;

            // Kolom rahasia yang dikosongkan berarti "pertahankan nilai lama".
            if ($encrypted && ($value === null || $value === '') && filled($existing[$item['key']] ?? null)) {
                continue;
            }

            $settings->put($item['key'], $value, $encrypted);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan disimpan.']);

        return to_route('admin.settings.index');
    }
}
