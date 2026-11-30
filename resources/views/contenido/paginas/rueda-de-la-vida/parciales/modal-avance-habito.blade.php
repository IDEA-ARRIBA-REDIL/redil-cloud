{{-- ============================================================
     Modal: Registrar Avance por Hábito Individual
     ============================================================ --}}
<div class="modal fade" id="modalRegistrarAvanceHabito" tabindex="-1"
  aria-labelledby="modalHabitoTitulo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">

      <div class="modal-header">
        <div>
          <h5 class="modal-title fw-semibold" id="modalHabitoTitulo"></h5>
          <small class="text-muted" id="modalHabitoSubtitulo"></small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>

      {{-- Skeleton --}}
      <div id="habitoSkeleton" class="modal-body text-center py-5">
        <div class="spinner-border text-dark" role="status"></div>
        <p class="mt-2 text-muted">Cargando...</p>
      </div>

      {{-- Contenido --}}
      <div id="habitoContenido" class="d-none">
        <div class="modal-body pb-0">
          <ul class="nav nav-pills mb-3" role="tablist">
            <li class="nav-item">
              <button class="nav-link active" data-bs-toggle="pill"
                data-bs-target="#habitoTabActual" type="button">Período actual</button>
            </li>
            <li class="nav-item">
              <button class="nav-link" data-bs-toggle="pill"
                data-bs-target="#habitoTabHistorial" type="button">Historial</button>
            </li>
          </ul>
        </div>

        <div class="modal-body pt-0">
          <div class="tab-content">

            {{-- TAB: Período actual --}}
            <div class="tab-pane fade show active" id="habitoTabActual" role="tabpanel">
              <div id="habitoAvisoRegistrado" class="alert alert-success d-none">
                <i class="ti ti-circle-check me-1"></i>
                <strong>Período ya registrado.</strong>
                <span id="habitoProximoPeriodo"></span>
              </div>

              <form id="formHabitoAvance">
                <div id="habitoInputArea" class="d-flex align-items-center justify-content-between py-3">
                  <span class="fw-semibold text-muted" style="font-size:0.9rem;">Puntaje (0 a 10):</span>
                  <div class="input-number d-flex align-items-center">
                    <button type="button" class="minus rounded-pill" id="habitoBtnMinus">-</button>
                    <input type="number" id="habitoInputPuntaje" name="puntaje"
                      min="0" max="10" step="1" value="0"
                      class="text-center mx-1"
                      style="width:60px;border:1px solid #d8d8d8;border-radius:8px;padding:6px;">
                    <button type="button" class="plus" id="habitoBtnPlus">+</button>
                  </div>
                </div>

                <div class="d-flex justify-content-end mt-2">
                  <button type="submit" id="habitoBtnGuardar"
                    class="btn btn-primary rounded-pill px-5">
                    <i class="ti ti-device-floppy me-1"></i> Guardar avance
                  </button>
                </div>
              </form>
            </div>

            {{-- TAB: Historial --}}
            <div class="tab-pane fade" id="habitoTabHistorial" role="tabpanel">
              <div id="habitoTablaHistorial"></div>
              <div id="habitoGraficoHistorial" class="mt-3"></div>
            </div>

          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary rounded-pill"
          data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>
