<?php

use App\Http\Controllers\BatchController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/productos', [StorefrontController::class, 'products'])->name('catalog');
Route::get('/sucursales', [StorefrontController::class, 'stores'])->name('stores');
Route::get('/nosotros', [StorefrontController::class, 'about'])->name('about');
Route::get('/contacto', [StorefrontController::class, 'contact'])->name('contact');
Route::post('/contacto', [StorefrontController::class, 'storeContact'])->name('contact.store');

Route::get('/carrito', [CartController::class, 'index'])->name('cart.index');
Route::post('/carrito', [CartController::class, 'store'])->name('cart.store');
Route::patch('/carrito/productos/{product}', [CartController::class, 'update'])->name('cart.items.update');
Route::delete('/carrito/productos/{product}', [CartController::class, 'destroy'])->name('cart.items.destroy');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/pedidos/{order}', [CheckoutController::class, 'show'])->name('orders.show');

Route::view('dashboard', 'pages.dashboard')
    ->middleware(['auth', 'verified', 'admin'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');

    Route::middleware(['admin'])->group(function () {
        Volt::route('categories', 'categories.index')->name('categories.index');

        Route::resource('products', ProductController::class)->except('show');
        Route::post('products/{product}/stock', [InventoryController::class, 'adjustProduct'])->name('products.stock');
        Route::resource('batches', BatchController::class)->except(['show', 'edit', 'update']);
        Route::get('batches/{batch}/barcode', [BatchController::class, 'barcode'])->name('batches.barcode');

        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('inventory/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');
    });
});

require __DIR__.'/auth.php';
