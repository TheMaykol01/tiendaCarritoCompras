<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Prism\Prism\Enums\Provider;
use Prism\Prism\Facades\Prism;
use Prism\Prism\PrismManager;
use Prism\Prism\Testing\PrismFake;
use Prism\Prism\ValueObjects\Embedding;
use Throwable;

/**
 * Searches active store products semantically via Gemini embeddings with SQL-safe Eloquent fallback.
 */
final class CatalogSemanticSearch
{
    private const string CLAVE_EMBEDDINGS_CATALOGO = 'asistente:embeddings_catalogo';

    private const int MINUTOS_CACHE = 10;

    private const int LIMITE_RESULTADOS = 5;

    /**
     * @return Collection<int, Product>
     */
    public function buscar(string $consulta, ?float $presupuestoMaximo = null, ?int $cantidadMinima = null): Collection
    {
        $candidatos = $this->obtenerProductosFiltrados($presupuestoMaximo, $cantidadMinima);

        if ($candidatos->isEmpty()) {
            return $candidatos;
        }

        $ordenadosPorEmbeddings = $this->ordenarPorSimilitudSemantica($consulta, $candidatos);

        if ($ordenadosPorEmbeddings !== null) {
            return $ordenadosPorEmbeddings->take(self::LIMITE_RESULTADOS)->values();
        }

        return $this->filtrarPorCoincidenciaTexto($consulta, $candidatos)
            ->take(self::LIMITE_RESULTADOS)
            ->values();
    }

    public static function limpiarCache(): void
    {
        Cache::forget(self::CLAVE_EMBEDDINGS_CATALOGO);
    }

    /**
     * @return Collection<int, Product>
     */
    private function obtenerProductosFiltrados(?float $presupuestoMaximo, ?int $cantidadMinima): Collection
    {
        /** @var Collection<int, Product> $productos */
        $productos = Product::query()
            ->active()
            ->with('category')
            ->withSum('batches as available_stock', 'quantity')
            ->orderBy('name')
            ->get();

        return $productos->filter(function (Product $producto) use ($presupuestoMaximo, $cantidadMinima): bool {
            if ($presupuestoMaximo !== null && (float) $producto->price > $presupuestoMaximo) {
                return false;
            }

            $existencias = 0;
            if ($producto->available_stock !== null) {
                $existencias = (int) $producto->available_stock;
            }

            if ($cantidadMinima !== null && $existencias < $cantidadMinima) {
                return false;
            }

            return true;
        })->values();
    }

    /**
     * @param  Collection<int, Product>  $candidatos
     * @return Collection<int, Product>|null
     */
    private function ordenarPorSimilitudSemantica(string $consulta, Collection $candidatos): ?Collection
    {
        if (! $this->puedeUsarEmbeddings()) {
            return null;
        }

        try {
            $vectoresCatalogo = $this->obtenerVectoresCatalogo();
            $vectorConsulta = $this->obtenerVectorConsulta($consulta);

            if ($vectorConsulta === [] || $vectoresCatalogo === []) {
                return null;
            }

            return $candidatos
                ->sortByDesc(function (Product $producto) use ($vectoresCatalogo, $vectorConsulta): float {
                    $vectorProducto = $vectoresCatalogo[$producto->getKey()] ?? [];

                    return $this->similitudCoseno($vectorConsulta, $vectorProducto);
                })
                ->values();
        } catch (Throwable $excepcion) {
            report($excepcion);

            return null;
        }
    }

    private function puedeUsarEmbeddings(): bool
    {
        $proveedor = app(PrismManager::class)->resolve(Provider::Gemini);

        if ($proveedor instanceof PrismFake) {
            return true;
        }

        return filled(config('prism.providers.gemini.api_key'));
    }

    /**
     * @return array<int, list<float>>
     */
    private function obtenerVectoresCatalogo(): array
    {
        return Cache::remember(self::CLAVE_EMBEDDINGS_CATALOGO, now()->addMinutes(self::MINUTOS_CACHE), function (): array {
            /** @var Collection<int, Product> $productosActivos */
            $productosActivos = Product::query()
                ->active()
                ->with('category')
                ->orderBy('name')
                ->get();

            if ($productosActivos->isEmpty()) {
                return [];
            }

            $textos = [];
            $ids = [];

            foreach ($productosActivos as $producto) {
                $ids[] = (int) $producto->getKey();
                $textos[] = $this->textoIndexableProducto($producto);
            }

            $modelo = (string) config('prism.providers.gemini.embedding_model', 'gemini-embedding-001');
            $respuesta = Prism::embeddings()
                ->using(Provider::Gemini, $modelo)
                ->fromArray($textos)
                ->withProviderOptions(['taskType' => 'RETRIEVAL_DOCUMENT'])
                ->asEmbeddings();

            return $this->mapearVectoresPorId($ids, $respuesta->embeddings);
        });
    }

    /**
     * @return list<float>
     */
    private function obtenerVectorConsulta(string $consulta): array
    {
        $clave = 'asistente:embedding_consulta:'.sha1(Str::lower(trim($consulta)));

        return Cache::remember($clave, now()->addMinutes(self::MINUTOS_CACHE), function () use ($consulta): array {
            $modelo = (string) config('prism.providers.gemini.embedding_model', 'gemini-embedding-001');
            $respuesta = Prism::embeddings()
                ->using(Provider::Gemini, $modelo)
                ->fromInput($consulta)
                ->withProviderOptions(['taskType' => 'RETRIEVAL_QUERY'])
                ->asEmbeddings();

            if (! isset($respuesta->embeddings[0])) {
                return [];
            }

            return $respuesta->embeddings[0]->embedding;
        });
    }

    /**
     * @param  list<int>  $ids
     * @param  array<int, Embedding>  $embeddings
     * @return array<int, list<float>>
     */
    private function mapearVectoresPorId(array $ids, array $embeddings): array
    {
        $resultado = [];

        foreach ($ids as $indice => $idProducto) {
            if (isset($embeddings[$indice])) {
                $resultado[$idProducto] = $embeddings[$indice]->embedding;
            }
        }

        return $resultado;
    }

    private function textoIndexableProducto(Product $producto): string
    {
        $categoria = 'General';
        if ($producto->category !== null) {
            $categoria = $producto->category->name;
        }

        return sprintf(
            '%s | Categoría: %s | Precio: $%s USD | %s',
            $producto->name,
            $categoria,
            number_format((float) $producto->price, 2, '.', ''),
            (string) $producto->description,
        );
    }

    /**
     * @param  list<float>  $vectorA
     * @param  list<float>  $vectorB
     */
    private function similitudCoseno(array $vectorA, array $vectorB): float
    {
        $longitud = min(count($vectorA), count($vectorB));

        if ($longitud === 0) {
            return 0.0;
        }

        $productoPunto = 0.0;
        $normaA = 0.0;
        $normaB = 0.0;

        for ($indice = 0; $indice < $longitud; $indice++) {
            $valorA = (float) $vectorA[$indice];
            $valorB = (float) $vectorB[$indice];
            $productoPunto += $valorA * $valorB;
            $normaA += $valorA * $valorA;
            $normaB += $valorB * $valorB;
        }

        $denominador = sqrt($normaA) * sqrt($normaB);

        if ($denominador === 0.0) {
            return 0.0;
        }

        return $productoPunto / $denominador;
    }

    /**
     * @param  Collection<int, Product>  $candidatos
     * @return Collection<int, Product>
     */
    private function filtrarPorCoincidenciaTexto(string $consulta, Collection $candidatos): Collection
    {
        $palabras = array_values(array_filter(
            explode(' ', Str::lower(Str::ascii($consulta))),
            fn (string $palabra): bool => mb_strlen($palabra) >= 3,
        ));

        if ($palabras === []) {
            return $candidatos;
        }

        $coincidentes = $candidatos->filter(function (Product $producto) use ($palabras): bool {
            $textoProducto = Str::lower(Str::ascii($this->textoIndexableProducto($producto)));

            foreach ($palabras as $palabra) {
                if (str_contains($textoProducto, $palabra)) {
                    return true;
                }
            }

            return false;
        })->values();

        if ($coincidentes->isEmpty()) {
            return $candidatos;
        }

        return $coincidentes;
    }
}
