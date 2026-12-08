<?php
// =========================================================================
// SECCIÓN 1: ENCABEZADO EJECUTIVO COMPACTO (ESCRITORIO Y MÓVIL PWA)
// =========================================================================
?>
<header class="border-b border-slate-200 dark:border-gray-800 bg-white/95 dark:bg-gray-900/95 sticky top-0 z-30 backdrop-blur shadow-xs">
    <?php $isPortalHeader = false; require __DIR__ . '/components/corporate_header.php'; ?>
    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-2 space-y-2">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="min-w-0">
                <h1 id="mainHeaderTitle" class="text-base sm:text-lg font-bold text-cresta-navy dark:text-white"><?= htmlspecialchars(ModuleRegistry::all()[$activeModule] ?? 'Configuración') ?></h1>
                <div class="flex flex-wrap gap-x-2 text-[11px] text-slate-500 dark:text-gray-400">
                    <?php if (!empty($payload['cutoff_date'])): ?><span>Corte: <?= htmlspecialchars((string)$payload['cutoff_date']) ?></span><?php endif; ?>
                    <?php if (!empty($odooSyncInfo['last_sync'])): ?><span>Odoo: <?= htmlspecialchars((string)$odooSyncInfo['last_sync']) ?></span><?php endif; ?>
                </div>
            </div>
            <form role="search" onsubmit="handleQuickDocLookup(event)" class="flex items-center min-w-0 w-full sm:w-auto">
                <input id="quickDocInput" type="text" aria-label="Búsqueda global" placeholder="Solicitud, OC, SKU, proveedor..." class="min-w-0 flex-1 sm:w-64 bg-slate-50 dark:bg-gray-800 border border-slate-300 dark:border-gray-700 rounded-l-lg px-3 py-2 text-xs text-slate-800 dark:text-white">
                <button type="submit" class="px-3 py-2 rounded-r-lg bg-cresta-navy text-white text-xs font-bold">Buscar</button>
            </form>
        </div>
        <?php if (!empty($uploadFeedback) && !empty($uploadFeedback['ok'])): ?>
            <div id="headerSyncBanner" class="flex items-center justify-between gap-2 text-xs text-emerald-700 dark:text-emerald-300">
                <span>✓ <?= htmlspecialchars((string)$uploadFeedback['message']) ?></span>
                <button type="button" onclick="document.getElementById('headerSyncBanner').remove()" aria-label="Ocultar aviso">✕</button>
            </div>
        <?php endif; ?>
        <!-- =================================================================
             SECCIÓN 2: BARRA DE FILTROS COMPACTA Y RESPONSIVA (MÓVIL + DESKTOP)
             ================================================================= -->
        <?php if ($activeModule==='receipts') require __DIR__.'/components/receipt_filters.php'; ?>
        <?php if (in_array($activeModule, ['cycle','spend','supplier'], true)): ?>
        <div class="pt-1.5 border-t border-slate-100 dark:border-gray-800 flex flex-nowrap sm:flex-wrap items-center gap-1.5 text-[11px] overflow-x-auto no-scrollbar pb-0.5 sm:pb-0">
            <?php if (in_array($activeModule, ['cycle','spend','supplier'], true)): ?>                            <!-- Descargar PDF -->
                            <button id="btnExportTabPDF" type="button" onclick="exportActiveTabPDF()" title="Descargar informe gráfico en PDF"
                                class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-cresta-red hover:opacity-90 text-white text-[11px] font-bold transition">
                                <span>📄</span>
                                <span class="hidden xl:inline">PDF</span>
                            </button>

<?php endif; ?>
            <select id="filterYear" onchange="onYearChange()" title="Seleccionar Año"
                class="bg-white dark:bg-gray-800 border border-slate-300 dark:border-gray-700 text-cresta-navy dark:text-white rounded-md px-2 py-1 font-bold shrink-0">
            </select>

            <div class="inline-flex rounded-md bg-slate-100 dark:bg-gray-800 p-0.5 border border-slate-200 dark:border-gray-700 shrink-0">
                <button id="btnModeMonth" type="button" onclick="setPeriodMode('month')"
                    class="px-2 py-0.5 rounded font-bold text-white bg-cresta-navy dark:bg-cresta-red transition">
                    Mes
                </button>
                <button id="btnModeQuarter" type="button" onclick="setPeriodMode('quarter')"
                    class="px-2 py-0.5 rounded font-bold text-slate-600 dark:text-gray-400 hover:text-slate-900 dark:hover:text-white transition">
                    Q
                </button>
                <button id="btnModeCompareQ" type="button" onclick="setPeriodMode('compare_q')"
                    class="px-2 py-0.5 rounded font-bold text-slate-600 dark:text-gray-400 hover:text-slate-900 dark:hover:text-white transition">
                    Comp. Q
                </button>
                <button id="btnModeYTD" type="button" onclick="setPeriodMode('ytd')"
                    class="px-2 py-0.5 rounded font-bold text-slate-600 dark:text-gray-400 hover:text-slate-900 dark:hover:text-white transition">
                    YTD
                </button>
            </div>

            <button id="btnModeCustom" type="button" onclick="setPeriodMode('custom')" class="px-2 py-1 rounded font-bold shrink-0">Rango</button>
            <div id="customRangeControls" class="hidden flex items-center gap-1.5 shrink-0">
                <label>Desde <input type="date" id="filterDateFrom" class="bg-white dark:bg-gray-800 border rounded px-1 py-1"></label>
                <label>Hasta <input type="date" id="filterDateTo" class="bg-white dark:bg-gray-800 border rounded px-1 py-1"></label>
                <button type="button" onclick="applyCustomRange()" class="bg-cresta-navy text-white rounded px-2 py-1">Aplicar</button>
                <span id="customRangeError" role="alert" class="text-red-600 dark:text-red-300"></span>
            </div>
            <select id="filterMes" onchange="renderDashboard()"
                class="bg-white dark:bg-gray-800 border border-slate-300 dark:border-gray-700 text-slate-800 dark:text-gray-100 rounded-md px-2 py-1 font-medium shrink-0">
            </select>

            <select id="filterQuarter" onchange="renderDashboard()"
                class="hidden bg-white dark:bg-gray-800 border border-slate-300 dark:border-gray-700 text-slate-800 dark:text-gray-100 rounded-md px-2 py-1 font-medium shrink-0">
            </select>

            <div id="compareQControls" class="hidden inline-flex items-center gap-1 shrink-0">
                <select id="filterCompareQ1" onchange="renderDashboard()" title="Trimestre Principal (Base)"
                    class="bg-white dark:bg-gray-800 border border-cresta-navy dark:border-indigo-500 text-cresta-navy dark:text-white rounded-md px-2 py-1 font-bold">
                </select>
                <span class="text-slate-400 font-bold">vs</span>
                <select id="filterCompareQ2" onchange="renderDashboard()" title="Trimestre de Referencia"
                    class="bg-white dark:bg-gray-800 border border-slate-300 dark:border-gray-700 text-slate-800 dark:text-gray-100 rounded-md px-2 py-1 font-medium">
                </select>
            </div>

            <select id="filterSociedad" onchange="renderDashboard()"
                class="bg-white dark:bg-gray-800 border border-slate-300 dark:border-gray-700 text-slate-800 dark:text-gray-100 rounded-md px-2 py-1 font-medium shrink-0">
                <option value="ALL">Todas las Sociedades</option>
            </select>

            <select id="filterComprador" onchange="renderDashboard()"
                class="bg-white dark:bg-gray-800 border border-slate-300 dark:border-gray-700 text-slate-800 dark:text-gray-100 rounded-md px-2 py-1 font-medium shrink-0">
                <option value="ALL">Todos los Compradores</option>
            </select>

            <select id="filterSolicitante" onchange="renderDashboard()"
                class="bg-white dark:bg-gray-800 border border-slate-300 dark:border-gray-700 text-slate-800 dark:text-gray-100 rounded-md px-2 py-1 font-medium max-w-[175px] shrink-0">
                <option value="ALL">Todos los Solicitantes</option>
            </select>

            <!-- Checkbox Global: Excluir Compras de Caja Chica en todos los módulos (Ciclo SLA, Gasto y 360°) -->
            <label title="Oculta órdenes de compra emitidas a nombre de compradores internos (Caja Chica)"
                class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-white dark:bg-gray-800 border border-slate-300 dark:border-gray-700 cursor-pointer select-none whitespace-nowrap shrink-0">
                <input id="chkExcludePettyCash" type="checkbox" onchange="renderDashboard()" class="rounded text-cresta-navy">
                <span class="font-medium text-slate-700 dark:text-gray-300">Sin Caja Chica</span>
            </label>

            <!-- Controles adicionales para Gasto y Portal 360 Proveedor -->
            <div id="spendOnlyFilters" class="hidden flex items-center gap-1.5 shrink-0">
                <select id="filterProveedor" onchange="renderDashboard()"
                    class="bg-white dark:bg-gray-800 border border-slate-300 dark:border-gray-700 text-slate-800 dark:text-gray-100 rounded-md px-2 py-1 font-medium max-w-[185px]">
                    <option value="ALL">Todos los Proveedores</option>
                </select>

                <?php if ($activeModule === 'spend'): ?>
                <select id="filterProduct" onchange="renderDashboard()" disabled aria-label="Producto"><option value="ALL">Todos los productos</option></select>
                <?php endif; ?>
                <div class="inline-flex rounded-md bg-slate-100 dark:bg-gray-800 p-0.5 border border-slate-200 dark:border-gray-700">
                    <button id="btnCurrGTQ" type="button" onclick="setCurrency('GTQ')"
                        class="px-2 py-0.5 rounded font-bold text-white bg-cresta-navy dark:bg-cresta-red transition">
                        GTQ
                    </button>
                    <button id="btnCurrUSD" type="button" onclick="setCurrency('USD')"
                        class="px-2 py-0.5 rounded font-bold text-slate-600 dark:text-gray-400 hover:text-slate-900 dark:hover:text-white transition">
                        USD
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</header>
