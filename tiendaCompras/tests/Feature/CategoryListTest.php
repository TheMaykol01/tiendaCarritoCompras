<?php

use App\Models\Category;
use App\Models\User;

it('lists root categories with their children for authenticated users', function (): void {
    $usuario = User::factory()->administrator()->create();

    $categoriaPadre = Category::factory()->create(['name' => 'Electrónica', 'slug' => 'electronica']);
    $categoriaHija = Category::factory()->create(['name' => 'Teléfonos', 'slug' => 'telefonos', 'parent_id' => $categoriaPadre->id]);

    $this->actingAs($usuario)
        ->get(route('categories.index'))
        ->assertOk()
        ->assertSee('Electrónica')
        ->assertSee('Teléfonos');
});

it('redirects guests to the login page', function (): void {
    $this->get(route('categories.index'))
        ->assertRedirect(route('login'));
});
