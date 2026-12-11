<?php

namespace Tests\Feature;

use App\Livewire\ReporteReuniones\GestionarServidores;
use App\Mail\AsignacionServidorReunionMail;
use App\Models\Configuracion;
use App\Models\ReporteReunion;
use App\Models\ReporteReunionBloque;
use App\Models\ReporteReunionOficio;
use App\Models\ReporteReunionServidor;
use App\Models\Reunion;
use App\Models\TipoNotificacion;
use App\Models\User;
use App\Notifications\NotificacionGeneral;
use Database\Seeders\AgregarNotificacionesServidoresReunionSeeder;
use Database\Seeders\TipoNotificacionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use NotificationChannels\WebPush\WebPushChannel;
use Tests\TestCase;

class NotificacionServidoresReunionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite_servidores_test',
            'database.connections.sqlite_servidores_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
            'cache.default' => 'array',
            'logging.default' => 'null',
        ]);

        app('db')->purge('sqlite_servidores_test');
        app('db')->setDefaultConnection('sqlite_servidores_test');

        $this->crearEsquemaAislado();
    }

    public function test_seeder_aditivo_e_inicial_crean_tipo_notificacion_servicio_reunion_sin_duplicar(): void
    {
        $this->artisan('db:seed', ['--class' => AgregarNotificacionesServidoresReunionSeeder::class])->assertSuccessful();
        $this->artisan('db:seed', ['--class' => TipoNotificacionSeeder::class])->assertSuccessful();

        $tipos = TipoNotificacion::where('slug', TipoNotificacion::SERVICIO_REUNION_ASIGNADO)->get();

        $this->assertCount(1, $tipos);
        $tipo = $tipos->first();
        $this->assertSame('Reuniones', $tipo->modulo);
        $this->assertSame('Nuevo servicio asignado', $tipo->titulo);
        $this->assertSame([TipoNotificacion::ALCANCE_INDIVIDUAL], $tipo->alcance);
        $this->assertTrue($tipo->activo);
    }

    public function test_asignar_servicio_y_boton_notificar_nuevos_cambios_despachan_push_al_servidor(): void
    {
        Notification::fake();
        Mail::fake();

        $this->artisan('db:seed', ['--class' => AgregarNotificacionesServidoresReunionSeeder::class])->assertSuccessful();

        Configuracion::create([
            'id' => 1,
            'permitir_confirmacion_servidores_reunion' => true,
        ]);

        $coordinador = User::withoutEvents(fn () => User::create([
            'primer_nombre' => 'Carlos',
            'primer_apellido' => 'Coordinador',
            'email' => 'coordinador@redil.test',
            'activo' => true,
        ]));

        $servidor = User::withoutEvents(fn () => User::create([
            'primer_nombre' => 'Juan',
            'primer_apellido' => 'Velasquez',
            'email' => 'juan@redil.test',
            'activo' => true,
        ]));

        $reunion = Reunion::create([
            'nombre' => 'TRIMESTRE III',
            'hora' => '15:00:00',
        ]);

        $reporte = ReporteReunion::create([
            'reunion_id' => $reunion->id,
            'fecha' => '2026-12-13',
            'hora' => '15:00:00',
            'estructura_servidores_confirmada' => false,
        ]);

        $bloque = ReporteReunionBloque::create([
            'reporte_reunion_id' => $reporte->id,
            'nombre' => 'Antes de la reunión',
            'orden' => 1,
        ]);

        $oficio = ReporteReunionOficio::create([
            'reporte_reunion_bloque_id' => $bloque->id,
            'nombre' => 'Aseo',
            'cantidad_sugerida' => 2,
            'orden' => 1,
        ]);

        $this->actingAs($coordinador);

        // 1. Al pulsar "+ Asignar", se envía de inmediato la notificación Push y queda pendiente notificado_at
        $componente = Livewire::test(GestionarServidores::class, ['reporteReunion' => $reporte])
            ->call('asignarUsuarioAOficio', $oficio->id, $servidor->id);

        $asignacion = ReporteReunionServidor::firstOrFail();
        $this->assertNull($asignacion->notificado_at);

        Notification::assertSentToTimes($servidor, NotificacionGeneral::class, 1);
        Notification::assertSentTo($servidor, NotificacionGeneral::class, function (NotificacionGeneral $notificacion, array $canales): bool {
            return in_array('database', $canales, true)
                && in_array(WebPushChannel::class, $canales, true)
                && ($notificacion->datos['titulo'] ?? null) === 'Nuevo servicio asignado'
                && ($notificacion->datos['url'] ?? null) === '/mis-servicios-reuniones'
                && str_contains((string) ($notificacion->datos['mensaje'] ?? ''), '"Aseo"');
        });
        Mail::assertNothingQueued();

        // 2. Al pulsar "Notificar nuevos cambios" / "Confirmar y notificar", vuelve a despachar Push + correo y marca notificado_at
        $componente->call('confirmarYNotificar');

        $asignacion->refresh();
        $this->assertNotNull($asignacion->notificado_at);
        $this->assertTrue((bool) $reporte->fresh()->estructura_servidores_confirmada);

        Notification::assertSentToTimes($servidor, NotificacionGeneral::class, 2);
        Mail::assertQueued(AsignacionServidorReunionMail::class, 1);

        // 3. Si se vuelve a pulsar "Notificar nuevos cambios" sin nuevas asignaciones, no reenvía duplicados
        $componente->call('confirmarYNotificar');
        Notification::assertSentToTimes($servidor, NotificacionGeneral::class, 2);
    }

    public function test_desactivar_tipo_notificacion_omite_push_sin_romper_asignacion(): void
    {
        Notification::fake();
        Mail::fake();

        $this->artisan('db:seed', ['--class' => AgregarNotificacionesServidoresReunionSeeder::class])->assertSuccessful();
        TipoNotificacion::where('slug', TipoNotificacion::SERVICIO_REUNION_ASIGNADO)->update(['activo' => false]);

        $coordinador = User::withoutEvents(fn () => User::create([
            'primer_nombre' => 'Lider',
            'primer_apellido' => 'Reunion',
            'email' => 'lider@redil.test',
            'activo' => true,
        ]));

        $servidor = User::withoutEvents(fn () => User::create([
            'primer_nombre' => 'Maria',
            'primer_apellido' => 'Servidora',
            'email' => 'maria@redil.test',
            'activo' => true,
        ]));

        $reunion = Reunion::create(['nombre' => 'Culto Dominical', 'hora' => '09:00:00']);
        $reporte = ReporteReunion::create(['reunion_id' => $reunion->id, 'fecha' => '2026-12-14', 'hora' => '09:00:00']);
        $bloque = ReporteReunionBloque::create(['reporte_reunion_id' => $reporte->id, 'nombre' => 'Alabanza', 'orden' => 1]);
        $oficio = ReporteReunionOficio::create(['reporte_reunion_bloque_id' => $bloque->id, 'nombre' => 'Voz', 'cantidad_sugerida' => 1, 'orden' => 1]);

        $this->actingAs($coordinador);

        Livewire::test(GestionarServidores::class, ['reporteReunion' => $reporte])
            ->call('asignarUsuarioAOficio', $oficio->id, $servidor->id)
            ->call('confirmarYNotificar');

        Notification::assertNothingSent();
        $this->assertNotNull(ReporteReunionServidor::firstOrFail()->notificado_at);
    }

    private function crearEsquemaAislado(): void
    {
        Schema::create('iglesias', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre')->nullable();
            $table->timestamps();
        });

        Schema::create('configuraciones', function (Blueprint $table): void {
            $table->id();
            $table->boolean('permitir_confirmacion_servidores_reunion')->default(false);
            $table->timestamps();
        });

        Schema::create('tipo_usuarios', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('primer_nombre');
            $table->string('segundo_nombre')->nullable();
            $table->string('primer_apellido');
            $table->string('segundo_apellido')->nullable();
            $table->string('identificacion')->nullable();
            $table->string('email')->nullable();
            $table->boolean('activo')->default(true);
            $table->unsignedBigInteger('sede_id')->nullable();
            $table->unsignedBigInteger('tipo_usuario_id')->nullable();
            $table->softDeletes();
            $table->timestamps();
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
            $table->string('programacion_tipo', 30)->nullable();
            $table->string('programacion_hora', 5)->nullable();
            $table->unsignedSmallInteger('programacion_intervalo')->nullable();
            $table->timestamps();
        });

        Schema::create('reuniones', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->time('hora')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('reporte_reuniones', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reunion_id');
            $table->date('fecha')->nullable();
            $table->time('hora')->nullable();
            $table->boolean('estructura_servidores_confirmada')->default(false);
            $table->timestamp('estructura_confirmada_at')->nullable();
            $table->timestamps();
        });

        Schema::create('plantillas_estructura_reunion', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->boolean('activa')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('plantilla_bloques_reunion', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('plantilla_estructura_reunion_id');
            $table->string('nombre');
            $table->integer('orden')->default(1);
            $table->timestamps();
        });

        Schema::create('plantilla_oficios_reunion', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('plantilla_bloque_reunion_id');
            $table->string('nombre');
            $table->integer('cantidad_sugerida')->default(1);
            $table->integer('orden')->default(1);
            $table->timestamps();
        });

        Schema::create('reporte_reunion_bloques', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reporte_reunion_id');
            $table->string('nombre');
            $table->integer('orden')->default(1);
            $table->unsignedBigInteger('plantilla_bloque_origen_id')->nullable();
            $table->timestamps();
        });

        Schema::create('reporte_reunion_oficios', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reporte_reunion_bloque_id');
            $table->string('nombre');
            $table->integer('cantidad_sugerida')->default(1);
            $table->integer('orden')->default(1);
            $table->timestamps();
        });

        Schema::create('reporte_reunion_servidores', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reporte_reunion_id');
            $table->unsignedBigInteger('reporte_reunion_oficio_id');
            $table->unsignedBigInteger('user_id');
            $table->string('estado')->default('confirmado');
            $table->text('motivo_rechazo')->nullable();
            $table->unsignedBigInteger('asignado_por')->nullable();
            $table->timestamp('notificado_at')->nullable();
            $table->timestamp('respondido_at')->nullable();
            $table->string('token_respuesta', 80)->nullable();
            $table->timestamps();
        });

        (require database_path('migrations/tenant/2026_12_09_180000_add_tiempos_e_indicaciones_to_reunion_estructura_tables.php'))->up();
    }
}
