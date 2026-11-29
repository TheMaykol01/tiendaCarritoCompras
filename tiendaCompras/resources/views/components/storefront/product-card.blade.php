@props([
    'producto',
    'indice' => null,
    'destacado' => false,
])

@php($stockDisponible = (int) ($producto->available_stock ?? 0))

<article
    @class(['product-card', 'product-card--featured' => $destacado])
    data-product-id="{{ $producto->id }}"
    data-product-name="{{ $producto->name }}"
    data-product-price="{{ $producto->price }}"
    data-product-category="{{ $producto->category->name }}"
>
    <div class="product-card__media">
        <span class="product-card__tag">
            <span class="product-card__tag-dot" aria-hidden="true"></span>
            {{ $producto->category->name }}
        </span>

        <x-product-icon :icono="$producto->category->icon" />

        @if ($indice !== null)
            <span class="product-card__index" aria-hidden="true">{{ str_pad((string) $indice, 2, '0', STR_PAD_LEFT) }}</span>
        @endif
    </div>

    <div class="product-card__body">
        <div class="product-card__head">
            <h3 class="product-card__name">{{ $producto->name }}</h3>
            <p class="product-card__price">${{ number_format($producto->price, 2) }}</p>
        </div>

        <p class="product-card__desc">{{ $producto->description }}</p>

        <div class="product-card__meta">
            <p @class([
                'product-card__stock',
                'product-card__stock--low' => $stockDisponible > 0 && $stockDisponible <= 5,
                'product-card__stock--out' => $stockDisponible === 0,
            ])>
                @if ($stockDisponible === 0)
                    Sin unidades disponibles
                @else
                    {{ trans_choice('{1} :count unidad disponible|[2,*] :count unidades disponibles', $stockDisponible, ['count' => $stockDisponible]) }}
                @endif
            </p>
            <span class="product-card__sku">{{ $producto->sku }}</span>
        </div>

        @if ($stockDisponible === 0)
            <button type="button" disabled class="btn btn--dark btn--block btn--small product-card__cta">
                Sin inventario
            </button>
        @elseif (auth()->check())
            <button type="button" data-add-to-cart="{{ $producto->id }}" class="btn btn--dark btn--block btn--small product-card__cta">
                Agregar al carrito
            </button>
        @else
            <a href="{{ route('login') }}" class="btn btn--dark btn--block btn--small product-card__cta">
                Inicia sesión para comprar
            </a>
        @endif
    </div>
</article>
