<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Reports/ReportController.php';
require_once __DIR__.'/../src/Services/Inventory/SupplierReceiptSummary.php';
function check(bool $v):void{if(!$v)throw new RuntimeException('Receipt analytics assertion');}
$row=['move_id'=>1,'order_id'=>10,'order'=>'P100','line_id'=>20,'picking_id'=>30,'kind'=>'receipt','date_basis'=>'done','date'=>'2026-12-07 12:00:00','buyer'=>'Ana','quantity'=>2,'documentary_status'=>'complete','reconciliation'=>'matched'];
$p=['rows'=>[$row],'order_lines'=>[10=>[20]]];
$never=fn()=>throw new LogicException('Unexpected purchase read');
$read=fn()=>$p;
$q=json_encode(['model'=>'receipt.move','fields'=>['buyer','date','quantity'],'filters'=>[['field'=>'buyer','op'=>'in','value'=>['Ana']]]]);
[$status,$res]=ReportController::preview(['role'=>'manager'],$q,$never,false,$never,false,$read);
check($status===200&&$res['result']['total']===1&&$res['result']['rows'][0]['cells']['date']===$row['date']);
check(ReportController::preview(['role'=>'buyer','modules'=>['reports']],$q,$never,false,$never,false,$never)[0]===403);
check(!isset(ReportController::catalog(['role'=>'buyer'])['receipt.move']));
[$status,$res]=ReportController::preview(['role'=>'manager'],'{"model":"receipt.move","field":"kind"}',$never,true,null,false,$read);
check($status===200&&$res['result']['options'][0]['label']==='Recepción');
$s=SupplierReceiptSummary::build($p,['P100','P100','P200']);check($s['orders']===2&&$s['counts']['complete']===1&&$s['counts']['none']===1&&$s['receipt_documents']===1);
$row+=['supplier'=>'Proveedor','order_created'=>'2026-12-01 12:00:00','order_currency'=>'GTQ','order_state'=>'purchase','society'=>'Sociedad','requester'=>'Solicitante'];
$p['rows']=[$row];
$scope=['provider'=>'Proveedor','buyer'=>'ALL','society'=>'ALL','requester'=>'ALL','currency'=>'GTQ','from'=>'2026-01-01','to'=>'2026-12-31'];
$s=SupplierReceiptSummary::build($p,['P200'],$scope);check($s['orders']===2&&$s['additional_orders']===1&&$s['receipt_documents']===1);
check(SupplierReceiptSummary::build($p,['P100'],$scope)['additional_orders']===0);
check(SupplierReceiptSummary::build($p,[],$scope,['Proveedor'])['orders']===0);
check(SupplierReceiptSummary::build($p,[],array_replace($scope,['currency'=>'USD']))['orders']===0);
check(SupplierReceiptSummary::build($p,[],array_replace($scope,['hide_petty'=>true]))['orders']===0);
$scope['provider']=' proveedor ';
$s=SupplierReceiptSummary::build($p,[],$scope);check($s['additional_orders']===1&&$s['diagnostics']['matched_supplier_orders']===1);
$missing=$p;unset($missing['rows'][0]['order_created']);$s=SupplierReceiptSummary::build($missing,[],$scope);check($s['additional_orders']===0&&$s['diagnostics']['missing_metadata']===1);
echo "Receipt analytics OK\n";
