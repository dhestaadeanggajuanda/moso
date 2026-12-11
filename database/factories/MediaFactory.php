<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'path' => 'articles/'.now()->format('Y/m').'/'.Str::uuid().'.webp',
            'folder' => 'articles',
            'name' => rtrim(fake()->sentence(3), '.'),
            'alt' => null,
            'size' => fake()->numberBetween(20_000, 400_000),
            'width' => 1200,
            'height' => 800,
            'uploaded_by' => null,
        ];
    }
}
