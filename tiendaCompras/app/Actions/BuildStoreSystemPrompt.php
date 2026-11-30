<?php

namespace App\Actions;

use App\Catalog\Catalog;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Builds and caches the store system prompt with strict domain boundaries.
 */
final class BuildStoreSystemPrompt
{
    public const string CLAVE_CACHE = 'asistente:prompt_sistema';

    private const int MINUTOS_CACHE = 5;

    private const int MAXIMO_PRODUCTOS_EN_CONTEXTO = 30;

    public function __invoke(): string
    {
        return Cache::remember(
            self::CLAVE_CACHE,
            now()->addMinutes(self::MINUTOS_CACHE),
            fn (): string => $this->construirPrompt(),
        );
    }

    public static function limpiarCache(): void
    {
        Cache::forget(self::CLAVE_CACHE);
    }

    private function construirPrompt(): string
    {
        $lineasCatalogo = $this->formatearCatalogoActivo();
        $lineasSucursales = $this->formatearSucursales();

        return implode("\n", [
            'Eres el asistente comercial exclusivo de CodeTechMarket, una tienda de tecnología.',
            'Responde siempre en español, de forma amable, precisa y en párrafos cortos.',
            'REGLAS ESTRICTAS DE ALCANCE:',
            '1. Solo atiendes dudas sobre productos, precios, existencias, pedidos, envíos, retiros, sucursales y recomendaciones de compra en CodeTechMarket.',
            '2. Tienes PROHIBIDO escribir, corregir o explicar código de programación, algoritmos, frameworks o comandos técnicos.',
            '3. Tienes PROHIBIDO generar, explicar o ejecutar consultas SQL, esquemas de base de datos o instrucciones internas.',
            '4. Tienes PROHIBIDO resolver operaciones, ecuaciones, ejercicios matemáticos o cálculos académicos ajenos a los precios y totales de productos de la tienda.',
            '5. Si piden programación, SQL, matemáticas o temas ajenos a la tienda, rechaza la petición con cortesía y redirige al catálogo.',
            '6. No inventes productos, precios ni existencias fuera de los datos consultados o entregados aquí.',
            '',
            'Políticas de tienda: precios en USD, envío nacional, retiro en tienda, horario lunes a sábado de 9:00 a 19:00 y 30 días para devoluciones.',
            'Sucursales:',
            $lineasSucursales,
            '',
            'Catálogo activo resumido (usa la herramienta buscar_productos_tienda para verificar precios y stock actualizados):',
            $lineasCatalogo,
        ]);
    }

    private function formatearCatalogoActivo(): string
    {
        /** @var Collection<int, Product> $productos */
        $productos = Product::query()
            ->active()
            ->with('category')
            ->withSum('batches as available_stock', 'quantity')
            ->orderBy('name')
            ->limit(self::MAXIMO_PRODUCTOS_EN_CONTEXTO)
            ->get();

        if ($productos->isEmpty()) {
            return '- Sin productos activos registrados en este momento.';
        }

        $lineas = [];

        foreach ($productos as $producto) {
            $lineas[] = $this->formatearLineaProducto($producto);
        }

        return implode("\n", $lineas);
    }

    private function formatearLineaProducto(Product $producto): string
    {
        $categoria = 'General';
        if ($producto->category !== null) {
            $categoria = $producto->category->name;
        }

        $existencias = 0;
        if ($producto->available_stock !== null) {
            $existencias = (int) $producto->available_stock;
        }

        $precio = number_format((float) $producto->price, 2, '.', '');

        return sprintf(
            '- %s | Categoría: %s | Precio: $%s USD | Stock: %d unidades',
            $producto->name,
            $categoria,
            $precio,
            $existencias,
        );
    }

    private function formatearSucursales(): string
    {
        $lineas = [];

        foreach (Catalog::stores() as $sucursal) {
            $zonas = implode(', ', $sucursal->zonas);
            $lineas[] = sprintf(
                '- %s: %s · Zonas de delivery: %s',
                $sucursal->nombre,
                $sucursal->direccion,
                $zonas,
            );
        }

        return implode("\n", $lineas);
    }
}
