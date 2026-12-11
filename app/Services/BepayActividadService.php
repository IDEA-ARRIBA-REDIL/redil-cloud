<?php

namespace App\Services;

use App\Jobs\EnviarConfirmacionBepay;
use App\Models\Actividad;
use App\Models\ActividadCategoria;
use App\Models\Compra;
use App\Models\EstadoPago;
use App\Models\Inscripcion;
use App\Models\IntentoPagoBepay;
use App\Models\Pago;
use App\Models\TipoPago;
use Brick\Math\BigDecimal;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BepayActividadService
{
    public const METODO = 'bepay';

    private const RECHAZOS = ['REJECTED', 'FAILED', 'CANCELLED', 'CANCELED', 'EXPIRED'];

    public function __construct(
        private BepayClient $cliente,
        private AbonosActividadService $abonos,
        private EstadoFinancieroService $finanzas,
    ) {}

    public function recordarCompra(Compra $compra): void
    {
        if ($compra->user_id === null && ! $compra->gestion_abonos) {
            session()->put($this->claveAcceso($compra), true);
        }
    }

    public function permiteAcceso(Compra $compra): bool
    {
        if ($compra->gestion_abonos) {
            return app(AccesoCompraAbonos::class)->permite($compra);
        }

        return $compra->user_id !== null ? (int) $compra->user_id === auth()->id() : session()->has($this->claveAcceso($compra));
    }

    public function disponible(Compra $compra, TipoPago $tipo): bool
    {
        $cuenta = filter_var($tipo->account_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $tipo->key_reservada === self::METODO && $tipo->activo
            && $compra->actividad?->tipo !== null && ! $compra->actividad->tipo->tipo_escuelas
            && $compra->moneda?->nombre_corto === BepayClient::MONEDA
            && ($tipo->unica_moneda_id === null || (int) $tipo->unica_moneda_id === (int) $compra->moneda_id)
            && ($compra->user_id !== null || $tipo->permite_personas_externas)
            && $cuenta !== false && $this->cliente->configurado($cuenta);
    }

    public function intentoEnCheckout(Compra $compra): ?IntentoPagoBepay
    {
        $pago = $compra->pagos()->whereRelation('tipoPago', 'key_reservada', self::METODO)
            ->when(! in_array((int) $compra->estado, [Compra::PAGADA, Compra::ANULADA], true),
                fn ($pagos) => $pagos->whereRelation('estadoPago', 'estado_pendiente', true))
            ->latest('id')->first();

        return $pago ? IntentoPagoBepay::query()->where('pago_id', $pago->id)->first() : null;
    }

    public function iniciar(Compra $compra, int $tipoPagoId, ?int $borradorId = null): IntentoPagoBepay
    {
        abort_unless($this->permiteAcceso($compra), 403);

        [$intento, $tipo, $actividad] = $compra->getConnection()->transaction(function () use ($compra, $tipoPagoId, $borradorId): array {
            $actividad = Actividad::query()->lockForUpdate()->findOrFail($compra->actividad_id);
            $compra = Compra::query()->lockForUpdate()->findOrFail($compra->id);
            abort_unless((int) $compra->actividad_id === $actividad->id && $this->permiteAcceso($compra), 403);
            abort_if($compra->esDeInvitacionDirecta(), 404);
            if (! $compra->gestion_abonos && ($intento = $this->intentoEnCheckout($compra))) {
                return [$intento, null, $actividad];
            }

            $tipo = $actividad->tiposPago()->where('tipos_pago.key_reservada', self::METODO)->find($tipoPagoId);
            if (! $tipo || ! $this->disponible($compra, $tipo) || ! $actividad->inscripcionesAbiertas()) {
                throw ValidationException::withMessages(['tipoPagoSeleccionado' => 'BePay no está disponible para esta compra.']);
            }

            $pendiente = $this->estado($tipo, 'estado_pendiente');
            $this->estado($tipo, 'estado_final_inscripcion');
            $this->estado($tipo, 'estado_anulado_inscripcion');
            $pago = $compra->gestion_abonos
                ? $this->prepararAbono($compra, $actividad, $tipo, $borradorId)
                : $this->prepararCompra($compra, $tipo);

            $pago->update(['tipo_pago_id' => $tipo->id, 'estado_pago_id' => $pendiente->id]);
            if (! $compra->gestion_abonos) {
                $compra->update(['estado' => Compra::EN_PASARELA, 'metodo_pago_id' => $tipo->id]);
                $compra->inscripciones()->update(['estado' => Inscripcion::ESTADO_PENDIENTE]);
            }

            return [IntentoPagoBepay::query()->create([
                'pago_id' => $pago->id,
                'cuenta_id' => (int) $tipo->account_id,
                'referencia' => (string) Str::uuid(),
                'importe' => $pago->valor,
                'ultima_consulta_at' => now(),
            ]), $tipo, $actividad];
        }, 3);

        if ($tipo !== null) {
            $cobro = $this->cliente->crear($intento->cuenta_id, [
                'reference' => $intento->referencia,
                'extra2' => $intento->referencia,
                'total' => $intento->importe,
                'tax_percentage' => ImporteMonetario::normalizar($tipo->porcentaje_tax1),
                'description' => Str::limit('Inscripción: '.$actividad->nombre, 150, ''),
                'redirect_url' => route('bepay.retorno', ['referencia' => $intento->referencia]),
            ]);

            if (isset($cobro['ide'])) {
                $this->guardarEnlace($intento, $cobro, inicio: true);
            } elseif ($cobro['rechazado'] ?? false) {
                $this->aplicarResultado($intento, 'INICIO_RECHAZADO');
            }
        }

        return $intento->refresh();
    }

    public function sincronizar(IntentoPagoBepay $intento): IntentoPagoBepay
    {
        $pago = $intento->pago;
        if ($pago?->tipoPago?->key_reservada !== self::METODO || $pago->estadoPago?->estado_final_inscripcion
            || $intento->estado_externo === 'INICIO_RECHAZADO') {
            return $intento;
        }

        $consultar = IntentoPagoBepay::query()->whereKey($intento->id)
            ->where(fn ($intentos) => $intentos->whereNull('ultima_consulta_at')->orWhere('ultima_consulta_at', '<=', now()->subSeconds(15)))
            ->update(['ultima_consulta_at' => now()]);
        if (! $consultar) {
            return $intento->refresh();
        }

        if ($intento->ide === null && ($enlace = $this->cliente->recuperar($intento->cuenta_id, $intento->referencia))) {
            $this->guardarEnlace($intento, $enlace);
            $intento->refresh();
        }

        if ($intento->ide === null || ! ($datos = $this->cliente->consultar($intento->cuenta_id, $intento->ide))) {
            return $intento;
        }

        $estado = $datos['status'] ?? null;
        if (! is_string($estado) || ! preg_match('/^[A-Z][A-Z0-9_]{0,39}$/D', $estado)) {
            return $intento;
        }

        $identidadValida = $this->cliente->identificador($datos) === $intento->ide
            && filter_var($datos['account_id'] ?? null, FILTER_VALIDATE_INT) === $intento->cuenta_id;
        $revision = match (true) {
            ! $identidadValida => 'transaccion_inconsistente',
            $estado === 'APPROVED' && ! $this->importeConfirmado($intento, $datos) => 'importe_o_moneda_inconsistente',
            ! in_array($estado, ['APPROVED', 'PENDING', ...self::RECHAZOS], true) => 'estado_externo_desconocido',
            default => null,
        };

        $this->aplicarResultado($intento, $estado, $datos, $revision);

        return $intento->refresh();
    }

    private function prepararAbono(Compra $compra, Actividad $actividad, TipoPago $tipo, ?int $borradorId): Pago
    {
        $pago = $compra->pagos()->intentosDeAbonoVigentes()->whereNull('tipo_pago_id')
            ->whereNull('payment_url')->lockForUpdate()->find($borradorId);
        if (! $pago || ! $this->abonos->venceBorrador($pago)->isFuture()) {
            throw ValidationException::withMessages(['monto' => 'Prepara un abono vigente para continuar.']);
        }

        $medio = $this->abonos->medioEnLineaDeCompra($compra);
        if ($medio !== null && $medio !== $tipo->id) {
            throw ValidationException::withMessages(['tipoPagoSeleccionado' => 'Selecciona el medio en línea asociado a esta compra.']);
        }

        $inscripcion = $compra->inscripciones()->firstOrFail();
        $limites = $this->abonos->limites($actividad, $inscripcion->categoriaActividad, $compra->moneda_id, $compra, $pago->id);
        $this->abonos->validarMonto($limites, $pago->valor, $tipo, $compra->moneda_id);
        $this->abonos->reservarCupo($inscripcion);

        return $pago;
    }

    private function prepararCompra(Compra $compra, TipoPago $tipo): Pago
    {
        if ((int) $compra->estado !== Compra::PENDIENTE || $compra->pagos()->whereNotNull('tipo_pago_id')
            ->whereHas('estadoPago', fn ($estados) => $estados->where('estado_pendiente', true)->orWhere('estado_final_inscripcion', true))->exists()) {
            throw ValidationException::withMessages(['tipoPagoSeleccionado' => 'Esta compra tiene un pago registrado o en verificación.']);
        }

        $importe = $compra->valor;
        if (ImporteMonetario::comparar($importe, 0) <= 0) {
            throw ValidationException::withMessages(['monto' => 'La compra debe tener un importe por pagar.']);
        }

        $this->abonos->validarMedio($tipo, $importe, $importe, $compra->moneda_id);

        return $compra->pagos()->where('moneda_id', $compra->moneda_id)->where('valor', $importe)
            ->whereNull('tipo_pago_id')->whereNull('estado_pago_id')->whereNull('payment_url')
            ->latest('id')->lockForUpdate()->first()
            ?? $compra->pagos()->create(['moneda_id' => $compra->moneda_id, 'valor' => $importe, 'fecha' => today()]);
    }

    private function guardarEnlace(IntentoPagoBepay $intento, array $enlace, bool $inicio = false): void
    {
        try {
            $this->conBloqueo($intento, function (Compra $compra, Pago $pago, IntentoPagoBepay $actual) use ($enlace, $inicio): void {
                if (($actual->ide && $actual->ide !== $enlace['ide']) || ! $pago->estadoPago?->estado_pendiente) {
                    return;
                }

                $revision = isset($enlace['total']) && ! $this->mismoImporte($enlace['total'], $actual->importe)
                    ? 'importe_inicio_inconsistente' : null;
                $url = $revision === null ? ($enlace['url'] ?? $pago->payment_url) : null;
                $actual->update([
                    'ide' => $enlace['ide'],
                    'revision' => $url ? null : ($revision ?? 'enlace_no_disponible'),
                    ...($inicio ? ['ultima_consulta_at' => null] : []),
                ]);
                $pago->update([
                    'referencia_pago' => strlen($enlace['ide']) <= 100 ? $enlace['ide'] : $actual->referencia,
                    'payment_url' => $url,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $intento->update(['revision' => 'ide_duplicado']);
        }
    }

    private function importeConfirmado(IntentoPagoBepay $intento, array $datos): bool
    {
        $importes = array_intersect_key($datos, array_fill_keys(['transaction_total', 'transacton_total'], true));
        foreach ($importes as $importe) {
            if (! $this->mismoImporte($importe, $intento->importe)) {
                return false;
            }
        }

        foreach (['currency_code', 'transaction_currency_code', 'transaction_currency', 'currency'] as $campo) {
            if (isset($datos[$campo]) && $datos[$campo] !== BepayClient::MONEDA) {
                return false;
            }
        }

        return $importes !== [];
    }

    private function mismoImporte(mixed $valor, string $esperado): bool
    {
        return (is_string($valor) || is_int($valor) || is_float($valor))
            && preg_match('/^[0-9]{1,13}(?:\.[0-9]{1,8})?$/D', (string) $valor)
            && BigDecimal::of((string) $valor)->isEqualTo($esperado);
    }

    private function aplicarResultado(IntentoPagoBepay $intento, string $estado, array $datos = [], ?string $revision = null): void
    {
        $this->conBloqueo($intento, function (Compra $compra, Pago $pago, IntentoPagoBepay $actual) use ($estado, $datos, $revision): void {
            if ($pago->estadoPago?->estado_final_inscripcion || $pago->anulado_pdp) {
                return;
            }

            $aprobado = $estado === 'APPROVED';
            $revisionFinal = $revision;
            if ($aprobado && ($actual->cupo_liberado || ImporteMonetario::comparar($pago->valor, $actual->importe) !== 0
                || ImporteMonetario::comparar(ImporteMonetario::sumar([$this->finanzas->totalAprobado($compra), $actual->importe]), $compra->valor) > 0
                || (int) $pago->moneda_id !== (int) $compra->moneda_id)) {
                $revisionFinal = 'aprobacion_requiere_conciliacion';
            }

            if ($revisionFinal !== null && $revisionFinal !== $actual->revision) {
                Log::warning('El pago de BePay requiere conciliación.', ['intento_id' => $actual->id, 'motivo' => $revisionFinal]);
            }
            $actual->update(['estado_externo' => $estado, 'revision' => $revisionFinal ?? ($estado === 'PENDING' ? $actual->revision : null)]);
            if ($revisionFinal !== null || $estado === 'PENDING' || (! $aprobado && ! $pago->estadoPago?->estado_pendiente)) {
                return;
            }

            $estadoLocal = $this->estado($pago->tipoPago, $aprobado ? 'estado_final_inscripcion' : 'estado_anulado_inscripcion');
            $metadatos = array_filter([
                'estado' => $estado,
                'canal' => $this->datoExterno($datos['paymentmethod'] ?? null),
                'trazabilidad' => $this->datoExterno($datos['traceability_code'] ?? null),
            ]);
            $this->finanzas->aplicar($pago, $estadoLocal, [
                'gateway_transaction_id' => $this->datoExterno($datos['transaction_id'] ?? $datos['transacton_id'] ?? null),
                'gateway_response' => array_replace($pago->gateway_response ?? [], ['bepay' => $metadatos]),
            ]);

            if (! $compra->gestion_abonos && (int) $compra->refresh()->estado === Compra::ANULADA) {
                $this->liberarCupo($compra, $actual);
            } elseif (! $compra->gestion_abonos && $aprobado && (int) $compra->estado === Compra::PAGADA) {
                EnviarConfirmacionBepay::dispatch($actual->id)->afterCommit();
            }
        });
    }

    private function liberarCupo(Compra $compra, IntentoPagoBepay $intento): void
    {
        if ($intento->cupo_liberado) {
            return;
        }

        foreach ($compra->carritos()->get()->groupBy('actividad_categoria_id')->sortKeys() as $categoriaId => $lineas) {
            $categoria = ActividadCategoria::query()->lockForUpdate()->find($categoriaId);
            $categoria?->update(['aforo_ocupado' => max(0, $categoria->aforo_ocupado - $lineas->sum('cantidad'))]);
        }
        $intento->update(['cupo_liberado' => true]);
    }

    private function conBloqueo(IntentoPagoBepay $intento, Closure $operacion): void
    {
        $pago = $intento->pago;
        if (! $pago) {
            return;
        }

        $pago->getConnection()->transaction(function () use ($intento, $pago, $operacion): void {
            $compra = Compra::query()->lockForUpdate()->find($pago->compra_id);
            $pago = Pago::query()->lockForUpdate()->find($pago->id);
            $actual = IntentoPagoBepay::query()->lockForUpdate()->findOrFail($intento->id);
            if ($compra && $pago && (int) $pago->compra_id === $compra->id && $pago->tipoPago?->key_reservada === self::METODO) {
                $operacion($compra, $pago, $actual);
            }
        }, 3);
    }

    private function estado(TipoPago $tipo, string $bandera): EstadoPago
    {
        $estados = $tipo->estadosPago()->where($bandera, true)->get()->filter(
            fn (EstadoPago $estado): bool => (bool) $estado->estado_pendiente === ($bandera === 'estado_pendiente')
                && (bool) $estado->estado_final_inscripcion === ($bandera === 'estado_final_inscripcion')
                && (bool) $estado->estado_anulado_inscripcion === ($bandera === 'estado_anulado_inscripcion'),
        );
        if ($estados->count() !== 1) {
            Log::warning('BePay requiere un estado de pago único por situación.', ['tipo_pago_id' => $tipo->id, 'situacion' => $bandera]);
            throw ValidationException::withMessages(['tipoPagoSeleccionado' => 'Completa la configuración de los estados de BePay.']);
        }

        return $estados->first();
    }

    private function datoExterno(mixed $valor): ?string
    {
        return (is_string($valor) || is_int($valor)) && preg_match('/^[!-~]{1,100}$/D', (string) $valor) ? (string) $valor : null;
    }

    private function claveAcceso(Compra $compra): string
    {
        return 'compras_bepay.'.tenant('id').'.'.$compra->id;
    }
}
