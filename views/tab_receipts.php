<main id="receiptsModule" class="max-w-7xl mx-auto w-full p-4 space-y-4">
<section class="rounded-xl bg-white dark:bg-gray-900 border border-slate-200 dark:border-gray-700 p-4">
<h2 class="font-bold text-lg">Recepciones documentadas</h2>
<p class="text-xs text-slate-500 dark:text-gray-400">No representa existencias físicas ni cumplimiento. Fechas Guatemala: efectiva para recepciones y devoluciones; efectiva, programada o creación para otros movimientos. Acumulados por línea: histórico completo, no período filtrado.</p>

</section>
<section id="rcKpis" class="grid grid-cols-2 lg:grid-cols-4 gap-3"></section>
<section class="grid grid-cols-1 lg:grid-cols-2 gap-3">
<div class="bg-white dark:bg-gray-900 rounded-xl border p-4"><h3 class="font-bold">Movimientos por tipo</h3><div id="rcTypes"></div></div>
<div class="bg-white dark:bg-gray-900 rounded-xl border p-4"><h3 class="font-bold">Recepciones y devoluciones por mes</h3><div id="rcMonths"></div></div>
</section>
<section class="bg-white dark:bg-gray-900 rounded-xl border p-4 space-y-3">
<div class="flex flex-wrap justify-between gap-2"><h3 class="font-bold">Detalle auditable por movimiento</h3><div class="flex gap-2"><button id="rcExcel" class="border rounded px-3 py-2">Excel completo</button><button id="rcPdf" class="border rounded px-3 py-2">PDF resumen</button></div></div>
<p class="text-xs">Las cantidades históricas por línea pueden repetirse en varios movimientos: no deben sumarse entre filas. Proveedor, comprador y sociedad se obtienen de las OC/PR relacionadas. El Excel conserva el detalle completo.</p>
<div class="flex items-center gap-2"><span id="rcDrillLabel" class="text-xs"></span><button id="rcClearDrill" type="button" class="border rounded px-2 py-1 text-xs" hidden>Quitar selección</button></div><div class="overflow-x-auto"><table class="text-xs w-full whitespace-nowrap"><thead id="rcHead"></thead><tbody id="rcBody"></tbody></table></div>
<div class="flex gap-3 items-center"><button id="rcPrev" class="border rounded p-2">Anterior</button><span id="rcPage"></span><button id="rcNext" class="border rounded p-2">Siguiente</button></div>
</section><dialog id="rcRowDialog" class="w-[95%] max-w-3xl rounded-xl p-4 bg-white dark:bg-gray-900 dark:text-white"><form method="dialog" class="flex justify-end"><button class="border rounded px-3 py-1">Cerrar</button></form><h3 class="font-bold">Detalle del movimiento</h3><dl id="rcRowDetail" class="grid grid-cols-2 gap-2 text-sm mt-3"></dl></dialog></main>
