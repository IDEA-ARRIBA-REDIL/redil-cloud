<div class="card border">
    <div class="card-header bg-light py-3">
        <h6 class="fw-bold mb-0"><i class="ti ti-history me-1" aria-hidden="true"></i> Historial de transacciones y comprobantes</h6>
    </div>
    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Pago</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Valor</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-end">Comprobante</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pagos as $pago)
                    @php
                        $aprobado = $pagosAprobados->has($pago->id);
                        $estado = $pago->estadoParaInforme()?->nombre ?? (data_get($pago->gateway_response, 'abono_inicio_fallido') ? 'Inicio fallido' : 'Por completar');
                        $color = $aprobado ? 'bg-label-success' : ($pago->abono_vencido_at ? 'bg-label-secondary' : 'bg-label-warning');
                    @endphp
                    <tr wire:key="historial-abono-{{ $pago->id }}">
                        <th scope="row">#{{ $pago->id }}</th>
                        <td>{{ !$aprobado && $pago->created_at ? $pago->created_at->format('d/m/Y H:i') : \Carbon\Carbon::parse($pago->fecha)->format('d/m/Y') }}</td>
                        <td>{{ Number::currency($pago->valor, $moneda) }}</td>
                        <td><span class="badge {{ $color }}">{{ $estado }}</span></td>
                        <td class="text-end">
                            @if ($aprobado)
                                @php
                                    $completo = $actividad->enviar_comprobante_completo && isset($inscripcion) && !$inscripcion->es_invitacion_directa;
                                    $ruta = $completo ? route('inscripcion.comprobante', ['inscripcion' => $inscripcion, 'pago' => $pago]) : route('carrito.descargarComprobanteAbono', $pago);
                                @endphp
                                <a href="{{ $ruta }}" class="btn btn-sm btn-label-danger" target="_blank" rel="noopener" aria-label="Descargar comprobante del pago {{ $pago->id }}">
                                    <i class="ti ti-file-type-pdf me-1" aria-hidden="true"></i> {{ $completo ? 'Comprobante de pago' : 'Descargar recibo' }}
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-body-secondary">Aún no hay pagos registrados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
