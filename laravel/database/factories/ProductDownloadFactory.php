<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductDownload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductDownload>
 */
class ProductDownloadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $version = fake()->numerify('#.#.#');
        $name = 'Setup-'.$version.'-win-x64.exe';

        return [
            'product_id' => Product::factory(),
            'platform' => 'windows',
            'version' => $version,
            'original_name' => $name,
            'path' => 'downloads/sample/'.$name,
            'size' => fake()->numberBetween(1_000_000, 100_000_000),
            'downloads_count' => 0,
        ];
    }

    public function platform(string $platform): static
    {
        return $this->state(fn () => ['platform' => $platform]);
    }
}
