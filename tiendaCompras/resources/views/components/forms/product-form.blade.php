@props([
    'accion',
    'metodo' => 'POST',
    'producto' => null,
    'categorias' => [],
    'textoBoton' => 'Guardar',
])

<form method="POST" action="{{ $accion }}" class="stack">
    @csrf
    @if ($metodo !== 'POST')
        @method($metodo)
    @endif

    <div class="stack--tight">
        @error('name')
            <p class="text-danger text-sm">{{ $message }}</p>
        @enderror
        <label class="field">
            <span class="field__label">Nombre</span>
            <input
                type="text"
                name="name"
                value="{{ old('name', $producto?->name) }}"
                required
                maxlength="255"
                placeholder="Laptop Aura Pro 14"
                class="field__control"
            />
        </label>
    </div>

    <div class="settings-grid">
        <div class="stack--tight">
            @error('sku')
                <p class="text-danger text-sm">{{ $message }}</p>
            @enderror
            <label class="field">
                <span class="field__label">SKU</span>
                <input
                    type="text"
                    name="sku"
                    value="{{ old('sku', $producto?->sku) }}"
                    required
                    maxlength="255"
                    placeholder="CTM-LAP-001"
                    class="field__control"
                />
            </label>
        </div>

        <div class="stack--tight">
            @error('category_id')
                <p class="text-danger text-sm">{{ $message }}</p>
            @enderror
            <label class="field">
                <span class="field__label">Categoría</span>
                <select name="category_id" required class="field__control">
                    <option value="" disabled @selected(! old('category_id', $producto?->category_id))>Elegir categoría…</option>
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id }}" @selected(old('category_id', $producto?->category_id) == $categoria->id)>
                            {{ $categoria->name }}
                        </option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="stack--tight">
            @error('price')
                <p class="text-danger text-sm">{{ $message }}</p>
            @enderror
            <label class="field">
                <span class="field__label">Precio (USD)</span>
                <input
                    type="number"
                    name="price"
                    value="{{ old('price', $producto?->price) }}"
                    required
                    step="0.01"
                    min="0"
                    placeholder="1299.00"
                    class="field__control"
                />
            </label>
        </div>
    </div>

    @if ($producto === null)
        <div class="stack--tight">
            @error('initial_quantity')
                <p class="text-danger text-sm">{{ $message }}</p>
            @enderror
            <label class="field">
                <span class="field__label">Unidades disponibles</span>
                <input
                    type="number"
                    name="initial_quantity"
                    value="{{ old('initial_quantity', 10) }}"
                    required
                    step="1"
                    min="0"
                    placeholder="10"
                    class="field__control"
                />
                <span class="text-xs text-muted">Se guarda como el primer lote del producto, con su código de barras.</span>
            </label>
        </div>
    @else
        <div class="stack--tight">
            <span class="field__label">Unidades disponibles</span>
            <p class="text-strong">{{ (int) ($producto->available_stock ?? 0) }} unidad(es)</p>
            <span class="text-xs text-muted">
                El inventario se ajusta desde la ficha del producto o en
                <a href="{{ route('batches.index') }}" class="link link--tight">Inventario</a>.
            </span>
        </div>
    @endif

    <label class="field">
        <span class="field__label">Descripción</span>
        <textarea
            name="description"
            rows="3"
            maxlength="1000"
            placeholder="Opcional: detalles del producto"
            class="field__control"
        >{{ old('description', $producto?->description) }}</textarea>
    </label>

    <label class="fieldset__option">
        <input type="hidden" name="is_active" value="0" />
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $producto?->is_active ?? true)) class="mt-1" />
        <span class="text-sm text-body">Visible en la tienda pública</span>
    </label>

    <div class="form-actions">
        <a href="{{ route('products.index') }}" class="button button--outline">Cancelar</a>
        <button type="submit" class="button button--primary">{{ $textoBoton }}</button>
    </div>
</form>
