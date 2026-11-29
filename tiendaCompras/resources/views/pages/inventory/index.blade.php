<x-layouts.app>
    <div class="sidebar-layout">
        <div class="settings-heading">
            <flux:heading size="xl" level="1">Escanear inventario</flux:heading>
            <flux:subheading size="lg" class="mb-6">Escanea o escribe el código de barras para registrar entradas y salidas</flux:subheading>
            <flux:separator variant="subtle" />
        </div>

        <div class="card card__body stack">
            <div class="form-actions form-actions--between">
                <p class="text-sm text-muted">Usa la cámara del dispositivo o el campo manual.</p>
                <button type="button" id="start-camera" class="button button--outline">Iniciar cámara</button>
            </div>

            <div id="reader" class="scanner"></div>

            <form id="stock-form" method="POST" action="{{ route('inventory.adjust') }}" class="stack">
                @csrf

                <label class="field">
                    <span class="field__label">Código de barras</span>
                    <input type="text" id="barcode" name="barcode" required class="field__control"
                           placeholder="AZXXXXXXXXXXXXXXXX" />
                </label>

                <div class="settings-grid">
                    <label class="field">
                        <span class="field__label">Movimiento</span>
                        <select name="type" class="field__control">
                            <option value="in">Entrada</option>
                            <option value="out">Salida</option>
                        </select>
                    </label>

                    <label class="field">
                        <span class="field__label">Cantidad</span>
                        <input type="number" name="quantity" value="1" min="1" step="1" required class="field__control" />
                    </label>
                </div>

                <div class="form-actions form-actions--between">
                    <p id="scan-result" class="text-sm text-muted" role="status" aria-live="polite"></p>
                    <button type="submit" class="button button--primary">Aplicar movimiento</button>
                </div>
            </form>
        </div>

        <div class="settings-heading">
            <flux:heading size="lg" level="2">Últimos movimientos</flux:heading>
            <flux:separator variant="subtle" />
        </div>

        @if ($movimientos->isEmpty())
            <div class="card text-center text-sm text-muted">
                Todavía no se han registrado movimientos.
            </div>
        @else
            <div class="card card__body stack--tight">
                @foreach ($movimientos as $movimiento)
                    <div class="form-actions form-actions--between">
                        <span class="text-sm text-body">
                            @if ($movimiento->type === \App\Enums\MovementType::In)
                                Entrada
                            @else
                                Salida
                            @endif
                            · {{ $movimiento->quantity }} unidad(es)
                            · {{ $movimiento->batch->product->name }}
                        </span>
                        <span class="text-xs text-muted">
                            {{ $movimiento->batch->batch_number }} · {{ $movimiento->created_at->format('d/m/Y H:i') }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @push('scripts')
        <script src="https://unpkg.com/html5-qrcode" defer></script>
    @endpush
</x-layouts.app>

