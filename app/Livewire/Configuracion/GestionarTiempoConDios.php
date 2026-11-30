<?php

namespace App\Livewire\Configuracion;

use App\Models\CampoTiempoConDios;
use App\Models\SeccionTiempoConDios;
use App\Models\TipoCampoTiempoConDios;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class GestionarTiempoConDios extends Component
{
    use WithFileUploads;

    public ?int $seccionSeleccionadaId = null;

    // Propiedades del Offcanvas de Sección
    public ?int $seccionId = null;

    public string $seccionNombre = '';

    public string $seccionTituloStep = '';

    public string $seccionTitulo = '';

    public string $seccionSubtitulo = '';

    public string $seccionIcono = 'ti ti-sparkles';

    public int $seccionOrden = 1;

    public bool $seccionActivo = true;

    public bool $editandoSeccion = false;

    public string $busquedaIcono = '';

    // Propiedades del Offcanvas de Campo
    public ?int $campoId = null;

    public int $campoTipoId = 1;

    public string $campoNombre = '';

    public string $campoEtiquetaPregunta = '';

    public string $campoNameId = '';

    public bool $nameIdEditadoManualmente = false;

    public string $campoPlaceholder = 'Escribe aquí';

    public string $campoInfoApoyo = '';

    public bool $campoRequerido = true;

    public bool $campoActivo = true;

    public string $campoHtml = '';

    public string $campoUrlImagen = '';

    public string $imagenBase64 = '';

    public $imagenUpload = null;

    public string $campoClass = 'mb-3 col-12';

    public string $anchoPreset = 'full';

    public bool $ocultarEnMovil = false;

    public int $campoOrden = 1;

    public bool $editandoCampo = false;

    public bool $campoTieneRespuestas = false;

    /**
     * Catálogo de íconos Tabler sugeridos para pasos devocionales.
     *
     * @var array<int, array{clase: string, etiqueta: string}>
     */
    public array $iconosDisponibles = [
        ['clase' => 'ti ti-music-heart', 'etiqueta' => 'Adoración'],
        ['clase' => 'ti ti-notebook', 'etiqueta' => 'Lectura'],
        ['clase' => 'ti ti-writing', 'etiqueta' => 'Reflexión'],
        ['clase' => 'ti ti-speakerphone', 'etiqueta' => 'Oración'],
        ['clase' => 'ti ti-pray', 'etiqueta' => 'Orar'],
        ['clase' => 'ti ti-book', 'etiqueta' => 'Biblia'],
        ['clase' => 'ti ti-heart', 'etiqueta' => 'Corazón'],
        ['clase' => 'ti ti-sparkles', 'etiqueta' => 'Inspiración'],
        ['clase' => 'ti ti-sun', 'etiqueta' => 'Mañana'],
        ['clase' => 'ti ti-flame', 'etiqueta' => 'Espíritu'],
        ['clase' => 'ti ti-headphones', 'etiqueta' => 'Audio'],
        ['clase' => 'ti ti-message-heart', 'etiqueta' => 'Diálogo'],
        ['clase' => 'ti ti-pencil', 'etiqueta' => 'Notas'],
        ['clase' => 'ti ti-bulb', 'etiqueta' => 'Revelación'],
        ['clase' => 'ti ti-compass', 'etiqueta' => 'Guía'],
        ['clase' => 'ti ti-star', 'etiqueta' => 'Promesa'],
        ['clase' => 'ti ti-clock-heart', 'etiqueta' => 'Tiempo'],
        ['clase' => 'ti ti-cross', 'etiqueta' => 'Cruz'],
        ['clase' => 'ti ti-leaf', 'etiqueta' => 'Paz'],
        ['clase' => 'ti ti-shield-heart', 'etiqueta' => 'Fe'],
        ['clase' => 'ti ti-ear', 'etiqueta' => 'Escuchar'],
        ['clase' => 'ti ti-list-check', 'etiqueta' => 'Pasos'],
        ['clase' => 'ti ti-quote', 'etiqueta' => 'Versículo'],
        ['clase' => 'ti ti-plant', 'etiqueta' => 'Crecimiento'],
    ];

    public function mount(): void
    {
        $primeraSeccion = SeccionTiempoConDios::orderBy('orden', 'asc')->orderBy('id', 'asc')->first();
        $this->seccionSeleccionadaId = $primeraSeccion?->id;
    }

    // =========================================================================
    // GESTIÓN DE SECCIONES
    // =========================================================================

    public function crearSeccion(): void
    {
        $this->resetValidation();
        $maxOrden = (int) SeccionTiempoConDios::max('orden');

        $this->reset([
            'seccionId',
            'seccionNombre',
            'seccionTituloStep',
            'seccionTitulo',
            'seccionSubtitulo',
            'busquedaIcono',
        ]);

        $this->seccionIcono = 'ti ti-sparkles';
        $this->seccionOrden = $maxOrden + 1;
        $this->seccionActivo = true;
        $this->editandoSeccion = false;

        $this->dispatch('abrir-offcanvas-seccion');
    }

    public function editarSeccion(int $id): void
    {
        $this->resetValidation();
        $seccion = SeccionTiempoConDios::findOrFail($id);

        $this->seccionId = $seccion->id;
        $this->seccionNombre = $seccion->nombre;
        $this->seccionTituloStep = $seccion->titulo_step;
        $this->seccionTitulo = $seccion->titulo;
        $this->seccionSubtitulo = $seccion->subtitulo ?? '';
        $this->seccionIcono = $seccion->icono ?: 'ti ti-sparkles';
        $this->seccionOrden = (int) $seccion->orden;
        $this->seccionActivo = (bool) $seccion->activo;
        $this->busquedaIcono = '';
        $this->editandoSeccion = true;

        $this->dispatch('abrir-offcanvas-seccion');
    }

    public function seleccionarIcono(string $clase): void
    {
        $this->seccionIcono = $clase;
    }

    public function guardarSeccion(): void
    {
        $validated = $this->validate([
            'seccionNombre' => 'required|string|min:2|max:200',
            'seccionTituloStep' => 'required|string|min:2|max:100',
            'seccionTitulo' => 'required|string|min:2|max:200',
            'seccionSubtitulo' => 'nullable|string|max:200',
            'seccionIcono' => 'nullable|string|max:200',
            'seccionOrden' => 'required|integer|min:1|max:999',
            'seccionActivo' => 'boolean',
        ], [
            'seccionNombre.required' => 'El nombre interno de la sección es obligatorio.',
            'seccionTituloStep.required' => 'El título del paso es obligatorio.',
            'seccionTitulo.required' => 'El título principal es obligatorio.',
            'seccionSubtitulo.max' => 'El subtítulo no puede superar los 200 caracteres.',
        ]);

        $datos = [
            'nombre' => trim($validated['seccionNombre']),
            'titulo_step' => trim($validated['seccionTituloStep']),
            'titulo' => trim($validated['seccionTitulo']),
            'subtitulo' => trim((string) ($validated['seccionSubtitulo'] ?? '')),
            'icono' => trim((string) ($validated['seccionIcono'] ?? 'ti ti-sparkles')) ?: 'ti ti-sparkles',
            'orden' => (int) $validated['seccionOrden'],
            'activo' => (bool) $validated['seccionActivo'],
        ];

        if ($this->editandoSeccion && $this->seccionId) {
            $seccion = SeccionTiempoConDios::findOrFail($this->seccionId);
            $seccion->update($datos);
            $this->seccionSeleccionadaId = $seccion->id;
            $mensaje = 'La sección ha sido actualizada correctamente.';
        } else {
            $seccion = SeccionTiempoConDios::create($datos);
            $this->seccionSeleccionadaId = $seccion->id;
            $mensaje = 'La sección ha sido creada con éxito.';
            $this->dispatch('seccionCreada', seccionId: $seccion->id);
        }

        $this->dispatch('cerrar-offcanvas-seccion');
        $this->dispatch('refreshSortable');
        $this->dispatch('msn', [
            'icono' => 'success',
            'titulo' => '¡Operación Exitosa!',
            'texto' => $mensaje,
        ]);
    }

    public function toggleSeccionActiva(int $id): void
    {
        $seccion = SeccionTiempoConDios::findOrFail($id);
        $seccion->update(['activo' => ! $seccion->activo]);

        $estado = $seccion->activo ? 'activada' : 'inactivada';
        $this->dispatch('msn', [
            'icono' => 'success',
            'titulo' => 'Estado actualizado',
            'texto' => "La sección \"{$seccion->titulo_step}\" fue {$estado}.",
        ]);
    }

    #[On('actualizarOrdenSecciones')]
    public function actualizarOrdenSecciones(string $ordenJson): void
    {
        $nuevoOrden = json_decode($ordenJson, true);
        if (! is_array($nuevoOrden)) {
            return;
        }

        DB::transaction(function () use ($nuevoOrden): void {
            foreach ($nuevoOrden as $item) {
                if (isset($item['id'], $item['orden'])) {
                    SeccionTiempoConDios::where('id', (int) $item['id'])->update(['orden' => (int) $item['orden']]);
                }
            }
        });
    }

    public function eliminarSeccion(int $id): void
    {
        $seccion = SeccionTiempoConDios::findOrFail($id);

        $totalRespuestas = CampoTiempoConDios::where('seccion_tiempo_con_dios_id', $id)
            ->whereHas('tiempoConDios')
            ->count();

        if ($totalRespuestas > 0) {
            $this->dispatch('msn', [
                'icono' => 'warning',
                'titulo' => 'No se puede eliminar',
                'texto' => 'Esta sección tiene campos con reflexiones guardadas por usuarios. Inactívala para ocultarla sin perder el historial.',
            ]);

            return;
        }

        DB::transaction(function () use ($seccion): void {
            $seccion->campos()->delete();
            $seccion->delete();
        });

        if ($this->seccionSeleccionadaId === $id) {
            $this->seccionSeleccionadaId = SeccionTiempoConDios::orderBy('orden', 'asc')->orderBy('id', 'asc')->value('id');
        }

        $this->dispatch('refreshSortable');
        $this->dispatch('msn', [
            'icono' => 'success',
            'titulo' => '¡Eliminada!',
            'texto' => 'La sección y sus campos fueron eliminados correctamente.',
        ]);
    }

    // =========================================================================
    // GESTIÓN DE CAMPOS
    // =========================================================================

    public function updatedCampoNombre(string $value): void
    {
        if (! $this->editandoCampo && ! $this->nameIdEditadoManualmente) {
            if ($this->campoTipoId === 1) {
                $this->campoNameId = Str::camel(Str::ascii($value));
                if ($this->campoEtiquetaPregunta === '') {
                    $this->campoEtiquetaPregunta = $value;
                }
            } elseif ($this->campoTipoId === 5 && $this->campoNameId === '') {
                $this->campoNameId = $this->generarNameIdBibliaUnico();
            }
        }
    }

    public function updatedCampoNameId(): void
    {
        $this->nameIdEditadoManualmente = true;
    }

    public function updatedCampoTipoId(int $value): void
    {
        if ($value === 5 && $this->campoNameId === '') {
            $this->campoNameId = $this->generarNameIdBibliaUnico();
        } elseif ($value === 1 && ! $this->editandoCampo && ! $this->nameIdEditadoManualmente && $this->campoNombre !== '') {
            $this->campoNameId = Str::camel(Str::ascii($this->campoNombre));
        }

        if (! $this->editandoCampo) {
            if ($value === 4) {
                $this->anchoPreset = 'half';
                $this->aplicarPresetAncho();
            } else {
                $this->anchoPreset = 'full';
                $this->aplicarPresetAncho();
            }
        }
    }

    public function updatedAnchoPreset(): void
    {
        $this->aplicarPresetAncho();
    }

    public function updatedOcultarEnMovil(): void
    {
        $this->aplicarPresetAncho();
    }

    private function aplicarPresetAncho(): void
    {
        $clasesBase = [
            'full' => 'mb-3 col-12',
            'half' => 'mb-3 col-12 col-lg-6',
            'pampe_img' => 'mb-3 col-12 col-lg-5 text-center',
            'pampe_text' => 'mb-3 col-12 col-md-7 d-flex justify-content-center flex-column align-items-start',
        ];

        if ($this->anchoPreset !== 'custom' && isset($clasesBase[$this->anchoPreset])) {
            $clase = $clasesBase[$this->anchoPreset];
            if ($this->ocultarEnMovil) {
                $clase .= ' d-none d-sm-block';
            }
            $this->campoClass = $clase;
        }
    }

    private function detectarPresetDesdeClase(string $clase): void
    {
        $this->ocultarEnMovil = str_contains($clase, 'd-none d-sm-block');
        $claseLimpia = trim(str_replace('d-none d-sm-block', '', $clase));

        if ($claseLimpia === 'mb-3 col-12' || $claseLimpia === 'col-12' || $claseLimpia === 'col-12 col-lg-12' || $claseLimpia === 'mb-3 col-12 col-md-12') {
            $this->anchoPreset = 'full';
        } elseif (str_contains($claseLimpia, 'col-lg-6') || str_contains($claseLimpia, 'col-md-6')) {
            $this->anchoPreset = 'half';
        } elseif (str_contains($claseLimpia, 'col-lg-5')) {
            $this->anchoPreset = 'pampe_img';
        } elseif (str_contains($claseLimpia, 'col-md-7')) {
            $this->anchoPreset = 'pampe_text';
        } else {
            $this->anchoPreset = 'custom';
        }
    }

    private function generarNameIdBibliaUnico(): string
    {
        $base = 'biblia_input';
        $candidato = $base;
        $contador = 2;

        while (CampoTiempoConDios::where('name_id', $candidato)->exists()) {
            $candidato = $base.'_'.$contador;
            $contador++;
        }

        return $candidato;
    }

    public function crearCampoEnSeccion(int $seccionId, int $tipoId = 1): void
    {
        $this->seccionSeleccionadaId = $seccionId;
        $this->resetValidation();
        $maxOrden = (int) CampoTiempoConDios::where('seccion_tiempo_con_dios_id', $seccionId)->max('orden');

        $this->reset([
            'campoId',
            'campoNombre',
            'campoEtiquetaPregunta',
            'campoNameId',
            'campoInfoApoyo',
            'campoHtml',
            'campoUrlImagen',
            'imagenBase64',
            'imagenUpload',
        ]);

        $this->campoTipoId = $tipoId;
        $this->campoPlaceholder = 'Escribe aquí';
        $this->campoRequerido = true;
        $this->campoActivo = true;
        $this->anchoPreset = $tipoId === 4 ? 'half' : 'full';
        $this->ocultarEnMovil = false;
        $this->aplicarPresetAncho();
        $this->campoOrden = $maxOrden + 1;
        $this->editandoCampo = false;
        $this->campoTieneRespuestas = false;
        $this->nameIdEditadoManualmente = false;

        if ($tipoId === 5) {
            $this->campoNameId = $this->generarNameIdBibliaUnico();
            $this->campoNombre = 'Biblia';
        } elseif ($tipoId === 4) {
            $this->campoNombre = 'Reproductor';
            $this->campoRequerido = false;
        }

        $this->dispatch('abrir-offcanvas-campo');
    }

    public function editarCampo(int $id): void
    {
        $this->resetValidation();
        $campo = CampoTiempoConDios::withCount('tiempoConDios')->findOrFail($id);

        $this->seccionSeleccionadaId = (int) $campo->seccion_tiempo_con_dios_id;
        $this->campoId = $campo->id;
        $this->campoTipoId = (int) $campo->tipo_campo_tiempo_con_dios_id;
        $this->campoNombre = $campo->nombre;
        $this->campoNameId = (string) ($campo->name_id ?? '');
        $this->campoPlaceholder = (string) ($campo->placeholder ?? '');
        $this->campoInfoApoyo = (string) ($campo->informacion_de_apoyo ?? '');
        $this->campoRequerido = (bool) $campo->requerido;
        $this->campoActivo = (bool) $campo->activo;
        $this->campoHtml = (string) ($campo->html ?? '');
        $this->campoUrlImagen = (string) ($campo->url_imagen ?? '');
        $this->imagenBase64 = '';
        $this->imagenUpload = null;
        $this->campoClass = (string) ($campo->class ?: 'mb-3 col-12');
        $this->campoOrden = (int) $campo->orden;
        $this->editandoCampo = true;
        $this->campoTieneRespuestas = $campo->tiempo_con_dios_count > 0;
        $this->nameIdEditadoManualmente = true;

        if ($this->campoTipoId === 1) {
            $textoExtraido = trim(strip_tags((string) ($campo->titulo ?: $campo->html)));
            $this->campoEtiquetaPregunta = $textoExtraido;
        } else {
            $this->campoEtiquetaPregunta = '';
        }

        $this->detectarPresetDesdeClase($this->campoClass);
        $this->dispatch('abrir-offcanvas-campo');
    }

    public function seleccionarImagenExistente(string $nombreArchivo): void
    {
        $this->campoUrlImagen = $nombreArchivo;
        $this->imagenBase64 = '';
        $this->imagenUpload = null;
    }

    public function aplicarPlantillaHtml(string $plantilla): void
    {
        if ($plantilla === 'pasos') {
            $this->campoHtml = '<h5 class="mb-2"><span class="text-primary fw-bold fs-4">1.</span> <span class="my-auto fw-normal ms-3">Primer paso de oración</span></h5>'."\n"
                .'<h5 class="mb-2"><span class="text-primary fw-bold fs-4">2.</span> <span class="my-auto fw-normal ms-3">Segundo paso de reflexión</span></h5>'."\n"
                .'<h5 class="mb-2"><span class="text-primary fw-bold fs-4">3.</span> <span class="my-auto fw-normal ms-3">Tercer paso de gratitud</span></h5>';
        } elseif ($plantilla === 'divisor') {
            $this->campoHtml = '<hr class="my-4">'."\n".'<p class="text-black my-3 fs-6">Diligencia la siguiente información</p>';
        } elseif ($plantilla === 'cita') {
            $this->campoHtml = '<div class="alert alert-primary border-0 rounded-3"><i class="ti ti-quote me-2"></i>Escribe aquí una frase o versículo guía para este momento.</div>';
        }
    }

    public function guardarCampo(): void
    {
        if (! $this->seccionSeleccionadaId) {
            return;
        }

        $rules = [
            'campoTipoId' => 'required|integer|exists:tipos_campo_tiempo_con_dios,id',
            'campoNombre' => 'required|string|min:2|max:100',
            'campoClass' => 'required|string|max:200',
            'campoOrden' => 'required|integer|min:1|max:999',
            'campoActivo' => 'boolean',
        ];

        $messages = [
            'campoNombre.required' => 'El nombre interno del campo es obligatorio.',
            'campoClass.required' => 'La clase de diseño es obligatoria.',
            'campoEtiquetaPregunta.required' => 'La pregunta o etiqueta visible es obligatoria.',
            'campoNameId.required' => 'El identificador técnico (name_id) es obligatorio.',
            'campoNameId.unique' => 'Ya existe otro campo con ese identificador técnico.',
            'campoNameId.alpha_dash' => 'El identificador solo puede contener letras, números, guiones y guiones bajos.',
            'campoHtml.required' => 'El contenido HTML es obligatorio para este tipo de campo.',
            'imagenUpload.image' => 'El archivo debe ser una imagen válida.',
            'imagenUpload.max' => 'La imagen no debe superar los 2 MB.',
        ];

        if ($this->campoTipoId === 1) {
            $rules['campoEtiquetaPregunta'] = 'required|string|max:250';
            $rules['campoNameId'] = [
                'required',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('campos_tiempo_con_dios', 'name_id')->ignore($this->campoId),
            ];
            $rules['campoPlaceholder'] = 'nullable|string|max:100';
            $rules['campoInfoApoyo'] = 'nullable|string|max:255';
        } elseif ($this->campoTipoId === 2) {
            $rules['campoHtml'] = 'required|string';
        } elseif ($this->campoTipoId === 3) {
            $rules['imagenUpload'] = 'nullable|image|max:2048';
            if (trim($this->imagenBase64) === '' && ! $this->imagenUpload && trim($this->campoUrlImagen) === '') {
                $this->addError('imagenUpload', 'Debes subir/recortar una imagen o seleccionar una existente.');

                return;
            }
        } elseif ($this->campoTipoId === 5) {
            $rules['campoNameId'] = [
                'required',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('campos_tiempo_con_dios', 'name_id')->ignore($this->campoId),
            ];
        }

        $this->validate($rules, $messages);

        $datos = [
            'seccion_tiempo_con_dios_id' => $this->seccionSeleccionadaId,
            'tipo_campo_tiempo_con_dios_id' => $this->campoTipoId,
            'nombre' => trim($this->campoNombre),
            'class' => trim($this->campoClass),
            'orden' => (int) $this->campoOrden,
            'activo' => (bool) $this->campoActivo,
            'titulo' => null,
            'name_id' => null,
            'placeholder' => null,
            'requerido' => false,
            'informacion_de_apoyo' => null,
            'url_imagen' => null,
            'html' => null,
        ];

        if ($this->campoTipoId === 1) {
            $etiqueta = trim($this->campoEtiquetaPregunta);
            $datos['name_id'] = $this->campoTieneRespuestas && $this->editandoCampo
                ? CampoTiempoConDios::where('id', $this->campoId)->value('name_id')
                : trim($this->campoNameId);
            $datos['placeholder'] = trim($this->campoPlaceholder) ?: 'Escribe aquí';
            $datos['informacion_de_apoyo'] = trim($this->campoInfoApoyo) ?: null;
            $datos['requerido'] = (bool) $this->campoRequerido;
            $datos['html'] = '<h5 class="mb-1"><span class="my-auto fw-normal">'.e($etiqueta).'</span></h5>';
        } elseif ($this->campoTipoId === 2) {
            $datos['html'] = $this->campoHtml;
        } elseif ($this->campoTipoId === 3) {
            $nombreArchivo = trim($this->campoUrlImagen);
            $directorio = 'img/tiempo-con-dios';

            if (trim($this->imagenBase64) !== '' && str_contains($this->imagenBase64, ';base64,')) {
                [$meta, $contenidoBase64] = explode(';base64,', $this->imagenBase64, 2);
                $extension = str_contains($meta, 'image/png') ? 'png' : 'jpg';
                $nombreArchivo = Str::slug($this->campoNombre).'-'.time().'.'.$extension;
                Storage::disk('public')->put($directorio.'/'.$nombreArchivo, base64_decode($contenidoBase64));
            } elseif ($this->imagenUpload) {
                $nombreArchivo = Str::slug($this->campoNombre).'-'.time().'.'.$this->imagenUpload->getClientOriginalExtension();
                $this->imagenUpload->storeAs($directorio, $nombreArchivo, 'public');
            }
            $datos['url_imagen'] = $nombreArchivo;
        } elseif ($this->campoTipoId === 5) {
            $datos['name_id'] = $this->campoTieneRespuestas && $this->editandoCampo
                ? CampoTiempoConDios::where('id', $this->campoId)->value('name_id')
                : trim($this->campoNameId);
            $datos['requerido'] = (bool) $this->campoRequerido;
        }

        if ($this->editandoCampo && $this->campoId) {
            $campo = CampoTiempoConDios::findOrFail($this->campoId);
            $campo->update($datos);
            $mensaje = 'El campo ha sido actualizado correctamente.';
        } else {
            CampoTiempoConDios::create($datos);
            $mensaje = 'El campo ha sido agregado a la sección.';
        }

        $this->imagenBase64 = '';
        $this->imagenUpload = null;
        $this->dispatch('cerrar-offcanvas-campo');
        $this->dispatch('refreshSortableCampos');
        $this->dispatch('msn', [
            'icono' => 'success',
            'titulo' => '¡Operación Exitosa!',
            'texto' => $mensaje,
        ]);
    }

    public function toggleCampoActivo(int $id): void
    {
        $campo = CampoTiempoConDios::findOrFail($id);
        $campo->update(['activo' => ! $campo->activo]);

        $estado = $campo->activo ? 'activado' : 'inactivado';
        $this->dispatch('msn', [
            'icono' => 'success',
            'titulo' => 'Estado actualizado',
            'texto' => "El campo \"{$campo->nombre}\" fue {$estado}.",
        ]);
    }

    #[On('actualizarOrdenCampos')]
    public function actualizarOrdenCampos(int $seccionId, string $ordenJson): void
    {
        $nuevoOrden = json_decode($ordenJson, true);
        if (! is_array($nuevoOrden)) {
            return;
        }

        DB::transaction(function () use ($seccionId, $nuevoOrden): void {
            foreach ($nuevoOrden as $item) {
                if (isset($item['id'], $item['orden'])) {
                    CampoTiempoConDios::where('id', (int) $item['id'])
                        ->where('seccion_tiempo_con_dios_id', $seccionId)
                        ->update(['orden' => (int) $item['orden']]);
                }
            }
        });
    }

    public function eliminarCampo(int $id): void
    {
        $campo = CampoTiempoConDios::withCount('tiempoConDios')->findOrFail($id);

        if ($campo->tiempo_con_dios_count > 0) {
            $this->dispatch('msn', [
                'icono' => 'warning',
                'titulo' => 'No se puede eliminar',
                'texto' => "Este campo tiene {$campo->tiempo_con_dios_count} respuesta(s) histórica(s) de usuarios. Inactívalo para ocultarlo sin perder el historial.",
            ]);

            return;
        }

        $campo->delete();
        $this->dispatch('refreshSortableCampos');
        $this->dispatch('msn', [
            'icono' => 'success',
            'titulo' => '¡Eliminado!',
            'texto' => 'El campo fue eliminado correctamente.',
        ]);
    }

    public function abrirVistaPreviaSeccion(int $seccionId): void
    {
        $this->seccionSeleccionadaId = $seccionId;
        $this->dispatch('abrir-modal-vista-previa');
    }

    /**
     * Obtiene las imágenes existentes en la carpeta del tenant para reutilización.
     *
     * @return array<int, array{nombre: string, url: string}>
     */
    public function getImagenesExistentesProperty(): array
    {
        $archivos = Storage::disk('public')->files('img/tiempo-con-dios');
        $resultado = [];

        foreach ($archivos as $ruta) {
            $nombre = basename($ruta);
            if (preg_match('/\.(png|jpe?g|webp|gif|svg)$/i', $nombre)) {
                $resultado[] = [
                    'nombre' => $nombre,
                    'url' => tenant_asset('img/tiempo-con-dios/'.$nombre),
                ];
            }
        }

        return $resultado;
    }

    public function render(): View
    {
        $secciones = SeccionTiempoConDios::with([
            'campos' => fn ($q) => $q->with('tipo')->withCount('tiempoConDios')->orderBy('orden', 'asc')->orderBy('id', 'asc'),
        ])
            ->withCount([
                'campos',
                'campos as campos_activos_count' => fn ($q) => $q->where('activo', true),
            ])
            ->orderBy('orden', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $seccionPreview = $secciones->firstWhere('id', $this->seccionSeleccionadaId) ?? $secciones->first();
        $tiposCampo = TipoCampoTiempoConDios::orderBy('id', 'asc')->get();

        $iconosFiltrados = collect($this->iconosDisponibles)
            ->when(trim($this->busquedaIcono) !== '', function ($col) {
                $termino = Str::lower(trim($this->busquedaIcono));

                return $col->filter(fn ($ic) => str_contains(Str::lower($ic['etiqueta']), $termino) || str_contains(Str::lower($ic['clase']), $termino));
            })
            ->values();

        $totalSeccionesActivas = $secciones->where('activo', true)->count();
        $numeroPasoPreview = $seccionPreview
            ? max(1, $secciones->where('activo', true)->values()->search(fn ($s) => $s->id === $seccionPreview->id) + 1)
            : 1;

        return view('livewire.configuracion.gestionar-tiempo-con-dios', [
            'secciones' => $secciones,
            'seccionPreview' => $seccionPreview,
            'tiposCampo' => $tiposCampo,
            'iconosFiltrados' => $iconosFiltrados,
            'totalSeccionesActivas' => max(1, $totalSeccionesActivas),
            'numeroPasoPreview' => $numeroPasoPreview,
        ]);
    }
}
