<?php

use App\Http\Controllers\VistaPreviaCorreoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Central Web Routes
|--------------------------------------------------------------------------
|
| Rutas centrales para el dominio principal (redilcloud.com).
| Se registran bajo cada dominio central definido en config/tenancy.php
| para que el middleware de tenancy las reconozca y no las bloquee.
|
*/

$domains = config('tenancy.central_domains');

if (app()->environment('local')) {
    $domains[] = env('CENTRAL_DOMAIN', 'redilcloud').':8000';
    $domains[] = '127.0.0.1:8000';
    $domains[] = 'localhost:8000';
}

$domains = array_values(array_unique(array_filter($domains)));

foreach ($domains as $index => $domain) {
    // Solo el primer dominio conservará el nombre principal ('central.'), los demás tendrán un sufijo para evitar choque en la caché.
    $nombreGrupo = $index === 0 ? 'central.' : 'central'.$index.'.';

    Route::domain($domain)->name($nombreGrupo)->group(function () {

        Route::get('/', function () {
            return view('landing');
        })->name('landing');

        // Registro de clientes / onboarding
        Route::get('/registro', App\Livewire\Central\RegistroIglesia::class)->name('registro');
        Route::get('/activar-cuenta', App\Livewire\Central\ActivarCuentaTenant::class)->name('activar-cuenta');

        // Redirección amigable por si escriben /login en el dominio central
        Route::get('/login', function () {
            return redirect('/admin/login');
        });

    });
}

// Panel de Administración Central accesible bajo /admin/* tanto en dominios centrales como en dominios de inquilinos
Route::name('central.')->group(function () {
    // Autenticación de Super Admins
    Route::get('/admin/login', App\Livewire\Central\Auth\AdminLogin::class)->name('admin.login');

    // Panel Privado de Super Admins (Protegido por guard admin y suspensión)
    Route::middleware([\App\Http\Middleware\RevisarSuspensionAdmin::class, 'auth:admin'])->group(function () {
        Route::get('/admin/invitaciones', App\Livewire\Central\GestionarInvitaciones::class)->name('admin.invitaciones');
        Route::get('/admin/dashboard', App\Livewire\Central\AdminDashboard::class)->name('admin.dashboard');
        Route::get('/admin/tenants/{tenant}', App\Livewire\Central\DetalleTenant::class)->name('admin.tenants.detalle');
        Route::get('/admin/tenants/{tenant}/marca-blanca', App\Livewire\Central\MarcaBlancaTenant::class)->name('admin.tenants.marca-blanca');
        Route::get('/admin/super-admins', App\Livewire\Central\GestionarSuperAdmins::class)->name('admin.super-admins');
        Route::get('/admin/planes', App\Livewire\Central\GestionarPlanes::class)->name('admin.planes');
        Route::get('/admin/login-predeterminado', App\Livewire\Central\LoginPredeterminado::class)->name('admin.login-predeterminado');

        Route::post('/admin/logout', function () {

            \Illuminate\Support\Facades\Auth::guard('admin')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect('/admin/login');
        })->name('admin.logout');
    });
});

if (app()->isLocal()) {
    Route::get('/{vistaCorreo}', VistaPreviaCorreoController::class)
        ->whereIn('vistaCorreo', VistaPreviaCorreoController::VISTAS);
}
