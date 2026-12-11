@extends('layouts/blankLayout')

@section('title', 'Comprobante de abonos')

@section('content')
    <main class="container py-4">
        <div class="card col-lg-8 mx-auto">
            <div class="card-body">
                <h1 class="h4">Compra #{{ $compra->id }} · {{ $compra->actividad->nombre }}</h1>
                <p>{{ $inscripcion?->nombreParticipante() }}</p>
                <p>Saldo pendiente <strong>{{ Number::currency(max(0, $compra->valor - $aprobados->sum('valor')), $compra->moneda->nombre_corto) }}</strong></p>
                <ul class="list-group mb-3">
                    @foreach ($aprobados as $pago)
                        <li class="list-group-item">
                            {{ $pago->fecha }} · {{ Number::currency($pago->valor, $compra->moneda->nombre_corto) }}
                            @if(auth()->user()->cajasAsignadas()->whereKey($pago->registro_caja_id)->exists())
                                <a class="ms-2" href="{{ route('carrito.descargarComprobante', $pago) }}">Comprobante</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($qr)
                    <img src="data:image/png;base64,{{ DNS2D::getBarcodePNG($qr, 'QRCODE', 5, 5) }}" alt="Código de ingreso">
                @endif
            </div>
        </div>
    </main>
@endsection
