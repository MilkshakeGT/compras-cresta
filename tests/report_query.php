<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Reports/ReportQuery.php';
function check(bool $ok): void { if (!$ok) throw new RuntimeException('ReportQuery assertion failed'); }
function reject(callable $fn): void {
    try { $fn(); } catch (InvalidArgumentException|DomainException|RuntimeException $e) { return; }
    throw new LogicException('Expected rejection');
}
function row(string $model,array $values): array {
    return array_replace(array_fill_keys(RelationalSnapshot::MODELS[$model],false),$values);
}
$pr='purchase.request';$po='purchase.order';$pl='purchase.request.line';$ol='purchase.order.line';
$snapshot=['source'=>'odoo_api','schema_v'=>1,'coverage'=>['utc_from'=>'2026-01-01 00:00:00','utc_to'=>'2026-12-31 23:59:59'],'models'=>[
    $pr=>[row($pr,['id'=>1,'name'=>'PR1','line_ids'=>[10]])],
    $po=>[row($po,['id'=>2,'name'=>'OC2','request_id'=>[1,'PR1'],'partner_id'=>[5,'Proveedor'],'amount_total'=>300,'order_line'=>[20,21]]),row($po,['id'=>3,'name'=>'OC3','request_id'=>[99,'Fuera de ventana'],'amount_total'=>100,'order_line'=>[22]])],
    $pl=>[row($pl,['id'=>10,'request_id'=>[1,'PR1'],'purchase_lines'=>[20,21]])],
    $ol=>[row($ol,['id'=>20,'order_id'=>[2,'OC2'],'name'=>'Pieza','price_total'=>100,'qty_received'=>0,'purchase_request_lines'=>[10]]),row($ol,['id'=>21,'order_id'=>[2,'OC2'],'name'=>'Pieza','price_total'=>200,'qty_received'=>2,'purchase_request_lines'=>[10]]),row($ol,['id'=>22,'order_id'=>[3,'OC3'],'price_total'=>100])],
]];
$manager=['role'=>'manager'];
$q=new ReportQuery($snapshot,$manager);
$r=$q->execute(['model'=>$po,'fields'=>['name','amount_total','request_id.name']]);
check($r['total']===2 && array_sum(array_column(array_column($r['rows'],'cells'),'amount_total'))===400);
check($r['rows'][1]['cells']['request_id.name']===null && $r['unresolved_values']===1);
$r=$q->execute(['model'=>$ol,'fields'=>['id','order_id.name','order_id.request_id.name','price_total','qty_received'],'filters'=>[['field'=>'order_id.partner_id','op'=>'eq','value'=>5]],'sort'=>[['field'=>'price_total','direction'=>'desc']]]);
check($r['total']===2 && $r['rows'][0]['id']===21 && $r['rows'][1]['cells']['qty_received']===0);
check(array_sum(array_column(array_column($r['rows'],'cells'),'price_total'))===300);
$r=$q->execute(['model'=>$ol,'fields'=>['id'],'limit'=>1,'offset'=>1]);
check($r['total']===3 && $r['has_more'] && $r['rows'][0]['id']===21);
$r=$q->execute(['model'=>$ol,'fields'=>['id'],'filters'=>[['field'=>'name','op'=>'contains','value'=>'PIEZA']]]);
check($r['total']===2);
reject(fn()=>new ReportQuery($snapshot,['role'=>'buyer']));
reject(fn()=>new ReportQuery($snapshot,['role'=>'manager','active'=>false]));
$stale=$snapshot;$stale['coverage']['stale']=true;
reject(fn()=>new ReportQuery($stale,$manager));
reject(fn()=>$q->execute(['model'=>$po,'fields'=>['order_line.price_total']]));
reject(fn()=>$q->execute(['model'=>$po,'fields'=>['password']]));
reject(fn()=>$q->execute(['model'=>$po,'fields'=>['id','id']]));
reject(fn()=>$q->execute(['model'=>$po,'fields'=>['id'],'filters'=>[['field'=>'amount_total','op'=>'eq','value'=>'300']]]));
reject(fn()=>$q->execute(['model'=>'stock.move','fields'=>['id']]));
$r=$q->execute(['model'=>$ol,'fields'=>['id','price_total'],'sort'=>[['field'=>'price_total','direction'=>'desc']],'limit'=>1,'offset'=>1]);
check($r['total']===3 && $r['rows'][0]['id']===20 && $r['rows'][0]['cells']['price_total']===100);
$lean=RelationalSnapshot::validate($snapshot);
check(count($lean->referencing($ol,'purchase_request_lines',10))===2);
$r=$q->execute(['model'=>$ol,'fields'=>['id'],'filters'=>[['field'=>'id','op'=>'in','value'=>[20,22]],['field'=>'id','op'=>'eq','value'=>21,'join'=>'or']]]);
check($r['total']===3);
$r=$q->execute(['model'=>$ol,'fields'=>['id'],'filters'=>[['field'=>'id','op'=>'in','value'=>[20,21]],['field'=>'id','op'=>'not_in','value'=>[20],'join'=>'and'],['field'=>'id','op'=>'eq','value'=>22,'join'=>'or']]]);
check(array_column($r['rows'],'id')===[21,22]);
$r=$q->execute(['model'=>$ol,'fields'=>['id'],'filters'=>[['field'=>'id','op'=>'eq','value'=>20],['field'=>'id','op'=>'eq','value'=>21,'join'=>'or'],['field'=>'id','op'=>'eq','value'=>22,'join'=>'and']]]);
check(array_column($r['rows'],'id')===[20]);
reject(fn()=>$q->execute(['model'=>$ol,'fields'=>['id'],'filters'=>[['field'=>'id','op'=>'in','value'=>[]]]]));
reject(fn()=>$q->execute(['model'=>$ol,'fields'=>['id'],'filters'=>[['field'=>'id','op'=>'eq','value'=>20,'join'=>'xor']]]));
check($q->options($ol,'order_id.partner_id','Proveedor')['options']===[['value'=>5,'label'=>'Proveedor']]);
check($q->options($ol,'order_id.partner_id','NO EXISTE')['options']===[]);
check(ReportValueLabels::label(QueryFieldCatalog::resolve($po,'state'),'approval_2')==='Para aprobar 2');
check(ReportValueLabels::label(QueryFieldCatalog::resolve($po,'request_id.state'),'approved')==='Aprobado');
$dates=$snapshot;
$dates['models'][$pr][0]['create_date']='2027-01-01 03:00:00';
$dates['models'][$po][0]['create_date']='2026-12-08 05:30:00';
$dates['models'][$po][1]['create_date']='2026-12-08 16:30:00';
$dq=new ReportQuery($dates,$manager);
$zone=ReportDateTime::ZONE;
$r=$dq->execute(['model'=>$po,'fields'=>['id','create_date','request_id.create_date'],'timezone'=>$zone,'sort'=>[['field'=>'create_date','direction'=>'asc']]]);
check($r['rows'][0]['cells']['create_date']==='2026-12-07 23:30:00');
check($r['rows'][0]['cells']['request_id.create_date']==='2026-12-31 21:00:00');
check($r['rows'][1]['cells']['create_date']==='2026-12-08 10:30:00');
check($r['rows'][1]['cells']['request_id.create_date']===null);
check($r['coverage']['local_from']==='2025-12-31 18:00:00');
check($r['coverage']['local_to']==='2026-12-31 17:59:59');
foreach (['eq'=>'2026-12-07 23:30:00','in'=>['2026-12-07 23:30:00'],'lt'=>'2026-12-08 00:00:00','not_in'=>['2026-12-08 10:30:00']] as $op=>$value) {
    $r=$dq->execute(['model'=>$po,'fields'=>['id'],'timezone'=>$zone,'filters'=>[['field'=>'create_date','op'=>$op,'value'=>$value]]]);
    check(array_column($r['rows'],'id')===[2]);
}
check($dq->options($po,'create_date','2026-12-07',$zone)['options']===[['value'=>'2026-12-07 23:30:00','label'=>'2026-12-07 23:30:00']]);
check($dq->options($ol,'order_id.request_id.create_date','2026-12-31',$zone)['options']===[['value'=>'2026-12-31 21:00:00','label'=>'2026-12-31 21:00:00']]);
check($dq->execute(['model'=>$po,'fields'=>['create_date']])['rows'][0]['cells']['create_date']==='2026-12-08 05:30:00');
check(ReportDateTime::toUtc('2026-12-31 21:00:00')==='2027-01-01 03:00:00');
reject(fn()=>ReportDateTime::toUtc('2026-02-30 12:00:00'));
reject(fn()=>$dq->execute(['model'=>$po,'fields'=>['id'],'timezone'=>'invalid']));
echo "ReportQuery OK\n";
