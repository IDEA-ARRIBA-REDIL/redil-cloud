<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarAvancesRuedaDeLaVidaRequest;
use App\Http\Requests\GuardarEvaluacionRuedaDeLaVidaRequest;
use App\Models\Configuracion;
use App\Models\ConfiguracionRv;
use App\Models\HabitoUsuarioRv;
use App\Models\MetaUsuarioRv;
use App\Models\RuedaDeLaVidaUser;
use App\Models\SeccionRv;
use App\Services\CatalogoEvaluacionRuedaDeLaVida;
use App\Services\ConsultarResumenRuedaDeLaVida;
use App\Services\RegistrarAvancesRuedaDeLaVida;
use App\Services\RegistrarEvaluacionRuedaDeLaVida;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class RuedaDeLaVidaController extends Controller
{
    public function gestor(): RedirectResponse
    {
        $tieneEvaluaciones = auth()->user()->ruedasDeLaVida()->exists();

        return redirect()->route($tieneEvaluaciones ? 'ruedaDeLaVida.historial' : 'ruedaDeLaVida.bienvenida');
    }

    public function historial(): View
    {
        $usuario = auth()->user();
        $configuracionRv = ConfiguracionRv::actual();
        $ruedasDeLaVida = $usuario->ruedasDeLaVida()->orderBy('created_at')->orderBy('id')->paginate(10);

        return view(
            'contenido.paginas.rueda-de-la-vida.historial',
            [
                'usuario' => $usuario,
                'configuracionRv' => $configuracionRv,
                'ruedasDeLaVida' => $ruedasDeLaVida,
            ]
        );
    }

    public function bienvenida(): View
    {
        $usuario = auth()->user();
        $configuracionRv = ConfiguracionRv::actual();

        $configuracion = Configuracion::first();

        return view(
            'contenido.paginas.rueda-de-la-vida.bienvenida',
            [
                'usuario' => $usuario,
                'configuracionRv' => $configuracionRv,
                'configuracion' => $configuracion,

            ]
        );
    }

    public function finalizada(): View
    {
        $usuario = auth()->user();
        $configuracionRv = ConfiguracionRv::actual();
        $configuracion = Configuracion::first();

        return view(
            'contenido.paginas.rueda-de-la-vida.exitosa',
            [
                'usuario' => $usuario,
                'configuracionRv' => $configuracionRv,
                'configuracion' => $configuracion,

            ]
        );
    }

    public function gestionar(): View
    {
        $configuracionRv = ConfiguracionRv::actual();

        return view('contenido.paginas.rueda-de-la-vida.gestionar', [
            'configuracionRv' => $configuracionRv,
        ]);
    }

    public function resumen(RuedaDeLaVidaUser $rueda, ConsultarResumenRuedaDeLaVida $consulta): View
    {
        return view('contenido.paginas.rueda-de-la-vida.resumen', $consulta->consultar($rueda) + [
            'rueda' => $rueda,
        ]);
    }

    public function nueva(): View
    {
        $secciones = SeccionRv::with(['tipoSeccion', 'campos'])->orderBy('orden')->orderBy('id')->get();
        $seccionesContador = $secciones->where('tipo_seccion_id', 1);
        $seccionesContadorPromedios = $seccionesContador->filter(fn (SeccionRv $seccion): bool => $seccion->campos->isNotEmpty());
        $cantidadTotalSecciones = $secciones->count();
        $configuracion = Configuracion::first();
        $configuracionRv = ConfiguracionRv::actual();

        return view(
            'contenido.paginas.rueda-de-la-vida.nueva',
            [
                'secciones' => $secciones,
                'cantidadTotalSecciones' => $cantidadTotalSecciones,
                'configuracion' => $configuracion,
                'configuracionRv' => $configuracionRv,
                'seccionesContadorPromedios' => $seccionesContadorPromedios,
                'seccionesContador' => $seccionesContador,
                'firmaCatalogo' => CatalogoEvaluacionRuedaDeLaVida::firma(
                    CatalogoEvaluacionRuedaDeLaVida::capturar($seccionesContador, $configuracionRv),
                ),
            ]
        );
    }

    public function crear(GuardarEvaluacionRuedaDeLaVidaRequest $request, RegistrarEvaluacionRuedaDeLaVida $registrar): RedirectResponse
    {
        $registrar->registrar($request->user(), $request->areasEvaluables(), $request->validated(), $request->catalogoEvaluado());

        return redirect()->route('ruedaDeLaVida.finalizada');
    }

    public function avancesHabitos(MetaUsuarioRv $meta, RegistrarAvancesRuedaDeLaVida $avances): JsonResponse
    {
        $periodoActualInicio = $avances->periodoActual($meta->ruedaDeLaVida);

        $habitos = $meta->habitos()->with('avances')->get()->map(function ($habito) use ($periodoActualInicio) {
            $periodoStr = $periodoActualInicio->toDateString();
            $avancePeriodoActual = $habito->avances
                ->first(fn ($a) => $a->periodo_inicio->toDateString() === $periodoStr);

            return [
                'id' => $habito->id,
                'nombre' => $habito->nombre,
                'avances' => $habito->avances->map(fn ($a) => [
                    'periodo_inicio' => $a->periodo_inicio->toDateString(),
                    'puntaje' => $a->puntaje,
                ]),
                'puntaje_actual' => $avancePeriodoActual?->puntaje,
                'periodo_registrado' => ! is_null($avancePeriodoActual),
            ];
        });

        return response()->json([
            'habitos' => $habitos,
            'periodo_actual_inicio' => $periodoActualInicio->toDateString(),
            'ya_registrado' => $habitos->isNotEmpty() && $habitos->every(fn ($h) => $h['periodo_registrado']),
        ]);
    }

    public function guardarAvanceHabitos(GuardarAvancesRuedaDeLaVidaRequest $request, MetaUsuarioRv $meta, RegistrarAvancesRuedaDeLaVida $avances): JsonResponse
    {
        return $this->respuestaGuardadoAvance($avances->registrar($meta, $request->validated('puntajes')));
    }

    public function avancesHabito(HabitoUsuarioRv $habito, RegistrarAvancesRuedaDeLaVida $avances): JsonResponse
    {
        $habito->load('avances');
        $periodoActualInicio = $avances->periodoActual($habito->meta->ruedaDeLaVida);

        $periodoStr = $periodoActualInicio->toDateString();
        $avancePeriodoActual = $habito->avances
            ->first(fn ($a) => $a->periodo_inicio->toDateString() === $periodoStr);

        $ultimoAvance = $habito->avances->last();

        return response()->json([
            'id' => $habito->id,
            'nombre' => $habito->nombre,
            'avances' => $habito->avances->map(fn ($a) => [
                'periodo_inicio' => $a->periodo_inicio->toDateString(),
                'puntaje' => $a->puntaje,
            ]),
            'periodo_actual_inicio' => $periodoActualInicio->toDateString(),
            'periodo_registrado' => ! is_null($avancePeriodoActual),
            'puntaje_actual' => $avancePeriodoActual?->puntaje,
            'puntaje_anterior' => $ultimoAvance?->puntaje ?? 0,
        ]);
    }

    public function guardarAvanceHabito(GuardarAvancesRuedaDeLaVidaRequest $request, HabitoUsuarioRv $habito, RegistrarAvancesRuedaDeLaVida $avances): JsonResponse
    {
        return $this->respuestaGuardadoAvance(
            $avances->registrar($habito->meta, [$habito->getKey() => $request->validated('puntaje')])
        );
    }

    private function respuestaGuardadoAvance(int $cantidad): JsonResponse
    {
        if ($cantidad === 0) {
            return response()->json(['error' => 'Los hábitos enviados ya tienen un avance en este período.'], 422);
        }

        return response()->json([
            'success' => true,
            'mensaje' => 'Avance registrado correctamente.',
        ]);
    }
}
