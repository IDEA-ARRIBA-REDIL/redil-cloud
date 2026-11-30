<?php

namespace Tests\Feature;

use App\Http\Controllers\ConfiguracionController;
use App\Http\Middleware\RevisarSuspensionTenant;
use App\Livewire\RuedaDeLaVida\GestionarRuedaDeLaVida;
use App\Models\ConfiguracionRv;
use App\Models\HabitoUsuarioRv;
use App\Models\Role;
use App\Models\RuedaDeLaVidaUser;
use App\Models\SeccionRv;
use App\Models\TipoSeccionRv;
use App\Models\User;
use App\Policies\RuedaDeLaVidaPolicy;
use App\Services\BrandingEntitlementService;
use App\Services\CatalogoEvaluacionRuedaDeLaVida;
use Database\Seeders\AgregarPermisoGestionRuedaDeLaVidaSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Tests\TestCase;

class RuedaDeLaVidaTest extends TestCase
{
    private string $almacenamiento;

    private User $usuario;

    private Role $rol;

    private SeccionRv $area;

    private SeccionRv $otraArea;

    private SeccionRv $resumen;

    private array $respuestas;

    public function createApplication(): Application
    {
        $this->almacenamiento = sys_get_temp_dir().'/rueda-tests-'.Str::uuid();
        mkdir($this->almacenamiento.'/framework/views', 0700, true);
        mkdir($this->almacenamiento.'/framework/cache', 0700, true);
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->useStoragePath($this->almacenamiento);
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'view.compiled' => $this->almacenamiento.'/framework/views',
            'database.default' => 'tenant',
            'database.connections.tenant' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true],
            'cache.default' => 'array',
            'logging.default' => 'null',
        ]);
        $this->withoutVite();
        $this->withoutMiddleware([InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class, RevisarSuspensionTenant::class]);
        Storage::fake('global_media');
        Schema::create('configuraciones', function (Blueprint $table): void {
            $table->id();
        });

        foreach ([
            '2023_11_17_223636_create_permission_tables',
            '2025_02_13_140928_create_tipos_seccion_rv_table',
            '2025_02_13_141043_create_secciones_rv_table',
            '2025_02_13_143823_create_configuracion_rv_table',
            '2025_02_13_145058_create_campos_seccion_rv_table',
            '2025_02_18_214054_create_campo_rueda_de_la_vida_table',
            '2025_02_19_232110_create_rueda_de_la_vida_user_table',
            '2026_05_05_000001_add_limites_metas_to_configuracion_rv_table',
            '2026_05_05_000002_create_metas_usuario_rv_table',
            '2026_05_05_000003_create_habitos_usuario_rv_table',
            '2026_05_06_214738_create_avance_habito_rv_table',
            '2026_11_26_120000_preservar_historial_rueda_de_la_vida',
        ] as $nombre) {
            (require database_path("migrations/tenant/{$nombre}.php"))->up();
        }

        $this->rol = Role::create(['name' => 'Nuevo Prueba', 'guard_name' => 'web']);
        $this->rol->givePermissionTo(Permission::create(['name' => RuedaDeLaVidaPolicy::PERMISO_USAR, 'guard_name' => 'web']));
        $this->usuario = User::factory()->make(['id' => 100]);
        $this->usuario->roles()->attach($this->rol, ['activo' => true]);

        foreach (['contador', 'promedios', 'encuesta'] as $tipo) {
            TipoSeccionRv::create(['nombre' => $tipo, 'min' => 0, 'max' => 10]);
        }
        $this->area = $this->crearSeccion(1);
        $this->otraArea = $this->crearSeccion(1);
        $this->resumen = $this->crearSeccion(2);
        $this->crearSeccion(3);
        $this->respuestas = [];
        foreach ([[$this->area, 'Pregunta fija', false, 2], [$this->area, '', true, 4], [$this->otraArea, 'Otra pregunta', false, 8]] as $orden => [$area, $nombre, $abierto, $puntaje]) {
            $campo = $area->campos()->create(['nombre' => $nombre, 'abierto' => $abierto, 'orden' => $orden]);
            $this->respuestas["campo-{$campo->id}-seccion-{$area->id}"] = $puntaje;
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->almacenamiento)) {
            File::deleteDirectory($this->almacenamiento);
        }

        parent::tearDown();
    }

    public function test_rutas_personales_exigen_permiso_en_un_rol_activo(): void
    {
        $this->get(route('ruedaDeLaVida.historial'))->assertRedirect();
        $this->actingAs($this->usuario);
        $this->get(route('ruedaDeLaVida.gestor', ['page' => 5]))->assertRedirect(route('ruedaDeLaVida.bienvenida'));

        $this->usuario->roles()->updateExistingPivot($this->rol, ['activo' => false]);

        foreach (['gestor', 'nueva', 'historial', 'bienvenida', 'finalizada'] as $ruta) {
            $this->get(route('ruedaDeLaVida.'.$ruta))->assertForbidden();
        }
        $this->patchJson(route('ruedaDeLaVida.crear'), $this->respuestas)->assertForbidden();
    }

    public function test_solo_el_propietario_puede_consultar_o_registrar_avances(): void
    {
        $habitos = $this->crearHabitos();
        $meta = $habitos[0]->meta;
        $intruso = User::factory()->make(['id' => 200]);
        $intruso->roles()->attach($this->rol, ['activo' => true]);
        $this->actingAs($intruso);

        $this->get(route('ruedaDeLaVida.resumen', $meta->ruedaDeLaVida))->assertForbidden();
        $this->getJson(route('ruedaDeLaVida.avancesHabitos', $meta))->assertForbidden();
        $this->getJson(route('ruedaDeLaVida.avancesHabito', $habitos[0]))->assertForbidden();
        $this->postJson(route('ruedaDeLaVida.guardarAvanceHabitos', $meta), ['puntajes' => [$habitos[0]->id => 7]])->assertForbidden();
        $this->postJson(route('ruedaDeLaVida.guardarAvanceHabito', $habitos[0]), ['puntaje' => 7])->assertForbidden();
        $this->assertDatabaseCount('avance_habito_rv', 0);

        $this->actingAs($this->usuario)->getJson(route('ruedaDeLaVida.avancesHabito', $habitos[0]))
            ->assertOk()->assertJsonPath('periodo_registrado', false);
    }

    public function test_permiso_administrativo_es_independiente_y_se_instala_sin_reemplazar_asignaciones(): void
    {
        $rutaConfiguracion = 'configuracion.rueda-de-la-vida';
        $itemsConfiguracion = fn () => collect(app(ConfiguracionController::class)
            ->index(app(BrandingEntitlementService::class))->getData()['items']);

        $this->actingAs($this->usuario)->get(route('ruedaDeLaVida.gestionar'))->assertForbidden();
        $this->get(route($rutaConfiguracion))->assertForbidden();
        $this->assertFalse($itemsConfiguracion()->contains('route', $rutaConfiguracion));
        Livewire::test(GestionarRuedaDeLaVida::class)->assertForbidden();

        $super = Role::create(['name' => 'Super Administrador REDIL', 'guard_name' => 'web']);
        $super->givePermissionTo(RuedaDeLaVidaPolicy::PERMISO_USAR);
        $this->seed(AgregarPermisoGestionRuedaDeLaVidaSeeder::class);
        $this->seed(AgregarPermisoGestionRuedaDeLaVidaSeeder::class);

        $this->assertDatabaseCount('permissions', 2);
        $this->assertDatabaseCount('role_has_permissions', 3);
        $this->assertTrue($super->fresh()->hasPermissionTo(RuedaDeLaVidaPolicy::PERMISO_USAR));
        $this->assertFalse($this->rol->fresh()->hasPermissionTo(RuedaDeLaVidaPolicy::PERMISO_ADMINISTRAR));

        $this->usuario->roles()->attach($super, ['activo' => true]);
        $this->assertTrue($itemsConfiguracion()->contains('route', $rutaConfiguracion));
        $componente = Livewire::test(GestionarRuedaDeLaVida::class)->assertOk();
        $componente->call('editarSeccion', $this->area->id)->set('nombreSeccion', 'Área actualizada')
            ->call('guardarSeccion')->assertHasNoErrors()
            ->call('crearCampo', $this->area->id)->set('nombreCampo', 'Pregunta administrada')
            ->call('guardarCampo')->assertHasNoErrors();
        $this->assertSame('Área actualizada', $this->area->fresh()->nombre_seccion);
        $this->assertTrue($this->area->campos()->where('nombre', 'Pregunta administrada')->exists());
        try {
            $componente->call('crearCampo', $this->resumen->id);
            $this->fail('El paso de resumen no admite preguntas.');
        } catch (ModelNotFoundException $exception) {
            $this->assertSame(SeccionRv::class, $exception->getModel());
        }

        $componente = Livewire::test(GestionarRuedaDeLaVida::class)->assertOk();
        $this->usuario->roles()->updateExistingPivot($super, ['activo' => false]);
        $componente->call('cargarConfiguracion')->assertForbidden();
    }

    public function test_guarda_las_respuestas_y_calcula_el_promedio_en_el_servidor(): void
    {
        $campoAbierto = $this->area->campos()->where('abierto', true)->firstOrFail();
        $this->actingAs($this->usuario)->patch(route('ruedaDeLaVida.crear'), $this->respuestas + [
            'valorPromedioGeneralOculto' => 9.9,
            "campo-abierto-{$campoAbierto->id}-seccion{$this->area->id}" => 'Escribir un diario',
            'metas' => [['nombre' => 'Mi meta', 'seccion_rv_id' => $this->area->id, 'habitos' => ['Leer', '']]],
        ])->assertRedirect(route('ruedaDeLaVida.finalizada'));

        $rueda = $this->usuario->ruedasDeLaVida()->sole();
        $this->assertEquals(5.5, $rueda->promedio_general);
        $this->assertCount(3, $rueda->campos);
        $this->assertSame('Escribir un diario', $rueda->campos->find($campoAbierto->id)->pivot->nombre_campo_abierto);
        $this->assertSame('Leer', $rueda->metasUsuario()->sole()->habitos()->sole()->nombre);
        $this->get(route('ruedaDeLaVida.gestor', ['page' => 5]))->assertRedirect(route('ruedaDeLaVida.historial'));
    }

    public function test_valida_puntajes_areas_textos_y_limites_sin_persistencia_parcial(): void
    {
        ConfiguracionRv::create(['max_metas' => 1, 'max_habitos_por_meta' => 1]);
        $this->area->update(['max' => 5]);
        $claves = array_keys($this->respuestas);
        $datos = $this->respuestas;
        $datos[$claves[0]] = 6;
        unset($datos[$claves[2]]);
        $datos['metas'] = [
            ['nombre' => str_repeat('a', 151), 'seccion_rv_id' => $this->resumen->id, 'habitos' => ['a', str_repeat('b', 151)]],
            ['nombre' => 'Meta válida', 'seccion_rv_id' => $this->area->id],
        ];

        $this->actingAs($this->usuario)->patchJson(route('ruedaDeLaVida.crear'), $datos)
            ->assertUnprocessable()->assertJsonValidationErrors([
                $claves[0], $claves[2], 'metas', 'metas.0.nombre', 'metas.0.seccion_rv_id', 'metas.0.habitos', 'metas.0.habitos.1',
            ]);
        $this->assertDatabaseCount('rueda_de_la_vida_user', 0);
        $this->assertDatabaseCount('campo_rueda_de_la_vida', 0);
        $this->assertDatabaseCount('metas_usuario_rv', 0);
    }

    public function test_un_error_al_guardar_un_habito_revierte_la_evaluacion_completa(): void
    {
        HabitoUsuarioRv::creating(function (): void {
            throw new RuntimeException('Fallo controlado de persistencia.');
        });

        $this->actingAs($this->usuario)->patchJson(route('ruedaDeLaVida.crear'), $this->respuestas + [
            'metas' => [['nombre' => 'Mi meta', 'seccion_rv_id' => $this->area->id, 'habitos' => ['Leer']]],
        ])->assertServerError();

        foreach (['rueda_de_la_vida_user', 'campo_rueda_de_la_vida', 'metas_usuario_rv', 'habitos_usuario_rv'] as $tabla) {
            $this->assertDatabaseCount($tabla, 0);
        }
    }

    public function test_formulario_muestra_los_errores_y_restaura_las_respuestas_y_metas(): void
    {
        $datos = $this->respuestas;
        $claves = array_keys($datos);
        $datos[$claves[0]] = 15;
        $datos['metas'] = [['nombre' => 'Conservar mi meta', 'seccion_rv_id' => $this->area->id, 'habitos' => ['Conservar mi hábito']]];

        $this->actingAs($this->usuario)->patch(route('ruedaDeLaVida.crear'), $datos)
            ->assertRedirect(route('ruedaDeLaVida.nueva'))
            ->assertSessionHasErrors($claves[0]);
        $this->get(route('ruedaDeLaVida.nueva'))->assertOk()
            ->assertSee('Revisa los datos de tu evaluación')
            ->assertSee('value="15"', false)
            ->assertSee('Conservar mi meta')
            ->assertDontSee('name="valorPromedioGeneralOculto"', false);
    }

    public function test_lote_completa_los_habitos_pendientes_sin_sobrescribir_ni_duplicar_avances(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 26)->startOfDay());
        ConfiguracionRv::create(['periodicidad' => 7]);
        [$primero, $segundo] = $this->crearHabitos();
        $rutaLote = route('ruedaDeLaVida.guardarAvanceHabitos', $primero->meta);

        $this->actingAs($this->usuario)->postJson(route('ruedaDeLaVida.guardarAvanceHabito', $primero), ['puntaje' => 0])
            ->assertOk();
        $this->getJson(route('ruedaDeLaVida.avancesHabitos', $primero->meta))
            ->assertOk()->assertJsonPath('ya_registrado', false)->assertJsonPath('periodo_actual_inicio', '2026-11-25');
        $this->postJson($rutaLote, ['puntajes' => [$primero->id => 9, $segundo->id => 7]])->assertOk();
        $this->getJson(route('ruedaDeLaVida.avancesHabitos', $primero->meta))
            ->assertOk()->assertJsonPath('ya_registrado', true);
        $this->postJson($rutaLote, ['puntajes' => [$primero->id => 9, $segundo->id => 8]])->assertUnprocessable();
        $this->postJson(route('ruedaDeLaVida.guardarAvanceHabito', $segundo), ['puntaje' => 2])->assertUnprocessable();

        $this->assertSame(0, $primero->avances()->sole()->puntaje);
        $this->assertSame(7, $segundo->avances()->sole()->puntaje);
        $this->assertDatabaseCount('avance_habito_rv', 2);

        $this->travel(6)->days();
        $this->postJson(route('ruedaDeLaVida.guardarAvanceHabito', $primero), ['puntaje' => 8])->assertOk();
        $this->assertDatabaseHas('avance_habito_rv', ['habito_usuario_rv_id' => $primero->id, 'periodo_inicio' => '2026-12-02']);
    }

    public function test_rechaza_lote_con_un_habito_fuera_de_la_meta_o_puntajes_invalidos(): void
    {
        [$habito] = $this->crearHabitos();
        [$habitoDeOtraMeta] = $this->crearHabitos();
        $rutaLote = route('ruedaDeLaVida.guardarAvanceHabitos', $habito->meta);

        $this->actingAs($this->usuario)->postJson($rutaLote, ['puntajes' => [$habito->id => 7, $habitoDeOtraMeta->id => 9]])
            ->assertUnprocessable()->assertJsonValidationErrors('puntajes');
        $this->postJson($rutaLote, ['puntajes' => [$habito->id => -1]])
            ->assertUnprocessable()->assertJsonValidationErrors("puntajes.{$habito->id}");
        $this->postJson(route('ruedaDeLaVida.guardarAvanceHabito', $habito), ['puntaje' => 10.5])
            ->assertUnprocessable()->assertJsonValidationErrors('puntaje');

        $this->assertDatabaseCount('avance_habito_rv', 0);
    }

    public function test_una_evaluacion_conserva_preguntas_areas_y_periodicidad_si_cambia_el_catalogo(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 26)->startOfDay());
        $configuracion = ConfiguracionRv::create(['periodicidad' => 7, 'label_promedio_general' => 'Promedio original']);
        $this->area->update(['nombre_seccion' => 'Área original', 'promedio_minimo' => 4]);
        $pregunta = $this->area->campos()->where('nombre', 'Pregunta fija')->firstOrFail();
        $this->actingAs($this->usuario)->patch(route('ruedaDeLaVida.crear'), $this->respuestas + [
            'metas' => [['nombre' => 'Meta personal', 'seccion_rv_id' => $this->area->id, 'habitos' => ['Leer']]],
        ])->assertRedirect(route('ruedaDeLaVida.finalizada'));

        $rueda = $this->usuario->ruedasDeLaVida()->sole();
        $habito = $rueda->metasUsuario()->sole()->habitos()->sole();
        $configuracion->update(['periodicidad' => 30, 'label_promedio_general' => 'Promedio actual']);
        $pregunta->update(['nombre' => 'Pregunta editada']);
        $this->area->update(['nombre_seccion' => 'Área editada']);

        $super = Role::create(['name' => 'Super Administrador REDIL', 'guard_name' => 'web']);
        $this->seed(AgregarPermisoGestionRuedaDeLaVidaSeeder::class);
        $this->usuario->roles()->attach($super, ['activo' => true]);
        Livewire::test(GestionarRuedaDeLaVida::class)->call('eliminarCampo', $pregunta->id)
            ->call('eliminarSeccion', $this->area->id)->assertOk();
        $this->assertSoftDeleted($this->area);
        $this->assertSoftDeleted($pregunta);
        $this->assertSame(3, $rueda->respuestas()->count());

        DB::enableQueryLog();
        $this->get(route('ruedaDeLaVida.resumen', $rueda))->assertOk()
            ->assertSee('Área original')->assertSee('Pregunta fija')->assertSee('Promedio original')
            ->assertSee('3,0')->assertSee('Meta personal')->assertDontSee('Pregunta editada')->assertDontSee('Área editada');
        $sql = implode(' ', array_column(DB::getQueryLog(), 'query'));
        $this->assertStringNotContainsString('campos_seccion_rv', $sql);
        $this->assertStringNotContainsString('avance_habito_rv', $sql);
        DB::disableQueryLog();

        $this->get(route('ruedaDeLaVida.historial'))->assertOk()->assertSee('Promedio original')->assertDontSee('Promedio actual');
        $this->get(route('ruedaDeLaVida.nueva'))->assertOk()->assertDontSee('Área editada');
        $this->travel(8)->days();
        $this->getJson(route('ruedaDeLaVida.avancesHabito', $habito))->assertOk()
            ->assertJsonPath('periodo_actual_inicio', '2026-12-03');
    }

    public function test_la_migracion_recupera_los_datos_existentes_y_conserva_respuestas_sin_pregunta(): void
    {
        $pregunta = $this->area->campos()->firstOrFail();
        $migracion = require database_path('migrations/tenant/2026_11_26_120000_preservar_historial_rueda_de_la_vida.php');
        $migracion->down();
        ConfiguracionRv::create(['periodicidad' => 12]);
        $rueda = $this->usuario->ruedasDeLaVida()->create(['fecha' => today()->toDateString(), 'promedio_general' => 4.5]);
        $rueda->respuestas()->createMany([
            ['campos_seccion_rv_id' => $pregunta->id, 'valor' => 4],
            ['campos_seccion_rv_id' => 999, 'valor' => 5, 'nombre_campo_abierto' => 'Mi pregunta histórica'],
        ]);

        $migracion->up();
        $rueda->refresh();
        $this->assertSame('reconstruido', $rueda->catalogo_evaluado['origen']);
        $this->assertSame(12, $rueda->catalogo_evaluado['periodicidad_dias']);
        $this->assertEquals(4.5, $rueda->promedio_general);
        $this->assertSame(2, $rueda->respuestas()->count());
        $this->actingAs($this->usuario)->get(route('ruedaDeLaVida.resumen', $rueda))->assertOk()
            ->assertSee('Evaluación anterior')->assertSee('Pregunta fija')
            ->assertSee('Preguntas sin área recuperable')->assertSee('Mi pregunta histórica');
    }

    public function test_el_formulario_detecta_cambios_de_texto_o_reglas_antes_de_guardar(): void
    {
        $areas = SeccionRv::with('campos')->where('tipo_seccion_id', 1)->orderBy('orden')->get();
        $firma = CatalogoEvaluacionRuedaDeLaVida::firma(CatalogoEvaluacionRuedaDeLaVida::capturar($areas, ConfiguracionRv::actual()));
        $this->area->update(['nombre_seccion' => 'Nombre nuevo']);

        $this->actingAs($this->usuario)->patchJson(route('ruedaDeLaVida.crear'), $this->respuestas + ['firma_catalogo' => $firma])
            ->assertUnprocessable()->assertJsonValidationErrors('evaluacion');
        $this->assertDatabaseCount('rueda_de_la_vida_user', 0);
    }

    /** @return list<HabitoUsuarioRv> */
    private function crearHabitos(): array
    {
        $rueda = RuedaDeLaVidaUser::create([
            'usuario_id' => $this->usuario->id,
            'promedio_general' => 5,
            'fecha' => today()->subDays(8)->toDateString(),
        ]);
        $meta = $rueda->metasUsuario()->create(['nombre' => 'Mi meta', 'seccion_rv_id' => $this->area->id]);

        return $meta->habitos()->createMany([['nombre' => 'Uno'], ['nombre' => 'Dos']])->all();
    }

    private function crearSeccion(int $tipo): SeccionRv
    {
        return SeccionRv::create([
            'tipo_seccion_id' => $tipo, 'orden' => SeccionRv::count() + 1,
            'titulo_barra' => 'Rueda', 'titulo_steper' => 'Calificar', 'nombre_seccion' => 'Área de prueba',
            'icono' => 'ti ti-check', 'descripcion' => '',
            'label_superior_atras' => '', 'label_superior_adelante' => '',
            'label_btn_inferior_atras' => '', 'label_btn_inferior_adelante' => '',
        ]);
    }
}
