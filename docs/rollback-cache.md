# Reversión segura — D1.17

Estado: procedimiento documentado, pendiente de ensayo en staging. No ejecutar en producción sin autorización.

## Preparación
1. Suspender el cron y bloquear temporalmente el acceso web y las sincronizaciones manuales. Esperar a que terminen las operaciones activas.
2. Respaldar el código desplegado y el directorio data completo fuera del webroot, con acceso restringido. Conservar configuraciones privadas, notas y reglas de estados.
3. Leer data/odoo_generation.json. Si existe, identificar la generación activa en data/odoo_generations/<generation>. No elegir una carpeta por fecha de modificación.
4. Verificar que cache.json, details_cache.json, sync_config.json y odoo_sync_meta.json de esa generación sean JSON válidos y correspondan al mismo conjunto. Si faltan archivos, detener la reversión y revisar el respaldo.

## Regreso a código anterior a generaciones
1. Con el sitio y cron detenidos, copiar los cuatro archivos de la generación activa al directorio data raíz mediante archivos temporales y renombrado. No mezclar generaciones. Conservar el manifiesto y las generaciones en el respaldo.
2. Restaurar la versión anterior del código sin sobrescribir configuraciones privadas ni notas.
3. Retirar el manifiesto activo del directorio data (conservarlo en el respaldo), para evitar que una futura actualización lea una generación obsoleta.
4. Verificar acceso, indicadores, detalles, permisos y exportaciones. Ejecutar una sincronización controlada y verificar el marcador incremental.
5. Reactivar acceso y cron de 30 minutos únicamente si las verificaciones son satisfactorias.

## Si falla la reversión
Mantener el sitio y cron detenidos. Restaurar conjuntamente código y datos del respaldo previo; no restaurar solo el marcador incremental. Verificar nuevamente antes de reactivar.

## Criterios de aceptación
- No se pierde la última información válida ni las notas.
- Los cuatro archivos pertenecen al mismo corte.
- La sincronización incremental funciona y los permisos e indicadores permanecen consistentes.
- El procedimiento se ensaya en staging antes de cualquier uso productivo.
