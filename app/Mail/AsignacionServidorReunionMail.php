<?php

namespace App\Mail;

use App\Models\Iglesia;
use App\Models\ReporteReunionServidor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use stdClass;

class AsignacionServidorReunionMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public ?Iglesia $iglesia = null;

    public function __construct(
        public ReporteReunionServidor $asignacion,
        public bool $permiteConfirmacion = false,
    ) {
        $this->iglesia = Iglesia::first();
    }

    public function envelope(): Envelope
    {
        $nombreReunion = $this->asignacion->reporteReunion?->reunion?->nombre ?? 'Reunión';

        return new Envelope(
            subject: "Asignación de servicio: {$nombreReunion}",
        );
    }

    public function content(): Content
    {
        $asignacion = $this->asignacion->loadMissing(['user', 'oficio.bloque', 'reporteReunion.reunion']);
        $nombreReunion = e($asignacion->reporteReunion?->reunion?->nombre ?? 'Reunión');
        $fecha = e((string) ($asignacion->reporteReunion?->fecha ?? ''));
        $hora = e((string) ($asignacion->reporteReunion?->hora ?? ''));
        $bloque = e($asignacion->oficio?->bloque?->nombre ?? 'General');
        $oficio = e($asignacion->oficio?->nombre ?? 'Servicio');
        $horarioEfectivo = $asignacion->rangoHorarioEfectivo();
        $indicacionesBloque = trim((string) ($asignacion->oficio?->bloque?->indicaciones ?? ''));
        $indicacionesServidor = trim((string) ($asignacion->indicaciones ?? ''));

        $urlConfirmar = route('reporteReunion.servidor.confirmar', $asignacion->token_respuesta);
        $urlRechazar = route('reporteReunion.servidor.rechazarForm', $asignacion->token_respuesta);
        $urlDashboard = route('dashboard');
        $urlCroquis = route('reporteReunion.croquisPdf', $asignacion->reporte_reunion_id);

        $otrosServicios = ReporteReunionServidor::with('oficio.bloque')
            ->where('reporte_reunion_id', $asignacion->reporte_reunion_id)
            ->where('user_id', $asignacion->user_id)
            ->where('id', '!=', $asignacion->id)
            ->where('estado', '!=', ReporteReunionServidor::ESTADO_RECHAZADO)
            ->get();

        $otrosServiciosHtml = '';
        if ($otrosServicios->isNotEmpty()) {
            $itemsHtml = '';
            foreach ($otrosServicios as $otro) {
                $otroBloque = e($otro->oficio?->bloque?->nombre ?? 'General');
                $otroOficio = e($otro->oficio?->nombre ?? 'Servicio');
                $estadoTexto = $this->permiteConfirmacion ? ' ('.e($otro->etiquetaEstado()).')' : '';
                $itemsHtml .= "<li style=\"margin-bottom:4px;\"><strong>{$otroOficio}</strong> — {$otroBloque}{$estadoTexto}</li>";
            }

            $otrosServiciosHtml = "
              <div style=\"margin-top:20px;padding:14px 16px;background-color:#F0F9FF;border-left:4px solid #0099d9;border-radius:4px;\">
                <p style=\"font-family:Arial,sans-serif;font-size:13px;font-weight:700;color:#040407;margin:0 0 8px 0;\">
                  Recuerda que también tienes asignados estos servicios en esta misma reunión:
                </p>
                <ul style=\"font-family:Arial,sans-serif;font-size:13px;color:#374151;margin:0;padding-left:18px;\">
                  {$itemsHtml}
                </ul>
              </div>
            ";
        }

        $intro = $this->permiteConfirmacion
            ? 'Has sido seleccionado(a) para prestar un nuevo servicio en la siguiente reunión. Por favor confirma si podrás asistir:'
            : 'Te informamos que has sido programado(a) para prestar un nuevo servicio en la siguiente reunión:';

        $horarioServicioHtml = $horarioEfectivo
            ? '<tr>
              <td style="font-family:Arial,sans-serif;font-size:14px;color:#374151;font-weight:700;">Tu horario:</td>
              <td style="font-family:Arial,sans-serif;font-size:14px;color:#040407;font-weight:700;">'.e($horarioEfectivo).'</td>
            </tr>'
            : '';

        $indicacionesHtml = '';
        if ($indicacionesBloque !== '' || $indicacionesServidor !== '') {
            $bloquesNotas = '';
            if ($indicacionesBloque !== '') {
                $bloquesNotas .= "<p style=\"font-family:Arial,sans-serif;font-size:13px;color:#374151;margin:0 0 6px 0;\"><strong>Indicaciones del bloque ({$bloque}):</strong> ".nl2br(e($indicacionesBloque)).'</p>';
            }
            if ($indicacionesServidor !== '') {
                $bloquesNotas .= '<p style="font-family:Arial,sans-serif;font-size:13px;color:#374151;margin:0;"><strong>Indicaciones para ti:</strong> '.nl2br(e($indicacionesServidor)).'</p>';
            }

            $indicacionesHtml = "
              <div style=\"margin-top:16px;padding:14px 16px;background-color:#FFFBEB;border-left:4px solid #F59E0B;border-radius:4px;\">
                {$bloquesNotas}
              </div>
            ";
        }

        $mensajeHtml = "
          <p>{$intro}</p>
          <table role=\"presentation\" width=\"100%\" cellpadding=\"10\" cellspacing=\"0\" border=\"0\" style=\"background-color:#F8F8F6;border:1px dashed #D1D5DB;border-radius:8px;margin-top:16px;\">
            <tr>
              <td style=\"font-family:Arial,sans-serif;font-size:14px;color:#374151;font-weight:700;width:140px;\">Reunión:</td>
              <td style=\"font-family:Arial,sans-serif;font-size:14px;color:#040407;\">{$nombreReunion}</td>
            </tr>
            <tr>
              <td style=\"font-family:Arial,sans-serif;font-size:14px;color:#374151;font-weight:700;\">Fecha y hora:</td>
              <td style=\"font-family:Arial,sans-serif;font-size:14px;color:#040407;\">{$fecha} — {$hora}</td>
            </tr>
            <tr>
              <td style=\"font-family:Arial,sans-serif;font-size:14px;color:#374151;font-weight:700;\">Bloque / Área:</td>
              <td style=\"font-family:Arial,sans-serif;font-size:14px;color:#040407;\">{$bloque}</td>
            </tr>
            <tr>
              <td style=\"font-family:Arial,sans-serif;font-size:14px;color:#374151;font-weight:700;\">Servicio / Oficio:</td>
              <td style=\"font-family:Arial,sans-serif;font-size:14px;color:#040407;font-weight:700;\">{$oficio}</td>
            </tr>
            {$horarioServicioHtml}
          </table>
          {$indicacionesHtml}
          {$otrosServiciosHtml}
          <p style=\"margin-top:16px;font-family:Arial,sans-serif;font-size:13px;\">
            <a href=\"{$urlCroquis}\" style=\"color:#0099d9;text-decoration:underline;font-weight:700;\">Descargar croquis de la reunión (PDF)</a>
          </p>
        ";

        $mailData = new stdClass;
        $mailData->subject = "Asignación de servicio: {$nombreReunion}";
        $mailData->preheader = "Servicio asignado: {$oficio} en {$nombreReunion} ({$fecha})";
        $mailData->eyebrow = 'PROGRAMACIÓN DE SERVICIO · REUNIÓN';
        $mailData->nombre = $asignacion->user?->primer_nombre ?? 'Servidor';
        $mailData->mensaje = $mensajeHtml;

        if ($this->permiteConfirmacion) {
            $mailData->htmlAdicional = "
              <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\">
                <tr>
                  <td align=\"center\">
                    <a href=\"{$urlConfirmar}\" style=\"display:inline-block;background-color:#28a745;color:#FFFFFF;font-family:Arial,sans-serif;font-size:14px;font-weight:700;padding:13px 28px;border-radius:8px;text-decoration:none;margin:4px 6px;\">
                      Confirmar
                    </a>
                    <a href=\"{$urlRechazar}\" style=\"display:inline-block;background-color:#dc3545;color:#FFFFFF;font-family:Arial,sans-serif;font-size:14px;font-weight:700;padding:13px 28px;border-radius:8px;text-decoration:none;margin:4px 6px;\">
                      Rechazar solicitud
                    </a>
                  </td>
                </tr>
                <tr>
                  <td align=\"center\" style=\"padding-top:16px;\">
                    <span style=\"font-family:Arial,sans-serif;font-size:12px;color:#6B7280;\">
                      También puedes gestionar tus servicios desde tu <a href=\"{$urlDashboard}\" style=\"color:#0099d9;text-decoration:underline;\">Dashboard</a>.
                    </span>
                  </td>
                </tr>
              </table>
            ";
        } else {
            $mailData->actionUrl = $urlDashboard;
            $mailData->actionText = 'Ver en mi Dashboard →';
        }

        return new Content(
            view: 'emails.default-mail',
            with: [
                'mailData' => $mailData,
                'iglesia' => $this->iglesia,
            ],
        );
    }
}
