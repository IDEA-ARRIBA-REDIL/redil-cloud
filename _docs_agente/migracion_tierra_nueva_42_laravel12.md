# Migración de Tierra Nueva de REDIL 4.2 a Laravel 12 y Laravel Cloud

**Cierre del ensayo: 16 de noviembre de 2026.** Se conservaron los IDs de las 4.214 fichas de personas y los 410 grupos de origen. Para cada asignación importada de encargado o integrante se comprobó la coincidencia de tres valores: el ID de la asignación, el de la persona y el del grupo. La verificación del gráfico se hizo por separado, comparando las conexiones visibles con un recorrido calculado desde la copia 4.2.

## Origen, destino y alcance

| Elemento | Valor del ensayo |
|---|---|
| Respaldo original | `tierracpanel_db.sql`, SHA-256 `801b4f6bd27a9d720f657a2e2621ced0b8ed5b9a698f101cae0b97eb55571768` |
| Copia de consulta | `origen.sqlite`, extracción local de 226 tablas y 412.394 filas |
| Destino | PostgreSQL local, puerto `55436`, base `redil_tierranueva_local`, esquema `tenanttierranueva` |
| Aplicación | Tenant `tierranueva`, servido por `tierranueva.localhost:8016` |
| Alcance funcional comprobado | Personas, cuentas, grupos, sedes, parentescos, encargados, integrantes, roles y crecimiento. Las demás tablas del respaldo quedaron disponibles para consulta en la extracción. |

Los nombres de scripts e informes de esta guía corresponden al directorio privado local `storage/app/private/tierranueva/`. Sus archivos pueden contener datos personales o material de acceso. La guía se puede compartir sin adjuntar ese directorio.

## Cómo se conservaron las identidades

1. **Extraer el origen.** `extract.py` leyó los datos del SQL, creó la copia SQLite y registró el inventario y la huella del archivo en `origen.json`. Las comparaciones posteriores abrieron SQLite en modo de solo lectura.
2. **Registrar la plantilla y cargar.** Se inventariaron los registros preexistentes de Laravel. La primera carga, preparada por `migrar.py`, generó mapas entre el origen y las claves provisionales del destino. Se conservó un respaldo local previo a la corrección de IDs en `antes-ids-originales.dump`.
3. **Reservar las claves de 4.2.** `conservar_ids.py` armó un plan por tabla. Devolvió a cada registro importado su clave original y reubicó las filas de plantilla que ocupaban una clave reservada. Por ejemplo, en la primera carga el pastor con `asistente_id = 3` había quedado en `users.id = 5`. En el resultado final esa ficha tiene `users.id = 3` y `asistente_id = 3`.
4. **Trasladar las referencias junto con cada ID.** `corregir-ids.sql` aplicó el plan en una transacción. Usó claves negativas temporales para resolver cruces de IDs, actualizó claves foráneas, referencias a usuarios y roles, valores predeterminados y los campos JSON identificados con IDs de tipos y sedes. Al terminar ajustó las secuencias al máximo de cada tabla afectada. El plan quedó en `ids-plan-final.json`.
5. **Resolver cuentas y excepciones.** En 4.2, `asistentes` contiene las fichas y `users` las cuentas de acceso. Se usó `users.asistente_id` del origen para asociar cuenta y persona. Las 4.214 fichas importadas conservaron el ID del asistente como clave de Laravel. El superadministrador de la cuenta 4.2 con ID `2` tenía `asistente_id = 0`; se creó una ficha local adulta de ejemplo con ID `2`, el rol original y el hash de contraseña de 4.2. Se comprobaron 4.213 hashes originales contando al administrador. Dos fichas carecían de cuenta antigua y otras dos cuentas sin ficha quedaron registradas como excepciones. El destino quedó con 4.219 usuarios verificados, incluida la plantilla y el administrador.
6. **Contrastar el resultado.** `resultado-ids-originales.json` registra la auditoría de identidades, referencias y acceso. Las comprobaciones posteriores de grupos incorporan el retiro de cuatro vínculos de plantilla descrito más abajo. Los conteos de la primera carga reflejan un momento anterior a ese retiro.

### Otras entidades comprobadas

| Entidad | Resultado registrado |
|---|---|
| Catálogos y sedes | 10 tipos de grupo, 10 tipos de persona, 15 roles, 1 sede, 2 tipos de sede, 10 tipos de parentesco, 4 tipos de vinculación y 23 pasos de crecimiento con ID comprobado |
| Asignaciones de rol | 4.402 filas con el ID original de `usuario_tipo_usuario` en `model_has_roles.id_origen_42` |
| Parentescos | 1.680 filas migradas con el ID de cada sentido, las personas, el tipo y la responsabilidad comprobados. De las 1.706 filas de origen, 26 apuntaban a una ficha ausente |
| Crecimiento | 92.989 filas de historial y 92.571 registros de estado actual comprobados. Se distinguió el historial de los casos con estado actual ambiguo |
| Otras relaciones | 2 asignaciones de pastores principales y 189 exclusiones de grupos con ID comprobado |

La guía de parentescos explica cómo revisar desde ambas fichas las dos filas que representan una misma relación familiar. [Relaciones familiares](../.agent/workflows/agenteRelacionesFamiliares.md)

## Grupos, encargados e integrantes

Los 410 grupos de origen conservaron `grupos.id`, incluidos los 305 activos y los 105 dados de baja. Laravel conserva además el grupo de plantilla `467`, «Grupo principal». Por eso el listado local contó 306 grupos activos. Se retiraron del grupo `467` las asignaciones de los usuarios `4743` y `4744`: cada uno figuraba como encargado e integrante. Esas cuatro filas eran adicionales a la copia 4.2.

| Tabla | Filas en 4.2 | Filas importadas con los tres IDs coincidentes | Filas con referencias incompletas en origen |
|---|---:|---:|---:|
| `encargados_grupo` | 622 | 588 | 34 |
| `integrantes_grupo` | 3.390 | 3.350 | 40 |

De las 34 asignaciones de encargado omitidas, en 31 faltaba el grupo, en una faltaba la persona y en dos faltaban ambos. En las 40 de integrante faltaba la persona. Tras quitar las cuatro asignaciones de plantilla, ambas tablas locales coincidieron exactamente con las filas de origen que tenían persona y grupo existentes.

**Cómo repetir la comparación.** Ejecutar la primera consulta sobre `origen.sqlite` y la segunda sobre PostgreSQL local. Comparar todas las filas ordenadas. Repetir sustituyendo `encargados_grupo` por `integrantes_grupo` en ambas consultas. El primer número de cada fila identifica el vínculo y detecta una renumeración aunque los otros dos IDs coincidan.

```sql
-- REDIL 4.2. Los identificadores de la extracción SQLite están almacenados como texto.
SELECT CAST(r.id AS INTEGER), CAST(r.asistente_id AS INTEGER), CAST(r.grupo_id AS INTEGER)
FROM encargados_grupo r
JOIN asistentes a ON a.id = r.asistente_id
JOIN grupos g ON g.id = r.grupo_id
ORDER BY 1, 2, 3;
```

```sql
-- Laravel 12, Tierra Nueva local.
SELECT id, user_id, grupo_id
FROM tenanttierranueva.encargados_grupo
ORDER BY 1, 2, 3;
```

## Cómo se verificó el gráfico del ministerio

El gráfico alterna dos tipos de conexión. Una persona encargada conduce a los grupos que dirige (`A → G`) y cada grupo conduce a sus integrantes (`G → A`). Una persona que participa en varios grupos puede recibir varias líneas. Si también dirige un grupo al que pertenece, la misma pareja aparece en ambas direcciones. Para encontrar un duplicado hay que comparar **origen, destino y sentido**. [Controlador del gráfico](../app/Http/Controllers/GrupoController.php) · [Vista que dibuja los nodos y las líneas](../resources/views/contenido/paginas/grupos/grafico-del-ministerio.blade.php)

Se abrió el gráfico en Chrome con una sesión local y se capturaron los nodos, las aristas y el número de elementos SVG dibujados. De forma independiente se recorrieron en SQLite los encargados e integrantes desde la misma raíz, con el mismo límite de niveles, personas de alta y grupos activos. Se compararon los IDs de los nodos, las parejas dirigidas y los totales visibles. El cálculo de las tarjetas de cobertura incluye personas dadas de baja y puede alcanzar grupos adicionales a través de ellas.

| Vista comprobada | Personas dibujadas | Grupos dibujados | Conexiones dibujadas | Diferencias con el recorrido de 4.2 |
|---|---:|---:|---:|---:|
| Vista inicial, pastores principales, 1 nivel | 2 | 10 | 13 | 0 |
| Persona `A-3`, 1 nivel | 1 | 4 | 4 | 0 |
| `U-logueado/20`, desde los pastores principales con el acceso de prueba | 1.549 | 258 | 3.007 | 0 |
| `G-211/20`, desde el encargado del grupo 211 | 1.548 | 258 | 3.003 | 0 |

**Los 47 grupos fuera del recorrido general** están en ambas bases con su ID. De los 305 grupos activos originales, 258 resultaron alcanzables desde los pastores. En los otros 47 se encontraron 31 con encargados dados de baja, 9 con encargados fuera del recorrido, 1 con encargados sin ficha y 6 sin encargado registrado. Los IDs por causa están en `estructura-grafico-verificada.json`.

**El caso del grupo 211.** La vista parte de su encargado, persona `4`, y continúa hacia todos los grupos que dirige. Las tarjetas mostraron 1.873 personas y 280 grupos. Entre las 3.003 conexiones dibujadas hubo cero repeticiones en el mismo sentido y 13 parejas con vínculo en ambos sentidos. Por ejemplo, la persona `1167` figura como encargada e integrante del grupo `35` ya en 4.2.

**La jerarquía reconstruida tiene otra representación.** En `grupos_de_grupos`, Laravel guarda pares padre–hijo reconstruidos. Para 228 pares coincidentes se conservó un ID original de `grupos_de_grupo`; si el origen tenía varias observaciones del par, se escogió el ID original más antiguo. La auditoría registró 954 pares exclusivos de la jerarquía antigua y 9.016 exclusivos de la reconstruida. La coincidencia demostrada en la tabla anterior corresponde al gráfico calculado desde encargados e integrantes.

## Evidencia de verificación

- `navegador-grafico.cjs` captura las tres primeras vistas de la tabla. `contrastar-grafico.py` coteja sus capturas con el origen y genera `estructura-grafico-verificada.json`. El grupo 211 se verificó en una revisión adicional a 20 niveles.
- `resultado-ids-originales.json` y `revision.json` registran las equivalencias y excepciones de la carga. Los listados, perfiles y acceso del administrador también se comprobaron en la aplicación local.
- Al ejecutar la suite completa se compararon `pruebas-suite/antes.json` y `pruebas-suite/despues.json`. Coincidieron los datos de las 218.699 filas de las 408 tablas del tenant, el estado de las 399 secuencias y las huellas del SQL original y la extracción SQLite. La suite ejecutó 259 pruebas; 249 pasaron y 10 de limpieza de base de datos quedaron afectadas por la ausencia de su respaldo histórico de ensayo.

## Carga en Laravel Cloud y verificación en producción

El 16 de noviembre de 2026 se activó `tierranueva.redil.cloud` en el entorno `redil-cloud/main`, base `redil_inicial`, esquema `tenanttierranueva`, con plan Premium hasta el 20 de mayo de 2028. Antes de activar la cuenta se compararon las 408 tablas y las 399 secuencias con la copia preparada para Cloud. Esta conservó la credencial de la cuenta administradora de la 4.2 y sustituyó las credenciales de cuatro cuentas técnicas de plantilla. Se verificaron también los 24 archivos de marca y tema. El informe local de la carga es `carga-cloud/resultado-cloud.json`.

El despliegue 76 publicó el editor familiar y la corrección de Poppins en el commit `bcf0dad`. En Chrome se creó un parentesco desde la ficha de plantilla `4743` y se abrió la `4744` para comprobar el parentesco inverso. Desde esa segunda ficha se cambió el tipo a hermanos, se cambió el responsable y se eliminó la relación. Se repitió el recorrido creando desde `4744` y editando y eliminando desde `4743`. [Despliegue en Laravel Cloud](https://cloud.laravel.com/idearriba-colombia-sas/redil-cloud/main/deployments/76/bcf0dad) · [Prueba detallada de ambas fichas](../.agent/workflows/agenteRelacionesFamiliares.md#prueba-en-laravel-cloud)

### Comparación de IDs antes y después de la prueba

La comprobación enlazó dos comparaciones. Primero se cotejaron los IDs del SQL 4.2 con la copia local migrada, como se describe arriba. Después se comparó esa copia con Cloud antes y después de operar las fichas. En PostgreSQL se fijó la zona horaria en UTC y se ordenaron las filas por ID antes de calcular cada huella MD5. Para parentescos se concatenó la representación JSONB de cada fila completa. Para usuarios y grupos se concatenaron sus IDs separados por comas.

| Datos comparados | Filas | Huella coincidente en local y en Cloud |
|---|---:|---|
| Parentescos completos, incluidos ambos usuarios, ID de fila, tipo y responsabilidad | 1.680 | `1241287b6af7f42821c1a200db05a20a` |
| IDs de usuarios, incluidas las fichas de plantilla | 4.219 | `0b37cc3ebd981c8257e01a962a87ca9d` |
| IDs de grupos, incluido el grupo de plantilla 467 | 411 | `dbf224773cf3ab1d908a3b86a315caa6` |

Al cerrar la prueba había cero filas de parentesco con `4743` o `4744` en cualquiera de los dos extremos. Los 1.680 registros corresponden a los vínculos migrados de la 4.2. Las 26 filas de origen que apuntaban a personas ausentes siguen documentadas como excepción.

### Fuente del dashboard en Cloud

El tema dinámico declaraba Poppins, pero el layout la solicitaba a Google Fonts. El despliegue incorporó la hoja `/fonts/poppins/poppins.css` y diez archivos WOFF2 al propio dominio, y añadió `sans-serif` como fuente de respaldo. Se compararon los once archivos servidos por Tierra Nueva con los de la entrega y se comprobó en Chrome la tipografía del menú, el saludo y las tarjetas del dashboard. [Dashboard de Tierra Nueva](https://tierranueva.redil.cloud/dashboard)
