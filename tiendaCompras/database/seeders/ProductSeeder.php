<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the store catalog.
     */
    public function run(): void
    {
        $productos = [
            ['Laptop Aura Pro 14"', 'CTM-LAP-001', 'Computación', 1299.00, 12, 'laptop-aura-pro-14', 'Pantalla de 14 pulgadas, 16 GB de RAM y SSD de 512 GB.'],
            ['Teclado mecánico Táctil 65%', 'CTM-TEC-002', 'Computación', 89.00, 40, 'teclado-mecanico-tactil-65', 'Formato compacto 65% con switches mecánicos y conexión USB-C.'],
            ['Mouse inalámbrico Glide MX', 'CTM-MOU-003', 'Computación', 45.00, 55, 'mouse-inalambrico-glide-mx', 'Sensor de 4000 DPI y batería recargable de larga duración.'],
            ['Audífonos Sono Quiet ANC', 'CTM-AUD-004', 'Audio', 199.00, 25, 'audifonos-sono-quiet-anc', 'Cancelación activa de ruido y 30 horas de reproducción.'],
            ['Parlante Pulse Mini', 'CTM-AUD-005', 'Audio', 59.00, 60, 'parlante-pulse-mini', 'Compacto, resistente al agua y con 12 horas de batería.'],
            ['Smartwatch Cronos S', 'CTM-WEA-006', 'Wearables', 149.00, 30, 'smartwatch-cronos-s', 'Monitor de ritmo cardíaco, sueño y notificaciones.'],
            ['Teléfono Nova X5', 'CTM-MOV-007', 'Móviles', 599.00, 18, 'telefono-nova-x5', 'Pantalla de 6.5 pulgadas, 128 GB y cámara triple.'],
            ['Cámara Visor One 4K', 'CTM-FOT-008', 'Fotografía', 749.00, 8, 'camara-visor-one-4k', 'Video 4K, estabilizador óptico y zoom de 10x.'],
        ];

        foreach ($productos as [$nombre, $sku, $categoria, $precio, $inventario, $slug, $descripcion]) {
            $producto = Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'name' => $nombre,
                    'category_id' => Category::query()->where('name', $categoria)->firstOrFail()->id,
                    'price' => $precio,
                    'slug' => $slug,
                    'description' => $descripcion,
                    'is_active' => true,
                ],
            );

            if ($producto->batches()->doesntExist()) {
                $producto->batches()->create(['quantity' => $inventario]);
            }
        }
    }
}
