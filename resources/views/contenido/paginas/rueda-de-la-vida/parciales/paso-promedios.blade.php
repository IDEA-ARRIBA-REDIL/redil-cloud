<div class="row mt-4">
  <div class="col-12 col-xl-8 mb-3" data-grafico-general></div>
  <div class="col-12 col-xl-4">
    @foreach ($seccionesContadorPromedios as $area)
      <div class="d-flex justify-content-between border-bottom py-2">
        <span>{{ $area->nombre_seccion }}</span>
        <output class="fw-semibold" data-promedio-de-area="{{ $area->id }}">0.0</output>
      </div>
    @endforeach
    <p class="d-flex justify-content-between mt-3 fw-semibold">
      {{ $configuracionRv->label_promedio_general }}
      <output data-promedio-general>0.0</output>
    </p>
  </div>
</div>
