<?php

namespace Database\Seeders;

use App\Policies\RuedaDeLaVidaPolicy;
use App\Services\PermisosCuentaInicial;
use Illuminate\Database\Seeder;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AgregarPermisoGestionRuedaDeLaVidaSeeder extends Seeder
{
    public function run(): void
    {
        $connection = Permission::resolveConnection();
        if ($connection->getName() !== 'tenant') {
            throw new LogicException('El permiso de Rueda de la Vida se instala en una iglesia.');
        }

        $connection->transaction(function (): void {
            $permiso = Permission::query()->firstOrCreate(
                ['name' => RuedaDeLaVidaPolicy::PERMISO_ADMINISTRAR, 'guard_name' => 'web'],
                [
                    'titulo' => 'gestionar_rueda_de_la_vida',
                    'descripcion' => 'Permite administrar las áreas, preguntas y configuración de la Rueda de la Vida.',
                ],
            );

            $roles = Role::query()->where('guard_name', 'web')->whereIn('name', [
                PermisosCuentaInicial::SUPERADMINISTRADOR,
                'Super Administrador Prueba',
                'Super Administrador',
                'Súper Administrador',
            ])->get();

            foreach ($roles as $rol) {
                $rol->givePermissionTo($permiso);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
