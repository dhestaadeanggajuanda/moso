<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\SurveyResult;
use App\Support\SiteContext;
use App\Support\ThemeResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Hasil Survei Kepuasan Masyarakat di situs publik (/survei/hasil), dikelompokkan per tahun.
 * Hanya hasil terbit yang tampil; laporan PDF-nya diunduh lewat route `documents.survey-results.download`.
 *
 * Tanpa paginasi: satu tahun hanya memuat beberapa laporan (tahunan, semester, atau triwulan).
 */
class SurveyResultController extends Controller
{
    public function __construct(
        private ThemeResolver $themes,
        private SiteContext $site,
    ) {}

    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $year = isset($validated['tahun']) ? (int) $validated['tahun'] : null;

        $results = SurveyResult::query()
            ->published()
            ->when($year, fn (Builder $query, int $year) => $query->where('year', $year))
            ->orderByDesc('year')
            ->get();

        $groups = $results
            ->groupBy('year')
            ->map(fn (Collection $items, int $groupYear) => [
                'year' => $groupYear,
                // Dalam satu tahun: tahunan, semester, lalu triwulan; yang sama periodenya, terbaru dulu.
                'results' => $items
                    ->sortBy([
                        fn (SurveyResult $a, SurveyResult $b) => $a->period->order() <=> $b->period->order(),
                        fn (SurveyResult $a, SurveyResult $b) => $b->published_on <=> $a->published_on,
                        fn (SurveyResult $a, SurveyResult $b) => $b->id <=> $a->id,
                    ])
                    ->map(fn (SurveyResult $result) => $result->toPublicSummary())
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

        $theme = $this->themes->resolve();

        return Inertia::render('site/SurveyResults', [
            'groups' => $groups,
            'total' => $results->count(),
            'filters' => ['year' => $year],
            'yearOptions' => SurveyResult::query()
                ->published()
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year')
                ->map(fn (mixed $value): int => (int) $value)
                ->values()
                ->all(),
            'theme' => $theme,
            'site' => $this->site->toArray($request),
        ])->withViewData(['theme' => $theme]);
    }
}
