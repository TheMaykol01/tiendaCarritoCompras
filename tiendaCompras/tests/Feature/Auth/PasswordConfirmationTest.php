<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('confirm password screen can be rendered', function () {
    $usuario = User::factory()->create();

    $respuesta = $this->actingAs($usuario)->get('/confirm-password');

    $respuesta->assertStatus(200);
});

test('password can be confirmed', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario);

    $respuesta = Volt::test('auth.confirm-password')
        ->set('password', 'password')
        ->call('confirmPassword');

    $respuesta
        ->assertHasNoErrors()
        ->assertRedirect(route('home'));
});

test('password is not confirmed with invalid password', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario);

    $respuesta = Volt::test('auth.confirm-password')
        ->set('password', 'wrong-password')
        ->call('confirmPassword');

    $respuesta->assertHasErrors(['password']);
});
