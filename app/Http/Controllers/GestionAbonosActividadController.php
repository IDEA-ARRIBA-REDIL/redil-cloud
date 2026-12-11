<?php

namespace App\Http\Controllers;

use App\Http\Requests\GestionarAbonoActividadRequest;
use App\Models\Actividad;
use App\Models\Compra;
use App\Models\Inscripcion;
use App\Models\Pago;
use App\Models\User;
use App\Services\AbonosActividadService;
use App\Services\EstadoFinancieroService;
use App\Services\GestionAbonosActividad;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class GestionAbonosActividadController extends Controller
{
    public function __construct(private GestionAbonosActividad $gestion) {}

    public function index(Request $request, Actividad $actividad, EstadoFinancieroService $finanzas, AbonosActividadService $abonos): View
    {
        abort_unless(GestionAbonosActividad::puede($request->user()), 403);
        $compras = $this->compras($actividad);
        $detalle = $request->integer('compra') ? (clone $compras)->findOrFail($request->integer('compra')) : null;

        return view('contenido.paginas.actividades.gestion-abonos', [
            'actividad' => $actividad,
            'compras' => $compras->with(['inscripciones.user', 'moneda'])->latest('id')->paginate(20),
            'detalle' => $detalle?->load(['pagos.estadoPago', 'pagos.tipoPago', 'inscripciones' => fn ($query) => $query->withTrashed()->withExists('asistencias')->with('user')]),
            'aprobados' => $detalle ? $finanzas->pagosAprobados($detalle)->pluck('id')->all() : [],
            'enCurso' => $detalle ? $abonos->intentosVigentes($detalle)->pluck('id')->all() : [],
            'movimientos' => $detalle?->getConnection()->table('actividad_abono_movimientos')->where('compra_id', $detalle->id)->latest('id')->get() ?? collect(),
            'permisos' => collect(GestionAbonosActividad::PERMISOS)->mapWithKeys(fn ($permiso) => [$permiso => GestionAbonosActividad::puede($request->user(), $permiso)]),
        ]);
    }

    public function archivar(GestionarAbonoActividadRequest $request, Actividad $actividad, Compra $compra, Pago $pago): RedirectResponse
    {
        $this->compras($actividad)->findOrFail($compra->id);
        abort_unless((int) $pago->compra_id === (int) $compra->id, 404);
        $this->gestion->archivar($pago, $request->user(), $request->validated('motivo'));

        return $this->volver($actividad, $compra, 'El intento quedó archivado en el historial interno.');
    }

    public function cancelarCompra(GestionarAbonoActividadRequest $request, Actividad $actividad, Compra $compra): RedirectResponse
    {
        $this->compras($actividad)->findOrFail($compra->id);
        $this->gestion->cancelar($compra, $request->user(), $request->validated('motivo'));

        return $this->volver($actividad, $compra, 'Compra cancelada.');
    }

    public function cancelarInscripcion(GestionarAbonoActividadRequest $request, Actividad $actividad, Compra $compra, Inscripcion $inscripcion): RedirectResponse
    {
        $this->verificarInscripcion($actividad, $compra, $inscripcion);
        $this->gestion->cancelar($compra, $request->user(), $request->validated('motivo'), $inscripcion);

        return $this->volver($actividad, $compra, 'Inscripción cancelada.');
    }

    public function trasladar(GestionarAbonoActividadRequest $request, Actividad $actividad, Compra $compra, Inscripcion $inscripcion): RedirectResponse
    {
        $this->verificarInscripcion($actividad, $compra, $inscripcion);
        $inscrito = $this->persona($request->validated('inscrito'), 'inscrito');
        $documentoComprador = $request->validated('comprador');
        $comprador = $documentoComprador ? $this->persona($documentoComprador, 'comprador') : null;
        $traslado = $this->gestion->trasladar($inscripcion, $inscrito, $comprador, $request->user(), $request->validated('motivo'));

        return $this->volver($actividad, $compra, 'Traslado guardado.')->with('enlace_formulario', URL::temporarySignedRoute(
            'abonos.formularioTraslado', now()->addDays(7), ['inscripcion' => $traslado, 'version' => $traslado->abono_version_traslado],
        ));
    }

    public function enlaceFormulario(Request $request, Actividad $actividad, Compra $compra, Inscripcion $inscripcion): RedirectResponse
    {
        abort_unless(GestionAbonosActividad::puede($request->user(), GestionAbonosActividad::TRASLADAR), 403);
        $this->verificarInscripcion($actividad, $compra, $inscripcion);
        abort_unless($inscripcion->abono_version_traslado > 0, 404);

        return $this->volver($actividad, $compra, 'Enlace del formulario generado.')->with('enlace_formulario', URL::temporarySignedRoute(
            'abonos.formularioTraslado', now()->addDays(7), ['inscripcion' => $inscripcion, 'version' => $inscripcion->abono_version_traslado],
        ));
    }

    private function verificarInscripcion(Actividad $actividad, Compra $compra, Inscripcion $inscripcion): void
    {
        $this->compras($actividad)->findOrFail($compra->id);
        abort_unless((int) $inscripcion->compra_id === (int) $compra->id
            && (int) $inscripcion->categoriaActividad?->actividad_id === (int) $actividad->id, 404);
    }

    private function compras(Actividad $actividad): Builder
    {
        abort_unless(app(AbonosActividadService::class)->aplica($actividad), 404);

        return Compra::query()->where('gestion_abonos', true)->where('actividad_id', (string) $actividad->id);
    }

    private function persona(string $identificacion, string $campo): User
    {
        $personas = User::query()->where('identificacion', $identificacion)->take(2)->get();
        if ($personas->count() !== 1) {
            throw ValidationException::withMessages([$campo => 'La identificación debe corresponder a una sola persona registrada en esta congregación.']);
        }

        return $personas->first();
    }

    private function volver(Actividad $actividad, Compra $compra, string $mensaje): RedirectResponse
    {
        return redirect()->route('abonos.gestion.index', ['actividad' => $actividad, 'compra' => $compra->id])->with('abono_aviso', $mensaje);
    }
}
