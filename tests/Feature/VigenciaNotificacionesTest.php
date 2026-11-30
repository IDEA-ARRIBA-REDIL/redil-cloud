<?php

namespace Tests\Feature;

use App\Livewire\Notificaciones\CampanaNotificaciones;
use App\Livewire\Notificaciones\ListaNotificaciones;
use App\Models\User;
use App\Notifications\NotificacionGeneral;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class VigenciaNotificacionesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'notificaciones_pruebas', 'database.connections.notificaciones_pruebas' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);

        (require database_path('migrations/tenant/2026_04_20_170000_create_notifications_table.php'))->up();
        $this->travelTo(Carbon::parse('2026-11-26T14:00:00Z'));
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        parent::tearDown();
    }

    public function test_el_canal_database_persiste_la_fecha_de_vigencia(): void
    {
        $usuario = User::factory()->make(['id' => 1]);
        $expiraEn = now()->addDays(3)->toISOString();

        Notification::sendNow($usuario, new NotificacionGeneral([
            'titulo' => 'Reporte disponible',
            'mensaje' => 'Ya puedes consultar el reporte.',
            'icono' => 'ti-file-description',
            'url' => '/notificaciones',
            'color' => 'primary',
            'expira_en' => $expiraEn,
        ], ['database']));

        $this->assertSame($expiraEn, $usuario->notifications()->sole()->data['expira_en']);
    }

    public function test_la_campana_y_la_bandeja_muestran_solo_avisos_vigentes_del_usuario(): void
    {
        $usuario = User::factory()->make(['id' => 1]);
        $otroUsuario = User::factory()->make(['id' => 2]);
        $this->crearAviso($usuario, 'Aviso nuevo', '2026-11-26T09:01:00-05:00');
        $this->crearAviso($usuario, 'Aviso anterior sin vencimiento');
        $this->crearAviso($usuario, 'Aviso ya leído', now()->addMinute()->toISOString(), leida: true);
        $this->crearAviso($usuario, 'Aviso vencido', now()->subSecond()->toISOString());
        $this->crearAviso($usuario, 'Aviso vence ahora', now()->toISOString());
        $this->crearAviso($otroUsuario, 'Aviso de otro usuario');

        $this->actingAs($usuario);

        Livewire::test(CampanaNotificaciones::class)
            ->assertSet('conteoNoLeidas', 2)
            ->assertSee('Aviso nuevo')
            ->assertSee('Aviso anterior sin vencimiento')
            ->assertSee('Aviso ya leído')
            ->assertDontSee('Aviso vencido')
            ->assertDontSee('Aviso vence ahora')
            ->assertDontSee('Aviso de otro usuario');

        Livewire::test(ListaNotificaciones::class)
            ->assertViewHas('conteoNoLeidas', 2)
            ->assertSee('Aviso ya leído')
            ->assertDontSee('Aviso vencido')
            ->assertDontSee('Aviso vence ahora')
            ->assertDontSee('Aviso de otro usuario')
            ->call('cambiarFiltro', 'no-leidas')
            ->assertSee('Aviso nuevo')
            ->assertSee('Aviso anterior sin vencimiento')
            ->assertDontSee('Aviso ya leído');
    }

    public function test_la_campana_refresca_el_contador_y_la_lista_al_vencer_o_leer_avisos(): void
    {
        $usuario = User::factory()->make(['id' => 1]);
        $porVencer = $this->crearAviso($usuario, 'Aviso temporal', now()->addMinute()->toISOString());
        $vigente = $this->crearAviso($usuario, 'Aviso permanente');

        $this->actingAs($usuario);
        $campana = Livewire::test(CampanaNotificaciones::class)
            ->assertSet('conteoNoLeidas', 2)
            ->assertSee('Aviso temporal');

        $this->travel(2)->minutes();

        $campana->call('actualizarConteo')
            ->assertSet('conteoNoLeidas', 1)
            ->assertDontSee('Aviso temporal')
            ->call('marcarTodasComoLeidas')
            ->assertSet('conteoNoLeidas', 0)
            ->assertDispatched('AppBadgeUpdated', count: 0)
            ->assertDispatchedTo(ListaNotificaciones::class, 'notificaciones-actualizadas');

        $this->assertNotNull($vigente->fresh()->read_at);
        $this->assertNull($porVencer->fresh()->read_at);
    }

    public function test_las_acciones_de_bandeja_solo_afectan_avisos_vigentes_y_refrescan_la_campana(): void
    {
        $usuario = User::factory()->make(['id' => 1]);
        $otroUsuario = User::factory()->make(['id' => 2]);
        $vigente = $this->crearAviso($usuario, 'Aviso para eliminar');
        $vencida = $this->crearAviso($usuario, 'Aviso vencido', now()->subSecond()->toISOString());
        $ajena = $this->crearAviso($otroUsuario, 'Aviso ajeno');

        $this->actingAs($usuario);

        Livewire::test(CampanaNotificaciones::class)
            ->call('marcarComoLeida', 'id-invalido')
            ->assertSet('conteoNoLeidas', 1)
            ->assertNotDispatched('notificaciones-actualizadas');

        Livewire::test(ListaNotificaciones::class)
            ->call('marcarComoLeida', 'id-invalido')
            ->call('eliminar', 'id-invalido')
            ->assertNotDispatched('notificaciones-actualizadas')
            ->call('marcarComoLeida', $ajena->id)
            ->call('eliminar', $ajena->id)
            ->call('marcarComoLeida', $vencida->id)
            ->call('eliminar', $vencida->id)
            ->call('eliminar', $vigente->id)
            ->assertViewHas('conteoNoLeidas', 0)
            ->assertDispatchedTo(CampanaNotificaciones::class, 'notificaciones-actualizadas');

        $this->assertNull($vigente->fresh());
        $this->assertNotNull($vencida->fresh());
        $this->assertNull($vencida->fresh()->read_at);
        $this->assertNotNull($ajena->fresh());
        $this->assertNull($ajena->fresh()->read_at);
    }

    private function crearAviso(User $usuario, string $titulo, ?string $expiraEn = null, bool $leida = false): DatabaseNotification
    {
        $datos = ['titulo' => $titulo];
        if ($expiraEn) {
            $datos['expira_en'] = $expiraEn;
        }

        return $usuario->notifications()->create([
            'id' => Str::uuid()->toString(),
            'type' => NotificacionGeneral::class,
            'data' => $datos,
            'read_at' => $leida ? now() : null,
        ]);
    }
}
