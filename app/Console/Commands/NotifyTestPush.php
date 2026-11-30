<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\User;
use App\Notifications\NotificacionGeneral;
use Illuminate\Console\Command;
use Illuminate\Events\Dispatcher;
use NotificationChannels\WebPush\Events\NotificationSent;
use NotificationChannels\WebPush\ReportHandler;
use NotificationChannels\WebPush\WebPushChannel;
use Throwable;

class NotifyTestPush extends Command
{
    protected $signature = 'notify:test-push
        {--tenant= : ID de la iglesia}
        {--email= : Correo exacto de la cuenta}';

    protected $description = 'Envía un aviso push de prueba a los dispositivos suscritos de una cuenta';

    public function handle(): int
    {
        $tenantId = trim((string) $this->option('tenant'));
        $email = trim((string) $this->option('email'));

        if ($tenantId === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Indica --tenant con el ID de la iglesia y --email con el correo de tu cuenta.');

            return self::INVALID;
        }

        $tenant = Tenant::query()->find($tenantId);
        if (! $tenant) {
            $this->error('No se encontró la iglesia indicada.');

            return self::FAILURE;
        }

        return $tenant->run(fn (): int => $this->probarEnvio($email));
    }

    private function probarEnvio(string $email): int
    {
        $usuario = User::query()->where('email', $email)->where('activo', true)->first();
        if (! $usuario || ! $usuario->hasVerifiedEmail()) {
            $this->error('No se encontró una cuenta activa con ese correo verificado en esta iglesia.');

            return self::FAILURE;
        }

        if (blank(config('webpush.vapid.public_key')) || blank(config('webpush.vapid.private_key'))) {
            $this->error('Falta configurar VAPID_PUBLIC_KEY o VAPID_PRIVATE_KEY en este entorno.');

            return self::FAILURE;
        }

        $cantidad = $usuario->routeNotificationForWebPush()->count();
        if ($cantidad === 0) {
            $this->error($usuario->pushSubscriptions->isEmpty()
                ? 'La cuenta no tiene suscripciones push registradas. Abre la PWA y activa las alertas en la campana.'
                : 'La cuenta tiene suscripciones guardadas, pero ninguna corresponde a un proveedor push admitido.');

            return self::FAILURE;
        }

        $aceptados = 0;
        $eventos = new Dispatcher;
        $eventos->listen(NotificationSent::class, function () use (&$aceptados): void {
            $aceptados++;
        });

        try {
            $canal = app()->makeWith(WebPushChannel::class, ['reportHandler' => new ReportHandler($eventos)]);
            $canal->send($usuario, new NotificacionGeneral([
                'titulo' => 'Prueba push de REDIL',
                'mensaje' => 'Si ves este aviso, las alertas funcionan en este dispositivo.',
                'url' => '/notificaciones',
            ], [WebPushChannel::class]));
        } catch (Throwable $error) {
            $this->error('Falló el envío Web Push ('.class_basename($error).'). Revisa la configuración VAPID y la conexión a los proveedores push.');

            return self::FAILURE;
        }

        if ($aceptados === 0) {
            $this->error("El proveedor no aceptó el aviso en ninguna de las {$cantidad} suscripciones.");

            return self::FAILURE;
        }

        $this->info("Aceptado por el proveedor en {$aceptados} de {$cantidad} suscripciones. Comprueba la alerta en el teléfono.");

        return self::SUCCESS;
    }
}
