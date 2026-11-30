@php
$configData = Helper::appClasses();
$isFooter = ($isFooter ?? false);
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Geo asignación')

@section('vendor-style')
@vite([

'resources/assets/vendor/libs/select2/select2.scss',
'resources/assets/vendor/libs/flatpickr/flatpickr.scss',
'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss',
])
@endsection

@section('page-style')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
@endsection

@section('vendor-script')
@vite([
'resources/assets/vendor/libs/sweetalert2/sweetalert2.js',
'resources/assets/vendor/libs/select2/select2.js',
'resources/assets/vendor/libs/flatpickr/flatpickr.js',
])
@endsection

@section('page-script')
<script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js" integrity="sha256-WBkoXOwTeyKclOHuWtc+i2uENFpDZ9YPdf5Hf+D7ewM=" crossorigin=""></script>

<script type="module">
  // Inicialización del mapa
  var map = L.map('map').setView(['{{$latitudInicial}}', '{{$longitudInicial}}'], 13);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '<a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  }).addTo(map);

  // Hacer la función asignarAsistente globalmente accesible
  window.asignarAsistente = function(grupoId, idUsuario) {
    Livewire.dispatch('asignar-al-grupo', { grupoId: grupoId, idUsuario: idUsuario });
  };

  var marcadoresGrupos = {};
  var nombreUsuario = "{{$usuario->nombre(3)}}";

  @foreach($grupos as $grupo)
    @if($grupo->latitud != null && $grupo->longitud != null && $grupo->tipoGrupo?->visible_mapa_asignacion == true)
      @php
        $yaPertenece = in_array($grupo->id, $gruposDondeAsisteIds ?? []);
      @endphp
      var IconoGrupo = L.icon({
        iconUrl: "{{ $grupo->tipoGrupo?->geo_icono_url ?? \Illuminate\Support\Facades\Storage::disk('global_media')->url('pines-mapa/default.png') }}",
        iconSize: [35, 45],
        iconAnchor: [27, 27],
        popupAnchor: [0, -14]
      });

      var nombreGrupo = "{{$grupo->nombre}}";
      var grupoId = "{{$grupo->id}}";
      var tipoGrupo = "{{$grupo->tipoGrupo?->nombre}}";
      var direccionGrupo = "{{$grupo->direccion}}" != "" ? ` ubicado en la dirección '{{$grupo->direccion}}'` : "";
      var idUsuario = "{{$usuario->id}}";
      var yaPertenece = {{ $yaPertenece ? 'true' : 'false' }};

      var popupContenido = yaPertenece
        ? `<div class="text-muted"><span class="badge bg-label-secondary mb-1"><i class="ti ti-circle-check me-1"></i>Ya registrado</span><br><b>'${nombreUsuario}'</b> ya pertenece al grupo <b>${tipoGrupo} '${nombreGrupo}'${direccionGrupo}</b></div>`
        : `<a href="#" onclick="asignarAsistente(${grupoId}, ${idUsuario}); return false;">Agregar a <b>'${nombreUsuario}'</b> al Grupo <b>${tipoGrupo} '${nombreGrupo}'${direccionGrupo}</b><br><br> <b><i class='ti ti-circle-plus'></i>Clic aquí para agregar </b></a>`;

      var marcadorGrupo = L.marker(['{{$grupo->latitud}}', '{{$grupo->longitud}}'], {
        icon: IconoGrupo,
        title: yaPertenece ? `${nombreGrupo} (Ya pertenece)` : nombreGrupo,
        alt: nombreGrupo,
        opacity: yaPertenece ? 0.45 : 1
      })
      .bindPopup(popupContenido)
      .addTo(map);

      marcadorGrupo._datosPopup = {
        nombreGrupo: nombreGrupo,
        tipoGrupo: tipoGrupo,
        direccionGrupo: direccionGrupo
      };
      marcadoresGrupos[grupoId] = marcadorGrupo;
    @endif
  @endforeach

  window.map = map;

  window.addEventListener('grupo-asignado-mapa', event => {
    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
    if (!detail || !detail.grupoId) {
      return;
    }
    const marker = marcadoresGrupos[String(detail.grupoId)];
    if (marker) {
      marker.setOpacity(0.45);
      const d = marker._datosPopup || {};
      marker.setPopupContent(
        `<div class="text-muted"><span class="badge bg-label-secondary mb-1"><i class="ti ti-circle-check me-1"></i>Ya registrado</span><br><b>'${nombreUsuario}'</b> ya pertenece al grupo <b>${d.tipoGrupo || ''} '${d.nombreGrupo || ''}'${d.direccionGrupo || ''}</b></div>`
      );
    }
  });

  window.addEventListener('verEnElMapa', event => {
    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
    if (!detail || detail.latitud === undefined || detail.longitud === undefined) {
      return;
    }
    map.flyTo(new L.LatLng(parseFloat(detail.latitud), parseFloat(detail.longitud)), detail.zoom || 14);
  });

  window.addEventListener('msn', event => {
    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
    if (!detail) {
      return;
    }
    Swal.fire({
      title: detail.msnTitulo,
      html: detail.msnTexto,
      icon: detail.msnIcono,
      customClass: {
        confirmButton: 'btn btn-primary'
      },
      buttonsStyling: false
    });
  });
</script>
@endsection


@section('content')

  <h4 class="mb-1 fw-semibold text-primary">Geo asignación</h4>
  <p class="mb-4 text-black">Aquí podrás gestionar a <b>{{$usuario->nombre(3)}}</b> a un grupo.</p>

  @include('layouts.status-msn')

  <!-- Navbar pills -->
  <div class="row">
    <div class="col-md-12">
      <div class="card mb-10 p-1 border-1">
        <ul class="nav nav-pills justify-content-start flex-column flex-md-row  gap-2">
          @can('modificarUsuarioPolitica', [App\Models\User::class, $formulario])
            <li class="nav-item flex-fill">
              <a id="tap-principal" href="{{ route('usuario.modificar', [$formulario, $usuario]) }}" class="nav-link p-3 waves-effect waves-light" data-tap="principal">
                <i class='ti-xs ti ti-user-check me-2'></i> Datos principales
              </a>
            </li>
          @endcan

          @can('informacionCongregacionalPolitica', $usuario)
            <li class="nav-item flex-fill">
              <a id="tap-info-congregacional" href="{{ route('usuario.informacionCongregacional', ['formulario' => $formulario, 'usuario' => $usuario]) }}" class="nav-link p-3 waves-effect waves-light" data-tap="info-congregacional">
                <i class='ti-xs ti ti-building-church me-2'></i> Información congregacional
              </a>
            </li>
          @endif

          @can('geoasignacionUsuarioPolitica', $usuario)
            <li class="nav-item flex-fill">
              <a id="tap-geoasignacion" href="{{ route('usuario.geoAsignacion', ['formulario' => $formulario, 'usuario' => $usuario]) }}" class="nav-link p-3 waves-effect waves-light active" data-tap="geoasignacion">
                <i class='ti-xs ti ti-map-pin-2 me-2'></i>Geo asignación
              </a>
            </li>
          @endif

          @can('relacionesFamiliaresUsuarioPolitica', $usuario)
            <li class="nav-item flex-fill">
              <a id="tap-familia" href="{{ route('usuario.relacionesFamiliares', ['formulario' => $formulario, 'usuario' => $usuario]) }}" class="nav-link p-3 waves-effect waves-light" data-tap="familia">
                <i class='ti-xs ti ti-home-heart me-2'></i>Relaciones familiares
              </a>
            </li>
          @endif
        </ul>
      </div>
    </div>
  </div>
  <!--/ Navbar pills -->



  <div class="p-3 d-flex mb-7" style="color:black; font-size:12px;border: solid 2px #95CDDF;border-radius: 14px;">
      <i class="ti ti-info-circle text-secondary me-2"></i>
      <p class="m-0">  En este mapa únicamente se muestran los grupos activos en los que <b>{{ $usuario->nombre(3) }}</b>{{ $usuario->tipoUsuario ? ' (' . $usuario->tipoUsuario->nombre . ')' : '' }} puede ser registrado según las restricciones configuradas ({{ $grupos->count() }} {{ $grupos->count() === 1 ? 'grupo disponible' : 'grupos disponibles' }}). Los grupos con pin atenuado indican que ya pertenece a ellos.
      </p>
  </div>

  @livewire('Usuarios.mapa-geo-asignacion')

  <div id="map" class="border-0 shadow-sm w-100 h-75 mb-4"></div>

@endsection
