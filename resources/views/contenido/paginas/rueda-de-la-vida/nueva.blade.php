@php
  $customizerHidden = 'customizer-hide';
@endphp

@extends('layouts/blankLayout')

@section('title', $configuracionRv->nombre_general)

@section('page-style')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.scss', 'resources/assets/vendor/libs/apex-charts/apex-charts.scss'])
@endsection

@section('page-script')
  @vite('resources/assets/js/rueda-de-la-vida/nueva.js')
@endsection

@section('content')
  <nav class="navbar navbar-expand-lg navbar-light bg-menu-theme p-3 row mx-0">
    <div class="col-3">
      <button type="button" class="btn rounded-pill text-white d-none" data-volver-evaluacion>
        <i class="ti ti-arrow-left" aria-hidden="true"></i> Volver
      </button>
    </div>
    <h5 class="col-6 mb-0 text-center text-white">{{ $configuracionRv->nombre_general }}</h5>
    <div class="col-3 text-end">
      <a href="{{ route('dashboard') }}" class="btn rounded-pill text-white">Salir</a>
    </div>
  </nav>

  <main class="container pt-5 pb-5">
    <div class="col-lg-10 mx-auto">
      @if ($errors->any())
        <div class="alert alert-danger" role="alert">
          <p class="fw-semibold mb-2">Revisa los datos de tu evaluación:</p>
          <ul class="mb-0 ps-4">
            @foreach (array_unique($errors->all()) as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      @if ($seccionesContadorPromedios->isEmpty())
        <p class="alert alert-info">La Rueda de la Vida todavía no tiene preguntas disponibles.</p>
      @else
        <form method="POST" action="{{ route('ruedaDeLaVida.crear') }}" data-evaluacion-rueda
          data-max-metas="{{ $configuracionRv->max_metas }}"
          data-max-habitos="{{ $configuracionRv->max_habitos_por_meta }}"
          data-promedio-minimo="{{ $configuracionRv->promedio_general ?? 6 }}">
          @csrf
          @method('PATCH')
          <input type="hidden" name="firma_catalogo" value="{{ $firmaCatalogo }}">
          @php
            $metasAnteriores = old('metas', []);
          @endphp
          <script type="application/json" data-metas-anteriores>@json($metasAnteriores)</script>

          @foreach ($secciones as $seccion)
            @php
              $tipo = $seccion->tipoSeccion?->nombre;
              $progreso = (int) round($loop->iteration * 100 / $cantidadTotalSecciones);
            @endphp
            <section @class(['d-none' => ! $loop->first]) data-paso-rueda>
              <div class="d-flex align-items-center gap-2 mb-2">
                <span class="badge rounded-circle bg-label-primary p-3">
                  <i class="{{ $seccion->icono }} ti-md" aria-hidden="true"></i>
                </span>
                <div>
                  <small class="text-muted">Paso {{ $loop->iteration }} de {{ $cantidadTotalSecciones }}</small>
                  <h6 class="mb-0">{{ $tipo === 'encuesta' ? $seccion->titulo_steper : $seccion->nombre_seccion }}</h6>
                </div>
              </div>
              <div class="progress" role="progressbar" aria-label="Progreso de la evaluación"
                aria-valuenow="{{ $progreso }}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: {{ $progreso }}%"></div>
              </div>

              @switch($tipo)
                @case('contador')
                  @include('contenido.paginas.rueda-de-la-vida.parciales.paso-area')
                  @break
                @case('promedios')
                  @include('contenido.paginas.rueda-de-la-vida.parciales.paso-promedios')
                  @break
                @case('encuesta')
                  @include('contenido.paginas.rueda-de-la-vida.parciales.paso-metas')
                  @break
              @endswitch
            </section>
          @endforeach

          <div class="d-flex justify-content-end flex-wrap gap-2 border-top mt-4 py-3">
            <button type="button" class="btn btn-outline-secondary rounded-pill d-none" data-volver-evaluacion>Volver</button>
            <button type="button" @class(['btn btn-primary rounded-pill', 'd-none' => $cantidadTotalSecciones === 1]) data-avanzar>Continuar</button>
            <button type="submit" @class(['btn btn-primary rounded-pill', 'd-none' => $cantidadTotalSecciones > 1])>Guardar</button>
          </div>
        </form>
      @endif
    </div>
  </main>
@endsection
