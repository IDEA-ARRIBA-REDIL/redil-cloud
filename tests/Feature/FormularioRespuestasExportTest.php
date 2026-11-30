<?php

namespace Tests\Feature;

use App\Livewire\Actividades\DashboardFormularios;
use App\Models\Actividad;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class FormularioRespuestasExportTest extends TestCase
{
    public function test_el_excel_muestra_cupos_autorizados_solo_en_inscripciones_principales(): void
    {
        $temporal = sys_get_temp_dir().'/formulario-respuestas-'.Str::uuid();
        config([
            'database.default' => 'exportar_formularios_pruebas',
            'database.connections.exportar_formularios_pruebas' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
            'excel.temporary_files.local_path' => $temporal,
        ]);

        Schema::create('elementos_formulario_actividad', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actividad_id');
            $table->unsignedInteger('tipo_elemento_id');
            $table->unsignedInteger('orden');
            $table->string('titulo');
        });
        Schema::create('actividad_categorias', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actividad_id');
        });
        Schema::create('inscripciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actividad_categoria_id');
            $table->foreignId('user_id')->nullable();
            $table->foreignId('compra_id')->nullable();
            $table->string('nombre_inscrito');
            $table->unsignedInteger('estado');
            $table->unsignedInteger('limite_invitados')->nullable();
            $table->foreignId('inscripcion_asociada')->nullable();
            $table->softDeletes();
        });
        Schema::create('respuestas_formulario_elemento_compra', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inscripcion_id');
        });
        Schema::create('actividad_asistencias_inscripcion', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inscripcion_id');
            $table->date('fecha');
        });

        DB::table('actividad_categorias')->insert(['id' => 1, 'actividad_id' => 10]);
        DB::table('inscripciones')->insert([
            ['id' => 1, 'actividad_categoria_id' => 1, 'nombre_inscrito' => 'Inscripción aprobada', 'estado' => 3, 'limite_invitados' => 5, 'inscripcion_asociada' => null],
            ['id' => 2, 'actividad_categoria_id' => 1, 'nombre_inscrito' => 'Inscripción pendiente', 'estado' => 2, 'limite_invitados' => 8, 'inscripcion_asociada' => null],
            ['id' => 3, 'actividad_categoria_id' => 1, 'nombre_inscrito' => 'Invitado registrado', 'estado' => 3, 'limite_invitados' => null, 'inscripcion_asociada' => 1],
            ['id' => 4, 'actividad_categoria_id' => 1, 'nombre_inscrito' => 'Inscripción sin cupo', 'estado' => 3, 'limite_invitados' => null, 'inscripcion_asociada' => null],
        ]);

        $componente = new DashboardFormularios;
        $componente->actividad = new Actividad([
            'id' => 10,
            'nombre' => 'Actividad de prueba',
            'tiene_invitados' => true,
            'fecha_inicio' => '2026-11-27',
            'fecha_finalizacion' => '2026-11-27',
        ]);

        try {
            $archivo = $componente->exportarExcel()->getFile();
            $libro = IOFactory::load($archivo->getPathname());
            $this->assertSame(['Respuestas Principales', 'Invitados por Participante'], $libro->getSheetNames());

            $hoja = $libro->getSheet(0);
            $this->assertSame('Estado Inscripción', $hoja->getCell('E1')->getValue());
            $this->assertStringStartsWith('Asistencia ', $hoja->getCell('F1')->getValue());
            $this->assertSame('Invitados autorizados', $hoja->getCell('G1')->getValue());

            $filas = collect($hoja->toArray(formatData: false))->skip(1)->keyBy(0);
            $this->assertSame(5, $filas['Inscripción aprobada'][6]);
            $this->assertSame(0, $filas['Inscripción pendiente'][6]);
            $this->assertNull($filas['Invitado registrado'][6]);
            $this->assertSame(0, $filas['Inscripción sin cupo'][6]);
            $libro->disconnectWorksheets();
        } finally {
            File::deleteDirectory($temporal);
        }
    }
}
