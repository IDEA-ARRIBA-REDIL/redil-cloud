<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\Compra;
use App\Models\Inscripcion;
use App\Models\RespuestaElementoFormulario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;

class FormularioAbonoService
{
    public function permiteEdicion(Actividad $actividad): bool
    {
        return filter_var($actividad->editar_formulario, FILTER_VALIDATE_BOOL);
    }

    public function permiteEditarCompra(Compra $compra, Actividad $actividad): bool
    {
        return (int) $compra->actividad_id === (int) $actividad->id
            && $this->permiteEdicion($actividad)
            && app(AbonosActividadService::class)->aplica($actividad)
            && app(AccesoCompraAbonos::class)->permite($compra);
    }

    public function elementos(Actividad $actividad): Collection
    {
        return $this->elementosParaVista($actividad)
            ->reject(fn ($elemento) => $elemento->tipoElemento->clase === 'encabezado');
    }

    public function elementosParaVista(Actividad $actividad): Collection
    {
        return $actividad->elementos()->where('visible', true)->with(['tipoElemento', 'opciones'])->orderBy('orden')->get()
            ->filter(fn ($elemento) => $elemento->tipoElemento?->clase === 'encabezado'
                || isset(RespuestaElementoFormulario::COLUMNAS_POR_TIPO[$elemento->tipoElemento?->clase]));
    }

    public function reglas(Collection $elementos, ?Inscripcion $inscripcion = null): array
    {
        $reglas = ['respuestas' => ['array']];
        $guardadas = $inscripcion?->respuestasParaInforme();
        foreach ($elementos as $elemento) {
            $tipo = $elemento->tipoElemento->clase;
            $campo = 'respuestas.'.$elemento->id;
            $opciones = $elemento->opciones->modelKeys();
            $columna = RespuestaElementoFormulario::COLUMNAS_POR_TIPO[$tipo];
            $archivoGuardado = in_array($tipo, ['archivo', 'imagen'], true) && filled($guardadas?->get($elemento->id)?->$columna);
            $reglas[$campo] = [
                $elemento->required && ! $archivoGuardado ? 'required' : 'nullable',
                ...match ($tipo) {
                    'corta' => ['string', 'min:'.($elemento->long_min ?? 0), 'max:'.min(100, $elemento->long_max ?: 100)],
                    'larga' => ['string', 'min:'.($elemento->long_min ?? 0), 'max:'.($elemento->long_max ?: 65535)],
                    'si_no' => [Rule::in(['0', '1'])],
                    'unica_respuesta' => [Rule::in($opciones)],
                    'multiple_respuesta' => ['array'],
                    'fecha' => ['date_format:Y-m-d'],
                    'numero' => ['integer', 'between:-2147483648,2147483647'],
                    'moneda' => ['numeric'],
                    'archivo' => [File::types(['pdf', 'docx', 'doc'])->max($this->pesoMaximo($elemento->peso_maximo, 10))],
                    'imagen' => [File::image()->max($this->pesoMaximo($elemento->peso_maximo, 5))],
                },
            ];
            if ($tipo === 'multiple_respuesta') {
                $reglas[$campo.'.*'] = ['required', 'distinct', Rule::in($opciones)];
            }
            if ($tipo === 'imagen' && ($elemento->ancho > 0 || $elemento->largo > 0)) {
                $dimensiones = Rule::dimensions();
                if ($elemento->ancho > 0) {
                    $dimensiones->maxWidth((int) $elemento->ancho);
                }
                if ($elemento->largo > 0) {
                    $dimensiones->maxHeight((int) $elemento->largo);
                }
                $reglas[$campo][] = $dimensiones;
            }
        }

        return $reglas;
    }

    public function atributos(Collection $elementos): array
    {
        return $elementos->mapWithKeys(fn ($elemento) => ['respuestas.'.$elemento->id => $elemento->titulo])->all();
    }

    /** El llamador agrega las rutas nuevas para limpiarlas si la transacción falla. */
    public function guardar(Inscripcion $inscripcion, Collection $elementos, array $respuestas, array &$archivos): void
    {
        $anteriores = $inscripcion->respuestasParaInforme();
        foreach ($elementos as $elemento) {
            $tipo = $elemento->tipoElemento->clase;
            $columna = RespuestaElementoFormulario::COLUMNAS_POR_TIPO[$tipo];
            $dato = $respuestas[$elemento->id] ?? null;
            $respuesta = $anteriores->get($elemento->id);
            if ($dato instanceof UploadedFile) {
                $directorio = $tipo === 'imagen' ? 'img/actividades/respuesta-formularios' : 'archivos/actividades';
                $ruta = $dato->store($directorio);
                if (! $ruta) {
                    throw ValidationException::withMessages(['respuestas.'.$elemento->id => 'El archivo no se pudo guardar.']);
                }
                $archivos[] = $ruta;
                $dato = basename($ruta);
            } elseif (blank($dato)) {
                if (! in_array($tipo, ['archivo', 'imagen'], true)) {
                    $respuesta?->delete();
                }

                continue;
            }

            $respuesta ??= new RespuestaElementoFormulario(['elemento_formulario_actividad_id' => $elemento->id]);
            $respuesta->fill([
                'inscripcion_id' => $inscripcion->id,
                'compra_id' => $inscripcion->compra_id,
                'user_id' => $inscripcion->user_id,
                $columna => is_array($dato) ? implode(',', $dato) : $dato,
            ])->save();
        }
    }

    public function reglasAdicionales(Actividad $actividad): array
    {
        return $actividad->camposAdicionales->mapWithKeys(fn ($campo) => [
            'camposAdicionales.'.$campo->id => [$campo->obligatorio ? 'required' : 'nullable', 'string', 'max:100'],
        ])->all();
    }

    public function guardarAdicionales(Actividad $actividad, Inscripcion $inscripcion, array $adicionales): void
    {
        if ($actividad->camposAdicionales->isEmpty()) {
            return;
        }

        $registros = $this->camposAdicionalesDeCompra($inscripcion);
        $guardados = $this->adicionalesParaEdicion($inscripcion);
        foreach ($actividad->camposAdicionales as $campo) {
            $respuesta = $adicionales[$campo->id] ?? null;
            if (blank($respuesta)) {
                (clone $registros)->where('campo_adicional_id', $campo->id)->delete();
                unset($guardados[$campo->id]);

                continue;
            }

            $registros->updateOrCreate(['campo_adicional_id' => $campo->id], [
                'actividad_id' => $actividad->id, 'respuesta' => $respuesta, 'user_id' => $inscripcion->user_id,
            ]);
            $guardados[$campo->id] = $respuesta;
        }
        if ($guardados !== [] || $inscripcion->json_campos_adicionales !== null) {
            $inscripcion->update(['json_campos_adicionales' => json_encode($guardados, JSON_THROW_ON_ERROR)]);
        }
    }

    public function adicionalesParaEdicion(Inscripcion $inscripcion): array
    {
        $guardados = json_decode($inscripcion->json_campos_adicionales ?? 'null', true);

        return is_array($guardados) ? $guardados : $this->camposAdicionalesDeCompra($inscripcion)->pluck('respuesta', 'campo_adicional_id')->all();
    }

    public function limpiarArchivos(array $archivos): void
    {
        if ($archivos !== []) {
            Storage::delete($archivos);
        }
    }

    private function camposAdicionalesDeCompra(Inscripcion $inscripcion): HasMany
    {
        $compra = $inscripcion->compra;
        $campos = $compra->camposAdicionales()->where('actividad_id', $compra->actividad_id);
        if ($compra->inscripciones()->withTrashed()->whereKeyNot($inscripcion->id)->exists()) {
            $campos->where('user_id', $inscripcion->user_id);
        }

        return $campos;
    }

    private function pesoMaximo(?int $peso, int $defecto): int
    {
        return 1024 * ($peso > 0 ? $peso : $defecto);
    }
}
