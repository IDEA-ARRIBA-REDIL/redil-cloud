<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class ConfiguracionTiempoConDiosController extends Controller
{
    /**
     * Muestra la vista de configuración de secciones y campos de Mi Tiempo con Dios.
     */
    public function index(): View
    {
        $rolActivo = auth()->user()?->roles()->wherePivot('activo', true)->first();
        abort_if($rolActivo === null, 403, 'No tienes los permisos necesarios.');
        $rolActivo->verificacionDelPermiso('configuraciones.subitem_tiempo_con_dios');

        return view('contenido.paginas.configuracion.tiempo-con-dios.index');
    }
}
