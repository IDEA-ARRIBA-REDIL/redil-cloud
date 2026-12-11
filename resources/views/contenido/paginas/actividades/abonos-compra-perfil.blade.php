@php
    $compra = $registro['compra'];
    $inscripcion = $compra->inscripciones->first();
    $moneda = $compra->moneda?->nombre_corto ?? 'COP';
    $rutaCompra = route('carrito.abonoCarrito', ['compra' => $compra, 'actividad' => $actividad, 'primeraVez' => 0]);
@endphp

<section class="mb-5" aria-labelledby="resumen-compra-{{ $compra->id }}">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold text-primary mb-1" id="resumen-compra-{{ $compra->id }}">
                <i class="ti ti-receipt-2 me-1" aria-hidden="true"></i> Resumen de tu compra #{{ $compra->id }}
            </h5>
            <p class="mb-0">{{ $inscripcion?->nombreParticipante() ?? $compra->nombre_completo_comprador }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($inscripcion && $inscripcion->abono_cupo_reservado !== false && \App\Services\ImporteMonetario::comparar($registro['totalAprobado'], $compra->valor) >= 0)
                @include('contenido.paginas.actividades.documentos-inscripcion')
            @endif
            <a class="btn btn-sm btn-outline-primary" href="{{ $rutaCompra }}">Ver compra y abonos</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-sm-4">
            <div class="card border h-100">
                <div class="card-body p-3">
                    <small class="text-body-secondary">Valor total</small>
                    <strong class="d-block">{{ Number::currency($compra->valor, $moneda) }}</strong>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card border h-100">
                <div class="card-body p-3">
                    <small class="text-body-secondary">Pagos aprobados</small>
                    <strong class="d-block">{{ Number::currency($registro['totalAprobado'], $moneda) }}</strong>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card border h-100">
                <div class="card-body p-3">
                    <small class="text-body-secondary">Saldo pendiente</small>
                    <strong class="d-block">{{ Number::currency(max(0, $compra->valor - $registro['totalAprobado']), $moneda) }}</strong>
                </div>
            </div>
        </div>
    </div>

    @include('contenido.paginas.actividades.abonos-historial-pagos', [
        'pagos' => $registro['pagos'], 'pagosAprobados' => $registro['aprobados'], 'moneda' => $moneda, 'inscripcion' => $inscripcion,
    ])
</section>
