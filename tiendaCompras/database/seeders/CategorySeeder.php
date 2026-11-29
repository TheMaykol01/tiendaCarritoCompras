<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed the categories used by the store catalog.
     */
    public function run(): void
    {
        $categorias = [
            [
                'name' => 'Computación',
                'slug' => 'computacion',
                'icon' => 'laptop',
                'description' => 'Laptops, teclados y ratones para trabajar y estudiar.',
            ],
            [
                'name' => 'Audio',
                'slug' => 'audio',
                'icon' => 'headphones',
                'description' => 'Audífonos y parlantes con cancelación de ruido.',
            ],
            [
                'name' => 'Wearables',
                'slug' => 'wearables',
                'icon' => 'watch',
                'description' => 'Relojes inteligentes y accesorios que te acompañan.',
            ],
            [
                'name' => 'Móviles',
                'slug' => 'moviles',
                'icon' => 'phone',
                'description' => 'Teléfonos de última generación con garantía local.',
            ],
            [
                'name' => 'Fotografía',
                'slug' => 'fotografia',
                'icon' => 'camera',
                'description' => 'Cámaras, lentes y accesorios para capturar cada momento.',
            ],
        ];

        foreach ($categorias as $categoria) {
            Category::updateOrCreate(
                ['slug' => $categoria['slug']],
                [
                    'name' => $categoria['name'],
                    'icon' => $categoria['icon'],
                    'description' => $categoria['description'],
                    'parent_id' => null,
                    'is_active' => true,
                ],
            );
        }
    }
}
