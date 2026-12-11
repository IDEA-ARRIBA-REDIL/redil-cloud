<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarFormularioTrasladoAbonoRequest;
use App\Models\Inscripcion;
use App\Services\FormularioAbonoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class FormularioTrasladoAbonoController extends Controller
{
    public function editar(Request $request, Inscripcion $inscripcion, FormularioAbonoService $formulario): View
    {
        $this->verificar($request, $inscripcion);
        $actividad = $inscripcion->categoriaActividad->actividad;

        return view('contenido.paginas.actividades.formulario-traslado-abono', [
            'actividad' => $actividad, 'inscripcion' => $inscripcion, 'accion' => $request->fullUrl(),
            'elementos' => $formulario->elementos($actividad), 'guardadas' => $inscripcion->respuestasParaInforme(),
        ]);
    }

    public function actualizar(ActualizarFormularioTrasladoAbonoRequest $request, Inscripcion $inscripcion, FormularioAbonoService $formulario): RedirectResponse
    {
        $archivos = [];
        try {
            $inscripcion->getConnection()->transaction(function () use ($request, $inscripcion, $formulario, &$archivos): void {
                $inscripcion = Inscripcion::query()->lockForUpdate()->findOrFail($inscripcion->id);
                $this->verificar($request, $inscripcion);
                $elementos = $formulario->elementos($inscripcion->categoriaActividad->actividad);
                $formulario->guardar($inscripcion, $elementos, $request->validated('respuestas', []), $archivos);
            });
        } catch (Throwable $exception) {
            $formulario->limpiarArchivos($archivos);
            throw $exception;
        }

        return redirect()->to($request->fullUrl())->with('abono_aviso', 'Formulario actualizado.');
    }

    private function verificar(Request $request, Inscripcion $inscripcion): void
    {
        abort_unless($inscripcion->compra?->gestion_abonos && $inscripcion->abono_version_traslado > 0
            && (int) $request->query('version') === $inscripcion->abono_version_traslado, 404);
    }
}
