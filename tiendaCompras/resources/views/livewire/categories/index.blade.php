<?php

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Volt\Component;

new class extends Component {
    /**
     * The active categories to display.
     *
     * @var Collection<int, Category>
     */
    public Collection $categorias;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->categorias = Category::query()
            ->with('children')
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get();
    }
}; ?>

<div>
    <div class="settings-heading">
        <flux:heading size="xl" level="1">Categorías</flux:heading>
        <flux:subheading size="lg" class="mb-6">Catálogo de categorías del producto</flux:subheading>
        <flux:separator variant="subtle" />
    </div>

    @if ($categorias->isEmpty())
        <div class="card text-center text-sm text-muted">
            No hay categorías registradas.
        </div>
    @else
        <div class="settings-grid">
            @foreach ($categorias as $categoria)
                <div class="card">
                    <div class="form-actions form-actions--between">
                        <h2 class="text-strong">{{ $categoria->name }}</h2>
                        <span class="text-xs text-muted">
                            @if ($categoria->is_active)
                                Activa
                            @else
                                Inactiva
                            @endif
                        </span>
                    </div>

                    @if ($categoria->description)
                        <p class="text-sm text-muted">{{ $categoria->description }}</p>
                    @endif

                    @if ($categoria->children->isNotEmpty())
                        <ul>
                            @foreach ($categoria->children as $subcategoria)
                                <li class="form-actions form-actions--between text-sm">
                                    <span>{{ $subcategoria->name }}</span>
                                    <span class="text-xs text-muted">
                                        @if ($subcategoria->is_active)
                                            Visible
                                        @else
                                            Oculta
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>