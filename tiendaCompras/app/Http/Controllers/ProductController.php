<?php

namespace App\Http\Controllers;

use App\Actions\RegisterStockMovement;
use App\Enums\MovementType;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * Display a listing of the products.
     */
    public function index(): View
    {
        return view('pages.products.index', [
            'productos' => Product::query()
                ->with('category')
                ->withSum('batches as available_stock', 'quantity')
                ->latest()
                ->paginate(12),
        ]);
    }

    /**
     * Show the form for creating a new product.
     */
    public function create(): View
    {
        return view('pages.products.create', [
            'categorias' => Category::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created product and its initial stock.
     */
    public function store(RegisterStockMovement $movimiento, ProductRequest $peticion): RedirectResponse
    {
        $producto = DB::transaction(function () use ($movimiento, $peticion): Product {
            $producto = Product::create($this->withGeneratedFields($peticion));

            if (($cantidad = $peticion->integer('initial_quantity')) > 0) {
                $movimiento($producto->stockBatch(), MovementType::In, $cantidad, $peticion->user());
            }

            return $producto;
        });

        return redirect()
            ->route('products.index')
            ->with('status', 'Producto agregado al catálogo.');
    }

    /**
     * Show the form for editing the given product.
     */
    public function edit(Product $producto): View
    {
        return view('pages.products.edit', [
            'producto' => $producto->loadSum('batches as available_stock', 'quantity'),
            'categorias' => Category::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Update the given product.
     */
    public function update(ProductRequest $peticion, Product $producto): RedirectResponse
    {
        $producto->update($this->withGeneratedFields($peticion));

        return redirect()
            ->route('products.index')
            ->with('status', 'Producto actualizado correctamente.');
    }

    /**
     * Remove the given product.
     */
    public function destroy(Product $producto): RedirectResponse
    {
        $producto->delete();

        return redirect()
            ->route('products.index')
            ->with('status', 'Producto eliminado del catálogo.');
    }

    /**
     * Merge the validated data with the generated slug.
     *
     * @return array<string, mixed>
     */
    private function withGeneratedFields(ProductRequest $peticion): array
    {
        $atributos = $peticion->validated();
        unset($atributos['initial_quantity']);

        return array_merge($atributos, [
            'slug' => $this->uniqueSlug($peticion->string('name')),
        ]);
    }

    /**
     * Build a slug that is not already taken by another product.
     */
    private function uniqueSlug(string $nombre): string
    {
        $base = Str::slug($nombre);
        $slug = $base;
        $sufijo = 2;

        while (Product::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$sufijo}";
            $sufijo++;
        }

        return $slug;
    }
}
