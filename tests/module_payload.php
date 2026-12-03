<?php
declare(strict_types=1);
require __DIR__.'/../src/Core/ModulePayload.php';
$dir=sys_get_temp_dir();
$processor=new DataProcessor($dir.'/unused.xlsx',$dir.'/cresta-test-cache.json');
$builder=new ModulePayload($processor);
$main=['cutoff_date'=>'2026-01-01','filters'=>[],'records'=>[['id'=>'A','comprador'=>'Buyer A'],['id'=>'B','comprador'=>'Buyer B']],'oc_records'=>[],'spend_records'=>[['comprador'=>'Buyer A'],['comprador'=>'Buyer B']],'oc_stats'=>[],'team_avg_by_month'=>[]];
$manager=['role'=>'manager'];
$buyer=['role'=>'buyer','modules'=>['cycle','spend'],'odoo_buyers'=>['Buyer A']];
function verify(bool $ok,string $label):void {if(!$ok) throw new RuntimeException($label);}
$cycle=$builder->build($main,$buyer,'cycle');
verify(array_column($cycle['records'],'id')===['A'],'cycle scope');
verify(!isset($cycle['spend_records']),'cycle isolation');
verify(array_column($cycle['oc_decisions'],'comprador')===['Buyer A'],'OC decision scope');
$spend=$builder->build($main,$buyer,'spend');
verify(array_column($spend['spend_records'],'comprador')===['Buyer A'],'spend scope');
verify(!isset($spend['records']),'spend isolation');
verify($builder->build($main,$manager,'config')===[],'config isolation');
verify($builder->build($main,$buyer,null)===[],'portal isolation');
verify(count($builder->build($main,$manager,'supplier')['spend_records'])===2,'manager scope');
try {$builder->build($main,$buyer,'supplier');throw new RuntimeException('permission bypass');}catch(DomainException $e){}
echo "8 payload integration cases passed\n";
