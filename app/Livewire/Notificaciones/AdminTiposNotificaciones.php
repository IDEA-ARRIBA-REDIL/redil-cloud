<?php

namespace App\Livewire\Notificaciones;

use App\Models\Sede;
use App\Models\TipoNotificacion;
use App\Models\TipoUsuario;
use App\Notifications\NotificacionGeneral;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use NotificationChannels\WebPush\Events\NotificationSent;
use NotificationChannels\WebPush\ReportHandler;
use NotificationChannels\WebPush\WebPushChannel;
use Throwable;

class AdminTiposNotificaciones extends Component
{
    use WithPagination;

    public function boot(): void
    {
        \App\Services\PermisosCuentaInicial::autorizarNotificaciones(auth()->user());
    }

    public string $search = '';

    public bool $readyToLoad = false;

    // Formulario compartido crear/editar
    #[Locked]
    public ?int $editandoId = null;

    public string $slug = '';

    public string $modulo = '';

    public string $titulo = '';

    public string $descripcion = '';

    /** @var array<string> */
    public array $alcance = [TipoNotificacion::ALCANCE_INDIVIDUAL];

    public ?int $diasVigencia = null;

    /** @var array<int> IDs de sedes destino. Vacío = todas las sedes. */
    public array $sedesIds = [];

    /** @var array<int> IDs de tipos de usuario destino. Vacío = todos los tipos. */
    public array $tiposUsuarioIds = [];

    public bool $activo = true;

    public string $programacionTipo = '';

    public string $programacionHora = TipoNotificacion::HORA_DEFECTO_CUMPLEANOS;

    public ?int $programacionIntervalo = null;

    protected string $paginationTheme = 'bootstrap';

    protected function rules(): array
    {
        $uniqueSlug = $this->editandoId
            ? 'unique:tipos_notificaciones,slug,'.$this->editandoId
            : 'unique:tipos_notificaciones,slug';

        $maxIntervalo = $this->programacionTipo === TipoNotificacion::PROGRAMACION_CADA_HORAS ? 23 : 59;

        return [
            'slug' => ['required', 'string', 'max:100', $uniqueSlug],
            'modulo' => ['required', 'string', 'max:100'],
            'titulo' => ['required', 'string', 'max:200'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'alcance' => ['required', 'array', 'min:1'],
            'alcance.*' => ['in:global,individual,escala_ministerial,ministerio_directo'],
            'diasVigencia' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'sedesIds' => ['nullable', 'array'],
            'sedesIds.*' => ['integer', 'exists:sedes,id'],
            'tiposUsuarioIds' => ['nullable', 'array'],
            'tiposUsuarioIds.*' => ['integer', 'exists:tipo_usuarios,id'],
            'activo' => ['boolean'],
            'programacionTipo' => [
                'nullable',
                Rule::in([
                    '',
                    TipoNotificacion::PROGRAMACION_DIARIO,
                    TipoNotificacion::PROGRAMACION_CADA_MINUTOS,
                    TipoNotificacion::PROGRAMACION_CADA_HORAS,
                ]),
            ],
            'programacionHora' => [
                'required_if:programacionTipo,'.TipoNotificacion::PROGRAMACION_DIARIO,
                'nullable',
                'date_format:H:i',
            ],
            'programacionIntervalo' => [
                'required_if:programacionTipo,'.TipoNotificacion::PROGRAMACION_CADA_MINUTOS.','.TipoNotificacion::PROGRAMACION_CADA_HORAS,
                'nullable',
                'integer',
                'min:1',
                'max:'.$maxIntervalo,
            ],
        ];
    }

    protected array $messages = [
        'slug.required' => 'El slug es obligatorio.',
        'slug.unique' => 'Este slug ya está en uso.',
        'modulo.required' => 'El módulo es obligatorio.',
        'titulo.required' => 'El título es obligatorio.',
        'alcance.required' => 'Selecciona al menos un alcance.',
        'alcance.min' => 'Selecciona al menos un alcance.',
        'alcance.*.in' => 'Alcance inválido.',
        'diasVigencia.min' => 'Mínimo 1 día de vigencia.',
        'diasVigencia.max' => 'Máximo 3650 días (10 años).',
        'programacionTipo.in' => 'El tipo de programación seleccionado no es válido.',
        'programacionHora.required_if' => 'Debes indicar la hora de ejecución (HH:MM).',
        'programacionHora.date_format' => 'La hora debe tener el formato HH:MM (ej. 08:00).',
        'programacionIntervalo.required_if' => 'Debes indicar cada cuántos minutos u horas se ejecutará.',
        'programacionIntervalo.integer' => 'El intervalo debe ser un número entero.',
        'programacionIntervalo.min' => 'El intervalo mínimo es 1.',
        'programacionIntervalo.max' => 'El intervalo máximo es 59 para minutos o 23 para horas.',
    ];

    public function loadData(): void
    {
        $this->readyToLoad = true;
    }

    public function updatedProgramacionTipo(string $valor): void
    {
        if ($valor === TipoNotificacion::PROGRAMACION_DIARIO) {
            if ($this->programacionHora === '') {
                $this->programacionHora = TipoNotificacion::HORA_DEFECTO_CUMPLEANOS;
            }
            $this->programacionIntervalo = null;
        } elseif ($valor === TipoNotificacion::PROGRAMACION_CADA_MINUTOS) {
            $this->programacionIntervalo = $this->programacionIntervalo && $this->programacionIntervalo <= 59
                ? $this->programacionIntervalo
                : 5;
        } elseif ($valor === TipoNotificacion::PROGRAMACION_CADA_HORAS) {
            $this->programacionIntervalo = $this->programacionIntervalo && $this->programacionIntervalo <= 23
                ? $this->programacionIntervalo
                : 1;
        } else {
            $this->programacionIntervalo = null;
        }

        $this->resetValidation(['programacionTipo', 'programacionHora', 'programacionIntervalo']);
    }

    public function abrirModalCrear(): void
    {
        $this->resetForm();
        $this->dispatch('abrir-modal-tipo-notificacion');
    }

    public function abrirModalEditar(int $id): void
    {
        $tipo = TipoNotificacion::findOrFail($id);
        $this->editandoId = $tipo->id;
        $this->slug = $tipo->slug;
        $this->modulo = $tipo->modulo;
        $this->titulo = $tipo->titulo;
        $this->descripcion = $tipo->descripcion ?? '';
        $this->alcance = is_array($tipo->alcance) ? $tipo->alcance : [$tipo->alcance];
        $this->diasVigencia = $tipo->dias_vigencia;
        $this->sedesIds = is_array($tipo->sedes_ids) ? array_map('intval', $tipo->sedes_ids) : [];
        $this->tiposUsuarioIds = is_array($tipo->tipos_usuario_ids) ? array_map('intval', $tipo->tipos_usuario_ids) : [];
        $this->activo = $tipo->activo;
        $this->programacionTipo = (string) ($tipo->programacion_tipo ?? (isset(TipoNotificacion::ALCANCES_CUMPLEANOS[$tipo->slug]) ? TipoNotificacion::PROGRAMACION_DIARIO : ''));
        $this->programacionHora = (string) ($tipo->programacion_hora ?? TipoNotificacion::HORA_DEFECTO_CUMPLEANOS);
        $this->programacionIntervalo = $tipo->programacion_intervalo;
        $this->dispatch('abrir-modal-tipo-notificacion');
    }

    public function guardar(): void
    {
        $original = $this->editandoId ? TipoNotificacion::findOrFail($this->editandoId) : null;
        if ($original && isset(TipoNotificacion::ALCANCES_CUMPLEANOS[$original->slug])) {
            $this->slug = $original->slug;
            $this->alcance = [TipoNotificacion::ALCANCES_CUMPLEANOS[$original->slug]];
        } elseif (isset(TipoNotificacion::ALCANCES_CUMPLEANOS[$this->slug])) {
            $this->addError('slug', 'Este identificador está reservado para los avisos automáticos de cumpleaños.');

            return;
        }

        $this->validate();

        $datos = [
            'slug' => $this->slug,
            'modulo' => $this->modulo,
            'titulo' => $this->titulo,
            'descripcion' => $this->descripcion ?: null,
            'alcance' => $this->alcance,
            'dias_vigencia' => $this->diasVigencia ?: null,
            'sedes_ids' => empty($this->sedesIds) ? null : array_map('intval', $this->sedesIds),
            'tipos_usuario_ids' => empty($this->tiposUsuarioIds) ? null : array_map('intval', $this->tiposUsuarioIds),
            'activo' => $this->activo,
        ];

        if (Schema::hasColumns('tipos_notificaciones', ['programacion_tipo', 'programacion_hora', 'programacion_intervalo'])) {
            $datos['programacion_tipo'] = $this->programacionTipo !== '' ? $this->programacionTipo : null;
            $datos['programacion_hora'] = $this->programacionTipo === TipoNotificacion::PROGRAMACION_DIARIO
                ? ($this->programacionHora ?: TipoNotificacion::HORA_DEFECTO_CUMPLEANOS)
                : null;
            $datos['programacion_intervalo'] = in_array($this->programacionTipo, [
                TipoNotificacion::PROGRAMACION_CADA_MINUTOS,
                TipoNotificacion::PROGRAMACION_CADA_HORAS,
            ], true) ? $this->programacionIntervalo : null;
        }

        TipoNotificacion::updateOrCreate(
            ['id' => $this->editandoId],
            $datos
        );

        $this->dispatch('cerrar-modal-tipo-notificacion');
        session()->flash('success', $this->editandoId ? 'Tipo de notificación actualizado.' : 'Tipo de notificación creado.');
        $this->resetForm();
        $this->resetPage();
    }

    public function toggleActivo(int $id): void
    {
        $tipo = TipoNotificacion::findOrFail($id);
        $tipo->activo = ! $tipo->activo;
        $tipo->save();
    }

    public function eliminar(int $id): void
    {
        $tipo = TipoNotificacion::findOrFail($id);
        abort_if(isset(TipoNotificacion::ALCANCES_CUMPLEANOS[$tipo->slug]), 422, 'Este aviso básico se puede desactivar.');
        $tipo->delete();
        session()->flash('success', 'Tipo de notificación eliminado.');
    }

    /**
     * Envía una notificación push de ejemplo al dispositivo suscrito del usuario autenticado.
     */
    public function probarPush(?int $tipoId = null): void
    {
        $usuario = auth()->user();
        if (! $usuario) {
            return;
        }

        $tipo = $tipoId ? TipoNotificacion::findOrFail($tipoId) : null;
        $datos = [
            'titulo' => $tipo ? $tipo->titulo : 'Prueba push de REDIL',
            'mensaje' => $tipo
                ? ($tipo->descripcion ?: "Ejemplo en vivo de «{$tipo->titulo}» ({$tipo->modulo}).")
                : 'Si ves este aviso, las notificaciones push funcionan en este dispositivo.',
            'icono' => 'ti-bell-ringing',
            'color' => $tipo ? 'primary' : 'success',
            'url' => '/notificaciones',
        ];

        if (blank(config('webpush.vapid.public_key')) || blank(config('webpush.vapid.private_key'))) {
            session()->flash('error', 'Falta configurar VAPID_PUBLIC_KEY o VAPID_PRIVATE_KEY en este entorno para enviar notificaciones push.');

            return;
        }

        $cantidad = $usuario->routeNotificationForWebPush()->count();
        if ($cantidad === 0) {
            $mensaje = $usuario->pushSubscriptions->isEmpty()
                ? 'Tu cuenta aún no tiene dispositivos suscritos a Push. Abre la app en tu móvil, toca la campana y activa las alertas primero.'
                : 'Tu cuenta tiene suscripciones guardadas, pero ninguna corresponde a un proveedor push admitido.';
            session()->flash('warning', $mensaje);

            return;
        }

        $aceptados = 0;
        $eventos = new Dispatcher;
        $eventos->listen(NotificationSent::class, function () use (&$aceptados): void {
            $aceptados++;
        });

        try {
            $usuario->notifyNow(new NotificacionGeneral($datos, ['database']));

            $canal = app()->makeWith(WebPushChannel::class, ['reportHandler' => new ReportHandler($eventos)]);
            $canal->send($usuario, new NotificacionGeneral($datos, [WebPushChannel::class]));
        } catch (Throwable $error) {
            session()->flash('error', 'Falló el envío Web Push ('.class_basename($error).'). Revisa la configuración VAPID y la conexión.');

            return;
        }

        if ($aceptados === 0) {
            session()->flash('warning', "El proveedor no aceptó el aviso en ninguna de las {$cantidad} suscripciones registradas.");

            return;
        }

        session()->flash('success', "Push de ejemplo «{$datos['titulo']}» enviado al instante (aceptado en {$aceptados} de {$cantidad} dispositivos).");
    }

    public function vistaPreviaCron(): ?string
    {
        if ($this->programacionTipo === '') {
            return null;
        }

        $modelo = new TipoNotificacion([
            'slug' => $this->slug,
            'programacion_tipo' => $this->programacionTipo,
            'programacion_hora' => $this->programacionHora,
            'programacion_intervalo' => $this->programacionIntervalo,
        ]);

        return $modelo->expresionCron();
    }

    private function resetForm(): void
    {
        $this->reset(['editandoId', 'slug', 'modulo', 'titulo', 'descripcion', 'diasVigencia', 'sedesIds', 'tiposUsuarioIds', 'activo', 'programacionTipo', 'programacionIntervalo']);
        $this->programacionHora = TipoNotificacion::HORA_DEFECTO_CUMPLEANOS;
        $this->alcance = [TipoNotificacion::ALCANCE_INDIVIDUAL];
        $this->resetValidation();
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        $tipos = $this->readyToLoad
            ? TipoNotificacion::where('titulo', 'like', '%'.$this->search.'%')
                ->orWhere('modulo', 'like', '%'.$this->search.'%')
                ->orWhere('slug', 'like', '%'.$this->search.'%')
                ->orderBy('modulo')
                ->orderBy('id')
                ->paginate(15)
            : collect();

        $sedes = Sede::orderBy('nombre')->get(['id', 'nombre']);
        $tiposUsuario = TipoUsuario::orderBy('orden')->where('visible', true)->get(['id', 'nombre', 'nombre_plural']);

        return view('livewire.notificaciones.admin-tipos-notificaciones', [
            'tipos' => $tipos,
            'sedes' => $sedes,
            'tiposUsuario' => $tiposUsuario,
        ]);
    }
}
