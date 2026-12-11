<?php

namespace App\Jobs;

use App\Mail\CompraConfirmacionMail;
use App\Models\Compra;
use App\Services\AbonosActividadService;
use App\Services\EstadoFinancieroService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class EnviarConfirmacionAbono implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $compraId) {}

    public function handle(AbonosActividadService $abonos, EstadoFinancieroService $finanzas): void
    {
        $compra = Compra::query()->where('gestion_abonos', true)->where('estado', Compra::PAGADA)
            ->with(['actividad', 'inscripciones'])->find($this->compraId);
        $inscripcion = $compra?->inscripciones->first();
        if (! $inscripcion || ! $abonos->habilitaAsistencia($inscripcion) || ! filter_var($compra->email_comprador, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $pago = $finanzas->pagosAprobados($compra)->latest('id')->first();
        if ($pago) {
            Mail::to($compra->email_comprador)->send(new CompraConfirmacionMail($compra, $pago, $inscripcion, $compra->actividad));
        }
    }
}
