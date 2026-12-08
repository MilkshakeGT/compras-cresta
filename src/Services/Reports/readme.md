# Servicios de reportes D3.0

## D3.0 — Etapa 7: cierre de validación funcional (8 de diciembre de 2026)

El responsable confirma Action #62 (25/25 pruebas del protocolo integral) y Action #64 (10/10 pruebas complementarias), así como deploy en Devs del commit 9f782d43566614911841cb937c3845899504f816 y funcionamiento de la consulta con Comprador tras la corrección REPORT_MEMORY. Se valida exportación Excel, diseños privados/públicos, copias, cambios de visibilidad, permisos, aislamiento, persistencia tras sincronización, regresión de módulos, cron, comprador en cuatro modelos y correspondencia con Odoo en las pruebas realizadas. Etapa 7 aprobada funcionalmente: 7/16 etapas (43.75%). No equivale a una auditoría exhaustiva de todos los registros ni a una prueba de carga de todos los volúmenes posibles. Pendientes: conciliación cuantitativa integral, consolidación ZIP y actualización/verificación de fuentes del proyecto. Producción 2.0 intacta. Este registro es documental; no cambia código ejecutable.


## D3.0 — Etapa 5: núcleo interno del constructor de reportes

Motor de consultas por modelo raíz (PR, OC, líneas PR u OC), campos permitidos, relaciones a uno por ID, filtros AND tipados, orden estable y paginación. Una fila por ID raíz; relaciones múltiples no se expanden, evitando duplicar importes de cabecera. Referencias conservan ID y etiqueta; relaciones ausentes devuelven null y diagnóstico. Solo Manager en esta etapa, sin endpoint ni interfaz; permisos específicos, interfaz y exportación Excel se incorporarán en etapas 6–7. Inventarios, OTIF y tiempos de entrega excluidos; qty_received es cantidad recibida de la línea. Conciliación real con Odoo y pruebas de rendimiento pendientes. Etapa 4: Action #55 y 14/14 pruebas funcionales en Devs confirmadas por el responsable. Producción intacta.

## Contrato interno

`ReportQuery($snapshot, $user)` recibe una generación validada y el usuario autenticado del servidor. `execute` acepta model, fields, filters, sort, limit y offset. Los filtros usan field, op y value; orden field y direction. Fechas de origen UTC, no fechas civiles locales. Referencias se filtran/ordenan por ID, no etiqueta. No se realizan agregaciones ni conversiones de moneda/unidad. Para importes usar el modelo raíz correspondiente; no sumar importes de cabecera repetidos en líneas. El límite de página es 10.000, por defecto 500; la consulta ordena todos los resultados en memoria. Las consultas entre páginas no fijan una generación fuera de la instancia. Los enlaces múltiples PR-línea/OC-línea todavía no son consultables por expansión; requieren diseño de grano explícito. No conectar a HTTP sin autorización de módulo y revisión RBAC de la etapa 7.


## D3.0 — Etapa 6: constructor visual de reportes

Nueva aplicación exclusiva de Manager, con catálogo generado en servidor, selección y reordenamiento de columnas, filtros AND, orden múltiple y vista previa paginada de 100 filas. Endpoint POST con CSRF y permisos, límite de cuerpo 64 KiB y página máxima 200; lee únicamente la generación relacional válida. No se envía el universo completo al navegador. Fechas UTC, referencias por ID, datos originales sin exclusiones analíticas; sin totales automáticos, persistencia ni exportación del constructor todavía. Cada página puede leer una generación diferente tras sincronización. Action #56 confirmado por el responsable para etapa 5; conciliación real pendiente. Validación de etapa 6 en CI y Devs pendiente. Producción intacta.


## D3.0 — Etapa 6: filtros Y/O y selección múltiple

Conectores por condición, con precedencia Y sobre O (sin grupos anidados). Igual a/Distinto de aceptan uno o varios valores reales de la generación relacional; búsqueda bajo demanda, máximo 100 opciones por respuesta y 100 valores por condición. Referencias se muestran por nombre y conservan ID internamente; estados PR/OC traducidos según claves conocidas del conector, sin fusionar estados distintos. Claves nuevas se indican sin traducción. Comparaciones numéricas/fecha mantienen entrada tipada, Contiene permite texto. Nulos se consultan con Sin valor; Distinto de no incluye nulos. Endpoint POST report_options protegido por Manager y CSRF. No altera sincronización, cachés ni fórmulas. El responsable reporta que casi todo funciona tras corrección de respuesta vacía; validación integral de estas mejoras pendiente. Producción intacta.


## D3.0 — Etapa 6: fechas del constructor en Guatemala

Action #59 y 15/15 pruebas funcionales de filtros confirmadas por el responsable. Ajuste previo a etapa 7: el controlador fija America/Guatemala para resultados, opciones, cobertura y filtros de fecha, incluidos campos relacionados y selección múltiple. El motor conserva UTC como contrato interno por defecto; convierte filtros locales a UTC antes de comparar y proyecta fechas locales solo en la respuesta. No depende de la zona del navegador. La caché original y sincronización no cambian. Pruebas añadidas de cruces de día/año, igualdad, exclusión, comparación, relaciones y opciones. Validación CI y Devs de este ajuste pendiente; conciliación cuantitativa y fuentes ZIP pendientes. Producción intacta.


## D3.0 — Etapa 7: comprador en los cuatro modelos

Campo virtual buyer (Comprador) disponible en PR, OC y sus líneas, como columna, filtro múltiple, orden y exportación; las líneas heredan la atribución del padre. Se utiliza la atribución existente de records/spend_records de la misma generación, compartida con el control de alcance; no assigned_to. Referencias documentales duplicadas, sin coincidencia o con compradores contradictorios producen null y diagnóstico, no asignaciones ficticias. Sin asignar conserva la etiqueta original si consta en caché, sin conceder acceso a compradores. Se proyectan únicamente referencias y compradores de la caché principal; Manager solo la lee cuando la consulta usa buyer. No cambia el esquema ni requiere resincronización histórica. Pruebas sintéticas de cuatro modelos, filtros, opciones, orden, exportación, relaciones y ambigüedad. Action #62: despliegue confirmado; checklist anterior pendiente de confirmación y validación del nuevo campo con Odoo. Producción intacta; fuentes ZIP pendientes.


## D3.0 — Etapa 7: optimización de memoria de compradores

Tras deploy del campo comprador el responsable reportó REPORT_MEMORY. La lectura anterior decodificaba toda la caché analítica antes de proyectar compradores. Se sustituye por lector JSON incremental de 64 KiB que conserva exclusivamente referencias y compradores de records/spend_records, bajo el mismo bloqueo de generación; valida estructura, fuente, esquema y rechaza duplicados de claves relevantes. No modifica cachés, cron, permisos ni límites PHP. Prueba sintética con archivo superior a 32 MiB bajo límite de 32 MiB, más casos de JSON inválido. Causa exacta del pico en servidor pendiente de confirmar con logs; validación CI y Devs pendiente. Producción intacta; fuentes ZIP pendientes.
