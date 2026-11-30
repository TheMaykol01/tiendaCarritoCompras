<?php

use App\Http\Controllers\AssistantStreamController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OrderController;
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
Route::get('/asistente/stream', [AssistantStreamController::class, 'stream'])
    ->middleware('throttle:30,1')
    ->name('assistant.stream');
Route::post('/asistente/reiniciar', [AssistantStreamController::class, 'reset'])
    ->middleware('throttle:30,1')
    ->name('assistant.reset');

Route::middleware(['auth'])->group(function () {
    Route::get('/carrito', [CartController::class, 'index'])->name('cart.index');
    Route::post('/carrito', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/carrito/productos/{producto}', [CartController::class, 'update'])->name('cart.items.update');
    Route::delete('/carrito/productos/{producto}', [CartController::class, 'destroy'])->name('cart.items.destroy');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/pedidos/{pedido}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('/pedidos/{pedido}/cancelar', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');

    Route::middleware(['password.confirm'])->group(function () {
        Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
        Volt::route('settings/password', 'settings.password')->name('settings.password');
    });
});

Route::middleware(['auth', 'admin', 'verified'])
    ->prefix('personal')
    ->group(function () {
        Route::view('dashboard', 'pages.dashboard')->name('dashboard');

        Volt::route('categories', 'categories.index')->name('categories.index');

        Route::resource('products', ProductController::class)
            ->except('show')
            ->parameters(['products' => 'producto']);
        Route::post('products/{producto}/stock', [InventoryController::class, 'adjustProduct'])->name('products.stock');
        Route::resource('batches', BatchController::class)
            ->except(['show', 'edit', 'update'])
            ->parameters(['batches' => 'lote']);
        Route::get('batches/{lote}/barcode', [BatchController::class, 'barcode'])->name('batches.barcode');

        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('inventory/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');
    });

require __DIR__.'/auth.php';
