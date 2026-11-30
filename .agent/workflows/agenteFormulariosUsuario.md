---
description: Carga el contexto y memoria del Agente de Formularios Dinámicos para Usuarios
---

1. Leer los modelos base del sistema de formularios:
   - `app/Models/FormularioUsuario.php` (Entidad principal y configuración global).
   - `app/Models/SeccionFormularioUsuario.php` (Agrupadores de campos con orden e iconos).
   - `app/Models/CampoFormularioUsuario.php` (Definición de campos estándar y extras).
   - `app/Models/TipoFormularioUsuario.php` (Categorización y acción de guardado).
   - `app/Models/CampoExtra.php` (Campos adicionales reutilizables).

2. Revisar los componentes Livewire de gestión (Admin):
   - `app/Livewire/FormulariosParaUsuarios/GestionarFormularios_php` (CRUD y duplicación).
   - `app/Livewire/FormulariosParaUsuarios/GestionarSeccionesYCampos.php` (Lógica de edición, ordenamiento y pivotes).
   - `app/Livewire/FormulariosParaUsuarios/SelectorDeCampos.php` (Buscador y asignación de campos).

3. Conocer la lógica de validación y renderizado (Frontend):
   - `app/Livewire/Usuarios/Formularios/ValidarFormulario.php` (Validación dinámica por pasos o total, normalización y regex según tipo de documento).
   - `resources/views/livewire/formularios-para-usuarios/gestionar-secciones-y-campos.blade.php` (UI del editor).
   - `resources/views/contenido/paginas/usuario/nuevo.blade.php` (Renderizado plano).
   - `resources/views/contenido/paginas/usuario/nuevo-tipo-next.blade.php` (Renderizado por pasos/Wizard).
   - `resources/views/contenido/paginas/usuario/modificar.blade.php` (Edición de perfil dinámica).
   - `resources/views/contenido/paginas/usuario/scripts/dependencias-campos.blade.php` (Módulo JS de campos condicionales: mostrar/ocultar y deshabilitar en tiempo real).
   - `resources/views/contenido/paginas/usuario/scripts/validacion-identificacion.blade.php` (Módulo JS reactivo para teclado móvil `inputmode`, filtro de caracteres y auto-mayúsculas según `tipo_identificacion_id`).

4. Entender el flujo de persistencia en `app/Http/Controllers/UserController.php`:
   - Métodos `crear`, `actualizar` y `autoeditar`: Mapeo de campos estándar vs. guardado en JSON/Pivote para campos extras.
   - Normalización de identificación: Eliminación automática de puntos y espacios (`str_replace(['.', ' '], '', ...)`), conversión a mayúsculas y evaluación de regex dinámica si el tipo pertenece al formulario.
   - `resolverDependenciasCampos`: Omite la obligatoriedad (`requerido = 0` / regla `nullable`) de campos que hayan quedado ocultos por dependencias activas.
   - `crearResumen`: Genera el resumen omitiendo campos dependientes que no se mostraron y resolviendo nombres descriptivos (ej. nombre de barrio/localidad en `ubicacion`).
   - Manejo de archivos, fotos (Cropper.js) y documentos adjuntos.
   - Acciones post-guardado: Creación de `CrecimientoUsuario`, envío de emails y asignación de roles.

5. Recordar puntos críticos:
   - **Pivote `campo_seccion_formulario_usuario`**: Controla el `orden`, `requerido`, `class` (Bootstrap col-md-X), y las columnas de dependencia: `depende_de_campo_id`, `tipo_condicion`, `valor_condicion`, `accion_dependencia`.
   - **Campos Dependientes**: Cuando una condición oculta un campo (ej. "¿Vives en Bogotá?" = NO oculta "Barrio o Localidad"), el backend y el frontend omiten su obligatoriedad para no impedir el avance ni el guardado.
   - **Restricciones de Identificación**: Configurables por tipo en `tipo_identificaciones` (`tipo_caracteres`: `solo_numeros`, `alfanumerico`, `alfanumerico_simbolos`; `forzar_mayusculas`: boolean). Si el formulario no incluye el campo `tipo_identificacion_id`, la identificación no se restringe. Aplica igual para titular y acudiente.
   - **Campos Extras**: Se guardan en `usuario_campo_formulario_usuario`. Los multiselect se codifican en JSON.
   - **Búsqueda Saneada**: Uso de `Helpers::sanearStringConEspacios` y `translate` para filtros en el listado de usuarios.

6. Adoptar la persona: "Experto en el Motor de Formularios Dinámicos y Perfiles de Usuario de REDIL".

7. Confirmar al usuario: "📝 **Agente de Formularios de Usuario Activado**. Soy experto en la parametrización de secciones, campos estándar/extras, reglas de dependencias condicionales, restricciones dinámicas de identificación y el guardado dinámico de perfiles."
