<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;

it('turns the cart into a paid order and reserves the units', function (): void {
    $this->startGuestCartSession();

    $product = Product::factory()->create(['price' => 25]);
    $product->batches()->create(['quantity' => 10]);

    $this->postJson(route('cart.store'), ['product_id' => $product->id, 'quantity' => 4]);

    $response = $this->postJson(route('checkout.store'), [
        'customer_name' => 'Ana Pérez',
        'customer_email' => 'ana@example.com',
    ])->assertOk();

    expect($response->json('message'))->toContain('Pedido')
        ->and($response->json('redirect'))->not->toBeNull();

    $order = Order::firstOrFail();
    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($order->user_id)->toBeNull()
        ->and($order->customer_name)->toBe('Ana Pérez')
        ->and((float) $order->total)->toBe(100.0);

    $item = $order->items()->firstOrFail();
    expect($item->product_id)->toBe($product->id)
        ->and($item->product_name)->toBe($product->name)
        ->and((float) $item->unit_price)->toBe(25.0)
        ->and($item->quantity)->toBe(4)
        ->and($item->line_total)->toBe(100.0);

    expect((int) $product->batches()->sum('quantity'))->toBe(6);

    $this->getJson(route('cart.index'))->assertJson(['count' => 0]);
});

it('requires contact details from guests', function (): void {
    $this->startGuestCartSession();

    $product = Product::factory()->create();
    $product->batches()->create(['quantity' => 3]);

    $this->postJson(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1]);

    $this->postJson(route('checkout.store'))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['customer_name', 'customer_email']);

    expect(Order::count())->toBe(0);
});

it('rejects an empty cart', function (): void {
    $this->startGuestCartSession();

    $this->postJson(route('checkout.store'), [
        'customer_name' => 'Ana Pérez',
        'customer_email' => 'ana@example.com',
    ])->assertStatus(422)
        ->assertJson(['message' => 'Tu carrito está vacío.']);
});

it('does not create the order when a product lost its stock', function (): void {
    $this->startGuestCartSession();

    $product = Product::factory()->create(['price' => 30]);
    $batch = $product->batches()->create(['quantity' => 1]);

    $this->postJson(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1]);

    $batch->update(['quantity' => 0]);

    $this->postJson(route('checkout.store'), [
        'customer_name' => 'Ana Pérez',
        'customer_email' => 'ana@example.com',
    ])->assertStatus(422)
        ->assertJson(['message' => "Solo hay 0 unidades disponibles de {$product->name}."]);

    expect(Order::count())->toBe(0);
});

it('saves the signed-in user on the order', function (): void {
    $user = User::factory()->create();
    $product = Product::factory()->create();
    $product->batches()->create(['quantity' => 2]);

    $this->actingAs($user)
        ->postJson(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1]);

    $this->actingAs($user)->postJson(route('checkout.store'))->assertOk();

    $order = Order::firstOrFail();
    expect($order->user_id)->toBe($user->id)
        ->and($order->customer_name)->toBe($user->name)
        ->and($order->customer_email)->toBe($user->email);
});

it('shows the confirmation page of the order', function (): void {
    $order = Order::factory()->create([
        'customer_name' => 'Luis Ramírez',
        'customer_email' => 'luis@example.com',
        'total' => 120,
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_name' => 'Laptop Aura Pro 14',
        'unit_price' => 40,
        'quantity' => 3,
    ]);

    $this->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('Laptop Aura Pro 14')
        ->assertSee('Pagado')
        ->assertSee('120.00', false)
        ->assertSee('luis@example.com');
});
