<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Asignación de servicio</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f4f5f7; margin: 0; padding: 24px; color: #333333;">
  <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e5e7eb;">
    <tr>
      <td style="background-color: #2f5d50; color: #ffffff; padding: 20px 24px;">
        <h2 style="margin: 0; font-size: 20px;">{{ $iglesia?->nombre ?? config('app.name') }}</h2>
        <p style="margin: 4px 0 0; font-size: 13px; opacity: 0.9;">Programación de servicio en reunión</p>
      </td>
    </tr>
    <tr>
      <td style="padding: 24px;">
        <p style="margin-top: 0;">Hola <strong>{{ $asignacion->user?->primer_nombre ?? 'Servidor' }}</strong>,</p>
        <p>
          @if ($permiteConfirmacion)
            Has sido seleccionado(a) para prestar un servicio en la siguiente reunión. Por favor confirma si podrás asistir:
          @else
            Te informamos que has sido programado(a) para prestar un servicio en la siguiente reunión:
          @endif
        </p>

        <table width="100%" cellpadding="8" cellspacing="0" style="background-color: #f9fafb; border: 1px dashed #d1d5db; border-radius: 6px; margin: 16px 0;">
          <tr>
            <td style="font-weight: bold; width: 130px;">Reunión:</td>
            <td>{{ $asignacion->reporteReunion?->reunion?->nombre ?? 'Reunión' }}</td>
          </tr>
          <tr>
            <td style="font-weight: bold;">Fecha y hora:</td>
            <td>{{ $asignacion->reporteReunion?->fecha }} — {{ $asignacion->reporteReunion?->hora }}</td>
          </tr>
          <tr>
            <td style="font-weight: bold;">Bloque / Área:</td>
            <td>{{ $asignacion->oficio?->bloque?->nombre ?? 'General' }}</td>
          </tr>
          <tr>
            <td style="font-weight: bold;">Servicio / Oficio:</td>
            <td><strong>{{ $asignacion->oficio?->nombre ?? 'Servicio' }}</strong></td>
          </tr>
        </table>

        @if ($permiteConfirmacion)
          <div style="text-align: center; margin: 24px 0;">
            <a href="{{ $urlConfirmar }}" style="display: inline-block; background-color: #28a745; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 999px; font-weight: bold; margin: 4px 6px;">
              Confirmar
            </a>
            <a href="{{ $urlRechazar }}" style="display: inline-block; background-color: #dc3545; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 999px; font-weight: bold; margin: 4px 6px;">
              Rechazar solicitud
            </a>
          </div>
          <p style="font-size: 12px; color: #6b7280; text-align: center;">
            También puedes gestionar tus servicios directamente desde tu <a href="{{ $urlDashboard }}" style="color: #2f5d50;">Dashboard</a>.
          </p>
        @else
          <div style="text-align: center; margin: 24px 0;">
            <a href="{{ $urlDashboard }}" style="display: inline-block; background-color: #2f5d50; color: #ffffff; text-decoration: none; padding: 10px 22px; border-radius: 999px; font-weight: bold;">
              Ver en mi Dashboard
            </a>
          </div>
        @endif
      </td>
    </tr>
    <tr>
      <td style="background-color: #f9fafb; padding: 14px 24px; font-size: 12px; color: #6b7280; text-align: center;">
        Enviado automáticamente por {{ $iglesia?->nombre ?? config('app.name') }}.
      </td>
    </tr>
  </table>
</body>
</html>
