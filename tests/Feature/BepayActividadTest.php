<?php

namespace Tests\Feature;

use App\Http\Middleware\LocaleMiddleware;
use App\Http\Middleware\RevisarSuspensionTenant;
use App\Jobs\EnviarConfirmacionAbono;
use App\Jobs\EnviarConfirmacionBepay;
use App\Livewire\Carrito\Carrito;
use App\Livewire\Carrito\Checkout;
use App\Mail\CompraConfirmacionMail;
use App\Models\Abono;
use App\Models\Actividad;
use App\Models\ActividadCategoria;
use App\Models\Compra;
use App\Models\Inscripcion;
use App\Models\IntentoPagoBepay;
use App\Models\Moneda;
use App\Models\Tenant;
use App\Models\TipoPago;
use App\Services\AbonosActividadService;
use App\Services\AccesoCompraAbonos;
use App\Services\BepayActividadService;
use App\Services\BepayClient;
use App\Services\EstadoFinancieroService;
use Database\Seeders\BepayTipoPagoSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Tests\TestCase;

class BepayActividadTest extends TestCase
{
    private const CUENTA = 71;

    private const LINK = 'https://app.bepay.com.co/pagar/prueba';

    private string $directorio;

    private Actividad $actividad;

    private ActividadCategoria $categoria;

    private Moneda $moneda;

    private TipoPago $tipo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directorio = sys_get_temp_dir().'/redil-bepay-'.Str::random(16);
        File::ensureDirectoryExists($this->directorio, 0700);
        config([
            'database.default' => 'bepay_pruebas',
            'database.connections.bepay_pruebas' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true],
            'bepay.directorio_credenciales' => $this->directorio,
            'view.compiled' => $this->directorio,
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'cache.default' => 'array',
            'session.driver' => 'array',
            'queue.default' => 'sync',
            'logging.default' => 'null',
        ]);

        $tenant = new Tenant;
        $tenant->id = 'iglesia_bepay_prueba';
        tenancy()->tenant = $tenant;
        tenancy()->initialized = true;
        $this->credenciales($tenant->id);
        $this->withoutMiddleware([
            InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class, RevisarSuspensionTenant::class, LocaleMiddleware::class,
        ]);
        $this->withoutVite();
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        $this->viajar(0);
        $this->crearEsquema();

        DB::table('tipos_actividad')->insert([
            'id' => 1, 'nombre' => 'Evento de prueba', 'descripcion' => '', 'permite_abonos' => false,
            'requiere_inicio_sesion' => false, 'tipo_escuelas' => false,
        ]);
        $this->actividad = Actividad::create([
            'nombre' => 'Encuentro de prueba', 'tipo_actividad_id' => 1, 'activa' => true,
            'fecha_visualizacion' => '2026-12-01', 'fecha_inicio' => '2026-12-25', 'fecha_cierre' => '2026-12-25',
        ]);
        $this->categoria = $this->actividad->categorias()->create(['nombre' => 'General', 'aforo' => 8, 'aforo_ocupado' => 0]);
        $this->moneda = Moneda::query()->create(['nombre' => 'Pesos', 'nombre_corto' => 'COP', 'donacion_maxima' => 0, 'codigo_alpha' => 'co']);
        $this->categoria->monedas()->attach($this->moneda->id, ['valor' => 100000]);
        $this->seed(BepayTipoPagoSeeder::class);
        $this->tipo = TipoPago::query()->where('key_reservada', 'bepay')->sole();
        $this->tipo->update(['account_id' => (string) self::CUENTA, 'activo' => true]);
        $this->actividad->tiposPago()->attach($this->tipo->id);
    }

    protected function tearDown(): void
    {
        if (isset($this->directorio)) {
            File::deleteDirectory($this->directorio);
        }
        parent::tearDown();
    }

    public function test_checkout_completo_confirma_una_vez_aunque_el_usuario_no_regrese(): void
    {
        $compra = $this->compraCompleta();
        $this->simular(Http::sequence()
            ->push($this->resultado('ide-compra', '100000.00', 'PENDING'))
            ->push($this->resultado('ide-compra', '100000.00')));

        $this->checkout($compra)->call('procesarPago')->assertHasNoErrors()->assertRedirect(self::LINK);
        $intento = IntentoPagoBepay::query()->sole();
        Http::assertSent(fn (Request $peticion): bool => $peticion->method() === 'POST'
            && str_ends_with($peticion->url(), '/checkout/transactions')
            && $peticion->hasHeader('Authorization', 'Bearer token-bepay-de-pruebas')
            && $peticion['reference'] === $intento->referencia && $peticion['total'] === '100000.00'
            && $peticion['extra2'] === $intento->referencia && $peticion['currency_code'] === 'COP');

        $this->get('/pagos/zonapagos/callback?id_pago=P-'.$intento->pago_id)->assertNotFound();
        $this->webhook('ide-compra')->assertOk();
        $this->assertSame(Compra::EN_PASARELA, $compra->fresh()->estado);
        $this->assertSame(Inscripcion::ESTADO_PENDIENTE, $compra->inscripciones()->sole()->estado);
        Queue::assertNothingPushed();

        $this->viajar(16);
        $this->webhook('ide-compra')->assertOk();
        $this->webhook('ide-compra')->assertOk();
        $this->get(route('bepay.retorno', ['referencia' => $intento->referencia]))
            ->assertRedirect(route('carrito.compraFinalizada', ['pago' => $intento->pago_id]));
        $this->assertSame(Compra::PAGADA, $compra->fresh()->estado);
        $this->assertSame(Inscripcion::ESTADO_REALIZADA, $compra->inscripciones()->sole()->estado);
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);
        $this->assertSame('12345', $intento->fresh()->pago->gateway_transaction_id);
        Queue::assertPushed(EnviarConfirmacionBepay::class, 1);
        $trabajo = Queue::pushed(EnviarConfirmacionBepay::class)->sole();
        $trabajo->handle();
        $trabajo->handle();
        Mail::assertSent(CompraConfirmacionMail::class, 1);
        Http::assertSentCount(4);
    }

    public function test_dos_abonos_comparten_compra_y_solo_liquidan_al_confirmar_el_saldo(): void
    {
        DB::table('tipos_actividad')->where('id', 1)->update(['permite_abonos' => true]);
        $abonos = app(AbonosActividadService::class);
        Abono::create(['fecha_inicio' => today(), 'fecha_fin' => today()->addDays(5)])
            ->abonoCategorias()->create(['actividad_categoria_id' => $this->categoria->id, 'moneda_id' => $this->moneda->id, 'valor' => 0]);
        $compra = DB::transaction(fn () => $abonos->nuevaCompra($this->actividad, $this->categoria, $this->moneda->id, null, null, [
            'nombre' => 'Comprador de prueba', 'email' => 'comprador@example.test', 'tipo_identificacion_id' => 1,
            'identificacion' => '987654321', 'telefono' => '3001234567',
        ]));
        $acceso = app(AccesoCompraAbonos::class);
        $acceso->conceder($compra);
        $creacion = Http::sequence()->push($this->enlace('ide-primero'))->push($this->enlace('ide-final'));
        $estados = Http::sequence()->push($this->resultado('ide-primero', '25000.00'))->push($this->resultado('ide-final', '75000.00'));
        $this->simular($estados, $creacion);

        $acceso->guardarBorrador($compra, $abonos->prepararIntento($compra, '25000.00'));
        $this->checkout($compra)->call('procesarPago')->assertHasNoErrors()->assertRedirect(self::LINK);
        $this->webhook('ide-primero')->assertOk();
        $this->assertSame('75000.00', $abonos->limites($this->actividad, $this->categoria, $this->moneda->id, $compra)['saldo']);
        $this->assertSame(Compra::PENDIENTE, $compra->fresh()->estado);
        $this->assertFalse($abonos->habilitaAsistencia($compra->inscripciones()->sole()));
        Queue::assertNothingPushed();

        $acceso->guardarBorrador($compra, $abonos->prepararIntento($compra, '75000.00'));
        $this->checkout($compra)->call('procesarPago')->assertHasNoErrors()->assertRedirect(self::LINK);
        $this->webhook('ide-final')->assertOk();
        $this->assertSame(2, $compra->pagos()->count());
        $this->assertSame(Compra::PAGADA, $compra->fresh()->estado);
        $this->assertTrue($abonos->habilitaAsistencia($compra->inscripciones()->sole()));
        Queue::assertPushed(EnviarConfirmacionAbono::class, 1);
        Queue::pushed(EnviarConfirmacionAbono::class)->sole()->handle($abonos, app(EstadoFinancieroService::class));
        Mail::assertSent(CompraConfirmacionMail::class, 1);
    }

    public function test_sonda_recupera_el_intento_al_perder_la_respuesta_de_creacion(): void
    {
        $compra = $this->compraCompleta();
        $this->simular(Http::sequence()->push($this->resultado('ide-recuperado', '100000.00')), Http::sequence()->pushStatus(503), [
            BepayClient::API.'/api/v1/transactions/getTransactionsBy/*' => Http::response([
                'success' => true, 'data' => [['transaction_ide' => 'ide-recuperado', 'link' => self::LINK]],
            ]),
        ]);

        $bepay = app(BepayActividadService::class);
        $intento = $bepay->iniciar($compra, $this->tipo->id);
        $this->assertNull($intento->ide);
        $this->assertSame($intento->id, $bepay->iniciar($compra->fresh(), $this->tipo->id)->id);
        Http::assertSentCount(2);

        $this->viajar(16);
        $this->artisan('pagos:verificar-bepay')->assertSuccessful();
        $this->assertSame('ide-recuperado', $intento->fresh()->ide);
        $this->assertSame(Compra::PAGADA, $compra->fresh()->estado);
        $this->assertSame(1, IntentoPagoBepay::query()->count());
        Http::assertSentCount(4);
    }

    public function test_rechazo_confirmado_devuelve_el_cupo_una_vez(): void
    {
        $compra = $this->compraCompleta();
        $this->simular(Http::sequence()
            ->push($this->resultado('ide-compra', '100000.00', 'REJECTED'))
            ->push($this->resultado('ide-compra', '100000.00', 'REJECTED')));
        $intento = app(BepayActividadService::class)->iniciar($compra, $this->tipo->id);
        $this->webhook('ide-compra')->assertOk();
        $this->assertSame(Compra::ANULADA, $compra->fresh()->estado);
        $this->assertTrue($intento->fresh()->cupo_liberado);
        $this->assertSame(0, $this->categoria->fresh()->aforo_ocupado);

        $this->categoria->increment('aforo_ocupado');
        $this->viajar(16);
        $this->webhook('ide-compra')->assertOk();
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);
        Mail::assertNothingSent();
    }

    public function test_diferencias_de_cuenta_o_importe_no_acreditan_el_pago(): void
    {
        $compra = $this->compraCompleta();
        $dato = $this->resultado('ide-compra', '100000.00');
        $dato['data']['account_id'] = 29;
        $this->simular(Http::sequence()->push($dato)->push($this->resultado('ide-compra', '99999.99')));

        $intento = app(BepayActividadService::class)->iniciar($compra, $this->tipo->id);
        $this->webhook('ide-compra')->assertOk();
        $this->assertSame('transaccion_inconsistente', $intento->fresh()->revision);

        $this->viajar(16);
        $this->webhook('ide-compra')->assertOk();
        $this->assertSame('importe_o_moneda_inconsistente', $intento->fresh()->revision);
        $this->assertSame(Compra::EN_PASARELA, $compra->fresh()->estado);
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);
        Mail::assertNothingSent();
    }

    public function test_carrito_toma_la_tarifa_del_servidor_y_recuerda_al_comprador_externo(): void
    {
        $this->actividad->monedas()->attach($this->moneda->id);
        Livewire::test(Carrito::class, ['actividad' => $this->actividad])
            ->set('nombreComprador', 'Comprador de prueba')->set('tipoIdentificacionComprador', 1)
            ->set('identificacionComprador', '987654321')->set('EmailComprador', 'comprador@example.test')
            ->set('telefonoComprador', '3001234567')
            ->set('carrito', [$this->categoria->id => ['id' => $this->categoria->id, 'nombre' => 'General', 'cantidad' => 1, 'precio' => '1.00']])
            ->call('procesarRegistro')->assertHasNoErrors()->assertRedirect();

        $compra = Compra::query()->sole();
        $this->assertSame('100000.00', $compra->valor);
        $this->assertSame('100000.00', $compra->pagos()->sole()->valor);
        $this->assertTrue(app(BepayActividadService::class)->permiteAcceso($compra));
    }

    public function test_checkout_retiene_el_enlace_si_bepay_devuelve_otro_importe(): void
    {
        $compra = $this->compraCompleta();
        $creacion = $this->enlace('ide-compra');
        $creacion['data']['total'] = '1000.00';
        $this->simular(Http::sequence(), Http::sequence()->push($creacion));

        $checkout = $this->checkout($compra)->call('procesarPago')->assertHasNoErrors();
        $intento = IntentoPagoBepay::query()->sole();
        $checkout->assertRedirect(route('bepay.retorno', ['referencia' => $intento->referencia]));
        $this->assertSame('importe_inicio_inconsistente', $intento->revision);
        $this->assertNull($intento->pago->payment_url);
        $this->assertSame(Compra::EN_PASARELA, $compra->fresh()->estado);
    }

    public function test_solo_la_iglesia_configurada_puede_iniciar_y_reconfigurar_el_catalogo_es_aditivo(): void
    {
        $compra = $this->compraCompleta();
        $this->seed(BepayTipoPagoSeeder::class);
        $this->assertSame(3, $this->tipo->estadosPago()->count());
        $this->assertTrue((bool) $this->tipo->fresh()->activo);
        $this->credenciales('otra_iglesia');

        $this->checkout($compra)->call('procesarPago')->assertHasErrors('tipoPagoSeleccionado');
        $this->assertSame(0, IntentoPagoBepay::query()->count());
        Http::assertNothingSent();
    }

    private function compraCompleta(): Compra
    {
        $compra = Compra::query()->create([
            'actividad_id' => $this->actividad->id, 'moneda_id' => $this->moneda->id, 'fecha' => today(), 'valor' => '100000.00',
            'nombre_completo_comprador' => 'Comprador de prueba', 'identificacion_comprador' => '987654321',
            'telefono_comprador' => '3001234567', 'email_comprador' => 'comprador@example.test',
        ]);
        $compra->inscripciones()->create(['actividad_categoria_id' => $this->categoria->id, 'estado' => Inscripcion::ESTADO_PENDIENTE]);
        $compra->carritos()->create(['actividad_id' => $this->actividad->id, 'actividad_categoria_id' => $this->categoria->id,
            'cantidad' => 1, 'precio' => '100000.00', 'fecha' => today()]);
        $this->categoria->update(['aforo_ocupado' => 1]);
        app(BepayActividadService::class)->recordarCompra($compra);

        return $compra;
    }

    private function checkout(Compra $compra)
    {
        return Livewire::test(Checkout::class, ['actividad' => $this->actividad->fresh(), 'compra' => $compra->fresh()])
            ->set('tipoPagoSeleccionado', $this->tipo->id)
            ->set('nombreComprador', 'Comprador de prueba')->set('identificacionComprador', '987654321')
            ->set('EmailComprador', 'comprador@example.test')->set('telefonoComprador', '3001234567');
    }

    private function simular($estados, $creacion = null, array $otras = []): void
    {
        Http::fake([
            BepayClient::API.'/api/v1/get-access-token' => Http::response(['success' => true, 'data' => 'token-bepay-de-pruebas']),
            BepayClient::API.'/api/v1/checkout/transactions' => $creacion ?? Http::response($this->enlace('ide-compra')),
            BepayClient::API.'/api/v1/checkout/transactionStatus*' => $estados,
            ...$otras,
        ]);
    }

    private function resultado(string $ide, string $total, string $estado = 'APPROVED'): array
    {
        return ['success' => true, 'data' => ['status' => $estado, 'transaction_ide' => $ide, 'account_id' => self::CUENTA,
            'transaction_total' => $total, 'transaction_id' => 12345, 'paymentmethod' => 'PSE', 'traceability_code' => 'ps123']];
    }

    private function enlace(string $ide): array
    {
        return ['success' => true, 'data' => ['ide' => $ide, 'link' => self::LINK]];
    }

    private function webhook(string $ide): \Illuminate\Testing\TestResponse
    {
        return $this->postJson(route('bepay.webhook'), [
            'account_id' => self::CUENTA, 'transaction_ide' => $ide, 'status' => 'APPROVED', 'transaction_total' => '0.00',
        ]);
    }

    private function credenciales(string $tenant): void
    {
        File::put($this->directorio.'/.env', "BEPAY_TENANT_ID={$tenant}\nBEPAY_ACCOUNT_ID=".self::CUENTA."\n"
            ."BEPAY_AUTH_EMAIL=api@example.test\nBEPAY_AUTH_PASSWORD=solo-pruebas\n");
    }

    private function viajar(int $segundos): void
    {
        $this->travelTo(now()->setDate(2026, 12, 11)->setTime(9, 0, $segundos));
    }

    private function crearEsquema(): void
    {
        foreach ([
            'create_users_table', 'create_actividades_table', 'create_tipos_actividad_table', 'create_actividad_categorias_table',
            'create_monedas_table', 'create_actividad_categoria_monedas_table', 'create_actividad_monedas_table',
            'create_abonos_table', 'create_abono_categoria_table', 'create_tipo_identificaciones_table',
            'create_tipos_pago_table', 'create_estados_pago_table', 'create_actividad_tipos_pago_table', 'create_actividad_carritos_compra_table',
            'create_compras_table', 'create_inscripciones_table', 'create_pagos_table', 'create_theme_settings_table',
            'create_tipos_elemento_formulario_actividad_table', 'create_elementos_formulario_actividad_table',
            'create_opciones_elemento_formulario_actividad_table', 'create_respuestas_formulario_elemento_compra_table',
            'create_actividad_campos_adicionales_actividad_table', 'create_campos_adicionales_actividad_table',
            'create_actividad_campos_adicionales_compra_table', 'create_iglesias_table', 'create_destinatarios_table',
            'create_actividad_destinatarios_table',
            'add_soft_deletes_to_transactions', 'add_tipo_identificacion_comprador_id_to_compras_table',
            'add_invitaciones_directas_to_actividades', 'add_gestion_de_abonos_a_actividades', 'crear_intentos_pago_bepay',
        ] as $nombre) {
            (require glob(database_path('migrations/tenant/*_'.$nombre.'.php'))[0])->up();
        }
        Schema::create('configuraciones', fn (Blueprint $table) => $table->id());
        Schema::create('matriculas', function (Blueprint $table): void {
            $table->id();
            $table->integer('compra_id');
            $table->integer('pago_id')->nullable();
            $table->integer('tipo_pago_id')->nullable();
            $table->integer('estado_pago_id')->nullable();
            $table->string('estado_pago_matricula')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::table('tipo_identificaciones', function (Blueprint $table): void {
            $table->boolean('activo')->default(true);
            $table->integer('orden')->default(1);
        });
        DB::table('tipo_identificaciones')->insert(['id' => 1, 'nombre' => 'Documento', 'activo' => true]);
    }
}
