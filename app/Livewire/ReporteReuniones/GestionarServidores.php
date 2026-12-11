<?php

namespace App\Livewire\ReporteReuniones;

use App\Helpers\Helpers;
use App\Models\PlantillaEstructuraReunion;
use App\Models\ReporteReunion;
use App\Models\ReporteReunionBloque;
use App\Models\ReporteReunionOficio;
use App\Models\ReporteReunionServidor;
use App\Models\User;
use App\Services\ServicioServidoresReunion;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;

class GestionarServidores extends Component
{
    public ReporteReunion $reporteReunion;

    public ?int $plantillaSeleccionadaId = null;

    public string $modoAplicarPlantilla = 'agregar';

    public ?int $reporteClonarId = null;

    public string $modoClonarReporte = 'reemplazar';

    // --- Offcanvas Bloque ---
    public ?int $bloqueFormId = null;

    public string $bloqueFormNombre = '';

    public string $bloqueFormTipoHorario = 'durante';

    public ?int $bloqueFormMinutosAntes = null;

    public ?int $bloqueFormDuracion = null;

    public string $bloqueFormHoraInicio = '';

    public string $bloqueFormHoraFin = '';

    public string $bloqueFormIndicaciones = '';

    // --- Offcanvas Oficio ---
    public ?int $oficioFormBloqueId = null;

    public ?int $oficioFormId = null;

    public string $oficioFormNombre = '';

    public int $oficioFormCantidad = 1;

    public ?int $oficioFormDuracion = null;

    public string $oficioFormHoraInicio = '';

    public string $oficioFormHoraFin = '';

    // --- Offcanvas Servidor ---
    public ?int $servidorFormId = null;

    public string $servidorFormNombreUsuario = '';

    public string $servidorFormNombreOficio = '';

    public string $servidorFormHoraInicio = '';

    public string $servidorFormHoraFin = '';

    public string $servidorFormIndicaciones = '';

    // --- Buscador de personas por oficio ---
    public ?int $oficioBuscandoId = null;

    public string $terminoBusquedaUsuario = '';

    /**
     * @var array<int, array<int, string>>
     */
    public array $alertasConflictoPorServidor = [];

    public function mount(ReporteReunion $reporteReunion): void
    {
        $this->reporteReunion = $reporteReunion->load('reunion');
    }

    public function abrirPlantillaOClonar(): void
    {
        $this->resetValidation();
        $this->dispatch('abrirOffcanvas', id: 'offcanvasPlantillaClonar');
    }

    public function aplicarPlantilla(ServicioServidoresReunion $servicio): void
    {
        $this->validate([
            'plantillaSeleccionadaId' => ['required', 'integer', 'exists:plantillas_estructura_reunion,id'],
        ], [
            'plantillaSeleccionadaId.required' => 'Selecciona una plantilla primero.',
        ]);

        $plantilla = PlantillaEstructuraReunion::with('bloques.oficios')->findOrFail($this->plantillaSeleccionadaId);
        $tieneBloques = $this->reporteReunion->bloquesEstructura()->exists();
        $modo = $tieneBloques ? $this->modoAplicarPlantilla : 'agregar';

        $servicio->aplicarPlantilla($this->reporteReunion, $plantilla, $modo);
        $this->reporteReunion->refresh();

        $this->dispatch('cerrarOffcanvas', id: 'offcanvasPlantillaClonar');
        $this->dispatch('msn', msnIcono: 'success', msnTitulo: '¡Plantilla aplicada!', msnTexto: 'La estructura y horarios se cargaron correctamente en la reunión.');
    }

    public function clonarDesdeReporte(ServicioServidoresReunion $servicio): void
    {
        $this->validate([
            'reporteClonarId' => ['required', 'integer', 'exists:reporte_reuniones,id'],
        ], [
            'reporteClonarId.required' => 'Selecciona un reporte anterior para clonar.',
        ]);

        $reporteOrigen = ReporteReunion::findOrFail($this->reporteClonarId);
        $tieneBloques = $this->reporteReunion->bloquesEstructura()->exists();
        $modo = $tieneBloques ? $this->modoClonarReporte : 'reemplazar';

        $servicio->clonarDesdeReporte($this->reporteReunion, $reporteOrigen, auth()->id(), $modo);
        $this->reporteReunion->refresh();

        $this->dispatch('cerrarOffcanvas', id: 'offcanvasPlantillaClonar');
        $this->dispatch('msn', msnIcono: 'success', msnTitulo: '¡Equipo clonado!', msnTexto: 'Se copiaron los bloques, oficios y servidores en borrador. Recuerda confirmar para notificar.');
    }

    // --- Métodos Offcanvas Bloque ---
    public function abrirCrearBloque(): void
    {
        $this->resetValidation();
        $this->bloqueFormId = null;
        $this->bloqueFormNombre = '';
        $this->bloqueFormTipoHorario = ReporteReunionBloque::TIPO_DURANTE;
        $this->bloqueFormMinutosAntes = null;
        $this->bloqueFormDuracion = null;
        $this->bloqueFormHoraInicio = '';
        $this->bloqueFormHoraFin = '';
        $this->bloqueFormIndicaciones = '';

        $this->dispatch('abrirOffcanvas', id: 'offcanvasBloqueReunion', focusId: 'inputBloqueFormNombre');
    }

    public function abrirEditarBloque(int $bloqueId): void
    {
        $this->resetValidation();
        $bloque = ReporteReunionBloque::where('reporte_reunion_id', $this->reporteReunion->id)
            ->findOrFail($bloqueId);

        $this->bloqueFormId = $bloque->id;
        $this->bloqueFormNombre = $bloque->nombre;
        $this->bloqueFormTipoHorario = $bloque->tipo_horario ?? ReporteReunionBloque::TIPO_DURANTE;
        $this->bloqueFormMinutosAntes = $bloque->minutos_antes;
        $this->bloqueFormDuracion = $bloque->duracion_minutos;
        $this->bloqueFormHoraInicio = $bloque->hora_inicio ? substr((string) $bloque->hora_inicio, 0, 5) : '';
        $this->bloqueFormHoraFin = $bloque->hora_fin ? substr((string) $bloque->hora_fin, 0, 5) : '';
        $this->bloqueFormIndicaciones = $bloque->indicaciones ?? '';

        $this->dispatch('abrirOffcanvas', id: 'offcanvasBloqueReunion', focusId: 'inputBloqueFormNombre');
    }

    public function guardarBloque(ServicioServidoresReunion $servicio): void
    {
        $this->validate([
            'bloqueFormNombre' => ['required', 'string', 'max:150'],
            'bloqueFormTipoHorario' => ['required', 'in:antes,durante,despues,manual'],
            'bloqueFormMinutosAntes' => ['nullable', 'integer', 'min:0', 'max:600'],
            'bloqueFormDuracion' => ['nullable', 'integer', 'min:1', 'max:600'],
            'bloqueFormIndicaciones' => ['nullable', 'string', 'max:2000'],
        ], [
            'bloqueFormNombre.required' => 'El nombre del bloque es obligatorio.',
        ]);

        $datos = [
            'nombre' => trim($this->bloqueFormNombre),
            'tipo_horario' => $this->bloqueFormTipoHorario,
            'minutos_antes' => $this->bloqueFormTipoHorario === 'antes' ? $this->bloqueFormMinutosAntes : null,
            'duracion_minutos' => $this->bloqueFormTipoHorario !== 'manual' ? $this->bloqueFormDuracion : null,
            'indicaciones' => trim($this->bloqueFormIndicaciones) !== '' ? trim($this->bloqueFormIndicaciones) : null,
        ];

        if ($this->bloqueFormTipoHorario === 'manual') {
            $datos['hora_inicio'] = $this->bloqueFormHoraInicio !== '' ? $this->bloqueFormHoraInicio : null;
            $datos['hora_fin'] = $this->bloqueFormHoraFin !== '' ? $this->bloqueFormHoraFin : null;
        }

        if ($this->bloqueFormId) {
            ReporteReunionBloque::where('reporte_reunion_id', $this->reporteReunion->id)
                ->where('id', $this->bloqueFormId)
                ->update($datos);
        } else {
            $ultimoOrden = (int) $this->reporteReunion->bloquesEstructura()->max('orden');
            ReporteReunionBloque::create(array_merge($datos, [
                'reporte_reunion_id' => $this->reporteReunion->id,
                'orden' => $ultimoOrden + 1,
            ]));
        }

        $servicio->recalcularHorarios($this->reporteReunion);

        $this->dispatch('cerrarOffcanvas', id: 'offcanvasBloqueReunion');
    }

    public function moverBloque(int $bloqueId, string $direccion, ServicioServidoresReunion $servicio): void
    {
        $bloques = ReporteReunionBloque::where('reporte_reunion_id', $this->reporteReunion->id)
            ->orderBy('orden')
            ->orderBy('id')
            ->get()
            ->values();

        $indiceActual = $bloques->search(fn ($b) => $b->id === $bloqueId);
        if ($indiceActual === false) {
            return;
        }

        $indiceDestino = $direccion === 'arriba' ? $indiceActual - 1 : $indiceActual + 1;
        if (! isset($bloques[$indiceDestino])) {
            return;
        }

        $actual = $bloques[$indiceActual];
        $destino = $bloques[$indiceDestino];

        $ordenTemp = $actual->orden;
        $actual->update(['orden' => $destino->orden]);
        $destino->update(['orden' => $ordenTemp]);

        $servicio->recalcularHorarios($this->reporteReunion);
    }

    public function eliminarBloque(int $bloqueId, ServicioServidoresReunion $servicio): void
    {
        ReporteReunionBloque::where('reporte_reunion_id', $this->reporteReunion->id)
            ->where('id', $bloqueId)
            ->delete();

        $servicio->recalcularHorarios($this->reporteReunion);

        $this->dispatch('msn', msnIcono: 'success', msnTitulo: '¡Eliminado!', msnTexto: 'Bloque eliminado de esta reunión.');
    }

    // --- Métodos Offcanvas Oficio ---
    public function abrirCrearOficio(int $bloqueId): void
    {
        $this->resetValidation();
        $bloque = ReporteReunionBloque::where('reporte_reunion_id', $this->reporteReunion->id)
            ->findOrFail($bloqueId);

        $this->oficioFormBloqueId = $bloque->id;
        $this->oficioFormId = null;
        $this->oficioFormNombre = '';
        $this->oficioFormCantidad = 1;
        $this->oficioFormDuracion = null;
        $this->oficioFormHoraInicio = '';
        $this->oficioFormHoraFin = '';

        $this->dispatch('abrirOffcanvas', id: 'offcanvasOficioReunion', focusId: 'inputOficioFormNombre');
    }

    public function abrirEditarOficio(int $oficioId): void
    {
        $this->resetValidation();
        $oficio = ReporteReunionOficio::whereHas('bloque', fn ($q) => $q->where('reporte_reunion_id', $this->reporteReunion->id))
            ->findOrFail($oficioId);

        $this->oficioFormBloqueId = $oficio->reporte_reunion_bloque_id;
        $this->oficioFormId = $oficio->id;
        $this->oficioFormNombre = $oficio->nombre;
        $this->oficioFormCantidad = (int) $oficio->cantidad_sugerida;
        $this->oficioFormDuracion = $oficio->duracion_minutos;
        $this->oficioFormHoraInicio = $oficio->hora_inicio ? substr((string) $oficio->hora_inicio, 0, 5) : '';
        $this->oficioFormHoraFin = $oficio->hora_fin ? substr((string) $oficio->hora_fin, 0, 5) : '';

        $this->dispatch('abrirOffcanvas', id: 'offcanvasOficioReunion', focusId: 'inputOficioFormNombre');
    }

    public function guardarOficio(ServicioServidoresReunion $servicio, bool $anadirOtro = false): void
    {
        $this->validate([
            'oficioFormNombre' => ['required', 'string', 'max:150'],
            'oficioFormCantidad' => ['required', 'integer', 'min:1', 'max:100'],
            'oficioFormDuracion' => ['nullable', 'integer', 'min:1', 'max:600'],
        ], [
            'oficioFormNombre.required' => 'El nombre del oficio es obligatorio.',
        ]);

        if ($this->oficioFormId) {
            $oficio = ReporteReunionOficio::whereHas('bloque', fn ($q) => $q->where('reporte_reunion_id', $this->reporteReunion->id))
                ->findOrFail($this->oficioFormId);

            $oficio->update([
                'nombre' => trim($this->oficioFormNombre),
                'cantidad_sugerida' => $this->oficioFormCantidad,
                'duracion_minutos' => $this->oficioFormDuracion ?: null,
                'hora_inicio' => (! $this->oficioFormDuracion && $this->oficioFormHoraInicio !== '') ? $this->oficioFormHoraInicio : null,
                'hora_fin' => (! $this->oficioFormDuracion && $this->oficioFormHoraFin !== '') ? $this->oficioFormHoraFin : null,
            ]);
        } else {
            $bloque = ReporteReunionBloque::where('reporte_reunion_id', $this->reporteReunion->id)
                ->findOrFail($this->oficioFormBloqueId);

            $ultimoOrden = (int) $bloque->oficios()->max('orden');

            ReporteReunionOficio::create([
                'reporte_reunion_bloque_id' => $bloque->id,
                'nombre' => trim($this->oficioFormNombre),
                'cantidad_sugerida' => $this->oficioFormCantidad,
                'duracion_minutos' => $this->oficioFormDuracion ?: null,
                'hora_inicio' => (! $this->oficioFormDuracion && $this->oficioFormHoraInicio !== '') ? $this->oficioFormHoraInicio : null,
                'hora_fin' => (! $this->oficioFormDuracion && $this->oficioFormHoraFin !== '') ? $this->oficioFormHoraFin : null,
                'orden' => $ultimoOrden + 1,
            ]);
        }

        $servicio->recalcularHorarios($this->reporteReunion);

        if ($anadirOtro && ! $this->oficioFormId) {
            $this->oficioFormNombre = '';
            $this->oficioFormCantidad = 1;
            $this->oficioFormDuracion = null;
            $this->oficioFormHoraInicio = '';
            $this->oficioFormHoraFin = '';
            $this->dispatch('enfocarElemento', id: 'inputOficioFormNombre');
        } else {
            $this->dispatch('cerrarOffcanvas', id: 'offcanvasOficioReunion');
        }
    }

    public function eliminarOficio(int $oficioId, ServicioServidoresReunion $servicio): void
    {
        $oficio = ReporteReunionOficio::whereHas('bloque', fn ($q) => $q->where('reporte_reunion_id', $this->reporteReunion->id))
            ->findOrFail($oficioId);

        $oficio->delete();
        $servicio->recalcularHorarios($this->reporteReunion);
    }

    // --- Asignación de personas ---
    public function abrirBuscadorOficio(int $oficioId): void
    {
        $this->oficioBuscandoId = $this->oficioBuscandoId === $oficioId ? null : $oficioId;
        $this->terminoBusquedaUsuario = '';
    }

    public function asignarUsuarioAOficio(int $oficioId, int $userId, ServicioServidoresReunion $servicio): void
    {
        $oficio = ReporteReunionOficio::whereHas('bloque', fn ($q) => $q->where('reporte_reunion_id', $this->reporteReunion->id))
            ->findOrFail($oficioId);

        $yaExiste = ReporteReunionServidor::where('reporte_reunion_oficio_id', $oficio->id)
            ->where('user_id', $userId)
            ->exists();

        if ($yaExiste) {
            $this->dispatch('msn', msnIcono: 'info', msnTitulo: 'Ya asignado', msnTexto: 'Esta persona ya está asignada a este oficio.');

            return;
        }

        $conflictos = $servicio->detectarConflictosUsuario($this->reporteReunion, $userId, $oficio->id);

        $servidor = ReporteReunionServidor::create([
            'reporte_reunion_id' => $this->reporteReunion->id,
            'reporte_reunion_oficio_id' => $oficio->id,
            'user_id' => $userId,
            'estado' => $servicio->estadoInicialSegunConfiguracion(),
            'asignado_por' => auth()->id(),
            'notificado_at' => null,
            'respondido_at' => null,
        ]);

        // 1. Disparar notificación Push al instante de asignar, dejando pendiente la confirmación formal de cambios
        $servicio->notificarAsignacionServidor($servidor, false);

        if (! empty($conflictos)) {
            $this->alertasConflictoPorServidor[$servidor->id] = $conflictos;
        }

        $this->terminoBusquedaUsuario = '';
    }

    // --- Métodos Offcanvas Servidor ---
    public function abrirEditarServidor(int $servidorId): void
    {
        $this->resetValidation();
        $servidor = ReporteReunionServidor::with(['user', 'oficio'])
            ->where('reporte_reunion_id', $this->reporteReunion->id)
            ->findOrFail($servidorId);

        $this->servidorFormId = $servidor->id;
        $this->servidorFormNombreUsuario = $servidor->user?->nombre(3) ?? 'Servidor';
        $this->servidorFormNombreOficio = $servidor->oficio?->nombre ?? 'Oficio';
        $this->servidorFormHoraInicio = $servidor->hora_inicio ? substr((string) $servidor->hora_inicio, 0, 5) : '';
        $this->servidorFormHoraFin = $servidor->hora_fin ? substr((string) $servidor->hora_fin, 0, 5) : '';
        $this->servidorFormIndicaciones = $servidor->indicaciones ?? '';

        $this->dispatch('abrirOffcanvas', id: 'offcanvasServidorReunion', focusId: 'inputServidorFormIndicaciones');
    }

    public function guardarServidor(): void
    {
        if (! $this->servidorFormId) {
            return;
        }

        $this->validate([
            'servidorFormIndicaciones' => ['nullable', 'string', 'max:2000'],
        ]);

        ReporteReunionServidor::where('reporte_reunion_id', $this->reporteReunion->id)
            ->where('id', $this->servidorFormId)
            ->update([
                'hora_inicio' => $this->servidorFormHoraInicio !== '' ? $this->servidorFormHoraInicio : null,
                'hora_fin' => $this->servidorFormHoraFin !== '' ? $this->servidorFormHoraFin : null,
                'indicaciones' => trim($this->servidorFormIndicaciones) !== '' ? trim($this->servidorFormIndicaciones) : null,
            ]);

        $this->dispatch('cerrarOffcanvas', id: 'offcanvasServidorReunion');
    }

    public function quitarServidor(int $servidorId): void
    {
        ReporteReunionServidor::where('reporte_reunion_id', $this->reporteReunion->id)
            ->where('id', $servidorId)
            ->delete();

        unset($this->alertasConflictoPorServidor[$servidorId]);
    }

    public function confirmarYNotificar(ServicioServidoresReunion $servicio): void
    {
        $totalServidores = $this->reporteReunion->servidoresAsignados()->count();
        if ($totalServidores === 0) {
            $this->dispatch('msn', msnIcono: 'warning', msnTitulo: 'Sin servidores', msnTexto: 'Asigna al menos una persona antes de confirmar y notificar.');

            return;
        }

        $enviados = $servicio->confirmarYNotificar($this->reporteReunion);
        $this->reporteReunion->refresh();

        $mensaje = $enviados > 0
            ? "Se confirmaron los cambios y se notificó a {$enviados} servidor(es)."
            : 'La estructura ya estaba confirmada y no había nuevos servidores por notificar.';

        $this->dispatch('msn', msnIcono: 'success', msnTitulo: '¡Estructura confirmada!', msnTexto: $mensaje);
    }

    public function render(ServicioServidoresReunion $servicio): View
    {
        $bloques = ReporteReunionBloque::with(['oficios.servidores.user.tipoUsuario'])
            ->where('reporte_reunion_id', $this->reporteReunion->id)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $plantillas = PlantillaEstructuraReunion::where('activa', true)
            ->orderBy('nombre')
            ->get();

        $reportesAnteriores = ReporteReunion::where('reunion_id', $this->reporteReunion->reunion_id)
            ->where('id', '!=', $this->reporteReunion->id)
            ->whereHas('bloquesEstructura')
            ->orderByDesc('fecha')
            ->limit(15)
            ->get(['id', 'fecha', 'hora']);

        $usuariosSugeridos = collect();
        if ($this->oficioBuscandoId !== null && mb_strlen(trim($this->terminoBusquedaUsuario)) >= 2) {
            $termino = trim($this->terminoBusquedaUsuario);
            $terminoSaneado = Helpers::sanearStringConEspacios($termino);
            $driver = DB::connection()->getDriverName();

            $usuariosSugeridos = User::query()
                ->with('tipoUsuario')
                ->where(function ($q) use ($termino, $terminoSaneado, $driver): void {
                    if ($driver === 'pgsql') {
                        $nombreCompletoSql = "LOWER(translate(CONCAT_WS(' ', NULLIF(primer_nombre, ''), NULLIF(segundo_nombre, ''), NULLIF(primer_apellido, ''), NULLIF(segundo_apellido, '')), 'áéíóúÁÉÍÓÚäëïöüÄËÏÖÜÑñ', 'aeiouAEIOUaeiouAEIOUNn'))";
                        $nombreCortoSql = "LOWER(translate(CONCAT_WS(' ', NULLIF(primer_nombre, ''), NULLIF(primer_apellido, '')), 'áéíóúÁÉÍÓÚäëïöüÄËÏÖÜÑñ', 'aeiouAEIOUaeiouAEIOUNn'))";

                        $q->whereRaw("{$nombreCompletoSql} LIKE LOWER(?)", ["%{$terminoSaneado}%"])
                            ->orWhereRaw("{$nombreCortoSql} LIKE LOWER(?)", ["%{$terminoSaneado}%"])
                            ->orWhereRaw('LOWER(identificacion::text) LIKE LOWER(?)', ["%{$termino}%"])
                            ->orWhereRaw('LOWER(email::text) LIKE LOWER(?)', ["%{$termino}%"]);
                    } else {
                        $q->where('primer_nombre', 'LIKE', "%{$termino}%")
                            ->orWhere('segundo_nombre', 'LIKE', "%{$termino}%")
                            ->orWhere('primer_apellido', 'LIKE', "%{$termino}%")
                            ->orWhere('segundo_apellido', 'LIKE', "%{$termino}%")
                            ->orWhere('identificacion', 'LIKE', "%{$termino}%")
                            ->orWhere('email', 'LIKE', "%{$termino}%");
                    }
                })
                ->limit(10)
                ->get();
        }

        // Calcular métricas de cobertura y conflictos actuales
        $totalOficios = 0;
        $oficiosCubiertos = 0;
        $pendientesNotificar = 0;
        $conflictosDetectados = [];

        foreach ($bloques as $bloque) {
            foreach ($bloque->oficios as $oficio) {
                $totalOficios++;
                $activos = $oficio->servidores->where('estado', '!=', ReporteReunionServidor::ESTADO_RECHAZADO);
                if ($activos->count() > 0) {
                    $oficiosCubiertos++;
                }

                foreach ($oficio->servidores as $srv) {
                    if ($srv->notificado_at === null) {
                        $pendientesNotificar++;
                    }
                    if (isset($this->alertasConflictoPorServidor[$srv->id])) {
                        $conflictosDetectados[$srv->id] = $this->alertasConflictoPorServidor[$srv->id];
                    }
                }
            }
        }

        return view('livewire.reporte-reuniones.gestionar-servidores', [
            'bloques' => $bloques,
            'plantillas' => $plantillas,
            'reportesAnteriores' => $reportesAnteriores,
            'usuariosSugeridos' => $usuariosSugeridos,
            'permiteConfirmacion' => $servicio->permiteConfirmacion(),
            'resumenTiempos' => $servicio->resumenTiempos($this->reporteReunion),
            'totalOficios' => $totalOficios,
            'oficiosCubiertos' => $oficiosCubiertos,
            'pendientesNotificar' => $pendientesNotificar,
            'conflictosDetectados' => $conflictosDetectados,
        ]);
    }
}
