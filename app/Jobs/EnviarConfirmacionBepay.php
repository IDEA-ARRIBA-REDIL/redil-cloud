<?php

namespace App\Jobs;

use App\Mail\CompraConfirmacionMail;
use App\Models\Compra;
use App\Models\IntentoPagoBepay;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class EnviarConfirmacionBepay implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $intentoId) {}

    public function handle(): void
    {
        Cache::lock('bepay:confirmacion:'.tenant('id').':'.$this->intentoId, 120)->get(function (): void {
            $intento = IntentoPagoBepay::query()->with(['pago.estadoPago', 'pago.compra.actividad', 'pago.compra.inscripciones.user'])
                ->whereNull('correo_confirmado_at')->find($this->intentoId);
            $pago = $intento?->pago;
            $compra = $pago?->compra;
            if (! $compra || $compra->gestion_abonos || (int) $compra->estado !== Compra::PAGADA || ! $pago->estadoPago?->estado_final_inscripcion) {
                return;
            }

            $inscripcion = $compra->inscripciones->first();
            $destinatario = $inscripcion?->user?->email ?? $compra->email_comprador;
            if (filter_var($destinatario, FILTER_VALIDATE_EMAIL)) {
                Mail::to($destinatario)->send(new CompraConfirmacionMail($compra, $pago, $inscripcion, $compra->actividad));
                $intento->update(['correo_confirmado_at' => now()]);
            }
        });
    }
}
