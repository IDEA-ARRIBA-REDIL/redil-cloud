<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Sonda de verificación de ZonaPagos (obligatoria para PSE / ACH: cada 5 minutos sin solapamiento)
Schedule::command('pagos:verificar-zonapagos')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('pagos:verificar-bepay')->everyFiveMinutes()->withoutOverlapping();

Schedule::command('reportes:notificar-pendientes')->everyThirtyMinutes();

// Evalúa cada minuto la programación configurada por cada iglesia para los avisos de cumpleaños.
Schedule::command('notificaciones:cumpleanos --programado')
    ->everyMinute()
    ->timezone('America/Bogota')
    ->withoutOverlapping();

Schedule::command('licenses:check-expiry')->dailyAt('01:00')->withoutOverlapping()->onOneServer();

// Sincronización del árbol jerárquico de grupos (cada noche a las 02:00 AM)
Schedule::command('grupos:sincronizar-jerarquia')->dailyAt('02:00')->withoutOverlapping();

// Procesamiento de cola de trabajos en segundo plano (Megainformes, correos, etc.)
Schedule::command('queue:work --stop-when-empty --tries=2')->everyMinute()->withoutOverlapping();
