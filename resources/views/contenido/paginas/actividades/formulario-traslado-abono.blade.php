@extends('layouts/blankLayout')

@section('title', 'Actualizar formulario')

@section('content')
    <main class="container py-4">
        <div class="card col-lg-8 mx-auto">
            <div class="card-body">
                @isset($volver)
                    <a href="{{ $volver }}" class="btn btn-outline-secondary mb-3">Volver a la compra</a>
                @endisset
                <h1 class="h4">{{ $actividad->nombre }}</h1>
                <p>Formulario de {{ $inscripcion->nombreParticipante() }}</p>
                @if (session('abono_aviso'))<div class="alert alert-success" role="status">{{ session('abono_aviso') }}</div>@endif
                @error('formulario')<div class="alert alert-warning" role="alert">{{ $message }}</div>@enderror
                <form method="POST" action="{{ $accion }}" enctype="multipart/form-data">
                    @csrf
                    @isset($volver)
                        <input type="hidden" name="inscripcion_id" value="{{ is_numeric(old('inscripcion_id')) ? old('inscripcion_id') : $inscripcion->id }}">
                        <input type="hidden" name="version" value="{{ is_numeric(old('version')) ? old('version') : $inscripcion->abono_version_traslado }}">
                        <div class="row g-4 mb-4">
                            @include('contenido.paginas.actividades.abonos-campos-formulario', ['claseCampo' => 'col-12 col-lg-6'])
                        </div>
                    @else
                        @include('contenido.paginas.actividades.abonos-campos-formulario')
                    @endisset
                    <button class="btn btn-primary" type="submit">Guardar respuestas</button>
                </form>
            </div>
        </div>
    </main>
@endsection
