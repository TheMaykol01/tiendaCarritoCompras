<?php

use App\Models\Product;
use App\Models\User;

it('redirects guests to the login page', function (): void {
    $this->get(route('cart.index'))
        ->assertRedirect(route('login'));
});

it('rejects guest cart requests', function (): void {
    $this->postJson(route('cart.store'), [])
        ->assertUnauthorized();
});

it('starts with an empty cart for the authenticated user', function (): void {
    $this->actingAs(User::factory()->create());

    $this->getJson(route('cart.index'))
        ->assertOk()
        ->assertJson(['items' => [], 'total' => 0, 'count' => 0]);
});

it('adds a product to the cart and keeps it between requests', function (): void {
    $this->actingAs(User::factory()->create());

    $producto = Product::factory()->create(['price' => 50]);
    $producto->batches()->create(['quantity' => 5]);

    $this->postJson(route('cart.store'), ['product_id' => $producto->id, 'quantity' => 2])
        ->assertCreated()
        ->assertJsonPath('count', 2)
        ->assertJsonPath('total', 100);

    $this->getJson(route('cart.index'))
        ->assertOk()
        ->assertJsonPath('count', 2)
        ->assertJsonPath('items.0.name', $producto->name);
});

it('accumulates the quantity when the same product is added twice', function (): void {
    $this->actingAs(User::factory()->create());

    $producto = Product::factory()->create();
    $producto->batches()->create(['quantity' => 5]);

    $this->postJson(route('cart.store'), ['product_id' => $producto->id, 'quantity' => 1]);
    $this->postJson(route('cart.store'), ['product_id' => $producto->id, 'quantity' => 1])
        ->assertCreated()
        ->assertJsonPath('count', 2);
});

it('refuses to add more units than the batches hold', function (): void {
    $this->actingAs(User::factory()->create());

    $producto = Product::factory()->create();
    $producto->batches()->create(['quantity' => 3]);

    $this->postJson(route('cart.store'), ['product_id' => $producto->id, 'quantity' => 5])
        ->assertStatus(422)
        ->assertJson(['message' => "Solo hay 3 unidades disponibles de {$producto->name}."]);

    $this->getJson(route('cart.index'))->assertJson(['count' => 0]);
});

it('refuses products taken out of the catalog', function (): void {
    $this->actingAs(User::factory()->create());

    $producto = Product::factory()->create(['is_active' => false]);
    $producto->batches()->create(['quantity' => 3]);

    $this->postJson(route('cart.store'), ['product_id' => $producto->id, 'quantity' => 1])
        ->assertStatus(422)
        ->assertJsonValidationErrors('product_id');
});

it('replaces the quantity of a product in the cart', function (): void {
    $this->actingAs(User::factory()->create());

    $producto = Product::factory()->create();
    $producto->batches()->create(['quantity' => 10]);

    $this->postJson(route('cart.store'), ['product_id' => $producto->id, 'quantity' => 1]);

    $this->patchJson(route('cart.items.update', $producto), ['quantity' => 4])
        ->assertOk()
        ->assertJsonPath('count', 4);
});

it('refuses quantities above the available stock when updating', function (): void {
    $this->actingAs(User::factory()->create());

    $producto = Product::factory()->create();
    $producto->batches()->create(['quantity' => 2]);

    $this->postJson(route('cart.store'), ['product_id' => $producto->id, 'quantity' => 1]);

    $this->patchJson(route('cart.items.update', $producto), ['quantity' => 7])
        ->assertStatus(422);
});

it('removes a product from the cart', function (): void {
    $this->actingAs(User::factory()->create());

    $producto = Product::factory()->create();
    $producto->batches()->create(['quantity' => 2]);

    $this->postJson(route('cart.store'), ['product_id' => $producto->id, 'quantity' => 2]);

    $this->deleteJson(route('cart.items.destroy', $producto))
        ->assertOk()
        ->assertJson(['items' => [], 'count' => 0]);
});

it('keeps the cart of each user separate', function (): void {
    $producto = Product::factory()->create();
    $producto->batches()->create(['quantity' => 5]);

    $ana = User::factory()->create();
    $luis = User::factory()->create();

    $this->actingAs($ana)
        ->postJson(route('cart.store'), ['product_id' => $producto->id, 'quantity' => 2])
        ->assertCreated();

    $this->actingAs($luis)
        ->getJson(route('cart.index'))
        ->assertOk()
        ->assertJson(['items' => [], 'count' => 0]);
});
