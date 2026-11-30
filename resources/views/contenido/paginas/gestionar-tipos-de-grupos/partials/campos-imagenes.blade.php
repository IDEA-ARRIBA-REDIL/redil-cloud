@php
  $tipoGrupoActual = $tipoGrupo ?? null;

  $tieneImagen = $tipoGrupoActual && $tipoGrupoActual->imagen;
  $tienePortada = $tipoGrupoActual && $tipoGrupoActual->portada;
  $tieneGeoIcono = $tipoGrupoActual && $tipoGrupoActual->geo_icono;
@endphp

<!-- imagen (Icono) -->
<div class="mb-3 col-12 col-md-6">
  <label for="imagen" class="form-label">Icono</label>

  <div id="info-imagen-actual" class="mb-2 {{ $tieneImagen ? '' : 'd-none' }}">
    <div class="border rounded p-2 d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center overflow-hidden">
        <img id="preview-imagen"
             src="{{ $tieneImagen ? $tipoGrupoActual->imagen_url : '' }}"
             alt="Icono actual"
             class="rounded me-3 border flex-shrink-0"
             style="width: 50px; height: 50px; object-fit: cover;">
        <div class="d-flex flex-column overflow-hidden">
          <span id="label-imagen" style="font-size: 0.75rem;" class="text-muted">Imagen actual</span>
          <span id="nombre-imagen" class="text-truncate fw-semibold" style="font-size: 0.85rem;">
            {{ $tieneImagen ? basename($tipoGrupoActual->imagen) : '' }}
          </span>
        </div>
      </div>
      <button type="button"
              class="btn btn-icon btn-label-danger btn-sm btn-reemplazar-cropper flex-shrink-0 ms-2"
              data-target="imagen"
              title="Quitar y reemplazar">
        <i class="ti ti-trash"></i>
      </button>
    </div>
  </div>

  <div id="contenedor-input-imagen" class="{{ $tieneImagen ? 'd-none' : '' }}">
    <div class="input-group">
      <input type="file" id="imagen" name="imagen" class="form-control" accept="image/*">
    </div>
    <div class="form-text">El icono se recortará a 100x100 px.</div>
    <input type="hidden" id="imagen_recortada" name="imagen_recortada" value="{{ old('imagen_recortada') }}">
    @error('imagen')
    <div class="text-danger ti-12px mt-2"><i class="ti ti-circle-x"></i> {{ $message }}</div>
    @enderror
  </div>
</div>
<!-- /imagen -->

<!-- portada -->
<div class="mb-3 col-12 col-md-6">
  <label for="portada" class="form-label">Portada</label>

  <div id="info-portada-actual" class="mb-2 {{ $tienePortada ? '' : 'd-none' }}">
    <div class="border rounded p-2 d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center overflow-hidden">
        <img id="preview-portada"
             src="{{ $tienePortada ? $tipoGrupoActual->portada_url : '' }}"
             alt="Portada actual"
             class="rounded me-3 border flex-shrink-0"
             style="width: 80px; height: 50px; object-fit: cover;">
        <div class="d-flex flex-column overflow-hidden">
          <span id="label-portada" style="font-size: 0.75rem;" class="text-muted">Portada actual</span>
          <span id="nombre-portada" class="text-truncate fw-semibold" style="font-size: 0.85rem;">
            {{ $tienePortada ? basename($tipoGrupoActual->portada) : '' }}
          </span>
        </div>
      </div>
      <button type="button"
              class="btn btn-icon btn-label-danger btn-sm btn-reemplazar-cropper flex-shrink-0 ms-2"
              data-target="portada"
              title="Quitar y reemplazar">
        <i class="ti ti-trash"></i>
      </button>
    </div>
  </div>

  <div id="contenedor-input-portada" class="{{ $tienePortada ? 'd-none' : '' }}">
    <div class="input-group">
      <input type="file" id="portada" name="portada" class="form-control" accept="image/*">
    </div>
    <div class="form-text">La portada se recortará a 1700x400 px.</div>
    <input type="hidden" id="portada_recortada" name="portada_recortada" value="{{ old('portada_recortada') }}">
    @error('portada')
    <div class="text-danger ti-12px mt-2"><i class="ti ti-circle-x"></i> {{ $message }}</div>
    @enderror
  </div>
</div>
<!-- /portada -->

<!-- geo_icono (Icono del mapa) -->
<div class="mb-3 col-12 col-md-6">
  <label for="geo_icono" class="form-label">Icono del mapa</label>

  <div id="info-geo-icono-actual" class="mb-2 {{ $tieneGeoIcono ? '' : 'd-none' }}">
    <div class="border rounded p-2 d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center overflow-hidden">
        <img id="preview-geo-icono"
             src="{{ $tieneGeoIcono ? $tipoGrupoActual->geo_icono_url : '' }}"
             alt="Icono del mapa actual"
             class="rounded me-3 border flex-shrink-0"
             style="width: 50px; height: 50px; object-fit: contain;">
        <div class="d-flex flex-column overflow-hidden">
          <span id="label-geo-icono" style="font-size: 0.75rem;" class="text-muted">Icono del mapa actual</span>
          <span id="nombre-geo-icono" class="text-truncate fw-semibold" style="font-size: 0.85rem;">
            {{ $tieneGeoIcono ? basename($tipoGrupoActual->geo_icono) : '' }}
          </span>
        </div>
      </div>
      <button type="button"
              class="btn btn-icon btn-label-danger btn-sm btn-reemplazar-cropper flex-shrink-0 ms-2"
              data-target="geo_icono"
              title="Quitar y reemplazar">
        <i class="ti ti-trash"></i>
      </button>
    </div>
  </div>

  <div id="contenedor-input-geo-icono" class="{{ $tieneGeoIcono ? 'd-none' : '' }}">
    <div class="input-group">
      <input type="file" id="geo_icono" name="geo_icono" class="form-control" accept="image/*">
    </div>
    <div class="form-text">El icono del mapa se recortará a 41x55 px (si no subes uno, se usará el pin rojo por defecto).</div>
    <input type="hidden" id="geo_icono_recortado" name="geo_icono_recortado" value="{{ old('geo_icono_recortado') }}">
    @error('geo_icono')
    <div class="text-danger ti-12px mt-2"><i class="ti ti-circle-x"></i> {{ $message }}</div>
    @enderror
  </div>
</div>
<!-- /geo_icono -->
