<?php

namespace Database\Factories;

use App\Models\Category;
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
        $nombre = Str::title(fake()->unique()->words(3, true));

        return [
            'name' => $nombre,
            'sku' => 'CTM-'.strtoupper(fake()->unique()->bothify('###??')),
            'category_id' => Category::factory(),
            'price' => fake()->randomFloat(2, 10, 2000),
            'slug' => Str::slug($nombre),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
