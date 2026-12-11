<?php

namespace App\Livewire\ReporteReuniones;

use App\Models\ReporteReunionServidor;
use App\Services\ServicioServidoresReunion;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class MisServicios extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $periodo = 'proximos';

    public string $estadoFiltro = 'todos';

    public string $buscar = '';

    public ?int $rechazandoId = null;

    public string $motivoRechazo = '';

    public function updatedPeriodo(): void
    {
        $this->resetPage();
    }

    public function updatedEstadoFiltro(): void
    {
        $this->resetPage();
    }

    public function updatedBuscar(): void
    {
        $this->resetPage();
    }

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

        $this->dispatch('msn', msnIcono: 'success', msnTitulo: '¡Confirmado!', msnTexto: 'Tu asistencia al servicio quedó confirmada.');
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

        if ($servicio->reunionYaPaso($asignacion)) {
            $this->dispatch('msn', msnIcono: 'warning', msnTitulo: 'Reunión finalizada', msnTexto: 'No es posible modificar una reunión que ya pasó.');

            return;
        }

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

        $this->dispatch('msn', msnIcono: 'info', msnTitulo: 'Solicitud ya fue rechazada', msnTexto: 'Hemos notificado al coordinador para gestionar un reemplazo.');
    }

    public function render(ServicioServidoresReunion $servicio): View
    {
        $permiteConfirmacion = $servicio->permiteConfirmacion();
        $hoy = now()->toDateString();

        $query = ReporteReunionServidor::with(['oficio.bloque', 'reporteReunion.reunion'])
            ->where('user_id', auth()->id())
            ->whereNotNull('notificado_at');

        if ($this->periodo === 'proximos') {
            $query->whereHas('reporteReunion', fn ($q) => $q->whereDate('fecha', '>=', $hoy));
        } elseif ($this->periodo === 'pasados') {
            $query->whereHas('reporteReunion', fn ($q) => $q->whereDate('fecha', '<', $hoy));
        }

        if ($permiteConfirmacion && $this->estadoFiltro !== 'todos') {
            $query->where('estado', $this->estadoFiltro);
        }

        if (trim($this->buscar) !== '') {
            $termino = trim($this->buscar);
            $query->where(function ($q) use ($termino): void {
                $q->whereHas('oficio', fn ($oq) => $oq->where('nombre', 'ILIKE', "%{$termino}%"))
                    ->orWhereHas('oficio.bloque', fn ($bq) => $bq->where('nombre', 'ILIKE', "%{$termino}%"))
                    ->orWhereHas('reporteReunion.reunion', fn ($rq) => $rq->where('nombre', 'ILIKE', "%{$termino}%"));
            });
        }

        $servicios = $query->orderByDesc('id')->paginate(10);

        return view('livewire.reporte-reuniones.mis-servicios', [
            'servicios' => $servicios,
            'permiteConfirmacion' => $permiteConfirmacion,
            'hoy' => $hoy,
        ]);
    }
}
