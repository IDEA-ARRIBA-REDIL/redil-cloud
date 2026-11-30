<div class="row mt-10 m-0 p-0" id="seccionEncuesta">
  <div class="col-12 mb-4">
    <h4 class="fw-semibold">{{$seccion->nombre_seccion}}</h4>
    <p>{{$seccion->subtitulo_seccion}}</p>
  </div>

  {{-- Contenedor donde se inyectan las tarjetas de meta dinámicamente --}}
  <div id="contenedorMetas" class="col-12"></div>

  {{-- Botón para agregar meta --}}
  <div class="col-12 mt-3 d-flex justify-content-end align-items-center">
    <small id="textoLimiteMetas" class="text-muted me-3 d-none">
      Alcanzaste el máximo de <strong>{{ $configuracionRv->max_metas }}</strong> metas.
    </small>
    <button
      type="button"
      id="btnAgregarMeta"
      data-agregar-meta
      class="btn btn-primary w-100 rounded-pill px-5 py-2 waves-effect">
      <i class="ti ti-plus me-1"></i> Crear meta
    </button>
  </div>

  {{-- Template oculto para tarjeta de meta (clonado por JS) --}}
  <template id="templateMeta">
    <div class="meta-card col-12 mt-4 p-4" style="border: 1px solid #e0e0e0; border-radius: 12px; background: #fafafa;">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0 fw-semibold text-primary meta-titulo">Meta #<span class="meta-numero"></span></h6>
        <button type="button" class="btn btn-sm btn-label-danger rounded-pill" data-quitar-meta aria-label="Quitar meta">
          <i class="ti ti-trash me-1"></i> 
        </button>
      </div>

      {{-- Nombre de la meta --}}
      <div class="mb-3">
        <label class="form-label fw-semibold">Nombre de la meta <span class="text-danger">*</span></label>
        <input
          type="text"
          class="form-control input-nombre-meta"
          maxlength="150"
          placeholder="Ej: Ahorrar dinero, Leer más..."
          required>
      </div>

      {{-- Sección asociada --}}
      <div class="mb-3">
        <label class="form-label fw-semibold">¿A qué área de tu vida pertenece? <span class="text-danger">*</span></label>
        <select class="form-select select-seccion-meta" required>
          <option value="">Selecciona un área...</option>
          @foreach($seccionesContador as $seccionOpc)
            <option value="{{ $seccionOpc->id }}">{{ $seccionOpc->nombre_seccion }}</option>
          @endforeach
        </select>
      </div>

      {{-- Hábitos de esta meta --}}
      <div class="mb-2">
        <label class="form-label fw-semibold">{{ $configuracionRv->nombre_habitos }}</label>
        <div class="contenedor-habitos row g-2"></div>
        <div class="d-flex justify-content-end align-items-center mt-2">
          <small class="texto-limite-habitos text-muted me-2 d-none">
            Máximo {{ $configuracionRv->max_habitos_por_meta }} hábitos por meta.
          </small>
          <button
            type="button"
            class="btn btn-sm btn-outline-secondary rounded-pill btn-agregar-habito"
            data-agregar-habito disabled>
            <i class="ti ti-plus me-1"></i> Agregar hábito
          </button>
        </div>
      </div>
    </div>
  </template>

  {{-- Template oculto para fila de hábito (clonado por JS) --}}
  <template id="templateHabito">
    <div class="habito-item col-lg-6 col-md-6 col-sm-12">
      <div class="input-group mb-2">
        <input type="text" class="form-control" maxlength="150" placeholder="Ej: Disminuir gastos hormiga...">
        <button type="button" class="btn btn-outline-danger" data-quitar-habito aria-label="Quitar hábito">
          <i class="ti ti-x"></i>
        </button>
      </div>
    </div>
  </template>
</div>

