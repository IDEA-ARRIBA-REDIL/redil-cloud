<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\Pago;
use Illuminate\Support\Facades\URL;

class AccesoCompraAbonos
{
    public function permite(Compra $compra): bool
    {
        if (! $compra->gestion_abonos) {
            return false;
        }
        if ($compra->user_id !== null) {
            return auth()->id() === (int) $compra->user_id;
        }

        return (int) session($this->clave($compra), 0) >= now()->timestamp;
    }

    public function enlace(Compra $compra): string
    {
        return URL::temporarySignedRoute('abonos.recuperarCompra', now()->addMinutes(30), [
            'compra' => $compra, 'contacto' => $this->huella($compra),
        ]);
    }

    public function conceder(Compra $compra, ?string $contacto = null): void
    {
        abort_unless($compra->gestion_abonos && $compra->user_id === null
            && ($contacto === null || hash_equals($this->huella($compra), $contacto)), 404);
        session()->put($this->clave($compra), now()->addHours(2)->timestamp);
    }

    public function borrador(Compra $compra): ?Pago
    {
        $pagoId = session($this->claveBorrador($compra));

        return $pagoId ? $compra->pagos()->intentosDeAbonoVigentes()
            ->whereNull('tipo_pago_id')->whereNull('payment_url')->find($pagoId) : null;
    }

    public function guardarBorrador(Compra $compra, Pago $pago): void
    {
        session()->put($this->claveBorrador($compra), $pago->id);
    }

    public function retirarBorrador(Compra $compra, Pago $pago): void
    {
        $clave = $this->claveBorrador($compra);
        if (session($clave) === $pago->id) {
            session()->forget($clave);
        }
    }

    private function claveBorrador(Compra $compra): string
    {
        return 'borradores_abonos.'.(tenant('id') ?? request()->getHost()).'.'.$compra->id;
    }

    private function clave(Compra $compra): string
    {
        return 'compras_abonos.'.$this->huella($compra);
    }

    private function huella(Compra $compra): string
    {
        return hash_hmac('sha256', implode('|', [tenant('id') ?? request()->getHost(), $compra->id, $compra->email_comprador]), (string) config('app.key'));
    }
}
