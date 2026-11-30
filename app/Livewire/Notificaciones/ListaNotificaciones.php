<?php

namespace App\Livewire\Notificaciones;

use App\Traits\ConsultaNotificaciones;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[On('notificaciones-actualizadas')]
class ListaNotificaciones extends Component
{
    use ConsultaNotificaciones, WithPagination;

    public string $filtro = 'todas';

    /**
     * Cambia el filtro activo y reinicia la paginación.
     */
    public function cambiarFiltro(string $filtro): void
    {
        $this->filtro = $filtro;
        $this->resetPage();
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

        if ($notificacion) {
            $notificacion->markAsRead();
            $this->dispatch('notificaciones-actualizadas')->to(CampanaNotificaciones::class);

            // Si tiene URL, redirigir
            $url = $notificacion->data['url'] ?? null;
            if ($url) {
                $this->redirect($url);
            }
        }
    }

    /**
     * Marca todas como leídas.
     */
    public function marcarTodasComoLeidas(): void
    {
        $this->notificacionesVigentes()->unread()->update(['read_at' => now()]);
        $this->dispatch('notificaciones-actualizadas')->to(CampanaNotificaciones::class);
    }

    /**
     * Elimina una notificación individual.
     */
    public function eliminar(string $id): void
    {
        if (! Str::isUuid($id)) {
            return;
        }

        $this->notificacionesVigentes()->whereKey($id)->delete();
        $this->dispatch('notificaciones-actualizadas')->to(CampanaNotificaciones::class);
    }

    /**
     * Elimina todas las notificaciones leídas.
     */
    public function eliminarLeidas(): void
    {
        $this->notificacionesVigentes()->read()->delete();
        $this->dispatch('notificaciones-actualizadas')->to(CampanaNotificaciones::class);
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        $query = $this->notificacionesVigentes();

        if ($this->filtro === 'no-leidas') {
            $query->whereNull('read_at');
        } elseif ($this->filtro === 'leidas') {
            $query->whereNotNull('read_at');
        }

        $notificaciones = $query->paginate(15);
        $conteoNoLeidas = $this->notificacionesVigentes()->unread()->count();

        return view('livewire.notificaciones.lista-notificaciones', [
            'notificaciones' => $notificaciones,
            'conteoNoLeidas' => $conteoNoLeidas,
        ]);
    }
}
