@php
    $motivosAutoBaja = \App\Models\TipoBajaAlta::where('dado_baja', true)->orderBy('nombre')->get();
@endphp

<!-- Modal global para que el usuario se dé de baja a sí mismo -->
<div class="modal fade" id="modalAutoBaja" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered" role="document">
    <form id="formAutoBaja" class="w-100" method="POST" action="{{ route('usuario.darmeDeBaja') }}" novalidate>
      @csrf
      <div class="modal-content">
        <div class="modal-header border-bottom pb-3">
          <h5 class="modal-title d-flex align-items-center text-danger mb-0">
            <i class="ti ti-user-off me-2 ti-md"></i> Darme de baja
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar" id="btnCerrarModalAutoBajaX"></button>
        </div>

        <div class="modal-body pt-4">
          <div class="alert alert-warning d-flex align-items-start py-2 mb-4" role="alert">
            <i class="ti ti-alert-triangle me-2 mt-1"></i>
            <small>
              Al confirmar, tu cuenta quedará desactivada y se cerrará tu sesión actual. Se conservará tu historial y, si deseas volver en el futuro, podrás reactivar tu cuenta desde el inicio de sesión con tu correo electrónico.
            </small>
          </div>

          <div id="alertaErrorGeneralAutoBaja" class="alert alert-danger d-none py-2 mb-3" role="alert"></div>

          <!-- Motivo -->
          <div class="mb-3">
            <label class="form-label fw-semibold" for="auto_baja_motivo">Motivo de baja</label>
            <select id="auto_baja_motivo" name="motivo" class="form-select" required>
              <option value="">Selecciona un motivo</option>
              @foreach ($motivosAutoBaja as $motivoItem)
                <option value="{{ $motivoItem->id }}">{{ $motivoItem->nombre }}</option>
              @endforeach
            </select>
            <div class="text-danger small mt-1 d-none" id="error-autobaja-motivo"></div>
          </div>

          <!-- Observaciones -->
          <div class="mb-3">
            <label class="form-label fw-semibold" for="auto_baja_observaciones">Observaciones <span class="text-muted fw-normal">(opcional)</span></label>
            <textarea
              id="auto_baja_observaciones"
              name="observaciones"
              class="form-control"
              rows="2"
              maxlength="500"
              placeholder="Cuéntanos brevemente el motivo de tu salida (opcional)."
            ></textarea>
            <div class="text-danger small mt-1 d-none" id="error-autobaja-observaciones"></div>
          </div>

          <!-- Contraseña actual -->
          <div class="mb-2">
            <label class="form-label fw-semibold" for="auto_baja_password">Contraseña actual</label>
            <div class="input-group input-group-merge">
              <input
                type="password"
                id="auto_baja_password"
                name="current_password"
                class="form-control"
                placeholder="Ingresa tu contraseña actual para confirmar"
                autocomplete="current-password"
                required
              />
              <span class="input-group-text cursor-pointer" id="togglePasswordAutoBaja" title="Mostrar u ocultar contraseña">
                <i class="ti ti-eye-off"></i>
              </span>
            </div>
            <div class="text-danger small mt-1 d-none" id="error-autobaja-current_password"></div>
          </div>
        </div>

        <div class="modal-footer border-top pt-3">
          <button type="button" class="btn rounded-pill btn-label-secondary" data-bs-dismiss="modal" id="btnCerrarModalAutoBaja">Cancelar</button>
          <button type="submit" class="btn rounded-pill btn-danger" id="btnConfirmarAutoBaja">
            <i class="ti ti-user-off me-1"></i> Confirmar baja
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalAutoBaja');
    const formEl = document.getElementById('formAutoBaja');
    if (!modalEl || !formEl) {
      return;
    }

    const selectMotivo = document.getElementById('auto_baja_motivo');
    const textareaObs = document.getElementById('auto_baja_observaciones');
    const inputPassword = document.getElementById('auto_baja_password');
    const btnTogglePassword = document.getElementById('togglePasswordAutoBaja');
    const btnConfirmar = document.getElementById('btnConfirmarAutoBaja');
    const btnCerrar = document.getElementById('btnCerrarModalAutoBaja');
    const btnCerrarX = document.getElementById('btnCerrarModalAutoBajaX');
    const alertaGeneral = document.getElementById('alertaErrorGeneralAutoBaja');

    const limpiarErrores = function () {
      alertaGeneral.classList.add('d-none');
      alertaGeneral.textContent = '';

      ['motivo', 'observaciones', 'current_password'].forEach(function (campo) {
        const errorEl = document.getElementById('error-autobaja-' + campo);
        if (errorEl) {
          errorEl.classList.add('d-none');
          errorEl.textContent = '';
        }
      });

      [selectMotivo, textareaObs, inputPassword].forEach(function (el) {
        if (el) {
          el.classList.remove('is-invalid');
          if (el.parentElement && el.parentElement.classList.contains('input-group')) {
            el.parentElement.classList.remove('is-invalid');
          }
        }
      });
    };

    const mostrarErrorCampo = function (campo, mensaje) {
      const errorEl = document.getElementById('error-autobaja-' + campo);
      const mapaInputs = {
        motivo: selectMotivo,
        observaciones: textareaObs,
        current_password: inputPassword
      };
      const el = mapaInputs[campo];

      if (el) {
        el.classList.add('is-invalid');
        if (el.parentElement && el.parentElement.classList.contains('input-group')) {
          el.parentElement.classList.add('is-invalid');
        }
      }

      if (errorEl) {
        errorEl.textContent = mensaje;
        errorEl.classList.remove('d-none');
      }
    };

    const setEstadoCargando = function (cargando) {
      if (btnConfirmar) {
        btnConfirmar.disabled = cargando;
        btnConfirmar.innerHTML = cargando
          ? '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Procesando...'
          : '<i class="ti ti-user-off me-1"></i> Confirmar baja';
      }
      if (btnCerrar) {
        btnCerrar.disabled = cargando;
      }
      if (btnCerrarX) {
        btnCerrarX.disabled = cargando;
      }
    };

    // 1. Toggle de visibilidad para la contraseña actual.
    if (btnTogglePassword && inputPassword) {
      btnTogglePassword.addEventListener('click', function () {
        const icon = this.querySelector('i');
        if (!icon) {
          return;
        }

        if (inputPassword.type === 'password') {
          inputPassword.type = 'text';
          icon.classList.remove('ti-eye-off');
          icon.classList.add('ti-eye');
        } else {
          inputPassword.type = 'password';
          icon.classList.remove('ti-eye');
          icon.classList.add('ti-eye-off');
        }
      });
    }

    // 2. Envío AJAX del formulario con validación previa en cliente.
    formEl.addEventListener('submit', async function (e) {
      e.preventDefault();
      limpiarErrores();

      let hayErrorCliente = false;

      if (!selectMotivo.value) {
        mostrarErrorCampo('motivo', 'Debes seleccionar un motivo de baja.');
        hayErrorCliente = true;
      }

      if (!inputPassword.value.trim()) {
        mostrarErrorCampo('current_password', 'Debes ingresar tu contraseña actual para confirmar.');
        hayErrorCliente = true;
      }

      if (hayErrorCliente) {
        return;
      }

      setEstadoCargando(true);

      try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const response = await fetch(formEl.getAttribute('action'), {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: new FormData(formEl)
        });

        const data = await response.json().catch(function () {
          return {};
        });

        if (response.ok && data.success) {
          const modalInstance = bootstrap.Modal.getInstance(modalEl);
          if (modalInstance) {
            modalInstance.hide();
          }
          window.location.href = data.redirect || "{{ route('login') }}";
          return;
        }

        if (response.status === 422 && data.errors) {
          Object.keys(data.errors).forEach(function (campo) {
            const mensajes = data.errors[campo];
            if (Array.isArray(mensajes) && mensajes.length > 0) {
              mostrarErrorCampo(campo, mensajes[0]);
            }
          });
        } else {
          alertaGeneral.textContent = data.message || 'Ocurrió un error al procesar la solicitud. Inténtalo nuevamente.';
          alertaGeneral.classList.remove('d-none');
        }
      } catch (error) {
        alertaGeneral.textContent = 'No se pudo conectar con el servidor. Verifica tu conexión e inténtalo de nuevo.';
        alertaGeneral.classList.remove('d-none');
      } finally {
        setEstadoCargando(false);
      }
    });

    // 3. Restaurar estado inicial al cerrar el modal.
    modalEl.addEventListener('hidden.bs.modal', function () {
      formEl.reset();
      limpiarErrores();
      setEstadoCargando(false);

      if (inputPassword) {
        inputPassword.type = 'password';
      }

      if (btnTogglePassword) {
        const icon = btnTogglePassword.querySelector('i');
        if (icon) {
          icon.classList.remove('ti-eye');
          icon.classList.add('ti-eye-off');
        }
      }
    });
  });
</script>
