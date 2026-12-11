<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarFormularioCompraAbonoRequest;
use App\Mail\CompraConfirmacionMail;
use App\Mail\InscripcionConfirmacionMail;
use App\Models\Actividad;
use App\Models\ActividadCarritoCompra;
use App\Models\Compra;
use App\Models\Configuracion;
use App\Models\ElementoFormularioActividad;
use App\Models\Iglesia;
use App\Models\Inscripcion; // Importar la clase Validator
use App\Models\Moneda;
use App\Models\Pago;
use App\Models\RespuestaElementoFormulario;
use App\Models\SedeDestinatario;
use App\Models\User;
use App\Services\AbonosActividadService;
use App\Services\AccesoCompraAbonos;
use App\Services\BepayActividadService;
use App\Services\ComprobanteActividadService;
use App\Services\FormularioAbonoService;
use App\Services\ValidadorEscuelas;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class CarritoController extends Controller
{
    //
    public function __construct()
    {
        // Aplicar middleware auth a todos los métodos excepto listado, perfil y flujos públicos de carrito
        $this->middleware('auth')->except([
            'carrito',
            'iniciarProcesoAbono',
            'abonoCarrito',
            'formulario',
            'actualizarFormularioAbono',
            'checkout',
            'guardarFormulario',
            'inscripcionFinalizada',
            'compraFinalizada',
            'descargarTicketPdf',
            'descargarComprobanteActividad',
            'descargarComprobanteAbono',
            'uploadArchivoFormulario',
        ]);
    }

    public function carrito(Actividad $actividad)
    {
        if (app(AbonosActividadService::class)->aplica($actividad)) {
            return $this->iniciarProcesoAbono($actividad);
        }

        // --- INICIO DE LA CORRECCIÓN CLAVE ---
        $compra = null; // Por defecto, no hay compra. Se usa null en lugar de [].

        // Si el usuario está autenticado, se busca si ya tiene una compra iniciada.
        if (Auth::check()) {
            $compra = Compra::where('user_id', auth()->id())
                ->where('actividad_id', $actividad->id)
                ->where(fn ($compras) => $compras->where('estado', '!=', Compra::ANULADA)
                    ->orWhereDoesntHave('pagos.tipoPago', fn ($tipos) => $tipos->where('key_reservada', BepayActividadService::METODO)))
                ->first(); // first() devuelve el objeto o null, que es el tipo correcto.
        }
        // --- FIN DE LA CORRECCIÓN CLAVE ---

        return view('contenido.paginas.carrito.carrito', [
            'actividad' => $actividad,
            'configuracion' => Configuracion::first(),
            'compraId' => $compra?->id, // Ahora esto funciona correctamente con null.
            'contador' => 1,
            'totalSecciones' => $actividad->elementos->count() > 0 ? 4 : 3,
        ]);
    }

    public function destinatario(Actividad $actividad)
    {
        $sedes = SedeDestinatario::all();
        $centro = [
            'lat' => 4.60971, // Latitud de Bogotá
            'lng' => -74.08175, // Longitud de Bogotá
        ];

        $usuario = auth()->user();
        $rolActivo = $usuario?->roles()->wherePivot('activo', true)->first() ?? $usuario?->roles()->first();

        if (count($actividad->destinatarios) > 0) {
            $contador = 1;
            $totalSecciones = 4;
        } else {
            $contador = 1;
            $totalSecciones = 3;
        }

        // dd($sedes->first())
        return view('contenido.paginas.carrito.destinatario', [
            'sedes' => $sedes,
            'centro' => $centro,
            'contador' => $contador,
            'totalSecciones' => $totalSecciones,
            'rolActivo' => $rolActivo,
            'usuario' => $usuario,
            'actividad' => $actividad,

        ]);
    }

    public function iniciarProcesoAbono(Actividad $actividad)
    {
        abort_unless(app(AbonosActividadService::class)->aplica($actividad), 404);
        if (Auth::guest() && ! $actividad->permiteCarritoSinSesion()) {
            return redirect()->route('login');
        }

        return redirect()->route('carrito.abonoCarrito', [
            'compra' => 0, 'actividad' => $actividad, 'primeraVez' => 1,
        ]);
    }

    public function abonoCarrito($compra_id, Actividad $actividad, $primeraVez)
    {
        abort_unless(app(AbonosActividadService::class)->aplica($actividad), 404);
        $compra = (int) $compra_id > 0
            ? Compra::query()->where('actividad_id', (string) $actividad->id)->where('gestion_abonos', true)->findOrFail($compra_id)
            : null;
        if ($compra) {
            abort_unless(app(AccesoCompraAbonos::class)->permite($compra), 403);
        } elseif (Auth::guest() && ! $actividad->permiteCarritoSinSesion()) {
            return redirect()->route('login');
        }

        return view('contenido.paginas.carrito.abono-carrito', compact('actividad', 'compra'));
    }

    public function formulario(Compra $compra, Actividad $actividad, FormularioAbonoService $formulario): View|Response
    {
        if ($compra->gestion_abonos) {
            abort_unless($formulario->permiteEditarCompra($compra, $actividad), 403);

            $inscripcion = $compra->inscripciones()->oldest('id')->firstOrFail();
            $elementos = $formulario->elementosParaVista($actividad);
            $camposFormulario = $actividad->camposAdicionales;
            abort_if($camposFormulario->isEmpty() && $elementos->every(fn ($elemento) => $elemento->tipoElemento->clase === 'encabezado'), 404);

            return response()->view('contenido.paginas.actividades.formulario-traslado-abono', [
                'actividad' => $actividad, 'inscripcion' => $inscripcion, 'elementos' => $elementos,
                'guardadas' => $inscripcion->respuestasParaInforme(), 'camposFormulario' => $camposFormulario,
                'adicionalesGuardados' => $camposFormulario->isNotEmpty() ? $formulario->adicionalesParaEdicion($inscripcion) : [],
                'accion' => route('carrito.actualizarFormularioAbono', compact('compra', 'actividad')),
                'volver' => route('carrito.abonoCarrito', ['compra' => $compra, 'actividad' => $actividad, 'primeraVez' => 0]),
            ])->header('Cache-Control', 'private, no-store');
        }

        abort_if($compra->esDeInvitacionDirecta(), 404);

        $configuracion = Configuracion::find(1);
        $usuario = '';
        $html = '';
        $rolActivo = '';
        $usuario = '';
        $usuarioCompra = '';

        // Obtener las respuestas del formulario para la compra actual
        $respuestas = RespuestaElementoFormulario::where('compra_id', $compra->id)->get();

        if (Auth::check()) {

            if ($compra->pariente_usuario_id != null) {

                $usuarioCompra = User::find($compra->pariente_usuario_id);
            } else {
                $usuarioCompra = User::find($compra->user_id);
            }
        }

        // --- INICIO DE LA NUEVA LÓGICA ---
        // Verificamos si la actividad permite invitados y si esta compra específica tiene invitados registrados.
        $tieneInvitadosEnCompra = false;
        if ($actividad->tiene_invitados) {
            // Contamos las inscripciones de esta compra donde el user_id es nulo (es decir, son invitados)
            $tieneInvitadosEnCompra = $compra->inscripciones()->whereNull('user_id')->exists();
        }
        // --- FIN DE LA NUEVA LÓGICA ---

        // --- INICIO DE LA CORRECCIÓN ---

        // 1. Consultamos explícitamente los ítems del carrito para ESTA compra.
        $itemsDelCarrito = ActividadCarritoCompra::where('compra_id', $compra->id)->get();

        // 2. Calculamos el valor total basándonos solo en estos ítems.
        $valorTotal = $itemsDelCarrito->sum(function ($item) {
            return $item->precio * $item->cantidad;
        });

        // --- FIN DE LA CORRECCIÓN ---

        if (count($actividad->elementos) > 0) {
            $contador = 2;
            $totalSecciones = 4;
        } else {
            $contador = 2;
            $totalSecciones = 3;
        }

        if (Auth::check()) {
            $usuario = auth()->user();
            $rolActivo = $usuario?->roles()->wherePivot('activo', true)->first() ?? $usuario?->roles()->first();
        }
        $moneda = Moneda::find($compra->moneda_id);

        return view(
            'contenido.paginas.carrito.formulario',
            [
                'actividad' => $actividad,
                'compra' => $compra,
                'respuestas' => $respuestas,
                'usuarioCompra' => $usuarioCompra,
                'totalSecciones' => $totalSecciones,
                'contador' => $contador,
                'configuracion' => $configuracion,
                'itemsDelCarrito' => $itemsDelCarrito,
                'valorTotal' => $valorTotal,
                'moneda' => $moneda,
                'tieneInvitadosEnCompra' => $tieneInvitadosEnCompra,
                'puedeEditar' => $respuestas->isEmpty() || $actividad->editar_formulario,
            ]
        );
    }

    public function actualizarFormularioAbono(ActualizarFormularioCompraAbonoRequest $request, Compra $compra, Actividad $actividad, FormularioAbonoService $formulario): RedirectResponse
    {
        $archivos = [];
        try {
            $guardado = $compra->getConnection()->transaction(function () use ($request, $compra, $actividad, $formulario, &$archivos): bool {
                $compra = Compra::query()->lockForUpdate()->findOrFail($compra->id);
                $actividad = $actividad->fresh();
                abort_unless($actividad && $formulario->permiteEditarCompra($compra, $actividad), 403);

                $inscripcion = $compra->inscripciones()->oldest('id')->lockForUpdate()->firstOrFail();
                if ((int) $inscripcion->id !== (int) $request->validated('inscripcion_id')
                    || (int) $inscripcion->abono_version_traslado !== (int) $request->validated('version')) {
                    return false;
                }

                $elementos = $formulario->elementos($actividad);
                abort_if($elementos->isEmpty() && $actividad->camposAdicionales->isEmpty(), 404);
                $formulario->guardar($inscripcion, $elementos, $request->validated('respuestas', []), $archivos);
                $formulario->guardarAdicionales($actividad, $inscripcion, $request->validated('camposAdicionales', []));

                return true;
            });
        } catch (Throwable $exception) {
            $formulario->limpiarArchivos($archivos);
            throw $exception;
        }

        if (! $guardado) {
            return to_route('carrito.formulario', compact('compra', 'actividad'))
                ->withErrors(['formulario' => 'La inscripción cambió. Revisa las respuestas antes de guardar.']);
        }

        return to_route('carrito.abonoCarrito', ['compra' => $compra, 'actividad' => $actividad, 'primeraVez' => 0])
            ->with('abono_aviso', 'Formulario actualizado.');
    }

    public function guardarFormulario(Request $request, Compra $compra)
    {
        abort_if($compra->gestion_abonos, 404);
        abort_if($compra->esDeInvitacionDirecta(), 404);

        // --- 1. CONFIGURACIÓN INICIAL ---
        $configuracion = Configuracion::find(1);
        $usuario = Auth::user();

        // --- 2. VALIDACIÓN DINÁMICA DE CAMPOS REQUERIDOS ---
        $rules = [];
        $customAttributes = [];
        // Obtener respuestas existentes para validar si ya se subieron archivos previamente
        $respuestasExistentes = RespuestaElementoFormulario::where('compra_id', $compra->id)
            ->get()
            ->keyBy('elemento_formulario_actividad_id');

        foreach ($compra->actividad->elementos as $elemento) {
            $fieldName = 'elemento-'.$elemento->id;
            if ($elemento->required) {

                // Validación Específica para Archivos
                if ($elemento->tipoElemento->clase == 'archivo') {
                    $yaRespondido = isset($respuestasExistentes[$elemento->id]) && ! empty($respuestasExistentes[$elemento->id]->url_archivo);
                    $vieneEnRequest = $request->filled($fieldName) || $request->hasFile($fieldName);

                    // Si no hay respuesta previa y no se está subiendo/enviando un archivo ahora -> Error
                    if (! $yaRespondido && ! $vieneEnRequest) {
                        return back()->withErrors([$fieldName => "El campo '{$elemento->titulo}' es obligatorio."])->withInput();
                    }
                }
                // Validación Específica para Imágenes
                elseif ($elemento->tipoElemento->clase == 'imagen') {
                    $yaRespondido = isset($respuestasExistentes[$elemento->id]) && ! empty($respuestasExistentes[$elemento->id]->url_foto);

                    // Verificar si viene como input (base64) o archivo
                    $vieneEnRequest = $request->filled($fieldName) || $request->hasFile($fieldName);

                    if (! $yaRespondido && ! $vieneEnRequest) {
                        return back()->withErrors([$fieldName => "El campo de imagen '{$elemento->titulo}' es obligatorio."])->withInput();
                    }
                }
                // Validación Estándar para otros campos
                else {
                    $rules[$fieldName] = 'required';
                    $customAttributes[$fieldName] = "'{$elemento->titulo}'";
                }
            }
        }

        $inscripcion = Inscripcion::where('compra_id', $compra->id)->first();

        // Ejecutamos la validación para todos los campos excepto archivos/imágenes.
        $request->validate($rules, [], $customAttributes);

        // --- 3. PROCESO DE GUARDADO DE RESPUESTAS ---
        // Iteramos sobre todos los datos enviados en el formulario.
        foreach ($request->all() as $key => $value) {
            if (strpos($key, 'elemento-') === 0) {
                $elementoId = substr($key, strlen('elemento-'));
                $elemento = ElementoFormularioActividad::find($elementoId);

                // Usamos firstOrNew para actualizar una respuesta existente o crear una nueva.
                // Esto evita duplicados si el usuario retrocede y reenvía el formulario.
                $respuesta = RespuestaElementoFormulario::firstOrNew([
                    'compra_id' => $compra->id,
                    'elemento_formulario_actividad_id' => $elementoId,
                ]);
                $respuesta->inscripcion_id = $inscripcion?->id;

                // Asignamos el ID del usuario que se está inscribiendo.
                if (isset($usuario)) {

                    $respuesta->user_id = $compra->pariente_usuario_id ? $compra->pariente_usuario_id : $compra->user_id;
                }
                $respuesta->inscripcion_id = $inscripcion?->id;

                // --- SWITCH COMPLETO PARA GUARDAR CADA TIPO DE RESPUESTA ---
                switch ($elemento->tipoElemento->clase) {
                    case 'corta':
                        $respuesta->respuesta_texto_corto = $value;
                        break;
                    case 'larga':
                        $respuesta->respuesta_texto_largo = $value;
                        break;
                    case 'si_no':
                        // Asumiendo que el valor ya es numérico desde el select.
                        $respuesta->respuesta_si_no = $value;
                        break;
                    case 'unica_respuesta':
                        $respuesta->respuesta_unica = $value;
                        break;
                    case 'multiple_respuesta':
                        // Convertimos el array de selecciones en una cadena separada por comas.
                        $respuesta->respuesta_multiple = is_array($value) ? implode(',', $value) : $value;
                        break;
                    case 'fecha':
                        $respuesta->respuesta_fecha = $value;
                        break;
                    case 'numero':
                        $respuesta->respuesta_numero = $value;
                        break;
                    case 'moneda':
                        $respuesta->respuesta_moneda = $value;
                        break;

                    case 'archivo':
                        if ($request->filled($key) && is_string($request->$key) && ! str_contains($request->$key, 'base64')) {
                            // Si ya se subió vía Alpine.js, recibimos el nombre del archivo
                            $respuesta->url_archivo = $request->$key;
                        } elseif ($request->hasFile($key) && $request->file($key)->isValid()) {
                            $file = $request->file($key);
                            // Validación manual de peso máximo (en MB)
                            if (isset($elemento->peso_maximo) && $elemento->peso_maximo > 0) {
                                $fileSizeInBytes = $file->getSize();
                                $maxSizeInBytes = $elemento->peso_maximo * 1024 * 1024;
                                if ($fileSizeInBytes > $maxSizeInBytes) {
                                    return back()->with('error', "El archivo para '{$elemento->titulo}' es muy grande. El tamaño máximo es {$elemento->peso_maximo} MB.")->withInput();
                                }
                            }
                            // Guardado del archivo
                            $directorio = 'archivos/actividades/';
                            $nombreOriginalLimpio = preg_replace('/[^A-Za-z0-9.\-\_]/', '', $file->getClientOriginalName());
                            $nombreArchivo = time().'_'.$nombreOriginalLimpio;
                            $rutaGuardada = $file->storeAs($directorio, $nombreArchivo);
                            $respuesta->url_archivo = $nombreArchivo; // Guardamos la ruta completa que devuelve storeAs
                        } elseif ($elemento->required && empty($respuesta->url_archivo)) {
                            // Si es requerido y no se subió un nuevo archivo (y no había uno antes).
                            return back()->with('error', "El campo '{$elemento->titulo}' es obligatorio.")->withInput();
                        }
                        break;

                    case 'imagen':
                        if ($request->filled($key) && is_string($request->$key) && ! str_contains($request->$key, 'base64')) {
                            // Si ya se subió vía Alpine.js, recibimos el nombre del archivo
                            $respuesta->url_foto = $request->$key;
                        } elseif ($request->filled($key) && str_contains($request->$key, 'base64')) {
                            // Validación manual de peso máximo (en MB)
                            if (isset($elemento->peso_maximo) && $elemento->peso_maximo > 0) {
                                $imagenPartes = explode(';base64,', $request->$key);
                                $fileSizeInBytes = isset($imagenPartes[1]) ? strlen(base64_decode($imagenPartes[1])) : 0;
                                $maxSizeInBytes = $elemento->peso_maximo * 1024 * 1024;
                                if ($fileSizeInBytes > $maxSizeInBytes) {
                                    return back()->with('error', "La imagen para '{$elemento->titulo}' es muy grande. El tamaño máximo es {$elemento->peso_maximo} MB.")->withInput();
                                }
                            }
                            // Validación manual de dimensiones máximas
                            $anchoMaximo = $elemento->ancho;
                            $altoMaximo = $elemento->largo;
                            if (isset($anchoMaximo) && $anchoMaximo > 0 && isset($altoMaximo) && $altoMaximo > 0) {
                                $imagenBinaria = base64_decode(explode(';base64,', $request->$key)[1]);
                                $img = @imagecreatefromstring($imagenBinaria);
                                if ($img) {
                                    if (imagesx($img) > $anchoMaximo || imagesy($img) > $altoMaximo) {
                                        imagedestroy($img);

                                        return back()->with('error', "Las dimensiones para '{$elemento->titulo}' superan el máximo de {$anchoMaximo}x{$altoMaximo}px.")->withInput();
                                    }
                                    imagedestroy($img);
                                }
                            }
                            // Guardado de la imagen
                            $numero = random_int(1, 10000);
                            $directorio = 'img/actividades/respuesta-formularios';
                            $nombreFoto = 'imagen-'.$elementoId.'-user-'.($usuario->id ?? '0').'-'.$numero.'.png';
                            Storage::put($directorio.'/'.$nombreFoto, base64_decode(explode(';base64,', $request->$key)[1]));
                            $respuesta->url_foto = $nombreFoto;
                        } elseif ($elemento->required && empty($respuesta->url_foto)) {
                            // Si es requerido y no se envió una nueva imagen (y no había una antes).
                            return back()->with('error', "El campo de imagen '{$elemento->titulo}' es obligatorio.")->withInput();
                        }
                        break;
                } // Fin del switch

                $respuesta->save();
            } // Fin del if strpos
        } // Fin del foreach

        // --- 4. REDIRECCIÓN CONDICIONAL FINAL ---
        if ($compra->valor > 0) {
            // Si el valor es mayor a cero, es una compra de pago. Redirigimos al checkout.
            return redirect()->route('carrito.checkout', ['compra' => $compra, 'actividad' => $compra->actividad]);
        } else {
            // Si el valor es cero, es una inscripción gratuita.
            $inscripcion = $compra->inscripciones->first();
            if (! $inscripcion) {
                Log::error("No se encontró inscripción para la compra gratuita #{$compra->id}");

                return redirect()->route('dashboard')->with('error', 'Hubo un problema al finalizar tu inscripción.');
            }

            // Redirigimos a la página de finalización para inscripciones gratuitas.
            return redirect()->route('carrito.inscripcionFinalizada', ['inscripcion' => $inscripcion, 'actividad' => $compra->actividad]);
        }
    }

    public function eliminarRespuesta(Compra $compra, RespuestaElementoFormulario $respuesta)
    {
        abort_if($compra->gestion_abonos || $compra->esDeInvitacionDirecta(), 404);

        // Medida de seguridad: Asegurarnos de que la respuesta que se intenta borrar
        // realmente pertenece a la compra que se está editando.
        if ($respuesta->compra_id !== $compra->id) {
            abort(403, 'Acción no autorizada.');
        }

        // Verificamos si hay un archivo o una imagen para borrar del disco.
        if ($respuesta->url_archivo) {
            // Borramos el archivo físico del disco 'public'.
            Storage::delete('archivos/actividades/'.$respuesta->url_archivo);
        }
        if ($respuesta->url_foto) {
            // Borramos la imagen física del disco 'public'.
            Storage::delete('img/actividades/respuesta-formularios/'.$respuesta->url_foto);
        }

        // Eliminamos el registro de la respuesta de la base de datos.
        $respuesta->delete();

        // Redirigimos al usuario de vuelta al formulario con un mensaje de éxito.
        return back()->with('success', 'El archivo/imagen ha sido eliminado correctamente.');
    }

    public function escuelasCarrito($compra_id, Actividad $actividad, $primeraVez)
    {
        // 1. Asegurarse de que el usuario está autenticado
        if (! Auth::check()) {
            return redirect()->guest(route('login'))->with('url.intended', route('actividades.perfil', $actividad));
        }
        $usuario = Auth::user();

        // 2. Lógica de Validación (el "guardia de seguridad")
        // Se instancia y se usa el ValidadorEscuelas para determinar a qué puede matricularse el usuario.
        $validador = new ValidadorEscuelas;
        // Llamamos al método con la nueva lógica secuencial
        $resultadoValidacion = $validador->filtrarCategoriasDisponibles($actividad, auth()->user());

        if (! $resultadoValidacion['success']) {
            return redirect()->route('actividades.perfil', $actividad)
                ->with('error', $resultadoValidacion['message']);
        }

        // 4. Si la validación es exitosa, se preparan los datos para la vista
        // $categoriasHabilitadas ahora contiene solo las materias permitidas.
        $categoriasHabilitadas = $resultadoValidacion['categorias'];

        // Se busca la compra usando el $compra_id opcional de la URL.
        $compra = $compra_id ? Compra::find($compra_id) : null;

        $configuracion = Configuracion::find(1);
        $totalSecciones = $actividad->elementos->count() > 0 ? 4 : 3;

        // 5. Renderizar la vista del carrito con los datos correctos y ya filtrados.
        return view(
            'contenido.paginas.carrito.escuelas-carrito',
            [
                'actividad' => $actividad,
                'configuracion' => $configuracion,
                'compraActual' => $compra, // Se pasa la compra encontrada o null
                'primeraVez' => $primeraVez,
                'categoriasHabilitadas' => $categoriasHabilitadas, // Lista ya validada
                'totalSecciones' => $totalSecciones,
                'contador' => 1,
                'compra' => $compra,
            ]
        );
    }

    public function checkout(Compra $compra, Actividad $actividad)
    {
        if ($compra->gestion_abonos) {
            $acceso = app(AccesoCompraAbonos::class);
            abort_unless((int) $compra->actividad_id === (int) $actividad->id && $acceso->permite($compra), 403);
            $borrador = $acceso->borrador($compra);
            if (! $borrador || data_get($borrador->gateway_response, 'abono_inicio_fallido')
                || ! app(AbonosActividadService::class)->venceBorrador($borrador)->isFuture()) {
                return redirect()->route('carrito.abonoCarrito', ['compra' => $compra, 'actividad' => $actividad, 'primeraVez' => 0]);
            }
        }
        if ($compra->pagos()->whereRelation('tipoPago', 'key_reservada', BepayActividadService::METODO)->exists()) {
            abort_unless((int) $compra->actividad_id === (int) $actividad->id && app(BepayActividadService::class)->permiteAcceso($compra), 403);
        }

        abort_if($compra->esDeInvitacionDirecta(), 404);

        $configuracion = Configuracion::find(1);
        $html = '';
        $rolActivo = '';
        $usuario = '';
        $usuarioCompra = '';
        $moneda = Moneda::find($compra->moneda_id);

        // return $categoriaSeleccionada;

        if (count($actividad->elementos) > 0) {
            $contador = 3;
            $totalSecciones = 4;
        } else {
            $contador = 3;
            $totalSecciones = 3;
        }
        // Obtener las respuestas del formulario para la compra actual
        if (Auth::check()) {
            $usuario = auth()->user();
            $rolActivo = $usuario?->roles()->wherePivot('activo', true)->first() ?? $usuario?->roles()->first();
        }

        return view(
            'contenido.paginas.carrito.checkout',
            [
                'actividad' => $actividad,
                'compra' => $compra,
                'usuario' => $usuario,
                'contador' => $contador,
                'totalSecciones' => $totalSecciones,
                'configuracion' => $configuracion,
                'moneda' => $moneda,

            ]
        );
    }

    public function compraFinalizada(Pago $pago)
    {
        if ($pago->compra?->gestion_abonos) {
            abort_unless(app(AccesoCompraAbonos::class)->permite($pago->compra), 403);

            return redirect()->route('carrito.abonoCarrito', ['compra' => $pago->compra, 'actividad' => $pago->compra->actividad_id, 'primeraVez' => 0]);
        }

        $esBepay = $pago->tipoPago?->key_reservada === BepayActividadService::METODO;
        if ($esBepay) {
            abort_unless($pago->compra && app(BepayActividadService::class)->permiteAcceso($pago->compra), 403);
            abort_unless($pago->estadoPago?->estado_final_inscripcion && (int) $pago->compra->estado === Compra::PAGADA, 404);
        }

        // Carga anticipada de relaciones (sin cambios)
        $iglesia = Iglesia::find(1);
        $configuracion = Configuracion::find(1);
        // Carga anticipada de relaciones
        $pago->load([
            'estadoPago',
            'compra.user',
            'compra.actividad.tipo',
            'compra.carritos.categoria.monedas',
            'moneda',
        ]);

        // Carga de matrícula para actividades de escuelas
        $matricula = \App\Models\Matricula::where(function ($query) use ($pago) {
            $query->where('referencia_pago', (string) $pago->id)
                ->orWhere('referencia_pago', (string) $pago->compra_id)
                ->orWhere('pago_id', $pago->id)
                ->orWhere('compra_id', $pago->compra_id);
        })->with([
            'escuela',
            'sede',
            'materialSede',
            'horarioMateriaPeriodo.materiaPeriodo.materia',
            'horarioMateriaPeriodo.horarioBase.aula.sede',
            'horarioMateriaPeriodo.horarioBase.aula.tipo',
        ])->first();

        if ($matricula) {
            $pago->setRelation('matricula', $matricula);
        }

        $inscripcion = $pago->compra->inscripciones->first();

        $emailDestinatario = $inscripcion?->user?->email ?? $pago->compra->email_comprador;
        $correoYaEnviado = (bool) ($pago->gateway_response['correo_confirmacion_enviado'] ?? false);

        // Solo enviamos el correo de confirmación cuando el pago está efectivamente aprobado y una única vez
        if (! $esBepay && $emailDestinatario && $pago->estadoPago?->estado_final_inscripcion && ! $correoYaEnviado) {
            try {
                $compra = $pago->compra;
                $actividad = $pago->compra->actividad;
                Mail::to($emailDestinatario)->send(new CompraConfirmacionMail($compra, $pago, $inscripcion, $actividad, $matricula));

                $gatewayData = is_array($pago->gateway_response) ? $pago->gateway_response : [];
                $gatewayData['correo_confirmacion_enviado'] = true;
                $pago->update(['gateway_response' => $gatewayData]);
            } catch (\Exception $e) {
                Log::error("Fallo al enviar correo de confirmación para compra #{$pago->compra_id}: ".$e->getMessage());
            }
        }
        // --- FIN DE LA LÓGICA DE ENVÍO DE CORREO ---

        // --- Lógica para el QR (sin cambios) ---

        if (Auth::check()) {
            $usuario = auth()->user();
            $rolActivo = $usuario?->roles()->wherePivot('activo', true)->first() ?? $usuario?->roles()->first();
        }

        if (isset($usuario)) {
            $datosQrArray = [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre(3),
                'tipo' => 'verificar_asistencia_inscripcion_usuario', // Nombre más genérico

            ];
        } else {
            $datosQrArray = [
                'id' => $inscripcion?->id ?? $matricula?->id ?? $pago->compra_id,
                'nombre' => 'invitado',
                'tipo' => 'verificar_asistencia_inscripcion_invitado',
            ]; // Nombre más genérico
        }

        $datosParaQr = json_encode($datosQrArray);

        // --- INICIO DE LA LÓGICA MEJORADA ---

        // 1. Definir valores por defecto
        $titulo = 'Estado de la Compra';
        $mensaje = 'Aquí están los detalles de tu transacción.';
        $colorEncabezado = '#6c757d'; // Un color gris neutro por defecto
        $icono = 'generales/img/otros/dibujo_formulario_usuario_respuesta.png';
        $datosAbono = [];

        // 2. Determinar los valores dinámicos basados en el estado del pago
        if ($pago->estadoPago) {
            // Obtenemos el color directamente del registro en la base de datos
            $colorEncabezado = $pago->estadoPago->color ?? $colorEncabezado;

            if ($pago->estadoPago->estado_final_inscripcion) {
                $titulo = '¡Pago exitoso!';
                $mensaje = 'Gracias, hemos confirmado tu pago.';
            } elseif ($pago->estadoPago->estado_pendiente) {
                $titulo = 'Pago pendiente';
                $mensaje = 'Estamos a la espera de la confirmación del pago.';
                $icono = 'generales/img/otros/dibujo_reloj_arena.png';
            } elseif ($pago->estadoPago->estado_anulado_inscripcion) {
                $titulo = 'Pago rechazado o cancelado';
                $mensaje = 'Hubo un problema con tu pago o la transacción fue cancelada.';
                $icono = 'generales/img/otros/dibujo_error.png';
            }
        }

        if ($pago->estadoPago) {
            if ($pago->estadoPago->estado_final_inscripcion) {
                $viewData['titulo'] = '¡Pago exitoso!';
                $viewData['mensaje'] = 'Gracias, hemos confirmado tu pago.';
                $viewData['colorEncabezado'] = 'text-success';
            } elseif ($pago->estadoPago->estado_pendiente) {
                $viewData['titulo'] = 'Pago pendiente';
                $viewData['mensaje'] = 'Estamos a la espera de la confirmación del pago.';
                $viewData['icono'] = 'generales/img/otros/dibujo_reloj_arena.png';
                $viewData['colorEncabezado'] = 'text-warning';
            } elseif ($pago->estadoPago->estado_anulado_inscripcion) {
                $viewData['titulo'] = 'Pago rechazado o cancelado';
                $viewData['mensaje'] = 'Hubo un problema con tu pago o la transacción fue cancelada.';
                $viewData['icono'] = 'generales/img/otros/dibujo_error.png';
                $viewData['colorEncabezado'] = 'text-danger';
            }
        }

        // Lógica para el resumen financiero de abonos
        if ($pago->compra->actividad->tipo->permite_abonos) {
            // Obtenemos el item principal de la compra para saber la categoría
            $itemPrincipal = $pago->compra->carritos->first();
            $categoria = $itemPrincipal->categoria;

            // 1. Calculamos el valor total de la categoría/evento
            $viewData['valorTotalCategoria'] = $categoria->monedas->firstWhere('id', $pago->moneda_id)->pivot->valor ?? 0;

            // 2. Buscamos todos los pagos APROBADOS de esta compra (excluyendo el actual)
            $pagosAnterioresAprobados = Pago::where('compra_id', $pago->compra_id)
                ->where('id', '!=', $pago->id)
                ->whereHas('estadoPago', function ($query) {
                    $query->where('estado_final_inscripcion', true);
                })
                ->get();

            $viewData['totalPagadoAnteriormente'] = $pagosAnterioresAprobados->sum('valor');
        }

        // Pasar todos los datos a la vista
        return view('contenido.paginas.carrito.compra-finalizada', [
            'pago' => $pago,
            'configuracion' => $configuracion,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'colorEncabezado' => $colorEncabezado,
            'icono' => $icono, // Asegúrate de pasar el icono también
            'datosParaQr' => $datosParaQr,
            'datosAbono' => $datosAbono,
            'iglesia' => $iglesia,
            'viewData' => $viewData,
        ]);
    }

    public function inscripcionFinalizada(Inscripcion $inscripcion, Actividad $actividad)
    {
        abort_if($inscripcion->es_invitacion_directa, 404);
        if ($inscripcion->compra?->gestion_abonos) {
            abort_unless((int) $inscripcion->compra->actividad_id === (int) $actividad->id, 404);
            abort_unless(app(AccesoCompraAbonos::class)->permite($inscripcion->compra), 403);

            return redirect()->route('carrito.abonoCarrito', ['compra' => $inscripcion->compra, 'actividad' => $actividad, 'primeraVez' => 0]);
        }

        // Cargas iniciales (sin cambios)
        $iglesia = Iglesia::find(1);
        $configuracion = Configuracion::find(1);

        if (Auth::check()) {
            $usuario = auth()->user();
            $rolActivo = $usuario?->roles()->wherePivot('activo', true)->first() ?? $usuario?->roles()->first();
            $emailDestinatario = $usuario->email;
        } else {
            $emailDestinatario = $inscripcion->compra->email_comprado;
        }

        if ($inscripcion) {

            if ($emailDestinatario) {
                try {

                    // --- LÍNEA MODIFICADA ---
                    // Pasamos ambos objetos al constructor del Mailable.

                    Mail::to($emailDestinatario)->send(new InscripcionConfirmacionMail($inscripcion, $actividad));
                    // --- FIN DE LA LÍNEA MODIFICADA ---
                } catch (\Exception $e) {
                    // 1. Lo registramos en el log (como ya lo hacías)
                    Log::error("Fallo al enviar correo para inscripción #{$inscripcion->id}: ".$e->getMessage());

                    // 2. Preparamos un mensaje de error para mostrar al usuario.
                    $errorMessage = 'Tu pago se completó, pero no pudimos enviar el correo de confirmación.';

                    // 3. Si estamos en modo debug, añadimos el error técnico para ayudarte a depurar.
                    if (config('app.debug')) {
                        $errorMessage .= '<br><br><strong class="text-danger">Error técnico:</strong><br><small>'.htmlspecialchars($e->getMessage()).'</small>';
                    }

                    // 4. Guardamos el mensaje en la sesión para que se muestre en la vista.
                    session()->flash('error', $errorMessage);
                }
            }
        }

        // --- INICIO DE LA LÓGICA DE MENSAJES DINÁMICOS ---

        // 1. Definimos valores por defecto para el título, mensaje e icono.
        $titulo = 'Inscripción Registrada';
        $mensaje = 'Hemos recibido correctamente tu solicitud de inscripción.';
        $icono = 'generales/img/otros/dibujo_formulario_usuario_respuesta.png'; // Un icono genérico

        // 2. Usamos un switch para determinar el contenido según el estado de la inscripción.
        switch ($inscripcion->estado) {
            case 1: // Estado: Iniciada
                $titulo = 'Inscripción Iniciada';
                $mensaje = 'Hemos guardado tu progreso correctamente. Revisa tu correo electrónico para futuras notificaciones sobre tu inscripción.';
                // Podrías usar un ícono de "checklist" si tienes uno.
                break;

            case 2: // Estado: Pendiente
                $titulo = 'Inscripción Pendiente de Aprobación';
                $mensaje = '¡Gracias! Hemos recibido tu inscripción. Nuestro equipo la revisará y te notificaremos por correo electrónico una vez sea aprobada.';
                $icono = 'generales/img/otros/dibujo_reloj_arena.png'; // Reutilizamos el ícono de 'pendiente'
                break;

            case 3: // Estado: Finalizada
                $titulo = '¡Tu inscripción fue un éxito!';
                $mensaje = '¡Te esperamos en ';
                // Aquí podrías usar un ícono de "éxito" o "celebración".
                break;
        }
        // --- FIN DE LA LÓGICA DE MENSAJES DINÁMICOS ---

        // La lógica para el código QR no cambia.
        if (isset($usuario)) {
            $datosQrArray = [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre(3),
                'tipo' => 'verificar_asistencia_inscripcion_usuario', // Nombre más genérico

            ];
        } else {
            $datosQrArray = [
                'id' => $inscripcion?->id ?? $matricula?->id ?? $pago->compra_id,
                'nombre' => 'invitado',
                'tipo' => 'verificar_asistencia_inscripcion_invitado',
            ]; // Nombre más genérico
        }

        $datosParaQr = json_encode($datosQrArray);

        // 3. Pasamos las nuevas variables dinámicas a la vista.
        return view('contenido.paginas.carrito.inscripcion-finalizada', [
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'icono' => $icono, // Pasamos la nueva variable del icono
            'datosParaQr' => $datosParaQr,
            'iglesia' => $iglesia,
            'actividad' => $actividad,
            'configuracion' => $configuracion,
            'inscripcion' => $inscripcion,
        ]);
    }

    /**
     * NUEVO MÉTODO:
     * Genera y descarga el ticket en PDF para una inscripción específica.
     */
    public function descargarTicketPdf(Inscripcion $inscripcion)
    {
        abort_if($inscripcion->es_invitacion_directa, 404);
        $compra = $inscripcion->compra;
        if ($compra?->gestion_abonos) {
            abort_unless(app(AccesoCompraAbonos::class)->permite($compra)
                || (auth()->check() && (int) $inscripcion->user_id === (int) auth()->id()), 403);
            abort_unless(app(AbonosActividadService::class)->habilitaAsistencia($inscripcion), 403, 'El ticket se habilita al liquidar el saldo y confirmar el cupo.');
        } elseif ($compra?->pagos()->whereRelation('tipoPago', 'key_reservada', BepayActividadService::METODO)->exists()) {
            abort_unless(app(BepayActividadService::class)->permiteAcceso($compra)
                || (auth()->check() && (int) $inscripcion->user_id === (int) auth()->id()), 403);
            abort_unless((int) $compra->estado === Compra::PAGADA, 403);
        }

        try {
            // 1. Cargar las relaciones necesarias (buena práctica)
            $inscripcion->load('user', 'compra', 'categoriaActividad.actividad');
            $actividad = $inscripcion->categoriaActividad->actividad;

            // 2. Recrear la lógica de generación de datos QR
            // (Copiada de tu método inscripcionFinalizada)
            $datosParaQr = '';
            if ($inscripcion->user_id) {
                // Es un usuario registrado
                $usuario = $inscripcion->user;
                $datosQrArray = [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre(3),
                    'tipo' => 'verificar_asistencia_inscripcion_usuario',
                ];
                $datosParaQr = json_encode($datosQrArray);
            } else {
                // Es un invitado
                $datosQrArray = [
                    'id' => $inscripcion->id,
                    'nombre' => $inscripcion->nombre_inscrito ?? 'invitado',
                    'tipo' => 'verificar_asistencia_inscripcion_invitado',
                ];
                $datosParaQr = json_encode($datosQrArray);
            }

            // 3. Generar el PDF
            // (Esta lógica se basa en la que ya tienes en otros componentes)
            // Asegúrate de que esta vista exista:
            $pdf = PDF::loadView('contenido.paginas.actividades.inscripcion-ticket', [
                'inscripcion' => $inscripcion,
                'datosParaQr' => $datosParaQr,
                'actividad' => $actividad,
            ]);

            // 4. Definir un nombre de archivo amigable
            $fileName = 'Ticket-Inscripcion-'.$inscripcion->id.'-'.Str::slug($actividad->nombre).'.pdf';

            // 5. Retornar el PDF como una descarga
            return $pdf->download($fileName);
        } catch (\Exception $e) {
            Log::error("Error al generar PDF para inscripcion #{$inscripcion->id}: ".$e->getMessage());

            return redirect()->back()->with('error', 'No se pudo generar el ticket en PDF.');
        }
    }

    public function descargarComprobanteActividad(Inscripcion $inscripcion, ComprobanteActividadService $comprobante, ?Pago $pago = null): Response
    {
        $compra = $inscripcion->compra;
        $comprador = auth()->id();
        $tieneAcceso = ($comprador !== null && in_array((int) $comprador, [(int) $compra?->user_id, (int) $inscripcion->user_id], true))
            || ($compra?->gestion_abonos && app(AccesoCompraAbonos::class)->permite($compra));

        abort_unless($tieneAcceso, 403);
        abort_unless($comprobante->habilitado($inscripcion), 404);
        abort_unless($comprobante->puedeEmitir($inscripcion, $pago), 403);

        return $comprobante->generar($inscripcion, $pago)->download($comprobante->nombreArchivo($inscripcion, $pago))
            ->header('Cache-Control', 'private, no-store');
    }

    public function descargarComprobanteAbono(Pago $pago): Response
    {
        $compra = $pago->compra;
        abort_unless($compra?->gestion_abonos && (app(AccesoCompraAbonos::class)->permite($compra)
            || (auth()->check() && auth()->user()->cajasAsignadas()->whereKey($pago->registro_caja_id)->exists())), 403);
        abort_unless(app(\App\Services\EstadoFinancieroService::class)->pagosAprobados($compra)->whereKey($pago->id)->exists(), 403);

        return PDF::loadView('contenido.paginas.actividades.compra-ticket', [
            'compra' => $compra, 'pago' => $pago, 'actividad' => $compra->actividad,
            'inscripcion' => $compra->inscripciones()->first(), 'matricula' => null,
        ])->download('Comprobante-Abono-'.$pago->id.'.pdf');
    }

    public function descargarComprobantePago(Request $request, Pago $pago)
    {
        if ($pago->compra?->gestion_abonos) {
            return $this->descargarComprobanteAbono($pago);
        }
        if ($pago->tipoPago?->key_reservada === BepayActividadService::METODO) {
            abort_unless($pago->compra && app(BepayActividadService::class)->permiteAcceso($pago->compra), 403);
            abort_unless($pago->estadoPago?->estado_final_inscripcion, 403);
        }
        try {
            // Cargar relaciones del pago (excepto matrícula, que cargaremos manualmente para evitar error de tipos SQL)
            $pago->load([
                'estadoPago',
                'compra.user',
                'compra.actividad.tipo',
                'compra.carritos.categoria.monedas',
                'moneda',
                // 'matricula.escuela', // Se carga manualmente abajo
            ]);

            // Carga de matrícula priorizando las relaciones explícitas pago_id / compra_id con fallback legacy
            $matricula = \App\Models\Matricula::where(function ($query) use ($pago) {
                $query->where('pago_id', $pago->id)
                    ->orWhere('compra_id', $pago->compra_id)
                    ->orWhere('referencia_pago', (string) $pago->id)
                    ->orWhere('referencia_pago', (string) $pago->compra_id);
            })
                ->with([
                    'escuela',
                    'sede',
                    'materialSede',
                    'horarioMateriaPeriodo.materiaPeriodo.materia',
                    'horarioMateriaPeriodo.horarioBase.aula.sede',
                ])
                ->first();

            // Asignar la relación manualmente al objeto pago
            if ($matricula) {
                $pago->setRelation('matricula', $matricula);
            }

            $configuracion = Configuracion::find(1);
            $iglesia = Iglesia::find(1);

            $logo = null;
            if ($iglesia) {
                foreach (array_filter([$iglesia->logo_negro, $iglesia->logo]) as $archivoLogo) {
                    $rutaLogo = 'img/iglesia/'.basename($archivoLogo);
                    $contenidoLogo = null;
                    if (Storage::exists($rutaLogo)) {
                        $contenidoLogo = Storage::get($rutaLogo);
                    } elseif (Storage::disk('public')->exists($rutaLogo)) {
                        $contenidoLogo = Storage::disk('public')->get($rutaLogo);
                    }

                    if ($contenidoLogo) {
                        $mimeLogo = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contenidoLogo);
                        if (in_array($mimeLogo, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)) {
                            $logo = 'data:'.$mimeLogo.';base64,'.base64_encode($contenidoLogo);
                            break;
                        }
                    }
                }
            }

            // Lógica QR (reutilizada)
            $user = $pago->compra->user;
            if ($user) {
                $datosQrArray = [
                    'id' => $user->id,
                    'nombre' => $user->nombre(3),
                    'tipo' => 'verificar_asistencia_inscripcion_usuario',
                ];
            } else {
                $inscripcion = $pago->compra->inscripciones->first();
                $datosQrArray = [
                    'id' => $inscripcion->id ?? 0,
                    'nombre' => 'invitado',
                    'tipo' => 'verificar_asistencia_inscripcion_invitado',
                ];
            }
            $datosParaQr = json_encode($datosQrArray);

            // Datos de Abono (reutilizada)
            $datosAbono = [];
            // (Si necesitas lógica compleja de abonos, cópiala de compraFinalizada,
            // por ahora simplificamos o pasamos lo básico)

            // Usamos la misma vista que la web, o una optimizada para PDF.
            // DomPDF suele requerir estilos inline o simplificados.
            // Intentaremos cargar la misma vista pero con un flag $esPdf = true si es necesario ajustar estilos.
            $titulo = 'Comprobante de Pago';
            $mensaje = 'Detalle de la transacción.';
            $colorEncabezado = '#6c757d';

            if ($pago->estadoPago) {
                $colorEncabezado = $pago->estadoPago->color ?? $colorEncabezado;
                if ($pago->estadoPago->estado_final_inscripcion) {
                    $titulo = '¡Pago Exitoso!';
                } elseif ($pago->estadoPago->estado_pendiente) {
                    $titulo = 'Pago Pendiente';
                } elseif ($pago->estadoPago->estado_anulado_inscripcion) {
                    $titulo = 'Pago Rechazado';
                }
            }

            $pdf = PDF::loadView('pdf.comprobante-pago', [
                'pago' => $pago,
                'matricula' => $matricula,
                'configuracion' => $configuracion,
                'iglesia' => $iglesia,
                'logo' => $logo,
                'titulo' => $titulo,
                'mensaje' => $mensaje,
                'colorEncabezado' => $colorEncabezado,
                'datosParaQr' => $datosParaQr,
            ]);

            // Configurar opciones para renderizado óptimo de 1 sola página y UTF-8
            $pdf->setOptions([
                'isRemoteEnabled' => true,
                'defaultFont' => 'sans-serif',
                'isHtml5ParserEnabled' => true,
                'fontDir' => sys_get_temp_dir(),
                'fontCache' => sys_get_temp_dir(),
                'chroot' => realpath(base_path()),
            ]);

            $pdf->setPaper('a4', 'portrait');

            if ($request->boolean('imprimir')) {
                return $pdf->stream('Comprobante-Pago-'.$pago->id.'.pdf');
            }

            return $pdf->download('Comprobante-Pago-'.$pago->id.'.pdf');

        } catch (\Exception $e) {
            Log::error("Error PDF Pago #{$pago->id}: ".$e->getMessage());

            return back()->with('error', 'No se pudo generar el comprobante PDF.'.$e->getMessage());
        }
    }

    /**
     * Recibe un archivo del formulario de actividades vía Alpine.js fetch (POST normal).
     * Este método evita usar Livewire WithFileUploads (que causa tempnam() en producción multi-tenant).
     * El archivo se guarda en Storage::disk('public') del tenant activo y retorna el nombre resultante.
     */
    public function uploadArchivoFormulario(Request $request): \Illuminate\Http\JsonResponse
    {
        $tipo = $request->input('tipo', 'archivo'); // 'archivo' o 'imagen'

        if ($tipo === 'imagen') {
            $request->validate(['archivo' => 'required|file|mimes:jpeg,jpg,png|max:5120']);
        } else {
            $request->validate(['archivo' => 'required|file|mimes:pdf|max:10240']);
        }

        $configuracion = \App\Models\Configuracion::first();
        $file = $request->file('archivo');
        $nombreLimpio = preg_replace('/[^A-Za-z0-9.\-\_]/', '', $file->getClientOriginalName());

        if ($tipo === 'imagen') {
            $directorio = 'img/actividades/respuesta-formularios';
            $nombre = 'img_'.time().'_'.$nombreLimpio;
        } else {
            $directorio = 'archivos/actividades';
            $nombre = time().'_'.$nombreLimpio;
        }

        Storage::putFileAs($directorio, $file, $nombre);

        return response()->json([
            'success' => true,
            'nombre' => $nombre,
            'tipo' => $tipo,
        ]);
    }
}
