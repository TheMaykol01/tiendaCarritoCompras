<?php

use App\Models\Product;

it('starts with an empty cart for every visitor', function (): void {
    $this->getJson(route('cart.index'))
        ->assertOk()
        ->assertJson(['items' => [], 'total' => 0, 'count' => 0]);
});

it('adds a product to the cart and keeps it between requests', function (): void {
    $this->startGuestCartSession();

    $product = Product::factory()->create(['price' => 50]);
    $product->batches()->create(['quantity' => 5]);

    $this->postJson(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2])
        ->assertCreated()
        ->assertJsonPath('count', 2)
        ->assertJsonPath('total', 100);

    $this->getJson(route('cart.index'))
        ->assertOk()
        ->assertJsonPath('count', 2)
        ->assertJsonPath('items.0.name', $product->name);
});

it('accumulates the quantity when the same product is added twice', function (): void {
    $this->startGuestCartSession();

    $product = Product::factory()->create();
    $product->batches()->create(['quantity' => 5]);

    $this->postJson(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1]);
    $this->postJson(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1])
        ->assertCreated()
        ->assertJsonPath('count', 2);
});

it('refuses to add more units than the batches hold', function (): void {
    $this->startGuestCartSession();

    $product = Product::factory()->create();
    $product->batches()->create(['quantity' => 3]);

    $this->postJson(route('cart.store'), ['product_id' => $product->id, 'quantity' => 5])
        ->assertStatus(422)
        ->assertJson(['message' => "Solo hay 3 unidades disponibles de {$product->name}."]);

    $this->getJson(route('cart.index'))->assertJson(['count' => 0]);
});

it('refuses products taken out of the catalog', function (): void {
    $product = Product::factory()->create(['is_active' => false]);
    $product->batches()->create(['quantity' => 3]);

    $this->postJson(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1])
        ->assertStatus(422)
        ->assertJsonValidationErrors('product_id');
});

it('replaces the quantity of a product in the cart', function (): void {
    $this->startGuestCartSession();

    $product = Product::factory()->create();
    $product->batches()->create(['quantity' => 10]);

    $this->postJson(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1]);

    $this->patchJson(route('cart.items.update', $product), ['quantity' => 4])
        ->assertOk()
        ->assertJsonPath('count', 4);
});

it('refuses quantities above the available stock when updating', function (): void {
    $this->startGuestCartSession();

    $product = Product::factory()->create();
    $product->batches()->create(['quantity' => 2]);

    $this->postJson(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1]);

    $this->patchJson(route('cart.items.update', $product), ['quantity' => 7])
        ->assertStatus(422);
});

it('removes a product from the cart', function (): void {
    $this->startGuestCartSession();

    $product = Product::factory()->create();
    $product->batches()->create(['quantity' => 2]);

    $this->postJson(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2]);

    $this->deleteJson(route('cart.items.destroy', $product))
        ->assertOk()
        ->assertJson(['items' => [], 'count' => 0]);
});
