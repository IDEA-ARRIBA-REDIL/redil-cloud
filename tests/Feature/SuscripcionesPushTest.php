<?php

namespace Tests\Feature;

use App\Http\Middleware\RevisarSuspensionTenant;
use App\Models\PushSubscription;
use App\Models\User;
use GuzzleHttp\Psr7\Request;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\SubscriptionInterface;
use Minishlink\WebPush\WebPush;
use NotificationChannels\WebPush\WebPushChannel;
use PHPUnit\Framework\Attributes\DataProvider;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Tests\TestCase;

class SuscripcionesPushTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'push_pruebas',
            'database.connections.push_pruebas' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]);
        $this->withoutMiddleware([
            InitializeTenancyByDomain::class,
            PreventAccessFromCentralDomains::class,
            RevisarSuspensionTenant::class,
        ]);

        (require database_path('migrations/tenant/2026_04_23_000000_create_push_subscriptions_table.php'))->up();
    }

    public function test_registra_actualiza_y_elimina_la_suscripcion_del_usuario_actual(): void
    {
        $primero = User::factory()->make(['id' => 80]);
        $segundo = User::factory()->make(['id' => 81]);
        $datos = $this->datosSuscripcion('https://fcm.googleapis.com/fcm/send/prueba');

        $this->actingAs($primero)->postJson('/push-subscriptions', $datos)
            ->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint' => $datos['endpoint'],
            'subscribable_id' => 80,
            'content_encoding' => 'aes128gcm',
        ]);

        $datos['keys']['auth'] = str_repeat('c', 22);
        $this->actingAs($segundo)->postJson('/push-subscriptions', $datos)->assertOk();
        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint' => $datos['endpoint'],
            'subscribable_id' => 81,
            'auth_token' => $datos['keys']['auth'],
        ]);

        $this->actingAs($primero)->deleteJson('/push-subscriptions', ['endpoint' => $datos['endpoint']])->assertOk();
        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->actingAs($segundo)->deleteJson('/push-subscriptions', ['endpoint' => $datos['endpoint']])->assertOk();
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_exige_cuenta_autenticada_y_verificada(): void
    {
        $datos = $this->datosSuscripcion('https://web.push.apple.com/prueba');

        $this->postJson('/push-subscriptions', $datos)->assertUnauthorized();
        $this->actingAs(User::factory()->unverified()->make(['id' => 80]))
            ->postJson('/push-subscriptions', $datos)->assertForbidden();
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_desactivar_un_dispositivo_conserva_los_demas_y_permite_reactivarlo(): void
    {
        $usuario = User::factory()->make(['id' => 82]);
        $actual = $this->datosSuscripcion('https://fcm.googleapis.com/fcm/send/dispositivo-actual');
        $otro = $this->datosSuscripcion('https://web.push.apple.com/otro-dispositivo');

        $this->actingAs($usuario)->postJson('/push-subscriptions', $actual)->assertOk();
        $this->postJson('/push-subscriptions', $otro)->assertOk();
        $this->deleteJson('/push-subscriptions', ['endpoint' => $actual['endpoint']])
            ->assertOk()->assertJsonPath('success', true);
        $this->deleteJson('/push-subscriptions', ['endpoint' => $actual['endpoint']])->assertOk();
        $this->assertDatabaseMissing('push_subscriptions', ['endpoint' => $actual['endpoint']]);
        $this->assertDatabaseHas('push_subscriptions', ['endpoint' => $otro['endpoint'], 'subscribable_id' => 82]);

        $this->postJson('/push-subscriptions', $actual)->assertOk();
        $this->assertDatabaseCount('push_subscriptions', 2);
    }

    public function test_rechaza_destinos_no_admitidos_y_claves_invalidas(): void
    {
        $this->actingAs(User::factory()->make(['id' => 80]));

        foreach (['https://invalid.example/prueba', 'http://web.push.apple.com/prueba', 'https://fcm.googleapis.com:444/prueba'] as $endpoint) {
            $this->postJson('/push-subscriptions', $this->datosSuscripcion($endpoint))
                ->assertUnprocessable()->assertJsonValidationErrors('endpoint');
        }

        $datos = $this->datosSuscripcion('https://web.push.apple.com/prueba');
        $datos['keys']['p256dh'] = 'invalida';
        $datos['keys']['auth'] = ['invalida'];
        $this->postJson('/push-subscriptions', $datos)
            ->assertUnprocessable()->assertJsonValidationErrors(['keys.p256dh', 'keys.auth']);
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_el_canal_excluye_destinos_antiguos_no_admitidos(): void
    {
        $usuario = User::factory()->make(['id' => 80]);
        $usuario->pushSubscriptions()->create(['endpoint' => 'https://invalid.example/anterior']);
        $usuario->pushSubscriptions()->create(['endpoint' => 'https://web.push.apple.com/prueba']);

        $this->assertSame(
            ['https://web.push.apple.com/prueba'],
            $usuario->routeNotificationFor('WebPush')->pluck('endpoint')->all(),
        );
        $this->assertSame(2, PushSubscription::query()->count());
    }

    public function test_limita_intentos_por_cuenta(): void
    {
        $datos = $this->datosSuscripcion('https://web.push.apple.com/prueba');
        $this->actingAs(User::factory()->make(['id' => 80]));

        for ($intento = 0; $intento < 30; $intento++) {
            $this->postJson('/push-subscriptions', $datos)->assertOk();
        }

        $this->postJson('/push-subscriptions', $datos)->assertTooManyRequests();
        $this->actingAs(User::factory()->make(['id' => 81]))
            ->postJson('/push-subscriptions', $datos)->assertOk();
        $this->assertDatabaseCount('push_subscriptions', 1);
    }

    public function test_el_comando_exige_una_iglesia_y_un_correo(): void
    {
        $this->artisan('notify:test-push', ['--email' => 'persona@example.test'])
            ->assertExitCode(2);
    }

    #[DataProvider('respuestasDelProveedor')]
    public function test_el_comando_reporta_el_resultado_real_del_proveedor(bool $aceptado): void
    {
        config([
            'database.connections.central' => config('database.connections.push_pruebas'),
            'tenancy.bootstrappers' => [],
            'webpush.vapid.public_key' => 'clave-publica-simulada',
            'webpush.vapid.private_key' => 'clave-privada-simulada',
        ]);
        Schema::connection('central')->create('tenants', function (Blueprint $tabla): void {
            $tabla->string('id')->primary();
            $tabla->json('data')->nullable();
        });
        DB::connection('central')->table('tenants')->insert(['id' => 'iglesia-prueba', 'data' => '{}']);
        Schema::create('users', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->string('email');
            $tabla->boolean('activo');
            $tabla->timestamp('email_verified_at');
            $tabla->softDeletes();
        });
        DB::table('users')->insert([
            'id' => 82, 'email' => 'persona@example.test', 'activo' => true, 'email_verified_at' => now(),
        ]);
        $endpoint = 'https://web.push.apple.com/prueba';
        User::findOrFail(82)->pushSubscriptions()->create([
            'endpoint' => $endpoint,
            'public_key' => 'publica',
            'auth_token' => 'token',
            'content_encoding' => 'aes128gcm',
        ]);

        $webPush = $this->mock(WebPush::class);
        $this->app->when(WebPushChannel::class)->needs(WebPush::class)->give(fn () => $webPush);
        $webPush->shouldReceive('queueNotification')->once()
            ->withArgs(function (SubscriptionInterface $suscripcion, string $json) use ($endpoint): bool {
                $datos = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

                return tenant('id') === 'iglesia-prueba' && $suscripcion->getEndpoint() === $endpoint
                    && $datos['title'] === 'Prueba push de REDIL' && $datos['data']['url'] === '/notificaciones';
            });
        $webPush->shouldReceive('flush')->once()->andReturnUsing(function () use ($endpoint, $aceptado): \Generator {
            yield new MessageSentReport(new Request('POST', $endpoint), success: $aceptado);
        });

        $this->artisan('notify:test-push', ['--tenant' => 'iglesia-prueba', '--email' => 'persona@example.test'])
            ->expectsOutputToContain($aceptado ? 'Aceptado por el proveedor en 1 de 1' : 'El proveedor no aceptó el aviso')
            ->assertExitCode($aceptado ? 0 : 1);
        $this->assertNull(tenant());
    }

    public static function respuestasDelProveedor(): array
    {
        return ['aceptado' => [true], 'rechazado' => [false]];
    }

    private function datosSuscripcion(string $endpoint): array
    {
        return [
            'endpoint' => $endpoint,
            'keys' => ['p256dh' => str_repeat('a', 87), 'auth' => str_repeat('b', 22)],
        ];
    }
}
