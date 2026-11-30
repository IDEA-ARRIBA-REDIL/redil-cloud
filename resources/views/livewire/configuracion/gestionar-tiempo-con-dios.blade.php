<div>
  {{-- Cabecera --}}
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
      <a href="{{ route('configuracion.index') }}" class="btn btn-sm btn-icon btn-outline-primary rounded-pill me-2 waves-effect waves-light shadow-sm" title="Volver a Configuración">
        <i class="ti ti-arrow-left"></i>
      </a>
      <div>
        <h4 class="mb-1 text-primary fw-semibold">Configurar Mi Tiempo con Dios</h4>
        <p class="text-black mb-0">Arrastra para reordenar los pasos devocionales, administra sus campos y previsualiza cada sección.</p>
      </div>
    </div>
  </div>

  {{-- Listado de Secciones estilo Acordeón (Gestionar Contenido del Curso) --}}
  @if ($secciones->isEmpty())
    <div class="card border shadow-none">
      <div class="card-body text-center py-5">
        <div class="mb-3">
          <i class="ti ti-circle-plus display-3 text-primary"></i>
        </div>
        <h5 class="text-heading fw-semibold">Comienza creando tu primera sección</h5>
        <p class="text-black mb-0">Cada sección representa un paso guiado en el devocional diario.</p>
      </div>
    </div>
  @else
    <div class="listadoSecciones accordion accordion-bordered" id="accordionSecciones">
      @foreach ($secciones as $seccion)
        <div wire:key="seccion-{{ $seccion->id }}" wire:ignore.self class="accordion-item card shadow-none border mb-3 {{ !$seccion->activo ? 'opacity-75' : '' }}" data-seccion-id="{{ $seccion->id }}">
          <h4 class="accordion-header d-flex align-items-center" id="headingSeccion{{ $seccion->id }}">
            <i class="ti ti-grip-vertical drag-handle ms-4 cursor-move text-black" style="font-size: 1.2rem;" title="Arrastrar para reordenar"></i>
            <button
              class="accordion-button collapsed border-0 shadow-none bg-transparent py-3"
              type="button"
              data-bs-toggle="collapse"
              data-bs-target="#collapseSeccion{{ $seccion->id }}"
              aria-expanded="false"
              aria-controls="collapseSeccion{{ $seccion->id }}"
              wire:ignore.self
              style="padding-right: 0;"
            >
              <style>
                #headingSeccion{{ $seccion->id }} .accordion-button::after { display: none !important; }
              </style>
              <div class="d-flex align-items-center gap-3 flex-wrap">
                <div class="badge rounded-circle bg-label-primary p-2">
                  <i class="{{ $seccion->icono ?: 'ti ti-sparkles' }} ti-sm"></i>
                </div>
                <div class="d-flex flex-column text-start">
                  <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="fw-semibold text-primary">Paso {{ $loop->iteration }}: {{ $seccion->titulo_step }}</span>
                    <span class="badge bg-label-secondary rounded-pill" style="font-size: 0.72rem;">{{ $seccion->campos_activos_count }}/{{ $seccion->campos_count }} campos</span>
                    @if (!$seccion->activo)
                      <span class="badge bg-label-warning rounded-pill" style="font-size: 0.72rem;">Inactiva</span>
                    @endif
                  </div>
                  <small class="text-black fw-normal">{{ $seccion->titulo }} ({{ $seccion->nombre }})</small>
                </div>
              </div>
            </button>

            <div class="ms-auto pe-3 d-flex align-items-center gap-2">
              <div class="form-check form-switch m-0" onclick="event.stopPropagation();">
                <input
                  class="form-check-input "
                  type="checkbox"
                  role="switch"
                  title="{{ $seccion->activo ? 'Inactivar sección' : 'Activar sección' }}"
                  wire:click="toggleSeccionActiva({{ $seccion->id }})"
                  @checked($seccion->activo)
                >
              </div>

              <div class="dropdown">
                <button type="button" class="btn btn-sm rounded-pill btn-icon btn-outline-secondary waves-effect" data-bs-toggle="dropdown" aria-expanded="false">
                  <i class="ti ti-dots-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                  <li>
                    <a class="dropdown-item" href="javascript:void(0);" wire:click="abrirVistaPreviaSeccion({{ $seccion->id }})">
                      <i class="ti ti-eye me-1"></i> Vista previa del paso
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item" href="javascript:void(0);" wire:click="editarSeccion({{ $seccion->id }})">
                      <i class="ti ti-edit me-1"></i> Editar sección
                    </a>
                  </li>
                  <li><hr class="dropdown-divider"></li>
                  <li>
                    <a class="dropdown-item text-danger" href="javascript:void(0);" onclick="confirmarEliminacionSeccion({{ $seccion->id }}, @js($seccion->titulo_step))">
                      <i class="ti ti-trash me-1"></i> Eliminar
                    </a>
                  </li>
                </ul>
              </div>
            </div>
          </h2>

          <div
            id="collapseSeccion{{ $seccion->id }}"
            class="accordion-collapse collapse"
            aria-labelledby="headingSeccion{{ $seccion->id }}"
            data-bs-parent="#accordionSecciones"
            wire:ignore.self
          >
            <div class="accordion-body bg-lighter pt-2">
              <div class="p-2 mb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-black d-block">{{ $seccion->subtitulo ?: 'Sin subtítulo o instrucción.' }}</small>
                <button type="button" wire:click="abrirVistaPreviaSeccion({{ $seccion->id }})" class="btn btn-xs btn-outline-primary rounded-pill">
                  <i class="ti ti-eye me-1"></i> Vista previa
                </button>
              </div>

              {{-- Listado de Campos de la Sección --}}
              <div class="listadoCampos mt-2" data-seccion-id="{{ $seccion->id }}" id="accordionCampos{{ $seccion->id }}">
                @forelse ($seccion->campos as $campo)
                  @php
                    $metaTipo = match ((int) $campo->tipo_campo_tiempo_con_dios_id) {
                        1 => ['icono' => 'ti-align-left', 'color' => 'primary', 'label' => 'Reflexión'],
                        2 => ['icono' => 'ti-code', 'color' => 'info', 'label' => 'HTML'],
                        3 => ['icono' => 'ti-photo', 'color' => 'success', 'label' => 'Imagen'],
                        4 => ['icono' => 'ti-music', 'color' => 'warning', 'label' => 'Reproductor'],
                        5 => ['icono' => 'ti-book', 'color' => 'dark', 'label' => 'Biblia'],
                        default => ['icono' => 'ti-puzzle', 'color' => 'secondary', 'label' => 'Campo'],
                    };

                    $anchoTexto = '100%';
                    if (str_contains($campo->class ?? '', 'col-lg-6') || str_contains($campo->class ?? '', 'col-md-6')) {
                        $anchoTexto = '50%';
                    } elseif (str_contains($campo->class ?? '', 'col-lg-5')) {
                        $anchoTexto = '40% Izq';
                    } elseif (str_contains($campo->class ?? '', 'col-md-7')) {
                        $anchoTexto = '60% Der';
                    }
                  @endphp

                  <div wire:key="campo-{{ $campo->id }}" class="card mb-2 border shadow-none {{ !$campo->activo ? 'opacity-75' : '' }}" data-campo-id="{{ $campo->id }}">
                    <div class="card-body p-2 px-3">
                      <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                        <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">
                          <i class="ti ti-grip-vertical drag-handle-campo text-black cursor-move" title="Arrastrar para reordenar"></i>
                          <span class="badge bg-label-{{ $metaTipo['color'] }} rounded-pill">
                            <i class="ti {{ $metaTipo['icono'] }} ti-xs me-1"></i>{{ $metaTipo['label'] }}
                          </span>
                          <span class="fw-semibold text-heading text-truncate">{{ $campo->nombre }}</span>
                          <span class="badge bg-label-secondary rounded-pill" style="font-size: 0.7rem;">{{ $anchoTexto }}</span>
                          @if ($campo->requerido)
                            <span class="badge bg-label-danger rounded-pill" style="font-size: 0.7rem;">Obligatorio</span>
                          @endif
                          @if (!$campo->activo)
                            <span class="badge bg-label-warning rounded-pill" style="font-size: 0.7rem;">Inactivo</span>
                          @endif
                          @if ($campo->tiempo_con_dios_count > 0)
                            <span class="badge bg-label-info rounded-pill" style="font-size: 0.7rem;">{{ $campo->tiempo_con_dios_count }} resp.</span>
                          @endif
                        </div>

                        <div class="d-flex align-items-center gap-1">
                          <div class="form-check form-switch m-0 me-1">
                            <input
                              class="form-check-input"
                              type="checkbox"
                              role="switch"
                              title="{{ $campo->activo ? 'Inactivar campo' : 'Activar campo' }}"
                              wire:click="toggleCampoActivo({{ $campo->id }})"
                              @checked($campo->activo)
                            >
                          </div>

                          <button class="btn btn-sm btn-icon text-black" type="button" data-bs-toggle="collapse" data-bs-target="#campoDetalle{{ $campo->id }}" aria-expanded="false" wire:ignore.self title="Ver detalle">
                            <i class="ti ti-chevron-down"></i>
                          </button>

                          <button type="button" wire:click="editarCampo({{ $campo->id }})" class="btn btn-sm btn-icon btn-text-primary rounded-pill" title="Editar campo">
                            <i class="ti ti-edit"></i>
                          </button>

                          <button type="button" onclick="confirmarEliminacionCampo({{ $campo->id }}, @js($campo->nombre), {{ $campo->tiempo_con_dios_count }})" class="btn btn-sm btn-icon btn-text-danger rounded-pill" title="Eliminar campo">
                            <i class="ti ti-trash"></i>
                          </button>
                        </div>
                      </div>

                      {{-- Detalle desplegable rápido del campo --}}
                      <div id="campoDetalle{{ $campo->id }}" class="collapse mt-2 pt-2 border-top" wire:ignore.self>
                        @if ((int) $campo->tipo_campo_tiempo_con_dios_id === 1)
                          <div class="small text-black">
                            <strong>Pregunta:</strong> {{ trim(strip_tags($campo->titulo ?: $campo->html)) ?: 'Sin etiqueta' }}
                            <span class="ms-3"><strong>ID:</strong> <code>{{ $campo->name_id }}</code></span>
                            @if ($campo->informacion_de_apoyo)
                              <span class="ms-3"><strong>Ayuda:</strong> {{ $campo->informacion_de_apoyo }}</span>
                            @endif
                          </div>
                        @elseif ((int) $campo->tipo_campo_tiempo_con_dios_id === 2)
                          <div class="p-2 bg-lighter rounded small">{!! $campo->html !!}</div>
                        @elseif ((int) $campo->tipo_campo_tiempo_con_dios_id === 3)
                          <div class="d-flex align-items-center gap-3">
                            @if ($campo->imagen_url)
                              <img src="{{ $campo->imagen_url }}" alt="{{ $campo->nombre }}" class="rounded border" style="max-height: 60px;">
                            @endif
                            <small class="text-black">Archivo: <code>{{ $campo->url_imagen }}</code></small>
                          </div>
                        @elseif ((int) $campo->tipo_campo_tiempo_con_dios_id === 4)
                          <small class="text-black">Muestra el reproductor de audio devocional con la lista de reproducción configurada.</small>
                        @elseif ((int) $campo->tipo_campo_tiempo_con_dios_id === 5)
                          <small class="text-black">Muestra el lector bíblico local o plan lector. <strong>ID:</strong> <code>{{ $campo->name_id }}</code></small>
                        @endif
                      </div>
                    </div>
                  </div>
                @empty
                  <div class="text-center py-3 text-black">
                    <small><i>No hay campos configurados en esta sección.</i></small>
                  </div>
                @endforelse
              </div>

              {{-- Botón inferior para agregar campo por tipo --}}
              <div class="d-flex justify-content-end gap-2 mt-3 mb-1">
                <div class="dropdown d-inline-block">
                  <button class="btn btn-outline-primary btn-sm rounded-pill dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="ti ti-plus me-1"></i> Agregar campo
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                      <a class="dropdown-item" href="javascript:void(0);" wire:click="crearCampoEnSeccion({{ $seccion->id }}, 1)">
                        <i class="ti ti-align-left me-2 text-primary"></i> Campo de Reflexión (Texto)
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item" href="javascript:void(0);" wire:click="crearCampoEnSeccion({{ $seccion->id }}, 3)">
                        <i class="ti ti-photo me-2 text-success"></i> Imagen Ilustrativa
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item" href="javascript:void(0);" wire:click="crearCampoEnSeccion({{ $seccion->id }}, 4)">
                        <i class="ti ti-music me-2 text-warning"></i> Reproductor Musical
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item" href="javascript:void(0);" wire:click="crearCampoEnSeccion({{ $seccion->id }}, 5)">
                        <i class="ti ti-book me-2 text-dark"></i> Lector Bíblico
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item" href="javascript:void(0);" wire:click="crearCampoEnSeccion({{ $seccion->id }}, 2)">
                        <i class="ti ti-code me-2 text-info"></i> Contenido / Instrucciones (HTML)
                      </a>
                    </li>
                  </ul>
                </div>
              </div>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @endif

  {{-- Botón inferior para agregar nueva sección (estilo Cursos) --}}
  <div class="d-grid gap-2 mt-4">
    <button type="button" wire:click="crearSeccion" class="btn btn-primary btn-lg rounded-pill shadow-sm">
      <i class="ti ti-plus me-2"></i> Agregar nueva sección
    </button>
  </div>

  {{-- ======================================================================= --}}
  {{-- OFFCANVAS: CREAR / EDITAR SECCIÓN --}}
  {{-- ======================================================================= --}}
  <div wire:ignore.self class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasSeccion" aria-labelledby="offcanvasSeccionLabel">
    <div class="offcanvas-header border-bottom">
      <h5 id="offcanvasSeccionLabel" class="offcanvas-title fw-semibold text-primary">
        {{ $editandoSeccion ? 'Editar sección' : 'Nueva sección' }}
      </h5>
      <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body">
      <form wire:submit="guardarSeccion" id="formSeccion">
        <div class="mb-3">
          <label class="form-label" for="seccionNombre">Nombre interno <span class="text-danger">*</span></label>
          <input type="text" id="seccionNombre" wire:model="seccionNombre" class="form-control @error('seccionNombre') is-invalid @enderror" placeholder="Ej. Sección 1 - Adoración">
          @error('seccionNombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
          <label class="form-label" for="seccionTituloStep">Título del paso (barra superior) <span class="text-danger">*</span></label>
          <input type="text" id="seccionTituloStep" wire:model="seccionTituloStep" class="form-control @error('seccionTituloStep') is-invalid @enderror" placeholder="Ej. Adoración y oración">
          @error('seccionTituloStep') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
          <label class="form-label" for="seccionTitulo">Título principal en pantalla <span class="text-danger">*</span></label>
          <input type="text" id="seccionTitulo" wire:model="seccionTitulo" class="form-control @error('seccionTitulo') is-invalid @enderror" placeholder="Ej. Conéctate con Dios">
          @error('seccionTitulo') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
          <label class="form-label" for="seccionSubtitulo">Subtítulo / Instrucción</label>
          <textarea id="seccionSubtitulo" wire:model="seccionSubtitulo" rows="3" class="form-control @error('seccionSubtitulo') is-invalid @enderror" placeholder="Describe brevemente qué debe hacer la persona en este paso..."></textarea>
          @error('seccionSubtitulo') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label" for="seccionOrden">Orden</label>
            <input type="number" id="seccionOrden" wire:model="seccionOrden" min="1" class="form-control @error('seccionOrden') is-invalid @enderror">
            @error('seccionOrden') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>
          <div class="col-6 d-flex align-items-end pb-1">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="seccionActivo" wire:model="seccionActivo">
              <label class="form-check-label" for="seccionActivo">Sección activa</label>
            </div>
          </div>
        </div>

        {{-- Selector visual de ícono --}}
        <div class="mb-3">
          <label class="form-label">Ícono del paso</label>
          <div class="input-group input-group-sm mb-2">
            <span class="input-group-text bg-label-primary">
              <i class="{{ $seccionIcono ?: 'ti ti-sparkles' }}"></i>
            </span>
            <input type="text" wire:model="seccionIcono" class="form-control" placeholder="ti ti-sparkles">
          </div>
          <input type="text" wire:model.live.debounce.200ms="busquedaIcono" class="form-control form-control-sm mb-2" placeholder="Buscar ícono (ej. biblia, oración, corazón...)">
          <div class="border rounded p-2 bg-lighter" style="max-height: 165px; overflow-y: auto;">
            <div class="row g-1">
              @foreach ($iconosFiltrados as $ic)
                <div class="col-3">
                  <button
                    type="button"
                    wire:click="seleccionarIcono('{{ $ic['clase'] }}')"
                    class="btn btn-sm w-100 d-flex flex-column align-items-center py-2 {{ $seccionIcono === $ic['clase'] ? 'btn-primary' : 'btn-outline-secondary border-0' }}"
                    title="{{ $ic['etiqueta'] }}"
                  >
                    <i class="{{ $ic['clase'] }} ti-sm"></i>
                    <span class="text-truncate w-100 mt-1" style="font-size: 0.65rem;">{{ $ic['etiqueta'] }}</span>
                  </button>
                </div>
              @endforeach
            </div>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
          <button type="button" class="btn btn-label-secondary rounded-pill" data-bs-dismiss="offcanvas">Cancelar</button>
          <button type="submit" class="btn btn-primary rounded-pill" wire:loading.attr="disabled" wire:target="guardarSeccion">
            <span wire:loading.remove wire:target="guardarSeccion">Guardar</span>
            <span wire:loading wire:target="guardarSeccion"><span class="spinner-border spinner-border-sm me-1"></span>Guardando...</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  {{-- ======================================================================= --}}
  {{-- OFFCANVAS: CREAR / EDITAR CAMPO --}}
  {{-- ======================================================================= --}}
  <div wire:ignore.self class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasCampo" aria-labelledby="offcanvasCampoLabel" style="width: 480px; max-width: 100vw;">
    <div class="offcanvas-header border-bottom">
      <h5 id="offcanvasCampoLabel" class="offcanvas-title fw-semibold text-primary">
        {{ $editandoCampo ? 'Editar campo' : 'Nuevo campo' }}
      </h5>
      <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body">
      <form wire:submit="guardarCampo" id="formCampo">
        <div class="mb-3">
          <label class="form-label fw-semibold" for="campoTipoId">Tipo de Campo <span class="text-danger">*</span></label>
          <select id="campoTipoId" wire:model.live="campoTipoId" class="form-select" @disabled($editandoCampo && $campoTieneRespuestas)>
            @foreach ($tiposCampo as $tipo)
              <option value="{{ $tipo->id }}">
                @switch($tipo->id)
                  @case(1) Campo de Reflexión (Texto largo encriptado) @break
                  @case(2) Contenido / Instrucciones (HTML) @break
                  @case(3) Imagen Ilustrativa @break
                  @case(4) Reproductor Musical @break
                  @case(5) Lector Bíblico (Biblia Local / Plan Lector) @break
                  @default {{ ucfirst($tipo->nombre) }}
                @endswitch
              </option>
            @endforeach
          </select>
          @if ($editandoCampo && $campoTieneRespuestas)
            <small class="text-warning d-block mt-1">
              <i class="ti ti-lock ti-xs me-1"></i>No se puede cambiar el tipo porque ya tiene respuestas guardadas.
            </small>
          @endif
        </div>

        <div class="mb-3">
          <label class="form-label" for="campoNombre">Nombre interno <span class="text-danger">*</span></label>
          <input type="text" id="campoNombre" wire:model.live.debounce.300ms="campoNombre" class="form-control @error('campoNombre') is-invalid @enderror" placeholder="Ej. ¿Qué te habló Dios?">
          @error('campoNombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        {{-- TIPO 1: TEXTFIELD --}}
        @if ((int) $campoTipoId === 1)
          <div class="p-3 rounded-3 bg-lighter border mb-3">
            <h6 class="fw-semibold text-primary mb-3"><i class="ti ti-align-left me-1"></i> Configuración de Reflexión</h6>

            <div class="mb-3">
              <label class="form-label" for="campoEtiquetaPregunta">Pregunta o etiqueta visible <span class="text-danger">*</span></label>
              <input type="text" id="campoEtiquetaPregunta" wire:model="campoEtiquetaPregunta" class="form-control @error('campoEtiquetaPregunta') is-invalid @enderror" placeholder="Ej. Pecados y errores que debo confesar">
              @error('campoEtiquetaPregunta') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
              <label class="form-label" for="campoPlaceholder">Placeholder (texto guía dentro de la caja)</label>
              <input type="text" id="campoPlaceholder" wire:model="campoPlaceholder" class="form-control" placeholder="Escribe aquí">
            </div>

            <div class="mb-3">
              <label class="form-label" for="campoInfoApoyo">Información de apoyo (opcional)</label>
              <input type="text" id="campoInfoApoyo" wire:model="campoInfoApoyo" class="form-control" placeholder="Texto breve de ayuda debajo del campo">
            </div>

            <div class="mb-3">
              <label class="form-label" for="campoNameId">Identificador técnico (<code>name_id</code>) <span class="text-danger">*</span></label>
              <input
                type="text"
                id="campoNameId"
                wire:model="campoNameId"
                class="form-control @error('campoNameId') is-invalid @enderror"
                placeholder="ej. queTeHabloDios"
                @readonly($editandoCampo && $campoTieneRespuestas)
              >
              @error('campoNameId') <div class="invalid-feedback">{{ $message }}</div> @enderror
              @if ($editandoCampo && $campoTieneRespuestas)
                <small class="text-black">Bloqueado para proteger el historial encriptado.</small>
              @endif
            </div>

            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="campoRequerido" wire:model="campoRequerido">
              <label class="form-check-label" for="campoRequerido">Campo obligatorio para avanzar de paso</label>
            </div>
          </div>

        {{-- TIPO 2: HTML --}}
        @elseif ((int) $campoTipoId === 2)
          <div class="p-3 rounded-3 bg-lighter border mb-3">
            <h6 class="fw-semibold text-info mb-2"><i class="ti ti-code me-1"></i> Contenido / Instrucciones</h6>

            <div class="d-flex flex-wrap gap-1 mb-2">
              <button type="button" wire:click="aplicarPlantillaHtml('pasos')" class="btn btn-xs btn-outline-info rounded-pill">
                + Pasos numerados
              </button>
              <button type="button" wire:click="aplicarPlantillaHtml('divisor')" class="btn btn-xs btn-outline-info rounded-pill">
                + Divisor con texto
              </button>
              <button type="button" wire:click="aplicarPlantillaHtml('cita')" class="btn btn-xs btn-outline-info rounded-pill">
                + Recuadro destacado
              </button>
            </div>

            <div class="mb-2">
              <textarea wire:model.live.debounce.300ms="campoHtml" rows="5" class="form-control font-monospace small @error('campoHtml') is-invalid @enderror" placeholder="Escribe o inserta una plantilla HTML..."></textarea>
              @error('campoHtml') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            @if (trim($campoHtml) !== '')
              <label class="form-label small text-black mb-1">Vista previa:</label>
              <div class="p-2 bg-white border rounded">
                {!! $campoHtml !!}
              </div>
            @endif
          </div>

        {{-- TIPO 3: IMAGEN --}}
        @elseif ((int) $campoTipoId === 3)
          <div class="p-3 rounded-3 bg-lighter border mb-3">
            <h6 class="fw-semibold text-success mb-2"><i class="ti ti-photo me-1"></i> Imagen Ilustrativa</h6>

            <div class="d-flex flex-column align-items-center mb-3">
              <div class="position-relative d-inline-block">
                @php
                  $srcPreview = $imagenBase64 !== ''
                    ? $imagenBase64
                    : ($campoUrlImagen !== '' ? tenant_asset('img/tiempo-con-dios/' . $campoUrlImagen) : Storage::disk('global_media')->url('placeholder.jpg'));
                @endphp
                <img
                  id="preview-imagen-campo"
                  src="{{ $srcPreview }}"
                  alt="Vista previa"
                  class="rounded border bg-white"
                  style="width: 180px; height: 180px; object-fit: contain;"
                >
                <button
                  type="button"
                  class="btn btn-sm btn-icon btn-primary rounded-circle position-absolute bottom-0 end-0 mb-n2 me-n2 shadow"
                  data-bs-toggle="modal"
                  data-bs-target="#modalCropperImagen"
                  title="Subir y recortar imagen"
                >
                  <i class="ti ti-camera"></i>
                </button>
              </div>
              <small class="text-black mt-3">Haz clic en el ícono de cámara para subir y recortar una imagen.</small>
              @error('imagenUpload') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
              @if ($campoUrlImagen !== '' && $imagenBase64 === '')
                <small class="text-black mt-1">Actual: <code>{{ $campoUrlImagen }}</code></small>
              @endif
            </div>

            @if (count($this->imagenesExistentes) > 0)
              <label class="form-label small text-black">O reutiliza una imagen existente:</label>
              <div class="d-flex flex-wrap gap-2 p-2 bg-white border rounded" style="max-height: 130px; overflow-y: auto;">
                @foreach ($this->imagenesExistentes as $img)
                  <button
                    type="button"
                    wire:click="seleccionarImagenExistente('{{ $img['nombre'] }}')"
                    class="btn p-1 border {{ $campoUrlImagen === $img['nombre'] && $imagenBase64 === '' ? 'border-primary border-2' : '' }}"
                    title="{{ $img['nombre'] }}"
                  >
                    <img src="{{ $img['url'] }}" alt="{{ $img['nombre'] }}" style="width: 48px; height: 48px; object-fit: cover;" class="rounded">
                  </button>
                @endforeach
              </div>
            @endif
          </div>

        {{-- TIPO 4: REPRODUCTOR --}}
        @elseif ((int) $campoTipoId === 4)
          <div class="alert alert-warning border-0 mb-3">
            <div class="d-flex align-items-start gap-2">
              <i class="ti ti-music ti-md mt-1"></i>
              <div class="small">
                <strong>Reproductor Musical:</strong> Este bloque muestra automáticamente el reproductor devocional. Puedes gestionar las canciones en
                <a href="{{ route('configuracion.gestionar-lista-reproduccion') }}" target="_blank" class="fw-semibold text-decoration-underline">Lista de reproducción</a>.
              </div>
            </div>
          </div>

        {{-- TIPO 5: BIBLIA --}}
        @elseif ((int) $campoTipoId === 5)
          <div class="p-3 rounded-3 bg-lighter border mb-3">
            <h6 class="fw-semibold text-dark mb-2"><i class="ti ti-book me-1"></i> Lector Bíblico</h6>
            <p class="small text-black mb-3">
              Activa el motor de Biblia Local (o el Plan Lector si el usuario eligió un plan). Los versículos subrayados se guardan encriptados en formato JSON.
            </p>

            <div class="mb-3">
              <label class="form-label" for="campoNameIdBiblia">Identificador técnico (<code>name_id</code>) <span class="text-danger">*</span></label>
              <input
                type="text"
                id="campoNameIdBiblia"
                wire:model="campoNameId"
                class="form-control @error('campoNameId') is-invalid @enderror"
                @readonly($editandoCampo && $campoTieneRespuestas)
              >
              @error('campoNameId') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="campoRequeridoBiblia" wire:model="campoRequerido">
              <label class="form-check-label" for="campoRequeridoBiblia">Obligar a seleccionar al menos un versículo</label>
            </div>
          </div>
        @endif

        {{-- SELECTOR VISUAL DE DISPOSICIÓN Y ANCHO --}}
        <div class="mb-3">
          <label class="form-label fw-semibold">Disposición y ancho en pantalla</label>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <button type="button" wire:click="$set('anchoPreset', 'full')" class="btn btn-sm w-100 text-start {{ $anchoPreset === 'full' ? 'btn-primary' : 'btn-outline-secondary' }}">
                <i class="ti ti-rectangle me-1"></i> 100% Completo
              </button>
            </div>
            <div class="col-6">
              <button type="button" wire:click="$set('anchoPreset', 'half')" class="btn btn-sm w-100 text-start {{ $anchoPreset === 'half' ? 'btn-primary' : 'btn-outline-secondary' }}">
                <i class="ti ti-layout-columns me-1"></i> 50% / 50%
              </button>
            </div>
            <div class="col-6">
              <button type="button" wire:click="$set('anchoPreset', 'pampe_img')" class="btn btn-sm w-100 text-start {{ $anchoPreset === 'pampe_img' ? 'btn-primary' : 'btn-outline-secondary' }}">
                <i class="ti ti-layout-sidebar me-1"></i> 40% Izquierda
              </button>
            </div>
            <div class="col-6">
              <button type="button" wire:click="$set('anchoPreset', 'pampe_text')" class="btn btn-sm w-100 text-start {{ $anchoPreset === 'pampe_text' ? 'btn-primary' : 'btn-outline-secondary' }}">
                <i class="ti ti-layout-sidebar-right me-1"></i> 60% Derecha
              </button>
            </div>
          </div>

          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="ocultarEnMovil" wire:model.live="ocultarEnMovil">
            <label class="form-check-label small" for="ocultarEnMovil">Ocultar este elemento en celulares (<code>d-none d-sm-block</code>)</label>
          </div>

          <details class="small">
            <summary class="text-black cursor-pointer">Clase CSS avanzada</summary>
            <input type="text" wire:model="campoClass" class="form-control form-control-sm mt-2 @error('campoClass') is-invalid @enderror">
            @error('campoClass') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </details>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label" for="campoOrden">Orden</label>
            <input type="number" id="campoOrden" wire:model="campoOrden" min="1" class="form-control">
          </div>
          <div class="col-6 d-flex align-items-end pb-1">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="campoActivo" wire:model="campoActivo">
              <label class="form-check-label" for="campoActivo">Campo activo</label>
            </div>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
          <button type="button" class="btn btn-label-secondary rounded-pill" data-bs-dismiss="offcanvas">Cancelar</button>
          <button type="submit" class="btn btn-primary rounded-pill" wire:loading.attr="disabled" wire:target="guardarCampo, imagenUpload">
            <span wire:loading.remove wire:target="guardarCampo">Guardar Campo</span>
            <span wire:loading wire:target="guardarCampo"><span class="spinner-border spinner-border-sm me-1"></span>Guardando...</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  {{-- ======================================================================= --}}
  {{-- MODAL: VISTA PREVIA DEL PASO --}}
  {{-- ======================================================================= --}}
  <div wire:ignore.self class="modal fade" id="modalVistaPreviaPaso" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header border-bottom pb-5">
          <h5 class="modal-title fw-semibold">
            <i class="ti ti-eye me-1 text-primary"></i> Vista Previa del Paso (Simulador)
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4" style="background-color: #f8f7fa;">
          @if ($seccionPreview)
            <div class="col-12 col-lg-10 offset-lg-1 bg-white p-4 rounded-3 shadow-sm">
              <div class="p-2 col-12">
                <div class="d-flex align-items-start p-2 mt-1">
                  <div class="badge rounded rounded-circle bg-label-primary p-3 me-2">
                    <i class="{{ $seccionPreview->icono ?: 'ti ti-sparkles' }} ti-md"></i>
                  </div>
                  <div class="my-auto ms-1">
                    <small class="text-black">Paso {{ $numeroPasoPreview }} de {{ $totalSeccionesActivas }}</small>
                    <h6 class="mb-0">{{ $seccionPreview->titulo_step }}</h6>
                  </div>
                </div>
                <div class="progress mx-2" style="height: 8px;">
                  <div class="progress-bar" role="progressbar" style="width: {{ ($numeroPasoPreview / $totalSeccionesActivas) * 100 }}%;"></div>
                </div>
              </div>

              <div class="row mt-4 m-0 p-2">
                <h4 class="fw-semibold text-black mb-0">{{ $seccionPreview->titulo }}</h4>
                @if ($seccionPreview->subtitulo)
                  <p class="text-black my-3 fs-6">{{ $seccionPreview->subtitulo }}</p>
                @endif

                @forelse ($seccionPreview->campos->where('activo', true) as $campo)
                  @if ((int) $campo->tipo_campo_tiempo_con_dios_id === 1)
                    <div class="{{ $campo->class }}">
                      @if ($campo->titulo)
                        <label class="form-label">{{ $campo->titulo }}</label>
                      @else
                        {!! $campo->html !!}
                      @endif
                      <textarea class="form-control" rows="3" placeholder="{{ $campo->placeholder }}" disabled></textarea>
                      @if ($campo->informacion_de_apoyo)
                        <div class="ti-12px mt-2"><i class="text-info ti ti-info-circle me-1"></i>{{ $campo->informacion_de_apoyo }}</div>
                      @endif
                    </div>
                  @elseif ((int) $campo->tipo_campo_tiempo_con_dios_id === 2)
                    <div class="{{ $campo->class }}">
                      {!! $campo->html !!}
                    </div>
                  @elseif ((int) $campo->tipo_campo_tiempo_con_dios_id === 3)
                    <div class="{{ $campo->class }}">
                      @if ($campo->imagen_url)
                        <img class="img-fluid rounded" src="{{ $campo->imagen_url }}" alt="{{ $campo->nombre }}" style="max-height: 260px;" />
                      @endif
                    </div>
                  @elseif ((int) $campo->tipo_campo_tiempo_con_dios_id === 4)
                    <div class="{{ $campo->class }}">
                      <div class="card border bg-label-secondary p-4 text-center">
                        <i class="ti ti-music ti-xl text-primary mb-2"></i>
                        <h6 class="mb-1 fw-semibold">Reproductor Musical Devocional</h6>
                        <small class="text-black">Aquí se renderiza el reproductor interactivo de audio.</small>
                      </div>
                    </div>
                  @elseif ((int) $campo->tipo_campo_tiempo_con_dios_id === 5)
                    <div class="{{ $campo->class }}">
                      <div class="card border border-primary border-dashed p-4 text-center bg-lighter">
                        <i class="ti ti-book ti-xl text-primary mb-2"></i>
                        <h6 class="mb-1 fw-semibold">Lector Bíblico Integrado</h6>
                        <small class="text-black">Aquí se renderiza la Biblia Local (RVR1960, TLA, NTV, NVI, LBLA) o el Plan Lector activo.</small>
                      </div>
                    </div>
                  @endif
                @empty
                  <div class="col-12 text-center py-4 text-black">
                    No hay campos activos en esta sección para previsualizar.
                  </div>
                @endforelse
              </div>
            </div>
          @endif
        </div>
        <div class="modal-footer border-top pt-5">
          <button type="button" class="btn btn-outline-primary rounded-pill" data-bs-dismiss="modal">Cerrar vista previa</button>
        </div>
      </div>
    </div>
  </div>

  {{-- ======================================================================= --}}
  {{-- MODAL: CROPPER DE IMAGEN (ESTILO VERSÍCULO DIARIO) --}}
  {{-- ======================================================================= --}}
  <div wire:ignore class="modal fade modal-img" id="modalCropperImagen" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-simple">
      <div class="modal-content">
        <div class="modal-body">
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          <div class="text-center mb-4">
            <h3 class="mb-2"><i class="ti ti-camera ti-lg"></i> Subir imagen</h3>
            <p class="text-black">Selecciona y recorta la imagen para este paso</p>
          </div>

          <div class="row">
            <div class="col-12">
              <div class="mb-3">
                <label class="form-label fw-bold">Paso #1 Selecciona la imagen</label>
                <input class="form-control" type="file" id="cropperImageUploadCampo" accept="image/*">
              </div>

              <div class="mb-2">
                <label class="form-label fw-bold">Paso #2 Recorta la imagen</label>
                <div class="d-flex flex-wrap gap-1 mb-2">
                  <button type="button" class="btn btn-xs btn-outline-primary rounded-pill btn-aspect-ratio active" data-ratio="NaN">Libre</button>
                  <button type="button" class="btn btn-xs btn-outline-primary rounded-pill btn-aspect-ratio" data-ratio="1">1:1 Cuadrada</button>
                  <button type="button" class="btn btn-xs btn-outline-primary rounded-pill btn-aspect-ratio" data-ratio="0.5625">9:16 Vertical</button>
                  <button type="button" class="btn btn-xs btn-outline-primary rounded-pill btn-aspect-ratio" data-ratio="1.7777">16:9 Horizontal</button>
                </div>
                <div class="text-center border rounded p-2 bg-lighter" style="max-height: 360px; overflow: hidden;">
                  <img src="{{ Storage::disk('global_media')->url('placeholder.jpg') }}" class="w-100" id="croppingImageCampo" alt="cropper" style="max-height: 340px;">
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <div class="col-12 text-center">
            <button type="button" class="btn btn-outline-secondary rounded-pill me-sm-3 me-1 px-5" data-bs-dismiss="modal">Cancelar</button>
            <button type="button" id="btnRecortarImagenCampo" class="btn btn-primary rounded-pill me-sm-3 me-1 px-5" data-bs-dismiss="modal">Recortar y usar</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  @assets
    @vite(['resources/assets/vendor/libs/sortablejs/sortable.js'])
  @endassets
</div>

@script
<script>
  const offcanvasSeccionEl = document.getElementById('offcanvasSeccion');
  const offcanvasCampoEl = document.getElementById('offcanvasCampo');
  const modalPreviewEl = document.getElementById('modalVistaPreviaPaso');

  const getOffcanvasSeccion = () => bootstrap.Offcanvas.getOrCreateInstance(offcanvasSeccionEl);
  const getOffcanvasCampo = () => bootstrap.Offcanvas.getOrCreateInstance(offcanvasCampoEl);
  const getModalPreview = () => bootstrap.Modal.getOrCreateInstance(modalPreviewEl);

  // Asegurar que el backdrop del offcanvas nunca desaparezca tras un re-render de Livewire
  const asegurarBackdropOffcanvas = () => {
    const abierto = document.querySelector('#offcanvasSeccion.show, #offcanvasCampo.show');
    if (abierto && !document.querySelector('.offcanvas-backdrop')) {
      const backdrop = document.createElement('div');
      backdrop.className = 'offcanvas-backdrop fade show';
      backdrop.addEventListener('click', () => {
        bootstrap.Offcanvas.getInstance(abierto)?.hide();
      });
      document.body.appendChild(backdrop);
    }
  };

  const limpiarBackdropSiCerrados = () => {
    const abierto = document.querySelector('#offcanvasSeccion.show, #offcanvasCampo.show');
    if (!abierto) {
      document.querySelectorAll('.offcanvas-backdrop').forEach(el => el.remove());
    }
  };

  [offcanvasSeccionEl, offcanvasCampoEl].forEach((el) => {
    if (!el) return;
    el.addEventListener('shown.bs.offcanvas', () => {
      const backdrop = document.querySelector('.offcanvas-backdrop');
      if (backdrop && backdrop.parentElement !== document.body) {
        document.body.appendChild(backdrop);
      }
      asegurarBackdropOffcanvas();
    });
    el.addEventListener('hidden.bs.offcanvas', limpiarBackdropSiCerrados);
  });

  Livewire.hook('morphed', () => {
    asegurarBackdropOffcanvas();
  });

  // Lógica de CropperJS para imágenes de Tiempo con Dios
  const modalCropperEl = document.getElementById('modalCropperImagen');
  const croppingImageCampo = document.getElementById('croppingImageCampo');
  const uploadCampo = document.getElementById('cropperImageUploadCampo');
  const btnRecortarCampo = document.getElementById('btnRecortarImagenCampo');
  let cropperCampo = null;

  if (modalCropperEl && croppingImageCampo) {
    modalCropperEl.addEventListener('shown.bs.modal', () => {
      if (!cropperCampo && typeof Cropper !== 'undefined') {
        cropperCampo = new Cropper(croppingImageCampo, {
          zoomable: false,
          aspectRatio: NaN,
          cropBoxResizable: true,
          viewMode: 1
        });
      }
    });

    document.querySelectorAll('.btn-aspect-ratio').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.btn-aspect-ratio').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        if (cropperCampo) {
          const ratio = parseFloat(btn.dataset.ratio);
          cropperCampo.setAspectRatio(Number.isNaN(ratio) ? NaN : ratio);
        }
      });
    });

    if (uploadCampo) {
      uploadCampo.addEventListener('change', function (e) {
        if (e.target.files && e.target.files.length) {
          const fileType = e.target.files[0].type;
          if (fileType.includes('image/')) {
            if (cropperCampo && typeof cropperCampo.destroy === 'function') {
              cropperCampo.destroy();
              cropperCampo = null;
            }
            const reader = new FileReader();
            reader.onload = function (ev) {
              if (ev.target.result && typeof Cropper !== 'undefined') {
                croppingImageCampo.src = ev.target.result;
                cropperCampo = new Cropper(croppingImageCampo, {
                  zoomable: false,
                  aspectRatio: NaN,
                  cropBoxResizable: true,
                  viewMode: 1
                });
              }
            };
            reader.readAsDataURL(e.target.files[0]);
          } else {
            Swal.fire({ icon: 'error', title: 'Archivo no válido', text: 'Por favor selecciona una imagen.' });
          }
        }
      });
    }

    if (btnRecortarCampo) {
      btnRecortarCampo.addEventListener('click', function (e) {
        e.preventDefault();
        if (!cropperCampo) return;
        const imgSrc = cropperCampo.getCroppedCanvas({
          maxWidth: 1280,
          maxHeight: 1280
        }).toDataURL('image/png');

        const previewImg = document.getElementById('preview-imagen-campo');
        if (previewImg) {
          previewImg.src = imgSrc;
        }
        $wire.set('imagenBase64', imgSrc);
      });
    }
  }

  window.initSortableSecciones = function () {
    const listadoSecciones = document.querySelector('.listadoSecciones');
    if (listadoSecciones && typeof Sortable !== 'undefined') {
      if (listadoSecciones.sortableInstance) {
        listadoSecciones.sortableInstance.destroy();
      }
      listadoSecciones.sortableInstance = Sortable.create(listadoSecciones, {
        animation: 150,
        handle: '.drag-handle',
        onEnd: function () {
          let nuevoOrden = [];
          listadoSecciones.querySelectorAll(':scope > [data-seccion-id]').forEach((el, index) => {
            nuevoOrden.push({
              id: el.dataset.seccionId,
              orden: index + 1
            });
          });
          $wire.actualizarOrdenSecciones(JSON.stringify(nuevoOrden));
        }
      });
    }
  };

  window.initSortableCampos = function () {
    if (typeof Sortable === 'undefined') return;
    document.querySelectorAll('.listadoCampos').forEach((contenedor) => {
      if (contenedor.sortableInstance) {
        contenedor.sortableInstance.destroy();
      }
      contenedor.sortableInstance = Sortable.create(contenedor, {
        animation: 150,
        handle: '.drag-handle-campo',
        onEnd: function () {
          const seccionId = contenedor.dataset.seccionId;
          let nuevoOrden = [];
          contenedor.querySelectorAll(':scope > [data-campo-id]').forEach((el, index) => {
            nuevoOrden.push({
              id: el.dataset.campoId,
              orden: index + 1
            });
          });
          $wire.actualizarOrdenCampos(seccionId, JSON.stringify(nuevoOrden));
        }
      });
    });
  };

  initSortableSecciones();
  initSortableCampos();

  $wire.on('refreshSortable', () => {
    setTimeout(() => {
      initSortableSecciones();
      initSortableCampos();
    }, 200);
  });

  $wire.on('refreshSortableCampos', () => {
    setTimeout(() => {
      initSortableCampos();
    }, 200);
  });

  $wire.on('seccionCreada', (data) => {
    const payload = Array.isArray(data) ? data[0] : data;
    setTimeout(() => {
      const seccionId = payload?.seccionId;
      if (!seccionId) return;
      const el = document.querySelector(`[data-seccion-id="${seccionId}"]`);
      if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        const collapseEl = document.getElementById(`collapseSeccion${seccionId}`);
        if (collapseEl) {
          bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false }).show();
        }
      }
    }, 250);
  });

  Livewire.on('abrir-offcanvas-seccion', () => {
    getOffcanvasSeccion().show();
  });

  Livewire.on('cerrar-offcanvas-seccion', () => {
    getOffcanvasSeccion().hide();
  });

  Livewire.on('abrir-offcanvas-campo', () => {
    getOffcanvasCampo().show();
  });

  Livewire.on('cerrar-offcanvas-campo', () => {
    getOffcanvasCampo().hide();
  });

  Livewire.on('abrir-modal-vista-previa', () => {
    getModalPreview().show();
  });

  Livewire.on('msn', (data) => {
    const payload = Array.isArray(data) ? data[0] : data;
    Swal.fire({
      icon: payload.icono || 'info',
      title: payload.titulo || '',
      text: payload.texto || '',
      timer: payload.icono === 'success' ? 2200 : undefined,
      showConfirmButton: payload.icono !== 'success',
      customClass: {
        confirmButton: 'btn btn-primary rounded-pill'
      },
      buttonsStyling: false
    });
  });

  window.confirmarEliminacionSeccion = function (id, nombre) {
    Swal.fire({
      title: '¿Eliminar sección?',
      text: `Se eliminará "${nombre}" y todos sus campos si no tienen respuestas históricas.`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí, eliminar',
      cancelButtonText: 'Cancelar',
      customClass: {
        confirmButton: 'btn btn-danger rounded-pill me-2',
        cancelButton: 'btn btn-label-secondary rounded-pill'
      },
      buttonsStyling: false
    }).then((result) => {
      if (result.isConfirmed) {
        $wire.call('eliminarSeccion', id);
      }
    });
  };

  window.confirmarEliminacionCampo = function (id, nombre, totalRespuestas) {
    if (totalRespuestas > 0) {
      Swal.fire({
        icon: 'warning',
        title: 'No se puede eliminar',
        text: `El campo "${nombre}" tiene ${totalRespuestas} respuesta(s) guardada(s). Inactívalo desde el interruptor para ocultarlo sin perder el historial.`,
        confirmButtonText: 'Entendido',
        customClass: {
          confirmButton: 'btn btn-primary rounded-pill'
        },
        buttonsStyling: false
      });
      return;
    }

    Swal.fire({
      title: '¿Eliminar campo?',
      text: `¿Estás seguro de eliminar el campo "${nombre}"?`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí, eliminar',
      cancelButtonText: 'Cancelar',
      customClass: {
        confirmButton: 'btn btn-danger rounded-pill me-2',
        cancelButton: 'btn btn-label-secondary rounded-pill'
      },
      buttonsStyling: false
    }).then((result) => {
      if (result.isConfirmed) {
        $wire.call('eliminarCampo', id);
      }
    });
  };
</script>
@endscript
