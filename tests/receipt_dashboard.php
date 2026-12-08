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
session_start();$t=CsrfProtection::token();
check(ActionRouter::authorize(['role'=>'manager'],'receipts_query','POST',$t)===200);
check(ActionRouter::authorize(['role'=>'buyer','modules'=>['receipts']],'receipts_query','POST',$t)===403);
check(ActionRouter::authorize(['role'=>'manager'],'receipts_query','POST',null)===403);
echo "Receipt dashboard OK\n";
