@props([
    'titulo',
    'descripcion',
])

<div class="stack stack--tight text-center">
    <h1 class="text-strong">{{ $titulo }}</h1>
    <p class="text-center text-sm text-muted">{{ $descripcion }}</p>
</div>
