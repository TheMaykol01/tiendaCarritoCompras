<x-layouts.app>
    <div class="sidebar-layout">
        <div class="settings-heading">
            <flux:heading size="xl" level="1">Productos</flux:heading>
            <flux:subheading size="lg" class="mb-6">Alta, edición y baja del catálogo de la tienda</flux:subheading>
            <flux:separator variant="subtle" />
        </div>

        @if (session('status'))
            <div class="card text-success">{{ session('status') }}</div>
        @endif

        @error('quantity')
            <div class="card text-danger text-sm">{{ $message }}</div>
        @enderror

        <div class="form-actions form-actions--between">
            <p class="text-sm text-muted">{{ $productos->total() }} producto(s) en el catálogo</p>
            <a href="{{ route('products.create') }}" class="button button--primary">Agregar producto</a>
        </div>

        @if ($productos->isEmpty())
            <div class="card text-center text-sm text-muted">
                Aún no hay productos en el catálogo.
            </div>
        @else
            <div class="settings-grid">
                @foreach ($productos as $producto)
                    @php($stockDisponible = (int) ($producto->available_stock ?? 0))
                    <article class="card card__body stack--tight">
                        <div class="form-actions form-actions--between">
                            <h2 class="text-strong">{{ $producto->name }}</h2>
                            <span @class([
                                'text-xs',
                                'text-success' => $producto->is_active,
                                'text-muted' => ! $producto->is_active,
                            ])>
                                @if ($producto->is_active)
                                    Activo
                                @else
                                    Inactivo
                                @endif
                            </span>
                        </div>

                        <p class="text-sm text-muted">{{ $producto->category->name }} · {{ $producto->sku }}</p>
                        <p class="text-strong">${{ number_format($producto->price, 2) }}</p>

                        <div class="form-actions form-actions--between">
                            <span class="text-strong">{{ $stockDisponible }} unidad(es)</span>
                            <span @class([
                                'text-xs',
                                'text-success' => $stockDisponible > 5,
                                'text-danger' => $stockDisponible === 0,
                            ])>
                                {{ match (true) {
                                    $stockDisponible === 0 => 'Sin existencias',
                                    $stockDisponible <= 5 => 'Pocas existencias',
                                    default => 'En stock',
                                } }}
                            </span>
                        </div>

                        <form method="POST" action="{{ route('products.stock', $producto) }}" class="form-actions">
                            @csrf
                            <label class="sr-only" for="units-{{ $producto->id }}">Unidades a mover</label>
                            <input
                                id="units-{{ $producto->id }}"
                                type="number"
                                name="quantity"
                                value="1"
                                min="1"
                                step="1"
                                required
                                class="field__control field__control--units"
                            />
                            <button type="submit" name="type" value="in" class="button button--outline button--compact">
                                + Entrada
                            </button>
                            <button type="submit" name="type" value="out" class="button button--outline button--compact">
                                &minus; Salida
                            </button>
                        </form>

                        <div class="form-actions form-actions--between">
                            <a href="{{ route('products.edit', $producto) }}" class="button button--outline button--compact">Editar</a>

                            <form method="POST" action="{{ route('products.destroy', $producto) }}"
                                  onsubmit="return confirm('¿Eliminar {{ $producto->name }} del catálogo?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button button--danger button--compact">Eliminar</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            <div>{{ $productos->links() }}</div>
        @endif
    </div>
</x-layouts.app>
