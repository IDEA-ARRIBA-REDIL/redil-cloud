# Agente del menú principal de REDIL Cloud

**Personalización del menú** · 27 de noviembre de 2026

Este desarrollo permite que cada iglesia personalice su barra lateral principal y agregue enlaces propios. El catálogo parte del menú que existía antes del editor, con sus nombres, íconos, rutas, grupos y reglas de acceso. El editor está en **Configuración → Personalización del menú**.

- Ruta del editor en el tenant `/configuracion/menu-principal`.
- Nombre de la ruta `configuracion.menu-principal`.
- [Editor en Crecer local](http://crecer.localhost:8000/configuracion/menu-principal) con **Super Administrador** como rol activo.
- **Alcance** del catálogo y del editor en la barra lateral vertical principal. El layout sigue eligiendo el menú propio de Escuelas cuando la página declara `isEscuelasModule`. [Layout principal](resources/views/layouts/contentNavbarLayout.blade.php)

## Uso del editor

| Operación | Comportamiento |
|---|---|
| Editar una entrada del sistema | Permite cambiar nombre, ícono Tabler, orden y estado. Los campos de nombre, ícono y orden vacíos usan el valor predeterminado. |
| Ocultar una entrada o un grupo | Al desactivar un grupo se oculta la rama completa. Al reactivarlo reaparecen los submenús permitidos con sus ajustes guardados. **Configuración** está protegida de la desactivación. |
| Restaurar predeterminado | Retira los ajustes de esa entrada y vuelve a resolver su nombre, ícono, estado y orden desde el catálogo. |
| Crear un enlace propio | Requiere nombre, ícono, posición y una URL HTTPS completa. El enlace se incorpora al nivel principal y se abre en una pestaña nueva. El destino conserva su propia autorización. |
| Elegir quién ve un enlace propio | **Todos los usuarios autenticados** o **Roles seleccionados**. En el segundo caso se evalúa exclusivamente el rol activo. La lista requiere al menos un rol vigente del tenant. |
| Buscar | El buscador filtra por nombre visible, incluidos nombres personalizados y enlaces propios. Ignora mayúsculas y tildes. Una coincidencia en un submenú conserva su grupo. Una coincidencia en el nombre del grupo muestra sus hijos. |
| Reordenar | Arrastrar desde el ícono o usar **Subir** y **Bajar**. Un grupo se mueve con sus submenús. Cada submenú se reordena dentro de su grupo. El editor guarda al soltar y la barra lateral toma el orden al recargar o navegar. |

## Arquitectura

### Catálogo y resolución

1. [config/menu_principal.php](config/menu_principal.php) contiene las entradas del sistema. La clave es la identidad del elemento, por ejemplo `personas.listado`. El nombre visible, la URL resultante y el ícono pueden evolucionar. Al conservar la clave se mantienen las personalizaciones de cada iglesia.
2. [MenuPrincipal](app/Services/MenuPrincipal.php) construye el árbol. `paraUsuario()` combina los valores predeterminados con los ajustes del tenant, resuelve los destinos, filtra por rol activo y ordena los hermanos. `arbolParaGestion()` reúne las entradas del sistema y los enlaces propios, incluidos los inactivos, para el editor.
3. [verticalMenu.blade.php](resources/views/layouts/sections/menu/verticalMenu.blade.php) renderiza la barra lateral y pasa la configuración de la iglesia al parcial del logo. [entradasPrincipal.blade.php](resources/views/layouts/sections/menu/entradasPrincipal.blade.php) renderiza las entradas y sus hijos con las clases activas correspondientes.
4. El catálogo es la carga inicial. Si las tablas del módulo aún están pendientes, la barra lateral resuelve sus valores de código. El editor necesita tener la migración aplicada y devuelve `503` si el módulo todavía no está disponible.

#### Comportamientos que conserva el catálogo

- **Consolidación** toma su nombre predeterminado de `Helpers::termino('consolidacion')`. El nombre específico guardado para el menú tiene prioridad. [Terminología del tenant](app/Helpers/Helpers.php)
- **Personas** incorpora formularios de los tipos `1` y `4`. Sus claves siguen `personas.formulario-<id>`. Se muestran según el rol activo, el permiso de creación y `puedeSerOperadoPor()`. La etiqueta del formulario es el valor predeterminado.
- **Mi grupo**, **Nueva cita** e **Iglesia → Configuración** conservan sus parámetros dinámicos. **Escuelas** abre el módulo en otra pestaña y **Cerrar sesión** utiliza el formulario POST del layout.
- Las reglas de visibilidad del catálogo sirven para presentar la navegación. Mantener la autorización del módulo en su propia ruta, controlador o componente.

### Editor y orden

- [ConfiguracionController](app/Http/Controllers/ConfiguracionController.php) registra la tarjeta y autoriza la vista. La ruta vive en [routes/app.php](routes/app.php). [La página Blade](resources/views/contenido/paginas/configuracion/menu-principal.blade.php) entra a [GestionarMenuPrincipal](app/Livewire/Configuracion/GestionarMenuPrincipal.php), el componente Livewire que valida y guarda.
- [La vista del editor](resources/views/livewire/configuracion/gestionar-menu-principal.blade.php) mantiene la búsqueda y el formulario. [El parcial recursivo](resources/views/livewire/configuracion/menu-principal-entradas.blade.php) muestra los controles de arrastre, las flechas y la relación visual entre grupos y submenús.
- La página carga la versión de [SortableJS que ya compila Vite](resources/assets/vendor/libs/sortablejs/sortable.js). Alpine crea una instancia por lista. Cada movimiento envía la clave de origen, la clave de referencia y si va después de esa referencia. Livewire aplica el orden definitivo.
- El servicio calcula la posición sobre la lista completa de hermanos, incluso si el editor está filtrado. Ordena entradas principales y enlaces propios con el mismo campo. Si hay espacio entre sus vecinos, modifica únicamente la posición del elemento movido. Si hay órdenes empatados o consecutivos, redistribuye las posiciones de ese nivel. La operación es transaccional y en PostgreSQL serializa los movimientos concurrentes por esquema tenant. Los cambios de posición preservan nombre, ícono, estado y asignaciones.
- El orden manual admite enteros entre `0` y `1 000 000`. Los valores de código se generan en pasos de diez por nivel. Ante un empate, el catálogo mantiene el orden de declaración y los enlaces mantienen el orden de ID después de las entradas del sistema.

## Persistencia por iglesia

Las tres tablas se crean mediante la [migración tenant del menú](database/migrations/tenant/2026_11_27_101543_create_menu_principal_tables.php).

| Tabla | Datos e invariantes |
|---|---|
| `personalizaciones_menu` | `clave` única y ajustes opcionales de `nombre`, `icono`, `orden` y `activo`. Los valores `NULL` heredan el catálogo. [Modelo](app/Models/PersonalizacionMenu.php) |
| `enlaces_menu` | Entradas propias con clave de navegación `enlace-<id>`, nombre, ícono, URL, orden, estado y visibilidad `todos` o `roles`. [Modelo y consulta de visibilidad](app/Models/EnlaceMenu.php) |
| `enlace_menu_rol` | Vincula `enlace_menu_id` con `rol_id`. La combinación es única. Si se elimina el último rol permitido de un enlace restringido, el enlace queda oculto hasta configurar su visibilidad de nuevo. |

## Permiso de administración

El permiso es `configuraciones.subitem_menu_principal` en el guard `web`. La tarjeta, la ruta y el `boot()` de Livewire consultan el rol activo mediante [PermisosCuentaInicial](app/Services/PermisosCuentaInicial.php). Así una caché de Spatie anterior no hace que la tarjeta desaparezca aunque el permiso esté asignado.

El [seeder AgregarPermisoGestionMenuPrincipalSeeder](database/seeders/AgregarPermisoGestionMenuPrincipalSeeder.php) crea el permiso de forma idempotente y lo añade a los roles existentes que reconoce. Busca `Administrador iglesia`, `Super Administrador REDIL`, `Super Administrador`, `Súper Administrador` y `Super Administrador Prueba`. Limpia la caché de Spatie al finalizar y conserva las asignaciones y metadatos existentes. En Crecer local se verificó la asignación a **Super Administrador**. El acceso a **Configuración** también usa el permiso existente `configuraciones.item_configuraciones`.

El aprovisionamiento de iglesias nuevas llama al seeder desde [CuentaInicialTenantSeeder](database/seeders/CuentaInicialTenantSeeder.php), [NuevoTenantSeeder](database/seeders/NuevoTenantSeeder.php) y [TenantDatabaseSeeder](database/seeders/TenantDatabaseSeeder.php). Para una iglesia existente se ejecuta únicamente el seeder específico de este permiso.

## Activación local y pruebas

Desde la raíz del proyecto, con la aplicación apuntando a PostgreSQL local y al tenant de ensayo previsto, ejecutar por separado la migración y el seeder. El ejemplo usa `crecer`.

```bash
php artisan tenants:migrate --tenants=crecer \
  --path="$(pwd)/database/migrations/tenant/2026_11_27_101543_create_menu_principal_tables.php" \
  --realpath --no-interaction
```

```bash
php artisan tenants:seed --tenants=crecer \
  --class=AgregarPermisoGestionMenuPrincipalSeeder --no-interaction
```

Prueba dirigida con una base y almacenamiento aislados. [MenuPrincipalTest](tests/Feature/MenuPrincipalTest.php) crea su esquema SQLite en memoria y su almacenamiento temporal.

```bash
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: \
  CACHE_STORE=array SESSION_DRIVER=array \
  php vendor/bin/phpunit --do-not-cache-result tests/Feature/MenuPrincipalTest.php
```

### Evidencia de verificación

- El catálogo coincidió con la barra anterior en **577 comparaciones** en un entorno aislado. Se usaron los **63 roles** de Crecer local y un rol sintético con todos los permisos. Se compararon nombres, íconos, orden, destinos y estados de navegación.
- La corrida dirigida con las pruebas del menú, permisos de Configuración y Rueda de la Vida pasó **29 pruebas y 237 aserciones** el 27 de noviembre de 2026. Cubre el logo, los valores iniciales, búsqueda, arrastre en el servidor, permisos, restauración y visibilidad por rol activo.
- Se verificó en Chrome, con datos de ensayo, que la lista principal y las listas de submenús inicializan SortableJS y que un movimiento envía la llamada de Livewire esperada.

## Diagnóstico rápido

| Síntoma | Qué revisar |
|---|---|
| Falta la tarjeta en Configuración | Confirma el tenant, el rol activo y el permiso `configuraciones.subitem_menu_principal` en `web`. Revisa que la tarjeta y el editor usen la comprobación activa de `PermisosCuentaInicial`. |
| El editor devuelve `403` o `503` | `403` corresponde a autorización. `503` señala el estado de la migración del menú en el esquema del tenant. |
| `Undefined variable $configuracion` en el logo | Revisa que `verticalMenu.blade.php` pase `Configuracion::find(1)` a [macros.blade.php](resources/views/_partials/macros.blade.php) con el contexto `menu_general`. La prueba de regresión cubre el logo personalizado y el predeterminado. |
| Spatie indica que no existe un permiso que aparece en la lista | Comprueba primero `name`, `guard_name` y asignación en la base del tenant. El [editor de roles](app/Livewire/RolesPrivilegios/EditarPermisos.php) resuelve los permisos persistidos para asignar y el [indicador de la vista](resources/views/livewire/roles-privilegios/editar-permisos.blade.php) usa los IDs ya cargados del rol activo. |
| Las flechas mueven entradas y el arrastre no responde | Verifica que la página haya cargado el asset de SortableJS de Vite y que Alpine haya inicializado las listas. Para cada movimiento, verifica que el origen y la referencia sean hermanos. |
| Un enlace propio se ve en el editor y falta en la barra lateral | Revisa su estado, su visibilidad y el rol activo del usuario. Tras reordenar, la barra lateral carga el orden guardado al recargar o navegar. |

## Estado de promoción

El editor, su migración y su permiso se instalaron y probaron en **Crecer local**. La promoción del menú a cPanel, GitHub y EC2 queda pendiente en esta entrega. Para retomarla, seguir el flujo de [ARCHITECTURE.md](ARCHITECTURE.md#100-flujo-vigente-de-desarrollo-y-promoción-2026-10-09) y la restricción vigente de [agenteAwsGit.md](agenteAwsGit.md). Revisar el alcance y un respaldo recuperable antes de migrar el tenant. Aplicar por separado el seeder aditivo y comprobar que las asignaciones existentes se conservan.
