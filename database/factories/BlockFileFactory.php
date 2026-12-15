<?php

namespace Database\Factories;

use App\Models\BlockFile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BlockFile>
 */
class BlockFileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'path' => BlockFile::DIRECTORY.'/'.now()->format('Y/m').'/'.Str::uuid().'.pdf',
            'name' => rtrim(fake()->sentence(3), '.'),
            'size' => fake()->numberBetween(20_000, 4_000_000),
            'uploaded_by' => null,
        ];
    }
}
