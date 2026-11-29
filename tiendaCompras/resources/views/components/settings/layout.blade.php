<div class="settings-layout">
    <div class="settings-layout__nav">
        <flux:navlist>
            <flux:navlist.item href="{{ route('settings.profile') }}" wire:navigate>Perfil</flux:navlist.item>
            <flux:navlist.item href="{{ route('settings.password') }}" wire:navigate>Contraseña</flux:navlist.item>
            <flux:navlist.item href="{{ route('settings.appearance') }}" wire:navigate>Apariencia</flux:navlist.item>
        </flux:navlist>
    </div>

    <flux:separator class="md:hidden" />

    <div class="settings-layout__content">
        <flux:heading>{{ $titulo ?? '' }}</flux:heading>
        <flux:subheading>{{ $subtitulo ?? '' }}</flux:subheading>

        <div class="settings-layout__slot">
            {{ $slot }}
        </div>
    </div>
</div>
