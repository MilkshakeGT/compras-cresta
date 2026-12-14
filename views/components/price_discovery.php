<section class="rounded-xl border border-slate-200 dark:border-gray-700 p-4 space-y-2">
    <h4 class="font-bold text-sm">Diagnóstico de precios · D4.0</h4>
    <p>Solo lectura. Muestras limitadas y conteos de Odoo; no modifica documentos ni cachés. Compartir el JSON únicamente en el proyecto privado.</p>
    <button type="button" id="priceDiscoveryRun" class="px-4 py-2 rounded-lg bg-cresta-navy text-white font-bold">Consultar precios</button>
    <button type="button" id="priceReplayRun" class="px-4 py-2 rounded-lg bg-cresta-navy text-white font-bold">Evaluar P17103, P17195 y P17609</button>
    <button type="button" id="priceDiscoveryDownload" disabled class="px-4 py-2 rounded-lg border disabled:opacity-40">Descargar JSON</button>
    <p id="priceDiscoveryStatus" role="status" aria-live="polite"></p>
    <pre id="priceDiscoverySummary" class="whitespace-pre-wrap break-words"></pre>
</section>
<script src="assets/js/price_discovery.js?v=d40-replay1"></script>
