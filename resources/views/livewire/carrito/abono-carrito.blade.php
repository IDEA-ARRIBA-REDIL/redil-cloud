<div class="row align-items-center mx-0 px-2 px-md-4 py-3">
    <div class="col-12 @if ($compraActual) card p-3 p-md-5 shadow border-top-0 border-1 @endif">
        @if (session('abono_aviso'))
            <div class="alert alert-info" role="status">{{ session('abono_aviso') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach ($errors->all() as $mensaje)
                    <div>{{ $mensaje }}</div>
                @endforeach
            </div>
        @endif

        @if ($compraActual)
            <h2 class="h5">Compra #{{ $compraActual->id }} · {{ $inscripcion?->nombreParticipante() }}</h2>
            <div class="row gy-2 my-3">
                <div class="col-sm">Total de la compra <strong class="d-block">{{ Number::currency($compraActual->valor, $compraActual->moneda->nombre_corto) }}</strong></div>
                <div class="col-sm">Pagos aprobados <strong class="d-block">{{ Number::currency($limites['aprobado'] ?? 0, $compraActual->moneda->nombre_corto) }}</strong></div>
                <div class="col-sm">Saldo pendiente <strong class="d-block">{{ Number::currency($limites['saldo'] ?? 0, $compraActual->moneda->nombre_corto) }}</strong></div>
            </div>
            @php
                $tipoIdentificacion = $compraActual->user?->tipoIdentificacion ?? $compraActual->tipoIdentificacionComprador;
                $datosComprador = [
                    'Nombre completo' => trim($compraActual->nombre_completo_comprador ?? '') ?: trim($compraActual->user?->nombre(4) ?? ''),
                    'Identificación' => trim(($tipoIdentificacion?->nombre ?? '') . ' ' . $compraActual->identificacionComprador()),
                    'Teléfono' => $compraActual->telefonoComprador(),
                    'Correo electrónico' => $compraActual->email_comprador ?: $compraActual->user?->email,
                ];
            @endphp
            <section class="card border mb-3" aria-labelledby="abono-datos-comprador">
                <div class="card-body p-3">
                    <h3 class="h6 fw-bold" id="abono-datos-comprador">Datos del comprador</h3>
                    <dl class="row g-3 mb-0">
                        @foreach ($datosComprador as $etiqueta => $valor)
                            <div class="col-12 col-lg-6">
                                <dt class="small fw-normal text-body-secondary">{{ $etiqueta }}</dt>
                                <dd class="mb-0 text-break">{{ filled($valor) ? $valor : 'Sin dato' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>
            @if ($puedeActualizarFormulario)
                <div class="mb-3">
                    <a class="btn btn-outline-primary" href="{{ route('carrito.formulario', ['compra' => $compraActual, 'actividad' => $actividad]) }}">
                        Actualizar formulario
                    </a>
                </div>
            @endif
            <div class="mb-3">
                @include('contenido.paginas.actividades.abonos-historial-pagos', [
                    'pagos' => $historialPagos, 'pagosAprobados' => $aprobados, 'moneda' => $compraActual->moneda->nombre_corto,
                ])
            </div>
            @if (($limites['verificacion'] ?? 0) > 0)
                <div class="alert alert-warning" role="status">
                    Hay {{ Number::currency($limites['verificacion'], $compraActual->moneda->nombre_corto) }} en intentos pendientes.
                    Disponible para otro abono {{ Number::currency($limites['disponible'], $compraActual->moneda->nombre_corto) }}.
                    @if ($limites['final']) Verifica el intento para poder liquidar todo el saldo. @endif
                    <div class="mt-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="verificarPagos" wire:loading.attr="disabled">Verificar pagos</button>
                        @foreach ($enPasarela->where('tipoPago.key_reservada', '!=', \App\Services\BepayActividadService::METODO)->whereNotNull('payment_url') as $pago)
                            <a href="{{ $pago->payment_url }}" class="btn btn-sm btn-outline-primary">Continuar en la pasarela</a>
                        @endforeach
                        @foreach ($intentosBepay->whereNull('revision') as $intento)
                            @if ($intento->pago->payment_url)
                                <a href="{{ $intento->pago->payment_url }}" class="btn btn-sm btn-outline-primary">Continuar en BePay</a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
            @if ($compraActual->estado === \App\Models\Compra::PAGADA && $inscripcion)
                <a href="{{ route('inscripcion.ticket', $inscripcion) }}" class="btn btn-primary">Descargar ticket</a>
            @elseif (!$inscripcion)
                <div class="alert alert-secondary">La inscripción de esta compra fue cancelada.</div>
            @elseif (($limites['saldo'] ?? 0) <= 0)
                <div class="alert alert-warning">El pago está completo. El cupo está pendiente de revisión por el personal de la actividad.</div>
            @endif
        @endif

        @if (!$compraActual && !$mostrandoFormulario && $candidatos->count() > 1)
            <div class="card p-3 p-md-4 shadow border-top-0 border-1 mb-4">
                <div class="row g-3">
                    <div class="col-12 col-lg-6">
                        <label class="form-label fw-semibold" for="abono-inscrito">Participante</label>
                        <select id="abono-inscrito" class="form-select" wire:model.change="inscritoId">
                            @foreach ($candidatos as $candidato)
                                <option value="{{ $candidato->id }}">{{ $candidato->nombre(4) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        @endif

        @if ($compraExistente)
            <div wire:loading.remove wire:target="inscritoId">
                <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0">
                    <span>Compra #{{ $compraExistente->id }} registrada para este participante.</span>
                    <a class="btn btn-sm btn-primary"
                        href="{{ route('carrito.abonoCarrito', ['compra' => $compraExistente, 'actividad' => $actividad, 'primeraVez' => 0]) }}">
                        Continuar con la compra
                    </a>
                </div>
            </div>
        @elseif ($borrador)
            <div class="mt-3">
                <p>Abono a pagar <strong>{{ Number::currency($borrador->valor, $compraActual->moneda->nombre_corto) }}</strong></p>
                @if ($borradorVencido || data_get($borrador->gateway_response, 'abono_inicio_fallido'))
                    <div class="alert alert-warning">
                        @if ($borradorVencido)
                            Este intento venció. Actualiza el estado para preparar otro abono.
                        @else
                            El intento no se inició. Podrás reintentarlo a las {{ app(\App\Services\AbonosActividadService::class)->venceBorrador($borrador)->format('H:i') }}.
                        @endif
                    </div>
                    <button type="button" class="btn btn-outline-primary" wire:click="verificarPagos" wire:loading.attr="disabled">Actualizar estado</button>
                @else
                    <a class="btn btn-primary" href="{{ route('carrito.checkout', ['compra' => $compraActual, 'actividad' => $actividad]) }}">Ir al checkout</a>
                    <button type="button" class="btn btn-outline-secondary" wire:click="quitarBorrador" wire:loading.attr="disabled">Cambiar importe</button>
                @endif
            </div>
        @elseif (!$compraActual || ($limites && $limites['abierto'] && $limites['disponible'] > 0 && (!$limites['final'] || $limites['verificacion'] <= 0)))
            @if (!$compraActual && $mostrandoFormulario && $tieneFormulario)
                <form wire:submit="prepararAbono" wire:key="abono-formulario">
                    <h2 class="h4 fw-semibold mb-3" tabindex="-1" x-init="$el.focus()">Formulario de la actividad</h2>
                    <div class="card p-3 p-md-5 shadow border-top-0 border-1 mb-4">
                        <div class="row g-4">
                            @include('contenido.paginas.actividades.abonos-campos-formulario', ['wire' => true, 'claseCampo' => 'col-12 col-lg-6'])
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <button type="button" class="btn btn-outline-secondary rounded-pill" wire:click="volverAlCarrito" wire:loading.attr="disabled">
                            <i class="ti ti-arrow-left me-1" aria-hidden="true"></i> Volver al carrito
                        </button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold" wire:loading.attr="disabled">
                            Preparar abono <i class="ti ti-arrow-right ms-1" aria-hidden="true"></i>
                        </button>
                    </div>
                </form>
            @else
                <form wire:submit="{{ !$compraActual && $tieneFormulario ? 'continuarAlFormulario' : 'prepararAbono' }}" wire:key="abono-seleccion" x-data>
                    @if (!$compraActual)
                        <h2 class="h4 fw-semibold mb-3">Selecciona tu categoría</h2>
                        <div class="card p-3 p-md-5 shadow border-top-0 border-1 mb-4">
                            <ul class="list-group list-group-flush mb-0" aria-label="Categorías disponibles">
                                @forelse ($categorias as $opcion)
                                    @php($seleccionada = $opcion->id === $categoria?->id)
                                    <li @class(['list-group-item px-2 px-md-3 py-3', 'bg-label-primary rounded' => $seleccionada])
                                        wire:key="abono-categoria-{{ $opcion->id }}">
                                        <label @class(['d-flex flex-wrap align-items-center gap-3 mb-0', 'text-white' => $seleccionada, 'text-heading' => ! $seleccionada])
                                            for="abono-categoria-{{ $opcion->id }}">
                                            <input id="abono-categoria-{{ $opcion->id }}" type="radio" name="categoria-abono" class="form-check-input mt-0"
                                                wire:model.live="categoriaId" value="{{ $opcion->id }}" @checked($seleccionada)>
                                            <span class="fw-bold me-auto">{{ $opcion->nombre }}</span>
                                            <span class="d-flex flex-wrap gap-2">
                                                @foreach ($opcion->monedas->where('pivot.valor', '>', 0) as $moneda)
                                                    <span>{{ Number::currency($moneda->pivot->valor, $moneda->nombre_corto) }}</span>
                                                @endforeach
                                            </span>
                                        </label>
                                    </li>
                                @empty
                                    <li class="list-group-item text-body-secondary px-0">No hay categorías disponibles para esta actividad.</li>
                                @endforelse
                            </ul>
                            @if ($monedas->count() > 1)
                                <div class="row mt-3">
                                    <div class="col-12 col-lg-6">
                                        <label class="form-label" for="abono-moneda">Moneda de pago</label>
                                        <select id="abono-moneda" class="form-select" wire:model.live="monedaId" required>
                                            <option value="">Selecciona una moneda</option>
                                            @foreach ($monedas as $moneda)
                                                <option value="{{ $moneda->id }}">{{ $moneda->nombre }} · {{ Number::currency($moneda->pivot->valor, $moneda->nombre_corto) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @endif
                        </div>

                        @guest
                            @if ($categorias->isNotEmpty())
                                <section class="card p-3 p-md-5 shadow border-top-0 border-1 mb-4" aria-labelledby="abono-datos-contacto">
                                    <h2 id="abono-datos-contacto" class="h5 fw-semibold mb-3">Datos de contacto</h2>
                                    <div class="row g-3">
                                        @foreach (['nombre' => 'Nombre completo', 'identificacion' => 'Número de identificación', 'telefono' => 'Teléfono', 'email' => 'Correo electrónico'] as $campo => $etiqueta)
                                            <div class="col-12 col-lg-6">
                                                <label for="abono-contacto-{{ $campo }}" class="form-label">{{ $etiqueta }}</label>
                                                <input id="abono-contacto-{{ $campo }}" wire:model="contacto.{{ $campo }}"
                                                    class="form-control @error('contacto.' . $campo) is-invalid @enderror"
                                                    type="{{ $campo === 'email' ? 'email' : ($campo === 'telefono' ? 'tel' : 'text') }}" required>
                                            </div>
                                        @endforeach
                                        <div class="col-12 col-lg-6">
                                            <label class="form-label" for="abono-documento">Tipo de identificación</label>
                                            <select id="abono-documento" wire:model="contacto.tipo_identificacion_id"
                                                class="form-select @error('contacto.tipo_identificacion_id') is-invalid @enderror" required>
                                                <option value="">Selecciona el tipo de identificación</option>
                                                @foreach ($tiposIdentificacion as $tipo)
                                                    <option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </section>
                            @endif
                        @endguest
                    @endif

                    @if ($limites && $limites['abierto'])
                        <section class="card p-3 p-md-5 shadow border-top-0 border-1 mb-4" aria-labelledby="abono-resumen">
                            <h2 id="abono-resumen" class="h5 fw-semibold mb-3">{{ $compraActual ? 'Agregar un abono' : 'Resumen de la selección' }}</h2>
                            @if (!$compraActual)
                                <dl class="row g-2 mb-3 pb-3 border-bottom">
                                    <dt class="col-6 fw-normal">{{ $categoria->nombre }}</dt>
                                    <dd class="col-6 mb-0 text-end fw-bold text-primary">
                                        {{ Number::currency($limites['saldo'], $monedaSeleccionada->nombre_corto) }}
                                    </dd>
                                </dl>
                            @endif
                            <div class="row">
                                <div class="col-12 col-lg-6">
                                    <label class="form-label fw-semibold" for="abono-monto">{{ $limites['final'] ? 'Saldo completo' : 'Valor del abono' }}</label>
                                    <input id="abono-monto" class="form-control @error('monto') is-invalid @enderror" type="number"
                                        step="0.01" min="0.01" max="{{ $limites['disponible'] }}" wire:model="monto" required>
                                    @if ($limites['final'])
                                        <div class="form-text">El último día debes pagar el saldo completo de {{ $limites['saldo'] }}.</div>
                                    @elseif ($limites['minimo'] > 0)
                                        <div class="form-text">Mínimo acumulado de hoy {{ $limites['minimo'] }}.</div>
                                    @endif
                                </div>
                            </div>
                        </section>
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold"
                                x-bind:disabled="!(Number($wire.monto) > 0)" @disabled(!is_numeric($monto) || $monto <= 0)>
                                {{ $compraActual ? 'Preparar otro abono' : ($tieneFormulario ? 'Continuar al formulario' : 'Preparar abono') }}
                                <i class="ti ti-arrow-right ms-1" aria-hidden="true"></i>
                            </button>
                        </div>
                    @elseif ($categoria && $monedaId)
                        <div class="alert alert-warning">El período de abonos de esta categoría está cerrado o aún no está configurado.</div>
                    @endif
                </form>
            @endif
        @elseif ($limites && !$limites['abierto'] && $limites['saldo'] > 0)
            <p>El período para registrar abonos está cerrado.</p>
        @endif
    </div>
</div>
