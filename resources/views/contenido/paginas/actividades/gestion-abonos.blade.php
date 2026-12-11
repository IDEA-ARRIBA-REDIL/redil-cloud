@extends('layouts/blankLayout')

@section('title', 'Gestión de abonos')

@section('content')
    @php $gestion = \App\Services\GestionAbonosActividad::class; @endphp
    <main class="container py-4">
    <a href="{{ route('actividades.perfil', $actividad) }}" class="btn btn-outline-secondary mb-3">Volver a la actividad</a>
    <h1 class="h4">Abonos · {{ $actividad->nombre }}</h1>
    @if (session('abono_aviso'))<div class="alert alert-success" role="status">{{ session('abono_aviso') }}</div>@endif
    @if ($errors->any())
        <ul class="alert alert-danger list-unstyled" role="alert">
            @foreach ($errors->all() as $mensaje)<li>{{ $mensaje }}</li>@endforeach
        </ul>
    @endif
    @if (session('enlace_formulario'))
        <label class="form-label d-block mb-3">Enlace para actualizar el formulario
            <input class="form-control" type="url" value="{{ session('enlace_formulario') }}" readonly>
        </label>
    @endif

    @if ($detalle)
        <section class="card mb-4" id="detalle-abono">
            <div class="card-body">
                <h2 class="h5">Compra #{{ $detalle->id }} · {{ $detalle->nombre_completo_comprador }}</h2>
                @foreach ($detalle->inscripciones as $inscripcion)
                    <div class="border-bottom py-2">
                        <div class="fw-semibold">{{ $inscripcion->nombreParticipante() }} {{ $inscripcion->trashed() ? '· Cancelada' : '' }}</div>
                        @if (!$inscripcion->trashed() && $inscripcion->abono_cupo_reservado === false && $aprobados)
                            <div class="text-danger">Cupo por revisar. La compra tiene pagos aprobados.</div>
                        @endif
                        @if (!$inscripcion->trashed() && !$inscripcion->asistencias_exists && $permisos[$gestion::TRASLADAR])
                            <button class="btn btn-sm btn-outline-primary mt-2" type="button" data-bs-toggle="modal" data-bs-target="#trasladar-abono-{{ $inscripcion->id }}">Trasladar</button>
                            <div class="modal fade" id="trasladar-abono-{{ $inscripcion->id }}" tabindex="-1" aria-labelledby="titulo-traslado-{{ $inscripcion->id }}" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form class="modal-content" method="POST" action="{{ route('abonos.gestion.trasladar', [$actividad, $detalle, $inscripcion]) }}">
                                        @csrf
                                        <div class="modal-header"><h3 class="modal-title h5" id="titulo-traslado-{{ $inscripcion->id }}">Trasladar inscripción</h3><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                                        <div class="modal-body">
                                            <label class="form-label d-block">Identificación del nuevo inscrito<input class="form-control" name="inscrito" value="{{ old('inscrito') }}" required></label>
                                            <label class="form-label d-block">Identificación del nuevo titular de la compra<input class="form-control" name="comprador" value="{{ old('comprador') }}"><small class="text-muted">Deja el campo vacío para conservar al comprador actual.</small></label>
                                            <label class="form-label d-block">Motivo<textarea class="form-control" name="motivo" maxlength="500" required>{{ old('motivo') }}</textarea></label>
                                        </div>
                                        <div class="modal-footer"><button type="submit" class="btn btn-primary">Guardar traslado</button></div>
                                    </form>
                                </div>
                            </div>
                        @endif
                        @if (!$inscripcion->trashed() && $inscripcion->abono_version_traslado > 0 && $permisos[$gestion::TRASLADAR])
                            <form method="POST" class="d-inline" action="{{ route('abonos.gestion.enlaceFormulario', [$actividad, $detalle, $inscripcion]) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary mt-2" type="submit">Generar enlace del formulario</button>
                            </form>
                        @endif
                        @if (!$inscripcion->trashed() && !$inscripcion->asistencias_exists && !$aprobados && !$enCurso && $permisos[$gestion::CANCELAR_INSCRIPCION])
                            <details class="mt-2"><summary>Cancelar inscripción</summary>
                                <form method="POST" class="d-flex gap-2 mt-2" action="{{ route('abonos.gestion.cancelarInscripcion', [$actividad, $detalle, $inscripcion]) }}">
                                    @csrf
                                    <input class="form-control" name="motivo" maxlength="500" aria-label="Motivo de cancelación de inscripción" placeholder="Motivo" required>
                                    <button class="btn btn-sm btn-outline-danger">Confirmar</button>
                                </form>
                            </details>
                        @endif
                    </div>
                @endforeach
                <h3 class="h6 mt-3">Historial de pagos</h3>
                <ul class="list-group">
                    @forelse ($detalle->pagos->sortByDesc('id') as $pago)
                        <li class="list-group-item">
                            #{{ $pago->id }} · {{ $pago->fecha }} · {{ $pago->valor }} · {{ $pago->abono_vencido_at ? 'Intento vencido' : ($pago->estadoParaInforme()?->nombre ?? 'En preparación') }}
                            @if ($pago->abono_archivado_at)<span class="text-muted">· Archivado</span>@endif
                            @if (!$pago->abono_archivado_at && !in_array($pago->id, [...$aprobados, ...$enCurso]) && $permisos[$gestion::ARCHIVAR_PAGO])
                                <details class="mt-1"><summary>Archivar intento</summary>
                                    <form method="POST" class="d-flex gap-2 mt-2" action="{{ route('abonos.gestion.archivar', [$actividad, $detalle, $pago]) }}">
                                        @csrf
                                        <input class="form-control" name="motivo" maxlength="500" aria-label="Motivo del archivo" placeholder="Motivo" required>
                                        <button class="btn btn-sm btn-outline-secondary">Archivar</button>
                                    </form>
                                </details>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item">Todavía no hay pagos registrados.</li>
                    @endforelse
                </ul>
                @if ($movimientos->isNotEmpty())
                    <details class="mt-3"><summary>Ver movimientos internos</summary>
                        <ul class="mt-2">
                            @foreach ($movimientos as $movimiento)
                                <li>{{ $movimiento->created_at }} · {{ str_replace('_', ' ', ucfirst($movimiento->accion)) }} · Usuario #{{ $movimiento->autor_id }} · {{ $movimiento->motivo }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endif
                @if (!$aprobados && !$enCurso && $detalle->estado !== \App\Models\Compra::ANULADA && $permisos[$gestion::CANCELAR_COMPRA])
                    <details class="mt-3"><summary>Cancelar compra</summary>
                        <form method="POST" class="d-flex gap-2 mt-2" action="{{ route('abonos.gestion.cancelarCompra', [$actividad, $detalle]) }}">
                            @csrf
                            <input class="form-control" name="motivo" maxlength="500" aria-label="Motivo de cancelación de compra" placeholder="Motivo" required>
                            <button class="btn btn-sm btn-outline-danger">Confirmar</button>
                        </form>
                    </details>
                @endif
            </div>
        </section>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Compra</th><th>Titular</th><th>Inscrito</th><th>Total</th><th></th></tr></thead>
                <tbody>
                    @forelse ($compras as $compra)
                        <tr>
                            <td>#{{ $compra->id }}</td><td>{{ $compra->nombre_completo_comprador }}</td>
                            <td>{{ $compra->inscripciones->first()?->nombreParticipante() ?? 'Cancelada' }}</td>
                            <td>{{ Number::currency($compra->valor, $compra->moneda->nombre_corto) }}</td>
                            <td><a href="{{ route('abonos.gestion.index', ['actividad' => $actividad, 'compra' => $compra->id]) }}#detalle-abono">Ver detalle</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Todavía no hay compras por abonos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $compras->links() }}</div>
    </div>
    </main>
@endsection
