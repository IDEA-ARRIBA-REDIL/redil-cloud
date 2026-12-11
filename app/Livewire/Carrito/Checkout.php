<?php

namespace App\Livewire\Carrito;

use App\Models\Actividad;
// Componentes de Livewire

use App\Models\ActividadCategoria; // Servicio canónico unificado
use App\Models\Compra;     // Asegúrate que esté importado
use App\Models\Configuracion;
use App\Models\EstadoPago;
use App\Models\IntentoPagoBepay;
use App\Models\Matricula;
use App\Models\Moneda;
use App\Models\Pago;
use App\Models\TipoIdentificacion;
use App\Models\TipoPago;
use App\Models\User;
use App\Services\AbonosActividadService;
use App\Services\AbonoZonaPagosService;
use App\Services\AccesoCompraAbonos;
use App\Services\BepayActividadService;
use App\Services\EstadoFinancieroService;
use App\Services\ZonaPagosService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Checkout extends Component
{
    public $actividad;

    public $carrito = [];

    public $totalCompra;

    public $compra;

    public $usuarioCompra;

    public $tiposPagoActividad;

    public $mostrarPaymentTabs;

    public $nombreComprador;

    public $tipoIdentificacionComprador;

    public $identificacionComprador;

    public $EmailComprador;

    public $telefonoComprador;

    public $configuracion;

    public $moneda;

    public $carritoActual;

    public $categoriaSeleccionada;

    public $fechaHoy;

    public $carritosAbono;

    // esto es para la accion del boton de pagar
    public $tipoPagoSeleccionado;

    public $estadoPagoSeleccionado;

    public $mensajito;

    public $valorAPagarAhora = 0;

    public $pagosAnteriores = [];

    public $valorTotalCategoria = 0;

    // Términos y condiciones
    public $aceptarTerminos = false;

    // Estado para nueva ventana y monitoreo en tiempo real de ZonaPagos
    public bool $esperandoPagoZonaPagos = false;

    public bool $tienePagoEnProcesoZonaPagos = false;

    public ?int $pagoIdEsperando = null;

    #[Locked]
    public ?int $borradorAbonoId = null;

    #[Locked]
    public ?string $referenciaBepay = null;

    public function mount(Actividad $actividad, Compra $compra)
    {
        $this->actividad = $actividad;
        $this->compra = $compra;
        $this->configuracion = Configuracion::find(1);
        $this->moneda = Moneda::find($this->compra->moneda_id);
        $this->mostrarPaymentTabs = true;

        if ($compra->gestion_abonos) {
            $this->autorizarCheckoutAbono();
            $borrador = app(AccesoCompraAbonos::class)->borrador($compra);
            abort_unless($borrador !== null, 404);
            $this->borradorAbonoId = $borrador->id;
            $this->valorAPagarAhora = $borrador->valor;
            $this->valorTotalCategoria = $compra->valor;
            $this->pagosAnteriores = app(EstadoFinancieroService::class)->pagosAprobados($compra)->get(['id', 'valor']);
            $this->tiposPagoActividad = $this->mediosAbono();
            $this->tipoPagoSeleccionado = $this->tiposPagoActividad->first()?->id;

            return;
        }

        $bepay = app(BepayActividadService::class);
        $puedeUsarBepay = (int) $compra->actividad_id === (int) $actividad->id && $bepay->permiteAcceso($compra);
        $this->referenciaBepay = $puedeUsarBepay ? $bepay->intentoEnCheckout($compra)?->referencia : null;
        $this->tiposPagoActividad = $this->actividad->tiposPago()->with('estadosPago')->get()
            ->filter(fn (TipoPago $tipo): bool => $tipo->key_reservada !== BepayActividadService::METODO
                || ($puedeUsarBepay && $bepay->disponible($compra, $tipo)))->values();
        $this->tipoPagoSeleccionado = $this->tiposPagoActividad->first()?->id;

        if (auth()->check()) {
            $this->usuarioCompra = User::find($compra->user_id);
        }

        // Detectar si la compra ya tiene un pago en proceso activo con ZonaPagos
        $pagoPendienteZona = Pago::where('compra_id', $compra->id)
            ->whereHas('tipoPago', fn ($q) => $q->where('key_reservada', 'zona'))
            ->whereHas('estadoPago', fn ($q) => $q->where('estado_pendiente', true))
            ->whereNotNull('payment_url')
            ->latest('id')
            ->first();

        if ($pagoPendienteZona) {
            $this->esperandoPagoZonaPagos = true;
            $this->pagoIdEsperando = $pagoPendienteZona->id;
            $this->tienePagoEnProcesoZonaPagos = true;
        }

        // --- INICIO DE LA CORRECCIÓN DE LÓGICA ---
        if ($actividad->tipo->permite_abonos) {
            // 1. Obtenemos el item del carrito temporal que se va a pagar AHORA.
            $abonoActual = $compra->carritos()->latest()->first();
            $this->valorAPagarAhora = $abonoActual ? $abonoActual->precio : 0;

            // 2. Obtenemos el historial de pagos YA REALIZADOS (excluyendo el que se acaba de crear).
            $this->pagosAnteriores = Pago::where('compra_id', $compra->id)
                ->where('id', '!=', $abonoActual?->pago_id)
                ->get();

            // 3. Obtenemos el valor total de la categoría para mostrarlo en el resumen.
            if ($abonoActual) {
                $categoria = ActividadCategoria::find($abonoActual->actividad_categoria_id);
                $this->valorTotalCategoria = $categoria->monedas()
                    ->where('moneda_id', $this->compra->moneda_id)
                    ->first()?->pivot->valor ?? 0;
            }

            // Pasamos el item actual a la propiedad que usa la vista para el resumen
            $this->carritosAbono = $compra->carritos()->where('fecha', Carbon::now()->format('Y-m-d'))->get();
        } else {
            // Para compras normales, el valor a pagar es el total de la compra.
            $this->valorAPagarAhora = $this->compra->valor;
        }

        // Inicializar con el primer tipo de pago (si existe)
        if ($this->tiposPagoActividad->isNotEmpty()) {
            $this->tipoPagoSeleccionado = $this->tiposPagoActividad->first()->id;
        }
    }

    protected function rules(): array
    {
        // Las reglas solo se aplican si el usuario es un invitado.
        if (! auth()->check()) {
            $reglas = [
                'nombreComprador' => 'required|string|min:3',
                'identificacionComprador' => 'required|string|min:5',
                'EmailComprador' => 'required|email',
                'telefonoComprador' => 'required|string|min:7',
                'telefonoComprador' => 'required|string|min:7',
                'aceptarTerminos' => $this->actividad->terminos_y_condiciones ? 'accepted' : 'nullable',
            ];

            if ($this->actividad->permiteCarritoSinSesion()) {
                $reglas['tipoIdentificacionComprador'] = [
                    'bail',
                    'nullable',
                    'integer',
                    Rule::exists(TipoIdentificacion::class, 'id')->where('activo', true)->withoutTrashed(),
                ];
            }

            return $reglas;
        }

        // Si el usuario está autenticado, validamos solo los términos si existen
        return [
            'aceptarTerminos' => $this->actividad->terminos_y_condiciones ? 'accepted' : 'nullable',
        ];
    }

    protected function messages(): array
    {
        return [
            'nombreComprador.required' => 'El nombre completo es obligatorio.',
            'tipoIdentificacionComprador.integer' => 'Selecciona un tipo de identificación válido.',
            'tipoIdentificacionComprador.exists' => 'Selecciona un tipo de identificación disponible.',
            'identificacionComprador.required' => 'El número de identificación es obligatorio.',
            'EmailComprador.required' => 'El correo electrónico es obligatorio.',
            'EmailComprador.email' => 'El formato del correo no es válido.',
            'telefonoComprador.required' => 'El número de teléfono es obligatorio.',
            'telefonoComprador.required' => 'El número de teléfono es obligatorio.',
            'aceptarTerminos.accepted' => 'Debes aceptar los términos y condiciones para continuar.',
        ];
    }

    public function redirigirAtras()
    {
        // Lógica específica para Escuelas
        if ($this->actividad->tipo->tipo_escuelas) {
            if ($this->configuracion->envio_material) {
                return redirect()->route('carrito.destinatario', ['actividad' => $this->actividad]);
            } elseif ($this->actividad->elementos->count() > 0) {
                return redirect()->route('carrito.formulario', ['compra' => $this->compra, 'actividad' => $this->actividad]);
            } else {
                return redirect()->route('carrito.escuelasCarrito', ['actividad' => $this->actividad, 'primeraVez' => 0, 'compra' => $this->compra->id]);
            }
        }

        // Lógica estándar para otras actividades
        if ($this->actividad->elementos->count() > 0) {
            return redirect()->route('carrito.formulario', ['compra' => $this->compra, 'actividad' => $this->actividad]);
        } else {
            return redirect()->route('carrito.carrito', ['compra' => $this->compra, 'actividad' => $this->actividad, 'primeraVez' => 0]);
        }
    }

    public function redirigirAtrasAbono()
    {
        if ($this->compra->gestion_abonos) {
            $this->autorizarCheckoutAbono();
            $this->volverACompraAbonos();

            return;
        }

        if ($this->actividad->elementos->count() > 0) {
            return redirect()->route('carrito.formulario', ['compra' => $this->compra, 'actividad' => $this->actividad]);
        } else {
            return redirect()->route('carrito.abonoCarrito', ['compra' => $this->compra, 'actividad' => $this->actividad, 'primeraVez' => 0]);
        }
    }

    public function procesarPago(): void
    {
        if ($this->compra->gestion_abonos) {
            $this->procesarAbono();

            return;
        }

        // Validar términos y condiciones si aplica
        if ($this->actividad->terminos_y_condiciones) {
            $this->validate([
                'aceptarTerminos' => 'accepted',
            ]);
        }

        // Validación de datos del comprador para invitados (si no está autenticado)
        if (! auth()->check()) {
            $this->validate();
        }

        $bloqueo = Cache::lock('carrito:pago:'.(tenant('id') ?? request()->getHost()).':'.$this->compra->id, 120);
        if (! $bloqueo->get()) {
            return;
        }
        try {
            $this->procesarCompra();
        } finally {
            $bloqueo->release();
        }
    }

    private function procesarCompra(): void
    {
        $bepay = app(BepayActividadService::class);
        if ($intento = $bepay->intentoEnCheckout($this->compra->refresh())) {
            abort_unless($bepay->permiteAcceso($this->compra), 403);
            $this->redirectRoute('bepay.retorno', ['referencia' => $intento->referencia]);

            return;
        }

        $tipoPago = TipoPago::find($this->tipoPagoSeleccionado);
        if (! $tipoPago) {
            $this->dispatch('mostrarMensaje', ['tipo' => 'error', 'titulo' => 'Error', 'mensaje' => 'Método de pago no válido.']);

            return;
        }

        if ($tipoPago->key_reservada === BepayActividadService::METODO) {
            abort_unless((int) $this->compra->actividad_id === (int) $this->actividad->id, 403);
            $intento = $bepay->iniciar($this->compra, $tipoPago->id);
            if ($this->urlBepayPendiente($intento)) {
                $this->redirect($intento->pago->payment_url);
            } else {
                $this->redirectRoute('bepay.retorno', ['referencia' => $intento->referencia]);
            }

            return;
        }

        if ($tipoPago->id == 5) {
            $this->procesarPagoEfectivoPDP($tipoPago);

            return;
        }

        switch ($tipoPago->key_reservada) {
            case 'zona':
                $this->procesarPagoZonaPagos($tipoPago);
                break;
            default:
                $this->dispatch('mostrarMensaje', ['tipo' => 'error', 'titulo' => 'Error', 'mensaje' => 'Procesador para este método de pago no implementado.']);
                break;
        }
    }

    private function procesarAbono(): void
    {
        $this->autorizarCheckoutAbono();
        $this->validate([
            'tipoPagoSeleccionado' => ['required', 'integer'],
            'aceptarTerminos' => $this->actividad->terminos_y_condiciones ? 'accepted' : 'nullable',
        ], ['tipoPagoSeleccionado.required' => 'Selecciona un medio de pago.']);

        $acceso = app(AccesoCompraAbonos::class);
        $borrador = $acceso->borrador($this->compra);
        if (! $borrador || $borrador->id !== $this->borradorAbonoId) {
            $this->volverACompraAbonos('Revisa el abono actual de la compra.');

            return;
        }

        $tipo = $this->mediosAbono()->find($this->tipoPagoSeleccionado);
        if (! $tipo) {
            throw ValidationException::withMessages(['tipoPagoSeleccionado' => 'Selecciona un medio de pago disponible para esta compra.']);
        }

        if ($tipo->key_reservada === 'zona') {
            $url = app(AbonoZonaPagosService::class)->iniciar($this->compra, $borrador->id, $tipo->id);
            $acceso->retirarBorrador($this->compra, $borrador);
            if ($url) {
                $this->redirect($url);
            } else {
                $this->volverACompraAbonos('El intento está en verificación. Puedes consultar su estado aquí.');
            }

            return;
        }

        if ($tipo->key_reservada === BepayActividadService::METODO) {
            $intento = app(BepayActividadService::class)->iniciar($this->compra, $tipo->id, $borrador->id);
            $acceso->retirarBorrador($this->compra, $borrador);
            if ($this->urlBepayPendiente($intento)) {
                $this->redirect($intento->pago->payment_url);
            } else {
                $this->volverACompraAbonos($intento->estado_externo === 'INICIO_RECHAZADO'
                    ? 'BePay rechazó el inicio del cobro. Puedes preparar otro abono.'
                    : 'El intento de BePay está en verificación.');
            }

            return;
        }

        $abonos = app(AbonosActividadService::class);
        if (data_get($borrador->gateway_response, 'abono_inicio_fallido') || ! $abonos->venceBorrador($borrador)->isFuture()) {
            $this->volverACompraAbonos();

            return;
        }

        $categoria = $this->compra->inscripciones()->firstOrFail()->categoriaActividad;
        $limites = $abonos->limites($this->actividad, $categoria, $this->compra->moneda_id, $this->compra, $borrador->id);
        $abonos->validarMonto($limites, $borrador->valor, $tipo, $this->compra->moneda_id);
        if ($abonos->expirarBorrador($borrador, soloVencidos: false)) {
            $acceso->retirarBorrador($this->compra, $borrador);
            $this->volverACompraAbonos('Para continuar en el punto de pago, presenta la compra #'.$this->compra->id.' y tu identificación.');

            return;
        }

        $this->volverACompraAbonos();
    }

    private function autorizarCheckoutAbono(): void
    {
        abort_unless((int) $this->compra->actividad_id === (int) $this->actividad->id
            && app(AbonosActividadService::class)->aplica($this->actividad)
            && app(AccesoCompraAbonos::class)->permite($this->compra), 403);
    }

    private function mediosAbono(): Collection
    {
        $medioEnLinea = app(AbonosActividadService::class)->medioEnLineaDeCompra($this->compra);

        return $this->actividad->tiposPago()->where('tipos_pago.activo', true)
            ->where(fn ($tipos) => $tipos->whereNull('tipos_pago.unica_moneda_id')
                ->orWhere('tipos_pago.unica_moneda_id', $this->compra->moneda_id))
            ->get()->filter(fn (TipoPago $tipo): bool => match ($tipo->key_reservada) {
                'zona' => $medioEnLinea === null || $tipo->id === $medioEnLinea,
                BepayActividadService::METODO => ($medioEnLinea === null || $tipo->id === $medioEnLinea)
                    && app(BepayActividadService::class)->disponible($this->compra, $tipo),
                default => $this->permiteAbonoEnPuntoDePago($tipo),
            })->values();
    }

    private function urlBepayPendiente(IntentoPagoBepay $intento): bool
    {
        return $intento->revision === null && $intento->pago->estadoPago?->estado_pendiente && filled($intento->pago->payment_url);
    }

    private function permiteAbonoEnPuntoDePago(TipoPago $tipo): bool
    {
        return $tipo->habilitado_punto_pago && $this->actividad->punto_de_pago && $this->compra->user_id !== null;
    }

    private function volverACompraAbonos(?string $aviso = null): void
    {
        if ($aviso !== null) {
            session()->flash('abono_aviso', $aviso);
        }
        $this->redirectRoute('carrito.abonoCarrito', ['compra' => $this->compra, 'actividad' => $this->actividad, 'primeraVez' => 0]);
    }

    private function procesarPagoEfectivoPDP(TipoPago $tipoPago): void
    {
        abort_if($this->compra?->gestion_abonos, 404);
        if (! $this->compra) {
            $this->dispatch('mostrarMensaje', ['tipo' => 'error', 'titulo' => 'Error', 'mensaje' => 'No se encuentra una compra válida para procesar.']);

            return;
        }

        if (empty($this->estadoPagoSeleccionado)) {
            $this->dispatch('mostrarMensaje', ['tipo' => 'error', 'titulo' => 'Atención', 'mensaje' => 'Debes seleccionar un estado para registrar el pago.']);

            return;
        }

        $this->actualizarDatosComprador();

        $pagoParaProcesar = Pago::where('compra_id', $this->compra->id)->latest()->first();

        if (! $pagoParaProcesar) {
            $this->dispatch('mostrarMensaje', ['tipo' => 'error', 'titulo' => 'Error', 'mensaje' => 'El registro de pago asociado es inválido.']);

            return;
        }

        // Actualizar pago con el estado seleccionado manualmente
        $pagoParaProcesar->update([
            'tipo_pago_id' => $this->tipoPagoSeleccionado,
            'estado_pago_id' => $this->estadoPagoSeleccionado,
            'fecha' => now(),
        ]);

        // Verificar el estado para actualizar la compra
        $estado = \App\Models\EstadoPago::find($this->estadoPagoSeleccionado);

        // Si es escuelas, actualizar matrícula
        if ($this->actividad->tipo->tipo_escuelas) {
            $matriculas = \App\Models\Matricula::where(function ($query) use ($pagoParaProcesar) {
                $query->where('referencia_pago', (string) $pagoParaProcesar->id)
                    ->orWhere('referencia_pago', (string) $pagoParaProcesar->compra_id)
                    ->orWhere('pago_id', $pagoParaProcesar->id)
                    ->orWhere('compra_id', $pagoParaProcesar->compra_id);
            })->get();

            foreach ($matriculas as $mat) {
                $datosMat = ['tipo_pago_id' => $this->tipoPagoSeleccionado];
                if ($estado && $estado->estado_final_inscripcion) {
                    $datosMat['estado_pago_matricula'] = 'pagada';
                    $datosMat['estado_pago_id'] = $estado->id;
                }
                $mat->update($datosMat);
                if ($estado && $estado->estado_final_inscripcion) {
                    $mat->aplicarEfectosMatricula();
                }
            }
        }

        // Actualizar el estado de la compra basado en flags del EstadoPago
        if ($estado->estado_final_inscripcion) {
            $this->compra->update(['estado' => 3]); // 3 = PAGADA / FINALIZADA
        } elseif ($estado->estado_anulado_inscripcion) {
            $this->compra->update(['estado' => 4]); // 4 = ANULADA / ERROR
        } elseif ($estado->estado_pendiente) {
            $this->compra->update(['estado' => 1]); // 1 = PENDIENTE / INICIADA
        }

        // Redirigir a la vista de compra finalizada
        $this->redirectRoute('carrito.compraFinalizada', ['pago' => $pagoParaProcesar->id]);
    }

    private function actualizarDatosComprador(): void
    {
        if (auth()->check()) {
            $this->nombreComprador = $this->usuarioCompra->nombre(3) ?: 'Usuario Redil';
            $this->identificacionComprador = $this->usuarioCompra->identificacion ?: '000000000';
            $this->EmailComprador = $this->usuarioCompra->email ?: 'sin-email@redil.com';
            $this->telefonoComprador = $this->usuarioCompra->telefono_movil ?: '111111111';
        }

        $datosCompra = [
            'nombre_completo_comprador' => $this->nombreComprador,
            'identificacion_comprador' => $this->identificacionComprador,
            'email_comprador' => $this->EmailComprador,
            'telefono_comprador' => $this->telefonoComprador,
        ];

        if (auth()->guest() && $this->actividad->permiteCarritoSinSesion()) {
            $datos = $this->validateOnly('tipoIdentificacionComprador');
            $tipoIdentificacion = $datos['tipoIdentificacionComprador'] ?? null;
            if (filled($tipoIdentificacion)) {
                $datosCompra['tipo_identificacion_comprador_id'] = (int) $tipoIdentificacion;
            }
        }

        $this->compra->update($datosCompra);
    }

    private function procesarPagoZonaPagos(TipoPago $tipoPago): void
    {
        abort_if($this->compra?->gestion_abonos, 404);
        if (! $this->compra) {
            $this->dispatch('mostrarMensaje', ['tipo' => 'error', 'titulo' => 'Error', 'mensaje' => 'No se encuentra una compra válida para procesar.']);

            return;
        }

        $this->actualizarDatosComprador();

        // Separamos nombre y apellido para enviarlos por separado a ZonaPagos.
        // El servicio también hace esta separación como fallback, pero es mejor
        // hacerlo aquí donde tenemos acceso al modelo de usuario completo.
        $nombreCompleto = trim($this->nombreComprador);
        $partes = explode(' ', $nombreCompleto, 2);
        $nombre = $partes[0];
        $apellido = $partes[1] ?? '.';

        // Se preparan los datos para el servicio de pagos
        $datosComprador = [
            'nombre' => $nombre,
            'apellido' => $apellido,
            'identificacion' => $this->identificacionComprador,
            'email' => $this->EmailComprador,
            'telefono' => $this->telefonoComprador,
        ];

        // 1. Verificar que no exista ya un intento activo en proceso con ZonaPagos (evitar duplicados)
        $pagoActivoZona = Pago::where('compra_id', $this->compra->id)
            ->whereHas('tipoPago', fn ($q) => $q->where('key_reservada', 'zona'))
            ->whereHas('estadoPago', fn ($q) => $q->where('estado_pendiente', true))
            ->whereNotNull('payment_url')
            ->latest('id')
            ->first();

        if ($pagoActivoZona) {
            $this->esperandoPagoZonaPagos = true;
            $this->tienePagoEnProcesoZonaPagos = true;
            $this->pagoIdEsperando = $pagoActivoZona->id;

            return;
        }

        // 2. Buscamos el estado inicial por defecto para ZonaPagos ANTES de mutar el pago
        $estadoInicial = $tipoPago->estadosPago()->where('estado_inicial_defecto', true)->first();

        if (! $estadoInicial) {
            $this->dispatch('mostrarMensaje', [
                'tipo' => 'error',
                'titulo' => 'Error de Configuración',
                'mensaje' => "El método de pago <b>'{$tipoPago->nombre}'</b> (ID: {$this->tipoPagoSeleccionado}) no tiene un <b>estado inicial por defecto</b> configurado en la base de datos.<br><small>Por favor, verifica la tabla 'estados_pago'.</small>",
            ]);

            return;
        }

        // 3. Reutilizar únicamente un pago borrador sin enviar a pasarela.
        // Si el último intento ya fue rechazado/anulado/enviado, creamos un Pago NUEVO
        // para garantizar un str_id_pago único (P-{id}) según la especificación de ZonaPagos.
        $pagoParaProcesar = Pago::where('compra_id', $this->compra->id)
            ->whereNull('payment_url')
            ->where(function ($query) {
                $query->whereNull('tipo_pago_id')
                    ->orWhereNull('estado_pago_id');
            })
            ->latest('id')
            ->first();

        if (! $pagoParaProcesar) {
            $pagoParaProcesar = Pago::create([
                'compra_id' => $this->compra->id,
                'moneda_id' => $this->compra->moneda_id,
                'valor' => $this->valorAPagarAhora ?: $this->compra->valor,
                'fecha' => now(),
                'tipo_pago_id' => null,
                'estado_pago_id' => null,
            ]);
        }

        // 4. Actualizamos el pago con ZonaPagos y su estado inicial pendiente (999)
        $pagoParaProcesar->update([
            'tipo_pago_id' => $this->tipoPagoSeleccionado,
            'estado_pago_id' => $estadoInicial->id,
        ]);

        $this->compra->update([
            'estado' => Compra::EN_PASARELA,
            'metodo_pago_id' => $this->tipoPagoSeleccionado,
        ]);

        // Si es una actividad tipo escuela, sincronizamos explícitamente compra_id, pago_id, tipo_pago_id y estado_pago_id
        if ($this->actividad->tipo->tipo_escuelas) {
            Matricula::where(function ($query) use ($pagoParaProcesar) {
                $query->where('compra_id', $this->compra->id)
                    ->orWhere('pago_id', $pagoParaProcesar->id)
                    ->orWhere('referencia_pago', (string) $pagoParaProcesar->id);
            })
                ->where('estado_pago_matricula', 'pendiente')
                ->update([
                    'compra_id' => $this->compra->id,
                    'pago_id' => $pagoParaProcesar->id,
                    'tipo_pago_id' => $this->tipoPagoSeleccionado,
                    'estado_pago_id' => $estadoInicial->id,
                ]);
        }

        // 5. Determinar tipo de compra para str_opcional1
        $tipoCompra = 'COMPRA GENERAL';
        if ($this->actividad->tipo->permite_abonos) {
            $tipoCompra = 'ABONO';
        } elseif ($this->actividad->tipo->tipo_escuelas) {
            $tipoCompra = 'ESCUELAS';
        }

        // 6. Iniciar pago en el servicio canónico ZonaPagosService
        $pagoParaProcesar->load('tipoPago', 'compra.actividad');
        $zonaPagosService = app(ZonaPagosService::class);
        $resultado = $zonaPagosService->iniciarPago($pagoParaProcesar, $datosComprador, $tipoCompra);

        if ($resultado['success']) {
            $pagoParaProcesar->update([
                'payment_url' => $resultado['payment_url'],
                'gateway_response' => $resultado['gateway_response'],
            ]);

            $this->esperandoPagoZonaPagos = true;
            $this->pagoIdEsperando = $pagoParaProcesar->id;

            // Despacha evento al navegador para abrir la pasarela en una nueva pestaña (_blank)
            $this->dispatch('abrirPasarelaZonaPagos', url: $resultado['payment_url']);
        } else {
            // Si InicioPago falló, revertimos el pago a borrador sin bloquear al usuario en espera
            $pagoParaProcesar->update([
                'tipo_pago_id' => null,
                'estado_pago_id' => null,
                'gateway_response' => $resultado['response'] ?? ['error' => $resultado['message'] ?? 'Error al iniciar pago'],
            ]);
            $this->compra->update(['estado' => Compra::PENDIENTE]);

            $mensajeError = $resultado['message'] ?? 'No se pudo iniciar el proceso de pago.';
            $detalleError = isset($resultado['response']) ? json_encode($resultado['response'], JSON_PRETTY_PRINT) : 'Sin respuesta adicional.';

            Log::error('Error ZonaPagos: '.$mensajeError, ['response' => $resultado['response'] ?? []]);

            $this->dispatch('mostrarMensaje', [
                'tipo' => 'error',
                'titulo' => 'Error de Pasarela',
                'mensaje' => "<b>{$mensajeError}</b><br><br><p class='text-start small'>Detalle técnico:<br><code style='font-size: 10px;'>".e($detalleError).'</code></p>',
            ]);
        }
    }

    /**
     * Consulta automáticamente el estado del pago en tiempo real cuando el usuario
     * está en la pantalla de espera mientras completa la transacción en la otra pestaña.
     */
    public function consultarEstadoPagoAuto()
    {
        abort_if($this->compra?->gestion_abonos, 404);
        if (! $this->pagoIdEsperando) {
            return;
        }

        $pago = $this->compra->pagos()->with(['estadoPago', 'compra.inscripciones', 'tipoPago'])
            ->whereRelation('tipoPago', 'key_reservada', 'zona')->find($this->pagoIdEsperando);

        if (! $pago) {
            return;
        }

        // 1. Verificar si la BD ya fue actualizada (vía Callback GET o Sonda)
        if ($pago->estadoPago && ! $pago->estadoPago->estado_pendiente) {
            return $this->finalizarYRedirigirAPerfil($pago);
        }

        // 2. Si continúa pendiente en BD, sincronizar proactivamente usando el servicio canónico
        $resultado = app(ZonaPagosService::class)->sincronizarPagoDesdePasarela($pago, evaluarAbandono: false);

        if ($resultado['success']) {
            $pagoActualizado = $resultado['pago']->load('estadoPago');
            if ($pagoActualizado->estadoPago && ! $pagoActualizado->estadoPago->estado_pendiente) {
                return $this->finalizarYRedirigirAPerfil($pagoActualizado);
            }
        }
    }

    /**
     * Finaliza la espera y redirige la ventana principal al perfil de la actividad.
     */
    private function finalizarYRedirigirAPerfil(Pago $pago)
    {
        $this->esperandoPagoZonaPagos = false;
        $estado = $pago->estadoPago;

        if ($estado && $estado->estado_final_inscripcion) {
            session()->flash('success', '¡Tu pago se procesó exitosamente! Gracias por tu registro.');
        } else {
            session()->flash('warning', 'El proceso de pago finalizó con el estado: '.($estado->nombre ?? 'Sin estado'));
        }

        return redirect()->route('actividades.perfil', $this->actividad);
    }

    public function render()
    {
        if ($this->compra->gestion_abonos) {
            $this->autorizarCheckoutAbono();
        }
        $mostrarTipoIdentificacion = ! $this->compra->gestion_abonos && auth()->guest() && $this->actividad->permiteCarritoSinSesion();

        return view('livewire.carrito.checkout', [
            'tiposIdentificacion' => $mostrarTipoIdentificacion ? TipoIdentificacion::paraSelect()->get(['id', 'nombre']) : null,
            'mediosPuntoPagoAbono' => $this->compra->gestion_abonos
                ? $this->tiposPagoActividad->filter(fn (TipoPago $tipo): bool => $this->permiteAbonoEnPuntoDePago($tipo))->modelKeys()
                : [],
        ]);
    }
}
