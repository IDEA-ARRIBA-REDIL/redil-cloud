<?php

namespace Database\Seeders\Tenant;

use Database\Seeders\TipoNotificacionSeeder as CatalogoTiposNotificacionSeeder;
use Illuminate\Database\Seeder;

class TipoNotificacionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CatalogoTiposNotificacionSeeder::class);
    }
}
