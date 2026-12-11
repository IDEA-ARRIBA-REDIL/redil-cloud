<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\Inscripcion;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class GestionAbonosActividad
{
    public const ARCHIVAR_PAGO = 'actividades.archivar_pago_abono';

    public const CANCELAR_COMPRA = 'actividades.cancelar_compra_abono';

    public const CANCELAR_INSCRIPCION = 'actividades.cancelar_inscripcion_abono';

    public const TRASLADAR = 'actividades.trasladar_inscripcion_abono';

    public const PERMISOS = [self::ARCHIVAR_PAGO, self::CANCELAR_COMPRA, self::CANCELAR_INSCRIPCION, self::TRASLADAR];

    public function __construct(private AbonosActividadService $abonos, private EstadoFinancieroService $finanzas) {}

    public static function puede(?User $usuario, string|array $permisos = self::PERMISOS): bool
    {
        return $usuario?->roles()->wherePivot('activo', true)->first()?->permissions()
            ->whereIn('name', (array) $permisos)->exists() ?? false;
    }

    public function archivar(Pago $pago, User $autor, string $motivo): void
    {
        abort_unless(self::puede($autor, self::ARCHIVAR_PAGO), 403);
        $pago->getConnection()->transaction(function () use ($pago, $autor, $motivo): void {
            $compra = Compra::query()->lockForUpdate()->findOrFail($pago->compra_id);
            abort_unless($compra->gestion_abonos, 404);
            $pago = $compra->pagos()->lockForUpdate()->findOrFail($pago->id);
            if ($pago->abono_archivado_at) {
                return;
            }
            if ($this->abonos->intentosVigentes($compra)->whereKey($pago->id)->exists()
                || $this->finanzas->pagosAprobados($compra)->whereKey($pago->id)->exists()) {
                throw ValidationException::withMessages(['motivo' => 'Solamente se archivan intentos que ya quedaron rechazados, anulados o vencidos.']);
            }
            $pago->update(['abono_archivado_at' => now()]);
            $this->registrar($compra, $autor, 'archivar_pago', $motivo, pago: $pago);
        }, 3);
    }

    public function cancelar(Compra $compra, User $autor, string $motivo, ?Inscripcion $inscripcion = null): void
    {
        abort_unless(self::puede($autor, $inscripcion ? self::CANCELAR_INSCRIPCION : self::CANCELAR_COMPRA), 403);
        $compra->getConnection()->transaction(function () use ($compra, $autor, $motivo, $inscripcion): void {
            $compra = Compra::query()->lockForUpdate()->findOrFail($compra->id);
            abort_unless($compra->gestion_abonos, 404);
            $inscripciones = $compra->inscripciones()->when($inscripcion, fn ($query) => $query->whereKey($inscripcion->id))->lockForUpdate()->get();
            if ($inscripciones->isEmpty()) {
                return;
            }
            if ($this->abonos->intentosVigentes($compra)->exists() || $this->finanzas->pagosAprobados($compra)->exists()) {
                throw ValidationException::withMessages(['motivo' => 'Resuelve los pagos vigentes o aprobados antes de cancelar.']);
            }
            foreach ($inscripciones as $registro) {
                if ($registro->asistencias()->exists()) {
                    throw ValidationException::withMessages(['motivo' => 'La inscripción ya registra asistencia.']);
                }
                $this->abonos->liberarCupo($registro);
                $registro->delete();
            }
            if (! $compra->inscripciones()->exists()) {
                $compra->update(['estado' => Compra::ANULADA]);
            }
            $this->registrar($compra, $autor, $inscripcion ? 'cancelar_inscripcion' : 'cancelar_compra', $motivo, $inscripcion);
        }, 3);
    }

    public function trasladar(Inscripcion $inscripcion, User $inscrito, ?User $comprador, User $autor, string $motivo): Inscripcion
    {
        abort_unless(self::puede($autor, self::TRASLADAR), 403);

        return $inscripcion->getConnection()->transaction(function () use ($inscripcion, $inscrito, $comprador, $autor, $motivo): Inscripcion {
            $compra = Compra::query()->lockForUpdate()->findOrFail($inscripcion->compra_id);
            abort_unless($compra->gestion_abonos, 404);
            $registro = $compra->inscripciones()->lockForUpdate()->findOrFail($inscripcion->id);
            if ($registro->asistencias()->exists()) {
                throw ValidationException::withMessages(['inscrito' => 'La inscripción ya registra asistencia y no se puede trasladar.']);
            }
            $anterior = ['comprador' => $compra->user_id, 'inscrito' => $registro->user_id];
            if ($comprador) {
                $compra->fill(['user_id' => $comprador->id, ...$this->abonos->datosComprador($comprador)]);
            }
            $compra->pariente_usuario_id = (int) $compra->user_id === (int) $inscrito->id ? null : $inscrito->id;
            $compra->save();
            $registro->update([
                'user_id' => $inscrito->id, 'email' => $inscrito->email, 'nombre_inscrito' => mb_substr($inscrito->nombre(4), 0, 100),
                'abono_version_traslado' => (int) $registro->abono_version_traslado + 1,
            ]);
            $registro->respuestas()->update(['user_id' => $inscrito->id]);
            $this->registrar($compra, $autor, 'trasladar', $motivo, $registro, datos: [
                'anterior' => $anterior, 'actual' => ['comprador' => $compra->user_id, 'inscrito' => $inscrito->id],
            ]);

            return $registro;
        }, 3);
    }

    private function registrar(Compra $compra, User $autor, string $accion, string $motivo, ?Inscripcion $inscripcion = null, ?Pago $pago = null, array $datos = []): void
    {
        $compra->getConnection()->table('actividad_abono_movimientos')->insert([
            'compra_id' => $compra->id, 'inscripcion_id' => $inscripcion?->id, 'pago_id' => $pago?->id,
            'autor_id' => $autor->id, 'accion' => $accion, 'motivo' => $motivo,
            'datos' => json_encode($datos, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }
}
