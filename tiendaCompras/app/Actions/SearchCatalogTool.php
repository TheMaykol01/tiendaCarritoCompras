<?php

namespace App\Actions;

use App\Models\Product;
use App\Support\CatalogSemanticSearch;
use Prism\Prism\Facades\Tool;
use Prism\Prism\Schema\NumberSchema;
use Prism\Prism\Schema\StringSchema;
use Prism\Prism\Tool as ToolDefinition;

/**
 * Exposes an active catalog lookup tool for Gemini with validated numeric parameters.
 */
final class SearchCatalogTool
{
    public function __construct(private CatalogSemanticSearch $buscador) {}

    public function __invoke(): ToolDefinition
    {
        return Tool::as('buscar_productos_tienda')
            ->for('Busca productos activos del catálogo de CodeTechMarket por necesidad, presupuesto máximo o cantidad mínima.')
            ->withParameter(
                new StringSchema('consulta', 'Qué tipo de equipo o producto busca el cliente'),
                required: true,
            )
            ->withParameter(
                new NumberSchema(
                    name: 'presupuesto_maximo',
                    description: 'Presupuesto máximo en USD indicado por el cliente',
                    minimum: 1.0,
                    maximum: 100000.0,
                ),
                required: false,
            )
            ->withParameter(
                new NumberSchema(
                    name: 'cantidad_minima',
                    description: 'Cantidad mínima entera de unidades requeridas en inventario',
                    minimum: 1.0,
                    maximum: 1000.0,
                ),
                required: false,
            )
            ->using(function (string $consulta, ?float $presupuesto_maximo = null, ?int $cantidad_minima = null): string {
                return $this->formatearResultados($consulta, $presupuesto_maximo, $cantidad_minima);
            });
    }

    private function formatearResultados(string $consulta, ?float $presupuestoMaximo, ?int $cantidadMinima): string
    {
        $productos = $this->buscador->buscar($consulta, $presupuestoMaximo, $cantidadMinima);

        if ($productos->isEmpty()) {
            return 'No hay productos activos que cumplan exactamente con ese presupuesto o cantidad en este momento.';
        }

        $lineas = [];

        /** @var Product $producto */
        foreach ($productos as $producto) {
            $categoria = 'General';
            if ($producto->category !== null) {
                $categoria = $producto->category->name;
            }

            $existencias = 0;
            if ($producto->available_stock !== null) {
                $existencias = (int) $producto->available_stock;
            }

            $lineas[] = sprintf(
                '%s | Categoría: %s | Precio: $%s USD | Disponibles: %d',
                $producto->name,
                $categoria,
                number_format((float) $producto->price, 2, '.', ''),
                $existencias,
            );
        }

        return implode("\n", $lineas);
    }
}
