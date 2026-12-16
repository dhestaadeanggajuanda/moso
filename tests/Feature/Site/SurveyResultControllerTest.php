<?php

use App\Enums\SurveyPeriod;
use App\Models\SurveyResult;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    config(['filesystems.disks.s3.url' => 'https://media.example.go.id/moso-public']);
});

it('lists only published results grouped by year, newest year first, without storage paths', function () {
    SurveyResult::factory()->published()->withPdf()->create([
        'year' => 2026, 'period' => SurveyPeriod::Semester1, 'title' => 'IKM Semester I 2026', 'ikm' => 84.5,
        'highlights' => ['Layanan cepat'], 'file_path_s3' => 'survey-results/2026/07/rahasia-privat.pdf',
    ]);
    SurveyResult::factory()->published()->create(['year' => 2025, 'period' => SurveyPeriod::Tahunan, 'title' => 'IKM 2025']);
    SurveyResult::factory()->create(['year' => 2026, 'title' => 'Draf belum terbit']);

    $this->get(route('site.survey.results'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('site/SurveyResults')
            ->where('total', 2)
            ->where('yearOptions', [2026, 2025])
            ->where('groups.0.year', 2026)
            ->where('groups.0.results.0.title', 'IKM Semester I 2026')
            ->where('groups.0.results.0.ikm', 84.5)
            ->where('groups.0.results.0.quality', ['letter' => 'B', 'label' => 'Baik'])
            ->where('groups.0.results.0.period', ['value' => 'semester-1', 'label' => 'Semester I'])
            ->where('groups.0.results.0.highlights', ['Layanan cepat'])
            ->where('groups.0.results.0.pdf.download_url', route('documents.survey-results.download', SurveyResult::query()->where('title', 'IKM Semester I 2026')->value('id')))
            ->where('groups.1.year', 2025)
            ->missing('groups.0.results.0.file_path_s3')
            ->missing('groups.0.results.0.image_path'))
        ->assertDontSee('rahasia-privat')
        ->assertDontSee('Draf belum terbit');
});

it('orders results inside a year: annual, semesters, then quarters, newest first among equals', function () {
    SurveyResult::factory()->published()->create(['year' => 2026, 'period' => SurveyPeriod::Triwulan2, 'title' => 'Q2']);
    SurveyResult::factory()->published()->create(['year' => 2026, 'period' => SurveyPeriod::Semester2, 'title' => 'S2 lama', 'published_on' => '2026-01-10']);
    SurveyResult::factory()->published()->create(['year' => 2026, 'period' => SurveyPeriod::Semester2, 'title' => 'S2 baru', 'published_on' => '2026-06-10']);
    SurveyResult::factory()->published()->create(['year' => 2026, 'period' => SurveyPeriod::Tahunan, 'title' => 'Tahunan']);

    $this->get(route('site.survey.results'))
        ->assertInertia(fn (Assert $page) => $page->where(
            'groups.0.results',
            fn ($results) => collect($results)->pluck('title')->all() === ['Tahunan', 'S2 baru', 'S2 lama', 'Q2'],
        ));
});

it('filters by year and validates the year', function () {
    SurveyResult::factory()->published()->create(['year' => 2025, 'title' => 'Dua lima']);
    SurveyResult::factory()->published()->create(['year' => 2026, 'title' => 'Dua enam']);

    $this->get(route('site.survey.results', ['tahun' => 2025]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('total', 1)
            ->where('filters.year', 2025)
            ->where('yearOptions', [2026, 2025])
            ->where('groups.0.results.0.title', 'Dua lima'));

    $this->get(route('site.survey.results', ['tahun' => 'abc']))->assertSessionHasErrors('tahun');
    $this->get(route('site.survey.results', ['tahun' => 1900]))->assertSessionHasErrors('tahun');
});

it('stays open and empty when nothing is published', function () {
    SurveyResult::factory()->create();

    $this->get(route('site.survey.results'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('total', 0)->where('groups', [])->where('yearOptions', []));
});

it('exposes the infographic through its public URL with the alt text, and omits null parts', function () {
    SurveyResult::factory()->published()->withImage('Grafik batang IKM')->create(['image_path' => 'media/2026/12/info.webp', 'ikm' => null]);

    $this->get(route('site.survey.results'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('groups.0.results.0.image', ['url' => 'https://media.example.go.id/moso-public/media/2026/12/info.webp', 'alt' => 'Grafik batang IKM'])
            ->where('groups.0.results.0.ikm', null)
            ->where('groups.0.results.0.quality', null)
            ->where('groups.0.results.0.pdf', null));
});

it('does not let highlight markup through as html', function () {
    SurveyResult::factory()->published()->create(['highlights' => ['<script>alert(1)</script> Layanan baik']]);

    // Dikirim apa adanya sebagai teks; tema merendernya lewat interpolasi (di-escape), bukan v-html.
    $this->get(route('site.survey.results'))
        ->assertInertia(fn (Assert $page) => $page->where('groups.0.results.0.highlights', ['<script>alert(1)</script> Layanan baik']));

    expect(file_get_contents(dirname(__DIR__, 3).'/resources/js/pages/site/SurveyResults.vue'))->not->toContain('v-html');

    foreach (glob(dirname(__DIR__, 3).'/resources/js/Themes/*/Views/SurveyResults.vue') as $view) {
        expect(file_get_contents($view))->not->toContain('v-html');
    }
});

describe('download', function () {
    beforeEach(fn () => fakePrivateDisk());

    it('redirects to a short-lived signed URL for a published report', function () {
        $result = SurveyResult::factory()->published()->withPdf()->create();
        Storage::disk('s3_private')->put($result->file_path_s3, '%PDF-x');

        $this->get(route('documents.survey-results.download', $result))->assertRedirect();
    });

    it('answers 404 for a draft, a result without a file, and an unknown id', function () {
        $draft = SurveyResult::factory()->withPdf()->create(['is_published' => false]);
        $noFile = SurveyResult::factory()->published()->create();

        $this->get(route('documents.survey-results.download', $draft))->assertNotFound();
        $this->get(route('documents.survey-results.download', $noFile))->assertNotFound();
        $this->get('/unduh/hasil-survei/999999')->assertNotFound();
    });
});

describe('survey page link', function () {
    it('links to the results only when some are published', function () {
        $this->get(route('site.survey.show'))
            ->assertInertia(fn (Assert $page) => $page->where('survey.results_url', null));

        SurveyResult::factory()->create();

        $this->get(route('site.survey.show'))
            ->assertInertia(fn (Assert $page) => $page->where('survey.results_url', null));

        SurveyResult::factory()->published()->create();

        $this->get(route('site.survey.show'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('survey.results_url', route('site.survey.results'))
                ->where('site.links.survey_results', route('site.survey.results')));
    });
});
