<div id="docDetailModal" class="fixed inset-0 z-[60] hidden bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-2 sm:p-4">
    <div class="bg-white dark:bg-gray-900 border-2 border-cresta-blue dark:border-sky-500 rounded-2xl max-w-4xl w-full max-h-[92vh] max-h-[92dvh] sm:max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
        <div class="p-3.5 sm:p-5 bg-cresta-blue dark:bg-gray-800 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span id="docModalBadge" class="px-2 py-0.5 text-[10px] font-bold rounded bg-cresta-red uppercase shrink-0">DETALLE DOCUMENTO</span>
                    <span id="docModalSubBadge" class="text-xs text-slate-200 truncate">Cargando...</span>
                </div>
                <h3 id="docModalTitle" class="text-sm sm:text-lg font-bold mt-1 leading-snug">Documento</h3>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" onclick="exportDocumentDetailExcel()"
                    class="flex-1 sm:flex-none px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition shadow-sm text-center">
                    📥 Exportar Detalle (.xlsx)
                </button>
                <button type="button" onclick="closeDocDetailModal()"
                    class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition">
                    Cerrar ✕
                </button>
            </div>
        </div>

        <div class="min-h-0 flex-1 overflow-auto">
        <div id="docModalMetaBox" class="px-3.5 sm:px-5 py-2.5 sm:py-3 bg-slate-50 dark:bg-gray-950 border-b border-slate-200 dark:border-gray-800 grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3 text-xs"></div>

        <!-- Caja de Estatus / Justificación del Comprador (280 caracteres) -->
        <div id="docModalNoteBox" class="hidden px-3.5 sm:px-5 py-2.5 sm:py-3 bg-amber-50/50 dark:bg-indigo-950/30 border-b border-slate-200 dark:border-gray-800 text-xs"></div>

        <?php if ($isManager): ?><section id="receiptRelated" class="hidden px-4 py-3 border-b border-slate-200 dark:border-gray-800 text-xs"></section><?php endif; ?>
        <div id="docModalTimelineBox" class="px-3.5 sm:px-5 py-2.5 sm:py-3 bg-white dark:bg-gray-900 border-b border-slate-200 dark:border-gray-800 overflow-x-auto"></div>

        <div class="p-3 sm:p-5 overflow-x-auto">
            <div class="mb-3 text-xs text-slate-700 dark:text-gray-200">
                <button id="docHistoryToggle" type="button" disabled aria-expanded="false" aria-controls="docHistoryPanel" onclick="DocumentHistory.toggle()" class="px-3 py-2 rounded-lg border border-cresta-blue text-cresta-blue dark:border-sky-400 dark:text-sky-300 font-bold disabled:opacity-50">Consultar historial</button>
                <section id="docHistoryPanel" class="hidden mt-3 border border-slate-200 dark:border-gray-700 rounded-lg p-3">
                    <div id="docHistoryStatus" role="status" class="mb-2 text-slate-500 dark:text-gray-400"></div>
                    <div id="docHistoryList" class="space-y-3"></div>
                    <button id="docHistoryMore" type="button" onclick="DocumentHistory.load()" class="hidden mt-3 underline font-semibold text-cresta-blue dark:text-sky-300">Cargar mensajes anteriores</button>
                </section>
            </div>
            <table class="w-full text-xs text-left border-collapse">
                <thead id="docModalTableHead" class="bg-slate-100 dark:bg-gray-800 text-slate-700 dark:text-gray-200 sticky top-0 z-10"></thead>
                <tbody id="docModalTableBody" class="divide-y divide-slate-200 dark:divide-gray-800"></tbody>
                <tfoot id="docModalTableFoot" class="bg-slate-50 dark:bg-gray-800/60 font-bold"></tfoot>
            </table>
        </div>
        </div>
    </div>
</div>

<!-- ===================================================================== -->
<!-- MODAL 3: BÚSQUEDA GLOBAL POR ÍTEM / SKU / DESCRIPCIÓN                 -->
<!-- ===================================================================== -->
<div id="globalSearchModal" class="fixed inset-0 z-[55] hidden bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-2 sm:p-4">
    <div class="bg-white dark:bg-gray-900 border-2 border-cresta-navy dark:border-indigo-500 rounded-2xl max-w-[1800px] w-full max-h-[92vh] sm:max-h-[92vh] flex flex-col shadow-2xl overflow-hidden">
        <div class="p-3.5 sm:p-5 bg-cresta-navy text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-cresta-red uppercase">BÚSQUEDA DE ARTÍCULOS Y DOCUMENTOS</span>
                    <span id="gsSubtitle" class="text-xs text-slate-300 truncate">0 resultados</span>
                </div>
                <h3 id="gsTitle" class="text-sm sm:text-lg font-bold mt-1 leading-snug">Resultados de búsqueda</h3>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" onclick="exportGlobalSearchExcel()"
                    class="flex-1 sm:flex-none px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition shadow-sm text-center">
                    📥 Exportar Resultados (.xlsx)
                </button>
                <button type="button" onclick="closeGlobalSearchModal()"
                    class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition">
                    Cerrar ✕
                </button>
            </div>
        </div>

        <div class="px-3.5 sm:px-5 py-2.5 sm:py-3 bg-slate-50 dark:bg-gray-950 border-b border-slate-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 text-xs">
            <div class="inline-flex rounded-lg bg-slate-200/80 dark:bg-gray-800 p-0.5 overflow-x-auto no-scrollbar max-w-full">
                <button id="gsTabAll" type="button" onclick="setGlobalSearchTab('ALL')"
                    class="px-3 py-1 rounded-md font-bold bg-cresta-navy dark:bg-cresta-red text-white transition whitespace-nowrap">
                    Todos (0)
                </button>
                <button id="gsTabSol" type="button" onclick="setGlobalSearchTab('sol')"
                    class="px-3 py-1 rounded-md font-bold text-slate-700 dark:text-gray-300 hover:opacity-80 transition whitespace-nowrap">
                    Líneas de Solicitud (0)
                </button>
                <?php if ($isManager): ?><button id="gsTabReceipt" type="button" class="px-3 py-1 rounded-md font-bold whitespace-nowrap" onclick="setGlobalSearchTab('receipt')">Recepciones (0)</button><?php endif; ?>
                <button id="gsTabOc" type="button" onclick="setGlobalSearchTab('oc')"
                    class="px-3 py-1 rounded-md font-bold text-slate-700 dark:text-gray-300 hover:opacity-80 transition whitespace-nowrap">
                    Líneas de OC (0)
                </button>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <label for="gsSortSelect" class="font-bold text-slate-600 dark:text-gray-400 shrink-0">Ordenar por:</label>
                <select id="gsSortSelect" onchange="renderGlobalSearchTable()"
                    class="flex-1 sm:flex-none bg-white dark:bg-gray-800 border border-slate-300 dark:border-gray-700 text-slate-800 dark:text-gray-100 rounded-lg px-2.5 py-1.5 font-medium">
                    <option value="fecha_desc">Fecha (Más reciente primero)</option>
                    <option value="fecha_asc">Fecha (Más antigua primero)</option>
                    <option value="comprador_asc">Comprador (A → Z)</option>
                    <option value="comprador_desc">Comprador (Z → A)</option>
                    <option value="proveedor_asc">Proveedor (A → Z)</option>
                    <option value="proveedor_desc">Proveedor (Z → A)</option>
                    <option value="solicitante_asc">Solicitante (A → Z)</option>
                    <option value="solicitante_desc">Solicitante (Z → A)</option>
                </select>
            </div>
        </div>

        <div class="overflow-auto min-h-0 flex-1 p-2 sm:p-3">
            <table class="w-full min-w-[1000px] table-fixed text-xs text-left border-collapse break-words">
                <colgroup>
                    <col style="width:4%"><col style="width:14%"><col style="width:8%"><col style="width:20%"><col style="width:6%"><col style="width:10%"><col style="width:10%"><col style="width:10%"><col style="width:18%">
                </colgroup>
                <thead class="bg-slate-100 dark:bg-gray-800 text-slate-700 dark:text-gray-200 sticky top-0 z-10">
                    <tr>
                        <th class="py-2.5 px-3">Tipo</th>
                        <th class="py-2.5 px-3">Documento</th>
                        <th class="py-2.5 px-3">Fecha documental</th>
                        <th class="py-2.5 px-3">Producto / Descripción</th>
                        <th class="py-2.5 px-3 text-right">Cantidad</th>
                        <th class="py-2.5 px-3 text-right">Monto</th>
                        <th class="py-2.5 px-3">Comprador</th>
                        <th class="py-2.5 px-3">Solicitante</th>
                        <th class="py-2.5 px-3">Proveedor</th>
                    </tr>
                </thead>
                <tbody id="gsTableBody" class="divide-y divide-slate-200 dark:divide-gray-800"></tbody>
            </table>
            <?php if ($isManager): ?><button id="gsReceiptMore" hidden type="button" onclick="ReceiptTraceUI.searchTab()" class="mt-3 px-3 py-2 border rounded font-bold text-cresta-blue dark:text-sky-300"></button><?php endif; ?>
        </div>
    </div>
</div>

<?php if ($isManager): ?>
<dialog id="receiptTraceDialog" aria-labelledby="receiptTraceTitle" class="m-auto w-[96%] max-w-5xl max-h-[92vh] p-0 rounded-2xl border-2 border-cresta-navy dark:border-indigo-500 shadow-2xl bg-white dark:bg-gray-900 dark:text-white overflow-hidden backdrop:bg-slate-950/75">
<div class="flex flex-col max-h-[88vh]"><header class="bg-cresta-navy text-white p-4 flex justify-between gap-3 border-b-2 border-cresta-red"><div><span class="text-xs font-bold">TRAZABILIDAD DOCUMENTAL</span><h3 id="receiptTraceTitle" class="text-lg font-bold"></h3></div><form method="dialog"><button class="rounded-lg bg-white/10 px-3 py-2 text-xs font-bold">Cerrar ✕</button></form></header><div id="receiptTraceBody" class="overflow-auto min-h-0 flex-1 p-4 space-y-3"></div><footer class="p-3 border-t text-xs flex gap-3 items-center"><button id="receiptTracePrev" class="border rounded px-2 py-1">Anterior</button><span id="receiptTracePage"></span><button id="receiptTraceNext" class="border rounded px-2 py-1">Siguiente</button></footer></div></dialog>
<script src="assets/js/receipt_trace.js?v=<?= (int)filemtime(__DIR__.'/../../assets/js/receipt_trace.js') ?>" defer></script>
<?php endif; ?>
