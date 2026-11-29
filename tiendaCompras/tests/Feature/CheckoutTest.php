<?php

use App\Enums\MovementType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;

it('turns the cart into a paid order and reserves the units', function (): void {
    $usuario = User::factory()->create();
    $this->actingAs($usuario);

    $producto = Product::factory()->create(['price' => 25]);
    $producto->batches()->create(['quantity' => 10]);

    $this->postJson(route('cart.store'), ['product_id' => $producto->id, 'quantity' => 4]);

    $respuesta = $this->postJson(route('checkout.store'))->assertOk();

    expect($respuesta->json('message'))->toContain('Pedido')
        ->and($respuesta->json('redirect'))->not->toBeNull();

    $pedido = Order::firstOrFail();
    expect($pedido->status)->toBe(OrderStatus::Paid)
        ->and($pedido->user_id)->toBe($usuario->id)
        ->and($pedido->customer_name)->toBe($usuario->name)
        ->and($pedido->customer_email)->toBe($usuario->email)
        ->and((float) $pedido->total)->toBe(100.0);

    $linea = $pedido->items()->firstOrFail();
    expect($linea->product_id)->toBe($producto->id)
        ->and($linea->product_name)->toBe($producto->name)
        ->and((float) $linea->unit_price)->toBe(25.0)
        ->and($linea->quantity)->toBe(4)
        ->and($linea->line_total)->toBe(100.0);

    expect((int) $producto->batches()->sum('quantity'))->toBe(6);

    $this->getJson(route('cart.index'))->assertJson(['count' => 0]);
});

it('rejects guests from checking out', function (): void {
    $this->postJson(route('checkout.store'))
        ->assertUnauthorized();

    expect(Order::count())->toBe(0);
});

it('rejects an empty cart', function (): void {
    $this->actingAs(User::factory()->create());

    $this->postJson(route('checkout.store'))
        ->assertStatus(422)
        ->assertJson(['message' => 'Tu carrito está vacío.']);
});

it('does not create the order when a product lost its stock', function (): void {
    $this->actingAs(User::factory()->create());

    $producto = Product::factory()->create(['price' => 30]);
    $lote = $producto->batches()->create(['quantity' => 1]);

    $this->postJson(route('cart.store'), ['product_id' => $producto->id, 'quantity' => 1]);

    $lote->update(['quantity' => 0]);

    $this->postJson(route('checkout.store'))
        ->assertStatus(422)
        ->assertJson(['message' => "Solo hay 0 unidades disponibles de {$producto->name}."]);

    expect(Order::count())->toBe(0);
});

it('shows the confirmation page to the order owner', function (): void {
    $usuario = User::factory()->create();

    $pedido = Order::factory()->create([
        'user_id' => $usuario->id,
        'customer_name' => 'Luis Ramírez',
        'customer_email' => 'luis@example.com',
        'total' => 120,
    ]);
    OrderItem::factory()->create([
        'order_id' => $pedido->id,
        'product_name' => 'Laptop Aura Pro 14',
        'unit_price' => 40,
        'quantity' => 3,
    ]);

    $this->actingAs($usuario)
        ->get(route('orders.show', $pedido))
        ->assertOk()
        ->assertSee('Laptop Aura Pro 14')
        ->assertSee('Pagado')
        ->assertSee('120.00', false)
        ->assertSee('luis@example.com');
});

it('forbids showing the order of another user', function (): void {
    $pedido = Order::factory()->create([
        'user_id' => User::factory()->create()->id,
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('orders.show', $pedido))
        ->assertForbidden();
});

it('redirects guests away from order confirmations', function (): void {
    $pedido = Order::factory()->create();

    $this->get(route('orders.show', $pedido))
        ->assertRedirect(route('login'));
});

it('cancels a paid order and restores its stock', function (): void {
    $usuario = User::factory()->create();
    $producto = Product::factory()->create();
    $lote = $producto->batches()->create(['quantity' => 4]);

    $pedido = Order::factory()->create([
        'user_id' => $usuario->id,
        'status' => OrderStatus::Paid,
    ]);
    OrderItem::factory()->create([
        'order_id' => $pedido->id,
        'product_id' => $producto->id,
        'quantity' => 3,
    ]);

    $this->actingAs($usuario)
        ->from(route('orders.show', $pedido))
        ->patch(route('orders.cancel', $pedido))
        ->assertRedirect(route('orders.show', $pedido))
        ->assertSessionHas('order_status');

    expect($pedido->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and((int) $lote->fresh()->quantity)->toBe(7);

    $movimiento = $lote->logs()->firstOrFail();

    expect($movimiento->type)->toBe(MovementType::In)
        ->and($movimiento->quantity)->toBe(3)
        ->and($movimiento->user_id)->toBe($usuario->id);
});

it('forbids cancelling the order of another user', function (): void {
    $propietario = User::factory()->create();
    $intruso = User::factory()->create();
    $producto = Product::factory()->create();
    $lote = $producto->batches()->create(['quantity' => 5]);

    $pedido = Order::factory()->create([
        'user_id' => $propietario->id,
        'status' => OrderStatus::Paid,
    ]);
    OrderItem::factory()->create([
        'order_id' => $pedido->id,
        'product_id' => $producto->id,
        'quantity' => 2,
    ]);

    $this->actingAs($intruso)
        ->patch(route('orders.cancel', $pedido))
        ->assertForbidden();

    expect($pedido->fresh()->status)->toBe(OrderStatus::Paid)
        ->and((int) $lote->fresh()->quantity)->toBe(5)
        ->and($lote->logs()->count())->toBe(0);
});

it('does not cancel an order that is already closed', function (OrderStatus $estado): void {
    $usuario = User::factory()->create();
    $producto = Product::factory()->create();
    $lote = $producto->batches()->create(['quantity' => 5]);

    $pedido = Order::factory()->create([
        'user_id' => $usuario->id,
        'status' => $estado,
    ]);
    OrderItem::factory()->create([
        'order_id' => $pedido->id,
        'product_id' => $producto->id,
        'quantity' => 2,
    ]);

    $this->actingAs($usuario)
        ->from(route('orders.show', $pedido))
        ->patch(route('orders.cancel', $pedido))
        ->assertRedirect(route('orders.show', $pedido))
        ->assertSessionHas('order_error');

    expect($pedido->fresh()->status)->toBe($estado)
        ->and((int) $lote->fresh()->quantity)->toBe(5)
        ->and($lote->logs()->count())->toBe(0);
})->with([OrderStatus::Cancelled, OrderStatus::Delivered]);
