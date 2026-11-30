<?php

namespace App\Services;

use App\Helpers\Helpers;
use App\Models\EnlaceMenu;
use App\Models\FormularioUsuario;
use App\Models\Iglesia;
use App\Models\PersonalizacionMenu;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class MenuPrincipal
{
    public const PERMISO = 'configuraciones.subitem_menu_principal';

    public const ORDEN_MAXIMO = 1000000;

    public const ICONOS = [
        'ti-smart-home' => 'Inicio',
        'ti-users' => 'Personas',
        'ti-users-group' => 'Mi grupo',
        'ti-heart-handshake' => 'Acompañamiento',
        'ti-messages' => 'Conversación',
        'ti-home-heart' => 'Familias',
        'ti-bell' => 'Notificaciones',
        'ti-circle-dashed-check' => 'Seguimiento',
        'ti-pray' => 'Oración',
        'ti-notes' => 'Peticiones',
        'ti-atom-2' => 'Grupos',
        'ti-building-church' => 'Iglesia',
        'ti-baby-carriage' => 'Infantil',
        'ti-school' => 'Escuelas',
        'ti-device-laptop' => 'Cursos',
        'ti-building' => 'Sedes',
        'ti-calendar-star' => 'Actividades',
        'ti-building-store' => 'Puntos de pago',
        'ti-cash-banknote' => 'Finanzas',
        'ti-blockquote' => 'Temas',
        'ti-bible' => 'Biblia',
        'ti-cards' => 'Publicaciones',
        'ti-album' => 'Hitos',
        'ti-book' => 'Lectura',
        'ti-shopping-bag' => 'Tienda',
        'ti-report' => 'Informes',
        'ti-settings' => 'Configuración',
        'ti-logout-2' => 'Cerrar sesión',
        'ti-link' => 'Enlace',
        'ti-world' => 'Sitio web',
        'ti-coin' => 'Donaciones',
        'ti-credit-card' => 'Pagos',
        'ti-map-pin' => 'Ubicación',
        'ti-brand-whatsapp' => 'WhatsApp',
        'ti-brand-youtube' => 'YouTube',
        'ti-brand-instagram' => 'Instagram',
    ];

    public function disponible(): bool
    {
        return Schema::hasTable('enlace_menu_rol');
    }

    public function paraUsuario(User $usuario): array
    {
        $rolActivo = $usuario->rolActivoParaPermisos();
        $disponible = $this->disponible();
        $ajustes = $disponible ? $this->personalizaciones() : collect();
        $entradas = $this->resolver($this->catalogo(), $usuario, $rolActivo, $ajustes);

        if ($disponible) {
            $enlaces = EnlaceMenu::query()->visiblesParaRol($rolActivo)->orderBy('id')->get();
            foreach ($enlaces as $enlace) {
                $entradas[] = [
                    'clave' => 'enlace-'.$enlace->getKey(),
                    'nombre' => $enlace->nombre,
                    'icono' => $enlace->icono,
                    'orden' => $enlace->orden,
                    'url' => $enlace->url,
                    'resaltado' => false,
                    'nueva_pestana' => true,
                    'externo' => true,
                ];
            }
        }

        return $this->ordenar($entradas);
    }

    public function paraGestion(): array
    {
        return $this->aplanar($this->resolverGestion($this->catalogoEditable(), $this->personalizaciones()));
    }

    public function arbolParaGestion(): array
    {
        $entradas = $this->resolverGestion($this->catalogoEditable(), $this->personalizaciones());
        $enlaces = EnlaceMenu::query()->with('roles:id,name')->orderBy('id')->get();

        foreach ($enlaces as $enlace) {
            $entradas[] = [
                'clave' => 'enlace-'.$enlace->getKey(),
                'nombre' => $enlace->nombre,
                'icono' => $enlace->icono,
                'orden' => $enlace->orden,
                'activo' => $enlace->activo,
                'enlace' => $enlace,
            ];
        }

        return $this->ordenar($entradas);
    }

    public function predeterminado(string $clave): array
    {
        $entradas = $this->aplanar($this->catalogoEditable());
        abort_unless(isset($entradas[$clave]), 404);

        return $entradas[$clave];
    }

    public function mover(string $clave, string $referencia, bool $despues): bool
    {
        $conexion = PersonalizacionMenu::resolveConnection();

        return $conexion->transaction(function () use ($conexion, $clave, $referencia, $despues): bool {
            if ($conexion->getDriverName() === 'pgsql') {
                $conexion->selectOne('select pg_advisory_xact_lock(hashtext(current_schema()), hashtext(?))', ['orden_menu_principal']);
            }

            $hermanos = $this->hermanosDe($this->arbolParaGestion(), $clave);
            $indices = array_flip(array_column($hermanos, 'clave'));

            if (! isset($indices[$clave], $indices[$referencia])) {
                throw ValidationException::withMessages([
                    'ordenMenu' => 'Selecciona dos entradas del mismo grupo.',
                ]);
            }

            $origen = $indices[$clave];
            $destino = $indices[$referencia] + (int) $despues;
            if ($destino > $origen) {
                $destino--;
            }
            if ($destino === $origen) {
                return false;
            }

            $entrada = array_splice($hermanos, $origen, 1);
            array_splice($hermanos, $destino, 0, $entrada);
            $this->guardarPosicion($hermanos, $destino);

            return true;
        }, attempts: 3);
    }

    private function personalizaciones(): Collection
    {
        return PersonalizacionMenu::query()->get()->keyBy('clave');
    }

    private function catalogoEditable(): array
    {
        $entradas = $this->catalogo();
        foreach ($entradas as $indice => $entrada) {
            if (isset($entrada['formularios'])) {
                $formularios = FormularioUsuario::query()->whereIn('tipo_formulario_id', $entrada['formularios'])
                    ->orderBy('tipo_formulario_id')->orderBy('id')->get(['id', 'label']);
                $entradas[$indice]['hijos'] = array_merge($entrada['hijos'], $this->enlacesFormularios($formularios, $entrada));
            }
        }

        return $entradas;
    }

    private function resolverGestion(array $entradas, Collection $ajustes): array
    {
        $resultado = [];

        foreach ($entradas as $entrada) {
            $entrada = $this->aplicarAjuste($entrada, $ajustes->get($entrada['clave']));
            if (isset($entrada['hijos'])) {
                $entrada['hijos'] = $this->resolverGestion($entrada['hijos'], $ajustes);
            }
            $resultado[] = $entrada;
        }

        return $this->ordenar($resultado);
    }

    private function aplanar(array $entradas): array
    {
        $filas = [];

        foreach ($entradas as $entrada) {
            $filas[$entrada['clave']] = $entrada;
            $filas += $this->aplanar($entrada['hijos'] ?? []);
        }

        return $filas;
    }

    private function hermanosDe(array $entradas, string $clave): array
    {
        foreach ($entradas as $entrada) {
            if ($entrada['clave'] === $clave) {
                return $entradas;
            }

            $hermanos = $this->hermanosDe($entrada['hijos'] ?? [], $clave);
            if ($hermanos !== []) {
                return $hermanos;
            }
        }

        return [];
    }

    private function guardarPosicion(array $hermanos, int $destino): void
    {
        $anterior = $hermanos[$destino - 1]['orden'] ?? -1;
        $siguiente = $hermanos[$destino + 1]['orden'] ?? (self::ORDEN_MAXIMO + 1);

        if ($siguiente - $anterior > 1) {
            $orden = match (true) {
                $anterior === -1 => max(0, $siguiente - 10),
                $siguiente > self::ORDEN_MAXIMO => min(self::ORDEN_MAXIMO, $anterior + 10),
                default => intdiv($anterior + $siguiente, 2),
            };
            $this->actualizarOrden($hermanos[$destino], $orden);

            return;
        }

        $paso = min(10, intdiv(self::ORDEN_MAXIMO, count($hermanos)));
        foreach ($hermanos as $indice => $entrada) {
            $orden = ($indice + 1) * $paso;
            if ($orden !== $entrada['orden']) {
                $this->actualizarOrden($entrada, $orden);
            }
        }
    }

    private function actualizarOrden(array $entrada, int $orden): void
    {
        if (isset($entrada['enlace'])) {
            if (EnlaceMenu::query()->whereKey($entrada['enlace']->getKey())->update(['orden' => $orden]) !== 1) {
                throw ValidationException::withMessages([
                    'ordenMenu' => 'El enlace ya no está disponible. Actualiza la página.',
                ]);
            }

            return;
        }

        PersonalizacionMenu::query()->upsert([
            ['clave' => $entrada['clave'], 'orden' => $orden],
        ], ['clave'], ['orden']);
    }

    private function catalogo(?array $definiciones = null, string $prefijo = ''): array
    {
        $entradas = [];
        $orden = 0;

        foreach ($definiciones ?? config('menu_principal') as $identificador => $entrada) {
            $entrada['clave'] = $prefijo.$identificador;
            $entrada['orden'] = $orden += 10;
            $entrada['icono'] ??= null;

            if (isset($entrada['termino'])) {
                $entrada['nombre'] = Helpers::termino($entrada['termino'], $entrada['nombre']);
            }

            if (isset($entrada['hijos'])) {
                $entrada['hijos'] = $this->catalogo($entrada['hijos'], $entrada['clave'].'.');
            }

            $entradas[] = $entrada;
        }

        return $entradas;
    }

    private function resolver(array $entradas, User $usuario, ?Role $rolActivo, Collection $ajustes): array
    {
        $visibles = [];

        foreach ($entradas as $entrada) {
            $entrada = $this->aplicarAjuste($entrada, $ajustes->get($entrada['clave']));
            if (! $entrada['activo'] || ! $this->puedeVer($entrada, $usuario, $rolActivo)) {
                continue;
            }

            if (isset($entrada['hijos'])) {
                $hijos = $entrada['hijos'];
                if (isset($entrada['formularios']) && $rolActivo?->hasAnyPermission('personas.subitem_nuevo_asistente')) {
                    $hijos = array_merge($hijos, $this->formularios($entrada, $usuario, $rolActivo));
                }
                $entrada['hijos'] = $this->resolver($hijos, $usuario, $rolActivo, $ajustes);
            }

            $entrada['url'] = $this->destino($entrada, $usuario);
            $entrada['resaltado'] = request()->routeIs(...($entrada['rutas_activas'] ?? []))
                && ! request()->routeIs(...($entrada['rutas_excluidas'] ?? []));
            $visibles[] = $entrada;
        }

        return $this->ordenar($visibles);
    }

    private function aplicarAjuste(array $entrada, ?PersonalizacionMenu $ajuste): array
    {
        return [
            ...$entrada,
            'nombre' => $ajuste?->nombre ?? $entrada['nombre'],
            'icono' => $ajuste?->icono ?? $entrada['icono'],
            'orden' => $ajuste?->orden ?? $entrada['orden'],
            'activo' => ($entrada['protegido'] ?? false) || ($ajuste?->activo ?? true),
            'personalizada' => $ajuste !== null,
        ];
    }

    private function ordenar(array $entradas): array
    {
        usort($entradas, fn (array $primera, array $segunda): int => $primera['orden'] <=> $segunda['orden']);

        return $entradas;
    }

    private function puedeVer(array $entrada, User $usuario, ?Role $rolActivo): bool
    {
        $usuarioId = (int) $usuario->getKey();
        if (isset($entrada['usuario_requerido']) && $usuarioId !== $entrada['usuario_requerido']) {
            return false;
        }

        return empty($entrada['permisos'])
            || ($entrada['usuario_adicional'] ?? null) === $usuarioId
            || (bool) $rolActivo?->hasAnyPermission($entrada['permisos']);
    }

    private function formularios(array $entrada, User $usuario, Role $rolActivo): array
    {
        $disponibles = [];

        foreach ($entrada['formularios'] as $tipo) {
            $formularios = $rolActivo->formularios()->where('tipo_formulario_id', $tipo)->with('tipo')->get();

            foreach ($formularios as $formulario) {
                if ($formulario->puedeSerOperadoPor($usuario)) {
                    $disponibles[] = $formulario;
                }
            }
        }

        return $this->enlacesFormularios($disponibles, $entrada);
    }

    private function enlacesFormularios(iterable $formularios, array $entrada): array
    {
        $enlaces = [];
        $orden = (count($entrada['hijos']) + 1) * 10;

        foreach ($formularios as $formulario) {
            $enlaces[] = [
                'clave' => $entrada['clave'].'.formulario-'.$formulario->getKey(),
                'nombre' => $formulario->label,
                'icono' => null,
                'orden' => $orden,
                'ruta' => 'usuario.nuevo',
                'parametros' => [$formulario],
            ];
        }

        return $enlaces;
    }

    private function destino(array $entrada, User $usuario): string
    {
        return match ($entrada['destino'] ?? null) {
            'inicio' => url(''),
            'usuario_actual' => route($entrada['ruta'], $usuario->getKey()),
            'grupo_encargado' => $this->destinoGrupo($entrada['ruta'], $usuario),
            'iglesia_actual' => ($iglesia = Iglesia::query()->first()) ? route($entrada['ruta'], $iglesia) : '',
            default => isset($entrada['ruta']) ? route($entrada['ruta'], $entrada['parametros'] ?? []) : ($entrada['url'] ?? ''),
        };
    }

    private function destinoGrupo(string $ruta, User $usuario): string
    {
        $grupo = $usuario->gruposEncargados()->first();

        return $grupo ? route($ruta, ['grupo' => $grupo, 'encargado' => $usuario->getKey()]) : '';
    }
}
