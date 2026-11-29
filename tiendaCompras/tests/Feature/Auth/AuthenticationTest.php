<?php

use App\Models\User;
use Livewire\Volt\Volt as LivewireVolt;

test('login screen can be rendered', function () {
    $respuesta = $this->get('/login');

    $respuesta->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $usuario = User::factory()->create();

    $respuesta = LivewireVolt::test('auth.login')
        ->set('email', $usuario->email)
        ->set('password', 'password')
        ->call('login');

    $respuesta
        ->assertHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertAuthenticated();
});

test('users can not authenticate with invalid password', function () {
    $usuario = User::factory()->create();

    $this->post('/login', [
        'email' => $usuario->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $usuario = User::factory()->create();

    $respuesta = $this->actingAs($usuario)->post('/logout');

    $this->assertGuest();
    $respuesta->assertRedirect('/');
});

test('authenticated customers are redirected home from the login screen', function () {
    $this->actingAs(User::factory()->create())
        ->get('/login')
        ->assertRedirect(route('home'));
});

test('authenticated administrators are redirected to the dashboard from the login screen', function () {
    $this->actingAs(User::factory()->administrator()->create())
        ->get('/login')
        ->assertRedirect(route('dashboard'));
});
