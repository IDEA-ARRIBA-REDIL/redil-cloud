<?php

namespace App\Http\Controllers;

use App\Mail\AlertaReportePendienteMail;
use App\Mail\CompraConfirmacionMail;
use App\Mail\CompraCursoConfirmacionMail;
use App\Mail\InscripcionConfirmacionMail;
use App\Mail\MateriaFinalizadaMail;
use App\Mail\NotificacionCitaConsejero;
use App\Mail\NotificacionCitaPaciente;
use App\Mail\PeriodoFinalizadoMail;
use App\Mail\RecordatorioFormularioMail;
use App\Mail\TrasladoAprobado;
use App\Mail\TrasladoRechazado;
use App\Models\Actividad;
use App\Models\Aula;
use App\Models\CarritoCursoUser;
use App\Models\CitaConsejeria;
use App\Models\Compra;
use App\Models\Consejero;
use App\Models\HorarioBase;
use App\Models\HorarioMateriaPeriodo;
use App\Models\Inscripcion;
use App\Models\Materia;
use App\Models\MateriaPeriodo;
use App\Models\Matricula;
use App\Models\Pago;
use App\Models\Periodo;
use App\Models\Sede;
use App\Models\TipoConsejeria;
use App\Models\TrasladoMatriculaLog;
use App\Models\User;
use App\Notifications\EnviarCodigoCambioCorreo;
use App\Notifications\MiVerificacionDeCorreo;
use App\Notifications\NotificacionReactivacionCuenta;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Response;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;

class VistaPreviaCorreoController extends Controller
{
    private const BASE = 'vista_previa_correo';

    public const VISTAS = [
        'test-alerta-reporte',
        'test-confirmacion-compra',
        'test-confirmacion-compra-curso',
        'test-notificacion-codigo',
        'test-confirmacion-inscripcion',
        'test-materia-finalizada',
        'test-verificacion-correo',
        'test-notificacion-cita',
        'test-confirmacion-cita-paciente',
        'test-reactivacion-cuenta',
        'test-periodo-finalizado',
        'test-recordatorio-formulario',
        'test-traslado-aprobado',
        'test-traslado-rechazado',
        'preview-email',
    ];

    public function __invoke(string $vistaCorreo): Response
    {
        abort_unless(app()->isLocal(), 404);

        // Los correos consultan la marca y algunos recursos a través de la conexión por defecto.
        // La vista previa usa una base en memoria incluso si el entorno local apunta a una copia real.
        $conexion = DB::build(['name' => self::BASE, 'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);

        try {
            $schema = $conexion->getSchemaBuilder();
            $schema->create('iglesias', function (Blueprint $tabla): void {
                $tabla->id();
                $tabla->string('nombre');
                $tabla->string('email_soporte');
            });
            $schema->create('configuraciones', fn (Blueprint $tabla) => $tabla->id());
            $schema->create('versiculos_diarios', fn (Blueprint $tabla) => $tabla->id());
            $conexion->table('iglesias')->insert([
                'id' => 1,
                'nombre' => 'Iglesia de ejemplo',
                'email_soporte' => 'soporte@example.invalid',
            ]);

            $html = DB::usingConnection(self::BASE, fn (): string => $this->correo($vistaCorreo)->render());
        } finally {
            DB::purge(self::BASE);
        }

        return response($html)->header('Cache-Control', 'no-store, private');
    }

    private function correo(string $vista): Mailable
    {
        $persona = (new User)->forceFill([
            'id' => 0,
            'primer_nombre' => 'Persona',
            'primer_apellido' => 'de ejemplo',
            'email' => 'persona@example.invalid',
        ]);
        $actividad = new Actividad(['id' => 0, 'nombre' => 'Actividad de ejemplo']);
        $compra = (new Compra)->forceFill(['nombre_completo_comprador' => 'Persona de ejemplo']);
        $periodo = (new Periodo)->forceFill(['nombre' => 'Periodo de ejemplo']);
        $materiaPeriodo = (new MateriaPeriodo)
            ->setRelation('materia', (new Materia)->forceFill(['nombre' => 'Materia de ejemplo']))
            ->setRelation('periodo', $periodo);

        return match ($vista) {
            'test-alerta-reporte' => new AlertaReportePendienteMail($persona, [
                ['nombre' => 'Grupo de ejemplo', 'estado' => 'Pendiente'],
                ['nombre' => 'Segundo grupo de ejemplo', 'estado' => 'Borrador'],
            ]),
            'test-confirmacion-compra' => new CompraConfirmacionMail($compra, new Pago, new Inscripcion, $actividad),
            'test-confirmacion-compra-curso' => new CompraCursoConfirmacionMail(
                (new CarritoCursoUser)->forceFill(['items' => [['nombre' => 'Curso de ejemplo', 'precio' => 150000]], 'total' => 150000]),
                'Persona de ejemplo',
                '00000000',
                '0000000000',
            ),
            'test-notificacion-codigo' => (new EnviarCodigoCambioCorreo('123456'))->toMail($persona),
            'test-confirmacion-inscripcion' => new InscripcionConfirmacionMail(
                (new Inscripcion)->forceFill(['compra_id' => 0])->setRelation('user', null)->setRelation('compra', $compra),
                $actividad->setRelation('elementos', collect([new \stdClass])),
            ),
            'test-materia-finalizada' => new MateriaFinalizadaMail($materiaPeriodo),
            'test-verificacion-correo', 'preview-email' => $this->correoVerificacion($persona),
            'test-notificacion-cita' => new NotificacionCitaConsejero($this->cita($persona), '', false),
            'test-confirmacion-cita-paciente' => new NotificacionCitaPaciente($this->cita($persona), '', false),
            'test-reactivacion-cuenta' => (new NotificacionReactivacionCuenta('https://example.invalid/reactivacion'))->toMail($persona),
            'test-periodo-finalizado' => new PeriodoFinalizadoMail($periodo),
            'test-recordatorio-formulario' => new RecordatorioFormularioMail((object) [
                'subject' => 'Recordatorio de actividad',
                'nombre' => 'Persona de ejemplo',
                'mensaje' => '<p>Completa el formulario de la actividad de ejemplo.</p>',
                'actionUrl' => 'https://example.invalid/formulario',
                'actionText' => 'Completar formulario',
            ], $actividad),
            'test-traslado-aprobado' => new TrasladoAprobado($this->traslado($persona, $materiaPeriodo)),
            'test-traslado-rechazado' => new TrasladoRechazado($this->traslado($persona, $materiaPeriodo)),
            default => abort(404),
        };
    }

    private function correoVerificacion(User $persona): Mailable
    {
        $notificacion = new class extends MiVerificacionDeCorreo
        {
            protected function verificationUrl(object $notifiable): string
            {
                return 'https://example.invalid/verificacion';
            }
        };

        return $notificacion->toMail($persona);
    }

    private function cita(User $persona): CitaConsejeria
    {
        $consejero = (new Consejero)->setRelation('usuario', (new User)->forceFill([
            'primer_nombre' => 'Consejero',
            'primer_apellido' => 'de ejemplo',
        ]));

        return (new CitaConsejeria)->forceFill([
            'fecha_hora_inicio' => now()->addDays(2)->setTime(10, 0),
            'medio' => 2,
            'enlace_virtual' => 'https://example.invalid/reunion',
            'notas_paciente' => 'Nota ficticia para la vista previa.',
        ])->setRelation('user', $persona)
            ->setRelation('consejero', $consejero)
            ->setRelation('tipoConsejeria', (new TipoConsejeria)->forceFill(['nombre' => 'Consejería de ejemplo']));
    }

    private function traslado(User $persona, MateriaPeriodo $materiaPeriodo): TrasladoMatriculaLog
    {
        $horarioOrigen = (new HorarioMateriaPeriodo)->setRelation('materiaPeriodo', $materiaPeriodo);
        $aula = (new Aula)->setRelation('sede', (new Sede)->forceFill(['nombre' => 'Sede de ejemplo']));
        $horarioBase = (new HorarioBase)
            ->forceFill(['dia_semana' => 'Sábado', 'hora_inicio' => '08:00:00'])
            ->setRelation('aula', $aula);

        return (new TrasladoMatriculaLog)->forceFill(['motivo_rechazo' => 'Motivo ficticio para la vista previa.'])
            ->setRelation('user', $persona)
            ->setRelation('matricula', (new Matricula)->setRelation('horarioMateriaPeriodo', $horarioOrigen))
            ->setRelation('horarioDestino', (new HorarioMateriaPeriodo)->setRelation('horarioBase', $horarioBase));
    }
}
