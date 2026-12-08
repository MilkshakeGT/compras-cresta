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
