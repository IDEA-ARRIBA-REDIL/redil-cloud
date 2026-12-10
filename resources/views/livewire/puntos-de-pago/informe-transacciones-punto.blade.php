<div>
    <!-- Filtros de Búsqueda -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-start">
                @php
                    $hoy = \Carbon\Carbon::now()->format('Y-m-d');
                    $ayer = \Carbon\Carbon::yesterday()->format('Y-m-d');
                    $inicioMes = \Carbon\Carbon::now()->startOfMonth()->format('Y-m-d');
                    $finMes = \Carbon\Carbon::now()->endOfMonth()->format('Y-m-d');
                @endphp

                <!-- Rango de Fechas -->
                <div class="col-12 col-md-6">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label mb-0">Rango de fechas</label>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill"
                                wire:click="$set('fechaInicio', '{{ $hoy }}'); $set('fechaFin', '{{ $hoy }}')">Hoy</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill"
                                wire:click="$set('fechaInicio', '{{ $ayer }}'); $set('fechaFin', '{{ $ayer }}')">Ayer</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill"
                                wire:click="$set('fechaInicio', '{{ $inicioMes }}'); $set('fechaFin', '{{ $finMes }}')">Este Mes</button>
                        </div>
                    </div>
                    <div class="input-group">
                        <input type="date" wire:model.live="fechaInicio" class="form-control">
                        <span class="input-group-text">a</span>
                        <input type="date" wire:model.live="fechaFin" class="form-control">
                    </div>
                </div>

                <!-- Estado -->
                <div class="col-12 col-md-6">
                    <label class="form-label">Estado de Transacción</label>
                    <select wire:model.live="estadoTransaccion" class="form-select">
                        <option value="todos">Todas</option>
                        <option value="aprobada">Aprobadas</option>
                        <option value="anulada">Anuladas</option>
                        <option value="pendiente">Pendientes</option>
                    </select>
                </div>

                <!-- Selección de Cajas -->
                <div class="col-12 col-md-6">
                    <label class="form-label">Cajas</label>
                    <div wire:ignore>
                        <select id="selectCajas" class="select2 form-select" multiple>
                            @foreach($todasLasCajas as $caja)
                                <option value="{{ $caja->id }}" {{ in_array($caja->id, $cajasSeleccionadas) ? 'selected' : '' }}>
                                    {{ $caja->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @push('scripts')
                    <script>
                        document.addEventListener('livewire:initialized', () => {
                            const selectCajas = $('#selectCajas');

                            selectCajas.select2({
                                placeholder: 'Selecciona las cajas',
                                closeOnSelect: false,
                                width: '100%'
                            });

                            selectCajas.on('change', function () {
                                @this.set('cajasSeleccionadas', $(this).val());
                            });
                        });
                    </script>
                @endpush

                <!-- Botón Exportar -->
                <div class="col-12 col-md-6 d-flex align-items-end justify-content-md-end align-self-end">
                    <button wire:click="exportarExcel" wire:loading.attr="disabled" class="btn btn-success rounded-pill px-4">
                        <span wire:loading.remove wire:target="exportarExcel"><i class="ti ti-file-spreadsheet me-1"></i> Exportar a Excel</span>
                        <span wire:loading wire:target="exportarExcel"><i class="ti ti-loader ti-spin me-1"></i> Exportando...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- TARJETAS DE RESUMEN KPI -->
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 border-start border-4 border-primary shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="avatar avatar-md bg-label-primary rounded p-2">
                            <i class="ti ti-currency-dollar fs-3"></i>
                        </div>
                        <span class="badge bg-label-primary rounded-pill">Total Recaudado</span>
                    </div>
                    <h3 class="mb-1 mt-3 text-primary fw-bold">${{ number_format($totalIngresos, 0, ',', '.') }}</h3>
                    <small class="text-muted">Ventas acumuladas del rango</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 border-start border-4 border-info shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="avatar avatar-md bg-label-info rounded p-2">
                            <i class="ti ti-receipt fs-3"></i>
                        </div>
                        <span class="badge bg-label-info rounded-pill">Transacciones</span>
                    </div>
                    <h3 class="mb-1 mt-3 text-info fw-bold">{{ number_format($totalTransacciones, 0, ',', '.') }}</h3>
                    <small class="text-muted">Pagos registrados</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 border-start border-4 border-success shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="avatar avatar-md bg-label-success rounded p-2">
                            <i class="ti ti-cash fs-3"></i>
                        </div>
                        <span class="badge bg-label-success rounded-pill">Efectivo</span>
                    </div>
                    <h3 class="mb-1 mt-3 text-success fw-bold">${{ number_format($totalEfectivo, 0, ',', '.') }}</h3>
                    <small class="text-muted">Recaudado en dinero físico</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 border-start border-4 border-warning shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="avatar avatar-md bg-label-warning rounded p-2">
                            <i class="ti ti-credit-card fs-3"></i>
                        </div>
                        <span class="badge bg-label-warning rounded-pill">Datáfono / Otros</span>
                    </div>
                    <h3 class="mb-1 mt-3 text-warning fw-bold">${{ number_format($totalDatafono, 0, ',', '.') }}</h3>
                    <small class="text-muted">Pagos electrónicos y vouchers</small>
                </div>
            </div>
        </div>
    </div>

    <!-- SECCIÓN DE DESGLOSE POR CAJA Y MÉTODO DE PAGO -->
    <div class="row g-4 mb-4">
        <!-- Tarjeta Desglose por Caja -->
        <div class="col-12 col-lg-7">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between pb-0">
                    <div>
                        <h5 class="card-title mb-0 fw-semibold text-black"><i class="ti ti-chart-bar me-2 text-primary"></i>Recaudo por Caja</h5>
                        <small class="text-muted">Distribución de ingresos por cada caja del punto</small>
                    </div>
                </div>
                <div class="card-body mt-3">
                    @forelse($totalPorCaja as $id => $datos)
                        <div class="mb-3" wire:key="caja-resumen-{{ $id }}">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold text-dark font-small-3">{{ $datos['nombre'] }}</span>
                                <div>
                                    <span class="fw-bold text-primary me-2">${{ number_format($datos['total'], 0, ',', '.') }}</span>
                                    <span class="badge bg-label-secondary font-small-2">{{ $datos['porcentaje'] }}% ({{ $datos['cantidad'] }} ventas)</span>
                                </div>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $datos['porcentaje'] }}%" aria-valuenow="{{ $datos['porcentaje'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted">
                            <i class="ti ti-info-circle fs-3 d-block mb-1"></i>
                            No hay datos por caja para este rango.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Tarjeta Desglose por Método de Pago -->
        <div class="col-12 col-lg-5">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between pb-0">
                    <div>
                        <h5 class="card-title mb-0 fw-semibold text-black"><i class="ti ti-wallet me-2 text-success"></i>Métodos de Pago</h5>
                        <small class="text-muted">Resumen por forma de recaudo</small>
                    </div>
                </div>
                <div class="card-body mt-3">
                    @forelse ($desgloseMetodosPago as $metodo)
                        <div class="d-flex border align-items-center justify-content-between p-2 mb-2 rounded" wire:key="metodo-{{ $loop->index }}">
                            <div class="d-flex align-items-center">
                                <div class="avatar avatar-sm bg-white rounded p-1 me-2 shadow-sm text-center">
                                    <i class="ti ti-credit-card text-primary fs-4"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-semibold text-black">{{ $metodo['nombre'] }}</h6>
                                    <small class="text-muted">{{ $metodo['cantidad'] }} transacciones</small>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="fw-bold text-dark d-block">${{ number_format($metodo['total'], 0, ',', '.') }}</span>
                                <small class="badge bg-primary text-white">{{ $metodo['porcentaje'] }}%</small>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted">
                            <i class="ti ti-info-circle fs-3 d-block mb-1"></i>
                            No hay métodos de pago registrados.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- DESGLOSE POR ACTIVIDAD / ESCUELA -->
    @if ($desgloseActividades->isNotEmpty())
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header d-flex align-items-center justify-content-between pb-0">
                        <div>
                            <h5 class="card-title mb-0 fw-semibold text-black"><i class="ti ti-activity me-2 text-info"></i>Ventas por Actividad / Escuela</h5>
                            <small class="text-muted">Distribución de ingresos por cada curso o actividad</small>
                        </div>
                    </div>
                    <div class="card-body mt-3">
                        <div class="row g-3">
                            @foreach ($desgloseActividades as $item)
                                <div class="col-12 col-md-6" wire:key="actividad-resumen-{{ $loop->index }}">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-semibold text-dark font-small-3">{{ $item['nombre'] }}</span>
                                        <div>
                                            <span class="fw-bold text-primary me-2">${{ number_format($item['total'], 0, ',', '.') }}</span>
                                            <span class="badge bg-label-secondary font-small-2">{{ $item['porcentaje'] }}% ({{ $item['cantidad'] }} ventas)</span>
                                        </div>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-info" role="progressbar" style="width: {{ $item['porcentaje'] }}%" aria-valuenow="{{ $item['porcentaje'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Listado Detallado (Vista Tarjetas) -->
    <div class="row equal-height-row g-4 mb-4">
        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center">
            <h5 class="mb-0 fw-semibold text-black">Detalle de Transacciones</h5>
            <small class="text-dark">Mostrando transacciones del: <strong>{{ $fechaInicio }}</strong> al <strong>{{ $fechaFin }}</strong></small>
        </div>

        @forelse ($transacciones as $pago)
            <div class="col equal-height-col col-lg-4 col-md-6 col-sm-12" wire:key="pago-card-{{ $pago->id }}">
                <div class="card h-100 border rounded shadow-sm p-0">
                    <div class="card-header">
                        <div class="d-flex align-items-start justify-content-between">
                            <div class="d-flex flex-column">
                                <h5 class="mb-0 fw-semibold text-black lh-sm" title="{{ $pago->compra->nombre_completo_comprador ?? 'N/A' }}">
                                    {{ $pago->compra->nombre_completo_comprador ?? 'N/A' }}
                                </h5>
                                <small class="text-dark mt-1">Pago #{{ $pago->id }}
                                    @if($pago->codigo_vaucher) <br> Voucher: {{ $pago->codigo_vaucher }} @endif
                                </small>
                            </div>

                            <div class="dropdown zindex-2 p-1">
                                <button style="border-radius: 20px;" class="btn p-1 border" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="ti ti-dots-vertical text-black"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end">
                                    @if($pago->compra)
                                        <a class="dropdown-item" href="{{ route('taquilla.compraFinalizada', $pago->compra->id) }}" target="_blank">
                                            <i class="ti ti-receipt me-1"></i> Ver Recibo Compra
                                        </a>
                                    @endif
                                    <a class="dropdown-item" href="{{ route('carrito.descargarComprobante', $pago->id) }}">
                                        <i class="ti ti-file-type-pdf me-1"></i> Descargar Comprobante
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-row mt-3">
                            <div class="d-flex flex-column col-12 col-md-6">
                                <small class="text-dark"><i class="ti ti-id me-2"></i>Identificación:</small>
                                <small class="fw-semibold text-black">{{ $pago->compra->identificacion_comprador ?? 'N/A' }}</small>
                            </div>
                            <div class="d-flex flex-column col-12 col-md-6">
                                <small class="text-dark"><i class="ti ti-calendar-event me-2"></i>Fecha Pago:</small>
                                <small class="fw-semibold text-black">
                                    {{ $pago->created_at->format('d/m/Y h:i A') }}
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="row justify-content-between mb-2">
                            <div class="d-flex flex-row mt-3">
                                <div class="d-flex flex-column col-12 col-md-6">
                                    <small class="text-dark"><i class="ti ti-activity me-2"></i>Actividad:</small>
                                    <small class="fw-semibold text-black" title="{{ $pago->compra->actividad->nombre ?? 'N/A' }}">
                                        {{ $pago->compra->actividad->nombre ?? 'N/A' }}
                                    </small>
                                </div>
                                <div class="d-flex flex-column col-12 col-md-6">
                                    <small class="text-dark"><i class="ti ti-box me-2"></i>Caja:</small>
                                    <small class="fw-semibold text-black">
                                        {{ $pago->caja->nombre ?? 'N/A' }}
                                    </small>
                                    <small class="text-muted" style="font-size: 0.75rem;">
                                        {{ $pago->caja->usuario->nombre(1) ?? '' }}
                                    </small>
                                </div>
                            </div>

                            {{-- Categorías (De la Compra) --}}
                            <div class="d-flex flex-row mt-2">
                                <div class="d-flex flex-column col-12">
                                    <small class="text-dark"><i class="ti ti-category-2 me-2"></i>Categoría(s):</small>
                                    @if($pago->compra && $pago->compra->inscripciones)
                                        @foreach ($pago->compra->inscripciones as $inscripcion)
                                            <small class="fw-semibold text-black d-block">
                                                - {{ $inscripcion->categoriaActividad->nombre ?? 'N/A' }}
                                            </small>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="border-top pt-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-dark">Valor Pago</small>
                                    <h5 class="mb-0 text-primary fw-bold">
                                        ${{ number_format($pago->valor, 0, ',', '.') }}
                                    </h5>
                                    <small class="text-muted d-block">{{ $pago->tipoPago->nombre ?? 'N/A' }}</small>
                                </div>
                                <div>
                                    @if($pago->compra)
                                        @if ($pago->compra->estado == 1)
                                            <span class="badge bg-success rounded-pill text-white">Aprobada</span>
                                        @elseif($pago->compra->estado == 4 || $pago->compra->estado == 6)
                                            <span class="badge bg-danger rounded-pill text-white">Anulada</span>
                                        @elseif($pago->compra->estado == 5)
                                            <span class="badge bg-warning rounded-pill text-white">Pend. Anulación</span>
                                        @else
                                            <span class="badge bg-warning rounded-pill text-white">Pendiente</span>
                                        @endif
                                    @else
                                        <span class="badge bg-secondary rounded-pill">Sin Compra</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body text-center p-5">
                        <div class="alert alert-warning text-center mb-0" role="alert">
                            <i class="ti ti-alert-triangle me-2"></i>
                            No se encontraron transacciones en el rango seleccionado.
                        </div>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    <div class="row mt-4">
        <div class="col-12">
            {{ $transacciones->links() }}
        </div>
    </div>
</div>
