{{-- ============================================================
     Modal: Ver Avance de Meta (Gráfico resumen de hábitos)
     ============================================================ --}}
<div class="modal fade" id="modalVerAvanceMeta" tabindex="-1"
  aria-labelledby="modalVerAvanceTitulo" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">

      <div class="modal-header">
        <div>
          <h5 class="modal-title fw-semibold" id="modalVerAvanceTitulo"></h5>
          <small class="text-muted" id="modalVerAvanceSubtitulo"></small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>

      {{-- Skeleton --}}
      <div id="verAvanceSkeleton" class="modal-body text-center py-5">
        <div class="spinner-border text-dark" role="status"></div>
        <p class="mt-2 text-muted">Cargando historial...</p>
      </div>

      {{-- Contenido --}}
      <div id="verAvanceContenido" class="d-none">
        <div class="modal-body">
          {{-- Sin datos --}}
          <div id="verAvanceSinDatos" class="text-center py-4 d-none">
            <i class="ti ti-chart-line" style="font-size: 2.5rem; color: #b0b0b0;"></i>
            <p class="text-muted mt-2">Aún no hay avances registrados para esta meta.<br>
              <small>Usa el botón <strong>"Registrar avance"</strong> en cada hábito para empezar.</small>
            </p>
          </div>

          {{-- Gráfico --}}
          <div id="verAvanceGrafico"></div>

          {{-- Leyenda / tabla de valores --}}
          <div id="verAvanceTabla" class="mt-3"></div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary rounded-pill"
          data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>
