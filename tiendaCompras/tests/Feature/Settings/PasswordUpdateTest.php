<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;

test('password can be updated', function () {
    $usuario = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($usuario);

    $respuesta = Volt::test('settings.password')
        ->set('current_password', 'password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('updatePassword');

    $respuesta->assertHasNoErrors();

    expect(Hash::check('new-password', $usuario->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $usuario = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($usuario);

    $respuesta = Volt::test('settings.password')
        ->set('current_password', 'wrong-password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('updatePassword');

    $respuesta->assertHasErrors(['current_password']);
});
