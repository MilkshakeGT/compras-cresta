<?php
require_once __DIR__.'/../src/Services/Reports/ReportController.php';
$reportCatalog=ReportController::catalog($currentUser);
$reportLabels=[];
foreach ($reportCatalog as $m=>$fields) foreach ($fields as $path=>$type) {
    $labels=ReportValueLabels::labels(QueryFieldCatalog::resolve($m,$path));
    if ($labels) $reportLabels[$m][$path]=$labels;
}
?>
<main class="max-w-7xl mx-auto w-full px-3 sm:px-6 py-5 space-y-4 text-sm">
    <section class="rounded-xl border border-slate-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
        <h2 class="text-lg font-bold text-cresta-navy dark:text-white">Diseña tu consulta</h2>
        <p class="text-xs text-slate-500 dark:text-gray-400 mt-1">Una fila por documento o línea del modelo elegido. Datos originales de Odoo; no aplica exclusiones analíticas ni conversiones de moneda. Fechas y horas de Guatemala.</p>
        <section class="mt-4 flex flex-wrap gap-2 items-end border-b pb-3">
            <label class="flex-1 min-w-[180px]">Diseños guardados<select id="reportDesign" class="block w-full rounded border p-2 bg-white dark:bg-gray-800"><option value="">Nuevo diseño</option></select></label>
            <label class="flex-1 min-w-[180px]">Nombre<input id="reportDesignName" maxlength="100" class="block w-full rounded border p-2 bg-white dark:bg-gray-800"></label>
            <label class="min-w-[180px]">Visibilidad<select id="reportDesignVisibility" class="block w-full rounded border p-2 bg-white dark:bg-gray-800"><option value="private">Privado · Solo yo</option><option value="public">Público · Usuarios del constructor</option></select></label>
            <button type="button" id="reportLoadDesign" class="border rounded px-3 py-2">Cargar</button><button type="button" id="reportSaveDesign" class="border rounded px-3 py-2">Guardar</button><button type="button" id="reportDeleteDesign" class="border rounded px-3 py-2">Eliminar</button>
            <p class="w-full text-xs text-slate-500 dark:text-gray-400">Público significa compartido internamente: incluye el nombre, los filtros y sus valores, pero nunca resultados ni permisos adicionales. Solo el autor puede modificar o eliminar el original.</p><p id="reportDesignStatus" role="status" class="w-full text-xs"></p>
        </section>
        <form id="reportForm" class="space-y-4 mt-4">
            <label class="block font-bold">Modelo
                <select id="reportModel" class="block w-full sm:w-72 mt-1 rounded border p-2 bg-white dark:bg-gray-800">
                    <option value="purchase.request">Solicitudes de compra (PR)</option>
                    <option value="purchase.order">Órdenes de compra (OC)</option>
                    <option value="purchase.request.line">Líneas de solicitudes</option>
                    <option value="purchase.order.line">Líneas de órdenes</option>
                    <?php if(isset($reportCatalog['receipt.move'])): ?><option value="receipt.move">Movimientos de recepción documentada</option><?php endif; ?>
                </select>
            </label>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <section><h3 class="font-bold mb-2">Campos disponibles</h3><input id="reportFieldSearch" type="search" placeholder="Buscar campo" aria-label="Buscar campo" class="w-full rounded border p-2 bg-white dark:bg-gray-800"><div id="reportAvailable" class="mt-2 max-h-64 overflow-auto space-y-1"></div></section>
                <section><h3 class="font-bold mb-2">Columnas seleccionadas</h3><p class="text-xs text-slate-500 mb-2">Usa las flechas para cambiar el orden.</p><div id="reportSelected" class="space-y-1 max-h-72 overflow-auto"></div></section>
            </div>
            <section><div class="flex justify-between items-center"><h3 class="font-bold">Filtros (Y / O)</h3><button type="button" id="reportAddFilter" class="text-cresta-blue dark:text-sky-300 font-bold">+ Agregar filtro</button></div><p class="text-xs text-slate-500 dark:text-gray-400 mt-1">Y exige ambas condiciones; O permite alternativas. Las condiciones Y se agrupan antes de O. Para elegir varios valores de un campo, usa Igual a o Distinto de.</p><div id="reportFilters" class="space-y-2 mt-2"></div></section>
            <section><div class="flex justify-between items-center"><h3 class="font-bold">Ordenamiento</h3><button type="button" id="reportAddSort" class="text-cresta-blue dark:text-sky-300 font-bold">+ Agregar orden</button></div><div id="reportSort" class="space-y-2 mt-2"></div></section>
            <div class="flex flex-wrap gap-2 items-center"><button type="submit" class="bg-cresta-navy text-white rounded-lg px-4 py-2 font-bold">Consultar</button><button type="button" id="reportReset" class="border rounded-lg px-4 py-2">Restablecer</button><span id="reportStatus" role="status" aria-live="polite"></span></div>
        </form>
    </section>
    <section class="rounded-xl border border-slate-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
        <div class="flex flex-wrap justify-between gap-2"><h2 class="text-lg font-bold">Vista previa</h2><button type="button" id="reportExport" class="bg-emerald-700 text-white rounded px-4 py-2 font-bold">Exportar Excel completo</button></div><p id="reportCoverage" class="text-xs mt-1"></p><p id="reportWarning" class="text-xs text-amber-700 dark:text-amber-300 mt-1"></p>
        <div class="overflow-auto mt-3 max-h-[65vh]"><table class="w-full text-xs text-left whitespace-nowrap"><thead id="reportHead" class="bg-slate-100 dark:bg-gray-800 sticky top-0"></thead><tbody id="reportBody"></tbody></table></div>
        <div class="flex flex-wrap items-center gap-3 mt-4"><button type="button" id="reportPrev" disabled class="border rounded px-3 py-1 disabled:opacity-40">Anterior</button><span id="reportPage">Sin consulta</span><button type="button" id="reportNext" disabled class="border rounded px-3 py-1 disabled:opacity-40">Siguiente</button></div>
    </section>
</main>
<script id="reportCatalog" type="application/json"><?= json_encode($reportCatalog,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?></script>
<script id="reportValueLabels" type="application/json"><?= json_encode($reportLabels,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?></script>
