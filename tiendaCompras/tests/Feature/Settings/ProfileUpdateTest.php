<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Livewire\Volt\Volt;

test('profile page is displayed', function () {
    $this->actingAs($usuario = User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get('/settings/profile')
        ->assertOk();
});

test('profile page lists only the orders of the authenticated user, newest first', function () {
    $usuario = User::factory()->create();
    $otroUsuario = User::factory()->create();

    $pedidoAnterior = Order::factory()->for($usuario)->create(['total' => 25.50]);
    $pedidoAnterior->forceFill(['created_at' => now()->subDay()])->save();

    $pedidoReciente = Order::factory()->for($usuario)->create(['total' => 80.00]);
    $pedidoAjeno = Order::factory()->for($otroUsuario)->create();

    $this->actingAs($usuario)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get('/settings/profile')
        ->assertOk()
        ->assertSee('Mis pedidos')
        ->assertSeeInOrder([
            'Pedido #'.$pedidoReciente->id,
            'Pedido #'.$pedidoAnterior->id,
        ])
        ->assertSee('$80.00')
        ->assertSee(route('orders.show', $pedidoReciente))
        ->assertDontSee('Pedido #'.$pedidoAjeno->id);
});

test('profile page shows an empty state when the user has no orders', function () {
    $this->actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get('/settings/profile')
        ->assertOk()
        ->assertSee('Todavía no tienes pedidos')
        ->assertSee('Explorar productos')
        ->assertDontSee('Pedido #');
});

test('profile page offers cancellation only for open orders', function () {
    $usuario = User::factory()->create();
    $pedidoCancelable = Order::factory()->for($usuario)->create(['status' => OrderStatus::Paid]);
    $pedidoCancelado = Order::factory()->for($usuario)->create(['status' => OrderStatus::Cancelled]);

    $this->actingAs($usuario)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get('/settings/profile')
        ->assertOk()
        ->assertSee('action="'.route('orders.cancel', $pedidoCancelable).'"', false)
        ->assertDontSee('action="'.route('orders.cancel', $pedidoCancelado).'"', false);
});

test('account settings require password confirmation', function (string $ruta) {
    $this->actingAs(User::factory()->create())
        ->get($ruta)
        ->assertRedirect(route('password.confirm'));
})->with(['/settings/profile', '/settings/password']);

test('profile information can be updated', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario);

    $respuesta = Volt::test('settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation');

    $respuesta->assertHasNoErrors();

    $usuario->refresh();

    expect($usuario->name)->toEqual('Test User');
    expect($usuario->email)->toEqual('test@example.com');
    expect($usuario->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when email address is unchanged', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario);

    $respuesta = Volt::test('settings.profile')
        ->set('name', 'Test User')
        ->set('email', $usuario->email)
        ->call('updateProfileInformation');

    $respuesta->assertHasNoErrors();

    expect($usuario->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario);

    $respuesta = Volt::test('settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser');

    $respuesta
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($usuario->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario);

    $respuesta = Volt::test('settings.delete-user-form')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $respuesta->assertHasErrors(['password']);

    expect($usuario->fresh())->not->toBeNull();
});
