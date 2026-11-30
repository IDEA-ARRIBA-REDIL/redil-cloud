# REDIL Cloud - Architecture

## 1. Overview

**REDIL Cloud** es una plataforma SaaS multi-tenant para iglesias y organizaciones religiosas. Combina gestión eclesiástica, sistemas educativos, seguimiento financiero y herramientas de crecimiento espiritual.

### Tech Stack

| Layer | Technology |
|-------|------------|
| Backend | Laravel 12, PHP 8.2 |
| Database | PostgreSQL (central + per-tenant) |
| Multi-Tenancy | `stancl/tenancy` |
| Frontend | Livewire 3, Alpine.js, Bootstrap 5 |
| Real-time | Laravel Reverb (WebSockets), PWA |
| Storage | Cloudflare R2 |
| Cache | Valkey (Redis fork) |
| Email | Mailgun |

---

## 2. Multi-Tenancy Architecture

### Central Database (`redil2024_db`)

Contiene:
- `tenants` — iglesias registradas
- `plans` — planes de suscripción con límites de miembros
- `domains` — mapeo dominio → tenant
- `admin_users` — usuarios globales del SaaS
- `license_keys` — gestión de licencias y caducidad

### Per-Tenant Database

Cada iglesia tiene un schema PostgreSQL aislado con todas sus tablas. Incluye:
- `users`, `grupos`, `reuniones`, `escuelas`, `cursos`, etc.

### Storage

- Archivos por tenant: `storage/tenant{id}/`
- Assets: `tenant_asset()` helper para URLs
- Temas CSS dinámicos generados desde `ThemeSetting`

### Tenant Resolution

1. Dominio o subdominio identifica al tenant
2. `TenantMiddleware` ejecuta ` tenancy->initialize()`
3. Conexión a BD del tenant activa para toda la request

---

## 3. Data Model (Core Entities)

```
Tenant (Iglesia)
├── User
│   ├── Role & Permission (RBAC)
│   ├── TipoUsuario (student/teacher/pastor)
│   ├── PasosCrecimiento (growth steps)
│   └── GrupoMember
├── Escuela
│   └── Periodo
│       └── Nivel
│           └── Materia
│               ├── HorarioMateriaPeriodo (scheduled class)
│               └── ItemCorteMateriaPeriodo (evaluation cutoff)
├── Matricula (enrollment)
├── Curso (LMS)
│   ├── Modulo
│   │   └── Item (polymorphic: lesson/video/evaluation/forum)
│   └── CursoItemUser (progress)
├── Reunione
│   └── ReporteReunione
│       ├── AsistenciaReunione (attendance)
│       └── Ofrenda (offering)
├── Grupa
│   └── ReporteGrupo
├── Actividade (event with fee)
│   └── Compra (registration)
├── IglesiaInfantil
│   └── Registro (check-in/out)
├── Peticione (prayer request)
├── PuntosDePago
│   └── Caja (cash box)
└── Notificacione
```

### Key Relationships

| Relationship | Type |
|--------------|------|
| Tenant → Users | 1:N |
| User → Grupo | N:N |
| Periodo → Niveles → Materias | 1:N:N |
| Materia → Prerrequisitos (self) | N:N |
| User → Matricula → HorarioMateriaPeriodo | N:N:N |
| ReporteReunion → Users | N:N (pivot) |
| Curso → Modulos → Items | 1:N:N |
| User → PasosCrecimiento | N:N (pivot) |

---

## 4. Modules

### A. Gestión Eclesiástica

| Module | Description |
|--------|-------------|
| **Reuniones** | Configuración de servicios (horario, capacidad, reservas) |
| **Reporte Reuniones** | Reportes con asistencia, ofrendas, clasificaciones |
| **Grupos** | Grupos celulares, ministerios y jerarquías |
| **Iglesia Infantil** | Check-in/out con códigos QR para pickup |
| **Consolidación** | Seguimiento de discipulado, counselings, KPIs |
| **Peticiones** | Gestión de peticiones de oración |
| **PWA** | Notificaciones push vía Progressive Web App |

### B. Sistema Educativo (LMS)

| Module | Description |
|--------|-------------|
| **Escuelas** | Escuelas académicas (Bíblica, Liderazgo, etc.) |
| **Niveles** | Jerarquía de grados (1er año, 2do año, etc.) |
| **Materias** | Cursos con prerrequisitos y configuraciones |
| **Periodos** | Períodos académicos con clonación profunda |
| **Matrículas** | Inscripción manual/admin y auto-servicio vía carrito |
| **Calificaciones** | Sistema de notas con items de corte |
| **Homologaciones** | Equivalencias de cursos |
| **Historial Calificaciones** | Historia académica y generación de PDF |
| **Campus Estudiantil** | Portal estudiantil que consume contenido LMS |
| **Cursos** | LMS completo: módulos, lecciones, evaluaciones, foros |

### C. Pagos y Finanzas

| Module | Description |
|--------|-------------|
| **Tipos de Pago** | Métodos de pago configurables por tenant |
| **Puntos de Pago** | Puntos físicos, cajas, tesorería |
| **Actividades** | Eventos con tarifas y sistema de carrito |
| **Carrito/Checkout** | Compra de cursos y actividades |

### D. Crecimiento Espiritual

| Module | Description |
|--------|-------------|
| **Pasos de Crecimiento** | Pasos de crecimiento con prerrequisitos y milestones |
| **Rueda de la Vida** | Auto-evaluación (wizard, metas, hábitos) |
| **Tiempo con Dios** | Devocionales diarios (lectura, música, racha, Bible API) |
| **Versículo Diario** | Widget de versículo bíblico diario |
| **Tareas de Consolidación** | Tareas como requisitos de graduación |

### E. Usuarios y Administración

| Module | Description |
|--------|-------------|
| **Usuarios** | Gestión con RBAC (roles, permisos) |
| **Tipos de Usuario** | Categorías: estudiante, maestro, pastor |
| **Tipos de Grupo** | Configuración de tipos de grupo |
| **Theme** | Personalización visual multi-tenant |
| **Posts** | Feed de contenido con restricciones de visibilidad |

### F. Administración Global SaaS (Landlord)

| Module | Description |
|--------|-------------|
| **Tenant Management** | Registro, activación, suspensión de iglesias |
| **Plans & Subscriptions** | Planes con límites de miembros y features |
| **License Management** | Seguimiento de caducidad y gracia |
| **Central Notifications** | Notificaciones para operadores del SaaS |

---

## 5. Technical Highlights

### Academic Flow

- **Restricciones de inscripción**: Prerrequisitos, pasos de crecimiento, tareas de consolidación
- **Cambios de rol automáticos**: `tipo_usuario_inicial_id` en inscripción, `tipo_usuario_objetivo_id` al completar
- **Clonación profunda**: Periodo → niveles → materias → horarios → items de corte

### LMS Features

- Contenido polimórfico (`curso_items` con `itemable_type`)
- Seguimiento de progreso (`CursoItemUser`, `CursoUser.porcentaje_progreso`)
- Desbloqueo secuencial (item N+1 bloqueado hasta completar N)
- Detección de completado de video (YouTube/Vimeo API polling al 95%)
- Aleatorización de preguntas en evaluaciones
- Foro comunitario por curso

### Children Check-in

- Gestión de salones/estaciones
- Generación de QR para pickup
- Notas médicas por sesión
- Exportación a Excel con todo el tracking

### Theme System

- `ThemeSetting` almacena colores hex por categoría (`colors`, `button`, `login`, `menu`, etc.).
- `ThemeService` genera CSS dinámico desde la base de datos.
- La edición de colores requiere una prestación de logo o marca blanca activa, además del permiso tenant correspondiente.
- La presentación del login tiene valores predeterminados en la base central y recursos opcionales en cada tenant. `LoginBrandingResolver` aplica la licencia, respeta un `ThemeSetting` activo (`bg-login-left`) cuando el tenant no tiene imagen izquierda propia, y resuelve el fallback sin duplicar los archivos globales.
- En Laravel Cloud (`redil-cloud-produccion`), `TenantBrandingStorage` abstrae el almacenamiento remoto (`redil_marca` en Cloudflare R2, servido vía `tenant.branding.asset` en `/marca/...`) frente al almacenamiento local, tanto para `PersonalizacionLogin` y `MarcaBlancaTenant` como para los PNG personalizados de `AccionesDashboard`.
- CSS almacenado en `storage/{tenant_id}/theme/_custom-variables.css` (o servido dinámicamente según `cuenta_inicial.tema_dinamico`).

### Notification System

- `NotificacionService` dispatch notificaciones
- Alcances: `global`, `individual`, `ministerio_directo`, `escala_ministerial`
- Filtro multi-sede y por rol
- Cola via Laravel `ShouldQueue`

---

## 6. Integrations

| Service | Purpose |
|---------|---------|
| **Bible API** | `bible-api.deno.dev` para devocionales |
| **Mailgun** | Emails transaccionales vía cola |
| **WhatsApp** | Notificaciones fallback para PWA |
| **YouTube/Vimeo** | Videos en LMS |
| **QR Codes** | Check-in y asistencia |
| **Laravel Cloud** | Deployment (Neon PostgreSQL, Valkey, Cloudflare R2) |

---

## 7. Project Structure

```
app/
├── Console/Kernel.php          # Commands, schedule
├── Exceptions/Handler.php       # Exception handling
├── Http/
│   ├── Controllers/             # API & Web controllers
│   ├── Middleware/              # Auth, tenant, locale
│   └── Kernel.php              # Middleware stack
├── Models/                      # Eloquent models
├── Services/                    # Business logic (ThemeService, NotificacionService, etc.)
├── Mail/                       # Email classes
├── Livewire/                    # Livewire components
├── Notifications/               # Notification classes
└── Providers/                  # Service providers

database/
├── migrations/                  # Central migrations
│   └── tenant/                 # Tenant migrations (run per tenant)
├── seeders/                    # Seeders
└── factories/                  # Model factories

resources/
├── views/                      # Blade views
│   ├── contenido/
│   │   ├── authentications/
│   │   ├── paginas/
│   │   │   ├── actividades/
│   │   │   ├── carrito/
│   │   │   ├── escuelas/
│   │   │   ├── grupos/
│   │   │   ├── usuarios/
│   │   │   └── ...
│   │   └── pages/
│   ├── layouts/
│   │   ├── sections/
│   │   └── commonMaster.blade.php
│   └── livewire/               # Livewire views
└── css/, js/

routes/
├── api.php                     # API routes
├── web.php                     # Web routes
└── app.php                     # Main app routes

storage/
├── tenant{id}/                 # Per-tenant files
│   ├── theme/                 # Generated CSS
│   └── uploads/              # User uploads
└── app/                       # Logs, cache

config/
├── tenancy.php                 # Multi-tenancy config
├── fortify.php                 # Auth config
└── filesystems.php            # Storage config
```

---

## 8. Security Model

### Autenticación y Autorización

- **Laravel Fortify** para authentication
- **Spatie Permission** para RBAC (roles, permisos)
- Políticas de modelo para autorización granular
- Middleware de suspensión de tenant

### Protección de Datos

- Mass assignment protection con `$fillable`/`$guarded`
- Sanitización de inputs en todos los formularios
- CSRF protection en todas las rutas web
- Rate limiting configurado

### Almacenamiento Seguro

- Uso de `tenant_asset()` para assets de tenants
- Aislamiento de storage por tenant
- No exposición de paths de filesystem

---

## 9. Workflow Agents (Documentation)

Los agentes de documentación están en `.agent/workflows/`:

| Agent | Purpose |
|-------|---------|
| `agenteActividades.md` | Gestión de eventos y actividades |
| `agenteAdminGlobal.md` | Administración del SaaS |
| `agenteCampusEstudiante.md` | Portal estudiantil LMS |
| `agenteConsolidacion.md` | Sistema de discipulado |
| `agenteContenidoDelCurso.md` | LMS contenido de cursos |
| `agenteCursoPrincipal.md` | Gestión de cursos |
| `agenteEscuelas.md` | Sistema académico |
| `agenteFormularioActividad.md` | Formularios de registro |
| `agenteGestionTiposGrupo.md` | Configuración de grupos |
| `agenteGrupos.md` | Grupos celulares |
| `agenteHistorialCalificaciones.md` | Reportes académicos |
| `agenteHomologaciones.md` | Equivalencias de cursos |
| `agenteIglesiaInfantil.md` | check-in infantil |
| `agenteLogin.md` | Autenticación |
| `agenteMaterias.md` | Gestión de materias |
| `agenteMatriculas.md` | Sistema de matrícula |
| `agenteMultiTenancy.md` | Arquitectura multi-tenant |
| `agenteNiveles.md` | Niveles académicos |
| `agenteNovedadesActividad.md` | Gestión de novedades e incidencias de inscripción |
| `agenteNotificaciones.md` | Sistema de notificaciones |
| `agentePeriodos.md` | Períodos académicos |
| `agentePeticiones.md` | Peticiones de oración |
| `agentePosts.md` | Feed de contenido |
| `agentePuntosDePago.md` | Sistema de cajas |
| `agentePWA.md` | Progressive Web App |
| `agenteReporteReuniones.md` | Reportes de servicios |
| `agenteReuniones.md` | Reuniones/cultos |
| `agenteRuedaVida.md` | Auto-evaluación |
| `agenteSistemaCalificaciones.md` | Calificaciones |
| `agenteTiempoConDios.md` | Devocionales |
| `agenteTipoPago.md` | Métodos de pago |
| `agenteUsuarios.md` | Gestión de usuarios |
| `agenteVersiculoDiario.md` | Versículos diarios |

---

## 10. Deployment

- **Laravel Cloud** como target de deployment
- **Neon** para PostgreSQL serverless
- **Valkey** para cache (Redis fork)
- **Cloudflare R2** para archivos estáticos

### 10.0. Flujo vigente de desarrollo y promoción (2026-10-09)

**Instrucción del responsable:** el computador actual tiene un entorno de desarrollo completo, con aplicación y base de datos locales. El flujo de promoción es secuencial:

```text
Local + BD local → pruebas locales aprobadas
                 → cPanel compartido vía SFTP → verificación en cPanel
                 → publicación del lote verificado en GitHub
                 → EC2 del cliente mediante git pull --ff-only → verificación final
```

| Entorno | Propósito | Cómo recibe cambios |
|---|---|---|
| Local (`/Users/m/Desktop/REDIL-CLOUD`) | Implementación y pruebas con BD local independiente | Edición local; pruebas pertinentes antes de promover |
| cPanel de desarrollo compartido | Integración y pruebas con el compañero | SFTP delimitado desde el perfil local `.vscode/sftp.json` |
| GitHub | Historial y versión revisada que se entrega al cliente | Commit/publicación del lote que pasó local y cPanel; revisión e integración en `main` |
| EC2 del cliente | Aplicación del cliente; no es un entorno de pruebas libre | Actualización desde el repositorio según `agenteAwsGit.md` |

**Precedencia:** esta instrucción sustituye la afirmación de la sección 7 de `.agent/skills/base-desarrollo/SKILL.md` de que el Mac solo sirve para editar y que todas las pruebas ocurren en remoto. También sustituye la subida automática al terminar una implementación prevista en la sección 10.1: primero validar localmente y luego promover el lote a cPanel cuando corresponda a la etapa solicitada. Las restricciones sobre secretos, datos, cambios ajenos y operaciones remotas siguen vigentes.

#### Separación y puertas de promoción

1. **Local:** identificar el lote y los cambios previos; comprobar que la aplicación, pruebas y herramientas de Boost apuntan al entorno local antes de ejecutar operaciones sobre datos. Usar BD, archivos, cachés y colas propios del entorno. La autorización para pruebas locales no autoriza migraciones destructivas, seeders generales ni uso de credenciales de clientes. Las versiones detectadas localmente no acreditan las de cPanel o EC2; comprobar compatibilidad antes de promover.
2. **cPanel compartido:** después de las pruebas locales, comparar cada archivo del lote con su referencia remota, conservar respaldos y verificar el resultado de SFTP según 10.1. Si aparece trabajo del compañero o una diferencia sin explicación, detener ese archivo y reconciliarlo antes de subir. No sincronizar toda la carpeta ni reemplazar configuraciones/BD del servidor por las locales. La subida de un archivo no demuestra que la funcionalidad haya pasado pruebas allí.
3. **Verificación en cPanel:** comprobar el flujo afectado con el tenant y rol previstos, errores y dependencias operativas pertinentes. Si falla, corregir en local, repetir las pruebas y volver a promover únicamente los archivos corregidos. No dar por aprobado cPanel con evidencia exclusivamente local.
4. **GitHub:** publicar solo el lote probado y revisado, sin secretos ni archivos propios de los ambientes. Los commits locales usados para seguimiento no equivalen a una liberación aprobada. Respetar las reglas de autorización Git; esta documentación no ejecuta ni autoriza por sí sola commits, pushes o merges. Registrar qué revisión/contenido pasó cPanel y asegurar que coincide con el lote publicado; cualquier cambio posterior exige revalidación.
5. **EC2:** únicamente después de aprobar cPanel y publicar/revisar el lote en GitHub, seguir el preflight de `agenteAwsGit.md`, preservar personalizaciones del cliente, actualizar sin forzar y verificar el commit aplicado y el flujo afectado. Migraciones, seeders, cachés, assets y workers requieren el plan específico de esa entrega; no se ejecutan por defecto al hacer `pull`.

Al entregar una tarea, indicar por separado: archivos del lote, pruebas locales, subida y verificación de cPanel, revisión publicada en GitHub, y actualización/verificación de EC2. Las etapas no realizadas se reportan como pendientes; una prueba local no acredita despliegue.

Laravel Cloud conserva su planificación independiente en `knowledge/delivery/DESPLIEGUEREDILCLOUD.md`; no sustituye este circuito actual con cPanel y EC2. Esta actualización es documental y no implica conexiones ni despliegues.

### 10.1. Sincronización asistida SFTP desde el equipo local

**Instrucción del responsable (2026-09-28), subordinada al flujo actualizado de 10.0:** después de validar localmente y alcanzar la etapa de promoción a cPanel, el agente puede subir los archivos elegibles del lote mediante SFTP directo, sin exigir abrirlos y guardarlos uno por uno en Antigravity. No es necesario controlar el plugin del IDE. Esta alternativa sustituye el guardado manual descrito en la sección 7.2 de `.agent/skills/base-desarrollo/SKILL.md` únicamente cuando se cumplen las condiciones siguientes; no habilita comandos remotos ni modifica las demás restricciones del proyecto.

#### Condiciones de activación

- Ejecutarse en el computador local del responsable identificado para esta tarea. La raíz actual es `/Users/m/Desktop/REDIL-CLOUD`; reemplaza la referencia anterior a `/Users/macosxdarwin/Desktop/REDIL-CLOUD`. Comprobar el entorno real y el perfil SFTP antes de promover. Una copia en un contenedor, worktree, CI, servidor u otro equipo no hereda automáticamente la autorización de subida.
- Leer las credenciales únicamente desde `.vscode/sftp.json` local, sin imprimirlas, copiarlas a documentación ni incluirlas en el lote. El destino autorizado es el cPanel de desarrollo de la cuenta `redil2024`, raíz `/home/redil2024/public_html`, no Laravel Cloud ni infraestructura de clientes. Si el perfil, host, cuenta o destino cambia respecto del destino previamente verificado, solicitar confirmación antes de escribir.
- Validar la identidad SSH contra una clave de host conocida. No aceptar automáticamente claves nuevas o modificadas. Respetar las aprobaciones de red y permisos que solicite la herramienta; esta instrucción no las omite.
- La instrucción aplica durante tareas de implementación, no como vigilancia permanente de archivos ni en consultas, diagnósticos o tareas exclusivamente documentales. Si el usuario pide trabajar solo en local o no desplegar, no subir nada.
- **Alcance ampliado por el responsable (2026-09-28):** subir mediante SFTP los archivos elegibles creados o modificados por el agente en cada tarea de implementación autorizada, de cualquier módulo o área del proyecto. No se limita a administración central. Incluye controladores, servicios, componentes, vistas, rutas, configuración y otros archivos necesarios de la tarea, respetando las exclusiones y validaciones siguientes. Esta autorización no incluye cambios previos ajenos a la tarea ni habilita una sincronización indiscriminada de todo el repositorio.

#### Procedimiento por tarea

1. Antes de editar, identificar los archivos de la tarea y conservar su estado local y remoto de referencia. No tomar todos los cambios existentes del repositorio como parte de la entrega.
2. Revisar y validar los cambios; anunciar el lote que se va a subir. No publicar código con errores conocidos ni un lote incompleto. Si falta una referencia fiable para distinguir cambios previos o hay diferencias remotas no explicadas, detener la subida de ese lote y consultar; no sobrescribir el trabajo del compañero.
3. Excluir secretos (`.env` y variantes, claves, credenciales), `.vscode/`, `.git/`, dependencias, logs, cachés, archivos de usuarios, documentación interna y pruebas. No sincronizar directorios completos ni usar opciones de borrado espejo. No subir `UserSeeder` ni `TenantDatabaseSeeder` bajo esta autorización. Mantener `routes/web.php` como cambio manual hasta nueva autorización explícita, entregando al usuario las rutas necesarias.
4. Respaldar los archivos remotos que se reemplazarán en una carpeta privada fuera de `public_html`, con un manifiesto de rutas y hashes sin secretos. Revalidar el estado remoto justo antes de reemplazar. Subir a archivos temporales y reemplazar de forma atómica por archivo cuando el servidor lo permita; verificar el contenido final por checksum y conservar permisos adecuados. Esto no vuelve atómico un despliegue de varios archivos: si requiere mantenimiento o una transición coordinada, detenerse y acordar ese procedimiento.
5. No ejecutar automáticamente Artisan, migraciones, seeders, Composer, compilaciones, cambios de `.env`, cron, reinicios de workers ni comandos Git. Si el lote necesita estas acciones o cambios manuales de rutas para funcionar, explicar comandos, orden y riesgos y coordinar la activación antes de publicarlo. Una subida SFTP no acredita que migraciones, cachés, assets o procesos estén actualizados.
6. Informar qué archivos se subieron y verificaron, dónde quedó el respaldo y qué acciones manuales faltan. Registrar la entrega en el WI y la documentación del módulo cuando corresponda. Ante un fallo parcial, indicar exactamente lo aplicado y lo pendiente; no declarar éxito ni restaurar por encima de cambios remotos posteriores.

**Límite:** esta regla documenta cómo debe actuar el agente cuando tenga acceso a las herramientas y lea estas instrucciones; no instala un sincronizador, no configura el plugin y no garantiza que otros editores o agentes la carguen automáticamente. El flujo de producción en Laravel Cloud sigue siendo independiente y se rige por `knowledge/delivery/DESPLIEGUEREDILCLOUD.md`.

---

## 11. Integridad Absoluta del Código (Directrices Anti-Truncado para Agentes de IA)

Para garantizar la estabilidad del software y evitar la pérdida accidental de lógica de negocio en el código fuente, cualquier agente de IA o desarrollador DEBE acatar estrictamente:

### 11.1. Prohibición Absoluta de Marcadores de Omisión / Elipsis
- **NUNCA** utilizar marcadores de posición, pseudocódigo o comentarios abstractos de omisión como:
  - `/* ... */`
  - `// ... resto del código ...`
  - `// ... sin cambios ...`
  - `/* lógica previa */`
  - `<!-- ... -->`
- Todo bloque de código que se escriba o edite DEBE ser **100% completo, ejecutable y funcional**. Nunca asumir que el código existente se preservará si se reemplaza por un comentario de resumen.

### 11.2. Edición Quirúrgica y No Destructiva
- Preferir siempre modificaciones atómicas dirigidas sobre las líneas exactas a cambiar (`replace_file_content`), evitando sobreescribir bloques o métodos enteros innecesariamente.
- Si se reescribe un bloque contenedor, clase o vista, se DEBEN transferir y respetar íntegramente todos los métodos, callbacks, listeners de eventos (`@this.on`, Alpine, SweetAlert2), directivas y validaciones preexistentes.

### 11.3. Verificación de Completitud
- Antes de finalizar cualquier cambio, el agente debe auto-revisar que ninguna función o listener haya quedado vacío o con lógica simulada.

---

## 12. Arquitectura de Conocimiento Vivo (Kaddo KDD & Lifecycle v2)

REDIL Cloud implementa **Knowledge Driven Development (KDD)** a través del framework **Kaddo** y su ciclo **Kaddo Lifecycle v2**, manteniendo una capa de conocimiento viva (*living knowledge layer*) acoplada al código fuente en el directorio `knowledge/`.

### 12.1. Modelo de Conocimiento en 4 Capas

1. **Business Layer (`knowledge/business/`):** Problema, usuarios, propuesta de valor e impacto en el ministerio.
2. **Product Layer (`knowledge/product/`):** Capacidades, decisiones de diseño, flujos y criterios de aceptación (ACs).
3. **Tech Layer (`knowledge/tech/`):** Arquitectura de módulos, estándares, ADRs, dominios y el **Orquestador** (`knowledge/tech/orchestrator.md`).
4. **Delivery Layer (`knowledge/delivery/`):** Roadmap, Work Items (`draft`, `ready`, `in-progress`, `completed`), playbooks de desarrollo y runbooks de despliegue.

### 12.2. Ciclo de Vida de 7 Etapas (Kaddo Lifecycle v2)

El desarrollo asistido por IA sigue un ciclo cerrado de 7 etapas donde cada Work Item (WI) actúa como contrato físico trazable:

```
Intención ──► Definición ──► Planeación ──► Implementación ──► Evidencia ──► Verificación ──► Aprendizaje
   ▲          (Refinement)   (Context Bal.)   (In-Progress)     (Diff & ACs)   (kaddo guard)   (kaddo learn)
   │                                                                                                │
   └────────────────────────────────── Memoria Viva (knowledge/) ───────────────────────────────────┘
```

1. **Intención (Captured Intent):** Captura la necesidad inicial en `knowledge/delivery/work-items/draft/WI-XXX.md`.
2. **Definición (Refinement → Ready):** El agente de refinamiento formula Criterios de Aceptación (ACs) verificables, módulos, patrones de archivos (`code:` globs) y sugerencia de rama Git. El desarrollador humano revisa y aprueba (moviendo a `ready/`).
3. **Planeación & Balanceo de Contexto (Context Balancing):** Se asigna el nivel de contexto requerido (**Lightweight**, **Standard** o **Deep**) para alimentar a Gemini Flash vía `kaddo context`, evitando sobrecarga de tokens y alucinaciones.
4. **Implementación:** El agente de desarrollo mueve el ítem a `in-progress/` y ejecuta cambios quirúrgicos limitados a los globs de `code:`, respetando las directrices de integridad de código (Sección 11).
5. **Evidencia Objetiva (Verdad Física en Git):** El agente entrega un reporte basado en el estado físico de Git (`git diff` / staged files), matriz de cumplimiento de ACs (1:1), pruebas ejecutadas y propuesta formal de commit. Queda estrictamente prohibida la finalización con un simple "ya terminé".
6. **Verificación & Guard:** Ejecución de `kaddo verify` y `kaddo guard` para detectar desvíos de conocimiento (*Knowledge Drift*) respecto a los archivos autorizados en `code:`.
7. **Aprendizaje & Memoria Viva (`kaddo learn`):** Se capturan lecciones aprendidas y particularidades técnicas, actualizando `knowledge/` y archivando el ítem en `completed/`.

### 12.3. División de Responsabilidades: CLI Determinista vs. LLM Interpretativo

```
┌───────────────────────────────────────────────────────────┐
│              CLI DETERMINISTA (kaddo CLI)                 │
│  • Escaneo técnico de inventario (`kaddo scan`)           │
│  • Empaquetado y estructuración de contexto (`context`)  │
│  • Gestión física de carpetas y contratos de trabajo      │
│  • Verificación de diffs en Git y detección de drift      │
│  • Cero llamadas a API, 100% libre de alucinaciones       │
└─────────────────────────────┬─────────────────────────────┘
                              │ (Context Pack estructurado)
                              ▼
┌───────────────────────────────────────────────────────────┐
│            LLM INTERPRETATIVO (Gemini Flash 3.8)         │
│  • Extracción de capacidades de negocio (Product)         │
│  • Reconstrucción de arquitectura y baseline técnico      │
│  • Refinamiento de Criterios de Aceptación (ACs)           │
│  • Sugerencia de ramas y propuestas Conventional Commits  │
│  • Generación de reportes de evidencia basados en diffs   │
└───────────────────────────────────────────────────────────┘
```

### 12.4. Estrategia Git y Fronteras Estrictas del Agente (Agent Git Boundaries)

Para preservar la seguridad y el control absoluto del desarrollador sobre el historial del repositorio:

- **Prohibición de ejecución de comandos Git:** Ni la CLI de Kaddo ni los agentes de IA ejecutan autónomamente `git branch`, `git checkout`, `git commit`, `git push` o `git merge`.
- **Atribución consultiva y de propuesta:** El agente solo sugiere el nombre de la rama (ej. `feature/WI-XXX-slug`) y la propuesta formateada de mensaje bajo la convención **Conventional Commits** (ej. `feat(usuarios): permitir cambio de rol activo (ref WI-XXX)`).
- **Human-in-the-Loop:** El desarrollador humano revisa y ejecuta los cambios de estado en Git en su terminal local.
- **Configuración central:** Regida por `.kaddo/git.yml` y documentada en `knowledge/tech/git-strategy.md` (GitHub Flow + Conventional Commits + SemVer).

### 12.5. Módulos Globales Transversales (Global Docs)

Aspectos transversales del repositorio centralizados en `knowledge/tech/`:
1. **Standards (`knowledge/tech/standards.md`):** Convenciones de código, estándares de UI, Pint y checklist de PRs.
2. **Security (`knowledge/tech/security.md`):** Aislamiento multi-tenant, sanitización, manejo de variables de entorno y protección de datos PII.
3. **Stack (`knowledge/tech/stack.md`):** Laravel, PHP 8.2, Livewire 3, PostgreSQL, Valkey, Reverb y dependencias oficiales.
4. **Git Strategy (`knowledge/tech/git-strategy.md`):** Políticas de ramas, tipos de WI y commits.

### 12.6. Control de Desplazamiento de Conocimiento (`kaddo guard`)

`kaddo guard` actúa como escáner estático cruzando los archivos modificados en `git diff` contra los patrones `code:` (globs) definidos en el YAML del Work Item:
- Si el código cambia pero el Work Item o la documentación del dominio no se actualiza para reflejar la evidencia, `kaddo guard` emite una alerta informativa no bloqueante (*Possible Knowledge Drift*).

### 12.7. Orquestador de Reglas y Dominios

El archivo maestro [knowledge/tech/orchestrator.md](file:///Users/m/Desktop/REDIL-CLOUD/knowledge/tech/orchestrator.md) rige el enrutamiento de solicitudes, las puertas de alcance por dominio (actualmente piloto en Usuarios, Roles/Permisos y Grupos con excepciones autorizadas como WI-017 AdminGlobal) y las decisiones arquitectónicas congeladas.

---

## 13. Eficiencia de Tokens, Velocidad de Ejecución y Validaciones Críticas para Agentes

Para evitar consumo excesivo de tokens, demoras innecesarias y regresiones al promover cambios entre Local, cPanel y Laravel Cloud, todo agente DEBE aplicar estas reglas operativas:

### 13.1. Optimización de Tokens y Turnos

1. **Lectura quirúrgica en archivos monolíticos:** Varios controladores y seeders superan las 2.500–4.400 líneas (`GrupoController.php`, `ConsolidacionController.php`, `PeticionController.php`, `UserController.php`, `PermisoSeeder.php`). Queda prohibido leer cientos de líneas a ciegas: localizar primero la línea exacta con `grep -n` y leer rangos acotados (`40–80` líneas alrededor del método objetivo).
2. **Agrupación estricta por turno (Batching):** Ejecutar en paralelo todas las lecturas independientes en un turno y todas las ediciones independientes en otro. No hacer una llamada de herramienta por turno ni releer archivos que no han cambiado.
3. **Uso directo de herramientas nativas en `~/Desktop`:** Dado que `/Users/m/Desktop/REDIL-CLOUD` está protegido por el sandbox de macOS para comandos de terminal que escriben en disco, usar directamente las herramientas nativas de lectura/edición de archivos para modificar código en lugar de scripts intermedios en shell, reservando `BypassSandbox: true` únicamente para operaciones reales de red/socket (`PostgreSQL`, `SSH/SFTP`, `git push`).
4. **Conexiones SSH/SFTP no interactivas sin esperas de `pty`:** En OpenSSH moderno sobre macOS, usar `SSH_ASKPASS` efímero (`chmod 700`, eliminado en `finally`) con `SSH_ASKPASS_REQUIRE=force` y `ConnectTimeout=10` leyendo `.vscode/sftp.json` sin exponer credenciales en argumentos ni logs, evitando bloqueos de 60s por `pseudo-terminal`.
5. **Una sola corrida consolidada de validación final:** Agrupar al cierre de la edición:
   - `vendor/bin/pint <rutas_modificadas> --format agent` (en el repo local pasar rutas explícitas en lugar de `--dirty` global para no escanear respaldos históricos como `migracion-crecer/`).
   - `php -l` sobre los archivos PHP tocados.
   - `php -d memory_limit=512M vendor/bin/phpunit <tests_afectados>` (evita agotamiento del límite CLI de `128M` cuando se ejecutan migraciones completas de tenants).
6. **Corte de contexto entre fases grandes:** Cuando el usuario encadene tareas distintas en una misma sesión (ej. desarrollo de módulo → sincronización cPanel → despliegue Cloud), recomendar `/compact` o abrir conversación nueva al cerrar cada fase para no reenviar decenas de miles de tokens acumulados en cada turno.

### 13.2. Validaciones Críticas de Permisos, Migraciones y Laravel Cloud

1. **Precedencia obligatoria `*_todos` / `*_todas` sobre `*_solo_ministerio`:**
   - En REDIL, los permisos `*_solo_ministerio` y `listar_solo_*` (`PermisosCuentaInicial::RESTRICCIONES_ALCANCE`) son **filtros restrictivos de alcance**, no capacidades aditivas.
   - Nunca asignarlos a roles globales (`Super Administrador REDIL`, `Administrador iglesia`) en seeders ni migraciones.
   - En todo controlador, modelo, middleware o componente Livewire, evaluar siempre primero el permiso global (`*_todos` / `*_todas`) y encadenar la restricción ministerial con `elseif` (o `! $rolActivo->hasPermissionTo('..._todos')`), nunca con dos `if` consecutivos que sobrescriban la consulta global con `gruposMinisterio()`.
2. **Migraciones tenant seguras para cuentas nuevas y existentes:**
   - Si una migración tenant inserta registros en catálogos base (`campos_formulario_usuario`, `campos_perfil_usuario`, `campos_informe_excel`), condicionar el `insert` a `DB::table('...')->exists()` para no desplazar los IDs canónicos `1..N` cuando `tenants:migrate` corre en una cuenta nueva vacía antes de `CuentaInicialTenantSeeder`.
   - En Laravel Cloud (`redil-cloud-produccion`), no eliminar columnas históricas con datos (`users.ciudad`, `barrios`, etc.) salvo instrucción explícita y respaldo verificado.
3. **Disco efímero e integridad de `global_media` en Laravel Cloud:**
   - Todo archivo agregado a `resources/global-media.json` DEBE quedar des-ignorado explícitamente tanto en `.gitignore` raíz como en `storage/app/global_media/.gitignore`, validando antes del commit con `node resources/publish-global-media.cjs` y comprobando que el 100% del manifiesto figure en `git ls-files storage/app/global_media` (de lo contrario `pnpm run build` fallará en Cloud).
   - No depender de rutas locales de tenant (`tenant_asset(...)`) para íconos, banners, pines de mapa o fondos predeterminados sin contar con respaldo en `global_media`, R2 (`TenantBrandingStorage`) o renderizado CSS/SVG.
4. **Frontera entre repositorio Local y repositorio limpio de Cloud:**
   - `/Users/m/Desktop/REDIL-CLOUD` corresponde al entorno local / cPanel / EC2; `/Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion` corresponde a `IDEA-ARRIBA-REDIL/redil-cloud-produccion` (`main`).
   - Al promover cambios hacia `redil-cloud-produccion`, nunca sobrescribir los archivos exclusivos de Cloud (`config/cuenta_inicial.php`, `TenantBrandingStorage.php`, `ThemeService.php`, `LoginBrandingResolver.php`, `PersonalizacionLogin*`, `MarcaBlancaTenant.php`, `ConfigurarNuevoTenantJob.php`, `macros.blade.php` ni la guardia `app()->environment(['local', 'testing'])` en `routes/app.php`).
   - En Laravel Cloud la base PostgreSQL activa del entorno principal es `redil_inicial` (`--base=redil_inicial`). Las pruebas automatizadas locales de aprovisionamiento (`CuentaInicialTenantTest`, `DemoComercialTenantTest`) deben usar exclusivamente bases efímeras `redil_integracion_test_YYYYMMDD` y eliminarlas al finalizar.



