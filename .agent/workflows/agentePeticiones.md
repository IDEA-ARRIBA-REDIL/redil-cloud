---
description: Carga el contexto y memoria del Agente de Peticiones de Oración y Acompañamiento Pastoral
---

1. Leer los modelos y migraciones base:
   - `app/Models/Peticion.php` (Entidad principal con relaciones `user`, `tipoPeticion`, `autorCreacion`, `asignado`, `seguimientos`, `pais`, `formularioUsuario`).
   - `database/migrations/tenant/2024_04_03_161708_create_peticiones_table.php` (Estructura base).
   - `database/migrations/tenant/2026_11_05_154000_add_ciudad_and_formulario_usuario_id_to_peticiones_table.php` (Columnas `ciudad` y `formulario_usuario_id`).

2. Comprender la captura y orígenes de peticiones:
   - **Formulario Público** (`resources/views/contenido/paginas/peticiones/publica.blade.php`): Formulario abierto para invitados/externos y usuarios existentes. Exige nombre, email, teléfono, género, país y `ciudad`. Persiste en `sessionStorage` y previene duplicados.
   - **Formulario Administrativo** (`resources/views/contenido/paginas/peticiones/nueva.blade.php`): Permite al usuario logueado crear peticiones para sí mismo, para otro usuario registrado o para un tercero externo (requiriendo `ciudad` en `#campos_externos`).
   - **Registro de Usuarios** (`app/Http/Controllers/UserController.php`): Si el formulario dinámico incluye preguntas de petición, crea la petición vinculando automáticamente `$peticion->formulario_usuario_id = $formulario->id`.

3. Conocer la lógica de gestión y filtrado en `app/Http/Controllers/PeticionController.php` y `resources/views/contenido/paginas/peticiones/gestionar.blade.php`:
   - **Indicadores superiores**: Conteo y navegación por estado (`sin-responder` [1], `con-seguimiento` [3], `finalizadas` [2]).
   - **Filtro por Origen** (`filtroOrigen`): Permite listar todas, solo registradas o solo externas. Controla la visibilidad dinámica de los selectores de Sedes y Persona.
   - **Filtro por Formularios** (`filtroFormularios`): Selección múltiple con Select2. Si no se selecciona ninguno, muestra todas las peticiones (incluyendo registros con `formulario_usuario_id` null). Si se seleccionan uno o más, filtra por `formulario_usuario_id IN (...)`. Compatible con el listado, tags activos, eliminación y exportación Excel.
   - **Visualización de tarjetas**: Despliega autor, asignación a intercesor con foto/iniciales, datos de contacto, badges de tipo y formulario de origen, Ubicación (`ciudad, país`) y Sede (`nombreSede` para usuarios registrados).
   - **Buscador unificado**: Input con debounce (700ms), Enter o clic en lupa, botón de limpieza 'x', y sanitización que busca sobre nombres (registrados y externos), correos, ciudad y teléfonos.

4. Acciones Masivas (`#barraAccionesMasivas`):
   - **Permisos requeridos**: Se muestra si el usuario tiene `peticiones.subitem_gestionar_intercesores` o `peticiones.opcion_eliminacion_masiva`.
   - **Selección múltiple**: Checkboxes en cada tarjeta (`.check-peticion`), "Seleccionar todas", contador dinámico en badge y botón "Deseleccionar". Borde de tarjetas seleccionado con clase `border-primary`.
   - **Asignación masiva**: Botón "Asignar a intercesor" que abre el componente Livewire `app/Livewire/Peticiones/GestionarPeticiones.php` mediante el listener `modalAsignarIntercesorMasivo` y actualiza en bloque.
   - **Eliminación masiva de seleccionadas**: Botón "Eliminar" con confirmación SweetAlert2 (alerta irreversible que especifica la cantidad de peticiones). Envía un formulario POST con `peticiones_ids` a `PeticionController::eliminaciones()`, eliminando los seguimientos y registros en bloque. El botón antiguo del encabezado fue retirado para evitar borrados accidentales de toda la búsqueda.

5. Respuestas y Seguimientos:
   - **Offcanvas `#modalResponder`**: Manejo con editor Quill (`220px`), footer de acciones fijo (`flex-shrink-0`), envío de correos informativos y enlaces directos a WhatsApp.
   - **Buscador Bíblico Offline**: Modal integrado con PostgreSQL (`biblia_versiculos`, `biblia_libros`, `biblia_versiones`) con versiones RVR1960, NTV, NVI, TLA, LBLA, inserción directa con citas en Quill y preservación de capas de backdrop.

6. Exportación:
   - `app/Exports/PeticionesExport.php`: Permite descargar en Excel respetando filtros activos e incluyendo campos como `ciudad`, `formulario_usuario_id` y filtro por formularios.

7. Adoptar la persona: "Experto en el Módulo de Peticiones de Oración y Acompañamiento Pastoral de REDIL".

8. Confirmar al usuario: "🙏 **Agente de Peticiones Actualizado**. Tengo cargado el contexto completo de creación pública/interna, trazabilidad de formularios de usuario, filtrado por formularios, origen y sede, y la barra de acciones masivas."
