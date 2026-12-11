<?php

namespace App\Livewire\Reuniones;

use App\Models\PlantillaBloqueReunion;
use App\Models\PlantillaEstructuraReunion;
use App\Models\PlantillaOficioReunion;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;

class GestionarPlantillas extends Component
{
    public string $buscar = '';

    public bool $modoFormulario = false;

    public ?int $plantillaEditandoId = null;

    public string $nombre = '';

    public string $descripcion = '';

    public bool $activa = true;

    /**
     * @var array<int, array{
     *     nombre: string,
     *     tipo_horario: string,
     *     minutos_antes: ?int,
     *     duracion_minutos: ?int,
     *     indicaciones: string,
     *     oficios: array<int, array{nombre: string, cantidad_sugerida: int, duracion_minutos: ?int}>
     * }>
     */
    public array $bloques = [];

    public function mount(): void
    {
        $this->reiniciarFormulario();
    }

    public function abrirFormularioNueva(): void
    {
        $this->reiniciarFormulario();
        $this->agregarBloque();
        $this->modoFormulario = true;
    }

    public function editarPlantilla(int $plantillaId): void
    {
        $plantilla = PlantillaEstructuraReunion::with('bloques.oficios')->findOrFail($plantillaId);

        $this->plantillaEditandoId = $plantilla->id;
        $this->nombre = $plantilla->nombre;
        $this->descripcion = $plantilla->descripcion ?? '';
        $this->activa = (bool) $plantilla->activa;
        $this->bloques = [];

        foreach ($plantilla->bloques as $bloque) {
            $oficios = [];
            foreach ($bloque->oficios as $oficio) {
                $oficios[] = [
                    'nombre' => $oficio->nombre,
                    'cantidad_sugerida' => (int) $oficio->cantidad_sugerida,
                    'duracion_minutos' => $oficio->duracion_minutos,
                ];
            }

            $this->bloques[] = [
                'nombre' => $bloque->nombre,
                'tipo_horario' => $bloque->tipo_horario ?? PlantillaBloqueReunion::TIPO_DURANTE,
                'minutos_antes' => $bloque->minutos_antes,
                'duracion_minutos' => $bloque->duracion_minutos,
                'indicaciones' => $bloque->indicaciones ?? '',
                'oficios' => $oficios,
            ];
        }

        if (empty($this->bloques)) {
            $this->agregarBloque();
        }

        $this->modoFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->reiniciarFormulario();
        $this->modoFormulario = false;
    }

    public function agregarBloque(): void
    {
        $this->bloques[] = [
            'nombre' => '',
            'tipo_horario' => PlantillaBloqueReunion::TIPO_DURANTE,
            'minutos_antes' => null,
            'duracion_minutos' => null,
            'indicaciones' => '',
            'oficios' => [],
        ];
    }

    public function eliminarBloque(int $indiceBloque): void
    {
        if (isset($this->bloques[$indiceBloque])) {
            unset($this->bloques[$indiceBloque]);
            $this->bloques = array_values($this->bloques);
        }
    }

    public function moverBloque(int $indiceBloque, string $direccion): void
    {
        $destino = $direccion === 'arriba' ? $indiceBloque - 1 : $indiceBloque + 1;
        if (! isset($this->bloques[$indiceBloque]) || ! isset($this->bloques[$destino])) {
            return;
        }

        $temporal = $this->bloques[$destino];
        $this->bloques[$destino] = $this->bloques[$indiceBloque];
        $this->bloques[$indiceBloque] = $temporal;
    }

    public function agregarOficio(int $indiceBloque): void
    {
        if (! isset($this->bloques[$indiceBloque])) {
            return;
        }

        $this->bloques[$indiceBloque]['oficios'][] = [
            'nombre' => '',
            'cantidad_sugerida' => 1,
            'duracion_minutos' => null,
        ];
    }

    public function eliminarOficio(int $indiceBloque, int $indiceOficio): void
    {
        if (isset($this->bloques[$indiceBloque]['oficios'][$indiceOficio])) {
            unset($this->bloques[$indiceBloque]['oficios'][$indiceOficio]);
            $this->bloques[$indiceBloque]['oficios'] = array_values($this->bloques[$indiceBloque]['oficios']);
        }
    }

    public function guardarPlantilla(): void
    {
        $this->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'bloques' => ['required', 'array', 'min:1'],
            'bloques.*.nombre' => ['required', 'string', 'max:150'],
            'bloques.*.tipo_horario' => ['required', 'in:antes,durante,despues,manual'],
            'bloques.*.minutos_antes' => ['nullable', 'integer', 'min:0', 'max:600'],
            'bloques.*.duracion_minutos' => ['nullable', 'integer', 'min:1', 'max:600'],
            'bloques.*.indicaciones' => ['nullable', 'string', 'max:2000'],
            'bloques.*.oficios' => ['nullable', 'array'],
            'bloques.*.oficios.*.nombre' => ['required', 'string', 'max:150'],
            'bloques.*.oficios.*.cantidad_sugerida' => ['required', 'integer', 'min:1', 'max:100'],
            'bloques.*.oficios.*.duracion_minutos' => ['nullable', 'integer', 'min:1', 'max:600'],
        ], [
            'nombre.required' => 'El nombre de la plantilla es obligatorio.',
            'bloques.required' => 'Debes agregar al menos un bloque o sección.',
            'bloques.*.nombre.required' => 'Todos los bloques deben tener nombre.',
            'bloques.*.oficios.*.nombre.required' => 'Todos los oficios deben tener nombre.',
            'bloques.*.oficios.*.cantidad_sugerida.min' => 'La cantidad sugerida debe ser al menos 1.',
        ]);

        // 1. Persistir la plantilla y reconstruir bloques/oficios de forma atómica
        DB::transaction(function (): void {
            if ($this->plantillaEditandoId) {
                $plantilla = PlantillaEstructuraReunion::findOrFail($this->plantillaEditandoId);
                $plantilla->update([
                    'nombre' => trim($this->nombre),
                    'descripcion' => trim($this->descripcion) !== '' ? trim($this->descripcion) : null,
                    'activa' => $this->activa,
                ]);
                $plantilla->bloques()->delete();
            } else {
                $plantilla = PlantillaEstructuraReunion::create([
                    'nombre' => trim($this->nombre),
                    'descripcion' => trim($this->descripcion) !== '' ? trim($this->descripcion) : null,
                    'activa' => $this->activa,
                ]);
            }

            foreach ($this->bloques as $ordenBloque => $bloqueData) {
                $tipoHorario = $bloqueData['tipo_horario'] ?? PlantillaBloqueReunion::TIPO_DURANTE;
                $minutosAntes = ($tipoHorario === PlantillaBloqueReunion::TIPO_ANTES && isset($bloqueData['minutos_antes']) && $bloqueData['minutos_antes'] !== '')
                    ? (int) $bloqueData['minutos_antes']
                    : null;
                $duracionMin = (isset($bloqueData['duracion_minutos']) && $bloqueData['duracion_minutos'] !== '')
                    ? (int) $bloqueData['duracion_minutos']
                    : null;
                $indicaciones = trim((string) ($bloqueData['indicaciones'] ?? ''));

                $bloque = PlantillaBloqueReunion::create([
                    'plantilla_estructura_reunion_id' => $plantilla->id,
                    'nombre' => trim($bloqueData['nombre']),
                    'orden' => $ordenBloque + 1,
                    'tipo_horario' => $tipoHorario,
                    'minutos_antes' => $minutosAntes,
                    'duracion_minutos' => $duracionMin,
                    'indicaciones' => $indicaciones !== '' ? $indicaciones : null,
                ]);

                foreach ($bloqueData['oficios'] ?? [] as $ordenOficio => $oficioData) {
                    $oficioDuracion = (isset($oficioData['duracion_minutos']) && $oficioData['duracion_minutos'] !== '')
                        ? (int) $oficioData['duracion_minutos']
                        : null;

                    PlantillaOficioReunion::create([
                        'plantilla_bloque_reunion_id' => $bloque->id,
                        'nombre' => trim($oficioData['nombre']),
                        'cantidad_sugerida' => (int) ($oficioData['cantidad_sugerida'] ?? 1),
                        'duracion_minutos' => $oficioDuracion,
                        'orden' => $ordenOficio + 1,
                    ]);
                }
            }
        });

        $mensaje = $this->plantillaEditandoId
            ? 'Plantilla actualizada correctamente.'
            : 'Plantilla creada correctamente.';

        $this->reiniciarFormulario();
        $this->modoFormulario = false;

        $this->dispatch('msn', msnIcono: 'success', msnTitulo: '¡Listo!', msnTexto: $mensaje);
    }

    public function alternarActiva(int $plantillaId): void
    {
        $plantilla = PlantillaEstructuraReunion::findOrFail($plantillaId);
        $plantilla->update(['activa' => ! $plantilla->activa]);
    }

    public function eliminar(int $plantillaId): void
    {
        $plantilla = PlantillaEstructuraReunion::findOrFail($plantillaId);
        $plantilla->delete();

        $this->dispatch('msn', msnIcono: 'success', msnTitulo: '¡Eliminado!', msnTexto: 'La plantilla fue eliminada.');
    }

    private function reiniciarFormulario(): void
    {
        $this->plantillaEditandoId = null;
        $this->nombre = '';
        $this->descripcion = '';
        $this->activa = true;
        $this->bloques = [];
        $this->resetValidation();
    }

    public function render(): View
    {
        $query = PlantillaEstructuraReunion::with('bloques.oficios')->orderByDesc('id');

        if (trim($this->buscar) !== '') {
            $termino = trim($this->buscar);
            $query->where('nombre', 'ILIKE', "%{$termino}%");
        }

        return view('livewire.reuniones.gestionar-plantillas', [
            'plantillas' => $query->get(),
        ]);
    }
}
