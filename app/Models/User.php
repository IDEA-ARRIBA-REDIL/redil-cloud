<?php

namespace App\Models;

use App\Notifications\MiRestablecimientoDeContrasena;
use App\Notifications\MiVerificacionDeCorreo;
use App\Rules\EndpointSuscripcionPush;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Permission\Traits\HasRoles;

// darwin
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasPushSubscriptions, Notifiable;

    // =========================================================================
    // PWA Push Subscriptions — Overrides multi-tenant
    // =========================================================================
    // El trait HasPushSubscriptions usa NotificationChannels\WebPush\PushSubscription
    // con conexión fija (central). Sobrescribimos para usar App\Models\PushSubscription
    // que tiene $connection = null y respeta la conexión activa del tenant.
    // =========================================================================

    /**
     * Relación morphMany hacia las suscripciones push del usuario.
     * Usa el modelo tenant-aware en lugar del del package.
     */
    public function pushSubscriptions(): MorphMany
    {
        return $this->morphMany(PushSubscription::class, 'subscribable');
    }

    /**
     * Crea o actualiza la suscripción push del usuario.
     * Sobrescribe el método del trait para usar App\Models\PushSubscription.
     */
    public function updatePushSubscription(
        string $endpoint,
        ?string $publicKey = null,
        ?string $authToken = null,
        ?string $contentEncoding = null
    ): ?PushSubscription {
        $suscripciones = PushSubscription::query();
        $suscripciones->upsert([[
            'endpoint' => $endpoint,
            'subscribable_id' => $this->getKey(),
            'subscribable_type' => $this->getMorphClass(),
            'public_key' => $publicKey,
            'auth_token' => $authToken,
            'content_encoding' => $contentEncoding,
        ]], ['endpoint']);

        return $suscripciones->where('endpoint', $endpoint)->first();
    }

    public function routeNotificationForWebPush(): Collection
    {
        return $this->pushSubscriptions
            ->filter(fn (PushSubscription $suscripcion): bool => EndpointSuscripcionPush::permitido($suscripcion->endpoint));
    }

    use HasRoles;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    // protected $fillable = ['name', 'email', 'password', 'mostrar_modal_agregar_hijos', 'entidad_relacionada_id'];
    protected $guarded = [];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = ['password', 'remember_token'];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'fecha_nacimiento' => 'datetime',
        'puntos' => 'integer',
    ];

    protected $appends = [
        'foto_url',
        'banner_url',
        'link_whatsapp',
    ];

    /**
     * Comprueba si el usuario tiene una foto de perfil personalizada y existe en el disco.
     */
    public function tieneFoto(): bool
    {
        if (empty($this->foto) || $this->foto === 'default-m.png' || $this->foto === 'default-f.png') {
            return false;
        }

        return Storage::exists('img/usuario/fotos/'.$this->foto);
    }

    /**
     * Get the user's photo URL.
     */
    public function getFotoUrlAttribute(): string
    {
        if ($this->tieneFoto()) {
            return tenant_asset('img/usuario/fotos/'.$this->foto);
        }

        return $this->default_foto_url;
    }

    /**
     * Get the user's default photo URL (fallback).
     */
    public function getDefaultFotoUrlAttribute(): string
    {
        return self::avatarPredeterminadoUrl($this->genero, $this->getKey());
    }

    public static function avatarPredeterminadoUrl(int|string|null $genero, int|string|null $usuarioId = null): string
    {
        $tipo = $genero == 1 ? 'mujer' : 'hombre';
        $variante = 1 + (crc32((string) $usuarioId) & 1);

        return Storage::disk('global_media')->url("personas/avatar-{$tipo}-{$variante}.png");
    }

    /**
     * Get the user's banner URL.
     */
    public function getBannerUrlAttribute(): string
    {
        if ($this->portada && $this->portada !== '' && $this->portada !== 'profile-banner.png') {
            return tenant_asset('img/usuario/banners/'.$this->portada);
        }

        return Storage::disk('global_media')->url('personas/profile-banner.png');
    }

    /**
     * Get the user's file A URL.
     */
    public function getArchivoAUrlAttribute(): ?string
    {
        return $this->archivo_a ? tenant_asset('archivos/usuario/'.$this->archivo_a) : null;
    }

    /**
     * Get the user's file B URL.
     */
    public function getArchivoBUrlAttribute(): ?string
    {
        return $this->archivo_b ? tenant_asset('archivos/usuario/'.$this->archivo_b) : null;
    }

    /**
     * Get the user's file C URL.
     */
    public function getArchivoCUrlAttribute(): ?string
    {
        return $this->archivo_c ? tenant_asset('archivos/usuario/'.$this->archivo_c) : null;
    }

    /**
     * Get the user's file D URL.
     */
    public function getArchivoDUrlAttribute(): ?string
    {
        return $this->archivo_d ? tenant_asset('archivos/usuario/'.$this->archivo_d) : null;
    }

    /**
     * Obtiene el enlace de WhatsApp formateado para el usuario.
     */
    public function getLinkWhatsappAttribute(): ?string
    {
        // 1. Si no hay teléfono móvil, retornamos null
        if (empty($this->telefono_movil)) {
            return null;
        }

        // 2. Limpiar el número (dejar solo dígitos)
        $numeroLimpio = preg_replace('/[^0-9]/', '', (string) $this->telefono_movil);

        // 3. Validación básica: al menos 10 dígitos
        if (strlen($numeroLimpio) < 10) {
            return null;
        }

        // 4. Si tiene 10 dígitos, agregar prefijo 57 (Colombia)
        if (strlen($numeroLimpio) === 10) {
            $numeroLimpio = '57'.$numeroLimpio;
        }

        // 5. Retornar la URL base de WhatsApp
        return 'https://wa.me/'.$numeroLimpio;
    }

    protected static function booted()
    {
        static::created(function ($user) {
            if ($user->tipo_usuario_id) {
                \App\Models\BitacoraTipoUsuario::create([
                    'user_id' => $user->id,
                    'tipo_usuario_id_anterior' => null,
                    'tipo_usuario_id_nuevo' => $user->tipo_usuario_id,
                    'autor_id' => auth()->id() ?? $user->usuario_creacion_id,
                ]);
            }
            if ($user->estado_civil_id) {
                \App\Models\BitacoraEstadoCivil::create([
                    'user_id' => $user->id,
                    'estado_civil_id_anterior' => null,
                    'estado_civil_id_nuevo' => $user->estado_civil_id,
                    'autor_id' => auth()->id() ?? $user->usuario_creacion_id,
                ]);
            }
            if ($user->sede_id) {
                \App\Models\BitacoraSede::create([
                    'user_id' => $user->id,
                    'sede_id_anterior' => null,
                    'sede_id_nuevo' => $user->sede_id,
                    'autor_id' => auth()->id() ?? $user->usuario_creacion_id,
                ]);
            }
        });

        static::updating(function ($user) {
            if ($user->isDirty('tipo_usuario_id')) {
                $tipoUsuarioAnteriorId = $user->getOriginal('tipo_usuario_id');
                $existeTipoUsuarioAnterior = $tipoUsuarioAnteriorId && TipoUsuario::where('id', $tipoUsuarioAnteriorId)->exists();

                \App\Models\BitacoraTipoUsuario::create([
                    'user_id' => $user->id,
                    'tipo_usuario_id_anterior' => $existeTipoUsuarioAnterior ? $tipoUsuarioAnteriorId : null,
                    'tipo_usuario_id_nuevo' => $user->tipo_usuario_id,
                    'autor_id' => auth()->id(),
                ]);
            }
            if ($user->isDirty('estado_civil_id')) {
                $estadoCivilAnteriorId = $user->getOriginal('estado_civil_id');
                $existeEstadoCivilAnterior = $estadoCivilAnteriorId && EstadoCivil::where('id', $estadoCivilAnteriorId)->exists();

                \App\Models\BitacoraEstadoCivil::create([
                    'user_id' => $user->id,
                    'estado_civil_id_anterior' => $existeEstadoCivilAnterior ? $estadoCivilAnteriorId : null,
                    'estado_civil_id_nuevo' => $user->estado_civil_id,
                    'autor_id' => auth()->id(),
                ]);
            }
            if ($user->isDirty('sede_id')) {
                $sedeAnteriorId = $user->getOriginal('sede_id');
                $existeSedeAnterior = $sedeAnteriorId && Sede::where('id', $sedeAnteriorId)->exists();

                \App\Models\BitacoraSede::create([
                    'user_id' => $user->id,
                    'sede_id_anterior' => $existeSedeAnterior ? $sedeAnteriorId : null,
                    'sede_id_nuevo' => $user->sede_id,
                    'autor_id' => auth()->id(),
                ]);
            }
        });
    }

    // Array para evitar duplicados en la misma petición
    protected static $emailsVerificacionEnviados = [];

    public function sendEmailVerificationNotification()
    {
        // Si ya enviamos correo a este usuario en esta petición, paramos.
        if (in_array($this->id, self::$emailsVerificacionEnviados)) {
            \Log::info('sendEmailVerificationNotification BLOCKED for user '.$this->id.' (Duplicate detected)');

            return;
        }

        // Marcar como enviado
        self::$emailsVerificacionEnviados[] = $this->id;

        $this->notify(new MiVerificacionDeCorreo);
    }

    /**
     * Enviar la notificación de restablecimiento de contraseña usando la plantilla corporativa.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new MiRestablecimientoDeContrasena($token));
    }

    public function tipoUsuario(): BelongsTo
    {
        return $this->belongsTo(TipoUsuario::class);
    }

    public function consejero()
    {
        return $this->hasOne(Consejero::class);
    }

    public function switchActiveRole(Role $newActiveRole): void
    {
        // 1. Validar que el usuario realmente tenga el rol que intenta activar.
        if (! $this->hasRole($newActiveRole)) {
            // Si no lo tiene, detenemos la ejecución para evitar errores.
            // En un caso real, podrías lanzar una excepción.
            abort(403, 'No tienes permiso para activar este rol.');
        }

        // 2. Usamos una transacción para asegurar la integridad de los datos.
        // Si algo falla, se revierte todo.
        DB::transaction(function () use ($newActiveRole) {
            // LÍNEA CORREGIDA:
            // Apuntamos directamente a la tabla pivote para desactivar todos los roles
            // asociados a este usuario (model_id).
            DB::table('model_has_roles')
                ->where('model_id', $this->id)
                ->where('model_type', $this->getMorphClass())
                ->update(['activo' => false]);

            // Esta línea ya era correcta y activa el nuevo rol en la tabla pivote.
            $this->roles()->updateExistingPivot($newActiveRole->id, [
                'activo' => true,
            ]);
        });

        // 3. Limpiamos la caché de permisos de Spatie y del rol activo en memoria.
        // ¡Este paso es crucial! Sin él, los permisos no se actualizarán de inmediato.
        $this->rolActivoCache = null;
        $this->rolActivoConsultado = false;
        $this->unsetRelation('rolActivo');
        $this->unsetRelation('roles');
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Asegura que el usuario tenga un rol activo.
     * Si no tiene ninguno activo pero tiene roles asociados, activa preferentemente
     * el rol dependiente, o en su defecto el primer rol disponible.
     */
    public function asegurarRolActivo(): ?Role
    {
        $rolActivo = $this->roles()->wherePivot('activo', true)->first();

        if ($rolActivo) {
            return $rolActivo;
        }

        // 1. Buscar rol prioritario: primero dependiente, luego cualquier rol asignado
        $rolParaActivar = $this->roles()->wherePivot('dependiente', true)->first()
            ?? $this->roles()->first();

        if ($rolParaActivar) {
            $this->switchActiveRole($rolParaActivar);

            return $rolParaActivar;
        }

        return null;
    }

    /*
    public function cargoActividad(): BelongsToMany
    {
      return $this->belongsToMany(ActividadEncargado::class, 'actividad_encargados_cargo', 'user.id', 'user_id')->withPivot(
        'descripcion',
        'tipo_cargo_id',
        'actividad_id'
      );
    }*/

    // En el modelo User
    public function tiposCargo(): HasManyThrough
    {
        return $this->hasManyThrough(
            TipoCargoActividad::class,
            ActividadEncargado::class,
            'user_id', // Llave foránea en actividad_encargados_cargo
            'id', // Llave primaria en tipo_cargo_actividad
            'id', // Llave primaria en users
            'tipo_cargo_id' // Llave foránea en actividad_encargados_cargo que apunta a tipo_cargo_actividad
        );
    }

    public function actividadCargos(): HasMany
    {
        return $this->hasMany(ActividadEncargado::class);
    }

    public function nivelAcademico(): BelongsTo
    {
        return $this->belongsTo(NivelAcademico::class);
    }

    public function estadoNivelAcademico(): BelongsTo
    {
        return $this->belongsTo(EstadoNivelAcademico::class);
    }

    public function ocupacion(): BelongsTo
    {
        return $this->belongsTo(Ocupacion::class);
    }

    public function profesion(): BelongsTo
    {
        return $this->belongsTo(Profesion::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->morphToMany(
            Role::class,
            'model',
            'model_has_roles',
            'model_id',
            'role_id'
        )->withPivot('activo', 'dependiente');
    }

    private ?Role $rolActivoCache = null;

    private bool $rolActivoConsultado = false;

    /**
     * Reutiliza el rol cargado para el usuario durante la petición sin afectar serialización.
     */
    public function rolActivoParaPermisos(): ?Role
    {
        if ($this->relationLoaded('rolActivo')) {
            $rolActivo = $this->getRelation('rolActivo');

            if ($rolActivo === null || ($rolActivo instanceof Role
                && (string) $rolActivo->pivot?->model_id === (string) $this->getKey()
                && (bool) $rolActivo->pivot?->activo)) {
                return $rolActivo;
            }
        }

        if ($this->rolActivoConsultado) {
            return $this->rolActivoCache;
        }

        $rolActivo = $this->roles()->wherePivot('activo', true)->first();
        $rolActivo?->loadMissing('permissions');

        if ($this->exists) {
            $this->rolActivoCache = $rolActivo;
            $this->rolActivoConsultado = true;
        }

        return $rolActivo;
    }

    /**
     * Determina permisos exclusivamente desde el rol activo del usuario.
     */
    public function hasPermissionTo($permission, $guardName = null): bool
    {
        $rolActivo = $this->rolActivoParaPermisos();

        return $rolActivo?->hasPermissionTo($permission, $guardName) ?? false;
    }

    public function materiasAprobadasRelacion()
    {
        return $this->hasMany(MateriaAprobadaUsuario::class, 'user_id');
    }

    public function nivelesAprobados()
    {
        return $this->hasMany(NivelAprobadoUsuario::class, 'user_id');
    }

    public function pasosCrecimiento(): BelongsToMany
    {
        return $this->belongsToMany(PasoCrecimiento::class, 'crecimiento_usuario', 'user_id', 'paso_crecimiento_id')
            ->using(CrecimientoUsuario::class)
            ->withPivot(
                'estado_id',
                'fecha',
                'detalle',
            )
            ->withTimestamps();
    }

    public function bitacoraCrecimiento(): HasMany
    {
        return $this->hasMany(BitacoraCrecimientoUsuario::class, 'user_id');
    }

    public function estadoCivil(): BelongsTo
    {
        return $this->belongsTo(EstadoCivil::class);
    }

    public function tipoVinculacion(): BelongsTo
    {
        return $this->belongsTo(TipoVinculacion::class);
    }

    public function tipoIdentificacion(): BelongsTo
    {
        return $this->belongsTo(TipoIdentificacion::class);
    }

    public function tipoIdentificacionAcudiente(): BelongsTo
    {
        return $this->belongsTo(TipoIdentificacion::class, 'tipo_identificacion_acudiente_id');
    }

    public function sectorEconomico(): BelongsTo
    {
        return $this->belongsTo(SectorEconomico::class);
    }

    public function tipoDeVivienda(): BelongsTo
    {
        return $this->belongsTo(TipoVivienda::class, 'tipo_vivienda_id');
    }

    public function tipoDeSangre(): BelongsTo
    {
        return $this->belongsTo(TipoSangre::class, 'tipo_sangre_id');
    }

    public function pais(): BelongsTo
    {
        return $this->belongsTo(Pais::class);
    }

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class);
    }

    public function localidad(): BelongsTo
    {
        return $this->belongsTo(Localidad::class);
    }

    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class, 'sede_id');
    }

    public function reportesBajaAlta(): HasMany
    {
        return $this->hasMany(ReporteBajaAlta::class);
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }

    public function usuarioCreacion(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_creacion_id');
    }

    public function peticiones(): HasMany
    {
        return $this->hasMany(Peticion::class);
    }

    public function tiemposConDios(): HasMany
    {
        return $this->hasMany(TiempoConDios::class);
    }

    public function ruedasDeLaVida(): HasMany
    {
        return $this->hasMany(RuedaDeLaVidaUser::class, 'usuario_id');
    }

    public function planesLectoresInscritos(): BelongsToMany
    {
        return $this->belongsToMany(PlanLector::class, 'plan_lector_users', 'user_id', 'plan_lector_id')
            ->withPivot('estado', 'fecha_inscripcion', 'porcentaje_progreso')
            ->withTimestamps();
    }

    public function reportesReunion(): BelongsToMany
    {
        return $this->belongsToMany(ReporteReunion::class, 'asistencia_reuniones')
            ->withPivot('autor_creacion_asistencia_id');
    }

    public function reservasReunion(): HasMany
    {
        return $this->hasMany(ReservaReunion::class, 'user_id');
    }

    public function reportesGrupo(): BelongsToMany
    {
        return $this->belongsToMany(ReporteGrupo::class, 'asistencia_grupos')
            ->withPivot('asistio', 'observaciones', 'tipo_inasistencia_id', 'created_at', 'updated_at');
    }

    public function tareasConsolidacion(): BelongsToMany
    {
        return $this->belongsToMany(TareaConsolidacion::class, 'tarea_consolidacion_usuario', 'user_id', 'tarea_consolidacion_id')
            ->using(TareaConsolidacionUsuario::class)
            ->withPivot('id', 'estado_tarea_consolidacion_id', 'fecha')
            ->withTimestamps();
    }

    public function asignacionesConsolidacion(): HasMany
    {
        return $this->hasMany(TareaConsolidacionUsuario::class, 'user_id');
    }

    // /relacion de muchos a muchos entre usuarios y usuarios(Parientes)
    // Ejemplo Fabian es padre de Isabella
    public function parientesDelUsuario(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parientes_usuarios', 'user_id', 'pariente_user_id')
            ->withPivot('id', 'es_el_responsable', 'tipo_pariente_id', 'created_at', 'updated_at');
    }

    // /relacion de muchos a muchos entre  usuarios(Parientes) y usuarios
    // Ejemplo Isabella es Hija de Fabian
    public function usuariosDelPariente(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parientes_usuarios', 'pariente_user_id', 'user_id')
            ->withPivot('id', 'es_el_responsable', 'tipo_pariente_id', 'created_at', 'updated_at');
    }

    public function iglesiaEncargada(): BelongsToMany
    {
        return $this->belongsToMany(Iglesia::class, 'pastores_principales', 'user_id', 'iglesia_id')->withTimestamps();
    }

    public function camposExtras(): BelongsToMany
    {
        return $this->belongsToMany(CampoExtra::class, 'usuario_opcion_campo_extra', 'user_id', 'campo_extra_id')
            ->withPivot('valor')
            ->withTimestamps();
    }

    public function camposFormularioUsuario(): BelongsToMany
    {
        return $this->belongsToMany(CampoFormularioUsuario::class, 'usuario_campo_formulario_usuario', 'user_id', 'campo_formulario_usuario_id')
            ->withPivot('valor')
            ->withTimestamps();
    }

    // obtiene los grupos a los que asiste el usuario
    public function gruposDondeAsiste(): BelongsToMany
    {
        return $this->belongsToMany(Grupo::class, 'integrantes_grupo', 'user_id', 'grupo_id')->withTimestamps();
    }

    // obtiene el histórico en grupos del usuario
    public function bitacorasIntegranteGrupo(): HasMany
    {
        return $this->hasMany(BitacoraIntegranteGrupo::class, 'user_id');
    }

    public function bitacorasEstadoCivil(): HasMany
    {
        return $this->hasMany(BitacoraEstadoCivil::class, 'user_id');
    }

    // obtiene los grupos donde el usuario el encargado
    public function gruposEncargados(): BelongsToMany
    {
        return $this->belongsToMany(Grupo::class, 'encargados_grupo', 'user_id', 'grupo_id')->withTimestamps();
    }

    // obtiene los grupos excluidos
    public function gruposExcluidos(): BelongsToMany
    {
        return $this->belongsToMany(Grupo::class, 'grupos_excluidos', 'user_id', 'grupo_id')->withTimestamps();
    }

    /**
     * @return Collection<int, User>
     */
    public function encargadosDirectos(): Collection
    {
        if ($this->relationLoaded('gruposDondeAsiste') && $this->gruposDondeAsiste->every(
            fn (Grupo $grupo): bool => $grupo->relationLoaded('encargadosConEliminados')
        )) {
            return $this->gruposDondeAsiste
                ->flatMap(fn (Grupo $grupo): Collection => $grupo->encargadosConEliminados)
                ->unique('id')
                ->map(fn (User $encargado): User => $encargado->paraListadoDeEncargados());
        }

        return User::withTrashed()
            ->join('encargados_grupo', 'users.id', '=', 'encargados_grupo.user_id')
            ->join('grupos', 'grupos.id', '=', 'encargados_grupo.grupo_id')
            ->join('integrantes_grupo', 'grupos.id', '=', 'integrantes_grupo.grupo_id')
            ->where('integrantes_grupo.user_id', $this->id)
            ->with('tipoUsuario')
            ->select('users.*')
            ->get()
            ->unique('id')
            ->map(fn (User $encargado): User => $encargado->paraListadoDeEncargados());
    }

    /**
     * Conserva los alias de presentación sin modificar el modelo precargado.
     */
    public function paraListadoDeEncargados(): static
    {
        $encargado = clone $this;
        $encargado->forceFill([
            'nombre' => $this->primer_nombre.' '.$this->primer_apellido,
            'tipo_usuario' => $this->tipoUsuario?->nombre,
            'color' => $this->tipoUsuario?->color,
            'icono' => $this->tipoUsuario?->icono,
        ])->syncOriginal();

        return $encargado;
    }

    /**
     * @return Builder<User>|array<int, int>
     */
    public function lideres(string $tipo = 'objeto'): Builder|array
    {
        $lideresIds = self::idsLideresPorUsuarios([$this->id])[$this->id];

        return $tipo === 'objeto' ? User::query()->whereIn('users.id', $lideresIds) : $lideresIds;
    }

    /**
     * Comparte consultas entre raíces, conservando sus exclusiones por separado.
     * La caché de aristas solo vive durante este recorrido.
     *
     * @param  array<int, int>  $usuariosIds
     * @return array<int, array<int, int>>
     */
    public static function idsLideresPorUsuarios(array $usuariosIds): array
    {
        $usuariosIds = array_values(array_unique($usuariosIds));
        if ($usuariosIds === []) {
            return [];
        }

        $pertenencias = IntegranteGrupo::query()->whereIn('user_id', $usuariosIds)
            ->get(['user_id', 'grupo_id'])->groupBy('user_id');
        $pendientes = [];
        $gruposRecorridos = [];
        $lideres = [];
        $encargadosPorGrupo = [];
        $gruposPorUsuario = [];
        foreach ($usuariosIds as $usuarioId) {
            $pendientes[$usuarioId] = $pertenencias->get($usuarioId, collect())->pluck('grupo_id')->unique()->all();
            $gruposRecorridos[$usuarioId] = [];
            $lideres[$usuarioId] = [];
        }

        while (collect($pendientes)->contains(fn (array $ids): bool => $ids !== [])) {
            $gruposIds = array_values(array_unique(array_merge(...array_values($pendientes))));
            $sinConsultar = array_values(array_diff($gruposIds, array_keys($encargadosPorGrupo)));
            if ($sinConsultar !== []) {
                foreach ($sinConsultar as $grupoId) {
                    $encargadosPorGrupo[$grupoId] = [];
                }
                $encargados = User::query()
                    ->join('encargados_grupo', 'users.id', '=', 'encargados_grupo.user_id')
                    ->join('grupos', 'grupos.id', '=', 'encargados_grupo.grupo_id')
                    ->whereIn('grupos.id', $sinConsultar)
                    ->get(['users.id', 'encargados_grupo.grupo_id']);
                foreach ($encargados as $encargado) {
                    $encargadosPorGrupo[$encargado->grupo_id][] = $encargado->id;
                }
            }

            $nuevosPorRaiz = [];
            foreach ($pendientes as $usuarioId => $grupos) {
                $nuevos = [];
                foreach ($grupos as $grupoId) {
                    $gruposRecorridos[$usuarioId][$grupoId] = true;
                    $nuevos = array_merge($nuevos, $encargadosPorGrupo[$grupoId]);
                }
                $nuevosPorRaiz[$usuarioId] = array_values(array_diff(array_unique($nuevos), $lideres[$usuarioId]));
                $lideres[$usuarioId] = array_merge($lideres[$usuarioId], $nuevosPorRaiz[$usuarioId]);
            }

            $nuevosIds = array_values(array_unique(array_merge(...array_values($nuevosPorRaiz))));
            $sinConsultar = array_values(array_diff($nuevosIds, array_keys($gruposPorUsuario)));
            if ($sinConsultar !== []) {
                foreach ($sinConsultar as $usuarioId) {
                    $gruposPorUsuario[$usuarioId] = [];
                }
                $pertenencias = IntegranteGrupo::query()->whereIn('user_id', $sinConsultar)->get(['user_id', 'grupo_id']);
                foreach ($pertenencias as $pertenencia) {
                    $gruposPorUsuario[$pertenencia->user_id][] = $pertenencia->grupo_id;
                }
            }
            foreach ($nuevosPorRaiz as $usuarioId => $nuevos) {
                $grupos = [];
                foreach ($nuevos as $liderId) {
                    $grupos = array_merge($grupos, $gruposPorUsuario[$liderId]);
                }
                $pendientes[$usuarioId] = array_values(array_diff(array_unique($grupos), array_keys($gruposRecorridos[$usuarioId])));
            }
        }

        $todosGruposIds = array_values(array_unique(array_merge(...array_map('array_keys', $gruposRecorridos))));
        $exclusiones = GrupoExcluido::query()->whereIn('grupo_id', $todosGruposIds)
            ->get(['grupo_id', 'user_id'])->groupBy('grupo_id');
        foreach ($lideres as $usuarioId => $ids) {
            $excluidos = [];
            foreach (array_keys($gruposRecorridos[$usuarioId]) as $grupoId) {
                $excluidos = array_merge($excluidos, $exclusiones->get($grupoId, collect())->pluck('user_id')->all());
            }
            $lideres[$usuarioId] = array_values(array_diff($ids, $excluidos));
        }

        return $lideres;
    }

    // relacion para saber que usuarios sirven en un grupo
    public function grupoServicio(): BelongsToMany
    {
        return $this->belongsToMany(Grupo::class, 'servidores_grupo', 'user_id', 'grupo_id');
    }

    // funcion que devuelve la edad del usuario
    public function edad()
    {
        $edad = Carbon::parse($this->fecha_nacimiento)->age;

        return $edad;
    }

    /**
     * Retorna la ubicación formateada (localidad, ciudad/municipio, país) con los datos disponibles.
     */
    public function ubicacionTexto(): ?string
    {
        $localidad = $this->localidad?->nombre;
        $ciudad = $this->municipio?->nombre ?? $this->localidad?->municipio?->nombre;
        $pais = $this->pais?->nombre ?? $this->municipio?->pais?->nombre ?? $this->localidad?->municipio?->pais?->nombre;

        $partes = collect([$localidad, $ciudad, $pais])->filter()->unique();

        return $partes->isNotEmpty() ? $partes->implode(', ') : null;
    }

    // funcion que devuele el rango segun la edad de usuario
    public function rangoEdad()
    {
        $edad = Carbon::parse($this->fecha_nacimiento)->age;

        return RangoEdad::where('edad_maxima', '>=', $edad)->where('edad_minima', '<=', $edad)->first();
    }

    public function telefonoMovilPrefijo()
    {
        $iglesia = Iglesia::find(1);
        $prefijo = $this->pais ? $this->pais->prefijo : ($iglesia->pais ? $iglesia->pais->prefijo : '');
        $telefonoMovil = $this->telefono_movil;

        if ($telefonoMovil != '') {
            $validarTelefono = strpos($telefonoMovil, '+');
            if ($validarTelefono == false) {
                $telefonoMovil = $prefijo.$telefonoMovil;
            }
        }

        return $telefonoMovil;
    }

    //
    public function nombre($tipo = 2)
    {

        switch ($tipo) {
            case 2:
                $nombre = $this->primer_nombre.' '.$this->segundo_nombre;
                break;
            case 3:
                $nombre = $this->primer_nombre.' '.$this->segundo_nombre.' '.$this->primer_apellido;
                break;
            case 4:
                $nombre = $this->primer_nombre.' '.$this->segundo_nombre.' '.$this->primer_apellido.' '.$this->segundo_apellido;
                break;
            default:
                $nombre = $this->primer_nombre;
        }

        return $nombre;
    }

    public function inicialesNombre()
    {
        $primerLetraNombre = mb_substr($this->primer_nombre, 0, 1);
        $primerLetraApellido = mb_substr($this->primer_apellido, 0, 1);

        return strtoupper($primerLetraNombre.''.$primerLetraApellido);
    }

    // funcion que devuelve True/false segun el estado de la actividad usuario en los grupos
    public function estadoActividadGrupos()
    {
        $dias = Configuracion::select('tiempo_para_definir_inactivo_grupo')->find(1)->tiempo_para_definir_inactivo_grupo;
        $fechaUltimoReporte = Carbon::parse($this->ultimo_reporte_grupo)->format('Y-m-d');
        $fechaActividad = Carbon::now()
            ->subDays($dias)
            ->format('Y-m-d');

        $fechaUltimoReporte >= $fechaActividad ? ($activo = true) : ($activo = false);

        return $activo;
    }

    // funcion que devuelve True/false segun el estado de la actividad usuario en las reuniones (Cultos)
    public function estadoActividadReuniones()
    {
        $dias = Configuracion::select('tiempo_para_definir_inactivo_reunion')->find(1)
            ->tiempo_para_definir_inactivo_reunion;
        $fechaUltimoReporte = Carbon::parse($this->ultimo_reporte_reunion)->format('Y-m-d');
        $fechaActividad = Carbon::now()
            ->subDays($dias)
            ->format('Y-m-d');

        $fechaUltimoReporte >= $fechaActividad ? ($activo = true) : ($activo = false);

        return $activo;
    }

    // Funcion que devuelve el ultimo reporte de dado de baja de un usuario
    public function ultimoReporteDadoBaja()
    {
        return $this->reportesBajaAlta()
            ->where('dado_baja', '=', true)
            ->orderBy('created_at', 'DESC')
            ->first();
    }

    /**
     * Obtiene el reporte de baja correspondiente a la bitácora en un rango de fechas,
     * o el último reporte de baja si el usuario se encuentra eliminado (trashed).
     */
    public function obtenerReporteBajaPorBitacora(mixed $inicio = null, mixed $fin = null): ?ReporteBajaAlta
    {
        $reportes = $this->relationLoaded('reportesBajaAlta')
            ? $this->reportesBajaAlta->sortByDesc('id')->values()
            : $this->reportesBajaAlta()->with(['tipo', 'autor'])->orderByDesc('id')->get();

        if ($inicio && $fin) {
            $inicioCarbon = Carbon::parse($inicio);
            $finCarbon = Carbon::parse($fin);

            $ultimoEnRango = $reportes->first(function (ReporteBajaAlta $reporte) use ($inicioCarbon, $finCarbon): bool {
                return $reporte->created_at !== null
                    && $reporte->created_at->between($inicioCarbon, $finCarbon);
            });

            if ($ultimoEnRango && $ultimoEnRango->dado_baja) {
                return $ultimoEnRango;
            }
        }

        if ($this->trashed()) {
            return $reportes->first(fn (ReporteBajaAlta $reporte): bool => (bool) $reporte->dado_baja);
        }

        return null;
    }

    // obtiene el ultimo tipo de servicio que presta el usuario en los grupos
    public function ultimoTipoServicioGrupo()
    {
        $servidorGrupo = ServidorGrupo::where('user_id', '=', $this->id)
            ->orderBy('created_at', 'desc')
            ->first();
        $servidorGrupo ? ($tipoServicio = $servidorGrupo->tipoServicioGrupo->first()) : ($tipoServicio = null);

        return $tipoServicio;
    }

    // obtiene todos los tipos de servicios que presta el usuario en los grupos
    public function serviciosPrestadosEnGrupos($grupoId = null)
    {
        if ($grupoId) {
            $servidorGrupo = ServidorGrupo::where('user_id', '=', $this->id)
                ->leftJoin('servicios_servidores_grupo', 'servidores_grupo.id', '=', 'servicios_servidores_grupo.servidores_grupo_id')
                ->leftJoin('grupos', 'servidores_grupo.grupo_id', '=', 'grupos.id')
                ->leftJoin('tipo_grupos', 'grupos.tipo_grupo_id', '=', 'tipo_grupos.id')
                ->leftJoin('tipo_servicio_grupos', 'servicios_servidores_grupo.tipo_servicio_grupos_id', '=', 'tipo_servicio_grupos.id')
                ->whereNotNull('tipo_servicio_grupos.id')
                ->select('tipo_servicio_grupos.*', 'grupos.nombre as nombreGrupo', 'tipo_grupos.nombre as nombreTipoGrupo')
                ->get();
        } else {
            $servidorGrupo = ServidorGrupo::where('user_id', '=', $this->id)
                ->where('grupo_id', '=', $grupoId)
                ->leftJoin('servicios_servidores_grupo', 'servidores_grupo.id', '=', 'servicios_servidores_grupo.servidores_grupo_id')
                ->leftJoin('grupos', 'servidores_grupo.grupo_id', '=', 'grupos.id')
                ->leftJoin('tipo_grupos', 'grupos.tipo_grupo_id', '=', 'tipo_grupos.id')
                ->leftJoin('tipo_servicio_grupos', 'servicios_servidores_grupo.tipo_servicio_grupos_id', '=', 'tipo_servicio_grupos.id')
                ->whereNotNull('tipo_servicio_grupos.id')
                ->select('tipo_servicio_grupos.*', 'grupos.nombre as nombreGrupo', 'tipo_grupos.nombre as nombreTipoGrupo')
                ->get();
        }

        return $servidorGrupo;
    }

    public function asistenciasActividades()
    {
        return $this->hasMany(ActividadAsistencia::class, 'user_id');
    }

    public function inscripciones()
    {
        return $this->hasMany(Inscripcion::class, 'user_id');
    }

    // obtiene los formularios correspondientes al rol de usuario
    public function formularios($tipoId, $edad)
    {
        $rolActivo = $this->rolActivoParaPermisos();

        return $rolActivo
            ?->formularios()
            ->where('tipo_formulario_id', '=', $tipoId)
            ->where('edad_minima', '<=', $edad)
            ->where('edad_maxima', '>=', $edad)
            ->get();
    }

    // Función que devuelve todos los discipulos (directos e indirectos) de un asistente
    // lo que retorna puede luego apuntar a count o sum o where, etc
    public function discipulos($lista = 'sin-eliminados', $soloVerificados = true, $returnQuery = false)
    {
        $rolActivo = $this->roles()
            ->wherePivot('activo', true)
            ->first();

        $query = User::query()->select('users.*');

        // 1. Caso: Pastor Principal de Iglesia (acceso total)
        if (isset($this->iglesiaEncargada()->first()->id)) {
            $query->leftJoin('integrantes_grupo', 'users.id', '=', 'integrantes_grupo.user_id')
                ->addSelect('integrantes_grupo.grupo_id');
        }
        // 2. Caso: Administrativo de Sede
        elseif ($rolActivo && Sede::find($rolActivo->lista_asistentes_sede_id ?? null)) {
            $query->where('users.sede_id', $rolActivo->lista_asistentes_sede_id)
                ->leftJoin('integrantes_grupo', 'users.id', '=', 'integrantes_grupo.user_id')
                ->addSelect('integrantes_grupo.grupo_id');
        }
        // 3. Caso: Ministerio (Jerarquía de grupos)
        else {
            // Obtenemos solo los IDs de los grupos para minimizar carga
            $gruposIds = $this->gruposMinisterio(tipo: 'array');

            if (empty($gruposIds)) {
                $gruposIds = [0];
            }

            $asistentesSinGrupoIds = User::where('usuario_creacion_id', $this->id)
                ->doesntHave('gruposDondeAsiste')
                ->pluck('id')
                ->toArray();

            if (empty($asistentesSinGrupoIds)) {
                $asistentesSinGrupoIds = [0];
            }

            $query->leftJoin('integrantes_grupo', 'users.id', '=', 'integrantes_grupo.user_id')
                ->addSelect('integrantes_grupo.grupo_id')
                ->where(function ($q) use ($gruposIds, $asistentesSinGrupoIds) {
                    $q->whereIn('integrantes_grupo.grupo_id', $gruposIds)
                        ->orWhereIn('users.id', $asistentesSinGrupoIds);
                });
        }

        // Filtros de eliminados (SoftDeletes)
        if ($lista == 'solo-eliminados') {
            $query->onlyTrashed();
        } elseif ($lista == 'todos') {
            $query->withTrashed();
        }
        // 'sin-eliminados' es el default, no necesita llamada extra si no se usa withTrashed/onlyTrashed antes.

        // Filtro verificados
        if ($soloVerificados) {
            $query->whereNotNull('email_verified_at');
        }

        $query->distinct('users.id');

        if ($returnQuery) {
            return $query;
        }

        return $query->get();
    }

    /**
     * @return Builder<Grupo>|array<int, int>
     */
    public function gruposMinisterio(string $tipo = 'objeto'): Builder|array
    {
        $rolActivo = $this->roles()->wherePivot('activo', true)->first();

        // Verificación rápida de rol Sede
        if ($rolActivo && $rolActivo->lista_asistentes_sede_id) {
            $sedeId = $rolActivo->lista_grupos_sede_id;
            $grupos = Grupo::whereHas('sede', function ($q) use ($sedeId) {
                $q->where('id', $sedeId);
            });

            return $tipo === 'objeto' ? $grupos : $grupos->pluck('id')->all();
        }

        // CTE Recursivo para jerarquía de ministerio
        // La lógica es: Usuario -> Encargado de Grupo -> (Grupo tiene Integrantes) -> Integrante es Encargado de otro Grupo...

        // 1. Grupos iniciales: donde el usuario actual es encargado
        // 2. Grupos excluidos: se detiene la recursión ahí.

        $userId = $this->id;

        $query = '
        WITH RECURSIVE ministerio_cte AS (
            -- ANCHOR: Grupos donde el usuario es encargado directo
            SELECT
                g.id as grupo_id,
                g.nombre
            FROM grupos g
            INNER JOIN encargados_grupo eg ON g.id = eg.grupo_id
            WHERE eg.user_id = ?
            AND NOT EXISTS (
                SELECT 1 FROM grupos_excluidos ge
                WHERE ge.user_id = ?
                AND ge.grupo_id = g.id
            )

            UNION

            -- RECURSIVE: Grupos donde los integrantes de los grupos anteriores son encargados
            SELECT
                g_child.id as grupo_id,
                g_child.nombre
            FROM grupos g_child
            INNER JOIN encargados_grupo eg_child ON g_child.id = eg_child.grupo_id
            INNER JOIN integrantes_grupo ig_parent ON eg_child.user_id = ig_parent.user_id
            INNER JOIN ministerio_cte parent_cte ON ig_parent.grupo_id = parent_cte.grupo_id
            WHERE NOT EXISTS (
                SELECT 1 FROM grupos_excluidos ge
                WHERE ge.user_id = ?
                AND ge.grupo_id = g_child.id
            )
        )
        SELECT * FROM ministerio_cte;
    ';

        // Nota sobre exclusión: La lógica original obtenía los grupos excluidos DEL USUARIO ACTUAL ($this->id).
        // Y los restaba de $array_ids_nuevos_grupos. Esto significa que si el usuario actual excluye el Grupo X,
        // entonces el Grupo X y sus descendientes no se procesan desde la perspectiva de este usuario.
        // El CTE arriba hace `WHERE NOT EXISTS` comparando con el `$userId` raíz en ambos niveles (base y recursivo).

        // Ejecutamos la consulta raw para obtener IDs.
        // Pasamos el ID 3 veces: 1 para el WHERE del Anchor, 1 para el Excluded del Anchor, 1 para el Excluded Recursivo.
        $result = DB::select($query, [$userId, $userId, $userId]);
        $groupIds = array_column($result, 'grupo_id');

        // Grupos sin líder creados por este asistente (lógica original preservada)
        $gruposSinLider = Grupo::where('usuario_creacion_id', $this->id)
            ->leftJoin('encargados_grupo', 'grupos.id', '=', 'encargados_grupo.grupo_id')
            ->whereNull('encargados_grupo.grupo_id')
            ->pluck('grupos.id')
            ->toArray();

        $todosGruposIds = array_unique(array_merge($groupIds, $gruposSinLider));

        if ($tipo == 'objeto') {
            return Grupo::whereIn('grupos.id', $todosGruposIds);
        } else {
            return $todosGruposIds;
        }
    }

    // --- RELACIONES PARA FORO DEL CURSO (LMS) ---
    public function hilosForo(): HasMany
    {
        return $this->hasMany(CursoForoHilo::class, 'user_id');
    }

    public function respuestasForo(): HasMany
    {
        return $this->hasMany(CursoForoRespuesta::class, 'user_id');
    }

    public function cambiarGrupo($grupo_id, $cambio = 'sin-ministerio')
    {
        if ($grupo_id != null) {
            // Verifico si ya existe alguna relación de integrante entre este asistente y este grupo
            if (IntegranteGrupo::where('integrantes_grupo.user_id', $this->id)->where('grupo_id', $grupo_id)->count() == 0) {
                $relacion_asistente_grupo = new IntegranteGrupo;
                $relacion_asistente_grupo->grupo_id = $grupo_id;
                $relacion_asistente_grupo->user_id = $this->id;
                $relacion_asistente_grupo->save();
                $this->asignarSede($grupo_id);

                // Registrar en la bitácora
                \App\Models\BitacoraIntegranteGrupo::create([
                    'grupo_id' => $grupo_id,
                    'user_id' => $this->id,
                    'estado_vinculacion' => true,
                    'autor_id' => auth()->id() ?? $this->id,
                ]);

                // Disparar Hito Automático por Asignación a Grupo (si aplica)
                $grupo = Grupo::find($grupo_id);
                if ($grupo && $grupo->tipo_grupo_id) {
                    app(\App\Services\HitoTriggerService::class)->onAsignacionGrupoIntegrante(
                        $this->id,
                        (int) $grupo->tipo_grupo_id,
                        (int) $grupo->id
                    );
                }

                return true;
            }
        }
    }

    public function desvincularDeGrupo($grupo_id)
    {
        if ($grupo_id != null) {
            // Verifico si ya existe alguna relación de integrante entre este asistente y este grupo
            if (IntegranteGrupo::where('integrantes_grupo.user_id', $this->id)->where('grupo_id', $grupo_id)->count() > 0) {
                $relacion_asistente_grupo = IntegranteGrupo::where('integrantes_grupo.user_id', $this->id)->where('grupo_id', $grupo_id)->delete();

                // Registrar en la bitácora
                \App\Models\BitacoraIntegranteGrupo::create([
                    'grupo_id' => $grupo_id,
                    'user_id' => $this->id,
                    'estado_vinculacion' => false,
                    'autor_id' => auth()->id() ?? $this->id,
                ]);
            }
        }

        return true;
    }

    public function asignarSede($grupo_id = '')
    {
        $sedeDefault = Sede::where('default', true)->first();

        if ($grupo_id == '') {
            if (auth()->check()) {
                $rolActivo = auth()->user()->roles()->wherePivot('activo', true)->first();

                if (auth()->user()->sede_id && Sede::where('id', auth()->user()->sede_id)->exists()) {
                    $this->sede_id = auth()->user()->sede_id;
                } else {
                    $sede = $rolActivo && $rolActivo->lista_asistentes_sede_id ? Sede::find($rolActivo->lista_asistentes_sede_id) : null;
                    $sede
                      ? $this->sede_id = $rolActivo->lista_asistentes_sede_id
                      : $this->sede_id = $sedeDefault ? $sedeDefault->id : null;
                }
            } else {
                $this->sede_id = $sedeDefault ? $sedeDefault->id : null;
            }
        } else {
            $grupo = Grupo::find($grupo_id);
            if ($grupo && $grupo->sede_id) {
                $existeSede = Sede::where('id', $grupo->sede_id)->exists();
                if ($existeSede) {
                    $this->sede_id = $grupo->sede_id;
                } elseif ($sedeDefault) {
                    $this->sede_id = $sedeDefault->id;
                }
            } elseif ($sedeDefault) {
                $this->sede_id = $sedeDefault->id;
            }
        }

        $this->save();
    }

    public function sedesEncargadas($tipo = 'objeto')
    {
        $rolActivo = $this->roles()->wherePivot('activo', true)->first();
        $query = Sede::query();

        // 1. Jerarquía Máxima: Sede específica en el rol
        if ($rolActivo && $rolActivo->lista_sedes_sede_id) {
            $query->where('sedes.id', $rolActivo->lista_sedes_sede_id);
        }
        // 2. Jerarquía Media: Solo ministerio (donde es encargado)
        elseif ($this->hasPermissionTo('sedes.lista_sedes_solo_ministerio')) {
            $query->leftJoin('grupos', 'grupos.id', '=', 'sedes.grupo_id')
                ->leftJoin('encargados_grupo', 'grupos.id', '=', 'encargados_grupo.grupo_id')
                ->where('encargados_grupo.user_id', $this->id)
                ->select('sedes.*')
                ->distinct();
        }
        // Fallback: Si no hay restricciones específicas, sedesEncargadas devuelve vacío
        else {
            $query->whereRaw('1=2');
        }

        if ($tipo == 'array') {
            return $query->pluck('sedes.id')->toArray();
        }

        if ($tipo == 'query') {
            return $query;
        }

        return $query->get();
    }

    public function tieneJurisdiccionSobreSede(Sede $sede): bool
    {
        $rolActivo = $this->roles()->wherePivot('activo', true)->first();

        if (! $rolActivo) {
            return false;
        }

        if ($rolActivo->lista_sedes_sede_id) {
            return $this->sedesEncargadas('query')->where('sedes.id', $sede->id)->exists();
        }

        if ($rolActivo->hasPermissionTo('sedes.lista_sedes_todas')) {
            return true;
        }

        if ($rolActivo->hasPermissionTo('sedes.lista_sedes_solo_ministerio')) {
            return $this->sedesEncargadas('query')->where('sedes.id', $sede->id)->exists();
        }

        return false;
    }

    public function misPeticiones(): Collection
    {
        $rolActivo = $this->roles()
            ->wherePivot('activo', true)
            ->first();

        // Verifica si es administrador de una sede
        if ($rolActivo && Sede::find($rolActivo->lista_peticiones_sede_id ?? null)) {
            $peticiones = Peticion::leftJoin('users', 'peticiones.user_id', '=', 'users.id')
                ->where('users.sede_id', $rolActivo->lista_peticiones_sede_id);
        } elseif ($rolActivo && $rolActivo->es_intercesor) {
            $intercesor = \App\Models\Intercesor::where('user_id', $this->id)
                ->where('activo', true)
                ->first();

            if ($intercesor) {
                if ($intercesor->solo_peticiones_asignadas) {
                    $peticiones = Peticion::leftJoin('users', 'peticiones.user_id', '=', 'users.id')
                        ->where('peticiones.asignacion_peticion_id', $this->id);
                } else {
                    $peticiones = Peticion::leftJoin('users', 'peticiones.user_id', '=', 'users.id');

                    $sedesIds = $intercesor->sedes()->pluck('sedes.id')->toArray();
                    $tiposIds = $intercesor->tipoPeticiones()->pluck('tipo_peticiones.id')->toArray();
                    $verInvitados = (bool) $intercesor->ver_peticiones_de_invitados;

                    $peticiones->where(function ($q) use ($sedesIds, $tiposIds, $verInvitados) {
                        $q->where(function ($sub) use ($sedesIds, $tiposIds) {
                            $sub->whereNotNull('peticiones.user_id');
                            if (! empty($sedesIds)) {
                                $sub->whereIn('users.sede_id', $sedesIds);
                            }
                            if (! empty($tiposIds)) {
                                $sub->whereIn('peticiones.tipo_peticion_id', $tiposIds);
                            }
                        });

                        if ($verInvitados) {
                            $q->orWhere(function ($sub) use ($tiposIds) {
                                $sub->whereNull('peticiones.user_id');
                                if (! empty($tiposIds)) {
                                    $sub->whereIn('peticiones.tipo_peticion_id', $tiposIds);
                                }
                            });
                        }
                    });
                }
            } else {
                $peticiones = Peticion::leftJoin('users', 'peticiones.user_id', '=', 'users.id')
                    ->whereRaw('1 = 0');
            }
        } else {
            $gruposIds = $this->gruposMinisterio()
                ->select('id')
                ->pluck('id')
                ->toArray();

            $asistentes_sin_grupo_creados_por_este_asistente = User::where('usuario_creacion_id', $this->id)
                ->leftJoin('integrantes_grupo', 'users.id', '=', 'integrantes_grupo.user_id')
                ->whereNull('integrantes_grupo.user_id')
                ->select('users.id')
                ->pluck('users.id')
                ->unique('users.id')
                ->toArray();

            if (count($gruposIds) == 0) {
                $gruposIds = [0];
            }

            if (count($asistentes_sin_grupo_creados_por_este_asistente) == 0) {
                $asistentes_sin_grupo_creados_por_este_asistente = [0];
            }

            $peticiones = Peticion::leftJoin('users', 'peticiones.user_id', '=', 'users.id')
                ->leftJoin('integrantes_grupo', 'users.id', '=', 'integrantes_grupo.user_id')
                ->where(function ($query) use ($gruposIds, $asistentes_sin_grupo_creados_por_este_asistente) {
                    $query->whereRaw(
                        'integrantes_grupo.grupo_id IN ('.
                          implode(',', $gruposIds).
                          ') or users.id IN ('.
                          implode(',', $asistentes_sin_grupo_creados_por_este_asistente).
                          ')'
                    );
                });
        }

        return $peticiones
            ->select('peticiones.*', 'users.foto', 'users.telefono_fijo', 'users.telefono_movil', 'users.telefono_otro', 'users.email', 'users.primer_nombre', 'users.segundo_nombre', 'users.primer_apellido', 'users.sede_id', 'genero')
            ->get()
            ->unique('id');
    }

    public function consolidacion($lista = 'sin-eliminados')
    {
        $rolActivo = $this->roles()->wherePivot('activo', true)->first();

        if ($lista == 'sin-eliminados') {
            $discipulosQuery = User::query(); // Inicia la consulta sin eliminados (por defecto)
        } elseif ($lista == 'solo-eliminados') {
            $discipulosQuery = User::onlyTrashed(); // Inicia la consulta solo con eliminados
        } else {
            $discipulosQuery = User::withTrashed(); // Inicia la consulta con y sin eliminados
        }

        // Cascada de 4 niveles para resolver el alcance de consolidación:
        // NIVEL 1: Zona de consolidación asignada al rol
        $zona = ! empty($rolActivo->zona_de_consolidacion_id) ? Zona::find($rolActivo->zona_de_consolidacion_id) : null;

        if ($zona) {
            $sedesIds = $zona->sedes()->select('sedes.id')
                ->pluck('sedes.id')
                ->toArray();

            $localidadesIds = $zona->localidades()->select('localidades.id')
                ->pluck('localidades.id')
                ->toArray();

            $discipulos = $discipulosQuery->where(function ($query) use ($sedesIds, $localidadesIds) {
                if (! empty($sedesIds) && ! empty($localidadesIds)) {
                    $query->whereIn('users.sede_id', $sedesIds)
                        ->whereIn('users.localidad_id', $localidadesIds);
                } elseif (! empty($sedesIds)) {
                    $query->whereIn('users.sede_id', $sedesIds);
                } elseif (! empty($localidadesIds)) {
                    $query->whereIn('users.localidad_id', $localidadesIds);
                } else {
                    $query->whereRaw('1 = 0');
                }
            });
        } else {
            // NIVEL 2: Encargado de una o más sedes (lidera el grupo principal de una sede)
            $sedesEncargadasIds = Sede::whereHas('grupo.encargados', function ($q) {
                $q->where('users.id', $this->id);
            })->pluck('id')->toArray();

            if (! empty($sedesEncargadasIds)) {
                $discipulos = $discipulosQuery->whereIn('users.sede_id', $sedesEncargadasIds);
            }
            // NIVEL 3: Coordinador de sede (lista_asistentes_sede_id en el rol activo)
            elseif ($rolActivo && ! empty($rolActivo->lista_asistentes_sede_id) && Sede::find($rolActivo->lista_asistentes_sede_id)) {
                $discipulos = $discipulosQuery->where('users.sede_id', $rolActivo->lista_asistentes_sede_id);
            }
            // NIVEL 4: Jerarquía de sus grupos (ministerio tradicional)
            else {
                $gruposIds = $this->gruposMinisterio(tipo: 'array');
                if (empty($gruposIds)) {
                    $gruposIds = [0];
                }

                $asistentesSinGrupoIds = User::where('usuario_creacion_id', $this->id)
                    ->doesntHave('gruposDondeAsiste')
                    ->pluck('id')
                    ->toArray();

                if (empty($asistentesSinGrupoIds)) {
                    $asistentesSinGrupoIds = [0];
                }

                $discipulos = $discipulosQuery->leftJoin('integrantes_grupo', 'users.id', '=', 'integrantes_grupo.user_id')
                    ->where(function ($query) use ($gruposIds, $asistentesSinGrupoIds) {
                        $query->whereIn('integrantes_grupo.grupo_id', $gruposIds)
                            ->orWhereIn('users.id', $asistentesSinGrupoIds);
                    });
            }
        }

        $tipoUsuariosHabilitados = TipoUsuario::where('habilitado_para_consolidacion', true)
            ->pluck('id')
            ->toArray();

        return $discipulos
            ->whereIn('tipo_usuario_id', $tipoUsuariosHabilitados)
            ->select('users.*')
            ->get()
            ->unique('id');
    }

    public function aplicarFiltroDinamico($filtroId)
    {
        $filtro = FiltroConsolidacion::with('condiciones')->findOrFail($filtroId);
        $query = User::query();

        foreach ($filtro->condiciones as $condicion) {
            $tareaIdRequerida = $condicion->id;
            $estadoIdRequerido = $condicion->pivot->estado_tarea_consolidacion_id;

            // Verificamos si la condición es de inclusión (true) o exclusión (false)
            if ($condicion->pivot->incluir) {

                // SI 'incluir' es TRUE, usamos whereHas (el usuario DEBE tenerla)
                $query->whereHas('tareasConsolidacion', function ($subQuery) use ($tareaIdRequerida, $estadoIdRequerido) {
                    $subQuery->where('tareas_consolidacion.id', $tareaIdRequerida)
                        ->where('tarea_consolidacion_usuario.estado_tarea_consolidacion_id', $estadoIdRequerido);
                });
            } else {
                // SI 'incluir' es FALSE, usamos whereDoesntHave (el usuario NO DEBE tenerla)
                $query->whereDoesntHave('tareasConsolidacion', function ($subQuery) use ($tareaIdRequerida, $estadoIdRequerido) {
                    $subQuery->where('tareas_consolidacion.id', $tareaIdRequerida)
                        ->where('tarea_consolidacion_usuario.estado_tarea_consolidacion_id', $estadoIdRequerido);
                });
            }
        }

        $personasFiltradas = $query->get();

        return $personasFiltradas;
    }

    // retorna <td></td> con los campos necesarios
    public function dataTd($arrayCamposInfoPersonal, $arrayPasosCrecimiento, $arrayDatosCongregacionales, $arrayCamposExtra)
    {
        $configuracion = Configuracion::find(1);
        $html = '';

        // / aqui se cmezcla el array de todos los campos seleccionados, tanto de los congregacionales como de la información personal
        $arrayTotalCamposSeleccionados = array_merge($arrayCamposInfoPersonal, $arrayDatosCongregacionales);

        $camposInforme = CampoInformeExcel::whereIn('campos_informe_excel.id', $arrayTotalCamposSeleccionados)
            ->orderBy('orden', 'asc')
            ->get();

        // agrego los pasos de crecimiento al encabezado
        $pasosCrecimientoSeleccionados = PasoCrecimiento::whereIn('id', $arrayPasosCrecimiento)->get();

        // agrego los campos extra al encabezado
        $camposExtraSeleccionados = CampoExtra::whereIn('id', $arrayCamposExtra)
            ->orderBy('id', 'asc')
            ->get();

        // tipo identificación
        if ($camposInforme->where('nombre_campo_bd', 'tipo_identificacion')->count() > 0) {
            $html .= '<td>'.($this->tipoIdentificacion ? $this->tipoIdentificacion->nombre : 'Sin información').'</td>';
        }

        // identificación
        if ($camposInforme->where('nombre_campo_bd', 'identificacion')->count() > 0) {
            $html .= '<td>'.($this->identificacion ? $this->identificacion : 'Sin información').'</td>';
        }

        // edad
        if ($camposInforme->where('nombre_campo_bd', 'edad')->count() > 0) {
            $html .= '<td>'.($this->fecha_nacimiento ? $this->edad() : 'Sin información').'</td>';
        }

        // primer nombre
        if ($camposInforme->where('nombre_campo_bd', 'primer_nombre')->count() > 0) {
            $html .= '<td>'.($this->primer_nombre ? $this->primer_nombre : 'Sin información').'</td>';
        }

        // segundo nombre
        if ($camposInforme->where('nombre_campo_bd', 'segundo_nombre')->count() > 0) {
            $html .= '<td>'.($this->segundo_nombre ? $this->segundo_nombre : 'Sin información').'</td>';
        }

        // primer apellido
        if ($camposInforme->where('nombre_campo_bd', 'primer_apellido')->count() > 0) {
            $html .= '<td>'.($this->primer_apellido ? $this->primer_apellido : 'Sin información').'</td>';
        }

        // segundo apellido
        if ($camposInforme->where('nombre_campo_bd', 'segundo_apellido')->count() > 0) {
            $html .= '<td>'.($this->segundo_apellido ? $this->segundo_apellido : 'Sin información').'</td>';
        }

        // estado civil
        if ($camposInforme->where('nombre_campo_bd', 'estado_civil')->count() > 0) {
            $html .= '<td>'.($this->estadoCivil ? $this->estadoCivil->nombre : 'Sin información').'</td>';
        }

        // pais
        if ($camposInforme->where('nombre_campo_bd', 'pais_id')->count() > 0) {
            $html .= '<td>'.($this->pais ? $this->pais->nombre : 'Sin información').'</td>';
        }

        // telefono fijo
        if ($camposInforme->where('nombre_campo_bd', 'telefono_fijo')->count() > 0) {
            $html .= '<td>'.($this->telefono_fijo ? $this->telefono_fijo : 'Sin información').'</td>';
        }

        // telefono otro
        if ($camposInforme->where('nombre_campo_bd', 'telefono_otro')->count() > 0) {
            $html .= '<td>'.($this->telefono_otro ? $this->telefono_otro : 'Sin información').'</td>';
        }

        // telefono fijo
        if ($camposInforme->where('nombre_campo_bd', 'telefono_movil')->count() > 0) {
            $html .= '<td>'.($this->telefono_movil ? $this->telefono_movil : 'Sin información').'</td>';
        }

        // email - correo electronico
        if ($camposInforme->where('nombre_campo_bd', 'email')->count() > 0) {
            $html .= '<td>'.($this->email ? $this->email : 'Sin información').'</td>';
        }

        // direccion
        if ($camposInforme->where('nombre_campo_bd', 'direccion')->count() > 0) {
            $html .= '<td>'.($this->direccion ? $this->direccion : 'Sin información').'</td>';
        }

        // tipo vivienda
        if ($camposInforme->where('nombre_campo_bd', 'tipo_vivienda')->count() > 0) {
            $html .= '<td>'.($this->tipoDeVivienda ? $this->tipoDeVivienda->nombre : 'Sin información').'</td>';
        }

        // nivel educativo
        if ($camposInforme->where('nombre_campo_bd', 'nivel_academico')->count() > 0) {
            $html .= '<td>'.($this->nivelAcademico ? $this->nivelAcademico->nombre : 'Sin información').'</td>';
        }

        // estado nivel academico
        if ($camposInforme->where('nombre_campo_bd', 'estado_nivel_academico')->count() > 0) {
            $html .= '<td>'.($this->estadoNivelAcademico ? $this->estadoNivelAcademico->nombre : 'Sin información').'</td>';
        }

        // profesion
        if ($camposInforme->where('nombre_campo_bd', 'profesion')->count() > 0) {
            $html .= '<td>'.($this->profesion ? $this->profesion->nombre : 'Sin información').'</td>';
        }

        // sector economico
        if ($camposInforme->where('nombre_campo_bd', 'sector_economico')->count() > 0) {
            $html .= '<td>'.($this->sectorEconomico ? $this->sectorEconomico->nombre : 'Sin información').'</td>';
        }

        // tipo de sangre
        if ($camposInforme->where('nombre_campo_bd', 'tipo_sangre')->count() > 0) {
            $html .= '<td>'.($this->tipoDeSangre ? $this->tipoDeSangre->nombre : 'Sin información').'</td>';
        }

        // indicaciones medicas
        if ($camposInforme->where('nombre_campo_bd', 'indicaciones_medicas')->count() > 0) {
            $html .= '<td>'.($this->indicaciones_medicas ? $this->indicaciones_medicas : 'Sin información').'</td>';
        }

        // /informacion opcional
        if ($camposInforme->where('nombre_campo_bd', 'informacion_opcional')->count() > 0) {
            $html .= '<td>'.($this->informacion_opcional ? $this->informacion_opcional : 'Sin información').'</td>';
        }

        // dados baja
        if (
            $camposInforme->where('nombre_campo_bd', 'dado_baja')->count() > 0 ||
            $camposInforme->where('nombre_campo_bd', 'dado_alta')->count() > 0 ||
            $camposInforme->where('nombre_campo_bd', 'fecha_dado_baja')->count() > 0 ||
            $camposInforme->where('nombre_campo_bd', 'fecha_dado_alta')->count() > 0
        ) {
            $dadoBaja = $this
                ->reportesBajaAlta()
                ->orderBy('created_at', 'DESC')
                ->first();

            if ($camposInforme->where('nombre_campo_bd', 'dado_alta')->count() > 0) {
                $html .= '<td>'.($dadoBaja && $dadoBaja->dado_baja == false ? $dadoBaja->tipo->nombre : 'Sin información').'</td>';
            }

            if ($camposInforme->where('nombre_campo_bd', 'dado_baja')->count() > 0) {
                $html .= '<td>'.($dadoBaja && $dadoBaja->dado_baja == true ? $dadoBaja->tipo->nombre : 'Sin información').'</td>';
            }

            if ($camposInforme->where('nombre_campo_bd', 'fecha_dado_alta')->count() > 0) {
                $html .= '<td>'.($dadoBaja && $dadoBaja->dado_baja == false ? $dadoBaja->fecha : 'Sin fecha de alta').'</td>';
            }

            if ($camposInforme->where('nombre_campo_bd', 'fecha_dado_baja')->count() > 0) {
                $html .= '<td>'.($dadoBaja && $dadoBaja->dado_baja == true ? $dadoBaja->fecha : 'Sin fecha de baja').'</td>';
            }
        }

        // contactos acudientes menores
        $edad = $this->edad();
        if (
            $camposInforme->where('nombre_campo_bd', 'nombre_adulto_responsable')->count() > 0 ||
            $camposInforme->where('nombre_campo_bd', 'contacto_adulto_responsable')->count() > 0
        ) {
            if ($edad < $configuracion->limite_menor_edad) {
                $pariente = DB::table('parientes_usuarios')
                    ->where('pariente_user_id', '=', $this->id)
                    ->where('es_el_responsable', '=', true)
                    ->first();

                if ($pariente) {
                    $pariente = User::select(
                        'id',
                        'primer_nombre',
                        'segundo_nombre',
                        'primer_apellido',
                        'segundo_apellido',
                        'telefono_fijo',
                        'telefono_movil'
                    )->find($pariente->user_id);

                    if ($camposInforme->where('nombre_campo_bd', 'nombre_adulto_responsable')->count() > 0) {
                        $html .= '<td>'.($pariente->nombre(3)).'</td>';
                    }

                    if ($camposInforme->where('nombre_campo_bd', 'contacto_adulto_responsable')->count() > 0) {
                        if ($pariente->telefono_fijo) {
                            $html .= '<td>'.$pariente->telefono_fijo.'</td>';
                        } elseif ($pariente->telefono_movil) {
                            $html .= '<td>'.$pariente->telefono_movil.'</td>';
                        } else {
                            $html .= '<td>Sin información</td>';
                        }
                    }
                } else {
                    $html .= '<td> No Aplica</td>';
                    $html .= '<td> No Aplica</td>';
                }
            } else {
                $html .= '<td> No Aplica</td>';
                $html .= '<td> No Aplica</td>';
            }
        }

        if ($camposInforme->where('nombre_campo_bd', 'nombre_acudiente')->count() > 0) {
            if ($edad < $configuracion->limite_menor_edad) {
                $html .= '<td>'.($this->nombre_acudiente ? $this->nombre_acudiente : 'Sin información').'</td>';
            } else {
                $html .= '<td>No Aplica</td>';
            }
        }

        if ($camposInforme->where('nombre_campo_bd', 'telefono_acudiente')->count() > 0) {
            if ($edad < $configuracion->limite_menor_edad) {
                $html .= '<td>'.($this->telefono_acudiente ? $this->telefono_acudiente : 'Sin información').'</td>';
            } else {
                $html .= '<td>No Aplica</td>';
            }
        }

        // fecha nacimiento
        if ($camposInforme->where('nombre_campo_bd', 'fecha_nacimiento')->count() > 0) {
            $html .= '<td>'.($this->fecha_nacimiento ? $this->fecha_nacimiento : 'Sin información').'</td>';
        }

        // sexo
        if ($camposInforme->where('nombre_campo_bd', 'genero')->count() > 0) {
            $html .= '<td>'.($this->genero == 1 ? 'Femenino' : 'Masculino').'</td>';
        }

        // Ultimo reporte grupo
        if ($camposInforme->where('nombre_campo_bd', 'ultimo_reporte_grupo')->count() > 0) {
            $html .= '<td>'.(
                $this->ultimo_reporte_grupo
                ? Carbon::parse($this->ultimo_reporte_grupo)->format('Y-m-d')
                : 'Sin información'
            ).'</td>';
        }

        // Ultimo reporte reunion
        if ($camposInforme->where('nombre_campo_bd', 'ultimo_reporte_reunion')->count() > 0) {
            $html .= '<td>'.(
                $this->ultimo_reporte_reunion
                ? Carbon::parse($this->ultimo_reporte_reunion)->format('Y-m-d')
                : 'Sin información'
            ).'</td>';
        }

        // tipo vinculacion
        if ($camposInforme->where('nombre_campo_bd', 'tipo_vinculacion_id')->count() > 0) {
            $html .= '<td>'.($this->tipoVinculacion ? $this->tipoVinculacion->nombre : 'Sin información').'</td>';
        }

        // tipo asistente
        if ($camposInforme->where('nombre_campo_bd', 'tipo_asistente_id')->count() > 0) {
            $html .= '<td>'.($this->tipoUsuario ? $this->tipoUsuario->nombre : 'Sin información').'</td>';
        }

        // grupo al que pertenece
        if ($camposInforme->where('nombre_campo_bd', 'grupo_id')->count() > 0) {
            $grupo = $this
                ->gruposDondeAsiste()
                ->orderBy('grupo_id', 'desc')
                ->first();
            $html .= '<td>'.($grupo ? $grupo->nombre : 'Sin información').'</td>';
        }

        // sede
        if ($camposInforme->where('nombre_campo_bd', 'sede_id')->count() > 0) {
            $html .= '<td>'.($this->sede ? $this->sede->nombre : 'Sin información').'</td>';
        }

        // Fecha Creación
        if ($camposInforme->where('nombre_campo_bd', 'created_at')->count() > 0) {
            $html .= '<td>'.($this->created_at ? $this->created_at : 'Sin información').'</td>';
        }

        // Usuario Creación
        // Antes tambien tenia asistente_de_creacion_id pero ya quedo obsoleto porque se uniero la tabla user y la tabla asistentes
        if ($camposInforme->where('nombre_campo_bd', 'usuario_creacion_id')->count() > 0) {
            $html .= '<td>'.($this->usuarioCreacion ? $this->usuarioCreacion->nombre(3) : 'Formulario nuevos').'</td>';
        }

        // Recepcion Conectate
        if ($camposInforme->where('nombre_campo_bd', 'formulario_conectados')->count() > 0) {
            $html .= '<td>'.($this->formulario_conectados ? 'SI' : 'NO').'</td>';
        }

        // AQUI EMPIEZA EL CONSTRUCTOR DE LOS PASOS DE CRECIMIENTO
        foreach ($pasosCrecimientoSeleccionados as $paso) {
            $pasoActual = $this
                ->pasosCrecimiento()
                ->where('paso_crecimiento_id', '=', $paso->id)
                ->first();

            if ($pasoActual) {
                $html .= '<td>'.($pasoActual->pivot->fecha ? $pasoActual->pivot->fecha : 'Sin Fecha').'</td>';
                $html .= '<td>'.($pasoActual->pivot->estado ? $pasoActual->pivot->estado->nombre : 'Sin estado').'</td>';
                $html .= '<td>'.(
                    $pasoActual->pivot->detalle
                    ? preg_replace("[\n|\r|\n\r]", '', ucwords(mb_strtolower($pasoActual->pivot->detalle)))
                    : 'Sin detalle'
                ).'</td>';
            } else {
                $html .= '<td>Sin fecha</td>';
                $html .= '<td>Sin estado</td>';
                $html .= '<td>Sin detalle</td>';
            }
        }

        // AQUI EMPIEZA EL CONSTRUCTOR DE PASOS EXTRA
        foreach ($camposExtraSeleccionados as $campo) {
            $campoExtraUsuario = $this
                ->camposExtras()
                ->where('campo_extra_id', $campo->id)
                ->first();
            if ($campo->tipo_de_campo == 1) {
                $html .= '<td>'.($campoExtraUsuario ? $campoExtraUsuario->pivot->valor : 'Sin información').'</td>';
            }

            if ($campo->tipo_de_campo == 2) {
                $html .= '<td>'.($campoExtraUsuario ? $campoExtraUsuario->pivot->valor : 'Sin información').'</td>';
            }

            if ($campo->tipo_de_campo == 3) {
                if ($campoExtraUsuario) {
                    $json_opciones_campo = json_decode($campo->opciones_select);

                    foreach ($json_opciones_campo as $opcion) {
                        if ($opcion->value == $campoExtraUsuario->pivot->valor) {
                            $html .= '<td>'.$opcion->nombre.'</td>';
                            break;
                        }
                    }
                } else {
                    $html .= '<td>Sin información</td>';
                }
            }

            if ($campo->tipo_de_campo == 4) {
                $campo_usuario_opciones_seleccionadas = null;

                if (isset($campoExtraUsuario)) {
                    $campo_usuario_opciones_seleccionadas = json_decode($campoExtraUsuario->pivot->valor);
                }

                $campo_opciones_select = json_decode($campo->opciones_select);

                foreach ($campo_opciones_select as $opcion) {
                    if (
                        isset($campo_usuario_opciones_seleccionadas) &&
                        in_array($opcion->value, $campo_usuario_opciones_seleccionadas)
                    ) {
                        $html .= '<td>'.$opcion->nombre.'</td>';
                    } else {
                        $html .= '<td>'.'Sin información'.'</td>';
                    }
                }
            }
        }

        return $html;
    }

    public function cabezalTh($fila, $arrayCamposInfoPersonal = [], $arrayPasosCrecimiento = [], $arrayDatosCongregacionales = [], $arrayCamposExtra = [])
    {
        $htmlFila1 = '';
        $htmlFila2 = '';

        // / aqui se cmezcla el array de todos los campos seleccionados, tanto de los congregacionales como de la información personal
        $arrayTotalCamposSeleccionados = array_merge($arrayCamposInfoPersonal, $arrayDatosCongregacionales);

        $camposInforme = CampoInformeExcel::whereIn('campos_informe_excel.id', $arrayTotalCamposSeleccionados)
            ->orderBy('orden', 'asc')
            ->get();

        foreach ($camposInforme->pluck('nombre_campo_informe')->toArray() as $campo) {
            $htmlFila1 .= '<th><b>'.$campo.'</b></th>';
            $htmlFila2 .= '<th></th>';
        }

        // agrego los pasos de crecimiento al encabezado
        $pasosCrecimientoSeleccionados = PasoCrecimiento::whereIn('id', $arrayPasosCrecimiento)->get();
        foreach ($pasosCrecimientoSeleccionados as $paso) {
            $htmlFila1 .= '<th colspan="3"><b>'.$paso->nombre.'</b></th>';
            $htmlFila2 .= '<th><b>Fecha</b></th> <th><b>Estado</b></th> <th><b>Detalle</b></th>';
        }

        // agrego los campos extra al encabezado
        $camposExtraSeleccionados = CampoExtra::whereIn('id', $arrayCamposExtra)
            ->orderBy('id', 'asc')
            ->get();

        foreach ($camposExtraSeleccionados as $campo) {
            // array_push($arrayEncabezadoFila1, $campo->nombre);
            $colspan = 0;
            if ($campo->tipo_de_campo == 4) {
                $cantidad_opciones = $campo->opciones_select;
                $cantidad_opciones = json_decode($cantidad_opciones);

                foreach ($cantidad_opciones as $cantidad) {
                    $colspan++;
                    $htmlFila2 .= '<th><b>'.$cantidad->nombre.'</b></th>';
                }
                // $colspan = $colspan > 1 ? $colspan : 1;

            }

            $htmlFila1 .= '<th colspan="'.$colspan.'"><b>'.$campo->nombre.'</b></th>';
            $htmlFila2 .= $colspan == 0 ? '<th></th>' : '';
        }

        if ($fila == 2) {
            return $htmlFila2;
        } else {
            return $htmlFila1;
        }
    }

    public function obtenerRachaSemanalActual()
    {
        $tiempoConDiosHoy = $this
            ->tiemposConDios()
            ->where('fecha', Carbon::now()->format('Y-m-d'))
            ->count();

        $rachaSemanal = 0;

        if ($tiempoConDiosHoy > 0) {
            // Comienzo a calcular las secuencias
            $fechaFinRango = Carbon::now();
            $interrupcionSemana = false;
            do {
                $fechaInicioRango = $fechaFinRango->copy()->subDays(6); // Retroceder 6 días
                $historialSemana = $this
                    ->tiemposConDios()
                    ->whereBetween('fecha', [$fechaInicioRango->format('Y-m-d'), $fechaFinRango->format('Y-m-d')])
                    ->count();

                // Verificar si hay al menos un registro en la semana
                if ($historialSemana != 7) {
                    $interrupcionSemana = true;
                } else {
                    $rachaSemanal++;
                }

                $fechaFinRango->subDays(7); // Retroceder 7 días para el siguiente rango
            } while ($interrupcionSemana == false);
        }

        return $rachaSemanal;
    }

    public function rachaSemanalActual(): Collection
    {
        $hoy = Carbon::now();
        $lunes = $hoy->copy()->startOfWeek(); // Carbon::MONDAY_START para Laravel 11
        $domingo = $hoy->copy()->endOfWeek(); // Carbon::SUNDAY_END para Laravel 11

        $tiempos = $this->tiemposConDios()
            ->where('estado', 'completado')
            ->whereBetween('fecha', [$lunes, $domingo])
            ->orderBy('fecha')
            ->get();

        $diasSemana = collect([
            'Lunes' => $lunes->copy(),
            'Martes' => $lunes->copy()->addDay(),
            'Miércoles' => $lunes->copy()->addDays(2),
            'Jueves' => $lunes->copy()->addDays(3),
            'Viernes' => $lunes->copy()->addDays(4),
            'Sábado' => $lunes->copy()->addDays(5),
            'Domingo' => $domingo->copy(),
        ]);

        $rachaDiaria = $diasSemana->map(function ($dia) use ($tiempos) {
            $estado = $tiempos->contains(function ($tiempo) use ($dia) {
                return Carbon::parse($tiempo->fecha)->isSameDay($dia);
            });

            return [
                'dia' => $dia->dayOfWeekIso, // Mantener el objeto Carbon original
                'estado' => $estado,
                'nombreCorto' => $dia->isoFormat('ddd'),
            ];
        });

        return $rachaDiaria;
    }

    public function cantidadRachaSemanal(): int
    {
        $hoy = Carbon::now();
        $lunes = $hoy->copy()->startOfWeek(); // Carbon::MONDAY_START para Laravel 11
        $domingo = $hoy->copy()->endOfWeek(); // Carbon::SUNDAY_END para Laravel 11

        $tiempos = $this->tiemposConDios()
            ->where('estado', 'completado')
            ->whereBetween('fecha', [$lunes, $domingo])
            ->orderBy('fecha')
            ->get();

        $diasDeRacha = 0;
        $fechaActual = $hoy->copy(); // Clonamos $hoy para no modificarlo

        while ($fechaActual->gte($lunes)) { // Mientras la fecha actual sea mayor o igual al lunes
            $tieneTiempoConDios = $tiempos->contains(function ($tiempo) use ($fechaActual) {
                return Carbon::parse($tiempo->fecha)->isSameDay($fechaActual);
            });

            if ($tieneTiempoConDios) {
                $diasDeRacha++;
                $fechaActual->subDay(); // Restar un día
            } else {
                break; // Romper el ciclo si no hay TiempoConDios
            }

            if ($fechaActual->isSameDay($lunes)) {
                break; // Romper el ciclo si hemos llegado al lunes
            }
        }

        return $diasDeRacha;
    }

    public function cantidadRachaDiaria(): int
    {
        $hoy = Carbon::today();

        // 1. Verificamos si existe un registro para HOY.
        // La consulta ->exists() es muy rápida y devuelve solo true/false.
        $tieneRegistroHoy = $this->tiemposConDios()->where('estado', 'completado')->whereDate('fecha', $hoy)->exists();

        // --- LÓGICA DE RACHA POSITIVA (OPTIMIZADA) ---
        if ($tieneRegistroHoy) {
            $diasDeRacha = 1;
            $fechaAnterior = $hoy->copy()->subDay();

            // 2. Iteramos hacia atrás, haciendo una consulta ->exists() por día.
            // El bucle se detiene en cuanto un día no tenga registro.
            while ($this->tiemposConDios()->where('estado', 'completado')->whereDate('fecha', $fechaAnterior)->exists()) {
                $diasDeRacha++;
                $fechaAnterior->subDay();
            }

            return $diasDeRacha;
        } else {
            // 3. Buscamos la fecha del último registro.
            // La consulta ->max() también es muy eficiente.
            $ultimaFechaStr = $this->tiemposConDios()->where('estado', 'completado')->max('fecha');

            // Si el usuario nunca ha tenido un registro, su racha es 0.
            if (! $ultimaFechaStr) {
                return 0;
            }

            // Calculamos la diferencia de días entre hoy y su último registro.
            $ultimaFecha = Carbon::parse($ultimaFechaStr);
            $diasDeAusencia = $ultimaFecha->diffInDays($hoy);

            // Devolvemos el número de días de ausencia como un entero negativo.
            return -$diasDeAusencia;
        }
    }

    public function ultimaRuedaDeLaVida()
    {
        $ultima = $this->ruedasDeLaVida()->orderBy('fecha', 'desc')->first();

        return $ultima ? $ultima->fecha : 'Sin actividad';
    }

    // / conexiones con escuelas

    /**
     * Obtener todos los horarios de materia-periodo a los que el usuario (alumno) está inscrito.
     * Esta relación usa la tabla 'matricula_horario_materia_periodo' como pivote.
     */
    public function matriculas()
    {
        return $this->hasMany(Matricula::class, 'user_id');
    }

    /**
     * Los horarios de materia-periodo a los que el usuario está directamente matriculado.
     * Esto se puede obtener a través de la relación de matrículas.
     */
    public function horariosMatriculados(): BelongsToMany
    {
        // Esta relación ahora se define a través de la tabla 'matriculas'
        return $this->belongsToMany(HorarioMateriaPeriodo::class, 'matriculas', 'user_id', 'horario_materia_periodo_id')
            ->withTimestamps() // Timestamps de la tabla 'matriculas'
            ->withPivot(['id', 'periodo_id', 'pago_id', 'fecha_matricula', 'estado_matricula', 'valor_matricula', 'referencia_pago', 'valor_pagado', 'fecha_pago', 'metodo_pago']) // Todos los campos de 'matriculas' que quieras en el pivot
            ->as('detalles_matricula'); // Alias para el objeto pivot
    }

    /**
     * Obtener todos los reportes de asistencia registrados para este usuario (como alumno).
     */
    public function asistenciasRegistradas(): HasMany
    {
        //               NOMBRE DEL MODELO CAMBIADO AQUÍ 👇
        return $this->hasMany(ReporteAsistenciaEscuela::class, 'alumno_user_id');
    }

    // Los métodos contarAsistenciasEnHorario y contarInasistenciasEnHorario
    // usarán automáticamente la relación actualizada, así que no necesitan cambios internos.
    public function contarAsistenciasEnHorario(int $horarioMateriaPeriodoId): int
    {
        return $this->asistenciasRegistradas()
            ->where('horario_materia_periodo_id', $horarioMateriaPeriodoId)
            ->where('asistio', true)
            ->count();
    }

    public function contarInasistenciasEnHorario(int $horarioMateriaPeriodoId): int
    {
        return $this->asistenciasRegistradas()
            ->where('horario_materia_periodo_id', $horarioMateriaPeriodoId)
            ->where('asistio', false)
            ->count();
    }

    /**
     * Obtiene todos los registros de materias aprobadas/reprobadas para este usuario.
     */
    public function resultadosMaterias(): HasMany
    {
        return $this->hasMany(MateriaAprobadaUsuario::class, 'user_id');
    }

    // // aqui para la gestion de puntos de pago y cajas
    /**
     * Obtiene las cajas que este usuario tiene asignadas.
     */
    public function cajasAsignadas(): HasMany
    {
        return $this->hasMany(Caja::class, 'user_id');
    }

    /**
     * Obtiene los puntos de pago que este usuario administra (Encargado).
     */
    public function puntosDePagoEncargado(): HasMany
    {
        return $this->hasMany(PuntoDePago::class, 'encargado_id');
    }

    public function ultimaActividadTarea()
    {
        return $this->tareasConsolidacion()
            ->orderByPivot('fecha', 'desc')
            ->first();
    }

    public function bitacorasTipoUsuario(): HasMany
    {
        return $this->hasMany(BitacoraTipoUsuario::class);
    }

    public function bitacorasSede(): HasMany
    {
        return $this->hasMany(BitacoraSede::class);
    }

    public function versiculosDiariosLike(): BelongsToMany
    {
        return $this->belongsToMany(VersiculoDiario::class, 'versiculo_usuario_like', 'usuario_id', 'versiculo_diario_id')
            ->withTimestamps();
    }

    /**
     * Publicaciones creadas por el usuario.
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Publicaciones que le han gustado al usuario.
     */
    public function postLikes(): HasMany
    {
        return $this->hasMany(PostLike::class);
    }

    public function entidadRelacionada(): BelongsTo
    {
        return $this->belongsTo(EntidadRelacionada::class, 'entidad_relacionada_id');
    }

    /**
     * Planes de lectura bíblica creados por el usuario (autor).
     */
    public function planesLectoresCreados(): HasMany
    {
        return $this->hasMany(PlanLector::class, 'autor_id');
    }

    /**
     * Insignias obtenidas o en progreso por el usuario.
     */
    public function insignias(): BelongsToMany
    {
        return $this->belongsToMany(Insignia::class, 'insignia_user')
            ->withPivot(['progreso_actual', 'completada', 'obtenida_el'])
            ->withTimestamps();
    }

    /**
     * Transacciones de puntos (ganancias y gastos) del usuario.
     */
    public function transaccionesPuntos(): HasMany
    {
        return $this->hasMany(TransaccionPuntos::class, 'user_id');
    }

    /**
     * Órdenes / Solicitudes de canje del usuario en la tienda.
     */
    public function solicitudesCanje(): HasMany
    {
        return $this->hasMany(SolicitudCanje::class, 'user_id');
    }

    /**
     * Promueve al usuario a un nuevo Tipo de Usuario y actualiza sus roles jerárquicos
     * basándose en el puntaje. Evita degradar si el tipo objetivo tiene menor puntaje a menos que se fuerce.
     *
     * @param  bool  $forzar  Si es true, omite la validación de puntaje y aplica el cambio directamente.
     * @return bool True si fue actualizado/promovido, False si no se realizó ningún cambio.
     */
    public function promoverTipoUsuario(TipoUsuario|int $tipoUsuarioObjetivo, bool $forzar = false): bool
    {
        $tipoObjetivo = $tipoUsuarioObjetivo instanceof TipoUsuario
            ? $tipoUsuarioObjetivo
            : TipoUsuario::find($tipoUsuarioObjetivo);

        if (! $tipoObjetivo) {
            return false;
        }

        $puntajeActual = $this->tipoUsuario ? $this->tipoUsuario->puntaje : 0;
        $puntajeObjetivo = $tipoObjetivo->puntaje;

        if ($forzar || $puntajeActual <= $puntajeObjetivo) {
            \Illuminate\Support\Facades\Log::info("User::promoverTipoUsuario: Promoviendo usuario ID {$this->id} a TipoUsuario ID {$tipoObjetivo->id} (Puntaje actual: {$puntajeActual}, Objetivo: {$puntajeObjetivo}, Forzar: ".($forzar ? 'true' : 'false').')');

            DB::transaction(function () use ($tipoObjetivo) {
                $this->update(['tipo_usuario_id' => $tipoObjetivo->id]);
                $this->sincronizarRolDependiente($tipoObjetivo);
            });

            return true;
        }

        \Illuminate\Support\Facades\Log::info("User::promoverTipoUsuario: Usuario ID {$this->id} ya posee un puntaje mayor ({$puntajeActual}) que el objetivo ({$puntajeObjetivo}). No se realiza cambio.");

        return false;
    }

    /**
     * Sincroniza el rol dependiente del usuario asegurando que tenga única y exclusivamente
     * el rol dependiente asociado a su TipoUsuario actual, sin alterar sus roles independientes
     * ni desactivar innecesariamente su rol de trabajo activo.
     *
     * @param  TipoUsuario|int|null  $tipoUsuarioObjetivo  Tipo de usuario nuevo o null para usar el actual.
     */
    public function sincronizarRolDependiente(TipoUsuario|int|null $tipoUsuarioObjetivo = null): void
    {
        $tipoUsuario = $tipoUsuarioObjetivo instanceof TipoUsuario
            ? $tipoUsuarioObjetivo
            : ($tipoUsuarioObjetivo ? TipoUsuario::find($tipoUsuarioObjetivo) : $this->tipoUsuario);

        $nuevoRolDependienteId = $tipoUsuario?->id_rol_dependiente ? (int) $tipoUsuario->id_rol_dependiente : null;

        // 1. Obtener todos los roles dependientes actuales del usuario en model_has_roles
        // Consideramos dependientes aquellos con dependiente = true en el pivot o en la tabla roles
        $rolesDependientesActuales = $this->roles()
            ->where(function ($query) {
                $query->where('model_has_roles.dependiente', true)
                    ->orWhere('roles.dependiente', true);
            })
            ->get();

        // ¿El rol activo actual del usuario es alguno de los dependientes que vamos a remover?
        $teniaRolDependienteActivo = $rolesDependientesActuales->contains(function ($r) {
            return (bool) $r->pivot->activo;
        });

        // 2. Remover todos los roles dependientes anteriores que no coincidan con el nuevo rol
        foreach ($rolesDependientesActuales as $rolActual) {
            if ($rolActual->id !== $nuevoRolDependienteId) {
                $this->roles()->detach($rolActual->id);
            }
        }

        // 3. Si el nuevo TipoUsuario tiene un rol dependiente
        if ($nuevoRolDependienteId) {
            $rolExiste = Role::find($nuevoRolDependienteId);
            if ($rolExiste) {
                $yaLoTiene = $this->roles()->where('roles.id', $nuevoRolDependienteId)->first();
                $cantidadActivosRestantes = $this->roles()->where('model_has_roles.activo', true)->count();

                // Si el rol que estaba activo era el dependiente saliente, o si no le queda ningún rol activo:
                $debeSerActivo = $teniaRolDependienteActivo || ($cantidadActivosRestantes < 1);

                if (! $yaLoTiene) {
                    $this->roles()->attach($nuevoRolDependienteId, [
                        'activo' => $debeSerActivo,
                        'dependiente' => true,
                        'model_type' => $this->getMorphClass(),
                    ]);
                } else {
                    $this->roles()->updateExistingPivot($nuevoRolDependienteId, [
                        'dependiente' => true,
                        'activo' => $yaLoTiene->pivot->activo || $debeSerActivo,
                    ]);
                }
            }
        } else {
            // Si el nuevo TipoUsuario no tiene rol dependiente y el que se quitó era el activo,
            // activar el primer rol independiente restante si existe para que no quede sin rol activo
            if ($teniaRolDependienteActivo && $this->roles()->where('model_has_roles.activo', true)->count() < 1) {
                $primerRol = $this->roles()->first();
                if ($primerRol) {
                    $this->roles()->updateExistingPivot($primerRol->id, ['activo' => true]);
                }
            }
        }

        // 4. Limpiar caché de permisos de Spatie y del rol activo en memoria
        $this->rolActivoCache = null;
        $this->rolActivoConsultado = false;
        $this->unsetRelation('rolActivo');
        $this->unsetRelation('roles');
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
