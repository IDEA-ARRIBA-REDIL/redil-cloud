<?php

namespace App\Http\Requests;

use App\Models\ConfiguracionRv;
use App\Models\SeccionRv;
use App\Services\CatalogoEvaluacionRuedaDeLaVida;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GuardarEvaluacionRuedaDeLaVidaRequest extends FormRequest
{
    /** @var Collection<int, SeccionRv>|null */
    private ?Collection $areas = null;

    private ?array $catalogo = null;

    protected $redirectRoute = 'ruedaDeLaVida.nueva';

    /** @return Collection<int, SeccionRv> */
    public function areasEvaluables(): Collection
    {
        return $this->areas ??= SeccionRv::query()->where('tipo_seccion_id', 1)
            ->with('campos')->orderBy('orden')->orderBy('id')->get();
    }

    public function rules(): array
    {
        $catalogo = $this->catalogoEvaluado();
        $rules = [
            'firma_catalogo' => ['sometimes', 'required', 'string', 'size:64'],
            'metas' => ['sometimes', 'array', 'max:'.$catalogo['max_metas']],
            'metas.*' => ['required', 'array:nombre,seccion_rv_id,habitos'],
            'metas.*.nombre' => ['required', 'string', 'max:150'],
            'metas.*.seccion_rv_id' => ['required', 'integer', Rule::in($this->areasEvaluables()->modelKeys())],
            'metas.*.habitos' => ['sometimes', 'array', 'max:'.$catalogo['max_habitos_por_meta']],
            'metas.*.habitos.*' => ['nullable', 'string', 'max:150'],
        ];

        foreach ($this->areasEvaluables() as $area) {
            foreach ($area->campos as $campo) {
                $claves = '-'.$campo->id.'-seccion-'.$area->id;
                $rules['campo'.$claves] = ['required', 'integer', 'between:0,'.$area->maximoCalificacion()];
                if ($campo->abierto) {
                    $rules['campo-abierto'.$claves] = ['nullable', 'string', 'max:255'];
                }
            }
        }

        return $rules;
    }

    public function catalogoEvaluado(): array
    {
        return $this->catalogo ??= CatalogoEvaluacionRuedaDeLaVida::capturar($this->areasEvaluables(), ConfiguracionRv::actual());
    }

    protected function prepareForValidation(): void
    {
        foreach ($this->areasEvaluables() as $area) {
            foreach ($area->campos->where('abierto', true) as $campo) {
                $claveActual = 'campo-abierto-'.$campo->id.'-seccion-'.$area->id;
                $claveAnterior = 'campo-abierto-'.$campo->id.'-seccion'.$area->id;

                if ($this->missing($claveActual) && $this->has($claveAnterior)) {
                    $this->merge([$claveActual => $this->input($claveAnterior)]);
                }
            }
        }
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $firma = $this->input('firma_catalogo');
                if (is_string($firma) && ! hash_equals(CatalogoEvaluacionRuedaDeLaVida::firma($this->catalogoEvaluado()), $firma)) {
                    $validator->errors()->add('evaluacion', 'Las preguntas o reglas cambiaron. Revisa el formulario actualizado antes de guardar.');
                }

                if ($this->areasEvaluables()->every(fn (SeccionRv $area): bool => $area->campos->isEmpty())) {
                    $validator->errors()->add('evaluacion', 'La Rueda de la Vida todavía no tiene preguntas disponibles.');
                }

                $camposVigentes = $validator->getRules();
                foreach (array_keys($this->all()) as $clave) {
                    if (preg_match('/^campo-(?:abierto-)?\d+-seccion-\d+$/D', (string) $clave) && ! isset($camposVigentes[$clave])) {
                        $validator->errors()->add('evaluacion', 'Las preguntas cambiaron mientras completabas la evaluación. Revisa el formulario actualizado.');

                        break;
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'metas.max' => 'Puedes registrar hasta :max metas por evaluación.',
            'metas.*.nombre.required' => 'Ingresa el nombre de cada meta.',
            'metas.*.nombre.max' => 'El nombre de cada meta admite hasta :max caracteres.',
            'metas.*.seccion_rv_id.required' => 'Selecciona un área para cada meta.',
            'metas.*.seccion_rv_id.in' => 'Selecciona un área de vida disponible para cada meta.',
            'metas.*.habitos.max' => 'Puedes registrar hasta :max hábitos en cada meta.',
            'metas.*.habitos.*.max' => 'El nombre de cada hábito admite hasta :max caracteres.',
        ];
    }

    public function attributes(): array
    {
        $atributos = [];
        foreach ($this->areasEvaluables() as $area) {
            foreach ($area->campos as $campo) {
                $claves = '-'.$campo->id.'-seccion-'.$area->id;
                $atributos['campo'.$claves] = 'la calificación de '.($campo->nombre ?: 'la pregunta abierta').' ('.$area->nombre_seccion.')';
                $atributos['campo-abierto'.$claves] = 'el nombre del hábito personalizado ('.$area->nombre_seccion.')';
            }
        }

        return $atributos;
    }
}
