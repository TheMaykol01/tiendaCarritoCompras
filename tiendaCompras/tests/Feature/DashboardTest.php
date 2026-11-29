<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->get('/personal/dashboard')
        ->assertRedirect('/login');
});

test('administrators can visit the dashboard', function () {
    $usuario = User::factory()->administrator()->create();

    $this->actingAs($usuario)
        ->get('/personal/dashboard')
        ->assertOk();
});

test('customers cannot visit the dashboard', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->get('/personal/dashboard')
        ->assertForbidden();
});

test('administrators with an unverified email are sent to email verification', function () {
    $usuario = User::factory()->administrator()->unverified()->create();

    $this->actingAs($usuario)
        ->get('/personal/dashboard')
        ->assertRedirect(route('verification.notice'));
});

test('the old dashboard url no longer exposes the panel', function () {
    $usuario = User::factory()->administrator()->create();

    $this->actingAs($usuario)
        ->get('/dashboard')
        ->assertNotFound();
});
