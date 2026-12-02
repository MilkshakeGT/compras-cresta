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
