<?php

namespace App\Livewire\Taquilla;

use App\Models\Actividad;
use App\Models\ActividadCategoria;
use App\Models\Caja;
use App\Models\Compra;
use App\Models\Moneda;
use App\Models\Pago;
use App\Models\TipoPago;
use App\Models\User;
use App\Services\AbonosActividadService;
use App\Services\FormularioAbonoService;
use App\Services\ImporteMonetario;
use App\Services\RegistroPagoTaquillaService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class ProcesarAbono extends Component
{
    use WithFileUploads;

    public User $comprador;

    public User $inscrito;

    public Actividad $actividad;

    public Caja $cajaActiva;

    public ActividadCategoria $categoria;

    public Moneda $moneda;

    public ?Compra $compraActual = null;

    public array $camposAdicionales = [];

    public array $respuestas = [];

    #[Locked]
    public array $pagos = [];

    #[Locked]
    public string $operacionId;

    public string $nuevoPagoValor = '';

    public ?int $nuevoPagoTipoId = null;

    public string $nuevoPagoVoucher = '';

    public function mount(User $comprador, User $usuario, Actividad $actividad, Caja $cajaActiva, ActividadCategoria $categoria, Moneda $moneda): void
    {
        $this->comprador = $comprador;
        $this->inscrito = $usuario;
        $this->actividad = $actividad;
        $this->cajaActiva = $cajaActiva;
        $this->categoria = $categoria;
        $this->moneda = $moneda;
        $this->operacionId = (string) Str::uuid();
        $this->autorizar();

        $this->compraActual = app(AbonosActividadService::class)->compraDelInscrito($actividad, $comprador, $usuario);
        if ($this->compraActual) {
            $this->categoria = $this->compraActual->inscripciones()->firstOrFail()->categoriaActividad;
            $this->moneda = $this->compraActual->moneda;
        } elseif ($actividad->tipo->requiere_inicio_sesion) {
            abort_unless($actividad->categoriasDisponiblesParaUsuario($usuario->id)->contains('id', $categoria->id), 403);
        }
    }

    public function anadirPago(AbonosActividadService $abonos): void
    {
        $this->autorizar();
        $datos = $this->validate([
            'nuevoPagoValor' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999999999'],
            'nuevoPagoTipoId' => ['required', 'integer'],
            'nuevoPagoVoucher' => ['nullable', 'string', 'max:100'],
        ]);
        $tipo = $this->tipos()->findOrFail($this->nuevoPagoTipoId);
        if ($tipo->codigo_datafono && blank($this->nuevoPagoVoucher)) {
            throw ValidationException::withMessages(['nuevoPagoVoucher' => 'Escribe el código del comprobante.']);
        }
        $limites = $this->limites($abonos);
        $monto = ImporteMonetario::normalizar($datos['nuevoPagoValor']);
        $total = ImporteMonetario::sumar([...array_column($this->pagos, 'valor'), $monto]);
        $abonos->validarMedio($tipo, $monto, $limites['saldo'], $this->moneda->id);
        if ($limites['final']) {
            if ($this->pagos !== []) {
                throw ValidationException::withMessages(['monto' => 'El saldo final se paga en un solo pago.']);
            }
            $abonos->validarMonto($limites, $total);
        } elseif (ImporteMonetario::comparar($total, $limites['disponible']) > 0) {
            throw ValidationException::withMessages(['monto' => 'El importe supera el saldo disponible.']);
        }

        $this->pagos[] = [
            'tipo_pago_id' => $tipo->id, 'nombre' => $tipo->nombre, 'valor' => $monto,
            'codigo_vaucher' => $tipo->codigo_datafono ? $this->nuevoPagoVoucher : null,
        ];
        $this->reset(['nuevoPagoValor', 'nuevoPagoVoucher']);
    }

    public function quitarPago(int $indice): void
    {
        $this->autorizar();
        unset($this->pagos[$indice]);
        $this->pagos = array_values($this->pagos);
    }

    public function confirmarAbono(AbonosActividadService $abonos, RegistroPagoTaquillaService $registro, FormularioAbonoService $formulario)
    {
        $this->autorizar();
        $existente = Pago::query()->where('operacion_id', $this->operacionId)->where('registro_caja_id', $this->cajaActiva->id)->first();
        if ($existente) {
            return redirect()->route('taquilla.compraFinalizada', $existente->compra_id);
        }

        $elementos = $this->compraActual ? new \Illuminate\Database\Eloquent\Collection : $formulario->elementos($this->actividad);
        $datos = $this->compraActual ? [] : $this->validate([
            ...$formulario->reglas($elementos), ...$formulario->reglasAdicionales($this->actividad),
        ], [], $formulario->atributos($elementos));
        $archivos = [];
        try {
            $compra = $this->actividad->getConnection()->transaction(function () use ($abonos, $registro, $formulario, $elementos, $datos, &$archivos): Compra {
                Actividad::query()->lockForUpdate()->findOrFail($this->actividad->id);
                $compra = $this->compraActual
                    ? Compra::query()->lockForUpdate()->findOrFail($this->compraActual->id)
                    : $abonos->nuevaCompra($this->actividad, $this->categoria, $this->moneda->id, $this->comprador, $this->inscrito);
                abort_unless($compra->gestion_abonos && (int) $compra->actividad_id === (int) $this->actividad->id
                    && (int) $compra->user_id === (int) $this->comprador->id, 403);
                $inscripcion = $compra->inscripciones()->where('user_id', $this->inscrito->id)->firstOrFail();
                if ($compra->pagos()->where('operacion_id', $this->operacionId)->exists()) {
                    return $compra;
                }
                $limites = $abonos->limites($this->actividad, $inscripcion->categoriaActividad, $compra->moneda_id, $compra);
                $total = ImporteMonetario::sumar(array_column($this->pagos, 'valor'));
                $abonos->validarMonto($limites, $total);
                if ($limites['final'] && count($this->pagos) !== 1) {
                    throw ValidationException::withMessages(['monto' => 'El saldo final se paga en un solo pago.']);
                }
                foreach ($this->pagos as $pago) {
                    $abonos->validarMedio($this->tipos()->findOrFail($pago['tipo_pago_id']), $pago['valor'], $limites['saldo'], $compra->moneda_id);
                }
                $abonos->reservarCupo($inscripcion);
                $registro->registrar($compra, $this->cajaActiva, $this->pagos, $this->operacionId, $inscripcion->actividad_categoria_id,
                    pagoCompleto: $limites['final'], periodoAbonoId: $limites['periodo']);
                if (! $this->compraActual) {
                    $formulario->guardarAdicionales($this->actividad, $inscripcion, $datos['camposAdicionales'] ?? []);
                    $formulario->guardar($inscripcion, $elementos, $datos['respuestas'] ?? [], $archivos);
                }

                return $compra;
            });
        } catch (Throwable $exception) {
            $formulario->limpiarArchivos($archivos);
            throw $exception;
        }

        return redirect()->route('taquilla.compraFinalizada', $compra);
    }

    private function autorizar(): void
    {
        abort_unless((int) $this->cajaActiva->user_id === (int) auth()->id() && auth()->check()
            && app(AbonosActividadService::class)->aplica($this->actividad) && $this->actividad->punto_de_pago
            && (int) $this->categoria->actividad_id === (int) $this->actividad->id && ! $this->categoria->solo_invitaciones_directas, 403);
        abort_unless($this->comprador->is($this->inscrito) || $this->comprador->parientesDelUsuario()->whereKey($this->inscrito->id)->exists(), 403);
    }

    private function tipos()
    {
        return TipoPago::query()->where('activo', true)->where('habilitado_punto_pago', true);
    }

    private function limites(AbonosActividadService $abonos): array
    {
        return $abonos->limites($this->actividad, $this->categoria, $this->moneda->id, $this->compraActual);
    }

    public function render()
    {
        $this->autorizar();

        return view('livewire.taquilla.procesar-abono', [
            'limites' => $this->limites(app(AbonosActividadService::class)),
            'tiposPagoDisponibles' => $this->tipos()->get(),
            'elementos' => $this->compraActual ? collect() : app(FormularioAbonoService::class)->elementos($this->actividad),
        ]);
    }
}
