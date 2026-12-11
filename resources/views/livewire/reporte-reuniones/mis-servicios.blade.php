<div>
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h4 class="mb-1 fw-semibold text-primary">Mis servicios en reuniones</h4>
      <p class="mb-0 text-black">Consulta tus programaciones próximas e historial de servicios en reuniones.</p>
    </div>
    <div>
      <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary rounded-pill">
        <i class="ti ti-arrow-left me-1"></i> Volver al inicio
      </a>
    </div>
  </div>

  {{-- Filtros --}}

      <div class="row g-3 align-items-center mb-10">
        <div class="col-12 col-lg-5">
          <div class="btn-group w-100" role="group">
            <button type="button" wire:click="$set('periodo', 'proximos')" class="btn btn-sm {{ $periodo === 'proximos' ? 'btn-primary' : 'btn-outline-primary' }}">
              Próximos
            </button>
            <button type="button" wire:click="$set('periodo', 'pasados')" class="btn btn-sm {{ $periodo === 'pasados' ? 'btn-primary' : 'btn-outline-primary' }}">
              Historial
            </button>
            <button type="button" wire:click="$set('periodo', 'todos')" class="btn btn-sm {{ $periodo === 'todos' ? 'btn-primary' : 'btn-outline-primary' }}">
              Todos
            </button>
          </div>
        </div>

        @if ($permiteConfirmacion)
          <div class="col-12 col-sm-6 col-lg-3">
            <select wire:model.live="estadoFiltro" class="form-select form-select-sm">
              <option value="todos">Todos los estados</option>
              <option value="pendiente">Pendientes</option>
              <option value="confirmado">Confirmados</option>
              <option value="rechazado">Rechazados</option>
            </select>
          </div>
        @endif

        <div class="col-12 col-sm-6 {{ $permiteConfirmacion ? 'col-lg-4' : 'col-lg-7' }}">
          <div class="input-group input-group-sm">
            <span class="input-group-text"><i class="ti ti-search"></i></span>
            <input type="text" wire:model.live.debounce.300ms="buscar" class="form-control" placeholder="Buscar por reunión, bloque u oficio...">
          </div>
        </div>
      </div>

  {{-- Listado en cards estilo Zonas --}}
  @if ($servicios->isEmpty())
    <div class="card border border-dashed shadow-none">
      <div class="card-body text-center py-5">
        <i class="ti ti-calendar-off fs-1 text-black mb-2 d-block"></i>
        <h6 class="fw-semibold mb-1">No tienes servicios para mostrar</h6>
        <p class="text-black mb-0">Prueba cambiando los filtros o el periodo seleccionado.</p>
      </div>
    </div>
  @else
    <div class="row g-4">
      @foreach ($servicios as $asignacion)
        @php
          $esPasado = ($asignacion->reporteReunion?->fecha ?? '') < $hoy;
        @endphp
        <div class="col-12 col-md-6" wire:key="mi-servicio-card-{{ $asignacion->id }}">
          <div class="card rounded-3 shadow h-100">
            <div class="card-header border-bottom d-flex justify-content-between align-items-start p-4" style="background-color:#F9F9F9!important">
              <div class="d-flex flex-column">
                <small class="fw-semibold text-black">Reunión:</small>
                <small class="fw-semibold text-black fs-5">{{ $asignacion->reporteReunion?->reunion?->nombre ?? 'Reunión' }}</small>
              </div>
              @if ($permiteConfirmacion)
                <span class="badge rounded-pill bg-label-{{ $asignacion->colorEstado() }}">
                  {{ $asignacion->etiquetaEstado() }}
                </span>
              @endif
            </div>

            <div class="card-body p-4 d-flex flex-column justify-content-between">
              <div class="row g-2">
                <div class="col-6">
                  <small class="fw-semibold text-black">Fecha y hora:</small>
                  <p class="text-black mb-2">
                    {{ $asignacion->reporteReunion?->fecha }} · {{ $asignacion->rangoHorarioEfectivo() ?? $asignacion->reporteReunion?->hora }}
                  </p>
                </div>
                <div class="col-6">
                  <small class="fw-semibold text-black">Bloque / Área:</small>
                  <p class="text-black mb-2">{{ $asignacion->oficio?->bloque?->nombre ?? 'General' }}</p>
                </div>
                <div class="col-12">
                  <small class="fw-semibold text-black">Servicio / Oficio:</small>
                  <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                    <small class="text-black">{{ $asignacion->oficio?->nombre ?? 'Servicio' }}</small>
                    @if ($asignacion->estado !== 'rechazado')
                      <a href="{{ route('reporteReunion.croquisPdf', $asignacion->reporte_reunion_id) }}" target="_blank" class="btn btn-xs rounded-pill btn-outline-secondary ps-3 pe-3">
                        <i class="ti ti-file-type-pdf me-1"></i> Descargar croquis
                      </a>
                    @endif
                  </div>
                </div>

                @if ($asignacion->oficio?->bloque?->indicaciones)
                  <div class="col-12 mt-2">
                    <small class="fw-semibold text-black">Indicaciones generales:</small>
                    <p class="text-black small mb-0">{{ $asignacion->oficio->bloque->indicaciones }}</p>
                  </div>
                @endif

                @if ($asignacion->indicaciones)
                  <div class="col-12 mt-2">
                    <small class="fw-semibold text-black">Indicaciones específicas:</small>
                    <p class="text-black small mb-0">{{ $asignacion->indicaciones }}</p>
                  </div>
                @endif

                @if ($asignacion->motivo_rechazo)
                  <div class="col-12 mt-2">
                    <small class="fw-bold text-black">Motivo de rechazo:</small>
                    <p class="text-black small mb-0">{{ $asignacion->motivo_rechazo }}</p>
                  </div>
                @endif
              </div>

              @if ($permiteConfirmacion && !$esPasado)
                <div class="mt-3 pt-3 border-top">
                  @if ($rechazandoId === $asignacion->id)
                    <div class="mb-2">
                      <textarea wire:model="motivoRechazo" rows="2" class="form-control form-control-sm" placeholder="Motivo opcional..."></textarea>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                      <button type="button" wire:click="$set('rechazandoId', null)" class="btn btn-sm btn-outline-secondary rounded-pill">Cancelar</button>
                      <button type="button" wire:click="rechazar({{ $asignacion->id }})" class="btn btn-sm btn-danger rounded-pill">Enviar rechazo</button>
                    </div>
                  @else
                    <div class="d-flex justify-content-center gap-2">
                      @if ($asignacion->estado !== 'confirmado')
                        @if ($asignacion->respondido_at !== null)
                          <button type="button" onclick="window.confirmarCambioMiServicio({{ $asignacion->id }})" class="btn btn-sm btn-outline-primary rounded-pill">
                            <i class="ti ti-check me-1"></i> Confirmar
                          </button>
                        @else
                          <button type="button" wire:click="confirmar({{ $asignacion->id }})" class="btn btn-sm btn-outline-primary rounded-pill">
                            <i class="ti ti-check me-1"></i> Confirmar
                          </button>
                        @endif
                      @endif
                      @if ($asignacion->estado !== 'rechazado')
                        <button type="button" wire:click="iniciarRechazo({{ $asignacion->id }})" class="btn btn-sm btn-outline-danger rounded-pill">
                          <i class="ti ti-x me-1"></i> Rechazar solicitud
                        </button>
                      @endif
                    </div>
                  @endif
                </div>
              @endif
            </div>
          </div>
        </div>
      @endforeach
    </div>

    @if ($servicios->hasPages())
      <div class="mt-4 d-flex justify-content-center">
        {{ $servicios->links() }}
      </div>
    @endif
  @endif

  @script
  <script>
    window.confirmarCambioMiServicio = function(id) {
      Swal.fire({
        title: '¿Cambiar tu respuesta?',
        text: 'Ya habías rechazado esta solicitud. ¿Deseas confirmarla ahora?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, confirmar',
        cancelButtonText: 'Cancelar',
        customClass: {
          confirmButton: 'btn btn-success rounded-pill me-2',
          cancelButton: 'btn btn-outline-secondary rounded-pill'
        },
        buttonsStyling: false
      }).then((result) => {
        if (result.isConfirmed) {
          $wire.call('confirmar', id, true);
        }
      });
    };

    Livewire.on('solicitarConfirmacionCambio', (data) => {
      const payload = Array.isArray(data) ? data[0] : data;
      if (payload && payload.id) {
        window.confirmarCambioMiServicio(payload.id);
      }
    });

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
