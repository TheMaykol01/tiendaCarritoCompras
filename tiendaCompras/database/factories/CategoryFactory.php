<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nombre = Str::title(fake()->unique()->words(2, true));

        return [
            'name' => $nombre,
            'slug' => Str::slug($nombre),
            'icon' => fake()->randomElement(['laptop', 'headphones', 'watch', 'phone', 'camera']),
            'description' => fake()->sentence(),
            'parent_id' => null,
            'is_active' => true,
        ];
    }
}
