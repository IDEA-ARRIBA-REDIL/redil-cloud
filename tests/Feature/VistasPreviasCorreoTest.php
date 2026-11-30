<?php

namespace Tests\Feature;

use App\Http\Controllers\VistaPreviaCorreoController;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VistasPreviasCorreoTest extends TestCase
{
    public function test_las_vistas_no_estan_registradas_fuera_de_local(): void
    {
        foreach (VistaPreviaCorreoController::VISTAS as $vista) {
            $this->get('/'.$vista)->assertNotFound();
        }
    }

    public function test_rechaza_las_vistas_fuera_de_local_aunque_se_hayan_registrado(): void
    {
        $this->registrarRutasLocales();
        app()->instance('env', 'production');

        $this->get('/preview-email')->assertNotFound();
    }

    public function test_las_vistas_locales_solo_consultan_la_base_temporal_y_no_envian_correos(): void
    {
        $this->registrarRutasLocales();
        Mail::fake();
        $conexiones = [];
        DB::listen(function (QueryExecuted $consulta) use (&$conexiones): void {
            $conexiones[$consulta->connectionName] = true;
        });

        foreach (VistaPreviaCorreoController::VISTAS as $vista) {
            $this->get('/'.$vista)->assertOk()
                ->assertHeader('Cache-Control', 'no-store, private')
                ->assertSee('Iglesia de ejemplo');
        }

        $this->get('/test-notificacion-cita')
            ->assertSee('persona@example.invalid')
            ->assertSee('Nota ficticia para la vista previa.');
        $this->get('/preview-email')->assertSee('https://example.invalid/verificacion');

        $this->assertSame(['vista_previa_correo'], array_keys($conexiones));
        Mail::assertNothingOutgoing();
    }

    private function registrarRutasLocales(): void
    {
        app()->instance('env', 'local');
        require base_path('routes/web.php');
    }
}
