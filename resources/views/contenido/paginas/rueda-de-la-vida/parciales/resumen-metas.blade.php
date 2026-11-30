    {{-- Sección de metas y hábitos del usuario --}}
    <div class="row">
      <div class="col-lg-12 col-md-12 col-sm-12">

        @if($metasUsuario->isNotEmpty())
          <h4 class="fw-semibold mb-4">Mis metas y hábitos</h4>

          @foreach($metasUsuario as $meta)
          <div class="boxShadow mb-4">
            <div class="d-flex align-items-start align-items-sm-center justify-content-between flex-column flex-sm-row gap-2 mb-3">
              <div>
                <h5 class="fw-semibold mb-0">{{ $meta->nombre }}</h5>
                @if(isset($nombresAreas[$meta->seccion_rv_id]))
                  <span class="badge rounded-pill" style="font-size: 0.75rem;">
                    {{ $nombresAreas[$meta->seccion_rv_id] }}
                  </span>
                @endif
              </div>
              @if($meta->habitos->isNotEmpty())
              <button
                type="button"
                class="btn btn-sm btn-outline-primary rounded-pill px-3 btn-ver-avance"
                data-avances-url="{{ route('ruedaDeLaVida.avancesHabitos', $meta) }}"
                data-meta-nombre="{{ $meta->nombre }}">
                <i class="ti ti-chart-line me-1"></i> Ver avance
              </button>
              @endif
            </div>

            @if($meta->habitos->isNotEmpty())
              <p class="text-dark mb-2 fw-semibold" style="font-size: 0.85rem;">
                {{ $catalogo['etiqueta_habitos'] }}:
              </p>
              <div class="d-flex flex-column gap-2">
                @foreach($meta->habitos as $habito)
                <div class="d-flex align-items-center justify-content-between p-2"
                  style="background: #f8f7fa; border-radius: 8px; border: 1px solid #e0e0e0;">
                  <div class="d-flex align-items-center">
                    <i class="ti ti-point-filled me-2 text-dark"></i>
                    <span style="font-size: 0.9rem;">{{ $habito->nombre }}</span>
                  </div>
                  <button
                    type="button"
                    class="btn btn-xs btn-outline-secondary rounded-pill btn-registrar-avance"
                    style="font-size: 0.78rem; padding: 3px 12px; white-space: nowrap;"
                    data-avances-url="{{ route('ruedaDeLaVida.avancesHabito', $habito) }}"
                    data-guardar-url="{{ route('ruedaDeLaVida.guardarAvanceHabito', $habito) }}"
                    data-habito-nombre="{{ $habito->nombre }}">
                    <i class="ti ti-plus me-1"></i> Registrar avance
                  </button>
                </div>
                @endforeach
              </div>
            @else
              <p class="text-muted" style="font-size: 0.85rem;">Sin hábitos registrados.</p>
            @endif
          </div>
          @endforeach

        @else
          <div class="text-center py-5 text-muted">
            <i class="ti ti-target ti-lg mb-2" style="font-size: 2rem;"></i>
            <p>No se registraron metas en esta rueda.</p>
          </div>
        @endif

      </div>
    </div>
