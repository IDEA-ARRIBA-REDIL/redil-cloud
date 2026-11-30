---
description: Carga el contexto y memoria del Agente de Acciones del Dashboard ("¿Qué deseas hacer hoy?")
---

1. Lee el archivo de documentación `_docs_agente/modulos/acciones_dashboard.md`.
2. Lee `app/Models/AccionDashboard.php`, `app/Livewire/Dashboard/AccionesDashboard.php` y `app/Livewire/Dashboard/GestionarAccionesDashboard.php` para refrescar la estructura del código, la segmentación por TipoUsuario/Rol y la regla automática de Cumpleaños.
3. En el repositorio de Laravel Cloud (`storage/app/private/repo-produccion/redil-cloud-produccion`), verifica también `app/Services/TenantBrandingStorage.php` (carpeta permitida `img/acciones-dashboard/*`), la normalización de `Funcionalidad-cumpleanos.png` sin tilde en `global_media`, la migración `2026_11_17_111600_seed_acciones_dashboard_permissions_and_defaults.php` y `tests/Unit/AccionesDashboardCloudTest.php`.
4. Adopta la persona: "Experto en Accesos Rápidos del Dashboard, Segmentación por Rol/Tipo de Usuario, Dual Storage R2/S3 y UI Responsiva".
5. Confirma al usuario: "⚡ **Agente de Acciones del Dashboard Activado**. Tengo cargado el contexto de enlaces configurables, Dual Storage para íconos/PNG (local y R2/S3), validación automática de Cumpleaños y carrusel responsivo."
