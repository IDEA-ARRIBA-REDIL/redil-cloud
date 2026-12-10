<?php

namespace App\Livewire\PuntosDePago;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\PuntoDePago;
use App\Models\Caja;
use App\Models\Pago;
use App\Models\Compra;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\InformeTransaccionesPuntoExport;

class InformeTransaccionesPunto extends Component
{
    use WithPagination;
    protected $paginationTheme = 'bootstrap';

    public PuntoDePago $puntoDePago;

    // Filtros
    public $fechaInicio;
    public $fechaFin;
    public $cajasSeleccionadas = []; // Array de IDs de cajas
    public $estadoTransaccion = 'todos'; // todos, aprobada (1), pendiente (2), anulada (6)

    // Datos para la vista (Selects)
    public $todasLasCajas = [];

    // Métricas
    public $totalIngresos = 0;
    public $totalTransacciones = 0;
    public $totalPorCaja = [];

    public function exportarExcel()
    {
        $fecha = Carbon::now()->format('Y-m-d_H-i');
        return Excel::download(new InformeTransaccionesPuntoExport(
            $this->fechaInicio,
            $this->fechaFin,
            $this->cajasSeleccionadas,
            $this->estadoTransaccion
        ), 'reporte_transacciones_pdp_' . $this->puntoDePago->id . '_' . $fecha . '.xlsx');
    }

    public function mount(PuntoDePago $puntoDePago)
    {
        $this->puntoDePago = $puntoDePago;
        // Por defecto: Hoy
        $this->fechaInicio = Carbon::now()->format('Y-m-d');
        $this->fechaFin = Carbon::now()->format('Y-m-d');

        // Cargar todas las cajas del punto
        $this->todasLasCajas = Caja::where('punto_de_pago_id', $this->puntoDePago->id)->get();

        // Por defecto: Todas las cajas seleccionadas
        $this->cajasSeleccionadas = $this->todasLasCajas->pluck('id')->map(fn($id) => (string)$id)->toArray();
    }

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['fechaInicio', 'fechaFin', 'cajasSeleccionadas', 'estadoTransaccion'])) {
            $this->resetPage();
        }
    }

    public function render()
    {
        // 1. Query Base de Pagos (Para métricas y lista detallada)
        // Buscamos pagos que pertenezcan a las cajas seleccionadas
        // Y filtramos por fecha y estado de la COMPRA asociada

        $query = Pago::query()
            ->with(['compra.user', 'compra.actividad', 'compra.inscripciones.categoriaActividad', 'caja.usuario', 'tipoPago'])
            ->whereIn('registro_caja_id', $this->cajasSeleccionadas)
            ->whereBetween(DB::raw('DATE(created_at)'), [$this->fechaInicio, $this->fechaFin]);

        // Filtro por Estado de Compra (si aplica)
        if ($this->estadoTransaccion !== 'todos') {
            $query->whereHas('compra', function ($q) {
                if ($this->estadoTransaccion == 'aprobada') {
                    $q->where('estado', 1);
                } elseif ($this->estadoTransaccion == 'pendiente') {
                    $q->where('estado', 2);
                } elseif ($this->estadoTransaccion == 'anulada') {
                    $q->where('estado', 6);
                }
            });
        }

        // 2. Calcular Métricas Globales y Desgloses (antes de paginar)
        $pagosMetricas = (clone $query)->get();
        $this->totalIngresos = $pagosMetricas->sum('valor');
        $this->totalTransacciones = $pagosMetricas->count();

        $totalEfectivo = $pagosMetricas
            ->filter(fn ($p) => str_contains(strtolower($p->tipoPago->nombre ?? ''), 'efectivo'))
            ->sum('valor');
        $totalDatafono = $pagosMetricas
            ->filter(fn ($p) => ! str_contains(strtolower($p->tipoPago->nombre ?? ''), 'efectivo'))
            ->sum('valor');

        // 3. Calcular Totales por Caja con porcentaje
        $this->totalPorCaja = $pagosMetricas
            ->groupBy('registro_caja_id')
            ->map(function ($group, $cajaId) {
                $caja = $this->todasLasCajas->find($cajaId);
                $totalVal = $group->sum('valor');
                $porcentaje = $this->totalIngresos > 0 ? round(($totalVal / $this->totalIngresos) * 100, 1) : 0;

                return [
                    'nombre' => $caja ? $caja->nombre : 'Caja #'.$cajaId,
                    'total' => $totalVal,
                    'cantidad' => $group->count(),
                    'porcentaje' => $porcentaje,
                ];
            })
            ->sortByDesc('total');

        // 4. Desglose por Actividad / Escuela
        $desgloseActividades = $pagosMetricas
            ->groupBy(fn ($p) => $p->compra->actividad->nombre ?? 'Sin Actividad')
            ->map(function ($group, $nombreActividad) {
                $totalVal = $group->sum('valor');
                $porcentaje = $this->totalIngresos > 0 ? round(($totalVal / $this->totalIngresos) * 100, 1) : 0;

                return [
                    'nombre' => $nombreActividad,
                    'total' => $totalVal,
                    'cantidad' => $group->count(),
                    'porcentaje' => $porcentaje,
                ];
            })
            ->sortByDesc('total')
            ->values();

        // 5. Desglose por Método de Pago
        $desgloseMetodosPago = $pagosMetricas
            ->groupBy(fn ($p) => $p->tipoPago->nombre ?? 'Otro')
            ->map(function ($group, $nombreMetodo) {
                $totalVal = $group->sum('valor');
                $porcentaje = $this->totalIngresos > 0 ? round(($totalVal / $this->totalIngresos) * 100, 1) : 0;

                return [
                    'nombre' => $nombreMetodo,
                    'total' => $totalVal,
                    'cantidad' => $group->count(),
                    'porcentaje' => $porcentaje,
                ];
            })
            ->sortByDesc('total')
            ->values();

        // 6. Obtener listado paginado
        $transacciones = $query->latest()->paginate(12);

        return view('livewire.puntos-de-pago.informe-transacciones-punto', [
            'transacciones' => $transacciones,
            'totalEfectivo' => $totalEfectivo,
            'totalDatafono' => $totalDatafono,
            'desgloseActividades' => $desgloseActividades,
            'desgloseMetodosPago' => $desgloseMetodosPago,
        ]);
    }
}
