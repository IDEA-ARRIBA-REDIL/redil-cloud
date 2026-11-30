<?php

namespace Tests\Feature;

use App\Models\TipoNotificacion;
use App\Models\User;
use App\Notifications\NotificacionGeneral;
use App\Services\NotificarCumpleanos;
use Database\Seeders\AgregarNotificacionesCumpleanosSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use NotificationChannels\WebPush\WebPushChannel;
use Tests\TestCase;

class NotificacionesCumpleanosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'cumpleanos_pruebas', 'database.connections.cumpleanos_pruebas' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('primer_nombre');
            $table->string('primer_apellido');
            $table->boolean('activo')->default(true);
            $table->date('fecha_nacimiento')->nullable();
            $table->softDeletes();
        });
        Schema::create('tipos_notificaciones', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('modulo');
            $table->string('titulo');
            $table->string('descripcion');
            $table->json('alcance');
            $table->integer('dias_vigencia')->nullable();
            $table->json('sedes_ids')->nullable();
            $table->json('tipos_usuario_ids')->nullable();
            $table->boolean('activo');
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
        $this->seed(AgregarNotificacionesCumpleanosSeeder::class);
        Notification::fake();
    }

    public function test_envia_a_toda_la_cadena_solo_bandeja_y_al_cumpleanero_push_sin_duplicar(): void
    {
        foreach ([
            [1, 'Ana', '1992-11-26', true],
            [2, 'Líder directo', null, true],
            [3, 'Líder superior', null, true],
            [4, 'Sin grupo', '2000-11-26', true],
            [5, 'Otro día', '2000-11-27', true],
            [6, 'Inactiva', '1995-11-26', false],
        ] as [$id, $nombre, $fecha, $activo]) {
            DB::table('users')->insert(['id' => $id, 'primer_nombre' => $nombre, 'primer_apellido' => 'Prueba', 'fecha_nacimiento' => $fecha, 'activo' => $activo]);
        }
        DB::table('grupos')->insert([['id' => 10], ['id' => 20]]);
        DB::table('integrantes_grupo')->insert([['user_id' => 1, 'grupo_id' => 10], ['user_id' => 2, 'grupo_id' => 20]]);
        DB::table('encargados_grupo')->insert([['user_id' => 2, 'grupo_id' => 10], ['user_id' => 3, 'grupo_id' => 20]]);

        $fecha = Carbon::parse('2026-11-26 08:00', 'America/Bogota');
        $avisos = app(NotificarCumpleanos::class);
        $avisos->ejecutar($fecha);
        $avisos->ejecutar($fecha);

        $this->assertEqualsCanonicalizing([1, 2, 3, 4], DB::table('notifications')->pluck('notifiable_id')->all());
        $aviso = json_decode(DB::table('notifications')->where('notifiable_id', 3)->value('data'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertStringContainsString('Hoy cumple años Ana Prueba', $aviso['mensaje']);
        foreach ([1, 4] as $id) {
            $usuario = User::findOrFail($id);
            Notification::assertSentTo($usuario, NotificacionGeneral::class,
                fn (NotificacionGeneral $n, array $canales): bool => $canales === [WebPushChannel::class]);
            Notification::assertSentToTimes($usuario, NotificacionGeneral::class, 1);
        }
        Notification::assertNotSentTo(User::query()->whereKey([2, 3])->get(), NotificacionGeneral::class);
        Notification::assertCount(2);

        DB::table('notifications')->where('notifiable_id', 1)->delete();
        $avisos->ejecutar($fecha);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => 1]);
        Notification::assertCount(2);
    }

    public function test_el_seeder_preserva_configuracion_y_un_aviso_desactivado_no_se_genera(): void
    {
        TipoNotificacion::where('slug', TipoNotificacion::CUMPLEANOS_PERSONAL)->update(['activo' => false, 'titulo' => 'Título propio']);
        $this->seed(AgregarNotificacionesCumpleanosSeeder::class);
        $this->assertDatabaseCount('tipos_notificaciones', 2);
        $this->assertDatabaseHas('tipos_notificaciones', ['slug' => TipoNotificacion::CUMPLEANOS_PERSONAL, 'activo' => false, 'titulo' => 'Título propio']);

        DB::table('users')->insert(['id' => 1, 'primer_nombre' => 'Sin grupo', 'primer_apellido' => 'Prueba', 'fecha_nacimiento' => '1999-11-26']);
        Schema::drop('encargados_grupo');
        app(NotificarCumpleanos::class)->ejecutar(Carbon::parse('2026-11-26'));
        $this->assertDatabaseCount('notifications', 0);
        Notification::assertNothingSent();
    }
}
