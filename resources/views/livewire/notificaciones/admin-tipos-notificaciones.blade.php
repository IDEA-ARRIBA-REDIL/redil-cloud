<div wire:init="loadData">

    <div>
      <div class="d-flex align-items-center gap-2 mb-1">
      <a href="{{ route('configuracion.index') }}" class="btn btn-sm btn-icon btn-outline-primary rounded-pill me-2 waves-effect waves-light shadow-sm" title="Volver a Configuración">
          <i class="ti ti-arrow-left"></i>
      </a>
      <h4 class="mb-0 fw-semibold text-primary">Tipos de notificaciones</h4>
      </div>
      <p class="text-black mb-0 small">
      Administra las diferentes notificaciones.
      </p>
    </div>

    {{-- Alertas de estado --}}
    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible border-0 fade show mb-4" role="alert">
            <i class="ti ti-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session()->has('warning'))
        <div class="alert alert-warning alert-dismissible border-0 fade show mb-4" role="alert">
            <i class="ti ti-alert-triangle me-2"></i>{{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible border-0 fade show mb-4" role="alert">
            <i class="ti ti-circle-x me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0 mt-10">
        {{-- Cabecera --}}
        <div class="card-header bg-white border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 py-3">
            <div>
                <h5 class="mb-0 fw-bold text-dark">
                    <i class="ti ti-bell-cog me-2 text-primary"></i>Tipos de Notificaciones
                </h5>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 w-100 w-sm-auto justify-content-sm-end">
                <div class="input-group input-group-sm flex-grow-1 flex-sm-grow-0" style="min-width: 180px;">
                    <span class="input-group-text bg-transparent border-end-0">
                        <i class="ti ti-search text-muted"></i>
                    </span>
                    <input wire:model.live.debounce.300ms="search"
                           type="text"
                           class="form-control border-start-0 ps-0"
                           placeholder="Buscar...">
                </div>
                <button wire:click="probarPush()"
                        wire:loading.attr="disabled"
                        type="button"
                        class="btn btn-outline-success btn-sm rounded-pill px-3 text-nowrap"
                        title="Envía una notificación push de prueba a tus dispositivos suscritos">
                    <i class="ti ti-bell-ringing me-1"></i>Probar Push
                </button>
                <button wire:click="abrirModalCrear"
                        class="btn btn-primary btn-sm rounded-pill px-3 text-nowrap">
                    <i class="ti ti-plus me-1"></i>Nuevo
                </button>
            </div>
        </div>

        {{-- Listado en Cards responsivas --}}
        <div class="card-body p-3 p-sm-4">
            @if (!$readyToLoad)
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>
            @elseif($tipos->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="ti ti-bell-off ti-xl d-block mb-2"></i>
                    No se encontraron tipos de notificaciones.
                </div>
            @else
                @php
                    $alcanceConfig = [
                        'global'             => ['label' => 'Global',       'color' => 'bg-label-success'],
                        'individual'         => ['label' => 'Individual',   'color' => 'bg-label-info'],
                        'escala_ministerial' => ['label' => 'Escala Min.',  'color' => 'bg-label-warning'],
                        'ministerio_directo' => ['label' => 'Min. Directo', 'color' => 'bg-label-secondary'],
                    ];
                    $gruposPorModulo = $tipos->getCollection()->groupBy('modulo');
                @endphp

                <div class="d-flex flex-column gap-4">
                    @foreach ($gruposPorModulo as $modulo => $itemsModulo)
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                <span class="fw-bold text-primary small text-uppercase" style="letter-spacing:0.06em;">
                                    <i class="ti ti-folder me-1"></i>{{ $modulo }}
                                </span>
                                <span class="badge bg-label-secondary rounded-pill">{{ $itemsModulo->count() }}</span>
                            </div>

                            <div class="row g-3 mt-0">
                                @foreach ($itemsModulo as $tipo)
                                    @php
                                        $alcances = is_array($tipo->alcance) ? $tipo->alcance : [$tipo->alcance];
                                    @endphp
                                    <div class="col-12 col-md-6 col-xl-4">
                                        <div class="card h-100 border shadow-none rounded-3 {{ $tipo->activo ? '' : 'bg-light bg-opacity-50' }}">
                                            <div class="card-body p-3 d-flex flex-column justify-content-between gap-3">
                                                <div>
                                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <span class="badge bg-label-primary">{{ $tipo->modulo }}</span>
                                                            @foreach($alcances as $a)
                                                                @php $cfg = $alcanceConfig[$a] ?? ['label' => $a, 'color' => 'bg-label-secondary']; @endphp
                                                                <span class="badge {{ $cfg['color'] }}">{{ $cfg['label'] }}</span>
                                                            @endforeach
                                                            @if($resumenCron = $tipo->resumenProgramacion())
                                                                <span class="badge bg-label-dark" title="Cron: {{ $tipo->expresionCron() }} ({{ \App\Models\TipoNotificacion::ZONA_HORARIA_PROGRAMACION }})">
                                                                    <i class="ti ti-clock me-1"></i>{{ $resumenCron }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <div class="form-check form-switch m-0 flex-shrink-0" title="{{ $tipo->activo ? 'Activo' : 'Inactivo' }}">
                                                            <input class="form-check-input"
                                                                   type="checkbox"
                                                                   wire:click="toggleActivo({{ $tipo->id }})"
                                                                   @checked($tipo->activo)
                                                                   style="cursor:pointer;width:2.35rem;height:1.2rem;">
                                                        </div>
                                                    </div>

                                                    <h6 class="fw-semibold text-dark mb-1">{{ $tipo->titulo }}</h6>
                                                    @if($tipo->descripcion)
                                                        <p class="text-muted small mb-2">{{ $tipo->descripcion }}</p>
                                                    @endif
                                                    <code class="text-muted d-block text-break" style="font-size:0.72rem;">{{ $tipo->slug }}</code>
                                                </div>

                                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                                                    <button wire:click="probarPush({{ $tipo->id }})"
                                                            wire:loading.attr="disabled"
                                                            type="button"
                                                            class="btn btn-sm btn-label-success rounded-pill px-3"
                                                            title="Enviar ejemplo push al móvil">
                                                        <i class="ti ti-send me-1"></i>Probar
                                                    </button>

                                                    <div class="d-flex align-items-center gap-1">
                                                        <button wire:click="abrirModalEditar({{ $tipo->id }})"
                                                                type="button"
                                                                class="btn btn-sm btn-icon btn-label-primary rounded-circle"
                                                                title="Editar">
                                                            <i class="ti ti-pencil"></i>
                                                        </button>
                                                        @unless(isset(\App\Models\TipoNotificacion::ALCANCES_CUMPLEANOS[$tipo->slug]))
                                                            <button wire:click="eliminar({{ $tipo->id }})"
                                                                    wire:confirm="¿Eliminar este tipo de notificación? Esta acción no se puede deshacer."
                                                                    type="button"
                                                                    class="btn btn-sm btn-icon btn-label-danger rounded-circle"
                                                                    title="Eliminar">
                                                                <i class="ti ti-trash"></i>
                                                            </button>
                                                        @endunless
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Paginación --}}
        @if ($readyToLoad && $tipos->hasPages())
            <div class="card-footer bg-white border-top d-flex justify-content-center py-3">
                {{ $tipos->links() }}
            </div>
        @endif
    </div>

    {{-- ===== MODAL CREAR / EDITAR ===== --}}
    <div wire:ignore.self
         class="modal fade"
         id="modalTipoNotificacion"
         tabindex="-1"
         aria-labelledby="modalTipoNotificacionLabel"
         aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">

                <div class="modal-header border-bottom-0 pb-1">
                    <h5 class="modal-title fw-bold" id="modalTipoNotificacionLabel">
                        <i class="ti ti-bell me-2 text-primary"></i>
                        {{ $editandoId ? 'Editar' : 'Nuevo' }} Tipo de Notificación
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body pt-2">
                    <div class="row g-3">

                        {{-- Módulo --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Módulo <span class="text-danger">*</span></label>
                            <select wire:model="modulo"
                                    class="form-select @error('modulo') is-invalid @enderror">
                                <option value="">-- Selecciona un módulo --</option>
                                <option value="Asistentes">Asistentes</option>
                                <option value="Membresía">Membresía</option>
                                <option value="Grupos">Grupos</option>
                                <option value="Reporte de Grupos">Reporte de Grupos</option>
                                <option value="Novedades">Novedades</option>
                                <option value="Versículo Diario">Versículo Diario</option>
                                <option value="Publicaciones">Publicaciones</option>
                                <option value="Escuelas">Escuelas</option>
                                <option value="Actividades">Actividades</option>
                                <option value="Reuniones">Reuniones</option>
                                <option value="Cumpleaños">Cumpleaños</option>
                            </select>
                            @error('modulo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Slug --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Slug <span class="text-danger">*</span></label>
                            <input wire:model="slug"
                                   @readonly($editandoId && isset(\App\Models\TipoNotificacion::ALCANCES_CUMPLEANOS[$slug]))
                                   type="text"
                                   class="form-control font-monospace @error('slug') is-invalid @enderror"
                                   placeholder="Ej: grupo_reporte_creado">
                            @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <small class="text-muted">Identificador único en minúsculas y guiones bajos.</small>
                        </div>

                        {{-- Título --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Título <span class="text-danger">*</span></label>
                            <input wire:model="titulo"
                                   type="text"
                                   class="form-control @error('titulo') is-invalid @enderror"
                                   placeholder="Ej: Reporte de Grupo Enviado">
                            @error('titulo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Descripción --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Descripción</label>
                            <textarea wire:model="descripcion"
                                      class="form-control @error('descripcion') is-invalid @enderror"
                                      rows="2"
                                      placeholder="Describe cuándo se dispara esta notificación..."></textarea>
                            @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Alcance (múltiple) --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold small d-block">
                                ¿A quién notificar? <span class="text-danger">*</span>
                            </label>
                            <div class="d-flex flex-column gap-2 p-3 border rounded-3 bg-light">
                                @foreach(\App\Models\TipoNotificacion::alcancesDisponibles() as $valor => $etiqueta)
                                    <div class="form-check mb-0">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               id="alcance_{{ $valor }}"
                                               wire:model="alcance"
                                               @disabled($editandoId && isset(\App\Models\TipoNotificacion::ALCANCES_CUMPLEANOS[$slug]))
                                               value="{{ $valor }}">
                                        <label class="form-check-label small" for="alcance_{{ $valor }}">
                                            {{ $etiqueta }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @error('alcance')    <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            @error('alcance.*')  <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        {{-- Días de Vigencia --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold small">
                                Días de Vigencia
                                <span class="text-muted fw-normal">(opcional)</span>
                            </label>
                            <div class="input-group">
                                <input wire:model="diasVigencia"
                                       type="number"
                                       min="1"
                                       max="3650"
                                       class="form-control @error('diasVigencia') is-invalid @enderror"
                                       placeholder="Ej: 7">
                                <span class="input-group-text">días</span>
                                @error('diasVigencia') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <small class="text-muted">
                                La notificación desaparecerá automáticamente después de este tiempo.
                                Déjalo vacío si no debe caducar.
                            </small>
                        </div>

                        {{-- Sedes --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold small d-block">
                                ¿A qué sedes aplica?
                                <span class="text-muted fw-normal">(opcional — vacío = todas)</span>
                            </label>
                            <div class="d-flex flex-column gap-2 p-3 border rounded-3 bg-light" style="max-height:160px;overflow-y:auto;">
                                @forelse($sedes as $sede)
                                    <div class="form-check mb-0">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               id="sede_{{ $sede->id }}"
                                               wire:model="sedesIds"
                                               value="{{ $sede->id }}">
                                        <label class="form-check-label small" for="sede_{{ $sede->id }}">
                                            {{ $sede->nombre }}
                                        </label>
                                    </div>
                                @empty
                                    <small class="text-muted">No hay sedes registradas.</small>
                                @endforelse
                            </div>
                            @if(empty($sedesIds))
                                <small class="text-success"><i class="ti ti-check me-1"></i>Aplica a todas las sedes.</small>
                            @endif
                            @error('sedesIds.*') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        {{-- Tipos de usuario --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold small d-block">
                                ¿A qué tipos de usuario aplica?
                                <span class="text-muted fw-normal">(opcional — vacío = todos)</span>
                            </label>
                            <div class="d-flex flex-column gap-2 p-3 border rounded-3 bg-light" style="max-height:160px;overflow-y:auto;">
                                @forelse($tiposUsuario as $tipoU)
                                    <div class="form-check mb-0">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               id="tipou_{{ $tipoU->id }}"
                                               wire:model="tiposUsuarioIds"
                                               value="{{ $tipoU->id }}">
                                        <label class="form-check-label small" for="tipou_{{ $tipoU->id }}">
                                            {{ $tipoU->nombre_plural ?: $tipoU->nombre }}
                                        </label>
                                    </div>
                                @empty
                                    <small class="text-muted">No hay tipos de usuario registrados.</small>
                                @endforelse
                            </div>
                            @if(empty($tiposUsuarioIds))
                                <small class="text-success"><i class="ti ti-check me-1"></i>Aplica a todos los tipos de usuario.</small>
                            @endif
                            @error('tiposUsuarioIds.*') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        {{-- Programación automática (Cron / Cola) --}}
                        <div class="col-12">
                            <div class="p-3 border rounded-3 bg-light">
                                <label class="form-label fw-semibold small d-flex align-items-center justify-content-between">
                                    <span>
                                        <i class="ti ti-clock-cog me-1 text-primary"></i>Programación automática (Cron)
                                    </span>
                                    @if($cronPreview = $this->vistaPreviaCron())
                                        <code class="text-primary" style="font-size:0.75rem;">{{ $cronPreview }}</code>
                                    @endif
                                </label>

                                <select wire:model.live="programacionTipo"
                                        class="form-select @error('programacionTipo') is-invalid @enderror">
                                    <option value="">Sin programación (se dispara por evento)</option>
                                    @foreach(\App\Models\TipoNotificacion::programacionesDisponibles() as $valor => $etiqueta)
                                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                                @error('programacionTipo') <div class="invalid-feedback">{{ $message }}</div> @enderror

                                @if($programacionTipo === \App\Models\TipoNotificacion::PROGRAMACION_DIARIO)
                                    <div class="mt-2">
                                        <label class="form-label small fw-semibold mb-1">
                                            Hora de ejecución ({{ \App\Models\TipoNotificacion::ZONA_HORARIA_PROGRAMACION }}) <span class="text-danger">*</span>
                                        </label>
                                        <input wire:model="programacionHora"
                                               type="time"
                                               class="form-control @error('programacionHora') is-invalid @enderror">
                                        @error('programacionHora') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                @elseif(in_array($programacionTipo, [\App\Models\TipoNotificacion::PROGRAMACION_CADA_MINUTOS, \App\Models\TipoNotificacion::PROGRAMACION_CADA_HORAS], true))
                                    <div class="mt-2">
                                        <label class="form-label small fw-semibold mb-1">
                                            Ejecutar cada <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input wire:model="programacionIntervalo"
                                                   type="number"
                                                   min="1"
                                                   max="{{ $programacionTipo === \App\Models\TipoNotificacion::PROGRAMACION_CADA_HORAS ? 23 : 59 }}"
                                                   class="form-control @error('programacionIntervalo') is-invalid @enderror"
                                                   placeholder="{{ $programacionTipo === \App\Models\TipoNotificacion::PROGRAMACION_CADA_HORAS ? 'Ej: 2' : 'Ej: 5' }}">
                                            <span class="input-group-text">
                                                {{ $programacionTipo === \App\Models\TipoNotificacion::PROGRAMACION_CADA_HORAS ? 'horas' : 'minutos' }}
                                            </span>
                                            @error('programacionIntervalo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>
                                @endif

                                <small class="text-muted d-block mt-2">
                                    Define cada cuánto y a qué hora evalúa el Scheduler de Laravel esta notificación en la cola.
                                </small>
                            </div>
                        </div>

                        {{-- Activo --}}
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input wire:model="activo"
                                       class="form-check-input"
                                       type="checkbox"
                                       id="switchActivo"
                                       style="width:2.5rem;height:1.25rem;cursor:pointer;">
                                <label class="form-check-label fw-semibold small ms-1" for="switchActivo">
                                    Activo
                                </label>
                            </div>
                        </div>

                    </div>
                </div>


                <div class="modal-footer border-top-0 pt-0">
                    <button type="button"
                            class="btn btn-outline-secondary rounded-pill px-4"
                            data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button wire:click="guardar"
                            wire:loading.attr="disabled"
                            class="btn btn-primary rounded-pill px-4">
                        <span wire:loading wire:target="guardar"
                              class="spinner-border spinner-border-sm me-1" role="status"></span>
                        {{ $editandoId ? 'Actualizar' : 'Crear' }}
                    </button>
                </div>

            </div>
        </div>
    </div>

</div>
