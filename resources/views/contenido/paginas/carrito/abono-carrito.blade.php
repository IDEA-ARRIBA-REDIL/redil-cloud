@extends('layouts/blankLayout')

@section('title', 'Abonos · ' . $actividad->nombre)

@section('content')
    <nav class="navbar navbar-expand-lg navbar-light bg-menu-theme p-3 row mx-0" aria-label="Carrito de abonos">
        <div class="col-3">
            <a href="{{ route('actividades.perfil', $actividad) }}" class="btn rounded-pill waves-effect waves-light text-white" aria-label="Volver a la actividad">
                <i class="ti ti-arrow-left" aria-hidden="true"></i>
                <span class="d-none d-md-inline ms-1">Volver</span>
            </a>
        </div>
        <div class="col-6 text-center">
            <span class="h5 text-white mb-0">Carrito de abonos</span>
        </div>
    </nav>

    <main class="col-12 col-md-10 offset-md-1 col-lg-8 offset-lg-2 px-2 px-sm-3 py-4">
        <h1 class="h3 fw-semibold mb-4">{{ $actividad->nombre }}</h1>
        @if (!$compra && auth()->guest() && $actividad->muestraConsultaComprasAbonos())
            <div class="card shadow mb-3">
                <div class="card-body">
                    @include('contenido.paginas.actividades.abonos-consultar-compra', ['desdeCarrito' => true])
                </div>
            </div>
            <details id="inscripcion-abonos" name="acciones-abonos" class="card shadow">
                <summary class="card-body fw-semibold text-primary">Iniciar inscripción por abonos</summary>
                @livewire('carrito.abono-carrito', ['actividad' => $actividad, 'compraActual' => $compra])
            </details>
        @else
            @livewire('carrito.abono-carrito', ['actividad' => $actividad, 'compraActual' => $compra])
        @endif
    </main>
@endsection
