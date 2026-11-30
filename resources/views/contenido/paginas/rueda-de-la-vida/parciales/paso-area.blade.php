<div class="row mt-4" data-area-rueda="{{ $seccion->id }}" data-nombre="{{ $seccion->nombre_seccion }}"
  data-color="{{ $seccion->color ?: '#6777ef' }}" data-maximo="{{ $seccion->maximoCalificacion() }}"
  data-minimo-esperado="{{ $seccion->promedio_minimo ?? $configuracionRv->promedio_general ?? 6 }}">
  @if (filled($seccion->subtitulo_seccion))
    <p class="col-12">{{ $seccion->subtitulo_seccion }}</p>
  @endif
  @forelse ($seccion->campos as $campo)
    @if ($loop->first)
      <div class="col-12 col-xl-8 mb-3" data-grafico-area></div>
      <div class="col-12 col-xl-4">
    @endif
    @php
      $clave = 'campo-'.$campo->id.'-seccion-'.$seccion->id;
      $claveAbierta = 'campo-abierto-'.$campo->id.'-seccion-'.$seccion->id;
      $valor = old($clave, 0);
      $nombreAbierto = old($claveAbierta);
      $nombre = $campo->nombre ?: 'Hábito #'.$loop->iteration;
    @endphp
    <div class="mb-3" data-pregunta data-nombre="{{ $nombre }}" data-color="{{ $campo->color ?: '#6777ef' }}">
      <label for="{{ $clave }}" class="form-label fw-semibold">{{ $nombre }}</label>
      @if ($campo->abierto)
        <input type="text" class="form-control mb-2" maxlength="255" data-nombre-personalizado
          name="{{ $claveAbierta }}" value="{{ is_string($nombreAbierto) ? $nombreAbierto : '' }}"
          aria-label="Nombre del hábito personalizado" placeholder="Ingresa tu hábito">
      @endif
      <div class="input-group" style="max-width: 12rem">
        <button type="button" class="btn btn-outline-primary" data-ajuste="-1" aria-label="Bajar calificación">−</button>
        <input type="number" class="form-control text-center" data-calificacion id="{{ $clave }}" name="{{ $clave }}"
          min="0" max="{{ $seccion->maximoCalificacion() }}" step="1" required value="{{ is_numeric($valor) ? $valor : '' }}">
        <button type="button" class="btn btn-outline-primary" data-ajuste="1" aria-label="Subir calificación">+</button>
      </div>
    </div>
    @if ($loop->last)
        <p class="mt-3">{{ $configuracionRv->label_promedio_general }} <output class="fw-semibold" data-promedio-area>0.0</output></p>
      </div>
    @endif
  @empty
    <p class="col-12 text-muted">Esta área todavía no tiene preguntas.</p>
  @endforelse
</div>
