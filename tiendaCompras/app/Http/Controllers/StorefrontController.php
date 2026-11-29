<?php

namespace App\Http\Controllers;

use App\Catalog\Catalog;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    /**
     * Show the store landing page with the live catalog summary.
     */
    public function home(): View
    {
        $productos = Product::query()
            ->active()
            ->with('category')
            ->withSum('batches as available_stock', 'quantity')
            ->orderByDesc('available_stock')
            ->orderBy('name')
            ->get();

        $sucursales = Catalog::stores();

        $categorias = $productos
            ->groupBy(fn (Product $producto): int => $producto->category_id)
            ->map(fn ($grupo): array => [
                'categoria' => $grupo->first()->category,
                'cantidad' => $grupo->count(),
            ])
            ->sortBy(fn (array $grupoCategoria): string => $grupoCategoria['categoria']->name)
            ->values();

        return view('pages.storefront.home', [
            'destacados' => $productos->take(3),
            'categorias' => $categorias,
            'cantidadProductos' => $productos->count(),
            'cantidadSucursales' => count($sucursales),
            'sucursales' => $sucursales,
        ]);
    }

    /**
     * Show the product catalog.
     */
    public function products(): View
    {
        $productos = Product::query()
            ->active()
            ->with('category')
            ->withSum('batches as available_stock', 'quantity')
            ->orderBy('name')
            ->get();

        return view('pages.storefront.products', [
            'productos' => $productos,
            'categorias' => $productos
                ->pluck('category')
                ->unique('id')
                ->sortBy('name')
                ->values(),
        ]);
    }

    /**
     * Show the store locations.
     */
    public function stores(): View
    {
        return view('pages.storefront.stores', [
            'sucursales' => Catalog::stores(),
        ]);
    }

    /**
     * Show the about page.
     */
    public function about(): View
    {
        $sucursales = Catalog::stores();

        return view('pages.storefront.about', [
            'cantidadProductos' => Product::query()->active()->count(),
            'cantidadSucursales' => count($sucursales),
        ]);
    }

    /**
     * Show the contact page.
     */
    public function contact(): View
    {
        return view('pages.storefront.contact');
    }

    /**
     * Store a contact message.
     */
    public function storeContact(Request $peticion): RedirectResponse
    {
        $datosValidados = $peticion->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'correo' => ['required', 'email', 'max:255'],
            'mensaje' => ['required', 'string', 'max:2000'],
        ]);

        // El envío real de correo se conectará aquí con el servicio de notifications.
        logger()->info('Mensaje de contacto recibido', $datosValidados);

        return back()->with('status', 'Recibimos tu mensaje. Te respondemos el mismo día hábil.');
    }
}
