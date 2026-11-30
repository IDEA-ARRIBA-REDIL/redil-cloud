@php
  $customizerHidden = 'customizer-hide';
@endphp

@extends('layouts/blankLayout')

@section('title', 'Resumen de '.$catalogo['nombre'])

@section('page-style')
  @vite('resources/assets/vendor/libs/apex-charts/apex-charts.scss')
  @include('contenido.paginas.rueda-de-la-vida.parciales.resumen-estilos')
@endsection

@section('vendor-script')
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
@endsection

@section('page-script')
  @vite('resources/assets/js/rueda-de-la-vida/resumen.js')
@endsection

@section('content')
  <nav class="navbar navbar-expand-lg navbar-light bg-menu-theme p-3 row mx-0 navbar-resumen">
    <div class="col-3">
      <a href="{{ route('ruedaDeLaVida.historial') }}" class="btn rounded-pill text-white">
        <i class="ti ti-arrow-left" aria-hidden="true"></i> Historial
      </a>
    </div>
    <h5 class="col-6 mb-0 text-center text-white">{{ $catalogo['nombre'] }}</h5>
    <div class="col-3 text-end">
      <a href="{{ route('dashboard') }}" class="btn rounded-pill text-white">Salir</a>
    </div>
  </nav>

  <main class="container contenido-resumen pt-4 pb-5">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
      <div>
        <h3 class="mb-1">{{ $catalogo['nombre'] }}</h3>
        <time datetime="{{ $rueda->fecha }}" class="text-muted">{{ $rueda->fecha }}</time>
      </div>
      <button type="button" class="btn btn-outline-primary rounded-pill btn-descargar-pdf">
        <i class="ti ti-download me-1" aria-hidden="true"></i> Descargar resumen
      </button>
    </div>
    @if ($catalogo['origen'] === 'reconstruido')
      <p class="text-muted small">Evaluación anterior. Las preguntas y reglas se muestran según la información que se pudo recuperar.</p>
    @endif

    @include('contenido.paginas.rueda-de-la-vida.parciales.resumen-areas')
    <hr class="my-4">
    @include('contenido.paginas.rueda-de-la-vida.parciales.resumen-metas')
  </main>

  @include('contenido.paginas.rueda-de-la-vida.parciales.modal-avance-habito')
  @include('contenido.paginas.rueda-de-la-vida.parciales.modal-avances-meta')
@endsection
