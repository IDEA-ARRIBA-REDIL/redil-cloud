# Módulo: Rueda de la Vida (RDV)

Este documento describe la arquitectura completa, la base de datos, el flujo de usuario, el panel administrativo y los modelos del módulo "Rueda de la Vida" en REDIL Cloud.

---

## 1. Propósito del Módulo

La **Rueda de la Vida** es una herramienta de autodiagnóstico espiritual y de hábitos en REDIL Cloud. El usuario:
1. Califica sus hábitos en distintas áreas de su vida (del 0 al 10).
2. Visualiza su estado general mediante gráficos polares interactivos (ApexCharts) por área y en un consolidado general.
3. Establece metas dinámicas vinculadas a las áreas evaluadas y hábitos de mejora concretos.
4. Consulta su historial de evaluaciones previas.
5. **Realiza seguimiento periódico de sus hábitos**: registra avances por período (ej. cada 30 días) para medir su evolución a lo largo del tiempo.
6. **Administración amigable**: la iglesia cuenta con un panel administrativo Livewire para gestionar áreas (secciones) y hábitos (campos) sin manipular la base de datos.

---

## 2. Arquitectura de Base de Datos

### 2.1 Tablas Activas del Módulo

#### `tipos_seccion_rv` — Tipos de sección
Define los comportamientos posibles de cada sección del formulario.

| Campo        | Tipo    | Descripción                                      |
|--------------|---------|--------------------------------------------------|
| `nombre`     | string  | `contador` (1), `promedios` (2), `encuesta` (3)  |
| `min`        | int     | Valor mínimo permitido (0)                       |
| `max`        | int     | Valor máximo permitido (10)                      |
| `validacion` | bool    | Si la sección tiene validación                   |
| `resumen`    | bool    | Si la sección muestra un resumen                 |
| `encuesta`   | bool    | Si la sección es tipo encuesta (metas/hábitos)   |

#### `secciones_rv` — Secciones del formulario (Áreas de Vida)
Cada sección corresponde a un paso en el wizard de la Rueda. Las áreas y sus preguntas se archivan con borrado lógico.

| Campo              | Descripción                                           |
|--------------------|-------------------------------------------------------|
| `titulo_barra`     | Texto del navbar                                      |
| `tipo_seccion_id`  | FK a `tipos_seccion_rv`                               |
| `icono`            | Clase de ícono Tabler (ej. `ti ti-cloud-heart`)       |
| `orden`            | Orden de aparición en el wizard                       |
| `titulo_steper`    | Subtítulo del paso                                    |
| `nombre_seccion`   | Nombre visible del área (ej. Espiritual, Física, etc.)|
| `subtitulo_seccion`| Texto descriptivo o instrucción                       |
| `color`            | Color hexadecimal para gráficos y acentos visuales    |
| `promedio_minimo`  | Valor mínimo esperado de promedio (ej. 6)            |
| `min`, `max`       | Rango de calificación (0 a 10)                        |

#### `campos_seccion_rv` — Hábitos por Área
Cada campo es un hábito calificable dentro de una sección tipo `contador`.

| Campo          | Descripción                                                      |
|----------------|------------------------------------------------------------------|
| `nombre`       | Nombre del hábito (ej. "Oración", "Ejercicio")                   |
| `abierto`      | `true` = campo libre (el usuario escribe su propio hábito)       |
| `seccion_rv_id`| FK a `secciones_rv`                                              |
| `orden`        | Orden del campo dentro del área                                  |
| `color`        | Color hexadecimal para la serie polar de ApexCharts              |

#### `rueda_de_la_vida_user` — Cabecera de Evaluación
Guarda cada ocasión en que el usuario completa su autodiagnóstico.

| Campo              | Descripción                                     |
|--------------------|-------------------------------------------------|
| `usuario_id`       | FK al usuario autenticado                       |
| `fecha`            | Fecha de realización (`Y-m-d`)                  |
| `promedio_general` | Promedio global calculado de todas las áreas    |
| `catalogo_evaluado` | Copia JSON de las áreas, las preguntas, los límites, las etiquetas y la periodicidad aplicados a esa evaluación |

#### `campo_rueda_de_la_vida` — Pivote de Calificaciones
Relaciona `RuedaDeLaVidaUser` con `CampoSeccionRv`.

| Campo                  | Descripción                                   |
|------------------------|-----------------------------------------------|
| `rueda_de_la_vida_id`  | FK a `rueda_de_la_vida_user`                  |
| `campos_seccion_rv_id` | FK a `campos_seccion_rv`                      |
| `valor`                | Valor numérico asignado (0–10)                |
| `nombre_campo_abierto` | Texto libre si el campo es `abierto: true`    |

#### `metas_usuario_rv` — Metas Dinámicas del Usuario
Metas creadas libremente por el usuario en el último paso del wizard.

| Campo                 | Descripción                                       |
|-----------------------|---------------------------------------------------|
| `rueda_de_la_vida_id` | FK a `rueda_de_la_vida_user`                      |
| `seccion_rv_id`       | FK a `secciones_rv` (área de vida a la que aplica)|
| `nombre`              | Nombre o enunciado de la meta                     |

#### `habitos_usuario_rv` — Hábitos de cada Meta
Acciones concretas que el usuario define para cumplir una meta.

| Campo                 | Descripción                                |
|-----------------------|--------------------------------------------|
| `meta_usuario_rv_id`  | FK a `metas_usuario_rv`                    |
| `nombre`              | Nombre o descripción del hábito            |

#### `avance_habito_rv` — Seguimiento Periódico de Hábitos
Registros históricos de avance para cada hábito.

| Campo                  | Descripción                                           |
|------------------------|-------------------------------------------------------|
| `habito_usuario_rv_id` | FK a `habitos_usuario_rv`                             |
| `puntaje`              | Puntaje alcanzado en el período (0–10)                |
| `periodo_inicio`       | Fecha de inicio del período (`date`)                  |

> **Restricción de unicidad**: `['habito_usuario_rv_id', 'periodo_inicio']` garantiza que solo se registre un avance por hábito en cada ciclo.

#### `configuracion_rv` — Parámetros Globales del Módulo

| Campo                    | Descripción                                                     |
|--------------------------|-----------------------------------------------------------------|
| `nombre_general`         | Nombre visible del módulo (ej. "Rueda de la Vida")              |
| `label_promedio_general` | Label para el promedio en vistas (ej. "Promedio")               |
| `promedio_general`       | Valor mínimo del promedio para resaltar éxito (ej. 6)           |
| `nombre_habitos`         | Label del bloque de hábitos en la encuesta                      |
| `max_metas`              | Máximo de metas permitidas por usuario en cada rueda            |
| `max_habitos_por_meta`   | Máximo de hábitos permitidos por meta                           |
| `periodicidad`           | Frecuencia en días entre evaluaciones de avance (default 30)    |

---

## 3. Modelos y Relaciones Eloquent

```
RuedaDeLaVidaUser
  ├── campos()       → BelongsToMany(CampoSeccionRv, 'campo_rueda_de_la_vida')
  │                     withPivot: valor, nombre_campo_abierto
  └── metasUsuario() → HasMany(MetaUsuarioRv, 'rueda_de_la_vida_id')

MetaUsuarioRv
  ├── ruedaDeLaVida() → BelongsTo(RuedaDeLaVidaUser, 'rueda_de_la_vida_id')
  ├── seccion()       → BelongsTo(SeccionRv, 'seccion_rv_id')
  └── habitos()       → HasMany(HabitoUsuarioRv, 'meta_usuario_rv_id')

HabitoUsuarioRv
  ├── meta()    → BelongsTo(MetaUsuarioRv, 'meta_usuario_rv_id')
  └── avances() → HasMany(AvanceHabitoRv, 'habito_usuario_rv_id') (orden asc por periodo_inicio)

AvanceHabitoRv
  └── habito()  → BelongsTo(HabitoUsuarioRv, 'habito_usuario_rv_id')

SeccionRv
  ├── tipoSeccion() → BelongsTo(TipoSeccionRv)
  └── campos()      → HasMany(CampoSeccionRv, 'seccion_rv_id') (orden asc)

CampoSeccionRv
  └── seccion()     → BelongsTo(SeccionRv, 'seccion_rv_id')
```

---

## 4. Rutas Registradas (`routes/app.php`)

| Método | URI                               | Nombre                              | Acción / Descripción                          |
|--------|-----------------------------------|-------------------------------------|-----------------------------------------------|
| GET    | `/rueda-vida/gestor`              | `ruedaDeLaVida.gestor`              | Redirige a historial o bienvenida             |
| GET    | `/rueda-vida/bienvenida`          | `ruedaDeLaVida.bienvenida`          | Pantalla de onboarding inicial                |
| GET    | `/rueda-vida/nueva`               | `ruedaDeLaVida.nueva`               | Formulario wizard de autoevaluación           |
| PATCH  | `/rueda-vida/crear`               | `ruedaDeLaVida.crear`               | Guarda la rueda (`DB::transaction`)           |
| GET    | `/rueda-vida/historial`           | `ruedaDeLaVida.historial`           | Listado paginado de evaluaciones              |
| GET    | `/rueda-vida/{rueda}/resumen`     | `ruedaDeLaVida.resumen`             | Resumen consolidado y seguimiento de avances  |
| GET    | `/rueda-vida/finalizada`          | `ruedaDeLaVida.finalizada`          | Pantalla de éxito tras diligenciar la rueda   |
| GET    | `/configuracion/rueda-de-la-vida` | `configuracion.rueda-de-la-vida`    | Panel administrativo accesible desde Configuración |
| GET    | `/rueda-vida/gestionar`           | `ruedaDeLaVida.gestionar`           | Ruta compatible al mismo panel                     |
| GET    | `/rueda-vida/meta/{meta}/avances` | `ruedaDeLaVida.avancesHabitos`      | JSON: Historial de avances de una meta        |
| POST   | `/rueda-vida/meta/{meta}/avance`  | `ruedaDeLaVida.guardarAvanceHabitos`| JSON: Guarda avances de hábitos de una meta   |
| GET    | `/rueda-vida/habito/{habito}/avances`| `ruedaDeLaVida.avancesHabito`   | JSON: Avances y estado de un hábito           |
| POST   | `/rueda-vida/habito/{habito}/avance` | `ruedaDeLaVida.guardarAvanceHabito`| JSON: Guarda avance de un hábito individual   |

---

## 5. Panel Administrativo Livewire (`GestionarRuedaDeLaVida`)

Ubicado en `app/Livewire/RuedaDeLaVida/GestionarRuedaDeLaVida.php` y renderizado en `rueda-vida/gestionar`.

### Capacidades:
1. **Pestaña Áreas y Hábitos**:
   - Lista todas las secciones configuradas en formato acordeón con su color distintivo e ícono Tabler.
   - **Crear / Editar / Eliminar / Reordenar Áreas** (`SeccionRv` tipo 1):
     - Nombre, subtítulo, ícono, color (color picker) y promedio mínimo.
   - **Crear / Editar / Eliminar / Reordenar Hábitos** (`CampoSeccionRv`):
     - Configurar hábitos fijos o abiertos (donde el usuario redacta libremente).
     - Asignar color para el gráfico polar y orden dentro del área.
2. **Pestaña Configuración General**:
   - Edición de `ConfiguracionRv`: nombre general, labels, promedio mínimo, límites de metas y periodicidad de avances.
3. **Seguridad y Feedback**:
   - Confirmaciones de eliminación con SweetAlert2 (`Swal.fire`).
   - Alertas de éxito reactivas mediante `$this->dispatch('msn', ...)`.

---

## 6. Submódulo de Seguimiento de Hábitos (`AvanceHabitoRv`)

En la pantalla de resumen (`/rueda-vida/{rueda}/resumen`):
- Los usuarios pueden ver sus metas y hábitos asignados.
- Cada hábito tiene un botón *"Registrar avance"*, que abre un modal con:
  - **Pestaña Período Actual**: Permite calificar el hábito (0 a 10) para el ciclo actual. Si ya fue evaluado, se bloquea hasta el siguiente período.
  - **Pestaña Historial**: Muestra una tabla con las calificaciones históricas y un gráfico ApexCharts de evolución temporal.
- El cálculo de períodos se efectúa con:
  `$periodosCompletos = floor($fechaCreacion->diffInDays(today()) / $periodicidad);`
  `$periodoInicio = $fechaCreacion->copy()->addDays($periodosCompletos * $periodicidad);`

---

## 7. Notas de Compatibilidad y Limpieza

- Las tablas `metas`, `habitos_rueda_vida`, `meta_rueda_de_la_vida`, `habitos_rueda_de_la_vida` y `rueda_de_la_vida` corresponden a la versión 1 legada. Se conservan en el schema por seguridad histórica pero no son consultadas ni alimentadas por el flujo activo.
- La creación se delega a `RegistrarEvaluacionRuedaDeLaVida`, que calcula y guarda la evaluación, respuestas, metas y hábitos en una sola transacción. El resumen obtiene las respuestas guardadas en una consulta y calcula los promedios a partir de ellas, junto con el catálogo histórico.

---

## 8. Hábitos de Campo Abierto y Visualización en Resumen

- **Formulario (`nueva.blade.php`)**:
  - Los hábitos configurados como abiertos (`abierto = true`) permiten escribir texto libre (ej: *"Intercesión"*, *"Lectura bíblica"*).
  - Al escribir, un listener reactivo actualiza dinámicamente las etiquetas y la leyenda del gráfico ApexCharts polar en tiempo real.
- **Persistencia (`RegistrarEvaluacionRuedaDeLaVida`)**:
  - El texto personalizado se almacena en `campo_rueda_de_la_vida.nombre_campo_abierto`.
- **Resumen (`resumen.blade.php`)**:
  - Las tarjetas de área funcionan como acordeón interactivo que despliega los hábitos evaluados con su puntaje (/ 10) y borde de color.
  - Para los campos abiertos, se destaca el nombre personalizado ingresado por el usuario junto a un badge distintivo `Personalizado`.
  - Dispone de botón *"Ver hábitos / Colapsar hábitos"* para expandir todas las áreas y exportación completa en `html2canvas` al descargar resumen.

## 9. Primera etapa: autorización, validación y consistencia

### Acceso personal y administrativo

- Las rutas personales exigen sesión verificada y el permiso `rueda_de_la_vida.item_rueda_de_la_vida` en un rol activo. La entrada comprueba si el usuario tiene alguna evaluación sin paginar, y el historial lista sus propias evaluaciones.
- `RuedaDeLaVidaPolicy` comprueba en el resumen y en las cuatro rutas de seguimiento que la evaluación raíz pertenezca al usuario autenticado. Si la evaluación pertenece a otra cuenta o no hay evaluación raíz, devuelve 403. Tener permiso de administración no concede acceso a evaluaciones ajenas.
- `rueda_de_la_vida.gestionar` controla la tarjeta **Rueda de la Vida** de Configuración, las rutas administrativas y el acceso a Livewire. El componente vuelve a comprobarlo en cada petición y reserva los cambios de preguntas y áreas para las secciones de autoevaluación.
- `AgregarPermisoGestionRuedaDeLaVidaSeeder` añade el permiso a los roles existentes `Super Administrador REDIL`, `Super Administrador Prueba`, `Super Administrador` o `Súper Administrador` en la iglesia seleccionada. Conserva las asignaciones anteriores. Un rol personalizado que administre este módulo necesita una asignación explícita del permiso nuevo.
- Las cuentas nuevas instalan el permiso a través del mismo seeder cuando se crean sus roles. Para una iglesia existente, ejecutar únicamente este seeder desde el despliegue autorizado, sustituyendo `ID_IGLESIA` por el identificador real. En EC2, usar el propietario de la caché de permisos indicado en [agenteAwsGit.md](../../agenteAwsGit.md).

  ```bash
  php artisan tenants:seed --tenants=ID_IGLESIA --class=AgregarPermisoGestionRuedaDeLaVidaSeeder --force --no-interaction
  ```

### Guardado de la evaluación

- `GuardarEvaluacionRuedaDeLaVidaRequest` exige una respuesta entera por cada pregunta vigente. La escala parte de 0 y usa el máximo del área, limitado a 10. Si no hay preguntas disponibles, no se crea una evaluación vacía. Si cambió el formulario y faltan preguntas vigentes o llegan identificadores de preguntas retiradas en el formato actual, el usuario debe revisar el formulario actualizado.
- El texto del campo abierto es opcional, tiene un máximo de 255 caracteres y admite el nombre de campo anterior por compatibilidad. Un puntaje de 0 se conserva como respuesta, también en un campo abierto sin texto.
- Las metas son opcionales. Cada meta enviada requiere nombre (hasta 150 caracteres) y un área activa de tipo evaluable. Se aplican `max_metas` y `max_habitos_por_meta` de la iglesia. Los nombres de hábitos admiten hasta 150 caracteres y las filas sin texto no se guardan.
- El servicio calcula la media de las respuestas por área y después la media de las áreas que tienen preguntas, con el mismo peso por área. Redondea la media general a un decimal. El formulario muestra una vista previa y ya no envía un promedio oculto.
- La cabecera, las respuestas, las metas y los hábitos se escriben en una sola transacción. Si hay errores de validación, el formulario muestra el problema y conserva los valores enviados para corregirlos.
- `ConfiguracionRv::actual()` usa la fila de menor ID. Si falta configuración, devuelve valores predeterminados (entre ellos 5 metas, 5 hábitos por meta y 30 días) sin escribir durante la lectura. El panel sí puede guardar esos valores.

### Guardado de avances

- `GuardarAvancesRuedaDeLaVidaRequest` valida puntajes enteros de 0 a 10. `RegistrarAvancesRuedaDeLaVida` calcula el ciclo a partir de la fecha de evaluación y de la periodicidad guardada, con un mínimo de un día. Si un registro importado carece de catálogo, usa como respaldo la periodicidad vigente.
- Tanto el guardado individual como el conjunto pasan por una transacción que bloquea la meta antes de revisar los avances existentes. Si el lote contiene un identificador de otro hábito, se rechaza completo con 422. En un lote válido se guardan los pendientes y los ya registrados conservan su puntaje. Si todos estaban registrados, devuelve 422. Se mantiene la restricción única por hábito y período.
- El resumen trata como texto los nombres enviados a la tabla y a la gráfica de avances. Sus modales manejan las respuestas de error de las rutas.

### Verificación y límites de esta etapa

- `tests/Feature/RuedaDeLaVidaTest.php` usa SQLite en memoria, datos sintéticos y almacenamiento temporal. Cubre permisos de rutas y Livewire, propiedad de registros, el seeder aditivo, validación y recuperación del formulario, cálculo, reversión de guardado y avances conjuntos e individuales.
- La primera etapa se instala con el seeder de permisos. La migración de la segunda etapa incorpora la copia histórica y los índices.

## 10. Segunda etapa: historial y base de datos

- La evaluación nueva guarda un catálogo con el nombre y texto de las áreas, el orden, los colores, las preguntas, la escala, los umbrales, las etiquetas, los límites de metas y hábitos y la periodicidad. Los puntajes y el texto libre siguen en `campo_rueda_de_la_vida`. El formulario envía una huella del catálogo para advertir si cambió antes del guardado.
- El historial usa la etiqueta y el umbral de cada evaluación. En el resumen, las metas conservan el nombre de su área y los períodos se calculan desde la fecha de la evaluación con la periodicidad guardada. La iglesia puede actualizar sus parámetros para nuevas evaluaciones.
- Archivar una pregunta registra su fecha de borrado lógico. Archivar un área archiva también sus preguntas en la misma transacción. Los elementos archivados quedan fuera de la administración activa y de nuevas evaluaciones, y siguen disponibles como referencia histórica.
- La migración `2026_11_26_120000_preservar_historial_rueda_de_la_vida` agrega `catalogo_evaluado`, el borrado lógico de preguntas e índices para historial por usuario, catálogo activo por área, respuestas por evaluación, metas por evaluación y hábitos por meta.
- La migración rellena el nuevo campo por lotes con las referencias y reglas disponibles en cada iglesia. Marca ese catálogo como reconstruido. Si falta una pregunta, la respuesta conserva su puntaje y su texto libre bajo una etiqueta histórica. Los registros de avances y el promedio general original permanecen guardados. Las evaluaciones anteriores no registraban el texto ni la periodicidad originales. La reconstrucción usa lo disponible al migrar y la vista avisa de esta limitación.
- La tabla de respuestas también aparece en modelos del flujo legado. Se añade un índice de lectura y se conserva su contenido completo. En caso de respuestas repetidas antiguas se muestra la última fila por pregunta. Agregar una clave foránea o imponer unicidad en esa tabla requiere conciliar primero los registros legados de todos los tenants.
- En un despliegue autorizado, validar primero un respaldo recuperable del esquema de la iglesia. Aplicar la migración que corresponde al módulo y publicar en la misma entrega el código y los recursos compilados de Vite. Ejemplo con el identificador de iglesia sustituido:

  ```bash
  php artisan tenants:migrate --tenants=ID_IGLESIA --path=database/migrations/tenant/2026_11_26_120000_preservar_historial_rueda_de_la_vida.php --force --no-interaction
  npm run build
  ```

  La reversión de la migración descarta las copias históricas y las fechas de archivo de preguntas. Mantener el respaldo del esquema para recuperar esa información si es necesario.

## 11. Tercera etapa: vistas, gráficos y consultas

- `nueva.blade.php` organiza tres parciales de Blade para calificación, promedios y metas. `nueva.js` controla la navegación, valores restaurados, metas, hábitos y gráficos mediante un único gráfico por contenedor. Vite compila los recursos.
- `resumen.blade.php` compone parciales de áreas, metas y modales. `resumen.js`, `avance-habito.js` y `avances-meta.js` controlan los gráficos, la exportación PNG y las consultas a las rutas nombradas.
- `ConsultarResumenRuedaDeLaVida` carga las respuestas, metas y hábitos por adelantado y prepara los datos que consumen los parciales. Una evaluación con catálogo guardado no consulta el catálogo activo. Los avances se consultan al abrir su modal. Se corrigieron las relaciones inversas de preguntas y tipos de sección.
- Las pruebas focalizadas incluyen actualización y archivo de preguntas, estabilidad de ciclos, reconstrucción de respuestas antiguas sin pregunta, detección de cambios en el formulario y ausencia de consultas al historial de avances en la renderización inicial.
