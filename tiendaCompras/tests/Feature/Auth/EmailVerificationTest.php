<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;

test('email verification screen can be rendered', function () {
    $usuario = User::factory()->unverified()->create();

    $respuesta = $this->actingAs($usuario)->get('/verify-email');

    $respuesta->assertStatus(200);
});

test('email can be verified', function () {
    $usuario = User::factory()->unverified()->create();

    Event::fake();

    $urlVerificacion = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $usuario->id, 'hash' => sha1($usuario->email)]
    );

    $respuesta = $this->actingAs($usuario)->get($urlVerificacion);

    Event::assertDispatched(Verified::class);

    expect($usuario->fresh()->hasVerifiedEmail())->toBeTrue();
    $respuesta->assertRedirect(route('home').'?verified=1');
});

test('email is not verified with invalid hash', function () {
    $usuario = User::factory()->unverified()->create();

    $urlVerificacion = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $usuario->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($usuario)->get($urlVerificacion);

    expect($usuario->fresh()->hasVerifiedEmail())->toBeFalse();
});
