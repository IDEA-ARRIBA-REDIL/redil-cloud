# Contexto de Agente: Módulo de Escuelas

## Estado vigente en Crecer de EC2

**24 de noviembre de 2026.** El catálogo de Escuelas y el lote final quedaron aplicados y verificados en el tenant `crecer`, esquema `crecer_2025`.

- Respaldo de producción al corte de las **23:21:04 de Bogotá**, restaurado y cotejado en una base local distinta. Coincidieron las huellas de **420 tablas y 321.334 filas**, además de **409 secuencias y 866 restricciones**.
- Resultado confirmado en EC2. **41.069 homologaciones de 18.710 personas**, **595 altas** con Hermano Mayor (491 de Kennedy y 8 de Auditorio Principal), **4.176 pasos nuevos**, **4.896 avances**, **8 correcciones de identificación y 2 de perfil**. El historial usa cuatro períodos cerrados y 44 instancias finalizadas.
- El lote conservó las matrículas previas, los permisos de los roles, la gamificación y los diplomas. Se reconocen las cinco aprobaciones originales de Mentor por la equivalencia `26 → 665`.
- Se publicó únicamente `app/Livewire/Matricula/MatriculaModal.php` para consultar `item.id` y continuar con `DISPONIBLE`. Se repitieron los siete casos con los mismos cinco estudiantes en solo lectura. Hubo cuatro disponibles, una materia ya aprobada y dos bloqueadas. Se confirmó además el rechazo cuando falta el resultado. Los casos disponibles se detuvieron antes del guardado y hubo **cero intentos de escritura**.
- La oferta futura verificada corresponde a **CICLO 1 CHL 2026-2027**, que inicia el **8 de enero de 2027**. Mentor, Carácter y Familia se evaluaron con sus requisitos de catálogo.
- Se mantienen la escala **0–5**, el último intento aprobado válido, el detalle `Migracion masiva VISIÓN-CRECER` y las exclusiones de períodos **930, 1821, 1854 y 1954**. Las nuevas cuentas de Kennedy se asignaron a `users.sede_id = 342`.

[Registro técnico de EC2](../../migracion-crecer/PLAN_ESCUELAS_VISION_CRECER_EC2.md) · [Informe de Escuelas](../../migracion-crecer/INFORME_PROCEDIMIENTO_ESCUELAS_VISION_CRECER.md).

Las etapas locales descritas más abajo conservan su contexto y sus cifras históricas.

### C. Gestión de Asistencia

La asistencia se modela como un reporte por clase, con detalle por alumno.

- **Cabecera**: `ReporteAsistenciaClase`
  - Vincula `HorarioMateriaPeriodo` + Fecha (`fecha_clase_reportada`).
  - Campos calculados: `presentes_count`, `ausentes_count`.
- **Detalle**: `ReporteAsistenciaAlumnos`
  - Vincula: Cabecera -> Alumno (`user_id`).
  - Estado: `asistio` (bool), `motivo_inasistencia_id`.

## 3. Diagrama de Relaciones (Verificación)

```mermaid
classDiagram
    class Escuela {
        +String nombre
        +hasMany Periodo
        +hasMany Materia
        +hasMany NivelEscuela
    }
    class Periodo {
        +Date fecha_inicio
        +Date fecha_fin
        +belongsTo Escuela
        +hasMany MateriaPeriodo
    }
    class Materia {
        +String nombre
        +Boolean habilitar_calificaciones
        +belongsTo Escuela
        +hasMany ItemPlantilla
    }
    class Aula {
        +String nombre
        +belongsTo Sede
    }
    class HorarioMateriaPeriodo {
        +belongsTo MateriaPeriodo
        +belongsTo Aula
        +belongsTo Maestro
        +hasMany Matricula (Pivot)
    }
    class User {
        +String name
        +belongsToMany HorarioMateriaPeriodo (via Matricula)
    }
    class Matricula {
        +Pivot Table
        +belongsTo User
        +belongsTo HorarioMateriaPeriodo
        +belongsTo Periodo
        +decimal valor_pagado
        +hasOne EstadoAcademico
    }
    class Calificaciones {
        +decimal nota
        +belongsTo AlumnoRespuestaItem
    }

    Escuela "1" *-- "many" Periodo : Contiene
    Escuela "1" *-- "many" Materia : Oferta
    Periodo "1" --> "many" Materia : Se instancia en
    Materia "1" --> "many" ItemPlantilla : Define Evaluacion

    User "many" --> "many" HorarioMateriaPeriodo : Se matricula en
    (User, HorarioMateriaPeriodo) .. Matricula : Pivot

    Matricula --> "1" Periodo : Pertenece a
    HorarioMateriaPeriodo --> "1" Aula : Ocupa

    Note for Matricula "Pago + Academico"
```

## 4. Notas Técnicas para el Agente

- **Validación de Roles**: Siempre verificar `rolActivo` en los controladores antes de permitir acciones de administración.
- **Transacciones**: Usar `DB::transaction` al tocar matrículas, pagos o reportes de asistencia masivos.
- **Navegación**: El routing de Livewire suele estar en `routes/web.php` bajo el prefijo `escuelas/` o `admin/escuelas`.
- **Integridad de Asistencia**: Un reporte de asistencia valide que el alumno pertenezca al `HorarioMateriaPeriodo` (vía Matrícula activa) en la fecha reportada.


## 5. Preparación y resultados históricos del ensayo local (24 de noviembre de 2026)

- Trabajo exclusivamente local: base `m`, tenant `crecer`, esquema `crecer_2025`. Visión solo lectura; ninguna publicación a producción autorizada por este procedimiento.
- Evidencia y decisiones completas: `migracion-crecer/PLAN_ESCUELAS_VISION_CRECER_LOCAL.md`. Explicación compartible: `migracion-crecer/INFORME_PROCEDIMIENTO_ESCUELAS_VISION_CRECER.md`.
- Catálogo histórico: 45 materias, 21 prerrequisitos, cuatro períodos cerrados de migración. Los siguientes períodos usarán las mismas materias históricas, no equivalencias por nombre.
- Resultado acumulado: 39.562 homologaciones / 18.328 personas; 793 usuarios nuevos en las etapas de 18, 550 y 225. El lote último de 225 no tenía aprobaciones elegibles y no añadió crecimiento.
- Regla académica vigente: sistema Visión 3 (0–5), aprobado=true, nota 3–5, materia finalizada y período cerrado; último intento aprobado por fecha académica. Detalle exacto: `Migracion masiva VISIÓN-CRECER`.
- Excluir sedes Armenia, Valledupar, La Mesa, Pitalito, Villavicencio y Montería. Nuevos usuarios de Kennedy: `users.sede_id=342`, sin modificar IDs de sedes.
- **Nueva decisión: no validar períodos Visión 1854 y 1954 en las próximas ejecuciones.** El 1689 se omite de la ronda actual porque ya se trabajó. No borrar cuentas ya creadas; una persona puede tener resultados de otros períodos permitidos.
- **Scripts históricos pendientes de adaptar al nuevo filtro de períodos.** No ejecutar los SQL/Python privados anteriores directamente como si ya aplicaran esa exclusión.
- Los 33 resultados pendientes del lote de 225 proceden de 1760 (13), 1757 (4) y 1888 (16), no de 1854/1954. Confirmar nuevamente cierre y notas cuando responda el cliente.
- Seis cuentas nuevas tienen `(pendiente por validar)` en primer_nombre. Ocho casos con documento coincidente y una cuenta eliminada se dejaron intactos. No fusionar ni reactivar automáticamente.
- Aplicar crecimiento solamente por asociaciones de culminación configuradas y sin degradar estados. Evitar eventos de gamificación/hitos; verificar las tablas protegidas. No otorgar aprobación por la sola matrícula.
- Respaldar y verificar restauración local antes de escrituras; ensayar con rollback y comprobar idempotencia. No ejecutar seeders generales ni reemplazar bases. El usuario pidió no ejecutar la suite completa.
- En esta etapa local se esperaban confirmaciones del cliente antes de ampliar el ensayo.


### Actualización posterior a los cierres del cliente (24 de noviembre)

Esta actualización prevalece sobre los estados pendientes de la sección anterior:

- Exclusiones actuales de períodos Visión: **930, 1821, 1854, 1954**. Se confirmó que 930 es Conéctate Manantial Online 2025. Las exclusiones de sedes se mantienen.
- Se verificaron los cierres de 1757, 1760 y 1888. Los 33 resultados pendientes quedaron incluidos.
- Total local: **40.945 homologaciones / 18.616 personas**, tras 1.383 inserciones y 30 reemplazos por un intento aprobado más reciente. Historia anterior conservada en las correspondencias. No se usa la nota máxima como regla de selección.
- Cero usuarios nuevos y cero cambios de crecimiento en esta continuación; no hay nuevas acciones de culminación que ejecutar con la configuración actual.
- Quedan 144 resultados del período 1062 por materias sin finalizar, aunque el período está cerrado. No homologarlos automáticamente.
- `continuacion-cierres` contiene filtros explícitos y guardas de integridad; los scripts históricos anteriores no deben reutilizarse sin adaptar el filtro. Solo local, con respaldo/restauración verificados, ensayo y repetición sin duplicados. Los ocho casos conservados y la cuenta eliminada siguen protegidos.


## Cierre final del período 1062 — 24 de noviembre de 2026

Visión confirmó el período cerrado y la materia finalizada. Los 144 resultados pendientes quedaron conciliados: **142 homologaciones nuevas y 2 intentos aprobados posteriores conservados**, sin duplicar materias. Se revisaron además las otras aprobaciones de estas personas: 194 seleccionadas en total, 52 ya existentes.

Se crearon **2 usuarios locales nuevos de Kennedy con sede_id=342**, sin coincidencias de identidad detectadas. No se crearon matrículas: se importó el historial aprobado. No hubo nuevos cambios de crecimiento, porque las asociaciones vigentes de culminación no los requerían. Se preservaron los cuatro períodos excluidos, las sedes excluidas y las identidades protegidas. Detalle: `Migracion masiva VISIÓN-CRECER`.

Estado acumulado comprobado: **41.087 homologaciones para 18.723 personas**, 43.485 usuarios locales; 795 altas acumuladas, de ellas 563 de Kennedy. Producción y gamificación sin cambios.

Evidencia privada: `storage/app/private/migracion-escuelas-vision-20261123/cierre-1062/`. Respaldo previo `respaldo-local/20261124_160944/m-local.dump`, SHA-256 `e92554fd73dd6767b1bca05c3e3844b5716d6baa2c0c29b43c7df1ad31817c8d`; restauración verificada de 1.252 tablas y 620.433 filas. Ensayo con reversión y aplicación conservaron 1.247 tablas ajenas al lote y todos los usuarios anteriores. Esta sección sustituye el estado histórico de «144 pendientes».

La repetición final con reversión confirmó **cero altas, cero homologaciones nuevas y cero cambios adicionales**.


## Confirmación del usuario y próximo paso — 24 de noviembre de 2026

El usuario confirmó satisfactoria la revisión de las dos altas de Kennedy: IDs locales **302341 y 302342**, ambas en sede **342**, con la materia histórica **62 — El Camino Hacia La Libertad** aprobada, notas **4,04 y 4,09**. Los nombres, documentos e IDs de origen quedan en la evidencia privada `cierre-1062/cierre.private.json`. Esta confirmación cubre esos dos casos, no una inspección manual de todas las cuentas.

Los 144 casos de 1062 están resueltos. El estado acumulado sigue siendo **41.087 homologaciones / 18.723 personas / 795 altas locales**. No hay una carga pendiente de esos 144 casos. Esta actualización es documental: no ejecutó escrituras en bases, migraciones, seeders ni despliegues.

### Secuencia recomendada antes de producción

1. Preparar una conciliación final de los períodos permitidos con conteos por período, escuela y sede, diferenciando personas, resultados e intentos descartados; mantener separados los cuatro períodos excluidos y los casos de identidad pendientes.
2. Resolver con el cliente las seis cuentas marcadas `(pendiente por validar)` y revisar los casos locales sin coincidencia en Visión. Conservar los ocho casos de igual documento y la cuenta eliminada conforme a la decisión vigente.
3. Preparar un ensayo de actualización sobre un **clon local reciente de Crecer de producción**, con respaldo restaurable verificado, recalculando correspondencias y diferencias. Los IDs de las altas locales no deben imponerse sobre producción. No reutilizar contraseñas ni correos ficticios de las cuentas de ensayo para altas reales.
4. Comprobar conservación de datos, reconocimiento de aprobaciones y requisitos, pasos de crecimiento configurados e idempotencia; sin gamificación. No ejecutar la suite completa sin nueva instrucción.
5. Presentar el resultado, las altas y actualizaciones previstas y el procedimiento de recuperación. La ejecución en EC2 requiere autorización expresa posterior. No restaurar la base de ensayo sobre producción ni ejecutar seeders generales.

La conciliación final de la copia local se completó antes de preparar el lote autorizado para EC2. Las exclusiones de período se mantuvieron en producción.


## Conciliación final realizada — 24 de noviembre de 2026

Consulta de solo lectura de Crecer local contra los planes y extracciones guardados de Visión: **41.087 homologaciones / 18.723 personas / 104 períodos de origen / 37 sedes**. Cero faltantes, duplicados o diferencias de resultados dentro del lote esperado. Las exclusiones se mantuvieron. No se consultó ni modificó producción.

Desgloses por período, escuela, sede y cruce completo, junto con los nombres e IDs pendientes, en `storage/app/private/migracion-escuelas-vision-20261123/conciliacion-final/INFORME_CONCILIACION_LOCAL.md`. Seis cuentas nuevas marcadas para revisar, ocho casos conservados y una cuenta eliminada protegida. Los seis casos del cruce inverso siguen siendo observaciones del alcance histórico; no constituyen una comprobación de ausencia en toda Visión.

Antes de preparar el lote de EC2 se registraron estas identidades para revisión y se ensayó la carga sobre un clon reciente. Los informes privados de esta etapa contienen datos personales y se conservan fuera de Git.


### Ajuste posterior de documentos de ensayo — 24 de noviembre de 2026

Por instrucción del usuario se conservaron las seis cuentas marcadas y sus IDs (302175, 302192, 302194, 302220, 302254, 302338). Se añadió el sufijo `01` a sus identificaciones locales, comprobando ausencia de colisiones, y se mantuvo «pendiente por validar» en el nombre. Son documentos ficticios exclusivos del ensayo local; no deben publicarse en producción. No se crearon usuarios, ni se modificaron los ocho casos protegidos o la cuenta eliminada. Sus identidades siguen pendientes de confirmación.

Respaldo de las seis filas y correspondencia original/prueba en `conciliacion-final/identificaciones-previas.private.json` e `identificaciones-prueba.private.json`. Homologaciones, crecimiento y gamificación permanecieron intactos. Un primer intento se revirtió por actividad concurrente en sesiones; el ensayo y la aplicación posteriores con aislamiento REPEATABLE READ verificaron las 1.251 tablas restantes sin cambios propios. Los informes iniciales reflejan la instantánea previa; este ajuste posterior prevalece para los documentos de estas seis cuentas.
