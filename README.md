# Portal Ejecutivo de Control de Compras y Proveedores · Grupo Cresta

## D4.0 — Homologación documental colaborativa

El acceso delegado a OC reutiliza el modal tradicional y su exportación Excel, con datos de Odoo y referencia firmada. No habilita notas, historial ni navegación documental fuera del permiso original. Eliminado el visor duplicado. Pendiente validación visual en Devs.

## D4.0 — Gestión colaborativa previa a producción (2026-12-15)

Alertas asignable explícitamente a compradores desde Configuración; acceso global solo dentro del módulo, revisión y auditoría retrospectiva compartidas. Exclusiones históricas exclusivamente Manager. Campana derivada del estado persistido: pendiente cuenta, cualquier otro estado descuenta para todos; volver a pendiente reactiva. Abrir no descuenta. Los antiguos archivos individuales se conservan sin uso; no se migran lecturas como gestión. Actualización de contador y listado cada 60 segundos con página visible; revisión concurrente conserva control de versión y actor. OC delegadas en visor de solo lectura con referencias firmadas por sesión, sin ampliar búsqueda global ni historial documental. Pendiente CI y prueba de dos usuarios en Devs; 4.0 permanece intacta.

## 4.0 — Liberación autorizada (2026-12-14)

Versión consolidada desde D4.0, código funcional aprobado en commit `a4b42386a361db870236363ae379d883da97897c`, Action #174 exitosa. Responsable confirmó ambas pruebas globales en Devs, incluida regresión de módulos existentes, cron de 30 minutos, persistencia, atribución de comprador, ausencia de duplicados por corrección, permisos y PWA. Las notas de pendientes de etapas anteriores son históricas y quedan superadas por estas validaciones.

- Alertas preventivas R01/R02: desviación superior a 5% frente a promedio ponderado y mejor precio histórico comparable, 365 días, mínimo tres OC aprobadas distintas, moneda idéntica y unidad normalizada; sin conversión monetaria.
- Gestión de alertas, exclusiones auditadas, auditoría retrospectiva mensual, notificaciones internas individuales y exportaciones Excel/PDF corporativas. Sin Web Push ni correo.
- Atribución de comprador compartida; corrección histórica separada de evidencia original. La atribución recuperada refleja la consulta actual a Odoo.
- Sincronización instrumentada y optimización de recepciones; tiempos finales no aportados, no se certifica un tiempo máximo.
- Despliegue: respaldar datos y configuración privada, seleccionar 4.0 en GitVersions, preservar cron y verificar sincronización, permisos y módulos. Reversión: seleccionar 3.0 y conservar respaldos; no eliminar datos de alertas.
- Estado: liberación autorizada; despliegue y validación productiva, CI del commit consolidado y actualización de ZIP en fuentes pendientes de confirmación. No fusionar a main.

## D4.0 — Corrección de atribución preventiva existente

Action #168 y PDF, notificaciones y permisos validados en Devs. Regresión detectó aprobador mostrado en alertas anteriores. La sincronización consulta OC históricas pendientes de atribución por ID y aplica el servicio compartido de comprador; guarda metadatos separados con fecha de consulta, sin modificar evidencia, identificadores, estados ni fingerprints. OC no recuperadas quedan sin atribución verificada y se reintentan; no se muestra assigned_to como comprador. La asignación recuperada es actual, no prueba histórica. Prueba de ledger añadida para integridad e idempotencia; CI y validación real pendientes.

## D4.0 — PDF corporativo y atribución preventiva

Action #158 y auditoría mensual validadas por responsable; exportaciones funcionales. PDF compartido A4 horizontal con identidad Cresta, filtros, indicadores, tabla paginada y formatos numéricos; sin dependencias nuevas. Atribución de comprador compartida entre auditoría y nuevas detecciones preventivas. Se conserva fingerprint anterior para evitar duplicados; evidencias previas no se reescriben y se identifican como atribución anterior. Excel conserva estructura, con comprador corregido en nuevas detecciones. Pendiente CI, validación visual PDF y sincronización Devs.

## D4.0 — Atribución de comprador retrospectivo

Validación Devs #153: apertura de OC confirmada; búsqueda Bryan sin coincidencias. Se sustituye assigned_to por atribución de comprador mediante follower_id de PR vinculada, follower_id de OC y user_id como respaldo. Dominio de conteo, sugerencias y ejecución compartido; resultados y exportaciones muestran comprador resuelto. Pendiente validar con Odoo real. No se modifica atribución de alertas preventivas persistidas ni motor de precios.

## D4.0 — Corrección de auditoría en Devs

Action #148 confirmada por responsable. Enlaces retrospectivos usan referencia documental OC, no ID interno; referencias sin nombre quedan como texto. Sugerencias consultan registros mediante search_read paginado en vez de read_group, con filtros relacionales directos y contexto de los otros filtros. Conteo y ejecución comparten dominio. Se conserva assigned_to como criterio de comprador; pendiente verificar comportamiento real Odoo y correspondencia con comprador esperado. Prueba automatizada de sugerencias y dominio actualizada. Sin cambios a motor ni cron.

## D4.0 — Seguimiento de auditoría mensual

Action #142 confirmada; separación de alertas validada en Devs. Auditoría incorpora conteo inicial con idénticos filtros, avance, tiempo activo transcurrido, ETA aproximada y estados de ejecución, pausa, interrupción y finalización. El 100% requiere fin de paginación confirmado; diferencias del universo inicial se indican. Una consulta adicional por ejecución, sin cambios al motor ni cron. Pausa conserva resultados en la página; no persiste al recargar. CI y validación funcional pendientes.

## D4.0 — Gestión operativa de alertas

Validación Devs comunicada hasta exclusión/restauración histórica. Action #138 confirmada por responsable. Preventivas separa activas (pendiente, investigación, escalada) y gestionadas (justificada, corregida, cerrada); indicadores y exportaciones según pestaña y filtros, paginación de 25 sin limitar exportación, total histórico global, colores y ayuda de estados. Impacto abierto mantiene deduplicación por última detección y moneda, con dos decimales. Campana conserva lectura independiente; enlaces abren la pestaña correspondiente. Sin cambios al motor, permisos, cron o evidencia. Pendiente CI y validación visual antes de retomar pruebas globales.

## D4.0 — Candidata a liberación

Action #123 verificada exitosa. Se retiran diagnóstico temporal de precios, ruta, interfaz y casos de replay fijos; se conserva evaluación retrospectiva mensual. Se centra diálogo de campana y valida paginación antes de registrar lectura. Producción 3.0 intacta. Sin nuevas dependencias ni cambios de cron. Pendientes CI de consolidación, dos validaciones globales Devs, autorización 4.0 y actualización de fuentes. El diagnóstico de inventario preexistente se conserva. Las exclusiones históricas no modifican alertas emitidas; auditoría mensual utiliza configuración vigente, no reconstrucción de revisiones originales.

## D4.0 — Etapa 9: integridad y controles

Reconciliación completa por producto cada 24 horas al evaluarlo, independiente del watermark incremental; caché anterior se reconstruye al primer uso. Notificaciones descartan respuestas obsoletas y reintentan refresco pendiente. Exclusión reversible de líneas históricas presentes en evidencia preventiva, exclusiva Manager, justificación obligatoria, actor y fecha, persistencia privada atómica. Aplica a futuras evaluaciones preventivas y auditoría mensual; no altera evidencia publicada ni fuerza nuevas notificaciones de revisiones idénticas. Pruebas unitarias incorporadas; CI y validación global pendientes. No cambia umbrales ni cron.

## D4.0 — Etapa 8: alcance revisado

Por decisión del responsable, se retira Web Push del alcance: evitar fatiga de alertas por volumen diario de OC. Se mantienen exclusivamente las notificaciones internas de etapa 7 en portal, módulos y PWA, sin avisos del sistema operativo, correo ni sonido. No se incorpora Composer, VAPID ni dependencias adicionales. Action #106 confirmada por el responsable; validación funcional de notificaciones internas diferida a las pruebas globales previas a producción.

## D4.0 — Etapa 7: notificaciones internas

Campana global Manager, lectura individual persistente por usuario, notificaciones derivadas de IDs del ledger (incluye detecciones existentes), paginación de 30, actualización cada 60 segundos con página visible y al recuperar foco. Abrir evidencia registra lectura sin modificar gestión. Sin Odoo adicional, correo ni cambios al cron. CI y validación funcional global pendientes; no incluye push.

## D4.0 — Homologación visual de alertas

Auditoría mensual: navegación separada, filtros con desplegable explícito y estados de búsqueda, indicadores de cobertura; aceptación funcional comunicada por usuario. Preventivas: modal corporativo, reglas explicadas, impacto sin sumar reglas, referencias tabulares y consulta bajo demanda de nombres actuales de OC/proveedor restringida a referencias del ledger y Manager. No modifica evidencia, motor, cron ni permisos. Si falla Odoo se conservan IDs; el enlace documental cierra el diálogo preventivo para abrir el modal existente. Pendiente CI y validación visual/documental en Devs; exportaciones mantienen formato previo.

## D4.0 — Etapa 6.1: auditoría mensual

Manager, POST/CSRF, mes calendario pasado por creación OC (Guatemala), OC actualmente aprobadas, filtros textuales previos por comprador, proveedor y sociedad. Reutiliza PriceReplay y PriceEngine; una OC por petición secuencial, pausa y continuación, cobertura parcial explícita, Excel/PDF separados. Sin persistencia, notificaciones ni cambios al cron. Referencias 365 días anteriores a creación, datos actuales, no revisiones originales. Límite de 10000 filas por consulta histórica existente; un mes completo puede requerir numerosas llamadas y no constituye snapshot transaccional. Pendiente CI, rendimiento y controles noviembre/diciembre (diciembre solo disponible en enero). 

## D4.0 — Etapa 6: interfaz de alertas

Portal 06 Alertas de Compras exclusivo Manager, filtros, indicadores de detecciones, impacto potencial por moneda y última revisión abierta por línea, evidencia histórica por IDs, Excel/PDF de selección, gestión auditada con nota y control de concurrencia bajo bloqueo del ledger. No cambia motor ni cron. Sin notificaciones ni exclusión histórica auditada todavía. Pendiente CI y Devs; lectura de ledger completo, sin paginación, referencias sin nombres históricos. No representa pérdida efectiva ni estado actual Odoo. Etapa 5.1: Devs selectiva 37.721 s frente a 98.558 s, 124 llamadas frente a 363; recepciones 16.543 s y 40 llamadas, 2 alertas nuevas. HTTP 502 previo recuperado en siguiente ejecución; regresión funcional y cobertura pendientes.

## D4.0 — Etapa 5.1: ventana incremental documental

Action #52 confirmada; Devs integral 59.31 s y selectiva 47.23 s. Para cabeceras de recepción y OC y líneas OC se consulta write_date reciente por modelo, filtrando localmente IDs vinculados, con watermark al inicio y solapamiento de 900 s. Primera ejecución sin watermark fuerza lectura integral. Se mantienen manifiestos de movimientos y líneas, atribución PR directa y reconciliación horaria. Eliminaciones de documentos vinculados sin cambio detectable pueden quedar pendientes hasta reconciliación; no se garantiza equivalencia inmediata. Pruebas de reutilización y cambio reciente añadidas; pendiente CI y Devs. Reversión fced81f.

## D4.0 — Etapa 5.1: diagnóstico selectivo y transporte

JSON Devs anterior sin linked_mode ni last_full_linked_utc: despliegue selectivo no confirmado. Se corrigen conteos de filas completas recuperadas, se registran tiempos y filas por modelo durante adquisición (no atribución PR), modo selectivo y fase de fallo; reintento único de lecturas ante códigos transitorios permitidos, sin registrar mensajes remotos ni credenciales. Se conserva reconciliación integral horaria. Pendiente CI y dos sincronizaciones ordinarias consecutivas en Devs. No se garantiza reducción adicional ni resolución del 504.

## D4.0 — Etapa 5.1: recuperación selectiva

Devs con lotes 2000: 57.16 s, Recepciones 38.32 s/76 llamadas. Cabeceras de recepción, líneas y cabeceras OC se reutilizan por manifiesto de write_date e invalidación por cambios de movimientos y líneas dependientes. Relectura integral al iniciar y cada hora en el cron existente; PR de atribución y catálogos permanecen en lectura directa por seguridad. Cambios calculados sin propagación detectable pueden esperar hasta reconciliación; no se garantiza equivalencia inmediata. Pendiente CI y comparación funcional Devs. Reversión al commit 4f58cfc.

## D4.0 — Etapa 5.1: lotes de Recepciones

Medición Devs: 98.56 s totales, Recepciones 79.39 s y 283 llamadas (74.16 s API). Se amplían lotes de IDs y páginas de Recepciones de 500 a 2000, incluida atribución PR. Se preservan manifiestos, reconciliación, relectura de campos calculados, validación de relaciones y paginación por ID. Sin cambios de permisos, cron o indicadores. Pendiente CI, memoria y comparación real de tiempos y cobertura; reversión a lotes de 500 si el servidor no admite 2000.

## D4.0 — Etapa 5: diagnóstico de rendimiento

Medición monotónica de compras/caché, recepciones y alertas, con tiempo y número de llamadas API por fase (autenticación separada en log). Resumen en mensaje de sincronización y log PHP incluso ante excepción. Sin consultas adicionales ni cambios de reglas o cron. Pendiente CI y medición real Devs.

## D4.0 — Etapa 5: optimización tras timeout 504

Consultas agrupadas, índice producto/moneda y caché privada de referencias por producto bajo demanda. Actualización incremental con solapamiento de 15 minutos; reconstrucción de productos tras 24 horas sin actualización, caducidad de cobertura inactiva a siete días. Publicación atómica bajo bloqueo del ledger existente. Se conservan alertas previas. No es una carga global del catálogo; la primera consulta de cada producto recupera 365 días. Eliminaciones de líneas sin cambio de cabecera pueden persistir hasta reconciliación completa; pendiente corregir y validar. Tiempos de candidatos y evaluación en log PHP. Pendiente CI y rendimiento Devs; no liberar a producción.

## D4.0 — Etapa 5: integración candidata

Prueba retrospectiva real recibida: tres OC, diez líneas con alertas; muestra dirigida, no tasa de falsos positivos. Integración posterior a sincronización exitosa, con lectura Odoo independiente de rango del dashboard, candidatos pendientes y cambios de cabecera/línea, ventana de 365 días, sin FX. Ledger privado atómico con bloqueo, watermark y deduplicación por revisión. Inicio: pendientes y cambios últimos 30 minutos; solapamiento posterior de 15 minutos. No se reconstruye historial de alertas anteriores. Fallos conservan ledger y watermark. Pendiente CI, carga/tiempo real en Devs, tratamiento de cancelaciones y líneas eliminadas, exclusiones auditadas y reintentos de referencias insuficientes; sin interfaz ni notificaciones. No liberar a producción.

## D4.0 — Etapa 4: prueba retrospectiva temporal

Action #9 confirmada verde por responsable. Consulta Manager de solo lectura para P17103, P17195 y P17609; paginación con verificación de conteos, misma moneda, historial previo a creación, exclusiones intercompany actuales y ejecución del motor. JSON privado. No reconstruye revisiones históricas ni fecha exacta de envío a aprobación. Pendiente CI y ejecución en Devs. Sin cron ni notificaciones.

## D4.0 — Etapa 3: motor puro de precios

Comparación exclusivamente por ID de moneda, sin FX; subtotal neto y UOM compatible; 365 días, tres OC independientes, promedio ponderado y mínimo, desviación estrictamente superior a 5 %, exclusiones por proveedor y línea. Severidad porcentual 15/30 %, económica GTQ 1000/10000; otras monedas solo porcentaje hasta configurar umbrales propios. Evidencia por referencia y detección posterior a aprobación. Pruebas sintéticas incorporadas a CI; resultados pendientes. Sin conexión al cron ni persistencia todavía. Diagnóstico real previo recibido; cobertura y write_date pendientes. Los datos de entrada deben ser canónicos y sin revisiones duplicadas conflictivas; la integración deberá garantizarlo.

## D4.0 — Etapa 2: diagnóstico temporal de precios

14 diciembre 2026. Base estable 14502b5; producción 3.0 y D3.0 preservadas. Responsable autoriza reglas independientes >5 % sobre promedio ponderado y mejor precio comparable, exclusiones históricas justificadas y auditadas, severidad y diagnóstico temporal. Se incorpora consulta Manager POST/CSRF en Configuración > Sincronizaciones, con siete modelos permitidos, metadatos, conteos y muestras de hasta 20 registros por consulta; no escribe en Odoo ni cachés. JSON privado, sin credenciales. Los conteos y muestras no prueban cobertura por producto ni propagación de write_date; pendientes evidencia real, normalización, prueba controlada y CI. Motor, alertas y push todavía no implementados. Cron de 30 minutos sin cambios. Retirar utilidad antes de liberar.

## D3.0 — Corrección posterior a liberación: acceso asignable a Recepciones y diseños compartidos

9 diciembre 2026. Autorizado por responsable: Recepciones se incorpora a módulos asignables desde Configuración. Manager conserva acceso completo; compradores requieren asignación explícita, sin modificar permisos existentes automáticamente. El lector incremental filtra antes de opciones, indicadores, trazabilidad y exportaciones por comprador atribuido desde OC/PR de Odoo, excluyendo movimientos sin atribución válida. El constructor requiere permisos de reportes y recepciones para este modelo; diseños públicos no conceden permisos. Se valida restauración de modelo, columnas, filtros y orden y se adapta eq/ne histórico a selección múltiple. Pruebas sintéticas de aislamiento añadidas; CI y Devs pendientes. Producción 3.0 intacta. No se incrementa versión sin autorización.

## 3.0 — Liberación productiva validada · 8 de diciembre de 2026

El responsable autorizó la creación de 3.0 desde D3.0, commit exacto fe79e7690ffd68e3b1be02bb9c871d9a347c3fa3 (CI success, run 48173429562). Confirma 7/7 comprobaciones productivas: deploy, seis aplicaciones y numeración, sincronización completa integral, indicadores, búsqueda y trazabilidad PR–OC–Recepción, constructor de reportes y cron de 30 minutos. Rama 2.0 preservada en 68d62141a149993efcdf3770c487a3ef4e8a179e para reversión. Producción validada por el responsable, no mediante acceso directo al hosting. Se conservan limitaciones de cobertura documental, casos complementarios no comprobados y riesgos residuales de memoria. Registro documental en D3.0; rama productiva permanece en el commit desplegado y aprobado. Pendiente incorporación y verificación de ZIP actuales en fuentes del proyecto; cierre administrativo aún no completo.

## D3.0 — Candidato definitivo a 3.0

8 de diciembre de 2026. Responsable confirma consulta anual de recepciones y Excel completo, sincronización incremental integral y reconstrucción completa integral en Devs (3/3). Carga de Recepciones restaurada y CI del commit 876d1eb aprobado. Se mantienen las validaciones anteriores y limitaciones documentadas, incluida cobertura operativa no comprobada, publicaciones independientes y ausencia de auditoría exhaustiva de todos los consumidores de caché. Pendiente autorización expresa de rama 3.0, despliegue, validación productiva y consolidación ZIP/fuentes. Sin cambios ejecutables; producción 2.0 preservada.

## D3.0 — Corrección de memoria en módulo Recepciones

Dev reporta REPORT_MEMORY al abrir Recepciones tras 5ace82b. La ruta receipts_query aún decodificaba el JSON completo; ahora utiliza el lector incremental compartido y conserva la misma agregación, filtros, opciones y paginación de 25 filas. Excel recupera lotes de hasta 1000 filas y verifica identidad de publicación y total antes de generar el archivo; si el cron cambia la publicación se cancela para evitar mezclar datos. No se recorta el universo ni se cambian límites PHP, cron o fórmulas. El lector requiere proyección schema 2 vigente; instalaciones antiguas deben publicar recepciones antes de consultar. Prueba sintética existente bajo 64 MiB ampliada al módulo y último lote de Excel; CI y Devs pendientes. Producción intacta.

## D3.0 — Pestaña Sincronizaciones y reconstrucción integral

Configuración separa operaciones y diagnóstico de recepciones de Usuarios. Dos acciones Manager POST/CSRF: sincronización habitual de compras y recepciones (respeta configuración incremental vigente) y reconstrucción completa explícita de compras/detalles/relacional dentro de ventana configurada, más histórico visible de recepciones. La completa ignora watermark y cachés previas para construir datos nuevos dentro de transacción de compras; conserva configuración y publicación anterior si falla esa transacción. Recepciones mantienen su publicación y bloqueo independientes. No se garantiza atomicidad conjunta; feedback informa error si cualquiera falla. Cron conserva llamada sin parámetros. Acciones anteriores de recepciones siguen disponibles internamente por compatibilidad. Pruebas de contrato y autorización añadidas; CI, duración real de reconstrucción y validación Devs pendientes. Producción 2.0 intacta.

## D3.0 — Ajuste visual final del portal antes de liberar 3.0

Se elimina la numeración de Configuración y se garantiza su posición final. Las aplicaciones operativas se numeran automáticamente según el orden del catálogo, antes de aplicar permisos, manteniendo identificadores visuales estables entre perfiles: 01 SLA, 02 Gasto, 03 Proveedores 360°, 04 Constructor de reportes, 05 Recepciones. Los módulos nuevos se incorporan al catálogo y la numeración se calcula sin modificar Configuración. Se conservan iconos, rutas, permisos, diseño y scripts de la versión vigente. Cambio limitado a la vista del portal; CI y comprobación visual en Devs pendientes. Rama productiva 2.0 intacta; 3.0 aún no autorizada.

## D3.0 — Candidato a liberación 3.0 · 8 de diciembre de 2026

Validación simplificada de etapas 14 y 15 confirmada por el responsable: Excel OC con cantidades pedidas y recibidas, modal ampliado móvil, cron automático, respaldo de producción y ensayo de reversión (5/5). Se reutilizan las pruebas funcionales previamente aprobadas y CI Action #95 success (3f04748), más CI del registro documental 56285ac success (run 48167339599). Candidato funcional aprobado para solicitar autorización expresa de rama productiva 3.0. No equivale a despliegue productivo ni a auditoría exhaustiva de cobertura de recepciones. Limitaciones conocidas: Odoo documenta recepciones, no existencias; cumplimiento no evaluable sin cobertura; cierre histórico con devoluciones no determinado; recepciones Manager; cantidades de cachés antiguas pueden faltar; exclusión caja chica limita suplemento de OC; exportación de recepción hasta 10000 movimientos por consulta. Validaciones complementarias de etapas 8–10 no repetidas bajo alcance simplificado; casos no comprobados permanecen documentados. Pendientes: autorización expresa, creación de rama 3.0, deploy, validación productiva, ZIP y actualización/verificación de fuentes del proyecto. Rama 2.0 preservada para reversión. Sin cambios de código ejecutable.

## D3.0 — Etapa 14: validación técnica integral de Action #95

8 diciembre 2026: GitHub Actions run 48166357487, commit 3f04748f649f927541ec26f5da857eee9e8d9976, completado con success verificado. Incluye sintaxis PHP/JS, integración de sesión, matriz de seguridad, regresión y pruebas sintéticas de memoria de 32/64 MiB. Responsable confirma visualmente detalle P16472: recepción parcial, siete movimientos efectivos, dos documentos vinculados y cantidades pedidas/recibidas visibles. Pendiente confirmación específica de Excel y móvil del último cambio, así como validación real integral, conciliaciones complementarias 8–10, reversión y cobertura operativa. No se declara aprobación de pruebas no ejecutadas ni liberación. Registro exclusivamente documental; producción no modificada.

## D3.0 — Etapa 13 reabierta: detalle OC, memoria y cantidades recibidas

Dev reporta REPORT_MEMORY en recepciones relacionadas de P16472 tras Action #93; la interfaz confundía fallo de lectura con recepción indeterminada. Se migra endpoint receipt_trace al lector incremental de la misma publicación y se conserva índice de líneas para ciclo. Error se muestra como consulta no disponible, sin cero ficticio. Se añade cantidad pedida y cantidad recibida Odoo (qty_received, misma UDM de OC) al modal y Excel; se recupera en sincronización ordinaria y detalle directo, con respaldo directo Manager para cachés antiguas, sin asociación por SKU. Compradores mantienen permisos y dato ausente se muestra vacío hasta actualización de su línea. Modal OC max-w-6xl, PR mantiene ancho, desplazamiento móvil existente. Pruebas sintéticas de memoria y cantidad añadidas. CI y Devs pendientes; producción intacta.

## D3.0 — Etapa 13 aprobada; inicio de etapa 14

8 diciembre 2026: responsable confirma 11/11 pruebas funcionales en Devs de Action #93 (b7d3292); CI success verificado, run 48164522386. PAMARCO: 8 OC evaluadas, 2 parciales (P16472: 7 movimientos, P16306: 48), 6 sin recepción documentada, 2 documentos efectivos, 55 movimientos, una OC fuera de período. Se inicia validación integral con ejecución de suite existente más integración de sesión y matriz de autorización negativa. Sin cambios ejecutables de aplicación. Pendientes: cobertura operativa, validaciones complementarias 8–10, pruebas reales integrales y reversión, ZIP y liberación autorizada. No se afirma cumplimiento universal.

## D3.0 — Etapa 13: memoria de abastecimiento en Proveedores 360°

Tras sincronización de recepciones en Devs, el endpoint supplier_receipts devolvió REPORT_MEMORY. Se reutiliza lector incremental de Action #89, con lectura opcional del índice de líneas al final del mismo archivo abierto (misma generación); se retienen únicamente siete campos de movimientos pertinentes a la conciliación y conteos. Se conserva el diagnóstico de cobertura, filtros y reglas de cierre. Se amplía prueba de 21730 movimientos bajo 64 MiB para incluir la consulta de abastecimiento. CI y Devs pendientes. No requiere sincronización ni aumento de límites PHP. Producción intacta.

## D3.0 — Etapa 13: diagnóstico explícito de cobertura de abastecimiento

Dev confirma ubicación correcta Action #91 pero cero OC suplementarias PAMARCO. Se normalizan comparaciones de nombres (mayúsculas y espacios, sin coincidencia difusa) y se muestran conteos por motivo de exclusión: metadatos ausentes, estado, período, divisa, filtros, intercompany y caja chica. Se informa si configuración deshabilita suplemento. No se inventan datos ni se elimina ningún filtro. La causa concreta de P16472 depende de metadatos reales publicados y aún no está confirmada. Pruebas sintéticas añadidas; CI y Devs pendientes. Sin cambios en sincronización ni producción.

## D3.0 — Etapa 13: cobertura documental de Proveedores 360°

Validación Devs PAMARCO: cohorte de seis OC de compras omitía P16472, conocida por recepción y detalle directo. Se añade cohorte suplementaria de OC confirmadas purchase/done vinculadas a recepciones, con fecha real de creación, moneda, proveedor, comprador, sociedad, solicitante y exclusión intercompany; deduplicación por referencia, ambigüedad conservadora del servicio existente. No se alteran indicadores financieros ni cohorte original. Con exclusión de caja chica activa, se omite suplemento porque no hay clasificación equivalente comprobada fuera de caché; se informa explícitamente. Se mueve sección al final. Requiere sincronización incremental para nuevos metadatos. CI y validación Devs pendientes.

## D3.0 — Etapa 13: validación del constructor de recepciones

El responsable confirma las tres pruebas en Devs tras Action #89: consulta general sin filtros con 13 columnas y orden por fecha descendente, consulta P16472 filtrada por recepción efectiva y exportación Excel. GitHub Actions del commit b01b9035d06da20340093aed0804f534d7603bea completado con éxito (run 48159873394), incluida prueba sintética bajo 64 MiB. Corrección de memoria validada funcionalmente para las consultas ensayadas. No se registra un conteo real nuevo no comunicado. Pendiente confirmación funcional de Proveedores 360°, diseños de recepción, permisos y regresión del nuevo modelo; cumplimiento no evaluable sin cobertura operativa. Producción intacta. Registro exclusivamente documental.

## D3.0 — Etapa 13: optimización de memoria del constructor de recepciones

Dev reporta REPORT_MEMORY tras Action #88. Se sustituye carga JSON completa por lector incremental de la publicación atómica existente, se proyectan únicamente campos usados por columnas/filtros/orden/opciones y se evita índice relacional redundante para modelo plano. Se conservan universo, orden, filtros, paginación, fechas y límite de exportación existente. Prueba sintética de 21730 movimientos bajo 64 MiB incorporada (CI pendiente). No requiere sincronización ni cambios de límites PHP. Causa exacta del pico en servidor pendiente de confirmación funcional. Producción intacta.

## D3.0 — Etapa 13: integración analítica documental

Constructor Manager incorpora modelo independiente de movimientos de recepción, campos PR/OC/recepción, comprador, solicitante, proveedor, cantidades normalizadas e históricas, fechas Guatemala, estados traducidos, filtros Y/O, opciones, orden, diseños y Excel. No mezcla snapshots ni expande relaciones múltiples; exportación de recepciones limitada a 10000 movimientos con error explícito para refinar. Diseños de recepción exclusivos Manager incluso compartidos. Proveedores 360° Manager incorpora cohorte de OC firmes ya filtradas (incluye divisa, exclusiones y período OC) y todo histórico disponible de recepciones relacionadas, estados de ReceiptCycle, documentos/movimientos efectivos, devoluciones, detalle paginado, tiempos SAP a cierre con fechas comprobadas y Excel independiente. No se habilita índice de cumplimiento por ausencia de cobertura operativa validada; sin recepción no equivale a incumplimiento. No se cambian cron, fórmulas existentes ni cachés. CI y Devs pendientes; producción intacta.

## D3.0 — Etapa 12: aprobación funcional definitiva (8 de diciembre de 2026)

El responsable confirma 15/15 pruebas en Devs de Action #86, commit 7df3b398d37f23d0de11a90d6842eebeaafb6a7c: búsqueda documental única, SKU/descripción/responsables, referencias exactas, contadores/columnas, navegación PR–OC–recepción, OC directa, autorizaciones, quinta etapa, Chatter, conciliación del estado de recepción contra Odoo, Excel, paginación/ordenamiento, móvil/PWA/oscuro, permisos y regresión. Etapa 12 aprobada funcionalmente según validación reportada; no implica cobertura operativa universal ni conciliación exhaustiva de etapas 8–10. Pendientes: validaciones complementarias 8–10, aplicabilidad/cobertura antes de indicadores de cumplimiento, cierre histórico con devoluciones, seguridad/rendimiento integral y consolidación ZIP/fuentes. Etapa 13 no iniciada. Registro documental sin cambios ejecutables ni modificación de producción.

## D3.0 — Etapa 12: historial OC directo y cierre documental de recepción

Action #85 validada visualmente por responsable. Se habilita Chatter de OC directa exclusivamente Manager, con autorización de sesión y CSRF existentes y resolución exacta única por Odoo en cada consulta/adjunto. Compradores conservan alcance previo. Quinta etapa del modal OC para Manager, tanto caché como directo: consulta asincrónica de resumen sobre todos los movimientos de la misma publicación, no solo primera página. La proyección incorpora IDs de todas las líneas de cabecera (sin cargar caché cruda al consultar). Cierre conservador: todas las líneas esperadas presentes, estado completo y conciliación coincidente; si faltan líneas, cantidades indeterminadas o diferencias, no se certifica cierre. Con devoluciones se omite fecha de cierre histórico aunque el neto actual esté completo; sin recepción no se infiere incumplimiento. Fecha de cierre sin devoluciones: última recepción efectiva, no fecha programada. Se distingue ciclo administrativo, SAP a recepción e integral; duraciones solo con fechas válidas y orden cronológico. No se cambia fórmula SLA ni cobertura operativa. Requiere sincronización incremental para publicar IDs esperados; CI y Devs pendientes. Producción intacta.

## D3.0 — Etapa 12: línea de tiempo del detalle OC directo

Evidencia Devs Action #84: P16472 abre con 17 líneas y SAP 104311, pero línea de tiempo omitía fechas PR/OC/SAP. Causa comprobada en código: contrato de metadatos incompleto, no evidencia de incumplimiento operativo. Se recuperan create_date/date_start, approval_date, assigned_to y state de PR, date_approve, sap_date y autorizadores de OC; se mapean campos y duraciones conforme a integración existente, fechas Guatemala y Date sin desplazamiento (mediodía local convencional). Si SAP tiene referencia pero falta fecha, se muestra explícitamente dato no disponible sin afirmar que no está aprobado; tampoco se afirma aprobación solo por fecha SAP. Se oculta nota no consultada en respaldo directo. Pruebas sintéticas de fechas, autorizadores, SAP y faltantes añadidas. CI y cotejo real Odoo pendientes. Sin cambios de sincronización, permisos ni producción.

## D3.0 — Etapa 12: restauración de atribución y corrección Action #83

Action #83 falló en tests/receipt_order_detail.php línea 13. Comparación con commit validado 158ff46 identifica regresión por árbol base anterior en la publicación 1a25fb0: ReceiptOrderAttribution y su prueba perdieron requested_by/requester. Se restauran ambos archivos íntegros desde 158ff46 sobre el árbol vigente 3443432, se separan las aserciones de detalle y se añade verificación de adquisición de solicitante durante sincronización. Se conservan las correcciones posteriores de búsqueda, columnas y detalle OC. No se relajan las pruebas ni se cambian permisos o cron. CI y Devs pendientes; sincronización incremental necesaria para recuperar solicitantes si la proyección fue regenerada durante la regresión. Producción no modificada.

## D3.0 — Etapa 12: detalle OC bajo demanda

Evidencia Devs posterior a Action #82: búsqueda P16472 correcta, modal OC no encontrado; PR y recepciones operativos. Si el detalle habitual no encuentra OC, Manager puede recuperar cabecera exacta y líneas completas mediante API Odoo de solo lectura, sin modificar cachés ni cobertura analítica. Se verifica unicidad y vínculo por ID, importes y moneda reales; fecha Guatemala. Se reutiliza modal/exportación y sección de recepciones. Historial y edición de notas deshabilitados para respaldo directo hasta homologar su autorización; compradores conservan controles existentes. Prueba sintética añadida; CI y Devs pendientes. No requiere sincronización. Producción intacta.

## D3.0 — Etapa 12: restaurar alineación del buscador documental

Captura Devs posterior a Action #81 confirma cuatro documentos para P16472 (1 PR, 1 OC, 2 recepciones), pero revela regresión de encabezado de ocho columnas frente a nueve celdas. Se restaura Solicitante y se genera colgroup y encabezado desde una sola definición de nueve columnas con anchos que suman 100%. Se añade prueba de contrato de estructura y orden. Corrección exclusivamente visual; sin cambios de lógica, datos, sincronización o permisos. CI y validación visual Devs pendientes.

## D3.0 — Etapa 12: OC exacta presente en su categoría

Evidencia Devs Action #80: P16472 figuraba en PR y dos recepciones, pero no como OC propia. El modo documental conserva búsqueda de relacionados aunque exista coincidencia exacta y añade cabecera autorizada aunque no tenga líneas. Para Manager, una OC exacta comprobada por ID en la proyección de recepciones se incorpora si falta en compras; no se usa fecha de recepción como fecha OC. Próxima sincronización incluye date_order Guatemala; proyección anterior deja fecha vacía. La fila de respaldo no garantiza detalle de compras fuera de cobertura; se conserva control de permisos y modal existente. Coincidencia exacta única abre detalle y conserva listado relacionado debajo. Sin cambios de cron ni indicadores. CI y Devs pendientes.

## D3.0 — Etapa 12: fecha uniforme y solicitante documental

Tras validación visual de búsqueda por botas en Devs (37 documentos: 10 PR, 6 OC, 21 recepciones), se unifica presentación/exportación de fecha documental a YYYY-MM-DD sin alterar fecha/hora Guatemala de origen ni ordenamiento. Columna Solicitante en resultados y Excel. Recepciones recuperan requested_by de PR vinculada durante la misma consulta existente de atribución, sin consultas adicionales, agrupan solicitantes distintos por documento y permiten búsqueda por ese nombre. Sin PR o dato disponible queda vacío, sin inferir comprador como solicitante. Requiere próxima sincronización incremental para poblar la proyección compatible. Permisos, cron y fórmulas intactos. CI y Devs pendientes.

## D3.0 — Etapa 12: búsqueda por documento, no por línea

Action #78 evidencia búsqueda por comprador que devuelve movimientos duplicados y omite PR/OC por no incluir comprador en búsqueda de compras. Se incorpora modo documental al buscador de compras, con coincidencia por comprador/solicitante/sociedad y contenido de líneas, una coincidencia por documento antes del límite histórico; recepción agrupa por picking_id antes de presentar y recupera todos los vínculos del documento. Resultados con columnas PR/OC/Recepción independientes y clicables, paginación cliente de 50 documentos, exportación documental completa. No se suman cantidades ni montos de líneas. Referencias ausentes no se inventan; documentos fuera de caché de compras pueden no abrir detalle. Recepciones Manager, permisos anteriores intactos. Sin cambios de sincronización ni caché; CI y Devs pendientes.

## D3.0 — Etapa 12: integración de recepciones en búsqueda inicial

Tras evidencia Devs de Action #77, se corrige búsqueda exacta de recepción que inicialmente mostraba cero resultados. Se consulta endpoint de recepciones automáticamente después de compras, solo Manager, se combina coincidencia exacta por tipo/ID y abre recepción única; ambigüedades muestran selección. Todos y Recepciones incluyen movimientos y contador real, con límite inicial de 100 movimientos y acceso al listado paginado restante. Exportación de búsqueda incluye recepciones mostradas; bloquea exportación si la selección excede el límite para no entregar archivo incompleto. Error de recepciones se informa sin ocultar resultados de compras. No cambia caché, cron ni permisos; no requiere sincronización. CI y validación Devs pendientes.

## D3.0 — Etapa 12: trazabilidad documental inicial

Se amplía el buscador global con pestaña Recepciones de consulta independiente Manager, búsqueda por documento/OC/producto/proveedor/comprador y PR cuando figure en proyección. Endpoint protegido y paginado, sin cargar simultáneamente cachés de compras. Modal corporativo de movimientos por documento, enlaces a OC/PR mediante detalle existente, referencias de backorder y devolución; OC muestra sección de recepciones vinculadas. Proyección conserva request_id y referencia PR tras próxima sincronización; anteriores siguen legibles. No se altera autorización de compras ni se abre acceso a compradores. La búsqueda de recepciones es pestaña independiente, no fusiona automáticamente resultados PR/OC. Detalles de OC/PR fuera de caché de compras pueden no estar disponibles; no se inventan registros. No incorpora chatter de recepciones ni indicadores de cumplimiento. Pruebas CI y Devs pendientes; fuentes ZIP y validaciones complementarias pendientes. Producción intacta.

## D3.0 — Etapa 11: aprobación del acabado visual (8 de diciembre de 2026)

El responsable confirma las 9/9 pruebas funcionales y visuales de Action #75 en Devs sobre el commit 4e13da29192de039ce7fd68ffbf9995ed5a9e4c7: presentación corporativa del modal, secciones, desplazamiento/cierre, móvil/PWA/modo oscuro, diseño PDF, correspondencia de indicadores PDF, formato Excel, hoja Contexto e integridad de registros exportados. Junto con las 12/12 de Action #73, se registran 21/21 pruebas aprobadas del módulo Recepciones. Etapa 11 aprobada funcional y visualmente. No se altera código, cron, permisos, cálculos ni producción. Se mantienen pendientes las validaciones complementarias de etapas 8–10 (conciliación individual y cambios incrementales reales identificados), cobertura y aplicabilidad operativa antes de indicadores de cumplimiento, seguridad/rendimiento integral y consolidación ZIP/fuentes. Etapa 12 aún no iniciada.

## D3.0 — Etapa 11: acabado visual de recepciones

Pulido autorizado posterior a Action #73. Modal agrupado en seis secciones con encabezado corporativo, estado, scroll interno y diseño responsive/oscuro; conserva todos los campos y traduce origen de atribución. PDF vectorial ejecutivo con encabezado, filtros, tarjetas, distribución y paginación. Excel conserva datos completos y precisión numérica, anchos, autofiltro, fechas locales como celdas de fecha y hoja Contexto. SheetJS Community 0.18.5 no garantiza estilos de celda ni congelación de paneles; no se añaden dependencias ni se promete esa función. Sin cambios a API, cachés, permisos, sincronización ni indicadores. Prueba automatizada de presentación/contrato Excel incorporada; validación visual real pendiente. Producción intacta.

## D3.0 — Etapa 11: validación funcional Action #73 (8 de diciembre de 2026)

El responsable confirma 12/12 pruebas funcionales en Devs del commit 385ce080e73495486e1426f37436a6fe68757a5e: sincronización sin HTTP 500, atribución comprador/sociedad/proveedor, filtros, tarjetas interactivas, restablecimiento, modal de movimiento, paginación de 25 filas, exportaciones Excel/PDF, móvil/modo oscuro, regresión y actualización automática mediante cron. Etapa 11 aprobada funcionalmente; ejecución automática de etapa 9 confirmada. Continúan pendientes conciliación individual de etapas 8–10, prueba incremental con cambios reales identificados, cobertura operativa y aplicabilidad antes de indicadores de cumplimiento, revisión integral de seguridad/rendimiento y consolidación ZIP/fuentes. No se habilitan permisos adicionales ni se modifica producción. Registro documental sin cambios ejecutables.

## D3.0 — Etapa 11: optimización de adquisición y diagnóstico persistente

Tras el segundo HTTP 500 reportado en Devs, se incorpora la atribución OC a la lectura existente de cabeceras, eliminando la segunda consulta completa de OC; PR vinculadas se consultan por lotes de 500. Lotes de relaciones pasan de 250 a 500; se descarta normalización y atribución anteriores antes de refrescar, sin cambiar esquema de lectura histórico ni fórmulas. Se registra en disco la fase/modelo antes de iniciar cada bloque y duración, aun si el servidor corta la petición sin shutdown. La causa exacta del 500 no está confirmada sin logs; no se incrementan límites ni se cambian cron/permisos. Prueba de número de consultas OC añadida. CI, Devs y fuentes ZIP pendientes; producción intacta.

## D3.0 — Etapa 11: mejoras de atribución e interfaz

Dev confirma módulo operativo tras corrección HTTP 500. Atribución por ID de OC y PR vinculada sin rango de compras, con precedencia PR comprador/sociedad tal como integración existente y proveedor OC separado del tercero de recepción. PR inaccesible queda sin atribución. Proyección v2 mantiene lectura v1 hasta próxima sincronización. Excepciones de ubicación separadas en efectivas, pendientes y otras; tarjetas filtran detalle sin cambiar indicadores base. Encabezado compacto, 25 filas, columnas esenciales, detalle local del movimiento y Excel completo de la selección; colores corporativos. PDF identifica alcance base y selección. Manager únicamente; no cambia reglas de cumplimiento, cron ni producción. Pruebas CI y Devs pendientes; persistencia, fuentes ZIP y conciliación complementaria pendientes.

## D3.0 — Etapa 11: reducción de memoria de publicación

Action #70 aprobada; primer intento de sincronización posterior al deploy devolvió HTTP 500. Causa exacta no confirmada sin log PHP. Se elimina materialización simultánea de toda la proyección y su JSON; se publica primero la caché normalizada y después se escribe la proyección por fila en archivo temporal con reemplazo atómico. Se agrega diagnóstico de fase y código de fatal PHP cuando el shutdown puede ejecutarse. No se modifica límite PHP ni fórmula. Pruebas de publicación de proyección añadidas; CI y validación Devs pendientes. Producción intacta.

## D3.0 — Etapa 11: módulo Recepciones

Action #69 confirmada; captura Devs 08/12/2026 11:55:00: 21,730 movimientos, 20,788/20,793 líneas coincidentes, cinco indeterminadas, ninguna diferencia determinada. Sexta aplicación Manager, sin acceso de comprador hasta validar atribución entre publicaciones independientes. Proyección documental compacta generada tras normalización; publicación atómica separada con fecha propia, posible desfase si falla segunda publicación. Filtros rango Guatemala, mes actual/YTD, comprador, sociedad, tercero del documento, producto, almacén, tipo y estado histórico. Conteos de movimientos/documentos distintos, gráficos y detalle paginado, Excel completo y PDF resumen. Acumulados de línea históricos no aditivos entre movimientos. Atribución desde caché de compras disponible; desconocida o ambigua queda sin atribución. Tercero no equivale a proveedor OC confirmado. No mide cumplimiento ni existencias. CI, Devs, memoria/exportación, cron, conciliación individual y fuentes ZIP pendientes. Producción intacta.

## D3.0 — Etapa 10: normalización documental inicial

Histórico e incremental sin cambios validados en Devs por capturas del responsable (08/12/2026 11:46:09 y 11:48:39 Guatemala): 81,607 registros, cero movimientos/detalles completos releídos en incremental. Cron y conciliación real pendientes; se avanza por autorización del responsable sin cerrar esas pruebas. Normalización incorporada a la misma publicación de recepciones: eventos por movimiento único, vínculo por línea OC y cadena de devolución, validación de producto/sociedad/documento/estado/dirección, conversión por categoría y factor UOM sin redondear cada movimiento, recepción bruta/devolución/neto y comparación documental con qty_received. No se suman detalles nuevamente. Ubicación customer marcada como excepción documental. No se infiere entrega física, cobertura ni cumplimiento; aplicabilidad indeterminada. Solo líneas vinculadas a movimientos recuperados, no universo completo de OC. Diferencias y casos no resolubles conservados; efecto to_refund se registra pero no se equipara automáticamente a qty_received. Resumen diagnóstico en Configuración; no se habilita módulo ni indicadores. Pruebas sintéticas añadidas; CI, volumen real, revisión de casos, cron y fuentes ZIP pendientes. Producción intacta.

## D3.0 — Etapa 9: sincronización documental de recepciones

El responsable autoriza implementación de etapa 9 tras aclarar alcance operativo. Se adquiere el histórico visible de movimientos con vínculo de compra o devolución y sus ancestros, detalles, cabeceras, líneas/órdenes de compra y catálogos; candidatos no equivalen a recepciones válidas. No se restringe por fecha de creación OC ni se afirma cobertura operativa. Manifiestos id/write_date de movimientos/detalles, paginación por ID y reconciliación de bajas; cabeceras, líneas OC y catálogos se releen por relaciones computadas. Publicación atómica independiente data/odoo_receipts.json, estado separado y bloqueo propio; la compra se publica antes de intentar recepciones. Se añade sincronización/reconstrucción manual Manager con CSRF y resumen en Configuración. El cron existente invocará recepciones si utiliza syncFromOdoo() y finaliza la compra con éxito; contrato del script privado y duración real pendientes de verificar. No se alteran indicadores, permisos previos ni inventarios; no se excluye por comprador. Pruebas sintéticas de histórico, incremental, bajas, fallo y autorización añadidas. Pendientes CI, deploy, cron real, memoria/tiempo, conciliación de casos reales, normalización etapa 10 y fuentes ZIP. Producción intacta.

## D3.0 — Etapa 8: alcance operativo confirmado

Odoo documenta recepciones, no existencias físicas: los almacenes descargan en otro ERP no integrado. No calcular disponibilidad, rotación ni saldos de inventario. Destino customer no demuestra entrega directa; conservar como excepción documental sin inferir destino físico. El procedimiento exige ingreso a almacén. Adopción reciente: fecha de inicio de cobertura por circuito aún no confirmada. Materia prima y empaque recibidos en fábrica están fuera del circuito de Compras y Suministros; ausencia de recepción no constituye incumplimiento. No excluir por nombre de comprador de forma fija. Clasificación de aplicabilidad configurable pendiente de definición y validación; desconocidos y períodos sin cobertura no penalizan. Diagnóstico de ocho modelos recibido y revisado; conciliación de casos reales por OC pendiente. Etapa 9 no iniciada. Producción intacta.

## D3.0 — Etapa 8: diagnóstico de inventarios

Plan restante 8–16 recuperado de la captura del responsable y registrado en docs/PLAN-D3.0.md. Diagnóstico Manager en Configuración, POST con CSRF; consulta Odoo de solo lectura mediante fields_get y search_read limitados de ocho modelos, campos candidatos presentes/ausentes y muestras de operaciones, backorders, devoluciones y vínculos de compra. Descarga JSON local; no almacena evidencia ni credenciales en repositorio, no modifica cron ni cachés. Las muestras no prueban exhaustividad ni reglas de negocio. Pendientes CI, deploy Devs, evidencia de Odoo, conciliación de ejemplos y reglas de recepción antes de etapa 9. Producción intacta.

## D3.0 — Etapa 7: cierre de validación funcional (8 de diciembre de 2026)

El responsable confirma Action #62 (25/25 pruebas del protocolo integral) y Action #64 (10/10 pruebas complementarias), así como deploy en Devs del commit 9f782d43566614911841cb937c3845899504f816 y funcionamiento de la consulta con Comprador tras la corrección REPORT_MEMORY. Se valida exportación Excel, diseños privados/públicos, copias, cambios de visibilidad, permisos, aislamiento, persistencia tras sincronización, regresión de módulos, cron, comprador en cuatro modelos y correspondencia con Odoo en las pruebas realizadas. Etapa 7 aprobada funcionalmente: 7/16 etapas (43.75%). No equivale a una auditoría exhaustiva de todos los registros ni a una prueba de carga de todos los volúmenes posibles. Pendientes: conciliación cuantitativa integral, consolidación ZIP y actualización/verificación de fuentes del proyecto. Producción 2.0 intacta. Este registro es documental; no cambia código ejecutable.

## D3.0 — Etapa 7: optimización de memoria de compradores

Tras deploy del campo comprador el responsable reportó REPORT_MEMORY. La lectura anterior decodificaba toda la caché analítica antes de proyectar compradores. Se sustituye por lector JSON incremental de 64 KiB que conserva exclusivamente referencias y compradores de records/spend_records, bajo el mismo bloqueo de generación; valida estructura, fuente, esquema y rechaza duplicados de claves relevantes. No modifica cachés, cron, permisos ni límites PHP. Prueba sintética con archivo superior a 32 MiB bajo límite de 32 MiB, más casos de JSON inválido. Causa exacta del pico en servidor pendiente de confirmar con logs; validación CI y Devs pendiente. Producción intacta; fuentes ZIP pendientes.

## D3.0 — Etapa 7: comprador en los cuatro modelos

Campo virtual buyer (Comprador) disponible en PR, OC y sus líneas, como columna, filtro múltiple, orden y exportación; las líneas heredan la atribución del padre. Se utiliza la atribución existente de records/spend_records de la misma generación, compartida con el control de alcance; no assigned_to. Referencias documentales duplicadas, sin coincidencia o con compradores contradictorios producen null y diagnóstico, no asignaciones ficticias. Sin asignar conserva la etiqueta original si consta en caché, sin conceder acceso a compradores. Se proyectan únicamente referencias y compradores de la caché principal; Manager solo la lee cuando la consulta usa buyer. No cambia el esquema ni requiere resincronización histórica. Pruebas sintéticas de cuatro modelos, filtros, opciones, orden, exportación, relaciones y ambigüedad. Action #62: despliegue confirmado; checklist anterior pendiente de confirmación y validación del nuevo campo con Odoo. Producción intacta; fuentes ZIP pendientes.

## D3.0 — Etapa 7: diseños privados y públicos internos

Action #61 aprobada por el responsable. Manager y comprador con permiso reports pueden publicar diseños para todos los usuarios autorizados al constructor, o mantenerlos privados (predeterminado, también para diseños anteriores). Solo el propietario puede editar/eliminar el original; otros pueden cargar y guardar una copia. Se comparte explícitamente nombre, filtros, valores, etiquetas y autor, no resultados ni permisos. Confirmación de publicación en interfaz. Se conserva persistencia por cuenta y escritura atómica; bloqueo común serializa lecturas y cambios de visibilidad. Se corrige el alta manual de filtros y orden para no pasar eventos como diseños guardados. Pruebas de privacidad, copia, revocación y modificación ajena. Validación funcional pendiente; producción intacta.

## D3.0 — Etapa 7: exportación, diseños y permisos

Action #60 y 7/7 pruebas de zona horaria confirmadas. Exportación XLSX con SheetJS existente, consulta completa en una generación, columnas ordenadas, fechas Guatemala y estados traducidos. La respuesta completa se materializa en PHP y navegador: volumen real pendiente de prueba; no se truncan resultados silenciosamente. Diseños privados por nombre de usuario, máximo 50, persistencia JSON atómica y bloqueo independiente bajo data; no guarda resultados. Permiso reports explícito para compradores, no asignado por defecto. Alcance conservador mediante referencias documentales únicas y atribución comprador de caché principal de la misma generación; documentos sin atribución o ambiguos se excluyen, líneas heredan permiso del padre, relaciones fuera del alcance se muestran nulas. No cambia autenticación ni cron. Validación CI, despliegue, reconciliación real y fuentes ZIP pendientes. Producción intacta.

## D3.0 — Etapa 6: fechas del constructor en Guatemala

Action #59 y 15/15 pruebas funcionales de filtros confirmadas por el responsable. Ajuste previo a etapa 7: el controlador fija America/Guatemala para resultados, opciones, cobertura y filtros de fecha, incluidos campos relacionados y selección múltiple. El motor conserva UTC como contrato interno por defecto; convierte filtros locales a UTC antes de comparar y proyecta fechas locales solo en la respuesta. No depende de la zona del navegador. La caché original y sincronización no cambian. Pruebas añadidas de cruces de día/año, igualdad, exclusión, comparación, relaciones y opciones. Validación CI y Devs de este ajuste pendiente; conciliación cuantitativa y fuentes ZIP pendientes. Producción intacta.

## D3.0 — Etapa 6: filtros Y/O y selección múltiple

Conectores por condición, con precedencia Y sobre O (sin grupos anidados). Igual a/Distinto de aceptan uno o varios valores reales de la generación relacional; búsqueda bajo demanda, máximo 100 opciones por respuesta y 100 valores por condición. Referencias se muestran por nombre y conservan ID internamente; estados PR/OC traducidos según claves conocidas del conector, sin fusionar estados distintos. Claves nuevas se indican sin traducción. Comparaciones numéricas/fecha mantienen entrada tipada, Contiene permite texto. Nulos se consultan con Sin valor; Distinto de no incluye nulos. Endpoint POST report_options protegido por Manager y CSRF. No altera sincronización, cachés ni fórmulas. El responsable reporta que casi todo funciona tras corrección de respuesta vacía; validación integral de estas mejoras pendiente. Producción intacta.

## D3.0 — Etapa 6: corrección de respuesta vacía

Action #57 confirmada; portal y constructor visibles en Devs, consulta OC falló con respuesta JSON vacía. Causa exacta sin registro PHP no confirmada. Se reduce memoria: índice inverso opcional, reutilización del índice de validación, retención de claves de orden en vez de todas las columnas y proyección final de la página. Se añade recuperación JSON ante errores fatales PHP cuando el proceso permite shutdown, códigos REPORT_MEMORY/REPORT_TIMEOUT/REPORT_FATAL, diagnóstico HTTP en frontend y pruebas de regresión. No se incrementan límites PHP ni se cambia la fuente de datos. Validación real pendiente; no avanzar a etapa 7. Producción intacta.

## D3.0 — Etapa 6: constructor visual de reportes

Nueva aplicación exclusiva de Manager, con catálogo generado en servidor, selección y reordenamiento de columnas, filtros AND, orden múltiple y vista previa paginada de 100 filas. Endpoint POST con CSRF y permisos, límite de cuerpo 64 KiB y página máxima 200; lee únicamente la generación relacional válida. No se envía el universo completo al navegador. Fechas UTC, referencias por ID, datos originales sin exclusiones analíticas; sin totales automáticos, persistencia ni exportación del constructor todavía. Cada página puede leer una generación diferente tras sincronización. Action #56 confirmado por el responsable para etapa 5; conciliación real pendiente. Validación de etapa 6 en CI y Devs pendiente. Producción intacta.

## D3.0 — Etapa 5: núcleo interno del constructor de reportes

Motor de consultas por modelo raíz (PR, OC, líneas PR u OC), campos permitidos, relaciones a uno por ID, filtros AND tipados, orden estable y paginación. Una fila por ID raíz; relaciones múltiples no se expanden, evitando duplicar importes de cabecera. Referencias conservan ID y etiqueta; relaciones ausentes devuelven null y diagnóstico. Solo Manager en esta etapa, sin endpoint ni interfaz; permisos específicos, interfaz y exportación Excel se incorporarán en etapas 6–7. Inventarios, OTIF y tiempos de entrega excluidos; qty_received es cantidad recibida de la línea. Conciliación real con Odoo y pruebas de rendimiento pendientes. Etapa 4: Action #55 y 14/14 pruebas funcionales en Devs confirmadas por el responsable. Producción intacta.

## D3.0 — Etapa 4: rango personalizado de fechas

Modo Rango en SLA, Gasto y Proveedores 360°. Fechas civiles inclusivas por creación PR/OC y líneas, selección por módulo y usuario en sesión; admite cruces de mes y año. No modifica ventana de importación, cron, búsqueda global ni permisos. Gráficas y tabla mensual acotadas al rango; benchmark global SLA no disponible en modo personalizado al no existir agregado diario autorizado. GitHub Actions #55 y 14/14 pruebas funcionales en Devs confirmadas por el responsable. Producción 2.0 intacta.

## D3.0 — Etapa 3, integración relacional incremental (2026-12-08)

Base autorizada: `68d62141a149993efcdf3770c487a3ef4e8a179e`. Producción 2.0 permanece intacta. Se incorpora un catálogo técnico, resolución por ID y una caché privada `odoo_relational.json` de esquema 1, publicada con la generación existente. Incluye cuatro modelos de compras; inventario no cargado. Los cambios de ventana invalidan la lectura relacional hasta sincronizar. No existe endpoint público ni cambio de permisos. La carga inicial reconstruye el universo de la ventana; las siguientes sincronizaciones concilian manifiestos de ID y write_date y descargan registros nuevos o modificados. Los campos calculados sin cambios de write_date y el rendimiento real requieren validación en staging; no se autoriza uso productivo. La publicación conjunta no equivale a una transacción de lectura en Odoo. Las tres pruebas relacionales se ejecutaron satisfactoriamente en la revisión previa a publicación. La regresión completa requiere mbstring. Se añade un workflow exclusivo de D3.0 que conserva las pruebas de D2.0 e incorpora las tres pruebas relacionales. Prueba real, cobertura multisociedad y conciliación pendientes. Pendiente de publicación y validación en GitHub Actions. OTIF y tiempos de entrega excluidos.


## Estado consolidado D2.0 — 2026-12-04

Base funcional final validada en staging: `64a020f`, GitHub Actions #48 y nueve de nueve pruebas finales confirmadas por el responsable, incluido modo oscuro. La rama productiva 2.0 ya existe; su actualización requiere autorización expresa. No se fusiona main.

- Portal modular, permisos por módulo, búsqueda documental global y filtros independientes por sesión.
- Odoo único origen; cron automático cada 30 minutos confirmado por el responsable. Cachés por generaciones y conservación de última generación válida.
- Rechazos PR/OC: decisiones verificables del chatter, atribución al actor autorizado, cancelaciones operativas separadas, mínimo cinco decisiones. Nivel 1 por asignación, nivel 2 configurable. Excepciones auditables sin inferir incumplimiento.
- Historial PR/OC bajo demanda, paginado, soportes directos permitidos hasta 5 MiB, sin persistencia local. Consulta real de OC y soportes confirmada.
- Exclusiones intercompany privadas por nombre exacto, reversibles y transversales a los tres módulos y líneas firmes. PR exclusivamente intercompany fuera del análisis; PR mixtas conservan OC externas y recalculan tiempos derivados. Búsqueda documental conserva universo original.
- Filtros buscables compartidos de sociedad, comprador, solicitante y proveedor donde aplica; fechas y moneda intactas. Validación funcional conjunta confirmada por responsable.
- Exportaciones Excel/PDF confirmadas por responsable. Dos exclusiones persistentes; gasto y 360° coincidieron en 78 OC y Q1,350,368.68 para el corte probado.

- Inteligencia de precios por producto en Gestión del gasto: búsqueda por SKU, descripción e ID; identidad por ID Odoo, separación por moneda y unidad, precio neto ponderado por proveedor, brecha y evolución mensual. Importes de gasto exclusivos del producto con impuestos; RFQ y cancelaciones no disponibles en modo producto. Auditoría de OC, Excel/PDF, persistencia de sesión y presentación corporativa responsive en ambos temas.
- Validación real confirmada por el responsable: M031517 KIT DE CLUTCH ID 11843, distinto de ESCALERILLA ID 23543 con igual SKU. Corte probado: 15 OC firmes, seis proveedores, Q79,644.05 de gasto, precios netos ponderados Q2,602.80 a Q10,763.39 y brecha 313.53%. Listado de siete OC de Clutches, detalle y exportaciones confirmados. No implica equivalencia técnica de todos los artículos bajo un mismo ID ni auditoría exhaustiva de todas las combinaciones de filtros.
- Metadatos de líneas incorporados mediante sincronización histórica en staging. Producción deberá completar sincronización histórica tras desplegar la versión actualizada para disponer de esos metadatos; preservar configuración y última generación válida.

### Límites y pendientes de liberación
Comparación cuantitativa SLA antes/después omitida por autorización; PR mixtas probadas sintéticamente, no auditadas exhaustivamente con datos reales. Pruebas manuales de permisos de comprador dispensadas previamente; no se certifican pruebas negativas independientes del chatter. Historial parcial y asignación actual no equivalen a prueba histórica completa. Exclusiones por nombre pueden requerir revisión ante renombrados; fechas de caché con precisión de minutos. Peso PDF posterior no medido. Se detectó posible defecto preexistente de mutación por referencia sobre expresiones temporales en DataProcessor::applyStatusRulesToCache; no corregido fuera de alcance. No se certifica limpieza del árbol del servidor ni saneamiento del historial Git. Retirar diagnósticos temporales del servidor si aún existen. Preservar configuraciones privadas. Pendientes: CI del cierre documental, ZIP exacto y actualización/verificación de fuentes; autorización productiva independiente.

Las notas de etapas anteriores son históricas; este estado prevalece sobre sus pendientes ya resueltos.


> **URL de Producción:** `[https://compras-cresta.mksbox.com](https://compras-cresta.mksbox.com)`  
> **App Instalable (PWA):** **Compras Cresta** (Nombre corto: **Compras**)  
> **Versión de desarrollo:** `D2.0` (estabilización en staging; pendiente de liberación) (Arquitectura Modular · Odoo 17 API + RBAC + Justificaciones por Solicitud + PWA Móvil)  
> **Autor y Arquitecto:** **Elder Juan Velásquez Vela** · Gerente de Supply Chain, Grupo Cresta  
> **Infraestructura:** Shared Hosting 20i (StackCP · PHP 8.4 · HTTPS · Despliegue continuo vía Git/GitHub)

---

## 1. Descripción General y Propósito

El **Portal Ejecutivo de Control de Compras y Proveedores (**Compras Cresta**)** es una plataforma web y **Progressive Web App (PWA)** de inteligencia de negocios (*Procurement Analytics*) diseñada para auditar, medir y gestionar el desempeño integral del departamento de Compras y Suministros de **Grupo Cresta** (incluyendo sus distintas sociedades operativas) tanto desde escritorio como instalada en teléfonos móviles (Android e iOS).

El sistema se conecta directamente mediante **JSON-RPC API a Odoo 17** (única fuente de alimentación, con sincronización incremental por ventana de fechas), consolidando solicitudes de compra (`purchase.request`), órdenes de compra (`purchase.order`), líneas de detalle e integración con **SAP Business One (HANA)** en indicadores clave de desempeño (KPIs), análisis de tiempos de ciclo (SLA), seguimiento de gasto, control de precios unitarios por SKU, trazabilidad documental y registro operativo de justificaciones por solicitud.

---

## 2. Stack Tecnológico

* **Backend:** PHP `8.4` (`declare(strict_types=1)`), zona horaria fijada explícitamente en **`America/Guatemala` (`UTC-6`)**, sin dependencias de Composer ni bases de datos externas (arquitectura *Zero-DB* respaldada por caché JSON indexada por `schema_v` y `filemtime`).
* **Integración Odoo 17:** `OdooConnector.php` vía JSON-RPC (`/jsonrpc`) con autenticación por API Key, paginación por lotes, sincronización incremental mediante marca de agua (`last_watermark`) y purga automática fuera de ventana.
* **Progressive Web App (PWA):** `manifest.json` + `sw.js` (estrategia *Network-Only* para garantizar seguridad de sesiones PHP, filtros RBAC y datos en tiempo real sin caché obsoleta) + iconos estandarizados en `assets/pwa/`.
* **Persistencia Operativa Independiente:** `StatusConfig.php` (`data/status_config.json`) y `SolNotesManager.php` (`data/sol_notes.json`) desacoplados de la caché de sincronización para que las reglas y justificaciones sobrevivan intactas a cualquier reimportación de Odoo.
* **Frontend & UI:** HTML5, **Tailwind CSS** (vía CDN con soporte nativo para modo claro y modo oscuro `darkMode: 'class'`), encabezado ejecutivo compacto responsivo y tipografía corporativa `Verdana`.
* **Motor de Visualización:** **ApexCharts** (gráficas interactivas de líneas, barras apiladas, barras horizontales, donas y gráficos combinados).
* **Motor de Exportación:**
  * **SheetJS (`xlsx@0.18.5`):** Exportación nativa a libros de Microsoft Excel (`.xlsx`) con autoajuste de ancho de columnas, tipos numéricos/moneda y columnas de justificación de compradores.
  * **jsPDF (`jspdf@2.5.1` UMD) + `ApexCharts.dataURI()`:** Generación de informes ejecutivos vectoriales en PDF tamaño **Carta Vertical (`Letter` Portrait)** con encabezado corporativo, resumen de filtros activos, tarjetas KPI, gráficas en alta resolución y tablas consolidadas.

---

## 3. Arquitectura y Estructura de Directorios

El proyecto sigue una separación modular estricta entre controlador frontal, capa de seguridad RBAC, conector Odoo, gestores de configuración/notas, manifiesto PWA, vistas HTML parciales y motores JavaScript por dominio funcional:

```text
compras-cresta/
├── index.php                     # Controlador frontal: RBAC, endpoints AJAX, arranque UI y registro PWA
├── manifest.json                 # Manifiesto estándar PWA ("Compras Cresta" / "Compras")
├── sw.js                         # Service Worker ligero (Network-Only seguro para sesiones PHP)
├── cron_sync.php                 # Solo servidor: script privado, no incluido en Git
├── README.md                     # Documentación técnica y manual de operación
├── src/
│   ├── bootstrap.php             # Arranque compartido
│   ├── Core/                     # Rutas, registro de módulos, acciones y payloads
│   ├── Services/                 # Trazabilidad, chatter y exclusiones intercompany
│   ├── Security/                 # Permisos por módulo y CSRF
│   ├── Auth.php                  # Autenticación multiusuario, roles (manager/buyer), CRUD de usuarios y aislamiento
│   ├── OdooConnector.php         # Cliente JSON-RPC Odoo 17, ventana de fechas, purga y sync incremental
│   ├── StatusConfig.php          # Persistencia de estatus PR/OC incluidos y aliases de ex compradores (Caja Chica)
│   ├── SolNotesManager.php       # Gestor de estatus/justificaciones por solicitud (máx. 280 car.) con RBAC
│   ├── CacheWriter.php           # Publicación transaccional y retención de generaciones
│   ├── CacheRepository.php       # Lectura protegida de generaciones
│   └── DataProcessor.php         # Motor analítico, limpieza de dualidad ERP, aislamiento RBAC y caché JSON
├── views/
│   ├── portal/index.php          # Lanzador de aplicaciones
│   ├── components/              # Encabezado corporativo y búsqueda global
│   ├── login.php                 # Pantalla de inicio de sesión con soporte de instalación PWA
│   ├── header.php                # Encabezado ejecutivo compacto (2 filas): estado, módulos, búsqueda y filtros
│   ├── tab_cycle.php             # Vista Módulo 1: Ciclo Operativo (SLA) y Carga Operativa
│   ├── tab_spend.php             # Vista Módulo 2: Gestión de Gasto, Compradores y Productos
│   ├── tab_supplier.php          # Vista Módulo 3: Portal 360° de Proveedores (OCs en Firme)
│   ├── modals.php                # Modales de Auditoría por KPI, Ficha + Línea de Tiempo + Notas y Búsqueda Global
│   └── admin_users.php           # Aplicación de Configuración (exclusivo Manager)
├── assets/
│   ├── pwa/
│   │   ├── icon-192.png          # Icono estándar PWA 192x192 px (Android / iOS / Favicon)
│   │   └── icon-512.png          # Icono estándar PWA 512x512 px (Splash screen / Alta resolución)
│   ├── css/
│   │   └── app.css               # Variables corporativas Cresta y estilos de scrollbar/transiciones
│   └── js/
│       ├── app.js                # Estado global, formateadores, shortName(), tema oscuro y filtros
│       ├── export.js             # Motor de exportación a Excel (.xlsx) y PDF vectorial Carta Vertical
│       ├── modals.js             # Lógica de modales de auditoría, edición de notas (280 car.) y línea de tiempo
│       ├── supplier_picker.js    # Búsqueda compartida en filtros analíticos
│       ├── document_history.js   # Historial y soportes temporales
│       ├── cycle_rejections.js   # Agregación de decisiones verificadas
│       ├── rejection_audit.js    # Auditoría de rechazos y excepciones
│       ├── module_cycle.js       # Renderizado de KPIs, gráficas y tablas del Módulo 1 (Ciclo y SLA)
│       ├── module_spend.js       # Renderizado de KPIs, gráficas y rastreador de precios del Módulo 2 (Gasto)
│       └── module_supplier.js    # Renderizado de KPIs, catálogo de artículos e historial del Módulo 3 (360°)
└── data/                         # Directorio de datos y configuración (excluido de Git público)
    ├── odoo.config.php           # URL de Odoo 17, base de datos, usuario y API Key
    ├── auth.config.php           # Catálogo de usuarios, contraseñas hasheadas, roles y compradores asignados
    ├── intercompany_exclusions.json # Exclusiones privadas por proveedor
    ├── sync_config.json          # Rango de fechas de importación, modo día en curso y last_watermark
    ├── status_config.json        # Reglas activas de estatus PR/OC y aliases de ex compradores de Caja Chica
    ├── sol_notes.json            # Base persistente de justificaciones/estatus por solicitud (280 caracteres)
    ├── odoo_sync_meta.json       # Metadatos de última sincronización (fecha/hora Guatemala y conteos)
    ├── cache.json                # Caché procesada principal (generada automáticamente)
    └── details_cache.json        # Caché indexada de líneas de Solicitudes y OCs
```

---

## 4. Instalación como App Móvil (PWA · "Compras Cresta")

Cualquier comprador o manager puede instalar el portal directamente en su teléfono inteligente sin pasar por tiendas de aplicaciones, manteniendo el nombre estándar **Compras** y el icono corporativo:

### 4.1 En Android (Google Chrome / Edge)
1. Abre **`[https://compras-cresta.mksbox.com](https://compras-cresta.mksbox.com)`** en Google Chrome.
2. Toca el menú de opciones (**⋮**) arriba a la derecha.
3. Selecciona **"Instalar aplicación"** o **"Agregar a la pantalla principal"**.
4. Confirma tocando **Instalar**. El icono **Compras** aparecerá en tu cajón de aplicaciones y pantalla de inicio en modo pantalla completa (`standalone`).

### 4.2 En iPhone / iPad (Safari)
1. Abre **`[https://compras-cresta.mksbox.com](https://compras-cresta.mksbox.com)`** en **Safari** *(requerido por iOS para instalar PWAs)*.
2. Toca el botón **Compartir** (cuadro con flecha hacia arriba en la barra inferior).
3. Desliza hacia abajo y selecciona **"Agregar a inicio"** (*Add to Home Screen*).
4. Verifica que aparezca el icono corporativo y el nombre **Compras**, luego toca **Agregar**.

### 4.3 En Computadora (Chrome / Edge Desktop)
1. Abre **`[https://compras-cresta.mksbox.com](https://compras-cresta.mksbox.com)`**.
2. Haz clic en el icono de **Instalar Compras Cresta** ubicado al extremo derecho de la barra de direcciones del navegador.

---

## 5. Fuentes de Datos, Sincronización y Reglas de Negocio

### 5.1 Sincronización Directa con Odoo 17 (`src/OdooConnector.php`)
* **Extracción por API JSON-RPC:** Consulta directamente los modelos `purchase.request`, `purchase.request.line`, `purchase.order` y `purchase.order.line`, normalizando fechas UTC de Odoo hacia hora local de Guatemala (`America/Guatemala`).
* **Ventana de Importación e Incrementalidad (`data/sync_config.json`):**
  * Importa la totalidad de registros creados dentro del rango configurado (`date_from` a `date_to`) para garantizar trazabilidad completa en búsquedas y fichas documentales.
  * En ejecuciones posteriores utiliza `write_date >= last_watermark` (con margen de seguridad de 15 minutos) para actualizar únicamente documentos nuevos o modificados sin re-descargar históricos sin cambios.
  * Si el Manager adelanta la fecha `date_from`, `purgeRecordsBeforeDate()` elimina automáticamente de `cache.json` y `details_cache.json` cualquier registro anterior a esa fecha.
* **Automatización vía Cron (`cron_sync.php`):** Ejecutable desde CLI / Scheduled Tasks de 20i para mantener sincronizado el portal en segundo plano.

### 5.2 Control de Estatus y Limpieza de Ruido Histórico (`src/StatusConfig.php` + `src/DataProcessor.php`)
* **Separación entre Importación y Análisis:** Todos los documentos dentro de la ventana de fechas se conservan en caché para consulta documental, mientras que `applyStatusRulesToCache()` determina qué cuenta en los cálculos de KPIs y gráficas según las reglas configuradas en `data/status_config.json`.
* **Exclusión de Solicitudes Cerradas (`hecho` / `done`) sin SAP (`isLegacyDoneWithoutSap`):** Toda solicitud marcada en Odoo como **`hecho` / `done`** que no posee folio ni fecha de ingreso en SAP (tenga o no RFQ/OC en Odoo, producto de cierres administrativos o dualidad ERP histórica) se excluye automáticamente (`excluida = true`) y sus tiempos abiertos se anulan (`null`) para no inflar el indicador de **Rezago Sin SAP** ni castigar el cumplimiento de **En SAP ≤14 días**.
* **Blindaje de Rechazadas y Borradores:** Las solicitudes con estatus `Rechazado` o `Borrador` quedan excluidas tanto en backend (`DataProcessor.php`) como en frontend (`isCycleRecordExcluded()` en `module_cycle.js` y `modals.js`), garantizando coincidencia exacta entre las tarjetas KPI y los modales de auditoría.
* **Detección Global de Caja Chica (Activos + Ex Compradores):** Identifica órdenes emitidas a nombre de compradores internos comparando el nombre normalizado del proveedor contra los compradores activos y contra la lista de **Ex Compradores / Cajas Chicas Históricas** (`petty_cash_aliases` en `status_config.json`). El checkbox global **`Sin Caja Chica`** en la barra superior excluye estas operaciones en los **3 módulos** (`Ciclo SLA`, `Gasto y Productos` y `Proveedor 360°`).
* **Exclusión de Sesgo de Corte (Ventana de Madurez):** Los porcentajes de cumplimiento (`≤ 7 días`, `≤ 14 días`, `≤ 30 días`) se calculan exclusivamente sobre solicitudes cuya antigüedad respecto a la fecha de corte (`cutoff_date`) sea mayor o igual a la ventana evaluada.

### 5.3 Estatus Breve / Justificaciones por Solicitud (`src/SolNotesManager.php`)
* **Persistencia Desacoplada (`data/sol_notes.json`):** Cada solicitud puede almacenar un comentario o justificación breve de hasta **280 caracteres** (`MAX_LENGTH = 280`), junto con el autor (`updated_by`) y marca de tiempo (`updated_at` en hora de Guatemala). Al residir fuera de `cache.json`, las justificaciones nunca se pierden al sincronizar Odoo.
* **Control de Permisos (RBAC):**
  * Los usuarios con rol **`buyer`** solo pueden crear o modificar justificaciones de las solicitudes asignadas a sus nombres de comprador vinculados (`odoo_buyers`).
  * Los usuarios con rol **`manager`** pueden visualizar todas las notas en cualquier modal y editarlas si lo requieren.
* **Visibilidad Omnicanal:** Las justificaciones se muestran y editan directamente en:
  * **Modal de Auditoría (`#auditModal`):** Columna dedicada con edición rápida inline (`💬 + Justificar` / `✏️`) sin perder filtros ni cerrar la tabla.
  * **Ficha Detallada (`#docDetailModal`):** Caja editable con contador de caracteres en vivo (`0 / 280`) tanto al abrir la Solicitud como al consultar una Orden de Compra vinculada.
  * **Buscador Global (`#globalSearchModal`) y Exportaciones Excel (`.xlsx`):** Incluye la columna `Justificacion Comprador` en las descargas.

---

## 6. Guía Rápida de Mantenimiento (¿Dónde modificar cada cosa?)

| Necesidad de Cambio | Archivo(s) a Modificar |
| :--- | :--- |
| **Cambiar nombre o iconos de la App Móvil (PWA)** | `manifest.json`, `assets/pwa/icon-192.png` y `assets/pwa/icon-512.png` |
| **Ajustar mapeo de campos o estados desde Odoo 17** | `src/OdooConnector.php` (`mapPrState`, `mapPoState`, `syncFromOdoo`) |
| **Modificar reglas de exclusión de análisis o limpieza ERP** | `src/DataProcessor.php` (`applyStatusRulesToCache`, `isLegacyDoneWithoutSap`) |
| **Agregar nuevos estatus o ajustar Caja Chica histórica** | `src/StatusConfig.php` (`PR_OPTIONS`, `PO_OPTIONS`) y `views/admin_users.php` |
| **Ajustar validación o límite de caracteres de notas** | `src/SolNotesManager.php` (`MAX_LENGTH`, `saveNote`) |
| **Cambiar lógica de aislamiento de datos para Compradores** | `src/DataProcessor.php` (`scopePayloadForUser`) y `src/Auth.php` |
| **Ajustar diseño del encabezado compacto o barra de filtros** | `views/header.php` y `assets/js/app.js` |
| **Modificar KPIs, gráficas o tablas del Ciclo SLA** | `views/tab_cycle.php` y `assets/js/module_cycle.js` |
| **Modificar KPIs o rastreador de precios de Gasto y Productos** | `views/tab_spend.php` y `assets/js/module_spend.js` |
| **Modificar vista del Portal 360° de Proveedores** | `views/tab_supplier.php` y `assets/js/module_supplier.js` |
| **Ajustar modales de auditoría, notas inline o línea de tiempo** | `views/modals.php` y `assets/js/modals.js` |
| **Personalizar formato de exportación Excel o PDF** | `assets/js/export.js` |

---

## 7. Despliegue en 20i (GitHub)

1. Realizar cambios en el módulo correspondiente (`src/`, `views/`, `assets/` o raíz).
2. Hacer `git commit` y `git push` hacia la branch activa configurada en **20i Git Version Control**.
3. Ejecutar **Deploy / Pull** desde StackCP en 20i. El versionado automático `$assetVer` en `index.php` invalida la caché de CSS/JS en los navegadores de todos los usuarios al recargar.
4. Configurar en **StackCP → Scheduled Tasks** la ejecución periódica de `/usr/bin/php /ruta/al/sitio/cron_sync.php` cada 30 minutos para sincronización automática con Odoo 17.

---

## 8. Autoría

* **Diseño, Arquitectura Funcional, Reglas de Negocio y Desarrollo:** **Elder Juan Velásquez Vela** (Gerente de Supply Chain · Grupo Cresta).
* **Soporte de Desarrollo Web:** [mksbox.com](https://mksbox.com).

## 9. Persistencia D1.17 y estado de validación

Odoo es la única fuente de alimentación. No existe interfaz de importación manual. SheetJS y jsPDF se conservan para exportaciones.

CacheWriter publica los cuatro JSON de sincronización en data/odoo_generations/<id>/ y actualiza atómicamente data/odoo_generation.json. Se conservan la generación activa y la anterior; la limpieza puede diferirse mientras existan lectores. CacheRepository protege las lecturas. Los JSON heredados de la raíz solo sirven para compatibilidad inicial cuando no existe manifiesto. Las notas, reglas de estados y usuarios permanecen independientes. El cron y las credenciales son privados y no deben incorporarse al repositorio.

Validación en devs.mksbox.com: arranque, tres sincronizaciones manuales, rotación, marcador incremental y comparación visual del módulo Ciclo SLA confirmados. Los demás módulos y exportaciones se aceptaron como supuesto por el responsable, sin pruebas exhaustivas registradas. Pendientes: regresión posterior al saneamiento, comprobación HTTP efectiva, cron y ensayo de reversión. Ver docs/rollback-cache.md. No se autoriza despliegue productivo por esta documentación.


## D2.0 — Portal modular y estabilización

El inicio de sesión conduce al portal de aplicaciones. Las rutas cycle, spend, supplier y config tienen autorización por módulo; Manager conserva acceso completo. Los compradores existentes conservan los tres módulos analíticos salvo asignación explícita. La búsqueda documental es transversal y respeta el alcance de datos del usuario. Los filtros se conservan por aplicación durante la sesión.

Los informes PDF usan compresión, ajuste proporcional de imágenes, tablas con encabezados repetidos y normalización de símbolos incompatibles con Helvetica. Excel incorpora autofiltros, formatos numéricos, fechas ISO convertidas a fechas nativas y una hoja adicional de órdenes en Proveedores 360°. SheetJS Community no garantiza estilos avanzados de celda; no se añade una dependencia nueva. El objetivo de 2 MB por PDF requiere medición real.

Validación: los escenarios iniciales de carga, búsqueda, filtros y sincronización manual fueron confirmados en staging antes de estas correcciones. El responsable confirmó navegación y exportaciones de los bloques 2–5 sobre 402438f. Permisos individuales aceptados por decisión del responsable, no certificados mediante pruebas exhaustivas. Cron automático pendiente; auditoría de las tres duplicidades observadas concluida sin anomalías. No desplegar a producción hasta cerrar la validación. Reversión: desplegar el commit previo de D2.0 conservando los archivos privados y datos del servidor.

### Encabezado corporativo compartido
El portal y las cuatro aplicaciones reutilizan `views/components/corporate_header.php`: azul corporativo, línea roja, identidad y menú de cuenta. Las aplicaciones añaden un segundo nivel neutro con título, búsqueda global, estado de Odoo y filtros propios. El responsable confirmó el funcionamiento de los bloques 2–5, incluidas las exportaciones, en staging sobre 402438f; el peso exacto de los PDF no se ha documentado. La homologación sobre 21b97ad fue confirmada por el responsable y su CI terminó satisfactoriamente.

### Validación de integridad y cierre (2026-12-03)
Se contrastaron CYE002, P14657 y P14655 con Odoo: seis líneas legítimas por documento, 600 unidades por línea. P14655 está cancelada y tiene precio cero. La revisión estática confirma que los indicadores de gasto firme y proveedores utilizan is_firm y que getFirmOcLines excluye registros no firmes. No se aplicó deduplicación ni se alteraron fórmulas. Alcance limitado a los casos observados, no auditoría histórica exhaustiva. El cron de staging fue configurado el 3 de diciembre; ejecución automática aún pendiente de evidencia. Ver docs/staging-d20.md. No se autoriza producción.

### Saneamiento y preparación de entrega — 2026-12-03
El árbol D2.0 en 29b01513 excluye data/DB.xlsx y data/auth.config.php; conserva data/.gitkeep y data/.htaccess. CI satisfactoria. Mantener la firma histórica de DataProcessor y preservar users.json y configuración privada del servidor mediante respaldo antes de desplegar. La eliminación no sanea el historial Git; rotar credenciales expuestas vigentes. El responsable confirmó ejecución manual desde Scheduled Tasks de 20i a las 08:59, con actualización correcta; tarea activa, ejecución automática aún pendiente de confirmación. Esta entrega es candidata, no liberación productiva. No se fusiona main.

## Política de ramas y liberación
Las ramas de desarrollo se denominan D<versión> (por ejemplo D2.0). Tras validación y autorización expresa, crear la rama productiva <versión> (por ejemplo 2.0) desde el commit exacto aprobado de desarrollo. No fusionar a main. Conservar las ramas productivas como referencias estables de despliegue y reversión. El siguiente desarrollo parte de la versión estable autorizada; no incrementar versiones sin aprobación. La rama 2.0 queda pendiente de autorización expresa de liberación; cron automático confirmado por el responsable.

### Portal compacto responsivo
Cuadrícula de tres columnas desde 1024 px, dos entre 640 y 1023 px y una por debajo de 640 px. Ancho máximo 1400 px, títulos de tarjetas 16 px, descripción 13 px e iconos 36 px. Cambio exclusivamente visual en portal.css; pendiente comprobación visual en staging.

### Rechazo por autorizador
Indicador independiente de exclusiones SLA: rechazadas / (aprobadas + rechazadas), mínimo cinco decisiones por autorizador asignado, solicitudes únicas, filtros existentes y Caja Chica. Fecha de aprobación preservada permite contar decisiones aunque estén excluidas del SLA. Sin cambios de Odoo ni de fórmulas existentes. Incluido en PDF. Cron automático confirmado por el responsable; portal compacto validado en escritorio. Pendiente validación real del nuevo indicador y exportación.

### Comparación de rechazos PR y OC
Dos filas de dos gráficos. OC cancelada por estado real (no exclusión configurable) se considera rechazo por regla autorizada; ambos autorizadores asignados, deduplicación por OC y persona. Aprobadas con fecha y estado final, mínimo cinco decisiones; porcentaje general por OC única con autorizador. Proyección mínima de datos con alcance de comprador. Requiere reconstrucción histórica de caché para autorizador 2; se advierte cobertura parcial. Rankings de tiempos intactos. Pendiente validación staging y PDF.

### Trazabilidad de decisiones (D2.0)
Sustituye la atribución por estado/asignación de los dos rankings de rechazo. Consulta por lotes de chatter y metadatos state; identifica autor por partner y usuario. Solicitudes por ID asignado, OC por coincidencia exacta normalizada del nombre asignado. Cancelación por tercero no cuenta como rechazo; conserva aprobación previa. Última decisión verificable por documento y usuario; porcentaje general por decisiones individuales, no por OC única. Historial faltante o ambiguo se marca parcial, sin inferir rechazos. Requiere reconstrucción histórica; rendimiento y cobertura pendientes de staging. No altera indicadores SLA/gasto.

### Corrección de autorización asignada
El campo purchase.order.assigned_to identifica nivel 1 por ID; nivel 2 se configura por Manager en Reglas de autorización, ID validado contra Odoo. No se fija identidad corporativa en Git. Guardar conserva fechas y reinicia watermark. Sin configuración, cancelaciones no atribuibles se marcan indeterminadas. P17026 confirmó autorizador_2 vacío al rechazar; P17030 y TM1761 son controles adicionales. Pruebas sintéticas de ocho escenarios y configuración ausente añadidas a CI. Pendiente configurar ID en staging y reconstruir histórico. La regla actual se aplica a toda la ventana; cambios históricos de responsables requieren revisión antes de modificarla.

### Consulta de rechazos por autorizador
Las barras y enlaces de cantidad abren el modal de auditoría existente con los documentos exactos del numerador, sin recalcular ni aplicar exclusiones SLA adicionales. Búsqueda, detalle habitual y Excel reutilizados; sin cambios de sincronización ni de fórmulas. Se añade fecha de creación a la proyección OC ya limitada por permisos. Pruebas de correspondencia numerador/listado añadidas; validación visual y funcional pendiente. Configuración nivel 2 y reconstrucción histórica confirmadas en staging; cobertura parcial aún pendiente de análisis.

### Auditoría de excepciones de trazabilidad
Se conserva la clasificación y los denominadores vigentes. Los eventos indeterminados incluyen motivo, autor observado, asignación actual, fecha y transición; aprobaciones por tercero se distinguen de autor desconocido o asignación ausente. El botón de excepciones cuenta documentos únicos y abre filas por incidencia con búsqueda, detalle y Excel. No interpreta justificaciones ni certifica incumplimiento. Caché anterior compatible con aviso de reconstrucción. Borradores con historial vacío no generan incidencia; ausencia de historial en caché no prueba ausencia de decisiones y sigue marcada. Requiere reconstrucción histórica mediante guardar regla vigente y sincronizar. Validación staging de consulta de rechazos confirmada por usuario; excepciones pendientes de validación. P17127 es control real de aprobación extraordinaria documentada.

### Presentación de excepciones
Nombre del nivel 2 obtenido de la regla validada en Odoo, nivel 1 conserva asignación del documento. Modal y Excel incluyen nivel; ausencia de historial no presupone nivel. Barras muestran solo porcentaje, cantidades consultables debajo. Sin cambios de clasificación. Staging confirmó P17127 y cinco rechazos de nivel 2; reconstrucción del detalle y validación de esta presentación pendientes.

### Historial documental bajo demanda (backend)
Endpoint POST document_history con CSRF y autorización documental existente; exige metadatos autorizados y resolución única en Odoo. Lectura paginada por ID descendente, texto plano, fechas Guatemala y conteo de adjuntos sin descargar archivos. No escribe caché. Frontend, adjuntos y validación real pendientes. Las pruebas sintéticas no certifican acceso real ni cifras.

### Historial documental: interfaz
Botón compartido en ficha PR/OC, consulta POST explícita, paginación manual, texto mediante textContent, cancelación y limpieza al cerrar historial/ficha, cambiar documento o salir de página. No persiste ni exporta chatter. Adjuntos solo conteo hasta etapa de soportes. CI backend confirmado por usuario; interfaz y acceso real pendientes de pruebas.

### Soportes del chatter bajo demanda
POST document_attachment protegido por CSRF y ámbito documental. Verifica relación mensaje-documento y adjunto-documento antes de leer binario. Solo PNG/JPEG/GIF/WebP/PDF hasta 5 MiB, verifica MIME real, no URLs externas ni descargas automáticas. Un soporte visible a la vez, Blob temporal revocado al cerrar o cambiar consulta. PDF aislado en iframe sandbox, compatibilidad depende del navegador. Archivos vinculados indirectamente o formatos distintos no se abren. CI de interfaz confirmado por usuario; pruebas nuevas y staging pendientes.

### Exclusiones intercompany: núcleo (etapa 1)
Servicio de proyección analítica reversible por nombre exacto de proveedor, con reconstrucción de fechas de PR mixtas a partir de OC restantes. Opt-in interno aún no activado en rutas; configuración administrativa, líneas, selector y validación integral pendientes. Las fechas de caché tienen precisión de minutos; no se modifica Odoo ni la caché original.

### Exclusiones intercompany: configuración (etapa 2)
Pestaña Manager con catálogo de proveedores de caché y exclusiones previas, búsqueda local, casillas de inclusión y guardado POST con CSRF. Configuración privada JSON, escritura atómica, validación de nombres y nuevos proveedores incluidos por defecto. Activación analítica y pruebas de staging pendientes; no desplegar todavía.

### Exclusiones intercompany: integración analítica (etapa 3)
Activación en carga de ciclo, gasto y proveedores antes de RBAC; endpoint firm_lines aplica la misma proyección. Búsqueda, detalle, notas y chatter mantienen universo documental original. PR mixtas recalculadas con fechas de caché y caja chica de OC restantes. Pruebas reales y selector pendientes. No se altera la sincronización.

### Proveedores 360°: selector con búsqueda en vivo
Selector accesible con búsqueda parcial sin distinción de acentos ni mayúsculas, teclado, retorno a Todos y select nativo como fuente de estado. Conserva restauración de filtros y navegación por proveedor elegible. Pruebas unitarias de coincidencias incorporadas; interacción real pendiente de staging.

### Filtros analíticos con búsqueda compartida
Controlador único para sociedad, comprador, solicitante y proveedor en los módulos aplicables. Selectores nativos conservan IDs, eventos, opciones y valores; fechas y moneda sin cambios. Lista flotante fuera del contenedor desplazable del encabezado. Sin dependencias nuevas. Validación preliminar intercompany en staging y exportaciones confirmadas por usuario; comparación cuantitativa SLA omitida por autorización. Validación visual y funcional del nuevo controlador pendiente.

### 2026-12-04 — Ajuste visual 2.0 (D2.0)
Etiquetas de productos en gráficas Top 10 de Gasto y Proveedores 360° y título de evolución de precio sin prefijo de código entre corchetes. Formateador compartido, truncamiento posterior; categorías originales y tooltip completo conservados, sin alterar agrupación, selectores, modales ni datos. Pruebas unitarias añadidas; validación visual y PDF pendientes. Rama 2.0 permanece en la base liberada f4b6263 hasta autorización de promoción.

### Ajuste de robustez de etiquetas
Se limpia el prefijo antes de entregar categorías a ApexCharts, evitando depender del orden interno de truncamiento/formateo. Se admiten códigos con espacios internos y separación opcional o invisible. Los tooltips recuperan el nombre original por índice; las agrupaciones y datos originales permanecen intactos. La causa exacta del caso observado no está confirmada sin la cadena original de Odoo. Validación visual pendiente.

### Prefijos múltiples en etiquetas gráficas
Staging confirmó mediante tooltip que el caso residual contiene dos códigos iniciales consecutivos: se eliminan todos los bloques iniciales entre corchetes, conservando corchetes internos y la descripción original en tooltip y datos. Cinco casos adicionales de regresión. Validación visual pendiente; producción intacta.

### Inteligencia de precios — etapa de datos (D2.0)
Contrato aditivo de líneas OC: product_id, product_name, uom_id, uom_name y subtotal neto original de Odoo. Se conservan descripción de línea, cantidad, precio unitario e importe total históricos. Metadatos ausentes se proyectan como null, incluso líneas sintéticas sin detalle; no se infieren identidad, unidad ni subtotal. La futura comparación excluirá datos incompletos y separará unidades y monedas. Requiere sincronización completa de la ventana histórica para rellenar caché anterior. Sin cambios de cron, permisos ni indicadores. Pruebas unitarias incorporadas; validación Odoo real pendiente.

### Inteligencia de precios — núcleo analítico (D2.0)
Servicio JavaScript independiente para catálogo por ID, selección, proyección de importes de línea por OC firme y comparación neta ponderada por proveedor, producto, moneda y unidad. Excluye líneas no comparables y conserva conteo de OC únicas y precios mensuales. Pruebas sintéticas añadidas a CI. Aún no conectado a la interfaz ni exportaciones; no cambia comportamiento visible. Validación funcional pendiente.

### Inteligencia de precios — integración visual (D2.0)
Filtro buscable por ID en Gasto, catálogo de líneas firmes autorizadas, proyección por OC y comparación neta por unidad. Indicadores RFQ y cancelación no disponibles al seleccionar producto. Comparativo con barras, evolución mensual, tabla y Excel independiente. PDF integral, persistencia del producto y auditoría específica de proveedor pendientes; no desplegar hasta completar. Validación visual pendiente.

### Inteligencia de precios — cierre de integración (D2.0)
Persistencia de producto por usuario y módulo, auditoría de OC comparables con detalle y Excel, PDF con gráficas y tablas específicas del producto sin gráficas históricas generales. Pendiente CI y validación funcional en devs. Sin cambios de producción.

### Refinamiento visual de inteligencia de precios (D2.0)
Indicadores generales primero, tarjetas comparativas corporativas, gráficas responsive, etiquetas monetarias a dos decimales, eje mensual de doce meses con valores ausentes nulos, identificación del producto y modal de auditoría corporativo con modo oscuro. RFQ no auditable en modo producto. Sin cambios en fórmulas ni integración. Pendiente CI y regresión visual.

### Corrección de búsqueda global y detalle móvil (D2.0)
El portal omitía document_history.js, dependencia requerida por openDocumentDetail antes de mostrar el modal. Se incorpora en el mismo orden que los módulos, se unifica la pulsación documental mediante delegación de eventos y se conservan resultados detrás del detalle, incluso en coincidencias exactas. Modal de búsqueda ampliado, columnas fijas y referencias multilínea; detalle con área vertical desplazable. Sin cambios de API, permisos ni indicadores. GitHub Actions #50 y siete de siete pruebas de regresión confirmadas por el responsable en devs: distribución en escritorio, apertura de OC en navegador móvil y PWA, búsqueda exacta P17623, solicitud IO1591, conservación de resultados, historial y Excel. Pendiente promoción autorizada y validación productiva.

### Ajuste final de proporciones del buscador (D2.0)
Actions #51 confirmado por el responsable. Redistribución exclusivamente visual de las nueve columnas: 4/14/8/20/6/10/10/10/18%, total 100%. Mayor espacio para proveedor; se conserva ancho del modal y comportamiento documental. Actions #52 aprobado por el responsable y comprobación visual en devs confirmada mediante captura: nueve columnas visibles, referencias legibles y proveedor completo en el caso probado. Promoción a 2.0 autorizada; pendiente comprobación del CI documental y despliegue productivo. No requiere sincronización histórica.

### D3.0: actualización relacional incremental (en desarrollo)
La carga inicial conserva los cuatro modelos de compras. Las siguientes sincronizaciones consultan manifiestos de ID y write_date de la ventana vigente y descargan campos completos únicamente para registros nuevos o modificados. La ausencia en el manifiesto elimina el registro de la cobertura visible, sin implicar necesariamente eliminación en Odoo. La generación se publica mediante la transacción existente. Los manifiestos todavía recorren la ventana completa; su coste y la coherencia de campos calculados que no actualizan write_date requieren validación real. No se habilitan módulos nuevos en esta etapa.
