<?php

namespace App\Http\Controllers;

use App\Models\Iglesia;
use App\Models\ReporteReunion;
use App\Models\ReporteReunionBloque;
use App\Models\ReporteReunionServidor;
use App\Services\ServicioServidoresReunion;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ServidorReunionController extends Controller
{
    public function __construct(
        private readonly ServicioServidoresReunion $servicioServidores,
    ) {}

    public function misServicios(): View
    {
        return view('contenido.paginas.reporte-reuniones.mis-servicios');
    }

    public function croquisPdf(ReporteReunion $reporteReunion): Response
    {
        $usuario = auth()->user();
        $rolActivo = $usuario?->roles()->wherePivot('activo', true)->first();

        $esCoordinador = $rolActivo !== null && (
            $rolActivo->hasPermissionTo('reporte_reuniones.opcion_anadir_servidores_reporte_reunion')
            || $rolActivo->hasPermissionTo('reporte_reuniones.opcion_descargar_informe_servidores_reporte_reunion')
        );

        $esServidorAsignado = $usuario !== null && ReporteReunionServidor::where('reporte_reunion_id', $reporteReunion->id)
            ->where('user_id', $usuario->id)
            ->whereNotNull('notificado_at')
            ->where('estado', '!=', ReporteReunionServidor::ESTADO_RECHAZADO)
            ->exists();

        abort_unless($esCoordinador || $esServidorAsignado, 403, 'No tienes permiso para descargar el croquis de esta reunión.');

        $reporteReunion->loadMissing('reunion');
        $bloques = ReporteReunionBloque::with(['oficios.servidores.user'])
            ->where('reporte_reunion_id', $reporteReunion->id)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $resumenTiempos = $this->servicioServidores->resumenTiempos($reporteReunion);
        $iglesia = Iglesia::first();

        $gruposMomento = [
            'Antes de la reunión' => $bloques->where('tipo_horario', ReporteReunionBloque::TIPO_ANTES),
            'Durante la reunión (Minuto a Minuto)' => $bloques->where('tipo_horario', ReporteReunionBloque::TIPO_DURANTE),
            'Después de la reunión' => $bloques->where('tipo_horario', ReporteReunionBloque::TIPO_DESPUES),
            'Equipos paralelos / Horario manual' => $bloques->where('tipo_horario', ReporteReunionBloque::TIPO_MANUAL),
        ];

        $pdf = Pdf::loadView('contenido.paginas.reporte-reuniones.croquis-pdf', [
            'reporteReunion' => $reporteReunion,
            'gruposMomento' => $gruposMomento,
            'resumenTiempos' => $resumenTiempos,
            'iglesia' => $iglesia,
            'esCoordinador' => $esCoordinador,
            'usuarioActualId' => $usuario?->id,
            'permiteConfirmacion' => $this->servicioServidores->permiteConfirmacion(),
        ])->setPaper('letter', 'portrait');

        $nombreArchivo = 'croquis-reunion-'.$reporteReunion->id.'-'.($reporteReunion->fecha ?? now()->format('Y-m-d')).'.pdf';

        return $pdf->stream($nombreArchivo);
    }

    public function confirmar(string $token): View
    {
        $asignacion = ReporteReunionServidor::with(['user', 'oficio.bloque', 'reporteReunion.reunion'])
            ->where('token_respuesta', $token)
            ->firstOrFail();

        if (! $this->servicioServidores->permiteConfirmacion()) {
            return $this->renderVista($asignacion, 'deshabilitado');
        }

        if ($this->servicioServidores->reunionYaPaso($asignacion)) {
            return $this->renderVista($asignacion, 'reunion_pasada');
        }

        // 1. Si ya se había gestionado antes, no sobrescribir automáticamente
        if ($asignacion->respondido_at !== null || $asignacion->estado !== ReporteReunionServidor::ESTADO_PENDIENTE) {
            $modo = $asignacion->estado === ReporteReunionServidor::ESTADO_CONFIRMADO
                ? 'ya_confirmado'
                : 'confirmar_cambio_a_confirmado';

            return $this->renderVista($asignacion, $modo);
        }

        $this->servicioServidores->responderAsignacion($asignacion, ReporteReunionServidor::ESTADO_CONFIRMADO);

        return $this->renderVista(
            $asignacion->fresh(['user', 'oficio.bloque', 'reporteReunion.reunion']),
            'confirmado'
        );
    }

    public function confirmarCambio(string $token): View
    {
        $asignacion = ReporteReunionServidor::with(['user', 'oficio.bloque', 'reporteReunion.reunion'])
            ->where('token_respuesta', $token)
            ->firstOrFail();

        if (! $this->servicioServidores->permiteConfirmacion()) {
            return $this->renderVista($asignacion, 'deshabilitado');
        }

        if ($this->servicioServidores->reunionYaPaso($asignacion)) {
            return $this->renderVista($asignacion, 'reunion_pasada');
        }

        $this->servicioServidores->responderAsignacion($asignacion, ReporteReunionServidor::ESTADO_CONFIRMADO);

        return $this->renderVista(
            $asignacion->fresh(['user', 'oficio.bloque', 'reporteReunion.reunion']),
            'confirmado'
        );
    }

    public function mostrarFormularioRechazo(string $token): View
    {
        $asignacion = ReporteReunionServidor::with(['user', 'oficio.bloque', 'reporteReunion.reunion'])
            ->where('token_respuesta', $token)
            ->firstOrFail();

        if (! $this->servicioServidores->permiteConfirmacion()) {
            return $this->renderVista($asignacion, 'deshabilitado');
        }

        if ($this->servicioServidores->reunionYaPaso($asignacion)) {
            return $this->renderVista($asignacion, 'reunion_pasada');
        }

        if ($asignacion->respondido_at !== null || $asignacion->estado !== ReporteReunionServidor::ESTADO_PENDIENTE) {
            $modo = $asignacion->estado === ReporteReunionServidor::ESTADO_RECHAZADO
                ? 'ya_rechazado'
                : 'confirmar_cambio_a_rechazado';

            return $this->renderVista($asignacion, $modo);
        }

        return $this->renderVista($asignacion, 'formulario_rechazo');
    }

    public function rechazar(Request $request, string $token): View
    {
        $asignacion = ReporteReunionServidor::with(['user', 'oficio.bloque', 'reporteReunion.reunion'])
            ->where('token_respuesta', $token)
            ->firstOrFail();

        if (! $this->servicioServidores->permiteConfirmacion()) {
            return $this->renderVista($asignacion, 'deshabilitado');
        }

        if ($this->servicioServidores->reunionYaPaso($asignacion)) {
            return $this->renderVista($asignacion, 'reunion_pasada');
        }

        $validated = $request->validate([
            'motivo_rechazo' => ['nullable', 'string', 'max:500'],
        ]);

        $this->servicioServidores->responderAsignacion(
            $asignacion,
            ReporteReunionServidor::ESTADO_RECHAZADO,
            $validated['motivo_rechazo'] ?? null
        );

        return $this->renderVista(
            $asignacion->fresh(['user', 'oficio.bloque', 'reporteReunion.reunion']),
            'rechazado'
        );
    }

    private function renderVista(ReporteReunionServidor $asignacion, string $modo): View
    {
        return view('contenido.paginas.reporte-reuniones.respuesta-servidor', [
            'asignacion' => $asignacion,
            'modo' => $modo,
        ]);
    }
}
