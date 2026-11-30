# REDIL: configuración y actualización segura en Laravel Cloud

Última revisión: 19 de noviembre de 2026. Antes de cada entrega, comprobar el entorno y el commit candidato. La sección 5 explica cómo repetir la verificación de PostgreSQL y la sección 10 registra los despliegues realizados.

## 1. Objetivo y regla principal

Actualizar código, recursos y, cuando corresponda, ejecutar migraciones o seeders revisados sin reinicializar la base de datos ni reemplazar los datos de las iglesias.

**Una migración pendiente no es automáticamente segura:** puede borrar columnas, actualizar registros, modificar restricciones o tardar mucho tiempo. **Un seeder tampoco es automáticamente seguro:** puede actualizar, borrar o volver a crear registros. Es obligatorio leer el código y conocer su alcance antes de ejecutarlo en Cloud.

Este procedimiento se refiere a Laravel Cloud. El entorno anterior en EC2 y cPanel queda fuera de su alcance. Trabajar primero en local o en un entorno aislado; no apuntar las pruebas a una base de datos real por accidente.

## 2. Entornos y componentes conocidos

| Elemento | Estado conocido |
|---|---|
| Proyecto local original | `/Users/m/Desktop/REDIL-CLOUD` |
| Copia local del repositorio limpio de Cloud | `/Users/m/Desktop/REDIL-CLOUD/storage/app/private/repo-produccion/redil-cloud-produccion` |
| Repositorio privado | `IDEA-ARRIBA-REDIL/redil-cloud-produccion`, rama `main` |
| Aplicación Cloud | `redil-cloud`, entorno `main` |
| Dominio central | `redil.cloud` |
| Panel administrativo central | `https://redil.cloud/admin/login` |
| Cuenta de iglesia de prueba | `https://inicial.redil.cloud/login` |
| PostgreSQL | Clúster `redil_cloud`; base nueva `redil_inicial`, conectada al entorno según lo confirmado en la conversación |
| Base anterior | `main`; no sustituirla ni borrarla sin revisar su contenido y una copia de seguridad |
| Versiones en el repositorio Cloud revisado | Laravel 12, PHP declarado `^8.2`, Livewire 3, PostgreSQL, `stancl/tenancy` 3.9. El proyecto local y sus instrucciones pueden indicar versiones distintas: verificar siempre `composer.json` y `composer.lock` del repositorio que se despliega. |
| Sistema multitenant | Datos centrales y un esquema PostgreSQL por iglesia; `database/migrations` contiene migraciones centrales y `database/migrations/tenant` las de iglesias. Confirmar conexiones y configuración en cada entorno. |
| Despliegue automático | En la conversación se observó **Push to deploy desactivado**. Comprobarlo en Settings: subir código a GitHub no demuestra que ya esté desplegado. |
| Almacenamiento | Bucket privado `redil_cloud_main` y disco configurado como `redil_marca` para imágenes de marca. Comprobar el nombre y la vinculación en Cloud antes de cambiar variables. |

La cuenta inicial fue creada y se comprobó el acceso al panel central, el login de la iglesia y la visualización de iconos. El commit `bfb6c3d` se subió al repositorio para corregir cargas del login predeterminado central; **no hay confirmación en la conversación de que se haya desplegado o probado en Cloud**.

## 3. Antes de publicar: revisión de cada cambio

1. Confirmar aplicación, entorno, repositorio, rama, commit y base de datos. No pegar contraseñas ni valores de secretos en el chat ni en este archivo.
2. Revisar las diferencias entre el commit desplegado y el candidato. Identificar cambios de dependencias, variables, comandos de build/deploy, migraciones, seeders, colas, archivos y permisos.
3. Clasificar cada migración como **central** o **de iglesias**, y examinar su código `up()`, datos afectados, bloqueos, tiempo esperado y compatibilidad con datos existentes. Probarla en una copia aislada con una versión y datos representativos. Una migración ya registrada normalmente no se vuelve a ejecutar; editar su archivo no actualiza una base que ya la aplicó: crear una migración nueva.
4. Para cada seeder o comando, verificar qué conexión usa, a qué iglesias alcanza, qué inserta, qué actualiza o elimina, si es repetible y si conserva las personalizaciones. `updateOrCreate` puede sobrescribir datos existentes; `firstOrCreate` no actualiza datos existentes.
5. Comprobar la fecha y la recuperación del respaldo de PostgreSQL, incluidos los esquemas de las iglesias. El 16 de noviembre, **Database settings → Backups** mostraba recuperación a un punto en el tiempo desactivada y retención de 0 días. Para el PR #1 se verificó un respaldo lógico mediante una restauración local (sección 5). Comprobar por separado el respaldo de los objetos del bucket si la entrega afecta archivos.
6. Comprobar los checks y pruebas pertinentes, y revisar alertas de seguridad de dependencias. No copiar archivos `.env`, respaldos, registros, datos personales, claves o credenciales al repositorio. El repositorio privado reduce la exposición, pero no reemplaza la revisión de secretos.
7. Identificar quién ejecutará cada paso en Cloud, el momento de menor uso y el procedimiento de recuperación. Un despliegue de código anterior **no revierte necesariamente** las migraciones ya aplicadas; no usar rollback de base de datos automáticamente.

## 4. Build y despliegue en Cloud

En **redil-cloud → main → Settings → Deployments**, revisar los comandos efectivos antes de desplegar. Durante la conversación se mostró un build con Composer y pnpm y un despliegue con migraciones centrales y de tenants. Los valores visibles en capturas son históricos y pudieron cambiar; no sustituirlos a ciegas.

El repositorio Cloud fija `pnpm@12.9.1` en `package.json` y mantiene `pnpm-lock.yaml` y `pnpm-workspace.yaml`. La compilación `pnpm run build` ejecuta `resources/publish-global-media.cjs` antes de Vite, para publicar imágenes estáticas generales necesarias. Usar la versión fijada de pnpm y la instalación con lockfile congelado, tras comprobar compatibilidad de Node/Corepack con Cloud. Respetar la configuración de scripts de instalación permitidos en `pnpm-workspace.yaml`.

En una captura anterior figuraban estos comandos de despliegue:

```bash
php artisan migrate --force
php artisan tenants:migrate --no-interaction
```

Son una **referencia histórica, no una confirmación de la configuración actual**. En este proyecto `config/tenancy.php` establece `--force` y la carpeta de migraciones de tenants para `tenants:migrate`. Sin `--tenants`, el comando alcanza a todos los tenants que seleccione la configuración del paquete. Verificar los comandos actuales y todas las migraciones pendientes antes de pulsar Deploy: Cloud puede ejecutarlos en cada despliegue y afectar la base aunque la intención sea actualizar solo código. `--force` no protege los datos, solo permite ejecución sin la confirmación interactiva de producción.

Para un despliegue exclusivamente de código, comprobar que no haya migraciones inesperadas pendientes y que las acciones automáticas sean apropiadas. No borrar ni reemplazar la base. Si una migración no debe ejecutarse, detenerse y acordar un procedimiento específico antes de desplegar.

Flujo en Cloud:

1. Subir el código revisado al repositorio privado; comprobar rama y commit.
2. En Cloud revisar los cambios pendientes, las variables y los comandos; no revelar secretos en capturas.
3. Pulsar **Review → Deploy** cuando la revisión y las copias estén listas.
4. Verificar el commit mostrado en Deployment details, los logs de build y de deploy, y si las migraciones terminaron correctamente. Un build con advertencias debe revisarse; un despliegue exitoso no demuestra que todos los flujos funcionen.
5. Probar el login central, el correo de verificación, el login de `inicial.redil.cloud`, dashboard, iconos y funciones afectadas. Verificar carga y persistencia de imágenes después de un despliegue posterior.

## 5. Migraciones: comandos y alcance

Estos comandos se ejecutan en la consola **Commands de Laravel Cloud**, en el entorno correcto. No escribir secretos en el comando.

```bash
# Solo consulta las migraciones centrales registradas y pendientes.
php artisan migrate:status --no-interaction

# Previsualización SQL de migraciones centrales pendientes.
php artisan migrate --pretend --no-interaction

# Solo después de revisar las migraciones y las copias.
php artisan migrate --force --no-interaction
```

`--pretend` ayuda a revisar el SQL, pero no reproduce todos los efectos de código PHP, datos, permisos, bloqueos o condiciones del entorno; no sustituye la prueba en una copia. No ejecutar manualmente la migración de nuevo si ya se aplicó automáticamente durante el despliegue: primero consultar el estado y los logs.

Para iglesias, comprobar el identificador exacto del tenant, no solo su dominio. El comando permite limitarlo:

```bash
# EJEMPLO: sustituir TENANT_ID por el identificador confirmado.
php artisan tenants:migrate --tenants=TENANT_ID --pretend --no-interaction

# Solo después de revisar y probar; afecta a ese tenant.
php artisan tenants:migrate --tenants=TENANT_ID --force --no-interaction
```

Si se omite `--tenants`, puede afectar a todas las iglesias. El registro de migraciones de cada esquema debe revisarse en su contexto; el `migrate:status` central no demuestra que todos los tenants estén actualizados. No asumir que `--pretend` cubre las condiciones específicas de cada iglesia.

**No usar como procedimiento habitual en Cloud** `migrate:fresh`, `migrate:refresh`, `db:wipe`, `tenants:migrate-fresh`, `migrate:reset`, restauraciones sobre la base activa ni scripts de limpieza. `migrate:rollback` también puede eliminar cambios o datos y requiere un plan de recuperación específico. No ejecutar `--seed` como parte de migraciones sin revisar su seeder.

### Cómo repetir la verificación de `redil_inicial`

1. **Identificar la entrega.** En `redil-cloud → main → Deployments`, anotar el SHA activo. En GitHub anotar el SHA del candidato. Revisar **Settings → Deployments → Push to deploy** antes de fusionar. El 16 de noviembre estaba desactivado y el despliegue se inició manualmente.
2. **Obtener las pendientes del candidato.** En un checkout local del SHA candidato, listar los nombres de archivo, sin `.php`, de `database/migrations/*.php` para el esquema central y de `database/migrations/tenant/*.php` para cada iglesia. En Cloud consultar en modo de solo lectura `current_database()` y la columna `migration` de cada tabla `migrations`. Confirmar que la base es `redil_inicial` y resolver el esquema de cada iglesia desde el registro central de tenants. Las pendientes son los nombres del candidato ausentes en el esquema correspondiente. Registrar la lista por esquema. Una tabla `migrations` ausente requiere revisión. Antes del deploy, `migrate:status` sobre el código activo solo conoce los archivos de esa versión.
3. **Descargar un respaldo nuevo.** En Cloud, abrir **Environment → Database → View details** y, en la fila de `redil_inicial`, **View credentials**. Usar la conexión directa con TLS y una sesión de lectura para ejecutar `pg_dump` en formato personalizado (`-Fc`) de la base completa. Guardar el archivo en una carpeta privada nueva con fecha. Ingresar las credenciales en la terminal mediante entrada oculta y mantenerlas fuera de Git y del historial. Con `pg_restore --list redil_inicial.dump`, comprobar que el índice incluye los datos de `public.migrations` y de la tabla `migrations` de cada iglesia. Desde la carpeta nueva, generar `SHA256.txt` con `shasum -a 256 redil_inicial.dump > SHA256.txt` y verificarlo con `shasum -a 256 -c SHA256.txt`.
4. **Restaurar y ensayar en local.** Crear una instancia PostgreSQL aislada y una base vacía, por ejemplo `ensayo_cloud`. Con la conexión apuntando explícitamente al socket local y a esa base, restaurar con `pg_restore --exit-on-error --single-transaction --no-owner --no-privileges --no-tablespaces --no-publications --no-subscriptions -d ensayo_cloud redil_inicial.dump`. Comprobar en la conexión de la aplicación que `current_database()` devuelve `ensayo_cloud`. Tomar los conteos de las tablas y las huellas del contenido de `users` y `model_has_roles` de cada iglesia antes de migrar. Con el código candidato, aplicar en esa copia las migraciones centrales pendientes y después las de cada tenant previsto. Para la iglesia inicial se usó `php artisan tenants:migrate --tenants=cuenta_inicial_cloud --no-interaction`. Comparar los conteos y huellas con los efectos previstos del PR y repetir la consulta de pendientes. Conservar el log y el resultado en la carpeta del respaldo.
5. **Verificar después de Deploy.** En **Deployments → Active**, comprobar que el SHA corresponde al commit fusionado. Abrir **Deployment logs → Running deploy commands** y revisar el resultado. Repetir la comparación del paso 2 contra Cloud, en modo de lectura. Para una entrega que aplica todas las migraciones, el resultado esperado es `pendientes: []` en el central y en cada iglesia. Si queda alguna, identificar su nombre y esquema y revisar el log antes de ejecutar otro comando. Probar el acceso al panel central y al dashboard de la iglesia.

Para la cuenta inicial, estas consultas permiten obtener los registros aplicados desde una conexión PostgreSQL de lectura. Si hay más iglesias, repetir la consulta para sus esquemas confirmados.

```sql
BEGIN TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY;
SELECT current_database();
SELECT migration, batch FROM public.migrations ORDER BY migration;
SELECT migration, batch FROM tenantcuenta_inicial_cloud.migrations ORDER BY migration;
COMMIT;
```

El programa local `storage/app/private/respaldos-locales/cloud-redil-inicial/respaldar.command` conserva el procedimiento del PR #1. Fija el candidato `42d643c`, usa un checkout temporal y ensaya únicamente las migraciones de `cuenta_inicial_cloud`. Para reutilizarlo con otra entrega, actualizar el checkout y el SHA y adaptar el alcance a las migraciones centrales y los tenants de esa entrega.

## 6. Seeders y alta inicial

### Planes centrales

`database/seeders/PlansSeeder.php` crea/actualiza por slug `Básico 350`, `Básico 700`, `Estándar` y `Premium`. En la conversación se indicó que se ejecutó correctamente. El plan especial `REDIL inicial` tiene otro slug y quedó asignado a la iglesia inicial.

```bash
# Solo después de revisar el archivo y confirmar que se desean sus valores:
php artisan db:seed --class=PlansSeeder --force --no-interaction
```

Este seeder usa `updateOrCreate`: si los cuatro planes se editaron desde el panel, volver a ejecutarlo **restablece sus valores a los del código**. Para incorporar un plan sin sobrescribir otros, desarrollar y probar una migración o seeder dirigido que preserve los datos existentes.

### Cuenta inicial de una iglesia

`CuentaInicialTenantSeeder` es una plantilla de alta, no una herramienta para actualizar iglesias existentes. Comprueba que se trata de un tenant PostgreSQL y que no tenga datos incompatibles; si detecta su versión instalada se detiene. Usa `NuevoTenantSeeder`, invocado por `ConfigurarNuevoTenantJob`, y el comando específico `tenant:aprovisionar-inicial`. **No ejecutarlo como actualización rutinaria** ni confiar en sus protecciones como sustituto de una copia.

La plantilla de la conversación contempla una sede, un grupo principal, catálogos y cuatro usuarios: soporte REDIL, dos pastores principales y un administrador de iglesia. Los demás roles/tipos quedan disponibles. El administrador de iglesia debe tener las restricciones acordadas para hitos, notificaciones, rueda de la vida, plantillas y personalización de login; comprobar permisos efectivos antes de usar la cuenta. Los usuarios de pastor/administración se crearon con datos pendientes de configurar; comprobar correos y credenciales reales antes de entregarlos. La cuenta de soporte de iglesia es distinta del administrador central.

No ejecutar `DatabaseSeeder`, `TenantDatabaseSeeder` ni `tenants:seed` indiscriminadamente: revisar el seeder exacto y sus llamadas. Si se necesita sembrar una iglesia concreta, preparar el comando con `--tenants=TENANT_ID` y `--class=...` solo tras revisar alcance y comportamiento. Las altas por formulario y sus colas requieren una revisión adicional; no presumir que todos los procesos en segundo plano estén configurados.

## 7. Accesos, correo y procesos

- El administrador central creado para la prueba usa `elcorreodedarwin90@gmail.com` y verificación por correo. La contraseña no se documenta aquí. El comando `admin:crear-inicial` es de primera instalación y rechaza crear el primer administrador si ya existe uno; **no ejecutarlo en cada actualización**.
- La cuenta de soporte de iglesia usa `soporte@redil.co`; es independiente del administrador central. Cualquier contraseña anteriormente compartida en conversaciones debe tratarse como expuesta y rotarse antes del uso real.
- `ADMIN_CENTRAL_INICIAL_PASSWORD` solo se necesitó para crear el primer administrador. Eliminar la variable de Cloud después de su uso y desplegar el cambio; **no está confirmado aquí si ya se retiró**. No borrar o regenerar `APP_KEY` de una aplicación existente: puede afectar datos cifrados y sesiones.
- Se configuró SMTP de Gmail con contraseña de aplicación; comprobar entrega real sin mostrar `MAIL_PASSWORD`. `MAIL_MAILER=log` escribe mensajes en logs y no envía correo real. Si cambia la contraseña de aplicación, actualizarla solo en Cloud y verificar envío.
- El código central coloca la verificación en conexión `admin_security`, cola `admin-security`. En **App cluster → Edit settings → Background processes** se agregó un proceso; comprobar que el cambio esté desplegado y que esté funcionando:

```bash
php artisan queue:work admin_security --queue=admin-security --sleep=3 --tries=2 --timeout=60
```

La cola de aprovisionamiento y cualquier otra cola requieren sus propios procesos apropiados; `QUEUE_CONNECTION=database` no ejecuta trabajos por sí solo. Scale to zero puede detener procesos mientras el entorno duerme; evaluar la entrega de trabajos y el costo antes de operar con usuarios reales.

## 8. Apariencia e imágenes

La plantilla visual incluye colores del tema, logos separados para login y menús, favicon, nube izquierda y tres banners. Imágenes de plantilla: `database/seeders/data/cuenta-inicial/imagenes/`; el fondo alto es `fondo-login.png` (1024 × 1536). La plantilla incorpora valores de tema desde `tema.json`.

El login de una iglesia puede mostrar personalización si el plan la permite y la configuración de la iglesia la activa. En la prueba se detectó `personalizacion_permitida=false` pese a que las imágenes existían; se activó `logo_personalizado` y el usuario confirmó que aparecieron. El motivo de que los indicadores estuvieran desactivados no se determinó. No activar marca blanca de forma masiva sin revisar efectos y decisiones de producto.

El login predeterminado central es independiente del login personalizado de una iglesia. A partir de `c72b76d` y `2bf6c3d` (validados en `tierranueva.redil.cloud` y `redil.cloud`):

- Las cargas temporales de Livewire sobre S3/R2 en `PersonalizacionLogin` y `MarcaBlancaTenant` son individuales (`$nuevaImagen` / `$imagenIzquierda`) y se leen mediante `readStream()` / `TenantBrandingStorage::store()` en lugar de `getRealPath()`, mostrando confirmación visual antes de guardar.
- En el panel central (`MarcaBlancaTenant::urlAssetTenant()`), cuando `TenantBrandingStorage::remoteEnabled()` está activo (`TENANT_BRANDING_DISK=redil_marca`), las vistas previas usan `tenant.branding.asset` (`/marca/img/branding/...`) en lugar de `stancl.tenancy.asset`.
- En `LoginBrandingResolver`, si el tenant no ha configurado una `left_image_path` propia y tiene un color activo en `ThemeSetting` (`class = 'bg-login-left'`, `is_active = true`), ese color tiene prioridad sobre la imagen predeterminada central.
- El módulo `AccionesDashboard` ("¿Qué deseas hacer hoy?") almacena imágenes PNG personalizadas por iglesia en `img/acciones-dashboard/*` vía `TenantBrandingStorage` y resuelve las predeterminadas desde `global_media` (`Funcionalidad-escuelas.png`, `Funcionalidad-grupos.png`, `Funcionalidad-cumpleanos.png`).

**Nota:** Las imágenes de marca y accesos rápidos del dashboard ya usan `TENANT_BRANDING_DISK`; **no se ha confirmado que todos los demás archivos subidos por usuarios en todos los módulos estén en almacenamiento persistente**. Revisar esto antes de uso real y comprobar CORS/respaldo del bucket `redil_cloud_main`.

## 9. Problemas frecuentes

- **Imágenes generales rotas:** revisar que el build incluyó `pnpm run build`, el script de medios, los logs y las rutas de los recursos. No asumir que es un problema del bucket sin comprobarlo.
- **Logos rotos en `redil.cloud/admin/tenants/{tenant}/marca-blanca`:** verificar que esté desplegado `2bf6786` o superior (`MarcaBlancaTenant::urlAssetTenant()` usando `tenant.branding.asset` cuando `remoteEnabled()` es verdadero).
- **Login con fondo blanco predeterminado tapando color `bg-login-left`:** verificar que esté desplegado `2bf6786` o superior (`LoginBrandingResolver::hasActiveLoginBackgroundColor()`).
- **Login con banner antiguo:** revisar plan, permisos de marca, configuración de la iglesia, registros y existencia de imágenes; no volver a ejecutar el seeder inicial.
- **Error `S3 temporary file upload driver only supports single file uploads` o falla de carga en Livewire:** verificar que esté desplegado `c72b76d` o superior, que CORS en el bucket `redil_cloud_main` permita `GET/POST/PUT/DELETE/HEAD` y header `*`, y que la carga sea individual.
- **Código central no llega:** verificar SMTP, proceso `admin-security`, trabajos fallidos y logs; mantener secretos y códigos fuera de capturas.
- **Migración fallida:** detenerse, guardar el error y el commit, identificar conexión y esquema afectados. No ejecutar `fresh` ni rollback automático; revisar recuperación y compatibilidad del código desplegado.
- **Plan distinto al esperado:** `PlansSeeder` modifica planes coincidentes cuando se ejecuta. Revisar el historial y el contenido antes de volver a correrlo.

## 10. Historial de despliegues

### 16 de noviembre de 2026 · PR #1 · Integración de los cambios de iglesias

Se integraron los cambios probados en local y cPanel con el aprovisionamiento, el almacenamiento de marca y las dependencias del repositorio Cloud. La versión anterior era `7b30d95`, el candidato ensayado fue `42d643c` y el commit fusionado y desplegado fue `b6b9cf8`. [PR #1 en GitHub](https://github.com/IDEA-ARRIBA-REDIL/redil-cloud-produccion/pull/1)

- **Antes del despliegue.** En `redil_inicial` se encontraron **0 migraciones centrales pendientes y 12 pendientes** en `tenantcuenta_inicial_cloud`. El detalle con los 12 nombres está en [migraciones.log del ensayo local](storage/app/private/respaldos-locales/cloud-redil-inicial/20261116-172611-r9he10u1/migraciones.log).
- **Respaldo recuperable.** El dump previo a la entrega está en `storage/app/private/respaldos-locales/cloud-redil-inicial/20261116-172611-r9he10u1/redil_inicial.dump`. Se restauró en PostgreSQL local y se aplicaron las 12 migraciones en la copia. Ninguna tabla previa disminuyó en número de filas y coincidieron las huellas de usuarios y asignaciones de roles antes y después. El 16 de noviembre se volvió a comprobar el archivo con `shasum -a 256 -c SHA256.txt`, con resultado `redil_inicial.dump: OK`. [Resultado de la restauración y el ensayo](storage/app/private/respaldos-locales/cloud-redil-inicial/20261116-172611-r9he10u1/resultado.txt)
- **Después del despliegue.** Se verificaron las 12 migraciones del tenant en Cloud. La entrega se aplicó sin ejecutar el seeder de cuenta inicial sobre la iglesia existente.

### 16 de noviembre de 2026 · PR #2 · Fecha de nacimiento de los perfiles iniciales

Al probar el acceso a la iglesia, el login pidió una fecha de nacimiento registrada. El cambio `ad0c416`, fusionado en `2583f7c`, añadió `fecha_nacimiento = 1990-06-28` al crear los cuatro perfiles iniciales (soporte, administrador de iglesia y dos pastores). La prueba `CuentaInicialTenantTest` comprueba que los cuatro reciben esa fecha. El cambio abarcó el seeder y su prueba, con **0 migraciones nuevas**. El despliegue se completó. [PR #2 en GitHub](https://github.com/IDEA-ARRIBA-REDIL/redil-cloud-produccion/pull/2)

El seeder aplica a las altas futuras. Para los cuatro perfiles ya existentes de la iglesia inicial, la corrección de la fecha fue una operación puntual sobre ese tenant. En el próximo despliegue ordinario se conserva ese dato sin volver a ejecutar el seeder ni repetir la actualización de usuarios.

### 19 de noviembre de 2026 · Branding R2/S3, vistas previas de Marca Blanca y módulo `AccionesDashboard`

- **Commit `c72b76d` (desplegado y validado en `tierranueva.redil.cloud`):** Soporte de cargas temporales S3 en `PersonalizacionLogin` y `MarcaBlancaTenant` mediante `TenantBrandingStorage::store()` (`readStream()`) y carga individual en `personalizacion-login.blade.php` (`tests/Unit/PersonalizacionLoginS3UploadTest.php`: 3 pruebas, 16 aserciones).
- **Commit `2bf6786` (desplegado y validado):**
  - `MarcaBlancaTenant::urlAssetTenant()` usa `tenant.branding.asset` (`/marca/img/branding/...`) cuando `remoteEnabled()` está activo, corrigiendo las vistas previas en `redil.cloud/admin/tenants/.../marca-blanca`.
  - Confirmación visual (`alert-success` + vista previa segura con `isPreviewable()`) al cargar imágenes en `personalizacion-login.blade.php`.
  - `LoginBrandingResolver::hasActiveLoginBackgroundColor()` respeta el color/degradado activo en `ThemeSetting` (`bg-login-left`) cuando el tenant no tiene `left_image_path` propio (`tests/Unit/LoginBrandingResolverThemeTest.php`: 6 pruebas, 14 aserciones).
- **Integración de `AccionesDashboard` en `redil-cloud-produccion` (desplegado y validado):**
  - Portado completo adaptado a `TenantBrandingStorage` (`img/acciones-dashboard/*`), `Funcionalidad-cumpleanos.png` en `global_media`, confirmación visual de PNG cargado y las migraciones tenant `2026_11_17_111500_create_acciones_dashboard_tables.php` + `2026_11_17_111600_seed_acciones_dashboard_permissions_and_defaults.php` (crean tablas, otorgan `configuraciones.subitem_acciones_dashboard` y `dashboard.ver_cumpleanos`, limpian caché de Spatie y siembran `Academia` y `Grupos`). Validado con `tests/Unit/AccionesDashboardCloudTest.php` (5 pruebas, 14 aserciones).

### Próximas entregas

Para cada entrega, registrar sin secretos: fecha, responsable, commit anterior y nuevo, entorno, estado de copia y prueba de restauración, migraciones y seeders revisados (central o tenant), comandos realmente ejecutados, resultado de pruebas, verificación posterior y cualquier paso pendiente. Cuando se corrija una hipótesis de este documento, actualizarla con evidencia.

Referencias oficiales: [despliegue en Laravel Cloud](https://laravel.com/cloud/deploy-a-laravel-app), [migraciones Laravel 12](https://laravel.com/docs/12.x/migrations), [cargas Livewire 3](https://livewire.laravel.com/docs/3.x/uploads).

## 11. Creación directa y cola de aprovisionamiento: actualización en preparación

Se preparó un botón **Crear iglesia** en el panel central, protegido por sesión administrativa y verificación MFA. Crea una solicitud pendiente con un plan activo y un subdominio único; no inventa ni registra un pago. La activación y el envío de accesos se hacen después de terminar el aprovisionamiento y de configurar la vigencia. El registro mediante invitación continúa disponible.

El proceso de seguridad `admin_security` no procesa la cola de aprovisionamiento. En el entorno Cloud el usuario informó que añadió este proceso a **App cluster → Edit settings → Background processes** y recibió `Changes saved but not deployed`; comprobar su despliegue y funcionamiento:

```bash
php artisan queue:work provisioning --queue=provisioning --sleep=3 --tries=3 --timeout=960
```

El código establece `retry_after=1200` para esa conexión y el trabajo tiene timeout de 900 segundos. La entrega de acceso inicial se configuró para usar la cola `admin_security`. Con Scale to zero, los trabajos dependen de que el entorno esté despierto; comprobar la operación con una cuenta de prueba antes de entregar una cuenta real. El aprovisionamiento de un tenant nuevo se probó en una base PostgreSQL local aislada; no se ha confirmado todavía el despliegue ni una prueba completa en Cloud.
