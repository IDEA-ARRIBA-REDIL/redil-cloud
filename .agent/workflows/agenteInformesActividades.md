---
description: Reglas, validaciones y despliegues de los informes de pagos, compras e inscripciones de actividades en REDIL Cloud
---

# Agente de Informes de Actividades

Este documento reúne el comportamiento verificado de los informes de pagos, compras e inscripciones, los ajustes del carrito que guardan los datos del comprador y la evidencia de publicación en Laravel Cloud. Última entrega documentada el 3 de diciembre de 2026.

Para investigar un cambio, identifica primero qué representa cada fila y qué rol activo consulta el informe. Sigue el filtro desde Livewire hasta la consulta y comprueba el mismo conjunto de registros en el Excel. Para el contexto de dominio, consulta [Actividades y Carrito](agenteActividades.md), [Puntos de Pago](agentePuntosDePago.md) y la [ficha de Actividades](../../knowledge/tech/domains/actividades/current-state.md).

## Entradas y archivos principales

El catálogo **Informes** se carga desde `/informe/{tipoInforme?}` (`informe.lista`). Las páginas de cada informe tienen una vista contenedora en `resources/views/contenido/paginas/informes/` y montan su componente Livewire. El catálogo y los datos se resuelven dentro del tenant. [Rutas](../../routes/app.php) · [Controlador](../../app/Http/Controllers/InformesController.php)

| Informe | Una fila o tarjeta representa | Ruta nombrada | Columnas en escritorio | Registros por página |
| --- | --- | --- | --- | --- |
| Pagos | Un pago | `informes.pagos` | 4 | 16 |
| Compras | Una compra | `informes.compras` | 3 | 15 |
| Inscripciones | Una inscripción | `informes.inscripciones` | 3 | 15 |

| Informe | Componente y tarjeta | Exportación |
| --- | --- | --- |
| Pagos | [Livewire](../../app/Livewire/Informes/InformePagos.php) · [Blade](../../resources/views/livewire/informes/informe-pagos.blade.php) | [`InformePagosExport`](../../app/Exports/InformePagosExport.php) |
| Compras | [Livewire](../../app/Livewire/Informes/InformeCompras.php) · [Blade](../../resources/views/livewire/informes/informe-compras.blade.php) | [`InformeComprasExport`](../../app/Exports/InformeComprasExport.php) · [Plantilla Excel](../../resources/views/contenido/paginas/informes/exportar/excel-compras.blade.php) |
| Inscripciones | [Livewire](../../app/Livewire/Informes/InformeInscripciones.php) · [Blade](../../resources/views/livewire/informes/informe-inscripciones.blade.php) | [`InformeInscripcionesExport`](../../app/Exports/InformeInscripcionesExport.php) |

## Reglas compartidas

Pagos y compras conservan los filtros aplicados en `activeFilters`. Inscripciones usa `filtrosAplicados`, protegido con `#[Locked]`. El Excel toma esos filtros, mientras el formulario puede seguir teniendo cambios sin aplicar.

### Comprador, inscrito y datos históricos

- La compra identifica a quien compra. Cada inscripción identifica a quien participa. Una compra puede tener varios inscritos. Los informes de pagos y compras filtran por comprador y distinguen a los inscritos en la presentación y en el Excel. El informe de inscripciones busca a la persona inscrita.
- `Compra::nombreComprador()` e `identificacionComprador()` consultan el perfil vinculado y recurren al nombre y documento guardados en la compra cuando corresponde. `Inscripcion::nombreParticipante()` recurre a `nombre_inscrito` cuando falta el nombre de perfil. Para un inscrito sin cuenta, `correoParticipante()` usa el correo de la inscripción.
- `Compra::telefonoComprador()` toma el primer número válido entre celular, fijo y otro teléfono del perfil, seguido de `compras.telefono_comprador`. Omite cadenas vacías y los valores de relleno `0000000` y `111111111`. El dato guardado permite contactar al comprador invitado. Los Excel que lo incluyen lo exportan como texto para conservar ceros iniciales.

[Modelo `Compra`](../../app/Models/Compra.php) · [Modelo `Inscripcion`](../../app/Models/Inscripcion.php)

### Medio y estado del pago

`TipoPago::estadosPago()` obtiene los estados de `estados_pago` cuyo `tipo_pago_id` corresponde al medio. Los tres informes ofrecen situaciones generales y añaden los estados específicos del medio seleccionado. Cambiar el medio limpia el estado anterior. Al aplicar filtros, el servidor valida que todo estado específico pertenezca al medio seleccionado. La validación y el filtro compartido también rigen el Excel.

| Situación general | Criterio de `Pago::filtrarMedioYEstado()` |
| --- | --- |
| Pendientes | Pago sin anulación en el punto de pago. Puede carecer de estado o tener un estado pendiente sin marca de anulación. |
| Realizados | Pago sin anulación en el punto de pago y con estado final de inscripción, sin marca de anulación ni de pendiente. |
| Cancelados o rechazados | Pago anulado en el punto de pago o cuyo estado tiene `estado_anulado_inscripcion`. |

Un filtro por estado específico conserva la anulación en punto de pago como criterio. Si el pago está anulado en el punto de pago, solo coincide con un estado específico que tenga `estado_anulado_inscripcion`. Para presentarlo, `Pago::estadoParaInforme()` muestra **Anulado en punto de pago** si `anulado_pdp` está activo. El componente de badge compartido valida el fondo hexadecimal y escoge texto blanco o negro según la luminancia y el contraste. Admite fondos del catálogo, etiquetas largas y el caso **Sin estado**. [Modelo `TipoPago`](../../app/Models/TipoPago.php) · [Modelo `EstadoPago`](../../app/Models/EstadoPago.php) · [Modelo `Pago`](../../app/Models/Pago.php) · [Badge](../../resources/views/components/informes/estado-pago.blade.php)

### Sucursal destinataria, sede del cobro y caja

| Dato | Fuente | Uso en los informes |
| --- | --- | --- |
| Sucursal destinataria | `Compra::destinatario()` mediante `compras.destinatario_id` | Filtro en pagos y compras. Se muestra en la tarjeta de pagos cuando existe y tiene columna en ambos Excel. |
| Sede del cobro | `Pago → cajaRegistrada → puntoDePago → sede` | Filtro en los tres informes. Se muestra en las tarjetas y los Excel de pagos y compras según las reglas de cada informe. |
| Sin caja registrada | El pago carece de una caja resoluble por `Pago::cajaRegistrada()` | Opción `sin_caja` de los tres filtros de sede. En compras e inscripciones el filtro exige un pago asociado que cumpla el criterio. |

`cajaRegistrada()` incluye cajas con borrado lógico para conservar el historial. Una caja existente sin una sede resoluble cumple el rótulo **Sin sede registrada** en los Excel que muestran la ubicación. Las tarjetas de pagos y compras muestran las ubicaciones disponibles. El Excel de pagos usa **Sin sucursal destinataria** si falta el destinatario y el Excel de compras deja vacía esa columna. [Modelo `Pago`](../../app/Models/Pago.php) · [Modelo `Caja`](../../app/Models/Caja.php) · [Modelo `PuntoDePago`](../../app/Models/PuntoDePago.php)

## Informe de pagos

- Carga por defecto el mes en curso mediante la fecha del pago. Admite actividad, grupo del comprador, comprador, sucursales destinatarias, sede del cobro, medio, estado del pago, moneda y rango de fechas. El listado, el resumen y el Excel usan los filtros aplicados a través de `Pago::filtrarInforme()`.
- El resumen por moneda suma y cuenta **pagos aprobados** con `Pago::CONDICION_RECAUDO_APROBADO`, compartida con Finanzas. Exige estado final de inscripción, sin marca de pendiente o anulación, sin anulación en el punto de pago y con una compra existente. Excluye pagos y compras con borrado lógico. El listado y el Excel conservan los pagos que coinciden con los filtros, incluidos pendientes o cancelados cuando corresponde.
- La tarjeta destaca **ID de compra** e **ID interno del pago**. También muestra la referencia de pago si existe, fecha, importe, medio, estado, comprador, inscritos y las ubicaciones que tengan valor. El diseño usa tipografía y espaciado compactos.
- El Excel incluye actividad, comprador y su identificación, nombres, identificaciones y edades de inscritos, categorías, fecha, referencia, valor, moneda, medio, estado, ID interno del pago, ID de compra, teléfono de contacto, sucursal destinataria y sede del cobro. Las ubicaciones sin información conservan los rótulos correspondientes.

[Componente de pagos](../../app/Livewire/Informes/InformePagos.php) · [Consulta de transacciones de Finanzas](../../app/Livewire/Finanzas/ConsultaTransacciones.php) · [Excel de pagos](../../app/Exports/InformePagosExport.php)

## Informe de compras

- Carga por defecto el mes en curso mediante la fecha de compra. Usa `Compra::filtrarInforme()` tanto en las tarjetas como en el Excel. Admite actividad, grupo del comprador, comprador, sucursal destinataria, sede del cobro, moneda, fechas, estado de compra y medio y estado del pago. El estado comercial de la compra y el estado de sus pagos tienen filtros propios.
- Con medio o estado del pago, `pagosCoincidentes` exige que el **mismo pago** cumpla esos criterios y el de sede si está aplicado. El acordeón y el Excel detallan estos pagos. Con solo sede, la compra entra si tiene un pago que coincide y su detalle conserva todos los pagos asociados.
- La tarjeta muestra comprador, identificación, estado comercial, actividad, categoría, ID, fecha, valor, medios y sedes conocidas de los pagos que se muestran. El acordeón usa fondo transparente y el badge de contraste compartido. Muestra caja y sede cuando existen. Ante varios cobros, el resumen de sedes presenta cada nombre una vez.
- El progreso de pago se calcula con los pagos de la compra completa. El resumen por moneda agrupa el valor y el número de compras filtradas mediante `TotalesFinancierosService::porMoneda()`. El recaudo aprobado corresponde al resumen del informe de pagos.
- El Excel conserva ID, fecha, datos de contacto del comprador, actividad, estado comercial, valor, moneda, sucursal destinataria, inscritos y sus documentos, edades y categorías. Las referencias, los IDs internos de pago, los medios y las sedes salen del conjunto de pagos mostrado. Cuando ese conjunto carece de caja, el Excel registra **Sin caja registrada**.

[Componente de compras](../../app/Livewire/Informes/InformeCompras.php) · [Modelo `Compra`](../../app/Models/Compra.php) · [Totales financieros](../../app/Services/TotalesFinancierosService.php) · [Excel de compras](../../resources/views/contenido/paginas/informes/exportar/excel-compras.blade.php)

## Informe de inscripciones

### Consulta, asistencia y permisos

- La búsqueda comienza por el inscrito. Para perfiles vinculados, busca en nombres, apellidos, identificación y correo. Para inscripciones sin cuenta, busca en `nombre_inscrito` y `email`. La actividad se obtiene de la categoría de la inscripción y, si falta, de la compra.
- El rango inicial abarca **30 días calendario**, desde hoy menos 29 días hasta hoy, ambos incluidos. Se aplica a `inscripciones.fecha`. Se admiten los filtros por actividad, categoría, estado de inscripción, asistencia y rango de fechas, así como medio, estado del pago y sede del cobro para quien puede ver los datos de compra. Cambiar actividad limpia la categoría. La fecha final debe ser igual o posterior a la inicial cuando se envían ambas.
- Los estados de inscripción son **Iniciada**, **Pendiente** y **Realizada**. **¿Asistió?** indica si existe al menos un registro en la relación `asistencias`. Para los filtros de cobro, una misma transacción tiene que satisfacer medio, estado y sede. Los pagos cargados para la tarjeta y el Excel respetan esos criterios.
- `InformeInscripciones::consulta()` alimenta las tarjetas y `InformeInscripcionesExport`. El Excel procesa la consulta completa y conserva los mismos filtros y permisos que el listado paginado.

| Permiso del rol activo | Alcance |
| --- | --- |
| `informes.item_informes` y `actividades.subitem_informe_inscripciones` | Ambos dan acceso al informe. El catálogo, el controlador y el componente comprueban el acceso. |
| `actividades.ver_filtros_informe_inscripciones` | Acceso a los filtros y a las acciones de aplicarlos o limpiarlos. |
| `actividades.ver_boton_exportar_excel_informe_inscripciones` | Descarga del Excel. |
| `actividades.ver_columna_compra_informe_inscripciones` | Datos de compra, pagos y teléfono del comprador. También habilita los filtros de cobro. |
| `actividades.lista_asistentes_todos_informe_inscripciones` | Consulta amplia dentro del tenant. Sin este permiso, se limita a los usuarios que devuelve la relación de discípulos del consultante. |

### Tarjeta, Excel y cumpleaños

- Ambos muestran la identificación de la inscripción, nombre y datos disponibles del inscrito, estado, asistencia, fecha, actividad y categoría. Con el permiso de compra se añaden fecha de pago de la inscripción, tipo de pago, ID de compra, comprador, documento registrado, teléfono y pagos asociados. Los pagos muestran su ID, valor, moneda, fecha, medio y estado. Las actividades que permiten abonos presentan **Abono** como tipo de pago de la inscripción.
- La **fecha de nacimiento** proviene del perfil del inscrito. `Inscripcion::cumpleanosDuranteActividad()` compara su mes y día con el período entre `Actividad::fecha_inicio` y `Actividad::fecha_finalizacion`, inclusive. Una sola fecha conocida se toma como día de actividad. La regla contempla el cambio de año y el 29 de febrero en años bisiestos.
- Cuando hay coincidencia, la tarjeta muestra **Cumpleaños: Sí** resaltado y el Excel muestra **Sí** con formato condicional en la columna **Cumpleaños durante la actividad**. Cuando falta la fecha de nacimiento o cae fuera de la actividad, se omite el badge y la celda queda vacía.

[Componente de inscripciones](../../app/Livewire/Informes/InformeInscripciones.php) · [Modelo `Inscripcion`](../../app/Models/Inscripcion.php) · [Tarjetas](../../resources/views/livewire/informes/informe-inscripciones.blade.php) · [Excel de inscripciones](../../app/Exports/InformeInscripcionesExport.php)

### Alta en el catálogo de cada tenant

`InformeInscripcionesSeeder` registra **Informe de inscripciones** bajo **Informes → Actividades**. Busca o crea la categoría y el informe en una transacción. La clave `link = informes.inscripciones` evita duplicados al repetirlo y conserva la configuración de un registro existente. `InformeSeeder` invoca este seeder en el aprovisionamiento de nuevos tenants. El alta se verificó primero en el tenant local Crecer.

Para un tenant existente, verifica que la ruta esté disponible en el despliegue activo y ejecuta el seeder dirigido en el entorno autorizado. El ejemplo usa un ID de tenant explícito.

```bash
php artisan tenants:seed --class='Database\Seeders\InformeInscripcionesSeeder' --tenants="${TENANT_ID:?Define el ID del tenant}" --force --no-interaction
```

Comprueba que quede un único registro con ese enlace, en la categoría **Actividades**, y que los roles previstos tengan los permisos de acceso. [Seeder dirigido](../../database/seeders/InformeInscripcionesSeeder.php) · [Seeder de informes](../../database/seeders/InformeSeeder.php)

## Tipo de identificación en el carrito de actividades

- En actividades que permiten comprar sin sesión, el invitado registra cinco datos de comprador. Nombre completo, **tipo de identificación**, número de identificación, correo electrónico y teléfono. `Actividad::permiteCarritoSinSesion()` limita el campo al flujo de actividades con acceso de invitados. Escuelas usa `EscuelasCarrito`.
- El selector consulta `TipoIdentificacion::paraSelect()`. Lista tipos activos y ordenados por la configuración del tenant. El servidor exige un ID entero activo y sin borrado lógico al registrar la compra invitada. Un valor inexistente, inactivo, eliminado o ajeno al tenant se rechaza antes de guardar la compra.
- `compras.tipo_identificacion_comprador_id` es nullable y tiene una clave foránea al catálogo `tipo_identificaciones` del mismo tenant. Las compras anteriores pueden conservarlo vacío. La relación `Compra::tipoIdentificacionComprador()` permite resolver tipos con borrado lógico para consultas históricas.
- En el paso de pago, **Sin cambios** conserva el tipo registrado. Seleccionar otro tipo activo lo actualiza junto con el número de identificación en la compra. Esto permite continuar compras anteriores con el tipo vacío.

[Carrito Livewire](../../app/Livewire/Carrito/Carrito.php) · [Vista del carrito](../../resources/views/livewire/carrito/carrito.blade.php) · [Checkout](../../app/Livewire/Carrito/Checkout.php) · [Catálogo de identificación](../../app/Models/TipoIdentificacion.php) · [Migración tenant](../../database/migrations/tenant/2026_12_03_135415_add_tipo_identificacion_comprador_id_to_compras_table.php)

## Validaciones realizadas y casos de regresión

| Caso | Resultado que se debe verificar |
| --- | --- |
| Filtros de pagos y compras | Actividad, comprador, grupo, sucursal destinataria, sede, medio, estado, moneda y fechas devuelven el mismo conjunto de registros en pantalla y Excel. La paginación solo afecta al listado. |
| Medios y estados | Cambiar de medio limpia el estado. Los tres grupos generales y los estados específicos devuelven resultados coherentes. El servidor rechaza un estado específico que pertenece a otro medio. |
| Compra con varios pagos | Aplicar sede junto con medio o estado exige coincidencia en un mismo pago. El acordeón y el Excel muestran el conjunto correspondiente y el progreso conserva el cálculo de la compra completa. |
| Finanzas y ubicaciones | El total por moneda suma y cuenta exclusivamente los pagos aprobados. Una caja histórica sigue resolviendo su sede. Un pago sin caja entra bajo **Sin caja registrada** y la tarjeta omite la ubicación ausente. |
| Inscritos y permisos | Buscar al inscrito devuelve su inscripción aunque otra persona haya comprado. La asistencia se obtiene de sus registros y los límites del rol activo se aplican también al Excel. |
| Fechas y cumpleaños | Los dos extremos del rango se incluyen. Verificar actividades de un día, cambio de año, 29 de febrero, fecha ausente y cumpleaños fuera del evento. El resaltado aparece solo en las coincidencias. |
| Contacto y Excel | Verificar comprador con teléfono de perfil, comprador sin cuenta con teléfono histórico y número con cero inicial. El XLSX conserva el texto y el formato condicional del cumpleaños. |
| Carrito y migración | En dos tenants aislados de PostgreSQL se verificó la carga ordenada del catálogo, el rechazo de valores inválidos, el guardado de la compra, la actualización durante el pago y la reversión de la migración conservando las compras. |

El archivo [`InformePagosTest.php`](../../tests/Feature/InformePagosTest.php) cubre la paridad de filtros, los estados por medio, el filtro sin caja combinado con sucursal destinataria, el recaudo aprobado, la distinción entre comprador e inscrito y el contraste de las tarjetas. Para las entregas de esta conversación se hicieron comprobaciones dirigidas con datos sintéticos, apertura del XLSX generado, lint de PHP y Blade, Laravel Pint y `git diff --check` según el cambio. Se omitió la suite completa por indicación del usuario.

## Entregas en Laravel Cloud

El repositorio de producción es `IDEA-ARRIBA-REDIL/redil-cloud-produccion`. El entorno `redil-cloud / main` seguía la rama `main` y tenía el despliegue automático desactivado durante las dos entregas. Para repetir un despliegue, verifica el estado actual del entorno y la diferencia entre el commit activo y el candidato. Una publicación en una rama de revisión queda disponible en GitHub hasta integrarla y desplegar `main`. [Arquitectura y límites de Git](../../ARCHITECTURE.md#124-estrategia-git-y-fronteras-estrictas-del-agente-agent-git-boundaries) · [Runbook de Cloud](../../knowledge/delivery/laravel-cloud-deployment-runbook.md)

| Fecha | Commit | Resultado verificado |
| --- | --- | --- |
| 2 de diciembre de 2026 | [`6fd4b8f`](https://github.com/IDEA-ARRIBA-REDIL/redil-cloud-produccion/commit/6fd4b8fadb5918e9453f992f347b461b53e92b24) | Ajustes de pagos y compras y alta del informe de inscripciones. Se publicó primero una rama de revisión. Mientras `main` seguía en `0fd4980`, Cloud mostraba el despliegue anterior. Tras integrar y desplegar el commit nuevo, se ejecutó el seeder dirigido y se comprobó un informe activo por tenant y al menos un rol con acceso en cada uno de los tres. |
| 3 de diciembre de 2026 | [`ec2d97f`](https://github.com/IDEA-ARRIBA-REDIL/redil-cloud-produccion/commit/ec2d97ffed6df43ba44369406fbc9fd7229179c3) | Fecha de nacimiento, teléfono y cumpleaños en inscripciones, más tipo de identificación en el carrito. `main` se desplegó y se verificó que la migración quedó registrada una vez en cada uno de los tres tenants. La columna quedó opcional, con clave foránea al catálogo local. El informe seguía activo y quedaron cero migraciones pendientes en la base central y en los tres tenants. |

Antes del segundo despliegue se verificó que el único cambio pendiente de esquema era la migración del carrito. Se respaldó `redil_inicial`, se verificó el checksum y se restauró la copia en PostgreSQL aislado. El ensayo omitió el metadato interno `pg_attver` de Neon en el flujo de restauración y conservó el archivo original. La migración se ensayó en los tres esquemas y se verificó la cantidad de compras antes y después. El entorno de Cloud aplicó la migración con su comando de despliegue `tenants:migrate --no-interaction` y después se verificaron la ruta del informe y la del checkout.

Para una próxima entrega, usa el [procedimiento de Laravel Cloud de REDIL](../../INSTRUCTIVO_LARAVEL_CLOUD_REDIL.md) para revisar migraciones central y tenant, validar un respaldo recuperable y confirmar el SHA activo. Conserva los respaldos y las credenciales en su ubicación privada y registra en la evidencia compartida solo los resultados operativos.
