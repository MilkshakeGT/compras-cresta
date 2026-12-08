<?php
$receiptStatus=$odooConnector->getReceiptStatus();
$receiptMeta=$receiptStatus['last_success']??[];
$receiptDate=$receiptMeta['published_at_utc']??null;
$receiptDateLocal=$receiptDate?(new DateTimeImmutable($receiptDate,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Guatemala'))->format('d/m/Y H:i:s'):'Sin publicación';
$receiptState=['not_run'=>'Sin ejecutar','running'=>'En curso (o interrumpida)','ok'=>'Correcta','error'=>'Error; última publicación conservada','unavailable'=>'No disponible'][$receiptStatus['state']??'']??'No disponible';
?>
<section class="rounded-xl border border-slate-200 dark:border-gray-700 p-4 space-y-2">
    <h4 class="font-bold text-sm">Sincronización de recepciones documentadas</h4>
    <p>Histórico visible en Odoo, independiente de las fechas de compras. No representa existencias físicas ni cobertura operativa comprobada.</p>
    <p>Estado: <?= htmlspecialchars($receiptState) ?> · Última publicación (Guatemala): <?= htmlspecialchars($receiptDateLocal) ?></p>
    <?php if(isset($receiptStatus['phase'])): ?><p>Última fase registrada: <?= htmlspecialchars($receiptStatus['phase']) ?><?= isset($receiptStatus['elapsed_seconds'])?' · '.htmlspecialchars((string)$receiptStatus['elapsed_seconds']).' s':'' ?></p><?php endif; ?>
    <?php if(isset($receiptStatus['code'])): ?><p role="alert">Diagnóstico: <?= htmlspecialchars($receiptStatus['code'].' · '.($receiptStatus['phase']??'')) ?></p><?php endif; ?>
    <?php if(!empty($receiptMeta['dashboard_error'])): ?><p role="alert">La proyección del módulo no se actualizó. Reintenta la sincronización.</p><?php endif; ?>
    <?php if($receiptMeta): ?>
    <p>Modo: <?= ($receiptMeta['mode']??'')==='historical'?'Histórico':'Incremental' ?></p>
    <div class="overflow-auto"><table class="w-full text-left"><thead><tr><th>Modelo</th><th>Total</th><th>Leídos</th><th>Retirados</th></tr></thead><tbody>
    <?php foreach(($receiptMeta['counts']??[]) as $model=>$count): ?>
        <tr><td><?= htmlspecialchars($model) ?></td><td><?= (int)$count['total'] ?></td><td><?= (int)$count['fetched'] ?></td><td><?= (int)$count['removed'] ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
    <?php if(isset($receiptMeta['normalization'])): ?>
    <h5 class="font-bold">Normalización documental · diagnóstico</h5>
    <p>No constituye un indicador de cumplimiento. Solo líneas vinculadas a movimientos recuperados.</p>
    <?php foreach(['events'=>'Movimientos','reconciliation'=>'Conciliación por línea','documentary_status'=>'Estado documental por línea'] as $key=>$label): ?>
    <p><strong><?= htmlspecialchars($label) ?>:</strong>
    <?php foreach(($receiptMeta['normalization'][$key]??[]) as $name=>$count): ?>
    <?= htmlspecialchars(['receipt'=>'Recepción','return'=>'Devolución','pending'=>'Pendiente','cancelled'=>'Cancelado','internal'=>'Interno','scrap'=>'Desecho','unresolved'=>'Sin resolver','matched'=>'Coincide','difference'=>'Diferencia','undetermined'=>'Indeterminado','none'=>'Sin recepción neta','partial'=>'Parcial','complete'=>'Completo','above_ordered'=>'Superior a lo ordenado'][$name]??$name) ?>: <?= (int)$count ?> ·
    <?php endforeach; ?></p>
    <?php endforeach; ?>
    <?php endif; ?>
    <form method="POST" action="?module=config" class="flex flex-wrap gap-2">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(CsrfProtection::token(),ENT_QUOTES,'UTF-8') ?>">
        <button name="action" value="sync_receipts" class="px-4 py-2 rounded-lg bg-cresta-navy text-white font-bold">Sincronizar recepciones</button>
        <button name="action" value="rebuild_receipts" onclick="return confirm('¿Reconstruir el histórico de recepciones? La última publicación válida se conservará ante fallos.')" class="px-4 py-2 rounded-lg border">Reconstruir histórico</button>
    </form>
</section>
