<?php

namespace Database\Seeders;

use App\Services\MenuPrincipal;
use App\Services\PermisosCuentaInicial;
use Illuminate\Database\Seeder;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AgregarPermisoGestionMenuPrincipalSeeder extends Seeder
{
    public function run(): void
    {
        $connection = Permission::resolveConnection();
        if ($connection->getName() !== 'tenant') {
            throw new LogicException('El permiso de Personalización del menú se instala en una iglesia.');
        }

        $connection->transaction(function (): void {
            $permiso = Permission::query()->firstOrCreate(
                ['name' => MenuPrincipal::PERMISO, 'guard_name' => 'web'],
                ['titulo' => 'subitem_menu_principal', 'descripcion' => 'Administrar el menú principal y sus enlaces propios.'],
            );

            $roles = Role::query()->where('guard_name', 'web')->whereIn('name', [
                PermisosCuentaInicial::ADMINISTRADOR,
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
