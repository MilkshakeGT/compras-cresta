# AGENTS.md — Dashboard de Compras Cresta

## Alcance y fuente de verdad
Estas reglas aplican a todo el repositorio. Antes de intervenir, verificar la rama, versión y archivos de la fuente más reciente del proyecto. Leer README.md y CHANGELOG.md cuando exista. No asumir vigencia de código de chats anteriores. D4.0 es la rama de desarrollo validada; 4.0 es la liberación definitiva autorizada tras aceptación colaborativa el 2026-12-15. 3.0 permanece como referencia de reversión; confirmar despliegue productivo antes de declarar 4.0 operativa. No incrementar versión ni fusionar a main sin aprobación.

## Arquitectura
- Mantener módulos pequeños y cohesionados, separando presentación, controladores, lógica de negocio, integración, persistencia y configuración.
- Reutilizar componentes; evitar duplicaciones, archivos monolíticos y refactorizaciones ajenas al alcance.
- Preservar el stack, contratos de datos, permisos, indicadores y comportamiento existente salvo autorización explícita.
- Entregar archivos completos afectados, identificando altas, modificaciones y bajas.

## Datos e integración
- Odoo es fuente de recepciones documentadas, no de existencias físicas. No inferir inventarios ni destino físico a partir de ubicaciones documentales. No penalizar compras fuera del circuito de recepción ni períodos sin cobertura comprobada.
- Odoo es la única fuente oficial de alimentación objetivo. Preservar sincronización API manual y programada cada 30 minutos.
- Retirar OneDrive y la importación XLSX únicamente después de resolver dependencias y verificar compatibilidad con las cachés generadas por Odoo.
- Conservar exportaciones Excel/PDF, configuración de estados, notas y permisos.
- Las lecturas ordinarias no deben sobrescribir cachés de origen. Ante fallos, preservar la última información válida y comunicar errores de forma controlada.
- No incorporar secretos, credenciales, cachés reales ni datos corporativos sensibles al repositorio. No eliminar configuraciones privadas del servidor durante el despliegue.
- Verificar contratos con los scripts privados de producción antes de cambiar interfaces públicas.

## Flujo obligatorio
1. Verificar versión y alcance.
2. Inspeccionar dependencias, contratos y riesgos.
3. Proponer solución modular y obtener aprobación cuando corresponda.
4. Implementar únicamente el alcance autorizado.
5. Ejecutar pruebas técnicas, funcionales y de regresión; documentar resultados y limitaciones. Los datos sintéticos solo sirven para pruebas técnicas, no para validar cifras reales.
6. Validar en el entorno correspondiente con respaldo y plan de reversión.
7. Actualizar README.md, CHANGELOG.md y referencias de versión aplicables; actualizar este archivo si cambian las reglas aprobadas.
8. Consolidar y publicar la versión autorizada; generar ZIP sin secretos y verificar su integridad.
9. Actualizar las fuentes del proyecto y comprobar que los siguientes chats disponen de la versión correcta.

No avanzar sin validar la etapa anterior. No afirmar que una prueba, publicación o actualización se ejecutó si no existe evidencia. No cerrar una intervención con validaciones obligatorias pendientes.

## Política de ramas y liberación
Las ramas de desarrollo se denominan D<versión> (por ejemplo D2.0). Tras validación y autorización expresa, crear la rama productiva <versión> (por ejemplo 2.0) desde el commit exacto aprobado de desarrollo. No fusionar a main. Conservar las ramas productivas como referencias estables de despliegue y reversión. El siguiente desarrollo parte de la versión estable autorizada; no incrementar versiones sin aprobación. La rama 4.0 requiere autorización expresa tras dos validaciones globales en Devs. Web Push queda fuera del alcance; notificaciones internas exclusivamente.


## Permisos de Alertas
Alertas es asignable explícitamente; usuarios autorizados comparten todas las detecciones y su gestión. La campana cuenta estados pendientes, no lecturas individuales. Exclusiones históricas solo Manager. Reutilizar modal documental tradicional con referencias firmadas para acceso delegado de solo lectura, sin ampliar permisos de otros módulos.
