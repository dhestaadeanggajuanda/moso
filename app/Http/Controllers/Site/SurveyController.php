<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\SurveyResult;
use App\Support\SiteContext;
use App\Support\SurveySettings;
use App\Support\ThemeResolver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman Survei Kepuasan Masyarakat (/survei). Sumbernya diatur Super Admin di
 * Pengaturan: formulir SPBE dalam jendela, atau tautan ke survei lain. Bila belum
 * diatur, halaman tetap terbuka dengan keterangan bahwa survei belum dibuka, supaya
 * tautan di menu tidak berujung 404.
 */
class SurveyController extends Controller
{
    public function __construct(
        private ThemeResolver $themes,
        private SiteContext $site,
        private SurveySettings $survey,
    ) {}

    public function show(Request $request): Response
    {
        $theme = $this->themes->resolve();

        return Inertia::render('site/Survey', [
            'survey' => [
                ...$this->survey->forPublic(),
                // Tautan ke hasil survei hanya bila sudah ada yang terbit.
                'results_url' => SurveyResult::query()->published()->exists() ? route('site.survey.results') : null,
            ],
            'theme' => $theme,
            'site' => $this->site->toArray($request),
        ])->withViewData(['theme' => $theme]);
    }
}
