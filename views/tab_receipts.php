<main id="receiptsModule" class="max-w-7xl mx-auto w-full p-4 space-y-4">
<section class="rounded-xl bg-white dark:bg-gray-900 border border-slate-200 dark:border-gray-700 p-4">
<h2 class="font-bold text-lg">Recepciones documentadas</h2>
<p class="text-xs text-slate-500 dark:text-gray-400">No representa existencias físicas ni cumplimiento. Fechas Guatemala: efectiva para recepciones y devoluciones; efectiva, programada o creación para otros movimientos. Acumulados por línea: histórico completo, no período filtrado.</p>
<form id="receiptFilters" class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-3">
<label>Período<select id="rcPeriod" class="block w-full border rounded p-2 bg-white dark:bg-gray-800"><option value="month">Mes actual</option><option value="ytd">Acumulado anual</option><option value="custom">Personalizado</option></select></label>
<label>Desde<input id="rcFrom" type="date" required class="block w-full border rounded p-2 bg-white dark:bg-gray-800"></label>
<label>Hasta<input id="rcTo" type="date" required class="block w-full border rounded p-2 bg-white dark:bg-gray-800"></label>
<?php foreach(['buyer'=>'Comprador','society'=>'Sociedad operativa','supplier'=>'Tercero registrado en recepción','product'=>'Producto','warehouse'=>'Almacén','kind'=>'Tipo documental','reconciliation'=>'Conciliación histórica','documentary_status'=>'Estado histórico de línea'] as $k=>$label): ?>
<label><?= htmlspecialchars($label) ?><select data-rc-field="<?= $k ?>" class="block w-full border rounded p-2 bg-white dark:bg-gray-800"><option value="">Todos</option></select></label>
<?php endforeach; ?>
<label class="flex gap-2 items-center"><input id="rcUndated" type="checkbox"> Incluir sin fecha</label>
<button class="bg-cresta-navy text-white rounded p-2 font-bold">Consultar</button>
</form><p id="rcStatus" role="status" class="text-xs mt-2"></p>
</section>
<section id="rcKpis" class="grid grid-cols-2 lg:grid-cols-4 gap-3"></section>
<section class="grid grid-cols-1 lg:grid-cols-2 gap-3">
<div class="bg-white dark:bg-gray-900 rounded-xl border p-4"><h3 class="font-bold">Movimientos por tipo</h3><div id="rcTypes"></div></div>
<div class="bg-white dark:bg-gray-900 rounded-xl border p-4"><h3 class="font-bold">Recepciones y devoluciones por mes</h3><div id="rcMonths"></div></div>
</section>
<section class="bg-white dark:bg-gray-900 rounded-xl border p-4 space-y-3">
<div class="flex flex-wrap justify-between gap-2"><h3 class="font-bold">Detalle auditable por movimiento</h3><div class="flex gap-2"><button id="rcExcel" class="border rounded px-3 py-2">Excel completo</button><button id="rcPdf" class="border rounded px-3 py-2">PDF resumen</button></div></div>
<p class="text-xs">Las cantidades históricas por línea pueden repetirse en varios movimientos: no deben sumarse entre filas. El tercero es el registrado en el documento; comprador y sociedad provienen de la caché de compras disponible.</p>
<div class="overflow-x-auto"><table class="text-xs w-full whitespace-nowrap"><thead id="rcHead"></thead><tbody id="rcBody"></tbody></table></div>
<div class="flex gap-3 items-center"><button id="rcPrev" class="border rounded p-2">Anterior</button><span id="rcPage"></span><button id="rcNext" class="border rounded p-2">Siguiente</button></div>
</section></main>
