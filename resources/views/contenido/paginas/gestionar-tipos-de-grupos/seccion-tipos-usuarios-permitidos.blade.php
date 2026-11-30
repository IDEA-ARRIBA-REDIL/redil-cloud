<!-- Tipos de usuario permitidos -->
<div class="col-md-12">
  <div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center pb-2">
      <div class="mb-2 mb-md-0">
        <h5 class="card-title text-black fw-semibold mb-1">
          <i class="ti ti-users-group me-2 text-primary"></i>Tipos de usuario permitidos
        </h5>
        <p class="text-black small mb-0">
          Define qué <strong>tipos de usuario</strong> pueden ser asignados como encargados o integrantes en este tipo de grupo.
        </p>
      </div>
      <div>
        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill shadow-sm" id="btnAgregarTipoUsuarioPermitido">
          <i class="ti ti-plus me-1"></i> Agregar tipo de usuario permitido
        </button>
      </div>
    </div>
    <div class="card-body">
      <input type="hidden" name="gestionar_tipos_usuarios_permitidos" value="1">

      <div class="p-3 d-flex mb-7" style="color:black; font-size:12px;border: solid 2px #95CDDF;border-radius: 14px;">
        <i class="ti ti-info-circle text-secondary me-2"></i>
        <div class="small">
          Ten en cuenta que si el rol activo del usuario tiene habilitado el privilegio <strong><code>privilegio_asignar_asistente_todo_tipo_asistente_a_un_grupo</code></strong>, podrá asignar cualquier tipo de usuario saltándose esta lista.
        </div>
      </div>

      {{-- Estado vacío: Sin tipos de usuario permitidos --}}
      <div id="alertaSinTiposUsuariosPermitidos" class="text-center py-4 border rounded bg-light {{ $tiposUsuariosPermitidos->isNotEmpty() ? 'd-none' : '' }}">
        <div class="avatar avatar-md bg-label-warning rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center">
          <i class="ti ti-user-exclamation fs-3"></i>
        </div>
        <h6 class="fw-semibold mb-1">Sin tipos de usuario permitidos configurados</h6>
        <p class="text-black small mb-0">
          Solo los roles con el privilegio <code>privilegio_asignar_asistente_todo_tipo_asistente_a_un_grupo</code> podrán asignar personas a este tipo de grupo.
        </p>
      </div>

      {{-- Tabla de tipos de usuario permitidos --}}
      <div id="contenedorTablaTiposUsuariosPermitidos" class="table-responsive {{ $tiposUsuariosPermitidos->isEmpty() ? 'd-none' : '' }}">
        <table class="table table-hover align-middle border-top mb-0" id="tablaTiposUsuariosPermitidos">
          <thead class="table-light">
            <tr>
              <th style="min-width: 240px;">Tipo de usuario</th>
              <th class="text-center" style="min-width: 160px;">
                <div class="d-flex align-items-center justify-content-center gap-1 text-primary">
                  <i class="ti ti-user-check"></i>
                  <span class="small fw-semibold">Permitir como encargado</span>
                </div>
              </th>
              <th class="text-center" style="min-width: 160px;">
                <div class="d-flex align-items-center justify-content-center gap-1 text-primary">
                  <i class="ti ti-users"></i>
                  <span class="small fw-semibold">Permitir como integrante</span>
                </div>
              </th>
              <th class="text-center" style="width: 70px;">Quitar</th>
            </tr>
          </thead>
          <tbody id="cuerpoTablaTiposUsuariosPermitidos">
            @foreach ($tiposUsuariosPermitidos as $index => $tipoUsuarioPermitido)
              @php
                $pivotPermitido = $tipoUsuarioPermitido->pivot;
                $permitirEncargado = (bool) $pivotPermitido->para_encargados;
                $permitirAsistente = (bool) $pivotPermitido->para_asistentes;
              @endphp
              <tr class="fila-tipo-usuario-permitido">
                <td>
                  <select name="tipos_usuarios_permitidos[{{ $index }}][tipo_usuario_id]" class="form-select select-tipo-usuario" required>
                    <option value="">Selecciona un tipo de usuario...</option>
                    @foreach ($tiposUsuarios as $tu)
                      <option value="{{ $tu->id }}" {{ $tu->id == $tipoUsuarioPermitido->id ? 'selected' : '' }}>
                        {{ $tu->nombre }}
                      </option>
                    @endforeach
                  </select>
                </td>
                <td class="text-center">
                  <div class="form-check form-switch d-inline-block">
                    <input class="form-check-input" type="checkbox"
                      name="tipos_usuarios_permitidos[{{ $index }}][para_encargados]"
                      value="1" {{ $permitirEncargado ? 'checked' : '' }}
                      title="Permitir asignar como encargado">
                  </div>
                </td>
                <td class="text-center">
                  <div class="form-check form-switch d-inline-block">
                    <input class="form-check-input" type="checkbox"
                      name="tipos_usuarios_permitidos[{{ $index }}][para_asistentes]"
                      value="1" {{ $permitirAsistente ? 'checked' : '' }}
                      title="Permitir asignar como integrante">
                  </div>
                </td>
                <td class="text-center">
                  <button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-eliminar-fila-tipo-usuario" title="Quitar permiso a este tipo de usuario">
                    <i class="ti ti-trash"></i>
                  </button>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<!-- /Tipos de usuario permitidos -->

{{-- Template para nuevas filas dinámicas --}}
<template id="templateFilaTipoUsuarioPermitido">
  <tr class="fila-tipo-usuario-permitido">
    <td>
      <select name="tipos_usuarios_permitidos[INDEX][tipo_usuario_id]" class="form-select select-tipo-usuario" required>
        <option value="">Selecciona un tipo de usuario...</option>
        @foreach ($tiposUsuarios as $tu)
          <option value="{{ $tu->id }}">
            {{ $tu->nombre }}
          </option>
        @endforeach
      </select>
    </td>
    <td class="text-center">
      <div class="form-check form-switch d-inline-block">
        <input class="form-check-input" type="checkbox"
          name="tipos_usuarios_permitidos[INDEX][para_encargados]"
          value="1"
          title="Permitir asignar como encargado">
      </div>
    </td>
    <td class="text-center">
      <div class="form-check form-switch d-inline-block">
        <input class="form-check-input" type="checkbox"
          name="tipos_usuarios_permitidos[INDEX][para_asistentes]"
          value="1" checked
          title="Permitir asignar como integrante">
      </div>
    </td>
    <td class="text-center">
      <button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-eliminar-fila-tipo-usuario" title="Quitar permiso a este tipo de usuario">
        <i class="ti ti-trash"></i>
      </button>
    </td>
  </tr>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    let contadorTiposUsuarios = {{ count($tiposUsuariosPermitidos ?? []) }};
    const btnAgregar = document.getElementById('btnAgregarTipoUsuarioPermitido');
    const cuerpoTabla = document.getElementById('cuerpoTablaTiposUsuariosPermitidos');
    const alertaSinRegistros = document.getElementById('alertaSinTiposUsuariosPermitidos');
    const contenedorTabla = document.getElementById('contenedorTablaTiposUsuariosPermitidos');
    const template = document.getElementById('templateFilaTipoUsuarioPermitido');

    function actualizarVisibilidadTablaTiposUsuario() {
        if (!cuerpoTabla || !alertaSinRegistros || !contenedorTabla) return;
        const filas = cuerpoTabla.querySelectorAll('.fila-tipo-usuario-permitido');
        if (filas.length > 0) {
            alertaSinRegistros.classList.add('d-none');
            contenedorTabla.classList.remove('d-none');
        } else {
            alertaSinRegistros.classList.remove('d-none');
            contenedorTabla.classList.add('d-none');
        }
    }

    if (btnAgregar && template && cuerpoTabla) {
        btnAgregar.addEventListener('click', function () {
            contadorTiposUsuarios++;
            const nuevoHtml = template.innerHTML.replaceAll('INDEX', contadorTiposUsuarios);
            cuerpoTabla.insertAdjacentHTML('beforeend', nuevoHtml);
            actualizarVisibilidadTablaTiposUsuario();
        });
    }

    if (cuerpoTabla) {
        cuerpoTabla.addEventListener('click', function (e) {
            const btnEliminar = e.target.closest('.btn-eliminar-fila-tipo-usuario');
            if (btnEliminar) {
                const fila = btnEliminar.closest('.fila-tipo-usuario-permitido');
                if (fila) {
                    fila.remove();
                    actualizarVisibilidadTablaTiposUsuario();
                }
            }
        });
    }
});
</script>
