<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Reports/ReportController.php';
require_once __DIR__.'/../src/Services/Reports/ReceiptProjectionReader.php';
require_once __DIR__.'/../src/Services/Inventory/SupplierReceiptSummary.php';
$dir=sys_get_temp_dir().'/cresta-receipt-'.bin2hex(random_bytes(8));mkdir($dir);
try{
 $h=fopen($dir.'/'.ReceiptDashboard::FILE,'wb');fwrite($h,'{"source":"odoo_api","schema_v":2,"published_at_utc":"2026-12-08 12:00:00","rows":[');
 for($i=1;$i<=21730;$i++){
  $row=array_fill_keys(array_keys(ReceiptReportSource::FIELDS),str_repeat('texto de prueba ',20));$row['move_id']=$i;$row['date']='2026-12-07 12:00:00';$row['buyer']='Ana';$row['quantity']=$i;$row['document']='REC "'. $i .'"';$row['kind']='receipt';
  $row=array_replace($row,['order'=>'P100','order_id'=>10,'line_id'=>20,'picking_id'=>30,'date_basis'=>'done','documentary_status'=>'complete','reconciliation'=>'matched','supplier'=>'Proveedor','order_created'=>'2026-12-01 12:00:00','order_currency'=>'GTQ','order_state'=>'purchase','society'=>'Sociedad','requester'=>'Solicitante']);
  fwrite($h,($i===1?'':',').json_encode($row,JSON_THROW_ON_ERROR));
 }
 fwrite($h,'],"order_lines":{"10":[20]}}');fclose($h);
 $user=['role'=>'manager'];$never=fn()=>throw new LogicException();$read=fn()=>ReceiptProjectionReader::rows($dir,$user);
 $query=['model'=>'receipt.move','fields'=>['id','document','buyer','quantity','date'],'sort'=>[['field'=>'quantity','direction'=>'desc']]];
 [$status,$r]=ReportController::preview($user,json_encode($query),$never,false,$never,false,$read);
 if($status!==200||$r['result']['total']!==21730||$r['result']['rows'][0]['cells']['id']!==21730||$r['result']['rows'][0]['cells']['date']!=='2026-12-07 12:00:00')throw new RuntimeException('Preview');
 unset($r);
 [$status,$r]=ReportController::preview($user,'{"model":"receipt.move","field":"buyer"}',$never,true,$never,false,$read);
 if($status!==200||$r['result']['options'][0]['value']!=='Ana')throw new RuntimeException('Options');
 unset($r);
 $scope=['provider'=>'Proveedor','buyer'=>'ALL','society'=>'ALL','requester'=>'ALL','currency'=>'GTQ','from'=>'2026-01-01','to'=>'2026-12-31'];
 $summary=SupplierReceiptSummary::stream(ReceiptProjectionReader::rows($dir,$user,true),['P200'],$scope);
 if($summary['orders']!==2||$summary['additional_orders']!==1||$summary['counts']['complete']!==1||$summary['receipt_movements']!==21730||$summary['receipt_documents']!==1)throw new RuntimeException('Supplier memory');
 unset($summary);
 $trace=ReceiptTrace::stream(ReceiptProjectionReader::rows($dir,$user,true),'order','P100');
 if($trace['total']!==21730||$trace['cycle']['state']!=='complete'||count($trace['rows'])!==100)throw new RuntimeException('Trace memory');
 unset($trace);
 $q=['from'=>'2026-01-01','to'=>'2026-12-31'];
 $dashboard=ReceiptDashboard::query($dir,$q,$user);
 if($dashboard['total']!==21730||$dashboard['counts']['receipt']!==21730||count($dashboard['rows'])!==25||!$dashboard['generation'])throw new RuntimeException('Dashboard memory');
 $generation=$dashboard['generation'];unset($dashboard);
 $dashboard=ReceiptDashboard::query($dir,$q+['export'=>true,'batch'=>1000,'offset'=>21000,'generation'=>$generation],$user);
 if(count($dashboard['rows'])!==730||$dashboard['rows'][0]['move_id']!==21001||$dashboard['rows'][729]['move_id']!==21730)throw new RuntimeException('Dashboard export');
 unset($dashboard);
 try{ReceiptDashboard::query($dir,$q+['export'=>true,'batch'=>1000,'generation'=>'different'],$user);throw new LogicException('Generation not checked');}catch(RuntimeException $expected){}
 echo 'Receipt report, supplier, trace and dashboard memory OK; peak '.memory_get_peak_usage(true)."\n";
}finally{unlink($dir.'/'.ReceiptDashboard::FILE);rmdir($dir);}
