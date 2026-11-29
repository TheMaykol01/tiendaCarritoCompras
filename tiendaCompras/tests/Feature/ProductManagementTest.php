<?php

use App\Enums\MovementType;
use App\Models\Category;
use App\Models\InventoryLog;
use App\Models\Product;
use App\Models\User;

it('lists every product for authenticated users', function (): void {
    $usuario = User::factory()->administrator()->create();
    $producto = Product::factory()->create(['name' => 'Laptop Aura Pro']);
    $producto->batches()->create(['quantity' => 12]);

    $this->actingAs($usuario)
        ->get(route('products.index'))
        ->assertOk()
        ->assertSee($producto->name)
        ->assertSee($producto->sku)
        ->assertSee('12 unidad(es)')
        ->assertSee('En stock')
        ->assertSee('+ Entrada')
        ->assertSee('name="quantity"', escape: false);
});

it('flags a product with few units on the product list', function (): void {
    $usuario = User::factory()->administrator()->create();
    $producto = Product::factory()->create();
    $producto->batches()->create(['quantity' => 3]);

    $this->actingAs($usuario)
        ->get(route('products.index'))
        ->assertOk()
        ->assertSee('3 unidad(es)')
        ->assertSee('Pocas existencias');
});

it('flags a product without units on the product list', function (): void {
    $usuario = User::factory()->administrator()->create();
    $producto = Product::factory()->create();

    $this->actingAs($usuario)
        ->get(route('products.index'))
        ->assertOk()
        ->assertSee('0 unidad(es)')
        ->assertSee('Sin existencias');
});

it('redirects guests to the login page', function (): void {
    $this->get(route('products.index'))->assertRedirect(route('login'));
});

it('blocks non administrators from the admin screens', function (): void {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->get(route('products.index'))
        ->assertForbidden();

    $this->actingAs($usuario)
        ->get(route('inventory.index'))
        ->assertForbidden();
});

it('lets administrators open the admin screens', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('products.index'))
        ->assertOk();
});

it('creates a product linked to its category with a generated slug', function (): void {
    $usuario = User::factory()->administrator()->create();
    $categoria = Category::factory()->create(['name' => 'Computación', 'slug' => 'computacion']);

    $this->actingAs($usuario)
        ->post(route('products.store'), [
            'name' => 'Monitor Gamer 27"',
            'sku' => 'CTM-MON-009',
            'category_id' => $categoria->id,
            'price' => '349.50',
            'initial_quantity' => 12,
            'description' => 'Panel IPS de 165 Hz.',
            'is_active' => '1',
        ])
        ->assertRedirect(route('products.index'));

    $producto = Product::query()->where('sku', 'CTM-MON-009')->firstOrFail();

    expect($producto->slug)->toBe('monitor-gamer-27')
        ->and($producto->category_id)->toBe($categoria->id)
        ->and($producto->category->name)->toBe('Computación')
        ->and($producto->is_active)->toBeTrue()
        ->and((int) $producto->batches()->sum('quantity'))->toBe(12);
});

it('rejects a negative amount of units', function (): void {
    $usuario = User::factory()->administrator()->create();
    $categoria = Category::factory()->create();

    $this->actingAs($usuario)
        ->from(route('products.create'))
        ->post(route('products.store'), [
            'name' => 'Mouse Gamer',
            'sku' => 'CTM-MOU-010',
            'category_id' => $categoria->id,
            'price' => '49.90',
            'initial_quantity' => -5,
        ])
        ->assertSessionHasErrors('initial_quantity');

    expect(Product::query()->where('sku', 'CTM-MOU-010')->exists())->toBeFalse();
});

it('rejects a duplicate sku', function (): void {
    $usuario = User::factory()->administrator()->create();
    Product::factory()->create(['sku' => 'CTM-DUP-001']);

    $this->actingAs($usuario)
        ->from(route('products.create'))
        ->post(route('products.store'), [
            'name' => 'Producto duplicado',
            'sku' => 'CTM-DUP-001',
            'category_id' => Category::factory()->create()->id,
            'price' => '10.00',
            'initial_quantity' => 1,
        ])
        ->assertSessionHasErrors('sku');

    expect(Product::query()->where('sku', 'CTM-DUP-001')->count())->toBe(1);
});

it('updates an existing product', function (): void {
    $usuario = User::factory()->administrator()->create();
    $producto = Product::factory()->create(['name' => 'Nombre viejo']);

    $this->actingAs($usuario)
        ->put(route('products.update', $producto), [
            'name' => 'Nombre nuevo',
            'sku' => $producto->sku,
            'category_id' => $producto->category_id,
            'price' => '99.99',
            'is_active' => '1',
        ])
        ->assertRedirect(route('products.index'));

    expect($producto->fresh())
        ->name->toBe('Nombre nuevo')
        ->price->toBe('99.99');
});

it('deletes a product', function (): void {
    $usuario = User::factory()->administrator()->create();
    $producto = Product::factory()->create();

    $this->actingAs($usuario)
        ->delete(route('products.destroy', $producto))
        ->assertRedirect(route('products.index'));

    expect(Product::find($producto->id))->toBeNull();
});

it('shows only active products in the public storefront', function (): void {
    Product::factory()->create(['name' => 'Visible en tienda', 'is_active' => true]);
    Product::factory()->create(['name' => 'Oculto en tienda', 'is_active' => false]);

    $this->get(route('catalog'))
        ->assertOk()
        ->assertSee('Visible en tienda')
        ->assertDontSee('Oculto en tienda');
});

it('derives storefront availability from the product batches', function (): void {
    $productoConExistencias = Product::factory()->create(['name' => 'Con existencias']);
    $productoConExistencias->batches()->create(['quantity' => 5]);

    Product::factory()->create(['name' => 'Agotado']);

    $this->get(route('catalog'))
        ->assertOk()
        ->assertSee('Con existencias')
        ->assertSee('Agotado')
        ->assertSee('Inicia sesión para comprar')
        ->assertDontSee('Agregar al carrito')
        ->assertSee('Sin inventario');
});

it('shows the add-to-cart button to authenticated customers', function (): void {
    $producto = Product::factory()->create(['name' => 'Con existencias']);
    $producto->batches()->create(['quantity' => 5]);

    $this->actingAs(User::factory()->create())
        ->get(route('catalog'))
        ->assertOk()
        ->assertSee('Agregar al carrito')
        ->assertDontSee('Inicia sesión para comprar');
});

it('shows how many units are available in the public storefront', function (): void {
    $productoUnico = Product::factory()->create();
    $productoUnico->batches()->create(['quantity' => 1]);

    $productoMultiple = Product::factory()->create();
    $productoMultiple->batches()->create(['quantity' => 12]);

    Product::factory()->create();

    $this->get(route('catalog'))
        ->assertOk()
        ->assertSee('1 unidad disponible')
        ->assertSee('12 unidades disponibles')
        ->assertSee('Sin unidades disponibles');
});

it('adds units from the product card and records the movement', function (): void {
    $usuario = User::factory()->administrator()->create();
    $producto = Product::factory()->create();

    $this->actingAs($usuario)
        ->from(route('products.index'))
        ->post(route('products.stock', $producto), ['type' => 'in', 'quantity' => 6])
        ->assertRedirect(route('products.index'));

    expect((int) $producto->batches()->sum('quantity'))->toBe(6);

    $registro = InventoryLog::firstOrFail();
    expect($registro->type)->toBe(MovementType::In)
        ->and($registro->quantity)->toBe(6);
});

it('refuses to remove more units than the product has', function (): void {
    $usuario = User::factory()->administrator()->create();
    $producto = Product::factory()->create();
    $producto->batches()->create(['quantity' => 2]);

    $this->actingAs($usuario)
        ->from(route('products.index'))
        ->post(route('products.stock', $producto), ['type' => 'out', 'quantity' => 9])
        ->assertSessionHasErrors('quantity');

    expect((int) $producto->batches()->sum('quantity'))->toBe(2)
        ->and(InventoryLog::count())->toBe(0);
});
