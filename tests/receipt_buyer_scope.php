<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Reports/ReportController.php';
require_once __DIR__.'/../src/Services/Reports/ReceiptProjectionReader.php';
require_once __DIR__.'/../src/Services/Reports/ReportDesignStore.php';
function check(bool $v):void{if(!$v)throw new RuntimeException('Receipt buyer scope assertion');}
$dir=sys_get_temp_dir().'/cresta-scope-'.bin2hex(random_bytes(8));mkdir($dir);
try{
 $a=['move_id'=>1,'order_id'=>10,'line_id'=>20,'picking_id'=>30,'document'=>'REC1','order'=>'P100','buyer'=>'Ana','attribution_source'=>'odoo_linked_order','date'=>'2026-12-07 12:00:00','kind'=>'receipt','location_exception'=>false,'supplier'=>'Visible','documentary_status'=>'complete','reconciliation'=>'matched'];
 $b=array_replace($a,['move_id'=>2,'order_id'=>11,'line_id'=>21,'buyer'=>'Otro','supplier'=>'Oculto']);
 $c=array_replace($a,['move_id'=>3,'attribution_source'=>'missing_request']);
 $p=['source'=>'odoo_api','schema_v'=>2,'published_at_utc'=>'2026-12-08 12:00:00','rows'=>[$a,$b,$c],'order_lines'=>[10=>[20],11=>[21]]];
 file_put_contents($dir.'/'.ReceiptDashboard::FILE,json_encode($p));
 $u=['role'=>'buyer','username'=>'ana','modules'=>['reports','receipts'],'odoo_buyers'=>['Ana']];
 $q=['from'=>'2026-01-01','to'=>'2026-12-31'];
 $d=ReceiptDashboard::query($dir,$q,$u);check($d['total']===1&&$d['options']['supplier']===['Visible']);
 check(ReceiptDashboard::query($dir,$q+['export'=>true],$u)['total']===1);
 check(ReceiptDashboard::query($dir,$q,array_replace($u,['odoo_buyers'=>[]]))['total']===0);
 $g=ReceiptProjectionReader::rows($dir,$u,true);check(count(iterator_to_array($g,false))===1&&array_keys($g->getReturn()['order_lines'])===[10]);
 $trace=ReceiptTrace::stream(ReceiptProjectionReader::rows($dir,$u),'picking','30');check($trace['total']===1);
 $never=fn()=>throw new LogicException('Unexpected purchase read');
 $read=fn()=>ReceiptProjectionReader::rows($dir,$u);
 $query=['model'=>'receipt.move','fields'=>['id','supplier'],'filters'=>[],'sort'=>[]];
 foreach([false,true] as $export){[$status,$res]=ReportController::preview($u,json_encode($query),$never,false,$never,$export,$read);check($status===200&&$res['result']['total']===1);}
 [$status,$res]=ReportController::preview($u,'{"model":"receipt.move","field":"supplier"}',$never,true,$never,false,$read);check($status===200&&$res['result']['options']===[['value'=>'Visible','label'=>'Visible']]);
 $store=new ReportDesignStore($dir);
 $store->handle(['role'=>'manager','username'=>'m'],['op'=>'save','name'=>'Recepciones','visibility'=>'public','query'=>$query]);
 check(count($store->handle($u,['op'=>'list'])['items'])===1);
 check($store->handle(array_replace($u,['modules'=>['reports']]),['op'=>'list'])['items']===[]);
 check(ReportController::preview(array_replace($u,['modules'=>['reports']]),json_encode($query),$never,false,$never,false,$never)[0]===403);
}finally{foreach(glob($dir.'/*') as $file)unlink($file);rmdir($dir);}
echo "Receipt buyer scope OK\n";
