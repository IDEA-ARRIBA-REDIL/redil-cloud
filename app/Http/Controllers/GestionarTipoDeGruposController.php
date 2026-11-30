<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\TipoGrupo;
use App\Models\TipoUsuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GestionarTipoDeGruposController extends Controller
{
    /**
     * Muestra la lista de tipos de grupos para modificar.
     */
    public function listar(Request $request)
    {
        $buscar = trim($request->input('buscar', ''));

        $tiposGrupos = TipoGrupo::query()
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(function ($q) use ($buscar) {
                    $q->whereRaw(
                        "translate(nombre, 'áéíóúÁÉÍÓÚäëïöüÄËÏÖÜñÑ', 'aeiouAEIOUaeiouAEIOUnN') ILIKE translate(?, 'áéíóúÁÉÍÓÚäëïöüÄËÏÖÜñÑ', 'aeiouAEIOUaeiouAEIOUnN')",
                        ["%{$buscar}%"]
                    )->orWhereRaw(
                        "translate(COALESCE(nombre_plural, ''), 'áéíóúÁÉÍÓÚäëïöüÄËÏÖÜñÑ', 'aeiouAEIOUaeiouAEIOUnN') ILIKE translate(?, 'áéíóúÁÉÍÓÚäëïöüÄËÏÖÜñÑ', 'aeiouAEIOUaeiouAEIOUnN')",
                        ["%{$buscar}%"]
                    )->orWhereRaw(
                        "translate(COALESCE(descripcion, ''), 'áéíóúÁÉÍÓÚäëïöüÄËÏÖÜñÑ', 'aeiouAEIOUaeiouAEIOUnN') ILIKE translate(?, 'áéíóúÁÉÍÓÚäëïöüÄËÏÖÜñÑ', 'aeiouAEIOUaeiouAEIOUnN')",
                        ["%{$buscar}%"]
                    );
                });
            })
            ->orderBy('orden')
            ->paginate(12);

        return view('contenido.paginas.gestionar-tipos-de-grupos.gestionar-tipos-de-grupos', [
            'tiposGrupos' => $tiposGrupos,
            'buscar' => $buscar,
        ]);
    }

    /**
     * Muestra el formulario para crear un nuevo tipo de grupo.
     */
    public function nuevo()
    {
        $tiposGrupos = TipoGrupo::all();
        $roles = Role::orderBy('name', 'asc')->get();
        $tiposUsuarios = TipoUsuario::orderBy('orden', 'asc')->orderBy('nombre', 'asc')->get();

        // Aquí devuelves la vista con el formulario para crear un nuevo grupo
        return view('contenido.paginas.gestionar-tipos-de-grupos.crear-tipos-de-grupos', [
            'tiposGrupos' => $tiposGrupos,
            'roles' => $roles,
            'rolesRestringidos' => collect([]),
            'tiposUsuarios' => $tiposUsuarios,
            'tiposUsuariosPermitidos' => collect([]),
        ]);
    }

    /**
     * Muestra el formulario para editar un tipo de grupo existente.
     * El {tipoGrupo} en la ruta se inyecta aquí automáticamente.
     */
    public function editarTipoDeGrupo(TipoGrupo $tipoGrupo)
    {
        $roles = Role::orderBy('name', 'asc')->get();
        $rolesRestringidos = $tipoGrupo->privilegiosRoles()
            ->where(function ($q) {
                $q->where('asignar_encargado', false)
                    ->orWhere('desvincular_encargado', false)
                    ->orWhere('asignar_asistente', false)
                    ->orWhere('desvincular_asistente', false);
            })
            ->get();

        $tiposUsuarios = TipoUsuario::orderBy('orden', 'asc')->orderBy('nombre', 'asc')->get();
        $tiposUsuariosPermitidos = $tipoGrupo->tipoUsuariosPermitidos()
            ->where(function ($q) {
                $q->where('para_encargados', true)
                    ->orWhere('para_asistentes', true);
            })
            ->get();

        // Devuelve LA MISMA VISTA de formulario, pero esta vez le pasa el objeto $tipoGrupo.
        return view('contenido.paginas.gestionar-tipos-de-grupos.modificar-tipos-de-grupos', [
            'tipoGrupo' => $tipoGrupo,
            'roles' => $roles,
            'rolesRestringidos' => $rolesRestringidos,
            'tiposUsuarios' => $tiposUsuarios,
            'tiposUsuariosPermitidos' => $tiposUsuariosPermitidos,
        ]);
    }

    /**
     * Elimina un tipo de grupo de la base de datos.
     * El {tipoGrupo} en la ruta se inyecta aquí automáticamente.
     */
    public function cambiarEstadoTipoDeGrupo(TipoGrupo $tipoGrupo)
    {
        $tipoGrupo->update(['estado' => ! $tipoGrupo->estado]);

        $estado = $tipoGrupo->estado ? 'activado' : 'desactivado';

        return redirect()
            ->route('gestionar-tipos-de-grupos.listar')
            ->with('success', 'El tipo de grupo "'.$tipoGrupo->nombre.'" fue '.$estado.' correctamente.');
    }

    // Aquí irían tus otros métodos como crearTipoDeGrupo y actualizarTipoDeGrupo...

    public function crearTipoDeGrupo(Request $request)
    {

        $request->validate([
            'nombre' => 'required|string|max:50',
            'nombre_plural' => 'nullable|string|max:35',
            'descripcion' => 'nullable|string|max:200',
            'color' => 'nullable|string|max:10',
            'orden' => 'nullable|integer',
            'metros_cobertura' => 'nullable|integer',
            'cantidad_maxima_reportes_semana' => 'nullable|integer',
            'tiempo_para_definir_inactivo_grupo' => 'nullable|integer',
            'horas_disponiblidad_link_asistencia' => 'nullable|integer',
            'titulo1_finalizar_reporte' => 'nullable|string|max:255',
            'subtitulo_encargados_finalizar_reporte' => 'nullable|string|max:255',
            'subtitulo_sumatorias_adiccionales_finalizar_reporte' => 'nullable|string|max:255',
            'subtitulo_miembros_finalizar_reporte' => 'nullable|string|max:255',
            'subtitulo_ofrendas_finalizar_reporte' => 'nullable|string|max:255',
            'descripcion1_finalizar_reporte' => 'nullable|string',
            'descripcion_ofrendas_finalizar_reporte' => 'nullable|string',
            'mensaje_bienvenida' => 'nullable|string',
            'imagen_recortada' => 'nullable|string',
            'geo_icono_recortado' => 'nullable|string',
            'portada_recortada' => 'nullable|string',
        ]);

        // 1. Crear el registro base sin los campos de archivos.
        $data = $request->except([
            'imagen',
            'geo_icono',
            'portada',
            'imagen_recortada',
            'geo_icono_recortado',
            'portada_recortada',
            '_token',
            '_method',
        ]);
        $tipoGrupo = new TipoGrupo($data);

        // 2. Asignar valores booleanos de los interruptores.
        $tipoGrupo->seguimiento_actividad = $request->has('seguimiento_actividad');
        $tipoGrupo->contiene_servidores = $request->has('contiene_servidores');
        $tipoGrupo->posible_grupo_sede = $request->has('posible_grupo_sede');
        $tipoGrupo->ingresos_individuales_discipulos = $request->has('ingresos_individuales_discipulos');
        $tipoGrupo->ingresos_individuales_lideres = $request->has('ingresos_individuales_lideres');
        $tipoGrupo->registra_datos_planeacion = $request->has('registra_datos_planeacion');
        $tipoGrupo->servidores_solo_discipulos = $request->has('servidores_solo_discipulos');
        $tipoGrupo->visible_mapa_asignacion = $request->has('visible_mapa_asignacion');
        $tipoGrupo->tipo_evangelistico = $request->has('tipo_evangelistico');
        $tipoGrupo->enviar_mensaje_bienvenida = $request->has('enviar_mensaje_bienvenida');
        $tipoGrupo->sumar_encargado_asistencia_grupo = $request->has('sumar_encargado_asistencia_grupo');
        $tipoGrupo->registrar_inasistencia = $request->has('registrar_inasistencia');
        $tipoGrupo->inasistencia_obligatoria = $request->has('inasistencia_obligatoria');
        $tipoGrupo->estado = true;

        // 3. Guardar primero para obtener el ID del tipo de grupo.
        $tipoGrupo->save();

        // 4. Procesar y guardar las imágenes recortadas si fueron enviadas.
        $huboImagenes = $this->procesarImagenesRecortadas($request, $tipoGrupo);

        if ($huboImagenes) {
            $tipoGrupo->save();
        }

        // 🔹 8. Sincronizar privilegios por rol y tipos de usuario permitidos
        $this->sincronizarPrivilegiosRoles($request, $tipoGrupo);
        $this->sincronizarTiposUsuariosPermitidos($request, $tipoGrupo);

        // 🔹 9. Redirigir con mensaje de éxito
        return redirect()
            ->route('gestionar-tipos-de-grupos.listar')
            ->with('success', 'Tipo de grupo "'.$tipoGrupo->nombre.'" creado correctamente.');
    }

    /**
     * Procesa la actualización de un tipo de grupo.
     * Nota el cambio en los parámetros: ahora recibe el Request y el TipoGrupo
     */
    public function actualizarTipoDeGrupo(Request $request, TipoGrupo $tipoGrupo)
    {

        $request->validate([
            'nombre' => 'required|string|max:50',
            'nombre_plural' => 'nullable|string|max:35',
            'descripcion' => 'nullable|string|max:200',
            'color' => 'nullable|string|max:10',
            'orden' => 'nullable|integer',
            'metros_cobertura' => 'nullable|integer',
            'cantidad_maxima_reportes_semana' => 'nullable|integer',
            'tiempo_para_definir_inactivo_grupo' => 'nullable|integer',
            'horas_disponiblidad_link_asistencia' => 'nullable|integer',
            'titulo1_finalizar_reporte' => 'nullable|string|max:255',
            'subtitulo_encargados_finalizar_reporte' => 'nullable|string|max:255',
            'subtitulo_sumatorias_adiccionales_finalizar_reporte' => 'nullable|string|max:255',
            'subtitulo_miembros_finalizar_reporte' => 'nullable|string|max:255',
            'subtitulo_ofrendas_finalizar_reporte' => 'nullable|string|max:255',
            'descripcion1_finalizar_reporte' => 'nullable|string',
            'descripcion_ofrendas_finalizar_reporte' => 'nullable|string',
            'mensaje_bienvenida' => 'nullable|string',
            'imagen_recortada' => 'nullable|string',
            'geo_icono_recortado' => 'nullable|string',
            'portada_recortada' => 'nullable|string',
        ]);

        $tipoGrupo->nombre = $request->nombre;
        $tipoGrupo->nombre_plural = $request->nombre_plural;
        $tipoGrupo->descripcion = $request->descripcion;
        $tipoGrupo->color = $request->color;
        $tipoGrupo->orden = $request->orden;
        $tipoGrupo->metros_cobertura = $request->metros_cobertura;
        $tipoGrupo->cantidad_maxima_reportes_semana = $request->cantidad_maxima_reportes_semana;
        $tipoGrupo->tiempo_para_definir_inactivo_grupo = $request->tiempo_para_definir_inactivo_grupo;
        $tipoGrupo->horas_disponiblidad_link_asistencia = $request->horas_disponiblidad_link_asistencia;
        $tipoGrupo->titulo1_finalizar_reporte = $request->titulo1_finalizar_reporte;
        $tipoGrupo->subtitulo_encargados_finalizar_reporte = $request->subtitulo_encargados_finalizar_reporte;
        $tipoGrupo->subtitulo_sumatorias_adiccionales_finalizar_reporte = $request->subtitulo_sumatorias_adiccionales_finalizar_reporte;
        $tipoGrupo->subtitulo_miembros_finalizar_reporte = $request->subtitulo_miembros_finalizar_reporte;
        $tipoGrupo->subtitulo_ofrendas_finalizar_reporte = $request->subtitulo_ofrendas_finalizar_reporte;
        $tipoGrupo->descripcion1_finalizar_reporte = $request->descripcion1_finalizar_reporte;
        $tipoGrupo->descripcion_ofrendas_finalizar_reporte = $request->descripcion_ofrendas_finalizar_reporte;
        $tipoGrupo->mensaje_bienvenida = $request->mensaje_bienvenida;

        // 1. Manejar booleanos
        $tipoGrupo->seguimiento_actividad = $request->has('seguimiento_actividad');
        $tipoGrupo->contiene_servidores = $request->has('contiene_servidores');
        $tipoGrupo->posible_grupo_sede = $request->has('posible_grupo_sede');
        $tipoGrupo->ingresos_individuales_discipulos = $request->has('ingresos_individuales_discipulos');
        $tipoGrupo->ingresos_individuales_lideres = $request->has('ingresos_individuales_lideres');
        $tipoGrupo->registra_datos_planeacion = $request->has('registra_datos_planeacion');
        $tipoGrupo->servidores_solo_discipulos = $request->has('servidores_solo_discipulos');
        $tipoGrupo->visible_mapa_asignacion = $request->has('visible_mapa_asignacion');
        $tipoGrupo->tipo_evangelistico = $request->has('tipo_evangelistico');
        $tipoGrupo->enviar_mensaje_bienvenida = $request->has('enviar_mensaje_bienvenida');
        $tipoGrupo->sumar_encargado_asistencia_grupo = $request->has('sumar_encargado_asistencia_grupo');
        $tipoGrupo->registrar_inasistencia = $request->has('registrar_inasistencia');
        $tipoGrupo->inasistencia_obligatoria = $request->has('inasistencia_obligatoria');

        // 2. Procesar y almacenar archivos recortados si fueron modificados.
        $this->procesarImagenesRecortadas($request, $tipoGrupo);

        // 3. Actualizar el registro
        $tipoGrupo->save();

        // 🔹 Sincronizar privilegios por rol y tipos de usuario permitidos
        $this->sincronizarPrivilegiosRoles($request, $tipoGrupo);
        $this->sincronizarTiposUsuariosPermitidos($request, $tipoGrupo);

        return redirect()->route('gestionar-tipos-de-grupos.editarTipoDeGrupo', $tipoGrupo->id)
            ->with('success', 'El tipo de grupo "'.$tipoGrupo->nombre.'" fue actualizado correctamente.');
    }

    /**
     * Sincroniza los privilegios de vincular/desvincular encargados e integrantes por rol.
     * Solo se guardan los roles que tengan al menos una restricción (negación).
     */
    protected function sincronizarPrivilegiosRoles(Request $request, TipoGrupo $tipoGrupo): void
    {
        if (! $request->has('gestionar_privilegios_roles')) {
            return;
        }

        $syncData = [];
        $restriccionesInput = $request->input('restricciones_roles', []);

        foreach ($restriccionesInput as $item) {
            $rolId = $item['rol_id'] ?? null;
            if (! $rolId) {
                continue;
            }

            $denegarAsignarEncargado = ! empty($item['denegar_asignar_encargado']);
            $denegarDesvincularEncargado = ! empty($item['denegar_desvincular_encargado']);
            $denegarAsignarAsistente = ! empty($item['denegar_asignar_asistente']);
            $denegarDesvincularAsistente = ! empty($item['denegar_desvincular_asistente']);

            // Si el rol tiene al menos una negación, se persiste su restricción en la tabla pivote
            if ($denegarAsignarEncargado || $denegarDesvincularEncargado || $denegarAsignarAsistente || $denegarDesvincularAsistente) {
                $syncData[$rolId] = [
                    'asignar_encargado' => ! $denegarAsignarEncargado,
                    'desvincular_encargado' => ! $denegarDesvincularEncargado,
                    'asignar_asistente' => ! $denegarAsignarAsistente,
                    'desvincular_asistente' => ! $denegarDesvincularAsistente,
                ];
            }
        }

        $tipoGrupo->privilegiosRoles()->sync($syncData);
    }

    /**
     * Sincroniza los tipos de usuario permitidos para ser asignados como encargados o integrantes.
     */
    protected function sincronizarTiposUsuariosPermitidos(Request $request, TipoGrupo $tipoGrupo): void
    {
        if (! $request->has('gestionar_tipos_usuarios_permitidos')) {
            return;
        }

        $syncData = [];
        $permitidosInput = $request->input('tipos_usuarios_permitidos', []);

        foreach ($permitidosInput as $item) {
            $tipoUsuarioId = $item['tipo_usuario_id'] ?? null;
            if (! $tipoUsuarioId) {
                continue;
            }

            $paraEncargados = ! empty($item['para_encargados']);
            $paraAsistentes = ! empty($item['para_asistentes']);

            if ($paraEncargados || $paraAsistentes) {
                $syncData[$tipoUsuarioId] = [
                    'para_encargados' => $paraEncargados,
                    'para_asistentes' => $paraAsistentes,
                ];
            }
        }

        $tipoGrupo->tipoUsuariosPermitidos()->sync($syncData);
    }

    /**
     * Procesa y almacena en disco público del tenant las imágenes recortadas enviadas en base64.
     */
    protected function procesarImagenesRecortadas(Request $request, TipoGrupo $tipoGrupo): bool
    {
        $huboCambios = false;

        $configuraciones = [
            [
                'input' => 'imagen_recortada',
                'campo' => 'imagen',
                'directorio' => 'img/tipos-grupos/iconos/',
                'prefijo' => 'imagen',
                'protegidos' => ['icono_indicador.png', 'indicador_general.png'],
            ],
            [
                'input' => 'geo_icono_recortado',
                'campo' => 'geo_icono',
                'directorio' => 'img/pines-mapa/',
                'prefijo' => 'geo-icono',
                'protegidos' => ['default.png'],
            ],
            [
                'input' => 'portada_recortada',
                'campo' => 'portada',
                'directorio' => 'img/tipos-grupos/banners/',
                'prefijo' => 'portada',
                'protegidos' => [],
            ],
        ];

        foreach ($configuraciones as $config) {
            if (! $request->filled($config['input'])) {
                continue;
            }

            $archivoAnterior = $tipoGrupo->{$config['campo']};
            $esPinGenerico = $config['campo'] === 'geo_icono'
                && $archivoAnterior
                && str_starts_with($archivoAnterior, 'grupo-');

            if ($archivoAnterior && ! in_array($archivoAnterior, $config['protegidos'], true) && ! $esPinGenerico) {
                Storage::disk('public')->delete($config['directorio'].$archivoAnterior);
            }

            $nombreArchivo = $config['prefijo'].'-'.$tipoGrupo->id.'-'.time().'.png';
            $imageData = preg_replace('#^data:image/\w+;base64,#i', '', (string) $request->input($config['input']));
            $contenidoDecodificado = base64_decode($imageData);

            if ($contenidoDecodificado !== false) {
                Storage::disk('public')->put($config['directorio'].$nombreArchivo, $contenidoDecodificado);
                $tipoGrupo->{$config['campo']} = $nombreArchivo;
                $huboCambios = true;
            }
        }

        return $huboCambios;
    }
}
