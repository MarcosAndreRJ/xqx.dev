<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($name),
            'name' => Str::title($name),
            'tagline' => fake()->sentence(8),
            'description' => fake()->paragraphs(2, true),
            'color' => fake()->hexColor(),
            'status' => Product::STATUS_DRAFT,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => Product::STATUS_PUBLISHED]);
    }

    public function soon(): static
    {
        return $this->state(fn () => ['status' => Product::STATUS_SOON]);
    }
}
