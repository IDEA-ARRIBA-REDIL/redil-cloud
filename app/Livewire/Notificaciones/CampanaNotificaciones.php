<?php

namespace App\Livewire\Notificaciones;

use App\Traits\ConsultaNotificaciones;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

class CampanaNotificaciones extends Component
{
    use ConsultaNotificaciones;

    public int $conteoNoLeidas = 0;

    public $notificaciones = [];

    public bool $mostrarDropdown = false;

    /**
     * Carga inicial: conteo + últimas notificaciones.
     */
    public function mount(): void
    {
        $this->actualizarConteo();
    }

    /**
     * Refresca las notificaciones visibles y la insignia en cada consulta periódica.
     */
    #[On('notificaciones-actualizadas')]
    public function actualizarConteo(): void
    {
        $this->conteoNoLeidas = $this->notificacionesVigentes()->unread()->count();
        $this->cargarNotificaciones();

        $this->dispatch('AppBadgeUpdated', count: $this->conteoNoLeidas);
    }

    /**
     * Carga las últimas 10 notificaciones para el dropdown.
     */
    public function cargarNotificaciones(): void
    {
        $this->notificaciones = $this->notificacionesVigentes()
            ->take(10)
            ->get()
            ->map(function ($notificacion) {
                return [
                    'id' => $notificacion->id,
                    'titulo' => $notificacion->data['titulo'] ?? 'Notificación',
                    'mensaje' => $notificacion->data['mensaje'] ?? '',
                    'icono' => $notificacion->data['icono'] ?? 'ti-bell',
                    'color' => $notificacion->data['color'] ?? 'primary',
                    'url' => $notificacion->data['url'] ?? null,
                    'leida' => $notificacion->read_at !== null,
                    'tiempo' => $notificacion->created_at->diffForHumans(),
                ];
            })
            ->toArray();
    }

    /**
     * Marca una notificación individual como leída.
     */
    public function marcarComoLeida(string $id): void
    {
        if (! Str::isUuid($id)) {
            return;
        }

        $notificacion = $this->notificacionesVigentes()->find($id);
        $notificacion?->markAsRead();
        $this->actualizarConteo();
        $this->dispatch('notificaciones-actualizadas')->to(ListaNotificaciones::class);

        $url = $notificacion?->data['url'] ?? null;
        if ($url) {
            $this->redirect($url);
        }
    }

    /**
     * Marca todas las notificaciones como leídas.
     */
    public function marcarTodasComoLeidas(): void
    {
        $this->notificacionesVigentes()->unread()->update(['read_at' => now()]);
        $this->actualizarConteo();
        $this->dispatch('notificaciones-actualizadas')->to(ListaNotificaciones::class);
    }

    /**
     * Se ejecuta cada vez que se abre el dropdown para refrescar.
     */
    public function abrirDropdown(): void
    {
        $this->actualizarConteo();
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.notificaciones.campana-notificaciones');
    }
}
