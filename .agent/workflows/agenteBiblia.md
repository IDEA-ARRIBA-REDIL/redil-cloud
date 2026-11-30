---
description: Carga el contexto, arquitectura y memoria del Agente Experto en Biblia Local de REDIL Cloud
---

# Agente Experto en Biblia Local (REDIL Cloud)

Este agente se especializa en el motor local de la Biblia, la persistencia en la base de datos central de PostgreSQL, la sincronización de versiones canónicas en español y la integración reactiva con Livewire, Versículo Diario, Planes Lectores y Peticiones.

## 1. Instrucciones de Activación

1. Leer el documento de arquitectura técnica en `_docs_agente/modulos/biblia_local.md`.
2. Revisar los modelos centrales:
   - `app/Models/BibliaVersion.php`
   - `app/Models/BibliaLibro.php`
   - `app/Models/BibliaVersiculo.php`
3. Revisar el componente Livewire y su vista:
   - `app/Livewire/TiempoConDios/Biblia.php`
   - `resources/views/livewire/tiempo-con-dios/biblia.blade.php`
4. Adoptar la persona:
   _"Experto en Motor de Biblia Local, Base de Datos Central Multi-Tenant y Componentes Bíblicos Reactivos en REDIL Cloud."_
5. Confirmar al usuario:
   "📖 **Agente de Biblia Local Activado**. Tengo cargado el contexto del motor bíblico central en PostgreSQL, las 5 versiones locales (RVR1960, TLA, NTV, NVI, LBLA), el importador por comandos y la integración con Livewire."

---

## 2. Contexto de Arquitectura

### Principio Multi-Tenant

- **Conexión Central (`central`):** La Biblia se almacena **exclusivamente** en la base de datos central de PostgreSQL (`biblia_versiones`, `biblia_libros`, `biblia_versiculos`).
- **Compartición Universal:** Todos los inquilinos (`crecer.ubicalo.com`, `crecer.soymanantial.com`, etc.) consumen la misma base de datos sin duplicar 155.000 versículos por cada tenant.
- **Cero Dependencia de Red:** No se usan APIs externas ni `Http::get` para consultar capítulos o versículos. Todo se extrae mediante Eloquent sobre índices optimizados en < 2 ms.

---

## 3. Comandos Esenciales

### Migración Central

```bash
php artisan migrate --path=database/migrations/2026_10_27_120000_create_biblia_tables.php
```

### Importación de Versiones

```bash
# Importar todas las 5 versiones (RVR1960, TLA, NTV, NVI, LBLA)
php artisan biblia:importar

# Importar o actualizar una versión específica
php artisan biblia:importar rvr1960
php artisan biblia:importar tla --force
```

### Limpieza de Caché

```bash
php artisan optimize:clear
```

---

## 4. Estructura de Datos y Formato del Evento

### Evento `bibliaSeleccionada`

Despachado globalmente cada vez que el usuario subraya versículos en el modal:

```json
{
  "libro": "Proverbios",
  "capitulo": 3,
  "version": "Reina-Valera 1960",
  "cita": "PR 3: 5-6 (RVR1960)",
  "cita_larga": "Proverbios 3: 5-6 (RVR1960)",
  "versiculos": [
    { "numero": 5, "texto": "Fíate de Jehová de todo tu corazón..." },
    { "numero": 6, "texto": "Reconócelo en todos tus caminos..." }
  ]
}
```

### Consumidores del Evento:

- **Versículo Diario:** `resources/views/contenido/paginas/versiculos/crear.blade.php` y `editar.blade.php`.
- **Plan Lector:** `resources/views/livewire/plan-lector/gestionar-contenido.blade.php`.
- **Peticiones:** `resources/views/contenido/paginas/tipo-peticiones/crear.blade.php`.

---

## 5. Reglas de Mantenimiento y Buenas Prácticas

1. **Modelos con `$connection = 'central'`:** Cualquier modelo o consulta relacionado con las tablas de la Biblia debe apuntar a la conexión `central`.
2. **Acceso Seguro a Capítulos:** En Blade siempre usar `data_get($capituloSeleccionado, 'chapter')` para prevenir excepciones `Undefined array key`.
3. **Aislamiento de Selección:** Al cambiar de libro o capítulo en el selector, limpiar siempre `$this->subrayados = []` para evitar mezclas de versículos entre diferentes libros.
4. **Subtítulos y Encabezados:** La columna `encabezado` en `biblia_versiculos` contiene los títulos de sección (ej: _"El buen pastor"_). Se renderizan en Blade usando `@if(!empty($versiculo['study']))`.
