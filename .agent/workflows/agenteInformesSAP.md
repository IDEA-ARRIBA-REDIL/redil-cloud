---
description: Memoria de análisis y preparación de los archivos planos de Data Transfer SAP desde Crecer.
---

# Agente de informes SAP

Actualizado: 2026-11-06. Este documento conserva las decisiones, evidencias y cambios de la investigación de Visión y la preparación de Crecer. Ya existe un **borrador de comparación** de los dos archivos planos; aún no es apto para cargar a SAP.

## 1. Objetivo y alcance

- Origen nuevo: plataforma Crecer, base `redil_central`, esquema tenant `crecer_2025`.
- Referencia histórica: plataforma Visión, base `vision16`, esquema `public`. Sus vistas orientan el formato y la semántica; los nombres de tablas, columnas, relaciones y estados deben comprobarse en Crecer antes de construir consultas.
- Resultado buscado: **exactamente dos archivos planos para una ejecución**: un encabezado y un detalle. SAP carga primero el encabezado y después el detalle asociado. Se desea consolidar ofrendas/donaciones y pagos por distintos canales, en lugar de generar archivos separados por cada vista histórica.
- Los archivos de ejemplo tienen dos filas iniciales: nombres visibles de columnas SAP y nombres técnicos de plantilla; los datos comienzan después. Mantener orden de columnas y formato de importación observado en los ejemplos. Los ejemplos del 2026-11-04 sólo contienen encabezados, sin movimientos.
- La pantalla de Finanzas permite descargar un Excel de auditoría y un ZIP de prueba con dos TXT de borrador. No se ha implementado la exportación final, programación ni carga a SAP.

## 1.1. Exportaciones de prueba

- `ConsultaTransaccionesFinanzasExport` descarga el conjunto completo filtrado en Excel, con una fila por movimiento.
- `SapTransferBorrador` genera un ZIP con exactamente dos TXT, encabezado y detalle, que conservan las dos filas de nombres de columna del ejemplo de Visión. Agrupa por fecha, origen, canal y moneda, asigna `DocNum`/`ParentKey` y numera las líneas sin repetir dentro de cada documento. La suma del encabezado se calcula con esas mismas líneas. Es una **comparación preliminar**, no un archivo para importar en SAP.
- Ambos TXT se entregan en UTF-8 sin BOM; el generador rechaza texto con bytes inválidos antes de crear el ZIP. `ParentKey` identifica el `DocNum` del encabezado correspondiente y `LineNum` empieza en 1 dentro de cada encabezado. Los números vuelven a comenzar en 1 al pasar a otro documento.
- Las descargas agregan al nombre el rango consultado en formato `AAAAMMDD_AAAAMMDD`: `transacciones_finanzas_...xlsx`, `borrador_sap_...zip` y, dentro del ZIP, `encabezado_borrador_sap_...txt` y `detalle_borrador_sap_...txt`.
- Se muestran conteos de `AccountCode`, `ProfitCenter`, `ProfitCenter2`, identificación, referencia, canal y moneda sin equivalencia. El borrador incluye todos los estados de la consulta, incluso eliminados, por lo que aún falta la regla de elegibilidad SAP. También falta validar la prioridad del punto de pago, ya que la tabla `puntos_de_pago` actual no contiene códigos SAP directos.
- En el tenant local de prueba, para el rango 2026-11-01 a 2026-11-06, el ZIP produjo dos encabezados y siete líneas; encabezado y detalle sumaron `$174.000`. Las siete líneas carecían de `AccountCode`, `ProfitCenter` y `ProfitCenter2`. Tras aplicar el ID interno a efectivo, cinco líneas tienen `U_MAN_TRANSACCION` y dos pagos con tarjeta PDP aún carecen de referencia. El Excel también tuvo siete filas por `$174.000`. Esta comparación usa datos locales de ejemplo.
- En la primera prueba local, las 17 actividades tenían `codigo_sap` vacío y los seis tipos de ofrenda conservaban códigos de ejemplo (`SAP001` a `SAP004`), que el borrador señaló por no tener el formato de ocho dígitos observado en Visión. Las siete compras de ese rango no tenían `destinatario_id`, aunque el catálogo local de destinatarios sí contenía sucursal y centro de costo. Los tipos locales se homologaron después, como consta en la sección 1.2.
- La copia local `redil_laboratorio_20261104.crecer_2025` aún expone `ofrendas.destinatario`; el código del borrador acepta esa columna o `destinatario_id` según el esquema presente, sin alterar la base. Reconciliar la migración local antes de una exportación final.
- La prueba unitaria reproduce tres líneas PSE de `$40.000` del ejemplo de Visión, con encabezado de `$120.000`, numeración 1 a 3 y columnas esperadas. No equivale a una comparación en vivo con `vision16`; esa conexión y datos siguen pendientes.

## 1.2. Datos sintéticos del tenant local (2026-11-06)

- En `redil_laboratorio_20261104.crecer_2025` se reemplazaron los seis tipos de demostración por los 16 tipos de Visión enviados por el usuario y se conservaron los tipos 17 Acción de gracias y 18 Especial de amor, ambos sin cuenta SAP. El catálogo anterior está respaldado en `storage/app/private/sap-prueba-20261106-tipo-ofrenda-antes.jsonl`.
- Se insertaron **45 ofrendas PSE** distribuidas entre los 18 tipos y **45 compras con un pago cada una** para la actividad 70, `ESCUELAS CHL CICLO 1 LIBRO 2026-2027`. Todas las fechas van del 1 al 6 de noviembre de 2026. Los pagos usan Pagos por Internet (12), Efectivo PDP (11), Tarjeta de Crédito (11) y Tarjeta Débito PDP (11); 22 pagos PDP se reparten entre las cajas y puntos 67 Tejar, 68 Bosa, 69 Espinal y 70 Girardot. Los movimientos sintéticos están marcados `SAP-DEMO-20261106` o `sap-demo-20261106-...@example.invalid`.
- La carga transaccional e idempotencia están en `storage/app/private/sap-prueba-20261106-carga.sql`; el borrado exclusivo de estos movimientos y restauración del catálogo original está en `storage/app/private/sap-prueba-20261106-revertir.sql`. No ejecutar la reversión sin una solicitud del usuario.
- La consulta local de ofrendas devolvió 45 filas y `$1.485.000`; Excel y ZIP coincidieron. El ZIP tuvo seis encabezados, 45 líneas y suma de detalle igual a suma de encabezado; cuatro líneas de tipos 17/18 carecen de `AccountCode` como estaba previsto, pero todas tienen destinatario SAP.
- La combinación actividad 70 + Efectivo PDP + punto Tejar devolvió tres filas y `$88.500`; Excel y ZIP coincidieron, con tres encabezados y tres líneas. Las tres carecen de `AccountCode` porque la actividad local tiene `codigo_sap` vacío. Al filtrar solo actividad 70 aparecen 47 pagos: 45 sintéticos y dos preexistentes del mismo evento. No eliminar ni modificar los preexistentes.
- Se corrigió en `consultaMovimientosSap()` la comparación de `actividad_id` entre la unión de ofrendas y pagos convirtiendo ambos lados del enlace a texto; PostgreSQL había inferido tipos distintos según el origen filtrado.

## 1.3. Pantalla de consulta de transacciones

- Ruta `finanzas.consultaTransacciones` (`/finanzas/consulta-transacciones`), dentro del menú Finanzas.
- Componente Livewire `app/Livewire/Finanzas/ConsultaTransacciones.php`, vista `resources/views/livewire/finanzas/consulta-transacciones.blade.php` y página contenedora `resources/views/contenido/paginas/finanzas/consulta-transacciones.blade.php`.
- Antes de buscar: fecha inicial, fecha final y tipo de ingreso (`todos`, `ofrenda`, `actividad`). Después de buscar: método de pago, forma de ZonaPagos (PSE 29, tarjeta 32 o 51), actividad y punto de pago. Actividad/punto sólo se aplican a pagos de actividades. La tabla se pagina de 25 en 25 y muestra conteo y suma de todos los registros filtrados.
- Se muestra **una fila por `ofrendas.id` o `pagos.id`**. La consulta de pagos une `compras`, `actividades` y, para PDP, `cajas → puntos_de_pago`; no une inscripciones y así evita duplicar `pagos.valor`. Incluye estados de pago y movimientos borrados lógicamente, señalándolos como `Eliminado`. La consulta es de auditoría; **aún no aplica reglas de elegibilidad SAP**.
- Permiso nuevo `finanzas.consultar_transacciones`: protegido en la ruta y en el componente. Migración tenant `database/migrations/tenant/2026_11_06_152031_add_consulta_transacciones_finanzas_permission.php`; al migrar se asigna a los roles que ya poseen `finanzas.item_finanzas`. Se añadió a `PermisoSeeder` para tenants nuevos. El 2026-11-06 se aplicaron localmente esta migración, la de campos del donante y la de `destinatario_id` a `cuenta_inicial_final` y `cuenta_inicial_visual_20261102` en la base `m`; ambos tenants tenían cero pagos y cero ofrendas al verificar. No se hizo despliegue remoto durante esta fase.
- Pruebas `tests/Feature/ConsultaTransaccionesFinanzasTest.php`: combinación y suma, filtros, pago borrado, acceso con/sin permiso y creación/asignación del permiso. El exportador deberá tomar como base esta pantalla, pero usar su propio conjunto validado de movimientos aprobados para SAP.

## 2. Fuentes consultadas

- Definiciones SQL de 20 vistas `vw_man_*` entregadas por el usuario: `/Users/m/.codex/attachments/bc28b2c7-c881-480d-b9d6-b1bcef5ed6ea/Texto pegado.txt`.
- Muestras de Visión: `/Users/m/Downloads/evento_encabezadoPse_20261104.txt`, `evento_detallePse_20261104.txt`, `evento_encabezadoTarjeta_20261104.txt`, `evento_detalleTarjeta_20261104.txt`, `evento_encabezadoPDP_20261104.txt` y `evento_detallePDP_20261104.txt` en el mismo directorio.
- Consultas y resultados pegados durante la conversación: eventos PSE 2026-11-03, donaciones PSE 2026-11-03, catálogos y relaciones de Visión y Crecer.
- Detalle de 141 líneas de donaciones PSE: `/Users/m/.codex/attachments/e03f829b-1a0f-4a47-88c2-368fc48b76d1/Texto pegado.txt`. Relaciones de tipos de ofrenda con destinatarios de Visión: `/Users/m/.codex/attachments/d6f6cc5d-1e82-4383-a8a3-a539078a55c8/Texto pegado.txt`.
- Contexto funcional del proyecto: `.agent/workflows/agenteDonaciones.md` y `.agent/workflows/agenteZonaPagosPSE.md`. Estos documentos pueden contener información histórica: verificar el código y el esquema actual antes de tomar un nombre de columna como vigente.

## 3. Cómo arma Visión el Data Transfer

### Encabezado

Las vistas `vw_man_encabezado_*` construyen un documento por modalidad y día. `DocDate`, `TaxDate` y `U_MAN_FECHA_REC` corresponden al día de los movimientos; `TransferDate` suele ser el día siguiente. En las vistas históricas la fecha se calcula como ayer respecto de la ejecución. `TransferSum` suma el importe de las líneas del detalle respectivo. Las vistas usan `DocNum = 1`, `DocType = rAccount`, `U_HBT_Tercero = P800116748`, `Series = 78` y otros valores de configuración contable. El convenio, la cuenta de transferencia, la moneda, la referencia y los comentarios varían según el canal.

| Origen de ejemplo | `TransferAccount` | Convenio | Comentario histórico |
| --- | --- | --- | --- |
| Donaciones PSE / tarjeta / dólar y eventos PSE / tarjeta | `11050513` | `DAV1` | PSE/tarjeta según modalidad; dólar usa `USD` |
| Eventos PDP | `11050512` | `PDP1` | `Pago Eventos - PDP` |
| Eventos Efecty | `11050509` | `EFE1` | `Pago Eventos - Efecty` |
| Eventos Éxito | `11050513` | `OCC1` | Revisar la vista específica |

Estos son **valores históricos de Visión**. El cliente entregará los códigos definitivos de encabezado; hasta entonces se conservan como referencia. `TransferAccount` se define por canal de recaudo, no por tipo de ofrenda.

Orden visible del encabezado: `DocNum`, `DocType`, `DocDate`, `U_HBT_Tercero`, `DocCurrency`, `TaxDate`, `Series`, `TransferAccount`, `TransferDate`, `TransferSum`, `U_MAN_CONVENIO_REC`, `U_MAN_FECHA_REC`, `Reference2`, `JournalRemarks`, `Remarks`.

La segunda fila de la muestra PSE de eventos usa, en el mismo orden, `DocNum`, `DocType`, `DocDate`, `U_HBT_Tercero`, `DocCurr`, `TaxDate`, `Series`, `TransferAccount`, `TransferDate`, `TransferSum`, `U_MAN_CONVENIO_REC`, `U_MAN_FECHA_REC`, `Ref2`, `JrnlMemo`, `Remarks`. Las muestras de tarjeta/PDP incluyen espacios de presentación en algunas celdas de esa fila; validar contra la plantilla aceptada por SAP.

### Detalle

Cada línea apunta al encabezado mediante `ParentKey`; `LineNum` identifica la línea dentro de ese documento. `AccountCode` viene del `codigo_sap` del tipo de ofrenda o de la actividad. `SumPaid` es el importe de la línea. `Decription` es el nombre del tipo o actividad; se respeta esta grafía de la plantilla. `U_HBT_Tercero` representa al pagador/donante con prefijo `C` seguido de su identificación. `ProfitCenter` es la sucursal SAP y `ProfitCenter2` el centro de costo SAP. `U_MAN_TRANSACCION` es la referencia transaccional.

Orden visible del detalle: `ParentKey`, `LineNum`, `AccountCode`, `SumPaid`, `SumPaidFC`, `Decription`, `U_HBT_Tercero`, `U_MAN_LISTADO`, `ProfitCenter`, `ProjectCode`, `ProfitCenter2`, `U_MAN_TRANSACCION`, `U_CODIGO_BARRAS`, `JournalRemarks`, `Comments`.

Segunda fila técnica del detalle en los ejemplos: `docnum`, `linenum`, `acctcode`, `assumapplied`, `appliedfc`, `descrip`, `u_hbt_tercero`, `u_man_listado`, `ocrcode`, `project`, `ocrcode2`, `u_man_transaccion`, `u_codigo_barras`, `JrnlMemo`, `Comments`.

El cliente confirmó que `SumPaidFC`, `U_MAN_LISTADO`, `ProjectCode` y `U_CODIGO_BARRAS` **deben existir, pero siempre van vacíos**. No completar `ProjectCode` con `proyecto_sap` sin una nueva decisión.

En Visión, donaciones PSE salen de `ofrendas` y unen dos fuentes de donante (`asistentes` y `personas_externas`) con `UNION ALL`; filtran `ingresada_por = 3`, `estado_pago_id IN (9,12,3)`, `moneda_id = 1` e `int_id_forma_pago = 29`. En Crecer el flujo de donaciones usa `users` o datos del donante directamente en `ofrendas`; **no se debe copiar ese `UNION ALL` literalmente**. Para eventos PSE, Visión une `pagos → compras → inscripciones → categorias_actividad → actividades`, filtra estado `9`, moneda `1` y forma `29`. Tarjeta usa forma `32`; PDP usa estados `14,19,20` en la vista examinada. Validar el significado de esos IDs en Crecer antes de reutilizarlos.

Las vistas históricas usan comparaciones de fecha del día anterior y algunas condiciones `<=` sobre marcas de tiempo. Para el exportador se acordó estudiar rangos de día completos (`>= fecha` y `< fecha + 1`) para no excluir horas posteriores a medianoche. El encabezado nuevo debe derivar su suma de las **mismas líneas incluidas** en el detalle.

## 4. Comprobaciones hechas con datos de Visión

- Eventos PSE del **2026-11-03**: 3 pagos distintos, 3 líneas, cada una de `$40.000`; encabezado `TransferSum = $120.000`, igual a la suma del detalle. Referencias `306579`, `306600`, `306532` distintas; no se detectó repetición en esa muestra.
- Para **2026-11-01**, la consulta de encabezado devolvió `TransferSum = NULL`: no es una fecha útil para validar movimientos. Un encabezado vacío por sí solo no acredita una transferencia.
- Donaciones PSE del **2026-11-03**: 141 líneas sumaron **$30.682.136**, igual al encabezado. La numeración histórica se reinicia entre las dos ramas de donantes; se observaron `LineNum` repetidos para un mismo `ParentKey`. El futuro archivo consolidado debe asignar numeración única y estable dentro de cada encabezado.
- Una compra/pago de evento puede unirse a varias inscripciones. No asumir que cada `pag.valor` corresponde íntegro a cada inscripción: antes de exportar, revisar la granularidad y prorrateo o importe propio por concepto para evitar multiplicar el total.
- Una referencia transaccional puede estar presente en varias líneas legítimas si una operación contiene varios conceptos; distinguir duplicidad de pago de desglose contable.

## 5. Reglas contables acordadas para Crecer

1. `AccountCode`: `tipo_ofrenda.codigo_sap` para ofrendas; `actividades.codigo_sap` para eventos. **No** se agregarán cuentas SAP a las categorías. Son campos de configuración manual: el formulario de tipos de ofrenda permite editar `codigo_sap` y el de actividades muestra «Cuenta SAP» (`cuentaSAP`). Visión usa esas mismas fuentes en sus vistas. El borrador alerta si una cuenta no tiene los ocho dígitos observados en los ejemplos de Visión, sin sustituirla.
2. **Regla más reciente del cliente:** `ProfitCenter` sale de `destinatarios.sucursal_sap`, tanto para ofrendas como para pagos de actividades. En ofrendas se sigue `ofrendas.destinatario_id`; en actividades, `compras.destinatario_id`. No usar `actividades.sucursal_sap` como sustituto en el borrador.
3. **Regla más reciente del cliente:** `ProfitCenter2` sale de `destinatarios.centro_costo_sap` con el mismo destinatario usado para `ProfitCenter`. Visión a veces usaba `actividades.centro_costo_sap` o `categorias_actividad.centro_costo_sap`; esa regla histórica queda desplazada para Crecer. No se acordó agregar cuentas a categorías.
4. Los códigos de encabezado definitivos siguen pendientes del cliente. No sustituirlos de manera implícita durante el desarrollo.
5. Las cuatro columnas vacías citadas arriba permanecen en cada línea.
6. La selección de estado aprobado, canal, moneda y fecha se hará con los datos reales de Crecer; no trasplantar IDs de Visión sin comprobar equivalencias.
7. `U_MAN_TRANSACCION` para PSE conserva la referencia guardada, siguiendo a Visión: `pagos.referencia_pago` o `ofrendas.referencia_donacion`. El callback de Crecer guarda en ellas `int_n_pago`/pedido para pagos y `str_ticketID`/`int_n_pago` para ofrendas. Las ofrendas de Crecer se consideran PSE en este borrador cuando el código de forma está vacío, según lo confirmado por el cliente. Para efectivo de actividades se usa `pagos.id` como identificador interno. Otros métodos sin referencia todavía requieren definición.

## 6. Catálogos y relaciones: estado alcanzado

### Destinatarios y sedes

- Se compararon catálogos y códigos SAP de Visión y Crecer. Los IDs/nombres de sede coinciden en muchos casos, pero el significado/nombre de `tipo_sedes` no es idéntico. La sucursal SAP y el centro de costo pertenecen al destinatario; la relación con sede no reemplaza la selección contable.
- En `redil_central.crecer_2025` se sincronizaron los destinatarios de Visión: **105 de Visión más el destinatario Kennedy II de Crecer, total 106**. Se corrigieron espacios de digitación. La compra existente ID `244` se asignó al destinatario que correspondía (ID `28`, EMISORA Ciénaga), sin eliminarla.
- Villavicencio **sí debe existir como destinatario**, aunque no tenga sede en Crecer. Kennedy II también queda como destinatario sin sede. Se dejó Villavicencio en el ID `87` (`INN051` / `MNO10001`) y Kennedy II en el ID `497` (`INC001` / `MNO10001`). Se normalizó Sabana, ID `98`, a `INB016`.
- La asignación de sucursal a eventos y puntos de pago debe priorizar la configuración de la actividad o punto, incluso cuando hay destinatario asociado.

### Tipos de ofrenda

En `crecer_2025.tipo_ofrenda` (singular) quedaron los **16 tipos de Visión** con sus IDs y códigos, más **17 Acción de gracias** y **18 Especial de amor**. Las cuentas SAP de 17 y 18 quedan **pendientes de confirmación**, actualmente `NULL`; no inventarlas. No se agregaron destinatarios para 17 y 18 sin una equivalencia confirmada.

| ID | Tipo | `codigo_sap` |
| ---: | --- | --- |
| 1 | Diezmo | `41709501` |
| 2 | Ofrenda | `41709502` |
| 3 | Pactos | `41709502` |
| 4 | Primicia | `41709517` |
| 5 | Pro-templo | `41709504` |
| 6 | Otro | `41709502` |
| 7 | Ofrenda Adultos | `41709509` |
| 8 | Ofrenda Planeación | `41709509` |
| 9 | Ofrenda Niños | `41709510` |
| 10 | Emisora/ Radio lluvia | `41709503` |
| 11 | Programa de TV | `41709505` |
| 12 | Campañas | `41709507` |
| 13 | Misiones | `41709508` |
| 14 | Ayuda social | `41709521` |
| 15 | Escuelas Biblicas (SEM) | `41709511` |
| 16 | Protemplo | `41709504` |
| 17 | Acción de gracias | pendiente (`NULL`) |
| 18 | Especial de amor | pendiente (`NULL`) |

- Se creó la pivote que faltaba `crecer_2025.destinatario_tipo_ofrenda` y se cargaron **304 pares únicos** de la relación de Visión. La migración local correspondiente es `database/migrations/tenant/2026_11_05_120000_create_destinatario_tipo_ofrenda_table.php`.
- Se conservaron y reasignaron **18 relaciones con reuniones** y **64 con tipos de grupo**, con mapeo del catálogo anterior: `1→1` Diezmo, `2→17` Acción de gracias, `3→13` Misiones, `4→18` Especial de amor, `5→7` Adultos, `6→9` Niños. Las ofrendas Adultos y Niños quedaron obligatorias para grupos. El usuario indicó que los movimientos de `ofrendas` e `ingresos` existentes eran ejemplos, por lo que no condicionaban el reemplazo de catálogos.
- El SQL de carga y comprobación se conserva en `storage/app/private/tipos-ofrenda-20261105/carga.sql`. Tras ejecutar la transacción se compararon los conjuntos y conteos con lo esperado. No usar ese script como seeder automático sin revisar su alcance.

### Columna de destinatario en ofrendas

- En Crecer, `ofrendas.destinatario` se renombró a **`ofrendas.destinatario_id`** mediante migración tenant `database/migrations/tenant/2026_11_05_191923_rename_destinatario_to_destinatario_id_on_ofrendas_table.php`. La migración histórica de creación no se reescribió.
- El cambio se aplicó también en `redil_central.crecer_2025`. La comparación de los 43 registros por ID confirmó conservación exacta de los valores (en ese momento, todos `NULL`), tipo `integer` y nulabilidad; se registró la migración en la tabla del tenant.
- Referencias locales actualizadas: `app/Models/Ofrenda.php` (`destinatarioRelacion()`), `app/Livewire/Ofrendas/DonacionesOnline.php` (creación) y `app/Services/ZonaPagosOfrendaService.php` (`str_opcional3`). `tests/Feature/DonacionesOnlineTest.php` comprueba persistencia y payload. Pasaron 6 pruebas, 59 aserciones, con PHP 8.2; se probó también subir/bajar el renombrado conservando `NULL` y un ID poblado en SQLite.
- El código de aplicación local aún **no se desplegó** a la instalación remota observada. Al desplegarlo, coordinar la versión de aplicación con el esquema ya renombrado.

## 7. Diseño pendiente del generador

1. Inspeccionar el esquema y el código **actuales** de `crecer_2025`: `ofrendas`, `pagos`, `compras`, inscripciones/conceptos, actividades, destinatarios, puntos de pago, estados y medios de pago. Definir equivalencias de canales y qué movimientos se consideran finalizados.
2. Acordar la clave de agrupación del encabezado consolidado: día, moneda, cuenta de transferencia, convenio y cualquier otra dimensión que SAP exija. Si hay varias cuentas/convenios, un solo archivo de encabezado puede contener varios registros y el único archivo de detalle debe enlazar cada línea por `ParentKey`/`DocNum`. Validar la semántica exacta de `DocNum` con una importación de prueba.
3. Resolver la granularidad de líneas de compras con varias inscripciones y evitar duplicaciones por joins. Cada pago debe aportar exactamente su importe total al conjunto de líneas, salvo reglas expresas de reembolsos o parciales.
4. Definir la prioridad precisa de códigos SAP para cada familia de movimiento y canal, con validaciones de `AccountCode`, `ProfitCenter`, `ProfitCenter2`, identificación y referencia. Separar faltantes de configuración de movimientos exportables; no generar archivos contablemente incompletos.
5. Generar ambos archivos desde un mismo conjunto congelado de movimientos, con orden determinista, número de línea único por documento y totales que cuadren por documento y en global. No crear encabezados vacíos.
6. Preservar las dos filas de encabezados de SAP y el orden/formato de columnas de las muestras. Confirmar codificación, separador, decimales, fechas, valores vacíos y nombre de archivos mediante importación de prueba.
7. Probar con casos reales de PSE, tarjeta, PDP, donaciones registradas e independientes, varios conceptos por pago, más de una cuenta/convenio, fechas sin datos y pagos rechazados o pendientes. Comparar conteos, referencias y suma del detalle contra cada encabezado.
8. Recibir del cliente las cuentas SAP de tipos 17 y 18 y los códigos definitivos del encabezado. Decidir la interfaz/descarga y el control para evitar exportar o cargar dos veces el mismo movimiento.

## 8. Precauciones de continuidad

- La conexión local predeterminada del repositorio usa PostgreSQL **`m`**, donde están `cuenta-inicial.localhost` y `cuenta-inicial-visual.localhost` entre otros tenants de ensayo. La **copia local de Crecer** está en la base independiente `redil_laboratorio_20261104`, tenant `crecer_laboratorio`, esquema `crecer_2025`, dominio `crecer-pruebas.localhost`; esta base contiene también `cuenta_inicial_laboratorio`. El 2026-11-06 se aplicó allí únicamente la migración del permiso `finanzas.consultar_transacciones`, asignado al rol `Super Administrador`, y se inició un servidor temporal en el puerto 8001 con `DB_DATABASE=redil_laboratorio_20261104`. La base remota examinada es `redil_central`, esquema `crecer_2025`. No confundir los entornos.
- El repositorio tiene muchos cambios preexistentes ajenos a este trabajo. Revisar el estado antes de editar, desplegar o hacer commit; no arrastrar esos cambios por accidente.
- Evitar incluir datos personales de los movimientos, claves de ZonaPagos o credenciales de conexión en documentación, pruebas o archivos exportados de ejemplo.
- El formato de Visión es evidencia de compatibilidad, no especificación de la nueva estructura de Crecer. Confirmar cada relación en el esquema vigente.
