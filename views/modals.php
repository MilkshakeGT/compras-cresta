<!-- ===================================================================== -->
<!-- MODAL 1: AUDITORÍA INTERACTIVA POR KPI                                -->
<!-- ===================================================================== -->
<div id="auditModal" class="fixed inset-0 z-50 hidden bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-2 sm:p-4">
    <div class="bg-white dark:bg-gray-900 border-2 border-cresta-navy dark:border-indigo-500 rounded-2xl max-w-6xl w-full max-h-[92vh] sm:max-h-[88vh] flex flex-col shadow-2xl overflow-hidden">
        <div class="p-3.5 sm:p-5 bg-cresta-navy text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span id="modalBadge" class="px-2 py-0.5 text-[10px] font-bold rounded bg-cresta-red shrink-0">AUDITORÍA</span>
                    <span id="modalSubtitle" class="text-xs text-slate-300 truncate">0 registros</span>
                </div>
                <h3 id="modalTitle" class="text-sm sm:text-lg font-bold mt-1 leading-snug">Detalle de Solicitudes</h3>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" onclick="exportAuditExcel()"
                    class="flex-1 sm:flex-none px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition shadow-sm text-center">
                    📥 Descargar Excel (.xlsx)
                </button>
                <button type="button" onclick="closeAuditModal()"
                    class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition">
                    Cerrar ✕
                </button>
            </div>
        </div>

        <div class="px-3.5 sm:px-5 py-2.5 sm:py-3 bg-slate-50 dark:bg-gray-950 border-b border-slate-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 text-xs">
            <div id="modalTabsContainer" class="flex flex-wrap gap-1.5"></div>
            <input id="modalSearch" type="text" oninput="renderModalTable()" placeholder="Buscar solicitud, OC, proveedor, comprador o nota..."
                class="bg-white dark:bg-gray-800 border border-slate-300 dark:border-gray-700 text-slate-800 dark:text-gray-100 rounded-lg px-3 py-1.5 text-xs w-full sm:w-72">
        </div>

        <!-- Barra rápida de edición inline de justificación (280 car.) dentro del modal de auditoría -->
        <div id="auditQuickNoteBar" class="hidden px-3.5 sm:px-5 py-2.5 sm:py-3 bg-amber-50/90 dark:bg-indigo-950/60 border-b border-amber-200 dark:border-indigo-800 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded bg-cresta-navy dark:bg-cresta-red text-white text-[10px] font-bold">JUSTIFICACIÓN COMPRADOR</span>
                    <strong id="aqnSolTitle" class="text-cresta-navy dark:text-white">Solicitud</strong>
                    <span id="aqnMetaInfo" class="text-[10px] text-slate-500 dark:text-gray-400"></span>
                </div>
                <span id="aqnCharCounter" class="text-[11px] font-bold text-slate-500 dark:text-gray-400">0 / 280</span>
            </div>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <input id="aqnInput" type="text" maxlength="280" oninput="updateQuickNoteCounter()"
                    placeholder="Escribe el estatus actual o la justificación breve (máx. 280 caracteres)..."
                    class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-slate-800 dark:text-gray-100 text-xs">
                <div class="flex items-center gap-1.5 shrink-0">
                    <button id="aqnSaveBtn" type="button" onclick="submitQuickAuditNote()"
                        class="flex-1 sm:flex-none px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition">
                        Guardar
                    </button>
                    <button type="button" onclick="closeQuickAuditNote()"
                        class="flex-1 sm:flex-none px-2.5 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 dark:bg-gray-800 dark:hover:bg-gray-700 text-slate-700 dark:text-gray-300 font-bold text-xs transition">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>

        <div class="overflow-auto flex-1 p-3 sm:p-5">
            <table class="w-full text-xs text-left border-collapse">
                <thead id="modalTableHead" class="bg-slate-100 dark:bg-gray-800 text-slate-700 dark:text-gray-200 sticky top-0 z-10"></thead>
                <tbody id="modalTableBody" class="divide-y divide-slate-200 dark:divide-gray-800"></tbody>
            </table>
        </div>
    </div>
</div>

<!-- ===================================================================== -->
<!-- MODAL 2: FICHA DETALLADA + LÍNEA DE TIEMPO + JUSTIFICACIÓN (280 CAR.) -->
<!-- ===================================================================== -->
<?php require __DIR__ . '/components/global_search.php'; ?>
