<?php

namespace App\Livewire\RolesPrivilegios;

use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class EditarPermisos extends Component
{
    public function boot(): void
    {
        abort_unless(auth()->user()?->roles()->wherePivot('activo', true)
            ->whereHas('permissions', fn ($query) => $query->where('name', 'configuraciones.subitem_roles'))->exists(), 403);
    }

    public $role;

    public $rolActivo;

    public $search = '';

    public function mount(Role $role)
    {
        $this->role = $role;
        $this->rolActivo = auth()->user()->roles()->wherePivot('activo', true)->first();
    }

    public function togglePermiso(string $permisoName, bool $estado): void
    {
        $permiso = Permission::query()
            ->where('guard_name', $this->role->guard_name)
            ->where('name', $permisoName)
            ->firstOrFail();

        if ($estado) {
            $this->role->givePermissionTo($permiso);
        } else {
            $this->role->revokePermissionTo($permiso);
        }
        // Refrescamos los permisos en memoria del objeto role para que la vista refleje el cambio
        $this->role->unsetRelation('permissions');
        // Limpiamos el caché de permisos de Spatie para que los cambios se apliquen de inmediato
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * 1. Activa todos los permisos de un bloque para el rol actual.
     *
     * @param  array<string>  $permisoNames
     */
    public function activarTodosBloque(array $permisoNames): void
    {
        if (empty($permisoNames)) {
            return;
        }

        $permisos = Permission::query()
            ->where('guard_name', $this->role->guard_name)
            ->whereIn('name', $permisoNames)
            ->get();

        abort_unless($permisos->count() === count(array_unique($permisoNames)), 404);
        $this->role->givePermissionTo($permisos);

        // 2. Refrescar la relación de permisos en memoria
        $this->role->unsetRelation('permissions');

        // 3. Limpiar la caché de permisos de Spatie
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * 2. Desactiva todos los permisos de un bloque para el rol actual.
     *
     * @param  array<string>  $permisoNames
     */
    public function desactivarTodosBloque(array $permisoNames): void
    {
        if (empty($permisoNames)) {
            return;
        }

        // 1. Revocar los permisos del bloque al rol
        $this->role->revokePermissionTo($permisoNames);

        // 2. Refrescar la relación de permisos en memoria
        $this->role->unsetRelation('permissions');

        // 3. Limpiar la caché de permisos de Spatie
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function bloquesDePermisos()
    {
        $items = [
            'Personas' => 'personas.',
            'Grupos' => 'grupos.',
            'Reportes grupos' => 'reportes_grupos.',
            'Reuniones' => 'reuniones.',
            'Reporte reuniones' => 'reporte_reuniones.',
            'Sedes' => 'sedes.',
            'Ingresos' => 'ingresos.',
            'Informes' => 'informes.',
            'Temas' => 'temas.',
            'Iglesia' => 'iglesia.',
            'Actividades' => 'actividades.',
            'Novedades' => 'novedades.',
            'Puntos de pago' => 'pdp.',
            'Peticiones' => 'peticiones.',
            'Padres' => 'padres.',
            'Escuelas' => 'escuelas.',
            'Familiar' => 'familiar.',
            'Tiempo con Dios' => 'tiempo_con_dios.',
            'Dashboard' => 'dashboard.',
            'Administracion' => 'administracion.',
            'Consolidación' => 'consolidacion.',
            'Consejería' => 'consejeria.',
            'Cursos' => 'cursos.',
            'Versiculos' => 'versiculos.',
            'Publicaciones' => 'posts.',
            'Iglesia Infantil' => 'iglesia_infantil.',
            'Rueda de la vida' => 'rueda_de_la_vida.',
            'Planes Lectores' => 'planes_lectores.',
            'Hitos' => 'hitos.',
        ];
        foreach ($items as $nombre => $etiqueta) {
            $item = new \stdClass;
            $item->nombre = $nombre;
            $item->etiqueta = $etiqueta;
            $bloques[] = $item;
        }

        return $bloques;
    }

    public function render()
    {
        $checkboxes = [];
        $bloques = $this->bloquesDePermisos();
        // Limpiamos y preparamos el término de búsqueda
        $search = trim($this->search);
        foreach ($bloques as $bloque) {
            $permisos = Permission::where('guard_name', $this->role->guard_name)
                ->whereRaw(
                    "translate(name,'áéíóúÁÉÍÓÚäëïöüÄËÏÖÜ','aeiouAEIOUaeiouAEIOU') ILIKE '%".$bloque->etiqueta."%'"
                )->get();
            if ($permisos->isEmpty()) {
                continue;
            }
            // Lógica de filtrado
            $mostrarBloque = false;
            $permisosFiltrados = $permisos;
            if (empty($search)) {
                $mostrarBloque = true;
            } else {
                if (stripos($bloque->nombre, $search) !== false) {
                    $mostrarBloque = true;
                } else {
                    $permisosFiltrados = $permisos->filter(function ($permiso) use ($search) {
                        return stripos(str_replace('_', ' ', $permiso->titulo), $search) !== false;
                    });
                    if ($permisosFiltrados->isNotEmpty()) {
                        $mostrarBloque = true;
                    }
                }
            }
            if ($mostrarBloque) {
                $item = new \stdClass;
                $item->bloque = $bloque;
                $item->permisos = $permisosFiltrados;
                $checkboxes[] = $item;
            }
        }
        // Permisos huérfanos que no encajan en ningún bloque
        $permisosHuerfanos = Permission::where('guard_name', $this->role->guard_name);
        foreach ($bloques as $b) {
            $permisosHuerfanos->where('name', 'NOT ILIKE', '%'.$b->etiqueta.'%');
        }
        $huerfanos = $permisosHuerfanos->get();
        if ($huerfanos->isNotEmpty()) {
            $item = new \stdClass;
            $item->bloque = (object) ['nombre' => 'Otros Permisos'];
            $item->permisos = $huerfanos;
            if (! empty($search)) {
                $item->permisos = $huerfanos->filter(function ($p) use ($search) {
                    return stripos(str_replace('_', ' ', $p->titulo), $search) !== false;
                });
            }
            if ($item->permisos->isNotEmpty()) {
                $checkboxes[] = $item;
            }
        }

        $this->role->loadMissing('permissions');
        $this->rolActivo?->loadMissing('permissions');

        $rolePermissionIds = $this->role->permissions->pluck('id')->flip()->toArray();
        $rolActivoPermissionIds = $this->rolActivo ? $this->rolActivo->permissions->pluck('id')->flip()->toArray() : [];

        return view('livewire.roles-privilegios.editar-permisos', [
            'bloquesPermisos' => $checkboxes,
            'rolePermissionIds' => $rolePermissionIds,
            'rolActivoPermissionIds' => $rolActivoPermissionIds,
        ]);
    }
}
