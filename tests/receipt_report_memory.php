<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Reports/ReportController.php';
require_once __DIR__.'/../src/Services/Reports/ReceiptProjectionReader.php';
$dir=sys_get_temp_dir().'/cresta-receipt-'.bin2hex(random_bytes(8));mkdir($dir);
try{
 $h=fopen($dir.'/'.ReceiptDashboard::FILE,'wb');fwrite($h,'{"source":"odoo_api","schema_v":2,"published_at_utc":"2026-12-08 12:00:00","rows":[');
 for($i=1;$i<=21730;$i++){
  $row=array_fill_keys(array_keys(ReceiptReportSource::FIELDS),str_repeat('texto de prueba ',20));$row['move_id']=$i;$row['date']='2026-12-07 12:00:00';$row['buyer']='Ana';$row['quantity']=$i;$row['document']='REC "'. $i .'"';$row['kind']='receipt';
  fwrite($h,($i===1?'':',').json_encode($row,JSON_THROW_ON_ERROR));
 }
 fwrite($h,'],"order_lines":{}}');fclose($h);
 $user=['role'=>'manager'];$never=fn()=>throw new LogicException();$read=fn()=>ReceiptProjectionReader::rows($dir,$user);
 $query=['model'=>'receipt.move','fields'=>['id','document','buyer','quantity','date'],'sort'=>[['field'=>'quantity','direction'=>'desc']]];
 [$status,$r]=ReportController::preview($user,json_encode($query),$never,false,$never,false,$read);
 if($status!==200||$r['result']['total']!==21730||$r['result']['rows'][0]['cells']['id']!==21730||$r['result']['rows'][0]['cells']['date']!=='2026-12-07 12:00:00')throw new RuntimeException('Preview');
 unset($r);
 [$status,$r]=ReportController::preview($user,'{"model":"receipt.move","field":"buyer"}',$never,true,$never,false,$read);
 if($status!==200||$r['result']['options'][0]['value']!=='Ana')throw new RuntimeException('Options');
 echo 'Receipt report memory OK; peak '.memory_get_peak_usage(true)."\n";
}finally{unlink($dir.'/'.ReceiptDashboard::FILE);rmdir($dir);}
