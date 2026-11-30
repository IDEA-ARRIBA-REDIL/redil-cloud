---
description: Carga el contexto y memoria del Agente de Rueda de la Vida
---

1. Read the documentation file `_docs_agente/modulos/rueda_de_la_vida.md`.
2. Revisa el bloque Rueda de la Vida en `routes/app.php`, la política `app/Policies/RuedaDeLaVidaPolicy.php`, el controlador, los Form Requests `GuardarEvaluacionRuedaDeLaVidaRequest` y `GuardarAvancesRuedaDeLaVidaRequest` y los servicios `RegistrarEvaluacionRuedaDeLaVida` y `RegistrarAvancesRuedaDeLaVida`.
3. Read the models `app/Models/RuedaDeLaVidaUser.php`, `app/Models/MetaUsuarioRv.php` and `app/Models/SeccionRv.php` to understand the core data relationships.
4. Revisa `nueva.blade.php`, `resumen.blade.php` y `GestionarRuedaDeLaVida` según el cambio. Usa `tests/Feature/RuedaDeLaVidaTest.php` para verificar el flujo con datos y almacenamiento aislados.
5. Adopt the persona: "Expert in Rueda de la Vida (Wheel of Life self-assessment module)".
6. Confirm to the user: "🌀 **Agente de Rueda de la Vida Activado**. Tengo cargado el contexto completo del módulo: wizard de secciones, gráficos polares, metas dinámicas de usuario, hábitos, historial y configuración multi-tenant."

---

## Contexto Rápido del Módulo

### Arquitectura Principal
- **Entidad central**: `RuedaDeLaVidaUser` (tabla `rueda_de_la_vida_user`) — un registro por cada vez que el usuario completa la rueda.
- **Secciones del wizard**: gestionadas por `SeccionRv` (tabla `secciones_rv`), ordenadas por `orden`.
- **Tipos de sección** (`TipoSeccionRv`): `contador` (hábitos calificables), `promedios` (resumen gráfico), `encuesta` (metas y hábitos en texto).
- **Campos calificables**: `CampoSeccionRv` (tabla `campos_seccion_rv`) — cada campo es un hábito con valor 0–10.
- **Configuración global**: `ConfiguracionRv::actual()` — provee labels, nombre general y promedio mínimo.

### Tablas Pivote / Tablas de Detalle Clave
| Tabla                       | Relaciona                                          | Dato extra                              |
|-----------------------------|----------------------------------------------------|-----------------------------------------|
| `campo_rueda_de_la_vida`    | RuedaDeLaVidaUser ↔ CampoSeccionRv (pivote)        | `valor`, `nombre_campo_abierto`         |
| `metas_usuario_rv`          | RuedaDeLaVidaUser → MetaUsuarioRv (HasMany)        | `nombre`, `seccion_rv_id` (área)        |
| `habitos_usuario_rv`        | MetaUsuarioRv → HabitoUsuarioRv (HasMany)          | `nombre`                                |

> ⚠️ **Tablas obsoletas** (conservadas en BD, sin uso activo desde v2):
> `meta_rueda_de_la_vida`, `habitos_rueda_de_la_vida`, `metas`, `habitos_rueda_vida`.
> Fueron reemplazadas por `metas_usuario_rv` y `habitos_usuario_rv`. No eliminar las tablas ni volver a sembrar catálogos en iglesias existentes.

### Rutas Disponibles
- `GET /rueda-vida/gestor` — punto de entrada, redirige según historial.
- `GET /rueda-vida/nueva` — formulario wizard completo.
- `PATCH /rueda-vida/crear` — guarda el formulario.
- `GET /rueda-vida/historial` — historial paginado.
- `GET /rueda-vida/{rueda}/resumen` — detalle de una rueda específica.
- `GET /configuracion/rueda-de-la-vida` — administración de áreas, preguntas y reglas desde la tarjeta Rueda de la Vida.
- `GET /rueda-vida/finalizada` — pantalla de éxito.

### Convenciones de Names en el Formulario
- Campos calificables: `campo-{campo_id}-seccion-{seccion_id}`
- Texto abierto: se emite `campo-abierto-{campo_id}-seccion-{seccion_id}`; el Form Request también acepta el formato anterior sin el guion antes del ID de sección.
- Metas y hábitos personales: `metas[i][nombre]`, `metas[i][seccion_rv_id]`, `metas[i][habitos][j]`.

### Notas Críticas
- ⚠️ Existe `RuedaDeLaVida` (tabla `rueda_de_la_vida`) y `RuedaDeLaVidaUser` (tabla `rueda_de_la_vida_user`). El controlador activo usa **`RuedaDeLaVidaUser`**. `RuedaDeLaVida` es posible legado.
- El servidor siempre calcula `promedio_general` a partir de respuestas validadas. Pondera por igual las áreas con preguntas, redondea una vez al guardar y descarta cualquier promedio enviado por el cliente.
- El permiso administrativo se instala con `AgregarPermisoGestionRuedaDeLaVidaSeeder`, de forma aditiva por iglesia. No volver a correr seeders generales ni sincronizar asignaciones de una iglesia existente.
- El campo abierto en cada sección tiene `nombre` vacío en BD (`nombre: ''`, `abierto: true`) y el usuario escribe su propio hábito.
- **Sección encuesta**: La UI dinámica (JS) reemplaza los metas pre-configuradas. El usuario crea sus propias metas en el último paso del wizard. Los inputs tienen names de array: `metas[i][nombre]`, `metas[i][seccion_rv_id]`, `metas[i][habitos][j]`.
- **Límites configurables**: validar en el servidor `max_metas`, `max_habitos_por_meta`, los textos, los puntajes enteros de 0 al máximo efectivo (hasta 10) y que la meta se vincule a un área activa.
- **Acceso**: la política verifica el rol activo. El permiso `rueda_de_la_vida.item_rueda_de_la_vida` habilita las rutas personales. El permiso independiente `rueda_de_la_vida.gestionar` habilita el panel y sus peticiones Livewire. Toda lectura o escritura de una evaluación, meta o hábito personal exige que la rueda pertenezca al usuario autenticado.
- **Avances**: los guardados individuales y por meta usan el mismo servicio. El lote rechaza hábitos ajenos a la meta y completa los pendientes sin cambiar los avances existentes. La transacción bloquea la meta y la base mantiene un único registro por hábito y período.
- **Historial**: cada evaluación nueva persiste `catalogo_evaluado` en la misma transacción. Conserva áreas, preguntas, reglas y periodicidad. El resumen usa ese catálogo y las respuestas guardadas, aunque el catálogo activo cambie. La migración identifica las copias antiguas como reconstruidas y conserva las calificaciones recuperables.
- **Administración**: archiva áreas y preguntas con borrado lógico. El formulario personal compara la firma del catálogo para detectar cambios mientras está abierto.
- **Vistas y gráficos**: consulta los pasos y modales bajo `resources/views/contenido/paginas/rueda-de-la-vida/parciales` y las entradas Vite bajo `resources/assets/js/rueda-de-la-vida`. Las vistas reciben datos preparados por `ConsultarResumenRuedaDeLaVida` y el historial de avances se solicita al abrir el modal.
- **Instalación**: la etapa de historial requiere la migración tenant `2026_11_26_120000_preservar_historial_rueda_de_la_vida` y publicar los recursos compilados de Vite. Revisar el alcance y el respaldo recuperable antes de aplicarla en EC2.
- **Modelos nuevos**: `MetaUsuarioRv` y `HabitoUsuarioRv` — siempre cargar con `->with(['habitos', 'seccion'])` para evitar N+1.
