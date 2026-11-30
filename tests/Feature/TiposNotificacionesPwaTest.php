<?php

namespace Tests\Feature;

use App\Models\Grupo;
use App\Models\TipoNotificacion;
use App\Models\User;
use App\Notifications\NotificacionGeneral;
use App\Services\NotificacionService;
use Database\Seeders\AgregarTiposNotificacionesPwaSeeder;
use Database\Seeders\Tenant\TipoNotificacionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TiposNotificacionesPwaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'tipos_notificacion_pruebas', 'database.connections.tipos_notificacion_pruebas' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);

        Schema::create('tipos_notificaciones', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('modulo');
            $table->string('titulo');
            $table->string('descripcion');
            $table->json('alcance');
            $table->unsignedSmallInteger('dias_vigencia')->nullable();
            $table->json('sedes_ids')->nullable();
            $table->json('tipos_usuario_ids')->nullable();
            $table->boolean('activo');
            $table->timestamps();
        });
    }

    public function test_el_catalogo_tenant_provisiona_los_tipos_de_eventos_pwa(): void
    {
        $this->seed(TipoNotificacionSeeder::class);
        $this->seed(AgregarTiposNotificacionesPwaSeeder::class);

        $this->assertSame(3, TipoNotificacion::whereIn('slug', [
            'grupo_creado', 'grupo_reporte_finalizado', TipoNotificacion::CREAR_PERSONA,
        ])->where('activo', true)->count());
        $this->assertDatabaseMissing('tipos_notificaciones', ['slug' => TipoNotificacion::CREAR_PERSONA_LEGADO]);
        $this->assertSame(
            [TipoNotificacion::ALCANCE_MINISTERIO_DIRECTO],
            TipoNotificacion::where('slug', 'grupo_reporte_finalizado')->firstOrFail()->alcance
        );
        $this->assertDatabaseHas('tipos_notificaciones', ['slug' => TipoNotificacion::CUMPLEANOS_PERSONAL]);
    }

    public function test_conserva_y_utiliza_el_tipo_de_persona_legado(): void
    {
        $legado = TipoNotificacion::create([
            'slug' => TipoNotificacion::CREAR_PERSONA_LEGADO,
            'modulo' => 'Grupos',
            'titulo' => 'Título propio',
            'descripcion' => 'Definición propia',
            'alcance' => [TipoNotificacion::ALCANCE_INDIVIDUAL],
            'dias_vigencia' => 3,
            'sedes_ids' => [1],
            'activo' => true,
        ]);
        $anterior = $legado->refresh()->getAttributes();
        $this->seed(AgregarTiposNotificacionesPwaSeeder::class);
        $this->seed(AgregarTiposNotificacionesPwaSeeder::class);

        $this->assertSame($anterior, $legado->fresh()->getAttributes());
        $this->assertDatabaseMissing('tipos_notificaciones', ['slug' => TipoNotificacion::CREAR_PERSONA]);

        Notification::fake();
        $usuario = (new User)->forceFill(['id' => 100, 'sede_id' => 1]);

        $this->assertTrue(NotificacionService::dispatch(TipoNotificacion::CREAR_PERSONA, ['mensaje' => 'Persona de prueba'], $usuario));
        Notification::assertSentTo($usuario, NotificacionGeneral::class,
            fn (NotificacionGeneral $notificacion): bool => $notificacion->datos['titulo'] === 'Título propio');
    }

    public function test_un_tipo_canonico_desactivado_no_se_reactiva_ni_cede_al_legado(): void
    {
        foreach ([TipoNotificacion::CREAR_PERSONA => false, TipoNotificacion::CREAR_PERSONA_LEGADO => true] as $slug => $activo) {
            TipoNotificacion::create([
                'slug' => $slug,
                'modulo' => 'Personas',
                'titulo' => 'Título propio',
                'descripcion' => 'Definición propia',
                'alcance' => [TipoNotificacion::ALCANCE_INDIVIDUAL],
                'activo' => $activo,
            ]);
        }

        Notification::fake();
        $this->seed(AgregarTiposNotificacionesPwaSeeder::class);

        $usuario = (new User)->forceFill(['id' => 100]);
        $this->assertFalse(NotificacionService::dispatch(TipoNotificacion::CREAR_PERSONA, ['mensaje' => 'Persona de prueba'], $usuario));
        Notification::assertNothingSent();
    }

    public function test_la_ruta_del_aviso_de_grupo_apunta_al_perfil(): void
    {
        $grupo = (new Grupo)->forceFill(['id' => 100]);

        $this->assertSame('/grupo/100/perfil/informacion', route('grupo.perfil', ['grupo' => $grupo], false));
    }
}
