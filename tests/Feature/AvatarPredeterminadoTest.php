<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarPredeterminadoTest extends TestCase
{
    public function test_reparte_los_avatares_de_cada_genero_de_forma_estable(): void
    {
        foreach ([0 => 'hombre', 1 => 'mujer'] as $genero => $tipo) {
            $urls = [];

            for ($id = 1; $id <= 20; $id++) {
                $atributos = ['id' => $id, 'genero' => $genero, 'foto' => null];
                $usuario = new User($atributos);

                $urls[] = $usuario->foto_url;
                $this->assertSame($usuario->foto_url, (new User($atributos))->foto_url);
            }

            $this->assertEqualsCanonicalizing([
                "/global_media/personas/avatar-{$tipo}-1.png",
                "/global_media/personas/avatar-{$tipo}-2.png",
            ], array_unique($urls));
        }
    }

    public function test_reutiliza_el_mismo_avatar_para_fotos_anteriores_o_ausentes(): void
    {
        Storage::fake(config('filesystems.default'));
        $usuario = new User(['id' => 42, 'genero' => 1]);
        $predeterminada = $usuario->foto_url;

        foreach (['', 'default-m.png', 'default-f.png', 'archivo-ausente.png'] as $foto) {
            $usuario->foto = $foto;

            $this->assertFalse($usuario->tieneFoto());
            $this->assertSame($predeterminada, $usuario->foto_url);
        }
    }

    public function test_la_foto_personal_existente_tiene_prioridad(): void
    {
        Storage::fake(config('filesystems.default'));
        $ruta = 'img/usuario/fotos/foto-personal.png';
        Storage::put($ruta, 'imagen');
        $usuario = new User(['id' => 42, 'genero' => 1, 'foto' => 'foto-personal.png']);

        $this->assertTrue($usuario->tieneFoto());
        $this->assertSame(tenant_asset($ruta), $usuario->foto_url);
    }
}
