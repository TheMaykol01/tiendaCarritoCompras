<?php

use App\Models\Batch;
use App\Models\Product;
use App\Models\User;

it('lists the inventory lots for authenticated users', function (): void {
    $usuario = User::factory()->administrator()->create();
    $lote = Batch::factory()->create();

    $this->actingAs($usuario)
        ->get(route('batches.index'))
        ->assertOk()
        ->assertSee($lote->batch_number)
        ->assertSee($lote->product->name);
});

it('redirects guests to the login page', function (): void {
    $this->get(route('batches.index'))->assertRedirect(route('login'));
});

it('registers a batch with a generated number and barcode', function (): void {
    $usuario = User::factory()->administrator()->create();
    $producto = Product::factory()->create();

    $this->actingAs($usuario)
        ->post(route('batches.store'), [
            'product_id' => $producto->id,
            'expiry_date' => now()->addYear()->format('Y-m-d'),
            'quantity' => 25,
        ])
        ->assertRedirect(route('batches.index'));

    $lote = Batch::firstOrFail();

    expect($lote->product_id)->toBe($producto->id)
        ->and($lote->quantity)->toBe(25)
        ->and($lote->batch_number)->toStartWith('LOTE-')
        ->and($lote->barcode)->toStartWith('AZ');
});

it('rejects an expiry date in the past', function (): void {
    $usuario = User::factory()->administrator()->create();
    $producto = Product::factory()->create();

    $this->actingAs($usuario)
        ->from(route('batches.create'))
        ->post(route('batches.store'), [
            'product_id' => $producto->id,
            'expiry_date' => now()->subDay()->format('Y-m-d'),
            'quantity' => 1,
        ])
        ->assertSessionHasErrors('expiry_date');

    expect(Batch::count())->toBe(0);
});

it('renders the barcode image for a batch', function (): void {
    $usuario = User::factory()->administrator()->create();
    $lote = Batch::factory()->create();

    $this->actingAs($usuario)
        ->get(route('batches.barcode', $lote))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');
});

it('deletes a batch', function (): void {
    $usuario = User::factory()->administrator()->create();
    $lote = Batch::factory()->create();

    $this->actingAs($usuario)
        ->delete(route('batches.destroy', $lote))
        ->assertRedirect(route('batches.index'));

    expect(Batch::find($lote->id))->toBeNull();
});
