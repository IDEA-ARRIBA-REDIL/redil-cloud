@if ((int) $inscripcion->estado === \App\Models\Inscripcion::ESTADO_REALIZADA && !$inscripcion->es_invitacion_directa)
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('inscripcion.ticket', $inscripcion) }}" class="btn btn-sm btn-outline-primary">Descargar ticket</a>
        @if ($actividad->enviar_comprobante_completo && ($mostrarComprobanteInscripcion ?? false))
            <a href="{{ route('inscripcion.comprobante', $inscripcion) }}" class="btn btn-sm btn-outline-primary">Comprobante de inscripción</a>
        @endif
    </div>
@endif
