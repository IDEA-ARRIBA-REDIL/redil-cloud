<?php

namespace Tests\Feature;

use App\Http\Controllers\ConfiguracionController;
use App\Http\Middleware\InicializarTenantLivewire;
use App\Http\Middleware\RevisarSuspensionTenant;
use App\Livewire\Configuracion\GestionarMenuPrincipal;
use App\Livewire\RolesPrivilegios\EditarPermisos;
use App\Models\EnlaceMenu;
use App\Models\PersonalizacionMenu;
use App\Models\Role;
use App\Models\User;
use App\Services\BrandingEntitlementService;
use App\Services\MenuPrincipal;
use Database\Seeders\AgregarPermisoGestionMenuPrincipalSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Tests\TestCase;

class MenuPrincipalTest extends TestCase
{
    private string $almacenamiento;

    public function createApplication(): Application
    {
        $this->almacenamiento = sys_get_temp_dir().'/menu-principal-tests-'.Str::uuid();
        mkdir($this->almacenamiento.'/framework/views', 0700, true);
        mkdir($this->almacenamiento.'/framework/cache', 0700, true);

        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->useStoragePath($this->almacenamiento);
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $app['config']->set([
                'database.default' => 'tenant',
                'database.connections.tenant' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true],
                'view.compiled' => $this->almacenamiento.'/framework/views',
                'cache.default' => 'array',
                'session.driver' => 'array',
                'logging.default' => 'null',
            ]);
        });
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            InitializeTenancyByDomain::class,
            PreventAccessFromCentralDomains::class,
            InicializarTenantLivewire::class,
            RevisarSuspensionTenant::class,
        ]);
        (require database_path('migrations/tenant/2023_11_17_223636_create_permission_tables.php'))->up();
        (require database_path('migrations/tenant/2026_11_27_101543_create_menu_principal_tables.php'))->up();

        Schema::create('configuraciones', function (Blueprint $table): void {
            $table->id();
            $table->text('terminologia_personalizada')->nullable();
            $table->string('logo_menu_general')->nullable();
        });
        Schema::create('formularios_usuario', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tipo_formulario_id');
            $table->string('label');
            $table->softDeletes();
        });
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->almacenamiento);

        parent::tearDown();
    }

    public function test_renderiza_el_menu_con_logo_predeterminado_y_con_logo_de_la_iglesia(): void
    {
        $this->actingAs($this->usuarioConRol($this->rol('Líder')));

        $this->view('layouts.sections.menu.verticalMenu')->assertSee('logo_principal.png');

        $logo = 'img/branding/logo-menu.png';
        Storage::fake('public')->put($logo, 'logo');
        DB::table('configuraciones')->insert(['id' => 1, 'logo_menu_general' => 'logo-menu.png']);

        $this->view('layouts.sections.menu.verticalMenu')
            ->assertSee(tenant_asset($logo))
            ->assertSee('Notificaciones');
    }

    public function test_usa_los_predeterminados_con_o_sin_la_migracion_del_menu(): void
    {
        DB::table('configuraciones')->insert(['id' => 1, 'terminologia_personalizada' => '{"consolidacion":"Seguimiento"}']);
        $rol = $this->rol('Líder', ['consolidacion.subitem_lista_consolidacion']);
        $usuario = $this->usuarioConRol($rol);

        $entradas = $this->menu($usuario);
        $this->assertSame(['inicio', 'consolidacion', 'notificaciones', 'cerrar-sesion'], $entradas->pluck('clave')->all());
        $this->assertSame('Seguimiento', $entradas['consolidacion']['nombre']);
        $this->assertSame('ti-heart-handshake', $entradas['consolidacion']['icono']);
        $this->assertSame(route('consolidacion.lista'), $entradas['consolidacion']['hijos'][0]['url']);

        (require database_path('migrations/tenant/2026_11_27_101543_create_menu_principal_tables.php'))->down();
        $this->assertSame($entradas->all(), $this->menu($usuario)->all());
    }

    public function test_busca_entradas_y_enlaces_por_nombre_y_muestra_el_grupo_del_submenu(): void
    {
        $usuario = $this->usuarioConRol($this->rol('Super Administrador', [MenuPrincipal::PERMISO]));
        EnlaceMenu::factory()->create(['nombre' => 'Donación externa']);
        EnlaceMenu::factory()->create(['nombre' => 'Sitio institucional']);

        Livewire::actingAs($usuario)->test(GestionarMenuPrincipal::class)
            ->assertSeeHtml('wire:model.live.debounce.300ms="busqueda"')
            ->set('busqueda', '  GRAFICO  ')
            ->assertSeeHtml('wire:key="sistema-grupos"')
            ->assertSeeHtml('aria-label="Submenús de Grupos"')
            ->assertSee('Gráfico del ministerio')
            ->assertDontSee('Listado')
            ->assertDontSee('Donación externa')
            ->set('busqueda', 'Grupos')
            ->assertSee('Gráfico del ministerio')
            ->set('busqueda', 'donacion')
            ->assertSee('Donación externa')
            ->assertDontSee('Sitio institucional')
            ->assertDontSee('Personas')
            ->set('busqueda', 'sin resultados de prueba')
            ->assertSee('Ninguna entrada ni enlace coincide con la búsqueda.')
            ->set('busqueda', '')
            ->assertSee('Personas')
            ->assertSee('Sitio institucional');
    }

    public function test_reordena_entradas_principales_junto_con_enlaces_y_conserva_sus_ajustes(): void
    {
        $rol = $this->rol('Super Administrador', [MenuPrincipal::PERMISO]);
        $usuario = $this->usuarioConRol($rol);
        $enlace = EnlaceMenu::factory()->create([
            'nombre' => 'Donaciones',
            'orden' => 75,
            'visibilidad' => EnlaceMenu::ROLES,
        ]);
        $enlace->roles()->attach($rol);
        PersonalizacionMenu::factory()->create([
            'clave' => 'notificaciones',
            'nombre' => 'Avisos',
            'icono' => 'ti-bell',
            'orden' => null,
        ]);

        $claveEnlace = 'enlace-'.$enlace->id;
        Livewire::actingAs($usuario)->test(GestionarMenuPrincipal::class)
            ->assertSeeInOrder(['Avisos', 'Donaciones'])
            ->call('moverEntrada', $claveEnlace, 'inicio', false)
            ->assertSee('Orden guardado.')
            ->assertSeeInOrder(['Donaciones', 'Inicio', 'Avisos'])
            ->call('moverEntrada', 'notificaciones', $claveEnlace, true)
            ->assertSeeInOrder(['Donaciones', 'Avisos', 'Inicio']);

        $this->assertSame(['Donaciones', 'Avisos', 'Inicio', 'Cerrar sesión'], $this->menu($usuario)->pluck('nombre')->all());
        $this->assertDatabaseHas('personalizaciones_menu', ['clave' => 'notificaciones', 'nombre' => 'Avisos', 'icono' => 'ti-bell', 'orden' => 5]);
        $this->assertSame([$rol->id], $enlace->roles->modelKeys());
    }

    public function test_reordena_submenus_con_ordenes_repetidos_y_rechaza_moverlos_a_otro_grupo(): void
    {
        $usuario = $this->usuarioConRol($this->rol('Super Administrador', [
            MenuPrincipal::PERMISO,
            'grupos.subitem_lista_grupos',
            'grupos.subitem_nuevo_grupo',
            'reportes_grupos.subitem_lista_reportes_grupo',
        ]));
        foreach (['grupos.listado', 'grupos.nuevo', 'grupos.reportes'] as $clave) {
            PersonalizacionMenu::factory()->create(['clave' => $clave, 'orden' => 10, 'nombre' => null, 'icono' => null]);
        }

        $editor = Livewire::actingAs($usuario)->test(GestionarMenuPrincipal::class)
            ->call('moverEntrada', 'grupos.reportes', 'grupos.nuevo', false)
            ->assertHasNoErrors()
            ->assertSee('Orden guardado.');

        $hijos = $this->menu($usuario)['grupos']['hijos'];
        $this->assertSame(['grupos.listado', 'grupos.reportes', 'grupos.nuevo'], array_column($hijos, 'clave'));
        $this->assertSame([10, 20, 30], array_column($hijos, 'orden'));

        $editor->call('moverEntrada', 'grupos.reportes', 'personas.listado', true)->assertHasErrors(['ordenMenu']);
        $this->assertSame($hijos, $this->menu($usuario)['grupos']['hijos']);
    }

    public function test_edita_nombre_icono_y_orden_y_restaura_los_valores_del_catalogo(): void
    {
        $rol = $this->rol('Administrador iglesia', [MenuPrincipal::PERMISO, 'personas.subitem_lista_asistentes']);
        $usuario = $this->usuarioConRol($rol);

        Livewire::actingAs($usuario)->test(GestionarMenuPrincipal::class)
            ->assertSee('Orden del menú')
            ->assertSeeHtml("editarSistema('personas')")
            ->call('editarSistema', 'personas')
            ->assertSet('nombre', 'Personas')
            ->set('nombre', 'Miembros')
            ->set('icono', 'ti-users-group')
            ->set('orden', '5')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertRedirect(route('configuracion.menu-principal'));

        $this->assertDatabaseHas('personalizaciones_menu', ['clave' => 'personas', 'nombre' => 'Miembros', 'icono' => 'ti-users-group', 'orden' => 5, 'activo' => null]);
        $this->assertSame('Miembros', $this->menu($usuario)->first()['nombre']);

        Livewire::actingAs($usuario)->test(GestionarMenuPrincipal::class)
            ->call('restaurarSistema', 'personas')
            ->assertRedirect(route('configuracion.menu-principal'));

        $this->assertDatabaseCount('personalizaciones_menu', 0);
        $this->assertSame('Personas', $this->menu($usuario)['personas']['nombre']);
    }

    public function test_oculta_el_grupo_completo_y_protege_la_entrada_de_configuracion(): void
    {
        $rol = $this->rol('Administrador iglesia', [MenuPrincipal::PERMISO, 'personas.subitem_lista_asistentes', 'configuraciones.item_configuraciones']);
        $usuario = $this->usuarioConRol($rol);
        PersonalizacionMenu::factory()->create(['clave' => 'personas', 'activo' => false]);
        PersonalizacionMenu::factory()->create(['clave' => 'personas.listado', 'nombre' => 'Directorio']);

        $this->assertFalse($this->menu($usuario)->has('personas'));

        Livewire::actingAs($usuario)->test(GestionarMenuPrincipal::class)
            ->call('editarSistema', 'configuracion')
            ->set('activo', false)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertTrue($this->menu($usuario)->has('configuracion'));
        $this->assertDatabaseMissing('personalizaciones_menu', ['clave' => 'configuracion']);
        $rutaEditor = (new Route(['GET'], '/configuracion/menu-principal', []))->name('configuracion.menu-principal');
        request()->setRouteResolver(fn (): Route => $rutaEditor);
        $this->assertTrue($this->menu($usuario)['configuracion']['resaltado']);

        Livewire::actingAs($usuario)->test(GestionarMenuPrincipal::class)
            ->call('editarSistema', 'personas')
            ->set('activo', true)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('Directorio', $this->menu($usuario)['personas']['hijos'][0]['nombre']);
    }

    public function test_crea_y_edita_un_enlace_filtrado_por_el_rol_activo(): void
    {
        $admin = $this->rol('Administrador iglesia', [MenuPrincipal::PERMISO, 'personas.subitem_lista_asistentes']);
        $otroRol = $this->rol('Líder');
        $usuario = $this->usuarioConRol($admin);
        $usuario->roles()->attach($otroRol, ['activo' => false]);

        Livewire::actingAs($usuario)->test(GestionarMenuPrincipal::class)
            ->call('editarEnlace')
            ->set('nombre', 'Donaciones')
            ->set('url', 'https://example.com/donaciones')
            ->set('icono', 'ti-coin')
            ->set('orden', '15')
            ->set('visibilidad', EnlaceMenu::ROLES)
            ->set('rolesSeleccionados', [(string) $admin->id])
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertRedirect(route('configuracion.menu-principal'));

        $enlace = EnlaceMenu::query()->sole();
        $this->assertSame([$admin->id], $enlace->roles->modelKeys());
        $this->assertSame(['Inicio', 'Donaciones', 'Personas', 'Notificaciones', 'Cerrar sesión'], $this->menu($usuario)->pluck('nombre')->all());
        $this->assertSame($enlace->url, $this->menu($usuario)['enlace-'.$enlace->id]['url']);

        $usuario->switchActiveRole($otroRol);
        $this->assertFalse($this->menu($usuario)->has('enlace-'.$enlace->id));

        $usuario->switchActiveRole($admin);
        Livewire::actingAs($usuario)->test(GestionarMenuPrincipal::class)
            ->call('editarEnlace', $enlace->id)
            ->assertSet('rolesSeleccionados', [(string) $admin->id])
            ->set('visibilidad', EnlaceMenu::TODOS)
            ->call('guardar')
            ->assertHasNoErrors();

        $usuario->switchActiveRole($otroRol);
        $this->assertTrue($this->menu($usuario)->has('enlace-'.$enlace->id));
        $this->assertDatabaseCount('enlace_menu_rol', 0);
    }

    public function test_un_enlace_inactivo_o_sin_roles_vigentes_se_oculta(): void
    {
        $rol = $this->rol('Líder');
        $usuario = $this->usuarioConRol($rol);
        $restringido = EnlaceMenu::factory()->create(['visibilidad' => EnlaceMenu::ROLES]);
        $inactivo = EnlaceMenu::factory()->create(['activo' => false]);
        $restringido->roles()->attach($rol);

        $this->assertTrue($this->menu($usuario)->has('enlace-'.$restringido->id));
        $this->assertFalse($this->menu($usuario)->has('enlace-'.$inactivo->id));

        $rol->delete();
        $this->assertFalse($this->menu($usuario)->has('enlace-'.$restringido->id));
        $this->assertDatabaseCount('enlace_menu_rol', 0);
    }

    public function test_valida_https_icono_y_roles_del_tenant(): void
    {
        $usuario = $this->usuarioConRol($this->rol('Administrador iglesia', [MenuPrincipal::PERMISO]));

        Livewire::actingAs($usuario)->test(GestionarMenuPrincipal::class)
            ->call('editarEnlace')
            ->set('nombre', 'Donaciones')
            ->set('icono', 'inexistente')
            ->set('url', 'http://example.com')
            ->set('visibilidad', EnlaceMenu::ROLES)
            ->call('guardar')
            ->assertHasErrors(['url' => 'url', 'icono' => 'in', 'rolesSeleccionados' => 'required'])
            ->set('url', 'https://example.com')
            ->set('icono', 'ti-coin')
            ->set('rolesSeleccionados', [12345])
            ->call('guardar')
            ->assertHasErrors(['rolesSeleccionados.0' => 'exists']);

        $this->assertDatabaseCount('enlaces_menu', 0);
    }

    public function test_la_ruta_y_las_acciones_exigen_el_permiso_en_el_rol_activo(): void
    {
        $admin = $this->rol('Administrador iglesia', [MenuPrincipal::PERMISO]);
        $otroRol = $this->rol('Líder');
        $usuario = $this->usuarioConRol($otroRol);
        $usuario->roles()->attach($admin, ['activo' => false]);

        $this->actingAs($usuario)->get(route('configuracion.menu-principal'))->assertForbidden();

        $usuario->switchActiveRole($admin);
        $editor = Livewire::actingAs($usuario)->test(GestionarMenuPrincipal::class)->call('editarEnlace');
        $usuario->switchActiveRole($otroRol);

        $editor->call('guardar')->assertForbidden();
        $this->assertDatabaseCount('enlaces_menu', 0);
    }

    public function test_seeder_agrega_el_permiso_sin_reemplazar_asignaciones(): void
    {
        $admin = $this->rol('Super Administrador', ['personas.subitem_lista_asistentes']);
        $otroRol = $this->rol('Líder', ['personas.subitem_lista_asistentes']);
        $previas = DB::table('role_has_permissions')->get()->map(fn (object $fila): array => (array) $fila)->all();

        $this->seed(AgregarPermisoGestionMenuPrincipalSeeder::class);
        Permission::findByName(MenuPrincipal::PERMISO, 'web')->update(['titulo' => 'Título existente']);
        $this->seed(AgregarPermisoGestionMenuPrincipalSeeder::class);

        $this->assertTrue($admin->refresh()->hasPermissionTo(MenuPrincipal::PERMISO));
        $this->assertFalse($otroRol->refresh()->hasPermissionTo(MenuPrincipal::PERMISO));
        $this->assertSame('Título existente', Permission::findByName(MenuPrincipal::PERMISO, 'web')->titulo);
        $this->assertDatabaseCount('permissions', 2);
        $this->assertDatabaseCount('role_has_permissions', count($previas) + 1);
        foreach ($previas as $asignacion) {
            $this->assertDatabaseHas('role_has_permissions', $asignacion);
        }
    }

    public function test_la_tarjeta_del_menu_sigue_el_permiso_del_rol_activo_con_cache_anterior(): void
    {
        $admin = $this->rol('Super Administrador', ['configuraciones.item_configuraciones']);
        $otroRol = $this->rol('Líder');
        $usuario = $this->usuarioConRol($admin);
        $usuario->roles()->attach($otroRol, ['activo' => false]);
        $this->actingAs($usuario);

        app(PermissionRegistrar::class)->getPermissions();
        $permisoId = DB::table('permissions')->insertGetId(['name' => MenuPrincipal::PERMISO, 'guard_name' => 'web']);
        DB::table('role_has_permissions')->insert(['role_id' => $admin->id, 'permission_id' => $permisoId]);

        $controlador = app(ConfiguracionController::class);
        $prestaciones = app(BrandingEntitlementService::class);
        $tarjeta = fn () => collect($controlador->index($prestaciones)->getData()['items'])
            ->firstWhere('route', 'configuracion.menu-principal');

        $this->assertSame('Personalización del menú', $tarjeta()['title'] ?? null);
        $this->assertSame('contenido.paginas.configuracion.menu-principal', $controlador->menuPrincipal()->getName());

        $usuario->switchActiveRole($otroRol);
        $this->assertNull($tarjeta());
    }

    public function test_el_editor_de_roles_muestra_y_asigna_el_permiso_nuevo_con_la_cache_anterior(): void
    {
        $admin = $this->rol('Super Administrador', ['configuraciones.subitem_roles']);
        $rolEditado = $this->rol('Líder');
        $this->actingAs($this->usuarioConRol($admin));

        app(PermissionRegistrar::class)->getPermissions();
        $permisoId = DB::table('permissions')->insertGetId([
            'name' => MenuPrincipal::PERMISO,
            'guard_name' => 'web',
            'titulo' => 'Personalización del menú',
        ]);
        DB::table('role_has_permissions')->insert(['role_id' => $admin->id, 'permission_id' => $permisoId]);

        $this->assertThrows(fn () => Permission::findByName(MenuPrincipal::PERMISO, 'web'), PermissionDoesNotExist::class);

        $editor = new EditarPermisos;
        $editor->boot();
        $editor->mount($rolEditado);
        $this->view('livewire.roles-privilegios.editar-permisos', [
            'bloquesPermisos' => [(object) [
                'bloque' => (object) ['nombre' => 'Otros Permisos'],
                'permisos' => collect([Permission::query()->findOrFail($permisoId)]),
            ]],
            'rolePermissionIds' => [],
            'rolActivoPermissionIds' => $editor->rolActivo->permissions->pluck('id')->flip()->toArray(),
            'rolActivo' => $editor->rolActivo,
        ])->assertSee('Personalización del menú')->assertSee('Tu rol activo ya tiene este permiso');

        $editor->togglePermiso(MenuPrincipal::PERMISO, true);

        $this->assertDatabaseHas('role_has_permissions', ['role_id' => $rolEditado->id, 'permission_id' => $permisoId]);
    }

    private function rol(string $nombre, array $permisos = []): Role
    {
        $rol = Role::create(['name' => $nombre, 'guard_name' => 'web']);
        foreach ($permisos as $permiso) {
            $rol->givePermissionTo(Permission::findOrCreate($permiso, 'web'));
        }

        return $rol;
    }

    private function usuarioConRol(Role $rol): User
    {
        $usuario = User::factory()->make(['id' => 100]);
        $usuario->roles()->attach($rol, ['activo' => true]);

        return $usuario;
    }

    private function menu(User $usuario): Collection
    {
        return collect(app(MenuPrincipal::class)->paraUsuario($usuario))->keyBy('clave');
    }
}
