<?php

namespace App\Livewire\Actividades;

use App\Models\Abono;
use App\Models\AbonoCategoria;
use App\Models\Actividad;
use App\Models\Compra;
use App\Services\AbonosActividadService;
use App\Services\ImporteMonetario;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Abonos extends Component
{
    public Actividad $actividad;

    public $abonosActividad = [];

    public $categoriasActividad = [];

    public bool $esGratuita = false;

    public $fecha_inicio_abono;

    public $fecha_fin_abono;

    public array $valoresMonedasNuevo = [];

    public array $valoresFaltantes = [];

    #[Locked]
    public ?int $abonoEditarId = null;

    public $fechaInicioAbonoEditar;

    public $fechaFinAbonoEditar;

    public array $valoresMonedasEditar = [];

    public array $abonosExistentesPorCategoria = [];

    public bool $importesProtegidos = false;

    public bool $mostrarConsultaComprasAbonos = true;

    public function mount(): void
    {
        $this->autorizar();
        $this->mostrarConsultaComprasAbonos = $this->actividad->mostrar_consulta_compras_abonos ?? true;
        $this->cargarPlan();
    }

    public function updatedMostrarConsultaComprasAbonos(bool $visible): void
    {
        $this->autorizar();
        $this->actividad->update(['mostrar_consulta_compras_abonos' => $visible]);
    }

    private function cargarPlan(): void
    {
        $this->categoriasActividad = $this->actividad->categoriasDeVenta()->with('monedas')->get()
            ->filter(fn ($categoria) => $categoria->monedas->contains(fn ($moneda) => $moneda->pivot->valor > 0));
        $this->esGratuita = $this->categoriasActividad->isEmpty();
        $this->abonosActividad = $this->periodos()
            ->with(['abonoCategorias' => fn ($query) => $query->whereIn('actividad_categoria_id', $this->categoriasActividad->modelKeys())
                ->with(['categoria', 'moneda'])])
            ->orderBy('fecha_inicio')->get();

        $this->abonosExistentesPorCategoria = [];
        $this->valoresFaltantes = [];
        foreach ($this->categoriasActividad as $categoria) {
            foreach ($categoria->monedas as $moneda) {
                $programado = $this->abonosActividad->pluck('abonoCategorias')->collapse()
                    ->where('actividad_categoria_id', $categoria->id)->where('moneda_id', $moneda->id)->sum('valor');
                $restante = $moneda->pivot->valor - $programado;
                $this->abonosExistentesPorCategoria[$categoria->id][$moneda->id] = ['total_abonado' => $programado, 'restante' => $restante];
                if ($restante > 0 && $this->actividad->pagos_abonos_con_valores_cerrados) {
                    $this->valoresFaltantes[] = ['categoria' => $categoria->nombre, 'moneda' => $moneda->nombre_corto, 'valor' => $restante];
                }
            }
        }
    }

    public function nuevoAbono(): void
    {
        $this->autorizar();
        $this->actividad->getConnection()->transaction(function (): void {
            $this->bloquearActividad();
            $fechas = $this->validarFechas('fecha_inicio_abono', 'fecha_fin_abono');
            $datos = $this->validarImportes($this->valoresMonedasNuevo);
            if ($datos->isEmpty()) {
                throw ValidationException::withMessages(['valoresMonedasNuevo' => 'Agrega al menos una categoría y moneda al período.']);
            }
            Abono::create($fechas)->abonoCategorias()->createMany($datos->all());
        }, 3);

        $this->reset(['fecha_inicio_abono', 'fecha_fin_abono', 'valoresMonedasNuevo']);
        $this->guardado('modalNuevoAbono', 'El período se creó correctamente.');
    }

    public function abrirModalActualizarAbono(int $abonoId): void
    {
        $this->autorizar();
        $abono = $this->periodos()->findOrFail($abonoId);
        $this->abonoEditarId = $abono->id;
        $this->fechaInicioAbonoEditar = $abono->fecha_inicio;
        $this->fechaFinAbonoEditar = $abono->fecha_fin;
        $this->valoresMonedasEditar = [];
        $this->importesProtegidos = false;
        if ($this->actividad->pagos_abonos_con_valores_cerrados) {
            $categorias = $this->categoriasDelPeriodo($abono)->get();
            foreach ($categorias as $categoria) {
                $this->valoresMonedasEditar[$categoria->actividad_categoria_id][$categoria->moneda_id] = $categoria->valor;
            }
            $this->importesProtegidos = $this->tieneCobros($categorias);
        }
        $this->resetValidation();
        $this->dispatch('abrirModal', nombreModal: 'modalEditarAbono');
    }

    public function actualizarAbono(): void
    {
        $this->autorizar();
        $this->actividad->getConnection()->transaction(function (): void {
            $this->bloquearActividad();
            $fechas = $this->validarFechas('fechaInicioAbonoEditar', 'fechaFinAbonoEditar');
            $abono = $this->periodos()->lockForUpdate()->findOrFail($this->abonoEditarId);
            $categorias = $this->categoriasDelPeriodo($abono)->get();
            if ($this->actividad->pagos_abonos_con_valores_cerrados && ! $this->tieneCobros($categorias)) {
                $importes = $this->validarImportes($this->valoresMonedasEditar, $abono);
                foreach ($categorias as $categoria) {
                    $importe = $importes->first(fn (array $dato) => $dato['actividad_categoria_id'] === $categoria->actividad_categoria_id
                        && $dato['moneda_id'] === $categoria->moneda_id);
                    if ($importe) {
                        $categoria->update(['valor' => $importe['valor']]);
                    }
                }
            }

            if ($abono->abonoCategorias()->count() > $categorias->count()) {
                $nuevo = Abono::create($fechas);
                AbonoCategoria::query()->whereKey($categorias->modelKeys())->update(['abono_id' => $nuevo->id]);
            } else {
                $abono->update($fechas);
            }
        }, 3);

        $this->guardado('modalEditarAbono', 'El período se actualizó correctamente.');
    }

    public function confirmarEliminarAbonoCategoria(int $abonoId): void
    {
        $this->autorizar();
        $this->periodos()->findOrFail($abonoId);
        $this->dispatch('confirmarEliminarAbonoCategoria', abonoCategoriaId: $abonoId);
    }

    public function eliminarAbonoCategoria(int $abonoId): void
    {
        $this->autorizar();
        $eliminado = $this->actividad->getConnection()->transaction(function () use ($abonoId): bool {
            $this->bloquearActividad();
            $abono = $this->periodos()->lockForUpdate()->findOrFail($abonoId);
            $categorias = $this->categoriasDelPeriodo($abono);
            if ($this->tieneCobros($categorias->get())) {
                return false;
            }
            $categorias->delete();
            if (! $abono->abonoCategorias()->exists()) {
                $abono->delete();
            }

            return true;
        }, 3);

        if ($eliminado) {
            $this->cargarPlan();
            $this->dispatch('valoresFaltantesActualizados', valores: $this->valoresFaltantes);
        }
        $this->dispatch('msn', msnIcono: $eliminado ? 'success' : 'warning', msnTitulo: $eliminado ? 'Eliminado' : 'Período en uso',
            msnTexto: $eliminado ? 'El período se eliminó.' : 'Este período tiene cobros en curso o aprobados.');
    }

    private function autorizar(): void
    {
        $usuario = auth()->user();
        $rol = $usuario?->roles()->wherePivot('activo', true)->first();
        abort_unless($rol && ($rol->hasPermissionTo('actividades.ver_todas_las_actividades')
            || $usuario->tiposCargo()->where('actividad_encargados_cargo.actividad_id', $this->actividad->id)->where('pestana_abonos', true)->exists()), 403);
    }

    private function bloquearActividad(): void
    {
        $this->actividad = Actividad::query()->lockForUpdate()->findOrFail($this->actividad->id);
    }

    private function periodos(): Builder
    {
        return Abono::query()->whereHas('abonoCategorias', fn (Builder $query) => $query->whereIn('actividad_categoria_id', $this->actividad->categoriasDeVenta()->select('id')));
    }

    private function categoriasDelPeriodo(Abono $abono): Builder
    {
        return AbonoCategoria::query()->where('abono_id', $abono->id)->whereIn('actividad_categoria_id', $this->actividad->categoriasDeVenta()->select('id'));
    }

    private function tieneCobros(Collection $periodos): bool
    {
        foreach ($periodos as $periodo) {
            $enUso = Compra::query()->where('gestion_abonos', true)->where('actividad_id', (string) $this->actividad->id)
                ->where('moneda_id', $periodo->moneda_id)
                ->whereHas('inscripciones', fn (Builder $query) => $query->where('actividad_categoria_id', $periodo->actividad_categoria_id))
                ->whereHas('pagos', fn (Builder $query) => $query->where('anulado_pdp', false)
                    ->whereNull('abono_vencido_at')
                    ->where(fn (Builder $estado) => $estado->whereNull('tipo_pago_id')
                        ->orWhereRelation('estadoPago', 'estado_pendiente', true)
                        ->orWhereRelation('estadoPago', 'estado_final_inscripcion', true)))
                ->exists();
            if ($enUso) {
                return true;
            }
        }

        return false;
    }

    private function validarFechas(string $inicio, string $fin): array
    {
        [$apertura, $cierre] = app(AbonosActividadService::class)->ventana($this->actividad);
        $datos = $this->validate([
            $inicio => ['required', 'date_format:Y-m-d', ...($apertura ? ['after_or_equal:'.$apertura] : [])],
            $fin => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$inicio, ...($cierre ? ['before_or_equal:'.$cierre] : [])],
        ], [
            $inicio.'.after_or_equal' => 'La fecha de inicio debe ser igual o posterior a la apertura de inscripciones (:date).',
            $fin.'.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la de inicio.',
            $fin.'.before_or_equal' => 'La fecha de fin debe ser igual o anterior al cierre de inscripciones (:date).',
        ], [
            $inicio => 'fecha de inicio',
            $fin => 'fecha de fin',
        ]);

        return ['fecha_inicio' => $datos[$inicio], 'fecha_fin' => $datos[$fin]];
    }

    private function validarImportes(array $valores, ?Abono $abono = null): Collection
    {
        $campo = $abono ? 'valoresMonedasEditar' : 'valoresMonedasNuevo';
        validator([$campo => $valores], [
            $campo.'.*' => 'array',
            $campo.'.*.*' => [$abono ? 'required' : 'nullable', 'integer', 'min:0', 'max:2147483647'],
        ], [], [$campo.'.*.*' => 'importe'])->validate();

        $datos = collect();
        foreach ($valores as $categoriaId => $monedas) {
            $categoria = $this->actividad->categoriasDeVenta()->findOrFail($categoriaId);
            foreach (array_filter($monedas, fn ($valor) => filled($valor)) as $monedaId => $valor) {
                $moneda = $categoria->monedas()->where('monedas.id', $monedaId)->firstOrFail();
                $programado = AbonoCategoria::query()->where('actividad_categoria_id', $categoria->id)->where('moneda_id', $monedaId)
                    ->when($abono, fn (Builder $query) => $query->where('abono_id', '!=', $abono->id))->sum('valor');
                if (ImporteMonetario::comparar($moneda->pivot->valor, 0) <= 0
                    || ($this->actividad->pagos_abonos_con_valores_cerrados && ($valor <= 0
                        || ImporteMonetario::comparar(ImporteMonetario::sumar([$programado, $valor]), $moneda->pivot->valor) > 0))) {
                    throw ValidationException::withMessages([$campo => 'Las cuotas cerradas deben ser positivas y su suma no puede superar el precio de la categoría.']);
                }
                $datos->push(['actividad_categoria_id' => (int) $categoria->id, 'moneda_id' => (int) $monedaId, 'valor' => (int) $valor]);
            }
        }

        return $datos;
    }

    private function guardado(string $modal, string $mensaje): void
    {
        $this->cargarPlan();
        $this->dispatch('msn', msnIcono: 'success', msnTitulo: 'Guardado', msnTexto: $mensaje);
        $this->dispatch('cerrarModal', nombreModal: $modal);
        $this->dispatch('valoresFaltantesActualizados', valores: $this->valoresFaltantes);
    }

    public function render(): View
    {
        [$fechaInicioPermitida, $fechaFinPermitida] = app(AbonosActividadService::class)->ventana($this->actividad);

        return view('livewire.actividades.abonos', compact('fechaInicioPermitida', 'fechaFinPermitida'));
    }
}
