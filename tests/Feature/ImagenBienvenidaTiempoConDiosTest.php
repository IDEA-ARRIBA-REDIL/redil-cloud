<?php

namespace Tests\Feature;

use App\Http\Requests\UpdateConfiguracionGeneralRequest;
use App\Models\Configuracion;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ImagenBienvenidaTiempoConDiosTest extends TestCase
{
    private string $almacenamiento;

    public function createApplication(): Application
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->instance('routes.cached', false);
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->almacenamiento = sys_get_temp_dir().'/bienvenida-test-'.bin2hex(random_bytes(8));
        $this->app->useStoragePath($this->almacenamiento);
        config()->set('database.default', 'bienvenida_testing');
        config()->set('database.connections.bienvenida_testing', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        config()->set('cache.default', 'array');
        config()->set('logging.default', 'null');
        Storage::fake('local');
        Storage::fake('public');
        Storage::fake('global_media');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->almacenamiento);
        parent::tearDown();
    }

    public function test_imagen_personalizada_tiene_prioridad(): void
    {
        $configuracion = new Configuracion(['imagen_bienvenida_tiempo_con_dios' => 'img/tiempo-con-dios/bienvenida/nueva.webp']);

        $this->assertSame(tenant_asset('img/tiempo-con-dios/bienvenida/nueva.webp'), $configuracion->imagen_bienvenida_tiempo_con_dios_url);
    }

    public function test_conserva_la_imagen_anterior_y_el_respaldo_global(): void
    {
        $configuracion = new Configuracion;
        $this->assertSame(Storage::disk('global_media')->url('/tiempo-con-dios/banner-bienvenida.png'), $configuracion->imagen_bienvenida_tiempo_con_dios_url);

        Storage::disk('local')->put('img/tiempo-con-dios/banner-bienvenida.png', 'imagen anterior');
        $this->assertSame(tenant_asset('img/tiempo-con-dios/banner-bienvenida.png'), $configuracion->imagen_bienvenida_tiempo_con_dios_url);
    }

    public function test_valida_formato_tamano_y_campo_opcional(): void
    {
        $request = new UpdateConfiguracionGeneralRequest;
        $reglas = ['imagenBienvenidaTiempoConDios' => $request->rules()['imagenBienvenidaTiempoConDios']];
        $this->assertTrue(Validator::make([], $reglas)->passes());
        foreach (['jpg', 'png', 'webp'] as $extension) {
            $archivo = UploadedFile::fake()->image('bienvenida.'.$extension)->size(4096);
            $this->assertTrue(Validator::make(['imagenBienvenidaTiempoConDios' => $archivo], $reglas)->passes());
        }

        foreach ([UploadedFile::fake()->image('grande.png')->size(4097), UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf')] as $archivo) {
            $this->assertTrue(Validator::make(['imagenBienvenidaTiempoConDios' => $archivo], $reglas)->fails());
        }
    }

    public function test_migracion_conserva_configuracion_existente(): void
    {
        Schema::create('configuraciones', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre_app_personalizado');
        });
        $configuracion = new Configuracion(['nombre_app_personalizado' => 'Iglesia']);
        $configuracion->timestamps = false;
        $configuracion->saveQuietly();

        $migracion = require database_path('migrations/tenant/2026_11_25_152613_add_imagen_bienvenida_tiempo_con_dios_to_configuraciones_table.php');
        $migracion->up();
        $this->assertSame('Iglesia', $configuracion->fresh()->nombre_app_personalizado);
        $this->assertNull($configuracion->fresh()->imagen_bienvenida_tiempo_con_dios);

        $migracion->down();
        $this->assertFalse(Schema::hasColumn('configuraciones', 'imagen_bienvenida_tiempo_con_dios'));
        $this->assertSame('Iglesia', $configuracion->fresh()->nombre_app_personalizado);
    }
}
