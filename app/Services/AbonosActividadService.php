<?php

namespace App\Services;

use App\Jobs\EnviarConfirmacionAbono;
use App\Models\AbonoCategoria;
use App\Models\Actividad;
use App\Models\ActividadCarritoCompra;
use App\Models\ActividadCategoria;
use App\Models\Compra;
use App\Models\Inscripcion;
use App\Models\Pago;
use App\Models\TipoPago;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AbonosActividadService
{
    public const MINUTOS_BORRADOR = 20;

    public function aplica(Actividad $actividad): bool
    {
        return $actividad->tipo?->permite_abonos && ! $actividad->tipo->tipo_escuelas;
    }

    public function compraDelInscrito(Actividad $actividad, ?User $comprador, ?User $inscrito, array $contacto = []): ?Compra
    {
        $compras = Compra::query()->where('gestion_abonos', true)->where('actividad_id', (string) $actividad->id)
            ->where('user_id', $comprador?->id)->whereHas('inscripciones', fn (Builder $query) => $query->where('user_id', $inscrito?->id));

        if (! $comprador) {
            $compras->whereRaw('LOWER(email_comprador) = ?', [mb_strtolower($contacto['email'])])
                ->where('identificacion_comprador', $contacto['identificacion'])
                ->where('tipo_identificacion_comprador_id', $contacto['tipo_identificacion_id']);
        }

        return $compras->latest('id')->first();
    }

    /** El llamador mantiene la transacción hasta guardar el pago y los datos de la inscripción. */
    public function nuevaCompra(Actividad $actividad, ActividadCategoria $categoria, int $monedaId, ?User $comprador, ?User $inscrito, array $contacto = []): Compra
    {
        $actividad = Actividad::query()->lockForUpdate()->findOrFail($actividad->id);
        $this->validarVenta($actividad);
        if ($this->compraDelInscrito($actividad, $comprador, $inscrito, $contacto)) {
            throw ValidationException::withMessages(['categoriaId' => 'Ya hay una compra para esta inscripción. Retómala desde el perfil o recupérala por correo.']);
        }

        $categoria = $actividad->categoriasDeVenta()->findOrFail($categoria->id);
        $limites = $this->limites($actividad, $categoria, $monedaId);
        if (! $limites['abierto'] || ImporteMonetario::comparar($limites['saldo'], 0) <= 0) {
            throw ValidationException::withMessages(['categoriaId' => 'Esta categoría no tiene un plan de abonos habilitado para la moneda seleccionada.']);
        }

        $compra = Compra::create([
            ...($comprador ? $this->datosComprador($comprador) : [
                'nombre_completo_comprador' => $contacto['nombre'],
                'tipo_identificacion_comprador_id' => $contacto['tipo_identificacion_id'],
                'identificacion_comprador' => $contacto['identificacion'],
                'telefono_comprador' => $contacto['telefono'],
                'email_comprador' => mb_strtolower($contacto['email']),
            ]),
            'user_id' => $comprador?->id,
            'pariente_usuario_id' => $comprador?->id === $inscrito?->id ? null : $inscrito?->id,
            'actividad_id' => $actividad->id,
            'moneda_id' => $monedaId,
            'fecha' => today(),
            'valor' => $limites['saldo'],
            'estado' => Compra::PENDIENTE,
            'gestion_abonos' => true,
        ]);

        $inscripcion = $compra->inscripciones()->create([
            'user_id' => $inscrito?->id,
            'actividad_categoria_id' => $categoria->id,
            'nombre_inscrito' => mb_substr($inscrito?->nombre(4) ?? $contacto['nombre'], 0, 100),
            'email' => $inscrito?->email ?? $compra->email_comprador,
            'estado' => Inscripcion::ESTADO_PENDIENTE,
            'fecha' => today(),
            'limite_invitados' => 0,
            'abono_cupo_reservado' => false,
        ]);
        $this->reservarCupo($inscripcion);

        ActividadCarritoCompra::create([
            'actividad_id' => $actividad->id,
            'actividad_categoria_id' => $categoria->id,
            'compra_id' => $compra->id,
            'cantidad' => 1,
            'precio' => $compra->valor,
            'user_id' => $comprador?->id,
            'fecha' => today(),
        ]);

        return $compra;
    }

    public function datosComprador(User $usuario): array
    {
        return [
            'nombre_completo_comprador' => $usuario->nombre(4),
            'tipo_identificacion_comprador_id' => $usuario->tipo_identificacion_id,
            'identificacion_comprador' => $usuario->identificacion ?? '',
            'telefono_comprador' => $usuario->telefono_movil ?? '',
            'email_comprador' => $usuario->email ?? '',
        ];
    }

    /** @return array{saldo:string, aprobado:string, verificacion:string, disponible:string, minimo:string, final:bool, abierto:bool, periodo:?int, cierre:?string} */
    public function limites(Actividad $actividad, ActividadCategoria $categoria, int $monedaId, ?Compra $compra = null, ?int $omitirPago = null): array
    {
        $hoy = today()->toDateString();
        $periodos = AbonoCategoria::query()->where('actividad_categoria_id', $categoria->id)->where('moneda_id', $monedaId)
            ->whereHas('abono')->with('abono')->get()->sortBy(fn (AbonoCategoria $periodo) => [$periodo->abono->fecha_inicio, $periodo->id]);
        $iniciados = $periodos->filter(fn (AbonoCategoria $periodo) => $periodo->abono->fecha_inicio <= $hoy);
        $cierre = $periodos->max('abono.fecha_fin');
        $ultimoDia = $cierre === $hoy;
        $precio = $compra?->valor ?? $categoria->monedas()->where('monedas.id', $monedaId)->first()?->pivot->valor;
        $aprobado = $compra ? app(EstadoFinancieroService::class)->totalAprobado($compra) : '0.00';
        $saldo = $this->restante($precio, $aprobado);
        $enCurso = $compra ? ImporteMonetario::normalizar($this->intentosVigentes($compra)->when($omitirPago, fn (Builder $query) => $query->whereKeyNot($omitirPago))->sum('valor')) : '0.00';
        $meta = $actividad->pagos_abonos_con_valores_cerrados ? ImporteMonetario::sumar($iniciados->pluck('valor')) : '0.00';
        $minimo = $this->restante($meta, $aprobado);
        if ($ultimoDia || ImporteMonetario::comparar($minimo, $saldo) > 0) {
            $minimo = $saldo;
        }

        return [
            'saldo' => $saldo, 'aprobado' => $aprobado, 'verificacion' => $enCurso,
            'disponible' => $this->restante($saldo, $enCurso), 'minimo' => $minimo,
            'final' => $ultimoDia, 'abierto' => $cierre && $hoy <= $cierre && $actividad->inscripcionesAbiertas(),
            'periodo' => $iniciados->last()?->id, 'cierre' => $cierre,
        ];
    }

    public function validarMonto(array $limites, string $monto, ?TipoPago $tipo = null, ?int $monedaId = null): void
    {
        if (! $limites['abierto']) {
            throw ValidationException::withMessages(['monto' => 'El período para abonar está cerrado.']);
        }
        if ($limites['final'] && ImporteMonetario::comparar($limites['verificacion'], 0) > 0) {
            throw ValidationException::withMessages(['monto' => 'Verifica primero el intento anterior para poder pagar el saldo completo.']);
        }
        if (ImporteMonetario::comparar($monto, 0) <= 0 || ImporteMonetario::comparar($monto, $limites['disponible']) > 0) {
            throw ValidationException::withMessages(['monto' => 'El abono debe ser positivo y no puede superar el saldo disponible.']);
        }
        if (ImporteMonetario::comparar($monto, $limites['minimo']) < 0) {
            throw ValidationException::withMessages(['monto' => $limites['final']
                ? 'El último día debes pagar todo el saldo en un solo pago.'
                : 'El mínimo acumulado para abonar hoy es '.$limites['minimo'].'.']);
        }
        if ($tipo) {
            $this->validarMedio($tipo, $monto, $limites['saldo'], $monedaId);
        }
    }

    public function validarMedio(TipoPago $tipo, string $monto, string $saldo, ?int $monedaId): void
    {
        if ($tipo->unica_moneda_id && (int) $tipo->unica_moneda_id !== $monedaId) {
            throw ValidationException::withMessages(['monto' => 'El medio de pago no está disponible en la moneda de esta compra.']);
        }
        if (ImporteMonetario::comparar($monto, $tipo->transaccion_minima) < 0 && ImporteMonetario::comparar($monto, $saldo) !== 0) {
            throw ValidationException::withMessages(['monto' => 'El importe es inferior al mínimo del medio de pago.']);
        }
        if ($tipo->transaccion_maxima > 0 && ImporteMonetario::comparar($monto, $tipo->transaccion_maxima) > 0) {
            throw ValidationException::withMessages(['monto' => 'El importe supera el máximo del medio de pago.']);
        }
    }

    public function intentosVigentes(Compra $compra): Builder
    {
        return Pago::query()->where('compra_id', $compra->id)->where('moneda_id', $compra->moneda_id)
            ->intentosDeAbonoVigentes();
    }

    public function medioEnLineaDeCompra(Compra $compra): ?int
    {
        $pagosEnLinea = Pago::query()
            ->where('compra_id', $compra->id)->where('moneda_id', $compra->moneda_id)
            ->where('tipo_pago_id', '>', 0)
            ->where(fn (Builder $pagos): Builder => $pagos->whereNull('registro_caja_id')->orWhere('registro_caja_id', 0))
            ->oldest('id');

        $medio = (clone $pagosEnLinea)->aprobadosParaInscripcion()->value('tipo_pago_id')
            ?? $pagosEnLinea->intentosDeAbonoVigentes()->value('tipo_pago_id');

        return $medio === null ? null : (int) $medio;
    }

    public function prepararIntento(Compra $compra, string $monto): Pago
    {
        return $compra->getConnection()->transaction(function () use ($compra, $monto): Pago {
            Actividad::query()->lockForUpdate()->findOrFail($compra->actividad_id);
            $compra = Compra::query()->lockForUpdate()->findOrFail($compra->id);
            $inscripcion = $compra->inscripciones()->firstOrFail();
            abort_unless($compra->gestion_abonos, 404);
            $limites = $this->limites($compra->actividad, $inscripcion->categoriaActividad, $compra->moneda_id, $compra);
            $this->validarMonto($limites, $monto);
            $this->reservarCupo($inscripcion);

            return $compra->pagos()->create([
                'moneda_id' => $compra->moneda_id, 'fecha' => today(), 'valor' => $monto,
                'actividad_categoria_id' => $inscripcion->actividad_categoria_id,
                'abono_categoria_id' => $limites['periodo'],
            ]);
        }, 3);
    }

    public function reservarCupo(Inscripcion $inscripcion): void
    {
        if ($inscripcion->abono_cupo_reservado !== false) {
            return;
        }
        $categoria = ActividadCategoria::query()->lockForUpdate()->findOrFail($inscripcion->actividad_categoria_id);
        if ($categoria->aforo !== null && (int) $categoria->aforo_ocupado >= (int) $categoria->aforo) {
            throw ValidationException::withMessages(['categoriaId' => 'Esta categoría ya no tiene cupos disponibles.']);
        }
        $categoria->update(['aforo_ocupado' => (int) $categoria->aforo_ocupado + 1]);
        $inscripcion->update(['abono_cupo_reservado' => true]);
    }

    /** El llamador mantiene el bloqueo de la compra. */
    public function conciliar(Compra $compra, string $aprobado): void
    {
        $inscripciones = $compra->inscripciones()->lockForUpdate()->get();
        $pagada = ImporteMonetario::comparar($aprobado, $compra->valor) >= 0;
        $cobroConfirmado = ImporteMonetario::comparar($aprobado, 0) > 0;
        $activo = $this->intentosVigentes($compra)->exists();

        foreach ($inscripciones as $inscripcion) {
            if ($cobroConfirmado && $inscripcion->abono_cupo_reservado === false) {
                try {
                    $this->reservarCupo($inscripcion);
                } catch (ValidationException) {
                    $pagada = false;
                    Log::warning('Abono aprobado después de liberar el cupo. Requiere conciliación.', ['compra_id' => $compra->id, 'inscripcion_id' => $inscripcion->id]);
                }
            } elseif (! $cobroConfirmado && ! $activo) {
                $this->liberarCupo($inscripcion);
            }
        }

        if ($inscripciones->isEmpty()) {
            if ($cobroConfirmado) {
                Log::warning('Abono aprobado para una compra con la inscripción cancelada.', ['compra_id' => $compra->id]);
            }

            return;
        }

        $acabaDeLiquidarse = $pagada && (int) $compra->estado !== Compra::PAGADA;
        $compra->update(['estado' => $pagada ? Compra::PAGADA : Compra::PENDIENTE]);
        $compra->inscripciones()->update($pagada
            ? ['estado' => Inscripcion::ESTADO_REALIZADA, 'fecha_pago' => $inscripciones->first()->fecha_pago ?? today()]
            : ['estado' => Inscripcion::ESTADO_PENDIENTE, 'fecha_pago' => null]);
        if ($acabaDeLiquidarse) {
            EnviarConfirmacionAbono::dispatch($compra->id)->afterCommit();
        }
    }

    public function liberarCupo(Inscripcion $inscripcion): void
    {
        if ($inscripcion->abono_cupo_reservado === false) {
            return;
        }
        $categoria = ActividadCategoria::query()->lockForUpdate()->find($inscripcion->actividad_categoria_id);
        $categoria?->update(['aforo_ocupado' => max(0, (int) $categoria->aforo_ocupado - 1)]);
        $inscripcion->update(['abono_cupo_reservado' => false]);
    }

    public function expirarBorrador(Pago $pago, bool $soloVencidos = true): bool
    {
        return $pago->getConnection()->transaction(function () use ($pago, $soloVencidos): bool {
            $compra = Compra::query()->lockForUpdate()->find($pago->compra_id);
            if (! $compra?->gestion_abonos) {
                return false;
            }
            $borrador = $this->intentosVigentes($compra)->whereNull('tipo_pago_id')->whereNull('payment_url')->lockForUpdate()->find($pago->id);
            if (! $borrador || ($soloVencidos && $this->venceBorrador($borrador)->isFuture())) {
                return false;
            }
            $datos = ['abono_vencido_at' => now()];
            if ($soloVencidos) {
                $datos['gateway_response'] = [...($borrador->gateway_response ?? []), 'abono_vencido_por_plazo' => true];
            }
            $borrador->update($datos);
            app(EstadoFinancieroService::class)->reconciliarCompra($compra);

            return true;
        }, 3);
    }

    public function limpiarBorradores(?Compra $compra = null): int
    {
        $limpiados = 0;
        Pago::query()->whereRelation('compra', 'gestion_abonos', true)->whereNull('tipo_pago_id')->whereNull('payment_url')
            ->when($compra, fn (Builder $pagos): Builder => $pagos->where('compra_id', $compra->id)->where('moneda_id', $compra->moneda_id))
            ->whereNull('abono_vencido_at')->whereRaw('COALESCE(updated_at, created_at) <= ?', [now()->subMinutes(self::MINUTOS_BORRADOR)])
            ->chunkById(100, function (Collection $pagos) use (&$limpiados): void {
                foreach ($pagos as $pago) {
                    $limpiados += (int) $this->expirarBorrador($pago);
                }
            });

        return $limpiados;
    }

    public function venceBorrador(Pago $pago): CarbonImmutable
    {
        return CarbonImmutable::instance($pago->updated_at ?? $pago->created_at)->addMinutes(self::MINUTOS_BORRADOR);
    }

    public function habilitaAsistencia(Inscripcion $inscripcion): bool
    {
        $compra = $inscripcion->compra;

        return ! $compra?->gestion_abonos || ($inscripcion->abono_cupo_reservado !== false
            && ImporteMonetario::comparar(app(EstadoFinancieroService::class)->totalAprobado($compra), $compra->valor) >= 0);
    }

    public function datosQr(Inscripcion $inscripcion): array
    {
        $version = (int) $inscripcion->abono_version_traslado;

        return ['tipo' => 'verificar_asistencia_inscripcion_abonos', 'id' => $inscripcion->id, 'version' => $version,
            'firma' => hash_hmac('sha256', implode('|', [tenant('id') ?? '', $inscripcion->id, $version]), (string) config('app.key'))];
    }

    public function validarQr(Inscripcion $inscripcion, array $datos): bool
    {
        return is_string($datos['firma'] ?? null) && hash_equals($this->datosQr($inscripcion)['firma'], $datos['firma']);
    }

    public function validarVenta(Actividad $actividad): void
    {
        abort_unless($this->aplica($actividad), 404);
        if (! $actividad->inscripcionesAbiertas()) {
            throw ValidationException::withMessages(['categoriaId' => 'La ventana de inscripción de esta actividad está cerrada.']);
        }
    }

    public function ventana(Actividad $actividad): array
    {
        $cierre = $actividad->fecha_cierre ?: ($actividad->fecha_finalizacion ?: $actividad->fecha_inicio);

        return [
            $actividad->fecha_visualizacion ? CarbonImmutable::parse($actividad->fecha_visualizacion)->toDateString() : null,
            $cierre ? CarbonImmutable::parse($cierre)->toDateString() : null,
        ];
    }

    private function restante(string|int|float|null $total, string $descuento): string
    {
        $saldo = BigDecimal::of(ImporteMonetario::normalizar($total))->minus($descuento);

        return $saldo->isNegative() ? '0.00' : (string) $saldo->toScale(2);
    }
}
