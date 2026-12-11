<div>
  {{-- Barra superior de estado, tiempos y acciones principales --}}

      <div class="d-flex flex-wrap justify-content-end align-items-center gap-3">
        <div class="d-flex flex-wrap gap-2">
          <div class="dropdown">
            <button type="button" class="btn btn-outline-secondary rounded-pill dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="ti ti-download me-1"></i> Exportar
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li>
                <a class="dropdown-item" href="{{ route('reporteReunion.croquisPdf', $reporteReunion->id) }}" target="_blank">
                  <i class="ti ti-file-type-pdf me-2 text-danger"></i> Descargar croquis (PDF)
                </a>
              </li>
              <li>
                <a class="dropdown-item" href="{{ route('reporteReunion.exportarServidoresExcel', $reporteReunion->id) }}">
                  <i class="ti ti-file-spreadsheet me-2 text-success"></i> Exportar Excel
                </a>
              </li>
            </ul>
          </div>
          <button type="button" wire:click="confirmarYNotificar" class="btn btn-primary rounded-pill">
            <i class="ti ti-send me-1"></i>
            {{ $reporteReunion->estructura_servidores_confirmada ? 'Notificar nuevos cambios' : 'Confirmar y notificar' }}
          </button>
        </div>
      </div>

      <hr class="my-4" />


      @php
        $porcentajeCobertura = $totalOficios > 0 ? round(($oficiosCubiertos / $totalOficios) * 100) : 0;
      @endphp
      <div class="border border-black rounded-3 bg-white p-3 mb-4">
        <div class="row g-3 align-items-center">
          {{-- Estado --}}
          <div class="col-6 col-md-3 border-end-md">
            <small class="text-black d-block mb-1" style="font-size: 0.75rem;">Estado</small>
            <div class="d-flex align-items-center gap-2 fw-semibold text-black">
              <span class="rounded-circle d-inline-block flex-shrink-0 {{ $reporteReunion->estructura_servidores_confirmada ? 'bg-success' : 'bg-warning' }}" style="width: 8px; height: 8px;"></span>
              <span>{{ $reporteReunion->estructura_servidores_confirmada ? 'Confirmada' : 'En borrador' }}</span>
            </div>
          </div>

          {{-- Cobertura --}}
          <div class="col-6 col-md-3 border-end-md">
            <small class="text-black d-block mb-1" style="font-size: 0.75rem;">Cobertura</small>
            <div class="d-flex align-items-center gap-2">
              <span class="fw-semibold text-black">{{ $oficiosCubiertos }} / {{ $totalOficios }}</span>
              <small class="text-black">oficios</small>
            </div>
            <div class="progress mt-1" style="height: 4px; max-width: 120px;">
              <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $porcentajeCobertura }}%;"></div>
            </div>
          </div>

          {{-- Horario --}}
          <div class="col-6 col-md-3 border-end-md">
            <small class="text-black d-block mb-1" style="font-size: 0.75rem;">Horario</small>
            <div class="fw-semibold text-black">
              {{ $resumenTiempos['inicio'] }}@if($resumenTiempos['fin_programa']) – {{ $resumenTiempos['fin_programa'] }}@endif
            </div>
            @if ($resumenTiempos['fin_total'] && $resumenTiempos['fin_total'] !== $resumenTiempos['fin_programa'])
              <small class="text-black">Cierre total: {{ $resumenTiempos['fin_total'] }}</small>
            @endif
          </div>

          {{-- Notificaciones --}}
          <div class="col-6 col-md-3">
            <small class="text-black d-block mb-1" style="font-size: 0.75rem;">Notificaciones</small>
            @if ($pendientesNotificar > 0)
              <div class="fw-semibold text-black">
                <i class="ti ti-bell-ringing text-warning me-1"></i>{{ $pendientesNotificar }} pendiente(s)
              </div>
            @else
              <div class="fw-semibold text-black">
                <i class="ti ti-check text-success me-1"></i>Al día
              </div>
            @endif
          </div>
        </div>
      </div>

  {{-- Encabezado de bloques con botones Cargar plantilla o clonar y Agregar bloque --}}
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h5 class="mb-0 fw-semibold text-black">Estructura de la reunión</h5>
    <div class="d-flex flex-wrap gap-2">
      <button type="button" wire:click="abrirPlantillaOClonar" class="btn btn-sm btn-outline-primary rounded-pill">
        <i class="ti ti-template me-1"></i> Cargar plantilla o clonar
      </button>
    </div>
  </div>

  {{-- Listado de bloques, oficios y personas --}}
  @if ($bloques->isEmpty())
    <div class="card border border-dashed shadow-none">
      <div class="card-body text-center py-5">
        <i class="ti ti-users-group fs-1 text-black mb-2 d-block"></i>
        <h6 class="fw-semibold">Esta reunión aún no tiene estructura de servicios</h6>
        <p class="text-black mb-3">Carga una plantilla, clona una reunión anterior o agrega un bloque para comenzar.</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
          <button type="button" wire:click="abrirPlantillaOClonar" class="btn btn-outline-primary rounded-pill">
            <i class="ti ti-template me-1"></i> Cargar plantilla o clonar
          </button>
          <button type="button" wire:click="abrirCrearBloque" class="btn btn-primary rounded-pill">
            <i class="ti ti-plus me-1"></i> Agregar primer bloque
          </button>
        </div>
      </div>
    </div>
  @else
    <div class="d-flex flex-column gap-4">
      @foreach ($bloques as $indiceBloque => $bloque)
        <div class="card rounded-3 shadow" wire:key="bloque-reunion-{{ $bloque->id }}" x-data="{ abierto: true }">
          <div class="card-header border-bottom d-flex p-4" style="background-color:#F9F9F9!important">
            <div class="flex-fill row align-items-center">
              <div class="col-12">
                <div class="d-flex flex-column">
                  <small class="fw-semibold text-black fs-5">{{ $bloque->nombre }}</small>
                  <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                      {{ $bloque->etiquetaTipoHorario() }} |
                    @if ($bloque->rangoHorarioFormateado())
                        <i class="ti ti-clock me-1"></i>{{ $bloque->rangoHorarioFormateado() }}
                    @endif
                    |
                    @if ($bloque->duracion_minutos)
                      <i class="ti ti-alarm me-1"></i>{{ $bloque->duracion_minutos }} min
                    @endif
                  </div>
                  @if ($bloque->indicaciones)
                    <div class="small text-black ms-1 mt-1">
                      <i class="ti ti-note me-1"></i>{{ $bloque->indicaciones }}
                    </div>
                  @endif
                </div>
              </div>
            </div>

            <div class="flex-shrink-0">
              <div class="d-flex align-items-center gap-1">
                <button type="button" wire:click="moverBloque({{ $bloque->id }}, 'arriba')" class="btn btn-sm rounded-pill btn-icon btn-outline-secondary" title="Subir bloque" @disabled($indiceBloque === 0)>
                  <i class="ti ti-arrow-up"></i>
                </button>
                <button type="button" wire:click="moverBloque({{ $bloque->id }}, 'abajo')" class="btn btn-sm rounded-pill btn-icon btn-outline-secondary" title="Bajar bloque" @disabled($indiceBloque === count($bloques) - 1)>
                  <i class="ti ti-arrow-down"></i>
                </button>
                <div class="dropdown zindex-2 p-1">
                  <button type="button" class="btn btn-sm rounded-pill btn-icon btn-outline-secondary waves-effect" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="ti ti-dots-vertical"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <a class="dropdown-item" href="javascript:void(0);" wire:click="abrirEditarBloque({{ $bloque->id }})">Editar bloque, tiempos e indicaciones</a>
                    </li>
                    <li>
                      <a class="dropdown-item" href="javascript:void(0);" wire:click="abrirCrearOficio({{ $bloque->id }})">Añadir oficio</a>
                    </li>
                    <hr class="dropdown-divider">
                    <li>
                      <a class="dropdown-item text-danger" href="javascript:void(0);" onclick="window.confirmarEliminarBloqueReunion({{ $bloque->id }}, '{{ addslashes($bloque->nombre) }}')">Eliminar</a>
                    </li>
                  </ul>
                </div>
              </div>
            </div>
          </div>

          <div class="card-body p-4" x-show="abierto" x-transition>
            {{-- Oficios del bloque --}}
            @if ($bloque->oficios->isEmpty())
              <p class="small text-black fst-italic mb-3">Este bloque es solo de programa (sin oficios asignados).</p>
            @else
              <div class="row g-3">
                @foreach ($bloque->oficios as $oficio)
                  @php
                    $asignadosOficio = $oficio->servidores->where('estado', '!=', 'rechazado')->count();
                    $metaOficio = max(1, (int) $oficio->cantidad_sugerida);
                    $porcentajeOficio = min(100, round(($asignadosOficio / $metaOficio) * 100));
                  @endphp
                  <div class="col-md-12" wire:key="oficio-reunion-{{ $oficio->id }}">
                    <div class="p-3 rounded-3 border border-dashed h-100 d-flex flex-column">
                      <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                          <span class="fw-semibold text-black">{{ $oficio->nombre }}</span>
                          <small class="text-muted ms-1 fw-medium">
                            {{ $asignadosOficio }} / {{ $oficio->cantidad_sugerida }}
                          </small>
                          @if ($oficio->rangoHorarioFormateado())
                            <small class="text-muted ms-2">
                              <i class="ti ti-clock me-1"></i>{{ $oficio->rangoHorarioFormateado() }}
                            </small>
                          @elseif ($oficio->duracion_minutos)
                            <small class="text-muted ms-2">
                              <i class="ti ti-clock me-1"></i>{{ $oficio->duracion_minutos }}m
                            </small>
                          @endif
                        </div>
                        <div class="d-flex gap-1">
                          <button type="button" wire:click="abrirBuscadorOficio({{ $oficio->id }})" class="btn btn-xs btn-outline-secondary rounded-pill">
                            <i class="ti ti-user-plus me-1"></i> Asignar
                          </button>
                          <button type="button" wire:click="abrirEditarOficio({{ $oficio->id }})" class="btn p-1 btn-xs btn-outline-secondary rounded-pill" title="Editar oficio y tiempo">
                            <i class="ti ti-pencil"></i>
                          </button>
                          <button type="button" wire:click="eliminarOficio({{ $oficio->id }})" class="btn p-1 btn-xs btn-outline-danger rounded-pill" title="Eliminar oficio">
                            <i class="ti ti-x"></i>
                          </button>
                        </div>
                      </div>
                      <div class="progress mb-3" style="height: 4px;">
                        <div class="progress-bar {{ $porcentajeOficio >= 100 ? 'bg-success' : 'bg-primary' }}" role="progressbar" style="width: {{ $porcentajeOficio }}%;"></div>
                      </div>

                      {{-- Buscador rápido de usuario para este oficio --}}
                      @if ($oficioBuscandoId === $oficio->id)
                        <div class="mb-2 p-2 rounded bg-light border">
                          <input type="text" wire:model.live.debounce.300ms="terminoBusquedaUsuario" class="form-control form-control-sm mb-2" placeholder="Buscar por nombre, apellido o documento...">
                          @if (mb_strlen(trim($terminoBusquedaUsuario)) >= 2)
                            @if ($usuariosSugeridos->isEmpty())
                              <small class="text-black d-block">No se encontraron personas.</small>
                            @else
                              <div class="list-group list-group-flush">
                                @foreach ($usuariosSugeridos as $usuarioSug)
                                  <button type="button" wire:click="asignarUsuarioAOficio({{ $oficio->id }}, {{ $usuarioSug->id }})" class="list-group-item list-group-item-action py-2 px-2 d-flex justify-content-between align-items-center gap-2">
                                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                                      <div class="avatar avatar-sm flex-shrink-0">
                                        @if (!$usuarioSug->tieneFoto())
                                          <span class="avatar-initial rounded-circle border border-2 border-white bg-info">{{ $usuarioSug->inicialesNombre() }}</span>
                                        @else
                                          <img src="{{ $usuarioSug->foto_url }}" alt="foto {{ $usuarioSug->primer_nombre }}" class="avatar-initial rounded-circle border border-2 border-white bg-info" />
                                        @endif
                                      </div>
                                      <div class="overflow-hidden">
                                        <div class="fw-semibold text-black text-truncate small">{{ $usuarioSug->nombre(3) }}</div>
                                        @if ($usuarioSug->tipoUsuario)
                                          <div class="small text-black d-flex align-items-center gap-1">
                                            <span class="badge p-1" style="background-color: {{ $usuarioSug->tipoUsuario->color }}">
                                              <i class="ti {{ $usuarioSug->tipoUsuario->icono }}" style="font-size: 0.7rem;"></i>
                                            </span>
                                            <span>{{ $usuarioSug->tipoUsuario->nombre }}</span>
                                          </div>
                                        @endif
                                      </div>
                                    </div>
                                    <span class="badge bg-label-primary rounded-pill flex-shrink-0">Agregar</span>
                                  </button>
                                @endforeach
                              </div>
                            @endif
                          @else
                            <small class="text-black">Escribe al menos 2 caracteres para buscar.</small>
                          @endif
                        </div>
                      @endif

                      {{-- Personas asignadas --}}
                      <div class="d-flex flex-column gap-2 mt-1">
                        @forelse ($oficio->servidores as $servidor)
                          <div class="p-2 rounded  border" wire:key="servidor-{{ $servidor->id }}">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                              <div class="d-flex align-items-center gap-2 overflow-hidden">
                                @if ($servidor->user)
                                  <div class="avatar avatar-sm flex-shrink-0">
                                    @if (!$servidor->user->tieneFoto())
                                      <span class="avatar-initial rounded-circle border border-2 border-white bg-info">{{ $servidor->user->inicialesNombre() }}</span>
                                    @else
                                      <img src="{{ $servidor->user->foto_url }}" alt="foto {{ $servidor->user->primer_nombre }}" class="avatar-initial rounded-circle border border-2 border-white bg-info" />
                                    @endif
                                  </div>
                                @endif
                                <div class="overflow-hidden">
                                  <div class="fw-semibold text-black text-truncate">{{ $servidor->user?->nombre(3) ?? 'Usuario eliminado' }}</div>
                                  <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                    @if ($permiteConfirmacion)
                                    <small class="text-black">
                                      <b>Estado:</b> {{ $servidor->etiquetaEstado() }}
                                    </small>
                                    @endif
                                    @if ($servidor->notificado_at === null)
                                      | <small class="text-warning" title="Aún no notificado"> <i class="ti ti-bell-off"></i> Sin notificar</small>
                                    @endif
                                    @if ($servidor->rangoHorarioPropio())
                                      | <small class="text-black"> <i class="ti ti-clock me-1"></i>{{ $servidor->rangoHorarioPropio() }} </small>
                                    @endif
                                  </div>
                                </div>
                              </div>
                              <div class="d-flex gap-1 flex-shrink-0">
                                <button type="button" wire:click="abrirEditarServidor({{ $servidor->id }})" class="btn btn-xs p-1 btn-outline-secondary rounded-pill" title="Horario e indicaciones específicas">
                                  <i class="ti ti-notes"></i>
                                </button>
                                <button type="button" wire:click="quitarServidor({{ $servidor->id }})" class="btn btn-xs p-1 btn-outline-danger rounded-pill" title="Quitar">
                                  <i class="ti ti-x"></i>
                                </button>
                              </div>
                            </div>

                            @if ($servidor->indicaciones)
                              <div class="small text-black mt-1">
                                <i class="ti ti-note me-1"></i>{{ $servidor->indicaciones }}
                              </div>
                            @endif

                            @if ($servidor->motivo_rechazo)
                              <div class="small text-danger mt-1">
                                <i class="ti ti-message-circle me-1"></i>Motivo: {{ $servidor->motivo_rechazo }}
                              </div>
                            @endif

                            @if (! empty($conflictosDetectados[$servidor->id]))
                              <div class="small text-warning mt-2" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 6000)" x-show="visible" x-transition.opacity.duration.500ms>
                                @foreach ($conflictosDetectados[$servidor->id] as $conflicto)
                                  <div><i class="ti ti-alert-triangle me-1"></i>{{ $conflicto }}</div>
                                @endforeach
                              </div>
                            @endif
                          </div>
                        @empty
                          <small class="text-black fst-italic">Sin personas asignadas todavía.</small>
                        @endforelse
                      </div>
                    </div>
                  </div>
                @endforeach
              </div>
            @endif

            {{-- Botón limpio para añadir oficio vía Offcanvas --}}
            <div class="d-flex justify-content-end mt-3 pt-2 border-top">
              <button type="button" wire:click="abrirCrearOficio({{ $bloque->id }})" class="btn btn-sm btn-outline-primary rounded-pill">
                <i class="ti ti-plus me-1"></i> Añadir oficio
              </button>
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
      @endforeach

      <div class="d-flex justify-content-center mt-3 ">
        <button type="button" wire:click="abrirCrearBloque" class="btn btn-primary rounded-pill">
          <i class="ti ti-plus me-1"></i> Agregar bloque
        </button>
      </div>
    </div>
  @endif

  {{-- OFFCANVAS #1: CREAR / EDITAR BLOQUE --}}
  <div
    class="offcanvas offcanvas-end"
    tabindex="-1"
    id="offcanvasBloqueReunion"
    data-bs-backdrop="true"
    data-bs-scroll="false"
    wire:ignore.self
    aria-labelledby="offcanvasBloqueReunionLabel"
  >
    <form wire:submit.prevent="guardarBloque" class="d-flex flex-column h-100 m-0 overflow-hidden" x-data="{ momento: $wire.entangle('bloqueFormTipoHorario') }">
      <div class="offcanvas-header border-bottom flex-shrink-0">
        <h5 class="offcanvas-title fw-semibold text-primary" id="offcanvasBloqueReunionLabel">
          <i class="ti {{ $bloqueFormId ? 'ti-pencil' : 'ti-plus' }} me-2"></i>
          {{ $bloqueFormId ? 'Editar bloque' : 'Nuevo bloque' }}
        </h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
      </div>

      <div class="offcanvas-body flex-grow-1 overflow-y-auto p-4">
        <div class="mb-3">
          <label class="form-label fw-semibold" for="inputBloqueFormNombre">Nombre del bloque <span class="text-danger">*</span></label>
          <input type="text" id="inputBloqueFormNombre" wire:model="bloqueFormNombre" class="form-control @error('bloqueFormNombre') is-invalid @enderror" placeholder="Ej. Bienvenida, Alabanza, Video anuncios">
          @error('bloqueFormNombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold" for="selectBloqueFormMomento">Momento</label>
          <select id="selectBloqueFormMomento" wire:model="bloqueFormTipoHorario" x-model="momento" class="form-select">
            <option value="antes">Antes (Preámbulo)</option>
            <option value="durante">Durante (Programa)</option>
            <option value="despues">Después (Cierre)</option>
            <option value="manual">Paralelo / Manual</option>
          </select>
        </div>

        <div class="mb-3" x-show="momento === 'antes'" x-cloak>
          <label class="form-label fw-semibold" for="inputBloqueFormMinAntes">Minutos antes del inicio</label>
          <input type="number" id="inputBloqueFormMinAntes" min="0" max="600" wire:model="bloqueFormMinutosAntes" class="form-control" placeholder="Ej. 30">
          <small class="text-black">Se restará a la hora de inicio de la reunión.</small>
        </div>

        <div class="mb-3" x-show="momento !== 'manual'" x-cloak>
          <label class="form-label fw-semibold" for="inputBloqueFormDuracion">Duración (minutos)</label>
          <input type="number" id="inputBloqueFormDuracion" min="1" max="600" wire:model="bloqueFormDuracion" class="form-control" placeholder="Ej. 20">
        </div>

        <div class="row g-2 mb-3" x-show="momento === 'manual'" x-cloak>
          <div class="col-6">
            <label class="form-label fw-semibold" for="inputBloqueFormInicio">Hora inicio</label>
            <input type="time" id="inputBloqueFormInicio" wire:model="bloqueFormHoraInicio" class="form-control">
          </div>
          <div class="col-6">
            <label class="form-label fw-semibold" for="inputBloqueFormFin">Hora fin</label>
            <input type="time" id="inputBloqueFormFin" wire:model="bloqueFormHoraFin" class="form-control">
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold" for="inputBloqueFormIndicaciones">Indicaciones del bloque (opcional)</label>
          <textarea id="inputBloqueFormIndicaciones" wire:model="bloqueFormIndicaciones" rows="4" class="form-control" placeholder="Instrucciones que recibirán todos los servidores de este bloque..."></textarea>
        </div>
      </div>

      <div class="offcanvas-footer border-top p-3 d-flex justify-content-start align-items-center gap-2 flex-shrink-0">
        <button type="submit" class="btn btn-primary rounded-pill">
          <i class="ti ti-device-floppy me-1"></i> Guardar
        </button>
        <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="offcanvas">Cancelar</button>
      </div>
    </form>
  </div>

  {{-- OFFCANVAS #2: AÑADIR / EDITAR OFICIO --}}
  <div
    class="offcanvas offcanvas-end"
    tabindex="-1"
    id="offcanvasOficioReunion"
    data-bs-backdrop="true"
    data-bs-scroll="false"
    wire:ignore.self
    aria-labelledby="offcanvasOficioReunionLabel"
  >
    <form wire:submit.prevent="guardarOficio(false)" class="d-flex flex-column h-100 m-0 overflow-hidden">
      <div class="offcanvas-header border-bottom flex-shrink-0">
        <h5 class="offcanvas-title fw-semibold text-primary" id="offcanvasOficioReunionLabel">
          <i class="ti {{ $oficioFormId ? 'ti-pencil' : 'ti-plus' }} me-2"></i>
          {{ $oficioFormId ? 'Editar oficio' : 'Añadir oficio' }}
        </h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
      </div>

      <div class="offcanvas-body flex-grow-1 overflow-y-auto p-4">
        <div class="mb-3">
          <label class="form-label fw-semibold" for="inputOficioFormNombre">Nombre del oficio / servicio <span class="text-danger">*</span></label>
          <input type="text" id="inputOficioFormNombre" wire:model="oficioFormNombre" class="form-control @error('oficioFormNombre') is-invalid @enderror" placeholder="Ej. Parqueadero, Voces, Director">
          @error('oficioFormNombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="row g-3 mb-3">
          <div class="col-6">
            <label class="form-label fw-semibold" for="inputOficioFormCantidad">Cantidad sugerida <span class="text-danger">*</span></label>
            <input type="number" id="inputOficioFormCantidad" min="1" max="100" wire:model="oficioFormCantidad" class="form-control @error('oficioFormCantidad') is-invalid @enderror">
            @error('oficioFormCantidad') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>
          <div class="col-6">
            <label class="form-label fw-semibold" for="inputOficioFormDuracion">Sub-duración (min)</label>
            <input type="number" id="inputOficioFormDuracion" min="1" max="600" wire:model="oficioFormDuracion" class="form-control" placeholder="Opcional">
          </div>
        </div>

        <div class="row g-3 mb-2">
          <div class="col-6">
            <label class="form-label fw-semibold" for="inputOficioFormInicio">Hora inicio manual</label>
            <input type="time" id="inputOficioFormInicio" wire:model="oficioFormHoraInicio" class="form-control">
          </div>
          <div class="col-6">
            <label class="form-label fw-semibold" for="inputOficioFormFin">Hora fin manual</label>
            <input type="time" id="inputOficioFormFin" wire:model="oficioFormHoraFin" class="form-control">
          </div>
        </div>
        <small class="text-black d-block">Si indicas sub-duración en minutos, el sistema calculará las horas secuencialmente dentro del bloque. Si prefieres un turno fijo, deja la sub-duración vacía e indica inicio y fin.</small>
      </div>

      <div class="offcanvas-footer border-top p-3 d-flex flex-wrap justify-content-start align-items-center gap-2 flex-shrink-0">
        <button type="submit" class="btn btn-primary rounded-pill">
          <i class="ti ti-device-floppy me-1"></i> Guardar
        </button>
        @if (!$oficioFormId)
          <button type="button" wire:click="guardarOficio(true)" class="btn btn-outline-primary rounded-pill">
            Guardar y añadir otro
          </button>
        @endif
        <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="offcanvas">Cancelar</button>
      </div>
    </form>
  </div>

  {{-- OFFCANVAS #3: HORARIO E INDICACIONES DEL SERVIDOR --}}
  <div
    class="offcanvas offcanvas-end"
    tabindex="-1"
    id="offcanvasServidorReunion"
    data-bs-backdrop="true"
    data-bs-scroll="false"
    wire:ignore.self
    aria-labelledby="offcanvasServidorReunionLabel"
  >
    <form wire:submit.prevent="guardarServidor" class="d-flex flex-column h-100 m-0 overflow-hidden">
      <div class="offcanvas-header border-bottom flex-shrink-0">
        <h5 class="offcanvas-title fw-semibold text-primary" id="offcanvasServidorReunionLabel">
          <i class="ti ti-notes me-2"></i> Detalles del servidor
        </h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
      </div>

      <div class="offcanvas-body flex-grow-1 overflow-y-auto p-4">
        <div class="p-3 rounded-3 border border-dashed mb-3 bg-light bg-opacity-50">
          <div class="small text-black">Servidor</div>
          <div class="fw-semibold text-black mb-1">{{ $servidorFormNombreUsuario }}</div>
          <div class="small text-black">Oficio asignado: <strong class="text-primary">{{ $servidorFormNombreOficio }}</strong></div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-6">
            <label class="form-label fw-semibold" for="inputServidorFormInicio">Hora inicio puntual</label>
            <input type="time" id="inputServidorFormInicio" wire:model="servidorFormHoraInicio" class="form-control">
          </div>
          <div class="col-6">
            <label class="form-label fw-semibold" for="inputServidorFormFin">Hora fin puntual</label>
            <input type="time" id="inputServidorFormFin" wire:model="servidorFormHoraFin" class="form-control">
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold" for="inputServidorFormIndicaciones">Indicaciones específicas</label>
          <textarea id="inputServidorFormIndicaciones" wire:model="servidorFormIndicaciones" rows="4" class="form-control" placeholder="Instrucciones específicas que solo verá esta persona y el coordinador..."></textarea>
        </div>
      </div>

      <div class="offcanvas-footer border-top p-3 d-flex justify-content-start align-items-center gap-2 flex-shrink-0">
        <button type="submit" class="btn btn-primary rounded-pill">
          <i class="ti ti-device-floppy me-1"></i> Guardar
        </button>
        <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="offcanvas">Cancelar</button>
      </div>
    </form>
  </div>

  {{-- OFFCANVAS #4: CARGAR PLANTILLA O CLONAR REUNIÓN ANTERIOR --}}
  <div
    class="offcanvas offcanvas-end"
    tabindex="-1"
    id="offcanvasPlantillaClonar"
    data-bs-backdrop="true"
    data-bs-scroll="false"
    wire:ignore.self
    aria-labelledby="offcanvasPlantillaClonarLabel"
  >
    <div
      class="d-flex flex-column h-100 m-0 overflow-hidden"
      x-data="{
        usarClonar: false,
        modoPlantilla: $wire.entangle('modoAplicarPlantilla'),
        modoClonar: $wire.entangle('modoClonarReporte')
      }"
    >
      <div class="offcanvas-header border-bottom flex-shrink-0">
        <h5 class="offcanvas-title fw-semibold text-primary" id="offcanvasPlantillaClonarLabel">
          <i class="ti ti-template me-2"></i> Cargar plantilla o clonar
        </h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
      </div>

      <div class="offcanvas-body flex-grow-1 overflow-y-auto p-4">
        <div class="p-3 rounded-3 border border-dashed mb-4 bg-light bg-opacity-50">
          <div class="d-flex justify-content-between align-items-center gap-2">
            <div>
              <span class="fw-semibold text-black d-block" x-text="usarClonar ? 'Clonar equipo de reunión anterior' : 'Cargar desde plantilla'"></span>
              <small class="text-black" x-text="usarClonar ? 'Copia bloques, oficios y servidores de un reporte previo en borrador.' : 'Importa bloques, horarios e indicaciones base de una plantilla.'"></small>
            </div>
            <div class="form-check form-switch m-0">
              <input class="form-check-input" type="checkbox" id="switchPlantillaClonar" x-model="usarClonar">
            </div>
          </div>
        </div>

        {{-- Formulario: Cargar desde plantilla --}}
        <div x-show="!usarClonar" x-cloak>
          <div class="mb-3">
            <label class="form-label fw-semibold" for="selectOffcanvasPlantilla">Plantilla <span class="text-danger">*</span></label>
            <select id="selectOffcanvasPlantilla" wire:model="plantillaSeleccionadaId" class="form-select @error('plantillaSeleccionadaId') is-invalid @enderror">
              <option value="">Selecciona una plantilla...</option>
              @foreach ($plantillas as $plantilla)
                <option value="{{ $plantilla->id }}">{{ $plantilla->nombre }}</option>
              @endforeach
            </select>
            @error('plantillaSeleccionadaId') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>

          @if ($bloques->isNotEmpty())
            <div class="mb-3">
              <label class="form-label fw-semibold" for="selectOffcanvasModoPlantilla">Modo de carga</label>
              <select id="selectOffcanvasModoPlantilla" wire:model="modoAplicarPlantilla" x-model="modoPlantilla" class="form-select">
                <option value="agregar">Agregar a la estructura actual</option>
                <option value="reemplazar">Reemplazar estructura actual</option>
              </select>
              <small class="text-black">Al reemplazar se eliminarán los bloques y asignaciones actuales.</small>
            </div>
          @endif
        </div>

        {{-- Formulario: Clonar reunión anterior --}}
        <div x-show="usarClonar" x-cloak>
          <div class="mb-3">
            <label class="form-label fw-semibold" for="selectOffcanvasReporteClonar">Reporte anterior <span class="text-danger">*</span></label>
            <select id="selectOffcanvasReporteClonar" wire:model="reporteClonarId" class="form-select @error('reporteClonarId') is-invalid @enderror">
              <option value="">Selecciona un reporte...</option>
              @foreach ($reportesAnteriores as $anterior)
                <option value="{{ $anterior->id }}">{{ $anterior->fecha }} ({{ $anterior->hora }})</option>
              @endforeach
            </select>
            @error('reporteClonarId') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>

          @if ($bloques->isNotEmpty())
            <div class="mb-3">
              <label class="form-label fw-semibold" for="selectOffcanvasModoClonar">Modo de clonación</label>
              <select id="selectOffcanvasModoClonar" wire:model="modoClonarReporte" x-model="modoClonar" class="form-select">
                <option value="reemplazar">Reemplazar estructura actual</option>
                <option value="agregar">Agregar a la estructura actual</option>
              </select>
              <small class="text-black">Los servidores copiados quedarán en borrador hasta confirmar y notificar.</small>
            </div>
          @endif
        </div>
      </div>

      <div class="offcanvas-footer border-top p-3 d-flex justify-content-start gap-2 flex-shrink-0">
        <button
          type="button"
          @click="
            const metodo = usarClonar ? 'clonarDesdeReporte' : 'aplicarPlantilla';
            const modo = usarClonar ? modoClonar : modoPlantilla;
            ({{ $bloques->isNotEmpty() ? 'true' : 'false' }} && modo === 'reemplazar')
              ? window.confirmarReemplazoEstructura(metodo)
              : $wire.call(metodo);
          "
          class="btn btn-primary rounded-pill"
        >
          <i class="ti ti-check me-1"></i> Aplicar
        </button>
        <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="offcanvas">Cancelar</button>

      </div>
    </div>
  </div>

  @script
  <script>
    const getOffcanvasInstance = (id) => {
      const el = document.getElementById(id);
      if (!el) return null;
      return (window.bootstrap || bootstrap).Offcanvas.getOrCreateInstance(el, {
        backdrop: true,
        keyboard: true,
        scroll: false
      });
    };

    $wire.on('abrirOffcanvas', ({ id, focusId }) => {
      const el = document.getElementById(id);
      const inst = getOffcanvasInstance(id);
      if (inst && el && !el.classList.contains('show')) {
        inst.show();
      }
      if (focusId) {
        setTimeout(() => {
          const input = document.getElementById(focusId);
          if (input) input.focus();
        }, 180);
      }
    });

    $wire.on('cerrarOffcanvas', ({ id }) => {
      const el = document.getElementById(id);
      if (el) {
        const inst = (window.bootstrap || bootstrap).Offcanvas.getInstance(el);
        if (inst) inst.hide();
      }
    });

    $wire.on('enfocarElemento', ({ id }) => {
      setTimeout(() => {
        const input = document.getElementById(id);
        if (input) input.focus();
      }, 100);
    });

    window.confirmarReemplazoEstructura = function(metodo) {
      Swal.fire({
        title: '¿Reemplazar estructura actual?',
        text: 'Se eliminarán los bloques, oficios y asignaciones actuales de este reporte.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, reemplazar',
        cancelButtonText: 'Cancelar',
        customClass: {
          confirmButton: 'btn btn-danger rounded-pill me-2',
          cancelButton: 'btn btn-outline-secondary rounded-pill'
        },
        buttonsStyling: false
      }).then((result) => {
        if (result.isConfirmed) {
          $wire.call(metodo);
        }
      });
    };

    window.confirmarEliminarBloqueReunion = function(id, nombre) {
      Swal.fire({
        title: '¿Eliminar bloque?',
        text: `Se eliminará "${nombre}" junto con sus oficios y personas asignadas en esta reunión.`,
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
          $wire.call('eliminarBloque', id);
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
