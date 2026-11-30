# Módulo: Acciones del Dashboard ("¿Qué deseas hacer hoy?")

Este módulo gestiona los accesos rápidos configurables de la sección **"¿Qué deseas hacer hoy?"** en el Dashboard principal y la visualización automática de la tarjeta de **Cumpleaños**.

## Modelos y Datos

- **Modelo**: `App\Models\AccionDashboard`
- **Tabla**: `acciones_dashboard`
- **Tablas Pivote de Segmentación**:
  - `accion_dashboard_tipo_usuario`: Relaciona acciones con `App\Models\TipoUsuario`.
  - `accion_dashboard_role`: Relaciona acciones con `App\Models\Role`.
- **Campos Clave**:
  - `nombre`: Título corto visible debajo del ícono o imagen (ej. `Academia`, `Grupos`).
  - `url`: Ruta relativa interna (ej. `/escuelas/dashboard`, `/grupos`), nombre de ruta Laravel o URL externa (`https://...`).
  - `abrir_nueva_pestana`: Define si el enlace abre con `target="_blank"`.
  - `tipo_visual`: `'icono'` (Tabler Icons de la plantilla) o `'imagen'` (archivo PNG subido).
  - `icono_clase` / `icono_color`: Clase CSS del ícono Tabler (`ti ti-...`) y color hexadecimal del círculo de fondo.
  - `imagen`: Nombre del archivo PNG.
  - `visible_todos`: Booleano que determina si se muestra a todos los usuarios o solo a los Tipos de Usuario / Roles asociados.
  - `orden` y `activo`: Controlan la posición en el carrusel y el estado de publicación.

## Sistema de Imágenes (Dual Storage)

El accessor `getImagenUrlAttribute()` en `App\Models\AccionDashboard` implementa una resolución en dos niveles:

1. **Almacenamiento Local (dev / cPanel)**: Verifica si el archivo existe en el disco `public` del inquilino (`img/acciones-dashboard/{imagen}`) y lo sirve mediante `tenant_asset()`.
2. **Almacenamiento Remoto R2/S3 (Laravel Cloud — `redil-cloud-produccion`)**: Cuando `TenantBrandingStorage::remoteEnabled()` está activo (`TENANT_BRANDING_DISK=redil_marca`), `GestionarAccionesDashboard` guarda los PNG personalizados vía `TenantBrandingStorage::store()` (`readStream()`) en `tenants/{tenantId}/img/acciones-dashboard/{imagen}` y `getImagenUrlAttribute()` los resuelve mediante `TenantBrandingStorage::url()` (`route('tenant.branding.asset', ...)` → `/marca/img/acciones-dashboard/{imagen}`).
3. **Almacenamiento Global (`global_media`)**: Las imágenes predeterminadas del sistema (`Funcionalidad-escuelas.png`, `Funcionalidad-grupos.png`, `Funcionalidad-cumpleanos.png`) y el fallback cuando no existe imagen personalizada se sirven directamente desde `Storage::disk('global_media')->url(...)` (en Cloud, normalizando el alias sin tilde `Funcionalidad-cumpleanos.png` definido en `resources/global-media.json`).

> **Confirmación de carga en Livewire + S3**: En `resources/views/livewire/dashboard/gestionar-acciones-dashboard.blade.php`, el input de carga individual protege `temporaryUrl()` con `isPreviewable()` y muestra una alerta visual verde con el nombre del archivo cargado antes de guardar.

## Regla Automática de la Opción "Cumpleaños"

La tarjeta de **Cumpleaños** se ubica siempre **al final** del listado de acciones y su visibilidad es calculada automáticamente en `App\Livewire\Dashboard\AccionesDashboard` cuando se cumplen dos condiciones en simultáneo:

1. **Permiso en Rol Activo**: El rol activo del usuario (`model_has_roles.activo = true`) debe contar con el permiso configurable `dashboard.ver_cumpleanos`.
2. **Encargado de Grupo con Integrantes**: El usuario debe ser encargado de al menos un grupo activo (`grupos.dado_baja = false`) que tenga integrantes registrados (`whereHas('asistentes')`), o bien contar con el permiso global `personas.lista_asistentes_todos`.

De esta forma, si un usuario tiene habilitado el permiso en perfiles como *Maestro*, *Punto de Pago* o *Consejero* pero no tiene grupos a cargo con integrantes, el botón no se muestra. Cuando opera bajo un rol con el permiso (ej. *Líder*) y tiene un grupo con integrantes a cargo, el botón se habilita y abre el offcanvas `#offcanvasBirthday` con el componente `@livewire('proximos-cumpleanos')`.

## Carrusel Responsivo (1 Sola Línea)

El componente `resources/views/livewire/dashboard/acciones-dashboard.blade.php` presenta las tarjetas en una única fila horizontal (`flex-nowrap`):
- Muestra inicialmente **4 elementos visibles** tanto en dispositivos móviles y tablets como en escritorio.
- Cuando existen más de 4 elementos visibles (soportando hasta 50 o más enlaces), los adicionales quedan ocultos en el carrusel y se activan flechas laterales de desplazamiento (`prev` / `next`) junto con desplazamiento táctil.

## Componentes y Controladores

- **Widget del Dashboard**:
  - Clase: `App\Livewire\Dashboard\AccionesDashboard`
  - Vista: `resources/views/livewire/dashboard/acciones-dashboard.blade.php`
  - Invocación en Dashboard: `@livewire('dashboard.acciones-dashboard')`
- **Panel Administrativo (Menú Configuración → Acciones del dashboard)**:
  - Controlador: `App\Http\Controllers\AccionDashboardController`
  - Ruta: `GET /configuracion/acciones-dashboard` (`acciones-dashboard.index`)
  - Permiso requerido: `configuraciones.subitem_acciones_dashboard`
  - Componente Livewire CRUD: `App\Livewire\Dashboard\GestionarAccionesDashboard`
  - Vista CRUD: `resources/views/livewire/dashboard/gestionar-acciones-dashboard.blade.php`
- **Seeder y Migraciones**:
  - Migración de tablas: `database/migrations/tenant/2026_11_17_111500_create_acciones_dashboard_tables.php`
  - Seeder idempotente: `Database\Seeders\AccionDashboardSeeder` (asigna permisos a roles admin/líderes y crea `Academia` y `Grupos`)
  - En Laravel Cloud (`redil-cloud-produccion`), la migración `database/migrations/tenant/2026_11_17_111600_seed_acciones_dashboard_permissions_and_defaults.php` ejecuta `AccionDashboardSeeder` durante `tenants:migrate` y limpia la caché de Spatie (`PermissionRegistrar`).
- **Pruebas Cloud**: `tests/Unit/AccionesDashboardCloudTest.php` en `redil-cloud-produccion` (`5 tests, 14 assertions`).
