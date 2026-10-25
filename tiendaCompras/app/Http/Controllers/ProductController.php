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
            'products' => Product::query()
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
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created product and its initial stock.
     */
    public function store(RegisterStockMovement $movement, ProductRequest $request): RedirectResponse
    {
        $product = DB::transaction(function () use ($movement, $request): Product {
            $product = Product::create($this->withGeneratedFields($request));

            if (($quantity = $request->integer('initial_quantity')) > 0) {
                $movement($product->stockBatch(), MovementType::In, $quantity, $request->user());
            }

            return $product;
        });

        return redirect()
            ->route('products.index')
            ->with('status', 'Producto agregado al catálogo.');
    }

    /**
     * Show the form for editing the given product.
     */
    public function edit(Product $product): View
    {
        return view('pages.products.edit', [
            'product' => $product->loadSum('batches as available_stock', 'quantity'),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Update the given product.
     */
    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($this->withGeneratedFields($request));

        return redirect()
            ->route('products.index')
            ->with('status', 'Producto actualizado correctamente.');
    }

    /**
     * Remove the given product.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('status', 'Producto eliminado del catálogo.');
    }

    /**
     * Merge the validated data with the generated slug.
     *
     * @return array<string, mixed>
     */
    private function withGeneratedFields(ProductRequest $request): array
    {
        $attributes = $request->validated();
        unset($attributes['initial_quantity']);

        return array_merge($attributes, [
            'slug' => $this->uniqueSlug($request->string('name')),
        ]);
    }

    /**
     * Build a slug that is not already taken by another product.
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while (Product::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
