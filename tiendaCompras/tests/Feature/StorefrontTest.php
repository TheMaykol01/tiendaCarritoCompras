<?php

use App\Models\Product;
use App\Models\User;

it('shows the live catalog and brand on the landing page', function (): void {
    $producto = Product::factory()->create(['name' => 'Laptop de prueba']);
    $producto->batches()->create(['quantity' => 4]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('CodeTechMarket')
        ->assertSee('Laptop de prueba')
        ->assertSee('4 unidades disponibles')
        ->assertSee('CodeTechMarket Las Mercedes');
});

it('hides inactive products from the landing page', function (): void {
    Product::factory()->create(['name' => 'Producto visible', 'is_active' => true]);
    Product::factory()->create(['name' => 'Producto oculto', 'is_active' => false]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Producto visible')
        ->assertDontSee('Producto oculto');
});

it('shows the logout control and simulated checkout to authenticated customers', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Cerrar sesión')
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('id="checkout-simulator"', false)
        ->assertSee('Pagar y confirmar')
        ->assertSee('Simulación local');
});

it('keeps the cart and simulator away from guests', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Iniciar sesión')
        ->assertSee('Crear cuenta')
        ->assertDontSee('id="checkout-simulator"', false)
        ->assertDontSee('id="cart-drawer"', false);
});

it('links landing categories to the filtered catalog', function (): void {
    $producto = Product::factory()->create();
    $producto->batches()->create(['quantity' => 2]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('categoria=', false)
        ->assertSee($producto->category->name);
});

it('renders the frontend chat bubble on storefront pages', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('id="burbuja-chat"', false)
        ->assertSee('id="chat-boton-abrir"', false)
        ->assertSee('id="chat-panel"', false)
        ->assertSee('Consulta el catálogo');
});
