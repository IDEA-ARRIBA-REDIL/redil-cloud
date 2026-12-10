<?php

namespace App\Services;

use App\Models\IntegranteGrupo;
use App\Models\TipoNotificacion;
use App\Models\User;
use App\Notifications\NotificacionGeneral;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use Ramsey\Uuid\Uuid;

class NotificarCumpleanos
{
    public function ejecutar(CarbonInterface $fecha, bool $respetarProgramacion = false): int
    {
        $tipos = TipoNotificacion::query()->where('activo', true)
            ->whereIn('slug', array_keys(TipoNotificacion::ALCANCES_CUMPLEANOS))->get()->keyBy('slug');
        if ($tipos->isEmpty()) {
            Log::warning('Avisos de cumpleaños omitidos: no existen tipos de notificación de cumpleaños activos.', [
                'tenant_id' => tenant()?->getTenantKey(),
            ]);

            return 0;
        }

        $personal = $tipos->get(TipoNotificacion::CUMPLEANOS_PERSONAL);
        $ministerial = $tipos->get(TipoNotificacion::CUMPLEANOS_MINISTERIAL);

        if ($respetarProgramacion) {
            if ($personal && ! $personal->correspondeEjecutarEn($fecha)) {
                $personal = null;
            }
            if ($ministerial && ! $ministerial->correspondeEjecutarEn($fecha)) {
                $ministerial = null;
            }
            if (! $personal && ! $ministerial) {
                return 0;
            }
        }

        $enviados = 0;

        User::query()->where('activo', true)
            ->whereMonth('fecha_nacimiento', $fecha->month)
            ->whereDay('fecha_nacimiento', $fecha->day)
            ->chunkById(150, function (Collection $cumpleaneros) use ($personal, $ministerial, $fecha, &$enviados): void {
                $lideresPorPersona = [];
                $lideres = collect();
                if ($ministerial) {
                    $miembros = IntegranteGrupo::query()
                        ->join('grupos', 'grupos.id', '=', 'integrantes_grupo.grupo_id')
                        ->whereIn('integrantes_grupo.user_id', $cumpleaneros->modelKeys())
                        ->distinct()->pluck('integrantes_grupo.user_id')->all();
                    if ($miembros !== []) {
                        $lideresPorPersona = User::idsLideresPorUsuarios($miembros);
                        $ids = array_unique(array_merge(...array_values($lideresPorPersona)));
                        $lideres = User::query()->where('activo', true)->whereKey($ids)->get()->keyBy('id');
                    }
                }

                foreach ($cumpleaneros as $persona) {
                    if ($personal && $this->aplica($personal, $persona)) {
                        if ($this->registrar($personal, $persona, $persona, $fecha, true)) {
                            $enviados++;
                        }
                    }

                    foreach ($lideresPorPersona[$persona->id] ?? [] as $id) {
                        $lider = $lideres->get($id);
                        if ($lider && ! $lider->is($persona) && $this->aplica($ministerial, $lider)) {
                            if ($this->registrar($ministerial, $persona, $lider, $fecha, false)) {
                                $enviados++;
                            }
                        }
                    }
                }
            });

        return $enviados;
    }

    private function aplica(TipoNotificacion $tipo, User $destinatario): bool
    {
        return (! $tipo->sedes_ids || in_array($destinatario->sede_id, $tipo->sedes_ids))
            && (! $tipo->tipos_usuario_ids || in_array($destinatario->tipo_usuario_id, $tipo->tipos_usuario_ids));
    }

    private function registrar(TipoNotificacion $tipo, User $persona, User $destinatario, CarbonInterface $fecha, bool $push): bool
    {
        $id = Uuid::uuid5(Uuid::NAMESPACE_URL, implode(':', [
            'redilcloud:aviso-cumpleanos', $tipo->slug, $fecha->toDateString(), $persona->id, $destinatario->id,
        ]))->toString();
        $nombre = $push ? $persona->primer_nombre : trim($persona->primer_nombre.' '.$persona->primer_apellido);
        $datos = [
            'titulo' => $tipo->titulo,
            'mensaje' => $push ? "¡Feliz cumpleaños, {$nombre}! Que Dios bendiga tu vida." : "Hoy cumple años {$nombre}. Puedes enviarle una felicitación.",
            'icono' => 'ti-cake',
            'color' => 'primary',
            'url' => '/notificaciones',
        ];
        if ($tipo->dias_vigencia) {
            $datos['expira_en'] = $fecha->copy()->addDays($tipo->dias_vigencia)->toISOString();
        }

        $db = $destinatario->getConnection();

        return (bool) $db->transaction(function () use ($db, $id, $fecha, $destinatario, $datos, $push): bool {
            $nuevoEnvio = $db->table('envios_notificaciones_cumpleanos')->insertOrIgnore([
                'id' => $id,
                'fecha' => $fecha->toDateString(),
            ]);
            if (! $nuevoEnvio) {
                return false;
            }

            $ahora = now();
            $db->table('notifications')->insert([
                'id' => $id,
                'type' => NotificacionGeneral::class,
                'notifiable_type' => $destinatario->getMorphClass(),
                'notifiable_id' => $destinatario->getKey(),
                'data' => json_encode($datos, JSON_THROW_ON_ERROR),
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            if ($push) {
                Notification::send($destinatario, (new NotificacionGeneral($datos, [WebPushChannel::class]))->afterCommit());
            }

            return true;
        });
    }
}
