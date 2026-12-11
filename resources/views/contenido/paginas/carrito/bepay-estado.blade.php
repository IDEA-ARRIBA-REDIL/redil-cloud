@extends('layouts/blankLayout')

@section('title', 'Pago en BePay')

@section('content')
    <main class="container py-5">
        <div class="card mx-auto" style="max-width: 34rem">
            <div class="card-body">
                <h1 class="h4">Pago en BePay</h1>
                @if ($intento->revision)
                    <p role="status">El pago requiere verificación. Consulta de nuevo antes de iniciar otro cobro.</p>
                @elseif ($pago->estadoPago?->estado_pendiente)
                    <p role="status">El pago sigue en verificación.</p>
                    @if ($pago->payment_url)
                        <a class="btn btn-primary" href="{{ $pago->payment_url }}">Continuar en BePay</a>
                    @endif
                @else
                    <p role="status">BePay rechazó o cerró el pago. Puedes volver a la actividad para iniciar una compra.</p>
                @endif
                @if ($pago->estadoPago?->estado_pendiente || $intento->revision)
                    <a class="btn btn-outline-primary" href="{{ route('bepay.retorno', ['referencia' => $intento->referencia]) }}">Consultar estado</a>
                @endif
                <a class="btn btn-link" href="{{ route('actividades.perfil', $compra->actividad_id) }}">Volver a la actividad</a>
            </div>
        </div>
    </main>
@endsection
