<?php

namespace Database\Seeders;

use App\Services\PermisosCuentaInicial;
use Illuminate\Database\Seeder;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AgregarPermisoGestionNotificacionesSeeder extends Seeder
{
    public function run(): void
    {
        $connection = Permission::resolveConnection();
        if ($connection->getName() !== 'tenant') {
            throw new LogicException('El permiso de Notificaciones se instala en una iglesia.');
        }

        $connection->transaction(function (): void {
            $permiso = Permission::query()->firstOrCreate(
                ['name' => PermisosCuentaInicial::NOTIFICACIONES, 'guard_name' => 'web'],
                ['titulo' => 'subitem_notificaciones', 'descripcion' => 'Administrar tipos de notificaciones.'],
            );

            $roles = Role::query()->where('guard_name', 'web')->whereIn('name', [
                PermisosCuentaInicial::SUPERADMINISTRADOR,
                'Super Administrador',
                'Súper Administrador',
                'Super Administrador Prueba',
            ])->get();

            foreach ($roles as $rol) {
                $rol->givePermissionTo($permiso);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
