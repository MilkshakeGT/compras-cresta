<section class="rounded-xl border border-slate-200 dark:border-gray-700 p-4 space-y-3">
    <h4 class="font-bold text-sm">Sincronización integral con Odoo</h4>
    <p>Solicitudes, órdenes, líneas, autorizaciones, referencias SAP y recepciones documentadas.</p>
    <p>Última sincronización de compras (Guatemala): <?= htmlspecialchars((string)($odooSyncInfo['last_sync'] ?? 'Sin registro')) ?></p>
    <p>Ventana de compras: <?= htmlspecialchars((string)($syncConfig['date_from'] ?? '')) ?> a <?= htmlspecialchars((string)($syncConfig['date_to'] ?? '')) ?>. Recepciones: histórico visible independiente de esta ventana.</p>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <form method="POST" action="?module=config" class="rounded-lg border border-slate-200 dark:border-gray-700 p-3 space-y-2">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(CsrfProtection::token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="sync_odoo_api">
            <h5 class="font-bold">Incremental</h5>
            <p>Actualiza compras y recepciones siguiendo la configuración vigente. Es la operación habitual del cron.</p>
            <button class="px-4 py-2 rounded-lg bg-cresta-navy text-white font-bold">Sincronización incremental</button>
        </form>
        <form method="POST" action="?module=config" class="rounded-lg border border-slate-200 dark:border-gray-700 p-3 space-y-2" onsubmit="return confirm('¿Reconstruir compras dentro de la ventana configurada y todo el histórico visible de recepciones? Puede tardar. No modifica documentos de Odoo.')">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(CsrfProtection::token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="rebuild_odoo_api">
            <h5 class="font-bold">Completa</h5>
            <p>Reconstruye las cachés de compras, detalles y reportes dentro de la ventana configurada, y el histórico visible de recepciones, sin reutilizar marcas incrementales.</p>
            <button class="px-4 py-2 rounded-lg border border-cresta-navy dark:border-sky-400 font-bold">Sincronización completa</button>
        </form>
    </div>
    <p class="text-slate-500 dark:text-gray-400">Las publicaciones de compras y recepciones son independientes. Si una falla, revisa sus estados; la otra puede haberse actualizado. No se borran las configuraciones ni se modifican documentos de Odoo. Evita ejecutar durante el cron.</p>
</section>
