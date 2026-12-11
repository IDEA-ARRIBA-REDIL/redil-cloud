<?php

namespace App\Livewire\Carrito;

use App\Models\Actividad;
use App\Models\ActividadCategoria;
use App\Models\Compra;
use App\Models\IntentoPagoBepay;
use App\Models\Pago;
use App\Models\TipoIdentificacion;
use App\Models\User;
use App\Services\AbonosActividadService;
use App\Services\AccesoCompraAbonos;
use App\Services\BepayActividadService;
use App\Services\EstadoFinancieroService;
use App\Services\FormularioAbonoService;
use App\Services\ZonaPagosService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class AbonoCarrito extends Component
{
    use WithFileUploads;

    public Actividad $actividad;

    public ?Compra $compraActual = null;

    public ?int $inscritoId = null;

    public ?int $categoriaId = null;

    public ?int $monedaId = null;

    public string $monto = '';

    public array $contacto = [];

    public array $respuestas = [];

    public array $camposAdicionales = [];

    #[Locked]
    public bool $mostrandoFormulario = false;

    public function mount(Actividad $actividad, ?Compra $compraActual = null): void
    {
        $this->actividad = $actividad;
        $this->compraActual = $compraActual;
        $this->autorizar();
        $this->inscritoId = auth()->id();
        if ($compraActual) {
            $inscripcion = $compraActual->inscripciones()->oldest('id')->first();
            $this->categoriaId = $inscripcion?->actividad_categoria_id;
            $this->monedaId = $compraActual->moneda_id;
        } else {
            $this->seleccionarCategoriaUnica();
        }
    }

    public function updatedInscritoId(): void
    {
        $this->reset(['categoriaId', 'monedaId', 'monto', 'respuestas', 'camposAdicionales', 'mostrandoFormulario']);
        $this->seleccionarCategoriaUnica();
        $this->resetValidation();
    }

    public function updatedCategoriaId(): void
    {
        $this->reset('monto');
        $categoria = $this->categorias($this->inscrito())->firstWhere('id', $this->categoriaId);
        $this->seleccionarMonedaUnica($categoria);
        $this->resetValidation(['categoriaId', 'monedaId', 'monto']);
    }

    public function updatedMonedaId(): void
    {
        $this->reset('monto');
        $this->resetValidation(['monedaId', 'monto']);
    }

    public function continuarAlFormulario(AbonosActividadService $abonos): void
    {
        $this->autorizar();
        $inscrito = $this->inscrito();
        if ($this->compraActual || $this->redirigirACompraExistente($abonos, $inscrito)) {
            return;
        }

        $categoria = $this->validarSeleccion($abonos, $inscrito);
        $monto = $this->validarMonto();
        $abonos->validarMonto($abonos->limites($this->actividad, $categoria, $this->monedaId), $monto);
        if (auth()->guest()) {
            $this->validate($this->reglasContacto());
        }
        $this->mostrandoFormulario = true;
    }

    public function volverAlCarrito(): void
    {
        $this->autorizar();
        $this->reset('mostrandoFormulario');
        $this->resetValidation();
    }

    public function prepararAbono(AbonosActividadService $abonos, FormularioAbonoService $formulario): void
    {
        $this->autorizar();
        $inscrito = $this->compraActual ? null : $this->inscrito();
        if ($this->redirigirACompraExistente($abonos, $inscrito)) {
            return;
        }

        $borrador = $this->borrador();
        if ($borrador) {
            if (! data_get($borrador->gateway_response, 'abono_inicio_fallido') && $abonos->venceBorrador($borrador)->isFuture()) {
                $this->abrirCheckout($borrador);
            }

            return;
        }

        $monto = $this->validarMonto();
        if ($this->compraActual) {
            $this->abrirCheckout($abonos->prepararIntento($this->compraActual, $monto));

            return;
        }

        $categoria = $this->validarSeleccion($abonos, $inscrito);
        $elementos = $formulario->elementos($this->actividad);
        $datosFormulario = $this->validate([
            ...$this->reglasContacto(), ...$formulario->reglas($elementos), ...$formulario->reglasAdicionales($this->actividad),
        ], [], $formulario->atributos($elementos));
        $archivos = [];
        try {
            [$compra, $pago] = $this->actividad->getConnection()->transaction(function () use ($abonos, $formulario, $categoria, $inscrito, $monto, $elementos, $datosFormulario, &$archivos): array {
                $compra = $abonos->nuevaCompra($this->actividad, $categoria, $this->monedaId, auth()->user(), $inscrito, $datosFormulario['contacto'] ?? []);
                $pago = $abonos->prepararIntento($compra, $monto);
                $inscripcion = $compra->inscripciones()->firstOrFail();
                $formulario->guardarAdicionales($this->actividad, $inscripcion, $datosFormulario['camposAdicionales'] ?? []);
                $formulario->guardar($inscripcion, $elementos, $datosFormulario['respuestas'] ?? [], $archivos);

                return [$compra, $pago];
            });
        } catch (Throwable $exception) {
            $formulario->limpiarArchivos($archivos);
            if ($exception instanceof ValidationException && $this->redirigirACompraExistente($abonos, $inscrito)) {
                return;
            }

            throw $exception;
        }
        if (! auth()->check()) {
            app(AccesoCompraAbonos::class)->conceder($compra);
        }
        $this->compraActual = $compra;
        $this->reset(['contacto', 'camposAdicionales', 'respuestas']);
        $this->abrirCheckout($pago);
    }

    public function quitarBorrador(AbonosActividadService $abonos): void
    {
        $this->autorizar();
        $borrador = $this->borrador();
        if ($borrador && ! data_get($borrador->gateway_response, 'abono_inicio_fallido')
            && $abonos->expirarBorrador($borrador, soloVencidos: false)) {
            app(AccesoCompraAbonos::class)->retirarBorrador($this->compraActual, $borrador);
            $this->reset('monto');
        }
    }

    public function verificarPagos(AbonosActividadService $abonos, ZonaPagosService $zona, BepayActividadService $bepay): void
    {
        $this->autorizar();
        if (! $this->compraActual) {
            return;
        }
        $borrador = $this->borrador();
        $vencidos = $abonos->limpiarBorradores($this->compraActual);
        if ($vencidos > 0) {
            if ($borrador?->fresh()?->abono_vencido_at) {
                app(AccesoCompraAbonos::class)->retirarBorrador($this->compraActual, $borrador);
                $this->reset('monto');
            }
            session()->flash('abono_aviso', $vencidos === 1
                ? 'Se marcó como vencido un intento sin iniciar.'
                : "Se marcaron como vencidos {$vencidos} intentos sin iniciar.");
        }

        foreach ($abonos->intentosVigentes($this->compraActual)->whereRelation('tipoPago', 'key_reservada', 'zona')->get() as $pago) {
            $zona->sincronizarPagoDesdePasarela($pago);
        }
        $pagosBepay = $abonos->intentosVigentes($this->compraActual)
            ->whereRelation('tipoPago', 'key_reservada', BepayActividadService::METODO)->pluck('id');
        if ($pagosBepay->isNotEmpty()) {
            foreach (IntentoPagoBepay::query()->whereIn('pago_id', $pagosBepay)->get() as $intento) {
                $bepay->sincronizar($intento);
            }
        }
        $this->compraActual->refresh();
    }

    private function autorizar(): void
    {
        abort_unless(app(AbonosActividadService::class)->aplica($this->actividad), 404);
        if ($this->compraActual) {
            abort_unless((int) $this->compraActual->actividad_id === (int) $this->actividad->id
                && app(AccesoCompraAbonos::class)->permite($this->compraActual), 403);
        } else {
            abort_unless(auth()->check() || $this->actividad->permiteCarritoSinSesion(), 403);
        }
    }

    private function candidatos(): Collection
    {
        $comprador = auth()->user();

        return $comprador ? collect([$comprador])->merge($comprador->parientesDelUsuario()->get())->unique('id') : collect();
    }

    private function inscrito(): ?User
    {
        return $this->candidatos()->firstWhere('id', $this->inscritoId);
    }

    private function compraExistenteDelInscrito(AbonosActividadService $abonos, ?User $inscrito): ?Compra
    {
        $comprador = auth()->user();

        return $comprador && $inscrito ? $abonos->compraDelInscrito($this->actividad, $comprador, $inscrito) : null;
    }

    private function redirigirACompraExistente(AbonosActividadService $abonos, ?User $inscrito): bool
    {
        $compra = $this->compraExistenteDelInscrito($abonos, $inscrito);
        if (! $compra) {
            return false;
        }

        $this->redirectRoute('carrito.abonoCarrito', ['compra' => $compra, 'actividad' => $this->actividad, 'primeraVez' => 0]);

        return true;
    }

    private function categorias(?User $inscrito): Collection
    {
        if (auth()->check() && ! $inscrito) {
            return collect();
        }

        $categorias = $this->actividad->categoriasDeVenta()->with('monedas')->get();
        if ($this->actividad->tipo->requiere_inicio_sesion && $inscrito) {
            $permitidas = $this->actividad->categoriasDisponiblesParaUsuario($inscrito->id)->modelKeys();
            $categorias = $categorias->whereIn('id', $permitidas);
        }

        return $categorias->filter(fn (ActividadCategoria $categoria) => $this->monedasDeVenta($categoria)->isNotEmpty());
    }

    private function monedasDeVenta(?ActividadCategoria $categoria): Collection
    {
        return $categoria?->monedas->filter(fn ($moneda) => $moneda->pivot->valor > 0) ?? collect();
    }

    private function seleccionarCategoriaUnica(): void
    {
        $categorias = $this->categorias($this->inscrito());
        if ($categorias->count() === 1) {
            $categoria = $categorias->first();
            $this->categoriaId = $categoria->id;
            $this->seleccionarMonedaUnica($categoria);
        }
    }

    private function seleccionarMonedaUnica(?ActividadCategoria $categoria): void
    {
        $monedas = $this->monedasDeVenta($categoria);
        $this->monedaId = $monedas->count() === 1 ? $monedas->first()->id : null;
    }

    private function validarSeleccion(AbonosActividadService $abonos, ?User $inscrito): ActividadCategoria
    {
        $abonos->validarVenta($this->actividad);
        $categoria = $this->categorias($inscrito)->firstWhere('id', $this->categoriaId);
        if (! $categoria) {
            throw ValidationException::withMessages(['categoriaId' => 'Selecciona una categoría disponible.']);
        }
        if (! $this->monedasDeVenta($categoria)->contains('id', $this->monedaId)) {
            throw ValidationException::withMessages(['monedaId' => 'Selecciona una moneda disponible para esta categoría.']);
        }

        return $categoria;
    }

    private function validarMonto(): string
    {
        return $this->validate([
            'monto' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999'],
        ], [], ['monto' => 'valor del abono'])['monto'];
    }

    private function reglasContacto(): array
    {
        return auth()->check() ? [] : [
            'contacto.nombre' => ['required', 'string', 'min:3', 'max:100'],
            'contacto.tipo_identificacion_id' => ['required', 'integer', Rule::exists(TipoIdentificacion::class, 'id')->where('activo', true)->withoutTrashed()],
            'contacto.identificacion' => ['required', 'string', 'min:5', 'max:200'],
            'contacto.telefono' => ['required', 'digits_between:7,15'],
            'contacto.email' => ['required', 'email', 'max:100'],
        ];
    }

    private function borrador(): ?Pago
    {
        return $this->compraActual ? app(AccesoCompraAbonos::class)->borrador($this->compraActual) : null;
    }

    private function abrirCheckout(Pago $pago): void
    {
        app(AccesoCompraAbonos::class)->guardarBorrador($this->compraActual, $pago);
        $this->redirectRoute('carrito.checkout', ['compra' => $this->compraActual, 'actividad' => $this->actividad]);
    }

    public function render(): View
    {
        $this->autorizar();
        $this->compraActual?->loadMissing(['user.tipoIdentificacion', 'tipoIdentificacionComprador']);
        $abonos = app(AbonosActividadService::class);
        $formulario = app(FormularioAbonoService::class);
        $candidatos = $this->compraActual ? collect() : $this->candidatos();
        $inscrito = $candidatos->firstWhere('id', $this->inscritoId);
        $compraExistente = $this->compraExistenteDelInscrito($abonos, $inscrito);
        $inscripcion = $this->compraActual?->inscripciones()->oldest('id')->first();
        $categorias = $this->compraActual || $compraExistente ? collect() : $this->categorias($inscrito);
        $categoria = $inscripcion?->categoriaActividad ?? $categorias->firstWhere('id', $this->categoriaId);
        $monedas = $this->compraActual ? collect() : $this->monedasDeVenta($categoria);
        $monedaSeleccionada = $monedas->firstWhere('id', $this->monedaId);
        $borrador = $this->borrador();
        $limites = $categoria && $this->monedaId && ($this->compraActual || $monedaSeleccionada)
            ? $abonos->limites($this->actividad, $categoria, $this->monedaId, $this->compraActual, $borrador?->id)
            : null;
        $aprobados = $this->compraActual
            ? app(EstadoFinancieroService::class)->pagosAprobados($this->compraActual)->with('estadoPago')->get()->keyBy('id')
            : collect();
        $pendientes = $this->compraActual
            ? $abonos->intentosVigentes($this->compraActual)->whereNull('abono_archivado_at')->with('estadoPago', 'tipoPago')->latest('id')->get()
            : collect();
        $pagosBepay = $pendientes->where('tipoPago.key_reservada', BepayActividadService::METODO)->pluck('id');
        $intentosBepay = $pagosBepay->isEmpty() ? collect() : IntentoPagoBepay::query()->with('pago')
            ->whereIn('pago_id', $pagosBepay)->get();
        $vencidos = $this->compraActual
            ? $this->compraActual->pagos()->where('moneda_id', $this->compraActual->moneda_id)
                ->whereNull('abono_archivado_at')->whereNotNull('abono_vencido_at')
                ->where('gateway_response->abono_vencido_por_plazo', true)->get()
            : collect();
        $cargarFormulario = $this->compraActual ? $inscripcion && $formulario->permiteEdicion($this->actividad) : ! $compraExistente;
        $elementos = $cargarFormulario ? $formulario->elementosParaVista($this->actividad) : collect();
        $camposFormulario = $cargarFormulario ? $this->actividad->camposAdicionales : collect();
        $tieneFormulario = $camposFormulario->isNotEmpty() || $elementos->contains(fn ($elemento) => $elemento->tipoElemento->clase !== 'encabezado');

        return view('livewire.carrito.abono-carrito', [
            'candidatos' => $candidatos, 'compraExistente' => $compraExistente,
            'categorias' => $categorias, 'categoria' => $categoria, 'limites' => $limites, 'borrador' => $borrador,
            'borradorVencido' => $borrador !== null && ! $abonos->venceBorrador($borrador)->isFuture(),
            'monedas' => $monedas, 'monedaSeleccionada' => $monedaSeleccionada,
            'inscripcion' => $inscripcion,
            'aprobados' => $aprobados, 'historialPagos' => $aprobados->concat($pendientes)->concat($vencidos)->unique('id')->sortByDesc('id'),
            'enPasarela' => $pendientes->whereNotNull('tipo_pago_id'),
            'intentosBepay' => $intentosBepay,
            'tiposIdentificacion' => auth()->guest() && ! $this->compraActual ? TipoIdentificacion::activos()->ordenados()->get() : collect(),
            'elementos' => $elementos, 'camposFormulario' => $camposFormulario,
            'tieneFormulario' => $tieneFormulario,
            'puedeActualizarFormulario' => $this->compraActual && $tieneFormulario,
        ]);
    }
}
