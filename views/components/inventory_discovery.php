<section class="rounded-xl border border-slate-200 dark:border-gray-700 p-4 space-y-2">
    <h4 class="font-bold text-sm">Diagnóstico de recepciones · D3.0</h4>
    <p>Solo lectura de Odoo. Consulta campos y muestras limitadas de inventario; no sincroniza ni modifica documentos. La evidencia contiene datos corporativos: compartir únicamente en el proyecto privado.</p>
    <div class="flex flex-wrap gap-2">
        <button type="button" id="inventoryDiscoveryRun" class="px-4 py-2 rounded-lg bg-cresta-navy text-white font-bold">Consultar diagnóstico</button>
        <button type="button" id="inventoryDiscoveryDownload" disabled class="px-4 py-2 rounded-lg border disabled:opacity-40">Descargar JSON</button>
    </div>
    <p id="inventoryDiscoveryStatus" role="status" aria-live="polite"></p>
    <pre id="inventoryDiscoverySummary" class="whitespace-pre-wrap break-words max-h-48 overflow-auto"></pre>
</section>
