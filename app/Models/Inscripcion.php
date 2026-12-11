<?php

namespace App\Models;

use App\Services\AbonosActividadService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo; // Importar BelongsTo
use Illuminate\Database\Eloquent\Relations\HasMany;   // Importar HasMany
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Inscripcion extends Model
{
    use HasFactory, SoftDeletes;

    public const ESTADO_PENDIENTE = 2;

    public const ESTADO_REALIZADA = 3;

    protected $table = 'inscripciones';

    /**
     * Los atributos que se pueden asignar masivamente.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id', // Se usa user_id según tu migración
        'actividad_categoria_id',
        'compra_id',
        'fecha',
        'estado',
        'json_campos_adicionales',
        'persona_externa_id',
        'fecha_pago',
        'email',                  // <-- ASEGÚRATE DE QUE ESTÉ AQUÍ
        'nombre_inscrito',
        'inscripcion_asociada',
        'limite_invitados',
        'es_invitacion_directa',
        'abono_cupo_reservado',
        'abono_version_traslado',
    ];

    /**
     * Los atributos que deben ser convertidos a tipos nativos.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'fecha' => 'date',
        'fecha_pago' => 'date',
        'es_invitacion_directa' => 'boolean',
        'abono_cupo_reservado' => 'boolean',
        'abono_version_traslado' => 'integer',
    ];

    /**
     * Obtiene el usuario (asistente) al que pertenece la inscripción.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function nombreParticipante(): ?string
    {
        return trim($this->user?->nombre(3) ?? '') ?: $this->nombre_inscrito;
    }

    public function identificacionParticipante(): ?string
    {
        return $this->user?->identificacion ?? ($this->es_invitacion_directa ? $this->compra?->identificacion_comprador : null);
    }

    public function actividadParaInforme(): ?Actividad
    {
        return $this->categoriaActividad?->actividad ?? $this->compra?->actividad;
    }

    /** @return array{tipo: string, id: int, version?: int, firma?: string}|null */
    public function datosQrAsistencia(): ?array
    {
        if (! $this->id || $this->es_invitacion_directa) {
            return null;
        }

        if ($this->compra?->gestion_abonos) {
            $abonos = app(AbonosActividadService::class);

            return $abonos->habilitaAsistencia($this) ? $abonos->datosQr($this) : null;
        }

        return [
            'id' => (int) $this->id,
            'tipo' => $this->user_id ? 'verificar_asistencia_inscripcion_usuario' : 'verificar_asistencia_inscripcion_invitado',
        ];
    }

    public function scopeInvitacionesDirectas(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('es_invitacion_directa'), true);
    }

    /**
     * Alias para compatibilidad con código que use asistente().
     */
    public function asistente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Obtiene la categoría de la actividad a la que pertenece la inscripción.
     * (Nombre corregido a la convención de Laravel para que funcione con with('categoria'))
     */
    public function categoriaActividad(): BelongsTo
    {
        return $this->belongsTo(ActividadCategoria::class, 'actividad_categoria_id');
    }

    /**
     * Alias de relación para compatibilidad con componentes que usan actividadCategoria.
     */
    public function actividadCategoria(): BelongsTo
    {
        return $this->categoriaActividad();
    }

    /**
     * Obtiene la compra a la que pertenece la inscripción.
     */
    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    /**
     * MÉTODO NUEVO:
     * Define la relación donde una Inscripción tiene muchas Respuestas.
     */
    public function respuestas(): HasMany
    {
        // Esto le dice a Laravel que busque en la tabla 'respuestas_formulario_elemento_compra'
        // todos los registros donde la columna 'inscripcion_id' coincida con el 'id' de esta inscripción.
        return $this->hasMany(RespuestaElementoFormulario::class, 'inscripcion_id');
    }

    public function respuestasParaInforme(): Collection
    {
        $propias = $this->respuestas->keyBy('elemento_formulario_actividad_id');
        if ($this->inscripcion_asociada !== null || $this->es_invitacion_directa) {
            return $propias;
        }

        $legadas = $this->compra?->respuestas
            ->whereNull('inscripcion_id')
            ->keyBy('elemento_formulario_actividad_id');

        return $propias->union($legadas ?? []);
    }

    /**
     * Define la relación: Una inscripción tiene muchos registros de asistencia.
     */
    public function asistencias()
    {
        return $this->hasMany(ActividadAsistenciaInscripcion::class, 'inscripcion_id');
    }

    // --- INICIO DEL CÓDIGO AÑADIDO ---

    /**
     * Obtiene todas las inscripciones de invitados asociadas a esta inscripción principal.
     */
    public function invitados()
    {
        // Una inscripción principal puede tener muchas inscripciones de invitados.
        return $this->hasMany(Inscripcion::class, 'inscripcion_asociada', 'id');
    }

    /**
     * Obtiene la inscripción principal a la que este invitado está asociado.
     */
    public function inscripcionPrincipal()
    {
        // Una inscripción de invitado pertenece a una inscripción principal.
        return $this->belongsTo(Inscripcion::class, 'inscripcion_asociada', 'id');
    }
}
