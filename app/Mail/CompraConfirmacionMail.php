<?php

namespace App\Mail;

use App\Models\Actividad;
use App\Models\Compra;
use App\Models\Inscripcion;
use App\Models\Matricula;
use App\Models\Pago;
use App\Services\ComprobanteActividadService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels; // Importar Matricula

class CompraConfirmacionMail extends Mailable
{
    use Queueable, SerializesModels;

    // Propiedades para todos los datos que necesitamos
    public Compra $compra;

    public ?Pago $pago;

    public ?Inscripcion $inscripcion;

    public ?Actividad $actividad;

    public ?Matricula $matricula; // Nueva propiedad opcional

    /**
     * El constructor ahora acepta todos los objetos necesarios.
     */
    public function __construct(
        Compra $compra,
        ?Pago $pago = null,
        ?Inscripcion $inscripcion = null,
        ?Actividad $actividad = null,
        ?Matricula $matricula = null
    ) {
        $this->compra = $compra;
        $this->pago = $pago;
        $this->inscripcion = $inscripcion;
        $this->actividad = $actividad;
        $this->matricula = $matricula;
    }

    public function envelope(): Envelope
    {
        $nombreActividad = $this->actividad?->nombre ?? 'Actividad';

        return new Envelope(
            subject: 'Confirmación de compra: '.$nombreActividad,
        );
    }

    /**
     * El cuerpo del correo usará una vista de mensaje simple.
     */
    public function content(): Content
    {
        // Pasamos datos relevantes a la vista de forma explícita
        return new Content(
            view: 'emails.mensaje-confirmacion-compra',
            with: [
                'compra' => $this->compra,
                'actividad' => $this->actividad,
                'iglesia' => \App\Models\Iglesia::find(1),
                'configuracion' => \App\Models\Configuracion::find(1),
            ],
        );
    }

    /**
     * El método attachments generará y adjuntará el PDF del ticket de compra.
     */
    public function attachments(): array
    {
        if ($this->actividad?->enviar_comprobante_completo && $this->inscripcion) {
            $comprobante = app(ComprobanteActividadService::class);
            if ($comprobante->puedeEmitir($this->inscripcion, $this->pago)) {
                return [$comprobante->adjunto($this->inscripcion, $this->pago)];
            }
        }

        // Generamos el PDF usando una nueva vista específica para el ticket de compra.
        $pdf = Pdf::loadView('contenido.paginas.actividades.compra-ticket', [
            'compra' => $this->compra,
            'pago' => $this->pago,
            'inscripcion' => $this->inscripcion,
            'actividad' => $this->actividad,
            'matricula' => $this->matricula, // Pasamos la matrícula a la vista
        ]);

        return [
            Attachment::fromData(fn () => $pdf->output(), 'Ticket-Compra-'.$this->compra->id.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
