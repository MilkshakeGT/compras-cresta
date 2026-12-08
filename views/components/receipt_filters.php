<form id="receiptFilters" class="flex flex-wrap items-end gap-1.5 text-[11px] border-t border-slate-100 dark:border-gray-800 pt-2">
<label>Período<select id="rcPeriod" class="block max-w-[180px] border rounded px-2 py-1 bg-white dark:bg-gray-800"><option value="month">Mes actual</option><option value="ytd">Acumulado anual</option><option value="custom">Personalizado</option></select></label>
<label>Desde<input id="rcFrom" type="date" required class="block max-w-[180px] border rounded px-2 py-1 bg-white dark:bg-gray-800"></label>
<label>Hasta<input id="rcTo" type="date" required class="block max-w-[180px] border rounded px-2 py-1 bg-white dark:bg-gray-800"></label>
<?php foreach(['buyer'=>'Comprador','society'=>'Sociedad operativa','supplier'=>'Proveedor OC','product'=>'Producto','warehouse'=>'Almacén','kind'=>'Tipo documental','reconciliation'=>'Conciliación histórica','documentary_status'=>'Estado histórico de línea'] as $k=>$label): ?>
<label><?= htmlspecialchars($label) ?><select data-rc-field="<?= $k ?>" class="block max-w-[180px] border rounded px-2 py-1 bg-white dark:bg-gray-800"><option value="">Todos</option></select></label>
<?php endforeach; ?>
<label class="flex gap-2 items-center"><input id="rcUndated" type="checkbox"> Incluir sin fecha</label>
<button class="bg-cresta-navy text-white rounded px-3 py-1 font-bold">Consultar</button>
</form>
<p id="rcStatus" role="status" class="text-[11px] text-slate-500 dark:text-gray-400"></p>
