@php
$customizerHidden = 'customizer-hide';
$configData = Helper::appClasses();
@endphp

@extends('layouts/blankLayout')

@section('title', 'Mi servicio')

@section('vendor-style')
@vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
@vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
@endsection

@section('content')
<div class="d-flex align-items-center min-vh-100">
  <div class="container">
    <div class="container my-5" style="padding-bottom: 100px;">
      <div class="col-12 col-sm-8 offset-sm-2 col-lg-8 offset-lg-2">

        <div class="mx-auto my-auto text-center">
          <img src="{{ Storage::url('generales/img/otros/tiempo_con_Dios_respuesta.png') }}" class="img-fluid w-25 p-0" alt="Servicio en reunión">
          <h2 class="text-black fw-bold mb-0 lh-sm mt-3">Mi servicio</h2>

          @if ($modo === 'confirmado')
            <p class="text-black mt-1 mb-10">
              ¡Muy bien, {{ $asignacion->user?->primer_nombre }}! Tu servicio fue confirmado con éxito.
            </p>
          @elseif ($modo === 'rechazado')
            <p class="text-black mt-1 mb-10">
              Solicitud rechazada. Hemos notificado al coordinador para que pueda gestionar un reemplazo.
            </p>
          @elseif ($modo === 'ya_confirmado')
            <p class="text-black mt-1 mb-10">
              Ya habías confirmado este servicio anteriormente. No es necesario realizar ninguna otra acción.
            </p>
          @elseif ($modo === 'ya_rechazado')
            <p class="text-black mt-1 mb-10">
              Ya habías rechazado esta solicitud anteriormente. El coordinador ya fue notificado.
            </p>
          @elseif ($modo === 'confirmar_cambio_a_confirmado')
            <p class="text-black mt-1 mb-10">
              Ya habías realizado una gestión previa sobre esta solicitud ({{ $asignacion->etiquetaEstado() }}). ¿Deseas cambiar tu respuesta y confirmar que sí podrás asistir?
            </p>
          @elseif ($modo === 'confirmar_cambio_a_rechazado')
            <p class="text-black mt-1 mb-10">
              Ya habías confirmado este servicio anteriormente. Si realmente no podrás asistir, indícalo abajo para notificar al coordinador.
            </p>
          @elseif ($modo === 'reunion_pasada')
            <p class="text-black mt-1 mb-10">
              Esta reunión ya pasó, por lo que no es posible modificar tu respuesta desde este enlace.
            </p>
          @elseif ($modo === 'deshabilitado')
            <p class="text-black mt-1 mb-10">
              La confirmación directa por parte de los servidores está deshabilitada. Comunícate con el coordinador de la reunión.
            </p>
          @else
            <p class="text-black mt-1 mb-10">
              Confirma si deseas rechazar esta asignación para notificar al coordinador.
            </p>
          @endif
        </div>

        @include('layouts.status-msn')

        <!-- CARD DE INFORMACIÓN DEL SERVICIO -->
        <div class="card mb-5 shadow-sm" style="background-color: #f8f7fa">
          <div class="card-header pb-1 d-flex justify-content-between align-items-center">
            <h6 class="card-title mb-0 fw-semibold">Información del servicio</h6>
            <span class="badge rounded-pill bg-label-{{ $asignacion->colorEstado() }}">
              {{ $asignacion->etiquetaEstado() }}
            </span>
          </div>
          <div class="card-body">
            <h4 class="fw-bold text-black">{{ $asignacion->reporteReunion?->reunion?->nombre ?? 'Reunión' }}</h4>
            <hr>
            <div class="row">
              <div class="col-12 col-md-12 mb-3">
                <small>Fecha y hora</small>
                <p class="fw-semibold text-black mb-0">
                  {{ $asignacion->reporteReunion?->fecha }} — {{ $asignacion->reporteReunion?->hora }}
                </p>
              </div>
              <div class="col-12 col-md-6 mb-3">
                <small>Bloque / Área</small>
                <p class="fw-semibold text-black mb-0">{{ $asignacion->oficio?->bloque?->nombre ?? 'General' }}</p>
              </div>
              <div class="col-12 col-md-6 mb-3">
                <small>Servicio / Oficio</small>
                <p class="fw-semibold text-black mb-0">{{ $asignacion->oficio?->nombre ?? 'Servicio' }}</p>
              </div>

              @if ($asignacion->respondido_at)
                <hr>
                <div class="col-12 col-md-6 mb-3 mb-md-0">
                  <small>Última gestión registrada</small>
                  <p class="fw-semibold text-black mb-0">{{ $asignacion->respondido_at->format('Y-m-d H:i') }}</p>
                </div>
                <div class="col-12 col-md-6 mb-0">
                  <small>Motivo registrado</small>
                  <p class="fw-semibold text-black mb-0">{{ $asignacion->motivo_rechazo ?: 'Sin observaciones' }}</p>
                </div>
              @endif
            </div>

            @if (in_array($modo, ['formulario_rechazo', 'confirmar_cambio_a_rechazado'], true))
              <hr>
              <form id="formRechazarServicio" method="POST" action="{{ route('reporteReunion.servidor.rechazar', $asignacion->token_respuesta) }}">
                @csrf
                <div class="mb-0">
                  <label for="motivo_rechazo" class="form-label fw-semibold text-black">Motivo del rechazo (opcional)</label>
                  <textarea name="motivo_rechazo" id="motivo_rechazo" rows="3" class="form-control bg-white" maxlength="500" placeholder="Cuéntale brevemente al coordinador por qué no puedes asistir..."></textarea>
                </div>
              </form>
            @endif
          </div>
        </div>

        <div class="mx-auto my-auto text-center">
          <div class="d-grid gap-2 d-sm-flex justify-content-center pt-3">
            @if ($modo === 'confirmar_cambio_a_confirmado')
              <form method="POST" action="{{ route('reporteReunion.servidor.confirmarCambio', $asignacion->token_respuesta) }}">
                @csrf
                <button type="submit" class="btn btn-success rounded-pill px-10 py-3">
                  <span class="align-middle">Sí, cambiar a Confirmado</span>
                </button>
              </form>
              <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary rounded-pill px-10 py-3">
                <span class="align-middle">Mantener rechazo y salir</span>
              </a>
            @elseif (in_array($modo, ['formulario_rechazo', 'confirmar_cambio_a_rechazado'], true))
              <button type="submit" form="formRechazarServicio" class="btn btn-danger rounded-pill px-10 py-3">
                <span class="align-middle">{{ $modo === 'confirmar_cambio_a_rechazado' ? 'Sí, cambiar a Rechazado' : 'Confirmar rechazo' }}</span>
              </button>
              <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary rounded-pill px-10 py-3">
                <span class="align-middle">Cancelar y salir</span>
              </a>
            @elseif ($modo === 'ya_confirmado')
              <a href="{{ route('dashboard') }}" class="btn btn-primary rounded-pill px-10 py-3">
                <span class="align-middle">Salir</span>
              </a>
              <a href="{{ route('reporteReunion.servidor.rechazarForm', $asignacion->token_respuesta) }}" class="btn btn-outline-danger rounded-pill px-10 py-3">
                <span class="align-middle">Ya no puedo asistir</span>
              </a>
            @elseif ($modo === 'ya_rechazado')
              <a href="{{ route('dashboard') }}" class="btn btn-primary rounded-pill px-10 py-3">
                <span class="align-middle">Salir</span>
              </a>
              <form method="POST" action="{{ route('reporteReunion.servidor.confirmarCambio', $asignacion->token_respuesta) }}">
                @csrf
                <button type="submit" class="btn btn-outline-success rounded-pill px-10 py-3">
                  <span class="align-middle">Cambiar a Confirmado</span>
                </button>
              </form>
            @else
              <a href="{{ route('dashboard') }}" class="btn btn-primary rounded-pill px-10 py-3">
                <span class="align-middle">Salir</span>
              </a>
            @endif
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
@endsection
