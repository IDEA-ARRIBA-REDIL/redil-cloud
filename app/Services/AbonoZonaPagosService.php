<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\Compra;
use App\Models\Pago;
use Illuminate\Validation\ValidationException;

class AbonoZonaPagosService
{
    public function __construct(private AbonosActividadService $abonos, private ZonaPagosService $zona) {}

    public function iniciar(Compra $compra, int $pagoId, int $tipoId): ?string
    {
        $pago = $compra->getConnection()->transaction(function () use ($compra, $pagoId, $tipoId): ?Pago {
            Actividad::query()->lockForUpdate()->findOrFail($compra->actividad_id);
            $compra = Compra::query()->lockForUpdate()->findOrFail($compra->id);
            abort_unless($compra->gestion_abonos, 404);
            $pago = $compra->pagos()->lockForUpdate()->findOrFail($pagoId);
            if ($pago->tipo_pago_id) {
                return null;
            }
            if ($pago->abono_vencido_at || ! $this->abonos->venceBorrador($pago)->isFuture()) {
                throw ValidationException::withMessages(['monto' => 'Este intento venció. Prepara un nuevo abono.']);
            }
            if (data_get($pago->gateway_response, 'abono_inicio_fallido')) {
                throw ValidationException::withMessages(['monto' => 'El intento no se inició. Podrás reintentarlo a las '.$this->abonos->venceBorrador($pago)->format('H:i').'.']);
            }
            $medioEnLinea = $this->abonos->medioEnLineaDeCompra($compra);
            if ($medioEnLinea !== null && $medioEnLinea !== $tipoId) {
                throw ValidationException::withMessages(['tipoPagoSeleccionado' => 'Selecciona el medio de pago en línea que ya usaste para esta compra.']);
            }

            $actividad = $compra->actividad;
            $inscripcion = $compra->inscripciones()->firstOrFail();
            $tipo = $actividad->tiposPago()->where('tipos_pago.activo', true)->where('tipos_pago.key_reservada', 'zona')->findOrFail($tipoId);
            $estado = $tipo->estadosPago()->where('estado_inicial_defecto', true)->where('estado_pendiente', true)->first();
            if (! $estado) {
                throw ValidationException::withMessages(['monto' => 'El medio requiere un estado inicial pendiente antes de recibir pagos.']);
            }
            $limites = $this->abonos->limites($actividad, $inscripcion->categoriaActividad, $compra->moneda_id, $compra, $pago->id);
            $this->abonos->validarMonto($limites, $pago->valor, $tipo, $compra->moneda_id);
            $this->abonos->reservarCupo($inscripcion);
            $pago->update(['tipo_pago_id' => $tipo->id, 'estado_pago_id' => $estado->id]);

            return $pago->setRelation('compra', $compra)->setRelation('tipoPago', $tipo);
        }, 3);

        if (! $pago) {
            return null;
        }

        $resultado = $this->zona->iniciarPago($pago, [
            'nombre' => $compra->nombre_completo_comprador,
            'email' => $compra->email_comprador,
            'identificacion' => $compra->identificacion_comprador,
            'telefono' => $compra->telefono_comprador,
        ], 'ABONO');

        $compra->getConnection()->transaction(function () use ($compra, $pago, $resultado): void {
            Compra::query()->lockForUpdate()->findOrFail($compra->id);
            $actual = Pago::query()->lockForUpdate()->findOrFail($pago->id);
            if (! $actual->estadoPago?->estado_pendiente) {
                return;
            }

            if ($resultado['success']) {
                $actual->update(['payment_url' => $resultado['payment_url'], 'gateway_response' => $resultado['gateway_response'] ?? null]);
            } elseif ($resultado['orden_no_creada'] ?? false) {
                $actual->update([
                    'tipo_pago_id' => null, 'estado_pago_id' => null,
                    'gateway_response' => ['abono_inicio_fallido' => true, 'detalle' => $resultado['message'] ?? null],
                ]);
            }
        }, 3);

        if ($resultado['orden_no_creada'] ?? false) {
            throw ValidationException::withMessages(['monto' => 'El intento no se inició. Podrás reintentarlo a las '.$this->abonos->venceBorrador($pago->fresh())->format('H:i').'.']);
        }

        return $resultado['payment_url'] ?? null;
    }
}
