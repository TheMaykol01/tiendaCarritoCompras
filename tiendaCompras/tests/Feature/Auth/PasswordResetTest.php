<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Livewire\Volt\Volt;

test('reset password link screen can be rendered', function () {
    $respuesta = $this->get('/forgot-password');

    $respuesta->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $usuario = User::factory()->create();

    Volt::test('auth.forgot-password')
        ->set('email', $usuario->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($usuario, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $usuario = User::factory()->create();

    Volt::test('auth.forgot-password')
        ->set('email', $usuario->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($usuario, ResetPassword::class, function ($notificacion) {
        $respuesta = $this->get('/reset-password/'.$notificacion->token);

        $respuesta->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $usuario = User::factory()->create();

    Volt::test('auth.forgot-password')
        ->set('email', $usuario->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($usuario, ResetPassword::class, function ($notificacion) use ($usuario) {
        $respuesta = Volt::test('auth.reset-password', ['token' => $notificacion->token])
            ->set('email', $usuario->email)
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->call('resetPassword');

        $respuesta
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});
