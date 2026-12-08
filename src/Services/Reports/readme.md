# Servicios de reportes D3.0


## D3.0 — Etapa 5: núcleo interno del constructor de reportes

Motor de consultas por modelo raíz (PR, OC, líneas PR u OC), campos permitidos, relaciones a uno por ID, filtros AND tipados, orden estable y paginación. Una fila por ID raíz; relaciones múltiples no se expanden, evitando duplicar importes de cabecera. Referencias conservan ID y etiqueta; relaciones ausentes devuelven null y diagnóstico. Solo Manager en esta etapa, sin endpoint ni interfaz; permisos específicos, interfaz y exportación Excel se incorporarán en etapas 6–7. Inventarios, OTIF y tiempos de entrega excluidos; qty_received es cantidad recibida de la línea. Conciliación real con Odoo y pruebas de rendimiento pendientes. Etapa 4: Action #55 y 14/14 pruebas funcionales en Devs confirmadas por el responsable. Producción intacta.

## Contrato interno

`ReportQuery($snapshot, $user)` recibe una generación validada y el usuario autenticado del servidor. `execute` acepta model, fields, filters, sort, limit y offset. Los filtros usan field, op y value; orden field y direction. Fechas de origen UTC, no fechas civiles locales. Referencias se filtran/ordenan por ID, no etiqueta. No se realizan agregaciones ni conversiones de moneda/unidad. Para importes usar el modelo raíz correspondiente; no sumar importes de cabecera repetidos en líneas. El límite de página es 10.000, por defecto 500; la consulta ordena todos los resultados en memoria. Las consultas entre páginas no fijan una generación fuera de la instancia. Los enlaces múltiples PR-línea/OC-línea todavía no son consultables por expansión; requieren diseño de grano explícito. No conectar a HTTP sin autorización de módulo y revisión RBAC de la etapa 7.
