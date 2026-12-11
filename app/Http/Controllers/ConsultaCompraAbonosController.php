<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecuperarCompraAbonosRequest;
use App\Models\Actividad;
use App\Models\Compra;
use App\Services\AbonosActividadService;
use App\Services\AccesoCompraAbonos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConsultaCompraAbonosController extends Controller
{
    public function consultar(RecuperarCompraAbonosRequest $request, Actividad $actividad, AbonosActividadService $abonos, AccesoCompraAbonos $acceso): RedirectResponse
    {
        abort_unless($abonos->aplica($actividad) && $actividad->muestraConsultaComprasAbonos(), 404);

        $email = mb_strtolower($request->validated('email'));
        $compra = Compra::query()
            ->where('actividad_id', (string) $actividad->id)
            ->where('gestion_abonos', true)
            ->whereNull('user_id')
            ->whereRaw('LOWER(email_comprador) = ?', [$email])
            ->find($request->integer('compra_id'));

        $respuesta = $request->boolean('desde_carrito')
            ? redirect()->route('carrito.abonoCarrito', ['compra' => 0, 'actividad' => $actividad, 'primeraVez' => 1])
            : redirect()->route('actividades.perfil', $actividad);

        if (! $compra) {
            return $respuesta->withErrors(['compra_id' => 'Verifica el número de compra y el correo registrado.'], 'consultaCompraAbonos')
                ->withInput($request->only(['compra_id', 'email']));
        }

        $acceso->conceder($compra);

        return $respuesta->with('abono_consulta_compra', ['id' => $compra->id, 'actividad_id' => $actividad->id]);
    }

    public function recuperar(Request $request, Compra $compra, AccesoCompraAbonos $acceso): RedirectResponse
    {
        $acceso->conceder($compra, (string) $request->query('contacto'));

        return $this->abrirCompra($compra);
    }

    private function abrirCompra(Compra $compra): RedirectResponse
    {
        return redirect()->route('carrito.abonoCarrito', ['compra' => $compra, 'actividad' => $compra->actividad_id, 'primeraVez' => 0]);
    }
}
