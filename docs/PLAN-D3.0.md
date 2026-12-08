# Plan maestro D3.0 — etapas 8–16
Fuente: captura del plan original compartida por el responsable el 8 de diciembre de 2026. Las etapas 1–7 constan en README/CHANGELOG; no se reconstruyen sus títulos originales sin evidencia.

## Fase III — Integración de inventarios
8. Validar campos reales, tipos de operación y reglas de recepción en Odoo.
9. Implementar sincronización incremental independiente y reconstrucción histórica de recepciones.
10. Normalizar cantidades, unidades, devoluciones, entregas parciales y relaciones con OC.

Criterio de aceptación: los documentos y cantidades de recepción coinciden con Odoo y se actualizan correctamente mediante el cron existente.

## Fase IV — Inteligencia de abastecimiento
11. Desarrollar el módulo Recepciones, indicadores, filtros, gráficas y exportaciones.
12. Ampliar modales documentales y búsqueda global para incorporar recepciones.
13. Incorporar cumplimiento en Proveedores 360° y recepciones al constructor de reportes.

Criterio de aceptación: disponer de trazabilidad completa PR–OC–Recepción y poder auditar todos los indicadores nuevos.

## Fase V — Validación integral
14. Pruebas técnicas, funcionales, de seguridad, rendimiento y regresión.
15. Validación real en devs, conciliación con Odoo y ensayo de reversión.

Criterio de aceptación: funcionamiento correcto en escritorio, móvil y PWA, sin afectar las funcionalidades de 2.0.

## Fase VI — Liberación
16. Consolidar D3.0, actualizar documentación, autorizar 3.0, desplegar, validar producción y actualizar las fuentes del proyecto.

## Estado
Etapas 1–7 aprobadas funcionalmente. Etapa 8 iniciada; diagnóstico real y reglas de recepción pendientes. No iniciar etapa 9 hasta validar evidencia.


## D3.0 — Etapa 8: alcance operativo confirmado

Odoo documenta recepciones, no existencias físicas: los almacenes descargan en otro ERP no integrado. No calcular disponibilidad, rotación ni saldos de inventario. Destino customer no demuestra entrega directa; conservar como excepción documental sin inferir destino físico. El procedimiento exige ingreso a almacén. Adopción reciente: fecha de inicio de cobertura por circuito aún no confirmada. Materia prima y empaque recibidos en fábrica están fuera del circuito de Compras y Suministros; ausencia de recepción no constituye incumplimiento. No excluir por nombre de comprador de forma fija. Clasificación de aplicabilidad configurable pendiente de definición y validación; desconocidos y períodos sin cobertura no penalizan. Diagnóstico de ocho modelos recibido y revisado; conciliación de casos reales por OC pendiente. Etapa 9 no iniciada. Producción intacta.


## D3.0 — Etapa 9: sincronización documental de recepciones

El responsable autoriza implementación de etapa 9 tras aclarar alcance operativo. Se adquiere el histórico visible de movimientos con vínculo de compra o devolución y sus ancestros, detalles, cabeceras, líneas/órdenes de compra y catálogos; candidatos no equivalen a recepciones válidas. No se restringe por fecha de creación OC ni se afirma cobertura operativa. Manifiestos id/write_date de movimientos/detalles, paginación por ID y reconciliación de bajas; cabeceras, líneas OC y catálogos se releen por relaciones computadas. Publicación atómica independiente data/odoo_receipts.json, estado separado y bloqueo propio; la compra se publica antes de intentar recepciones. Se añade sincronización/reconstrucción manual Manager con CSRF y resumen en Configuración. El cron existente invocará recepciones si utiliza syncFromOdoo() y finaliza la compra con éxito; contrato del script privado y duración real pendientes de verificar. No se alteran indicadores, permisos previos ni inventarios; no se excluye por comprador. Pruebas sintéticas de histórico, incremental, bajas, fallo y autorización añadidas. Pendientes CI, deploy, cron real, memoria/tiempo, conciliación de casos reales, normalización etapa 10 y fuentes ZIP. Producción intacta.


## D3.0 — Etapa 10: normalización documental inicial

Histórico e incremental sin cambios validados en Devs por capturas del responsable (08/12/2026 11:46:09 y 11:48:39 Guatemala): 81,607 registros, cero movimientos/detalles completos releídos en incremental. Cron y conciliación real pendientes; se avanza por autorización del responsable sin cerrar esas pruebas. Normalización incorporada a la misma publicación de recepciones: eventos por movimiento único, vínculo por línea OC y cadena de devolución, validación de producto/sociedad/documento/estado/dirección, conversión por categoría y factor UOM sin redondear cada movimiento, recepción bruta/devolución/neto y comparación documental con qty_received. No se suman detalles nuevamente. Ubicación customer marcada como excepción documental. No se infiere entrega física, cobertura ni cumplimiento; aplicabilidad indeterminada. Solo líneas vinculadas a movimientos recuperados, no universo completo de OC. Diferencias y casos no resolubles conservados; efecto to_refund se registra pero no se equipara automáticamente a qty_received. Resumen diagnóstico en Configuración; no se habilita módulo ni indicadores. Pruebas sintéticas añadidas; CI, volumen real, revisión de casos, cron y fuentes ZIP pendientes. Producción intacta.


## D3.0 — Etapa 11: módulo Recepciones

Action #69 confirmada; captura Devs 08/12/2026 11:55:00: 21,730 movimientos, 20,788/20,793 líneas coincidentes, cinco indeterminadas, ninguna diferencia determinada. Sexta aplicación Manager, sin acceso de comprador hasta validar atribución entre publicaciones independientes. Proyección documental compacta generada tras normalización; publicación atómica separada con fecha propia, posible desfase si falla segunda publicación. Filtros rango Guatemala, mes actual/YTD, comprador, sociedad, tercero del documento, producto, almacén, tipo y estado histórico. Conteos de movimientos/documentos distintos, gráficos y detalle paginado, Excel completo y PDF resumen. Acumulados de línea históricos no aditivos entre movimientos. Atribución desde caché de compras disponible; desconocida o ambigua queda sin atribución. Tercero no equivale a proveedor OC confirmado. No mide cumplimiento ni existencias. CI, Devs, memoria/exportación, cron, conciliación individual y fuentes ZIP pendientes. Producción intacta.


## D3.0 — Etapa 11: reducción de memoria de publicación

Action #70 aprobada; primer intento de sincronización posterior al deploy devolvió HTTP 500. Causa exacta no confirmada sin log PHP. Se elimina materialización simultánea de toda la proyección y su JSON; se publica primero la caché normalizada y después se escribe la proyección por fila en archivo temporal con reemplazo atómico. Se agrega diagnóstico de fase y código de fatal PHP cuando el shutdown puede ejecutarse. No se modifica límite PHP ni fórmula. Pruebas de publicación de proyección añadidas; CI y validación Devs pendientes. Producción intacta.


## D3.0 — Etapa 11: mejoras de atribución e interfaz

Dev confirma módulo operativo tras corrección HTTP 500. Atribución por ID de OC y PR vinculada sin rango de compras, con precedencia PR comprador/sociedad tal como integración existente y proveedor OC separado del tercero de recepción. PR inaccesible queda sin atribución. Proyección v2 mantiene lectura v1 hasta próxima sincronización. Excepciones de ubicación separadas en efectivas, pendientes y otras; tarjetas filtran detalle sin cambiar indicadores base. Encabezado compacto, 25 filas, columnas esenciales, detalle local del movimiento y Excel completo de la selección; colores corporativos. PDF identifica alcance base y selección. Manager únicamente; no cambia reglas de cumplimiento, cron ni producción. Pruebas CI y Devs pendientes; persistencia, fuentes ZIP y conciliación complementaria pendientes.


## D3.0 — Etapa 11: optimización de adquisición y diagnóstico persistente

Tras el segundo HTTP 500 reportado en Devs, se incorpora la atribución OC a la lectura existente de cabeceras, eliminando la segunda consulta completa de OC; PR vinculadas se consultan por lotes de 500. Lotes de relaciones pasan de 250 a 500; se descarta normalización y atribución anteriores antes de refrescar, sin cambiar esquema de lectura histórico ni fórmulas. Se registra en disco la fase/modelo antes de iniciar cada bloque y duración, aun si el servidor corta la petición sin shutdown. La causa exacta del 500 no está confirmada sin logs; no se incrementan límites ni se cambian cron/permisos. Prueba de número de consultas OC añadida. CI, Devs y fuentes ZIP pendientes; producción intacta.


## D3.0 — Etapa 11: validación funcional Action #73 (8 de diciembre de 2026)

El responsable confirma 12/12 pruebas funcionales en Devs del commit 385ce080e73495486e1426f37436a6fe68757a5e: sincronización sin HTTP 500, atribución comprador/sociedad/proveedor, filtros, tarjetas interactivas, restablecimiento, modal de movimiento, paginación de 25 filas, exportaciones Excel/PDF, móvil/modo oscuro, regresión y actualización automática mediante cron. Etapa 11 aprobada funcionalmente; ejecución automática de etapa 9 confirmada. Continúan pendientes conciliación individual de etapas 8–10, prueba incremental con cambios reales identificados, cobertura operativa y aplicabilidad antes de indicadores de cumplimiento, revisión integral de seguridad/rendimiento y consolidación ZIP/fuentes. No se habilitan permisos adicionales ni se modifica producción. Registro documental sin cambios ejecutables.


## D3.0 — Etapa 11: acabado visual de recepciones

Pulido autorizado posterior a Action #73. Modal agrupado en seis secciones con encabezado corporativo, estado, scroll interno y diseño responsive/oscuro; conserva todos los campos y traduce origen de atribución. PDF vectorial ejecutivo con encabezado, filtros, tarjetas, distribución y paginación. Excel conserva datos completos y precisión numérica, anchos, autofiltro, fechas locales como celdas de fecha y hoja Contexto. SheetJS Community 0.18.5 no garantiza estilos de celda ni congelación de paneles; no se añaden dependencias ni se promete esa función. Sin cambios a API, cachés, permisos, sincronización ni indicadores. Prueba automatizada de presentación/contrato Excel incorporada; validación visual real pendiente. Producción intacta.


## D3.0 — Etapa 11: aprobación del acabado visual (8 de diciembre de 2026)

El responsable confirma las 9/9 pruebas funcionales y visuales de Action #75 en Devs sobre el commit 4e13da29192de039ce7fd68ffbf9995ed5a9e4c7: presentación corporativa del modal, secciones, desplazamiento/cierre, móvil/PWA/modo oscuro, diseño PDF, correspondencia de indicadores PDF, formato Excel, hoja Contexto e integridad de registros exportados. Junto con las 12/12 de Action #73, se registran 21/21 pruebas aprobadas del módulo Recepciones. Etapa 11 aprobada funcional y visualmente. No se altera código, cron, permisos, cálculos ni producción. Se mantienen pendientes las validaciones complementarias de etapas 8–10 (conciliación individual y cambios incrementales reales identificados), cobertura y aplicabilidad operativa antes de indicadores de cumplimiento, seguridad/rendimiento integral y consolidación ZIP/fuentes. Etapa 12 aún no iniciada.


## D3.0 — Etapa 12: trazabilidad documental inicial

Se amplía el buscador global con pestaña Recepciones de consulta independiente Manager, búsqueda por documento/OC/producto/proveedor/comprador y PR cuando figure en proyección. Endpoint protegido y paginado, sin cargar simultáneamente cachés de compras. Modal corporativo de movimientos por documento, enlaces a OC/PR mediante detalle existente, referencias de backorder y devolución; OC muestra sección de recepciones vinculadas. Proyección conserva request_id y referencia PR tras próxima sincronización; anteriores siguen legibles. No se altera autorización de compras ni se abre acceso a compradores. La búsqueda de recepciones es pestaña independiente, no fusiona automáticamente resultados PR/OC. Detalles de OC/PR fuera de caché de compras pueden no estar disponibles; no se inventan registros. No incorpora chatter de recepciones ni indicadores de cumplimiento. Pruebas CI y Devs pendientes; fuentes ZIP y validaciones complementarias pendientes. Producción intacta.


## D3.0 — Etapa 12: integración de recepciones en búsqueda inicial

Tras evidencia Devs de Action #77, se corrige búsqueda exacta de recepción que inicialmente mostraba cero resultados. Se consulta endpoint de recepciones automáticamente después de compras, solo Manager, se combina coincidencia exacta por tipo/ID y abre recepción única; ambigüedades muestran selección. Todos y Recepciones incluyen movimientos y contador real, con límite inicial de 100 movimientos y acceso al listado paginado restante. Exportación de búsqueda incluye recepciones mostradas; bloquea exportación si la selección excede el límite para no entregar archivo incompleto. Error de recepciones se informa sin ocultar resultados de compras. No cambia caché, cron ni permisos; no requiere sincronización. CI y validación Devs pendientes.


## D3.0 — Etapa 12: búsqueda por documento, no por línea

Action #78 evidencia búsqueda por comprador que devuelve movimientos duplicados y omite PR/OC por no incluir comprador en búsqueda de compras. Se incorpora modo documental al buscador de compras, con coincidencia por comprador/solicitante/sociedad y contenido de líneas, una coincidencia por documento antes del límite histórico; recepción agrupa por picking_id antes de presentar y recupera todos los vínculos del documento. Resultados con columnas PR/OC/Recepción independientes y clicables, paginación cliente de 50 documentos, exportación documental completa. No se suman cantidades ni montos de líneas. Referencias ausentes no se inventan; documentos fuera de caché de compras pueden no abrir detalle. Recepciones Manager, permisos anteriores intactos. Sin cambios de sincronización ni caché; CI y Devs pendientes.


## D3.0 — Etapa 12: fecha uniforme y solicitante documental

Tras validación visual de búsqueda por botas en Devs (37 documentos: 10 PR, 6 OC, 21 recepciones), se unifica presentación/exportación de fecha documental a YYYY-MM-DD sin alterar fecha/hora Guatemala de origen ni ordenamiento. Columna Solicitante en resultados y Excel. Recepciones recuperan requested_by de PR vinculada durante la misma consulta existente de atribución, sin consultas adicionales, agrupan solicitantes distintos por documento y permiten búsqueda por ese nombre. Sin PR o dato disponible queda vacío, sin inferir comprador como solicitante. Requiere próxima sincronización incremental para poblar la proyección compatible. Permisos, cron y fórmulas intactos. CI y Devs pendientes.


## D3.0 — Etapa 12: OC exacta presente en su categoría

Evidencia Devs Action #80: P16472 figuraba en PR y dos recepciones, pero no como OC propia. El modo documental conserva búsqueda de relacionados aunque exista coincidencia exacta y añade cabecera autorizada aunque no tenga líneas. Para Manager, una OC exacta comprobada por ID en la proyección de recepciones se incorpora si falta en compras; no se usa fecha de recepción como fecha OC. Próxima sincronización incluye date_order Guatemala; proyección anterior deja fecha vacía. La fila de respaldo no garantiza detalle de compras fuera de cobertura; se conserva control de permisos y modal existente. Coincidencia exacta única abre detalle y conserva listado relacionado debajo. Sin cambios de cron ni indicadores. CI y Devs pendientes.


## D3.0 — Etapa 12: restaurar alineación del buscador documental

Captura Devs posterior a Action #81 confirma cuatro documentos para P16472 (1 PR, 1 OC, 2 recepciones), pero revela regresión de encabezado de ocho columnas frente a nueve celdas. Se restaura Solicitante y se genera colgroup y encabezado desde una sola definición de nueve columnas con anchos que suman 100%. Se añade prueba de contrato de estructura y orden. Corrección exclusivamente visual; sin cambios de lógica, datos, sincronización o permisos. CI y validación visual Devs pendientes.


## D3.0 — Etapa 12: detalle OC bajo demanda

Evidencia Devs posterior a Action #82: búsqueda P16472 correcta, modal OC no encontrado; PR y recepciones operativos. Si el detalle habitual no encuentra OC, Manager puede recuperar cabecera exacta y líneas completas mediante API Odoo de solo lectura, sin modificar cachés ni cobertura analítica. Se verifica unicidad y vínculo por ID, importes y moneda reales; fecha Guatemala. Se reutiliza modal/exportación y sección de recepciones. Historial y edición de notas deshabilitados para respaldo directo hasta homologar su autorización; compradores conservan controles existentes. Prueba sintética añadida; CI y Devs pendientes. No requiere sincronización. Producción intacta.


## D3.0 — Etapa 12: restauración de atribución y corrección Action #83

Action #83 falló en tests/receipt_order_detail.php línea 13. Comparación con commit validado 158ff46 identifica regresión por árbol base anterior en la publicación 1a25fb0: ReceiptOrderAttribution y su prueba perdieron requested_by/requester. Se restauran ambos archivos íntegros desde 158ff46 sobre el árbol vigente 3443432, se separan las aserciones de detalle y se añade verificación de adquisición de solicitante durante sincronización. Se conservan las correcciones posteriores de búsqueda, columnas y detalle OC. No se relajan las pruebas ni se cambian permisos o cron. CI y Devs pendientes; sincronización incremental necesaria para recuperar solicitantes si la proyección fue regenerada durante la regresión. Producción no modificada.


## D3.0 — Etapa 12: línea de tiempo del detalle OC directo

Evidencia Devs Action #84: P16472 abre con 17 líneas y SAP 104311, pero línea de tiempo omitía fechas PR/OC/SAP. Causa comprobada en código: contrato de metadatos incompleto, no evidencia de incumplimiento operativo. Se recuperan create_date/date_start, approval_date, assigned_to y state de PR, date_approve, sap_date y autorizadores de OC; se mapean campos y duraciones conforme a integración existente, fechas Guatemala y Date sin desplazamiento (mediodía local convencional). Si SAP tiene referencia pero falta fecha, se muestra explícitamente dato no disponible sin afirmar que no está aprobado; tampoco se afirma aprobación solo por fecha SAP. Se oculta nota no consultada en respaldo directo. Pruebas sintéticas de fechas, autorizadores, SAP y faltantes añadidas. CI y cotejo real Odoo pendientes. Sin cambios de sincronización, permisos ni producción.


## D3.0 — Etapa 12: historial OC directo y cierre documental de recepción

Action #85 validada visualmente por responsable. Se habilita Chatter de OC directa exclusivamente Manager, con autorización de sesión y CSRF existentes y resolución exacta única por Odoo en cada consulta/adjunto. Compradores conservan alcance previo. Quinta etapa del modal OC para Manager, tanto caché como directo: consulta asincrónica de resumen sobre todos los movimientos de la misma publicación, no solo primera página. La proyección incorpora IDs de todas las líneas de cabecera (sin cargar caché cruda al consultar). Cierre conservador: todas las líneas esperadas presentes, estado completo y conciliación coincidente; si faltan líneas, cantidades indeterminadas o diferencias, no se certifica cierre. Con devoluciones se omite fecha de cierre histórico aunque el neto actual esté completo; sin recepción no se infiere incumplimiento. Fecha de cierre sin devoluciones: última recepción efectiva, no fecha programada. Se distingue ciclo administrativo, SAP a recepción e integral; duraciones solo con fechas válidas y orden cronológico. No se cambia fórmula SLA ni cobertura operativa. Requiere sincronización incremental para publicar IDs esperados; CI y Devs pendientes. Producción intacta.


## D3.0 — Etapa 12: aprobación funcional definitiva (8 de diciembre de 2026)

El responsable confirma 15/15 pruebas en Devs de Action #86, commit 7df3b398d37f23d0de11a90d6842eebeaafb6a7c: búsqueda documental única, SKU/descripción/responsables, referencias exactas, contadores/columnas, navegación PR–OC–recepción, OC directa, autorizaciones, quinta etapa, Chatter, conciliación del estado de recepción contra Odoo, Excel, paginación/ordenamiento, móvil/PWA/oscuro, permisos y regresión. Etapa 12 aprobada funcionalmente según validación reportada; no implica cobertura operativa universal ni conciliación exhaustiva de etapas 8–10. Pendientes: validaciones complementarias 8–10, aplicabilidad/cobertura antes de indicadores de cumplimiento, cierre histórico con devoluciones, seguridad/rendimiento integral y consolidación ZIP/fuentes. Etapa 13 no iniciada. Registro documental sin cambios ejecutables ni modificación de producción.


## D3.0 — Etapa 13: integración analítica documental

Constructor Manager incorpora modelo independiente de movimientos de recepción, campos PR/OC/recepción, comprador, solicitante, proveedor, cantidades normalizadas e históricas, fechas Guatemala, estados traducidos, filtros Y/O, opciones, orden, diseños y Excel. No mezcla snapshots ni expande relaciones múltiples; exportación de recepciones limitada a 10000 movimientos con error explícito para refinar. Diseños de recepción exclusivos Manager incluso compartidos. Proveedores 360° Manager incorpora cohorte de OC firmes ya filtradas (incluye divisa, exclusiones y período OC) y todo histórico disponible de recepciones relacionadas, estados de ReceiptCycle, documentos/movimientos efectivos, devoluciones, detalle paginado, tiempos SAP a cierre con fechas comprobadas y Excel independiente. No se habilita índice de cumplimiento por ausencia de cobertura operativa validada; sin recepción no equivale a incumplimiento. No se cambian cron, fórmulas existentes ni cachés. CI y Devs pendientes; producción intacta.


## D3.0 — Etapa 13: optimización de memoria del constructor de recepciones

Dev reporta REPORT_MEMORY tras Action #88. Se sustituye carga JSON completa por lector incremental de la publicación atómica existente, se proyectan únicamente campos usados por columnas/filtros/orden/opciones y se evita índice relacional redundante para modelo plano. Se conservan universo, orden, filtros, paginación, fechas y límite de exportación existente. Prueba sintética de 21730 movimientos bajo 64 MiB incorporada (CI pendiente). No requiere sincronización ni cambios de límites PHP. Causa exacta del pico en servidor pendiente de confirmación funcional. Producción intacta.


## D3.0 — Etapa 13: validación del constructor de recepciones

El responsable confirma las tres pruebas en Devs tras Action #89: consulta general sin filtros con 13 columnas y orden por fecha descendente, consulta P16472 filtrada por recepción efectiva y exportación Excel. GitHub Actions del commit b01b9035d06da20340093aed0804f534d7603bea completado con éxito (run 48159873394), incluida prueba sintética bajo 64 MiB. Corrección de memoria validada funcionalmente para las consultas ensayadas. No se registra un conteo real nuevo no comunicado. Pendiente confirmación funcional de Proveedores 360°, diseños de recepción, permisos y regresión del nuevo modelo; cumplimiento no evaluable sin cobertura operativa. Producción intacta. Registro exclusivamente documental.


## D3.0 — Etapa 13: cobertura documental de Proveedores 360°

Validación Devs PAMARCO: cohorte de seis OC de compras omitía P16472, conocida por recepción y detalle directo. Se añade cohorte suplementaria de OC confirmadas purchase/done vinculadas a recepciones, con fecha real de creación, moneda, proveedor, comprador, sociedad, solicitante y exclusión intercompany; deduplicación por referencia, ambigüedad conservadora del servicio existente. No se alteran indicadores financieros ni cohorte original. Con exclusión de caja chica activa, se omite suplemento porque no hay clasificación equivalente comprobada fuera de caché; se informa explícitamente. Se mueve sección al final. Requiere sincronización incremental para nuevos metadatos. CI y validación Devs pendientes.


## D3.0 — Etapa 13: diagnóstico explícito de cobertura de abastecimiento

Dev confirma ubicación correcta Action #91 pero cero OC suplementarias PAMARCO. Se normalizan comparaciones de nombres (mayúsculas y espacios, sin coincidencia difusa) y se muestran conteos por motivo de exclusión: metadatos ausentes, estado, período, divisa, filtros, intercompany y caja chica. Se informa si configuración deshabilita suplemento. No se inventan datos ni se elimina ningún filtro. La causa concreta de P16472 depende de metadatos reales publicados y aún no está confirmada. Pruebas sintéticas añadidas; CI y Devs pendientes. Sin cambios en sincronización ni producción.


## D3.0 — Etapa 13: memoria de abastecimiento en Proveedores 360°

Tras sincronización de recepciones en Devs, el endpoint supplier_receipts devolvió REPORT_MEMORY. Se reutiliza lector incremental de Action #89, con lectura opcional del índice de líneas al final del mismo archivo abierto (misma generación); se retienen únicamente siete campos de movimientos pertinentes a la conciliación y conteos. Se conserva el diagnóstico de cobertura, filtros y reglas de cierre. Se amplía prueba de 21730 movimientos bajo 64 MiB para incluir la consulta de abastecimiento. CI y Devs pendientes. No requiere sincronización ni aumento de límites PHP. Producción intacta.


## D3.0 — Etapa 13 aprobada; inicio de etapa 14

8 diciembre 2026: responsable confirma 11/11 pruebas funcionales en Devs de Action #93 (b7d3292); CI success verificado, run 48164522386. PAMARCO: 8 OC evaluadas, 2 parciales (P16472: 7 movimientos, P16306: 48), 6 sin recepción documentada, 2 documentos efectivos, 55 movimientos, una OC fuera de período. Se inicia validación integral con ejecución de suite existente más integración de sesión y matriz de autorización negativa. Sin cambios ejecutables de aplicación. Pendientes: cobertura operativa, validaciones complementarias 8–10, pruebas reales integrales y reversión, ZIP y liberación autorizada. No se afirma cumplimiento universal.


## D3.0 — Etapa 13 reabierta: detalle OC, memoria y cantidades recibidas

Dev reporta REPORT_MEMORY en recepciones relacionadas de P16472 tras Action #93; la interfaz confundía fallo de lectura con recepción indeterminada. Se migra endpoint receipt_trace al lector incremental de la misma publicación y se conserva índice de líneas para ciclo. Error se muestra como consulta no disponible, sin cero ficticio. Se añade cantidad pedida y cantidad recibida Odoo (qty_received, misma UDM de OC) al modal y Excel; se recupera en sincronización ordinaria y detalle directo, con respaldo directo Manager para cachés antiguas, sin asociación por SKU. Compradores mantienen permisos y dato ausente se muestra vacío hasta actualización de su línea. Modal OC max-w-6xl, PR mantiene ancho, desplazamiento móvil existente. Pruebas sintéticas de memoria y cantidad añadidas. CI y Devs pendientes; producción intacta.


## D3.0 — Etapa 14: validación técnica integral de Action #95

8 diciembre 2026: GitHub Actions run 48166357487, commit 3f04748f649f927541ec26f5da857eee9e8d9976, completado con success verificado. Incluye sintaxis PHP/JS, integración de sesión, matriz de seguridad, regresión y pruebas sintéticas de memoria de 32/64 MiB. Responsable confirma visualmente detalle P16472: recepción parcial, siete movimientos efectivos, dos documentos vinculados y cantidades pedidas/recibidas visibles. Pendiente confirmación específica de Excel y móvil del último cambio, así como validación real integral, conciliaciones complementarias 8–10, reversión y cobertura operativa. No se declara aprobación de pruebas no ejecutadas ni liberación. Registro exclusivamente documental; producción no modificada.


## D3.0 — Candidato a liberación 3.0 · 8 de diciembre de 2026

Validación simplificada de etapas 14 y 15 confirmada por el responsable: Excel OC con cantidades pedidas y recibidas, modal ampliado móvil, cron automático, respaldo de producción y ensayo de reversión (5/5). Se reutilizan las pruebas funcionales previamente aprobadas y CI Action #95 success (3f04748), más CI del registro documental 56285ac success (run 48167339599). Candidato funcional aprobado para solicitar autorización expresa de rama productiva 3.0. No equivale a despliegue productivo ni a auditoría exhaustiva de cobertura de recepciones. Limitaciones conocidas: Odoo documenta recepciones, no existencias; cumplimiento no evaluable sin cobertura; cierre histórico con devoluciones no determinado; recepciones Manager; cantidades de cachés antiguas pueden faltar; exclusión caja chica limita suplemento de OC; exportación de recepción hasta 10000 movimientos por consulta. Validaciones complementarias de etapas 8–10 no repetidas bajo alcance simplificado; casos no comprobados permanecen documentados. Pendientes: autorización expresa, creación de rama 3.0, deploy, validación productiva, ZIP y actualización/verificación de fuentes del proyecto. Rama 2.0 preservada para reversión. Sin cambios de código ejecutable.


## D3.0 — Ajuste visual final del portal antes de liberar 3.0

Se elimina la numeración de Configuración y se garantiza su posición final. Las aplicaciones operativas se numeran automáticamente según el orden del catálogo, antes de aplicar permisos, manteniendo identificadores visuales estables entre perfiles: 01 SLA, 02 Gasto, 03 Proveedores 360°, 04 Constructor de reportes, 05 Recepciones. Los módulos nuevos se incorporan al catálogo y la numeración se calcula sin modificar Configuración. Se conservan iconos, rutas, permisos, diseño y scripts de la versión vigente. Cambio limitado a la vista del portal; CI y comprobación visual en Devs pendientes. Rama productiva 2.0 intacta; 3.0 aún no autorizada.


## D3.0 — Pestaña Sincronizaciones y reconstrucción integral

Configuración separa operaciones y diagnóstico de recepciones de Usuarios. Dos acciones Manager POST/CSRF: sincronización habitual de compras y recepciones (respeta configuración incremental vigente) y reconstrucción completa explícita de compras/detalles/relacional dentro de ventana configurada, más histórico visible de recepciones. La completa ignora watermark y cachés previas para construir datos nuevos dentro de transacción de compras; conserva configuración y publicación anterior si falla esa transacción. Recepciones mantienen su publicación y bloqueo independientes. No se garantiza atomicidad conjunta; feedback informa error si cualquiera falla. Cron conserva llamada sin parámetros. Acciones anteriores de recepciones siguen disponibles internamente por compatibilidad. Pruebas de contrato y autorización añadidas; CI, duración real de reconstrucción y validación Devs pendientes. Producción 2.0 intacta.


## D3.0 — Corrección de memoria en módulo Recepciones

Dev reporta REPORT_MEMORY al abrir Recepciones tras 5ace82b. La ruta receipts_query aún decodificaba el JSON completo; ahora utiliza el lector incremental compartido y conserva la misma agregación, filtros, opciones y paginación de 25 filas. Excel recupera lotes de hasta 1000 filas y verifica identidad de publicación y total antes de generar el archivo; si el cron cambia la publicación se cancela para evitar mezclar datos. No se recorta el universo ni se cambian límites PHP, cron o fórmulas. El lector requiere proyección schema 2 vigente; instalaciones antiguas deben publicar recepciones antes de consultar. Prueba sintética existente bajo 64 MiB ampliada al módulo y último lote de Excel; CI y Devs pendientes. Producción intacta.


## D3.0 — Candidato definitivo a 3.0

8 de diciembre de 2026. Responsable confirma consulta anual de recepciones y Excel completo, sincronización incremental integral y reconstrucción completa integral en Devs (3/3). Carga de Recepciones restaurada y CI del commit 876d1eb aprobado. Se mantienen las validaciones anteriores y limitaciones documentadas, incluida cobertura operativa no comprobada, publicaciones independientes y ausencia de auditoría exhaustiva de todos los consumidores de caché. Pendiente autorización expresa de rama 3.0, despliegue, validación productiva y consolidación ZIP/fuentes. Sin cambios ejecutables; producción 2.0 preservada.


## 3.0 — Liberación productiva validada · 8 de diciembre de 2026

El responsable autorizó la creación de 3.0 desde D3.0, commit exacto fe79e7690ffd68e3b1be02bb9c871d9a347c3fa3 (CI success, run 48173429562). Confirma 7/7 comprobaciones productivas: deploy, seis aplicaciones y numeración, sincronización completa integral, indicadores, búsqueda y trazabilidad PR–OC–Recepción, constructor de reportes y cron de 30 minutos. Rama 2.0 preservada en 68d62141a149993efcdf3770c487a3ef4e8a179e para reversión. Producción validada por el responsable, no mediante acceso directo al hosting. Se conservan limitaciones de cobertura documental, casos complementarios no comprobados y riesgos residuales de memoria. Registro documental en D3.0; rama productiva permanece en el commit desplegado y aprobado. Pendiente incorporación y verificación de ZIP actuales en fuentes del proyecto; cierre administrativo aún no completo.
