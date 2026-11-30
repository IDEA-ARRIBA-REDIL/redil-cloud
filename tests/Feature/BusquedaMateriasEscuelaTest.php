<?php

namespace Tests\Feature;

use App\Http\Controllers\EscuelaController;
use App\Http\Requests\BuscarMateriasEscuelaRequest;
use App\Livewire\Escuelas\MateriasEscuela;
use App\Models\Escuela;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class BusquedaMateriasEscuelaTest extends TestCase
{
    private Escuela $escuela;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'materias_busqueda_test', 'database.connections.materias_busqueda_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge('materias_busqueda_test');
        Schema::create('escuelas', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->timestamps();
        });
        Schema::create('materias', function (Blueprint $table): void {
            $table->id();
            $table->integer('escuela_id');
            $table->string('nombre');
            $table->integer('orden');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('configuraciones', function (Blueprint $table): void {
            $table->id();
        });
        $this->escuela = Escuela::create(['nombre' => 'Escuela principal']);
        foreach ([['Biblia avanzada', 3], ['Oración', 1], ['Biblia inicial', 2]] as [$nombre, $orden]) {
            $this->escuela->materias()->create(['nombre' => $nombre, 'orden' => $orden]);
        }
        $otraEscuela = Escuela::create(['nombre' => 'Otra escuela']);
        $otraEscuela->materias()->create(['nombre' => 'Biblia externa', 'orden' => 1]);
        $eliminada = $this->escuela->materias()->create(['nombre' => 'Biblia eliminada', 'orden' => 1]);
        $eliminada->delete();
    }

    protected function tearDown(): void
    {
        DB::purge('materias_busqueda_test');
        parent::tearDown();
    }

    public function test_livewire_busca_sin_distinguir_mayusculas_y_conserva_orden_y_escuela(): void
    {
        Livewire::test(MateriasEscuela::class, ['escuelaId' => $this->escuela->id])
            ->assertSet('materias', fn ($materias): bool => $materias->pluck('nombre')->all() === ['Oración', 'Biblia inicial', 'Biblia avanzada'])
            ->set('buscarNombre', ' BIBLIA ')
            ->assertSet('materias', fn ($materias): bool => $materias->pluck('nombre')->all() === ['Biblia inicial', 'Biblia avanzada'])
            ->assertDontSee('Oración')->assertDontSee('Biblia externa')->assertDontSee('Biblia eliminada')
            ->set('buscarNombre', 'inexistente')->assertSee('No se encontraron materias con ese nombre.')
            ->call('limpiarBusqueda')->assertSet('buscarNombre', '')
            ->assertSet('materias', fn ($materias): bool => $materias->pluck('nombre')->all() === ['Oración', 'Biblia inicial', 'Biblia avanzada']);
    }

    public function test_pantalla_actual_filtra_por_nombre_y_ordena_los_resultados(): void
    {
        $usuario = Mockery::mock(User::class);
        $usuario->shouldReceive('roles->where->first')->andReturn(null);
        Auth::shouldReceive('user')->andReturn($usuario);
        $request = new BuscarMateriasEscuelaRequest(['buscarNombre' => ' BIBLIA ']);
        $request->setValidator(Validator::make($request->all(), $request->rules()));
        $vista = (new EscuelaController)->materias($this->escuela, $request);

        $this->assertSame('BIBLIA', $vista->getData()['buscarNombre']);
        $this->assertSame(['Biblia inicial', 'Biblia avanzada'], $vista->getData()['materias']->pluck('nombre')->all());
    }

    public function test_valida_la_busqueda_y_acepta_consulta_vacia(): void
    {
        $reglas = (new BuscarMateriasEscuelaRequest)->rules();
        $this->assertTrue(Validator::make([], $reglas)->passes());
        $this->assertTrue(Validator::make(['buscarNombre' => ['invalido']], $reglas)->fails());
        $this->assertTrue(Validator::make(['buscarNombre' => str_repeat('a', 101)], $reglas)->fails());
    }
}
