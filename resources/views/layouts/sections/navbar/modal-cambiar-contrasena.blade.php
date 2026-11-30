<!-- Modal global para que el usuario cambie su propia contraseña -->
<div class="modal fade" id="modalCambiarMiContrasena" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered" role="document">
    <form id="formCambiarMiContrasena" class="w-100" method="POST" action="{{ route('usuario.cambiarMiContrasena') }}" novalidate>
      @csrf
      <div class="modal-content">
        <div class="modal-header border-bottom pb-3">
          <h5 class="modal-title d-flex align-items-center mb-0">
            <i class="ti ti-lock-cog me-2 text-primary ti-md"></i> Cambiar contraseña
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar" id="btnCerrarModalMiContrasenaX"></button>
        </div>

        <div class="modal-body pt-4">
          <div class="alert alert-info d-flex align-items-start py-2 mb-4" role="alert">
            <i class="ti ti-info-circle me-2 mt-1"></i>
            <small>La contraseña debe contener como mínimo <strong>8 caracteres</strong>, una letra <strong>mayúscula</strong>, una letra <strong>minúscula</strong> y un <strong>número</strong>.</small>
          </div>

          <div id="alertaErrorGeneralMiContrasena" class="alert alert-danger d-none py-2 mb-3" role="alert"></div>

          <!-- Contraseña actual -->
          <div class="mb-3">
            <label class="form-label fw-semibold" for="mi_contrasena_actual">Contraseña actual</label>
            <div class="input-group input-group-merge">
              <input
                type="password"
                id="mi_contrasena_actual"
                name="current_password"
                class="form-control"
                placeholder="Ingresa tu contraseña actual"
                autocomplete="current-password"
                required
              />
              <span class="input-group-text cursor-pointer toggle-password-mi-contrasena" data-target="mi_contrasena_actual" title="Mostrar u ocultar contraseña">
                <i class="ti ti-eye-off"></i>
              </span>
            </div>
            <div class="text-danger small mt-1 d-none" id="error-mi-current_password"></div>
          </div>

          <!-- Nueva contraseña -->
          <div class="mb-3">
            <label class="form-label fw-semibold" for="mi_nueva_contrasena">Nueva contraseña</label>
            <div class="input-group input-group-merge">
              <input
                type="password"
                id="mi_nueva_contrasena"
                name="password"
                class="form-control"
                placeholder="Ingresa la nueva contraseña"
                autocomplete="new-password"
                required
              />
              <span class="input-group-text cursor-pointer toggle-password-mi-contrasena" data-target="mi_nueva_contrasena" title="Mostrar u ocultar contraseña">
                <i class="ti ti-eye-off"></i>
              </span>
            </div>
            <div class="text-danger small mt-1 d-none" id="error-mi-password"></div>
          </div>

          <!-- Confirmar nueva contraseña -->
          <div class="mb-2">
            <label class="form-label fw-semibold" for="mi_confirmar_contrasena">Confirmar nueva contraseña</label>
            <div class="input-group input-group-merge">
              <input
                type="password"
                id="mi_confirmar_contrasena"
                name="password_confirmation"
                class="form-control"
                placeholder="Confirma la nueva contraseña"
                autocomplete="new-password"
                required
              />
              <span class="input-group-text cursor-pointer toggle-password-mi-contrasena" data-target="mi_confirmar_contrasena" title="Mostrar u ocultar contraseña">
                <i class="ti ti-eye-off"></i>
              </span>
            </div>
            <div class="text-danger small mt-1 d-none" id="error-mi-password_confirmation"></div>
          </div>
        </div>

        <div class="modal-footer border-top pt-3">
          <button type="button" class="btn rounded-pill btn-label-secondary" data-bs-dismiss="modal" id="btnCerrarModalMiContrasena">Cancelar</button>
          <button type="submit" class="btn rounded-pill btn-primary" id="btnGuardarMiContrasena">
            <i class="ti ti-check me-1"></i> Guardar contraseña
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalCambiarMiContrasena');
    const formEl = document.getElementById('formCambiarMiContrasena');
    if (!modalEl || !formEl) {
      return;
    }

    const inputActual = document.getElementById('mi_contrasena_actual');
    const inputNueva = document.getElementById('mi_nueva_contrasena');
    const inputConfirm = document.getElementById('mi_confirmar_contrasena');
    const btnGuardar = document.getElementById('btnGuardarMiContrasena');
    const btnCerrar = document.getElementById('btnCerrarModalMiContrasena');
    const btnCerrarX = document.getElementById('btnCerrarModalMiContrasenaX');
    const alertaGeneral = document.getElementById('alertaErrorGeneralMiContrasena');

    const limpiarErrores = function () {
      alertaGeneral.classList.add('d-none');
      alertaGeneral.textContent = '';

      ['current_password', 'password', 'password_confirmation'].forEach(function (campo) {
        const errorEl = document.getElementById('error-mi-' + campo);
        if (errorEl) {
          errorEl.classList.add('d-none');
          errorEl.textContent = '';
        }
      });

      [inputActual, inputNueva, inputConfirm].forEach(function (input) {
        if (input) {
          input.classList.remove('is-invalid');
          if (input.parentElement) {
            input.parentElement.classList.remove('is-invalid');
          }
        }
      });
    };

    const mostrarErrorCampo = function (campo, mensaje) {
      const errorEl = document.getElementById('error-mi-' + campo);
      const mapaInputs = {
        current_password: inputActual,
        password: inputNueva,
        password_confirmation: inputConfirm
      };
      const input = mapaInputs[campo];

      if (input) {
        input.classList.add('is-invalid');
        if (input.parentElement) {
          input.parentElement.classList.add('is-invalid');
        }
      }

      if (errorEl) {
        errorEl.textContent = mensaje;
        errorEl.classList.remove('d-none');
      }
    };

    const setEstadoCargando = function (cargando) {
      if (btnGuardar) {
        btnGuardar.disabled = cargando;
        btnGuardar.innerHTML = cargando
          ? '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Guardando...'
          : '<i class="ti ti-check me-1"></i> Guardar contraseña';
      }
      if (btnCerrar) {
        btnCerrar.disabled = cargando;
      }
      if (btnCerrarX) {
        btnCerrarX.disabled = cargando;
      }
    };

    // 1. Toggle de visibilidad de contraseña (ojito) para los 3 campos.
    modalEl.querySelectorAll('.toggle-password-mi-contrasena').forEach(function (btnToggle) {
      btnToggle.addEventListener('click', function () {
        const targetId = this.getAttribute('data-target');
        const input = document.getElementById(targetId);
        const icon = this.querySelector('i');
        if (!input || !icon) {
          return;
        }

        if (input.type === 'password') {
          input.type = 'text';
          icon.classList.remove('ti-eye-off');
          icon.classList.add('ti-eye');
        } else {
          input.type = 'password';
          icon.classList.remove('ti-eye');
          icon.classList.add('ti-eye-off');
        }
      });
    });

    // 2. Envío AJAX del formulario con validación previa en cliente.
    formEl.addEventListener('submit', async function (e) {
      e.preventDefault();
      limpiarErrores();

      let hayErrorCliente = false;
      const regexSegura = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/;

      if (!inputActual.value.trim()) {
        mostrarErrorCampo('current_password', 'Debes ingresar tu contraseña actual.');
        hayErrorCliente = true;
      }

      if (!inputNueva.value) {
        mostrarErrorCampo('password', 'Debes ingresar una nueva contraseña.');
        hayErrorCliente = true;
      } else if (inputNueva.value.length < 8) {
        mostrarErrorCampo('password', 'La contraseña debe tener al menos 8 caracteres.');
        hayErrorCliente = true;
      } else if (!regexSegura.test(inputNueva.value)) {
        mostrarErrorCampo('password', 'La contraseña debe contener al menos 1 letra mayúscula, 1 minúscula y 1 número.');
        hayErrorCliente = true;
      }

      if (!inputConfirm.value) {
        mostrarErrorCampo('password_confirmation', 'Debes confirmar la nueva contraseña.');
        hayErrorCliente = true;
      } else if (inputNueva.value !== inputConfirm.value) {
        mostrarErrorCampo('password_confirmation', 'La confirmación de la contraseña no coincide.');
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
          window.location.href = data.redirect || "{{ route('dashboard') }}";
          return;
        }

        if (response.status === 422 && data.errors) {
          Object.keys(data.errors).forEach(function (campo) {
            const mensajes = data.errors[campo];
            if (Array.isArray(mensajes) && mensajes.length > 0) {
              if (campo === 'password' && mensajes[0].toLowerCase().includes('confirmaci')) {
                mostrarErrorCampo('password_confirmation', mensajes[0]);
              } else {
                mostrarErrorCampo(campo, mensajes[0]);
              }
            }
          });
        } else {
          alertaGeneral.textContent = data.message || 'Ocurrió un error al actualizar la contraseña. Inténtalo nuevamente.';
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

      [inputActual, inputNueva, inputConfirm].forEach(function (input) {
        if (input) {
          input.type = 'password';
        }
      });

      modalEl.querySelectorAll('.toggle-password-mi-contrasena i').forEach(function (icon) {
        icon.classList.remove('ti-eye');
        icon.classList.add('ti-eye-off');
      });
    });
  });
</script>
