@props([
    'icono' => 'phone',
])

<svg
    {{ $attributes->class(['product-card__icon']) }}
    fill="none"
    stroke="currentColor"
    stroke-width="1.5"
    viewBox="0 0 24 24"
    aria-hidden="true"
>{!! match ($icono) {
    'laptop' => '<path d="M6 5.5h12v10H6z"/><path d="M3.5 18.5h17"/>',
    'keyboard' => '<rect x="3" y="7" width="18" height="10" rx="1.5"/><path d="M7 11h.01M11 11h.01M15 11h.01M8 14h8"/>',
    'mouse' => '<rect x="7" y="3.5" width="10" height="17" rx="5"/><path d="M12 7v3"/>',
    'headphones' => '<path d="M4 13c0-4.4 3.6-8 8-8s8 3.6 8 8"/><rect x="3" y="13" width="4" height="6" rx="1.5"/><rect x="17" y="13" width="4" height="6" rx="1.5"/>',
    'speaker' => '<rect x="6" y="3.5" width="12" height="17" rx="2"/><circle cx="12" cy="14" r="3"/><circle cx="12" cy="7.5" r="1"/>',
    'watch' => '<circle cx="12" cy="12" r="4.5"/><path d="M9 4.5h6l.5 3M15 19.5H9l-.5-3"/>',
    'camera' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="m9 7 1.2-2.5h3.6L15 7"/><circle cx="12" cy="13" r="3.5"/>',
    default => '<rect x="7" y="3" width="10" height="18" rx="2.5"/><path d="M11 17.5h2"/>',
} !!}</svg>
