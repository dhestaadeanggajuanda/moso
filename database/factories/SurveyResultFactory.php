<?php

namespace Database\Factories;

use App\Enums\SurveyPeriod;
use App\Models\SurveyResult;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SurveyResult>
 */
class SurveyResultFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $period = fake()->randomElement(SurveyPeriod::cases());
        $year = (int) fake()->numberBetween(2022, (int) now()->format('Y'));

        return [
            'year' => $year,
            'period' => $period,
            'title' => "Indeks Kepuasan Masyarakat {$period->label()} Tahun {$year}",
            'published_on' => fake()->dateTimeBetween("{$year}-01-01", "{$year}-12-28")->format('Y-m-d'),
            'ikm' => fake()->randomFloat(2, 65, 95),
            'highlights' => null,
            'image_path' => null,
            'image_alt' => null,
            'file_path_s3' => null,
            'file_size' => 0,
            'is_published' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['is_published' => true]);
    }

    public function withPdf(): static
    {
        return $this->state(fn () => [
            'file_path_s3' => 'survey-results/'.now()->format('Y/m').'/'.Str::uuid().'.pdf',
            'file_size' => fake()->numberBetween(50_000, 5_000_000),
        ]);
    }

    public function withImage(string $alt = 'Infografis hasil survei'): static
    {
        return $this->state(fn () => [
            'image_path' => 'media/'.now()->format('Y/m').'/'.Str::uuid().'.webp',
            'image_alt' => $alt,
        ]);
    }
}
