<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $permiso = Permission::firstOrCreate(
            ['name' => 'reuniones.subitem_plantillas_reunion'],
            [
                'titulo' => 'subitem_plantillas_reunion',
                'descripcion' => 'Gestionar plantillas de estructura y servicios de reuniones',
                'guard_name' => 'web',
            ]
        );

        $superAdmin = Role::where('name', 'Super Admin')->first();
        if ($superAdmin && ! $superAdmin->hasPermissionTo($permiso->name)) {
            $superAdmin->givePermissionTo($permiso);
        }
    }

    public function down(): void
    {
        $permiso = Permission::where('name', 'reuniones.subitem_plantillas_reunion')->first();
        if ($permiso) {
            $permiso->delete();
        }
    }
};
