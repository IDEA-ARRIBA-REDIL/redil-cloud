<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Croquis de reunión - {{ $reporteReunion->reunion?->nombre }}</title>
  <style>
    * { box-sizing: border-box; }
    body {
      font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
      font-size: 11px;
      color: #1f2937;
      margin: 0;
      padding: 18px 22px;
    }
    .header {
      border-bottom: 2px solid #2f5d50;
      padding-bottom: 10px;
      margin-bottom: 14px;
    }
    .header-title {
      font-size: 18px;
      font-weight: bold;
      color: #2f5d50;
      margin: 0 0 4px 0;
    }
    .header-sub {
      font-size: 11px;
      color: #4b5563;
      margin: 0;
    }
    .meta-bar {
      background-color: #f3f4f6;
      border-radius: 6px;
      padding: 8px 12px;
      margin-bottom: 16px;
      font-size: 10.5px;
    }
    .section-title {
      background-color: #2f5d50;
      color: #ffffff;
      font-size: 11.5px;
      font-weight: bold;
      padding: 6px 10px;
      border-radius: 4px;
      margin: 14px 0 8px 0;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }
    .bloque-card {
      border: 1px solid #d1d5db;
      border-radius: 6px;
      margin-bottom: 10px;
      page-break-inside: avoid;
    }
    .bloque-head {
      background-color: #f9fafb;
      border-bottom: 1px solid #e5e7eb;
      padding: 7px 10px;
    }
    .bloque-nombre {
      font-size: 12px;
      font-weight: bold;
      color: #111827;
    }
    .bloque-hora {
      float: right;
      font-size: 10.5px;
      font-weight: bold;
      color: #2f5d50;
    }
    .bloque-indicaciones {
      background-color: #fffbeb;
      border-left: 3px solid #f59e0b;
      padding: 5px 8px;
      margin: 6px 10px;
      font-size: 10px;
      color: #374151;
    }
    table.oficios {
      width: 100%;
      border-collapse: collapse;
    }
    table.oficios td {
      padding: 6px 10px;
      border-top: 1px dashed #e5e7eb;
      vertical-align: top;
    }
    table.oficios tr:first-child td {
      border-top: none;
    }
    .oficio-col {
      width: 34%;
      font-weight: bold;
      color: #111827;
    }
    .oficio-hora {
      display: block;
      font-weight: normal;
      font-size: 9.5px;
      color: #6b7280;
      margin-top: 2px;
    }
    .servidor-item {
      margin-bottom: 4px;
    }
    .servidor-item:last-child {
      margin-bottom: 0;
    }
    .badge {
      display: inline-block;
      padding: 1px 6px;
      border-radius: 10px;
      font-size: 9px;
      font-weight: bold;
      margin-left: 4px;
    }
    .badge-confirmado { background-color: #dcfce7; color: #166534; }
    .badge-pendiente { background-color: #fef3c7; color: #92400e; }
    .badge-rechazado { background-color: #fee2e2; color: #991b1b; }
    .nota-personal {
      display: block;
      font-size: 9.5px;
      color: #1d4ed8;
      margin-top: 1px;
    }
    .solo-programa {
      padding: 6px 10px;
      font-size: 10px;
      color: #6b7280;
      font-style: italic;
    }
    .footer {
      margin-top: 18px;
      border-top: 1px solid #e5e7eb;
      padding-top: 6px;
      font-size: 9px;
      color: #6b7280;
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="header">
    <p class="header-title">{{ $reporteReunion->reunion?->nombre ?? 'Reunión' }}</p>
    <p class="header-sub">{{ $iglesia?->nombre ?? config('app.name') }} · Croquis y programación de reunión</p>
  </div>

  <div class="meta-bar">
    <strong>Fecha:</strong> {{ $reporteReunion->fecha }}
    &nbsp;&nbsp;|&nbsp;&nbsp;
    <strong>Hora inicio:</strong> {{ $resumenTiempos['inicio'] }}
    @if ($resumenTiempos['fin_programa'])
      &nbsp;&nbsp;|&nbsp;&nbsp;
      <strong>Fin programa:</strong> {{ $resumenTiempos['fin_programa'] }}
    @endif
    @if ($resumenTiempos['fin_total'] && $resumenTiempos['fin_total'] !== $resumenTiempos['fin_programa'])
      &nbsp;&nbsp;|&nbsp;&nbsp;
      <strong>Fin total:</strong> {{ $resumenTiempos['fin_total'] }}
    @endif
  </div>

  @foreach ($gruposMomento as $tituloMomento => $bloquesGrupo)
    @if ($bloquesGrupo->isNotEmpty())
      <div class="section-title">{{ $tituloMomento }}</div>

      @foreach ($bloquesGrupo as $bloque)
        <div class="bloque-card">
          <div class="bloque-head">
            <span class="bloque-hora">
              {{ $bloque->rangoHorarioFormateado() ?? 'Horario por definir' }}
              @if ($bloque->duracion_minutos)
                ({{ $bloque->duracion_minutos }} min)
              @endif
            </span>
            <span class="bloque-nombre">{{ $bloque->nombre }}</span>
          </div>

          @if ($bloque->indicaciones)
            <div class="bloque-indicaciones">
              <strong>Indicaciones generales:</strong> {{ $bloque->indicaciones }}
            </div>
          @endif

          @if ($bloque->oficios->isEmpty())
            <div class="solo-programa">Bloque de programa (sin oficios asignados).</div>
          @else
            <table class="oficios">
              @foreach ($bloque->oficios as $oficio)
                <tr>
                  <td class="oficio-col">
                    {{ $oficio->nombre }}
                    @if ($oficio->rangoHorarioFormateado())
                      <span class="oficio-hora">{{ $oficio->rangoHorarioFormateado() }}</span>
                    @elseif ($oficio->duracion_minutos)
                      <span class="oficio-hora">{{ $oficio->duracion_minutos }} min</span>
                    @endif
                  </td>
                  <td>
                    @forelse ($oficio->servidores as $servidor)
                      <div class="servidor-item">
                        <span>{{ $servidor->user?->nombre(3) ?? 'Usuario eliminado' }}</span>
                        @if ($servidor->rangoHorarioPropio())
                          <span style="color:#4b5563;font-size:9.5px;">({{ $servidor->rangoHorarioPropio() }})</span>
                        @endif
                        @if ($permiteConfirmacion)
                          <span class="badge badge-{{ $servidor->estado }}">{{ $servidor->etiquetaEstado() }}</span>
                        @endif
                        @if ($servidor->indicaciones && ($esCoordinador || $servidor->user_id === $usuarioActualId))
                          <span class="nota-personal">Indicación: {{ $servidor->indicaciones }}</span>
                        @endif
                      </div>
                    @empty
                      <span style="color:#9ca3af;font-style:italic;">Sin asignar</span>
                    @endforelse
                  </td>
                </tr>
              @endforeach
            </table>
          @endif
        </div>
      @endforeach
    @endif
  @endforeach

  <div class="footer">
    Generado el {{ now()->format('Y-m-d H:i') }} · {{ $iglesia?->nombre ?? config('app.name') }}
  </div>
</body>
</html>
