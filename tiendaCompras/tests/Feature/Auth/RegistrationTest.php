<?php

use Livewire\Volt\Volt;

test('registration screen can be rendered', function () {
    $respuesta = $this->get('/register');

    $respuesta->assertStatus(200);
});

test('new users can register', function () {
    $respuesta = Volt::test('auth.register')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('register');

    $respuesta
        ->assertHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertAuthenticated();
});
