<x-layouts.app>
    <div class="sidebar-layout">
        <div class="settings-heading">
            <flux:heading size="xl" level="1">Editar producto</flux:heading>
            <flux:subheading size="lg" class="mb-6">{{ $producto->name }}</flux:subheading>
            <flux:separator variant="subtle" />
        </div>

        <div class="card card__body">
            <x-forms.product-form
                :accion="route('products.update', $producto)"
                metodo="PUT"
                :producto="$producto"
                :categorias="$categorias"
                texto-boton="Guardar cambios"
            />
        </div>
    </div>
</x-layouts.app>
