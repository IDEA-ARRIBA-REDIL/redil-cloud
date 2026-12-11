<?php

namespace App\Services;

use App\Mail\AsignacionServidorReunionMail;
use App\Models\Configuracion;
use App\Models\PlantillaEstructuraReunion;
use App\Models\ReporteReunion;
use App\Models\ReporteReunionBloque;
use App\Models\ReporteReunionOficio;
use App\Models\ReporteReunionServidor;
use App\Models\TipoNotificacion;
use App\Notifications\NotificacionGeneral;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ServicioServidoresReunion
{
    public function estadoInicialSegunConfiguracion(): string
    {
        $configuracion = Configuracion::actual() ?? Configuracion::first();

        return ($configuracion && $configuracion->permitir_confirmacion_servidores_reunion)
            ? ReporteReunionServidor::ESTADO_PENDIENTE
            : ReporteReunionServidor::ESTADO_CONFIRMADO;
    }

    public function permiteConfirmacion(): bool
    {
        $configuracion = Configuracion::actual() ?? Configuracion::first();

        return (bool) ($configuracion?->permitir_confirmacion_servidores_reunion ?? false);
    }

    public function aplicarPlantilla(
        ReporteReunion $reporte,
        PlantillaEstructuraReunion $plantilla,
        string $modo = 'agregar'
    ): void {
        $plantilla->loadMissing('bloques.oficios');

        DB::transaction(function () use ($reporte, $plantilla, $modo): void {
            if ($modo === 'reemplazar') {
                $reporte->bloquesEstructura()->delete();
                $ordenBase = 0;
            } else {
                $ordenBase = (int) $reporte->bloquesEstructura()->max('orden');
            }

            foreach ($plantilla->bloques as $indice => $bloquePlantilla) {
                $bloque = ReporteReunionBloque::create([
                    'reporte_reunion_id' => $reporte->id,
                    'nombre' => $bloquePlantilla->nombre,
                    'orden' => $ordenBase + $indice + 1,
                    'plantilla_bloque_origen_id' => $bloquePlantilla->id,
                    'tipo_horario' => $bloquePlantilla->tipo_horario ?? ReporteReunionBloque::TIPO_DURANTE,
                    'minutos_antes' => $bloquePlantilla->minutos_antes,
                    'duracion_minutos' => $bloquePlantilla->duracion_minutos,
                    'indicaciones' => $bloquePlantilla->indicaciones,
                ]);

                foreach ($bloquePlantilla->oficios as $ordenOficio => $oficioPlantilla) {
                    ReporteReunionOficio::create([
                        'reporte_reunion_bloque_id' => $bloque->id,
                        'nombre' => $oficioPlantilla->nombre,
                        'cantidad_sugerida' => $oficioPlantilla->cantidad_sugerida,
                        'duracion_minutos' => $oficioPlantilla->duracion_minutos,
                        'orden' => $ordenOficio + 1,
                    ]);
                }
            }
        });

        $this->recalcularHorarios($reporte);
    }

    public function clonarDesdeReporte(
        ReporteReunion $destino,
        ReporteReunion $origen,
        ?int $asignadoPorId,
        string $modo = 'reemplazar'
    ): void {
        $origen->loadMissing('bloquesEstructura.oficios.servidores');
        $estadoInicial = $this->estadoInicialSegunConfiguracion();

        DB::transaction(function () use ($destino, $origen, $asignadoPorId, $modo, $estadoInicial): void {
            if ($modo === 'reemplazar') {
                $destino->bloquesEstructura()->delete();
                $ordenBase = 0;
            } else {
                $ordenBase = (int) $destino->bloquesEstructura()->max('orden');
            }

            foreach ($origen->bloquesEstructura as $indice => $bloqueOrigen) {
                $nuevoBloque = ReporteReunionBloque::create([
                    'reporte_reunion_id' => $destino->id,
                    'nombre' => $bloqueOrigen->nombre,
                    'orden' => $ordenBase + $indice + 1,
                    'plantilla_bloque_origen_id' => $bloqueOrigen->plantilla_bloque_origen_id,
                    'tipo_horario' => $bloqueOrigen->tipo_horario ?? ReporteReunionBloque::TIPO_DURANTE,
                    'minutos_antes' => $bloqueOrigen->minutos_antes,
                    'duracion_minutos' => $bloqueOrigen->duracion_minutos,
                    'hora_inicio' => $bloqueOrigen->tipo_horario === ReporteReunionBloque::TIPO_MANUAL ? $bloqueOrigen->hora_inicio : null,
                    'hora_fin' => $bloqueOrigen->tipo_horario === ReporteReunionBloque::TIPO_MANUAL ? $bloqueOrigen->hora_fin : null,
                    'indicaciones' => $bloqueOrigen->indicaciones,
                ]);

                foreach ($bloqueOrigen->oficios as $ordenOficio => $oficioOrigen) {
                    $nuevoOficio = ReporteReunionOficio::create([
                        'reporte_reunion_bloque_id' => $nuevoBloque->id,
                        'nombre' => $oficioOrigen->nombre,
                        'cantidad_sugerida' => $oficioOrigen->cantidad_sugerida,
                        'duracion_minutos' => $oficioOrigen->duracion_minutos,
                        'orden' => $ordenOficio + 1,
                    ]);

                    foreach ($oficioOrigen->servidores as $servidorOrigen) {
                        ReporteReunionServidor::create([
                            'reporte_reunion_id' => $destino->id,
                            'reporte_reunion_oficio_id' => $nuevoOficio->id,
                            'user_id' => $servidorOrigen->user_id,
                            'estado' => $estadoInicial,
                            'asignado_por' => $asignadoPorId,
                            'notificado_at' => null,
                            'respondido_at' => null,
                            'hora_inicio' => $servidorOrigen->hora_inicio,
                            'hora_fin' => $servidorOrigen->hora_fin,
                            'indicaciones' => $servidorOrigen->indicaciones,
                        ]);
                    }
                }
            }
        });

        $this->recalcularHorarios($destino);
    }

    /**
     * Recalcula los horarios de bloques (Antes, Durante, Después y Manual) y sub-tiempos de oficios.
     */
    public function recalcularHorarios(ReporteReunion $reporte): void
    {
        $horaBaseStr = $reporte->hora ?: '09:00:00';
        $horaBase = Carbon::parse($horaBaseStr);

        $bloques = ReporteReunionBloque::with('oficios')
            ->where('reporte_reunion_id', $reporte->id)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        // 1. Calcular primero bloques de tipo "durante" en cascada desde la hora de inicio
        $cursorDurante = $horaBase->copy();
        foreach ($bloques as $bloque) {
            if (($bloque->tipo_horario ?? ReporteReunionBloque::TIPO_DURANTE) !== ReporteReunionBloque::TIPO_DURANTE) {
                continue;
            }

            $inicio = $cursorDurante->copy();
            $fin = null;
            if ($bloque->duracion_minutos && $bloque->duracion_minutos > 0) {
                $fin = $inicio->copy()->addMinutes($bloque->duracion_minutos);
                $cursorDurante = $fin->copy();
            }

            $bloque->update([
                'hora_inicio' => $inicio->format('H:i:s'),
                'hora_fin' => $fin?->format('H:i:s'),
            ]);
        }

        // 2. Calcular bloques de tipo "despues" en cascada desde el fin del programa principal
        $cursorDespues = $cursorDurante->copy();
        foreach ($bloques as $bloque) {
            if ($bloque->tipo_horario !== ReporteReunionBloque::TIPO_DESPUES) {
                continue;
            }

            $inicio = $cursorDespues->copy();
            $fin = null;
            if ($bloque->duracion_minutos && $bloque->duracion_minutos > 0) {
                $fin = $inicio->copy()->addMinutes($bloque->duracion_minutos);
                $cursorDespues = $fin->copy();
            }

            $bloque->update([
                'hora_inicio' => $inicio->format('H:i:s'),
                'hora_fin' => $fin?->format('H:i:s'),
            ]);
        }

        // 3. Calcular bloques de tipo "antes" respecto a la hora de inicio de la reunión
        foreach ($bloques as $bloque) {
            if ($bloque->tipo_horario !== ReporteReunionBloque::TIPO_ANTES) {
                continue;
            }

            $minutosAntes = $bloque->minutos_antes ?? $bloque->duracion_minutos ?? 0;
            $inicio = $horaBase->copy()->subMinutes($minutosAntes);
            $fin = ($bloque->duracion_minutos && $bloque->duracion_minutos > 0)
                ? $inicio->copy()->addMinutes($bloque->duracion_minutos)
                : $horaBase->copy();

            $bloque->update([
                'hora_inicio' => $inicio->format('H:i:s'),
                'hora_fin' => $fin->format('H:i:s'),
            ]);
        }

        // 4. Calcular sub-horarios de oficios que tengan duracion_minutos definida
        $bloquesActualizados = ReporteReunionBloque::with('oficios')
            ->where('reporte_reunion_id', $reporte->id)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        foreach ($bloquesActualizados as $bloque) {
            if (! $bloque->hora_inicio) {
                continue;
            }

            $cursorOficio = Carbon::parse($bloque->hora_inicio);
            foreach ($bloque->oficios as $oficio) {
                if ($oficio->duracion_minutos && $oficio->duracion_minutos > 0) {
                    $oInicio = $cursorOficio->copy();
                    $oFin = $oInicio->copy()->addMinutes($oficio->duracion_minutos);
                    $cursorOficio = $oFin->copy();

                    $oficio->update([
                        'hora_inicio' => $oInicio->format('H:i:s'),
                        'hora_fin' => $oFin->format('H:i:s'),
                    ]);
                }
            }
        }
    }

    /**
     * Calcula resumen de horarios de la reunión (inicio, fin programa y fin total).
     *
     * @return array{inicio: string, fin_programa: ?string, fin_total: ?string, duracion_programa_min: int}
     */
    public function resumenTiempos(ReporteReunion $reporte): array
    {
        $bloques = $reporte->bloquesEstructura()->get();

        $duracionPrograma = (int) $bloques
            ->where('tipo_horario', ReporteReunionBloque::TIPO_DURANTE)
            ->sum('duracion_minutos');

        $finPrograma = $bloques
            ->where('tipo_horario', ReporteReunionBloque::TIPO_DURANTE)
            ->whereNotNull('hora_fin')
            ->last()?->hora_fin;

        $finDespues = $bloques
            ->where('tipo_horario', ReporteReunionBloque::TIPO_DESPUES)
            ->whereNotNull('hora_fin')
            ->last()?->hora_fin;

        $inicio = $reporte->hora ? substr((string) $reporte->hora, 0, 5) : '--:--';

        return [
            'inicio' => $inicio,
            'fin_programa' => $finPrograma ? substr((string) $finPrograma, 0, 5) : null,
            'fin_total' => $finDespues ? substr((string) $finDespues, 0, 5) : ($finPrograma ? substr((string) $finPrograma, 0, 5) : null),
            'duracion_programa_min' => $duracionPrograma,
        ];
    }

    /**
     * Detecta si un usuario ya tiene otro servicio en el mismo reporte o en otro reporte el mismo día y hora.
     *
     * @return array<int, string>
     */
    public function detectarConflictosUsuario(
        ReporteReunion $reporte,
        int $userId,
        ?int $excluirOficioId = null
    ): array {
        $conflictos = [];

        // 1. Verificar otros oficios en el mismo reporte de reunión (agrupado en un solo mensaje)
        $mismoReporte = ReporteReunionServidor::with('oficio.bloque')
            ->where('reporte_reunion_id', $reporte->id)
            ->where('user_id', $userId)
            ->when($excluirOficioId !== null, fn ($q) => $q->where('reporte_reunion_oficio_id', '!=', $excluirOficioId))
            ->where('estado', '!=', ReporteReunionServidor::ESTADO_RECHAZADO)
            ->get();

        if ($mismoReporte->isNotEmpty()) {
            $listaServicios = $mismoReporte->map(function (ReporteReunionServidor $asignacion): string {
                $nombreOficio = $asignacion->oficio?->nombre ?? 'Otro oficio';
                $nombreBloque = $asignacion->oficio?->bloque?->nombre ?? '';

                return $nombreBloque !== '' ? "{$nombreOficio} ({$nombreBloque})" : $nombreOficio;
            })->implode(', ');

            $conflictos[] = "También tiene asignado en esta misma reunión: {$listaServicios}.";
        }

        // 2. Verificar cruce de horario con otros reportes en la misma fecha y hora (agrupado)
        if ($reporte->fecha && $reporte->hora) {
            $otrosReportes = ReporteReunionServidor::with(['reporteReunion.reunion', 'oficio'])
                ->where('reporte_reunion_id', '!=', $reporte->id)
                ->where('user_id', $userId)
                ->where('estado', '!=', ReporteReunionServidor::ESTADO_RECHAZADO)
                ->whereHas('reporteReunion', function ($q) use ($reporte): void {
                    $q->whereDate('fecha', $reporte->fecha)
                        ->where('hora', $reporte->hora);
                })
                ->get();

            if ($otrosReportes->isNotEmpty()) {
                $listaCruces = $otrosReportes->map(function (ReporteReunionServidor $cruce): string {
                    $nombreReunion = $cruce->reporteReunion?->reunion?->nombre ?? 'Otra reunión';
                    $nombreOficio = $cruce->oficio?->nombre ?? 'Servicio';

                    return "{$nombreOficio} en {$nombreReunion}";
                })->implode(', ');

                $conflictos[] = "Cruce de horario ({$reporte->hora}): también sirve como {$listaCruces}.";
            }
        }

        return $conflictos;
    }

    /**
     * Despacha la notificación interna y Web Push de nuevo servicio asignado mediante NotificacionService.
     */
    public function notificarAsignacionServidor(ReporteReunionServidor $asignacion, bool $enviarCorreo = false): bool
    {
        $asignacion->loadMissing(['user', 'oficio.bloque', 'reporteReunion.reunion']);
        $usuario = $asignacion->user;
        if (! $usuario) {
            return false;
        }

        $reporte = $asignacion->reporteReunion;
        $permiteConfirmacion = $this->permiteConfirmacion();
        $nombreReunion = $reporte?->reunion?->nombre ?? 'Reunión';
        $fechaTexto = $reporte?->fecha ? " ({$reporte->fecha})" : '';
        $horarioEfectivo = $asignacion->rangoHorarioEfectivo();
        $horarioTexto = $horarioEfectivo ? " [{$horarioEfectivo}]" : '';
        $nombreOficio = $asignacion->oficio?->nombre ?? 'Servicio';
        $nombreBloque = trim((string) ($asignacion->oficio?->bloque?->nombre ?? ''));
        $detalleOficio = $nombreBloque !== '' ? "\"{$nombreOficio}\" ({$nombreBloque})" : "\"{$nombreOficio}\"";

        $mensaje = $permiteConfirmacion
            ? "Tienes un nuevo servicio asignado: {$detalleOficio} en {$nombreReunion}{$fechaTexto}{$horarioTexto}. Por favor confirma tu disponibilidad."
            : "Tienes un nuevo servicio programado: {$detalleOficio} en {$nombreReunion}{$fechaTexto}{$horarioTexto}.";

        // 1. Despachar notificación en bandeja + Web Push mediante el catálogo centralizado
        try {
            NotificacionService::dispatch(
                TipoNotificacion::SERVICIO_REUNION_ASIGNADO,
                [
                    'mensaje' => $mensaje,
                    'icono' => 'ti-calendar-check',
                    'color' => $permiteConfirmacion ? 'warning' : 'primary',
                    'url' => route('reporteReunion.misServicios', [], false),
                ],
                auth()->user(),
                $usuario
            );
        } catch (Throwable $e) {
            Log::error('Error disparando notificación reunion_servidor_asignado: '.$e->getMessage());
        }

        // 2. Correo electrónico en cola cuando se confirma la estructura y tiene email válido
        if ($enviarCorreo && ! empty($usuario->email) && filter_var($usuario->email, FILTER_VALIDATE_EMAIL)) {
            Mail::to($usuario->email)->queue(new AsignacionServidorReunionMail($asignacion, $permiteConfirmacion));
        }

        return true;
    }

    /**
     * Confirma la estructura de la reunión y notifica únicamente a los servidores aún no notificados.
     */
    public function confirmarYNotificar(ReporteReunion $reporte): int
    {
        $reporte->loadMissing('reunion');

        if (! $reporte->estructura_servidores_confirmada) {
            $reporte->update([
                'estructura_servidores_confirmada' => true,
                'estructura_confirmada_at' => now(),
            ]);
        }

        $pendientesNotificar = ReporteReunionServidor::with(['user', 'oficio.bloque', 'reporteReunion.reunion'])
            ->where('reporte_reunion_id', $reporte->id)
            ->whereNull('notificado_at')
            ->get();

        $enviados = 0;

        foreach ($pendientesNotificar as $asignacion) {
            if (! $this->notificarAsignacionServidor($asignacion, true)) {
                continue;
            }

            $asignacion->update(['notificado_at' => now()]);
            $enviados++;
        }

        return $enviados;
    }

    public function reunionYaPaso(ReporteReunionServidor $asignacion): bool
    {
        $fecha = $asignacion->reporteReunion?->fecha;

        return $fecha !== null && $fecha < now()->toDateString();
    }

    public function responderAsignacion(
        ReporteReunionServidor $asignacion,
        string $nuevoEstado,
        ?string $motivoRechazo = null
    ): void {
        if (! in_array($nuevoEstado, [ReporteReunionServidor::ESTADO_CONFIRMADO, ReporteReunionServidor::ESTADO_RECHAZADO], true)) {
            return;
        }

        $asignacion->loadMissing(['user', 'oficio.bloque', 'reporteReunion.reunion', 'asignadoPor']);
        $estadoAnterior = $asignacion->estado;

        $asignacion->update([
            'estado' => $nuevoEstado,
            'motivo_rechazo' => $nuevoEstado === ReporteReunionServidor::ESTADO_RECHAZADO
                ? (trim((string) $motivoRechazo) !== '' ? trim((string) $motivoRechazo) : null)
                : null,
            'respondido_at' => now(),
        ]);

        if (! $asignacion->asignadoPor) {
            return;
        }

        $nombreServidor = $asignacion->user?->nombre(3) ?? 'Un servidor';
        $nombreOficio = $asignacion->oficio?->nombre ?? 'servicio';
        $nombreReunion = $asignacion->reporteReunion?->reunion?->nombre ?? 'la reunión';

        // 1. Notificar al coordinador si el servidor rechazó la solicitud
        if ($nuevoEstado === ReporteReunionServidor::ESTADO_RECHAZADO) {
            $motivoTexto = $asignacion->motivo_rechazo ? " Motivo: {$asignacion->motivo_rechazo}" : '';

            $asignacion->asignadoPor->notify(new NotificacionGeneral([
                'titulo' => 'Servidor rechazó asignación',
                'mensaje' => "{$nombreServidor} indicó que no puede cubrir \"{$nombreOficio}\" en {$nombreReunion} ({$asignacion->reporteReunion?->fecha}).{$motivoTexto}",
                'icono' => 'ti-alert-triangle',
                'color' => 'danger',
                'url' => route('reporteReunion.añadirServidores', $asignacion->reporte_reunion_id),
            ]));
        }

        // 2. Notificar al coordinador si había rechazado antes y cambió a confirmado
        if ($estadoAnterior === ReporteReunionServidor::ESTADO_RECHAZADO && $nuevoEstado === ReporteReunionServidor::ESTADO_CONFIRMADO) {
            $asignacion->asignadoPor->notify(new NotificacionGeneral([
                'titulo' => 'Servidor confirmó cambio de respuesta',
                'mensaje' => "{$nombreServidor} actualizó su respuesta y confirmó que sí cubrirá \"{$nombreOficio}\" en {$nombreReunion} ({$asignacion->reporteReunion?->fecha}).",
                'icono' => 'ti-check',
                'color' => 'success',
                'url' => route('reporteReunion.añadirServidores', $asignacion->reporte_reunion_id),
            ]));
        }
    }
}
