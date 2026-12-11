<?php

namespace App\Http\Controllers;

use App\Http\Requests\BepayWebhookRequest;
use App\Models\IntentoPagoBepay;
use App\Services\BepayActividadService;
use App\Services\BepayClient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class BepayController extends Controller
{
    public function webhook(BepayWebhookRequest $request, BepayClient $cliente, BepayActividadService $bepay): JsonResponse
    {
        $datos = array_filter($request->validated(), fn (mixed $valor): bool => $valor !== null);
        $ide = $cliente->identificador($datos);
        if ($ide === null) {
            return response()->json(['mensaje' => 'El IDE de BePay no es válido.'], 422);
        }

        $referencia = Str::isUuid($datos['transaction_extra2'] ?? '') ? $datos['transaction_extra2'] : null;
        $intento = IntentoPagoBepay::query()->where('cuenta_id', $datos['account_id'])
            ->where(function ($intentos) use ($ide, $referencia): void {
                $intentos->where('ide', $ide)->when($referencia !== null,
                    fn ($intentos) => $intentos->orWhere(fn ($sinIde) => $sinIde->whereNull('ide')->where('referencia', $referencia)));
            })->first();
        if ($intento) {
            $bepay->sincronizar($intento);
        }

        return response()->json(['recibido' => true]);
    }

    public function retorno(string $referencia, BepayActividadService $bepay): View|RedirectResponse
    {
        $intento = IntentoPagoBepay::query()->with('pago.compra')->where('referencia', $referencia)->firstOrFail();
        $compra = $intento->pago?->compra;
        abort_unless($compra && $bepay->permiteAcceso($compra), 403);

        $intento = $bepay->sincronizar($intento);
        $pago = $intento->pago->load('estadoPago');
        if ($compra->gestion_abonos) {
            return redirect()->route('carrito.abonoCarrito', [
                'actividad' => $compra->actividad_id, 'compra' => $compra, 'primeraVez' => 0,
            ]);
        }
        if ($pago->estadoPago?->estado_final_inscripcion) {
            return redirect()->route('carrito.compraFinalizada', ['pago' => $pago]);
        }

        return view('contenido.paginas.carrito.bepay-estado', compact('intento', 'pago', 'compra'));
    }
}
