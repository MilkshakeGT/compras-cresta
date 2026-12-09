<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Inventory/ReceiptTrace.php';
require_once __DIR__.'/../src/Core/ActionRouter.php';
function check(bool $v):void{if(!$v)throw new RuntimeException('Receipt trace assertion');}
$row=['picking_id'=>1,'move_id'=>2,'document'=>'SUMI/IN/0001','order'=>'P100','order_id'=>10,'product'=>'Producto A','supplier'=>'Proveedor X'];
$p=['rows'=>[$row,array_replace($row,['move_id'=>3]),array_replace($row,['picking_id'=>4,'move_id'=>5,'document'=>'SUMI/IN/0002'])]];
$r=ReceiptTrace::find($p,'search','sumi/in/0001');check($r['total']===2&&count($r['exact'])===1);
$r=ReceiptTrace::find($p,'order','P100');check($r['total']===3&&$r['documents']===2);
check(ReceiptTrace::find($p,'picking','4')['total']===1);
check(ReceiptTrace::find($p,'move','3')['total']===1);
$d=ReceiptTrace::find($p,'documents','Producto A');check($d['total']===2&&$d['rows'][0]['orders']===['P100']);
check(ReceiptTrace::find($p,'documents','SUMI/IN/0001')['total']===1);
$d=ReceiptTrace::find($p,'documents','P100');check($d['total']===2&&count($d['linked_orders'])===1&&$d['linked_orders'][0]['doc_id']==='P100'&&$d['linked_orders'][0]['fecha']==='');
$p['rows'][0]['requester']='Solicitante A';$p['rows'][1]['requester']='Solicitante B';
$d=ReceiptTrace::find($p,'documents','Solicitante A');check($d['total']===1&&$d['rows'][0]['solicitante']==='Solicitante A / Solicitante B');
try{ReceiptTrace::load('/not-a-directory',['role'=>'buyer']);throw new LogicException();}catch(DomainException){}
check(ActionRouter::authorize(['role'=>'buyer','modules'=>['receipts']],'receipt_trace','GET')===200);
check(ActionRouter::authorize(['role'=>'manager'],'receipt_trace','GET')===200);
$row=['order_id'=>10,'order'=>'P100','line_id'=>1,'kind'=>'receipt','date_basis'=>'done','date'=>'2026-12-07 12:00:00','documentary_status'=>'complete','reconciliation'=>'matched'];
$c=ReceiptCycle::summarize([$row],[1]);check($c['state']==='complete'&&$c['completion_date']===$row['date']);
check(ReceiptCycle::summarize([$row],[1,2])['state']==='indeterminate');
check(ReceiptCycle::summarize([$row],null)['state']==='indeterminate');
check(ReceiptCycle::summarize([array_replace($row,['documentary_status'=>'partial'])],[1])['state']==='partial');
check(ReceiptCycle::summarize([$row,array_replace($row,['kind'=>'return'])],[1])['completion_date']===null);
check(ReceiptCycle::summarize([array_replace($row,['reconciliation'=>'difference'])],[1])['state']==='indeterminate');
check(ReceiptCycle::summarize([],null)['state']==='none');
echo "Receipt trace OK\n";
