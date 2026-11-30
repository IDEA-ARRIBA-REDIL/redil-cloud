<?php

namespace App\Livewire\Configuracion;

use App\Models\EnlaceMenu;
use App\Models\PersonalizacionMenu;
use App\Models\Role;
use App\Services\MenuPrincipal;
use App\Services\PermisosCuentaInicial;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class GestionarMenuPrincipal extends Component
{
    #[Locked]
    public ?string $modo = null;

    #[Locked]
    public ?string $clave = null;

    #[Locked]
    public ?int $enlaceId = null;

    #[Locked]
    public bool $protegido = false;

    #[Locked]
    public ?string $mensajeOrden = null;

    public ?string $nombre = '';

    public ?string $icono = '';

    public int|string|null $orden = null;

    public bool $activo = true;

    public ?string $url = '';

    public string $visibilidad = EnlaceMenu::TODOS;

    public array $rolesSeleccionados = [];

    public ?string $busqueda = '';

    public function boot(MenuPrincipal $menu): void
    {
        PermisosCuentaInicial::autorizar(auth()->user(), MenuPrincipal::PERMISO);
        abort_unless($menu->disponible(), 503, 'La personalización del menú requiere la migración del tenant.');
    }

    public function editarSistema(string $clave, MenuPrincipal $menu): void
    {
        $entrada = $menu->paraGestion()[$clave] ?? abort(404);
        $this->cancelar();
        $this->modo = 'sistema';
        $this->clave = $clave;
        $this->protegido = $entrada['protegido'] ?? false;
        $this->nombre = $entrada['nombre'];
        $this->icono = $entrada['icono'] ?? '';
        $this->orden = $entrada['orden'];
        $this->activo = $entrada['activo'];
    }

    public function editarEnlace(?int $id = null): void
    {
        $this->cancelar();
        $this->modo = 'enlace';
        $this->icono = 'ti-link';
        $this->orden = count(config('menu_principal')) * 10 - 5;

        if ($id !== null) {
            $enlace = EnlaceMenu::query()->with('roles:id')->findOrFail($id);
            $this->enlaceId = $enlace->getKey();
            $this->nombre = $enlace->nombre;
            $this->icono = $enlace->icono;
            $this->orden = $enlace->orden;
            $this->activo = $enlace->activo;
            $this->url = $enlace->url;
            $this->visibilidad = $enlace->visibilidad;
            $this->rolesSeleccionados = $enlace->roles->pluck('id')->map(fn (int $rol): string => (string) $rol)->all();
        }
    }

    public function guardar(MenuPrincipal $menu): void
    {
        abort_unless(in_array($this->modo, ['sistema', 'enlace'], true), 404);

        $this->nombre = trim($this->nombre ?? '');
        $this->url = trim($this->url ?? '');
        $esEnlace = $this->modo === 'enlace';
        $requerido = $esEnlace ? 'required' : 'nullable';
        $reglas = [
            'nombre' => [$requerido, 'string', 'max:120'],
            'icono' => [$requerido, Rule::in(array_keys(MenuPrincipal::ICONOS))],
            'orden' => [$requerido, 'integer', 'min:0', 'max:'.MenuPrincipal::ORDEN_MAXIMO],
            'activo' => ['required', 'boolean'],
        ];
        if ($esEnlace) {
            $reglas += [
                'url' => ['required', 'string', 'max:2048', 'url:https'],
                'visibilidad' => ['required', Rule::in([EnlaceMenu::TODOS, EnlaceMenu::ROLES])],
                'rolesSeleccionados' => ['exclude_unless:visibilidad,roles', 'required', 'array'],
                'rolesSeleccionados.*' => ['integer', 'distinct', Rule::exists(Role::class, 'id')->where('guard_name', 'web')],
            ];
        }

        $datos = $this->validate($reglas, [
            'url.url' => 'Ingresa una URL completa que empiece por https://.',
            'rolesSeleccionados.required' => 'Selecciona al menos un rol para mostrar el enlace.',
            'rolesSeleccionados.*.exists' => 'Uno de los roles seleccionados ya no está disponible.',
        ]);

        if ($esEnlace) {
            $this->guardarEnlace($datos);
        } else {
            $this->guardarSistema($menu->predeterminado($this->clave), $datos);
        }

        $this->volverAlMenu('Se guardaron los cambios del menú.');
    }

    public function restaurarSistema(string $clave, MenuPrincipal $menu): void
    {
        $menu->predeterminado($clave);
        PersonalizacionMenu::query()->where('clave', $clave)->delete();
        $this->volverAlMenu('Se restauraron los valores predeterminados.');
    }

    public function eliminarEnlace(int $id): void
    {
        EnlaceMenu::query()->findOrFail($id)->delete();
        $this->volverAlMenu('Se eliminó el enlace del menú.');
    }

    public function moverEntrada(string $clave, string $referencia, bool $despues, MenuPrincipal $menu): void
    {
        $this->resetValidation('ordenMenu');
        $this->mensajeOrden = null;

        if ($menu->mover($clave, $referencia, $despues)) {
            $this->mensajeOrden = 'Orden guardado.';
        }
    }

    public function cancelar(): void
    {
        $this->reset('modo', 'clave', 'enlaceId', 'protegido', 'nombre', 'icono', 'orden', 'activo', 'url', 'visibilidad', 'rolesSeleccionados');
        $this->resetValidation();
    }

    public function render(MenuPrincipal $menu): View
    {
        $busqueda = Str::ascii(trim($this->busqueda ?? ''));
        $entradas = $menu->arbolParaGestion();

        return view('livewire.configuracion.gestionar-menu-principal', [
            'entradas' => $busqueda === '' ? $entradas : $this->filtrarEntradas($entradas, $busqueda),
            'iconos' => MenuPrincipal::ICONOS,
            'roles' => $this->modo === 'enlace' && $this->visibilidad === EnlaceMenu::ROLES
                ? Role::query()->where('guard_name', 'web')->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    private function filtrarEntradas(array $entradas, string $busqueda): array
    {
        $coincidencias = [];
        foreach ($entradas as $entrada) {
            if (Str::contains(Str::ascii($entrada['nombre'] ?? ''), $busqueda, ignoreCase: true)) {
                $coincidencias[] = $entrada;

                continue;
            }

            $hijos = $this->filtrarEntradas($entrada['hijos'] ?? [], $busqueda);
            if ($hijos !== []) {
                $coincidencias[] = [...$entrada, 'hijos' => $hijos];
            }
        }

        return $coincidencias;
    }

    private function guardarSistema(array $base, array $datos): void
    {
        $orden = filled($datos['orden']) ? (int) $datos['orden'] : null;
        $ajustes = [
            'nombre' => filled($datos['nombre']) && $datos['nombre'] !== $base['nombre'] ? $datos['nombre'] : null,
            'icono' => filled($datos['icono']) && $datos['icono'] !== $base['icono'] ? $datos['icono'] : null,
            'orden' => $orden === $base['orden'] ? null : $orden,
            'activo' => ($base['protegido'] ?? false) || $datos['activo'] ? null : false,
        ];

        if (array_filter($ajustes, fn (mixed $valor): bool => $valor !== null) === []) {
            PersonalizacionMenu::query()->where('clave', $base['clave'])->delete();

            return;
        }

        PersonalizacionMenu::query()->updateOrCreate(['clave' => $base['clave']], $ajustes);
    }

    private function guardarEnlace(array $datos): void
    {
        EnlaceMenu::resolveConnection()->transaction(function () use ($datos): void {
            $enlace = $this->enlaceId === null
                ? new EnlaceMenu
                : EnlaceMenu::query()->lockForUpdate()->findOrFail($this->enlaceId);

            $enlace->fill(Arr::except($datos, 'rolesSeleccionados'))->save();
            $enlace->roles()->sync($datos['rolesSeleccionados'] ?? []);
        });
    }

    private function volverAlMenu(string $mensaje): void
    {
        session()->flash('menu_principal_estado', $mensaje);
        $this->redirectRoute('configuracion.menu-principal');
    }
}
