# Estado Actual del Proyecto CRECER

## Sincronización Bidireccional Completa `cPanel ↔ Local` (Paridad Total) · 27 de noviembre de 2026

- **Paso 1 (`cPanel → Local`, `16` archivos descargados + `1` fusión quirúrgica):**
  - Respaldo local previo en [`manifest.json`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/respaldos-locales/cpanel-pull-20261127-142808/manifest.json) (`backed_up: 12`, `pulled: 16`, `php_lint_errors: []`).
  - Se incorporaron [`GeocodingService.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Services/GeocodingService.php), `LocationIQ` en [`config/services.php`](file:///Users/m/Desktop/REDIL-CLOUD/config/services.php), rediseño de tipos de grupos y tipos de usuario permitidos ([`GestionarTipoDeGruposController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/GestionarTipoDeGruposController.php), [`TipoGrupo.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/TipoGrupo.php), [`UsuariosParaBusqueda.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Usuarios/UsuariosParaBusqueda.php), vistas en `gestionar-tipos-de-grupos/`) y mejoras de geoasignación ([`UserController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/UserController.php), [`MapaGeoAsignacion.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Usuarios/MapaGeoAsignacion.php) y vistas).
  - En [`GrupoController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/GrupoController.php#L3684-L3692) se fusionó únicamente `GeocodingService` en `georreferencia()` preservando la optimización a 20 niveles (`71e477b`), los `elseif` de permisos (`8fff9a7`) y la URL de creación, y se conservó [`mapa-de-grupos.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/grupos/mapa-de-grupos.blade.php) local con fallback SVG.
- **Paso 2 (`Local → cPanel`, `267` archivos subidos):**
  - Se implementó `--push` en [`.agent/scripts/sync_cpanel.py`](file:///Users/m/Desktop/REDIL-CLOUD/.agent/scripts/sync_cpanel.py) (compatible con Python 3.6 remoto, respaldo previo automático y verificación `SHA-256` + `php -l` por archivo).
  - Subidos **267 archivos**: `170` archivos de código/configuración/migraciones/seeders/vistas/rutas + `97` de `public/build`, `public/assets/js/pwa-push.js`, `public/sw.js` y `composer.json` (incluyendo Rueda de la Vida v2, Menú Principal, Notificaciones Cumpleaños / PWA Push, Homologaciones, Escuelas, Finanzas y `graficoDelMinisterio` optimizado).
  - **Respaldo privado en cPanel:** `/home/redil2024/backups/cpanel-push-20261127-143404` (`backed_up: 109`, `php_lint_errors: []`).
- **Verificación de paridad final:** `--status` en cero completo (`only_local: []`, `only_cpanel: []`, `modified_real: []`, `modified_ws_only_count: 0`) y `public_and_composer_mismatches: 0`.
- **Pendiente manual en cPanel / BD (no ejecutado automáticamente):**
  - Evaluar migraciones tenant nuevas en cPanel (`2026_11_25_152613`, `2026_11_26_120000`, `2026_11_26_164444`, `2026_11_27_101543`) y seeders aditivos (`AgregarPermisoGestionRuedaDeLaVidaSeeder`, `AgregarPermisoGestionMenuPrincipalSeeder`, `AgregarPermisoGestionNotificacionesSeeder`, `AgregarTiposNotificacionesPwaSeeder`, `AgregarNotificacionesCumpleanosSeeder`).
  - Limpiar cachés en cPanel (`php artisan optimize:clear`), configurar `LOCATIONIQ_API_KEY` si falta en `.env` de cPanel y ejecutar `composer install` si se utilizará `symfony/mailgun-mailer`.

## Sincronización Segura `cPanel → Local` y Validación del Script de Bajo Consumo · 26 de noviembre de 2026

- **Sincronización ejecutada sin pérdida de trabajo local ni regresiones:**
  - Se corrigió y validó [`.agent/scripts/sync_cpanel.py`](file:///Users/m/Desktop/REDIL-CLOUD/.agent/scripts/sync_cpanel.py) (`--status`, `--analyze`, `--diff`, `--pull`) con exclusión de metadatos macOS `._*`, respaldo local previo obligatorio en [`manifest.json`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/respaldos-locales/cpanel-pull-20261126-163912/manifest.json), verificación `SHA-256` por archivo y validación `php -l`.
  - **Descargados desde cPanel (18 archivos: 5 nuevos + 13 actualizados):**
    - Nuevo módulo **Configuración de Mi Tiempo con Dios**: [`ConfiguracionTiempoConDiosController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/ConfiguracionTiempoConDiosController.php), [`GestionarTiempoConDios.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Configuracion/GestionarTiempoConDios.php), migración [`2026_11_25_142000_add_activo_to_secciones_y_campos_tiempo_con_dios_table.php`](file:///Users/m/Desktop/REDIL-CLOUD/database/migrations/tenant/2026_11_25_142000_add_activo_to_secciones_y_campos_tiempo_con_dios_table.php) y vistas asociadas, además de las actualizaciones en [`TiempoConDiosController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/TiempoConDiosController.php), [`ValidarFormulario.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/TiempoConDios/ValidarFormulario.php), [`CampoTiempoConDios.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/CampoTiempoConDios.php), [`SeccionTiempoConDios.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/SeccionTiempoConDios.php) y `nuevo.blade.php`.
    - Actualizaciones de **Consolidación KPI Dashboard y Peticiones** (`2026-11-26`): selector dinámico de columnas/tareas en [`ConsolidacionController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/ConsolidacionController.php), [`DetalleConsolidacionKpiDashboardExport.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Exports/DetalleConsolidacionKpiDashboardExport.php) y `detalle-kpi-dashboard.blade.php`; filtros de sede/país/origen/asignación, validación y exportación dinámica en [`Helpers.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Helpers/Helpers.php), [`PeticionesExport.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Exports/PeticionesExport.php), [`PeticionController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/PeticionController.php) (preservando el disco tenant por defecto en `Excel::store` para `tenant_asset`) y vistas de peticiones.
  - **Fusionados quirúrgicamente (4 archivos):** tarjeta `Mi tiempo con Dios` en [`ConfiguracionController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/ConfiguracionController.php), permiso aditivo `configuraciones.subitem_tiempo_con_dios` en [`PermisoSeeder.php`](file:///Users/m/Desktop/REDIL-CLOUD/database/seeders/PermisoSeeder.php), rutas en [`routes/app.php`](file:///Users/m/Desktop/REDIL-CLOUD/routes/app.php) y método `ubicacionTexto()` en [`User.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/User.php) (preservando `tieneJurisdiccionSobreSede()`).
  - **Protegidos sin sobrescribir:** todos los avances locales sin commit (`RuedaDeLaVida*`, `Homologaciones*`, `Finanzas*`, `Escuelas*`, bienvenida de Tiempo con Dios, `ConfiguracionGeneral*`) y las correcciones recientes en `HEAD` (`fbfa7001`, `71e477b`).
- **Pendiente manual en BD local / futuras entregas:**
  - Evaluar y ejecutar la migración tenant nueva [`2026_11_25_142000_add_activo_to_secciones_y_campos_tiempo_con_dios_table.php`](file:///Users/m/Desktop/REDIL-CLOUD/database/migrations/tenant/2026_11_25_142000_add_activo_to_secciones_y_campos_tiempo_con_dios_table.php).
  - Crear de forma aditiva e idempotente el permiso `configuraciones.subitem_tiempo_con_dios` sin ejecutar `PermisoSeeder` general sobre datos existentes.

## Optimización de `graficoDelMinisterio` a 20 niveles (`71e477b`) y Protocolo de Sincronización de Bajo Consumo de Tokens · 26 de noviembre de 2026

- **Eliminación del timeout `504 Gateway time-out` en `/grupo/grafico-del-ministerio/{nodo}/20` ([`GrupoController.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Http/Controllers/GrupoController.php#L3957-L4450)):**
  - Se precalcularon fuera del bucle `while` todas las banderas de permisos del rol activo, los formularios de modificación tipo 2, el `csrf_token()` y las URLs de banners predeterminados, eliminando ~15.000 llamadas a `Gate::can` (`UserPolicy`), ~27.000 resoluciones de `route()` y docenas de consultas de formularios/almacenamiento dentro del recorrido.
  - Se reemplazaron las búsquedas lineales `in_array()` (`O(N²)`) por mapas hash `O(1)` (`$usuariosDibujadosMap`, `$gruposDibujadosMap`, `$aristasDibujadasMap`), se omitió el bucle duplicado de KPIs cuando `$maximos_niveles >= 20` y se agregó `with(['tipoUsuario', 'gruposDondeAsiste.tipoGrupo'])` en `$usuarios_no_dibujados`.
  - **Resultado medido sobre `tierranueva` (20 niveles, 1.806 nodos y 1.934 aristas):** bajó de `> 60.000 ms` (HTTP 504) a **`4.445 ms` (`4.4 s`) y solo `80` consultas SQL**. Publicado en `IDEA-ARRIBA-REDIL/redil-cloud-produccion` (`main` → **`71e477b`**) y sincronizado en el repositorio local.
- **Protocolo y script de sincronización cPanel de bajo consumo de tokens:**
  - Se creó [`.agent/scripts/sync_cpanel.py`](file:///Users/m/Desktop/REDIL-CLOUD/.agent/scripts/sync_cpanel.py) (`--status` y `--diff <ruta>`) que calcula en 1 sola llamada SSH (`SSH_ASKPASS_REQUIRE=force`) los hashes `SHA-256` exactos y normalizados (descartando diferencias de solo espacios o formato de Laravel Pint) e imprime únicamente el JSON compacto de archivos con cambios reales.
  - Se documentó el protocolo obligatorio en el **Paso 1.0.1** de [`agenteAwsGit.md`](file:///Users/m/Desktop/REDIL-CLOUD/agenteAwsGit.md#L185-L214).

## Corrección de visibilidad global de Grupos, Mapa de Grupos y Gráfico del Ministerio en Cloud (`8fff9a7`) · 25 de noviembre de 2026

- **Causa raíz identificada:** Los **233 grupos** de `comercial.redil.cloud` sí estaban creados en PostgreSQL, pero `CuentaInicialTenantSeeder` asignaba todos los permisos (`Permission::all()`) a `Super Administrador REDIL` y `Administrador iglesia`, incluyendo las 16 banderas restrictivas de alcance (`*_solo_ministerio` / `listar_solo_*`). En `GrupoController` (`listar`, `listadoFinalCsv`, `mapaDeGrupos`, `graficoDelMinisterio`), `Grupo`, `VerificarGrupo`, `GruposParaBusqueda`, `ReporteGrupoController` y `SedeController`, un segundo `if (..._solo_ministerio)` sobrescribía la consulta global con `gruposMinisterio()` (vacía para usuarios administrativos que no son encargados directos de un grupo).
- **Corrección publicada en `IDEA-ARRIBA-REDIL/redil-cloud-produccion` (`main` → `8fff9a7`):**
  1. Se definió `PermisosCuentaInicial::RESTRICCIONES_ALCANCE` en [`PermisosCuentaInicial.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Services/PermisosCuentaInicial.php), excluyéndolos en [`CuentaInicialTenantSeeder.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/database/seeders/CuentaInicialTenantSeeder.php) y revocándolos automáticamente en cuentas ya creadas mediante la migración tenant [`2026_11_24_222000_revoke_solo_ministerio_from_global_admin_roles.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/database/migrations/tenant/2026_11_24_222000_revoke_solo_ministerio_from_global_admin_roles.php) (que además georreferencia el grupo `PRINCIPAL` con las coordenadas de su sede).
  2. Se corrigió la precedencia `elseif` (`*_todos` / `*_todas` sobre `*_solo_ministerio`) en [`GrupoController.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Http/Controllers/GrupoController.php), [`Grupo.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Models/Grupo.php), [`VerificarGrupo.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Http/Middleware/VerificarGrupo.php), [`GruposParaBusqueda.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Livewire/Grupos/GruposParaBusqueda.php), [`ReporteGrupoController.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Http/Controllers/ReporteGrupoController.php), [`SedeController.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Http/Controllers/SedeController.php) y [`User.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Models/User.php).
  3. Se publicaron los 10 íconos oficiales en `storage/app/global_media/pines-mapa/` + [`global-media.json`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/resources/global-media.json) y se agregó respaldo de pin vectorial SVG por color en [`mapa-de-grupos.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/resources/views/contenido/paginas/grupos/mapa-de-grupos.blade.php).
- **Verificación:** `publish-global-media.cjs` (`98/98` archivos versionados), Pint (`pass`) y PHPUnit (`21 tests, 1.243 assertions` en verde, comprobando que tanto `soporte@redil.co` como `comercial@redil.co` ven los **233 grupos** en Listado, Mapa y Gráfico del Ministerio).

## Publicación en GitHub para Laravel Cloud (`IDEA-ARRIBA-REDIL/redil-cloud-produccion` · `1b74b67`) · 24 de noviembre de 2026

- **Commit subido a `origin/main`:** `1b74b67` (`b9e8286..1b74b67`, **81 archivos**) en el repositorio limpio de Cloud ([`redil-cloud-produccion`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion)), preservando intactas todas las adaptaciones exclusivas de Laravel Cloud (`config/cuenta_inicial.php`, `TenantBrandingStorage`, `ThemeService`, `PersonalizacionLogin`, `MarcaBlancaTenant`, `AccionesDashboard` con R2/S3, `ConfigurarNuevoTenantJob` y la guardia `app()->environment(['local', 'testing'])` en `routes/app.php`).
- **Alcance publicado:**
  1. **Demo Comercial (`comercial.redil.cloud`):** [`PoblarDemoComercialCommand.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Console/Commands/PoblarDemoComercialCommand.php) (`php artisan tenant:poblar-demo-comercial`), [`DemoComercialTenantSeeder.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/database/seeders/DemoComercialTenantSeeder.php), los 3 catálogos JSON en `database/seeders/data/demo-comercial/` y [`DemoComercialTenantTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/tests/Feature/DemoComercialTenantTest.php).
  2. **Cobertura Geográfica de Sedes, Buscadores y Muro (desde cPanel):** `ConfigurarCoberturaGeografica`, `PaisBuscador`, `MunicipioBuscador`, `SedeBuscador`, `BarrioLocalidadBuscador`, `ValidarFormulario`, `SedeController`, `UserController`, `PostsWidget`, `NavbarPostsStatus`, `Helpers` y ruta `sede.coberturaGeografica`.
  3. **Escuelas, Matrículas, Carrito y Ofrendas Online (desde Local):** `VerificarPagosPendientes`, `ZonaPagosService`, `ZonaPagosOfrendaService`, `ZonaPagosController`, `OfrendaDonacionController`, `Checkout`, `EscuelasCarrito`, `TrasladoModal`, `MatriculaModal`, `EstadoFinancieroService` y vistas asociadas.
  4. **3 migraciones tenant seguras para Cloud:**
     - [`2026_11_17_150000_add_consolidacion_dashboard_indexes.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/database/migrations/tenant/2026_11_17_150000_add_consolidacion_dashboard_indexes.php)
     - [`2026_11_23_154500_add_municipio_id_to_users_and_campos_formulario_table.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/database/migrations/tenant/2026_11_23_154500_add_municipio_id_to_users_and_campos_formulario_table.php) (adaptada para **conservar la columna histórica `ciudad`** en `users` y proteger el orden canónico de catálogos en tenants nuevos vacíos)
     - [`2026_11_24_110000_add_cobertura_geografica_to_sedes_table.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/database/migrations/tenant/2026_11_24_110000_add_cobertura_geografica_to_sedes_table.php)
- **Validación ejecutada antes del push:** Laravel Pint (`pass`), `php -l` en los 81 archivos (`0` errores), escaneo de secretos (`0` coincidencias) y suite PHPUnit completa sobre PostgreSQL aislado (`redil_integracion_test_20261124`): **21 pruebas, 1.215 aserciones en verde** (`DemoComercialTenantTest` + `CuentaInicialTenantTest` + `CloudNovemberMigrationsTest`).
- **Pendiente manual en `cloud.laravel.com`:** Desplegar `main` (`1b74b67`) en el entorno `redil-cloud` y ejecutar en la consola **Commands** `php artisan tenant:poblar-demo-comercial --dominio=comercial.redil.cloud --base=<NOMBRE_BD_CLOUD> --usuarios=2000 --iglesia="Iglesia Vida Plena" --no-interaction` (agregando `--crear-si-no-existe` si el tenant aún no existe).

## Sincronización bidireccional completa cPanel (`redil.ubicalo.com`) ↔ Local (`REDIL-CLOUD`) · 24 de noviembre de 2026

- **Paso 1 (`cPanel → Local`):** Se descargaron e integraron **11 archivos nuevos** y **33 archivos actualizados** de cPanel (Cobertura Geográfica de Sedes, buscadores Livewire `PaisBuscador`, `MunicipioBuscador`, `SedeBuscador`, `BarrioLocalidadBuscador`, `ValidarFormulario`, `UserController`, `SedeController`, `PostsWidget`, `NavbarPostsStatus`, `Helpers::camposPeticiones` con `desea_pertenecer_iglesia` y permiso `sedes.opcion_cobertura_geografica_sede`), con respaldo local previo en [`backup_local_antes_cpanel_20261124`](file:///Users/m/.gemini/antigravity/brain/6af6336a-732e-455f-9516-60da33fb490b/scratch/backup_local_antes_cpanel_20261124/manifest.json) (`SYNTAX_ERRORS=0`).
- **Paso 2 (`Local → cPanel`):** Se subieron de forma atómica los **64 archivos** locales que faltaban en cPanel (**10 archivos nuevos**: `DemoComercialTenantSeeder.php`, `PoblarDemoComercialCommand.php`, los 3 JSON de `demo-comercial`, `ContactoLanding.php` + vistas/mail del landing y `ValidadorArchivoRecursoService.php`; **50 archivos actualizados** de Escuelas, Maestros, Carrito, Matrículas, Donaciones/ZonaPagos y Branding/Landing; más las **4 imágenes `.webp`** de `global_media/landing/`), preservando sin tocar `PrepararCuentaLocal.php` ni la migración `2026_11_17_111500_create_acciones_dashboard_tables.php`.
  - **Respaldo privado en cPanel:** `/home/redil2024/backups/redil-cloud-sync-20261124-2118` (con `manifest.json`).
  - **Verificación remota:** `verified_count: 64` (100% SHA-256 idénticos) y `lint_errors: 0` (`php -l` en todos los `.php`).
- **Pendiente manual:** Limpiar caché de vistas/configuración en cPanel si deseas ver de inmediato los cambios de Blade y `config/services.php` (`php artisan view:clear && php artisan config:clear`), y evaluar en tu BD local las 2 migraciones nuevas traídas de cPanel (`2026_11_23_154500` y `2026_11_24_110000`). GitHub y AWS EC2 permanecen pendientes hasta tu indicación.

## Seeder y Comando de Población Demo Comercial (`comercial.redil.cloud`) · 24 de noviembre de 2026

- Se implementaron [`DemoComercialTenantSeeder.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/database/seeders/DemoComercialTenantSeeder.php), [`PoblarDemoComercialCommand.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Console/Commands/PoblarDemoComercialCommand.php) (`php artisan tenant:poblar-demo-comercial`), la suite [`DemoComercialTenantTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/tests/Feature/DemoComercialTenantTest.php) y los catálogos anonimizados en `database/seeders/data/demo-comercial/` (`escuela.json`, `planes-lectores.json`, `versiculos.json`), sincronizados tanto en `redil-cloud-produccion` como en el proyecto local `REDIL-CLOUD`.
- Construye de forma determinista y transaccional **2.000 usuarios** con nombres ficticios, **12 sedes** en **4 zonas**, **233 grupos** en **6 niveles jerárquicos** (aplanados en `grupos_de_grupos`), relaciones familiares, consolidación, pasos de crecimiento, la **Escuela Manantial de Vida Eterna** completa (**18 materias**, **3 cortes**, **162 plantillas de calificación**, **24 aulas**, **18 maestros** y **42 horarios base**, **0 periodos / 0 matrículas**), **4 actividades** con compras/inscripciones, **30 planes lectores** (147 días y >= 294 contenidos), **120 versículos diarios** centrados en la fecha actual, **384 reportes de grupos**, cultos, cursos LMS, hitos 3D, publicaciones, banners, peticiones y consejería.
- Protecciones incluidas conforme a `INSTRUCTIVO_LARAVEL_CLOUD_REDIL.md`: validación estricta de `--base`, restricción exclusiva a subdominios `comercial.*`, bloqueo atómico de caché, conservación de credenciales iniciales (`soporte@redil.co` y `admin_email`) e idempotencia mediante `demo_comercial_version`. Validado con Laravel Pint (`pass`) y PHPUnit sobre PostgreSQL aislado (`3 tests, 46 assertions` en `9.1s`).
- **Pendiente manual:** Subir el lote revisado de `redil-cloud-produccion` a GitHub (`IDEA-ARRIBA-REDIL/redil-cloud-produccion`), desplegar en Laravel Cloud y ejecutar `php artisan tenant:poblar-demo-comercial` en la consola Commands de Cloud apuntando a `comercial.redil.cloud`.

## Portado de `AccionesDashboard` ("¿Qué deseas hacer hoy?") a Laravel Cloud (`redil-cloud-produccion`) · 19 de noviembre de 2026

- Se integró el módulo completo en `redil-cloud-produccion` adaptado a almacenamiento remoto R2/S3 (`redil_marca`): [`AccionDashboard.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Models/AccionDashboard.php), [`AccionesDashboard.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Livewire/Dashboard/AccionesDashboard.php), [`GestionarAccionesDashboard.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Livewire/Dashboard/GestionarAccionesDashboard.php), [`AccionDashboardController.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Http/Controllers/AccionDashboardController.php), sus vistas Blade y el enlace en [`ConfiguracionController.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Http/Controllers/ConfiguracionController.php#L304-L311), [`routes/app.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/routes/app.php#L1461) y [`dashboard.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/resources/views/contenido/paginas/dashboard.blade.php#L510-L514).
- [`TenantBrandingStorage.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Services/TenantBrandingStorage.php#L101-L106) ahora acepta `img/acciones-dashboard/*` para almacenar PNGs personalizados por tenant en R2 y servirlos vía `tenant.branding.asset` (`/marca/img/acciones-dashboard/...`), conservando `global_media` para los íconos por defecto (`Funcionalidad-escuelas.png`, `Funcionalidad-grupos.png`, `Funcionalidad-cumpleanos.png`).
- Se agregaron las migraciones tenant [`2026_11_17_111500_create_acciones_dashboard_tables.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/database/migrations/tenant/2026_11_17_111500_create_acciones_dashboard_tables.php) y [`2026_11_17_111600_seed_acciones_dashboard_permissions_and_defaults.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/database/migrations/tenant/2026_11_17_111600_seed_acciones_dashboard_permissions_and_defaults.php), [`AccionDashboardSeeder.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/database/seeders/AccionDashboardSeeder.php) y [`PermisoSeeder.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/database/seeders/PermisoSeeder.php) para crear las tablas, otorgar `configuraciones.subitem_acciones_dashboard` y `dashboard.ver_cumpleanos`, y crear `Academia` y `Grupos` al correr `tenants:migrate` en deploy.
- Verificado con Pint (`pass`) y PHPUnit en [`AccionesDashboardCloudTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/tests/Unit/AccionesDashboardCloudTest.php) (`5 tests, 14 assertions`), [`LoginBrandingResolverThemeTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/tests/Unit/LoginBrandingResolverThemeTest.php) (`6 tests, 14 assertions`) y [`PersonalizacionLoginS3UploadTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/tests/Unit/PersonalizacionLoginS3UploadTest.php) (`3 tests, 16 assertions`). **Estado:** desplegado y validado por el usuario en Laravel Cloud el 19 de noviembre de 2026.

## Aviso de carga en `PersonalizacionLogin` y respeto del color `ThemeSetting` en el login · 19 de noviembre de 2026

- **Aviso visual al cargar imágenes en [`personalizacion-login.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/resources/views/livewire/login/personalizacion-login.blade.php) y su contraparte local [`personalizacion-login.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/login/personalizacion-login.blade.php):** Se agregó un bloque `alert alert-success` con nombre de archivo, vista previa segura (`isPreviewable()`) e indicación explícita de presionar **Guardar cambios** cuando finaliza la carga temporal de `$nuevaImagen` (carrusel derecho) e `$imagenIzquierda` (panel izquierdo).
- **Prioridad del color `bg-login-left` sobre el fondo predeterminado central en [`LoginBrandingResolver.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Services/LoginBrandingResolver.php) y su contraparte local [`LoginBrandingResolver.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Services/LoginBrandingResolver.php):** Cuando el tenant no tiene `left_image_path` propio configurado y existe un registro activo en `ThemeSetting` con `class = 'bg-login-left'` y `value` diligenciado, `resolve()` devuelve `left_image_url = null` para no superponer la imagen predeterminada central sobre el color del tema. Si el tenant sí tiene su propia `left_image_path`, la imagen propia mantiene prioridad.
- **Vista previa de logos de Marca Blanca en admin central ([`MarcaBlancaTenant.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Livewire/Central/MarcaBlancaTenant.php#L429-L444)):** `urlAssetTenant()` ahora usa la ruta `tenant.branding.asset` (`/marca/img/branding/...`) cuando `TenantBrandingStorage::remoteEnabled()` está activo (en lugar de `stancl.tenancy.asset`, que apuntaba al almacenamiento local ausente en Laravel Cloud).
- **Pruebas unitarias:** [`LoginBrandingResolverThemeTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/tests/Unit/LoginBrandingResolverThemeTest.php) (6 pruebas, 14 aserciones) y su equivalente local [`LoginBrandingResolverThemeTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/tests/Unit/LoginBrandingResolverThemeTest.php) (4 pruebas, 11 aserciones) verificadas junto con Pint y [`PersonalizacionLoginS3UploadTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/tests/Unit/PersonalizacionLoginS3UploadTest.php) (3 pruebas, 16 aserciones). **Estado:** desplegado (`2bf6786`) y validado en Laravel Cloud.

## Sincronización bidireccional fusionada cPanel (`redil.ubicalo.com`) ↔ Local (`REDIL-CLOUD`) · 19 de noviembre de 2026

- **Paso 1 (cPanel → Local):** Se descargaron con respaldo previo ([`local_backup_before_cpanel_pull`](file:///Users/m/.gemini/antigravity/brain/0abb9bb5-8285-417e-a3b6-58148d943b43/scratch/local_backup_before_cpanel_pull)) los 3 archivos nuevos y 21 modificados sin conflicto de cPanel (reportes de bajas/autor, sedes excluidas en formularios, términos por URL, solicitud de ingreso a grupos y `mi-solicitud`), y se fusionaron quirúrgicamente [`UserController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/UserController.php) y [`GrupoController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/GrupoController.php) conservando el trabajo local de Relaciones Familiares y Gráfico del Ministerio.
- **Paso 2 (Local → cPanel):** Se inspeccionaron los diffs inversos evitando sobrescribir cambios de formato Pint ni la migración `2026_11_17_111500_create_acciones_dashboard_tables.php` de cPanel, y se subieron 15 archivos elegibles/fusionados con respaldo privado en `/home/redil2024/backups/redil-cloud-sync-20261119-1700` (`VERIFIED_COUNT:15`, `LINT_ERRORS:0`).
- **Pendiente manual:** Evaluar migraciones tenant pendientes en cada entorno (`2026_11_18_111500`, `2026_11_19_090000` en local; `2026_11_16_204057_add_unique_pair_to_parientes_usuarios.php` en cPanel), limpiar cachés de vistas si hace falta en cPanel, y publicar/desplegar por separado los cambios de `redil-cloud-produccion` en Laravel Cloud.


## Corrección de carga de imágenes en `PersonalizacionLogin` y `MarcaBlancaTenant` para Laravel Cloud / S3 · 19 de noviembre de 2026

Se corrigió la incompatibilidad de [`PersonalizacionLogin`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Livewire/Login/PersonalizacionLogin.php) y [`MarcaBlancaTenant`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Livewire/Central/MarcaBlancaTenant.php) con el almacenamiento S3/R2 (`redil_marca`) en Laravel Cloud (en `redil-cloud-produccion` y su contraparte local [`PersonalizacionLogin.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Login/PersonalizacionLogin.php)):
- Se reemplazó el input `multiple` (`$nuevasImagenes`) por carga individual (`$nuevaImagen`) en [`personalizacion-login.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/resources/views/livewire/login/personalizacion-login.blade.php) y [`personalizacion-login.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/login/personalizacion-login.blade.php) para evitar la excepción `S3DoesntSupportMultipleFileUploads` en Livewire 3.
- Se agregó `TenantBrandingStorage::store()` en [`TenantBrandingStorage.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Services/TenantBrandingStorage.php) usando `$file->readStream()` (y `put()` con soporte `mixed`) en lugar de `file_get_contents($file->getRealPath())`, evitando errores 500 cuando el archivo temporal de Livewire reside en S3/R2.
- Se actualizó [`MarcaBlancaTenant.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/app/Livewire/Central/MarcaBlancaTenant.php) (`leerContenidoArchivo()`) para leer logos/favicons vía `readStream()` / `get()` en lugar de `file_get_contents($archivo->getRealPath())`.
- Se agregó la prueba [`PersonalizacionLoginS3UploadTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion/tests/Unit/PersonalizacionLoginS3UploadTest.php) (3 pruebas, 16 aserciones pasando). **Estado:** desplegado (`c72b76d`) y validado en `tierranueva.redil.cloud` tras configurar `TENANT_BRANDING_DISK=redil_marca` y CORS en `redil_cloud_main`.


## Acciones Configurables del Dashboard ("¿Qué deseas hacer hoy?") y Validación Automática de Cumpleaños · 17 de noviembre de 2026

Se convirtió la sección **"¿Qué deseas hacer hoy?"** de [`dashboard.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/dashboard.blade.php) en un módulo independiente basado en Livewire ([`AccionesDashboard`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Dashboard/AccionesDashboard.php)) con gestión administrativa desde Configuración ([`AccionDashboardController`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/AccionDashboardController.php) y [`GestionarAccionesDashboard`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Dashboard/GestionarAccionesDashboard.php)). Permite elegir íconos de la plantilla Tabler o subir imágenes PNG (con Dual Storage), definir enlaces internos/externos, segmentar visibilidad por `TipoUsuario` y `Role`, mostrar los accesos en un carrusel de una sola fila (4 visibles inicialmente y flechas de navegación si hay más de 4) y evaluar automáticamente el botón de **Cumpleaños** al final de la lista exigiendo el nuevo permiso `dashboard.ver_cumpleanos` en el rol activo más tener al menos un grupo activo encargado con integrantes. [Documentación del módulo](modulos/acciones_dashboard.md)


## Migración local de Tierra Nueva de REDIL 4.2 a Laravel 12 · 16 de noviembre de 2026

Se conservaron los IDs de 4.214 fichas y 410 grupos. Después de retirar cuatro vínculos del grupo de plantilla 467, las 588 asignaciones de encargados y las 3.350 de integrantes coincidieron con el origen en ID del vínculo, persona y grupo. En el recorrido desde los pastores a 20 niveles se verificaron 3.007 conexiones, y desde el grupo 211 se verificaron 3.003. La guía recoge las diferencias de la jerarquía reconstruida, las referencias incompletas del origen y las consultas para repetir el cotejo. [Migración de Tierra Nueva](migracion_tierra_nueva_42_laravel12.md)


## Relaciones familiares en Laravel 12 · Tierra Nueva local · 16 de noviembre de 2026

La ficha de Personas y la gestión desde Familias comparten la creación por POST con CSRF y el servicio transaccional de parentescos. Cada operación valida el permiso del rol activo y su alcance sobre la ficha. El servicio mantiene los dos sentidos del vínculo, conserva los IDs al editar e impide duplicados por dirección. La ficha también abre cuando la persona carece de formulario asignado. [Guía de relaciones familiares](../.agent/workflows/agenteRelacionesFamiliares.md)

Se cotejaron con REDIL 4.2 las 1.680 filas familiares migradas, incluidos sus IDs, personas, tipos y responsables. La prueba en Chrome recorrió creación, edición y eliminación desde ambas fichas de plantilla. Las siete pruebas automatizadas del módulo pasaron. En la suite completa pasaron 249 de 259. Las diez incidencias correspondieron a las pruebas de limpieza de base de datos, cuyo respaldo histórico no estaba disponible. La comparación posterior confirmó que las 218.699 filas de las 408 tablas del tenant y sus 399 secuencias conservaron su huella o estado inicial.


- **Corrección de Reportes Omitidos/Realizados, Control de Límites Semanales/Totales y Auto-Asistencia en Escuelas (Noviembre 2026 - Local y Desplegado en AWS EC2):**
  - **Modelo [`app/Models/Materia.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/Materia.php)**:
    - Agregados los campos `'limite_reporte_asistencias'`, `'dia_limite_reporte'`, `'dias_plazo_reporte'`, `'tiene_dia_limite'` y `'cantidad_limite_reportes_semana'` a `$fillable` y `$casts`.
    - Implementados los accessors de herencia por nivel (`getConfigProp`) para `limite_reporte_asistencias`, `dia_limite_reporte`, `dias_plazo_reporte`, `tiene_dia_limite`, `cantidad_limite_reportes_semana` y `asistencias_minima_alerta`, garantizando que las materias asociadas a un `NivelEscuela` hereden correctamente los topes de reportes.
    - Agregado el método `obtenerLimiteReportesSemana(): int` que retorna la cantidad configurada por semana o `1` por defecto cuando `tiene_dia_limite` está activo o el valor es `<= 0`.
  - **Controlador [`app/Http/Controllers/MaestroController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/MaestroController.php)**:
    - En `calcularEstadoFechasReporte()`: Se listan siempre todos los reportes reales en `realizados` sin exigir coincidencia exacta con el día base del horario. La verificación de semanas omitidas y pendientes ahora evalúa los reportes registrados dentro del rango semanal (`Domingo` a `Sábado`), evitando que clases reportadas en otro día de la misma semana aparezcan falsamente como `Omitidos`. Además, se corrige el cálculo de `$fechaTope` cuando `tiene_dia_limite` está activo (`($diaLimiteConfigurado - $fechaIteracion->dayOfWeek + 7) % 7`) y se detiene la proyección de fechas pendientes/futuras al alcanzar `limite_reporte_asistencias`.
    - En `reporteAsistencia()` y `verificarCondicionesParaCrearReporte()`: Se bloquea la creación de nuevos reportes para todos los roles cuando se alcanza el límite total (`limite_reporte_asistencias`) o el límite semanal (`obtenerLimiteReportesSemana()`), así como fuera del rango del periodo.
    - En `reportarAutoAsistencia()`, `registrarAutoAsistenciaEstudiante()` y `linkAutoAsistenciaEstaActivo()`: Si el usuario autenticado cuenta con el permiso `escuelas.es_administrativo` y permiso de reporte en cualquier fecha (`escuelas.reportar_cualquier_fecha` o `escuelas.reportar_asistencia_cualquier_dia`), el formulario de auto-asistencia ([`reportar-auto-asistencia.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/escuelas/maestros/reportar-auto-asistencia.blade.php)) permanece habilitado en cualquier momento. Para los estudiantes regulares, la ventana de disponibilidad ahora inicia desde `hora_inicio` de la clase hasta `hora_fin + horasDisponiblidadLinkAsistencia` sin bloquearse si el plazo cruza la medianoche (`isSameDay` eliminado).
  - **Vista [`resources/views/contenido/paginas/escuelas/maestros/reporte-asistencia-alumnos.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/escuelas/maestros/reporte-asistencia-alumnos.blade.php)**:
    - Se muestra un aviso informativo cuando se alcanza el límite total de reportes configurados para la materia y se restringen en Flatpickr las semanas que ya completaron su cupo semanal de reportes.

- **Actualización de Catálogos de Configuración (`tipo_vinculaciones`, `tipo_identificaciones`, `estados_civiles`) a Vista de Cards con Columnas `orden` y `activo` (Noviembre 2026):**
  - **Base de Datos (Migración Tenant)**:
    - `database/migrations/tenant/2026_11_10_173000_add_orden_and_activo_to_catalogos_configuracion_tables.php`: Agrega columnas `orden` (`integer`, default `0`, inicializado con `id` para registros existentes) y `activo` (`boolean`, default `true`) en `tipo_vinculaciones`, `tipo_identificaciones` y `estados_civiles`.
  - **Modelos y Componentes Livewire**:
    - `app/Models/TipoVinculacion.php`, `app/Models/TipoIdentificacion.php` y `app/Models/EstadoCivil.php`: Actualización de `casts()` incluyendo `'orden' => 'integer'` y `'activo' => 'boolean'`.
    - `app/Livewire/Configuracion/GestionarTipoVinculaciones.php`, `GestionarTipoIdentificaciones.php` y `GestionarEstadosCiviles.php`: Soporte para creación/edición de `orden` (con sugerencia automática del siguiente consecutivo) y `activo`, método rápido `toggleActivo()`, y ordenamiento predeterminado por `orden`.
  - **Vistas Blade (Rediseño de Tablas a Cards)**:
    - `resources/views/livewire/configuracion/gestionar-tipo-vinculaciones.blade.php`
    - `resources/views/livewire/configuracion/gestionar-tipo-identificaciones.blade.php`
    - `resources/views/livewire/configuracion/gestionar-estados-civiles.blade.php`

- **Implementación del Módulo Independiente de Donaciones / Ofrendas Online (Noviembre 2026):**
  - **Base de Datos (Migraciones Tenant ejecutadas en laboratorio local)**:
    - `database/migrations/tenant/2026_11_05_120000_create_destinatario_tipo_ofrenda_table.php`: Tabla pivote `destinatario_tipo_ofrenda`.
    - `database/migrations/tenant/2026_11_05_120100_add_donante_fields_to_ofrendas_table.php`: Campos del donante independiente/registrado, `correo_confirmacion_enviado` y `gateway_response` en `ofrendas`.
    - `database/migrations/tenant/2026_11_05_120200_add_donaciones_config_to_configuraciones_table.php`: Campos `mensaje_donacion_ofrenda` y `banner_donacion_ofrenda` en `configuraciones`.
  - **Modelos y Configuraciones**:
    - `app/Models/TipoOfrenda.php` y `app/Models/Destinatario.php`: Relación muchos a muchos `destinatarios()` / `tiposOfrenda()`.
    - `app/Http/Controllers/TipoOfrendaController.php` y `resources/views/contenido/paginas/tipo-ofrenda/listar.blade.php`: Selector múltiple de destinatarios asociados cuando se activa `formulario_donaciones`.
    - `app/Models/Configuracion.php`, `app/Http/Controllers/ConfiguracionGeneralController.php`, `app/Http/Requests/UpdateConfiguracionGeneralRequest.php` y `resources/views/contenido/paginas/configuracion-general/configuracion-general.blade.php`: Carga de banner `1600x600` (`img/donaciones/`) con `tenant_asset()` y editor enriquecido Quill con sanitización `HTMLPurifier` para `mensaje_donacion_ofrenda`.
  - **Pasarela ZonaPagos Independiente, Retorno `O-` y Correo `DefaultMail`**:
    - `app/Services/ZonaPagosOfrendaService.php`: Servicio exclusivo para `Ofrenda` con credenciales multi-tenant desde `TipoPago` (`key_reservada = 'zona'`) y prefijo `O-{id}`.
    - `app/Http/Controllers/OfrendaDonacionController.php`, `app/Http/Controllers/ZonaPagosController.php` y `app/Console/Commands/VerificarPagosPendientes.php`: Enrutamiento de `O-{id}` hacia `donacion-finalizada.blade.php` y envío único de correo de agradecimiento con `App\Mail\DefaultMail` (`emails.default-mail`) al confirmarse la ofrenda.
  - **Componente Livewire 3 en 3 Pestañas**:
    - `app/Livewire/Ofrendas/DonacionesOnline.php`, `resources/views/livewire/ofrendas/donaciones-online.blade.php`, `resources/views/contenido/paginas/ofrendas/donaciones-online.blade.php` y `resources/views/contenido/paginas/ofrendas/donacion-finalizada.blade.php`.

- **Despliegue a AWS EC2: Tareas de Consolidación, Puntos de Pago / Taquilla y Pasos de Crecimiento (Noviembre 2026):**
  - **Módulos y Archivos Desplegados (24 archivos)**:
    - **1. Tareas de Consolidación**:
      - `app/Http/Controllers/ConsolidacionController.php`: Filtro por rango de fechas de creación, compatibilidad PostgreSQL para `fecha_nacimiento` y conteos de indicadores.
      - `app/Livewire/Consolidacion/GestionarTareas.php`: Optimización de historial y asignaciones.
      - `app/Models/TareaConsolidacion.php`: Normalización de casting booleano y relaciones.
      - `resources/views/contenido/paginas/consolidacion/dashboard.blade.php`: Overlay de carga y filtros.
      - `resources/views/contenido/paginas/consolidacion/listar.blade.php`: Título de página, overlay de carga (`mostrarCargandoConsolidacion`) y soporte bfcache.
      - `resources/views/livewire/configuracion/gestionar-tareas-consolidacion.blade.php`: Columna de acciones sticky, badges y formato responsivo.
    - **2. Puntos de Pago y Taquilla**:
      - `app/Models/Caja.php`: Métodos `puedeOperar()`, `estaEnHorario()`, `obtenerMensajeFueraDeHorario()` y accessor `horario_atencion`.
      - `app/Http/Controllers/TaquillaController.php`: Validación de horario de atención en `mostrarPaginaDePago` y soporte de pagos/inscripciones múltiples en `compraFinalizada`.
      - `app/Livewire/Taquilla/GestionTaquilla.php`, `OperacionTaquilla.php`, `ProcesarAbono.php`, `ProcesarCompraNormal.php`, `ProcesarMatriculaEscuela.php`, `ValidarInscripcion.php`: Control de horario, validación de montos e inscripciones.
      - `resources/views/contenido/paginas/taquillas/compra-finalizada.blade.php`, `mis-cajas.blade.php`, `procesar-venta.blade.php`: Horarios y visualización de venta.
      - `resources/views/contenido/paginas/puntos-de-pago/gestionar-asesores.blade.php`: Corrección de variable foto asesor (`$asesor->user->foto_url`).
      - `resources/views/contenido/paginas/tipo-pagos/listar-tipo-pagos.blade.php`: Header renovado, botón de retorno a configuración y acciones.
      - `resources/views/livewire/taquilla/operacion-taquilla.blade.php`: Ajuste de diseño y validaciones de caja.
    - **3. Pasos de Crecimiento & Perfil**:
      - `resources/views/contenido/paginas/usuario/informacion-congregacional.blade.php`: Acordeón y visualización de secciones y timeline de pasos de crecimiento.
      - `resources/views/contenido/paginas/usuario/perfil-congregacion.blade.php`: Blindaje nullsafe de `tipoUsuario` y modularización del cambio de contraseña.
      - `resources/views/contenido/paginas/usuario/modal-cambio-contrasena.blade.php`: Modal desacoplado con SweetAlert2 para contraseña default y cambio manual.
    - **4. Pruebas Unitarias**:
      - `tests/Unit/CajaHorarioTest.php`: 4 pruebas (23 aserciones) verificando horarios regulares y nocturnos de cajas.
  - **Procedimiento de Despliegue en AWS EC2 (`Private-Crecer`, `ip-10-10-20-46`)**:
    - **Túnel Seguro**: Conexión vía Bastion Host (`i-0b25782401823cef6` -> `127.0.0.1:22446`).
    - **Respaldo Previo**: Guardado en `/home/ubuntu/redil-deploy/backup_consolidacion_pdp_pasos_20261104/backup_pre_deploy.tar.gz`.
    - **Permisos y Propiedad**: Archivos configurados con `chmod 664` y `chown ubuntu:www-data`.
    - **Verificación SHA-256**: 100% idénticos entre Local y EC2 en los 24 archivos.
    - **Sintaxis**: 0 errores de sintaxis detectados en todos los archivos PHP (`php -l`).
    - **Cachés**: Ejecutados `php artisan view:clear` y `php artisan optimize:clear` exitosamente.


- **Ajuste en Carrito de Compras: Personas que vienen contigo y Validación en Resumen de Selección (Noviembre 2026, Desplegado en Local y AWS EC2):**
  - **Requerimiento**:
    1. En el paso 1 de inscripción/carrito, cambiar la etiqueta *"Número de invitados adicionales"* por *"Número de personas que vienen contigo"*.
    2. En el *"Resumen de la selección"*, si la actividad es gratuita y tiene invitados, evitar que diga `1 x Gratis`; en su lugar debe mostrar el total de posibles inscripciones (1 del titular + cantidad de acompañantes) y especificar *"Por invitación"* en vez de *"Gratis"*.
    3. Si la actividad es de pago y tiene invitados, los acompañantes no pagan (su cupo es por invitación/sin costo adicional) y se debe separar en líneas distintas la inscripción de pago del titular respecto a los cupos por invitación de las personas que vienen con él.
  - **Solución Implementada**:
    - **En [`resources/views/livewire/carrito/carrito.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/carrito/carrito.blade.php)**:
      - Actualizado el label a *"Número de personas que vienen contigo"*.
      - En el resumen de selección, se agregaron condicionales reactivas:
        - Si la actividad es gratuita con invitados: muestra `{{ $item['nombre'] }}` con el desglose `Total posibles inscripciones: 1 titular + N personas que vienen contigo` y a la derecha `(1 + N) por invitación`. Total Estimado muestra *"Por invitación"*.
        - Si la actividad es de pago con invitados: muestra en una fila la inscripción titular con su valor respectivo (`1 x $valor`) y en una fila independiente *"Personas que vienen contigo"* con `N por invitación` (sin costo adicional), manteniendo el total calculado únicamente sobre las entradas de pago.
    - **En [`app/Livewire/Carrito/Carrito.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Carrito/Carrito.php)**:
      - Corregido `agregarAlCarrito()` y `updatedCantidadInvitados()` para que no multipliquen el precio de la categoría por los invitados en actividades de pago.
      - Validación de aforo y persistencia de cupos en `procesarRegistro()` considerando `1 (titular) + N (invitados)` para descontar correctamente del aforo de la categoría sin alterar el valor monetario a cobrar.
      - Validación reactiva frente a `limite_invitados` de la categoría si está configurado.
      - Restauración de `cantidadInvitados` al retomar una compra existente en `cargarCarritoDesdeCompra()`.
      - Reversión adecuada del aforo en `eliminarDelCarrito()` considerando titular + invitados.
  - **Despliegue y Verificación en AWS EC2 (`Private-Crecer`, `ip-10-10-20-46`):**
    - **Protocolo**: Conforme a [`agenteAwsGit.md`](file:///Users/m/Desktop/REDIL-CLOUD/agenteAwsGit.md), apertura de túnel mediante Bastion (`i-0b25782401823cef6`) a puerto `127.0.0.1:22446`.
    - **Respaldo Previo**: Guardado en `/home/ubuntu/redil-deploy/backup_carrito_invitados_20261104/` (`Carrito.php` y `carrito.blade.php`).
    - **Permisos y Propiedad**: Archivos configurados con `chmod 664` y `chown ubuntu:www-data`.
    - **Verificación de Integridad SHA-256 (100% idéntica)**:
      - `app/Livewire/Carrito/Carrito.php`: `552f3e9f2ca9cb6589b4d2485f9f136d809892d70826179553432cc12997babc`
      - `resources/views/livewire/carrito/carrito.blade.php`: `5cb362196e58e2a08bbd0247adf5b5f7a3dae17efea626759c838602970833d6`
    - **Sintaxis**: Sin errores detectados (`php -l`).
    - **Caché**: `php artisan view:clear` ejecutado exitosamente. Túnel cerrado correctamente tras la operación.


- **Implementación de Escenario 2.5D Multicapa en Muro de Hitos / Túnel del Tiempo (Octubre 2026, Desplegado en Local, EC2 y cPanel):**
  - **Requerimiento**:
    - Reemplazar las capas vectoriales antiguas (cielo morado, nubes y montañas SVG cósmicas) en [`resources/views/contenido/paginas/hitos/muro-demo.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/hitos/muro-demo.blade.php) por una composición de 3 capas basadas en las nuevas imágenes:
      1. **Capa 1 (Fondo más atrás)**: Textura azul celeste estilo papel/lienzo (`public/assets/img/backgrounds/hitos-capa-1-fondo.jpg`).
      2. **Capa 2 (Intermedia)**: Malla de curvas y ondas 3D blancas transparentes (`public/assets/img/backgrounds/hitos-capa-2-ondas.png`).
      3. **Capa 3 (Frontal)**: Silueta curva / ola azul marina en la base (`public/assets/img/backgrounds/hitos-capa-3-frontal.png`).
    - Configurar la profundidad según la **Opción 1**: Las tarjetas del túnel de hitos corren entre la Capa 2 y la Capa 3, sumergiéndose suavemente por detrás de la ola frontal inferior al aproximarse al final del recorrido.
  - **Solución Implementada**:
    - **Archivos de Assets**:
      - Se copiaron y estandarizaron los 3 archivos en `public/assets/img/backgrounds/`: `hitos-capa-1-fondo.jpg`, `hitos-capa-2-ondas.png` y `hitos-capa-3-frontal.png`.
    - **Estructura CSS y Stacking Context**:
      - Capa 1 (`.layer-1-fondo`): `z-index: 0`, `object-fit: cover`, `object-position: bottom center`.
      - Capa 2 (`.layer-2-intermedia`): `z-index: 1`, `pointer-events: none`.
      - Viñeta suave (`.vignette`): `z-index: 2` con gradiente marino armonizado.
      - Escenario del túnel (`.tunnel-wrap`): `z-index: 10`, conteniendo los rieles y nodos/cards de hitos.
      - Capa 3 (`.layer-3-frontal`): `z-index: 20`, `pointer-events: none`, superpuesta en el primer plano inferior del túnel para generar el efecto de inmersión sin bloquear clics en las cards ni botones.
      - Scrubber (`.scrubber`): `z-index: 35` con paleta coordinada en `#0c2236` / `#091b2c`.
      - Topbar (`.topbar`): `z-index: 40`.
      - Modal (`.modal-bg`): `z-index: 100`.
    - **Efecto Parallax en JS (`render`)**:
      - Se añadió traslación y escalado de parallax suave en la Capa 2 (`layer2Ondas`) sincronizado con el avance interactivo del scroll (`current`).
  - **Despliegue y Verificación en Producción**:
    - **AWS EC2 (`Private-Crecer`, `ip-10-10-20-46`)**:
      - Conexión establecida mediante túnel bastión (`aws ec2-instance-connect`).
      - Respaldo previo creado en `/home/ubuntu/redil-deploy/backup_muro_demo_capas_20261030/muro-demo.blade.php`.
      - Despliegue de los 4 archivos con permisos `664` y propiedad `ubuntu:www-data`.
      - Verificación de integridad SHA-256 idéntica al 100% entre Local y EC2:
        - `muro-demo.blade.php`: `a89363e615860b9530962fa904afeee9a70d069f954c60e56e55f78b4685eea8`
        - `hitos-capa-1-fondo.jpg`: `fc988a1ee28c3c2b33db13cbbb92fe760284346612eb7d399afbc53d4fe3500c`
        - `hitos-capa-2-ondas.png`: `635124b9e904899fd08091e46d467461c9dd6b09ba4212e5cedfda6c01df8518`
        - `hitos-capa-3-frontal.png`: `2ec51fcf527aeadb8f5331f0873936f6482ca0dad541e1e446d755d87bbeda1a`
      - Limpieza de caché de vistas ejecutada exitosamente: `php artisan view:clear`.
    - **cPanel (`redil.ubicalo.com`)**:
      - Despliegue asistido completado mediante SFTP (`upload.js`) para los 4 archivos a `/home/redil2024/public_html/`.

- **Protección Null-Safe y Soporte SoftDeletes en Historial de Modificaciones y Transacciones de Taquilla (Octubre 2026, Desplegado en Local, EC2 y cPanel):**
  - **Problema Reportado**:
    - Al ingresar al historial de modificaciones de taquilla (`/taquilla/historial-modificaciones`), se presentaba la excepción fatal: `Call to a member function nombre() on null` en la línea 128 de [`resources/views/livewire/taquilla/historial-modificaciones.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/taquilla/historial-modificaciones.blade.php):
      `title="{{ $modificacion->usuarioAfectado->nombre(3) ?? 'Usuario Desconocido' }}"`
  - **Causa Raíz Identificada**:
    - En la base de datos (tenant `crecer`), el registro con ID 41 de `historial_modificacion_pagos` tenía `usuario_afectado_id = 1000000021` correspondiente al usuario *"Andres Prueba Velasquez"*, el cual se encontraba con borrado lógico (`deleted_at` no nulo / `trashed = true`).
    - En el modelo [`HistorialModificacionPago.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/HistorialModificacionPago.php), la relación `usuarioAfectado()` no incluía `->withTrashed()`. Al intentar resolver la relación sobre un usuario soft-deleted, Eloquent devolvía `null`.
    - En PHP 8, el operador null coalescing `??` no intercepta excepciones provocadas por llamadas a métodos sobre valores nulos (`$modificacion->usuarioAfectado->nombre(3)`), requiriendo el operador nullsafe `?->` (`$modificacion->usuarioAfectado?->nombre(3)`).
    - Igualmente, relaciones históricas con entidades que usan `SoftDeletes` (`asesor`, `caja`, `puntoDePago`, `compra`, `pago`) carecían de `->withTrashed()`, lo que provocaba que si una caja, compra, pago o asesor eran eliminados o anulados, las relaciones devolvieran `null`.
    - Asimismo, en [`HistorialModificacionesExport.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Exports/HistorialModificacionesExport.php) y en [`historial-transacciones.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/taquilla/historial-transacciones.blade.php) existían encadenamientos directos sin nullsafe para actividades y categorías.
  - **Solución Implementada**:
    - **En el modelo [`HistorialModificacionPago.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/HistorialModificacionPago.php)**:
      - Se añadió `->withTrashed()` a las relaciones `usuarioAfectado()`, `asesor()`, `caja()`, `puntoDePago()`, `compra()` y `pago()` para preservar la integridad de la trazabilidad y auditoría financiera ante borrados lógicos.
    - **En la vista [`historial-modificaciones.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/taquilla/historial-modificaciones.blade.php)**:
      - Se implementó `$modificacion->usuarioAfectado?->nombre(3) ?? 'Usuario Desconocido'`.
      - Se blindó la información de documento con condicional `@if($modificacion->usuarioAfectado)` y `?->tipoIdentificacion?->nombre` con fallback a *"Identificación no disponible"*.
      - Se corrigió la lectura del asesor a `$modificacion->asesor?->nombre(3) ?? ($modificacion->caja?->usuario?->nombre(3) ?? 'N/A')`.
      - Se agregaron llamadas nullsafe a fechas y actividades.
    - **En la vista [`historial-transacciones.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/taquilla/historial-transacciones.blade.php)**:
      - Se blindaron las llamadas `$compra->actividad?->nombre`, `$inscripcion->categoriaActividad?->nombre` y `$compra->actividad?->tipo?->permite_abonos`.
    - **En [`HistorialModificacionesExport.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Exports/HistorialModificacionesExport.php)**:
      - Se actualizaron los mapeos para usar `?->nombre(3)` en usuario afectado y asesor.
    - **Pruebas Unitarias ([`tests/Unit/HistorialModificacionesNullSafetyTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/tests/Unit/HistorialModificacionesNullSafetyTest.php))**:
      - 4 pruebas aprobadas (17 aserciones): validación de llamadas nullsafe en ambas vistas, en el export de Excel y presencia de `withTrashed()` en el modelo.
  - **Despliegue y Verificación en Producción**:
    - **EC2 (`Private-Crecer`)**:
      - Respaldo en `/home/ubuntu/redil-deploy/backup_historial_modificaciones_nullsafe_20261030`.
      - Hashes SHA-256 validados e idénticos en los 4 archivos.
      - Vistas y cachés limpiadas (`view:clear`, `optimize:clear`).
      - Verificación mediante Tinker en tenant `crecer`: Registro ID 41 ahora resuelve correctamente `User: Andres Prueba Velasquez` (soft-deleted) y la vista se renderiza exitosamente (26,448 bytes) sin errores.
    - **cPanel (`redil.ubicalo.com`)**:
      - Respaldo en `/home/redil2024/backup_historial_modificaciones_nullsafe_20261030`.
      - Hashes SHA-256 validados e idénticos.
      - Sintaxis PHP validada con `php -l` y cachés optimizadas (`view:clear`, `optimize:clear`).

- **Corrección de Renderizado HTML, Tipografía y Diseño de Cards en Taquilla de Pago (Octubre 2026, Desplegado en Local, EC2 y cPanel):**
  - **Problema Reportado**:
    - En la vista de operación de taquilla (`https://crecer.soymanantial.com/taquilla/operar/111`):
      1. El texto de la descripción de la materia aparecía como código crudo en la card (ej: `<p>Camino Hacia la libertad</p>`).
      2. El botón de estado para alumnos inscritos contenía el error tipográfico: `"Ya nnscrito"` (con doble 'n').
      3. El indicador de cupos solo decía `"Cupos:"` y se requería que dijera `"Cupos totales:"` para reflejar la disponibilidad global.
      4. Se solicitó revisar el diseño general de las tarjetas en [`operacion-taquilla.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/taquilla/operacion-taquilla.blade.php).
  - **Causa Raíz Identificada**:
    - Las descripciones de materias se gestionan con el editor enriquecido Quill, el cual almacena el texto envuelto en etiquetas HTML (`<p>...</p>`). En [`operacion-taquilla.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/taquilla/operacion-taquilla.blade.php), se imprimía mediante `{{ $categoria->materia->descripcion }}`, provocando que Blade escapara las etiquetas HTML como entidades de texto (`&lt;p&gt;...&lt;/p&gt;`), visualizándose literalmente como código en el navegador.
    - En la línea 444, el botón tenía el literal `'Ya nnscrito'`.
  - **Solución Implementada**:
    - **En [`operacion-taquilla.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/taquilla/operacion-taquilla.blade.php)**:
      - Se implementó la resolución y renderizado HTML de la descripción mediante `{!! $descRaw !!}` con clase `.card-descripcion` (clamping a 3 líneas, estilo normalizado de párrafos sin márgenes excesivos, y texto por defecto en cursiva si no hay descripción).
      - Se corrigió el texto del botón a `'Ya inscrito'` con icono de confirmación `<i class="ti ti-circle-check me-1"></i>`.
      - Se actualizó la etiqueta a `"Cupos totales:"`.
      - Se optimizó el diseño de la tarjeta:
        - Header con badges semánticos de Bootstrap (`badge bg-success`, `badge bg-danger`, `badge bg-warning`, `badge bg-primary`) en lugar de botones `btn`.
        - Caja métrica suave (`p-2 bg-light rounded-3`) que alinea simétricamente los cupos totales y el costo.
        - Iconos agregados a los botones de acción (`<i class="ti ti-shopping-cart"></i>`, `<i class="ti ti-check"></i>`, `<i class="ti ti-lock"></i>`).
    - **Pruebas Unitarias ([`tests/Unit/TaquillaCardDesignTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/tests/Unit/TaquillaCardDesignTest.php))**:
      - 1 prueba aprobada (7 aserciones): valida `Cupos totales:`, ausencia de `Ya nnscrito`, presencia de `Ya inscrito`, `{!! $descRaw !!}` y `.card-descripcion`.
  - **Despliegue y Verificación en Producción**:
    - **EC2 (`Private-Crecer`)**:
      - Respaldo en `/home/ubuntu/redil-deploy/backup_taquilla_card_diseno_20261029`.
      - Hash SHA-256 idéntico (`01d9186dba6bd68c3d06f9aa8275e157fd5e22948eef98d980ea74b117be35c7`).
      - Vistas y cachés limpiadas (`view:clear`, `optimize:clear`).
    - **cPanel (`redil.ubicalo.com`)**:
      - Respaldo en `/home/redil2024/backup_taquilla_card_diseno_20261029`.
      - Hash SHA-256 verificado e idéntico (`01d9186dba6bd68c3d06f9aa8275e157fd5e22948eef98d980ea74b117be35c7`).
      - Cachés optimizadas (`view:clear`, `optimize:clear`).

- **Habilitación de Restricciones por Categoría en Actividades de Tipo Escuelas (Octubre 2026, Desplegado en Local, EC2 y cPanel):**
  - **Problema Reportado**:
    - Al ingresar a `https://crecer.soymanantial.com/actividades/escuelas/categorias/67/editar`, no se mostraban las opciones de restricciones por categoría (sedes, género, tipos de usuario, etc.) para la categoría "Camino Hacia la Libertad" de la actividad "ESCUELAS CHL CICLO 1 2026-2027" (ID: 67).
    - El usuario consultó si faltaba alguna configuración en la actividad o en el tipo de actividad.
  - **Causa Raíz Identificada**:
    - En la base de datos (tenant `crecer`), la actividad ID 67 ya tenía activa la bandera `restriccion_por_categoria = true`.
    - Sin embargo, los métodos específicos de categorías para escuelas (`editarCategoriaEscuela`, `updateCategoriaEscuela`, `crearCategoriaEscuela` y `storeCategoriaEscuela`) en [`ActividadController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/ActividadController.php) y las vistas correspondientes (`editar-categoria-escuelas.blade.php` y `crear-categoria-escuelas.blade.php`) no incluían la lógica de carga, guardado ni la interfaz gráfica para restricciones (género, sedes, tipos de usuario, rangos de edad, estados civiles, tipos de servicio, aforo, ni componentes de pasos de crecimiento / tareas de consolidación que estaban ocultos con `d-none`).
  - **Solución Implementada**:
    - **En [`ActividadController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/ActividadController.php)**:
      - En `crearCategoriaEscuela` y `editarCategoriaEscuela`: Se consultan y envían a las vistas las colecciones `$sedes`, `$rangosEdad`, `$tipoUsuarios`, `$estadosCiviles` y `$tipoServicios`.
      - En `storeCategoriaEscuela` y `updateCategoriaEscuela`: Se asignan los atributos `genero`, `vinculacion_grupo` y `actividad_grupo`, y se sincronizan las relaciones `sedes()`, `rangosEdad()`, `tipoUsuarios()`, `estadosCiviles()` y `tipoServicios()` cuando `$actividad->restriccion_por_categoria` es `true`.
    - **En las vistas [`editar-categoria-escuelas.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/actividades/editar-categoria-escuelas.blade.php) y [`crear-categoria-escuelas.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/actividades/crear-categoria-escuelas.blade.php)**:
      - Se añadió el campo `aforo` (opcional/ilimitado).
      - Se añadió el bloque de restricciones demográficas/congregacionales condicionado a `@if ($actividad->restriccion_por_categoria == true)`: Género, Vinculación a grupo, Actividad en grupo, Sedes habilitadas (select múltiple), Rangos de edad (select múltiple), Tipos de usuario (select múltiple), Estados civiles (select múltiple) y Tipos de servicios (select múltiple).
      - **Alineación con la arquitectura de Escuelas**: En las actividades de tipo escuela, las validaciones y prerrequisitos de Pasos de Crecimiento y Tareas de Consolidación se gestionan de forma centralizada y exclusiva a nivel de **Materia** (`resources/views/contenido/paginas/escuelas/materias/gestionar-materia.blade.php`), por lo que se removieron por completo de la vista de edición de categoría de escuelas para evitar duplicidad o conflictos de configuración.
    - **Pruebas Unitarias ([`tests/Unit/CategoriaEscuelasRestriccionesTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/tests/Unit/CategoriaEscuelasRestriccionesTest.php))**:
      - 2 pruebas aprobadas (22 aserciones): verificación de la presencia de los campos de restricciones en las vistas de edición y creación, y confirmación de que los componentes de pasos y tareas de consolidación NO forman parte de la vista de categorías de escuela.
  - **Despliegue y Verificación en Producción**:
    - **EC2 (`Private-Crecer`)**:
      - Respaldo en `/home/ubuntu/redil-deploy/backup_escuelas_categoria_restricciones_20261029`.
      - Hashes SHA-256 validados e idénticos en los 3 archivos.
      - Vistas y caches limpiadas (`view:clear`, `optimize:clear`).
      - Verificación mediante Tinker en tenant `crecer`: Renderizado exitoso (65,514 bytes) con `Sedes habilitadas: YES`, `Tipos de usuario: YES`, `Género: YES`.
    - **cPanel (`redil.ubicalo.com`)**:
      - Respaldo en `/home/redil2024/backup_escuelas_categoria_restricciones_20261029`.
      - Hashes SHA-256 validados e idénticos (`d6fb1f1e157e35e8563827b52152da84085c3d1e038764ec58933f9c3feb8813`, etc.).
      - Sintaxis PHP sin errores y caches optimizadas (`view:clear`, `optimize:clear`).

- **Protección Null-Safe y Soporte para Compras sin Inscripción en Dashboard de Formularios de Actividad (Octubre 2026, Desplegado en Local, EC2 y cPanel):**
  - **Problema Reportado**:
    - Al ingresar a `https://crecer.soymanantial.com/actividades/67/dashboard-formularios`, se producía el error fatal: `Attempt to read property "categoriaActividad" on null` en la directiva `@if($inscripcion->categoriaActividad)` de [`resources/views/livewire/actividades/dashboard-formularios.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/actividades/dashboard-formularios.blade.php).
    - El usuario solicitaba verificar qué inscripción tenía una categoría no creada con el nombre "Camino Hacia la Libertad", y qué ocurriría si dicha categoría se editaba.
  - **Causa Raíz Identificada**:
    - En la base de datos (tenant `crecer`), la categoría **"Camino Hacia la Libertad"** (ID: 67) **sí existe** y está vinculada a la actividad 67 (materia periodo ID: 35).
    - Para la Actividad 67 ("ESCUELAS CHL CICLO 1 2026-2027"), existen 2 registros de compra:
      1. Compra 247 (Octavio Loaiza): Posee la inscripción ID 4997, asociada correctamente a la categoría ID 67 ("Camino Hacia la Libertad").
      2. Compra 244 (Andres Felipe Alayon): Registro de matrícula académica con pago en estado pendiente (ID 209). **No cuenta con un registro en la tabla `inscripciones`** (`$inscripcion = null`).
    - En [`dashboard-formularios.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/actividades/dashboard-formularios.blade.php), la directiva `@if($inscripcion->categoriaActividad)` se evaluaba sin comprobar si `$inscripcion` era nula, provocando la excepción al procesar la Compra 244.
    - Asimismo, si una categoría no tiene aforo fijado (`aforo = null`), la resta `aforo - aforo_ocupado` causaba inconsistencias y posibles advertencias aritméticas con nulos.
  - **Solución Implementada**:
    - **En la vista [`dashboard-formularios.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/actividades/dashboard-formularios.blade.php)**:
      - Se implementó la resolución segura de la categoría: `$categoriaActividad = $inscripcion?->categoriaActividad ?? $comprador->carritos->first()?->categoria`.
      - Se añadió validación de aforo nulo mostrando `'Sin límite'` cuando no hay un límite fijado, y `max(0, aforo - aforo_ocupado)` cuando sí lo hay.
      - Se condicionó el bloque de cupos de invitados a `@if ($actividad->tiene_invitados && $inscripcion)` para evitar lecturas sobre nulos.
      - Se agregó la vista de estado para compras sin inscripción (`@else` con badges según el estado de la compra) y se habilitó el botón "Eliminar registro" independientemente de si la actividad admite invitados o no.
    - **En el componente [`DashboardFormularios.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Actividades/DashboardFormularios.php)**:
      - Eager loading de `carritos.categoria` y `user` en `$compradores` para evitar consultas N+1.
      - Paso explícito de `'actividad' => $this->actividad` a la vista.
      - Protección en `eliminarCompra` y `desaprobarInscripcion` evitando que `aforo_ocupado` baje de 0.
    - **Pruebas Unitarias ([`tests/Unit/DashboardFormulariosNullSafetyTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/tests/Unit/DashboardFormulariosNullSafetyTest.php))**:
      - 2 pruebas aprobadas (5 aserciones): compra sin inscripción y categoría con aforo ilimitado/ocupado negativo.
  - **Despliegue y Verificación en Producción**:
    - **EC2 (`Private-Crecer`)**:
      - Respaldo en `/home/ubuntu/redil-deploy/backup_dashboard_formularios_fix_20261029`.
      - Hashes SHA-256 idénticos (`app/Livewire/Actividades/DashboardFormularios.php` y `resources/views/livewire/actividades/dashboard-formularios.blade.php`).
      - Caches y vistas compiladas limpiadas (`view:clear`, `optimize:clear`).
      - Verificación mediante Tinker en tenant `crecer`: Renderizado exitoso (6,446 bytes) conteniendo tanto a Andres Felipe Alayon como a Octavio Loaiza sin errores ni advertencias.
    - **cPanel (`redil.ubicalo.com`)**:
      - Respaldo en `/home/redil2024/backup_dashboard_formularios_fix_20261029`.
      - Hashes SHA-256 coincidentes, sintaxis `php -l` limpia y caché optimizada.

- **Protección Null-Safe para `tipoUsuario` en Perfiles de Usuario y Vistas (Octubre 2026, Desplegado en Local, EC2 y cPanel):**
  - **Problema Reportado**:
    - Al ingresar a `https://crecer.soymanantial.com/usuario/247819/perfil-congregacion`, la vista arrojaba el error fatal: `Attempt to read property "icono" on null` en línea 697 de [`perfil-congregacion.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/perfil-congregacion.blade.php) al iterar los encargados ascendentes (`$encargado->tipoUsuario->icono`).
    - Al ingresar a `https://crecer.soymanantial.com/usuario/249281/perfil`, la vista arrojaba el error fatal: `Attempt to read property "nombre" on null` en línea 888 de [`perfil.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/perfil.blade.php) al acceder a `$usuario->usuarioCreacion->tipoUsuario->nombre`.
  - **Causa Raíz Identificada**:
    - En bases de datos multi-tenant con usuarios migrados o históricos (tenant `crecer`), existen registros en `users` con llaves foráneas `tipo_usuario_id` que no existen en la tabla `tipos_usuarios` de dicho tenant (por ejemplo, los encargados ascendentes del usuario 247819 tenían `tipo_usuario_id = 85`, y el creador del usuario 249281 tenía `tipo_usuario_id = 46`, ambos inexistentes en `tipos_usuarios`).
    - Las relaciones Eloquent `$encargado->tipoUsuario` y `$usuario->usuarioCreacion->tipoUsuario` devolvían `null`.
    - Al acceder a propiedades como `->icono` o `->nombre` directamente sin verificación en Blade, se generaba una excepción de PHP 8.
  - **Solución Implementada**:
    - Se aplicaron verificaciones defensivas `@if(...)` con valores por defecto elegantes ("Sin tipo de usuario" con icono neutro `ti-user`) y optimización de carga en:
      - [`resources/views/contenido/paginas/usuario/perfil-congregacion.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/perfil-congregacion.blade.php) (encargados ascendentes y header).
      - [`resources/views/contenido/paginas/usuario/perfil.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/perfil.blade.php) (usuario creador y header).
      - [`resources/views/contenido/paginas/usuario/perfil-familia.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/perfil-familia.blade.php) (header).
      - [`resources/views/contenido/paginas/usuario/informacion-congregacional.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/informacion-congregacional.blade.php) (tarjeta de tipo de usuario).
      - [`resources/views/contenido/paginas/usuario/listar.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/listar.blade.php).
      - [`resources/views/contenido/paginas/consolidacion/listar.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/consolidacion/listar.blade.php).
      - [`resources/views/livewire/usuarios/usuarios-para-busqueda.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/usuarios/usuarios-para-busqueda.blade.php).
      - [`resources/views/livewire/grupos/listado-integrantes-grupo.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/grupos/listado-integrantes-grupo.blade.php).
      - [`resources/views/livewire/grupos/listado-exclusiones-grupo.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/grupos/listado-exclusiones-grupo.blade.php).
      - [`resources/views/livewire/reporte-reuniones/resumen-financiero.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/reporte-reuniones/resumen-financiero.blade.php).
      - En [`app/Http/Controllers/UserController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/UserController.php): Se agregó eager loading `->with('tipoUsuario')` en la consulta de `$encargadosAscendentes` para evitar problemas de consultas N+1.
  - **Despliegue y Verificación en Producción**:
    - **Servidor AWS EC2 (`Private-Crecer`)**:
      - Respaldo preventivo generado en `/home/ubuntu/redil-deploy/backup_tipo_usuario_null_fix_20261029`.
      - Verificación de hashes SHA-256 idénticos en los archivos desplegados.
      - Limpieza de vistas compiladas y caché de optimización (`view:clear`, `optimize:clear`).
      - Verificación mediante Tinker en tenant `crecer`:
        - `perfilCongregacion` para el usuario 247819 renderizó exitosamente (201,342 bytes) sin excepciones.
        - `perfil` para el usuario 249281 renderizó exitosamente (477,054 bytes) sin excepciones.
    - **Servidor cPanel (`redil.ubicalo.com`)**:
      - Respaldo preventivo generado en `/home/redil2024/backup_tipo_usuario_null_fix_20261029`.
      - Verificación de hashes SHA-256 idénticos a Local y EC2.
      - Limpieza de vistas compiladas y caché de optimización (`view:clear`, `optimize:clear`).
      - Sintaxis `php -l` limpia.

- **Filtro de Visibilidad y Restricciones en "Próximas Actividades" del Dashboard (Octubre 2026, Desplegado en Local, EC2 y cPanel):**
  - **Problema Reportado**:
    - En la vista del dashboard ([`resources/views/contenido/paginas/dashboard.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/dashboard.blade.php)), la sección `<h5 class="text-black fw-bold">Proximas actividades</h5>` listaba actividades que no debían mostrarse al público ni estaban habilitadas para todos (por ejemplo, la actividad ID 68 *"Ayuno 2027 / Un Nuevo Comienzo"*).
    - En la vista pública [`resources/views/contenido/paginas/actividades/proximas-actividades.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/actividades/proximas-actividades.blade.php) sí se ocultaba adecuadamente.
  - **Causa Raíz Identificada**:
    1. En [`routes/app.php`](file:///Users/m/Desktop/REDIL-CLOUD/routes/app.php) (ruta `/dashboard`), la consulta para `$actividadesVigentes` omitía el filtro `->where('mostrar_en_proximas_actividades', true)` y el ordenamiento `->orderBy('fecha_inicio', 'asc')` que sí existen en `ActividadController::proximas()`. Esto permitía que actividades configuradas con `mostrar_en_proximas_actividades = false` fueran seleccionadas para el carrusel de próximas actividades.
    2. En el modelo [`app/Models/Actividad.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/Actividad.php) (`validarUsuarioEnCategoria`), cuando una actividad tenía `totalmente_publica = false`, `restriccion_por_categoria = false` y no tenía ninguna restricción demográfica o espiritual configurada en sus tablas pivote (como la actividad 68), `$motivosFallo` quedaba vacío (`[]`), retornando erróneamente `estado => 'DISPONIBLE'` y `success => true` en `validarAccesoGlobal`, haciendo que el usuario fuera considerado "elegible" para una actividad que no era pública para todos.
  - **Solución Implementada**:
    1. En [`routes/app.php`](file:///Users/m/Desktop/REDIL-CLOUD/routes/app.php): Se agregó `->where('mostrar_en_proximas_actividades', true)` y `->orderBy('fecha_inicio', 'asc')` a la consulta de `$actividadesVigentes` en la ruta `/dashboard`, sincronizándola con la lógica de `ActividadController::proximas()`.
    2. En [`app/Models/Actividad.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/Actividad.php) (`validarUsuarioEnCategoria`): Se implementó la verificación de guardia para actividades con `totalmente_publica = false` y sin restricciones definidas. Si la actividad no es totalmente pública, no tiene restricción por categoría y no tiene restricciones específicas configuradas, se marca como `'BLOQUEADA'` con el motivo `'Actividad no disponible para el público general.'` (salvo que el usuario cuente con el permiso `actividades.ver_todas_las_actividades`).
    3. Pruebas unitarias en [`tests/Unit/ActividadVisibilidadDashboardTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/tests/Unit/ActividadVisibilidadDashboardTest.php) (3 pruebas, 10 aserciones, 100% aprobadas).
  - **Despliegue y Verificación en Producción (EC2 y cPanel)**:
    - Verificación SHA-256 idéntica en Local, EC2 (`Private-Crecer`) y cPanel (`redil.ubicalo.com`):
      - `app/Models/Actividad.php`: `312caa3d4cb16b68752a6ce58eabda6be7c68a6c09b6d4de6f433f636f82c6ff`
      - `routes/app.php`: `72ce50d9fd2f958b27e451cf9108371e7c35ee02e620e0a3caaddbe187cb9c33`
    - Verificación de sintaxis `php -l` limpia en todas las plataformas.
    - Caches limpiadas en EC2 y cPanel (`view:clear`, `route:clear`, `optimize:clear`).
    - Verificado vía Tinker en EC2 (tenant `crecer`): La actividad ID 68 ya no se incluye en `$actividades` del dashboard (`actividad_68_presente => false`), y `validarAccesoGlobal` retorna `success => false` con motivo `'Actividad no disponible para el público general.'`.

- **Resolución de Error de Clave Foránea Compuesta en Creación de Pagos de Taquilla (`mbd_pago_estado_tipo_fk`) (Octubre 2026, Desplegado en EC2):**
  - **Problema Reportado**: Al intentar procesar un pago en taquilla con Efectivo (`tipo_pago_id = 5`), la aplicación arrojaba:
    `ERROR: insert or update on table "pagos" violates foreign key constraint "mbd_pago_estado_tipo_fk" DETAIL: Key (estado_pago_id, tipo_pago_id)=(3, 5) is not present in table "estados_pago"`.
  - **Causa Raíz**:
    - La migración reciente `2026_10_28_113027_add_explicit_financial_relations_and_indexes` añadió a la tabla `pagos` la restricción de clave foránea compuesta `mbd_pago_estado_tipo_fk FOREIGN KEY (estado_pago_id, tipo_pago_id) REFERENCES estados_pago (id, tipo_pago_id)`.
    - En el diseño de base de datos de REDIL, cada método de pago (`tipo_pago_id`) cuenta con sus propios estados asociados en `estados_pago`:
      - Efectivo PDP (`tipo_pago_id = 5`): estado aprobado `id = 14` ("Finalizado").
      - Tarjeta Débito PDP (`tipo_pago_id = 7`): estado aprobado `id = 20` ("Finalizado").
      - Tarjeta de Crédito (`tipo_pago_id = 6`): estado aprobado `id = 19` ("Finalizado").
      - Grupo Éxito (`tipo_pago_id = 3`): estado aprobado `id = 3` ("Finalizado").
      - Puntos Efecty (`tipo_pago_id = 4`): estado aprobado `id = 12` ("Finalizado").
    - Los componentes Livewire de taquilla ([`ProcesarMatriculaEscuela.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/ProcesarMatriculaEscuela.php), [`ProcesarCompraNormal.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/ProcesarCompraNormal.php) y [`ProcesarAbono.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/ProcesarAbono.php)) tenían asignado `'estado_pago_id' => 3` de forma rígida (hardcoded), provocando la incompatibilidad cuando el usuario seleccionaba Efectivo (`(3, 5)`), Tarjeta Débito (`(3, 7)`), etc.
  - **Solución Implementada**:
    - Se integró la resolución dinámica del estado de pago aprobado mediante el servicio de dominio [`EstadoFinancieroService::estadoAprobado($tipoPagoId)`](file:///Users/m/Desktop/REDIL-CLOUD/app/Services/EstadoFinancieroService.php) con fallback sobre `EstadoPago::where('tipo_pago_id', ...)->where('estado_final_inscripcion', true)`.
    - En [`ProcesarMatriculaEscuela.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/ProcesarMatriculaEscuela.php), se asignó dinámicamente `estado_pago_id` tanto en la matrícula como en cada registro de pago creado, y se vinculó `pago_id` en la matrícula.
    - Se corrigió idénticamente en [`ProcesarCompraNormal.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/ProcesarCompraNormal.php) y [`ProcesarAbono.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/ProcesarAbono.php).
  - **Pruebas y Verificación en EC2**:
    - Añadida prueba unitaria `test_resolucion_estado_pago_aprobado_por_tipo` en [`tests/Unit/CompraFinalizadaEscuelaTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/tests/Unit/CompraFinalizadaEscuelaTest.php) (8 pruebas totales, 44 aserciones pasadas en local y EC2).
    - Desplegado en EC2 (`Private-Crecer`), verificados hashes SHA-256 y sintaxis `php -l`.
    - Comprobada mediante Tinker la inserción exitosa de un pago en Efectivo (`tipo_pago_id = 5`, `estado_pago_id = 14`), validando que la restricción `mbd_pago_estado_tipo_fk` se cumple satisfactoriamente.

- **Visualización Completa de Datos de Matrícula en Compra Finalizada (Escuelas) (Octubre 2026, Desplegado en EC2):**
  - **Problema**: En la vista de confirmación y recibo de compra [`/taquilla/compra-finalizada/{compra}`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/taquillas/compra-finalizada.blade.php), los datos correspondientes a actividades académicas de escuelas no se mostraban (sede de matrícula, aula, horario y sede de entrega/envío de material).
  - **Causa Raíz Identificada**:
    - En [`app/Http/Controllers/TaquillaController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/TaquillaController.php) (`compraFinalizada`), la matrícula solo se consultaba filtrando por `where('referencia_pago', $compra->id)`. En las compras procesadas en línea o con abonos/pagos, `referencia_pago` almacena el ID del pago (ej: `"209"` en lugar de `244`), resultando en `$matricula = null`.
    - En el modelo [`app/Models/Matricula.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/Matricula.php), las columnas `compra_id` y `pago_id` no estaban presentes en el array `$fillable`.
    - En compras de escuelas directas sin registro en la tabla `inscripciones`, acceder a `$inscripcion->id` causaba un error fatal de lectura en propiedad nula al generar el código QR.
    - El arreglo de días de la semana en las vistas Blade carecía de la clave `0` (Domingo en Carbon/PostgreSQL), mostrando `N/D` para clases dominicales.
    - La sede física donde el alumno asiste a clases (`sede_id` de la matrícula) no formaba parte del bloque informativo de la vista ni del ticket PDF.
  - **Soluciones Implementadas**:
    - **Controlador [`app/Http/Controllers/TaquillaController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/TaquillaController.php)**:
      - Búsqueda integral de matrícula(s) asociadas cubriendo `compra_id`, `pago_id`, y `referencia_pago` con coincidencia tanto para el `compra_id` como para los IDs de sus pagos relacionados (`$pagoIds`), con fallback por `user_id` y ventana de tiempo.
      - Generación segura del código QR con operador null-safe (`$inscripcion?->id ?? $matricula?->id ?? $compra->id`).
      - Entrega a la vista de `$matricula` y la colección completa `$matriculas`.
    - **Vista Principal [`resources/views/contenido/paginas/taquillas/compra-finalizada.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/taquillas/compra-finalizada.blade.php)**:
      - Nuevo diseño completo y responsivo de la tarjeta de **Detalles de la Matrícula Académica**, visualizando claramente:
        - **Sede de matrícula (Clases)**: `$mat->sede?->nombre` con fallback al aula.
        - **Aula asignada**: `$aula->nombre` junto con badge del tipo de aula (`Presencial`, etc.).
        - **Horario de clase**: Mapeo completo de días (`0` y `7` para Domingo) y rango de horas (`09:00 AM - 10:00 AM`).
        - **Sede para entrega de material**: `$mat->materialSede?->nombre` con fallback al destinatario.
        - **Materia / Nivel** y **Alumno matriculado**.
      - En "Detalles de la inscripción", si `inscripciones` está vacío, itera sobre las matrículas escolares para reflejar el alumno y curso matriculado.
      - Corrección null-safe en enlace de retorno a taquilla (`$compra->pagos->first()?->registro_caja_id`).
    - **Modelo y Registro [`app/Models/Matricula.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/Matricula.php) y [`app/Livewire/Taquilla/ProcesarMatriculaEscuela.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/ProcesarMatriculaEscuela.php)**:
      - Agregados `compra_id` y `pago_id` a `$fillable` en `Matricula`.
      - Asignado explícitamente `'compra_id' => $compra->id` al crear la matrícula en taquilla.
    - **Ticket PDF y Correo [`app/Mail/CompraConfirmacionMail.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Mail/CompraConfirmacionMail.php) y [`resources/views/contenido/paginas/actividades/compra-ticket.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/actividades/compra-ticket.blade.php)**:
      - Parámetros y propiedades `$pago`, `$inscripcion` y `$actividad` marcados como opcionales/anulables.
      - El ticket PDF ahora incluye sede de clases, sede de entrega de material, horario y aula con soporte de Domingo (`dia = 0`).
    - **Vista Web Carrito [`app/Http/Controllers/CarritoController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/CarritoController.php) y [`resources/views/contenido/paginas/carrito/compra-finalizada.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/carrito/compra-finalizada.blade.php)**:
      - Carga anticipada de la matrícula en `compraFinalizada` del carrito y soporte de Domingo (`dia = 0`).
  - **Pruebas y Verificación en Producción (EC2)**:
    - Creado [`tests/Unit/CompraFinalizadaEscuelaTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/tests/Unit/CompraFinalizadaEscuelaTest.php) (3 pruebas, 14 aserciones, 100% aprobadas).
    - Desplegado en EC2 (`Private-Crecer`), verificación de integridad SHA-256 exacta, `php -l` limpio y suites de pruebas unitarias aprobadas (7 pruebas, 37 aserciones).
    - Verificada la renderización real en EC2 con la Compra 244 del tenant `crecer`: confirmó presencia de Sede de matrícula ("Auditorio principal"), Aula ("Presencial Sector - Tejar"), Horario ("Domingo 09:00 AM - 10:00 AM") y Sede de material ("Tejar").

- **Control de Horario de Transacción y Operación en Taquillas (Octubre 2026):**
  - **Problema**: En la vista de operación de caja (`/taquilla/operar/{caja}`), no se validaba el horario de atención configurado (`hora_apertura` y `hora_cierre`). A pesar de que la solicitud de anulación sí restringía transacciones fuera de horario, la vista permitía buscar compradores, verificar actividades y procesar compras/pagos fuera de horario (ej: 1:00 AM en cajas configuradas de 7:00 AM a 3:00 PM).
  - **Lógica Centralizada en el Modelo [`app/Models/Caja.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/Caja.php)**:
    - `estaEnHorario($hora = null)`: Compara la hora actual (o provista) contra `hora_apertura` y `hora_cierre` soportando horarios estándar y nocturnos (que cruzan la medianoche).
    - `getHorarioAtencionAttribute()`: Retorna el horario formateado de forma amigable (ej: `7:00 AM - 3:00 PM`).
    - `puedeOperar($hora = null)`: Determina si la caja está activa (`estado = true`) y dentro de su horario de atención.
    - `obtenerMensajeFueraDeHorario($hora = null)`: Retorna el mensaje de error estandarizado en caso de encontrarse inactiva o fuera de horario.
  - **Bloqueo UI y Reactivo en Vista de Operación [`resources/views/livewire/taquilla/operacion-taquilla.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/taquilla/operacion-taquilla.blade.php) y [`app/Livewire/Taquilla/OperacionTaquilla.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/OperacionTaquilla.php)**:
    - Indicador en encabezado con badge verde/rojo que muestra el horario de atención configurado y alerta si la caja está fuera de horario.
    - En caso de estar fuera de horario o inactiva, la sección de búsqueda sustituye completamente el formulario por un banner de alerta informativo (`ti-clock-off`), impidiendo cualquier interacción o búsqueda de compradores.
    - Se agregaron validaciones de guardia en `verificarRequisitos()`, `cargarParientes()` y `procesarInscripcionGratuita()`.
    - La sección de resultados de categorías solo renderiza si la caja `puedeOperar()`.
  - **Protección Multicapa en el Flujo de Procesamiento y Venta**:
    - **Controlador [`app/Http/Controllers/TaquillaController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/TaquillaController.php)**: En `mostrarPaginaDePago()` se redirige preventivamente a `taquilla.operar` con mensaje de error si la caja no puede operar. En `solicitarAnulacion()` se unificó la validación con `$cajaActual->estaEnHorario()`.
    - **Vista [`resources/views/contenido/paginas/taquillas/procesar-venta.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/taquillas/procesar-venta.blade.php)**: Bloqueo con alerta si se intenta cargar la página directamente fuera de horario.
    - **Componentes Livewire de Pago**: [`ProcesarCompraNormal.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/ProcesarCompraNormal.php), [`ProcesarMatriculaEscuela.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/ProcesarMatriculaEscuela.php), [`ProcesarAbono.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/ProcesarAbono.php), [`GestionTaquilla.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/GestionTaquilla.php) y [`ValidarInscripcion.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/ValidarInscripcion.php) integran validación en `mount()`, `anadirPago()` y confirmación de la transacción.
    - **Capa de Servicio [`app/Services/RegistroPagoTaquillaService.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Services/RegistroPagoTaquillaService.php)**: Validación estricta con `ValidationException` antes de persistir cualquier registro de pago.
    - **Listado de Cajas [`resources/views/contenido/paginas/taquillas/mis-cajas.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/taquillas/mis-cajas.blade.php)**: Visualización inmediata del estado de horario en cada tarjeta asignada.
  - **Pruebas Unitarias**: Creado [`tests/Unit/CajaHorarioTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/tests/Unit/CajaHorarioTest.php) (4 pruebas, 23 aserciones, 100% aprobadas) cubriendo sin horario, horario diurno, nocturno, caja inactiva y caso borde del usuario (01:00 AM vs 07:00 AM - 03:00 PM).


- **Sincronización Selectiva a cPanel (Servicios, Comandos, Migraciones y Corrección de Sintaxis) (2026-10-29, desplegado en cPanel):**
  - **Alcance Aprobado**:
    - Por indicación del usuario, se excluyeron las vistas del punto D (`tareas-consolidacion-perfil.blade.php`, `panel.blade.php`, `informes-personalizados/*` y `InformePersonalizado.php`).
    - Se seleccionaron los 14 archivos críticos restantes:
      - **Servicios Financieros**: [`EstadoFinancieroService.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Services/EstadoFinancieroService.php), [`ImporteMonetario.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Services/ImporteMonetario.php), [`RegistroPagoTaquillaService.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Services/RegistroPagoTaquillaService.php) y [`TotalesFinancierosService.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Services/TotalesFinancierosService.php).
      - **Comandos de Consola**: [`EjecutarLimpiezaBd.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Console/Commands/EjecutarLimpiezaBd.php), [`AuditarMejorasBd.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Console/Commands/AuditarMejorasBd.php), [`EjecutorLimpiezaBd.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Services/EjecutorLimpiezaBd.php), [`AsignarPermisosSuperAdminCommand.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Console/Commands/AsignarPermisosSuperAdminCommand.php) y [`AsignarPlanTenantCommand.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Console/Commands/AsignarPlanTenantCommand.php).
      - **Migraciones Tenant**: [`2026_10_28_113027_add_explicit_financial_relations_and_indexes.php`](file:///Users/m/Desktop/REDIL-CLOUD/database/migrations/tenant/2026_10_28_113027_add_explicit_financial_relations_and_indexes.php), [`2026_10_18_234408_add_ministry_traversal_indexes_to_group_tables.php`](file:///Users/m/Desktop/REDIL-CLOUD/database/migrations/tenant/2026_10_18_234408_add_ministry_traversal_indexes_to_group_tables.php), [`2026_10_06_165813_add_missing_columns_to_productos_tienda_table.php`](file:///Users/m/Desktop/REDIL-CLOUD/database/migrations/tenant/2026_10_06_165813_add_missing_columns_to_productos_tienda_table.php) y [`2026_09_15_000001_sync_grupos_id_sequence.php`](file:///Users/m/Desktop/REDIL-CLOUD/database/migrations/tenant/2026_09_15_000001_sync_grupos_id_sequence.php).
      - **Corrección de Sintaxis**: [`app/Livewire/Actividades/CategoriasActividad.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Actividades/CategoriasActividad.php) (removido código huérfano fuera de clase).
  - **Despliegue y Verificación en cPanel (`redil.ubicalo.com`)**:
    - Respaldo preventivo creado en `/home/redil2024/redil-releases/sync-cpanel-20261029/`.
    - Lote de 14 archivos extraído en `/home/redil2024/public_html`.
    - Coincidencia exacta de SHA-256 comprobada en cPanel para los 14 archivos.
    - Validación de sintaxis PHP (`php -l`) ejecutada en cPanel con 100% de éxito.

- **Sincronización cPanel → EC2, Migraciones de Esquema e Importación Central de la Biblia (2026-10-29, desplegado en Local y EC2):**
  - **Inventario y Verificación de Cambios**:
    - Se compararon los archivos locales sincronizados desde cPanel contra el servidor EC2 (`i-09aeda49745811014`).
    - Se corrigió un error de sintaxis preexistente en [`app/Livewire/Actividades/CategoriasActividad.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Actividades/CategoriasActividad.php#L548-L551) (código huérfano duplicado fuera de la clase). Los 154 archivos PHP pasaron la validación estricta de sintaxis (`php -l`).
    - Se preservó intacto el archivo [`database/seeders/PermisoSeeder.php`](file:///Users/m/Desktop/REDIL-CLOUD/database/seeders/PermisoSeeder.php) en EC2 para salvaguardar los roles y permisos de producción conforme a las reglas de infraestructura.
  - **Despliegue Controlado en EC2**:
    - Se generó respaldo preventivo en `/home/ubuntu/redil-deploy-backups/cpanel-sync-20261029/`.
    - Se desplegó el lote de 59 archivos (controladores, modelos, componentes Livewire, vistas Blade y migraciones) verificando coincidencia exacta de SHA-256 en el 100% de los archivos.
  - **Migraciones de Base de Datos**:
    - **Central (`php artisan migrate`)**: Ejecutada exitosamente `2026_10_27_120000_create_biblia_tables` (creó `biblia_versiones`, `biblia_libros` y `biblia_versiculos`).
    - **Tenant (`php artisan tenants:migrate --tenants=crecer`)**: Ejecutadas aditivamente `2026_10_27_110000_add_edad_operador_to_formularios_usuario_table` y `2026_10_28_160000_add_sugerir_en_recomendaciones_to_formularios_usuario_table` en el tenant `crecer`.
  - **Importación Local de la Biblia (`php artisan biblia:importar`)**:
    - Se verificaron los 66 libros en la base de datos central.
    - Se descargaron e importaron las 5 versiones completas con 151.012 versículos en la base de datos central:
      - RVR1960: 31.104 versículos.
      - TLA: 26.654 versículos.
      - NTV: 31.064 versículos.
      - NVI: 31.087 versículos.
      - LBLA: 31.103 versículos.
  - **Optimización y Caché**:
    - Ejecutado `php artisan optimize:clear` tanto a nivel central como en el tenant `crecer` con el usuario propietario `www-data` (limpieza de configuración, rutas, vistas compiladas y cachés).

- **Protección de Relaciones Nulas (`tipoUsuario`, `usuarioCreacion`, `rangoEdad`) en Perfil de Usuario (2026-10-28, desplegado en Local y EC2):**
  - **Diagnóstico del Error**:
    - Al ingresar a `https://crecer.soymanantial.com/usuario/249281/perfil`, se producía un error en [`resources/views/contenido/paginas/usuario/perfil.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/perfil.blade.php#L888) al evaluar `{{ $usuario->usuarioCreacion->tipoUsuario->nombre }}`.
    - El usuario `249281` tiene como creador (`usuario_creacion_id = 1426`) a un usuario cuyo `tipo_usuario_id` es nulo, provocando `Attempt to read property "nombre" on null`.
  - **Solución Implementada**:
    - En [`resources/views/contenido/paginas/usuario/perfil.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/perfil.blade.php), se aplicó navegación segura con fallback a `'Indefinido'` en `$usuario->usuarioCreacion?->tipoUsuario?->nombre ?? 'Indefinido'`, en el badge de cabecera (`$usuario->tipoUsuario?->nombre ?? 'Indefinido'`), en `$usuario->rangoEdad()?->nombre ?? 'Indefinido'`, y en relaciones de ubicación/acudiente.
    - Adicionalmente, se protegió la visualización de `$usuario->tipoUsuario` (con fallback a `'Indefinido'`) en las vistas hermanas del perfil y listado: [`perfil-familia.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/perfil-familia.blade.php), [`perfil-congregacion.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/perfil-congregacion.blade.php), [`perfil-historial-escuelas.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/perfil-historial-escuelas.blade.php), [`informacion-congregacional.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/informacion-congregacional.blade.php) y [`listar.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/usuario/listar.blade.php).
  - **Validación y Despliegue en EC2**:
    - Desplegado en AWS EC2 (`/var/www/html/redil-cloud`) con verificación de hashes SHA-256 y limpieza de caché de vistas (`view:clear` global y en el tenant `crecer`).
    - Renderizado verificado en EC2 para el usuario `249281` (249.4 KB) y para su creador `1426` (248.8 KB) mostrando `'Indefinido'` sin errores.

- **Personalización de Nombre e Ícono de la PWA (`/manifest.json` y `/pwa-icon.png`) y Acceso a Administración Central bajo `/admin/*` (2026-10-28, desplegado en Local y EC2):**
  - **Alcance exclusivo para PWA (Login en estado original)**:
    - [`resources/views/_partials/macros.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/_partials/macros.blade.php) y [`app/Services/BrandingEntitlementService.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Services/BrandingEntitlementService.php) se mantienen en su estado original para que la pantalla de login continúe mostrando el logo de Crecer (`img/branding/`) como antes.
  - **Controlador PWA [`app/Http/Controllers/PwaController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/PwaController.php)**:
    - `manifest()` e `icon()` validan si el plan del tenant permite personalización mediante `BrandingEntitlementService::canCustomize()`.
    - Si el plan lo permite, resuelve tanto el nombre como el ícono de la PWA exclusivamente desde `Configuracion::first()` (`img/branding/{logo_app|logo_app_negro|favicon_app}`), con detección automática de logos blancos sobre fondo transparente (`requiereFondoOscuro`) para renderizarlos sobre lienzo oscuro `#171821` y que las letras blancas (`CRECER`) no desaparezcan sobre blanco.
  - **Acceso a Administración Central (`/admin/*`) desde `crecer.soymanantial.com` ([`routes/web.php`](file:///Users/m/Desktop/REDIL-CLOUD/routes/web.php) y [`app/Providers/TenancyServiceProvider.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Providers/TenancyServiceProvider.php))**:
    - Se habilitaron las rutas `/admin/*` (`/admin/login`, `/admin/dashboard`, `/admin/tenants/{tenant}`, `/admin/tenants/{tenant}/marca-blanca`, etc.) de forma global sin restringirlas a `Route::domain($centralDomain)`.
    - En [`TenancyServiceProvider::register()`](file:///Users/m/Desktop/REDIL-CLOUD/app/Providers/TenancyServiceProvider.php), `InitializeTenancyByDomain` omite la inicialización del tenant cuando la petición corresponde a `/admin/*` o a llamadas Livewire originadas desde componentes centrales (`central.*` / `/admin/*`), permitiendo administrar la marca blanca directamente en `https://crecer.soymanantial.com/admin/login`.
  - **Panel Admin Global [`app/Livewire/Central/MarcaBlancaTenant.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Central/MarcaBlancaTenant.php) y [`marca-blanca-tenant.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/central/marca-blanca-tenant.blade.php)**:
    - Se habilitó el campo `nombreAppPersonalizado` (`configuraciones.nombre_app_personalizado`) para que el personal administrativo pueda configurar el nombre personalizado de la aplicación desde el panel central.
  - **Pruebas y Despliegue en EC2**:
    - Suite `AdminGlobalSecurityTest` ejecutada al 100% en verde (**24 tests, 107 aserciones**).
    - Desplegado en AWS EC2 (`i-09aeda49745811014` / `/var/www/html/redil-cloud`), verificado con coincidencia exacta de SHA-256, `php -l`, `route:clear` y `view:clear`.

- **Corrección de Error HTTP 429 (Too Many Requests) detrás del Balanceador AWS ALB (2026-10-28, desplegado en Local, EC2 y cPanel):**
  - **Diagnóstico de la Causa Raíz**:
    - En los logs de Apache de EC2 (`/var/log/apache2/access.log`), se detectaron múltiples respuestas `HTTP 429` en `GET /login`, `POST /login` y `POST /forgot-password`.
    - Todas las peticiones entrantes provenían de las 2 IPs privadas de los nodos del **AWS Application Load Balancer (ALB)** (`10.10.10.77` y `10.10.0.39`).
    - Como [`app/Http/Middleware/TrustProxies.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Middleware/TrustProxies.php) tenía `protected $proxies;` en `null`, Laravel ignoraba la cabecera `X-Forwarded-For` del balanceador de AWS y trataba a **todos los usuarios de Internet como si compartieran la misma IP del balanceador**.
    - Adicionalmente, [`app/Providers/RouteServiceProvider.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Providers/RouteServiceProvider.php) definía `RateLimiter::for('auth')` en solo 10 peticiones por minuto por IP y [`routes/auth.php`](file:///Users/m/Desktop/REDIL-CLOUD/routes/auth.php) lo aplicaba incluso a las vistas `GET` (`GET /login`, `GET /register`, `GET /forgot-password`), causando que con apenas 5 usuarios abriendo e intentando iniciar sesión en el mismo minuto se bloqueara globalmente el acceso.
  - **Solución Implementada**:
    - **[`app/Http/Middleware/TrustProxies.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Middleware/TrustProxies.php)**: Se configuró `protected $proxies = '*';` (junto con `HEADER_X_FORWARDED_AWS_ELB`), permitiendo que Laravel identifique la IP real de cada cliente detrás del ALB de AWS.
    - **[`routes/auth.php`](file:///Users/m/Desktop/REDIL-CLOUD/routes/auth.php)**: Se removió el middleware `throttle:auth` de las rutas `GET` de visualización de formularios (`login`, `register`, `forgot-password`, `reset-password`, `reactivar-cuenta`), manteniéndolo únicamente en las peticiones `POST`.
    - **[`app/Providers/RouteServiceProvider.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Providers/RouteServiceProvider.php)**: Se amplió el límite de `auth` de 10 a 60 peticiones por minuto por IP (y `pagos` de 10 a 30) para evitar falsos positivos cuando múltiples usuarios se conectan desde una misma red Wi-Fi / NAT de sede, manteniendo la protección de `LoginRequest` (5 intentos fallidos por correo + IP).
  - **Validación y Despliegue**:
    - Se limpiaron las cachés de rutas, configuración y rate-limiting del tenant `crecer` en EC2.
    - Verificado en vivo en los logs de Apache de EC2: las peticiones `GET /login` y `POST /login` responden `200` y `302` sin errores `429`.
    - Sincronizado con SHA-256 idéntico en **Local**, **AWS EC2** y **cPanel**.

- **Corrección de TypeError con Fechas Nulas en Perfil de Actividad (2026-10-26, desplegado en Local, EC2 y cPanel):**
  - **Diagnóstico del Error**:
    - Al acceder al perfil de una actividad (ej. `https://crecer.soymanantial.com/actividades/68/perfil`), se generaba la excepción:
      `Carbon\Carbon::between(): Argument #1 ($date1) must be of type DateTimeInterface|string, null given`.
    - La vista [`perfil-actividad.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/actividades/perfil-actividad.blade.php) ejecutaba `@if (Carbon\Carbon::now()->between($actividad->fecha_visualizacion, $actividad->fecha_cierre))` asumiendo que ambas columnas siempre tienen valor.
    - En actividades donde `fecha_visualizacion` o `fecha_cierre` son nulas (como la actividad 68 "Ayuno 2027 / Un Nuevo Comienzo", que solo define `fecha_inicio` y `fecha_finalizacion`), `$date1` pasaba como `null` provocando un error fatal de tipos de PHP 8.
  - **Solución Implementada**:
    - **Modelo [`app/Models/Actividad.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/Actividad.php)**:
      - Se implementó el método `inscripcionesAbiertas(): bool`: verifica si la actividad está activa (`activa !== false`), si la fecha actual es posterior al inicio de inscripciones (`fecha_visualizacion`, si está definida), y si no ha superado la fecha límite (usando `fecha_cierre`, o en su defecto `fecha_finalizacion` o `fecha_inicio`). Si no hay fechas límite o de inicio, se considera abierta.
      - Se implementó `motivoCierreInscripciones(): ?string`: distingue si el cierre se debe a que la actividad es `inactiva`, `proximamente` (aún no llega la fecha de visualización) o `cerrada` (pasó la fecha límite).
    - **Vista [`resources/views/contenido/paginas/actividades/perfil-actividad.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/actividades/perfil-actividad.blade.php)**:
      - Se reemplazó la llamada directa a `Carbon::now()->between()` por la evaluación limpia `$actividad->inscripcionesAbiertas()`.
      - Se enriqueció el mensaje de cierre para informar al usuario de forma clara si las inscripciones abren próximamente con la fecha exacta, si la actividad está inactiva o si ya finalizaron.
  - **Validación y Despliegue**:
    - Renderizado verificado en EC2 para la actividad 68 tanto de forma pública (33.4 KB) como autenticada (102.3 KB), mostrando correctamente el flujo de inscripción.
    - Laravel Pint y verificación de sintaxis PHP sin errores.
    - Sincronizado con SHA-256 idéntico y cachés de vistas limpiadas en **Local**, **AWS EC2** y **cPanel**.

- **Corrección de Conteo de Matrículas en Dashboard Administrativo y Dashboard del Maestro (2026-10-24, desplegado en Local, EC2 y cPanel):**
  - **Diagnóstico de la Causa Raíz**:
    - Al anular una compra desde Puntos de Pago (Taquilla), `TaquillaController::autorizarAnulacion` soft-deleteaba la matrícula (`$matricula->delete()`) y devolvía el cupo al horario (`cupos_disponibles`).
    - Sin embargo, no eliminaba el registro académico asociado en `matricula_horario_materia_periodo` (`EstadoAcademico`), dejando registros huérfanos.
    - El **Dashboard Administrativo** (`AdminDashboard`) calculaba el conteo con `max(estados_academicos_count, matriculas_count)`. Al haber 6 registros huérfanos en `matricula_horario_materia_periodo` de matrículas anuladas, `estados_academicos_count` daba 9 mientras que `matriculas_count` daba 3, mostrando erróneamente 9 alumnos.
    - El **Dashboard de Clase / Maestro** (`MaestroController::dashboardClase`) consultaba `EstadoAcademico::where('horario_materia_periodo_id', ...)` sin filtrar por matrícula activa (`whereHas('matricula')`), y asignaba `$totalAlumnos = $estadosAcademicos->count()` (9 alumnos en la tarjeta superior). Pero al recorrerlos, descartaba los que tenían matrícula eliminada (`if (!$estado->matricula) continue`), mostrando únicamente 3 en el resumen de calificaciones y en el conteo de género.
  - **Soluciones Implementadas**:
    - **Modelo [`app/Models/Matricula.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Models/Matricula.php)**: Se agregó el hook `static::deleting` en `booted()` para que cualquier eliminación de una `Matricula` elimine automáticamente sus registros correspondientes en `matricula_horario_materia_periodo`.
    - **Controlador [`app/Http/Controllers/TaquillaController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/TaquillaController.php)**: En `autorizarAnulacion()`, se itera sobre todas las matrículas vinculadas a la compra con `->get()`, se elimina explícitamente su `EstadoAcademico` y se ejecuta la anulación de la matrícula.
    - **Componente y Vista [`app/Livewire/Escuelas/AdminDashboard.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Escuelas/AdminDashboard.php) y [`admin-dashboard.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/escuelas/admin-dashboard.blade.php)**: Se ajustó el conteo para basarse en matrículas activas (`matriculas_count`) y en estados académicos con matrícula vigente (`whereHas('matricula')`), eliminando la discrepancia inflada por `max()`.
    - **Controlador [`app/Http/Controllers/MaestroController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/MaestroController.php)**: En `dashboardClase()` y `gestionarClase()`, se añadió `whereHas('matricula')` a las consultas de `EstadoAcademico`, y se sincronizó `$totalAlumnos` con los alumnos activos procesados (`$alumnosData->count()`).
    - **Componentes de Calificación y Asistencia**: Se protegió con `whereHas('matricula')` en [`CalificacionGrillaAlumnos.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Maestros/CalificacionGrillaAlumnos.php), [`CalificacionMultipleAlumnos.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Maestros/CalificacionMultipleAlumnos.php) y [`EditarReporteAsistencia.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Maestros/EditarReporteAsistencia.php).
    - **Migración Tenant [`database/migrations/tenant/2026_10_24_200000_purge_orphaned_matricula_horario_materia_periodo.php`](file:///Users/m/Desktop/REDIL-CLOUD/database/migrations/tenant/2026_10_24_200000_purge_orphaned_matricula_horario_materia_periodo.php)**: Purga los registros huérfanos históricos en `matricula_horario_materia_periodo` de matrículas anuladas o inexistentes en todos los tenants.
  - **Validación y Despliegue**:
    - Migración ejecutada exitosamente en todos los tenants en EC2 y cPanel.
    - Horario 67 (Domingo 9am en Tejar) verificado: ahora muestra **3 matrículas activas** tanto en el Dashboard Administrativo como en el Dashboard de Clase del maestro.
    - Tests de `DashboardPeriodoTest` pasaron al 100% (24 pasados, 151 aserciones).
    - Archivos sincronizados en Local, AWS EC2 y cPanel.

- **Dashboard de Horarios del Periodo y Visualización de Gráficos de Asistencia (2026-10-24, desplegado en Local, EC2 y cPanel):**
  - **1. Dashboard de Horarios del Periodo**:
    - **Servicio [`app/Services/ResumenHorariosPeriodoService.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Services/ResumenHorariosPeriodoService.php)**:
      - Calcula métricas globales de horarios: total de horarios, activos vs inactivos, materias con horarios, sedes habilitadas, alumnos inscritos y capacidad/ocupación total de aulas.
      - Agrupa los horarios por materia y por sede, calculando conteos, porcentajes de participación respecto al total del periodo y ocupación para ApexCharts.
      - Desglose por día de la semana (Lunes a Domingo) tanto global como específico por sede (`chartDias`, `chartMaterias`).
    - **Controlador y Rutas**:
      - Controlador invokable [`app/Http/Controllers/DashboardHorariosPeriodoController.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Controllers/DashboardHorariosPeriodoController.php).
      - Ruta `periodo.dashboard-horarios` (`/periodos/{periodo}/dashboard-horarios`) en [`routes/app.php`](file:///Users/m/Desktop/REDIL-CLOUD/routes/app.php).
      - Enlace integrado en el dropdown de periodos en [`gestionar-periodos.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/escuelas/periodos/gestionar-periodos.blade.php).
    - **Vistas [`dashboard-horarios.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/escuelas/periodos/dashboard-horarios.blade.php) y [`resumen-dashboard-horarios.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/escuelas/periodos/resumen-dashboard-horarios.blade.php)**:
      - Estilo limpio en blanco (`bg-white border rounded-3 shadow-none`), consistente con el dashboard general.
      - 6 tarjetas métricas de cabecera.
      - Botón destacado de exportación Excel de horarios (`route('periodo.exportarHorarios')`) para preservar 100% de la funcionalidad de descarga.
      - **Variación de Gráficos Globales**:
        - Fila 1 (50% / 50%): Horarios por materia (barras horizontales) y distribución por día de la semana (barras verticales de lunes a domingo).
        - Fila 2 a **todo el ancho** (`col-12`): *Distribución y proporción de horarios por sede* como gráfico de barras horizontales espacioso con altura dinámica (`Math.max(340, sedes * 36)`), etiquetas con conteo y porcentaje exacto del periodo `X horarios (Y%)`, evitando apiñamientos al listar decenas de sedes.
      - **Gráficos en proporción por sede**:
        - En cada panel del acordeón por sede, se incluye un bloque destacado con 3 gráficos específicos de la sede:
          1. Frecuencia de días con clases (`grafico-sede-dias-{sedeId}`).
          2. Proporción de horarios por materia (`grafico-sede-materias-{sedeId}`).
          3. Ocupación de cupos: inscritos vs disponibles (`grafico-sede-ocupacion-{sedeId}`).
      - Acordeón principal por Sede (`#acordeon-sedes-horarios`): dentro de cada sede, desglose por materia con lista de horarios, aulas, tipos de aula, cupos/inscritos, docentes asignados con enlace de WhatsApp/correo y estado.
  - **2. Reporte de Asistencia con Gráficos en la Misma Vista (Opción A)**:
    - **Componente [`app/Livewire/Reportes/FiltrosAsistenciaPeriodo.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Reportes/FiltrosAsistenciaPeriodo.php)**:
      - Nuevo método `consultarReporte()` que ejecuta los cálculos de asistencia (legalizados, asistió, ausente, no registrado, deserción y porcentaje de cumplimiento) para las sedes y materias seleccionadas.
    - **Vista [`filtros-asistencia-periodo.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/reportes/filtros-asistencia-periodo.blade.php)**:
      - Botón **"Consultar y graficar"** con indicador de carga reactivo (`wire:loading`).
      - Conservación de los botones para exportar Excel detallado y resumen por sede.
      - Al consultar, despliega 6 tarjetas métricas de asistencia, 3 gráficos interactivos ApexCharts (Dona general de distribución, Barras por sede y Barras de cumplimiento por materia) y tabla con desglose detallado.
    - **Vista contenedora [`vista-filtros-asistencia.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/escuelas/reportes/vista-filtros-asistencia.blade.php)**:
      - Inclusión de librerías de estilos y scripts de ApexCharts.
  - **Validación y Despliegue**:
    - Laravel Pint y `php -l` ejecutados exitosamente en todos los archivos.
    - Pruebas de renderizado ejecutadas con tenant `crecer` en EC2 para los periodos 5 y 34.
    - 24 tests de `DashboardPeriodoTest` pasaron al 100% (151 aserciones).
    - Desplegado y sincronizado con coincidencia exacta de SHA-256 en **Local**, **AWS EC2** y **cPanel**.

- **Estilización Blanca y Gráfico de Estado de Bloqueo en Dashboard del Periodo (2026-10-24, desplegado en Local, EC2 y cPanel):**
  - **Limpieza visual y fondos blancos**:
    - Se eliminaron los fondos grises (`bg-light`, `bg-light-subtle`) en [`resources/views/contenido/paginas/escuelas/periodos/resumen-dashboard-periodo.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/escuelas/periodos/resumen-dashboard-periodo.blade.php):
      - Cajas de "Pulso académico" (`bg-white border rounded-2`).
      - Cuerpo de los acordeones por sede (`bg-white`).
      - Las 5 tarjetas métricas por materia (`bg-white border rounded-2`).
      - Contenedor de la barra de resultados y criterios de notas (`bg-white border rounded-3 p-3`).
      - Contenedor expandible de gráficos y horarios de la sede (`bg-white border rounded-3 p-3`).
      - Cuadros de motivos en "Puntos de atención" (`bg-white border rounded-2`).
  - **Nuevo Gráfico Interactivo de Estado de Bloqueo**:
    - Se adaptó la fila de gráficos en una cuadrícula simétrica de 4 columnas (`col-12 col-sm-6 col-xl-3`).
    - Se integró el gráfico tipo Donut de **Estado de bloqueo** (`#grafico-bloqueo-{sedeId}-{materiaId}`):
      - Serie: `[No bloqueadas, Bloqueadas]`.
      - Paleta de colores consistente: `#28c76f` (verde para matrículas activas/no bloqueadas) y `#ea5455` (rojo para bloqueadas).
      - Leyenda inferior y porcentaje/conteo visible.
    - El controlador ApexCharts en [`resources/views/contenido/paginas/escuelas/periodos/dashboard-periodo.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/escuelas/periodos/dashboard-periodo.blade.php) renderiza reactivamente al expandir cada materia/sede.
  - **Validación y Despliegue**:
    - Las 24 pruebas de [`tests/Feature/DashboardPeriodoTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/tests/Feature/DashboardPeriodoTest.php) pasaron al 100% (151 aserciones).
    - Renderizado completo verificado en EC2 para los periodos 5 y 34 del tenant `crecer`.
    - Desplegado y verificado con sincronización exacta de SHA-256 en **Local**, **AWS EC2** y **cPanel**.

- **Diferenciación por Sede y Detalle por Materia en Dashboard del Periodo (2026-10-24, desplegado en Local, EC2 y cPanel):**
  - **Servicio [`app/Services/ResumenPeriodoService.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Services/ResumenPeriodoService.php)**:
    - Se incorporó la agrupación por sede habilitada en el periodo (a partir de los horarios de aulas y matrículas activas).
    - Para cada sede habilitada, se calcularon métricas consolidadas: total matriculados, aprobados (o cumplirían hoy), van a perder (reprobados o en riesgo hoy), bloqueados y sin evaluar.
    - Dentro de cada sede, se estructuró el desglose detallado para cada materia dictada en esa sede: número de matriculados, aprobados, bloqueados, van a perder, sin evaluar, promedio de notas, porcentaje de asistencia, evaluaciones calificadas y horarios de la sede.
    - Se mantuvo retrocompatibilidad completa conservando la colección `$dashboard['materias']` intacta.
  - **Vistas Blade [`dashboard-periodo.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/escuelas/periodos/dashboard-periodo.blade.php) y [`resumen-dashboard-periodo.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/escuelas/periodos/resumen-dashboard-periodo.blade.php)**:
    - Se rediseñó la sección central con un **Acordeón principal por Sede** (`#acordeon-sedes-periodo`), ordenando las sedes con estudiantes al inicio.
    - El encabezado de cada sede presenta badges de resumen: Matriculados, Aprobados/Cumplirían hoy, Van a perder/En riesgo, Bloqueados y Sin evaluar.
    - Dentro de cada sede, **cada materia ocupa todo el ancho** (`w-100`) en una tarjeta estilizada que presenta las 5 métricas clave en cajas destacadas, seguidas de una barra de progreso tricolor (Aprobados en verde, Van a perder en rojo, Sin evaluar en amarillo) y criterios académicos.
    - Se añadió sección colapsable con desglose de horarios y gráficos interactivos de ApexCharts específicos por sede-materia.
    - Se conservaron las acciones de cierre/reapertura y los modales de exportación Excel por sede (`informe-materia-{id}`).
  - **Validación y Despliegue**:
    - Laravel Pint y `php -l` ejecutados exitosamente.
    - Desplegado y verificado con coincidencia exacta de SHA-256 en **Local**, **AWS EC2** y **cPanel**.
    - 24 pruebas de `DashboardPeriodoTest` pasaron en verde (151 aserciones).


- **Rediseño del Listado de Alumnos por Periodo Académico (2026-10-24, desplegado en Local, EC2 y cPanel):**
  - **Componente Livewire [`app/Livewire/Periodo/ListadoAlumnosPeriodo.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Periodo/ListadoAlumnosPeriodo.php)**:
    - Se optimizó la consulta Eloquent con eager loading profundo: `tipoUsuario`, `sede:id,nombre`, y `matriculas` (filtradas por periodo activo, cargando `sede:id,nombre`, `horarioMateriaPeriodo.materiaPeriodo.materia:id,nombre`, y `horarioMateriaPeriodo.horarioBase.aula.sede:id,nombre`).
    - Se añadió búsqueda reactiva por texto debounced (`$search`) compatible con PostgreSQL (`LOWER(CONCAT_WS(...))`, cédula y email).
    - Se pasaron explícitamente `$materiasPeriodo` y `$sedes` a la vista para máxima robustez en cualquier contexto de renderizado.
  - **Vista Blade [`resources/views/livewire/periodo/listado-alumnos-periodo.blade.php`](file:///Users/m/Desktop/REDIL-CLOUD/resources/views/livewire/periodo/listado-alumnos-periodo.blade.php)**:
    - Se rediseñó la tarjeta de alumno cambiando la cuadrícula a `col-12 col-md-6 col-lg-4` (3 tarjetas por fila en escritorio).
    - Se eliminó el avatar desalineado con margen negativo (`mt-n5`) y se implementó un encabezado horizontal estilizado con avatar circular (foto o iniciales), nombre completo truncado de forma segura, tipo de identificación, cédula, edad y menú dropdown.
    - Se añadió un panel destacado de sedes: **Sede Alumno** (`bg-label-primary`) y **Sede Matrícula** (`bg-label-info`).
    - Se añadió un bloque por cada matrícula con **Materia**, badge de estado (**Activo** / **Bloqueado**), **Aula** asignada y **Horario** detallado con día y rango de horas.
    - Se integró pie de tarjeta de contacto con correo electrónico y enlace directo a **WhatsApp**.
    - Se añadió buscador rápido superior, indicadores de carga (`wire:loading`) y tags dinámicos de filtros activos.
  - **Despliegue y Validación:**
    - Código validado con Laravel Pint y `php -l`.
    - Desplegado y verificado con coincidencia exacta de SHA-256 en **Local**, **AWS EC2** (`/var/www/html/redil-cloud`) y **cPanel** (`/home/redil2024/public_html`).
    - Prueba de renderizado ejecutada con `Livewire::test()` en EC2 para el tenant `crecer` con resultado 100% exitoso.


- **Migración Vision→crecer aplicada y verificada (2026-10-21):**
  - Ambas pausas fueron confirmadas por el responsable. Tras renovar conciliación, respaldo/copia y ensayo con reversión, se aplicó exclusivamente en crecer; se conservaron las cuentas actuales, incluida202 como ensayo separado, claves, roles/permisos existentes y referencias.
  - Se confirmó el commit y se reabrió crecer con loginHTTPS200. Migracion no recibió escrituras del lote. La autorización quedó archivada/desactivada y el lote no debe reejecutarse. Quedan pruebas manuales funcionales; gráfico, crecimiento y escuelas siguen diferidos.
  - Procedimiento, cantidades, respaldo y evidencias privados en `migracion-crecer/agenteMigracionCrecer.md` §116 y `migracion-crecer/operaciones/aplicacion-crecer-20261021-v2/resultado-final.json`. Carpeta ignorada porGit: no publicar sus datos ni reutilizar el permiso de esta ventana.


- **Integración Git y despliegue controlado en EC2 (2026-10-13)**:
  - `main` de GitHub y EC2 quedaron en `526a07e3`. Se creó la rama de integración `codex/integracion-ec2-20261013`, se pusheó a GitHub, se fusionó por `--ff-only` a `main`, y se desplegó en EC2 (`i-0a846e8fb50d9a003`) mediante fast-forward limpio sin conflictos.
  - Se corrigió error de sintaxis preexistente en [`app/Livewire/Actividades/CategoriasActividad.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Actividades/CategoriasActividad.php) (código huérfano fuera de la clase al final del archivo).
  - Se incluyeron mejoras en middleware [`app/Http/Middleware/VerificarUsuario.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Http/Middleware/VerificarUsuario.php) para validar autogestión de perfil y relaciones de parientes/acudientes.
  - Se integraron correcciones y mejoras en dependencias de campos y validación de formularios en [`app/Livewire/FormulariosParaUsuarios/GestionarSeccionesYCampos.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/FormulariosParaUsuarios/GestionarSeccionesYCampos.php), [`app/Livewire/Usuarios/Formularios/ValidarFormulario.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Livewire/Usuarios/Formularios/ValidarFormulario.php), y sus vistas Blade asociadas.
  - Se añadió comando [`app/Console/Commands/AsignarPermisosSuperAdminCommand.php`](file:///Users/m/Desktop/REDIL-CLOUD/app/Console/Commands/AsignarPermisosSuperAdminCommand.php).
  - Se respetaron rigurosamente las reglas de oro de `agenteAwsGit.md`: `PermisoSeeder.php` de EC2 se mantuvo 100% intacto con sus roles y permisos personalizados de producción; no se tocaron datos ni se ejecutaron migraciones/seeders destructivos en EC2.
  - Se ejecutó `php artisan view:clear` en EC2 con éxito.
  - `main` de GitHub y EC2 quedaron en `3ee18c571f`. Primero se publicó/aplicó la rama de esquema aditivo `2c2561bdb1`; después se integró el lote funcional `codex/integracion-ec2-20261006`. La guía `agenteAwsGit.md` quedó actualizada.
  - Solo en el tenant `crecer` se ejecutaron tres migraciones nuevas: cuatro columnas en `campo_seccion_formulario_usuario` y seis tablas de MegaInforme. Antes se creó y validó un respaldo PostgreSQL del esquema `crecer_2025` en `/home/ubuntu/redil-deploy-backups/crecer-20261006-170418.dump` (SHA-256 `94f02b39c5a87b72c56ae5d7cec74c227ee78adcc30f15ea65b4e3dc81d96170`). Una nueva simulación informó `Nothing to migrate`.
  - Se ejecutó **únicamente** `AgregarPermisosConfiguracionSeeder` para añadir seis permisos de configuración y asignarlos al rol existente `Super Administrador`. No se ejecutaron `UserSeeder`, `PermisoSeeder`, `TenantDatabaseSeeder` ni seeders generales. Antes/después: usuarios 124/124, permisos 483/489, asignaciones de rol 3564/3570. El `PermisoSeeder.php` personalizado de EC2 conservó su checksum `7a41be1d84343539c4729feb09044f652372e02c62566441ebca6185ea2f6962`.
  - Se verificaron el arranque de rutas, la compilación de vistas, la actualización suave de workers y HTTP 200 en `/login`. Los archivos propios de `storage/` en EC2 no se descartaron. La suite PHP completa local tuvo dos errores preexistentes del fixture SQLite de `EntityIntegrationTest` (tabla `entidades_relacionadas` ausente); las pruebas focalizadas y la prueba del seeder pasaron. Queda pendiente una comprobación funcional autenticada por el responsable de la iglesia.

- **Filtro de Rango de Fechas en Historial de Pagos de Taquilla y Corrección en Exportación (Septiembre 2026, desplegado en Git, EC2 y cPanel)**:
  - **Filtro por Rango de Fechas con Flatpickr + Alpine.js**:
    - En [`app/Livewire/Taquilla/HistorialTransacciones.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/HistorialTransacciones.php), se actualizó la propiedad `$fecha` para interpretar rangos de fechas (delimitados por `' to '` o `' a '`), manteniendo soporte de fecha individual y reseteo vacío. Inicializado por defecto en la fecha actual (`today()->toDateString()`).
    - En [`resources/views/livewire/taquilla/historial-transacciones.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/livewire/taquilla/historial-transacciones.blade.php), se reemplazó el input de fecha estático por un componente reactivo Flatpickr (`mode: 'range'`) encapsulado en Alpine.js con `wire:ignore`, formato amigable `d/m/Y`, botón de limpieza rápida `[X]` y botón de restablecimiento a "Hoy".
    - Tanto el Dashboard de Taquilla ([`dashboard.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/taquillas/dashboard.blade.php)) como el Historial del Cajero ([`historial.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/taquillas/historial.blade.php)) se benefician automáticamente de esta reactividad al consumir este mismo componente Livewire.
    - Se eliminó el script residual de Flatpickr jQuery en [`historial.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/taquillas/historial.blade.php).
  - **Soporte en Exportación Excel de Transacciones de Caja**:
    - En [`app/Exports/HistorialTransaccionesCajaExport.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Exports/HistorialTransaccionesCajaExport.php), se adaptó la consulta de exportación para filtrar por rango de fechas (`startOfDay()` a `endOfDay()`) cuando se recibe un rango.
  - **Corrección de Excepción en `InformePagosExport.php`**:
    - En [`app/Exports/InformePagosExport.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Exports/InformePagosExport.php), se resolvió el error fatal `Attempt to read property "user" on null` al exportar puntos de pago, aplicando navegación segura (`$compra->user?->...`) con fallback a `$compra->nombre_completo_comprador` y `$compra->identificacion_comprador` para transacciones de invitados o compradores no registrados en `users`.
  - **Despliegue y Sincronización Multi-Entorno**:
    - **Git (GitHub)**: Commit `9cd9a6f0ca` pusheado exitosamente a la rama `main`.
    - **Servidor EC2 (`i-0a846e8fb50d9a003`)**: Sincronizado vía `git pull origin main` y cachés optimizadas con `php artisan optimize:clear`.
    - **Servidor cPanel (`redil.ubicalo.com`)**: Desplegado por SFTP con respaldo preventivo en `/home/redil2024/redil-releases/taquillas-fechas-20260929204104` y validación de integridad SHA-256 para todos los 5 archivos.

  - **Entrega SFTP Asistida**: Lote de 10 archivos sincronizado con reemplazo atómico y comprobación SHA-256 completada al 100%. Respaldo privado remoto creado en `/home/redil2024/redil-releases/rueda-vida-gestion-20260929152416` con manifiesto `manifest.json`. Sin migraciones pendientes de base de datos ni comandos remotos ejecutados.
  - **Panel de Gestión Livewire (`GestionarRuedaDeLaVida.php` y `gestionar-rueda-de-la-vida.blade.php`)**:
    - Se creó un módulo administrativo interactivo para que administradores de la iglesia configuren áreas (`SeccionRv`) y hábitos (`CampoSeccionRv`) sin requerir acceso ni modificaciones directas en la base de datos.
    - Soporte completo para crear, editar, eliminar y reordenar áreas evaluables de hábitos (tipo `contador`), asignar íconos Tabler, paletas de colores y promedios mínimos requeridos.
    - Soporte para crear, editar, eliminar y reordenar hábitos fijos o abiertos (donde el usuario redacta su hábito personalizado) y definir su color para la serie polar de ApexCharts.
    - Pestaña de configuración global para editar parámetros de `ConfiguracionRv` (`max_metas`, `max_habitos_por_meta`, `periodicidad` en días para avances, nombre general y labels).
    - Integrado con modales Bootstrap 5, SweetAlert2 (`Swal.fire` y eventos `$this->dispatch('msn', ...)`).
  - **Ruta y Acceso Administrativo**:
    - Registrada ruta `GET /rueda-vida/gestionar` (`ruedaDeLaVida.gestionar`) y vista `resources/views/contenido/paginas/rueda-de-la-vida/gestionar.blade.php`.
    - Enlace añadido en el dashboard de configuraciones (`ConfiguracionController@index`) y botón directo en el historial (`historial.blade.php`) para usuarios administradores.
  - **Optimizaciones de Rendimiento y Limpieza de Código**:
    - En `RuedaDeLaVidaController::resumen()`, se eliminaron consultas a modelos legados (`Metas::get()` y `HabitosRv::get()`) y se implementó el precálculo de promedios por sección en una sola consulta SQL agregada, eliminando consultas N+1 en `resumen.blade.php`.
    - En `RuedaDeLaVidaController::crear()`, se blindó la persistencia de la rueda, campos y metas dentro de `DB::transaction()`, asegurando atomicidad y recálculo consistente del promedio general.
    - En `SeccionRv.php` y `CampoSeccionRv.php`, se definieron explícitamente las claves foráneas `seccion_rv_id` y orden predeterminado en las relaciones Eloquent.
  - **Actualización Documental Integral**:
    - Actualizados `.agent/workflows/agenteRuedaVida.md` y `_docs_agente/modulos/rueda_de_la_vida.md` incorporando la arquitectura activa v2/v3, el submódulo de avances periódicos de hábitos (`AvanceHabitoRv`), el panel Livewire y las convenciones correctas de inputs.


  - `CalificacionGrillaAlumnos` incorpora búsqueda reactiva con debounce de 300 ms sobre la colección ya cargada. Busca por nombres, apellidos, identificación y correo, ignora mayúsculas/tildes y admite palabras en cualquier orden; no repite la consulta académica ni altera la colección de notas.
  - La vista `calificacion-grilla-alumnos.blade.php` presenta barra de búsqueda con limpieza/carga, contadores, escala configurada, estados vacíos diferenciados, encabezado y columna de alumno fijos, datos identificativos, estados de bloqueo/traslado y celdas de nota más legibles. Se conservó `wire:model.live.debounce.500ms` y el método original de guardado automático.
  - Prueba focalizada: 1 prueba / 6 aserciones; compilación y render Blade correctos. Pint focalizado correcto; Pint global continúa bloqueado por el error ajeno en `app/Livewire/Actividades/CategoriasActividad.php:550`.
  - Componente y vista publicados y verificados por SHA-256. Respaldo privado: `/home/redil2024/redil-releases/calificacion-grilla-buscador-20260929-a00cf8a7`. Sin comandos remotos, migraciones ni compilación frontend. El `User.php` remoto tiene accessors adicionales de foto/WhatsApp frente a la copia local; se inspeccionó que conserva los campos y métodos requeridos y no fue modificado.

- **Gestión docente de ítems: acordeones por corte (2026-09-29, publicado por SFTP)**:
  - Ajuste exclusivamente visual en `resources/views/livewire/escuelas/gestion-items-corte-materia-periodo.blade.php`, componente incluido por `maestros/gestion-items.blade.php`. Cada corte tiene un acordeón separado con cantidad de ítems, porcentaje del corte y suma de porcentajes; el primer corte inicia abierto y los demás cerrados.
  - Se agregaron claves estables para cortes e ítems y `wire:ignore.self` en los elementos controlados por Bootstrap. Se conservaron sin cambios los formularios, modales, validaciones y acciones de crear, editar y eliminar.
  - Compilación Blade correcta y render verificado con dos cortes separados. Una vista publicada y comprobada por SHA-256; respaldo privado `/home/redil2024/redil-releases/maestros-items-acordeones-20260929-aa132287`. Sin comandos remotos, migraciones ni compilación frontend.

- **Modelo de calificación: acordeones por corte (2026-09-29, publicado por SFTP)**:
  - Ajuste exclusivamente visual en `resources/views/livewire/escuelas/gestion-item-plantillas.blade.php`, componente incluido por `gestionar-modelo-materia.blade.php`. Agrupa las tarjetas por corte, ordena los cortes según su orden configurado y muestra nombre/cantidad de ítems. Primer corte abierto; los demás pueden abrirse independientemente.
  - Claves estables por corte e ítem y `wire:ignore.self` en controles/paneles para conservar el estado de Bootstrap mientras Livewire actualiza su contenido. Formularios, métodos, acciones de edición/eliminación y scripts existentes intactos.
  - Verificada compilación Blade sin errores y render con dos cortes/tres ítems, orden y estado vacío. No se crearon pruebas para este ajuste reversible de presentación; pendiente revisión visual en tenant autenticado.
  - Una vista publicada y comprobada por SHA-256, con respaldo privado `/home/redil2024/redil-releases/modelo-acordeones-20260929-08048a14`. Copia remota previa y clase Livewire coincidentes con las locales; sin comandos remotos, migraciones ni compilación frontend. Documentación interna conservada localmente.

- **Ampliación del dashboard: acordeones, cierre e informes (2026-09-28, código publicado por SFTP)**:
  - Acordeones por materia con gráficos de resultados, género y asistencia. Cierre en segundo plano y reapertura con confirmación, únicamente mientras el periodo esté abierto; conserva las notas y asistencias originales al reabrir.
  - Excel mediante modal de sede cuando periodo y materia están cerrados: una hoja por horario con nota acumulada y asistencias finales, resultado y datos del alumno. Filtra por sede del aula, deduplica matrículas, conserva valores numéricos y evita fórmulas en cadenas.
  - Cálculo individual corregido para no multiplicar resultados por matrículas repetidas y utilizar agrupación compatible con PostgreSQL; valida configuraciones y horarios ambiguos. Reabrir no revierte efectos de aprobación históricos.
  - Verificación: 25 pruebas / 153 aserciones y Pint focalizado correcto. Persiste el error ajeno de Pint global en `CategoriasActividad.php:550`. Assets y dependencias comprobados por SFTP, sin ejecutar comandos remotos.
  - Publicados y verificados por SHA-256 los 12 archivos de aplicación del lote. Respaldo privado: `/home/redil2024/redil-releases/periodos-acordeones-20260928-5c96af4f`. Sin caché de rutas remota; sin migraciones, compilaciones ni comandos remotos. Documentación interna y pruebas conservadas localmente.
  - Pendiente confirmar worker de la cola predeterminada, actualización de su código y revisión visual autenticada. El cron documentado de `admin-security` no procesa estos cierres. No se ejecutó ningún cierre sobre datos reales ni se procesaron trabajos pendientes ajenos.

- **Dashboard académico por periodo (2026-09-28, publicado por SFTP)**:
  - Acceso «Dashboard del periodo» en las opciones de gestión, sin permiso nuevo. Ruta `periodo.dashboard`, controlador `DashboardPeriodoController`, servicio de lectura `ResumenPeriodoService` y vistas en la carpeta de periodos.
  - Estudiantes únicos y matrículas vigentes; género y resultados generales, por nivel y materia; notas ponderadas, porcentaje/promedio de asistencia, avance de calificación, bloqueos y motivos de riesgo.
  - Proyección en periodos abiertos; resultados almacenados en periodos o materias cerrados. Configuración incompleta y resultados ausentes quedan sin evaluar. No escribe datos académicos ni modifica el cierre existente.
  - Verificación: 14 pruebas / 79 aserciones (dashboard y regresión de bloqueo al cerrar); PHP y formato de archivos nuevos correctos. Pint global sigue impedido por el error previo de `CategoriasActividad.php:550`.
  - El responsable amplió expresamente la autorización SFTP a todos los módulos y archivos elegibles de cada implementación. Actualizados `ARCHITECTURE.md` sección 10.1, `base-desarrollo/SKILL.md` sección 7.2 y `acciones del agente.md`; se conservan exclusiones, identidad SSH conocida, respaldos y protección de cambios ajenos.
  - Publicados y verificados por SHA-256 seis archivos: `app/Services/ResumenPeriodoService.php`, `app/Http/Controllers/DashboardPeriodoController.php`, las vistas `dashboard-periodo.blade.php` y `resumen-dashboard-periodo.blade.php`, `routes/app.php` y `gestionar-periodos.blade.php`. Los dos archivos reemplazados coincidían con las referencias locales anteriores; los modelos dependientes coincidían con el servidor.
  - Respaldo y manifiestos privados: `/home/redil2024/redil-releases/periodos-dashboard-20260928-74d82984`. Sin caché de rutas remota y sin comandos remotos, migraciones ni compilaciones. Documentación interna y pruebas no se subieron. Pendiente revisión visual autenticada en tenant real.

- **Corrección de correo administrativo en cPanel (2026-09-28)**:
  - Detectados códigos encolados sin worker activo. Aplicados y verificados config/queue.php, CodigoAdminMail.php y la vista de login; cron dedicado cada minuto con flock para admin_security/admin-security. Primer ciclo correcto, conexión/autenticación SMTP correcta; recepción real pendiente del usuario.
  - Respaldo de tres archivos y cron en /home/redil2024/redil-central-releases/mail-fix-0Kab2W. Sin migraciones, seeders, cambios de cuentas ni procesamiento de los 25 trabajos de default. Accesos iniciales/provisioning requieren workers propios; esta corrección no acredita su funcionamiento.
  - Suite local: 22 pruebas / 93 aserciones y Pint focalizado correcto; Pint --dirty sigue bloqueado por CategoriasActividad.php:550, ajeno al alcance. WI-017 continúa abierto.
  - Los tres archivos remotos revisados antes del ajuste coincidían con el paquete previo. Esto no verifica la aplicación completa del paquete ni su migración.

- **Registro histórico: entrega SFTP del lote AdminGlobal, preparada sin activar en esa etapa (2026-09-28)**:
  - Por solicitud del responsable se inspeccionó cPanel con SFTP y clave SSH conocida, sin ejecutar PHP/Artisan remoto ni consultar BD. Se subió y verificó el paquete privado /home/redil2024/redil-central-releases/20260928-0Kab2W/central-admin.tar.gz: 44 archivos, respaldo previo y aplicador manual con comprobación de hashes y mantenimiento obligatorio. SHA-256: 1077f838b4e6e11f6a276e8fe4d117823e735a1e1e339b3931a312d3f8891efa.
  - Cero archivos activos modificados. routes/web.php y .env excluidos; UserSeeder/TenantDatabaseSeeder intactos. El paquete conserva tres permisos de gamificación presentes solo en el PermisoSeeder remoto mediante una variante de despliegue; no sustituirla después con la copia local sin reconciliar esas diferencias.
  - Rutas pendientes manuales: activar-cuenta, admin/invitaciones, admin/login-predeterminado; admin/planes ya existe. Ajustar orden del middleware administrativo. Aplicación requiere respaldo central, pausa coordinada de workers/scheduler, mantenimiento, aplicación del lote, migración central específica y limpieza selectiva de cachés. No confundir subida del paquete con despliegue completado ni con comprobación PostgreSQL/SMTP.

- **Gestión de planes y tema visual del panel central**:
  - Reutilizada GestionarPlanes en /admin/planes para crear, editar y activar/inactivar; validación central de slug, límite positivo o ilimitado, ID bloqueado y autorización por acción. Inactivar no suspende ni desasigna iglesias. La vista no ofrece eliminación destructiva.
  - Tema compartido exclusivo de layouts.centralApp: blanco, negro, turquesa/menta, puntos decorativos, botones redondeados y navegación responsive. Login central en dos columnas. No se modificó la marca de los tenants ni los seeders.
  - Estilos en layouts/sections/central-styles.blade.php sin entrada Vite nueva. Sin migraciones. Pendiente revisión visual en servidor tras sincronización; la referencia se interpretó como estilo, no se insertó la captura como fondo.
  - Verificación local ampliada: 21 pruebas / 84 aserciones correctas en AdminGlobalSecurityTest; formato de PHP de este cambio correcto. Persiste error de sintaxis ajeno en CategoriasActividad.php:550 que impide formato global limpio.

- **WI-017 — AdminGlobal: alta por invitación y separación de seeders (en verificación)**:
  - Se implementó un recorrido específico para el formulario: invitación vinculada a pago/correo/plan, tarea en cola central y NuevoTenantSeeder de cuatro cuentas. UserSeeder y TenantDatabaseSeeder no fueron sustituidos; los tenants sin onboarding_version=1 conservan el pipeline anterior.
  - Se agregaron controles de licencia/suspensión, autorización persistente Livewire, código de correo previo al acceso administrativo y accesos iniciales individuales sin contraseñas compartidas.
  - Documentación operativa: .agent/workflows/agenteAdminGlobal.md y knowledge/delivery/DESPLIEGUEREDILCLOUD.md. Pruebas focalizadas iniciales: 15 pruebas / 57 aserciones en memoria. Pendientes PostgreSQL, correo real, UI y seeding integral. Sin migraciones ejecutadas en servidores ni despliegue.

- **Optimización de Rendimiento en Lectura de Código QR y Duración de Modal en Asistencias (Septiembre 2026)**:
  - **Aceleración Hardware de Escaneo QR (`qr-scanner.blade.php` y `qr-asistencias.blade.php`)**: Se habilitó la aceleración nativa por hardware con `useBarCodeDetectorIfSupported: true` en `Html5Qrcode`, aumentando los fotogramas a `fps: 20` y transformando el `qrbox` a un cálculo responsivo (80% del visor) en lugar de un cuadro rígido de 250px, eliminando la latencia en la captura visual y el encuadre.
  - **Feedback Inmediato de Escaneo**: Se agregó vibración háptica (`navigator.vibrate`) y un overlay visual interactivo ("Procesando código QR...") que se activa en milisegundos tras la detección para evitar la percepción de pantalla congelada durante el viaje al servidor.
  - **Ampliación de Tiempo en Modal de Confirmación**: Se aumentó la permanencia de la alerta SweetAlert de confirmación de registro y asistencia previa a un mínimo de 4 segundos (`timer: 4000`, antes 2 segundos / 1500 ms) con barra de progreso reactiva.
  - **Optimización de Backend en Asistencias (`AsistenciasActividad.php` y `QrAsistencias.php`)**:
    - Se optimizó la verificación de asistencia previa evaluando instantáneamente en memoria (`$asistenciasRegistradasHoy`) en O(1) antes de consultar la BD.
    - Se sustituyeron las consultas `whereDate` (que forzaban un `CAST` de columna en PostgreSQL) por igualdad directa `'fecha', Carbon::today()->toDateString()`.
    - Se precargaron en `mount()` los elementos de formulario con `visible_asistencia` y se unificó el conteo de asistencias a una sola consulta.
    - Se implementó paginación (`WithPagination`, 25 registros por página) en `AsistenciasActividad.php` y controles de paginación en `asistencias-actividad.blade.php`, evitando la sobrecarga de hidratar cientos de modelos y diffing de miles de nodos DOM en cada escaneo QR.

- **Resolución de Errores de Sistema Reportados (Septiembre 2026)**:
  - **Error 1 (`UserPolicy::modificarUsuarioPolitica`)**: Se ajustó la firma a `?FormularioUsuario $formulario = null` y se aplicó null-safe en `$formulario?->tipo?->es_formulario_exterior` en [`app/Policies/UserPolicy.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Policies/UserPolicy.php), evitando el fallo por `TypeError` cuando se accede a `/usuario/0/5/informacion-congregacional` sin formulario asignado para la edad.
  - **Error 6 (Unique violation `grupos_pkey` en PostgreSQL)**: Se añadió la sincronización de la secuencia `grupos_id_seq` tras la inserción manual en [`database/seeders/GruposYMiembrosSeeder.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/database/seeders/GruposYMiembrosSeeder.php) y se creó la migración tenant `2026_09_15_000001_sync_grupos_id_sequence.php` para restablecer el apuntador de la secuencia al ID máximo en las bases de datos tenant.
  - **Error 7 (Formulario de Actualización de Temas)**: En [`app/Http/Controllers/TemaController.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Http/Controllers/TemaController.php) se modificó el método `update()` para redirigir a `route('tema.lista')` con mensaje de confirmación, y en [`resources/views/contenido/paginas/temas/actualizar-tema.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/temas/actualizar-tema.blade.php) se agregó el botón "Volver" con estilo `rounded-pill btn-outline-secondary`.
  - **Error 8 (`Attempt to read property "nombre" on null` en Reportes de Grupo)**: En [`resources/views/contenido/paginas/reportes-grupo/listar.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/reportes-grupo/listar.blade.php), se implementó el operador null-safe `{{ $reporte->grupo?->nombre ?? 'Sin grupo' }}` y validación previa antes de `estaDentroDelRango()`, garantizando protección ante grupos inexistentes o nulos (sin `withTrashed` ya que `Grupo` no utiliza el trait `SoftDeletes`).
  - **Error 9 (`VerificarReunion::handle()` retorno nulo)**: Se corrigió [`app/Http/Middleware/VerificarReunion.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Http/Middleware/VerificarReunion.php) para retornar `return $next($request);` si `$validado` es verdadero o `return redirect()->route('pagina-no-encontrada');` si no cumple.
  - **Error 12 (`Call to undefined relationship [actividadCategoria]`)**: Se eliminó la relación inexistente en el eager loading de [`app/Exports/InformeComprasExport.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Exports/InformeComprasExport.php) (que ya cargaba `categoriaActividad`) y se implementó el método alias `actividadCategoria(): BelongsTo` en [`app/Models/Inscripcion.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Models/Inscripcion.php) para compatibilidad total.
  - **Error 13 (`Attempt to read property "nombre" on null` en Listado de Reuniones)**: En [`resources/views/contenido/paginas/reuniones/listar.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/reuniones/listar.blade.php), se reemplazó el acceso directo por el operador null-safe `{{ $reunion->sede?->nombre ?? 'Sin sede' }}` en la línea 303.
  - **Error 14 (`Attempt to read property "nombre" on null` en Gestión de Puntos de Pago)**: En [`resources/views/livewire/puntos-de-pago/gestionar-puntos-de-pago.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/livewire/puntos-de-pago/gestionar-puntos-de-pago.blade.php), se aplicó el operador null-safe `{{ $puntoDePago->sede?->nombre ?? 'Sin sede asignada' }}` en la línea 189, evitando el crash si un punto de pago tiene su sede nula o no asociada.

- **Estándar de Integridad Absoluta de Código y Directriz Anti-Truncamiento (Septiembre 2026)**:
  - **Inclusión en Documentación y Protocolos**: Se incorporó formalmente la directriz de prohibición de marcadores de posición (`/* ... */`, `// ... resto del código ...`, etc.) en [`ARCHITECTURE.md`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/ARCHITECTURE.md) (Sección 11), [`.agent/skills/base-desarrollo/SKILL.md`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/.agent/skills/base-desarrollo/SKILL.md) (Sección 2) y [`acciones del agente.md`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/acciones%20del%20agente.md) (Sección 4).
  - **Mandato**: Todo agente de IA o desarrollador tiene prohibido truncar o reemplazar lógica con comentarios resumen, debiendo siempre entregar código 100% completo, ejecutable y con preservación total de listeners y validaciones preexistentes.

- **Protección y Notificación de Punto de Pago o Sede Huérfana en Gestión de Cajas / Taquillas (Septiembre 2026)**:
  - **Resolución de `Attempt to read property "nombre" on null`**: En [`resources/views/livewire/puntos-de-pago/gestionar-taquillas.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/livewire/puntos-de-pago/gestionar-taquillas.blade.php), se agregaron validaciones condicionales para `$caja->puntoDePago` y `$caja->puntoDePago->sede`, evitando excepciones cuando una caja no tiene punto de pago asignado o cuando el punto o la sede fueron eliminados.
  - **Alertas Visuales y Badges**: Se incorporó un banner de advertencia en la tarjeta (`alert-warning`) indicando si falta el punto de pago o la sede, junto con textos destacados (`No asignado`, `Sin sede asignada`) y badge de `Eliminado` si el punto de pago está marcado como soft-deleted.
  - **Relación con Soft Deletes**: Se añadió `->withTrashed()` en la relación `puntoDePago()` de [`app/Models/Caja.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Models/Caja.php) para permitir resolver y visualizar nombres de puntos de pago que hayan sido dados de baja sin romper la vista.
  - **Restauración de Scripts SweetAlert2 y Filtros**: Se restablecieron los listeners `@this.on('notificacion')` y `@this.on('confirmarEliminacion')` con SweetAlert2, y la lógica de descarte de chips de filtros (`remove-tag-taquilla`), que tenían comentarios placeholder incompletos (`/* ... */`) de un commit anterior.

- **Filtro de Rango de Fechas en Historial de Modificaciones / Anulaciones de Taquilla (Septiembre 2026)**:
  - **Rango por Defecto (Mes en Curso)**: Se modificó [`app/Livewire/Taquilla/HistorialModificaciones.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Livewire/Taquilla/HistorialModificaciones.php) para reemplazar la fecha estática de un solo día por un rango (`$fechaInicio` y `$fechaFin`), inicializado por defecto en el mes en curso (`now()->startOfMonth()` y `now()->endOfMonth()`).
  - **Filtro Reactivo con Flatpickr + Alpine.js**: En [`resources/views/livewire/taquilla/historial-modificaciones.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/livewire/taquilla/historial-modificaciones.blade.php), se implementó un selector de rango Flatpickr (`mode: 'range'`) aislado con `wire:ignore` y Alpine.js, con formato visual amigable, botón rápido para volver al "Mes actual" y botón para limpiar fechas (`[x]`). Se agregó además un botón condicional "Limpiar filtros" para restablecer la vista.
  - **Soporte en Exportación Excel**: Se actualizó [`app/Exports/HistorialModificacionesExport.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Exports/HistorialModificacionesExport.php) para filtrar la consulta respetando el rango de fechas (`fechaInicio` y `fechaFin`), manteniendo compatibilidad retroactiva.
  - **Limpieza de Scripts Obsoletos**: En [`resources/views/contenido/paginas/taquillas/historial-modificaciones.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/taquillas/historial-modificaciones.blade.php), se eliminó la inicialización jQuery de Flatpickr de fecha única que colisionaba con el nuevo comportamiento reactivo.

- **Descarga de Código QR en PDF para Invitados de Actividades (Septiembre 2026)**:
  - **Generación en PDF**: Se modificó `descargarQrInvitado()` en [`app/Livewire/Actividades/GestionarInvitados.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Livewire/Actividades/GestionarInvitados.php) para generar y descargar un documento PDF (`qr-invitado-{slug}-{id}.pdf`) en lugar de enviar un PNG malformado en Base64.
  - **Reutilización de Ticket Oficial**: Utiliza `_generarPdfParaInscripcion()` cargando la vista oficial [`inscripcion-ticket.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/actividades/inscripcion-ticket.blade.php) con el código QR compatible con el lector de asistencias de actividades (`verificar_asistencia_inscripcion_usuario`).
  - **Mejora UI en Blade**: En [`gestionar-invitados.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/livewire/actividades/gestionar-invitados.blade.php), se actualizó el botón a "Descargar QR (PDF)" con estados de carga reactivos (`wire:loading`).
  - **Protección Anti-Pegar**: Se integraron validaciones en inputs de correo de invitados para prevenir copiar/pegar en la confirmación.

- **Flexibilización de Grupo en Creación y Edición de Sedes (Septiembre 2026)**:
  - **Campo Opcional**: Se modificó [`app/Http/Controllers/SedeController.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/app/Http/Controllers/SedeController.php) en los métodos `crear` y `editar` para que `grupoId` sea `nullable` en lugar de `required`, asignando `null` de forma segura si no se envía un grupo.
  - **Vistas**: Se configuró `'obligatorio' => false` en el componente `Grupos.grupos-para-busqueda` dentro de [`nueva.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/sedes/nueva.blade.php) y [`modificar.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/sedes/modificar.blade.php).
  - **Migración Tenant**: Se creó la migración `2026_09_11_000001_make_grupo_id_nullable_in_sedes_table.php` para cambiar `grupo_id` a `nullable` en la tabla `sedes`.

- **Integración de Configuración de Branding en Footer (Septiembre 2026)**:
  - **Sincronización con Modelo `Configuracion`**: Se actualizó [`resources/views/layouts/sections/footer/footer.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/layouts/sections/footer/footer.blade.php) (y `layouts2` / `footer-front`) para cargar los datos de marca blanca y creador almacenados en la base de datos a través de `App\Models\Configuracion` y configurados en [`configuracion-general.blade.php`](file:///Users/macosxdarwin/Desktop/REDIL-CLOUD/resources/views/contenido/paginas/configuracion-general/configuracion-general.blade.php).
  - **Resolución Dinámica de Créditos y Versión**: Si la configuración tiene `nombre_creador` y `url_creador` (o `marca_blanca`), el enlace de autoría se personaliza automáticamente con los datos del tenant; de lo contrario, utiliza los valores predeterminados de la aplicación. Se incluyó además la visualización de la versión del sistema (`version_app` / `version`).

- **Rediseño UI en Dashboard de Clase de Maestros (Septiembre 2026)**:
  - **Tarjetas de Métricas KPI**: Se reemplazaron los badges comprimidos del encabezado por tarjetas tipo KPI responsivas (Total Matriculados, Hombres con porcentaje, Mujeres con porcentaje y Otros condicional) idénticas al estilo de `gestion-novedades.blade.php`, con iconos y colores temáticos (`bg-label-primary`, `bg-label-info`, `bg-label-danger`, `bg-label-secondary`).
  - **Menú Desplegable de Acciones (3 Puntos)**: Se sustituyeron los botones estáticos de "Perfil" y "Bloquear" por un menú `<ul>` desplegable estándar con icono de tres puntos verticales (`ti ti-dots-vertical`), mejorando la distribución de la grilla tanto en desktop como en dispositivos móviles, e incorporando confirmación con SweetAlert2 para la acción de bloqueo de matrícula.

- **Corrección de Relación en Categorías de Actividad (Septiembre 2026)**:
  - **Resolución de `RelationNotFoundException`**: Se corrigieron las relaciones `procesosRequisito` y `procesosCulminados` en `App\Models\ActividadCategoria`, eliminando la llamada inválida `->with('pivot.estadoPasoCrecimiento:id,nombre,color')` que intentaba invocar una relación `pivot()` inexistente sobre el modelo `PasoCrecimiento`. Los datos de la relación en el modelo pivote (`ActividadCategoriaProcesoRequisito` y `ActividadCategoriaProcesoCulminado`) se resuelven dinámicamente a través de sus métodos `estadoPasoCrecimiento()`.
- **Módulo de Novedades y Unificación de Avisos de Actividades (Septiembre 2026)**:
  - **Unificación de Avisos de Bloqueo**: Centralización en `perfil-actividad.blade.php` de todos los motivos de bloqueo (materias no aprobadas, pasos de crecimiento pendientes, tareas de consolidación o restricciones demográficas) tanto para escuelas como para actividades estándar.
  - **Botón Condicional "Registrar novedad"**: Se configuró para mostrarse exclusivamente cuando el usuario es rechazado/bloqueado en el perfil de la actividad, abriendo en una pestaña independiente (`target="_blank"`).
  - **Visibilidad en Catálogo (`proximas-actividades`)**: Ajuste en `ActividadController::proximas` para no ocultar actividades a usuarios autenticados con prerrequisitos pendientes, mostrando un badge de aviso para permitirles consultar los motivos y registrar su novedad.
  - **Formulario Público de Novedades**: Vista dedicada (`actividades.novedades.crear`) con precarga de datos personales, campo condicional de materia/escuela deseada para escuelas, selector dinámico de tipo de novedad, asunto y descripción con contador (máx 500 caracteres). Al registrarse la novedad, se muestra un SweetAlert indicando que será atendida en las próximas 24 horas y, al confirmarse, se redirige automáticamente al perfil de la actividad.
  - **Panel Administrativo Livewire (`GestionNovedades`)**: Ubicado en `Actividades > Novedades`, con filtros reactivos por estado (`no_revisado`, `iniciado`, `finalizado`), fechas, actividad y tipo de novedad. Se migró de una tabla rígida a un Grid de Cards responsive (inspirado en Consolidación), optimizado para dispositivos móviles y tablets con accesos directos a WhatsApp, cambio rápido de estado y botón Ver/Contestar destacado.
  - **Contestación con Envío de Email**: Modal administrativo que actualiza el estado y despacha un correo electrónico personalizado al feligrés utilizando `DefaultMail` con el template corporativo oficial de la iglesia (`resources/views/emails/default-mail.blade.php`).
  - **Gestión de Tipos de Novedad y Excel**: Modal para crear y activar/desactivar opciones de tipos de novedad, y exportación a Excel con `NovedadesExport`.
  - **Migraciones y Permisos Tenant**: Creación de migraciones para `tipos_novedad` y `novedades_actividad`, junto con el seeder `NovedadesPermisosSeeder` (`actividades.ver_novedades` y `actividades.gestionar_novedades`).
  - **Documentación Kaddo**: Documentación del dominio en `knowledge/tech/domains/actividades/current-state.md` y actualización en `_docs_agente/modulos/actividades.md`.
  - **Rediseño UI/UX en Gestión de Formularios**: Transformación completa de `formulario-actividad.blade.php` eliminando franjas de colores estridentes en bordes, reemplazando badges pesados por micro-pills discretos (`Obligatorio`, `Asistencia`, `Oculto`), chips sutiles para opciones de respuesta, botones de acción limpios y un formato diferenciado tipo banner para las secciones/encabezados.
  - **Corrección de Selección Única (`@case(5)`)**: Se corrigió `formulario.blade.php` en el checkout para incluir `@case(5)`, resolviendo el fallo donde los selectores de preguntas de selección única nunca se renderizaban.
  - **Restricción Estricta de Formatos de Archivo**: Restricción tanto en frontend (`accept`) como en backend (`uploadArchivoFormulario`) a estrictamente `.pdf` en documentos (rechazando `.doc`, `.docx`) y `.png, .jpeg, .jpg` en imágenes (rechazando `.webp` u otros).
  - **Validación de Archivos Obligatorios**: Corrección en `guardarFormulario` de `CarritoController` para reconocer el input hidden generado tras la subida asíncrona de Alpine.js, evitando falsos rechazos de campos requeridos.
  - **Persistencia de Respuestas Negativas ("No" / "0")**: Se reemplazó `empty($valor)` por comparación estricta en `AbonoCarrito.php` y `EscuelasCarrito.php` para no omitir respuestas con valor `"0"`.
  - **Módulo de Asistencias**: Resolución dinámica del texto de opciones legibles (`valor_texto`) en lugar de IDs numéricos en `AsistenciasActividad.php`.
  - **Corrección de Selección Múltiple (Checkboxes Reactivos)**: Se solucionó el fallo donde al marcar una opción en preguntas de selección múltiple (checkbox) se marcaban automáticamente todas las demás opciones de la pregunta. Se implementó la inicialización forzada de arrays de strings (`inicializarRespuestasMultiples`) en `mount()`, `cargarRespuestasExistentes()` y `render()` de `Carrito.php`, `AbonoCarrito.php` y `EscuelasCarrito.php`, junto con directivas `wire:key`, migración a `wire:model`, corrección del valor de opción en abonos y asignación de IDs únicos por elemento.
  - **Optimizaciones Livewire**: Asignación automática de orden (`max + 1`), reseteo de variables de modal y refresco de colección `opciones` en `FormularioActividad.php`.

- **Calendario de Actividades en Dashboard (Septiembre 2026)**:
  - **Componente Livewire Reactivo**: Creación de `App\Livewire\Dashboard\CalendarioActividades` (`calendario-actividades.blade.php`) integrando FullCalendar 6 con soporte de vistas Mes, Semana, Día y Lista.
  - **Permiso de Visualización**: Condicionado al permiso `dashboard.dashboard_mostrar_calendario` tanto en Blade como dentro de la autorización del componente Livewire.
  - **Elegibilidad y Categorías Seguras**: Carga únicamente las actividades permitidas para el usuario autenticado (`Actividad::filtrarActividadesPermitidas`) y extrae dinámicamente los tags/categorías asociadas a esas actividades para el panel de filtros, evitando mostrar categorías o eventos no autorizados.
  - **Filtro Estricto de Fechas de Evento**: El calendario compara únicamente con las fechas en que ocurre el evento (`fecha_inicio` y `fecha_finalizacion`), desacoplándose de las fechas de inscripción/oferta (`fecha_visualizacion` y `fecha_cierre`).
  - **Corrección de Vigencia y Actividades Públicas**: Se corrigió `ActividadController::_buildActividadesQuery` y `routes/app.php` para validar vigencia con `fecha_finalizacion >= hoy` en lugar de `fecha_cierre >= hoy` (que ocultaba actividades activas cuando su periodo de inscripción había vencido). Además, se habilitó el bypass directo para actividades con `totalmente_publica = true` en `Actividad::validarAccesoGlobal` y `validarUsuarioEnCategoria`.

- **Sistema Multiformato de Tickets para Iglesia Infantil (Septiembre 2026)**:
  - **4 Modelos Soportados**: Estándar (58 mm), Térmica POS (80 mm con doble talón y corte), Dymo LabelWriter 450 (etiquetas adhesivas/manilla 102×59mm con tipografía grande) y Formato Alargado (20 cm × 9 cm con ficha y pase oficial).
  - **Doble Hoja Obligatoria**: Todos los formatos imprimen 2 hojas independientes: Hoja 1 para el menor (gafete de salón con datos médicos) y Hoja 2 para el adulto responsable (ticket de custodia con QR de salida rápida), con `page-break-after: always`.
  - **Selector Interactivo**: Paso 5 de Check-in con selector visual y persistencia en `localStorage`. Menú contextual de reimpresión rápida en Lista del Turno y barra flotante en la vista del ticket con alternador de modelos y filtros de impresión.

  - **Asistencia Semanal del Periodo (`attendanceTrendChart`)**: Gráfico de líneas/área con ApexCharts en fila dedicada `col-12` que itera semana a semana cubriendo todo el rango del periodo académico, contrastando asistencias (presentes) e inasistencias (ausentes).
  - **Ranking de Calificaciones (Leaderboard Table)**: Tabla/lista estilizada con scroll vertical suave, badges de podio (#1, #2, #3), avatares, barras de progreso y notas promedio destacadas ordenadas de mayor a menor.
- **Escáner QR Continuo en Asistencias (Agosto 2026)**:
  - **Reanudación Automática (`resumeScanner`)**: Corrección de bug donde el visor se quedaba congelado en "Scanner paused" tras registrar asistencia. Ahora se reanuda de forma inmediata tras cerrarse la alerta.
  - **Feedback Visual (SweetAlert2)**: Se reparó el listener de `showAlert` que no disparaba la alerta de confirmación. Ahora muestra el nombre del participante/invitado tanto en registros exitosos como en alertas de asistencia previa ("¡Ya Registrado hoy!").
  - **Escaneo Continuo**: Se optimizó `qr-scanner.blade.php` para mantener la cámara abierta y permitir la lectura fluida y consecutiva de múltiples códigos QR sin recargar la página.
- **Corrección Paginador**: Se arregló el error `Class 'App\Http\Controllers\Paginator' not found` en `proximas-actividades.blade.php`.
- **Corrección Relación `Inscripcion` / `User`**: Se corrigió y aseguró que la relación en `User` y el alias en `Inscripcion` utilicen explícitamente `user_id` en lugar del campo legacy `asistente_id` para evitar errores SQLSTATE[42703] en el listado de alumnos del periodo (`/periodos/{periodo}/alumnos`).
- **Refactor Vista Actividad**: Se implementó diseño de acordeón y toggle de estado en `actualizar.blade.php`.
- **Lógica de Periodos**:
  - **Escuelas**: (En proceso) Visualización ER completada.
- **Actividades**: (En proceso) Visualización ER completada.
- **Puntos de Pago**: (Nuevo) Creación de flujo y visualización de arquitectura financiera.
- **Grupos**: (Definido) Contexto cargado en `agenteGrupos.md`. Documentación en `_docs_agente/modulos/grupos.html`.
- **Consolidación**: (Definido) Contexto cargado en `agenteConsolidacion.md`. Documentación en `_docs_agente/modulos/consolidacion.html`.
- **Filtro Maestros**: Refinamiento de `MaestrosController` para filtrar por `sede_restringida_id`.
- **Validaciones**: Reglas de fechas en `ActividadController`.
- **Campo `visible_asistencia`**: Implementado en BD, Modelo, Livewire y Vistas.
- **Alerta Asistencia**: Implementada alerta con respuestas de formulario al registrar asistencia.
- **Fix Checkboxes**: Corrección de persistencia de estado en `FormularioActividad`.
- **Informe de Compras**:
  - **Refactor UI**: Cambio de vista de tablas a "Grid de Cards" para mejor legibilidad.
  - **Filtros Avanzados**: Implementación de lógica compleja para estados (Pendiente, Pagada, Anulada, Abonada).
  - **Exportación Excel**: Creación de `InformeComprasExport` y botón funcional.
  - **Data Seeding**: Actualización de `ActividadesManantialSeeder` para generar escenarios de pago diversos (Abonos, Rechazos) y métodos de pago aleatorios.
- **Arquitectura de Agentes**:
  - Creación de protocolo modular en `_docs_agente/modulos`.
  - Construcción del contexto para el agente de **Escuelas** (`escuelas.md`).
- **Refactorización Core (Idempotencia)**:
  - **Seeders**: Migración masiva de `::create()` a `::firstOrCreate()` en todos los seeders.
  - **Relaciones Seguras**: Implementación de lógica `wasRecentlyCreated` en `RoleSeeder` y `ActividadesManantialSeeder` para evitar duplicación de datos pivote (Permissions, Abonos, Monedas).
  - **Resolución de Conflictos**: Refactorización de `UserSeeder` para usar `email` como llave única y evitar errores de duplicados (`bcrypt` generaba hashes diferentes impidiendo comparaciones simples).
  - **Configuración Git/Deploy**:
    - Se eliminó la conexión SSH del VPS en Git (que causaba carga de archivos no sincronizados).
    - Se configuró el `origin` correctamente hacia GitHub: `https://github.com/IDEA-ARRIBA-REDIL/Crecer.git`.
    - Se validó el flujo con un commit y push exitoso.
- **Protocolo de Migraciones en Producción**:

  - **Regla de Oro**: Nunca editar migraciones existentes. Siempre crear nuevas (`additive migrations`).
  - **Comando de Producción**: Usar `php artisan migrate --force` (evita confirmaciones interactivas).
  - **Evitar Destrucción**: JAMÁS usar `migrate:fresh` o `migrate:refresh` en producción.
  - **Columnas Nuevas**: Al agregar columnas a tablas con datos, usar siempre `->nullable()` o `->default('valor')` para evitar errores de integridad.
  - **Workflow**:
    1. Crear migración: `php artisan make:migration agregar_campo_x --table=tabla_y`.
    2. Usar `Schema::table` (no `create`).
    3. Deploy & `migrate --force`. Laravel ejecutará solo el archivo nuevo.

- **Refactorización Pagos y Matrículas (Febrero 2026)**:
  - **Schema**: Cambio de `metodo_pago` (string) a `tipo_pago_id` (integer/FK) en tabla `matriculas`.
  - **Modelos**: Actualización de relación `Matricula -> belongsTo -> TipoPago`.
  - **Exportación**: Optimización de `AlumnosPeriodoExport` con eager loading directo `matricula.tipoPago`.
  - **Flujo Taquilla**: Asignación automática de `tipo_pago_id` al procesar matrícula presencial.
  - **Flujo Web**: Lógica dual (Null en Carrito -> Update en Checkout) para asignar medio de pago correcto.
  - **UI/UX**: Rediseño de tarjetas de alumnos (Altura uniforme, badges sutiles, limpieza visual) en `listado-alumnos-periodo`.
- **Solicitudes de Traslado (Febrero 2026)**:

  - **Estudiante**: Nueva interfaz `/escuelas/{usuario}/solicitar-traslado` con validaciones de elegibilidad (asistencia, notas, intentos) e historial de solicitudes.
  - **Admin**: Nueva interfaz de gestión `/escuelas/matriculas/solicitudes-traslado` con diseño de Cards responsive y botones de acción rápida.

  - **Notificaciones**: Implementación de correos automáticos (`TrasladoAprobado`, `TrasladoRechazado`) integrados en el flujo de aprobación.
  - **Arquitectura**: Migración a patrón Controlador-Vista Wrapper para mejor mantenimiento.

- **Módulo Cursos (LMS) (Febrero 2026)**:
  - **Base de Datos**: Implementación de tablas `cursos`, `carreras`, `categorias_cursos` y pivotes complejos para roles, pagos y requisitos ("Growth Steps").
  - **Gestión (CRUD)**:
    - **Creación/Edición**: Formularios Livewire robustos divididos en secciones lógicas (Info, Precios, Multimedia).
    - **Multimedia**: Carga de imágenes optimizada y normalización de URLs de video (YouTube).
    - **Reactividad**: Selectores dinámicos (Select2) donde la moneda define los métodos de pago disponibles, con manejo de eventos JS/Livewire antiparpadeo.
  - **Restricciones y Culminación**:
    - **Vista Dedicada**: `restricciones.blade.php` accesible desde el menú de opciones del curso.
    - **Restricciones Generales**: Segmentación por Género, Sede, Edad, Estado Civil y Tipo de Servicio (Grupal).
    - **Automatización**: Lógica de "Culminación" para marcar requisitos (Pasos/Tareas) como completados al finalizar el curso.
  - **Inscripción y Checkout**:
    - **Validación Universal**: Motor `validarRequisitosUsuarioCurso` incorporado para evaluar pasos de crecimiento, demografía y matrícula previa antes de habilitar los botones.
    - **Carrito Específico LMS**: Tabla `carritos_curso_user` (JSON items) y componente Livewire para armar pedidos múltiples.
    - **Checkout Independiente**: `CheckoutCursos` renderiza métodos de pago provenientes estrictamente de los habilitados en la configuración de cada curso. Lógica para compra directa y matriculación (`curso_users`).
  - **Gestión de Inscritos (Estudiantes)**:
    - **UI**: Cuadrícula (Grid) de tarjetas Bootstrap rediseñada, ubicando info de contacto y rol dinámico en el body, y el progreso en el footer.
    - **Filtros Offcanvas Avanzados**: Búsqueda global en tiempo real combinada con filtros diferidos (Estado, Dificultad, Carrera, Año) en un Offcanvas.
    - **Tags de Filtro Activos**: Los filtros aplicados se renderizan como botones desestimables sobre la lista con un botón global de limpieza, sin conflictos entre Livewire y Select2.
  - **Previsualización de Curso Pública (`previsualizar.blade.php`)**:
    - **Playlist Dinámico**: Se refactorizó la 'Playlist' lateral para iterar los Módulos reales e Ítems del curso (con miniaturas y formato de candados condicional según apertura).
    - **Control Accesos**: Navbars dinámicos y restricción rigurosa a compras de usuarios no autenticados (`@auth` en Blade y redirecciones en Livewire al checkout).
  - **Catálogo Público de Cursos (`catalogo-cursos.blade.php`) - Febrero 2026**:
    - **Vista General**: Implementada en `/cursos/catalogo` accesible externamente. Muestra banner genérico con `default.png`, tarjetas optimizadas de "Mis Cursos" solo para usuarios autenticados con progreso de estudio dinámico.
    - **Filtros Dinámicos (Cross-Device)**: Búsqueda global, ordenamiento (Recientes, Antiguos, A-Z) y sistema híbrido de multiselección de categorías (Pestañas clickeables estilo `badge` en Desktop/Tablet y `select multiple` nativo en dispositivos Móviles manejado con Livewire arrays `$categoriasSeleccionadas`).
  - **Foro de Dudas y Comunidad**:
    - **Estructura**: Tablas `curso_foro_hilos` y `curso_foro_respuestas` para gestionar preguntas, respuestas y estados (pendiente, resuelto, cerrado).
    - **Estudiante**: Componente `ForoCursoEstudiante` para crear dudas, interactuar y visualizar hilos. Soporte para visualización dinámica de fotos de perfil (avatares) reales traídas con Storage y fallback a iniciales de usuario.
    - **Administración**: Panel global `PanelForoAsesor` con panel offcanvas para gestionar dudas de todos los cursos y emitir "respuestas oficiales".
  - **Campus Visualizador**:
    - División UI para priorizar la asimilación del contenido: El material primario (video, pdf, presentaciones e iframes) carga en el reproductor principal llamándose directamente desde las relaciones `itemable`. El subtexto de la clase (texto enriquecido `contenido_html`) se muestra como una caja independiente debajo para funcionar como instrucciones de la asignatura.
    - **Interfaz de Evaluación**: Carga de forma independiente a los reproductores de lecciones. Extrae y mezcla (`shuffle`) aleatoriamente las preguntas estructuradas en `curso_pregunta` para el ítem activo en la vista, con navegación independiente ("círculos amarillos") en un solo panel para evitar la pérdida de contexto que sucedería al recargar la página. Usa validaciones asíncronas con SweetAlert.
  - **Seeders y Datos Dummy**: Creación de `CursoDemoSeeder` que inyecta cursos, módulos, lecciones y decenas de inscritos con progreso aleatorio para pruebas fidedignas de paginación e UI. (Se incluye un examen bíblico de prueba "Mentoreo Espiritual").

  - **Módulo Hitos y Gestión de Permisos (Septiembre 2026)**:
    - **Menú Vertical**: Se aplicó el control de acceso por permisos de Spatie en `verticalMenu.blade.php` para el ítem principal (`hitos.item_hitos`) y sus subítems (`hitos.muro`, `hitos.gestionar`, `hitos.crear`, `hitos.gestionar_denuncias`).
    - **Optimización de Roles y Privilegios**: Se refactorizó `EditarPermisos.php` y `editar-permisos.blade.php` para indexar los IDs de permisos en memoria y evitar consultas repetidas por nombre y excepciones de caché (`PermissionDoesNotExist`).
    - **Activación Masiva de Permisos por Bloque**: Se implementó en `EditarPermisos` y `GestionarRolesPrivilegios` la capacidad de activar y desactivar en bloque todos los permisos pertenecientes a cada grupo (Personas, Grupos, Escuelas, etc.), con indicador visual de cantidad de permisos activos (`X/Y activos`) y botones dedicados por grupo.
    - **Idempotencia de Seeders**: Se mejoró `PermisoSeeder.php` con `Role::firstOrCreate` y soporte para migración segura en entornos multi-tenant con `tenants:seed`.

## Plan Activo

- [ ] Construir Agentes Modulares:
  - [x] Agente Escuelas (Validado + Diagrama + HTML).
  - [x] Agente Actividades (`actividades.md` + Mapa Mental).
  - [x] Agente Actividades-Carrito (`carrito.md` + Flujos diferenciados).
- [x] Agente Usuarios (contexto + integración con Grupos + piloto automatizado de rol activo).
- [ ] Validar flujos de inscripción y compras en producción.
- [ ] Mantener actualizada esta bitácora.

## Entrega cPanel → GitHub → EC2 — 2026-10-16

- El responsable confirmó que usuarios/formularios, consolidación e informes fueron probados funcionalmente en cPanel.
- Publicados en `main`: `39f5f6bf` (dos migraciones) y `c6abdb89ced668bfcebcaefc7f9df00a8c884482` (código y pruebas). Local, origin/main y HEAD de EC2 coinciden. Lote: 36 archivos; sin cambios de dependencias ni seeders.
- Validación local: Pint; 16 pruebas PHPUnit, 76 aserciones; 15 vistas compiladas. Sintaxis del PHP de la entrega comprobada también con PHP 8.3 de EC2. Se corrigieron tres líneas duplicadas en CategoriasActividad que habían llegado a local; quedó igual al contenido correcto de Git.
- El responsable autorizó exclusivamente las migraciones de formato de identificación (2026_10_13) y roles de tareas (2026_10_14), solo para `crecer`. Se simularon y ejecutaron con `--path=/tmp/redil-release-schema --realpath`, sin ejecutar otras migraciones ni seeders.
- Respaldo privado vigente en EC2: `/home/ubuntu/redil-deploy-backups/release-20261016-c6abdb8/`: bundle Git, patch, archivos propios, configuración y dump `crecer-before.dump` del esquema `crecer_2025`, verificado con pg_restore --list.
- Inmediatamente después de migrar, hashes y conteos idénticos: 138 usuarios, 81 roles, 488 permisos, 178 asignaciones de roles y 3534 asignaciones de permisos. El responsable confirmó que estaban editando permisos en paralelo: conservar esos cambios. Posteriormente había 179 asignaciones de roles y 3535 de permisos; no se alteraron ni revirtieron. Un usuario actualizó solamente updated_at/last_login_at por inicio de sesión.
- Se reconciliaron nueve archivos de EC2 cuyo contenido estaba preservado en la versión local; el script de identificación no versionado era equivalente y se respaldó antes del pull. Se conservaron el navbar propio, PermisoSeeder.php (SHA256 7a41be1d84343539c4729feb09044f652372e02c62566441ebca6185ea2f6962) y storage. No usar reset/clean/stash masivo para retirarlos.
- EC2 actualizado mediante git pull --ff-only; route:cache y view:clear realizados como www-data. Mantenimiento desactivado. Login de crecer.soymanantial.com: HTTP 200, formulario y campo password presentes. Flujos autenticados de EC2 no probados exhaustivamente por el agente.
- Pendientes fuera de esta entrega: seeders masivos de permisos, cambios de dependencias y metadatos/documentación locales; activación nocturna de grupos en routes/console.php. El código publicado sí incluye queue:work --stop-when-empty cada minuto en el scheduler.
- Revisión operativa pendiente: no se encontró worker, Supervisor, timer ni cron local ejecutando las colas. No se activaron servicios ni se procesaron trabajos manualmente. Logs recientes mostraron errores de PWA Notification, listeners/calendario y EscuelaController::panel sin retorno para ciertos permisos; esos archivos no cambiaron en la entrega. No corregirlos asignando permisos automáticamente.
- EC2 Instance Connect devolvió exit 1 en las sesiones canalizadas incluso tras marcadores finales; los resultados se comprobaron por salida explícita, HEAD, esquema, hashes y HTTP, sin asumir éxito por conexión abierta.

## Cuenta de pruebas migracion — 2026-10-16

- El responsable solicitó una copia independiente de crecer para ensayar la migración de datos antiguos. Confirmó `migracion.soymanantial.com`, creó el DNS hacia 34.201.236.7 y pidió conservar todas las integraciones. No ejecutar pruebas locales.
- Cuenta central `migracion` activa, con el mismo plan/licencia y datos de crecer. Se creó sin eventos de aprovisionamiento para evitar migraciones/seeders automáticos. Dominio registrado: `migracion.soymanantial.com`.
- Destino real: esquema PostgreSQL `migracion_2025` dentro de la base existente `redil_central`, siguiendo el PostgreSQLSchemaManager de Stancl. Usuario PostgreSQL exclusivo `redil_migracion`; contraseña únicamente en los atributos internos del tenant. No copiar credenciales a Git ni documentación. Verificado que ese usuario carece de USAGE/SELECT/UPDATE sobre crecer_2025.
- Se exploró una base física separada `redil_migracion`, pero la comprobación de Stancl en este entorno local usa la conexión plantilla y no encontraba el esquema. La copia final usa el esquema nativo indicado arriba. La base física temporal se eliminó después de verificar la copia final; NO confundir su nombre con el destino de futuras importaciones.
- Respaldo nuevo y privado en EC2: `/home/ubuntu/redil-deploy-backups/clone-migracion-20261016/`. Contiene `crecer-current.dump`, manifiesto de conteos/hashes, datos de la cuenta original, SQL remapeado y `clone-result.json`. Se usó una instantánea consistente pg_export_snapshot + pg_dump. Ningún comando escribió en el esquema crecer_2025.
- Verificadas las 405 tablas de migracion contra el manifiesto del respaldo: conteos y hashes iguales, incluidos 139 usuarios, sus contraseñas, roles y permisos. No se ejecutaron seeders ni migraciones en crecer o migracion. Es una copia puntual; los cambios posteriores de crecer no se sincronizan.
- Archivos del tenant duplicados en `/var/www/html/redil-cloud/storage/tenantmigracion`, sin enlaces al storage de crecer. Contenido comprobado con rsync checksum. Se excluyeron sesiones, cachés, vistas compiladas y logs del origen. La verificación inicial detectó metadatos de directorios alterados al crear carpetas de runtime; la comparación de contenido final pasó. Propietario del nuevo storage: www-data. Ruta excluida del Git local de EC2 mediante .git/info/exclude.
- Apache: sitio propio `/etc/apache2/sites-available/migracion.conf`. DocumentRoot conserva `/var/www/html/redil-cloud/public` y comparte el código. Usa `SetEnv APP_CONFIG_CACHE /var/www/html/redil-cloud/bootstrap/cache/migracion-config.php`. Este archivo, propietario www-data y modo 0640, separa sesiones, caché de archivos, vistas compiladas y logs; también fija app.url al dominio nuevo. No modificar el caché/configuración de crecer para cambiar migracion.
- IMPORTANTE para despliegues futuros: `migracion-config.php` es una copia de la configuración central vigente con overrides del nuevo dominio. Si cambia .env/config/proveedores en un despliegue, regenerarlo desde la configuración base actual preservando esos overrides; un config:cache normal solo reconstruye el caché principal. Los procesos CLI que necesiten esos overrides deben ejecutarse con APP_CONFIG_CACHE apuntando al archivo de migracion y el usuario www-data. El aislamiento DB de Stancl también funciona al inicializar migracion desde el contexto CLI central.
- Certificado HTTPS propio: `/etc/letsencrypt/live/migracion.soymanantial.com/`, vence 2027-01-14, renovación Certbot webroot. HTTP redirige 301 a HTTPS; se exceptúa .well-known/acme-challenge para renovar. No se reemplazó el certificado/configuración de crecer.
- Comprobaciones remotas finales: login de ambos dominios HTTP 200 y formularios presentes. Cookie nueva `redil_migracion_session`, frente a `crecer_session` del origen. Cuenta/licencia migracion activa, rutas de storage y esquemas distintos. Metadatos centrales de crecer idénticos a antes de copiar; ambas cuentas tenían 139 usuarios al terminar. Código compartido sigue en c6abdb89; no hubo cambios de código ni commits por esta operación. Inicio de sesión autenticado queda para el responsable con sus mismas credenciales de la copia.
- Para importar datos antiguos, usar el tenant migracion y el usuario restringido redil_migracion, con destino migracion_2025; no usar credenciales maestras ni el esquema crecer_2025. Las integraciones siguen reales por solicitud explícita del responsable. Los cambios al código común afectan a ambas cuentas.


## 2026-10-28 — Mejora de base de datos, ensayo local

Se creó `agenteMejoraBd.md` por solicitud expresa. Se respaldó `redil_central` mediante instantánea consistente y se verificó una restauración completa (836 tablas). El respaldo privado está en `storage/app/private/mejora-bd-20261028/`; no versionar sus datos. Se ensayó el lote en `redil_mejora_bd_ensayo_20261028.migracion_2025`, restaurado desde Crecer; los datos de las 413 tablas se conservaron.

Se implementaron relaciones explícitas de matrícula, transiciones financieras transaccionales, caja/idempotencia, totales SQL, índices/FK y coherencia de modelos. Puntos 4 (recorridos ministeriales) y 9 (MegaInformeService) excluidos, sin cambios. 24 pruebas PostgreSQL, 107 aserciones; Pint y sintaxis de 29 archivos PHP verificados. No ejecutar suite completa: el usuario eligió pruebas específicas.

Producción no modificada. Promoción pendiente: 64 referencias legacy de matrícula por conciliar (45 ambiguas), 54 estados/tipos incompatibles, 10 relaciones huérfanas y 7 restricciones sin validar. PostgreSQL origen 11.21 frente a local 18.6: falta ensayo de compatibilidad y aceptación funcional. Consultar `agenteMejoraBd.md` antes de desplegar; el código remoto se comparte entre tenants. Sin commits/push/despliegue. Se preservaron cambios previos del usuario.

### Continuación — conciliación exclusivamente local, 2026-10-28

Por autorización expresa, se conciliaron datos en `redil_mejora_bd_ensayo_20261028.migracion_2025`, sin conexiones a producción y sin borrar filas ni cambiar marcas de eliminación. Respaldo adicional privado `conciliacion-local/antes-conciliacion-pg18.dump`; plan y bitácoras antes/después en esa misma carpeta. Se simuló con ROLLBACK y después se confirmó con COMMIT. Comparadas las 413 tablas y 278.543 filas: solo cambiaron los campos previstos de 56 matrículas y 54 pagos, sin alterar importes ni otros datos.

Estado vigente, que sustituye los conteos pendientes del párrafo anterior: 56 matrículas enlazadas (todas las 43 activas), 39 estados académicos corregidos a pagada, 53 estados de taquilla normalizados al método y un centinela de caja 0 convertido a NULL. Quedan 24 matrículas históricas ya eliminadas sin enlace, un estado/tipo incompatible, nueve vínculos huérfanos y seis restricciones sin validar; `apto_para_promover: false`.

Revisión del responsable: matrículas duplicadas 62/63/64; eliminadas con pago aprobado 39/66/101; reserva activa rechazada 142; pago 1 de posible seeder; pago 6 sin compra; grupos ausentes 2/28; ingreso 2 sin ofrenda; matrículas históricas sin comprobante. IDs asociados y decisión requerida en `agenteMejoraBd.md`. Sin cambios PHP ni nueva suite completa en esta continuación. Mantener exclusiones de jerarquía ministerial y megainformes, y no promover hasta resolver decisiones y compatibilidad de motor.

### Depuración de pruebas autorizada — 2026-10-28

El responsable confirmó los pagos de punto de pago de «SEMESTRE 2 PILOTO ESPECIALIZACION» y autorizó retirar pruebas y duplicados exclusivamente en local. Aclaró conservar las inscripciones sin pagos y las bajas históricas. La actividad correcta es **3**, vinculada al **período 5**; no confundir con actividad 5 ni con actividad 34, que comparte período.

Conservados matrícula 64 / compra 137 / pago 137 (09:01:45); retirados 62/63 y 135/136. Depuración total: 16 pagos, 15 compras, 38 matrículas, 11 inscripciones y dependencias exclusivamente vinculadas a las pruebas; 270 filas eliminadas. Otras 12 filas actualizadas para conciliar estados y liberar seis cupos. Se conservaron las notas/asistencias compartidas con matrículas válidas y las 456 asistencias de eventos.

Resultado vigente: 42 pagos finalizados (39 vigentes por 1.170.000 COP, 3 con baja histórica), 42 matrículas enlazadas y pagadas (37 activas, 5 con baja histórica), 4.981 inscripciones conservadas, incluidas las 4.897 de Consagracion Del Templo. Cero duplicados activos, estados incompatibles, matrículas sin enlace y huérfanos de pagos. Las FK de compra del pago y estado/método quedaron validadas. Quedan 8 huérfanos y 4 restricciones de grupos/ofrendas: promoción aún bloqueada, además de compatibilidad de motor.

Respaldo privado `depuracion-local/antes-depuracion.dump`; plan, SQL, bitácora de filas completas y huellas en esa carpeta. Simulación ROLLBACK, COMMIT y verificación posterior de 413 tablas: 278.273 filas, solo cambios autorizados. Los contadores de caja no se recalcularon porque son reiniciables; el total vigente no representa un arqueo. Sin acceso a producción, cambios PHP ni despliegue. Detalle vigente en `agenteMejoraBd.md`, sección «Depuración autorizada de pruebas».

### Cierre autorizado de huérfanos de grupos/ofrendas — 2026-10-28

El responsable confirmó que eran pruebas y autorizó eliminarlas solo en local, preservando usuarios y la asignación de Esteban al grupo 9350. Respaldo privado previo `huerfanos-local/antes-huerfanos.dump`. Se eliminaron 13 filas: reportes 7–11, sus asistencias 7–11, integrante 5, encargado 34 e ingreso 2. La ofrenda 2 ya estaba ausente; ninguna ofrenda existente fue eliminada. Todos los usuarios y grupos permanecen intactos, incluido el vínculo 1736 del usuario 31287 al grupo 9350.

Simulación ROLLBACK, COMMIT y comparación posterior de 413 tablas confirmaron exactamente 13 eliminaciones y ninguna actualización: 278.260 filas. Se validaron las cuatro FK pendientes de grupos/ofrendas. Auditoría vigente: cero huérfanos en las seis relaciones del lote, cero estados incompatibles, cero matrículas sin enlace y cero restricciones sin validar; código 0 y `apto_para_promover: true`. Este indicador corresponde al alcance de la auditoría local, no autoriza despliegue ni sustituye compatibilidad de motor y aceptación funcional. Producción, base de referencia y código sin cambios. Evidencia privada en `huerfanos-local/`; estado detallado en `agenteMejoraBd.md`, «Cierre de huérfanos de prueba».

## 2026-11-03 — Unificación de Efectos de Matrícula (Pasos de Crecimiento y Tipo de Usuario Inicial)

- **Contexto**: En `gestionar-materia.blade.php` se configuran los procesos de progreso: Tipo de usuario inicial (`materia.tipo_usuario_inicial_id`), Procesos al iniciar (`materia_paso_crecimiento` con `al_iniciar = 1`), Procesos y tareas requisito (validados antes de matricular por `ValidadorEscuelas.php`), y Procesos/Tareas culminadas (aplicados al aprobar por `AplicaEfectosAprobacion.php`).
- **Problema detectado**: Al matricular por Taquilla / Puntos de Pago (`ProcesarMatriculaEscuela.php`) o compras online PSE (`ZonaPagosController.php`, `Checkout.php`, `VerificarPagosPendientes.php`), no se aplicaban los pasos de crecimiento configurados al iniciar ni el tipo de usuario inicial. Además, el modal manual (`MatriculaModal.php`) solo tomaba el primer paso de crecimiento (`->first()`) en lugar de todos los pasos configurados y no evaluaba jerarquía con `CrecimientoUsuario::procesarPaso`.
- **Aclaración de Tareas**: La arquitectura del sistema no contempla "tareas de consolidación al iniciar"; las tareas son de dos tipos: requisitos de acceso (`materia_tarea_requisito`) y culminadas al aprobar (`materia_tarea_culminada`).
- **Solución Canónica**:
  1. Se implementó el método canónico `$matricula->aplicarEfectosMatricula()` en `app/Models/Matricula.php`, que promueve al usuario con `$usuario->promoverTipoUsuario(...)` y asigna todos los pasos de crecimiento configurados al iniciar (`al_iniciar = 1`) evaluando jerarquía con `CrecimientoUsuario::procesarPaso(...)`. También contempla la configuración del Nivel (`nivelEscuela`) si la materia está vinculada a uno.
  2. Se agregó la relación `matriculas(): HasMany` en `app/Models/Compra.php`.
  3. Se conectó `aplicarEfectosMatricula()` en todos los canales de matrícula:
     - **Taquilla / Puntos de Pago**: `app/Livewire/Taquilla/ProcesarMatriculaEscuela.php`.
     - **ZonaPagos PSE (Callback)**: `app/Http/Controllers/ZonaPagosController.php`.
     - **ZonaPagos PSE (Checkout en vivo & PDP)**: `app/Livewire/Carrito/Checkout.php`.
     - **Sonda en segundo plano**: `app/Console/Commands/VerificarPagosPendientes.php`.
     - **Reconciliación Financiera**: `app/Services/EstadoFinancieroService.php`.
     - **Matrícula Administrativa Manual**: `app/Livewire/Matricula/MatriculaModal.php`.
     - **Matrícula por Nivel**: `app/Services/MatriculaNivelService.php`.
- **Verificación**: Creado test PHPUnit `tests/Unit/MatriculaEfectosInicioTest.php` (aprobado). Formateo validado con Laravel Pint al 100% en los 10 archivos intervenidos.
- **Despliegue y Verificación en Servidores**:
  - **cPanel (`redil.ubicalo.com`)**: Transferidos los 10 archivos por SFTP, comprobados hashes SHA-256 (100% coincidencia) y cachés limpiadas (`view:clear`, `optimize:clear`).
  - **AWS EC2 (`Private-Crecer` / `10.10.20.46`)**: Respaldadas versiones previas en `/home/ubuntu/redil-deploy/backup_matricula_efectos_20261103`, extraído el bundle, hashes SHA-256 verificados bit a bit, sintaxis PHP validada con `php -l` (0 errores de sintaxis), cachés refrescadas (`view:clear`, `optimize:clear`) y suite `tests/Unit/MatriculaEfectosInicioTest.php` ejecutada y aprobada (3 tests, 6 assertions).

## 2026-11-03 — Corrección Null-Safety en Filtrado de Temas del Dashboard (`Tema.php`)

- **Problema**: Al ingresar al Dashboard (`/dashboard`), se producía un error fatal: `Attempt to read property "id" on null at app/Models/Tema.php:100`. Ocurría en usuarios autenticados sin tipo de usuario (`$usuario->tipoUsuario === null`) o sin sede asignada (`$usuario->sede === null`), donde `$sede->id` y `$tipoUsuario->id` se leían directamente en la query y en el filtro en memoria.
- **Solución**:
  - En `app/Models/Tema.php` (`filtrarTemasPermitidos`), se implementó extracción defensiva con null-safe navigation: `$sedeId = $usuario->sede_id ?? $usuario->sede?->id;` y `$tipoUsuarioId = $usuario->tipo_usuario_id ?? $usuario->tipoUsuario?->id;`.
  - Se agregaron cláusulas condicionales `if ($sedeId)` e `if ($tipoUsuarioId)` dentro del query builder y en la función de filtrado `$idsPermitidos`.
  - Se blindó la validación de permisos de `$rolActivo` (`method_exists($rolActivo, 'hasPermissionTo')`).
- **Verificación**: Creado test PHPUnit `tests/Unit/TemaNullSafetyTest.php` (aprobado). Formateo validado con Laravel Pint.
- **Despliegue y Validación en Servidores**:
  - **cPanel (`redil.ubicalo.com`)**: Transferido por SFTP, SHA-256 verificado, cachés borradas.
  - **AWS EC2 (`Private-Crecer` / `10.10.20.46`)**: Respaldo creado en `/home/ubuntu/redil-deploy/backup_tema_fix_20261103`, SHA-256 verificado (`2c15c22020bd2cfead04ec58cbf82087cb9764fbe257cc47103d4fc1cd9e9060`), sintaxis PHP validada (`php -l`), cachés limpiadas (`view:clear`, `optimize:clear`) y test `TemaNullSafetyTest` ejecutado y pasando exitosamente.




## 2026-11-20 — ZonaPagos Producción (Código Servicio `1001`), Activación Segura de Sonda y Flujo Escuelas

- **Diagnóstico del incidente en producción**:
  1. La Sonda (`pagos:verificar-zonapagos`) estaba comentada en `routes/console.php` (Laravel 11/12 no ejecuta `app/Console/Kernel.php` con `bootstrap/app.php` moderno), por lo que el cron nunca consultaba pagos pendientes.
  2. `EscuelasCarrito.php` creaba la `Matricula` sin `compra_id` ni `pago_id` (solo `referencia_pago`), por lo que `EstadoFinancieroService::limpiarReservasFallidas()` devolvía 0 filas y nunca liberaba matrículas ni restauraba `cupos_disponibles`. Además promovía `tipo_usuario_inicial_id` antes de confirmar el pago.
  3. `VerificarPagosPendientes::limpiarMatriculasDePagosAnulados()` borraba indiscriminadamente toda matrícula `!= 'pagada'` (riesgo crítico de borrar matrículas con pagos PSE activos) y nunca vencía transacciones abandonadas (`int_error != 0` / `888` / `999`).
  4. `Checkout.php` tenía `Matricula` sin importar en `consultarEstadoPagoAuto()` y reutilizaba `str_id_pago` en reintentos.
- **Solución implementada**:
  - **Credenciales por tenant + fallback `.env`**: `ZonaPagosService::obtenerCredenciales()` lee desde `tipos_pago` (`key_reservada = 'zona'`, `account_id = '1001'`) con fallback a `config('services.zonapagos.*')`. Payload `InicioPago` alineado a v5.0 (`AdicionalesPago: []`, `int_modalidad: -1`, `mb_substr` UTF-8).
  - **Sincronización canónica unificada**: `ZonaPagosService::sincronizarPagoDesdePasarela()` centraliza Callback, Retorno, Polling y Sonda apoyado en `EstadoFinancieroService` con `lockForUpdate()`.
  - **Sonda activa y segura**: Habilitada en `routes/console.php` cada 5 minutos (`withoutOverlapping`). Protege pagos PSE activos (< 45 min) y TC `4001`; vence abandonados en pasarela a los **45 min** (ID `16`) y borradores sin clic en pagar a los **30 min**, liberando matrícula, estado académico y restaurando `cupos_disponibles` (+1). Incluye soporte para limpiar matrículas legacy huérfanas y flags `--minutos-pasarela` / `--minutos-borrador` para pruebas controladas.
  - **Flujo Escuelas**: `EscuelasCarrito.php` guarda `compra_id`/`pago_id` explícitos y difiere `tipo_usuario_inicial_id` a `aplicarEfectosMatricula()`. `Checkout.php` crea un nuevo `Pago` (`P-{nuevo_id}` único) en reintentos. `CarritoController::compraFinalizada()` envía correo solo cuando el pago está aprobado y una única vez. `ActividadController::perfil()` acota la matrícula estrictamente a la compra actual.
- **Verificación local**:
  - Nueva suite PHPUnit [`tests/Feature/ZonaPagosEscuelasSondaTest.php`](file:///Users/m/Desktop/REDIL-CLOUD/tests/Feature/ZonaPagosEscuelasSondaTest.php) + regresión `DonacionesOnlineTest.php`: **23 pruebas aprobadas (158 aserciones)**.
  - Laravel Pint (`--test`) aprobado sin errores en los 10 archivos PHP modificados.
- **Despliegue en cPanel compartido (`redil.ubicalo.com`)**:
  - Auditoría previa de directorios de código confirmó 0 archivos remotos faltantes en local y 0 modificaciones ajenas en el lote.
  - Subidos y verificados bit a bit por SHA-256 los 10 archivos PHP del lote (`config/services.php`, `routes/console.php`, `EstadoFinancieroService.php`, `ZonaPagosService.php`, `ZonaPagosController.php`, `VerificarPagosPendientes.php`, `EscuelasCarrito.php`, `Checkout.php`, `CarritoController.php`, `ActividadController.php`).
  - Respaldo íntegro y `manifest.json` (sin secretos) guardados en `/home/redil2024/backups_agente/zonapagos_escuelas_20261120/`, incluyendo el archivado seguro del duplicado obsoleto `app/Console/VerificarPagosPendientes.php`.
- **Publicación en GitHub (`010657c`)**:
  - Rama de integración `codex/integracion-ec2-20261120` y fast-forward a `main` (`origin/main` en `010657c0`) con los **14 archivos exactos del lote** (10 PHP del módulo + eliminación de `app/Console/VerificarPagosPendientes.php` + `tests/Feature/ZonaPagosEscuelasSondaTest.php` + 2 docs de ZonaPagos). Excluidos todos los archivos ajenos, temporales, seeders, permisos y `storage/`.
- **Despliegue y Verificación en AWS EC2 (`Private-Crecer` / `10.10.20.46`)**:
  - Preflight completado: respaldada la modificación local previa de `EscuelasCarrito.php` en `/home/ubuntu/redil-deploy-backups/zonapagos_escuelas_20261120/EscuelasCarrito.php.ec2-before` (+ `.diff`) antes del `git pull --ff-only origin main` (commit aplicado `010657c`).
  - Preservados intactos `PermisoSeeder.php`, `UserSeeder.php`, `storage/`, permisos y base de datos (0 migraciones y 0 seeders ejecutados).
  - Validado `php -l` en los 10 archivos PHP, `config:clear` + `view:clear` como `www-data`, `schedule:list` (`*/5 * * * * pagos:verificar-zonapagos`) y 17/17 pruebas PHPUnit (`ZonaPagosEscuelasSondaTest`) aprobadas en EC2 (99 aserciones).
  - **Hallazgo operativo clave en EC2**: el servidor EC2 **no tiene aún el Cron de Laravel (`schedule:run`)** configurado en `crontab` ni `/etc/cron.d/` (por eso la Sonda y `queue:work` no se disparaban automáticamente). Queda entregado el comando exacto al responsable para activarlo bajo `www-data`.
- **Seguimiento y correcciones posteriores en producción/EC2 (2026-11-20)**:
  - **Hotfix `matriculas_referencia_pago_unique` (`4f9e5e1`)**: Se eliminó la escritura de `referencia_pago = $pago->id` en `EscuelasCarrito.php` y `Checkout.php` (relación canónica vía `compra_id` + `pago_id`) y se actualizó la búsqueda del PDF en `CarritoController.php`. Desplegado y verificado en **cPanel** (respaldo `/home/redil2024/backups_agente/zonapagos_escuelas_20261120_hotfix1/`), **GitHub** y **EC2**.
  - **Corrección `matriculas.sede_id` en Escuelas (`072718a`)**: Se asignó `sede_id` desde la sede del aula del horario (`horarioBase->aula->sede_id`) en `EscuelasCarrito.php`, `MatriculaModal.php`, `MatriculaNivelService.php` y `TrasladoModal.php`, priorizando la sede del aula en `listado-alumnos-periodo.blade.php` y `MatriculasActivasEscuelaExport.php`. Desplegado y verificado en **GitHub** y **EC2** (19/19 pruebas en `ZonaPagosEscuelasSondaTest`). **Pendiente en cPanel** hasta confirmación del responsable.
  - **Blindaje ZonaPagos v5.0 y Sonda para Donaciones / Ofrendas Online (`96ad183`)**:
    - Alineado `ZonaPagosOfrendaService.php` a v5.0 (`AdicionalesPago: []`, `mb_substr` UTF-8, validación de credenciales, distinción `no_encontrado` vs `error_red` y lectura de `str_res_pago` con `|;|` final priorizando estado aprobado `'1'`).
    - En `OfrendaDonacionController.php`, `DonacionesOnline.php` y `VerificarPagosPendientes.php`: **nunca se eliminan registros de `ofrendas`**; las ofrendas rechazadas (`1000`/`1001`/`4000`/`4003`), con fallo en `InicioPago`, o abandonadas tras **45 min** (`>= 45 min`, excluyendo `4001` y errores de red) pasan a estado anulado/abandonado (`estado_anulado_inscripcion = true` / ID `16` *Transacción Abandonada*) con `valor_real = 0`, protegiendo ofrendas aprobadas contra degradación y permitiendo diferenciar ofrendas efectivas vs no efectivas en reportes (`ConsultaTransacciones`).
    - Validado con Pint + **29/29 pruebas PHPUnit (192 aserciones)** tanto en **Local** como en **EC2** (`ip-10-10-20-46`, `HEAD 96ad183`, `php -l`, `view:clear` como `www-data`, 0 cambios en BD/permisos/seeders). **Pendiente en cPanel** hasta confirmación del responsable.
  - **Mejora del sistema de selects buscables y diseño móvil en Carrito de Escuelas y Actividades (`33b8cc1`)**:
    - Se reemplazaron las clases Tailwind inexistentes en Bootstrap 5 (`max-h-40`, `z-10`, `rounded-md`, `hover-bg-primary`) y el bloqueo `x-trap.inert.noscroll` en `resources/views/livewire/carrito/escuelas-carrito.blade.php` y `resources/views/livewire/carrito/carrito.blade.php` por un sistema unificado `.redil-select` con encabezado de búsqueda fijo (`position: sticky`), filtro insensible a tildes/mayúsculas, lista con scroll propio acotado (`max-height: 230px` en desktop / `200px` en móvil), ordenamiento alfabético de sedes/destinatarios, elevación dinámica de `z-index` para evitar superposiciones con tarjetas inferiores o la barra fija inferior, y ajustes responsivos para dispositivos móviles en `EscuelasCarrito` y `Carrito`.
