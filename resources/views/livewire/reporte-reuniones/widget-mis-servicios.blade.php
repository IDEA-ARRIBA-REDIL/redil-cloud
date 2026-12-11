<div>
  @if ($servicios->isNotEmpty())
    <div class="{{ $claseColumnas }}">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="d-flex align-items-center gap-2">
          <h5 class="text-black fw-bold mb-0">
            <i class="ti ti-calendar-check text-primary me-1"></i> Mis servicios en reuniones
          </h5>
          <span class="badge rounded-pill bg-label-primary">{{ $servicios->count() }}</span>
        </div>
        <a href="{{ route('reporteReunion.misServicios') }}" class="btn btn-sm btn-outline-primary rounded-pill">
          Ver todos
        </a>
      </div>

      <div class="swiper-container swiper pb-3 pt-1 px-1" id="swiper-mis-servicios">
        <div class="swiper-wrapper">
          @foreach ($servicios as $asignacion)
            <div class="swiper-slide h-auto" wire:key="widget-servicio-{{ $asignacion->id }}">
              <div class="card shadow-sm border h-100" style="border-radius: 15px;">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                  <div>
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                      <span class="fw-semibold text-black text-truncate">
                        {{ $asignacion->reporteReunion?->reunion?->nombre ?? 'Reunión' }}
                      </span>
                      @if ($permiteConfirmacion)
                        <span class="badge rounded-pill bg-label-{{ $asignacion->colorEstado() }} flex-shrink-0">
                          {{ $asignacion->etiquetaEstado() }}
                        </span>
                      @endif
                    </div>

                    <div class="small text-black mb-2">
                      <i class="ti ti-calendar me-1"></i>{{ $asignacion->reporteReunion?->fecha }}
                      <span class="mx-1">·</span>
                      <i class="ti ti-clock me-1"></i>{{ $asignacion->rangoHorarioEfectivo() ?? $asignacion->reporteReunion?->hora }}
                    </div>

                    <div class="small">
                      <span class="text-black">Área:</span>
                      <span class="fw-medium">{{ $asignacion->oficio?->bloque?->nombre }}</span>
                      <span class="mx-1">→</span>
                      <span class="fw-semibold text-primary">{{ $asignacion->oficio?->nombre }}</span>
                    </div>

                    @if ($asignacion->oficio?->bloque?->indicaciones || $asignacion->indicaciones)
                      <div class="mt-2 p-2 rounded border border-dashed border-black small">
                        @if ($asignacion->oficio?->bloque?->indicaciones)
                          <div class="text-black"><strong class="text-black">Indicaciones generales:</strong> {{ $asignacion->oficio->bloque->indicaciones }}</div>
                        @endif
                        @if ($asignacion->indicaciones)
                          <div class="text-black mt-1"><strong>Indicaciones específicas:</strong> {{ $asignacion->indicaciones }}</div>
                        @endif
                      </div>
                    @endif

                    @if ($asignacion->estado !== 'rechazado')
                      <div class="mt-2">
                        <a href="{{ route('reporteReunion.croquisPdf', $asignacion->reporte_reunion_id) }}" target="_blank" class="small text-primary fw-semibold">
                          <i class="ti ti-file-type-pdf me-1"></i>Descargar croquis
                        </a>
                      </div>
                    @endif
                  </div>

                  @if ($permiteConfirmacion)
                    <div class="mt-3 pt-2 border-top">
                      @if ($rechazandoId === $asignacion->id)
                        <div class="mb-2">
                          <textarea wire:model="motivoRechazo" rows="2" class="form-control form-control-sm" placeholder="Motivo opcional..."></textarea>
                        </div>
                        <div class="d-flex justify-content-end gap-1">
                          <button type="button" wire:click="$set('rechazandoId', null)" class="btn btn-xs btn-outline-secondary rounded-pill">Cancelar</button>
                          <button type="button" wire:click="rechazar({{ $asignacion->id }})" class="btn btn-xs btn-danger rounded-pill">Enviar rechazo</button>
                        </div>
                      @else
                        <div class="d-flex justify-content-end gap-2">
                          @if ($asignacion->estado !== 'confirmado')
                            @if ($asignacion->respondido_at !== null)
                              <button type="button" onclick="window.confirmarCambioServicioWidget({{ $asignacion->id }})" class="btn btn-xs btn-outline-primary rounded-pill">
                                <i class="ti ti-check me-1"></i> Confirmar
                              </button>
                            @else
                              <button type="button" wire:click="confirmar({{ $asignacion->id }})" class="btn btn-outline-primary rounded-pill">
                                <i class="ti ti-check me-1"></i> Confirmar
                              </button>
                            @endif
                          @endif
                          @if ($asignacion->estado !== 'rechazado')
                            <button type="button" wire:click="iniciarRechazo({{ $asignacion->id }})" class="btn btn-xs btn-outline-danger rounded-pill">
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
        <div class="swiper-pagination mt-3" style="position: unset !important;"></div>
      </div>
    </div>

    @script
    <script>
      window.confirmarCambioServicioWidget = function(id) {
        Swal.fire({
          title: '¿Cambiar tu respuesta?',
          text: 'Ya habías rechazado esta solicitud. ¿Deseas confirmarla ahora?',
          icon: 'question',
          showCancelButton: true,
          confirmButtonText: 'Sí, confirmar',
          cancelButtonText: 'Cancelar',
          customClass: {
            confirmButton: 'btn btn-primary rounded-pill me-2',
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
          window.confirmarCambioServicioWidget(payload.id);
        }
      });

      Livewire.on('msn', (data) => {
        const payload = Array.isArray(data) ? data[0] : data;
        if (payload && payload.msnTexto) {
          Swal.fire({
            icon: payload.msnIcono || 'info',
            title: payload.msnTitulo || 'Aviso',
            text: payload.msnTexto,
            confirmButtonText: 'Aceptar',
            customClass: {
              confirmButton: 'btn btn-primary rounded-pill'
            },
            buttonsStyling: false
          });
        }
      });

      const initMisServiciosSwiper = () => {
        const container = document.querySelector('#swiper-mis-servicios');
        if (!container || typeof Swiper === 'undefined') return;

        if (container.swiper) {
          container.swiper.destroy(true, true);
        }

        new Swiper(container, {
          slidesPerView: 1.15,
          spaceBetween: 15,
          observer: true,
          observeParents: true,
          pagination: {
            el: '#swiper-mis-servicios .swiper-pagination',
            clickable: true,
          },
          breakpoints: {
            768: {
              slidesPerView: 2.15,
              spaceBetween: 18,
            },
            1200: {
              slidesPerView: 3,
              spaceBetween: 20,
            },
          },
        });
      };

      setTimeout(initMisServiciosSwiper, 300);
      Livewire.hook('morph.updated', ({ el }) => {
        if (el && el.querySelector && el.querySelector('#swiper-mis-servicios')) {
          setTimeout(initMisServiciosSwiper, 100);
        }
      });
    </script>
    @endscript
  @endif
</div>
