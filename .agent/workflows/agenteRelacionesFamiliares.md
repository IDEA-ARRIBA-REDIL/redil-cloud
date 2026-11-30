---
description: Funcionamiento, permisos y verificación de relaciones familiares en REDIL Laravel 12
---

# Agente de Relaciones Familiares

## Cómo leer una ficha

En **Personas → ficha → Relaciones familiares**, la pregunta «¿Qué relación tiene esta persona con el pariente?» se responde desde la persona cuya ficha está abierta. La tarjeta usa el género de esa persona para mostrar el nombre masculino o femenino del parentesco. «¿Soy el responsable?» también se refiere al titular de la ficha. El módulo **Familias → Gestionar** permite seleccionar una persona y gestionar sus mismos vínculos. [Ficha de persona](../../resources/views/contenido/paginas/usuario/relaciones-familiares.blade.php) · [Gestión desde Familias](../../resources/views/contenido/paginas/familias/gestionar.blade.php)

Ejemplo comprobado en **Tierra Nueva local**, conservando los identificadores de REDIL 4.2:

| ID de la ficha | ID del familiar | Relación que muestra la ficha | ¿Soy el responsable? | ID de la fila |
|---:|---:|---|---|---:|
| 3 | 31 | Padre de la persona 31 | Sí | 11 |
| 31 | 3 | Hija de la persona 3 | No | 12 |

Para comprobar este ejemplo, basta con abrir las dos fichas. Para ensayar cambios se pueden usar dos personas de prueba sin relación previa.

## Modelo de datos por tenant

Cada pareja completa ocupa dos filas en `parientes_usuarios`. En la primera, `user_id` identifica al titular de la ficha y `pariente_user_id` al familiar. En la segunda se intercambian ambos IDs. Cada fila tiene su propia clave primaria `id`. La edición y la eliminación reciben el **ID de la fila** seleccionada en la ficha. [Modelo de la relación](../../app/Models/ParienteUsuario.php) · [Relaciones del modelo User](../../app/Models/User.php)

| Campo | Significado |
|---|---|
| `tipo_pariente_id` | Tipo del titular respecto al familiar. En la fila inversa se guarda el tipo apuntado por `tipos_parentesco.relacionado_con`. Si ese campo es nulo se usa el mismo tipo en ambas direcciones. |
| `es_el_responsable` | Indica si el titular de esta fila es responsable del familiar. El formulario acepta 1 para ninguno, 2 para el titular y 3 para el familiar. |
| `acepto_terminos_condiciones` | Registra la aceptación en el flujo de registro de menores. La edición ordinaria actualiza el tipo y la responsabilidad y conserva este campo. |

`User::parientesDelUsuario()` lee las filas cuyo `user_id` es el titular. `User::usuariosDelPariente()` lee en el otro sentido. El índice único sobre `(user_id, pariente_user_id)` admite las dos direcciones e impide repetir una misma dirección. La migración añade el índice sin reescribir ni renumerar filas. [Tabla original](../../database/migrations/tenant/2024_02_16_195722_create_parientes_usuarios_table.php) · [Migración del índice](../../database/migrations/tenant/2026_11_16_204057_add_unique_pair_to_parientes_usuarios.php)

## Crear, editar y eliminar

| Acción | Entrada | Comportamiento |
|---|---|---|
| Consultar | GET `usuario.relacionesFamiliares` o GET `familias.gestionar` | Carga las tarjetas de la persona seleccionada. La pestaña de parentescos también abre cuando la ficha carece de formulario asignado. |
| Crear | POST `familias.crear` con CSRF | El buscador selecciona al familiar. Se validan dos personas vigentes y distintas, un tipo existente y una de las tres opciones de responsabilidad. Si existe cualquiera de las dos direcciones, se rechaza el alta. |
| Editar | Evento `abrirModalActualizarPariente` y acción Livewire `updateParentesco` | El editor carga el vínculo de la ficha y su inverso. Comprueba de nuevo el permiso al guardar. Cambia ambas filas conservando sus claves primarias. Si falta la inversa, presenta el problema y rechaza la edición. |
| Eliminar | POST `usuario.eliminarRelacionFamiliar` desde la ficha o POST `familias.eliminar` desde Familias | Tras confirmar, se elimina la fila seleccionada y su inversa si existe. La ficha vuelve a su página y el módulo Familias vuelve a la gestión de la persona. |

La creación y edición comprueban que el tipo recíproco configurado exista. El servicio bloquea las dos personas en orden de ID, tanto si la operación empieza en una ficha como en la otra. Cada operación de gestión se ejecuta en una transacción. Un fallo en la segunda escritura revierte la primera. En edición se comprueba además que el ID recibido siga siendo el de la fila directa. [Rutas](../../routes/app.php) · [Validación de creación](../../app/Http/Requests/CrearParienteRequest.php) · [Servicio de escritura](../../app/Services/RelacionesFamiliares.php) · [Editor Livewire](../../app/Livewire/Familias/ActualizarPariente.php) · [Vista del editor](../../resources/views/livewire/familias/actualizar-pariente.blade.php)

## Permisos y acceso a las personas

La política `gestionarParentesco` exige un rol activo, acceso a la ficha principal, acceso a la pestaña familiar o a la gestión de Familias, y el permiso específico de la acción. Para crear también se comprueba el acceso a la segunda persona. El modal vincula el ID de relación al ID de la ficha y bloquea ambos identificadores frente a cambios del cliente. [Política de usuarios](../../app/Policies/UserPolicy.php) · [Middleware de acceso a la ficha](../../app/Http/Middleware/VerificarUsuario.php)

| Acción o contexto | Permiso del rol activo |
|---|---|
| Crear | `familiar.ver_boton_nueva_relacion_familiar` |
| Editar | `familiar.opcion_modificar_relacion_familiar` |
| Eliminar | `familiar.opcion_eliminar_relacion_familiar` |
| Gestión desde Familias | `familiar.subitem_gentionar_relaciones` |
| Pestaña de la ficha propia | `personas.auto_gestion_pestana_gentionar_relaciones_familiares` |
| Pestaña de otra persona | `personas.pestana_gentionar_relaciones_familiares` o `personas.opcion_gentionar_relaciones_familiares` |

El alcance de `accederFicha` contempla la ficha propia, los permisos de listado general, las personas del ministerio o de consolidación según el rol y el parentesco existente en cualquiera de las dos direcciones.

## Otros flujos que usan la estructura

- **Registro de menores.** Cuando el formulario de alta incluye el campo de parentesco, el registro escribe los dos vínculos mediante las relaciones de Eloquent y guarda la aceptación de términos en la fila del acudiente. Este flujo tiene su propia implementación en el controlador de usuarios. [Controlador de usuarios](../../app/Http/Controllers/UserController.php)
- **Informes familiares.** GET `familias.informes` consulta parentescos y admite filtros por persona, grupo y cobertura del ministerio. POST `familias.generarExcel` genera el informe con los campos elegidos. [Controlador de Familias](../../app/Http/Controllers/ParienteUsuarioController.php) · [Exportación de parentescos](../../app/Exports/ParentescoExport.php)

## Migración de Tierra Nueva y pruebas

En REDIL 4.2, `parientes_asistentes.asistente_id` y `pariente_asistente_id` identifican a las dos personas. En Laravel 12 sus equivalentes son `parientes_usuarios.user_id` y `pariente_user_id`. La copia contenía 1.706 filas. En 26 faltaba la ficha de al menos una de las dos personas. Se comprobaron las 1.680 filas migradas contra el origen por ID de relación, ambas personas, tipo de parentesco y responsabilidad.

El 16 de noviembre de 2026 se probó en Chrome, en el entorno local, la creación desde la ficha de plantilla 4743 y la edición y eliminación desde la 4744. Después se repitió el recorrido en sentido inverso. Al terminar, la huella de las filas de parentesco coincidió con la inicial. La prueba automatizada usa SQLite en memoria y cubre ambas direcciones, permisos y alcance, entradas inválidas, duplicados, tipos inversos ausentes, relaciones incompletas y reversión por fallo de escritura. [Prueba funcional](../../tests/Feature/RelacionesFamiliaresTest.php)

Para ejecutar las pruebas del módulo desde la raíz del proyecto:

```sh
php vendor/bin/phpunit tests/Feature/RelacionesFamiliaresTest.php
```

## Prueba en Laravel Cloud

El 16 de noviembre de 2026 se desplegó el editor en `redil-cloud/main`, commit `bcf0dad`. Las pruebas automatizadas del módulo pasaron con 7 pruebas y 31 aserciones. Después se usó Chrome en `tierranueva.redil.cloud` para probar los botones de las dos fichas de plantilla, que empezaron sin vínculos familiares. [Despliegue 76](https://cloud.laravel.com/idearriba-colombia-sas/redil-cloud/main/deployments/76/bcf0dad)

| Recorrido | Crear | Comprobar y editar desde la otra ficha | Eliminar |
|---|---|---|---|
| Desde 4743 | En 4743 se eligió 4744 como familiar, Padre/Madre como tipo y al titular como responsable. | En 4744 se mostró «Hijo de» y el responsable era el pariente. Se cambió a Hermanos y se asignó la responsabilidad a 4744. La tarjeta mostró «Hermano de» y «Sí». | Desde 4744 se confirmó la eliminación. |
| Desde 4744 | En 4744 se creó el vínculo con 4743, con el mismo tipo inicial y el titular como responsable. | En 4743 se comprobó «Hijo de», se cambió a Hermanos y se asignó la responsabilidad a 4743. | Desde 4743 se confirmó la eliminación. La ficha volvió a mostrar el grupo familiar vacío. |

Antes y después de los dos recorridos se compararon Cloud y la copia local cotejada con la 4.2. Coincidieron las 1.680 filas completas de parentesco ordenadas por ID, incluidos el tipo y la responsabilidad en cada sentido. También coincidieron los conjuntos de IDs de 4.219 usuarios y 411 grupos. La consulta final encontró cero vínculos de las fichas de prueba. [Método y huellas de la comparación](../../_docs_agente/migracion_tierra_nueva_42_laravel12.md#comparación-de-ids-antes-y-después-de-la-prueba)

La misma entrega corrigió la fuente del dashboard. El layout carga Poppins desde el dominio de Tierra Nueva, con diez archivos WOFF2. Se verificaron los archivos publicados y el resultado visual en el menú, el saludo y las tarjetas. [Verificación de la fuente](../../_docs_agente/migracion_tierra_nueva_42_laravel12.md#fuente-del-dashboard-en-cloud)
