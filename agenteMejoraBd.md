# agenteMejoraBd — mejora de persistencia y consultas

Fecha de inicio: 2026-10-28. **Estado actualizado: DESPLEGADO EN EC2 el 2026-10-29**, con Crecer nuevamente disponible y HTTP 200 en ambos tenants. Se activaron exclusivamente los 30 archivos del paquete y se confirmó la limpieza de **283 registros históricos / 91 actualizaciones**. La operación nueva matrícula 143 → pago 209 → compra 244 se conservó pendiente. **42 pruebas / 205 aserciones** aprobadas; auditoría productiva sin incidencias en su alcance, respaldo definitivo descargado y restaurado correctamente en PostgreSQL 11.21 local. cPanel y los puntos 4/9 quedaron excluidos. Ver «Resultado confirmado del despliegue» al final; las secciones anteriores conservan la historia, incluidos cuatro cortes abortados con rollback y reapertura.

## Autorización y alcance

El responsable autorizó implementar las recomendaciones del diagnóstico, crear este documento, respaldar la base y probar en el tenant `migracion`, o preparar una copia de `crecer` en local. En la instrucción más reciente autorizó también llevar **solo este lote** a producción si la revisión y las comprobaciones permiten hacerlo, sin solicitar nuevamente una aprobación de negocio. Esta autorización sustituye las restricciones anteriores de no desplegar; no amplía el alcance ni elimina los requisitos técnicos de respaldo, compatibilidad y recuperación.

Se excluyen los puntos **4 (jerarquía ministerial)** y **9 (optimización de megainformes)** del diagnóstico original. No modificar los recorridos ministeriales, su sincronizador, scheduler ni la estrategia de agregación de MegaInformeService. Los índices de reportes y las restricciones de relaciones simples siguen dentro del alcance; no se rediseña el grafo ministerial.

Se permite preparar/publicar/desplegar el lote delimitado siguiendo el circuito del proyecto cuando supere sus condiciones técnicas. Continúan excluidos seeders generales, otros tenants o módulos sin un plan compatible, cambios ajenos y actualizaciones implícitas de dependencias. El despliegue autorizado quedó confirmado en la continuación del 2026-10-29, documentada al final.

**Excepción expresa para esta entrega:** «no hagas pruebas en cpanel necesito directo al ec2». Se omite la etapa cPanel de `ARCHITECTURE.md` y `agenteAwsGit.md`; no es un requisito pendiente ni debe volver a solicitarse. Continúan el aislamiento local, la revisión del paquete y las comprobaciones de EC2. La autorización de despliegue sigue condicionada a que las verificaciones pasen.

## Diagnóstico de referencia

Barrido estático de 446 migraciones y 296 modelos, con revisión detallada de consumidores financieros y de reportes. Las migraciones no demuestran el esquema instalado. Debe cotejarse el catálogo real antes de construir restricciones o transformar datos.

1. `matriculas.referencia_pago` mezcla IDs de pagos y compras. Definir conexiones explícitas, conservar el dato legacy y conciliar ambigüedades sin adivinarlas.
2. Los estados de compra y matrícula difieren entre carrito, taquilla y pasarela. Unificar semántica y transiciones sin reinterpretar automáticamente estados históricos ambiguos.
3. Los totales de pagos y compras hidratan todos los registros y relaciones. Sustituir por agregaciones SQL por moneda que conserven los filtros.
4. Jerarquía ministerial: **excluida**.
5. Revisar índices de reportes, asistencias, pagos, compras, inscripciones y ofrendas contra consultas y catálogo real.
6. Agregar integridad referencial y unicidad solo después de inventariar huérfanos, duplicados y valores centinela. No borrar registros para conseguir que una restricción pase.
7. Evaluar indexación de pertenencia histórica en `reporte_grupos.ids_grupos_ascendentes`, conservando su semántica histórica.
8. Revisar precisión decimal, atomicidad e idempotencia de cobros, abonos, caja y aprobación de ofrendas.
9. Megainformes: **excluidos**.
10. Resolver discrepancias modelo/migración, especialmente referencia de calificador y estado de matrícula. No inventar columnas para satisfacer una relación sin verificar su significado.

## Orden de ejecución

| Etapa | Entregable | Estado |
|---|---|---|
| 0 | Identidad de entornos, respaldo verificable y restauración aislada | Completada |
| 1 | Relaciones y estados financieros; operaciones atómicas e idempotentes | Implementado; tras depuración quedan 42 matrículas conciliadas y 42 pagos finalizados, conservando bajas históricas |
| 2 | Totales SQL con pruebas de filtros y monedas | Implementado y probado |
| 3 | Índices seleccionados con catálogo y planes | Aplicados en ensayo; no se acredita aceleración con este volumen |
| 4 | Restricciones compatibles con datos existentes y diagnóstico de excepciones | Aplicadas y validadas; cero huérfanos en las relaciones auditadas del lote |
| 5 | Índice histórico JSON y coherencia de modelos | Implementado y probado |
| 6 | Pruebas PostgreSQL, migración repetible y plan para Crecer | 24 pruebas aprobadas; producción pendiente |

## Entornos y aislamiento

- Local: `/Users/m/Desktop/REDIL-CLOUD`. `.env` apunta a PostgreSQL local, base `redil2024_db`; el 28 de octubre esa base no existe. El servidor local sí responde y contiene `postgres` y `m`.
- Documentación vigente de AWS: instancia EC2 privada `Private-Crecer`, acceso mediante bastión, aplicación `/var/www/html/redil-cloud`, base RDS `redil_central`. Revalidar antes de operar.
- Según el registro del 16 de octubre, `crecer` usa `crecer_2025` y `migracion` usa `migracion_2025`, con credenciales tenant restringidas para este último. No asumir que la copia esté actualizada.
- `migracion` y `crecer` comparten código en EC2. Una modificación del código común puede afectar producción aunque la prueba use otro tenant. Preferir código y PostgreSQL locales aislados para el primer ensayo.
- Los respaldos se guardarán en rutas privadas, fuera de la raíz pública y de Git. No registrar contraseñas, tokens ni datos personales en este documento.
- Una copia local no ejecutará scheduler, workers ni integraciones reales. Correo y notificaciones de pruebas usarán transportes aislados; no procesar trabajos clonados ni iniciar cobros.

## Respaldo y prueba de recuperación

1. Verificar identidad del host, base, esquema y tenant.
2. Crear un dump consistente con `pg_dump`, conservando el original sin transformaciones.
3. Registrar fecha, versión del motor/herramientas, tamaño, SHA-256 y alcance del respaldo.
4. Validar el índice del archivo mediante `pg_restore --list`.
5. Restaurar en una base local nueva, sin reemplazar bases o esquemas existentes.
6. Comparar tablas, secuencias y conteos con una instantánea consistente cuando sea posible. Comprobar ausencia de conexiones a producción en el entorno de ensayo.
7. Ensayar únicamente las migraciones de este lote; no ejecutar indiscriminadamente migraciones pendientes antiguas.

Un listado válido de `pg_restore` no acredita por sí solo una restauración exitosa. No marcar esta etapa completa hasta recuperar y verificar la copia.

## Criterios de aceptación

- Una matrícula no se resuelve por coincidencia accidental de IDs entre compras y pagos.
- Un pago rechazado no elimina matrículas ajenas a su compra.
- Estados coherentes entre taquilla, carrito y callback; registros legacy ambiguos identificados sin reinterpretación silenciosa.
- Callbacks repetidos y concurrencia no duplican efectos ni dejan estados parciales.
- Acumulados de caja y saldos se actualizan bajo control de concurrencia.
- Totales paginados coinciden con sumas SQL por moneda y filtros; no hidratan todas las relaciones.
- No se suman monedas distintas como si fueran equivalentes.
- Los índices no duplican los existentes y tienen evidencia de uso o una justificación de integridad.
- Restricciones sin pérdida de datos; no se usan borrados masivos ni cascadas financieras indiscriminadas.
- Usuarios, roles, permisos y relaciones ajenas al lote se conservan.
- Pruebas de integración sobre PostgreSQL aislado y comprobación de una segunda ejecución del proceso.
- No hay cambios en los puntos 4 y 9 excluidos; cualquier escritura en `crecer` debe pertenecer al paquete validado y cumplir las condiciones de promoción.

## Evidencia y pendientes

- Boost devuelve `Invalid JSON output from tool process: Syntax error`; documentación y comandos deben contrastarse mediante herramientas alternativas mientras persista.
- Versiones detectadas en el lock: Laravel 12.53.0, Livewire 3.7.11 y Stancl Tenancy 3.9.1. PHP local: 8.5.11. `pg_dump`/`pg_restore` locales: 15.19. Verificar compatibilidad con el motor origen y PHP de producción.
- Hay numerosos cambios previos del responsable en el árbol de trabajo. Preservarlos y separar la evidencia de este lote.
- Respaldo, restauración, implementación y pruebas locales completados. Producción sin migraciones ni despliegues. Hay conciliaciones obligatorias pendientes antes de promover.

## Respaldo realizado y entornos comprobados

- Instantánea consistente: **2026-10-28 16:28:05 UTC / 11:28:05 Colombia**. Origen PostgreSQL **11.21**, base `redil_central`, 174 MB. Dump completo de `public`, `crecer_2025` y `migracion_2025`, sin roles globales del clúster.
- AWS: EC2 privada `i-09aeda49745811014`, aplicación `/var/www/html/redil-cloud`; bastión `i-0b25782401823cef6`. Infraestructura verificada EC2, no ECS. No se desplegó código.
- Respaldo remoto: `/home/ubuntu/redil-deploy-backups/mejora-bd-20261028-162805/redil_central.dump`.
- Respaldo local: `storage/app/private/mejora-bd-20261028/redil_central.dump`. Directorio privado, ignorado por Git; no compartir su contenido porque contiene datos reales.
- Tamaño: **19.403.264 bytes**. SHA-256: `3a81a8280742a4c1ac06a8f7481402d3945cab58f203d328e2bdd2e0326d2aa5`. Coincide entre remoto y local.
- `manifest.json` contiene conteos de las tablas obtenidos usando la misma instantánea de `pg_dump`. Se comprobó el índice con `pg_restore --list`.
- Referencia restaurada e intacta: base local **`redil_mejora_bd_20261028`**, PostgreSQL **18.6**. Conteos de las **836 tablas coinciden**, sin discrepancias. Evidencia privada `local-restore-verification.json`.
- Ensayo separado: base **`redil_mejora_bd_ensayo_20261028`**, esquema **`migracion_2025`**, restaurado desde las **413 tablas de Crecer** de esa instantánea. No se utiliza el tenant remoto migracion ni sus credenciales.
- No se arrancaron colas, scheduler ni integraciones del clon. `.env` permanece sin cambios. PHP de ejecución: `/opt/homebrew/opt/php@8.2/bin/php` (8.2.34).
- Diferencia de motor pendiente para promoción: producción 11.21 y ensayo 18.6. Sintaxis del lote compatible con 11, pero se requiere ensayo de compatibilidad de motor antes de producción.

## Hallazgos iniciales de datos históricos, antes de conciliar

- **80 matrículas**: 64 tienen referencia legacy y 16 no tienen referencia. De las 64: **45** coinciden simultáneamente con un ID de pago y de compra; **2** solo con pago; **10** solo con compra; **7** no coinciden. Se corrigió el conteo inicial de 23 sin coincidencia, que incluía las 16 referencias nulas. Una coincidencia no prueba la relación de negocio: la primera fase no rellenó enlaces. La conciliación posterior exigió evidencia adicional y se describe más adelante.
- 54 pagos tienen un estado cuyo tipo de pago no coincide con el tipo del registro. No sustituir masivamente el estado sin conciliar el comprobante.
- La primera migración local detectó restricciones históricas pendientes de validar en `pagos.compra_id`, `pagos.registro_caja_id`, `reporte_grupos.grupo_id`, `integrantes_grupo.grupo_id`, `encargados_grupo.grupo_id` e `ingresos.ofrenda_id`. Se conservan los datos; las FK `NOT VALID` sí protegen las nuevas escrituras.
- No se encontraron pares duplicados en asistencia, vínculos de ofrenda, integrantes ni encargados en la instantánea.
- Las columnas nuevas de matrícula quedan nulas para los registros legacy no conciliados. El código no vuelve a inferir relaciones por números coincidentes. Esta conciliación es un requisito para promover el lote a Crecer.


## Implementación entregada

La migración del lote es `database/migrations/tenant/2026_10_28_113027_add_explicit_financial_relations_and_indexes.php`. No modifica migraciones antiguas ni ejecuta pendientes ajenas.

- **Relaciones financieras:** `Matricula.compra_id` y `pago_id`, ambas opcionales para conservar históricos. FK compuesta impide vincular un pago de otra compra; un `pago_id` exige `compra_id`. Carrito, taquilla, comprobantes y selección de destinatario usan las relaciones nuevas. `referencia_pago` se conserva como evidencia legacy, no como clave relacional.
- **Estados:** `Compra` tiene semántica comercial propia (1 pendiente, 2 anulada, 3 pagada, 4 rechazada, 5 pendiente en pasarela). Informes y exportación dejan de interpretar esos números como IDs del catálogo de métodos de pago. La solicitud administrativa de anulación se almacena en `anulacion_solicitada`; las solicitudes antiguas con marcador explícito en el carrito se reconocen por compatibilidad.
- **Confirmación financiera:** callback, sonda y consulta de estado usan `EstadoFinancieroService`. Compra y pago se bloquean dentro de una transacción; un rechazo tardío no revierte un pago ya aprobado. Repetir un estado aprobado repara los efectos asociados. La compra solo se paga al completar su importe con pagos aprobados, no anulados y en la misma moneda.
- **Limpieza:** entrar al carrito ya no elimina todas las matrículas pendientes del usuario. La sonda solo limpia reservas pendientes vinculadas explícitamente a un pago fallido y sin otros intentos pendientes/aprobados de esa compra. Las matrículas legacy sin conciliar se conservan. La eliminación administrativa existente se envolvió en transacción, corrigió el nombre de tabla y dejó de eliminar todos los carritos del usuario.
- **Taquilla:** `RegistroPagoTaquillaService` bloquea compra y caja, relee el saldo, impide sobrepagos y verifica el límite incluyendo el importe entrante. Resuelve el estado aprobado dentro del método de pago. UUID por operación y unicidad por línea evitan repetir cobros/caja ante reenvíos del mismo formulario. La compra y los cupos tampoco se repiten en ese reenvío. Un formulario nuevo representa una operación nueva.
- **Monedas y precisión:** importes `double` y acumulados de caja pasan a `numeric` sin escala impuesta para conservar los valores históricos. Los nuevos cobros usan aritmética decimal a dos decimales con `brick/math`, ya instalado; no se añadieron dependencias. Una caja con movimientos acumulables en otra moneda exige una caja separada en vez de sumar monedas distintas.
- **Reportes:** `TotalesFinancierosService` obtiene `SUM` y `COUNT` por moneda en SQL, conservando filtros y soft deletes. No carga todos los pagos/compras y sus relaciones para obtener las tarjetas de totales. Los importes efectivamente pagados ya no incluyen intentos pendientes ni se fuerzan artificialmente al valor de la compra.
- **Ofrendas:** aprobación/corrección de reporte, ofrendas e ingresos dentro de una transacción, bloqueando y releyendo el reporte. Repetir la aprobación no duplica filas. Aprobar procesa todas las ofrendas; corregir un reporte con varias monedas se detiene para evitar aplicar un formulario que no distingue monedas.
- **Modelos:** `AlumnoRespuestaItem` usa `calificador_user_id -> users`. Se retiró `ReporteReunion.tipoOfrenda`, que apuntaba a una columna inexistente y no tenía consumidores; los tipos se consultan mediante `ofrendas.tipoOfrenda`. Se agregó el campo de estado financiero opcional que esperaba `Matricula`; no se editó MegaInformeService.

### Índices y restricciones

Se crearon **27 índices con prefijo `mbd_`** en el ensayo, contando los que respaldan unicidad y claves compuestas. Cubren reporte/grupo/fecha, reporte/sede/fecha, asistencia en ambos sentidos, compra/estado del pago, caja/fecha, estado/tipo, actividad/fecha y comprador/fecha, inscripciones por compra, ofrendas por dador/tipo/fecha, relaciones de ofrenda e ingreso, relaciones explícitas de matrícula y claves de operación.

El índice GIN usa la expresión `ids_grupos_ascendentes::jsonb` con `jsonb_path_ops`, compatible con el predicado de contención que genera Laravel. La columna JSON original y su contenido histórico no se reescriben.

Se evita repetir un índice de consulta si un índice existente tiene el mismo prefijo de columnas. Las nuevas restricciones únicas de integrantes/encargados dan una garantía adicional respecto a los índices no únicos anteriores; estos últimos se conservan para no intervenir el lote ministerial excluido. Su posible redundancia queda para el análisis independiente del punto 4.

Las FK usan `RESTRICT`, sin cascadas financieras. Se validaron las relaciones limpias. Inicialmente quedaron **7 restricciones `NOT VALID`**: seis con huérfanos y una compuesta de estado/tipo con 54 incompatibilidades. Tras la conciliación local quedan **6**, con una incompatibilidad de estado/tipo. `NOT VALID` conserva los históricos pero sí verifica las nuevas escrituras. No se borraron filas para que pasaran las restricciones. La tabla siguiente conserva el inventario inicial.

| Relación con huérfanos | Filas |
|---|---:|
| pagos.compra_id | 1 |
| pagos.registro_caja_id | 1 |
| reporte_grupos.grupo_id | 5 |
| integrantes_grupo.grupo_id | 1 |
| encargados_grupo.grupo_id | 1 |
| ingresos.ofrenda_id | 1 |

### Evidencia de pruebas

- **24 pruebas PHPUnit / 107 aserciones aprobadas** sobre PostgreSQL local 18.6. Archivo: `tests/Feature/MejoraBdFinanzasTest.php`.
- Cobertura: callback repetido, rechazo tardío, reparación de efectos incompletos, abonos y saldo, aislamiento de matrículas, intento pendiente/borrador, moneda y método incorrectos, reversión por fallo en inscripciones, totales/filtros/soft deletes, centavos, idempotencia de caja, sobrepago, FK compuestas, duplicados, JSON, repetición de migración, estado comercial, bloqueo entre dos conexiones y reversión de aprobación de ofrendas.
- Los tests crean y eliminan únicamente esquemas aleatorios `mbd_test_*` en la base de ensayo. Requieren `MEJORA_BD_TEST_DATABASE=redil_mejora_bd_ensayo_20261028` y host local. No usan `migrate:fresh`, servicios externos, correos reales ni tenants productivos.
- Se ejecutó Pint con `--dirty --format agent` limitado a los archivos del lote. **29 archivos PHP** pasaron revisión de sintaxis. Se preservaron los cambios previos del responsable.
- La migración se ejecutó varias veces en el esquema real restaurado sin duplicar índices o restricciones y también en esquemas de prueba nuevos.
- **413 tablas comparadas** entre referencia y ensayo: conteos y huellas de filas coinciden tras normalizar a `numeric` los campos monetarios y excluir las columnas agregadas. Evidencia privada: `comparacion-datos-ensayo.json`. No se perdieron datos originales.
- Se guardaron `EXPLAIN (ANALYZE, BUFFERS)` en `planes-ensayo.json`. En esta muestra pequeña, PostgreSQL eligió recorridos secuenciales (aproximadamente 0,02–0,08 ms en esas ejecuciones). Esto no acredita aceleración por los índices ni sustituye mediciones con la carga productiva. No se forzó `enable_seqscan=off`.
- El usuario eligió mantener las pruebas específicas; no se ejecutó la suite completa.

### Auditoría inicial y criterio de promoción

`php artisan bd:auditar-mejoras --tenant=<tenant> --json` es una auditoría de lectura para un tenant concreto **después de aplicar el esquema del lote**. No recorre todos los tenants. Su salida usa código 1 mientras existan bloqueos de promoción; no significa que la migración haya fallado.

Antes de conciliar, la auditoría señaló los siguientes pendientes. Sus archivos originales se preservaron en `conciliacion-local/antes-auditoria-ensayo.json` y `antes-conciliacion-pendiente.json`; los archivos de la carpeta principal ya reflejan la auditoría posterior. El indicador `apto_para_promover` sigue siendo `false`.

1. Resolver las 64 referencias legacy y determinar si las 16 matrículas sin referencia eran gratuitas/manuales o requieren enlace. No usar solo igualdad de ID, nombre o importe como prueba.
2. Conciliar los 54 estados/tipos incompatibles con el catálogo y comprobante de cada cobro.
3. Resolver los 10 vínculos huérfanos inventariados. Si faltan padres históricos, decidir su recuperación o representación explícita, conservando trazabilidad.
4. Validar las siete restricciones tras la conciliación y repetir la auditoría.

Las matrículas legacy sin enlace dejarán de aparecer a través de la relación de compra/pago hasta conciliarlas; por eso este lote **no debe desplegarse a Crecer todavía**. Tampoco se restauran automáticamente cupos de una matrícula eliminada si llega una aprobación bancaria posterior: ese caso requiere conciliación académica y financiera, no recrear un cupo a ciegas.

## Conciliación local ejecutada — 2026-10-28

Autorización expresa: continuar matrículas, estados de pago y huérfanos en la copia local, sin tocar producción ni borrar datos. Destino exclusivo: `127.0.0.1:5432`, base `redil_mejora_bd_ensayo_20261028`, esquema `migracion_2025`. No se conectó a AWS ni a producción durante esta conciliación. La base de referencia `redil_mejora_bd_20261028` y `.env` se conservaron.

### Resultado y reglas aplicadas

| Comprobación | Antes | Después |
|---|---:|---:|
| Matrículas con compra y pago explícitos | 0 | 56 de 80 |
| Matrículas activas sin enlace | 43 | 0 |
| Matrículas históricas sin enlace, ya eliminadas lógicamente | 37 | 24 |
| Matrículas con `estado_pago_matricula = pagada` | 0 | 39 |
| Pagos con estado de otro método | 54 | 1 |
| Vínculos huérfanos inventariados | 10 | 9 |
| Restricciones pendientes de validar | 7 | 6 |

- **56 enlaces:** se exigió una única compra candidata respaldada por el alumno, período, materia del horario, importe, instante exacto de creación y una inscripción o carrito independiente. Además, un único pago de esa compra debía coincidir en fecha, importe, moneda y método. Si había carrito, debía señalar ese mismo pago. Se conservaron `referencia_pago`, importes, fechas y marcas de eliminación.
- **53 estados de taquilla:** el código anterior guardaba el ID fijo `3`, final de Grupo Éxito, también para otros métodos. Se corrigieron 34 pagos de efectivo al estado `14`, 3 de tarjeta de crédito al `19` y 16 de débito al `20`. Los tres destinos son estados finales equivalentes de su propio método. Esto corrige la clasificación histórica; no acredita una verificación bancaria nueva. Incluye históricos eliminados, sin restaurarlos.
- **39 matrículas pagadas:** ya tenían registrado el importe total y un pago aprobado, vigente y no anulado. Solo se cambió `pendiente` a `pagada` cuando no había otra matrícula activa del alumno en el mismo período y horario. Las tres matrículas repetidas y la reserva rechazada se conservaron pendientes para revisión.
- **Pago 1, caja:** el `0` coincide con el centinela documentado en `PagoSeeder` para un pago por Internet sin caja. Se normalizó a `NULL`, conservando el `0` original en la bitácora. Se validó `mbd_pagos_registro_caja_id_fk`. Su estado de pago incompatible no se modificó.
- **Sin reconstrucciones supuestas:** los padres ausentes, matrículas sin comprobante y posibles cobros duplicados se conservaron. No se insertaron padres ficticios, borraron filas, restauraron matrículas, procesaron devoluciones ni modificaron las jerarquías excluidas.

### Casos presentados al responsable antes de la depuración

Este inventario corresponde al cierre de la primera conciliación. Las decisiones posteriores del responsable y los casos resueltos se registran en «Depuración autorizada de pruebas».

Los IDs siguientes pertenecen a la instantánea local; deben cotejarse de nuevo antes de cualquier operación futura en producción. No se incluyen nombres ni datos de contacto.

| Prioridad | Registros concretos | Decisión o evidencia necesaria |
|---|---|---|
| Alta | Matrículas **62, 63 y 64**; compras/pagos **135, 136 y 137** | Mismo alumno, período y horario, tres matrículas activas y tres cobros registrados de 30.000 cada uno. Confirmar cuántos cobros ocurrieron y cuál matrícula debe mantenerse; decidir traslado o devolución si procede. Enlaces conciliados, sin fusionar ni borrar. |
| Alta | Matrícula **39 → compra 112 / pago 112**; **66 → 139 / 139**; **101 → 200 / 167** | Matrículas ya eliminadas lógicamente con pagos aprobados no eliminados. Confirmar si hubo devolución, traslado o si corresponde recuperar el cupo. No se restauraron automáticamente. |
| Alta | Matrícula **142 → compra 243 / pago 208** | Matrícula activa con pago rechazado. Confirmar si conserva la reserva, si existe otro comprobante o si procede gestionar otro intento/cancelación administrativa. |
| Media | **Pago 1** | Coincide con un registro de ejemplo de `PagoSeeder`, pero figura Internet con estado final de Grupo Éxito. Confirmar si es un ejemplo o un movimiento real; no hay evidencia de pasarela para asignar aprobación o rechazo. |
| Media | **Pago 6**, compra ausente **6**, matrícula histórica **20** | Falta la compra padre. Buscar comprobante o respaldo histórico; no crear una compra solo para satisfacer la FK. La matrícula permanece sin enlace. |
| Media | Grupo ausente **2**; reportes **7, 8, 9, 10 y 11**; fila de integrante **5** | Confirmar la identidad del grupo y si corresponde recuperarlo como histórico. Los reportes no tienen un snapshot útil para reconstruirlo. |
| Media | Grupo ausente **28**; fila de encargado **34** | Confirmar grupo histórico o reasignación correcta del encargado. No se alteró la estructura ministerial. |
| Media | **Ingreso 2 → ofrenda ausente 2** | Coincide con `IngresoSeeder` y tiene simultáneamente indicadores manual/reunión. Confirmar si es un ejemplo, un ingreso manual o si falta recuperar la ofrenda. |
| Histórica | Matrículas **19, 21, 22, 23, 24, 25 y 26** | Ya eliminadas; referencias **5, 7, 8, 20, 21, 22 y 100**, respectivamente, sin compra ni pago verificables. Aportar comprobantes o confirmar su tratamiento histórico. |
| Histórica | Matrículas **1–15 y 34** | Ya eliminadas; sin referencia financiera. Confirmar si eran gratuitas/manuales o si existe comprobante externo. No asignar pagos por semejanza de nombres o cantidades. |

Las **24 matrículas que siguen sin enlace están todas eliminadas lógicamente desde antes del trabajo**: 16 sin referencia, 7 con referencia ausente y la matrícula 20 con compra padre faltante. Las **43 activas están enlazadas**, pero 4 conservan decisiones pendientes (62, 63, 64 y 142). El contador `sin_conciliar: 8` de la auditoría solo cuenta las que tienen referencia; no incluye las 16 referencias nulas.

### Respaldo y verificación de la conciliación

- Respaldo adicional anterior a los ajustes: `storage/app/private/mejora-bd-20261028/conciliacion-local/antes-conciliacion-pg18.dump`, **10.232.488 bytes**, generado con PostgreSQL 18.6 el 28 de octubre a las 12:47 Colombia. SHA-256: `d01f8edf6821d395a6624187748091245c76d75d3bfbce24cb75e52d963fc138`. Índice verificado con `pg_restore --list`; este respaldo adicional no se restauró de nuevo. La restauración completa original sí fue comprobada en la fase anterior.
- Se verificó que la evidencia actual coincidiera con la empleada para formular el plan. Se simuló la transacción completa con **ROLLBACK**, comprobando condiciones previas y huellas de las 413 tablas. Después se aplicó la misma operación con **COMMIT** y se repitió la verificación en una conexión de solo lectura.
- **110 filas actualizadas:** 56 matrículas y 54 pagos, estos últimos 53 por estado y 1 por centinela de caja. **413 tablas / 278.543 filas conservadas**. Las huellas de todas las tablas coinciden exactamente con el resultado previsto: ninguna columna fuera del plan cambió, incluidos importes, fechas, referencias originales y `deleted_at`. Cero enlaces nuevos inconsistentes entre alumno, compra, pago y estado.
- Evidencia privada, ignorada por Git: `plan-conciliacion.json`, `bitacora-dry-run.json`, `bitacora-apply.json` (filas completas antes/después), `huellas-antes.json`, `verificacion-final.json`, `validacion-negocio.json` y SQL ejecutado. No compartir estas bitácoras sin depurar sus datos personales. El ejecutor rechaza reutilizar una ejecución registrada y aborta ante cambios en la instantánea; no es un script para producción.
- Auditoría posterior: **1 estado incompatible, 9 vínculos huérfanos, 6 restricciones sin validar**, sin duplicados en los pares auditados de asistencia/ofrendas. `apto_para_promover: false`. Las decisiones de la tabla anterior siguen abiertas.
- En esta continuación no se modificó código PHP ni se ejecutó la suite completa. Se conserva la validación previa de 24 pruebas / 107 aserciones; los cambios de datos se validaron con simulación, condiciones por fila y comparación integral de huellas. No hubo commits, push ni despliegue.

## Depuración autorizada de pruebas — 2026-10-28

El responsable confirmó que Finanzas verificó los pagos de punto de pago de «SEMESTRE 2 PILOTO ESPECIALIZACION», pidió conservar únicamente el cobro de las **09:01:45** del caso duplicado y autorizó retirar pagos de prueba, sus compras y matrículas. Aclaró expresamente: **conservar las inscripciones sin pagos y sus asistencias, y conservar las bajas históricas sin reactivarlas**. Esta autorización de borrado posterior sustituye la prohibición de borrar para esta fase específica y exclusivamente local; no autoriza modificar producción.

### Identidad y selección

- El **período tiene ID 5**, pero la actividad con ese nombre tiene **ID 3**. No se confundió con la actividad 5 («PRUEBA qr 1 gratuito sin registro») ni se incluyó «Evento escuela nueva» (actividad 34) por compartir el período 5.
- Se conservaron los pagos de la actividad 3 con método habilitado para punto de pago, excluyendo explícitamente los pagos 135 y 136. El conjunto resultante tiene 26 pagos en efectivo y 16 con tarjeta débito; todos por 30.000 COP. No hay pagos de crédito en el conjunto conservado.
- En el caso duplicado quedan **matrícula 64, compra 137 y pago 137**, del **2026-08-06 09:01:45**, por **30.000 COP**. Se eliminaron físicamente las matrículas 62/63 y compras/pagos 135/136, junto con sus inscripciones y pivotes. Se conservaron las notas y asistencias compartidas con la matrícula 64.
- Las compras sin pagos y sus inscripciones se conservaron. «Consagracion Del Templo» conserva sus **4.897 inscripciones**. Ningún usuario, grupo, ofrenda, catálogo, actividad o definición de horario fue eliminado.

### Cambios confirmados

| Tabla | Filas eliminadas |
|---|---:|
| pagos | 16 |
| compras | 15 |
| matriculas | 38 |
| inscripciones | 11 |
| actividad_carritos_compra | 3 |
| historial_modificacion_pagos | 6 |
| matricula_horario_materia_periodo | 6 |
| reportes_asistencia_alumnos | 100 |
| alumno_respuesta_items | 75 |
| **Total** | **270** |

Las 100 asistencias académicas y 75 respuestas/notas pertenecían a pares alumno/horario de matrículas retiradas sin ninguna matrícula conservada para ese mismo par. No se eliminaron asistencias de eventos: siguen las **456 filas** de `actividad_asistencias_inscripcion`. Los registros eliminados están recuperables en el respaldo y la bitácora privada, no en las tablas operativas.

Además se actualizaron **12 filas**:

- Compras **2, 3 y 4**: de estado comercial 5 a 3 (pagada), manteniendo su baja histórica.
- Matrículas **16, 17, 18, 39, 64 y 66**: de `pendiente` a `pagada`. Se mantuvieron todas sus marcas de baja; únicamente la 64 está activa entre estos seis casos.
- Disponibilidad de los horarios: **53: 19 → 21**, **67: 47 → 50**, **85: 29 → 30**. Se liberaron exactamente los seis cupos de las matrículas activas retiradas; no se recalcularon bajas anteriores ni se crearon cupos por registros ya eliminados.

Los 42 pagos conservados ya tenían el estado final correcto de su método gracias a la conciliación anterior. Se comprobó esa condición y se conciliaron las compras/matrículas pendientes según la confirmación de Finanzas; no fue necesario volver a escribir los estados de esos pagos. Los importes y fechas de los registros conservados permanecieron intactos.

### Resultado vigente

| Comprobación | Resultado |
|---|---:|
| Pagos conservados, todos finalizados | **42** |
| Pagos vigentes | **39** |
| Total vigente de pagos, COP | **1.170.000** |
| Pagos con baja histórica conservada | **3: IDs 2, 3 y 4** |
| Matrículas conservadas, todas enlazadas y pagadas | **42** |
| Matrículas activas | **37** |
| Matrículas con baja histórica conservada | **5: IDs 16, 17, 18, 39 y 66** |
| Inscripciones conservadas | **4.981** |
| Matrículas activas duplicadas por alumno/período/horario | **0** |
| Estados de pago incompatibles con su método | **0** |
| Pagos sin compra / sin caja válida | **0 / 0** |
| Pivotes sin matrícula / inscripciones sin compra | **0 / 0** |

Las bajas históricas no se reactivaron, como decidió el responsable. Los 90.000 COP de los pagos eliminados lógicamente no se incluyen en el total vigente. Los pagos 1 y 6 y las matrículas de prueba antes pendientes desaparecen del inventario operativo por esta autorización, no por reconstrucción de sus padres ausentes.

Se validaron `mbd_pagos_compra_id_fk` y `mbd_pago_estado_tipo_fk`. La auditoría aún indica `apto_para_promover: false`: quedan **8 vínculos huérfanos y 4 restricciones** de grupos/ofrendas (cinco reportes y un integrante del grupo ausente 2, un encargado del grupo ausente 28 y el ingreso 2 con ofrenda ausente 2). Esta depuración financiera no resuelve esos casos ni interviene la jerarquía ministerial.

Los contadores operativos `cajas.dinero_acumulado` se conservaron: la aplicación permite reiniciarlos manualmente y no representan necesariamente la suma histórica de pagos. El total de 1.170.000 COP es el agregado de pagos vigentes del conjunto conservado, no un arqueo de efectivo ni una reescritura de cierres de caja.

### Respaldo y comprobaciones

- Destino exclusivo: `127.0.0.1:5432`, `redil_mejora_bd_ensayo_20261028.migracion_2025`. No se conectó a producción. Base de referencia y `.env` intactos.
- Respaldo anterior a la depuración: `storage/app/private/mejora-bd-20261028/depuracion-local/antes-depuracion.dump`, **10.232.652 bytes**. SHA-256: `b27c8f591c3266a0aaa5ff78b76f52d839fce1148d77d7bf3abaaddaef523b33`. Generado con PostgreSQL 18.6; índice verificado. No se repitió la restauración de este respaldo adicional; la restauración de referencia ya había sido comprobada.
- Simulación transaccional con **ROLLBACK** y ejecución con **COMMIT**, ambas verificadas. Se comprobaron valores completos previos por fila, conteos y huellas de las **413 tablas**, incluyendo efectos de cascadas. Resultado: **278.543 → 278.273 filas**, exactamente 270 eliminadas y 12 actualizadas conforme al plan, sin efectos adicionales.
- Verificación posterior desde otra conexión de solo lectura: las 413 tablas coinciden con el resultado previsto. Cero matrículas sin enlace, cero enlaces matrícula/pago inconsistentes y cero pagos fuera de la actividad/métodos autorizados. El pago 137 conserva importe y fecha original.
- Evidencia privada en `depuracion-local/`: `plan.json`, `respaldo.json`, `respaldo-indice.txt`, `huellas-antes.json`, `bitacora-dry-run.json`, `bitacora-apply.json`, SQL y `verificacion-final.json`. La bitácora conserva íntegramente las filas eliminadas y los valores antes/después de las actualizadas. No versionar ni compartir sus datos personales.
- Sin modificaciones de código PHP, commits, push o despliegues. No se ejecutó la suite completa; validación específica de datos mediante simulación, auditoría y comparación integral de huellas.

## Cierre de huérfanos de prueba — 2026-10-28

El responsable confirmó que los registros pendientes de grupos y ofrendas eran pruebas y autorizó eliminarlos con sus dependencias **solo en la copia local**, con respaldo previo. Solicitó conservar los usuarios y la asignación de Esteban al grupo 9350.

Se eliminaron físicamente **13 filas**, conservando sus originales completos en la bitácora privada:

| Tabla | IDs eliminados | Motivo |
|---|---|---|
| reporte_grupos | 7, 8, 9, 10, 11 | Reportes de prueba del grupo ausente 2; coinciden con el seeder |
| asistencia_grupos | 7, 8, 9, 10, 11 | Cinco asistencias dependientes de esos reportes |
| integrantes_grupo | 5 | Vínculo del usuario 7 con el grupo ausente 2 |
| encargados_grupo | 34 | Vínculo del usuario 31287 con el grupo ausente 28 |
| ingresos | 2 | Ingreso de prueba que referenciaba la ofrenda ausente 2 |

La **ofrenda 2 ya no existía**: se eliminó su ingreso huérfano, sin eliminar ninguna ofrenda existente. Se comprobó que los cinco reportes no tuvieran ofrendas ni clasificaciones dependientes adicionales.

Se conservaron **todos los usuarios**, incluidos los IDs 7 y 31287, y todas las filas de `grupos` y `ofrendas`. También se conservó íntegro el vínculo **encargados_grupo.id = 1736**, del usuario **31287** al grupo **9350**. No se reasignaron encargados ni se alteró la estructura ministerial.

### Verificación final del lote local

- Respaldo previo: `storage/app/private/mejora-bd-20261028/huerfanos-local/antes-huerfanos.dump`, **10.228.324 bytes**, PostgreSQL 18.6. SHA-256: `33eee1226d67312b9f89bf726fcde7308734cf06870a05150afd032d5bb2d07b`. Índice verificado con `pg_restore --list`; no se repitió la restauración de este respaldo adicional.
- Se simuló la operación con **ROLLBACK**, luego se confirmó con **COMMIT** y se verificó desde otra conexión de solo lectura. Las **413 tablas** coinciden con el plan: **278.273 → 278.260 filas**, exactamente 13 eliminadas y ninguna fila actualizada. Solo cambiaron las cinco tablas de la lista anterior. Las tablas de usuarios, grupos, ofrendas, pagos y matrículas conservan sus huellas.
- Se validaron `mbd_reporte_grupos_grupo_id_fk`, `mbd_integrantes_grupo_grupo_id_fk`, `mbd_encargados_grupo_grupo_id_fk` y `mbd_ingresos_ofrenda_id_fk`. El catálogo del esquema ya no contiene restricciones pendientes de validar.
- Auditoría posterior: **cero huérfanos en las seis relaciones revisadas**, cero estados/tipos de pago incompatibles, cero matrículas pendientes de enlace y cero pares duplicados en asistencia/ofrendas. Conserva 42 matrículas y 27 índices del lote. Resultado del comando: código **0**, `apto_para_promover: true`.
- Ese indicador solo acredita los criterios de integridad implementados en la auditoría del clon. No equivale a una auditoría universal de todas las columnas de la base ni autoriza despliegue: siguen pendientes el ensayo con el motor de producción, aceptación funcional y preparación operativa de la promoción.
- Plan, respaldo, índice, evidencia, SQL, bitácoras antes/después y `verificacion-final.json` en `huerfanos-local/`, privado e ignorado por Git. Las auditorías previas se preservaron allí antes de actualizar `auditoria-ensayo.json`.
- Destino único: `redil_mejora_bd_ensayo_20261028.migracion_2025` en `127.0.0.1:5432`. Sin conexiones a producción ni cambios en la base de referencia, `.env`, código PHP, commits, push o despliegues. Sin suite completa; se ejecutaron las comprobaciones específicas de datos descritas.

## Plan de ejecución y reversión para Crecer — preparado el 2026-10-28

**Estado: paquete aislado preparado; NO listo para desplegar.** La auditoría local y el contrato de `inscripciones.estado` están corregidos. La limpieza y reversión selectiva ya se ensayaron en local. Faltan el ensayo completo de esquema/recuperación, la adaptación productiva de datos y la validación del destino. La preparación del paquete sí ejecutó las pruebas específicas locales descritas al final. No se abrieron conexiones a AWS, cPanel, GitHub ni PostgreSQL productivo durante esta revisión.

### 1. Qué está resuelto y qué falta

| Pendiente | Evidencia / trabajo requerido | Condición para continuar |
|---|---|---|
| **Estado de inscripción: resuelto en local** | `EstadoFinancieroService` escribe **3**, igual que los consumidores existentes. Fixture corregido a `integer NOT NULL DEFAULT 1` y columnas de inscripción cotejadas con el catálogo local. La regresión falló antes del cambio porque PDO almacenaba **1**; después pasaron aprobación, repetición, rechazo tardío, abonos, conservación de bajas y ajuste de cupos. | Incluir ambos archivos corregidos en el release y repetir las pruebas en el entorno compatible con destino. La prueba de cupos invoca la acción real de `DashboardFormularios`; no sustituye la aceptación de interfaz. |
| **Separar la entrega: resuelto contra la referencia local** | Manifiesto de 34 archivos; 30 de aplicación, 4 de soporte. Preimágenes y hashes preservados. Dos cambios previos excluidos de la integración sobre `c6abdb89ced668bfcebcaefc7f9df00a8c884482`. | Contrastar la revisión remota y preservar sus personalizaciones antes de integrar; el candidato local no acredita identidad con el código remoto. |
| **Compatibilidad de motor/runtime** | Ensayo PostgreSQL 18.6; origen observado 11.21. El lock local contiene Laravel 12.53.0, Livewire 3.7.11, Stancl 3.9.1 y brick/math 0.14.8; esto difiere de instrucciones antiguas que mencionan Laravel 11. | Ensayo con versión mayor, extensiones y configuración compatibles con el motor destino; PHP/Composer del destino contrastados con el lock. Resolver diferencias sin incorporar una actualización de dependencias o de motor implícita. |
| **Ruta real de migración** | El ensayo invocó `up()` dentro de una transacción; no acredita el registro automático en `migrations` ni el recorrido CLI de Stancl. | Ejecutar la migración mediante el comando tenant real en un clon nuevo; verificar fila/batch de `migrations`, conexión/esquema efectivos y segunda ejecución sin cambios. |
| **Herramienta de promoción de datos** | Implementados `bd:limpieza-local` y `EjecutorLimpiezaBd`: manifiesto cerrado, SHA-256, imágenes de fila, bitácora atómica, simulación, aplicación y reversión probadas. Solo permiten el clon local independiente. | Adaptación productiva todavía pendiente: nueva instantánea, identidad de destino, bloqueos acotados y validación compatible. No quitar el bloqueo local ni cambiar host/esquema para reutilizar el manifiesto antiguo. |
| **Datos actualizados** | La limpieza se decidió sobre la instantánea del 28/10 a las 11:28:05 Colombia. Crecer puede haber recibido modificaciones posteriores. | Comparar un respaldo nuevo contra la evidencia; no borrar filas nuevas ni filas modificadas después de la revisión. Toda divergencia material requiere reconciliar el plan antes de escribir. |
| **Código compartido** | Crecer y migracion comparten aplicación EC2; hay caché/configuración específica de migracion. | Inventariar todos los tenants atendidos por ese código y definir compatibilidad por tenant. Ningún tenant puede recibir código que consulte columnas ausentes. |
| **Restauración/reversión** | Reversión selectiva probada con COMMIT en PostgreSQL 18.6: restaura 283 filas, revierte 90 actualizaciones y recupera las siete FK en su estado anterior; 413 tablas y 403 secuencias verificadas. `down()` sigue bloqueado. | Pendientes recuperación completa del esquema previo al release y ensayo sobre motor compatible con destino. La reversión selectiva conserva los tipos/columnas/índices de la mejora. |
| **Validación y circuito de entrega** | 26 pruebas/130 aserciones aprobadas con el contrato entero corregido; huellas de 413 tablas intactas después de las pruebas. La auditoría previa conserva validez sobre esos datos sin cambios. | Pendientes aceptación funcional con datos representativos e integración en cPanel; luego GitHub y EC2 según `ARCHITECTURE.md:10.0`. |
| **Ventana y recuperación externa** | No hay duración medida del lote en motor destino ni verificación reciente de PITR, infraestructura, procesos o reintentos de pasarela. | Responsable operativo y financiero, ventana, tiempos de corte/recuperación y política de callbacks definidos y probados. |

**Siguiente acción:** ensayar migración por CLI tenant, conciliación y recuperación completa en un clon compatible con el motor destino usando el paquete aislado. La adaptación productiva requiere una nueva instantánea y bloqueos acotados. Existe autorización condicionada para este lote; los pendientes son técnicos.

### 2. Entrega que debe prepararse

Separar **código/esquema** de **datos específicos de Crecer**. La migración no debe contener IDs de usuarios o decisiones de limpieza del cliente.

Manifiesto cerrado en esta revisión: **34 archivos: 32 PHP y 2 vistas Blade**. Se separan **30 de aplicación** —incluida una migración— y **4 de soporte**: dos pruebas y el comando/servicio del ejecutor exclusivamente local. Las vistas pertenecen a la corrección financiera y se verificó su procedencia contra la transformación original. Detalle, hashes y parches en el apartado final.

| Grupo | Archivos del lote |
|---|---|
| Comandos | `AuditarMejorasBd`, `VerificarPagosPendientes`, `EjecutarLimpiezaBd` |
| Servicios | `EstadoFinancieroService`, `RegistroPagoTaquillaService`, `TotalesFinancierosService`, `ImporteMonetario`, `EjecutorLimpiezaBd` |
| Modelos | `Compra`, `Pago`, `Matricula`, `AlumnoRespuestaItem`, `ReporteReunion` |
| Controladores | `ActividadController`, `CarritoController`, `TaquillaController`, `ZonaPagosController` |
| Livewire / carrito | `AbonoCarrito`, `Checkout`, `Destinatario`, `EscuelasCarrito` |
| Livewire / taquilla | `ProcesarAbono`, `ProcesarCompraNormal`, `ProcesarMatriculaEscuela` |
| Livewire / informes y reportes | `InformeCompras`, `InformePagos`, `GestionarAprobacionDesaprobacionDeReportes` |
| Exportación | `InformeComprasExport`, `InformeTransaccionesPuntoExport` |
| Esquema y pruebas | `2026_10_28_113027_add_explicit_financial_relations_and_indexes.php`, `MejoraBdFinanzasTest.php`, `LimpiezaBdTest.php` |

Vistas incluidas: `resources/views/livewire/informes/informe-compras.blade.php` y `resources/views/contenido/paginas/informes/exportar/excel-compras.blade.php`. Ambas usan el estado comercial de la compra; la primera también calcula importes aprobados en la misma moneda. Los nombres de la tabla son referencias a archivos, no comandos.

Excluir del release: `.env`, credenciales, dumps/bitácoras con datos personales, storage de usuarios, cachés, seeders generales, cambios de permisos, sincronizador ministerial, MegaInformeService y cualquier cambio ajeno no revisado. Preservar personalizaciones remotas. **No usar `deploy.sh`**: corresponde a otro lote y ejecuta migraciones/seeders generales; no representa esta entrega delimitada.

La referencia relevante y los manifiestos de `/tmp` ya se preservaron de forma privada en `storage/app/private/mejora-bd-20261028/paquete-crecer-20261028/antes/` y `procedencia/`, con hashes cotejados. No depender de `/tmp` para revisar el paquete.

### 3. Plan de datos: alcance cerrado, sin reemplazar Crecer por el clon

**No restaurar el clon limpio sobre producción.** Se deben aplicar cambios selectivos a una instantánea nueva de Crecer, preservando sus altas y modificaciones posteriores. Los dumps locales PostgreSQL 18 son respaldos del ensayo: su restauración en un servidor de versión mayor anterior no está garantizada. Preparar backup/restore con herramientas compatibles con el destino y probar la recuperación. [Compatibilidad de pg_dump](https://www.postgresql.org/docs/current/app-pgdump.html).

Evidencias fuente, todas privadas en `storage/app/private/mejora-bd-20261028/`:

1. `conciliacion-local/plan-conciliacion.json` y `bitacora-apply.json`: 110 actualizaciones iniciales.
2. `depuracion-local/plan.json` y `bitacora-apply.json`: 270 eliminaciones y 12 actualizaciones.
3. `huerfanos-local/plan.json` y `bitacora-apply.json`: 13 eliminaciones.

Resultado combinado: **283 filas eliminadas en 14 tablas** y **90 filas supervivientes con campos modificados** respecto del estado anterior a la conciliación, sin contar el DDL. Son cifras de la copia revisada, no objetivos que deban forzarse sobre datos productivos diferentes. Una misma fila puede aparecer actualizada y luego eliminada; el plan de promoción debe encadenar esas precondiciones o consolidarlas con evidencia equivalente, nunca repetirlas sin atender el orden.

Requisitos para la adaptación productiva del ejecutor (el ensayo local implementado se detalla al final):

- Identidad explícita de cuenta/entorno, base `redil_central`, tenant `crecer`, esquema `crecer_2025`, usuario de ejecución y revisión de release. Validar `current_database`, `current_schema`, `search_path` y conexión efectiva antes de cada fase; calificar tablas por esquema. Sin selección global de tenants ni búsquedas accidentales en `public`.
- Lista cerrada por tabla e ID derivada de los manifiestos revisados. **Prohibido trasladar la regla «borrar todo lo que no sea actividad 3»** a producción: podría eliminar operaciones reales nuevas. Los IDs conocidos por sí solos tampoco bastan.
- Comparar fila completa, importe, fecha, método, relaciones y estado de baja con la evidencia previa. Comparar representación semántica de fechas/decimales entre motores: no confiar en un hash textual de PostgreSQL 18 como contrato binario de PostgreSQL 11.
- Reexaminar dependencias actuales de las filas candidatas, incluso las que carecen de FK. Una nueva asistencia, ingreso, inscripción, nota o vínculo no autorizado detiene ese caso; no extender el borrado por cascada ni conservar huérfanos nuevos.
- Usar transacción, bloqueo de las tablas/filas afectadas en orden estable, condiciones previas y conteos exactos. Definir timeout por sentencia y duración máxima de lote a partir del ensayo. No trasladar automáticamente a producción el bloqueo de las 413 tablas que se usó en el clon.
- Repetición segura: un estado que coincide íntegramente con el resultado esperado se reconoce como aplicado; cualquier estado parcial o diferente aborta. No tratar «fila ausente» como éxito sin cotejar el registro de ejecución y sus dependencias.
- Bitácora privada con ID de ejecución, fecha UTC/Colombia, SHA de código/plan, identidad de BD, valores completos antes/después, filas eliminadas, conteos, restricciones y límites de transacción. Guardar el plan/evidencia antes de empezar y el resultado confirmado después. No guardar contraseñas ni tokens.
- No tocar secuencias para rellenar huecos ni reiniciar IDs; no reiniciar contadores de caja. Liberar solo los cupos de las matrículas activas explícitamente retiradas. Si el contador o la matrícula cambió, recalcular el caso contra la instantánea nueva, no sobrescribir el valor local.
- Las identidades protegidas incluyen todos los usuarios, roles y permisos; grupo 9350 y asignación 1736 del usuario 31287; compra/pago 137 y matrícula 64; inscripciones sin pagos; bajas históricas de pagos 2/3/4 y matrículas 16/17/18/39/66. Conservar asimismo cualquier operación nueva fuera del manifiesto.

Las decisiones de limpieza son **exclusivas de Crecer**. No aplicar sus IDs ni su selección de actividad a `migracion_2025` u otros tenants. La coincidencia de IDs entre tenants no acredita identidad de negocio.

### 4. Preparación y ensayo antes de la ventana

1. **Corrección local completada:** estado numérico, fixture, regresiones de finalización/cupos y Pint verificados. Repetir `MejoraBdFinanzasTest` en el clon compatible con destino. Completar validación de interfaz y compilación de vistas del release preparado; no se cambiaron vistas en esta corrección. Mantener pruebas específicas, según la decisión del responsable; no dar la suite completa por ejecutada.
2. **Ejecutor local completado:** simulación/aplicación/reversión, listas e imágenes completas probadas, separado de la migración. Preparar su adaptación productiva con identidad de destino, datos recientes y bloqueos acotados; mantener explícitas las fases y el registro transaccional.
3. Restaurar una copia original **sin las mejoras** en un entorno aislado compatible con el motor destino. Usar PHP y dependencias del release, transporte de correo aislado, solicitudes externas bloqueadas y colas/scheduler desactivados. No crear un tenant mediante un flujo que dispare seeders automáticamente.
4. Ejecutar la migración por CLI tenant sobre esa copia, comprobar su registro en `migrations`, simular/aplicar los tres lotes de datos y validar las FK. Repetir el proceso para verificar idempotencia. La opción `--pretend` es informativa y no sustituye la ejecución real del ensayo ni descubre necesariamente todos los fallos condicionados por datos.
5. **Reversión selectiva local completada** en un clon separado: 413 tablas, catálogo y 403 secuencias coinciden con el inicio. Repetir el ensayo en motor compatible y completar recuperación del esquema anterior al DDL. El clon limpio original se conserva como referencia.
6. Probar funcionalmente compra normal, matrícula, abono, pago repetido, rechazo tardío, punto de pago, cupos, recibos, filtros/totales por moneda y aprobación de ofrendas. Incluir inscripciones no pagadas y las que tienen estado 3 para acreditar que no regresan a 1. No usar cobros ni notificaciones reales para la prueba.
7. Seguir el circuito vigente: validación local → cPanel compartido con lote delimitado y verificación → revisión/publicación GitHub → EC2. No subir el dump de Crecer ni sus datos personales a cPanel; usar fixtures o datos sanitizados suficientes. No se realizó ninguna de estas etapas remotas en esta revisión.
8. Revisión remota **solo cuando se autorice**: identificar instancia EC2, ruta de aplicación, revisión de código, tenants activos, motor y extensiones, permisos, tamaño/WAL/espacio disponible, conexiones largas, cron/workers, sonda de pagos y configuración de cachés. Recoger un respaldo actual y cerrar diferencias del plan antes de aprobar la ventana.

La infraestructura guardada menciona un endpoint de tipo `cluster` en el dominio de RDS. Eso **no basta para decidir si se recupera una instancia RDS, un clúster Aurora u otra topología**. Verificar Engine, identificador/ARN, writer y configuración de backups; no asumirlo a partir del nombre. El `SKILL.md` de `aws-database` y la documentación oficial sirven de referencia; la guía especializada `rds-oss` o `amazon-aurora-postgresql` puede incorporarse desde `aws/agent-toolkit-for-aws` para esa fase, pero no se instaló ni se requiere instalarla para este plan.

### 5. Ejecución futura en la ventana autorizada

| Paso | Acción | Evidencia y condición de avance |
|---|---|---|
| E0 — Congelar entrega | Confirmar SHA revisado, manifiesto de datos y reversión ensayados, responsables y hora límite para abortar. Registrar release anterior y personalizaciones. | Sin diferencias sin explicar; permisos y alcance de tenants explícitos. |
| E1 — Detener escrituras | Cerrar entradas financieras y administrativas de los tenants afectados; pausar scheduler, workers, sonda y procesos largos. Esperar transacciones en curso. Definir captura/reintento de callbacks con la pasarela. | No escritores activos sobre el lote. `artisan down` por sí solo no acredita detención de procesos ni almacenamiento de callbacks. No responder «procesado» a un callback que no se haya persistido. |
| E2 — Respaldo vigente | Dump consistente anterior al DDL/DML, más código, configuración específica, catálogo de restricciones, secuencias y ledger de migraciones. Registrar hashes y conteos desde la misma instantánea. Verificar también backup/PITR del servicio AWS real. | Backup localizable, accesible y con restauración probada mediante el mismo procedimiento; tiempos de recuperación dentro de la ventana. `pg_restore --list` solo comprueba el índice. |
| E3 — Última comparación | Validar identidad, filas autorizadas, dependencias nuevas y objetos protegidos contra el plan cerrado. | Si hay deriva, detenerse; no ampliar borrados ni marcar registros nuevos como pruebas. |
| E4 — Esquema | Aplicar únicamente la migración de este lote a cada tenant autorizado que utilizará el código nuevo, uno por uno. Mantener la aplicación cerrada. | DDL esperado, conexión/esquema correctos y fila en `migrations`. Un exit code aislado no acredita el resultado. Si falla un tenant, no abrir el código compartido. |
| E5 — Datos de Crecer | Conciliar relaciones/estados, depurar pruebas y cerrar huérfanos, en ese orden o mediante un plan consolidado previamente ensayado. Cada fase con transacción y bitácora, sin ejecutar servicios que envíen notificaciones. | Antes/después exactos, solo IDs autorizados, sin nuevos huérfanos. Documentar puntos de COMMIT: el DDL y los lotes de datos no constituyen por defecto una única transacción global. |
| E6 — Validación de esquema | Validar expresamente las restricciones del lote que quedaron `NOT VALID`; ejecutar auditoría. | Cero incompatibilidades/huérfanos/duplicados en el alcance y cero restricciones del lote sin validar; no basta repetir `up()`, que puede omitir una FK ya existente. |
| E7 — Activar release | Con el sistema cerrado, actualizar únicamente al SHA revisado, conservando personalizaciones, y reconstruir cachés correspondientes. Recargar procesos de larga duración con el nuevo código. | Código exacto, esquema compatible en todos los tenants atendidos y configuración de migracion preservada. No usar un `config:cache` general para sobrescribir su configuración específica. |
| E8 — Aceptación antes de abrir | Auditoría, invariantes monetarias, protección de usuarios, pruebas funcionales delimitadas y comprobación del caso 137. Revisar ambos tenants atendidos por código compartido. | Criterios del apartado 6 aprobados por operador y responsable funcional; si fallan, ejecutar la reversión prevista sin reabrir escrituras. |
| E9 — Reapertura controlada | Reabrir entradas, después procesos/colas, y recuperar callbacks pendientes mediante su flujo idempotente. Revisar primeras operaciones reales y errores. | Cobros sin duplicados/regresiones, saldos/cupos correctos y ausencia de errores de esquema. A partir de la primera escritura nueva cambia el procedimiento de reversión. |

**Tenants compartidos:** la limpieza del cliente solo va a Crecer. `migracion` necesita, como mínimo, esquema compatible y prueba de comportamiento con sus propios datos. Si requiere conciliación propia, preparar otro manifiesto; alternativamente aislar su código/host antes del corte. No dejarlo abierto con el release nuevo si sus relaciones legacy todavía hacen desaparecer compras o matrículas de la interfaz.

**Bloqueos y duración:** la migración usa conversiones `ALTER COLUMN TYPE` e índices ordinarios. `lock_timeout = 5s` limita la espera de cada bloqueo, no el tiempo total de ejecución ni la duración de una operación una vez adquirida la exclusión. Medir DDL, DML, validación, cachés y recuperación; fijar `statement_timeout`, duración máxima del lote y hora de abortar con esos resultados. Si no caben en la ventana, preparar y ensayar otro diseño de migración; no sustituir sobre la marcha por índices concurrentes dentro de la misma transacción. [Bloqueos y validación en PostgreSQL 11](https://www.postgresql.org/docs/11/sql-altertable.html).

Plantilla documental del comando de esquema, **no ejecutada**; la ruta absoluta debe pertenecer al release revisado y el tenant debe verificarse previamente. Stancl admite `--tenants` como lista y el proyecto configura `--realpath`, por eso se delimita el archivo de manera explícita:

```bash
php artisan tenants:migrate --tenants=crecer --path=/RUTA_ABSOLUTA_DEL_RELEASE/database/migrations/tenant/2026_10_28_113027_add_explicit_financial_relations_and_indexes.php --realpath --force --no-interaction
php artisan bd:auditar-mejoras --tenant=crecer --json --no-interaction
```

Ejecutar con PHP y usuario operativo del destino verificados. Antes de E4, preparar el release para CLI en un directorio aislado, con dependencias y configuración de conexión comprobadas, sin activarlo todavía para HTTP ni compartir sus archivos de caché con el release servido. El comando debe ejecutarse desde ese contexto ensayado; una ruta absoluta a la migración no corrige por sí sola un bootstrap o una conexión equivocados. E7 activa para HTTP ese mismo contenido revisado, siguiendo la entrega Git aprobada. **No hay todavía un comando productivo aprobado de limpieza/reversión**: es un entregable pendiente, no debe sustituirse por los ejecutores localhost ni por SQL generado al vuelo. No usar `tenants:migrate` sin filtro/ruta, `migrate:fresh`, `db:seed`, seeders de usuarios o el sincronizador ministerial. Las migraciones de otros tenants se autorizan y verifican de forma separada.

### 6. Criterios de aceptación y detención

Continuar únicamente si:

- Los bloqueos del apartado 1 están cerrados, incluido `inscripciones.estado`; están ensayadas ejecución y recuperación en motor compatible.
- El conjunto autorizado de datos coincide exactamente. Un dato alterado, una dependencia nueva, una identidad distinta, un conteo inesperado, un timeout, una restricción fallida o un fallo de función crítica obliga a detenerse antes del siguiente COMMIT/reapertura.
- Los 283 registros revisados están ausentes solo si la nueva comparación confirmó que siguen siendo exactamente esos casos; ninguna otra fila fue eliminada. Pagos/matrículas nuevos se conservan y se verifican individualmente si necesitan enlaces; **42 y 39 no son un límite que deba imponerse a producción**.
- Pago/compra 137 y matrícula 64 conservan identidad, fecha, importe y relaciones; usuarios/roles/permisos y vínculo 1736→9350 intactos; inscripciones gratuitas y bajas históricas conservadas.
- Diferencias monetarias explicadas por el manifiesto, por moneda y estado de baja. Comparar saldos antes/después y movimientos posteriores; no equiparar suma histórica de pagos con `dinero_acumulado`, que es reiniciable.
- Auditoría sin incidencias en su alcance, registro de migración correcto, índices y restricciones esperados. Su `apto_para_promover` no acredita flujos de interfaz ni todas las relaciones no declaradas de la base.
- Matricular, cobrar, abonar, repetir aprobación, consultar comprobantes/totales y aprobar ofrendas funcionan con el esquema real; no hay callbacks perdidos ni procesos ejecutando el release anterior.

Completar antes de agendar: responsable técnico, responsable de Finanzas, SHA anterior/nuevo, tenants incluidos, ID/hash de respaldo, motor/PHP/lock verificados, tiempo medido de migración/limpieza/recuperación, ventana, hora de abortar y criterio de reapertura. El plan no asigna una duración inventada.

### 7. Reversión: elegir según el punto alcanzado

| Situación | Acción | Qué no asumir |
|---|---|---|
| Antes de escribir | Cancelar y retirar el mantenimiento cuando se verifique que no hubo cambios. | Una simulación fallida no obliga a restaurar la BD. |
| Error dentro de una transacción de DDL/DML | Confirmar ROLLBACK y comparar con la instantánea de inicio de esa fase. Mantener escrituras cerradas si fases previas ya hicieron COMMIT. | Un fallo en limpieza no revierte automáticamente un DDL o lote anterior confirmado. |
| Esquema aplicado, sin DML ni reapertura | Preferir corregir hacia adelante si la solución es pequeña y ensayada. Para volver al código anterior, usar solo la combinación de código/esquema acreditada en el ensayo; si no es compatible, recuperar la versión anterior en un destino aislado. | El código viejo puede escribir estados o relaciones que las nuevas FK/únicos rechazan, aunque las columnas agregadas sean opcionales. |
| Limpieza confirmada, sin escrituras posteriores | Preferencia: recuperar respaldo previo en un destino aislado, validar y cambiar de destino de forma controlada junto con el release anterior. Alternativa: reversión selectiva previamente ensayada con imágenes de fila y control de conflictos. | No ejecutar `migrate:rollback`: `down()` está bloqueado. No hacer `pg_restore --clean` sobre la BD compartida en servicio. |
| Ya se reabrieron escrituras o callbacks | Volver a detener escritores, respaldar el estado actual y preservar todos los movimientos posteriores al corte. Corregir hacia adelante o combinar una recuperación aislada con reconciliación explícita de esos movimientos. | No restaurar el dump anterior encima de operaciones nuevas ni reenviar cobros externos para «recrear» el historial. |

**Reversión selectiva implementada y probada en local; adaptación productiva pendiente:** el manifiesto registra la imagen inicial y final combinada de cada fila y el ejecutor aplica el inverso de las fases en orden contrario. Reinsertar padres antes que hijos y restaurar las actualizaciones solo si la fila sigue coincidiendo con la imagen posterior esperada. Un conflicto de ID o contenido detiene la reversión; no sobrescribir ni usar `ON CONFLICT DO NOTHING` para ocultarlo. Preservar bajas, fechas, referencias, importes, cupos y secuencias; nunca reducir una secuencia que ya haya avanzado.

**Las FK hacen que la recuperación de pruebas no sea trivial:** el estado original contenía padres ausentes y estados incompatibles. `NOT VALID` permite que existan datos antiguos, pero **sí verifica inserciones nuevas**. Por tanto, reinsertar las filas originales puede fallar aun recreando la FK como `NOT VALID`. El ensayo debe definir, con el sistema cerrado, qué restricciones nuevas exactas se retiran temporalmente para insertar la evidencia original y cuáles se recrean después con la validación que corresponda al estado recuperado. No desactivar todos los triggers ni las FK del esquema. No inventar padres para que pase la reversión.

**Reversión de tipos:** no convertir `numeric` otra vez a `double` como rutina de rollback. Podría perder precisión, especialmente si hubo operaciones nuevas. La restauración aislada del esquema anterior es la vía predeterminada para recuperar exactamente el estado pre-release; cualquier reversión de DDL específica debe estar ensayada. Mantener coherente la tabla `migrations` con el esquema efectivo; no borrar su fila para forzar una nueva ejecución.

**Recuperación AWS:** comprobar primero el servicio real y la disponibilidad de la ventana recuperable. En RDS la recuperación a un punto crea una instancia nueva; en Aurora crea un clúster nuevo y, si se usa CLI/API, se debe preparar además su writer. Restaurar roles/permisos, parámetros, grupos de seguridad, endpoints, configuración y cachés según el recurso real. Validar en aislamiento antes del cambio. [RDS PITR](https://docs.aws.amazon.com/AmazonRDS/latest/UserGuide/USER_PIT.html), [Aurora PITR](https://docs.aws.amazon.com/AmazonRDS/latest/AuroraUserGuide/aurora-pitr.html).

Si el recurso contiene `public`, Crecer y migracion u otros tenants, una recuperación de todo el recurso también retrocede sus datos. No cambiar todos al endpoint restaurado sin una instantánea coherente y verificación de movimientos posteriores de **cada tenant**. Para recuperar solo Crecer, extraer/restaurar su esquema mediante un procedimiento ensayado, con `search_path`, propietarios, grants y referencias entre esquemas verificados. Una recuperación no puede considerarse terminada por el mero estado «available» del recurso.

### 8. Evidencia exigida al terminar una futura promoción

Guardar, fuera de Git, release/plan aprobados, backup/hash e inventario, configuración previa y posterior sin secretos expuestos, tiempos reales, ejecución por tenant, fila de migración, bitácora completa, auditoría, controles monetarios, prueba del pago 137, conservación de usuarios y vínculo 1736, pruebas funcionales, callbacks pendientes/resueltos y decisión de reapertura. Documentar las desviaciones y cualquier reversión realizada.

La recarga de procesos debe corresponder a los servicios realmente instalados, sin asumir que un comando disponible en documentación más reciente existe en el release instalado. [Despliegue y procesos persistentes de Laravel](https://laravel.com/docs/12.x/deployment).

**Resultado de la revisión inicial del plan:** únicamente se actualizó este documento. La corrección de código y sus pruebas se realizaron posteriormente y se registran a continuación. No hubo conexiones a producción, instalaciones, commits, push, publicación ni despliegues. La limpieza local y sus respaldos permanecen intactos.

## Corrección de inscripciones.estado — 2026-10-28

**Resultado:** resuelto en el servicio y validado en PostgreSQL local. No requiere una nueva migración ni una actualización masiva de inscripciones históricas.

### Cambio y reproducción del error

- `app/Services/EstadoFinancieroService.php`: al cubrir el saldo con pagos aprobados, las inscripciones activas de la compra pasan a **3 = Finalizada**. Se conserva la relación Eloquent, el filtro de bajas lógicas y la transacción existente. Los abonos parciales no finalizan la inscripción.
- `tests/Feature/MejoraBdFinanzasTest.php`: el fixture de inscripciones reproduce las columnas del catálogo local, incluidos los identificadores `integer`, la categoría obligatoria y `estado integer NOT NULL DEFAULT 1`. Se añadieron fechas, campos adicionales y límites/asociaciones de invitados para probar el consumidor real. Los otros fixtures siguen siendo esquemas mínimos de las funciones cubiertas; no se presentan como una réplica completa de las 413 tablas.
- Antes de corregir el servicio se ejecutó la regresión con la columna entera: **falló al encontrar 1 donde se esperaba 3**. Esto demuestra que el booleano y la aserción anterior ocultaban el defecto.
- Después del cambio, se comprueba el valor entero exacto tras aprobación, repetición y rechazo tardío; reparación de efectos incompletos; abono parcial y saldo completo; conservación de finalizadas, bajas, otras compras e inscripciones sin compra; reversión del pago, compra e inscripción ante fallo.
- Una prueba adicional ejecuta `DashboardFormularios::actualizarCuposInvitadosAprobados`: antes del pago no modifica cupos; después de finalizar permite dos invitados y el aforo pasa de 1 a 3; repetir aprobación/acción no duplica cupos. Es una prueba de la acción y persistencia, sin renderizar ni simular navegación de interfaz.

La búsqueda también encontró una copia antigua en `app/Console/VerificarPagosPendientes.php`. No es la clase cargada: Composer y reflexión resuelven `App\Console\Commands\VerificarPagosPendientes` a `app/Console/Commands/VerificarPagosPendientes.php`, que ya delega la conciliación al servicio corregido. No se incorporó ni modificó la copia antigua; mantener la comprobación de la clase efectiva al preparar el autoload del release.

### Validación y evidencia local

Entorno utilizado: PHP **8.2.34**, PHPUnit **11.5.55**, PostgreSQL **18.6 (Postgres.app)**; base `redil_mejora_bd_ensayo_20261028` en `127.0.0.1:5432`. Se usaron esquemas aleatorios `mbd_test_*`, eliminados por cada prueba. El catálogo y las huellas de `migracion_2025` se consultaron en modo de solo lectura.

| Comprobación | Resultado |
|---|---|
| `MejoraBdFinanzasTest` completo | **26 pruebas, 130 aserciones, 0 fallos**; incluye las pruebas previas de finanzas, índices, relaciones y ofrendas |
| Pint sobre los dos archivos PHP modificados | `--dirty --format agent`: aprobado |
| Huellas posteriores a las pruebas | **413 tablas / 278.260 filas**, coinciden con el estado esperado tras la depuración anterior; no hay cambios nuevos de datos |
| Esquemas temporales restantes | **0** |
| Inscripciones históricas | **4.981**: 7 en estado 2 y 4.974 en estado 3, conservadas sin cambios; no se finalizan pendientes por el mero hecho de corregir código |
| Protecciones y restricciones | Usuarios protegidos y asignación 1736 al grupo 9350 intactos; **0** restricciones pendientes de validar |
| Producción / suite general | Sin conexión ni despliegue a producción; suite general no ejecutada conforme a la decisión previa |

Evidencias bajo `storage/app/private/mejora-bd-20261028/`, fuera de Git:

- `pruebas-inscripciones-estado.xml`: resultado JUnit de las 26 pruebas.
- `conciliacion-local/inscripciones-esquema-verificado.json`: catálogo real, distribución de estados e inventario de esquemas temporales posterior.
- `huerfanos-local/verificacion-final.json`: huellas verificadas a las **18:44:51 UTC / 13:44:51 Colombia**. Su lista de tablas modificadas corresponde a la depuración previa de huérfanos, no a modificaciones de esta corrección.

Comando reproducible, exclusivamente para la base local autorizada:

```bash
MEJORA_BD_TEST_DATABASE=redil_mejora_bd_ensayo_20261028 /opt/homebrew/opt/php@8.2/bin/php vendor/bin/phpunit tests/Feature/MejoraBdFinanzasTest.php
```

No se editaron dependencias, `.env`, modelos, vistas ni migraciones. El manifiesto de referencia permanece en **29 archivos PHP**: esta corrección afecta dos archivos ya incluidos. Continúan pendientes los ensayos con motor compatible, migración por CLI tenant, ejecutor de limpieza/reversión, entrega aislada y aceptación funcional descritos en el plan.

## Ejecutor y reversión de limpieza — 2026-10-28

**Resultado vigente:** preparado y probado el ejecutor de conciliación/limpieza y su reversión selectiva. Se utilizaron exclusivamente bases locales. El apartado anterior describe el estado al terminar la corrección de inscripciones; el ejecutor ya no es un pendiente de implementación local y el manifiesto de código pasa a **32 archivos PHP**.

### Archivos y alcance

- `app/Console/Commands/EjecutarLimpiezaBd.php`: comando `bd:limpieza-local`, con acciones `preparar`, `simular` (predeterminada), `aplicar`, `simular-reversion`, `revertir` y `verificar`.
- `app/Services/EjecutorLimpiezaBd.php`: consolida las tres bitácoras autorizadas, comprueba precondiciones, ejecuta la transacción y valida el resultado completo.
- `tests/Feature/LimpiezaBdTest.php`: pruebas de ida/vuelta, repeticiones, deriva y errores parciales contra el clon real, con transacción exterior revertida al terminar cada prueba.

Solo se admite `127.0.0.1:5432`, base **`redil_mejora_bd_ejecutor_20261028`**, esquema **`migracion_2025`**. Se comprueban servidor, base, esquema, `search_path`, usuario y versión; no hay opciones para seleccionar un tenant productivo o sustituir el host. La conexión se configura por separado, sin modificar `.env` ni la conexión predeterminada de la aplicación.

Este clon se creó vacío y se restauró, con `pg_restore --single-transaction --exit-on-error`, desde `conciliacion-local/antes-conciliacion-pg18.dump`, cuyo SHA-256 se verificó antes de restaurar. Por tanto, parte del estado **posterior al DDL de mejoras y anterior a la primera conciliación**. La reversión aquí probada no deshace aquel DDL ni sustituye una recuperación completa pre-release.

### Protecciones del ejecutor

1. Manifiesto privado e inmutable, creado sin sobrescribir archivos. Exige SHA-256 explícito para ejecutar; comprueba también hashes del servicio, respaldo y seis fuentes originales (tres planes y tres bitácoras). Registra identidad y fecha de preparación.
2. Encadena las imágenes completas de los tres lotes y rechaza saltos de estado. El resultado autorizado es exactamente **283 eliminaciones en 14 tablas y 90 actualizaciones supervivientes**. No usa una regla de borrado por complemento de actividad ni modifica los datos nuevos para hacerlos coincidir.
3. Compara las filas previas contra la evidencia mediante PostgreSQL, con sus tipos reales. Captura huellas de las **413 tablas**, columnas, índices, restricciones, triggers de usuario y **403 secuencias**; verifica el resultado previsto y detecta efectos de cascada imprevistos. Las tablas de usuarios, permisos, grupos y demás datos fuera del manifiesto deben conservarse completas.
4. Bloqueo asesor para serializar ejecuciones y bloqueo conservador `SHARE ROW EXCLUSIVE` sobre las 413 tablas del clon, en orden estable. Cualquier cambio de datos, incluso una dependencia sin FK o un movimiento ajeno al lote, detiene esta versión. `lock_timeout=5s`, `statement_timeout=60s`, límite de inactividad transaccional de 60s y comprobación de duración máxima de 120s antes de confirmar. Son límites del ensayo local, no una ventana productiva calculada.
5. DML y cambios de restricciones dentro de una transacción. La simulación ejecuta el recorrido y termina con ROLLBACK. No dispara servicios de cobro, correos ni observadores Eloquent, ni altera contadores/secuencias para reutilizar IDs.
6. Bitácora **atómica en `mejora_bd_control.ejecuciones`**, separada del esquema del tenant: guarda el manifiesto completo, estado confirmado y eventos UTC. Se confirma o revierte junto con los datos. Se conserva tras la reversión para distinguirla de una ejecución nunca realizada. Las salidas JSON privadas en disco son evidencia adicional; no sustituyen esta bitácora ante una interrupción o resultado de COMMIT incierto.
7. Repetir una operación ya confirmada devuelve `ya_aplicado` o `ya_revertido` solo después de comprobar datos, catálogo y secuencias. Revertir sin una aplicación registrada aborta. Una discrepancia posterior no se sobrescribe; requiere revisar el caso y preparar otro plan.

**Límite deliberado:** las huellas textuales y la identidad de motor vinculan este manifiesto al clon y versión ensayados. No son un contrato portable entre PostgreSQL 18 y 11. Antes de producción habrá que elaborar un manifiesto con una instantánea reciente y compatible, revisar dependencias y acotar bloqueos. No quitar las restricciones de entorno para ejecutar este manifiesto en Crecer. Se preserva la condición del plan de no trasladar automáticamente un bloqueo de 413 tablas al servicio productivo.

### Reversión de las restricciones

Para restaurar los registros históricos se retiran **solo estas siete FK del lote**, dentro de la transacción, y se recrean con su definición y estado `NOT VALID` originales después de restaurar padres, hijos y actualizaciones:

```text
mbd_encargados_grupo_grupo_id_fk
mbd_ingresos_ofrenda_id_fk
mbd_integrantes_grupo_grupo_id_fk
mbd_pago_estado_tipo_fk
mbd_pagos_compra_id_fk
mbd_pagos_registro_caja_id_fk
mbd_reporte_grupos_grupo_id_fk
```

No se desactivan globalmente triggers ni restricciones. Se conservan las otras FK, índices, tipos `numeric`, columnas nuevas y el registro de migraciones. Al volver al estado previo reaparecen deliberadamente sus inconsistencias históricas; una auditoría sobre ese clon revertido no debe presentarse como limpia. La copia conciliada original continúa sin esas incidencias. Referencia técnica: [`NOT VALID` y validación de restricciones en PostgreSQL](https://www.postgresql.org/docs/11/sql-altertable.html).

### Pruebas y recorrido real

PHP **8.2.34**, PHPUnit **11.5.55**, PostgreSQL **18.6**. **12 pruebas / 51 aserciones aprobadas**, en 100,541 segundos; Pint aprobado. No se ejecutó la suite general. Las 26 pruebas financieras de la fase anterior siguen registradas por separado; no se presentan como una nueva ejecución en esta fase.

Además de las pruebas, se ejecutó el comando real con transacciones confirmadas:

| Paso | Resultado observado |
|---|---|
| Preparación | Manifiesto de 283 eliminaciones / 90 actualizaciones; imágenes y respaldo cotejados |
| Simulación | ROLLBACK completo, 6,392 s |
| Aplicación | COMMIT, 6,156 s; 413 tablas / **278.260 filas** |
| Repetición de aplicación | `ya_aplicado`, sin nuevos cambios |
| Comparación independiente | Las 413 tablas coinciden con las huellas de la copia limpia obtenida en las fases anteriores; **0 diferencias** |
| Respaldo antes de revertir | Dump del clon, incluidos datos y bitácora, con SHA-256 e índice comprobados |
| Simulación de reversión | ROLLBACK completo, 6,194 s; conserva el resultado limpio |
| Reversión | COMMIT, 6,125 s; **278.543 filas**, catálogo y 403 secuencias iguales al inicio |
| Repetición de reversión | `ya_revertido`, sin nuevas inserciones ni actualizaciones |
| Verificación final del clon | `verificado_antes`: 413 tablas / 278.543 filas |
| Verificación de la copia limpia original | `redil_mejora_bd_ensayo_20261028`: 413 tablas / 278.260 filas intactas; usuarios protegidos y vínculo 1736→9350 conservados |

Las pruebas también comprueban que una fila cambiada, una dependencia nueva, un cambio de catálogo, una diferencia de secuencias, un SHA incorrecto o un `search_path` inesperado detienen el proceso. Fallos provocados después de actualizar filas o después de reinsertarlas revierten la operación completa, incluidas las FK retiradas, y conservan el estado correcto de la bitácora.

**Estado final de las bases:** el clon del ejecutor queda **revertido**, como prueba del retorno al estado anterior; la copia limpia original permanece **conciliada e intacta**. Ninguna base de producción fue consultada o modificada.

### Evidencias y uso local

Directorio privado: `storage/app/private/mejora-bd-20261028/ejecutor-local/`.

- `manifiesto.json`: SHA-256 **`d0af0859a742cb3f07c029d9d84394a25b4cb7b43a74e6b7a8137c2ff35e586b`**. Contiene imágenes de filas y debe permanecer fuera de Git.
- `antes-reversion.dump`: **10.433.334 bytes**, SHA-256 **`9c541ac9fe756863f3ea7ec632771d2880ea71cbff419b7f807fa2bbb3e16149`**; metadatos en `respaldo-antes-reversion.json`. Se comprobó su índice; este dump adicional no se restauró. Sí se restauró el respaldo anterior a la conciliación para crear el clon del ensayo.
- `comparacion-independiente.json`: comparación del estado aplicado contra la limpieza anterior.
- `resultado-*.json`: preparación, simulaciones, aplicaciones, repeticiones y verificaciones.
- `pruebas-ejecutor.txt`, `codigo-ensayado.json`, `restauracion.log`: resultado observado de PHPUnit, hashes de los tres archivos de código y registro de restauración.
- `mejora_bd_control.ejecuciones`: bitácora transaccional dentro del clon; estado final `revertido`.

Ejemplo **solo local**, desde la raíz del proyecto; `verificar` no aplica limpieza:

```bash
/opt/homebrew/opt/php@8.2/bin/php artisan bd:limpieza-local verificar \
  --plan=storage/app/private/mejora-bd-20261028/ejecutor-local/manifiesto.json \
  --sha256=d0af0859a742cb3f07c029d9d84394a25b4cb7b43a74e6b7a8137c2ff35e586b \
  --no-interaction
```

Para un nuevo ensayo local se usan explícitamente `simular`, `aplicar`, `simular-reversion` y `revertir`, con el mismo plan/hash, siempre que la verificación previa coincida. Si cambia el código del servicio, las fuentes o el respaldo, el manifiesto se rechaza y se debe preparar/revisar otro; no editar los hashes para saltarse esa comprobación.

**Pendientes para Crecer:** paquete aislado y revisado, motor/runtime compatibles, migración mediante CLI de Stancl y registro de batch, respaldo reciente y contraste de operaciones nuevas, adaptación productiva con bloqueos acotados, recuperación completa pre-DDL, aceptación funcional y ventana operativa. Los tiempos locales no se usan para prometer tiempos de producción. No hubo cambios en `.env`, dependencias o migraciones, ni commits, push o despliegues.

## Paquete aislado y revisión para Crecer — 2026-10-28

**Resultado: primer paso completado; candidato NO apto para desplegar todavía.** La autorización más reciente permite desplegar exclusivamente este trabajo si supera las comprobaciones. La decisión de no desplegar en esta fase responde a los bloqueos técnicos que se enumeran abajo, no a una falta de permiso del responsable. No hubo conexiones ni cambios en producción, cPanel, AWS o GitHub; tampoco commit, push ni cambios en el índice Git.

### Contenido y separación

Directorio privado y excluido de Git: `storage/app/private/mejora-bd-20261028/paquete-crecer-20261028/`.

- **30 archivos candidatos de aplicación:** 28 PHP —incluida la migración— y las dos vistas Blade financieras. El manifiesto enumera cada ruta, procedencia y hashes antes/después.
- **4 archivos de soporte fuera del despliegue:** `MejoraBdFinanzasTest.php`, `LimpiezaBdTest.php`, `EjecutarLimpiezaBd.php` y `EjecutorLimpiezaBd.php`. Los dos últimos mantienen su restricción exclusiva a la copia local. Los parches de pruebas y herramientas locales están separados.
- `agenteMejoraBd.md` es documentación adicional de la tarea; no es uno de los 30 archivos de aplicación.
- Fuera del paquete: puntos 4 y 9, permisos, usuarios, novedades, ajustes académicos previos, configuraciones, dependencias, `.env`, credenciales, dumps, filas de clientes y archivos de usuarios. No se usa `deploy.sh` ni un despliegue de carpetas completas.

Se preservaron las 22 preimágenes PHP modificadas y se cotejaron con el manifiesto del inicio. Para las dos vistas, no incluidas en aquella copia inicial, se verificó que aplicar a Git HEAD las transformaciones del script original reproduce exactamente sus archivos actuales. Se conservaron ese script y los manifiestos fuente en `procedencia/`.

La comparación detectó **dos diferencias previas que no pertenecen al lote**:

1. `Matricula.php`: hook `deleting` que elimina el estado académico de cualquier matrícula.
2. `TaquillaController.php`: ampliación de la anulación de una compra a todas sus matrículas y eliminación de su estado académico.

Se conservaron en el workspace, pero se excluyeron de la integración candidata. El parche original de Taquilla no aplicaba directamente a HEAD: se trasladó la corrección de `compra_id` al bloque existente sin incorporar el bucle ni el borrado previo. **No se sobrescribió ninguno de esos dos archivos locales para preparar la integración.**

### Artefactos para revisión

Base de integración: **`c6abdb89ced668bfcebcaefc7f9df00a8c884482`**, revisión local de `main`. No se afirma que coincida con la revisión remota actual.

| Artefacto | Uso |
|---|---|
| `manifiesto.json` | Inventario de los 34 archivos, preimágenes, resultados, integración sobre HEAD y hashes de evidencias |
| `crecer-aplicacion.patch` | Cambios de los 30 archivos de aplicación sobre la revisión Git indicada, excluyendo los dos cambios previos |
| `crecer-reversion-codigo.patch` | Retorno exacto del código candidato a esa revisión; **no es rollback de esquema ni datos** |
| `cambios-aplicacion.patch` y `deltas/` | Diferencias originales contra el inicio del trabajo, para integrar conservando modificaciones previas si también existen en destino |
| `cambios-pruebas.patch` / `cambios-solo_local.patch` | Pruebas financieras y herramientas/pruebas locales, separados del despliegue |
| `antes/`, `despues/`, `integrado/`, `procedencia/` | Evidencia privada de separación; no subir esos directorios completos a un servidor |
| `revision.json`, `validacion-paquete.json` | Hallazgos, límites, aplicación/reversión comprobadas y contraste con HEAD |
| `pruebas-integradas.xml` | Resultado final de las pruebas con las clases del candidato aislado |
| `paquete-crecer-candidato.zip` | Paquete de revisión: manifiesto, los dos parches de código integrado, revisión y resultado de pruebas. Sin datos de BD ni ejecutor local |
| `SHA256SUMS` | Huellas del manifiesto, parches integrados y ZIP |

SHA-256 del manifiesto: **`bdb1f8bb0d7fbc3c9498b9b7f728c9a6eac7bde31d7087af2f52dd9486494efa`**.
SHA-256 del ZIP: **`661a2af3aeef20029a654f9575d9890bcda62d2ae76ed8cc330fd768cbfd86b3`**, **81.832 bytes**.

No aplicar estos parches a un destino desconocido. Primero contrastar las preimágenes y revisar sus diferencias; nunca usar el snapshot integrado para borrar personalizaciones remotas. Si cambia el código o se integra otra revisión, regenerar y volver a validar el candidato y sus hashes. La reversión de código exige el mismo control de preimágenes y coordinación con el estado de la base.

### Hallazgos corregidos dentro del lote

**Auditoría:** `bd:auditar-mejoras` calculaba huérfanos pero omitía esa condición en `apto_para_promover`. Se agregó `array_sum($huerfanos) === 0`. La regresión creó un vínculo huérfano sin FK pendiente: antes recibió código 0 cuando debía recibir 1; después devuelve fallo y `apto_para_promover: false`. Otro caso comprueba salida satisfactoria sin incidencias. El indicador sigue siendo una comprobación limitada de integridad, no una autorización automática para desplegar.

**Dependencia oculta:** la prueba del paquete sin el hook previo de `Matricula` dejó dos vínculos académicos cuando debía conservar uno. `EstadoFinancieroService::limpiarReservasFallidas` ahora elimina explícitamente la relación `estadoAcademicoClase` de la reserva seleccionada antes del soft delete, dentro de la misma transacción. No requiere publicar el hook ajeno ni amplía la limpieza a matrículas de otras compras o referencias legacy. La misma regresión pasa con las clases aisladas. Se conserva el resultado fallido previo en `pruebas-integradas-dependencia-detectada.xml`.

**Observación pendiente, sin cambio de política:** el método heredado `Matricula::eliminarMatriculaCompletaPorId` todavía filtra inscripciones con `estado != 1`, lo que incluye finalizadas en estado 3. La búsqueda estática no encontró llamadores fuera de su envoltorio en la misma clase. No se utiliza en el servicio financiero ni en el ejecutor probado. No usarlo para la limpieza de Crecer; revisar su contrato y dependencias antes de habilitar una nueva llamada. No se introdujo una depuración adicional para resolver esta observación.

### Validación de esta revisión

- Aplicación y reversión de los **34 deltas originales** en una carpeta aislada: resultado idéntico a los hashes esperados.
- Integración y reversión de los **30 archivos de aplicación** sobre copias de Git HEAD: preimágenes recuperadas exactamente, sin cambios previos ajenos.
- Sintaxis de los **32 archivos PHP** correcta; las dos vistas se compilan con Blade y el PHP generado pasa la comprobación sintáctica. Los 28 PHP del candidato integrado también pasan sintaxis.
- **28 pruebas / 138 aserciones aprobadas** usando un bootstrap que carga explícitamente las clases del candidato integrado, incluidas las dos versiones sin cambios previos. Duración de PHPUnit: **8,646 s**. El resto de dependencias/configuración procede del workspace; esto no sustituye un ensayo completo de despliegue ni la aceptación funcional del destino.
- Pint aprobado para los tres PHP editados durante esta revisión: auditoría, servicio financiero y pruebas. No se modificaron dependencias, `.env` ni la migración.
- Verificación posterior en solo lectura, **20:23:46 UTC / 15:23:46 Colombia**: las **413 tablas / 278.260 filas** del clon limpio mantienen las huellas esperadas; usuarios protegidos y asignación 1736→9350 intactos; **0 restricciones pendientes**. La lista de cinco tablas modificadas de esa evidencia pertenece a la limpieza anterior, no a esta revisión.
- No se repitieron las 12 pruebas del ejecutor, cuyo código no cambió, ni la suite general, conforme a la elección previa. Su evidencia anterior permanece válida para el ensayo local descrito en su apartado.

### Por qué no se desplegó

1. **Los datos y el código deben avanzar coordinados.** La migración añade `matriculas.compra_id` y `pago_id`, pero no concilia el histórico. Los consumidores nuevos usan esas columnas. Publicar solo el código/DDL puede dejar matrículas históricas sin resolver. El ejecutor disponible está deliberadamente restringido a localhost; no se lo habilitó para producción.
2. **No está probada la ruta completa en el motor del destino.** El origen observado fue PostgreSQL 11.21 y los ensayos se hicieron en 18.6. Faltan la ejecución tenant por CLI/Stancl, su batch real y la recuperación completa pre-DDL en un motor compatible. La reversión selectiva de datos ya probada no deshace el DDL y la migración no permite `down()`.
3. **Falta una instantánea reciente y un plan productivo acotado.** Las decisiones de limpieza parten del respaldo de las 11:28:05 Colombia. No se pueden forzar sobre filas que hayan cambiado después ni trasladar a producción el bloqueo de las 413 tablas del ejecutor local.
4. **El código es compartido.** Hay que verificar columnas/datos de los demás tenants atendidos por esa instalación y contrastar el código remoto. La integración sobre Git local no resuelve esa compatibilidad.
5. **Falta la aceptación y recuperación operativa del destino.** Continúa pendiente el circuito específico cPanel → GitHub → EC2 del proyecto, con revisión de archivos remotos, pruebas funcionales de pagos/matrículas/ofrendas y respaldo/restauración comprobados antes del corte.

El siguiente paso técnico es el ensayo completo en un clon compatible con producción, partiendo de una copia reciente y usando este paquete delimitado. La autorización del responsable para promover exclusivamente este lote permanece vigente; no se requiere volver a pedirla por haber concluido esta revisión.

## Ensayo compatible y destino directo EC2 — 2026-10-28

**Resultado: el ciclo de Crecer pasa en el clon compatible; la promoción del paquete completo NO pasa todavía.** No se publicó código ni se ejecutó DDL/DML en producción. El responsable indicó omitir cPanel: esa etapa deja de formar parte de esta entrega. Antes de la indicación se había iniciado una lectura de estado allí; no se subieron archivos ni se ejecutaron pruebas o migraciones en cPanel. No se continúa esa vía.

### Respaldo reciente y destino comprobado

- Destino comprobado: EC2 privado `i-09aeda49745811014`, `ip-10-10-20-46`, usuario `ubuntu`, aplicación `/var/www/html/redil-cloud`, conexión por bastión. No es un despliegue ECS.
- Base de la aplicación: `redil_central`, PostgreSQL **11.21**, UTF8, locale `en_US.UTF-8`. Tenants observados: `crecer` → `crecer_2025` y `migracion` → `migracion_2025`.
- Respaldo consistente iniciado el **28-10-2026 a las 20:41:03 UTC / 15:41:03 Colombia**, con instantánea compartida entre el dump, los conteos y las huellas del tenant. Incluye **836 tablas**, de las cuales **413** pertenecen a Crecer.
- Archivo original: **19.367.995 bytes**, SHA-256 **`188bb3a48ca63f6069b848629fc43f5fff4068b8c0d3b9c496a3e98c0476d8e7`**. `pg_dump` remoto 14.24; el archivo se restauró sin transformar su contenido.
- Copia privada en EC2: `/home/ubuntu/redil-deploy-backups/mejora-bd-compatible-20261028-204103/redil_central.dump`. Copia local verificada: `storage/app/private/mejora-bd-20261028/ensayo-compatible-20261028/respaldo/redil_central.dump`.
- `manifest.json` conserva conteos de las 836 tablas y huellas de las 413 tablas de Crecer tomadas en la misma instantánea. El dump y los manifiestos contienen datos privados; no subirlos a Git ni a una ruta pública.
- No se pudieron consultar los clústeres mediante la API RDS por `AccessDenied` en `rds:DescribeDBClusters`. La conexión SQL sí funciona. No se afirma que PITR esté configurado ni que el motor sea Aurora por el nombre del endpoint.

La copia reciente contiene **278.824 filas en Crecer antes del DDL**. Incluye usuarios, roles, asignaciones y otros registros nuevos respecto de la mañana. Se conservaron: las preimágenes de las **373 operaciones autorizadas** todavía coinciden con sus evidencias originales, sin ampliar la limpieza a nuevas filas.

### Motor, aplicación aislada y migración

Se construyó PostgreSQL **11.21** desde su código fuente oficial con comprobación SHA-256, dentro de una imagen local `redil-mbd-pg:11.21`. El contenedor `redil-mbd-pg1121-local-20261028` expone únicamente `127.0.0.1:55431`; sus datos están en un volumen independiente. El cliente fija UTC para comparar timestamps con el origen. Esta prueba coincide en versión mayor y menor del motor, pero no reproduce hardware ni carga de producción.

La aplicación aislada parte de `c6abdb89ced668bfcebcaefc7f9df00a8c884482` y aplica exclusivamente `crecer-aplicacion.patch`. Usa dependencias copiadas, sin actualizarlas. El `composer.lock` coincide con EC2: SHA-256 `0380639e3f5ef37ff47fe0630ffbe62df177643a97f114ea5ba16ea5f953c6d1`. Laravel observado **12.53.0**, Livewire **3.7.11**, Stancl **3.9.1**. PHP local **8.2.34**; EC2 **8.3.36**: sigue pendiente la aceptación del paquete en el runtime y las personalizaciones efectivas del servidor.

Solo en la base clonada se sustituyó el enrutamiento de `public.tenants` por conexiones locales para ambos tenants. No se reutilizaron credenciales productivas en la configuración del ensayo, ni se alteraron los `.env` del workspace o de EC2. No se iniciaron servidor web, scheduler ni workers; las pruebas bloquean HTTP externo y simulan correo/colas.

La migración se ejecutó mediante el CLI real de Stancl, con tenant y archivo absoluto explícitos, `--realpath --force --no-interaction`. No se ejecutaron otras migraciones pendientes ni seeders.

| Comprobación | Resultado observado |
|---|---|
| Restauración inicial completa | 836 tablas recuperadas; conteos coincidentes y 413 huellas de Crecer verificadas contra el origen |
| Migración de `crecer` en el clon | **584,69 ms**, registro **509**, batch **15** |
| Repetición de la misma migración | `Nothing to migrate` |
| Migración de `migracion` en el clon | **575,77 ms**; no implica conciliación de sus datos |
| Pruebas financieras del paquete | **28 pruebas / 138 aserciones**, 0 fallos, 0 errores, 0 omitidas |
| Pruebas del ejecutor compatible | **12 pruebas / 51 aserciones**, 0 fallos, 0 errores, 0 omitidas |

Se mantuvieron las pruebas específicas según la elección del responsable; no se ejecutó la suite general.

Para PostgreSQL 11 fue necesario convertir los identificadores del catálogo de tipo `name` a `text` antes de aplicar `COLLATE "C"`. La adaptación está en el ejecutor privado del ensayo. También se ajustaron las guardas de base/puerto/schema y los conteos esperados de las copias privadas de las pruebas al nuevo respaldo. El servicio y comando originales de limpieza siguen restringidos a su entorno local anterior; **ninguno se ha habilitado para producción**.

### Limpieza y reversión confirmadas

Directorio de evidencia de este ensayo: `storage/app/private/mejora-bd-20261028/ensayo-compatible-20261028/`.

Manifiesto: `plan-compatible.json`, SHA-256 **`43434a3cb5f2c9a5c81f73fb48a8d18201e32b1d639adc0f8c0d56bef346400d`**. Incluye las preimágenes originales, respaldo, código del ejecutor, huellas de las 413 tablas, catálogo y 403 secuencias. **Es exclusivamente local; no copiarlo a producción para aplicarlo allí.**

| Paso real fuera de PHPUnit | Resultado | Duración local |
|---|---|---:|
| Simulación de aplicación | `simulado_aplicado` | 9,606 s |
| Aplicación confirmada | **283 eliminaciones y 90 actualizaciones** | 12,662 s |
| Repetición de aplicación | `ya_aplicado`, sin duplicar cambios | 6,909 s |
| Auditoría de Crecer limpio | `apto_para_promover: true` para sus comprobaciones de integridad | — |
| Simulación de reversión | `simulado_revertido` | 9,306 s |
| Reversión confirmada | `revertido`, recupera las imágenes anteriores | 12,902 s |
| Repetición de reversión | `ya_revertido`, sin duplicar registros | 4,827 s |

Después de aplicar, Crecer contiene **278.542 filas** y **42 matrículas**; no hay matrículas sin conciliar, estados de pago incompatibles, restricciones pendientes, pares duplicados ni huérfanos de las seis relaciones auditadas. La verificación integral exige las huellas esperadas de las 413 tablas, por lo que conserva también usuarios, asignaciones protegidas e inscripciones sin pagos fuera del lote. Las bajas históricas no se reactivaron.

Antes de revertir se creó `antes-reversion-pg11.dump`: **19.536.525 bytes**, SHA-256 **`0bcd87742c5e07ee36236d5ee59c9f9e498c7323bea17b0f9bbbeb585153aa63`**. Su índice se comprobó; este respaldo del estado limpio **no se ha restaurado**.

Estado final del clon de ensayo: **revertido**, con las **413 tablas / 278.825 filas** posteriores a la migración y anteriores a la limpieza. La fila adicional frente al dump original es el registro de la migración. Se verifican las huellas completas, catálogo y 403 secuencias; la bitácora transaccional del operador queda fuera del esquema tenant. La reversión selectiva conserva el DDL y vuelve a dejar las siete restricciones históricas `NOT VALID`, tal como estaban antes de la limpieza.

La recuperación **pre-DDL** se probó por separado restaurando el dump original en `redil_crecer_recuperacion_20261028`. Sus **836 conteos y huellas coinciden exactamente con la primera restauración antes de modificar el enrutamiento local**. Además se comprobó que Crecer no tiene las tres nuevas columnas de matrícula, índices/restricciones `mbd_` ni registro de la migración. Esa base conserva **278.824 filas de Crecer** y no se usa con Laravel porque contiene el enrutamiento original del respaldo.

Evidencias principales: `pruebas-financieras-pg11.xml`, `pruebas-limpieza-pg11.xml`, `migracion-crecer.log`, `estado-migracion.json`, `limpieza-*.json`, `reversion-*.json`, `estado-final-revertido.json`, `auditoria-crecer-limpio.json`, `auditoria-migracion.json`, `comparacion-recuperacion-completa.json` y `recuperacion-pre-ddl.json`. Los tiempos locales no son compromisos de duración en EC2.

### Bloqueos concretos de la promoción

**1. El otro tenant no supera la auditoría del código compartido.** En la copia reciente de `migracion_2025`, después de migrar el esquema, hay **68 matrículas**, de las cuales **52 siguen sin conciliar**: 43 referencias ambiguas, un candidato a pago, uno a compra y siete sin coincidencia. Hay **45 estados de pago incompatibles**, **7 restricciones sin validar** y **15 vínculos huérfanos** en las relaciones auditadas. `bd:auditar-mejoras --tenant=migracion` devuelve **exit 1 / `apto_para_promover: false`**. La migración por sí sola no resuelve ese histórico. Los consumidores nuevos enlazan matrículas mediante `compra_id`/`pago_id`; publicar el código común sin resolver o aislar este tenant puede dejar su histórico fuera de los flujos financieros. No se trasladan automáticamente a él las decisiones de borrado de Crecer. Hace falta un plan propio de conciliación o aislamiento comprobado de la activación antes de publicar.

**2. El operador productivo todavía necesita adaptación y ensayo.** El ejecutor compatible sigue bloqueando las **413 tablas** del clon y comparando su estado completo. No se lo debe habilitar en EC2 cambiando únicamente host/base. Se deben acotar los bloqueos a las 15 tablas modificadas y a las dependencias realmente necesarias, revisar relaciones sin FK, impedir escrituras concurrentes en el alcance y probar el mismo operador de producción en local. Un plan nuevo debe tomar las preimágenes autorizadas contra otro respaldo del momento del corte, abortando ante filas afectadas nuevas o modificadas; no recalcular decisiones de negocio por similitud.

**3. Falta la aceptación operativa final de EC2.** El HEAD remoto coincide con la base del paquete, pero el árbol remoto tiene **440 entradas de estado Git**, incluidos cambios ajenos. Dentro de las 30 rutas del paquete, únicamente `Matricula.php` y `TaquillaController.php` tienen cambios previos, que coinciden con las preimágenes conservadas. Deben preservarse mediante los deltas originales; no reemplazar esos archivos por las versiones limpias de HEAD. También falta probar la versión combinada con el runtime PHP 8.3 y sus consumidores remotos antes de activar.

La lectura operativa comprobó aplicación fuera de mantenimiento y unos **26 GB libres**. No se observaron procesos Artisan en esa instantánea; no basta para demostrar ausencia de escritores. El crontab de `ubuntu` contiene trabajos de otra aplicación, `/var/www/html/vision`; **no desactivarlos ni modificar ese proyecto**. La ausencia de salida de Supervisor o del crontab de `www-data` tampoco acredita por sí sola que no existan tareas en otros usuarios, timers, cron del sistema o clientes externos. La primera lectura SSH falló por un túnel cerrado; se restableció por el bastión y la segunda terminó correctamente, sin mutaciones.

### Secuencia pendiente para ejecución y reversión directa en EC2

1. Resolver la compatibilidad del tenant compartido y completar el operador acotado. Repetir las pruebas afectadas y el ciclo real con el código final; conservar el alcance de los 30 archivos y registrar cualquier adaptación estrictamente necesaria. No promover mientras haya un resultado de aceptación negativo.
2. Preparar la revisión Git aislada y el parche específico para las preimágenes remotas, incluyendo la reversión de código que preserve personalizaciones. No incluir puntos 4/9, cambios del otro desarrollador, secretos, dumps, dependencias ni archivos de usuarios. **Omitir cPanel.**
3. Revalidar host, tenant, código y esquema; identificar entradas web/callback, colas y tareas que escriben en el alcance. Coordinar una pausa acotada y verificable, sin detener cron global ni trabajos de `vision`. Preparar recuperación de los servicios pausados incluso ante error.
4. Crear un **nuevo respaldo consistente previo al corte**, verificarlo y confirmar que ninguna fila de las 373 operaciones aprobadas haya cambiado o adquirido dependencias nuevas. Guardar las preimágenes del código remoto. La copia de las 15:41 no sustituye este respaldo futuro.
5. Ejecutar únicamente la migración del paquete con tenant y ruta absolutos explícitos. No lanzar todas las migraciones pendientes ni seeders. Registrar batch, conteos, límites de espera y resultados por tenant del plan compatible.
6. Preparar el manifiesto productivo con identidad exacta y huellas del corte; simular la limpieza y aplicar solo si coincide. Confirmar auditoría, secuencias, usuarios/roles/asignaciones e inscripciones protegidas, y bitácora antes de activar los consumidores nuevos.
7. Activar únicamente el paquete, preservando los dos cambios previos; validar pagos, matrículas y reportes en el runtime efectivo sin crear cobros reales de prueba. Reanudar únicamente los procesos pausados, comprobar salud y conservar evidencias de código/DB.
8. **Ante fallo:** mantener pausadas las escrituras del alcance. Si una transacción de migración o limpieza falla, comprobar su rollback y el estado real antes de decidir. Si la limpieza ya confirmó, usar su reversión selectiva solamente cuando coincidan las postimágenes y no existan operaciones nuevas; nunca sobreescribir actividad posterior para hacer pasar el plan. Revertir el código mediante las preimágenes revisadas, sin `reset --hard` ni `stash` masivo. La migración tiene `down()` bloqueado y no debe invocarse como rollback genérico.
9. Si hace falta recuperar el estado **anterior al DDL**, restaurar primero el respaldo en una base aislada y verificarlo; preparar el retorno del tenant manteniendo datos posteriores y otros tenants. **No restaurar indiscriminadamente `redil_central` sobre la base viva**, porque contiene más de Crecer. La recuperación completa local acredita el respaldo, no una conmutación productiva automática.

La autorización de negocio para desplegar solo este paquete sigue vigente. La detención responde a los resultados técnicos anteriores, no a cPanel ni a una solicitud pendiente de permiso. En esta fase no hubo commit, push, cambios de código activo, migraciones ni limpieza en producción; sí un respaldo privado y consultas de lectura desde EC2.

## Ejecución directa en EC2 — continuación autorizada

El responsable reiteró «ya se puede desplegar en ec2» y confirmó que `migracion` **es exclusivamente de pruebas y puede conservar su histórico pendiente**. Queda resuelto ese bloqueo de alcance: se migra su esquema para admitir el código compartido, sin limpiar ni finalizar su histórico. La limpieza corresponde únicamente a Crecer. cPanel sigue excluido.

La entrega se prepara por hashes y preimágenes de las 30 rutas, conservando los dos cambios previos de `Matricula` y `TaquillaController`. El estado remoto se volvió a contrastar y coinciden las preimágenes. Se utiliza la carpeta privada `/home/ubuntu/redil-deploy-backups/mejora-bd-release-20261028/`; subirla allí no activa la aplicación. El paquete inicial de transporte tiene SHA-256 `6870641739b09c4f0c39869b88b78c9b1c52aa4bb298b947c5ba2e44b9ed73cc`. Las revisiones posteriores del operador se identifican en `revision-final.json`; ese hash inicial no representa por sí solo el operador final.

### Operador y corte transaccional

- Se sustituyó el bloqueo global de 413 tablas por **27 tablas**: las modificadas y sus dependencias inventariadas, incluidas referencias sin FK conocidas. El operador compara ese inventario antes de actuar y conserva las verificaciones globales de datos, catálogo y secuencias.
- Guardas explícitas separan el clon local del EC2 autorizado: host, base, esquema, versión PostgreSQL, usuario de conexión, puerto, CLI y mantenimiento activo. La revisión de cupos y movimiento nuevo también queda fijada mediante SHA-256; no se aceptan automáticamente preimágenes distintas.
- `corte.php` ejecuta el comando `migrate` con conexión y archivo explícitos, prepara el manifiesto, simula, aplica, audita y activa el código antes de confirmar la transacción externa de Crecer. La selección equivale al esquema `crecer_2025`; no ejecuta migraciones pendientes ajenas. La inicialización del tenant de pruebas usa el CLI Stancl y `www-data`.
- Antes de migrar se invalida la instancia de `Schema` resuelta por Laravel y se exige que `Schema::getConnection()` sea **el mismo objeto** que la conexión de la transacción. Esto evita que el contexto central inicial del proceso derive DDL hacia `public`.
- La activación respalda cada preimagen, conserva propietario/permisos, reemplaza únicamente las 30 rutas y comprueba que el resto del inventario PHP/Blade permanece idéntico. Ante fallo antes del commit se revierte la transacción y, si se activaron archivos, se restauran esas preimágenes. Si el commit llegó a iniciarse y su resultado es incierto, no se supone un rollback: se conserva mantenimiento para comprobar el estado real.
- Se verificaron cron de sistema/usuarios y timers. Los trabajos observados pertenecen a otros proyectos; no se detuvieron ni modificaron. Se comprueba HTTP 503 al entrar en mantenimiento, ausencia de transacciones pendientes y HTTP 200 al reabrir. La ejecución del corte queda registrada con `nohup` para no depender de la continuidad del túnel SSH.

Las 14 pruebas iniciales del operador acotado pasaron con **59 aserciones**: incluyeron una segunda conexión que no puede escribir pagos mientras el lote está bloqueado y sí puede adquirir el bloqueo de escritura de usuarios. Las 28 pruebas financieras pasaron con **138 aserciones** usando las dos personalizaciones que se conservarán en EC2. También se ensayó el ciclo completo desde un clon sin la migración: la reversión externa recuperó las 413 tablas/278.824 filas originales, eliminó las columnas añadidas y revirtió el registro de migración. No se reiniciaron secuencias para ocultar posibles huecos de IDs producidos por transacciones abortadas.

### Intentos detenidos y movimiento posterior preservado

1. El primer corte creó respaldo y se detuvo al inicializar el tenant de pruebas por permisos de carpetas del usuario SSH. Se reabrió la aplicación sin migrar Crecer ni activar código. Se preparó una copia privada del archivo de migración para ejecutarlo como `www-data`, sin alterar permisos generales.
2. El segundo completó la migración de `migracion`, pero detectó que `Schema` reutilizaba la conexión central al comenzar la migración de Crecer. La transacción se revirtió y se reabrió la aplicación. La corrección de la conexión se ensayó desde una restauración pre-DDL, no solo repitiendo una migración ya aplicada.
3. El tercero detectó una preimagen distinta en `horarios_materia_periodo.id=67`; revirtió el DDL de Crecer y reabrió la aplicación sin activar código. No se forzó el manifiesto original.

La investigación de solo lectura identificó una operación posterior a la evidencia original, creada el `2026-10-28 19:26:14` según los timestamps almacenados: **matrícula 143, pago 209, compra 244**, actividad **67 — ESCUELAS CHL CICLO 1 2026-2027**, por **30.000**, con estado **5 — Pago Pendiente por Finalizar**. La referencia de matrícula identifica el pago 209; no existe una compra 209 que la vuelva ambigua, y el usuario coincide con la compra 244. No se considera prueba histórica ni se finaliza ese pago.

La revisión conserva todos sus datos y agrega exclusivamente los vínculos `compra_id=244`, `pago_id=209`, `estado_pago_id=5` a la matrícula. El horario 67 pasó de 47 a 46 cupos por esa reserva; eliminar las tres matrículas de prueba originales libera tres cupos y lo deja en **49**, manteniendo el timestamp actual. No se lo devuelve a 50 ni se elimina la matrícula nueva. El alcance pasa de **283 eliminaciones / 90 actualizaciones** a **las mismas 283 eliminaciones / 91 actualizaciones**. Las imágenes actuales del pago 209 y la compra 244 se comprueban íntegramente como registros protegidos.

La revisión exacta está en `ajuste-revisado.json`, SHA-256 **`511e46bd642d2427288931947622eaa2a64b0911ecba4418cc851a418aafc867`**. Se restauró y verificó otro respaldo reciente, SHA-256 **`6f9a03f24fa68a351925f2421ca9cb15d2b02c042881695b4c781499f9afc9a5`**, con **836 tablas** y **278.958 filas de Crecer**. Incluye 134 filas adicionales respecto del primer ensayo compatible; se preservan fuera de los cambios explícitos. El ciclo integral local revisado terminó con aplicación y reversión correctas. Sus pruebas específicas agregan comprobaciones de conservación del pago pendiente, vínculos nuevos y restitución del cupo al revertir.

### Observación del workspace

La ejecución requerida de Pint con `--dirty` recorrió también archivos locales ajenos pese a recibir rutas concretas: aplicó cambios de formato y encontró un error sintáctico preexistente en `CategoriasActividad.php`. No se usó `reset` ni se reemplazaron esos archivos con versiones antiguas, para no borrar trabajo previo. **Esos cambios de formato y ese archivo no forman parte de la entrega a EC2.** Los PHP del operador se formatearon después por rutas explícitas sin `--dirty`; el paquete de aplicación procede de las copias revisadas e inmutables, cuyos hashes se comprobaron. La validación global del workspace no se presenta como aprobada.

**Validación final del operador revisado:** 14 pruebas / **67 aserciones**, 0 fallos, errores u omisiones. Junto con las 28 pruebas financieras / 138 aserciones de la versión exacta de EC2: **42 pruebas / 205 aserciones**. Se mantuvo la elección de no ejecutar la suite general.

Un cuarto intento detuvo la transacción porque el nuevo comando de auditoría aún no estaba registrado en la aplicación instalada. No activó archivos y reabrió el servicio tras rollback. Se corrigió el registro explícito mediante el Kernel antes de invocar el comando. Se reprodujo el escenario en el clon retirando temporalmente el archivo del comando de la aplicación aislada, manteniendo su clase en el paquete: el ciclo integral pasó y el archivo local se restituyó. Además se verificó en PHP 8.3 de EC2, sin ejecutar limpieza ni activar código, que `bd:auditar-mejoras` figura entre los comandos registrados del proceso del operador. Los cuatro intentos detenidos conservan sus evidencias y respaldos en `intento-01` a `intento-04` dentro de la carpeta privada de la entrega.

### Resultado confirmado del despliegue — 2026-10-29

**Entrega completada en EC2, con salida 0, transacción confirmada y aplicación abierta.** La ventana final de mantenimiento fue de **00:20:24 a 00:22:06, hora de Colombia (UTC−05:00): 102 segundos**. Esa duración corresponde únicamente al corte exitoso; hubo cuatro ventanas anteriores abortadas y reabiertas, descritas arriba.

| Elemento | Resultado comprobado |
|---|---|
| Código | 30 archivos activados; hashes finales comprobados en una conexión posterior; resto del inventario PHP/Blade intacto durante la activación |
| Crecer | `redil_central.crecer_2025`, PostgreSQL 11.21; migración **ID 511, batch 15** |
| Tenant de pruebas | Migración **ID 468, batch 15**; histórico financiero sin limpieza, según decisión expresa del responsable |
| Índices del paquete | **27 índices `mbd_`** presentes en Crecer |
| Limpieza | **283 eliminaciones / 91 actualizaciones**; las eliminaciones son exactamente las históricas autorizadas |
| Verificación del corte | **413 tablas / 278.676 filas**, con las huellas esperadas, catálogo y secuencias comprobados antes del commit |
| Auditoría posterior en proceso nuevo | `apto_para_promover: true`; 0 matrículas sin conciliar, estados incompatibles, restricciones pendientes, pares duplicados y huérfanos en las relaciones auditadas |
| Matrículas resultantes | **43 en total / 38 activas**, incluida la nueva matrícula 143 |
| Pagos resultantes | **43 en total / 40 activos**: los 42 históricos conservados están finalizados, incluidos 3 con baja histórica; el pago nuevo 209 permanece pendiente |
| Salud HTTP posterior | **Crecer 200 / migracion 200**, fuera de mantenimiento |

Se verificaron en solo lectura, con el código instalado y PHP 8.3, las relaciones Eloquent de la matrícula 143 y el servicio de totales por moneda. El total nominal de pagos activos es **1.200.000 COP**: incluye los **30.000 COP pendientes** del pago 209; no debe interpretarse ese total como dinero confirmado. Los 39 pagos históricos activos y finalizados suman **1.170.000 COP**.

Comprobaciones específicas: usuario **31287** conservado; asignación **1736** en `encargados_grupo` al grupo **9350** conservada; pago **137** y matrícula **64** conservados; pagos **135/136** y matrículas **62/63** ausentes conforme a la depuración autorizada. Los pagos **2/3/4** mantienen su baja histórica. El pago **209** conserva estado **5**, la matrícula **143** sigue `pendiente` y queda enlazada a la compra **244**; el horario **67** tiene **49 cupos disponibles**. Las verificaciones completas del manifiesto protegen también las inscripciones sin pagos, usuarios, permisos, roles y demás datos fuera de las imágenes modificadas.

**Manifiesto productivo confirmado:** SHA-256 **`8d180d8f55184e033b718bf26b2dc353e96a42919025699218eab7d28585fe7d`**. La bitácora `mejora_bd_control.ejecuciones` registra ese manifiesto como **`aplicado`**, confirmado en la misma transacción que la limpieza. La simulación productiva tardó **19,720 s** y la aplicación **18,992 s**; esas duraciones no incluyen todo el corte.

### Respaldo definitivo y evidencia de reversión

- Respaldo previo al corte exitoso: `/home/ubuntu/redil-deploy-backups/mejora-bd-release-20261028/respaldo/redil_central.dump`, **19.399.677 bytes**, SHA-256 **`a1c8168acfbaeae6e7f21fdbe8b6302e7eb054c747e565bbbf3eb7622fc3821b`**.
- Copia local verificada: `storage/app/private/mejora-bd-20261028/despliegue-ec2-20261028/evidencia-ec2/respaldo/redil_central.dump`.
- Ese respaldo **definitivo también se restauró**, después de descargarlo, en una base local nueva: **`redil_crecer_respaldo_corte_20261029`**, PostgreSQL 11.21. Se verificaron **836 tablas**, sus conteos y las **413 huellas de Crecer / 278.958 filas previas al corte**. El registro de esta migración de Crecer está ausente en la copia restaurada. No se sobrescribió otra base ni se conectó Laravel a esa copia con el enrutamiento original del respaldo.
- Preimágenes de código: `codigo-antes/`, metadatos de permisos/propietarios y `codigo-antes-hashes.json` en la carpeta privada remota; copia descargada en `evidencia-ec2/`. Sus hashes coinciden con las preimágenes revisadas de cada archivo existente. Los archivos nuevos del paquete no sustituyen preimágenes inexistentes.
- Scripts del operador, `revision-final.json`, `ajuste-revisado.json`, `plan-ec2.json`, resultados, auditoría y logs del corte también se descargaron. Se comprobaron el hash del ejecutor contra el manifiesto y los hashes de la revisión operativa final.
- Evidencias locales de cierre: `resultado-validado.json`, `descarga-verificada.json`, `restauracion-respaldo-definitivo.json`, `evidencia-ec2/resultado-corte-ec2.json`, `evidencia-ec2/auditoria-proceso-nuevo.json`, `evidencia-ec2/validacion-posterior.json` y `evidencia-ec2/codigo-activado.json`.

**Reversión posterior al commit:** primero revisar actividad nueva, respaldar y activar mantenimiento del alcance. El operador privado `operar.php ec2 simular-reversion <SHA-256>` exige el manifiesto productivo exacto, las fuentes, el respaldo y las postimágenes; `revertir` solo puede seguir si la simulación y la revisión de estado coinciden. No omitir esas guardas ni reemplazar huellas para ignorar cambios posteriores. `activar.py revertir` restaura únicamente las 30 rutas con preimágenes verificadas, incluidos los dos cambios previos ajenos. La reversión selectiva conserva el DDL; no ejecutar `migrate:rollback` ni el `down()` bloqueado. Si se necesita retirar el DDL, usar la recuperación aislada verificada para preparar un retorno compatible que preserve movimientos posteriores y otros tenants; nunca restaurar toda la base viva indiscriminadamente.

La entrega se realizó directamente por archivos y manifiestos verificados: **no hubo commit, push ni cambio de HEAD Git**. Las futuras integraciones deben conservar el estado local de EC2 y considerar estos 30 archivos ya actualizados; no usar `reset --hard`, `clean` ni un `stash` masivo. No se ejecutaron seeders generales, actualizaciones de dependencias ni cambios de permisos de negocio. No se incluyeron novedades, cambios ministeriales o MegaInforme ni se pasó por cPanel. La observación del formateo accidental en el workspace local permanece separada de esta entrega y no se propagó al servidor.

### Retiro de bases y archivos de ensayo — 2026-10-29

Autorizado después del despliegue: retirar las copias y archivos temporales del procedimiento. Ante el inventario remoto, el usuario amplió expresamente el alcance a las **siete bases `redil_ensayo_*`** de procedimientos anteriores. Limpieza completada: **8 bases locales + 7 bases remotas eliminadas**. No se modificaron el código desplegado, los datos de Crecer ni el tenant `migracion`.

**Local:** se eliminaron las siguientes bases, comprobando previamente que no tenían conexiones:

| Motor | Bases retiradas |
| --- | --- |
| PostgreSQL 18, `127.0.0.1:5432` | `redil_mejora_bd_20261028`, `redil_mejora_bd_ensayo_20261028`, `redil_mejora_bd_ejecutor_20261028` |
| PostgreSQL 11.21, `127.0.0.1:55431` | `redil_crecer_ensayo_20261028`, `redil_crecer_ensayo_conciliacion_20261028`, `redil_crecer_pre_corte_revertido_20261028`, `redil_crecer_recuperacion_20261028`, `redil_crecer_respaldo_corte_20261029` |

Se retiraron los dos contenedores `redil-mbd-pg1121-local-20261028` / `redil-mbd-pg1121-20261028`, su volumen exclusivo, las dos redes `redil-mbd-*` y la imagen `redil-mbd-pg:11.21`. El inventario verificó que esos recursos solo pertenecían al ensayo. Los tres contenedores de cafetería siguen funcionando. PostgreSQL 18 conserva `m`, `postgres` y las plantillas.

También se eliminaron nueve dumps locales anteriores (uno vacío), la aplicación aislada con sus dependencias, las credenciales del motor retirado, el auxiliar temporal `ssh-askpass.py` y dos directorios `__pycache__`. El manifiesto registra **434.644.094 bytes de archivos retirados**, sin contar las bases ni los recursos Docker. Se conservaron los tests del proyecto, los planes y resultados que documentan las decisiones, y el paquete definitivo. Las rutas históricas de ensayos mencionadas arriba ya no son destinos operativos; la restauración final sigue acreditada por su evidencia, aunque la base utilizada para comprobarla fue retirada.

**Remoto, mediante EC2:** PostgreSQL 14 instalado en la instancia solo contiene `postgres` y las plantillas; no había clones que borrar allí. Las siete bases siguientes estaban en el PostgreSQL 11.21 remoto utilizado desde EC2:

```text
redil_ensayo_bosa_crecer_20261021_v1
redil_ensayo_cierre_crecer_20261021_v1
redil_ensayo_crecimiento_20261027_v1
redil_ensayo_lote_20261019_v1
redil_ensayo_migracion_20261018
redil_ensayo_pausa_crecer_20261021_v1
redil_ensayo_vision_crecer_20261021_v1
```

Antes de borrarlas se comprobó que no figuraban en el enrutamiento de `public.tenants` ni tenían conexiones. Se respaldaron por separado en **`/home/ubuntu/redil-deploy-backups/retiro-ensayos-20261029/`**, con SHA-256, índice y lectura completa mediante `pg_restore --file=/dev/null`; esto valida la lectura del archivo, **no constituye un ensayo de restauración en otra base**. Los siete dumps suman **21.319.386 bytes**. Las bases ocupaban **403.108.025 bytes** según PostgreSQL. Antes de cada borrado se bloquearon nuevas conexiones únicamente a esa base y se volvió a comprobar que no había sesiones. El inventario posterior coincide exactamente con el anterior menos esas siete bases. `resultado.json` conserva nombres, hashes, tamaños y resultado de cada eliminación.

En EC2 se retiraron seis dumps anteriores del procedimiento y la carpeta `/var/tmp/redil-mbd-migration-20261028/`: **116.325.919 bytes**. Se conservaron sus manifiestos y registros históricos. Se verificaron sin cambios **99 archivos del paquete definitivo**, incluidas las fuentes, preimágenes, operador y respaldo necesarios para revertir. No se ejecutó mantenimiento de la aplicación, migración, limpieza de datos productivos ni reversión durante este retiro.

**Material que permanece disponible:**

- Respaldo definitivo de Crecer, tanto remoto como local, con SHA-256 `a1c8168acfbaeae6e7f21fdbe8b6302e7eb054c747e565bbbf3eb7622fc3821b`; sus rutas son las indicadas en «Respaldo definitivo y evidencia de reversión».
- Paquete remoto completo en `/home/ubuntu/redil-deploy-backups/mejora-bd-release-20261028/`, salvo los dumps redundantes de `intento-01` a `intento-04`. Para una reversión utilizar exclusivamente el plan final y su respaldo, nunca los planes de intentos anteriores.
- Material local en `despliegue-ec2-20261028/evidencia-ec2/`, junto con `despliegue-ec2-20261028/fuentes/` y `codigo/`. El hash del ejecutor y los seis archivos fuente se verificaron nuevamente al terminar.
- Bases ajenas (`SEM_DEMO`, `vision*_prueba*`, `sem_2021_prueba`, entre otras), `redil_central`, los esquemas `crecer_2025` / `migracion_2025` y la bitácora `mejora_bd_control` conservados. La autorización adicional solo abarcó las siete bases expresamente enumeradas.

**Verificación final:** Crecer y Migración responden HTTP **200** en `/login`; inventarios locales y remotos conformes; respaldo y material de reversión íntegros. No se cambió código PHP ni se eliminaron tests, por lo que no se repitió PHPUnit. Evidencia privada completa: `storage/app/private/mejora-bd-20261028/limpieza-artefactos-20261029/` (`resultado-local.json`, `resultado-bases-ec2.json`, `resultado-archivos-ec2.json`, `verificacion-final-local.json` y logs de ejecución). Para recuperar alguna base antigua retirada, restaurar su dump en un destino aislado revisado; no sobrescribir `redil_central`.

### Reinicio de la secuencia de usuarios de Crecer — 2026-10-29

Solicitud posterior del usuario: reducir el próximo ID automático a aproximadamente 300.000. **Aplicado exclusivamente a `redil_central.crecer_2025.users_id_seq` desde EC2.** No se renumeró ni modificó ningún usuario, ni se cambiaron sus relaciones o el tenant `migracion`.

- Antes: secuencia en `1.000.000.026`, `is_called=true`; 42.524 usuarios, 20 con IDs desde `1.000.000.000`, incluidos los eliminados lógicamente. El mayor ID del tramo inferior era `249.326`. No había IDs entre `300.000` y `999.999.999`.
- Se comprobó que la secuencia solo alimenta `crecer_2025.users.id`, tiene incremento 1, caché 1 y no es cíclica. Los nombres parecidos de otras tablas corresponden a otras secuencias.
- Cambio: `ALTER SEQUENCE crecer_2025.users_id_seq RESTART WITH 300000 MAXVALUE 999999999`. El límite superior impide que la asignación automática alcance el tramo histórico ya ocupado. No se modificaron tipo `bigint`, propiedad, incremento, caché ni valor inicial registrado.
- Se ejecutó en una transacción con bloqueo breve de escrituras de `users`, límite de espera de bloqueo de 3 segundos y nueva comprobación del rango. Se probó `nextval=300000` y se reinició otra vez a `300000` antes del commit; no se insertó un usuario ficticio ni se dejó consumido ese número. PostgreSQL documenta que [RESTART es transaccional](https://www.postgresql.org/docs/11/sql-altersequence.html).
- Resultado al commit: `last_value=300000`, `is_called=false`. Los **42.524 registros completos** conservaron exactamente la misma huella `45e078b51916a65b42430cb042d15360`. Los próximos usuarios recibirán `300000`, `300001`, etc.; los 20 IDs altos existentes permanecen iguales. Crecer respondió HTTP 200 tras el cambio.

Respaldo de parámetros y estado anterior, más validación y resultado: `/home/ubuntu/redil-deploy-backups/secuencia-users-20261029/`. Evidencia local: `storage/app/private/mejora-bd-20261028/secuencia-users-20261029/`. No fue necesario recrear las bases de ensayo retiradas ni modificar código de la aplicación.

Para revertir este ajuste en el futuro, revisar actividad nueva, bloquear escrituras brevemente y restaurar el máximo anterior (`9223372036854775807`), reiniciando en un valor que supere **tanto todos los IDs existentes como el valor ya alcanzado por la secuencia**; no restaurar ciegamente `1000000027` después de nuevos movimientos. Una futura importación o ajuste genérico de secuencias debe respetar este rango deliberado: `MAX(users.id)+1` volvería al tramo de mil millones y excedería el límite nuevo. Este cambio posterior también debe tenerse en cuenta al revisar las guardas de reversión del paquete anterior.
