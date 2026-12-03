# D2.0 — Validación en staging

## Preparación
- Registrar SHA exacto de D2.0 y comprobar que su workflow termina correctamente.
- Respaldar código, configuración privada y generación válida de caché del entorno de pruebas.
- Mantener producción y su cron intactos. No copiar credenciales ni datos privados al repositorio.
- Desplegar D2.0 únicamente en staging; conservar configuración propia del entorno y verificar protección HTTP de data/.

## Matriz funcional
| Caso | Criterio de aceptación |
|---|---|
| Login/logout y expiración | Sesión correcta y retorno al portal |
| Manager | Cuatro aplicaciones y administración |
| Comprador existente | Tres aplicaciones por defecto, alcance previo |
| Comprador nuevo | Permisos explícitos, incluso ninguno |
| Rutas y AJAX | Acceso indebido denegado |
| Ciclo SLA | Equivalencia con D1.17 usando la misma generación de datos y filtros |
| Gasto | Equivalencia de montos, divisas y comparativos |
| Proveedores | Equivalencia de indicadores y navegación desde gasto |
| Filtros | Restauración independiente por usuario y aplicación |
| Configuración | Alta, edición, baja, permisos, fechas, estados y caja chica |
| Búsqueda | Identificadores reales de todas las categorías, términos, ambigüedad y alcance |
| Justificaciones | Lectura y edición autorizadas; rechazo de operaciones indebidas |
| Excel | Abrir archivos de cada módulo, búsqueda y detalle; verificar filas y valores |
| PDF | Abrir informes de cada módulo, comprobar gráficos, filtros y divisas |
| PWA | Portal inicial, tema, navegación, escritorio y móviles |
| Odoo | Sincronización manual y cron cada 30 minutos en staging |
| Caché | Conservar última generación válida ante fallo de sincronización |

Registrar resultado, evidencia, SHA y fecha por caso. No usar datos sintéticos como evidencia de equivalencia de indicadores reales.

## Reversión
Restaurar el código respaldado y la configuración del entorno de pruebas si corresponde. Si se requiere recuperar caché, seguir docs/rollback-cache.md. Verificar login, lectura de caché y sincronización tras revertir. No promover a producción hasta aprobar la matriz y consolidar documentación y fuentes del proyecto.

## Evidencia de estabilización — 2026-12-03
- Commit funcional 21b97ad71de0d403049f9f3aa6d15d75e741d70b: GitHub Actions 46987114099, success. Encabezado homologado confirmado por el responsable.
- Bloques 2–5: navegación, filtros, búsqueda y exportaciones aprobados funcionalmente por el responsable; tamaño final de PDF no medido. Pruebas manuales individuales de permisos omitidas por decisión expresa; no se certifican como ejecutadas.
- Bloque 1: capturas directas de Odoo confirman CYE002, P14657 y P14655, seis líneas de 600 unidades cada uno; P14655 cancelada, precio cero. P14657 precio unitario 37.99 GTQ. Las repeticiones son legítimas; no se modifican datos ni fórmulas. Revisión estática de is_firm y getFirmOcLines confirma exclusión de canceladas en análisis firme; no constituye prueba exhaustiva de datos históricos.
- Sincronización manual 2026-12-02 16:12:58: 16 PR y 13 OC actualizados. Tarea programada de staging ausente inicialmente, configurada por el responsable el 2026-12-03. Pendiente verificar dos ejecuciones automáticas consecutivas sin intervención manual.
- Liberación: pendiente evidencia de cron, revisión de archivos rastreados privados, ZIP sanitizado, actualización de fuentes y autorización de producción. No fusionar main todavía.

### Saneamiento y preparación de entrega — 2026-12-03
El árbol D2.0 en 29b01513 excluye data/DB.xlsx y data/auth.config.php; conserva data/.gitkeep y data/.htaccess. CI satisfactoria. Mantener la firma histórica de DataProcessor y preservar users.json y configuración privada del servidor mediante respaldo antes de desplegar. La eliminación no sanea el historial Git; rotar credenciales expuestas vigentes. El responsable confirmó ejecución manual desde Scheduled Tasks de 20i a las 08:59, con actualización correcta; tarea activa, ejecución automática aún pendiente de confirmación. Esta entrega es candidata, no liberación productiva. No se fusiona main.
