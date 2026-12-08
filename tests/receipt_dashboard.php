<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Inventory/ReceiptDashboard.php';
require_once __DIR__.'/../src/Core/ActionRouter.php';
function check(bool $v):void{if(!$v)throw new RuntimeException('Receipt dashboard assertion');}
$row=['move_id'=>1,'picking_id'=>2,'order_id'=>3,'order'=>'OC1','date'=>'2026-12-07 23:30:00','kind'=>'receipt','location_exception'=>true,'product'=>'A','supplier'=>'S','warehouse'=>'W','reconciliation'=>'matched','documentary_status'=>'complete'];
$p=['published_at_utc'=>'2026-12-08 05:30:00','rows'=>[$row,array_replace($row,['move_id'=>2,'kind'=>'return','date'=>'2026-12-08 00:01:00'])]];
$main=['spend_records'=>[['oc_odoo'=>'OC1','comprador'=>'Ana','sociedad'=>'Cresta']]];
$q=['from'=>'2026-12-07','to'=>'2026-12-07','buyer'=>'Ana','export'=>true];
$r=ReceiptDashboard::filter($p,$main,$q);check($r['total']===1&&$r['counts']['receipt']===1&&$r['rows'][0]['society']==='Cresta'&&$r['published_at']==='2026-12-07 23:30:00');
$main['spend_records'][]=['oc_odoo'=>'OC1','comprador'=>'Otro','sociedad'=>'Cresta'];check(ReceiptDashboard::filter($p,$main,$q)['total']===0);
$p['schema_v']=2;$p['rows'][0]['buyer']='Directo';$p['rows'][0]['society']='Sociedad real';
$p['rows'][]=array_replace($p['rows'][0],['move_id'=>3,'kind'=>'pending']);
$q=['from'=>'2026-12-07','to'=>'2026-12-07','buyer'=>'Directo','drill'=>'exception_done'];
$r=ReceiptDashboard::filter($p,[],$q);check($r['total']===1&&$r['base_total']===2&&$r['exceptions']===1&&$r['pending_exceptions']===1&&$r['rows'][0]['society']==='Sociedad real');
require_once __DIR__.'/../src/Services/Inventory/ReceiptOrderAttribution.php';
$a=ReceiptOrderAttribution::resolve(['follower_id'=>[1,'OC buyer'],'company_select'=>[1,'OC society'],'partner_id'=>[2,'Proveedor']],['follower_id'=>[3,'PR buyer'],'company_select'=>[4,'PR society'],'requested_by'=>[5,'Solicitante real']]);
check($a['buyer']==='PR buyer'&&$a['society']==='PR society'&&$a['supplier']==='Proveedor'&&$a['requester']==='Solicitante real');
session_start();$t=CsrfProtection::token();
check(ActionRouter::authorize(['role'=>'manager'],'receipts_query','POST',$t)===200);
check(ActionRouter::authorize(['role'=>'buyer','modules'=>['receipts']],'receipts_query','POST',$t)===403);
check(ActionRouter::authorize(['role'=>'manager'],'receipts_query','POST',null)===403);
echo "Receipt dashboard OK\n";
