
@php
    $esAdministrador = false;
    if (auth()->user() && auth()->user()->is_admin) {
        $esAdministrador = true;
    }

    $tituloPlataforma = 'Tienda';
    $elementosPlataforma = [
        [
            'icono' => 'shopping-bag',
            'nombre' => 'Tienda',
            'ruta' => route('home'),
            'actual' => request()->routeIs('home'),
            'enlace' => route('home'),
        ],
    ];
    $rutaMarca = route('home');

    if ($esAdministrador) {
        $tituloPlataforma = 'Plataforma';
        $elementosPlataforma = [
            [
                'icono' => 'home',
                'nombre' => 'Panel',
                'ruta' => route('dashboard'),
                'actual' => request()->routeIs('dashboard'),
                'enlace' => route('dashboard'),
            ],
            [
                'icono' => 'folder-git-2',
                'nombre' => 'Productos',
                'ruta' => route('products.index'),
                'actual' => request()->routeIs('products.*'),
                'enlace' => route('products.index'),
            ],
            [
                'icono' => 'layout-grid',
                'nombre' => 'Categorías',
                'ruta' => route('categories.index'),
                'actual' => request()->routeIs('categories.*'),
                'enlace' => route('categories.index'),
            ],
            [
                'icono' => 'archive-box',
                'nombre' => 'Lotes',
                'ruta' => route('batches.index'),
                'actual' => request()->routeIs('batches.*'),
                'enlace' => route('batches.index'),
            ],
            [
                'icono' => 'qr-code',
                'nombre' => 'Inventario',
                'ruta' => route('inventory.index'),
                'actual' => request()->routeIs('inventory.*'),
                'enlace' => route('inventory.index'),
            ],
        ];
        $rutaMarca = route('dashboard');
    }

    $grupos = [
        'plataforma' => [
            'titulo' => $tituloPlataforma,
            'elementos' => $elementosPlataforma,
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="es" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="app-body">
        <flux:sidebar sticky stashable class="border-r border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <a href="{{ $rutaMarca }}" class="sidebar-layout__brand" wire:navigate>
                <x-app-logo class="sidebar-layout__logo" href="#"></x-app-logo>
            </a>

            <flux:navlist variant="outline">
                @foreach ($grupos as $grupo)
                    <flux:navlist.group :heading="$grupo['titulo']" class="grid">
                        @foreach ($grupo['elementos'] as $elemento)
                            <flux:navlist.item :icon="$elemento['icono']" :href="$elemento['enlace']" :current="$elemento['actual']" wire:navigate>{{ $elemento['nombre'] }}</flux:navlist.item>
                        @endforeach
                    </flux:navlist.group>
                @endforeach
            </flux:navlist>

            <flux:spacer />

            <!-- Desktop User Menu -->
            <flux:dropdown position="bottom" align="start">
                <flux:profile
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevrons-up-down"
                />

                <flux:menu class="w-[220px]">
                    <flux:menu.radio.group>
                        <div class="text-sm">
                            <div class="user-card">
                                <span class="avatar">
                                    <span>
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="user-card__info">
                                    <span class="user-card__name">{{ auth()->user()->name }}</span>
                                    <span class="user-card__email">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item href="{{ route('settings.profile') }}" icon="cog" wire:navigate>Ajustes</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            Cerrar sesión
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="text-sm">
                            <div class="user-card">
                                <span class="avatar">
                                    <span>
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="user-card__info">
                                    <span class="user-card__name">{{ auth()->user()->name }}</span>
                                    <span class="user-card__email">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item href="{{ route('settings.profile') }}" icon="cog" wire:navigate>Ajustes</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            Cerrar sesión
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        <x-confirmation-dialog />

        @stack('scripts')
        @fluxScripts
    </body>
</html>
