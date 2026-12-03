<div id="cfgPanelIntercompany" class="<?= $defaultTab === 'intercompany' ? '' : 'hidden' ?>">
    <h4 class="font-bold text-sm mb-2">Exclusiones intercompany</h4>
    <p class="mb-3">Desmarca los proveedores que no pertenecen al universo de Compras. Los nuevos proveedores se incluyen por defecto.</p>
    <?php if ($intercompanyError): ?>
        <p role="alert">No se pudo leer la configuración. No se permiten cambios.</p>
    <?php else: ?>
    <form method="POST" action="?module=config" id="intercompanyForm" class="space-y-3">
        <input type="hidden" name="action" value="save_intercompany">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(CsrfProtection::token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="excluded_json" id="intercompanyJson">
        <label for="intercompanySearch" class="block font-bold">Buscar proveedor</label>
        <input id="intercompanySearch" type="search" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-gray-700 bg-white dark:bg-gray-900" placeholder="Escribe un nombre...">
        <p id="intercompanyCount" aria-live="polite"></p>
        <div class="max-h-96 overflow-y-auto border rounded-lg divide-y dark:border-gray-700">
            <?php foreach ($intercompanyCatalog as $name): ?>
            <label class="intercompany-row flex items-center gap-3 p-3">
                <input type="checkbox" class="intercompany-check" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($name,$intercompanyExcluded,true) ? '' : 'checked' ?>>
                <span><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></span>
            </label>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="px-5 py-2 rounded-xl bg-cresta-navy text-white font-bold">Guardar exclusiones</button>
    </form>
    <?php endif; ?>
</div>
