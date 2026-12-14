<main id="alertsApp" class="max-w-7xl mx-auto w-full p-4 space-y-4">
<h2 class="text-xl font-bold text-cresta-navy dark:text-white">Alertas preventivas de precios</h2>
<p class="text-sm">Evidencia al momento de detección. Una desviación no demuestra una irregularidad ni una pérdida efectiva.</p>
<p id="alertMessage" role="status" class="text-sm"></p>
<div id="alertKpis" class="grid grid-cols-2 md:grid-cols-4 gap-3"></div>
<div id="alertImpact" class="text-sm"></div>
<div id="alertFilters" class="grid grid-cols-2 md:grid-cols-3 gap-2"></div>
<div class="flex gap-2"><button id="alertExcel" class="bg-cresta-navy text-white rounded px-3 py-2">Excel</button><button id="alertPdf" class="bg-cresta-red text-white rounded px-3 py-2">PDF</button></div>
<div class="overflow-x-auto bg-white dark:bg-gray-900 rounded-lg"><table class="w-full text-sm text-left"><thead><tr class="border-b"><th>OC / producto</th><th>Proveedor / comprador</th><th>Precio neto</th><th>Promedio / mejor</th><th>Severidad</th><th>Estado</th><th>Detalle</th></tr></thead><tbody id="alertRows"></tbody></table></div>
<dialog id="alertDetail" class="w-11/12 max-w-4xl max-h-[85vh] overflow-auto rounded-xl p-5 dark:bg-gray-900 dark:text-white"><button id="alertClose" class="float-right" aria-label="Cerrar">✕</button><h3 class="font-bold text-lg">Evidencia y gestión</h3><div id="alertEvidence" class="space-y-3 text-sm"></div><form id="alertReview" class="space-y-2 mt-4"><label class="block">Estado <select id="alertState" class="border rounded dark:bg-gray-800"></select></label><label class="block">Justificación / nota<textarea id="alertNote" required maxlength="1000" class="block w-full border rounded dark:bg-gray-800"></textarea></label><button class="bg-cresta-navy text-white px-3 py-2 rounded">Guardar revisión</button><p id="alertReviewMessage" role="status"></p></form></dialog>
<details class="border rounded-lg p-4 bg-white dark:bg-gray-900">
<summary class="font-bold cursor-pointer text-cresta-navy dark:text-white text-lg">Auditoría retrospectiva mensual</summary>
<p class="text-sm my-2">OC aprobadas actualmente, por mes de creación en Guatemala. Reconstrucción con datos actuales, no revisiones originales. Sin notificaciones.</p>
<form id="monthlyAuditForm" class="grid grid-cols-2 md:grid-cols-4 gap-2">
<label>Mes <input type="month" id="auditMonth" required class="block border rounded w-full dark:bg-gray-800"></label>
<label>Comprador <input id="auditBuyer" list="auditBuyerOptions" autocomplete="off" placeholder="Buscar comprador" maxlength="100" class="block border rounded w-full dark:bg-gray-800"><datalist id="auditBuyerOptions"></datalist></label>
<label>Proveedor <input id="auditSupplier" list="auditSupplierOptions" autocomplete="off" placeholder="Buscar proveedor" maxlength="100" class="block border rounded w-full dark:bg-gray-800"><datalist id="auditSupplierOptions"></datalist></label>
<label>Sociedad <input id="auditCompany" list="auditCompanyOptions" autocomplete="off" placeholder="Buscar sociedad" maxlength="100" class="block border rounded w-full dark:bg-gray-800"><datalist id="auditCompanyOptions"></datalist></label>
<button class="bg-cresta-navy text-white rounded p-2">Ejecutar</button><button type="button" id="auditStop" disabled class="border rounded p-2">Detener</button><button type="button" id="auditResume" disabled class="border rounded p-2">Continuar</button>
</form>
<p id="auditStatus" role="status" class="my-2"></p>
<button id="auditXlsx" disabled class="border rounded p-2">Excel</button> <button id="auditPdf" disabled class="border rounded p-2">PDF</button>
<div id="auditResults" class="space-y-3 mt-4"></div>
</details>
</main>
