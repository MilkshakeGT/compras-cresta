# Changelog

## D1.17 — En desarrollo

- Odoo como única fuente de alimentación; retirada de interfaz y componentes de importación manual y configuración OneDrive del árbol actual.
- CacheRepository y CacheWriter: lectura protegida, publicación por generaciones, exclusión de sincronizaciones, validación estructural y retención de generación anterior.
- Protección de lectura de configuración y metadatos durante rotación.
- Procedimiento de reversión documentado en docs/rollback-cache.md.
- Exportaciones Excel/PDF y contratos públicos conservados en el alcance de los cambios.

### Evidencia y pendientes
- Staging: arranque, sincronización manual, rotación, watermark y comparación visual Ciclo SLA confirmados por el responsable y capturas/JSON.
- Otros módulos, filtros, permisos y exportaciones: funcionamiento asumido por decisión del responsable, no certificado mediante pruebas exhaustivas.
- Pendientes: pruebas posteriores a los últimos commits, protección HTTP efectiva, cron, ensayo de reversión, revisión de archivos privados rastreados e historial, consolidación y actualización de fuentes.
- Sin fusión a main ni despliegue productivo autorizado.
