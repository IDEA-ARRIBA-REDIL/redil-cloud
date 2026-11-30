<div class="row g-3">
  @if ($areas !== [])
    <div class="col-lg-6 d-flex justify-content-center align-items-center">
      <div id="polarChartResumen" class="w-100"></div>
      @php
        $datosGrafico = array_map(fn (array $area): array => [
            'nombre' => $area['nombre'],
            'promedio' => round($area['promedio'], 1),
            'color' => $area['color'] ?: '#6777ef',
        ], $areas);
      @endphp
      <script type="application/json" data-areas-resumen>@json($datosGrafico)</script>
    </div>
  @endif

  <div class="{{ $areas === [] ? 'col-12' : 'col-lg-6' }}">
    @if ($areas !== [])
      <div class="d-flex flex-wrap align-items-center justify-content-between mb-2 gap-2">
        <span class="fw-semibold">Hábitos evaluados por área</span>
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill btn-toggle-habitos" id="btnToggleTodosHabitos">
          Ver hábitos
        </button>
      </div>
    @endif

    @forelse ($areas as $area)
      <div class="card-area-box">
        <button type="button" class="card-area-promedio w-100 text-start" data-bs-toggle="collapse"
          data-bs-target="#detalle-seccion-{{ $area['id'] }}" aria-expanded="false" aria-controls="detalle-seccion-{{ $area['id'] }}">
          <span class="text-dark">
            <i class="{{ $area['icono'] ?: 'ti ti-circle' }} me-2" aria-hidden="true"></i>{{ $area['nombre'] }}
          </span>
          <span class="d-flex align-items-center gap-2">
            <strong @class(['text-success' => round($area['promedio'], 1) >= $area['promedio_minimo'], 'texto-danger' => round($area['promedio'], 1) < $area['promedio_minimo']])>
              {{ number_format($area['promedio'], 1, ',', ' ') }}
            </strong>
            <i class="ti ti-chevron-down chevron-icon" aria-hidden="true"></i>
          </span>
        </button>
        <div class="collapse collapse-habitos" id="detalle-seccion-{{ $area['id'] }}">
          <ul class="list-group list-group-flush">
            @foreach ($area['preguntas'] as $pregunta)
              <li class="list-group-item d-flex justify-content-between align-items-center gap-2"
                style="border-left: 4px solid {{ $pregunta['color'] ?: '#6777ef' }}">
                <span>{{ $pregunta['nombre'] }}
                  @if ($pregunta['abierto'])
                    <small class="badge bg-label-primary ms-1">Personalizado</small>
                  @endif
                </span>
                <span class="text-nowrap">{{ fmod($pregunta['valor'], 1) === 0.0 ? (int) $pregunta['valor'] : $pregunta['valor'] }} / {{ $area['maximo'] }}</span>
              </li>
            @endforeach
          </ul>
        </div>
      </div>
    @empty
      <p class="text-muted">Esta evaluación no tiene respuestas recuperables.</p>
    @endforelse

    <div class="card-area-promedio mt-2">
      <span class="fw-bold">{{ $catalogo['etiqueta_promedio'] }} total</span>
      <strong @class(['fs-5', 'text-success' => $rueda->promedio_general >= $catalogo['promedio_minimo'], 'texto-danger' => $rueda->promedio_general < $catalogo['promedio_minimo']])>
        {{ number_format($rueda->promedio_general, 1, ',', ' ') }}
      </strong>
    </div>
  </div>
</div>
