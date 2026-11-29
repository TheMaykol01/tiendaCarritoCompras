<x-storefront.layout titulo="Productos" descripcion="Catálogo CodeTechMarket: computación, audio, wearables, móviles y fotografía con stock real." activo="catalog">
    <header class="page-hero">
        <div class="container page-hero__inner">
            <p class="eyebrow">Catálogo / {{ $productos->count() }} referencias</p>
            <h1 class="page-title">Equipo para<br /><span>hacer cosas.</span></h1>
            <p class="page-hero__lead">
                Una selección corta de tecnología para trabajar, crear y escuchar.
                Filtra por especialidad o busca por nombre.
            </p>
        </div>
    </header>

    <section class="catalog-section" aria-labelledby="catalog-title">
        <div class="container">
            <h2 id="catalog-title" class="sr-only">Productos disponibles</h2>

            <div class="catalog-toolbar">
                <div id="category-chips" class="chip-list" aria-label="Filtrar por categoría">
                    <button type="button" data-category="" class="chip chip--active">Todo</button>

                    @foreach ($categorias as $categoria)
                        <button type="button" data-category="{{ $categoria->name }}" class="chip">{{ $categoria->name }}</button>
                    @endforeach
                </div>

                <label class="search">
                    <span class="sr-only">Buscar productos</span>
                    <svg class="search__icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input id="search-input" type="search" placeholder="Buscar en el catálogo…" class="search__input" />
                </label>
            </div>

            <div class="catalog-meta">
                <p id="catalog-count" class="catalog__count">{{ $productos->count() }} productos</p>
                <p>Precios en USD · Inventario actualizado</p>
            </div>

            <div id="product-grid" class="product-grid">
                @forelse ($productos as $producto)
                    <x-storefront.product-card :producto="$producto" :indice="$loop->iteration" />
                @empty
                    <p class="product-empty">No hay productos disponibles en este momento.</p>
                @endforelse
            </div>
        </div>
    </section>
</x-storefront.layout>
