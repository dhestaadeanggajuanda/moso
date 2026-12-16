<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SurveyPeriod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SurveyResultRequest;
use App\Models\Media;
use App\Models\SurveyResult;
use App\Services\Storage\SecureDocumentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Hasil Survei Kepuasan Masyarakat (SKM): nilai IKM, ringkasan, infografis, dan laporan PDF.
 */
class SurveyResultController extends Controller
{
    /** Kolom yang diisi dari berkas atau pilihan pustaka, bukan dari formulir mentah. */
    private const NON_FILLABLE_INPUT = ['media_id', 'remove_image', 'file', 'remove_file'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SurveyResult::class);

        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        return Inertia::render('admin/survey-results/Index', [
            'results' => SurveyResult::query()
                ->when($filters['year'] ?? null, fn (Builder $query, int|string $year) => $query->where('year', $year))
                ->orderByDesc('year')
                ->orderByDesc('published_on')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (SurveyResult $result) => [
                    'id' => $result->id,
                    'year' => $result->year,
                    'title' => $result->title,
                    'period' => ['value' => $result->period->value, 'label' => $result->period->label()],
                    'ikm' => $result->ikm,
                    'quality' => $result->quality()?->value,
                    'has_file' => $result->file_path_s3 !== null,
                    'has_image' => $result->image_path !== null,
                    'is_published' => $result->is_published,
                ]),
            'filters' => (object) $filters,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', SurveyResult::class);

        return Inertia::render('admin/survey-results/Form', [
            'result' => null,
            'periods' => SurveyPeriod::options(),
        ]);
    }

    public function store(SurveyResultRequest $request, SecureDocumentService $documents): RedirectResponse
    {
        $result = new SurveyResult($request->safe()->except(self::NON_FILLABLE_INPUT));
        $result->created_by = $request->user()?->id;

        if ($request->filled('media_id')) {
            $result->image_path = Media::query()->findOrFail($request->integer('media_id'))->path;
        }

        if ($request->hasFile('file')) {
            $stored = $documents->storePdf($request->file('file'), 'survey-results');
            $result->file_path_s3 = $stored['path'];
            $result->file_size = $stored['size'];
        }

        $this->normalize($result);
        $result->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hasil survei ditambahkan.']);

        return to_route('admin.survey-results.index');
    }

    public function edit(SurveyResult $surveyResult): Response
    {
        Gate::authorize('update', $surveyResult);

        return Inertia::render('admin/survey-results/Form', [
            'result' => [
                ...$surveyResult->only(['id', 'year', 'title', 'ikm', 'image_alt', 'file_size', 'is_published']),
                'period' => $surveyResult->period->value,
                'published_on' => $surveyResult->published_on?->toDateString(),
                'highlights' => implode("\n", $surveyResult->highlights ?? []),
                'image_url' => $surveyResult->image_url,
                'has_file' => $surveyResult->file_path_s3 !== null,
                'updated_at' => $surveyResult->updated_at?->toIso8601String(),
            ],
            'periods' => SurveyPeriod::options(),
        ]);
    }

    public function update(SurveyResultRequest $request, SurveyResult $surveyResult, SecureDocumentService $documents): RedirectResponse
    {
        $surveyResult->fill($request->safe()->except(self::NON_FILLABLE_INPUT));

        if ($request->filled('media_id')) {
            $surveyResult->image_path = Media::query()->findOrFail($request->integer('media_id'))->path;
        } elseif ($request->boolean('remove_image')) {
            $surveyResult->image_path = null;
        }

        $oldPath = null;

        if ($request->hasFile('file')) {
            $oldPath = $surveyResult->file_path_s3;
            $stored = $documents->storePdf($request->file('file'), 'survey-results');
            $surveyResult->file_path_s3 = $stored['path'];
            $surveyResult->file_size = $stored['size'];
        } elseif ($request->boolean('remove_file')) {
            $oldPath = $surveyResult->file_path_s3;
            $surveyResult->file_path_s3 = null;
            $surveyResult->file_size = 0;
        }

        $this->normalize($surveyResult);
        $surveyResult->save();
        $documents->delete($oldPath);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hasil survei diperbarui.']);

        return to_route('admin.survey-results.index');
    }

    public function destroy(SurveyResult $surveyResult, SecureDocumentService $documents): RedirectResponse
    {
        Gate::authorize('delete', $surveyResult);

        $surveyResult->delete();
        // Gambar berasal dari pustaka media dan bisa dipakai di tempat lain, jadi tidak ikut dihapus.
        $documents->delete($surveyResult->file_path_s3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hasil survei dihapus.']);

        return to_route('admin.survey-results.index');
    }

    /**
     * Pratinjau laporan untuk pengelola, termasuk hasil yang belum terbit.
     */
    public function file(SurveyResult $surveyResult, SecureDocumentService $documents): RedirectResponse
    {
        Gate::authorize('view', $surveyResult);
        abort_if($surveyResult->file_path_s3 === null, 404);

        return redirect()->away(
            $documents->temporaryUrl($surveyResult->file_path_s3, "hasil-survei-{$surveyResult->year}-{$surveyResult->period->value}.pdf"),
        );
    }

    /**
     * Hasil yang terbit selalu punya tanggal terbit; bila dikosongkan, dipakai hari ini. Teks
     * alternatif tidak disimpan tanpa gambar.
     */
    private function normalize(SurveyResult $result): void
    {
        if ($result->is_published && $result->published_on === null) {
            $result->published_on = now();
        }

        if ($result->image_path === null) {
            $result->image_alt = null;
        }
    }
}
