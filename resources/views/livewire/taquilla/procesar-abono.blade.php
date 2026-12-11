<div class="card">
    <div class="card-body">
        <h2 class="h5">Abono de {{ $inscrito->nombre(4) }}</h2>
        <p>{{ $actividad->nombre }} · {{ $categoria->nombre }}</p>
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach ($errors->all() as $mensaje)<div>{{ $mensaje }}</div>@endforeach
            </div>
        @endif
        <dl class="row">
            <dt class="col-sm-6">Pagos aprobados</dt><dd class="col-sm-6">{{ Number::currency($limites['aprobado'], $moneda->nombre_corto) }}</dd>
            <dt class="col-sm-6">Saldo pendiente</dt><dd class="col-sm-6">{{ Number::currency($limites['saldo'], $moneda->nombre_corto) }}</dd>
            @if ($limites['minimo'] > 0)
                <dt class="col-sm-6">{{ $limites['final'] ? 'Saldo completo a pagar hoy' : 'Mínimo acumulado de hoy' }}</dt>
                <dd class="col-sm-6">{{ Number::currency($limites['minimo'], $moneda->nombre_corto) }}</dd>
            @endif
        </dl>
        @if ($limites['verificacion'] > 0)
            <div class="alert alert-warning" role="status">
                Hay {{ Number::currency($limites['verificacion'], $moneda->nombre_corto) }} en verificación.
                Disponible {{ Number::currency($limites['disponible'], $moneda->nombre_corto) }}.
            </div>
        @endif
        @if ($limites['abierto'] && $limites['disponible'] > 0 && (!$limites['final'] || $limites['verificacion'] <= 0))
            @if (!$compraActual)
                @foreach ($actividad->camposAdicionales as $campo)
                    <label class="form-label d-block mb-3">{{ $campo->nombre }}
                        <input class="form-control" wire:model="camposAdicionales.{{ $campo->id }}">
                    </label>
                @endforeach
                @include('contenido.paginas.actividades.abonos-campos-formulario', ['wire' => true])
            @endif
            <form wire:submit="anadirPago" class="row g-2 align-items-end">
                <div class="col-md">
                    <label class="form-label" for="taquilla-abono-valor">Importe</label>
                    <input id="taquilla-abono-valor" class="form-control" wire:model="nuevoPagoValor" type="number" min="0.01" step="0.01" required>
                </div>
                <div class="col-md">
                    <label class="form-label" for="taquilla-abono-medio">Medio de pago</label>
                    <select class="form-select" id="taquilla-abono-medio" wire:model.live="nuevoPagoTipoId" required>
                        <option value="">Selecciona</option>
                        @foreach ($tiposPagoDisponibles as $tipo)<option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>@endforeach
                    </select>
                </div>
                @if ($tiposPagoDisponibles->find($nuevoPagoTipoId)?->codigo_datafono)
                    <div class="col-md">
                        <label class="form-label" for="taquilla-abono-voucher">Código del comprobante</label>
                        <input id="taquilla-abono-voucher" class="form-control" wire:model="nuevoPagoVoucher" required>
                    </div>
                @endif
                <div class="col-auto"><button class="btn btn-outline-primary" type="submit" wire:loading.attr="disabled">Agregar pago</button></div>
            </form>
            @if ($pagos)
                <ul class="list-group my-3">
                    @foreach ($pagos as $indice => $pago)
                        <li class="list-group-item d-flex justify-content-between" wire:key="taquilla-abono-{{ $indice }}">
                            {{ $pago['nombre'] }} · {{ Number::currency($pago['valor'], $moneda->nombre_corto) }}
                            <button class="btn btn-sm btn-outline-secondary" type="button" wire:click="quitarPago({{ $indice }})">Quitar</button>
                        </li>
                    @endforeach
                </ul>
                <button class="btn btn-primary" type="button" wire:click="confirmarAbono" wire:loading.attr="disabled">Confirmar abono</button>
            @endif
        @elseif ($limites['saldo'] <= 0)
            <p>El saldo está cubierto.</p>
        @elseif (!$limites['abierto'])
            <p>El plazo para abonar está cerrado.</p>
        @endif
    </div>
</div>
