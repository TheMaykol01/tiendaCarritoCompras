<?php

use App\Enums\MovementType;
use App\Models\Batch;
use App\Models\InventoryLog;
use App\Models\User;

it('adds stock and records an entry movement', function (): void {
    $usuario = User::factory()->administrator()->create();
    $lote = Batch::factory()->create(['quantity' => 10]);

    $this->actingAs($usuario)
        ->postJson(route('inventory.adjust'), [
            'barcode' => $lote->barcode,
            'type' => 'in',
            'quantity' => 5,
        ])
        ->assertOk()
        ->assertJson(['quantity' => 15]);

    expect($lote->fresh()->quantity)->toBe(15);

    $registro = InventoryLog::firstOrFail();
    expect($registro->type)->toBe(MovementType::In)
        ->and($registro->quantity)->toBe(5)
        ->and($registro->batch_id)->toBe($lote->id)
        ->and($registro->user_id)->toBe($usuario->id);
});

it('removes stock and records an exit movement', function (): void {
    $usuario = User::factory()->administrator()->create();
    $lote = Batch::factory()->create(['quantity' => 8]);

    $this->actingAs($usuario)
        ->postJson(route('inventory.adjust'), [
            'barcode' => $lote->barcode,
            'type' => 'out',
            'quantity' => 3,
        ])
        ->assertOk()
        ->assertJson(['quantity' => 5]);

    expect($lote->fresh()->quantity)->toBe(5);
});

it('refuses to remove more stock than available', function (): void {
    $usuario = User::factory()->administrator()->create();
    $lote = Batch::factory()->create(['quantity' => 2]);

    $this->actingAs($usuario)
        ->postJson(route('inventory.adjust'), [
            'barcode' => $lote->barcode,
            'type' => 'out',
            'quantity' => 5,
        ])
        ->assertStatus(422);

    expect($lote->fresh()->quantity)->toBe(2)
        ->and(InventoryLog::count())->toBe(0);
});

it('rejects an unknown barcode', function (): void {
    $usuario = User::factory()->administrator()->create();

    $this->actingAs($usuario)
        ->postJson(route('inventory.adjust'), [
            'barcode' => 'NO-EXISTE',
            'type' => 'in',
            'quantity' => 1,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('barcode');
});

it('requires authentication to adjust stock', function (): void {
    $lote = Batch::factory()->create();

    $this->postJson(route('inventory.adjust'), [
        'barcode' => $lote->barcode,
        'type' => 'in',
        'quantity' => 1,
    ])->assertUnauthorized();
});
