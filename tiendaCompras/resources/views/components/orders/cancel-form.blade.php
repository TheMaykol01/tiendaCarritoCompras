@props([
    'pedido',
    'etiqueta' => 'Cancelar pedido',
    'claseBoton' => 'btn btn--danger btn--block',
])

<form
    method="POST"
    action="{{ route('orders.cancel', $pedido) }}"
    {{ $attributes }}
    data-confirm-submit
    data-confirm-title="Cancelar pedido #{{ $pedido->id }}"
    data-confirm-message="Repondremos el stock de sus productos y el pedido quedará sin efecto."
    data-confirm-accept="Sí, cancelar pedido"
    data-confirm-danger="true"
>
    @csrf
    @method('PATCH')

    <button type="submit" class="{{ $claseBoton }}">
        {{ $etiqueta }}
    </button>
</form>
