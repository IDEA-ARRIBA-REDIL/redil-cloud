<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TipoNotificacion;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Bootstrappers\DatabaseTenancyBootstrapper;
use Stancl\Tenancy\Bootstrappers\QueueTenancyBootstrapper;
use Stancl\Tenancy\TenantDatabaseManagers\SQLiteDatabaseManager;
use Tests\TestCase;

class ProgramacionNotificacionesCumpleanosTest extends TestCase
{
    private string $directorioSqlite = '';

    private string $archivoIglesiaA = '';

    private string $archivoIglesiaB = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-07 08:05:00', 'America/Bogota'));

        $this->directorioSqlite = sys_get_temp_dir().'/redil_cron_'.uniqid();
        mkdir($this->directorioSqlite, 0777, true);
        $this->archivoIglesiaA = $this->directorioSqlite.'/tenantiglesia_a';
        $this->archivoIglesiaB = $this->directorioSqlite.'/tenantiglesia_b';
        touch($this->archivoIglesiaA);
        touch($this->archivoIglesiaB);

        config([
            'database.default' => 'central',
            'database.connections.central' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
            'database.connections.sqlite_tenant_base' => [
                'driver' => 'sqlite',
                'database' => $this->archivoIglesiaA,
                'prefix' => '',
            ],
            'tenancy.database.central_connection' => 'central',
            'tenancy.database.template_tenant_connection' => 'sqlite_tenant_base',
            'tenancy.database.prefix' => $this->directorioSqlite.'/tenant',
            'tenancy.database.suffix' => '',
            'tenancy.database.managers.sqlite' => SqliteProgramacionTenantManager::class,
            'tenancy.bootstrappers' => [
                DatabaseTenancyBootstrapper::class,
                QueueTenancyBootstrapper::class,
            ],
            'queue.default' => 'database',
            'queue.connections.database.connection' => 'central',
            'cache.default' => 'array',
            'logging.default' => 'null',
        ]);

        app('db')->purge('central');
        app('db')->setDefaultConnection('central');

        Schema::connection('central')->create('tenants', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('status')->default('active');
            $table->json('data')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2025_09_09_104724_create_jobs_table.php'))->up();

        $iglesiaA = Tenant::withoutEvents(fn () => Tenant::query()->create([
            'id' => 'iglesia_a',
            'status' => 'active',
            'tenancy_db_name' => $this->archivoIglesiaA,
        ]));
        $iglesiaB = Tenant::withoutEvents(fn () => Tenant::query()->create([
            'id' => 'iglesia_b',
            'status' => 'active',
            'tenancy_db_name' => $this->archivoIglesiaB,
        ]));

        $iglesiaA->run(fn () => $this->crearEsquemaTenant());
        $iglesiaB->run(fn () => $this->crearEsquemaTenant());
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $this->travelBack();

        foreach ([$this->archivoIglesiaA, $this->archivoIglesiaB] as $archivo) {
            if ($archivo !== '' && is_file($archivo)) {
                @unlink($archivo);
            }
        }
        if ($this->directorioSqlite !== '' && is_dir($this->directorioSqlite)) {
            @rmdir($this->directorioSqlite);
        }

        parent::tearDown();
    }

    public function test_scheduler_registra_cumpleanos_programado_cada_minuto_antes_de_queue_work(): void
    {
        $eventos = collect(app(Schedule::class)->events());

        $indiceCumpleanos = $eventos->search(fn ($e): bool => str_contains((string) $e->command, 'notificaciones:cumpleanos --programado'));
        $indiceWorker = $eventos->search(fn ($e): bool => str_contains((string) $e->command, 'queue:work'));

        $this->assertNotFalse($indiceCumpleanos);
        $this->assertNotFalse($indiceWorker);
        $this->assertLessThan($indiceWorker, $indiceCumpleanos);

        $eventoCumpleanos = $eventos->get($indiceCumpleanos);
        $this->assertSame('* * * * *', $eventoCumpleanos->expression);
        $this->assertSame('America/Bogota', (string) $eventoCumpleanos->timezone);
        $this->assertTrue($eventoCumpleanos->withoutOverlapping);
    }

    public function test_comando_programado_respeta_frecuencia_y_hora_configurada_por_iglesia(): void
    {
        $iglesiaA = Tenant::query()->findOrFail('iglesia_a');
        $iglesiaB = Tenant::query()->findOrFail('iglesia_b');

        $iglesiaA->run(function (): void {
            $this->artisan('db:seed', ['--class' => \Database\Seeders\AgregarNotificacionesCumpleanosSeeder::class]);
            TipoNotificacion::where('slug', TipoNotificacion::CUMPLEANOS_PERSONAL)->update([
                'programacion_tipo' => TipoNotificacion::PROGRAMACION_CADA_MINUTOS,
                'programacion_intervalo' => 5,
            ]);
            DB::table('users')->insert([
                'id' => 10,
                'primer_nombre' => 'Ana',
                'primer_apellido' => 'CincoMin',
                'email' => 'ana@iglesia-a.test',
                'activo' => true,
                'fecha_nacimiento' => '1992-12-07',
            ]);
        });

        $iglesiaB->run(function (): void {
            $this->artisan('db:seed', ['--class' => \Database\Seeders\AgregarNotificacionesCumpleanosSeeder::class]);
            TipoNotificacion::where('slug', TipoNotificacion::CUMPLEANOS_PERSONAL)->update([
                'programacion_tipo' => TipoNotificacion::PROGRAMACION_DIARIO,
                'programacion_hora' => '08:00',
            ]);
            DB::table('users')->insert([
                'id' => 11,
                'primer_nombre' => 'Luis',
                'primer_apellido' => 'OchoAm',
                'email' => 'luis@iglesia-b.test',
                'activo' => true,
                'fecha_nacimiento' => '1990-12-07',
            ]);
        });

        // En setUp() la hora es 08:05 America/Bogota: iglesia_a (cada 5 min) sí ejecuta, iglesia_b (08:00) no.
        $this->artisan('notificaciones:cumpleanos', ['--programado' => true])->assertSuccessful();

        $this->assertSame(1, $iglesiaA->run(fn (): int => DB::table('notifications')->count()));
        $this->assertSame(0, $iglesiaB->run(fn (): int => DB::table('notifications')->count()));
    }

    public function test_modelo_tipo_notificacion_valida_expresion_cron_y_resumen(): void
    {
        $cada5 = new TipoNotificacion([
            'slug' => TipoNotificacion::CUMPLEANOS_PERSONAL,
            'programacion_tipo' => TipoNotificacion::PROGRAMACION_CADA_MINUTOS,
            'programacion_intervalo' => 5,
        ]);
        $this->assertSame('*/5 * * * *', $cada5->expresionCron());
        $this->assertSame('Cada 5 min', $cada5->resumenProgramacion());
        $this->assertTrue($cada5->correspondeEjecutarEn(Carbon::parse('2026-12-07 08:05:00', 'America/Bogota')));
        $this->assertFalse($cada5->correspondeEjecutarEn(Carbon::parse('2026-12-07 08:06:00', 'America/Bogota')));

        $cada2h = new TipoNotificacion([
            'slug' => TipoNotificacion::CUMPLEANOS_PERSONAL,
            'programacion_tipo' => TipoNotificacion::PROGRAMACION_CADA_HORAS,
            'programacion_intervalo' => 2,
        ]);
        $this->assertSame('0 */2 * * *', $cada2h->expresionCron());
        $this->assertTrue($cada2h->correspondeEjecutarEn(Carbon::parse('2026-12-07 08:00:00', 'America/Bogota')));
        $this->assertFalse($cada2h->correspondeEjecutarEn(Carbon::parse('2026-12-07 09:00:00', 'America/Bogota')));
    }

    private function crearEsquemaTenant(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('primer_nombre');
            $table->string('primer_apellido');
            $table->string('email')->nullable();
            $table->boolean('activo')->default(true);
            $table->date('fecha_nacimiento')->nullable();
            $table->unsignedBigInteger('sede_id')->nullable();
            $table->unsignedBigInteger('tipo_usuario_id')->nullable();
            $table->softDeletes();
        });

        Schema::create('tipos_notificaciones', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('modulo');
            $table->string('titulo');
            $table->string('descripcion')->nullable();
            $table->json('alcance');
            $table->integer('dias_vigencia')->nullable();
            $table->json('sedes_ids')->nullable();
            $table->json('tipos_usuario_ids')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('grupos', function (Blueprint $table): void {
            $table->id();
        });

        foreach (['encargados_grupo', 'integrantes_grupo', 'grupos_excluidos'] as $tabla) {
            Schema::create($tabla, function (Blueprint $table): void {
                $table->integer('user_id');
                $table->integer('grupo_id');
            });
        }

        (require database_path('migrations/tenant/2026_04_20_170000_create_notifications_table.php'))->up();
        (require database_path('migrations/tenant/2026_11_26_164444_create_envios_notificaciones_cumpleanos_table.php'))->up();
        (require database_path('migrations/tenant/2026_12_10_173000_add_programacion_to_tipos_notificaciones_table.php'))->up();
    }
}

class SqliteProgramacionTenantManager extends SQLiteDatabaseManager
{
    public function databaseExists(string $name): bool
    {
        return file_exists($name);
    }

    public function makeConnectionConfig(array $baseConfig, string $databaseName): array
    {
        $baseConfig['database'] = $databaseName;

        return $baseConfig;
    }
}
