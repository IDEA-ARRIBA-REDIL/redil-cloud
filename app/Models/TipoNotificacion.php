<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TipoNotificacion extends Model
{
    use HasFactory;

    protected $table = 'tipos_notificaciones';

    protected $fillable = [
        'slug',
        'modulo',
        'titulo',
        'descripcion',
        'alcance',
        'dias_vigencia',
        'sedes_ids',
        'tipos_usuario_ids',
        'activo',
        'programacion_tipo',
        'programacion_hora',
        'programacion_intervalo',
    ];

    protected function casts(): array
    {
        return [
            'alcance' => 'array',
            'sedes_ids' => 'array',
            'tipos_usuario_ids' => 'array',
            'activo' => 'boolean',
            'dias_vigencia' => 'integer',
            'programacion_intervalo' => 'integer',
        ];
    }

    /** Constantes de alcance */
    public const ALCANCE_GLOBAL = 'global';

    public const ALCANCE_INDIVIDUAL = 'individual';

    public const ALCANCE_ESCALA_MINISTERIAL = 'escala_ministerial';

    public const ALCANCE_MINISTERIO_DIRECTO = 'ministerio_directo';

    public const PROGRAMACION_DIARIO = 'diario';

    public const PROGRAMACION_CADA_MINUTOS = 'cada_minutos';

    public const PROGRAMACION_CADA_HORAS = 'cada_horas';

    public const ZONA_HORARIA_PROGRAMACION = 'America/Bogota';

    public const HORA_DEFECTO_CUMPLEANOS = '08:00';

    public const CREAR_PERSONA = 'crear_persona';

    public const CREAR_PERSONA_LEGADO = 'grupo_persona_creada';

    public const CUMPLEANOS_PERSONAL = 'cumpleanos_personal';

    public const CUMPLEANOS_MINISTERIAL = 'cumpleanos_ministerial';

    public const SERVICIO_REUNION_ASIGNADO = 'reunion_servidor_asignado';

    public const ALCANCES_CUMPLEANOS = [
        self::CUMPLEANOS_PERSONAL => self::ALCANCE_INDIVIDUAL,
        self::CUMPLEANOS_MINISTERIAL => self::ALCANCE_ESCALA_MINISTERIAL,
    ];

    /** Listado canónico de alcances disponibles con etiquetas. */
    public static function alcancesDisponibles(): array
    {
        return [
            self::ALCANCE_INDIVIDUAL => 'Individual (solo el usuario)',
            self::ALCANCE_MINISTERIO_DIRECTO => 'Ministerio Directo (solo líder directo)',
            self::ALCANCE_ESCALA_MINISTERIAL => 'Escala Ministerial (todos sus líderes)',
            self::ALCANCE_GLOBAL => 'Global (todos los usuarios)',
        ];
    }

    /**
     * Listado de tipos de programación automática disponibles.
     *
     * @return array<string, string>
     */
    public static function programacionesDisponibles(): array
    {
        return [
            self::PROGRAMACION_DIARIO => 'Diario a una hora específica',
            self::PROGRAMACION_CADA_MINUTOS => 'Cada X minutos',
            self::PROGRAMACION_CADA_HORAS => 'Cada X horas',
        ];
    }

    /**
     * Determina si la notificación programada debe ejecutarse en el instante indicado.
     */
    public function correspondeEjecutarEn(CarbonInterface $fecha): bool
    {
        $horaLocal = $fecha->copy()->timezone(self::ZONA_HORARIA_PROGRAMACION);
        $tipo = $this->programacion_tipo;

        if ($tipo === self::PROGRAMACION_CADA_MINUTOS) {
            $intervalo = max(1, (int) ($this->programacion_intervalo ?? 5));

            return ($horaLocal->minute % $intervalo) === 0;
        }

        if ($tipo === self::PROGRAMACION_CADA_HORAS) {
            $intervalo = max(1, (int) ($this->programacion_intervalo ?? 1));

            return $horaLocal->minute === 0 && ($horaLocal->hour % $intervalo) === 0;
        }

        if ($tipo === self::PROGRAMACION_DIARIO) {
            $horaObjetivo = $this->programacion_hora ?: self::HORA_DEFECTO_CUMPLEANOS;

            return $horaLocal->format('H:i') === $horaObjetivo;
        }

        if (isset(self::ALCANCES_CUMPLEANOS[$this->slug])) {
            return $horaLocal->format('H:i') === self::HORA_DEFECTO_CUMPLEANOS;
        }

        return false;
    }

    /**
     * Devuelve la expresión cron equivalente para mostrarla en la interfaz.
     */
    public function expresionCron(): ?string
    {
        $tipo = $this->programacion_tipo;

        if ($tipo === self::PROGRAMACION_CADA_MINUTOS) {
            $intervalo = max(1, (int) ($this->programacion_intervalo ?? 5));

            return "*/{$intervalo} * * * *";
        }

        if ($tipo === self::PROGRAMACION_CADA_HORAS) {
            $intervalo = max(1, (int) ($this->programacion_intervalo ?? 1));

            return "0 */{$intervalo} * * *";
        }

        if ($tipo === self::PROGRAMACION_DIARIO || isset(self::ALCANCES_CUMPLEANOS[$this->slug])) {
            $horaObjetivo = $this->programacion_hora ?: self::HORA_DEFECTO_CUMPLEANOS;
            [$hora, $minuto] = array_pad(explode(':', $horaObjetivo), 2, '0');

            return ((int) $minuto).' '.((int) $hora).' * * *';
        }

        return null;
    }

    /**
     * Devuelve un resumen legible de la programación configurada.
     */
    public function resumenProgramacion(): ?string
    {
        $tipo = $this->programacion_tipo;

        if ($tipo === self::PROGRAMACION_CADA_MINUTOS) {
            $intervalo = max(1, (int) ($this->programacion_intervalo ?? 5));

            return "Cada {$intervalo} min";
        }

        if ($tipo === self::PROGRAMACION_CADA_HORAS) {
            $intervalo = max(1, (int) ($this->programacion_intervalo ?? 1));

            return "Cada {$intervalo} h";
        }

        if ($tipo === self::PROGRAMACION_DIARIO) {
            $horaObjetivo = $this->programacion_hora ?: self::HORA_DEFECTO_CUMPLEANOS;

            return "Diario · {$horaObjetivo}";
        }

        if (isset(self::ALCANCES_CUMPLEANOS[$this->slug])) {
            return 'Diario · '.self::HORA_DEFECTO_CUMPLEANOS;
        }

        return null;
    }
}
