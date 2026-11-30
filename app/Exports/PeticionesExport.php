<?php

namespace App\Exports;

use App\Helpers\Helpers;
use App\Models\Peticion;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;

class PeticionesExport implements FromView
{
    public $tipo;

    public $camposPeticiones;

    public $arrayCamposInfoPersonal;

    public $arrayPasosCrecimiento;

    public $arrayDatosCongregacionales;

    public $arrayCamposExtra;

    public $parametrosBusqueda;

    public function __construct(string $tipo, $parametrosBusqueda, $camposPeticiones, $arrayCamposInfoPersonal, $arrayPasosCrecimiento, $arrayDatosCongregacionales, $arrayCamposExtra)
    {
        if ($tipo == 'sin-responder' || $tipo == 'pendientes') {
            $this->tipo = 'sin-responder';
        } elseif ($tipo == 'finalizadas' || $tipo == 'cerradas') {
            $this->tipo = 'finalizadas';
        } elseif ($tipo == 'con-seguimiento' || $tipo == 'en-proceso') {
            $this->tipo = 'con-seguimiento';
        } else {
            $this->tipo = $tipo;
        }

        $this->camposPeticiones = $camposPeticiones;
        $this->arrayCamposInfoPersonal = $arrayCamposInfoPersonal;
        $this->arrayPasosCrecimiento = $arrayPasosCrecimiento;
        $this->arrayDatosCongregacionales = $arrayDatosCongregacionales;
        $this->arrayCamposExtra = $arrayCamposExtra;
        $this->parametrosBusqueda = $parametrosBusqueda;
    }

    public function view(): View
    {
        $peticiones = collect();
        $rolActivo = auth()->user()->roles()->wherePivot('activo', true)->first();
        $campos = $this->camposPeticiones->pluck('value')->toArray();
        array_push($campos, 'id', 'user_id');

        if ($rolActivo->hasPermissionTo('peticiones.lista_peticiones_todas') || $rolActivo->hasPermissionTo('peticiones.lista_peticiones_solo_ministerio')) {
            if ($rolActivo->hasPermissionTo('peticiones.lista_peticiones_solo_ministerio')) {
                $peticiones = auth()->user()->misPeticiones();
            }

            if ($rolActivo->hasPermissionTo('peticiones.lista_peticiones_todas')) {
                $peticiones = Peticion::leftJoin('users', 'peticiones.user_id', '=', 'users.id')
                    ->leftJoin('sedes', 'users.sede_id', '=', 'sedes.id')
                    ->select('peticiones.*', 'users.foto', 'users.telefono_fijo', 'users.telefono_movil', 'users.telefono_otro', 'users.email', 'users.primer_nombre', 'users.segundo_nombre', 'users.primer_apellido', 'users.sede_id', 'sedes.nombre as nombre_sede', \DB::raw('COALESCE(users.genero, peticiones.genero_externo) as genero'))
                    ->get();
            }

        }

        if ($this->tipo == 'sin-responder') {
            $peticiones = $peticiones->where('estado', 1);
        } elseif ($this->tipo == 'finalizadas') {
            $peticiones = $peticiones->where('estado', 2);
        } elseif ($this->tipo == 'con-seguimiento') {
            $peticiones = $peticiones->where('estado', 3);
        }

        // Filtro por fechas
        $filtroFechaIni = ! empty($this->parametrosBusqueda?->filtroFechaIni)
          ? $this->parametrosBusqueda->filtroFechaIni
          : Carbon::now()->firstOfYear()->format('Y-m-d');
        $filtroFechaFin = ! empty($this->parametrosBusqueda?->filtroFechaFin)
          ? $this->parametrosBusqueda->filtroFechaFin
          : Carbon::now()->format('Y-m-d');
        $peticiones = $peticiones->whereBetween('fecha', [$filtroFechaIni, $filtroFechaFin]);

        // Filtro por persona
        if (! empty($this->parametrosBusqueda?->persona_id)) {
            $peticiones = $peticiones->whereIn('user_id', (array) $this->parametrosBusqueda->persona_id);
        }

        // filtro por tipo peticiones
        if (! empty($this->parametrosBusqueda?->filtroTipoPeticiones)) {
            $peticiones = $peticiones->whereIn('tipo_peticion_id', (array) $this->parametrosBusqueda->filtroTipoPeticiones);
        }

        // filtro por formularios de usuario
        if (! empty($this->parametrosBusqueda?->filtroFormularios)) {
            $peticiones = $peticiones->whereIn('formulario_usuario_id', (array) $this->parametrosBusqueda->filtroFormularios);
        }

        // filtro por paises
        if (! empty($this->parametrosBusqueda?->filtroPaises)) {
            $peticiones = $peticiones->whereIn('pais_id', (array) $this->parametrosBusqueda->filtroPaises);
        }

        // filtro por sedes
        if (! empty($this->parametrosBusqueda?->filtroSedes)) {
            $peticiones = $peticiones->whereIn('sede_id', (array) $this->parametrosBusqueda->filtroSedes);
        }

        // filtro por estado de asignación
        $filtroAsignacion = $this->parametrosBusqueda?->filtroAsignacion ?? '';
        if ($filtroAsignacion === 'asignadas') {
            $peticiones = $peticiones->whereNotNull('asignacion_peticion_id');
        } elseif ($filtroAsignacion === 'sin_asignar') {
            $peticiones = $peticiones->whereNull('asignacion_peticion_id');
        } elseif ($filtroAsignacion === 'asignadas_a_mi') {
            $peticiones = $peticiones->where('asignacion_peticion_id', auth()->id());
        }

        // filtro por origen (registrados / externos / todas)
        $filtroOrigen = $this->parametrosBusqueda?->filtroOrigen ?? '';
        if ($filtroOrigen === 'registrados') {
            $peticiones = $peticiones->whereNotNull('user_id');
        } elseif ($filtroOrigen === 'externos') {
            $peticiones = $peticiones->whereNull('user_id');
        }

        // filtro por desea pertenecer a la iglesia (solo externos)
        $filtroDeseaPertenecer = $this->parametrosBusqueda?->filtroDeseaPertenecer ?? '';
        if ($filtroDeseaPertenecer === 'si') {
            $peticiones = $peticiones->filter(fn ($p) => empty($p->user_id) && (bool) $p->desea_pertenecer_iglesia === true);
        } elseif ($filtroDeseaPertenecer === 'no') {
            $peticiones = $peticiones->filter(fn ($p) => empty($p->user_id) && ! $p->desea_pertenecer_iglesia);
        }

        // Busqueda por palabra clave (nombres, correos, ciudad, telefonos)
        if (! empty($this->parametrosBusqueda?->buscar)) {
            $buscar = htmlspecialchars($this->parametrosBusqueda->buscar);
            $buscar = Helpers::sanearStringConEspacios($buscar);
            $buscar = str_replace(["'"], '', $buscar);
            $buscar_array = explode(' ', $buscar);

            foreach ($buscar_array as $palabra) {
                $peticiones = $peticiones->filter(function ($peticion) use ($palabra) {
                    $nombre = $peticion->user_id
                      ? trim(($peticion->primer_nombre ?? '').' '.($peticion->segundo_nombre ?? '').' '.($peticion->primer_apellido ?? '').' '.($peticion->segundo_apellido ?? ''))
                      : ($peticion->nombre_externo ?? '');

                    $email = $peticion->user_id ? ($peticion->email ?? '') : ($peticion->email_externo ?? '');
                    $ciudad = $peticion->ciudad ?? '';
                    $telefonos = $peticion->user_id
                      ? (($peticion->telefono_fijo ?? '').' '.($peticion->telefono_movil ?? '').' '.($peticion->telefono_otro ?? ''))
                      : ($peticion->telefono_externo ?? '');

                    $textoCompleto = Helpers::sanearStringConEspacios($nombre.' '.$email.' '.$ciudad.' '.$telefonos);

                    return stristr($textoCompleto, $palabra) !== false;
                });
            }
        }

        if ($peticiones->isNotEmpty()) {
            $peticiones = $peticiones->toQuery()
                ->leftJoin('users', 'peticiones.user_id', '=', 'users.id')
                ->leftJoin('sedes', 'users.sede_id', '=', 'sedes.id')
                ->select('peticiones.*', 'users.foto', 'users.telefono_fijo', 'users.telefono_movil', 'users.telefono_otro', 'users.email', 'users.primer_nombre', 'users.segundo_nombre', 'users.primer_apellido', 'users.sede_id', 'sedes.nombre as nombre_sede', \DB::raw('COALESCE(users.genero, peticiones.genero_externo) as genero'))
                ->with([
                    'pais',
                    'tipoPeticion',
                    'autorCreacion' => fn ($query) => $query->withTrashed(),
                    'asignado' => fn ($query) => $query->withTrashed(),
                    'formularioUsuario',
                    'usuario.sede',
                ])
                ->orderBy('peticiones.id', 'desc')
                ->get();

            $peticiones->map(function ($peticion) {

                if ($peticion->estado) {
                    $peticion->estado = Helpers::estadoPeticion($peticion->estado);
                }

                if ($peticion->autor_creacion_id) {
                    // usuarioCreacion
                    $usuarioCreacion = $peticion->autorCreacion;
                    $peticion->usuarioCreacion = ($usuarioCreacion && $peticion->user_id != $usuarioCreacion->id)
                    ? $usuarioCreacion->nombre(3)
                    : 'Autogestión';
                } else {
                    $peticion->usuarioCreacion = 'Autogestión';
                }

                if ($peticion->user_id) {
                    $peticion->nombre_solicitante = $peticion->primer_nombre.' '.$peticion->segundo_nombre.' '.$peticion->primer_apellido;
                    $peticion->email_solicitante = $peticion->email;

                    $telefonosArray = [];
                    $peticion->telefono_fijo ? array_push($telefonosArray, $peticion->telefono_fijo) : '';
                    $peticion->telefono_movil ? array_push($telefonosArray, $peticion->telefono_movil) : '';
                    $peticion->telefono_otro ? array_push($telefonosArray, $peticion->telefono_otro) : '';
                    $peticion->telefono_solicitante = $telefonosArray ? implode(', ', $telefonosArray) : 'Sin datos';

                    $peticion->genero_solicitante = $peticion->genero == 1 ? 'Mujer' : 'Hombre';
                    $peticion->nombreSede = $peticion->nombre_sede ?? ($peticion->usuario?->sede?->nombre ?? 'Sin sede');
                } else {
                    $peticion->nombre_solicitante = $peticion->nombre_externo;
                    $peticion->email_solicitante = $peticion->email_externo;
                    $peticion->telefono_solicitante = $peticion->telefono_externo;
                    $peticion->genero_solicitante = $peticion->genero_externo == 1 ? 'Mujer' : 'Hombre';
                    $peticion->nombreSede = 'N/A';
                }

                if ($peticion->pais_id) {
                    $peticion->paisNombre = $peticion->pais ? $peticion->pais->nombre : 'No indicado';
                } else {
                    $peticion->paisNombre = 'No indicado';
                }

                $usuarioAsignado = $peticion->asignado;
                $peticion->asignado_a = $usuarioAsignado ? $usuarioAsignado->nombre(3) : 'Sin asignar';
            });
        } else {
            $peticiones = collect();
        }

        return view('contenido.paginas.peticiones.exportar.exportarPeticiones', [
            'peticiones' => $peticiones,
            'tipo' => $this->tipo,
            'camposPeticiones' => $this->camposPeticiones,
            'arrayCamposInfoPersonal' => $this->arrayCamposInfoPersonal,
            'arrayPasosCrecimiento' => $this->arrayPasosCrecimiento,
            'arrayDatosCongregacionales' => $this->arrayDatosCongregacionales,
            'arrayCamposExtra' => $this->arrayCamposExtra,
        ]);
    }
}
