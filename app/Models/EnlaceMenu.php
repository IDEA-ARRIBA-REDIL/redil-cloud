<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class EnlaceMenu extends Model
{
    /** @use HasFactory<\Database\Factories\EnlaceMenuFactory> */
    use HasFactory;

    public const TODOS = 'todos';

    public const ROLES = 'roles';

    protected $table = 'enlaces_menu';

    protected $fillable = ['nombre', 'icono', 'url', 'orden', 'activo', 'visibilidad'];

    protected function casts(): array
    {
        return ['orden' => 'integer', 'activo' => 'boolean'];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'enlace_menu_rol', 'enlace_menu_id', 'rol_id');
    }

    public function scopeVisiblesParaRol(Builder $query, ?Role $rolActivo): Builder
    {
        return $query->where('activo', true)->where(function (Builder $visibilidad) use ($rolActivo): void {
            $visibilidad->where('visibilidad', self::TODOS);

            if ($rolActivo !== null) {
                $visibilidad->orWhere(function (Builder $restringidos) use ($rolActivo): void {
                    $restringidos->where('visibilidad', self::ROLES)->whereRelation('roles', 'roles.id', $rolActivo->getKey());
                });
            }
        });
    }
}
