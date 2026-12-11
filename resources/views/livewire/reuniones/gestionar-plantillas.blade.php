<div>
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h4 class="mb-1 fw-semibold text-primary">Plantillas de estructura de reunión</h4>
      <p class="mb-0 text-black">Define secciones (Antes, Durante, Después o Paralelo), duraciones, indicaciones y servicios u oficios.</p>
    </div>
    <div>
      @if (!$modoFormulario)
        <button type="button" wire:click="abrirFormularioNueva" class="btn btn-primary rounded-pill">
          <i class="ti ti-plus me-1"></i> Nueva plantilla
        </button>
      @else
        <button type="button" wire:click="cancelarFormulario" class="btn btn-outline-secondary rounded-pill">
          <i class="ti ti-arrow-left me-1"></i> Volver al listado
        </button>
      @endif
    </div>
  </div>


  @if ($modoFormulario)
    <form wire:submit.prevent="guardarPlantilla">

      <div class="mt-10">
        <h5 class="fw-semibold mb-3">
            {{ $plantillaEditandoId ? 'Editar plantilla' : 'Crear nueva plantilla' }}
          </h5>

          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Nombre de la plantilla</label>
              <input type="text" wire:model="nombre" class="form-control @error('nombre') is-invalid @enderror" placeholder="Ej. Culto Dominical General">
              @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Descripción (opcional)</label>
              <input type="text" wire:model="descripcion" class="form-control @error('descripcion') is-invalid @enderror" placeholder="Breve descripción de uso">
              @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2 d-flex align-items-end">
              <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="plantillaActivaSwitch" wire:model="activa">
                <label class="form-check-label" for="plantillaActivaSwitch">Activa</label>
              </div>
            </div>
          </div>
      </div>
      <div class="card border shadow-none">
        <div class="card-body p-4">


          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0 fw-semibold text-black">Bloques y oficios</h6>
          </div>

          @error('bloques') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror

          <div class="d-flex flex-column gap-3">
            @foreach ($bloques as $indiceBloque => $bloque)
              <div class="p-3 rounded-3 border border-dashed" wire:key="bloque-{{ $indiceBloque }}">
                <div class="row g-2 align-items-end mb-3">
                  <div class="col-md-4">
                    <label class="form-label small text-black mb-1">Nombre del bloque #{{ $indiceBloque + 1 }}</label>
                    <input type="text" wire:model="bloques.{{ $indiceBloque }}.nombre" class="form-control @error('bloques.'.$indiceBloque.'.nombre') is-invalid @enderror" placeholder="Ej. Bienvenida, Alabanza, Video anuncios">
                    @error('bloques.'.$indiceBloque.'.nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                  </div>
                  <div class="col-md-3">
                    <label class="form-label small text-black mb-1">Momento</label>
                    <select wire:model.live="bloques.{{ $indiceBloque }}.tipo_horario" class="form-select">
                      <option value="antes">Antes (Preámbulo)</option>
                      <option value="durante">Durante (Programa)</option>
                      <option value="despues">Después (Cierre)</option>
                      <option value="manual">Paralelo / Manual</option>
                    </select>
                  </div>
                  @if (($bloque['tipo_horario'] ?? 'durante') === 'antes')
                    <div class="col-md-2">
                      <label class="form-label small text-black mb-1">Min. antes</label>
                      <input type="number" min="0" max="600" wire:model="bloques.{{ $indiceBloque }}.minutos_antes" class="form-control" placeholder="Ej. 30">
                    </div>
                  @endif
                  <div class="col-md-2">
                    <label class="form-label small text-black mb-1">Duración (min)</label>
                    <input type="number" min="1" max="600" wire:model="bloques.{{ $indiceBloque }}.duracion_minutos" class="form-control" placeholder="Ej. 15">
                  </div>
                  <div class="col-auto d-flex gap-1">
                    <button type="button" wire:click="moverBloque({{ $indiceBloque }}, 'arriba')" class="btn btn-sm btn-icon btn-outline-secondary rounded-pill" title="Subir" @disabled($indiceBloque === 0)>
                      <i class="ti ti-arrow-up"></i>
                    </button>
                    <button type="button" wire:click="moverBloque({{ $indiceBloque }}, 'abajo')" class="btn btn-sm btn-icon btn-outline-secondary rounded-pill" title="Bajar" @disabled($indiceBloque === count($bloques) - 1)>
                      <i class="ti ti-arrow-down"></i>
                    </button>
                    <button type="button" wire:click="eliminarBloque({{ $indiceBloque }})" class="btn btn-sm btn-icon btn-outline-danger rounded-pill" title="Eliminar bloque" @disabled(count($bloques) === 1)>
                      <i class="ti ti-trash"></i>
                    </button>
                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label small text-black mb-1">Indicaciones base del bloque (opcional)</label>
                  <textarea wire:model="bloques.{{ $indiceBloque }}.indicaciones" rows="2" class="form-control form-control-sm" placeholder="Instrucciones que recibirán todos los servidores de este bloque..."></textarea>
                </div>

                <div class="ps-md-3">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-semibold text-black">Oficios / Servicios dentro de este bloque (opcional)</span>
                    <button type="button" wire:click="agregarOficio({{ $indiceBloque }})" class="btn btn-sm btn-secondary rounded-pill">
                      <i class="ti ti-plus me-1"></i> Añadir oficio
                    </button>
                  </div>

                  @if (empty($bloque['oficios']))
                    <p class="small text-black fst-italic mb-0">Bloque solo de programa (sin oficios asignados).</p>
                  @else
                    <div class="row g-2">
                      @foreach ($bloque['oficios'] as $indiceOficio => $oficio)
                        <div class="col-md-6" wire:key="bloque-{{ $indiceBloque }}-oficio-{{ $indiceOficio }}">
                          <div class="d-flex align-items-center gap-2">
                            <input type="text" wire:model="bloques.{{ $indiceBloque }}.oficios.{{ $indiceOficio }}.nombre" class="form-control @error('bloques.'.$indiceBloque.'.oficios.'.$indiceOficio.'.nombre') is-invalid @enderror" placeholder="Ej. Parqueadero, Voces, Bajo">
                            <input type="number" min="1" max="100" wire:model="bloques.{{ $indiceBloque }}.oficios.{{ $indiceOficio }}.cantidad_sugerida" class="form-control text-center flex-shrink-0" style="width: 68px;" title="Cantidad sugerida de personas">
                            <input type="number" min="1" max="600" wire:model="bloques.{{ $indiceBloque }}.oficios.{{ $indiceOficio }}.duracion_minutos" class="form-control text-center flex-shrink-0" style="width: 75px;" placeholder="min" title="Sub-duración en minutos (opcional)">
                            <button type="button" wire:click="eliminarOficio({{ $indiceBloque }}, {{ $indiceOficio }})" class="btn btn-sm btn-icon btn-outline-danger rounded-pill flex-shrink-0" title="Eliminar oficio">
                              <i class="ti ti-x"></i>
                            </button>
                          </div>
                          @error('bloques.'.$indiceBloque.'.oficios.'.$indiceOficio.'.nombre')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                          @enderror
                        </div>
                      @endforeach
                    </div>
                  @endif
                </div>
              </div>
            @endforeach
          </div>

          <div class="d-flex justify-content-center mt-4">
            <button type="button" wire:click="agregarBloque" class="btn btn-sm btn-outline-primary rounded-pill">
              <i class="ti ti-layout-grid-add me-1"></i> Agregar bloque
            </button>
          </div>

        </div>
      </div>
      <div class="d-flex  gap-2 mt-4">
        <button type="submit" class="btn btn-primary rounded-pill"> Guardar plantilla
        </button>
      </div>
    </form>
  @else
    <div class="row mb-3">
      <div class="col-md-5">
        <div class="input-group">
          <span class="input-group-text"><i class="ti ti-search"></i></span>
          <input type="text" wire:model.live.debounce.300ms="buscar" class="form-control" placeholder="Buscar plantilla por nombre...">
        </div>
      </div>
    </div>

    @if ($plantillas->isEmpty())
      <div class="card border border-dashed shadow-none">
        <div class="card-body text-center py-5">
          <i class="ti ti-template fs-1 text-black mb-2 d-block"></i>
          <h6 class="fw-semibold">No hay plantillas creadas todavía</h6>
          <p class="text-black mb-3">Crea tu primera plantilla con bloques y oficios para agilizar la organización de tus reuniones.</p>
          <button type="button" wire:click="abrirFormularioNueva" class="btn btn-primary rounded-pill">
            <i class="ti ti-plus me-1"></i> Crear primera plantilla
          </button>
        </div>
      </div>
    @else
      <div class="row g-4 mt-1">
        @foreach ($plantillas as $plantilla)

          <div class="col equal-height-col col-12 col-md-6" wire:key="plantilla-card-{{ $plantilla->id }}" x-data="{ abierto: true }">
            <div class="card rounded-3 shadow">
              <div class="card-header border-bottom d-flex p-4" style="background-color:#F9F9F9!important">
                <div class="flex-fill row">
                  <div class="col-12">
                    <div class="d-flex flex-column">
                      <small class="fw-semibold ms-1 text-black fs-5">{{ $plantilla->nombre }}</small>
                      <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-pill bg-label-{{ $plantilla->activa ? 'success' : 'secondary' }}">
                          {{ $plantilla->activa ? 'Activa' : 'Inactiva' }}
                        </span>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="flex-fill">
                  <div class="ms-auto">
                    <div class="dropdown zindex-2 p-1 float-end">
                      <button type="button" class="btn btn-sm rounded-pill btn-icon btn-outline-secondary waves-effect" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="ti ti-dots-vertical"></i>
                      </button>
                      <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                          <a class="dropdown-item" href="javascript:void(0);" wire:click="editarPlantilla({{ $plantilla->id }})">Editar</a>
                        </li>
                        <li>
                          <a class="dropdown-item" href="javascript:void(0);" wire:click="alternarActiva({{ $plantilla->id }})">
                            {{ $plantilla->activa ? 'Desactivar' : 'Activar' }}
                          </a>
                        </li>
                        <hr class="dropdown-divider">
                        <li>
                          <a class="dropdown-item text-danger" href="javascript:void(0);" onclick="window.confirmarEliminacionPlantilla({{ $plantilla->id }}, '{{ addslashes($plantilla->nombre) }}')">Eliminar</a>
                        </li>
                      </ul>
                    </div>
                  </div>
                </div>
              </div>

              <div class="card-body p-4" x-show="abierto" x-transition>
                <div class="row">
                  <div class="col-12 mb-2">
                    <small class="fw-semibold text-black">Descripción:</small>
                    <p class="text-black mb-2">{{ $plantilla->descripcion ?: 'Sin descripción' }}</p>
                  </div>

                  @foreach ($plantilla->bloques as $bloque)
                    <div class="col-12 mt-2">
                      <div class="d-flex flex-wrap align-items-center gap-1">
                        <small class="fw-semibold text-black ms-1">{{ $bloque->nombre }}  ({{ $bloque->etiquetaTipoHorario() }}  |   <i class="ti ti-clock me-1"></i> {{ $bloque->duracion_minutos ?? 'N/A' }} min)</small>
                      </div>
                      @if ($bloque->indicaciones)
                        <div class="small text-black ms-1 mt-1"><i class="ti ti-notes me-1"></i>{{ $bloque->indicaciones }}</div>
                      @endif
                      <div>
                        @forelse ($bloque->oficios as $oficio)
                          <span class="btn btn-xs rounded-pill btn-outline-secondary ps-2 pe-2 mt-1">
                            {{ $oficio->nombre }} ({{ $oficio->cantidad_sugerida }})@if($oficio->duracion_minutos) · {{ $oficio->duracion_minutos }}m @endif
                          </span>
                        @empty
                          <p class="text-black small ms-1 mb-0 fst-italic">Solo programa (sin oficios)</p>
                        @endforelse
                      </div>
                      <hr class="border-dashed">
                    </div>
                  @endforeach
                </div>
              </div>

              <div class="card-footer border-top p-1">
                <div class="d-flex justify-content-center">
                  <button type="button" class="btn btn-xs rounded-pill btn-icon btn-outline-secondary waves-effect my-2" @click="abierto = !abierto">
                    <span class="ti" :class="abierto ? 'ti-minus' : 'ti-plus'"></span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif
  @endif

  @script
  <script>
    window.confirmarEliminacionPlantilla = function(id, nombre) {
      Swal.fire({
        title: '¿Eliminar plantilla?',
        text: `Se eliminará la plantilla "${nombre}". Los reportes pasados no se verán afectados.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        customClass: {
          confirmButton: 'btn btn-danger rounded-pill me-2',
          cancelButton: 'btn btn-outline-secondary rounded-pill'
        },
        buttonsStyling: false
      }).then((result) => {
        if (result.isConfirmed) {
          $wire.call('eliminar', id);
        }
      });
    };

    Livewire.on('msn', (data) => {
      const payload = Array.isArray(data) ? data[0] : data;
      if (payload && payload.msnTexto) {
        Swal.fire({
          icon: payload.msnIcono || 'success',
          title: payload.msnTitulo || 'Listo',
          text: payload.msnTexto,
          confirmButtonText: 'Aceptar',
          customClass: {
            confirmButton: 'btn btn-primary rounded-pill'
          },
          buttonsStyling: false
        });
      }
    });
  </script>
  @endscript
</div>
