<?php if (empty($isManager)) return; ?>
<form method="POST" action="?module=config" class="p-5 rounded-xl border border-slate-200 dark:border-gray-700 space-y-4">
    <input type="hidden" name="action" value="save_authorization_rules">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(CsrfProtection::token(), ENT_QUOTES, 'UTF-8') ?>">
    <h4 class="font-bold text-sm">Reglas de autorización de OC</h4>
    <p>El primer nivel se identifica por el aprobador asignado en Odoo. El segundo nivel aplica a todas las sociedades cuando Odoo exige esa autorización.</p>
    <label for="level2_user_id" class="block font-bold">ID de usuario Odoo — nivel 2</label>
    <input id="level2_user_id" name="level2_user_id" type="number" min="1" step="1" required value="<?= htmlspecialchars((string)($syncConfig['level2_user_id']??'')) ?>" class="px-3 py-2 rounded-lg border dark:bg-gray-900">
    <p>Usuario registrado: <?= htmlspecialchars((string)($syncConfig['level2_user_name']??'Sin configurar')) ?></p>
    <p>El ID se valida contra Odoo al guardar. Guardar reinicia el marcador incremental sin cambiar las fechas. La siguiente sincronización reconstruye el histórico con esta regla.</p>
    <button class="px-5 py-2 rounded-xl bg-cresta-navy text-white font-bold">Guardar reglas de autorización</button>
</form>
