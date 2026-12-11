<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    <style>
        @page { margin: 34pt 38pt; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #20314a; font-size: 9.5pt; line-height: 1.45; }
        h1, h2, h3, p { margin: 0; }
        h1 { font-size: 18pt; line-height: 1.15; }
        h2 { font-size: 11pt; }
        h3 { font-size: 10pt; }
        table { width: 100%; border-collapse: collapse; }
        th, td { vertical-align: top; }
        .cabecera { border-bottom: 2pt solid {{ $color }}; }
        .cabecera td { padding-bottom: 12pt; }
        .logo { max-width: 110pt; max-height: 38pt; margin-bottom: 4pt; }
        .derecha { text-align: right; }
        .muted { color: #4c6078; font-size: 8.5pt; }
        .seccion { margin-top: 13pt; }
        .titulo-seccion { background: #eaf0f7; border-left: 3pt solid {{ $color }}; padding: 5pt 8pt; page-break-after: avoid; }
        .panel { border: 1px solid #cfdae8; }
        .panel td { padding: 8pt; }
        .panel td + td { border-left: 1px solid #cfdae8; }
        .detalle th { background: #223958; color: #fff; text-align: left; padding: 5pt 8pt; }
        .detalle td { border-bottom: 1px solid #cfdae8; padding: 6pt 8pt; }
        .detalle .derecha { text-align: right; }
        .totales { margin-top: 8pt; }
        .totales td { width: 33%; }
        .totales strong { display: block; font-size: 12pt; }
        .saldo { background: #f0f4fa; }
        .acceso { background: #f8fafd; page-break-inside: avoid; }
        .acceso td { vertical-align: middle; }
        .qr { width: 116pt; height: 116pt; padding: 9pt; background: white; }
        .formulario { page-break-before: always; }
        .formulario h1 { border-bottom: 2pt solid {{ $color }}; padding-bottom: 8pt; }
        .formulario .muted { margin: 7pt 0 14pt; }
        .respuesta { border-top: 1px solid #cfdae8; margin-top: 9pt; padding-top: 7pt; }
        .respuesta h2 { page-break-after: avoid; margin-bottom: 2pt; }
        .respuesta p { overflow-wrap: break-word; word-wrap: break-word; }
        a { color: #244f8d; }
    </style>
</head>
<body>
    @php
        $importe = fn ($valor) => number_format((float) $valor, 2, ',', '.') . ' ' . $moneda;
    @endphp

    <table class="cabecera">
        <tr>
            <td style="width: 53%;">
                @if ($logo)
                    <img class="logo" src="{{ $logo }}" alt="Logo institucional">
                @endif
                @if ($iglesia)
                    <h2>{{ $iglesia->nombre }}</h2>
                    @if ($iglesia->direccion)<p class="muted">{{ $iglesia->direccion }}</p>@endif
                    @if ($iglesia->telefono1)<p class="muted">{{ $iglesia->telefono1 }}</p>@endif
                @endif
            </td>
            <td class="derecha">
                <h1>{{ $titulo }}</h1>
                @if ($pago)<p>Pago n.º {{ $pago->id }}</p>@endif
                @if ($compra)<p>Compra n.º {{ $compra->id }}</p>@endif
                <p class="muted">Emitido el {{ now()->format('d/m/Y H:i') }}</p>
            </td>
        </tr>
    </table>

    <div class="seccion">
        <h2 class="titulo-seccion">Datos de la inscripción</h2>
        <table class="panel">
            <tr>
                <td style="width: 50%;">
                    <strong>{{ $actividad->nombre }}</strong>
                    @if ($actividad->fecha_inicio)
                        <p class="muted">Fecha de la actividad {{ \Carbon\Carbon::parse($actividad->fecha_inicio)->format('d/m/Y') }}</p>
                    @endif
                    <p>Inscripción n.º {{ $inscripcion->id }}</p>
                </td>
                <td>
                    <p class="muted">Participante</p>
                    <strong>{{ $inscripcion->nombreParticipante() }}</strong>
                    @if ($documentoInscrito !== '')<p>{{ $documentoInscrito }}</p>@endif
                    @if ($inscripcion->categoriaActividad)<p>{{ $inscripcion->categoriaActividad->nombre }}</p>@endif
                </td>
            </tr>
        </table>
    </div>

    @if ($compra)
        <div class="seccion">
            <h2 class="titulo-seccion">Compra y pago</h2>
            <table class="panel">
                <tr>
                    <td style="width: 50%;">
                        <p class="muted">Comprador</p>
                        <strong>{{ $compra->nombreComprador() }}</strong>
                        @if ($documentoComprador !== '')<p>{{ $documentoComprador }}</p>@endif
                        @if ($correo = ($compra->email_comprador ?: $compra->user?->email))<p>{{ $correo }}</p>@endif
                        @if ($telefono = $compra->telefonoComprador())<p>{{ $telefono }}</p>@endif
                    </td>
                    <td>
                        @if ($pago)
                            <p class="muted">Pago aprobado</p>
                            <strong>{{ $importe($pago->valor) }}</strong>
                            @if ($pago->tipoPago)<p>{{ $pago->tipoPago->nombre }}</p>@endif
                            @if ($pago->fecha)<p>{{ \Carbon\Carbon::parse($pago->fecha)->format('d/m/Y') }}</p>@endif
                            @if ($pago->referencia_pago)<p>Referencia {{ $pago->referencia_pago }}</p>@endif
                        @else
                            <strong>Inscripción gratuita</strong>
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    @endif

    <div class="seccion">
        <table class="detalle">
            <thead>
                <tr><th scope="col">Concepto</th><th scope="col" class="derecha">Valor</th></tr>
            </thead>
            <tbody>
                @forelse ($compra?->carritos ?? [] as $item)
                    <tr>
                        <td>{{ $item->categoria?->nombre ?? $actividad->nombre }} × {{ $item->cantidad }}</td>
                        <td class="derecha">{{ $importe($item->precio * $item->cantidad) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td>{{ $inscripcion->categoriaActividad?->nombre ?? 'Inscripción' }}</td>
                        <td class="derecha">{{ $importe($total) }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="panel totales">
            <tr>
                <td>Total de la inscripción<strong>{{ $importe($total) }}</strong></td>
                <td>Total abonado<strong>{{ $importe($abonado) }}</strong></td>
                <td class="saldo">Saldo pendiente<strong>{{ $importe($saldo) }}</strong></td>
            </tr>
        </table>
    </div>

    @if ($qr)
        <div class="seccion acceso">
            <table class="panel">
                <tr>
                    <td>
                        <h2>Pase de ingreso</h2>
                        <p>Presenta este código al registrar tu asistencia.</p>
                    </td>
                    <td style="width: 136pt; text-align: center;">
                        <img class="qr" src="data:image/png;base64,{{ DNS2D::getBarcodePNG(json_encode($qr), 'QRCODE', 6, 6) }}" alt="QR de asistencia">
                    </td>
                </tr>
            </table>
        </div>
    @elseif ($compra?->gestion_abonos && (float) $saldo > 0)
        <p class="seccion muted">El pase de ingreso se habilita al completar el pago.</p>
    @endif

    @if ($respuestas->isNotEmpty())
        <section class="formulario">
            <h1>Respuestas del formulario</h1>
            <p class="muted">{{ $actividad->nombre }} · Inscripción n.º {{ $inscripcion->id }} · {{ $inscripcion->nombreParticipante() }}</p>
            @foreach ($respuestas as $respuesta)
                <div class="respuesta">
                    <h2>{{ $respuesta['pregunta'] }}</h2>
                    @if ($respuesta['url'])
                        <p><a href="{{ $respuesta['url'] }}">{{ $respuesta['texto'] }}</a></p>
                    @else
                        <p>{!! nl2br(e($respuesta['texto'])) !!}</p>
                    @endif
                </div>
            @endforeach
        </section>
    @endif
</body>
</html>
