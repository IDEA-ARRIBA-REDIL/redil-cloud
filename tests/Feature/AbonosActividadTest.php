<?php

namespace Tests\Feature;

use App\Http\Middleware\LocaleMiddleware;
use App\Http\Middleware\RevisarSuspensionTenant;
use App\Livewire\Actividades\Abonos;
use App\Livewire\Actividades\AsistenciasActividad;
use App\Livewire\Carrito\AbonoCarrito;
use App\Livewire\Carrito\Checkout;
use App\Livewire\Taquilla\ProcesarAbono;
use App\Mail\CompraConfirmacionMail;
use App\Mail\InscripcionConfirmacionMail;
use App\Models\Abono;
use App\Models\Actividad;
use App\Models\ActividadCategoria;
use App\Models\Caja;
use App\Models\Compra;
use App\Models\EstadoPago;
use App\Models\Iglesia;
use App\Models\Inscripcion;
use App\Models\Moneda;
use App\Models\Pago;
use App\Models\Role;
use App\Models\TipoPago;
use App\Models\User;
use App\Services\AbonosActividadService;
use App\Services\AbonoZonaPagosService;
use App\Services\AccesoCompraAbonos;
use App\Services\BrandingEntitlementService;
use App\Services\ComprobanteActividadService;
use App\Services\EstadoFinancieroService;
use App\Services\GestionAbonosActividad;
use App\Services\ZonaPagosService;
use Database\Seeders\PermisosGestionAbonosSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Mockery\MockInterface;
use Spatie\Permission\Models\Permission;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Tests\TestCase;

class AbonosActividadTest extends TestCase
{
    private Actividad $actividad;

    private ActividadCategoria $categoria;

    private Moneda $moneda;

    private AbonosActividadService $abonos;

    private ?string $esquemaPostgres = null;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'abonos_pruebas',
            'database.connections.abonos_pruebas' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true],
            'app.timezone' => 'America/Bogota',
        ]);
        if ($this->name() === 'test_postgres_serializa_las_reservas_del_ultimo_cupo') {
            $this->usarPostgresDesechable();
        }
        $this->travelTo(now()->setDate(2026, 8, 1)->setTime(8, 0));
        $this->withoutMiddleware([
            InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class, RevisarSuspensionTenant::class, LocaleMiddleware::class,
        ]);
        $this->withoutVite();
        Storage::fake('local');
        Mail::fake();
        Http::preventStrayRequests();
        $this->crearEsquema();
        $this->seed(PermisosGestionAbonosSeeder::class);
        Permission::firstOrCreate(['name' => 'actividades.ver_todas_las_actividades', 'guard_name' => 'web']);

        DB::table('tipos_actividad')->insert(['id' => 1, 'nombre' => 'Abonos de prueba', 'descripcion' => '', 'permite_abonos' => true, 'requiere_inicio_sesion' => false, 'tipo_escuelas' => false]);
        $this->actividad = Actividad::create([
            'nombre' => 'Encuentro de abonos', 'activa' => true, 'punto_de_pago' => true, 'tipo_actividad_id' => 1,
            'fecha_visualizacion' => '2026-07-01', 'fecha_cierre' => '2026-09-01', 'fecha_inicio' => '2026-09-01', 'fecha_finalizacion' => '2026-09-01',
            'pagos_abonos_con_valores_cerrados' => false,
        ]);
        $this->categoria = $this->actividad->categorias()->create(['nombre' => 'General', 'aforo' => 10, 'aforo_ocupado' => 0]);
        DB::table('monedas')->insert(['id' => 1, 'nombre' => 'Pesos', 'nombre_corto' => 'COP', 'donacion_maxima' => 0, 'codigo_alpha' => 'COP']);
        $this->moneda = Moneda::findOrFail(1);
        $this->categoria->monedas()->attach($this->moneda->id, ['valor' => 300000]);
        DB::table('tipo_identificaciones')->insert(['id' => 1, 'nombre' => 'Documento', 'activo' => true, 'orden' => 1]);
        foreach ([1 => 'Efectivo', 2 => 'ZonaPagos'] as $id => $nombre) {
            DB::table('tipos_pago')->insert([
                'id' => $id, 'nombre' => $nombre, 'enlace' => '', 'imagen' => '', 'cuenta_sap' => '', 'observaciones' => '',
                'transaccion_minima' => 10000, 'habilitado_punto_pago' => $id === 1, 'key_reservada' => $id === 2 ? 'zona' : null,
            ]);
        }
        $this->actividad->tiposPago()->attach(2);
        $this->estado(1, 1, 'Aprobado', aprobado: true);
        $this->estado(2, 2, 'En verificación', pendiente: true);
        $this->estado(3, 2, 'Aprobado', aprobado: true, codigo: 1);
        $this->estado(4, 2, 'Rechazado', codigo: 1000);
        $this->estado(5, 2, 'Pendiente en el banco', pendiente: true, codigo: 888);

        DB::table('tipos_elemento_formulario_actividad')->insert([
            'id' => 4, 'nombre' => 'Texto', 'tiene_respuesta' => true, 'clase' => 'corta',
        ]);
        DB::table('elementos_formulario_actividad')->insert([
            'id' => 1, 'actividad_id' => $this->actividad->id, 'tipo_elemento_id' => 4, 'titulo' => 'Ciudad',
            'visible' => true, 'required' => true, 'visible_asistencia' => true,
        ]);

        $this->abonos = app(AbonosActividadService::class);
    }

    protected function tearDown(): void
    {
        if ($this->esquemaPostgres) {
            DB::purge('abonos_contendiente');
            DB::connection('abonos_pruebas')->statement('DROP SCHEMA '.$this->esquemaPostgres.' CASCADE');
        }
        parent::tearDown();
    }

    public function test_taquilla_aplica_minimos_acumulados_y_admite_adelantos(): void
    {
        $this->actividad->update(['pagos_abonos_con_valores_cerrados' => true]);
        $this->periodo('2026-07-01', '2026-08-10', 100000);
        $this->periodo('2026-08-11', '2026-08-22', 100000);
        $this->periodo('2026-08-23', '2026-09-01', 100000);
        $cajero = $this->persona('Cajero');
        $comprador = $this->persona('Comprador');
        $caja = Caja::create(['nombre' => 'Caja de prueba', 'punto_de_pago_id' => 1, 'user_id' => $cajero->id]);
        $this->actingAs($cajero);

        $this->taquilla($comprador, $caja)->set('respuestas.1', 'Bogotá')
            ->set('nuevoPagoTipoId', 1)->set('nuevoPagoValor', '150000')->call('anadirPago')->call('confirmarAbono')->assertHasNoErrors();
        $compra = Compra::sole();
        $this->assertSame(Compra::PENDIENTE, $compra->estado);
        $this->assertSame(Inscripcion::ESTADO_PENDIENTE, $compra->inscripciones()->sole()->estado);

        $this->travelTo(now()->setDate(2026, 8, 11));
        $this->assertSame('50000.00', $this->limites($compra)['minimo']);
        $this->assertSame('200000.00', $this->limites()['minimo']);
        $this->taquilla($comprador, $caja)->set('nuevoPagoTipoId', 1)->set('nuevoPagoValor', '90000')
            ->call('anadirPago')->call('confirmarAbono')->assertHasNoErrors();
        $this->travelTo(now()->setDate(2026, 9, 1));
        $this->assertSame('60000.00', $this->limites($compra)['minimo']);
        $this->taquilla($comprador, $caja)->set('nuevoPagoTipoId', 1)->set('nuevoPagoValor', '30000')
            ->call('anadirPago')->assertHasErrors('monto');
        $this->taquilla($comprador, $caja)->set('nuevoPagoTipoId', 1)->set('nuevoPagoValor', '60000')
            ->call('anadirPago')->call('confirmarAbono')->assertHasNoErrors();
        $this->assertSame(Compra::PAGADA, $compra->fresh()->estado);
        $this->assertSame(Inscripcion::ESTADO_REALIZADA, $compra->inscripciones()->sole()->estado);
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);
        $this->assertSame(3, $compra->pagos()->count());
    }

    public function test_web_registra_varios_abonos_abiertos_y_solo_asiste_al_liquidar(): void
    {
        $this->periodo('2026-07-01', '2026-08-31');
        $this->periodo('2026-09-01', '2026-09-01');
        $persona = $this->persona('Asistente');
        $this->actingAs($persona);
        $this->mock(ZonaPagosService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('iniciarPago')->times(4)->andReturn([
                'success' => true, 'payment_url' => 'https://pagos.example.test/prueba', 'gateway_response' => [],
            ]);
        });

        $carrito = $this->carrito()->set('categoriaId', $this->categoria->id)->set('monedaId', $this->moneda->id)
            ->set('monto', '45000')->call('continuarAlFormulario')->assertHasNoErrors()->assertSee('Formulario de la actividad')
            ->set('respuestas.1', 'Bogotá')->call('prepararAbono')->assertHasNoErrors();
        $this->enviarWeb($carrito);
        $compra = Compra::sole();
        $inscripcion = $compra->inscripciones()->sole();
        $qr = json_encode($this->abonos->datosQr($inscripcion));
        $this->aprobar($compra->pagos()->latest('id')->firstOrFail());
        Mail::assertNothingSent();
        $asistencia = Livewire::test(AsistenciasActividad::class, ['actividad' => $this->actividad])
            ->call('toggleAsistencia', $inscripcion->id)->assertDispatched('showAlert')
            ->call('handleSuccessfulScan', $qr)->assertDispatched('showAlert');
        $this->assertDatabaseCount('actividad_asistencias_inscripcion', 0);
        $this->get(route('inscripcion.ticket', $inscripcion))->assertForbidden();

        foreach (['80000', '40000'] as $valor) {
            $this->enviarWeb($this->carrito($compra)->set('monto', $valor)->call('prepararAbono')->assertHasNoErrors());
            $this->aprobar($compra->pagos()->latest('id')->firstOrFail());
        }
        $this->assertSame('135000.00', $this->limites($compra)['saldo']);
        $this->assertCount(1, $compra->pagos()->pluck('abono_categoria_id')->unique());

        $this->travelTo(now()->setDate(2026, 9, 1));
        $this->carrito($compra)->set('monto', '30000')->call('prepararAbono')->assertHasErrors('monto');
        $this->travelTo(now()->setTime(15, 0));
        $this->carrito($compra)->set('monto', '50000')->call('prepararAbono')->assertHasErrors('monto');
        $this->enviarWeb($this->carrito($compra)->set('monto', '135000')->call('prepararAbono')->assertHasNoErrors());
        $ultimoPago = $compra->pagos()->latest('id')->firstOrFail();
        $this->aprobar($ultimoPago);
        $this->aprobar($ultimoPago);
        Mail::assertSent(CompraConfirmacionMail::class, 1);

        $this->assertSame(Compra::PAGADA, $compra->fresh()->estado);
        $asistencia->call('handleSuccessfulScan', $qr);
        $this->assertDatabaseHas('actividad_asistencias_inscripcion', ['inscripcion_id' => $inscripcion->id]);
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);
    }

    public function test_comprobante_completo_de_abonos_se_descarga_y_envia_con_el_qr_de_ingreso_al_liquidar(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $comprador = $this->persona('Comprador de prueba');
        $this->actingAs($comprador);
        $compra = $this->compra($comprador);
        $inscripcion = $compra->inscripciones()->sole();
        $primerPago = $this->pago($compra, 100000, 2);
        $this->aprobar($primerPago);
        $rutaPrimerComprobante = route('inscripcion.comprobante', ['inscripcion' => $inscripcion, 'pago' => $primerPago]);
        $perfil = route('actividades.perfil', $this->actividad);
        $this->get($rutaPrimerComprobante)->assertNotFound();
        $this->get($perfil)->assertOk()->assertDontSee($rutaPrimerComprobante);

        $this->actividad->update(['enviar_comprobante_completo' => true]);
        Iglesia::create(['nombre' => 'Iglesia de prueba']);
        $inscripcion->respuestas()->create([
            'compra_id' => $compra->id, 'elemento_formulario_actividad_id' => 1, 'respuesta_texto_corto' => 'Bogotá',
        ]);
        DB::table('tipos_elemento_formulario_actividad')->insert([
            'id' => 5, 'nombre' => 'Texto largo', 'tiene_respuesta' => true, 'clase' => 'larga',
        ]);
        $observaciones = $this->actividad->elementos()->create([
            'tipo_elemento_id' => 5, 'titulo' => 'Observaciones del participante', 'visible' => true, 'orden' => 2,
        ]);
        $inscripcion->respuestas()->create([
            'compra_id' => $compra->id, 'elemento_formulario_actividad_id' => $observaciones->id,
            'respuesta_texto_largo' => str_repeat("Esta es una respuesta extensa de ejemplo para verificar el salto de línea y la lectura del documento.\n", 90).'Fin de la respuesta.',
        ]);

        $servicio = app(ComprobanteActividadService::class);
        $this->get($perfil)->assertOk()->assertSee($rutaPrimerComprobante)->assertDontSee(route('inscripcion.ticket', $inscripcion));
        $this->get($rutaPrimerComprobante)->assertDownload($servicio->nombreArchivo($inscripcion, $primerPago));
        $parcial = $servicio->generar($inscripcion->fresh(), $primerPago)->getDomPDF()->getDom();
        $this->assertSame(0, (new \DOMXPath($parcial))->query('//img[@alt="QR de asistencia"]')->length);
        $this->assertStringContainsString('200.000,00 COP', $parcial->textContent);
        Mail::assertNothingSent();

        $ultimoPago = $this->pago($compra, 200000, 2);
        $this->aprobar($ultimoPago);
        $inscripcion->refresh();
        $rutaComprobante = route('inscripcion.comprobante', ['inscripcion' => $inscripcion, 'pago' => $ultimoPago]);
        $nombreArchivo = $servicio->nombreArchivo($inscripcion, $ultimoPago);
        Mail::assertSent(CompraConfirmacionMail::class, fn (CompraConfirmacionMail $correo): bool => $correo->attachments()[0]->as === $nombreArchivo);
        $this->get($perfil)->assertOk()->assertSee($rutaComprobante)->assertSee(route('inscripcion.ticket', $inscripcion));
        $this->get($rutaComprobante)->assertDownload($nombreArchivo);

        $datosQr = json_encode($this->abonos->datosQr($inscripcion));
        $imagenQr = \DNS2D::getBarcodePNG($datosQr, 'QRCODE', 6, 6);
        \DNS2D::shouldReceive('getBarcodePNG')->once()->with($datosQr, 'QRCODE', 6, 6)->andReturn($imagenQr);
        $completo = $servicio->generar($inscripcion, $ultimoPago);
        $qr = (new \DOMXPath($completo->getDomPDF()->getDom()))->query('//img[@alt="QR de asistencia"]')->item(0);
        $this->assertNotNull($qr);
        $this->assertSame('data:image/png;base64,'.$imagenQr, $qr->getAttribute('src'));
        $this->assertStringContainsString('Bogotá', $completo->getDomPDF()->getDom()->textContent);
        $completo->render();
        $this->assertGreaterThanOrEqual(3, $completo->getDomPDF()->getCanvas()->get_page_count());

        $rechazado = $this->pago($compra, 80000, 4);
        $this->get(route('inscripcion.comprobante', ['inscripcion' => $inscripcion, 'pago' => $rechazado]))->assertForbidden();
        $otro = $this->persona('Otro comprador');
        $this->actingAs($otro)->get($rutaComprobante)->assertForbidden();
    }

    public function test_comprobante_de_inscripcion_gratuita_usa_marca_personalizada_y_conserva_el_ticket(): void
    {
        $this->actividad->update(['enviar_comprobante_completo' => true]);
        $participante = $this->persona('Participante de prueba');
        $inscripcion = Inscripcion::create([
            'actividad_categoria_id' => $this->categoria->id, 'user_id' => $participante->id,
            'estado' => Inscripcion::ESTADO_REALIZADA, 'fecha' => today(),
        ]);
        Iglesia::create(['nombre' => 'Iglesia de prueba', 'logo_negro' => 'iglesia.png']);
        $imagen = imagecreatetruecolor(80, 30);
        imagefill($imagen, 0, 0, imagecolorallocate($imagen, 35, 75, 121));
        ob_start();
        imagepng($imagen);
        $logo = ob_get_clean();
        Storage::put('img/iglesia/iglesia.png', $logo);
        $this->mock(BrandingEntitlementService::class, fn (MockInterface $mock) => $mock->shouldReceive('canCustomize')->andReturnTrue());

        $servicio = app(ComprobanteActividadService::class);
        $correo = new InscripcionConfirmacionMail($inscripcion, $this->actividad);
        $this->assertSame($servicio->nombreArchivo($inscripcion), $correo->attachments()[0]->as);
        $comprobante = $servicio->generar($inscripcion);
        $dom = $comprobante->getDomPDF()->getDom();
        $this->assertSame('data:image/png;base64,'.base64_encode($logo), $dom->getElementsByTagName('img')->item(0)->getAttribute('src'));
        $this->assertSame(['id' => $inscripcion->id, 'tipo' => 'verificar_asistencia_inscripcion_usuario'], $inscripcion->datosQrAsistencia());
        $comprobante->render();
        $this->assertSame(1, $comprobante->getDomPDF()->getCanvas()->get_page_count());

        $this->actingAs($participante)->get(route('inscripcion.comprobante', $inscripcion))->assertDownload($servicio->nombreArchivo($inscripcion));
        $this->actividad->update(['enviar_comprobante_completo' => false]);
        $correo = new InscripcionConfirmacionMail($inscripcion, $this->actividad);
        $this->assertSame('Ticket-Inscripcion-'.$inscripcion->id.'.pdf', $correo->attachments()[0]->as);
        $this->get(route('inscripcion.comprobante', $inscripcion))->assertNotFound();
    }

    public function test_minimo_del_medio_admite_unicamente_el_saldo_final_completo(): void
    {
        $this->periodo('2026-07-01', '2026-08-31');
        $compra = $this->compra($this->persona('Asistente'));
        $this->pago($compra, 293000, 3);
        $limites = $this->limites($compra);
        $tipo = TipoPago::findOrFail(2);
        $this->abonos->validarMonto($limites, '7000.00', $tipo, $this->moneda->id);

        $this->expectException(ValidationException::class);
        $this->abonos->validarMonto($limites, '6000.00', $tipo, $this->moneda->id);
    }

    public function test_intentos_vigentes_guardan_cupo_y_limite_sin_sumarse_al_pagado(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $compra = $this->compra($this->persona('Asistente'));
        $this->pago($compra, 100000, 3);
        $enCurso = $this->pago($compra, 80000, 2);
        $this->assertSame('200000.00', $this->limites($compra)['saldo']);
        $this->assertSame('120000.00', $this->limites($compra)['disponible']);
        $this->abonos->validarMonto($this->limites($compra), '120000', TipoPago::findOrFail(2), $this->moneda->id);
        $abono = $this->abonos->prepararIntento($compra, '120000');
        $this->assertSame('0.00', $this->limites($compra)['disponible']);
        $this->rechazar($enCurso);
        $this->assertSame('80000.00', $this->limites($compra)['disponible']);
        $this->abonos->expirarBorrador($abono, soloVencidos: false);
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);
        $this->assertSame('200000.00', $this->limites($compra)['disponible']);
    }

    public function test_carrito_retoma_la_misma_compra_y_registra_otro_abono_con_un_pago_en_verificacion(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $comprador = $this->persona('Comprador');
        $hija = $this->persona('Hija');
        $comprador->parientesDelUsuario()->attach($hija);
        $compra = $this->compra($comprador);
        $primerIntento = $this->pago($compra, 80000, 2);
        $rutaInicio = route('carrito.abonoCarrito', ['compra' => 0, 'actividad' => $this->actividad, 'primeraVez' => 1]);
        $rutaCompra = route('carrito.abonoCarrito', ['compra' => $compra, 'actividad' => $this->actividad, 'primeraVez' => 0]);

        $this->actingAs($comprador)->get($rutaInicio)->assertOk()->assertSee('Continuar con la compra')->assertSee($rutaCompra);
        $this->carrito()->set('inscritoId', $hija->id)->assertDontSee('Continuar con la compra')->assertSee('Categoría')
            ->set('inscritoId', $comprador->id)->set('monto', '120000')->call('prepararAbono')->assertRedirect($rutaCompra);
        $this->assertDatabaseCount('pagos', 1);

        $this->mock(ZonaPagosService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('iniciarPago')->once()->andReturn(['success' => true, 'payment_url' => 'https://pagos.example.test/prueba']);
        });
        $carrito = $this->carrito($compra)->assertSee('Preparar otro abono')->assertSee('Disponible para otro abono')
            ->assertSeeHtml('max="220000.00"')->set('monto', '120000')->call('prepararAbono')->assertHasNoErrors();
        $this->enviarWeb($carrito);

        $this->assertDatabaseCount('compras', 1);
        $this->assertDatabaseCount('inscripciones', 1);
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);
        $this->assertSame(2, $primerIntento->fresh()->estado_pago_id);
        $this->assertSame(['80000.00', '120000.00'], $compra->pagos()->orderBy('id')->pluck('valor')->all());
    }

    public function test_devuelve_el_ultimo_cupo_una_vez_y_concilia_una_aprobacion_tardia(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $this->categoria->update(['aforo' => 1]);
        $compra = $this->compra($this->persona('Asistente'));
        $borrador = $this->abonos->prepararIntento($compra, '80000');
        $this->travel(19)->minutes();
        $this->assertSame(0, $this->abonos->limpiarBorradores());
        $this->travel(1)->minutes();
        $this->assertSame(1, $this->abonos->limpiarBorradores());
        $this->assertSame(0, $this->abonos->limpiarBorradores());
        $this->assertNotNull($borrador->fresh()->abono_vencido_at);
        $this->assertSame(0, $this->categoria->fresh()->aforo_ocupado);

        $nuevo = $this->abonos->prepararIntento($compra, '300000');
        $nuevo->update(['tipo_pago_id' => 2, 'estado_pago_id' => 2]);
        $this->rechazar($nuevo);
        $this->rechazar($nuevo);
        $this->assertSame(0, $this->categoria->fresh()->aforo_ocupado);
        $this->compra($this->persona('Otro asistente'));

        $this->aprobar($nuevo);
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);
        $this->assertFalse($compra->inscripciones()->sole()->abono_cupo_reservado);
        $this->assertFalse($this->abonos->habilitaAsistencia($compra->inscripciones()->sole()));
        $this->assertSame('0.00', $this->limites($compra)['saldo']);
    }

    public function test_verificacion_zona_conserva_pendiente_antiguo_y_verifica_importe_antes_de_aprobar(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $compra = $this->compra($this->persona('Asistente'));
        $pago = $this->pago($compra, 80000, 2);
        $this->travel(50)->minutes();

        $zona = \Mockery::mock(ZonaPagosService::class, [app(EstadoFinancieroService::class)])->makePartial();
        $zona->shouldReceive('verificarPago')->andReturn(
            ['success' => true, 'error_red' => false, 'no_encontrado' => false, 'data' => ['str_res_pago' => '1|1|0|0|888|80000|80000']],
            ['success' => true, 'error_red' => false, 'no_encontrado' => false, 'data' => ['str_res_pago' => '1|1|0|1|1|8000|8000']],
            ['success' => true, 'error_red' => false, 'no_encontrado' => false, 'data' => ['str_res_pago' => '1|1|0|1|1|80000|80000']],
        );
        $this->assertTrue($zona->sincronizarPagoDesdePasarela($pago, evaluarAbandono: true)['success']);
        $this->assertSame(5, $pago->fresh()->estado_pago_id);
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);
        $this->assertFalse($zona->sincronizarPagoDesdePasarela($pago->fresh())['success']);
        $this->assertSame('300000.00', $this->limites($compra)['saldo']);
        $this->assertTrue($zona->sincronizarPagoDesdePasarela($pago->fresh())['success']);
        $this->assertSame('220000.00', $this->limites($compra)['saldo']);
    }

    public function test_falta_de_orden_en_pasarela_muestra_aviso_y_expira_el_intento_local(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $comprador = $this->persona('Asistente');
        $this->actingAs($comprador);
        $compra = $this->compra($comprador);
        $this->mock(ZonaPagosService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('iniciarPago')->once()->andReturn(['success' => false, 'orden_no_creada' => true]);
            $mock->shouldNotReceive('sincronizarPagoDesdePasarela');
        });
        $carrito = $this->carrito($compra)->set('monto', '80000')->call('prepararAbono')->assertHasNoErrors();
        $carrito->assertRedirect(route('carrito.checkout', ['compra' => $compra, 'actividad' => $this->actividad]));
        $this->checkout($compra)->set('tipoPagoSeleccionado', 2)->call('procesarPago')
            ->assertHasErrors('monto')->assertSee('El intento no se inició');
        $pago = $compra->pagos()->sole();
        $this->assertNull($pago->tipo_pago_id);
        $this->travel(20)->minutes();
        $carrito = $this->carrito($compra)->call('verificarPagos')->assertSee('Intento vencido');
        $this->assertNotNull($pago->fresh()->abono_vencido_at);
        $this->assertSame(0, $this->categoria->fresh()->aforo_ocupado);

        $carrito->set('monto', '80000')->call('prepararAbono')->assertHasNoErrors();
        $this->assertSame(2, $compra->pagos()->count());
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);
    }

    public function test_verificar_pagos_vence_intentos_de_otra_sesion_solo_en_la_compra_actual(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $contacto = [
            'nombre' => 'Visitante de prueba', 'tipo_identificacion_id' => 1, 'identificacion' => '1234567',
            'telefono' => '3001234567', 'email' => 'visitante@example.test',
        ];
        $compra = DB::transaction(fn () => $this->abonos->nuevaCompra($this->actividad, $this->categoria, $this->moneda->id, null, null, $contacto));
        $otraCompra = $this->compra($this->persona('Otro comprador'));
        $viejo = $this->abonos->prepararIntento($compra, '120000');
        $viejo->update(['gateway_response' => ['abono_inicio_fallido' => true]]);
        $sinIniciar = $this->abonos->prepararIntento($compra, '30000');
        $deOtraCompra = $this->abonos->prepararIntento($otraCompra, '80000');
        $this->travel(20)->minutes();
        $nuevo = $this->abonos->prepararIntento($compra, '150000');
        $acceso = app(AccesoCompraAbonos::class);
        $acceso->conceder($compra);
        $acceso->guardarBorrador($compra, $nuevo);
        $this->mock(ZonaPagosService::class, fn (MockInterface $mock) => $mock->shouldNotReceive('sincronizarPagoDesdePasarela'));

        $this->carrito($compra)->assertSee('Inicio fallido')->assertSee('Verificar pagos')->call('verificarPagos')
            ->assertSee('Se marcaron como vencidos 2 intentos sin iniciar.')
            ->assertSee('Intento vencido')->assertSee('Por completar')->assertSee('Ir al checkout')->assertDontSee('Inicio fallido');

        $this->assertNotNull($viejo->fresh()->abono_vencido_at);
        $this->assertNotNull($sinIniciar->fresh()->abono_vencido_at);
        $this->assertNull($nuevo->fresh()->abono_vencido_at);
        $this->assertNull($deOtraCompra->fresh()->abono_vencido_at);
        $this->assertSame('150000.00', $this->limites($compra)['disponible']);
        $this->assertSame(2, $this->categoria->fresh()->aforo_ocupado);
    }

    public function test_abono_externo_abre_el_checkout_y_envia_el_medio_elegido(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        DB::table('tipos_elemento_formulario_actividad')->insert([
            'id' => 1, 'nombre' => 'Encabezado', 'tiene_respuesta' => false, 'clase' => 'encabezado',
        ]);
        $this->actividad->elementos()->whereKey(1)->update(['orden' => 2, 'descripcion' => 'Indica de dónde vienes.']);
        $this->actividad->elementos()->create([
            'tipo_elemento_id' => 1, 'titulo' => 'Datos de asistencia', 'descripcion' => 'Información para la inscripción.',
            'visible' => true, 'required' => false, 'orden' => 1,
        ]);
        $this->actividad->elementos()->create([
            'tipo_elemento_id' => 4, 'titulo' => 'Pregunta oculta', 'visible' => false, 'required' => true, 'orden' => 3,
        ]);
        $datosMedio = ['enlace' => '', 'imagen' => '', 'cuenta_sap' => '', 'observaciones' => '', 'key_reservada' => 'zona'];
        $otroMedio = TipoPago::create([...$datosMedio, 'nombre' => 'Pago en línea alternativo', 'activo' => true]);
        $this->actividad->tiposPago()->attach($otroMedio);
        $otroMedio->estadosPago()->create([
            'nombre' => 'En verificación', 'estado_pendiente' => true, 'estado_inicial_defecto' => true,
        ]);
        $inactivo = TipoPago::create([...$datosMedio, 'nombre' => 'Medio inactivo', 'activo' => false]);
        $this->actividad->tiposPago()->attach($inactivo);

        $this->mock(ZonaPagosService::class, function (MockInterface $mock) use ($otroMedio): void {
            $mock->shouldReceive('iniciarPago')->twice()->withArgs(fn (Pago $pago): bool => (int) $pago->tipo_pago_id === $otroMedio->id
                && in_array($pago->valor, ['85000.00', '50000.00'], true) && $pago->compra->user_id === null)
                ->andReturn(['success' => true, 'payment_url' => 'https://pagos.example.test/alternativo']);
        });

        $carrito = $this->carrito()->assertSet('categoriaId', $this->categoria->id)->assertSet('monedaId', $this->moneda->id)
            ->assertSee('Resumen de la selección')->assertSee('Continuar al formulario')->assertDontSeeHtml('id="abono-pregunta-1"')
            ->set('monto', '85000')
            ->set('contacto', ['nombre' => 'Visitante de prueba', 'email' => 'externo@example.test', 'identificacion' => '1234567', 'telefono' => '3001234567', 'tipo_identificacion_id' => 1])
            ->call('continuarAlFormulario')->assertHasNoErrors()->assertSee('Formulario de la actividad')
            ->assertSee('Datos de asistencia')->assertSee('Información para la inscripción.')
            ->assertSee('Ciudad')->assertSee('Indica de dónde vienes.')
            ->assertDontSee('Pregunta oculta')
            ->call('prepararAbono')->assertHasErrors(['respuestas.1' => 'required']);
        $this->assertDatabaseCount('compras', 0);

        $carrito->set('respuestas.1', 'Bogotá')->call('volverAlCarrito')->assertSet('respuestas.1', 'Bogotá')
            ->call('continuarAlFormulario')->call('prepararAbono')->assertHasNoErrors();
        $compra = Compra::sole();
        $inscripcion = $compra->inscripciones()->sole();
        $this->assertSame('Bogotá', $inscripcion->respuestasParaInforme()->sole()->valorParaFormulario());
        $ruta = route('carrito.checkout', ['compra' => $compra, 'actividad' => $this->actividad]);
        $carrito->assertRedirect($ruta);
        $this->assertNull($compra->pagos()->sole()->tipo_pago_id);

        $this->get($ruta)->assertOk()->assertSee('Check Out')->assertSee('Medios de pago')
            ->assertSeeInOrder(['Tipo de identificación', 'Documento', 'Número de identificación', '1234567'])
            ->assertDontSee('Documento 1234567')
            ->assertSee('ZonaPagos')->assertSee('Pago en línea alternativo')->assertDontSee('Medio inactivo')->assertSee('externo@example.test');
        $checkout = $this->checkout($compra)->set('tipoPagoSeleccionado', $inactivo->id)
            ->call('procesarPago')->assertHasErrors('tipoPagoSeleccionado');
        $checkout->set('tipoPagoSeleccionado', $otroMedio->id)->call('procesarPago')
            ->assertHasNoErrors()->assertRedirect('https://pagos.example.test/alternativo');
        $this->assertSame($otroMedio->id, $compra->pagos()->sole()->tipo_pago_id);
        $this->assertSame(Compra::PENDIENTE, $compra->fresh()->estado);

        $this->carrito($compra)->set('monto', '50000')->call('prepararAbono')->assertHasNoErrors()->assertRedirect($ruta);
        $borrador = $compra->pagos()->whereNull('tipo_pago_id')->sole();
        $checkout = $this->checkout($compra)->assertSet('tipoPagoSeleccionado', $otroMedio->id);
        $this->assertSame([$otroMedio->id], $checkout->get('tiposPagoActividad')->modelKeys());
        $checkout->set('tipoPagoSeleccionado', 2)->call('procesarPago')->assertHasErrors('tipoPagoSeleccionado');

        try {
            app(AbonoZonaPagosService::class)->iniciar($compra, $borrador->id, 2);
            $this->fail('La compra debe conservar el medio que ya tiene un intento en la pasarela.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tipoPagoSeleccionado', $exception->errors());
        }

        $checkout->set('tipoPagoSeleccionado', $otroMedio->id)->call('procesarPago')
            ->assertHasNoErrors()->assertRedirect('https://pagos.example.test/alternativo');
        $this->assertSame($otroMedio->id, $borrador->fresh()->tipo_pago_id);
    }

    public function test_el_primer_abono_sin_formulario_visible_continua_al_checkout(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $this->actividad->elementos()->update(['visible' => false]);
        $this->actingAs($this->persona('Asistente'));

        $carrito = $this->carrito()->assertSee('Preparar abono')->assertDontSee('Continuar al formulario')
            ->set('monto', '85000')->call('prepararAbono')->assertHasNoErrors();
        $compra = Compra::sole();

        $carrito->assertRedirect(route('carrito.checkout', ['compra' => $compra, 'actividad' => $this->actividad]));
        $this->assertCount(0, $compra->inscripciones()->sole()->respuestasParaInforme());
    }

    public function test_visitante_actualiza_las_respuestas_de_su_compra_sin_preparar_otro_abono(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $this->actividad->update(['editar_formulario' => true]);
        DB::table('tipos_elemento_formulario_actividad')->insert([
            ['id' => 5, 'nombre' => 'Documento', 'tiene_respuesta' => true, 'clase' => 'archivo'],
            ['id' => 6, 'nombre' => 'Confirmación', 'tiene_respuesta' => true, 'clase' => 'si_no'],
        ]);
        $documento = $this->actividad->elementos()->create([
            'tipo_elemento_id' => 5, 'titulo' => 'Documento de respaldo', 'visible' => true, 'required' => true,
        ]);
        $confirmacion = $this->actividad->elementos()->create([
            'tipo_elemento_id' => 6, 'titulo' => 'Viaja en grupo', 'visible' => true, 'required' => true,
        ]);
        $campo = $this->actividad->camposAdicionales()->create(['nombre' => 'Congregación', 'obligatorio' => false]);
        $contacto = [
            'nombre' => 'Visitante de prueba', 'tipo_identificacion_id' => 1, 'identificacion' => '1234567',
            'telefono' => '3001234567', 'email' => 'visitante@example.test',
        ];
        $compra = DB::transaction(fn () => $this->abonos->nuevaCompra($this->actividad, $this->categoria, $this->moneda->id, null, null, $contacto));
        $inscripcion = $compra->inscripciones()->sole();
        $ciudad = $inscripcion->respuestas()->create(['compra_id' => $compra->id, 'elemento_formulario_actividad_id' => 1, 'respuesta_texto_corto' => 'Tuluá']);
        $inscripcion->respuestas()->create(['compra_id' => $compra->id, 'elemento_formulario_actividad_id' => $documento->id, 'url_archivo' => 'documento.pdf']);
        $inscripcion->respuestas()->create(['compra_id' => $compra->id, 'elemento_formulario_actividad_id' => $confirmacion->id, 'respuesta_si_no' => false]);
        $adicional = $compra->camposAdicionales()->create([
            'actividad_id' => $this->actividad->id, 'campo_adicional_id' => $campo->id, 'respuesta' => 'Sede inicial',
        ]);
        $abono = $this->abonos->prepararIntento($compra, '50000');
        app(AccesoCompraAbonos::class)->conceder($compra);

        $parametros = ['compra' => $compra, 'actividad' => $this->actividad];
        $rutaFormulario = route('carrito.formulario', $parametros);
        $rutaGuardar = route('carrito.actualizarFormularioAbono', $parametros);
        $rutaCompra = route('carrito.abonoCarrito', [...$parametros, 'primeraVez' => 0]);
        $carrito = $this->carrito($compra)->assertSee('Actualizar formulario')->assertSeeHtml('wire:submit="prepararAbono"')
            ->assertSeeHtml('href="'.$rutaFormulario.'"')->assertDontSee('Guardar respuestas');
        $this->get($rutaFormulario)->assertOk()->assertSee('Volver a la compra')->assertSee('Guardar respuestas')
            ->assertSeeHtml('href="'.$rutaCompra.'"')->assertSeeHtml('action="'.$rutaGuardar.'"')
            ->assertSee('Tuluá')->assertSee('Sede inicial')->assertSee('Hay un archivo guardado')
            ->assertSeeHtml('<option value="0" selected>No</option>')->assertDontSee('Preparar otro abono');

        $datos = ['inscripcion_id' => $inscripcion->id, 'version' => 0, 'respuestas' => [1 => 'Cali', $confirmacion->id => '0']];
        $this->post($rutaGuardar, [...$datos, 'respuestas' => [1 => '', $confirmacion->id => '0']])
            ->assertRedirect($rutaFormulario)->assertSessionHasErrors('respuestas.1');
        $this->assertSame('Tuluá', $ciudad->fresh()->respuesta_texto_corto);
        $this->post($rutaGuardar, [...$datos, 'camposAdicionales' => [$campo->id => str_repeat('a', 101)]])
            ->assertRedirect($rutaFormulario)->assertSessionHasErrors('camposAdicionales.'.$campo->id);

        $this->post($rutaGuardar, [...$datos, 'camposAdicionales' => [$campo->id => 'Sede actualizada']])
            ->assertRedirect($rutaCompra)->assertSessionHas('abono_aviso', 'Formulario actualizado.');
        $this->assertSame('Cali', $ciudad->fresh()->respuesta_texto_corto);
        $this->assertSame('Sede actualizada', $adicional->fresh()->respuesta);
        $this->assertSame([$campo->id => 'Sede actualizada'], json_decode($inscripcion->fresh()->json_campos_adicionales, true));
        $this->assertSame('documento.pdf', $inscripcion->respuestas()->where('elemento_formulario_actividad_id', $documento->id)->sole()->url_archivo);
        $this->assertDatabaseCount('respuestas_formulario_elemento_compra', 3);
        $this->assertSame($abono->id, $compra->pagos()->sole()->id);
        $this->assertSame(Compra::PENDIENTE, $compra->fresh()->estado);
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);

        $carrito->assertSet('monto', '')->call('prepararAbono')->assertHasErrors(['monto' => 'required']);
        $this->get($rutaFormulario)->assertOk()->assertSee('Cali')->assertSee('Sede actualizada');
        $this->post($rutaGuardar, [...$datos, 'camposAdicionales' => [$campo->id => '']])->assertRedirect($rutaCompra);
        $this->assertSame([], json_decode($inscripcion->fresh()->json_campos_adicionales, true));
        $this->assertFalse($compra->camposAdicionales()->exists());
    }

    public function test_editar_formulario_respeta_la_configuracion_y_el_acceso_a_la_compra(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $comprador = $this->persona('Comprador');
        $compra = $this->compra($comprador);
        $inscripcion = $compra->inscripciones()->sole();
        $parametros = ['compra' => $compra, 'actividad' => $this->actividad];
        $rutaFormulario = route('carrito.formulario', $parametros);
        $rutaGuardar = route('carrito.actualizarFormularioAbono', $parametros);
        $datos = ['inscripcion_id' => $inscripcion->id, 'version' => 0, 'respuestas' => [1 => 'Cali']];
        $this->actingAs($comprador);
        $this->carrito($compra)->assertDontSee('Actualizar formulario');
        $this->get($rutaFormulario)->assertForbidden();

        $this->actividad->update(['editar_formulario' => true]);
        $this->get($rutaFormulario)->assertOk();
        $this->actividad->update(['editar_formulario' => false]);
        $this->post($rutaGuardar, $datos)->assertForbidden();
        $this->assertDatabaseCount('respuestas_formulario_elemento_compra', 0);

        $this->actividad->update(['editar_formulario' => true]);
        $compra->inscripciones()->update(['abono_version_traslado' => 1]);
        $this->post($rutaGuardar, $datos)->assertRedirect($rutaFormulario)->assertSessionHasErrors('formulario');
        $this->get($rutaFormulario)->assertOk()->assertSee('La inscripción cambió')->assertDontSee('Cali');
        $this->assertDatabaseCount('respuestas_formulario_elemento_compra', 0);

        $this->actingAs($this->persona('Otro comprador'));
        $this->get($rutaFormulario)->assertForbidden();
        $this->post($rutaGuardar, $datos)->assertForbidden();
    }

    public function test_checkout_de_abono_permite_continuar_en_el_punto_de_pago(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $comprador = $this->persona('Asistente');
        $this->actingAs($comprador);
        $compra = $this->compra($comprador);
        $this->actividad->tiposPago()->attach(1);
        $this->pago($compra, 45000, 3);
        $rutaCompra = route('carrito.abonoCarrito', ['compra' => $compra, 'actividad' => $this->actividad, 'primeraVez' => 0]);

        $this->carrito($compra)->set('monto', '85000')->call('prepararAbono')->assertHasNoErrors()
            ->assertRedirect(route('carrito.checkout', ['compra' => $compra, 'actividad' => $this->actividad]));
        $this->checkout($compra)->assertSee('Efectivo')->assertSee('Completa el abono en el punto de pago')
            ->assertDontSee('Selecciona el estado del pago')
            ->set('tipoPagoSeleccionado', 1)->call('procesarPago')->assertHasNoErrors()->assertRedirect($rutaCompra);

        $this->get($rutaCompra)->assertOk()->assertSee('presenta la compra #'.$compra->id)->assertDontSee('Intento vencido');
        $this->assertNotNull($compra->pagos()->whereNull('tipo_pago_id')->sole()->abono_vencido_at);

        $cajero = $this->persona('Cajero');
        $caja = Caja::create(['nombre' => 'Caja de prueba', 'punto_de_pago_id' => 1, 'user_id' => $cajero->id]);
        $this->actingAs($cajero);
        $this->taquilla($comprador, $caja)->set('nuevoPagoTipoId', 1)->set('nuevoPagoValor', '85000')
            ->call('anadirPago')->call('confirmarAbono')->assertHasNoErrors();

        $this->assertSame('130000.00', app(EstadoFinancieroService::class)->totalAprobado($compra));
        $this->assertSame('85000.00', $compra->pagos()->where('registro_caja_id', $caja->id)->sole()->valor);
        $this->assertSame(2, $this->abonos->medioEnLineaDeCompra($compra));
        $this->assertSame(Compra::PENDIENTE, $compra->fresh()->estado);
    }

    public function test_postgres_serializa_las_reservas_del_ultimo_cupo(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $this->categoria->update(['aforo' => 1]);
        $primero = $this->persona('Primero');
        $segundo = $this->persona('Segundo');
        config(['database.connections.abonos_contendiente' => config('database.connections.abonos_pruebas')]);
        $primeraConexion = DB::connection('abonos_pruebas');
        $primeraConexion->beginTransaction();
        try {
            $this->compra($primero);
            DB::setDefaultConnection('abonos_contendiente');
            DB::statement("SET lock_timeout = '150ms'");
            try {
                $this->compra($segundo);
                $this->fail('La segunda reserva debe esperar el bloqueo de la primera.');
            } catch (QueryException $exception) {
                $this->assertSame('55P03', $exception->getCode());
            }
        } finally {
            DB::setDefaultConnection('abonos_pruebas');
            $primeraConexion->commit();
        }
        try {
            $this->compra($segundo);
            $this->fail('Se debe rechazar la segunda compra cuando ya se ocupó el último cupo.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('categoriaId', $exception->errors());
        }
        $this->assertDatabaseCount('compras', 1);
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);
    }

    public function test_compras_externas_se_recuperan_por_correo_y_el_padre_tiene_una_por_hijo(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $padre = $this->persona('Padre');
        $padre->update(['segundo_apellido' => 'Valencia']);
        foreach (['Hijo primero', 'Hija segunda', 'Hijo tercero'] as $nombre) {
            $hijo = $this->persona($nombre);
            $padre->parientesDelUsuario()->attach($hijo);
            $compra = $this->compra($padre, $hijo);
            $this->pago($compra, 50000, 3);
        }
        $this->assertSame(3, Compra::where('user_id', $padre->id)->count());
        $this->actingAs($padre)->get(route('actividades.perfil', $this->actividad))->assertOk()
            ->assertSee('Hijo primero')->assertSee('Hija segunda')->assertSee('Hijo tercero');
        $rutaHijo = route('carrito.abonoCarrito', ['compra' => $compra, 'actividad' => $this->actividad, 'primeraVez' => 0]);
        $this->get($rutaHijo)->assertOk()->assertSeeInOrder(['Hijo tercero', 'Datos del comprador', trim($padre->nombre(4))])
            ->assertSee($padre->email);
        auth()->forgetGuards();
        session()->flush();

        $externo = $this->carrito()->set('categoriaId', $this->categoria->id)->set('monedaId', 1)->set('monto', '45000')
            ->set('contacto', ['nombre' => 'Persona externa', 'email' => 'externo@example.test', 'identificacion' => '1234567', 'telefono' => '3001234567', 'tipo_identificacion_id' => 1])
            ->set('respuestas.1', 'Cali')->call('prepararAbono')->assertHasNoErrors()->get('compraActual');
        session()->flush();
        $ruta = route('carrito.abonoCarrito', ['compra' => $externo, 'actividad' => $this->actividad, 'primeraVez' => 0]);
        $this->get($ruta)->assertForbidden();
        $enlace = app(AccesoCompraAbonos::class)->enlace($externo);
        $this->get($enlace)->assertRedirect($ruta);
        $this->get($ruta)->assertOk()->assertSee('Persona externa');
        Mail::assertNothingSent();
    }

    public function test_visitante_consulta_una_compra_por_numero_y_correo_desde_el_carrito(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $contacto = [
            'nombre' => 'Visitante de prueba', 'tipo_identificacion_id' => 1, 'identificacion' => '1234567',
            'telefono' => '3001234567', 'email' => 'visitante@example.test',
        ];
        $compra = DB::transaction(fn () => $this->abonos->nuevaCompra($this->actividad, $this->categoria, $this->moneda->id, null, null, $contacto));
        $otraCompra = DB::transaction(fn () => $this->abonos->nuevaCompra($this->actividad, $this->categoria, $this->moneda->id, null, null, [
            ...$contacto, 'identificacion' => '1234568',
        ]));
        $aprobado = $this->pago($compra, 45000, 3);
        $pendiente = $this->pago($compra, 80000, 2);
        $this->pago($compra, 20000, 4);

        $carrito = route('carrito.abonoCarrito', ['compra' => 0, 'actividad' => $this->actividad, 'primeraVez' => 1]);
        $rutaCompra = route('carrito.abonoCarrito', ['compra' => $compra, 'actividad' => $this->actividad, 'primeraVez' => 0]);
        $consulta = route('abonos.consultarCompra', $this->actividad);
        $datosConsulta = ['compra_id' => $compra->id, 'email' => $contacto['email'], 'desde_carrito' => '1'];
        $recibo = route('carrito.descargarComprobanteAbono', $aprobado);
        $reciboPendiente = route('carrito.descargarComprobanteAbono', $pendiente);

        $this->get($carrito)->assertOk()->assertSee('Consultar una compra existente')->assertSeeHtml('name="compra_id"');
        $this->from($carrito)->post($consulta, [...$datosConsulta, 'compra_id' => 'abc'])
            ->assertRedirect($carrito)->assertSessionHasErrorsIn('consultaCompraAbonos', ['compra_id']);
        $this->post($consulta, [...$datosConsulta, 'email' => 'otro@example.test'])
            ->assertRedirect($carrito)->assertSessionHasErrorsIn('consultaCompraAbonos', ['compra_id'])
            ->assertSessionMissing('abono_consulta_compra');
        $this->get($rutaCompra)->assertForbidden();
        $this->get($recibo)->assertForbidden();

        $this->post($consulta, [...$datosConsulta, 'email' => strtoupper($contacto['email'])])
            ->assertRedirect($carrito)->assertSessionHas('abono_consulta_compra.id', $compra->id);
        $this->get($carrito)->assertOk()->assertSee('Encontramos la compra #'.$compra->id)
            ->assertSee('Abrir compra')->assertSee($rutaCompra);
        $this->get($rutaCompra)->assertOk()->assertSee('Visitante de prueba')
            ->assertSee('Datos del comprador')->assertSee('Documento '.$contacto['identificacion'])
            ->assertSee($contacto['telefono'])->assertSee($contacto['email'])
            ->assertSee('Historial de transacciones y comprobantes')->assertSee('En verificación')
            ->assertSee($recibo)->assertDontSee($reciboPendiente)->assertDontSee('Rechazado');
        $this->get($recibo)->assertDownload('Comprobante-Abono-'.$aprobado->id.'.pdf');
        $this->get($reciboPendiente)->assertForbidden();
        $this->get(route('carrito.abonoCarrito', ['compra' => $otraCompra, 'actividad' => $this->actividad, 'primeraVez' => 0]))->assertForbidden();

        session()->flush();
        $this->get($rutaCompra)->assertForbidden();
        Mail::assertNothingOutgoing();
    }

    public function test_consulta_desde_el_perfil_exige_numero_y_correo_y_ofrece_abrir_la_compra(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $contacto = [
            'nombre' => 'Visitante de prueba', 'tipo_identificacion_id' => 1, 'identificacion' => '1234567',
            'telefono' => '3001234567', 'email' => 'visitante@example.test',
        ];
        $compra = DB::transaction(fn () => $this->abonos->nuevaCompra($this->actividad, $this->categoria, $this->moneda->id, null, null, $contacto));
        $otraActividad = $this->actividad->replicate();
        $otraActividad->fill(['nombre' => 'Otra actividad por abonos'])->save();
        $compraRegistrada = $this->compra($this->persona('Comprador registrado'));

        $perfil = route('actividades.perfil', $this->actividad);
        $consulta = route('abonos.consultarCompra', $this->actividad);
        $rutaCompra = route('carrito.abonoCarrito', ['compra' => $compra, 'actividad' => $this->actividad, 'primeraVez' => 0]);
        $datosConsulta = ['compra_id' => $compra->id, 'email' => $contacto['email']];

        $this->from($perfil)->post($consulta)
            ->assertRedirect($perfil)->assertSessionHasErrorsIn('consultaCompraAbonos', ['compra_id', 'email']);
        $this->post(route('abonos.consultarCompra', $otraActividad), $datosConsulta)
            ->assertRedirect(route('actividades.perfil', $otraActividad))
            ->assertSessionHasErrorsIn('consultaCompraAbonos', ['compra_id'])->assertSessionMissing('abono_consulta_compra');
        $this->post($consulta, ['compra_id' => $compraRegistrada->id, 'email' => $compraRegistrada->email_comprador])
            ->assertRedirect($perfil)
            ->assertSessionHasErrorsIn('consultaCompraAbonos', ['compra_id'])->assertSessionMissing('abono_consulta_compra');
        $this->get($rutaCompra)->assertForbidden();

        $this->post($consulta, $datosConsulta)->assertRedirect($perfil)
            ->assertSessionHas('abono_consulta_compra.id', $compra->id);
        $this->get($perfil)->assertOk()->assertSee('Encontramos la compra #'.$compra->id)
            ->assertSee('Abrir compra')->assertSee($rutaCompra);
        $this->get($rutaCompra)->assertOk()->assertSee('Visitante de prueba');
        Mail::assertNothingOutgoing();
    }

    public function test_configuracion_de_abonos_controla_la_consulta_y_los_acordeones_del_carrito(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $carrito = route('carrito.abonoCarrito', ['compra' => 0, 'actividad' => $this->actividad, 'primeraVez' => 1]);
        $perfil = route('actividades.perfil', $this->actividad);
        $this->assertTrue($this->actividad->fresh()->mostrar_consulta_compras_abonos);
        $this->get($perfil)->assertOk()->assertSee('Consultar una compra existente');
        $respuesta = $this->get($carrito)->assertOk()->assertSee('Iniciar inscripción por abonos');

        $documento = new \DOMDocument;
        $documento->loadHTML($respuesta->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($documento);
        $this->assertSame(2, $xpath->query('//details[@name="acciones-abonos" and not(@open)]')->length);
        $this->assertSame(2, $xpath->query('//details[@id="consulta-compras-abonos"]//input[@required]')->length);
        $this->assertSame(1, $xpath->query('//input[@name="categoria-abono" and @type="radio" and @checked]')->length);
        $this->assertSame(0, $xpath->query('//select[@id="abono-moneda"]')->length);
        foreach (['abonos-numero-compra', 'abonos-correo-recuperacion', 'abono-contacto-nombre', 'abono-documento', 'abono-monto'] as $campo) {
            $columna = $xpath->query('//*[@id="'.$campo.'"]/parent::*')->item(0);
            $this->assertSame('col-12 col-lg-6', trim(preg_replace('/\s+/', ' ', $columna?->getAttribute('class') ?? '')), $campo);
        }

        $operador = $this->persona('Operador');
        $this->permisos($operador, ['actividades.ver_todas_las_actividades']);
        $this->actingAs($operador);
        Livewire::test(Abonos::class, ['actividad' => $this->actividad])
            ->assertSee('Mostrar consulta de compras')->assertSet('mostrarConsultaComprasAbonos', true)
            ->set('mostrarConsultaComprasAbonos', false)->assertHasNoErrors();
        $this->assertFalse($this->actividad->fresh()->mostrar_consulta_compras_abonos);

        auth()->forgetGuards();
        session()->flush();
        $this->get($perfil)->assertOk()->assertDontSee('Consultar una compra existente');
        $this->get($carrito)->assertOk()->assertDontSee('Consultar una compra existente')
            ->assertDontSeeHtml('name="acciones-abonos"')->assertSee('Nombre completo');
        $this->post(route('abonos.consultarCompra', $this->actividad), ['compra_id' => 1, 'email' => 'visitante@example.test'])->assertNotFound();

        $this->actingAs($operador);
        Livewire::test(Abonos::class, ['actividad' => $this->actividad->fresh()])
            ->assertSet('mostrarConsultaComprasAbonos', false)->set('mostrarConsultaComprasAbonos', true)->assertHasNoErrors();
        $this->assertTrue($this->actividad->fresh()->mostrar_consulta_compras_abonos);
    }

    public function test_perfil_muestra_los_pagos_aprobados_y_los_intentos_vigentes_de_cada_compra(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $comprador = $this->persona('Comprador');
        $hija = $this->persona('Hija');
        $comprador->parientesDelUsuario()->attach($hija);
        $compra = $this->compra($comprador);
        $otraCompra = $this->compra($comprador, $hija);
        $compraAjena = $this->compra($this->persona('Otro comprador'));

        $aprobado = $this->pago($compra, 150000, 3);
        $enVerificacion = $this->pago($compra, 80000, 2);
        $this->pago($compra, 10000, 4);
        $this->pago($compra, 10000, 2)->update(['anulado_pdp' => true]);
        $this->pago($compra, 10000, 2)->update(['abono_vencido_at' => now()]);
        $porCompletar = $this->abonos->prepararIntento($otraCompra, '45000');
        $this->pago($compraAjena, 100000, 2);

        $perfil = $this->actingAs($comprador)->get(route('actividades.perfil', $this->actividad))->assertOk()
            ->assertSee('Historial de transacciones y comprobantes')
            ->assertSee('En verificación')->assertSee('Por completar')
            ->assertSee(route('carrito.descargarComprobanteAbono', $aprobado))
            ->assertDontSee(route('carrito.descargarComprobanteAbono', $enVerificacion));

        $resumenes = $perfil->viewData('comprasAbonos')->keyBy('compra.id');
        $this->assertCount(2, $resumenes);
        $this->assertSame([$enVerificacion->id, $aprobado->id], $resumenes[$compra->id]['pagos']->pluck('id')->all());
        $this->assertSame('150000.00', $resumenes[$compra->id]['totalAprobado']);
        $this->assertSame([$porCompletar->id], $resumenes[$otraCompra->id]['pagos']->pluck('id')->all());
        $this->assertSame('0.00', $resumenes[$otraCompra->id]['totalAprobado']);
    }

    public function test_permisos_auditan_archivo_y_traslado_actualiza_el_mismo_formulario(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $persona = $this->persona('Titular');
        $nueva = $this->persona('Nueva persona');
        $nuevoTitular = $this->persona('Nuevo titular');
        $operador = $this->persona('Operador');
        $compra = $this->compra($persona);
        $inscripcion = $compra->inscripciones()->sole();
        $respuesta = $inscripcion->respuestas()->create(['compra_id' => $compra->id, 'user_id' => $persona->id, 'elemento_formulario_actividad_id' => 1, 'respuesta_texto_corto' => 'Bogotá']);
        $pago = $this->pago($compra, 120000, 4);
        $aprobado = $this->pago($compra, 50000, 3);
        $rutaArchivo = route('abonos.gestion.archivar', [$this->actividad, $compra, $pago]);
        $this->actingAs($operador)->post($rutaArchivo, ['motivo' => 'Intento rechazado'])->assertForbidden();
        $this->permisos($operador, [GestionAbonosActividad::ARCHIVAR_PAGO, GestionAbonosActividad::TRASLADAR]);
        $this->post($rutaArchivo, ['motivo' => 'Intento rechazado'])->assertRedirect();
        $this->assertNotNull($pago->fresh()->abono_archivado_at);
        $this->post(route('abonos.gestion.archivar', [$this->actividad, $compra, $aprobado]), ['motivo' => 'Pago aprobado'])->assertSessionHasErrors('motivo');

        $qrAnterior = $this->abonos->datosQr($inscripcion);
        $rutaTraslado = route('abonos.gestion.trasladar', [$this->actividad, $compra, $inscripcion]);
        $this->get(route('abonos.gestion.index', ['actividad' => $this->actividad, 'compra' => $compra->id]))
            ->assertOk()->assertSee('Intento rechazado');
        $this->post($rutaTraslado, ['inscrito' => $nueva->identificacion, 'comprador' => $nuevoTitular->identificacion, 'motivo' => 'Cambio de asistente'])
            ->assertRedirect()->assertSessionHas('enlace_formulario');
        $enlace = session('enlace_formulario');
        $inscripcion->refresh();
        $this->assertSame($nueva->id, $inscripcion->user_id);
        $this->assertSame($nuevoTitular->id, $compra->fresh()->user_id);
        $this->assertSame($compra->id, $aprobado->fresh()->compra_id);
        $this->assertSame(1, $this->categoria->fresh()->aforo_ocupado);
        $this->assertFalse($this->abonos->validarQr($inscripcion, $qrAnterior));
        $this->get($enlace)->assertOk()->assertSee('Bogotá');
        $this->post($enlace, ['respuestas' => [1 => 'Medellín']])->assertRedirect();
        $this->assertSame('Medellín', $respuesta->fresh()->respuesta_texto_corto);
        $this->assertDatabaseCount('respuestas_formulario_elemento_compra', 1);
        $this->assertDatabaseCount('actividad_abono_movimientos', 2);

        $this->pago($compra, 250000, 3);
        app(EstadoFinancieroService::class)->reconciliarCompra($compra);
        Livewire::test(AsistenciasActividad::class, ['actividad' => $this->actividad])->call('toggleAsistencia', $inscripcion->id);
        $this->post($rutaTraslado, ['inscrito' => $persona->identificacion, 'motivo' => 'Ya asistió'])->assertSessionHasErrors('inscrito');
    }

    public function test_cancelar_compra_e_inscripcion_requiere_permisos_distintos(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $compra = $this->compra($this->persona('Asistente'));
        $inscripcion = $compra->inscripciones()->sole();
        $operador = $this->persona('Operador');
        $this->permisos($operador, [GestionAbonosActividad::CANCELAR_INSCRIPCION]);
        $this->actingAs($operador);

        $this->post(route('abonos.gestion.cancelarCompra', [$this->actividad, $compra]), ['motivo' => 'Solicitado'])->assertForbidden();
        $this->post(route('abonos.gestion.cancelarInscripcion', [$this->actividad, $compra, $inscripcion]), ['motivo' => 'Solicitado'])->assertRedirect();
        $this->assertSoftDeleted($inscripcion);
        $this->assertSame(Compra::ANULADA, $compra->fresh()->estado);
        $this->assertSame(0, $this->categoria->fresh()->aforo_ocupado);
        $this->assertDatabaseHas('actividad_abono_movimientos', ['accion' => 'cancelar_inscripcion', 'inscripcion_id' => $inscripcion->id]);
    }

    public function test_fechas_del_periodo_se_actualizan_dentro_del_rango_y_se_protege_el_borrado(): void
    {
        $periodo = $this->periodo('2026-07-01', '2026-08-31');
        $compra = $this->compra($this->persona('Asistente'));
        $this->pago($compra, 50000, 3);
        $operador = $this->persona('Responsable');
        $this->permisos($operador, ['actividades.ver_todas_las_actividades']);
        $this->actingAs($operador);
        Livewire::test(Abonos::class, ['actividad' => $this->actividad])
            ->call('abrirModalActualizarAbono', $periodo->id)->assertSet('fechaInicioAbonoEditar', '2026-07-01')
            ->assertSee('En los abonos abiertos, el importe se determina al pagar según el saldo y la fecha.')
            ->assertDontSee('valoresMonedasEditar.')
            ->set('fechaFinAbonoEditar', '2026-09-02')->call('actualizarAbono')->assertHasErrors('fechaFinAbonoEditar')
            ->assertSee('La fecha de fin debe ser igual o anterior al cierre de inscripciones (2026-09-01).')
            ->set('fechaFinAbonoEditar', '2026-09-01')->call('actualizarAbono')->assertHasNoErrors()
            ->assertDispatched('cerrarModal', nombreModal: 'modalEditarAbono')
            ->call('eliminarAbonoCategoria', $periodo->id);
        $this->assertSame('2026-09-01', $periodo->fresh()->fecha_fin);
        $this->assertSame('50000.00', app(EstadoFinancieroService::class)->totalAprobado($compra));
    }

    public function test_puede_editar_el_importe_de_una_cuota_cerrada_sin_cobros(): void
    {
        $this->actividad->update(['pagos_abonos_con_valores_cerrados' => true]);
        $periodo = $this->periodo('2026-07-01', '2026-09-01', 100000);
        $operador = $this->persona('Operador');
        $this->permisos($operador, ['actividades.ver_todas_las_actividades']);
        $this->actingAs($operador);
        $campoImporte = "valoresMonedasEditar.{$this->categoria->id}.{$this->moneda->id}";

        Livewire::test(Abonos::class, ['actividad' => $this->actividad])
            ->call('abrirModalActualizarAbono', $periodo->id)
            ->assertSeeHtml('wire:model="'.$campoImporte.'"')
            ->set($campoImporte, null)->call('actualizarAbono')->assertHasErrors([$campoImporte => 'required'])
            ->assertSeeHtml('wire:model="'.$campoImporte.'"')
            ->set($campoImporte, '100000.50')->call('actualizarAbono')->assertHasErrors([$campoImporte => 'integer'])
            ->set($campoImporte, 300001)->call('actualizarAbono')->assertSee('Las cuotas cerradas deben ser positivas y su suma no puede superar el precio de la categoría.')
            ->set($campoImporte, 150000)->call('actualizarAbono')->assertHasNoErrors();

        $this->assertSame(150000, (int) $periodo->abonoCategorias()->sole()->valor);
    }

    public function test_migracion_corrige_estados_historicos_solo_para_compras_con_abonos(): void
    {
        $this->periodo('2026-07-01', '2026-09-01');
        $parcial = $this->compra($this->persona('Abono parcial'));
        $pagada = $this->compra($this->persona('Abono completo'));
        $parcial->update(['estado' => Compra::ANULADA]);
        $parcial->inscripciones()->update(['estado' => Inscripcion::ESTADO_REALIZADA]);
        $this->pago($parcial, 50000, 3);
        $this->pago($parcial, 250000, 2);
        $this->pago($pagada, 300000, 3);
        $cortesia = Compra::create([...$this->abonos->datosComprador($this->persona('Invitada')),
            'actividad_id' => $this->actividad->id, 'moneda_id' => 1, 'fecha' => today(), 'valor' => 0, 'estado' => Compra::PAGADA,
        ]);
        $cortesia->inscripciones()->create([
            'actividad_categoria_id' => $this->categoria->id, 'es_invitacion_directa' => true, 'estado' => Inscripcion::ESTADO_REALIZADA,
        ]);

        $migracion = require database_path('migrations/tenant/2026_12_04_180000_add_gestion_de_abonos_a_actividades.php');
        $migracion->down();
        $migracion->up();

        $this->assertSame(Compra::PENDIENTE, $parcial->fresh()->estado);
        $this->assertSame(Inscripcion::ESTADO_PENDIENTE, $parcial->inscripciones()->sole()->estado);
        $this->assertSame(Compra::PAGADA, $pagada->fresh()->estado);
        $this->assertSame(Inscripcion::ESTADO_REALIZADA, $pagada->inscripciones()->sole()->estado);
        $this->assertFalse($cortesia->fresh()->gestion_abonos);
        $this->assertSame(Compra::PAGADA, $cortesia->fresh()->estado);
    }

    private function limites(?Compra $compra = null): array
    {
        return $this->abonos->limites($this->actividad->fresh(), $this->categoria, $this->moneda->id, $compra);
    }

    private function compra(User $comprador, ?User $inscrito = null): Compra
    {
        return DB::transaction(fn () => $this->abonos->nuevaCompra($this->actividad, $this->categoria, $this->moneda->id, $comprador, $inscrito ?? $comprador));
    }

    private function periodo(string $inicio, string $fin, int $valor = 0): Abono
    {
        $abono = Abono::create(['fecha_inicio' => $inicio, 'fecha_fin' => $fin]);
        $abono->abonoCategorias()->create(['actividad_categoria_id' => $this->categoria->id, 'moneda_id' => $this->moneda->id, 'valor' => $valor]);

        return $abono;
    }

    private function estado(int $id, int $tipo, string $nombre, bool $aprobado = false, bool $pendiente = false, ?int $codigo = null): void
    {
        DB::table('estados_pago')->insert([
            'id' => $id, 'tipo_pago_id' => $tipo, 'nombre' => $nombre, 'estado_pendiente' => $pendiente,
            'estado_final_inscripcion' => $aprobado, 'estado_anulado_inscripcion' => ! $pendiente && ! $aprobado,
            'estado_inicial_defecto' => $id === 2, 'id_codigo_externo' => $codigo,
        ]);
    }

    private function pago(Compra $compra, int $valor, int $estado): Pago
    {
        return $compra->pagos()->create([
            'moneda_id' => $compra->moneda_id, 'valor' => $valor, 'fecha' => today(), 'tipo_pago_id' => 2, 'estado_pago_id' => $estado,
            'actividad_categoria_id' => $this->categoria->id,
        ]);
    }

    private function aprobar(Pago $pago): void
    {
        app(EstadoFinancieroService::class)->aplicar($pago, EstadoPago::findOrFail(3));
    }

    private function rechazar(Pago $pago): void
    {
        app(EstadoFinancieroService::class)->aplicar($pago, EstadoPago::findOrFail(4));
    }

    private function carrito(?Compra $compra = null)
    {
        return Livewire::test(AbonoCarrito::class, ['actividad' => $this->actividad, 'compraActual' => $compra]);
    }

    private function checkout(Compra $compra)
    {
        return Livewire::test(Checkout::class, ['actividad' => $this->actividad, 'compra' => $compra]);
    }

    private function enviarWeb($carrito): void
    {
        $compra = $carrito->get('compraActual');
        $carrito->assertRedirect(route('carrito.checkout', ['compra' => $compra, 'actividad' => $this->actividad]));
        $this->checkout($compra)->set('tipoPagoSeleccionado', 2)->call('procesarPago')->assertHasNoErrors()
            ->assertRedirect('https://pagos.example.test/prueba');
    }

    private function taquilla(User $persona, Caja $caja)
    {
        return Livewire::test(ProcesarAbono::class, [
            'comprador' => $persona, 'usuario' => $persona, 'actividad' => $this->actividad, 'cajaActiva' => $caja,
            'categoria' => $this->categoria, 'moneda' => $this->moneda,
        ]);
    }

    private function persona(string $nombre): User
    {
        $id = DB::table('users')->insertGetId([
            'primer_nombre' => $nombre, 'primer_apellido' => 'Prueba', 'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(), 'identificacion' => fake()->unique()->numerify('#########'), 'tipo_identificacion_id' => 1,
            'password' => 'prueba', 'activo' => true, 'foto' => '', 'tipo_usuario_id' => 1,
        ]);

        return User::findOrFail($id);
    }

    private function permisos(User $persona, array $permisos): void
    {
        $rol = Role::create(['name' => 'Rol de prueba '.$persona->id, 'guard_name' => 'web']);
        $rol->givePermissionTo($permisos);
        $persona->roles()->attach($rol->id, ['activo' => true]);
    }

    private function usarPostgresDesechable(): void
    {
        $socket = getenv('ABONOS_PRUEBAS_SOCKET');
        if (! $socket) {
            $this->markTestSkipped('Requiere el socket del PostgreSQL desechable para las pruebas de abonos.');
        }
        $this->assertMatchesRegularExpression('#^/private/tmp/redil-abonos-aislado-[a-z0-9_]+/postgres-[a-z0-9_]+/unix$#', $socket);
        $configuracion = config('database.connections.pgsql');
        $configuracion['url'] = null;
        $configuracion['host'] = $socket;
        $configuracion['port'] = getenv('PGPORT');
        $configuracion['database'] = getenv('MEJORA_BD_TEST_DATABASE');
        $configuracion['username'] = getenv('PGUSER');
        config(['database.connections.abonos_pruebas' => $configuracion]);
        $this->esquemaPostgres = 'abonos_prueba_'.bin2hex(random_bytes(6));
        DB::statement('CREATE SCHEMA '.$this->esquemaPostgres);
        config(['database.connections.abonos_pruebas.search_path' => $this->esquemaPostgres]);
        DB::purge('abonos_pruebas');
    }

    private function crearEsquema(): void
    {
        foreach ([
            'create_users_table', 'create_actividades_table', 'create_tipos_actividad_table', 'create_actividad_categorias_table', 'create_rangos_edad_table',
            'create_monedas_table', 'create_actividad_categoria_monedas_table', 'create_actividad_monedas_table',
            'create_abonos_table', 'create_abono_categoria_table', 'create_tipo_identificaciones_table', 'create_parientes_usuarios_table',
            'create_tipos_pago_table', 'create_estados_pago_table', 'create_actividad_tipos_pago_table', 'create_actividad_carritos_compra_table',
            'create_compras_table', 'create_inscripciones_table', 'create_pagos_table', 'create_cajas_table', 'create_permission_tables',
            'create_tipos_elemento_formulario_actividad_table', 'create_elementos_formulario_actividad_table',
            'create_opciones_elemento_formulario_actividad_table', 'create_respuestas_formulario_elemento_compra_table',
            'create_actividad_asistencias_inscripcion_table', 'create_actividad_procesos_culminados_table', 'create_pasos_crecimiento_table',
            'create_actividad_campos_adicionales_actividad_table', 'create_campos_adicionales_actividad_table',
            'create_actividad_campos_adicionales_compra_table', 'create_tareas_consolidacion_table', 'create_estados_tarea_consolidacion_table',
            'create_actividad_tareas_culminadas_table', 'create_actividad_categoria_tareas_culminadas_table',
            'add_soft_deletes_to_transactions', 'add_tipo_identificacion_comprador_id_to_compras_table',
            'add_invitaciones_directas_to_actividades', 'add_gestion_de_abonos_a_actividades',
            'add_mostrar_consulta_compras_abonos_to_actividades_table', 'add_enviar_comprobante_completo_to_actividades_table',
            'create_iglesias_table', 'create_theme_settings_table',
        ] as $nombre) {
            (require glob(database_path('migrations/tenant/*_'.$nombre.'.php'))[0])->up();
        }
        Schema::table('pagos', function (Blueprint $table): void {
            $table->uuid('operacion_id')->nullable();
            $table->unsignedInteger('operacion_linea')->nullable();
            $table->unique(['operacion_id', 'operacion_linea']);
        });
        Schema::create('configuraciones', fn (Blueprint $table) => $table->id());
        Schema::create('actividad_videos', fn (Blueprint $table) => $table->unsignedBigInteger('actividad_id'));
        Schema::table('tipo_identificaciones', function (Blueprint $table): void {
            $table->boolean('activo')->default(true);
            $table->integer('orden')->default(1);
        });
    }
}
