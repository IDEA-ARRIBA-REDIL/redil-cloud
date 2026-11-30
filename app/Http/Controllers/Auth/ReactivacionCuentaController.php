<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Configuracion;
use App\Models\ReporteBajaAlta;
use App\Models\TipoBajaAlta;
use App\Models\User;
use App\Notifications\NotificacionReactivacionCuenta;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReactivacionCuentaController extends Controller
{
    /**
     * Muestra el formulario para solicitar la reactivación de la cuenta.
     * Si el usuario llegó desde el error del Login, el email se carga por defecto.
     */
    public function mostrarFormulario(Request $request): View
    {
        return view('contenido.authentications.reactivar-solicitud', [
            'email' => $request->query('email'),
            'configuracion' => Configuracion::first(),
        ]);
    }

    /**
     * Recibe la solicitud con el correo del usuario, valida que sea un usuario
     * dado de baja y le envía un correo electrónico con un enlace firmado temporal
     * para reactivarse.
     */
    public function enviarEnlaceReactivacion(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // 1. Normalizar correo y buscar únicamente usuarios dados de baja (SoftDeletes).
        $email = Str::lower(trim((string) $request->email));
        $usuario = User::onlyTrashed()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (! $usuario) {
            // Si el correo no existe o el usuario no está dado de baja, se devuelve una respuesta genérica.
            return back()->with('error', 'No se ha encontrado ninguna cuenta dada de baja asociada a este correo.');
        }

        // 2. Generar la URL firmada temporal (expira en 30 minutos).
        $urlFirmada = URL::temporarySignedRoute(
            'auth.reactivar.procesar',
            now()->addMinutes(30),
            ['id' => $usuario->id]
        );

        // 3. Enviar la notificación al usuario.
        $usuario->notify(new NotificacionReactivacionCuenta($urlFirmada));

        return back()->with('success', 'Se ha enviado un enlace a tu correo electrónico para reactivar la cuenta.');
    }

    /**
     * Procesa la URL firmada cuando el usuario hace clic desde el correo.
     * Restaura la cuenta (quita el deleted_at) y registra el alta en la bitácora.
     */
    public function restaurarCuenta(Request $request, int|string $id): RedirectResponse
    {
        // 1. Encontrar únicamente al usuario dado de baja.
        $usuario = User::onlyTrashed()->findOrFail($id);

        // 2. Restaurar la cuenta y registrar el movimiento de alta en reporte_bajas_altas.
        DB::transaction(function () use ($usuario): void {
            $usuario->restore();

            $motivoAlta = TipoBajaAlta::where('dado_alta', true)->first()
                ?? TipoBajaAlta::firstOrCreate(
                    ['nombre' => 'Regreso'],
                    ['dado_baja' => false, 'dado_alta' => true]
                );

            $reporte = new ReporteBajaAlta;
            $reporte->observaciones = 'Reactivación de cuenta por correo electrónico.';
            $reporte->tipo_baja_alta_id = $motivoAlta->id;
            $reporte->user_id = $usuario->id;
            $reporte->fecha = Carbon::now()->format('Y-m-d');
            $reporte->dado_baja = false;

            if (Schema::hasColumn('reporte_bajas_altas', 'autor_id')) {
                $reporte->autor_id = $usuario->id;
            }

            $reporte->save();
        });

        // 3. Redirigir al inicio de sesión con mensaje de confirmación.
        return redirect()->route('login')->with('success', 'Tu cuenta ha sido reactivada exitosamente. Por favor, inicia sesión de nuevo.');
    }
}
