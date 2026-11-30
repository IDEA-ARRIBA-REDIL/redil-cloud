# Protocolo Maestro: Despliegue Git y Conexión AWS EC2 — `agenteAwsGit`

Este archivo es una guía y protocolo operativo autosuficiente. Si eres un agente de IA en una nueva sesión o un desarrollador trabajando en este proyecto, **lee este documento para entender cómo realizar cambios en local, probarlos en local, verificarlos en el cPanel compartido, publicarlos en GitHub y finalmente actualizar el servidor AWS EC2**.

## Restricción vigente del responsable — 2026-11-25

El responsable autorizó posteriormente actualizar EC2 incluyendo las migraciones nuevas y sus cambios de campos. Esta autorización sustituye la prohibición anterior de ejecutar migraciones para esta entrega. Ejecutar primero las pruebas locales aisladas, revisar cada migración y verificar un respaldo recuperable de código y base de datos antes de aplicarla al tenant previsto.

Los permisos nuevos se deben ejecutar por separado, mediante un seeder aditivo e idempotente que conserve los registros, metadatos y asignaciones existentes. No ejecutar `PermisoSeeder`, seeders generales, `syncPermissions`, revocaciones ni limpiezas de roles. Comparar los registros y asignaciones antes y después. Mantener las personalizaciones propias de EC2. No usar los ejemplos históricos ni `deploy.sh` para ampliar este alcance.

Separar las operaciones de permisos incluidas en las migraciones de acciones del dashboard y cobertura geográfica. La migración `2026_11_24_222000_revoke_solo_ministerio_from_global_admin_roles.php` no debe revocar asignaciones existentes; conservar únicamente su reparación de datos autorizada. El JSON de roles para cuentas nuevas no se ejecuta sobre el cliente. La autorización no incluye reinicializar bases, eliminar usuarios ni ejecutar limpiezas generales.

**Entrega ejecutada:** commit `fbfa7001864c130b22003f0cbd28f5161192a0a5` en local, GitHub `main` y EC2; 162 archivos y siete migraciones del tenant `crecer`, sin pendientes. Se conservaron 43.599 usuarios, 63 roles, los 500 permisos previos y todas sus asignaciones. El seeder separado `AgregarPermisosActualizacion20261125Seeder` agregó únicamente `sedes.opcion_cobertura_geografica_sede` a `Super Administrador` y `Pastor Distrital`: 501 permisos y 3.550 asignaciones de roles al finalizar. El `PermisoSeeder.php` personalizado de EC2 se conservó y no se ejecutó.

Respaldo de esta entrega en `/home/ubuntu/redil-deploy-backups/integracion-20261125-164245/`: `codigo-before.tar.gz`, `crecer-pre-apply.dump` y las comprobaciones `before-verified.json`, `migrations-verified.json`, `permissions-verified.json`. El respaldo se restauró en un PostgreSQL local aislado para probar las migraciones antes de aplicarlas. El cliente PostgreSQL 14 de EC2 no sirve para respaldar el RDS PostgreSQL 16; se utilizó el cliente compatible del Mac mediante túnel privado. Después del despliegue se verificó lectura de los archivos por `www-data`, se retiró el mantenimiento y el login respondió HTTP 200.

---

## 1. Arquitectura y Parámetros del Entorno

El flujo vigente (2026-10-09) conecta cuatro etapas independientes. Local tiene aplicación y BD propias; cPanel es compartido con otro desarrollador y EC2 pertenece al cliente. La regla general se documenta en `ARCHITECTURE.md`, sección 10.0:

```
[Local + BD local] → [pruebas locales] → [SFTP a cPanel compartido]
                   → [verificación en cPanel] → [rama de integración en GitHub]
                   → [revisión y merge a main] → [preflight y actualización en EC2]
```

### Tabla de Configuración de Infraestructura

| Variable | Valor / Ruta | Descripción |
|---|---|---|
| **ID Instancia AWS** | `i-09aeda49745811014` | Instancia privada `Private-Crecer`, verificada el 2026-10-17 |
| **IP privada de aplicación** | `10.10.20.46` | No es el bastión ni el host de PostgreSQL |
| **Bastión AWS** | `i-0b25782401823cef6` / `52.45.107.216` | `Bastion-Host`, usuario SSH `ec2-user` |
| **Puerto local del túnel** | `127.0.0.1:22446` | Reenvío mediante el bastión hacia `10.10.20.46:22` |
| **Usuario SSH** | `ubuntu` | Usuario del sistema operativo en el servidor |
| **Región AWS** | `us-east-1` | Región configurada en AWS CLI |
| **Directorio Servidor** | `/var/www/html/redil-cloud` | Ruta absoluta de la aplicación en el servidor |
| **Repositorio Remoto** | `https://github.com/IDEA-ARRIBA-REDIL/redil-cloud.git` | Origen remoto en GitHub |
| **Rama Principal** | `main` | Rama de despliegue |
| **Mecanismo Conexión** | AWS EC2 Instance Connect mediante bastión | Dos conexiones: bastión público y EC2 privado mediante puerto local |


### Conexión vigente por AWS CLI (verificada el 2026-10-17)

La instancia anterior `i-0a846e8fb50d9a003` está detenida. No basta con sustituir su ID: el nuevo EC2 no tiene IP pública. Mantener las credenciales y la región actuales de AWS CLI; el destino y el túnel se indican en los comandos. No cambiar el `.env` de Laravel para acceder por SSH.

**Terminal 1 — abrir y mantener la sesión del bastión:**

```bash
aws ec2-instance-connect ssh \
  --instance-id i-0b25782401823cef6 \
  --os-user ec2-user \
  --connection-type direct \
  --local-forwarding 127.0.0.1:22446:10.10.20.46:22 \
  --region us-east-1
```

Dejar esta terminal abierta en el bastión. El puerto local solo escucha en `127.0.0.1`. Si está ocupado, no reutilizar un túnel desconocido: elegir otro puerto y actualizar `--ssh-port` en la segunda conexión.

**Terminal 2 — entrar al EC2 de la aplicación:**

```bash
aws ec2-instance-connect ssh \
  --instance-id i-09aeda49745811014 \
  --instance-ip 127.0.0.1 \
  --ssh-port 22446 \
  --os-user ubuntu \
  --connection-type direct \
  --region us-east-1
```

En el primer acceso desde un equipo nuevo, comprobar la identidad SSH interactivamente antes de canalizar comandos. La huella ED25519 observada en esta sesión fue `SHA256:WoLZVKoAZ4xjK1BC73Ppd16BCeW/dx2fMC91NUonNF8`. Si cambia, confirmar con infraestructura; no desactivar la comprobación ni borrar entradas automáticamente. `hostname` debe mostrar `ip-10-10-20-46` y `id -un`, `ubuntu`.

#### Validación del servidor antes de revisar código o actualizar

El responsable confirmó el 2026-10-17 que pudo conectarse con este procedimiento. Usar las dos terminales descritas arriba para futuras revisiones y actualizaciones. La terminal 2 debe abrirse desde el Mac, no desde la sesión SSH del bastión.

| Consola | Destino | Uso |
|---|---|---|
| `ec2-user@ip-10-10-0-114` | Bastión | Mantener el túnel abierto; aquí no está la aplicación y `/var/www/html` puede no existir |
| `ubuntu@ip-10-10-20-46` | EC2 privado `Private-Crecer` | Revisar el código y ejecutar las operaciones autorizadas sobre la aplicación |

Antes de cualquier operación sobre código, ejecutar en la terminal 2:

```bash
hostname
id -un
```

Continuar únicamente si devuelven `ip-10-10-20-46` y `ubuntu`, respectivamente. Después verificar el directorio y el estado del código:

```bash
cd /var/www/html/redil-cloud && pwd && git status --short && git log -1 --oneline
```

`pwd` debe devolver `/var/www/html/redil-cloud`. Si el destino o la ruta no coinciden, detenerse y revisar la conexión; no crear el directorio en el bastión ni cambiar permisos para resolver ese error. Los cambios locales del servidor deben conservarse y evaluarse conforme al preflight antes de actualizar. Esta validación acredita el acceso al servidor, no la salud de la aplicación ni autorización para desplegar, ejecutar migraciones o modificar datos.

**Comandos no interactivos:** todos los ejemplos remotos de este documento requieren el túnel de la terminal 1 activo y la identidad SSH verificada. Ejecutarlos desde el equipo local, no desde la consola del bastión. Cerrar primero la sesión del EC2 y luego la del bastión al terminar.

El acceso directo con `--connection-type eice` mediante `eice-06557554eec8da83f` falló con `Unable to connect to target`; no tratarlo como ruta funcional hasta que infraestructura lo verifique. El acceso por bastión sí se comprobó.

La configuración de BD leída en el nuevo EC2 conserva `crecer-prod-cluster.cluster-cu90pdojsxhx.us-east-1.rds.amazonaws.com:5432`, base `redil_central`. Se comprobó conectividad TCP desde el bastión al puerto 5432; esto no acredita autenticación con credenciales de DBeaver. En DBeaver, conservar el bastión público y el endpoint RDS.

---

## 2. Reglas de Oro para el Agente de IA

> [!IMPORTANT]
> **Modo no interactivo para comandos remotos**:
> El comando `aws ec2-instance-connect ssh` por defecto abre una terminal interactiva (TTY). Canaliza comandos preparados y revisados mediante entrada estándar. Comprueba el código de salida; no asumas que un túnel SSH abierto implica que el comando remoto terminó bien.

> [!WARNING]
> **Permisos de red**:
> `git fetch`, `git push` y `aws ec2-instance-connect` requieren acceso de red y credenciales. Usar los permisos que solicite el entorno; esta guía no autoriza saltarse sus controles.

1. **Revisar el alcance completo antes de seleccionar archivos**: Inventariar todos los cambios pendientes, incluidos los sincronizados desde cPanel y los archivos nuevos. Si el usuario pide todos los cambios de código pendientes, incluir todos los elegibles aunque pertenezcan a otros módulos o no se hayan editado en el chat. Agregarlos explícitamente; no usar `git add .` a ciegas. Aplicar las exclusiones indicadas por el usuario y explicar cualquier archivo de código que quede fuera.
2. **Formateo obligatorio con Laravel Pint**: Si modificas archivos `.php`, corre siempre en local:
   ```bash
   vendor/bin/pint --dirty --format agent
   ```
3. **Base de datos**: No ejecutar en EC2 migraciones, seeders, comandos de sincronización de datos ni tareas que escriban en la base por el mero hecho de actualizar código. Si el código nuevo requiere tablas o columnas pendientes, detener el despliegue de ese lote hasta tener un plan de migración autorizado y probado. Nunca ejecutar `migrate:fresh`.
4. **Estado propio de EC2**: Antes de integrar en `main`, comprobar `git status` y comparar los archivos que tocaría el nuevo commit. El 2026-10-06 EC2 tenía cambios locales en `database/seeders/PermisoSeeder.php`, numerosos recursos de `storage/` y datos de seeders; conservarlos. No usar `git checkout --`, `git reset --hard`, `git clean` ni un `stash` masivo como solución automática.
5. **Permisos de Manantial**: El seeder en EC2 selecciona el rol `Super Administrador` y asigna permisos de gamificación; el archivo local utiliza `Super Administrador Prueba` y difiere en asignaciones. No reemplazar ni ejecutar el seeder en EC2 hasta reconciliar esa diferencia y validar su efecto en los roles existentes.

### Antecedente del 6 de octubre de 2026: migraciones y permisos delimitados

Las autorizaciones de este apartado corresponden a esa liberación histórica. No autorizan ejecutar de nuevo seeders ni modificar permisos en entregas posteriores; prevalecen las instrucciones vigentes del usuario.

El responsable autorizó agregar las columnas y tablas nuevas y los seis permisos de configuración, con la condición de conservar usuarios, registros y permisos ya asignados. El lote de integración retiró el cambio masivo de `PermisoSeeder.php`, por lo que el `PermisoSeeder.php` personalizado de EC2 no debe reemplazarse. El respaldo privado de esa liberación del esquema tenant `crecer_2025` está en `/home/ubuntu/redil-deploy-backups/crecer-20261006-170418.dump`; `pg_restore --list` lo verificó. Crear un respaldo vigente antes de futuras migraciones.

- `php artisan tenants:migrate --tenants=crecer --force --no-interaction` ejecuta exclusivamente migraciones tenant pendientes. No llama a `UserSeeder`, `TenantDatabaseSeeder` ni a `PermisoSeeder`. Las tres migraciones nuevas agregan cuatro columnas y seis tablas; no contienen instrucciones que actualicen o borren filas de usuarios.
- `sudo -n -u www-data php artisan tenants:seed --class=AgregarPermisosConfiguracionSeeder --tenants=crecer --force --no-interaction` ejecuta únicamente ese seeder delimitado: crea los seis permisos que faltan y los asigna a los roles existentes `Super Administrador` y `Super Administrador Prueba`, sin sincronizar ni retirar otros permisos. Ejecutarlo como `www-data` en EC2: el archivo de caché de Spatie para `crecer` pertenece a ese usuario y una ejecución como `ubuntu` puede dejar permisos nuevos en la base de datos pero invisibles para la aplicación. Comprobar que la caché tenant se limpió y que `hasPermissionTo()` reconoce cada permiso en un proceso nuevo. No ejecutar `tenants:seed` sin `--class`, `db:seed`, `UserSeeder`, `TenantDatabaseSeeder`, `PermisoSeeder` ni `NuevoTenantSeeder` en esta liberación.
- Antes de activar código que consulta las columnas/tablas nuevas, publicar solo las tres migraciones, simularlas con `--pretend`, ejecutarlas para `crecer`, comprobar esquema y número de usuarios, y después integrar el código funcional. No ejecutar otros seeders, comandos de jerarquía de grupos ni trabajos de informes por el mero despliegue.

### Procedimiento recurrente para cambios de permisos de un tenant

1. **Identificar el destino antes de escribir**: comprobar en la tabla central de dominios qué tenant atiende la URL y en ese tenant verificar `id`, `name`, `titulo` y `guard_name = web` de cada permiso, además de los nombres e ID de los roles receptores. El ID del rol que se está editando en pantalla no necesariamente es el rol activo del operador. En Manantial, `crecer.soymanantial.com` corresponde a `crecer`; no usar otro dominio como prueba de salud de ese tenant.
2. **Preparar un cambio idempotente y limitado**: crear/buscar cada permiso por `name` + `guard_name`, y usar `titulo` solo como etiqueta visible. Asignar mediante un seeder específico a los roles existentes acordados, sin crear roles implícitamente ni usar `syncPermissions()` para reemplazar sus asignaciones. Probar la segunda ejecución del seeder y comprobar que usuarios, permisos ajenos y asignaciones previas se conservan. No ejecutar `PermisoSeeder`, `UserSeeder`, `TenantDatabaseSeeder` ni `tenants:seed` sin `--class` por un cambio puntual.
3. **Preflight y respaldo**: revisar el diff y los permisos actualmente existentes en EC2; guardar un respaldo actualizado del esquema afectado y validar `pg_restore --list`. Registrar conteos de usuarios, permisos y asignaciones de roles antes/después. Si también hay migraciones, simular exactamente el tenant afectado con `tenants:migrate --tenants=crecer --pretend --no-interaction` antes de aplicar las autorizadas.
4. **Ejecutar como propietario de la caché**: en este EC2 el caché de Spatie es de archivos y la entrada `spatie.permission.cache.tenant.crecer` pertenece a `www-data`. Ejecutar el seeder delimitado como `www-data` desde `/var/www/html/redil-cloud`, por ejemplo `sudo -n -u www-data php artisan tenants:seed --tenants=crecer --class=AgregarPermisosConfiguracionSeeder --force --no-interaction`. Ejecutarlo como `ubuntu` puede escribir en PostgreSQL pero dejar intacta la caché. No usar `optimize:clear` ni `permission:cache-reset` sin contexto tenant como sustituto de esta comprobación.
5. **Verificar en un proceso nuevo de `www-data`**: comprobar que la clave del `PermissionRegistrar` corresponde al tenant, que la cantidad de permisos cacheados coincide con la base de datos y que `hasPermissionTo()` reconoce los permisos en cada rol receptor. Confirmar que el reset de caché se realizó; si falla por propiedad/permisos del archivo, corregir el usuario de ejecución antes de repetir. Si cambió una vista Blade, compilarla como `www-data` y comprobar la pantalla autenticada con el usuario responsable.
6. **Resolver etiquetas duplicadas sin borrar a ciegas**: la vista «Otros Permisos» lista filas de `permissions`, y dos `name` distintos pueden compartir un mismo `titulo`. Comparar `id`, `name`, `guard_name`, asignaciones en `role_has_permissions` y `model_has_permissions`, y referencias en el código. Borrar solo con autorización explícita, respaldo reciente y validación transaccional del ID/nombre exactos; después verificar que el permiso válido y la caché permanezcan correctos. El 2026-10-06 se eliminó solo el ID 491 de `crecer` (nombre erróneo igual a un comando Artisan, sin asignaciones); se conservó el ID 493 `gamificacion.habilitar_gamificacion`. Respaldo previo: `/home/ubuntu/redil-deploy-backups/crecer-before-permission-491-20261006-201756.dump`.

---

## 3. Flujo de Trabajo Paso a Paso

### Paso 1: Verificación y Preparación en Local
Revisa qué archivos se han cambiado y asegúrate de que el código PHP cumpla con el estándar:

```bash
# 1. Revisar rama, estado y commits nuevos en GitHub
git status -sb
git fetch origin main

# 2. Formatear código PHP del lote de manera controlada
vendor/bin/pint --dirty --format agent

# 3. Inspeccionar cambios y comprobar sintaxis/pruebas pertinentes
git diff path/al/archivo.php
```

---

### Paso 1.0: Inventario y alcance de la entrega

Antes de preparar el commit, revisar el inventario completo:

```bash
git status --short --untracked-files=all
git diff --name-status
git diff --cached --name-status
git ls-files --others --exclude-standard
```

- Interpretar «todos los cambios de código pendientes» como todo el código elegible del inventario, incluidos los archivos descargados de cPanel. No limitarlo a los archivos modificados durante el chat ni a un módulo concreto.
- No usar las fechas de modificación como prueba de qué se descargó «hoy»: SFTP puede conservar fechas antiguas. Comparar contenido y diferencias contra Git. Si falta información para delimitar un lote por fecha u origen, mostrar el inventario y aclarar únicamente ese alcance.
- Presentar un resumen de módulos y archivos incluidos, exclusiones y motivos, migraciones y dependencias necesarias. Continuar con la autorización ya concedida; pedir aclaración solo si queda una ambigüedad que cambia el lote.
- Si el usuario indica «sin tocar permisos», excluir cambios de seeders y comandos de permisos, asignaciones, edición de permisos y reglas de acceso. Conservar los archivos personalizados de EC2 y comprobar antes/después las tablas de permisos, roles y asignaciones. Autorizar migraciones no autoriza seeders ni cambios de permisos.
- Antes del commit, comprobar que cada archivo elegible del inventario está incluido o tiene una exclusión explícita. Revisar también archivos nuevos y cambios ya preparados en el índice. Los secretos, archivos de usuarios y artefactos temporales siguen excluidos.
- Al terminar, informar el commit desplegado, los módulos o cantidad de archivos entregados, migraciones ejecutadas, exclusiones pendientes y validaciones realizadas. Verificar que local, `origin/main` y EC2 correspondan al mismo commit, conservando los cambios locales excluidos.

### Paso 1.0.1: Protocolo de Bajo Consumo de Tokens al sincronizar cPanel ↔ Local ↔ Git ↔ EC2

Para evitar que el agente de IA consuma decenas de miles de tokens leyendo miles de archivos o programando scripts desde cero en cada conversación, es **obligatorio** seguir este flujo de 4 reglas:

1. **Prohibido leer archivos para descubrir si cambiaron (usar Manifiesto SHA-256 en 1 comando):**
   - Ejecutar siempre primero el script reutilizable del proyecto:
     ```bash
     python3 .agent/scripts/sync_cpanel.py --status
     ```
   - Este script calcula en 1 sola llamada SSH (`SSH_ASKPASS_REQUIRE=force`) los hashes `SHA-256` exactos y normalizados (ignorando diferencias de solo espacios o formato de Laravel Pint) entre cPanel y Local, e imprime únicamente un JSON compacto con:
     - `only_local` (archivos nuevos en Local),
     - `only_cpanel` (archivos nuevos en cPanel),
     - `modified_real` (archivos con cambios reales de código, descartando automáticamente los que solo difieren por formato Pint).
2. **Prohibido leer archivos completos de miles de líneas cuando hay diferencias (`--diff` quirúrgico):**
   - Si un archivo figura en `modified_real` y se necesita inspeccionar qué cambió entre cPanel y Local, usar:
     ```bash
     python3 .agent/scripts/sync_cpanel.py --diff ruta/relativa/Archivo.php
     ```
   - Esto devuelve exclusivamente el `diff -w -U3` (las líneas exactas que cambiaron), sin cargar las 3.000–5.000 líneas del controlador en el contexto del modelo.
3. **Transferencia por lote `.tar.gz` con respaldo automático (sin abrir archivo por archivo en el chat):**
   - Los archivos que solo existen o cambiaron en un lado se respaldan y transfieren en un único archivo `.tar.gz` por SSH y se validan por `SHA-256` y `php -l`, sin imprimir su código fuente en la conversación.
4. **Comparación silenciosa en Git y EC2 (`--name-status` primero):**
   - Nunca ejecutar `git diff` global sin rutas. Consultar primero `git status -s` y `git diff --name-status` (o `git diff --stat`), y en EC2 cruzar únicamente la lista de rutas modificadas antes del `git pull --ff-only`.

### Paso 1.1: Promoción y verificación en cPanel compartido

Antes de publicar el lote para EC2, completar las pruebas locales y promover solo sus archivos elegibles a cPanel usando el perfil de `.vscode/sftp.json` y las comprobaciones de `ARCHITECTURE.md`, sección 10.1. Comparar el estado remoto con su referencia, preservar cambios del compañero, respaldar los archivos reemplazados y verificar la transferencia. No copiar `.env`, credenciales, BD, dependencias ni archivos de usuarios entre ambientes.

Verificar en cPanel el flujo afectado con el tenant y rol adecuados. Si falla, corregir localmente, repetir las pruebas y volver a verificar en cPanel. Registrar el contenido exacto aprobado; la rama publicada debe corresponder a ese lote. No avanzar a la entrega por GitHub ni a EC2 basándose solo en que SFTP terminó correctamente. Las operaciones Git y de EC2 conservan sus autorizaciones específicas; esta guía no las dispara automáticamente.

---

### Paso 2: Rama, commit y revisión en GitHub
Crear una rama de integración a partir de `main` actualizado. Los cambios pendientes que ya están en el árbol de trabajo se conservan al crear la rama. Revisar la lista antes de agregar: excluir `.ftpquota`, credenciales, `storage/`, logs, artefactos temporales y cambios ajenos al lote. Los archivos nuevos se agregan explícitamente. Subir primero la rama, revisar su diff y luego integrar en `main` por fast-forward o PR. Confirmar que `origin/main` sigue en el commit esperado antes del merge. No usar `git add .` ni `git push origin main` como atajo desde una rama sin revisar.

```bash
git switch -c codex/integracion-ec2-AAAAMMDD
git add ruta/archivo1.php ruta/archivo2.blade.php
git diff --cached --check
git diff --cached --stat
git commit -m "feat(modulos): integrar cambios revisados"
git push -u origin codex/integracion-ec2-AAAAMMDD
```

---

### Paso 3: Preflight de EC2
Antes de actualizar el servidor, confirmar la rama y commit actuales, el estado de archivos locales, un respaldo recuperable de código y base de datos conforme a su operación, espacio disponible, ventana de mantenimiento y reversión. Comparar especialmente `PermisoSeeder.php` y cualquier ruta de `storage/` incluida en el nuevo commit. Si hay un archivo local que Git reemplazaría, detenerse y resolverlo por archivo preservando su contenido; nunca forzar el `pull`. Verificar también si la versión nueva requiere migraciones: sin autorización para alterar la BD, mantener EC2 en la versión previa o preparar un lote compatible sin esas dependencias.

### Paso 4: Despliegue controlado en el Servidor AWS EC2
Solo después de pasar el preflight, actualizar mediante EC2 Instance Connect. `--ff-only` evita crear merges accidentales en el servidor. Ejecutar una comprobación de salud y revisar errores/colas tras el cambio.

```bash
echo "cd /var/www/html/redil-cloud && git pull --ff-only origin main" | aws ec2-instance-connect ssh --instance-id i-09aeda49745811014 --instance-ip 127.0.0.1 --ssh-port 22446 --os-user ubuntu --connection-type direct --region us-east-1
echo "cd /var/www/html/redil-cloud && php artisan view:clear" | aws ec2-instance-connect ssh --instance-id i-09aeda49745811014 --instance-ip 127.0.0.1 --ssh-port 22446 --os-user ubuntu --connection-type direct --region us-east-1
```

### Paso 5: Comandos condicionales y aprobados
Si cambian rutas o configuración, determinar primero las cachés activas y ejecutar únicamente las limpiezas necesarias. Migraciones y seeders quedan fuera de este procedimiento automático; requieren una liberación separada, probada y autorizada.

```bash
# Si cambiaste configuraciones o rutas:
echo "cd /var/www/html/redil-cloud && php artisan optimize:clear" | aws ec2-instance-connect ssh --instance-id i-09aeda49745811014 --instance-ip 127.0.0.1 --ssh-port 22446 --os-user ubuntu --connection-type direct --region us-east-1

```

---

## 4. Regla para publicación rápida

No combinar `push`, `pull` y limpieza de cachés en un solo comando. Cada transición requiere comprobar el resultado de la anterior; omitir el preflight puede sobrescribir o bloquear cambios locales de EC2.

---

## 5. Comandos de Diagnóstico Remoto en el Servidor

Úsalos cuando necesites verificar el estado del servidor sin entrar interactivamente:

### Inspeccionar Estado de Git en Servidor
```bash
echo "cd /var/www/html/redil-cloud && git status -s && git log -1 --oneline" | aws ec2-instance-connect ssh --instance-id i-09aeda49745811014 --instance-ip 127.0.0.1 --ssh-port 22446 --os-user ubuntu --connection-type direct --region us-east-1
```

### Monitorear Logs de Errores de Laravel
```bash
echo "tail -n 50 /var/www/html/redil-cloud/storage/logs/laravel.log" | aws ec2-instance-connect ssh --instance-id i-09aeda49745811014 --instance-ip 127.0.0.1 --ssh-port 22446 --os-user ubuntu --connection-type direct --region us-east-1
```

### Consultar Recursos (Memoria y Espacio en Disco)
```bash
echo "df -h / && free -m" | aws ec2-instance-connect ssh --instance-id i-09aeda49745811014 --instance-ip 127.0.0.1 --ssh-port 22446 --os-user ubuntu --connection-type direct --region us-east-1
```

---

## 6. Resolución de Problemas Comunes

### Conflicto al actualizar el Servidor
Si Git informa que un archivo local sería reemplazado, registrar el archivo y comparar las dos versiones. Respaldar su contenido fuera del árbol de trabajo antes de cualquier reconciliación. Para `PermisoSeeder.php`, conservar los roles y permisos actualmente configurados en EC2; no asumir que el seeder local puede sustituirlo. Los archivos de `storage/` contienen datos propios del servidor y no se descartan para conseguir un árbol Git limpio. Resolver un conflicto exige una decisión por archivo y nueva verificación de integridad antes de reintentar el despliegue.
