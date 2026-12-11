<?php

namespace App\Livewire\ReporteReuniones;

use App\Models\ReporteReunionServidor;
use App\Services\ServicioServidoresReunion;
use Illuminate\View\View;
use Livewire\Component;

class WidgetMisServicios extends Component
{
    public string $claseColumnas = 'col-12 mt-3';

    public ?int $rechazandoId = null;

    public string $motivoRechazo = '';

    public function confirmar(int $asignacionId, ServicioServidoresReunion $servicio, bool $forzarCambio = false): void
    {
        if (! $servicio->permiteConfirmacion()) {
            return;
        }

        $asignacion = ReporteReunionServidor::with('reporteReunion')
            ->where('user_id', auth()->id())
            ->findOrFail($asignacionId);

        if ($servicio->reunionYaPaso($asignacion)) {
            $this->dispatch('msn', msnIcono: 'warning', msnTitulo: 'Reunión finalizada', msnTexto: 'No es posible modificar una reunión que ya pasó.');

            return;
        }

        if ($asignacion->estado === ReporteReunionServidor::ESTADO_CONFIRMADO) {
            $this->rechazandoId = null;
            $this->dispatch('msn', msnIcono: 'info', msnTitulo: 'Ya confirmado', msnTexto: 'Este servicio ya había sido confirmado anteriormente.');

            return;
        }

        if ($asignacion->estado === ReporteReunionServidor::ESTADO_RECHAZADO && ! $forzarCambio) {
            $this->dispatch('solicitarConfirmacionCambio', id: $asignacionId);

            return;
        }

        $servicio->responderAsignacion($asignacion, ReporteReunionServidor::ESTADO_CONFIRMADO);
        $this->rechazandoId = null;
        $this->motivoRechazo = '';
    }

    public function iniciarRechazo(int $asignacionId, ServicioServidoresReunion $servicio): void
    {
        $asignacion = ReporteReunionServidor::with('reporteReunion')
            ->where('user_id', auth()->id())
            ->findOrFail($asignacionId);

        if ($servicio->reunionYaPaso($asignacion)) {
            $this->rechazandoId = null;
            $this->dispatch('msn', msnIcono: 'warning', msnTitulo: 'Reunión finalizada', msnTexto: 'No es posible modificar una reunión que ya pasó.');

            return;
        }

        if ($asignacion->estado === ReporteReunionServidor::ESTADO_RECHAZADO) {
            $this->rechazandoId = null;
            $this->dispatch('msn', msnIcono: 'info', msnTitulo: 'Solicitud ya fue rechazada', msnTexto: 'Esta solicitud ya fue rechazada anteriormente.');

            return;
        }

        $this->rechazandoId = $this->rechazandoId === $asignacionId ? null : $asignacionId;
        $this->motivoRechazo = '';
    }

    public function rechazar(int $asignacionId, ServicioServidoresReunion $servicio): void
    {
        if (! $servicio->permiteConfirmacion()) {
            return;
        }

        $this->validate([
            'motivoRechazo' => ['nullable', 'string', 'max:500'],
        ]);

        $asignacion = ReporteReunionServidor::with('reporteReunion')
            ->where('user_id', auth()->id())
            ->findOrFail($asignacionId);

        if ($asignacion->estado === ReporteReunionServidor::ESTADO_RECHAZADO) {
            $this->rechazandoId = null;
            $this->motivoRechazo = '';
            $this->dispatch('msn', msnIcono: 'info', msnTitulo: 'Solicitud ya fue rechazada', msnTexto: 'Esta solicitud ya había sido rechazada anteriormente.');

            return;
        }

        $servicio->responderAsignacion(
            $asignacion,
            ReporteReunionServidor::ESTADO_RECHAZADO,
            $this->motivoRechazo
        );

        $this->rechazandoId = null;
        $this->motivoRechazo = '';
    }

    public function render(ServicioServidoresReunion $servicio): View
    {
        $userId = auth()->id();

        $servicios = $userId
            ? ReporteReunionServidor::with(['oficio.bloque', 'reporteReunion.reunion'])
                ->where('user_id', $userId)
                ->whereNotNull('notificado_at')
                ->whereHas('reporteReunion', function ($q): void {
                    $q->whereDate('fecha', '>=', now()->toDateString());
                })
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('livewire.reporte-reuniones.widget-mis-servicios', [
            'servicios' => $servicios,
            'permiteConfirmacion' => $servicio->permiteConfirmacion(),
        ]);
    }
}
