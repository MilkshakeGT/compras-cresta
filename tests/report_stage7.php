<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Reports/ReportDesignStore.php';
require_once __DIR__.'/../src/Services/Reports/ReportController.php';
function check(bool $ok):void{if(!$ok)throw new RuntimeException('Stage 7 assertion');}
function row(string $m,array $v):array{return array_replace(array_fill_keys(RelationalSnapshot::MODELS[$m],false),$v);}
$pr='purchase.request';$po='purchase.order';$ol='purchase.order.line';$pl='purchase.request.line';
$s=['source'=>'odoo_api','schema_v'=>1,'coverage'=>[],'models'=>[
$pr=>[row($pr,['id'=>1,'name'=>'PR1']),row($pr,['id'=>2,'name'=>'PR2'])],
$po=>[row($po,['id'=>3,'name'=>'OC1','request_id'=>[2,'PR2'],'partner_id'=>[10,'Visible']]),row($po,['id'=>4,'name'=>'OC2','partner_id'=>[11,'Oculto']])],
$pl=>[row($pl,['id'=>7,'request_id'=>[1,'PR1']]),row($pl,['id'=>8,'request_id'=>[2,'PR2']])], $ol=>[row($ol,['id'=>5,'order_id'=>[3,'OC1']]),row($ol,['id'=>6,'order_id'=>[4,'OC2']])]]];
$main=['records'=>[['id'=>'PR1','comprador'=>'A'],['id'=>'PR2','comprador'=>'B']],'spend_records'=>[['oc_odoo'=>'OC1','comprador'=>'A'],['oc_odoo'=>'OC2','comprador'=>'B']]];
$u=['role'=>'buyer','modules'=>['reports'],'username'=>'a','odoo_buyers'=>['A']];
$q=new ReportQuery($s,$u,$main);
$r=$q->execute(['model'=>$ol,'fields'=>['id','order_id.request_id.name'],'filters'=>[['field'=>'id','op'=>'eq','value'=>5],['field'=>'id','op'=>'eq','value'=>6,'join'=>'or']]],true);
check($r['total']===1&&$r['rows'][0]['id']===5&&$r['rows'][0]['cells']['order_id.request_id.name']===null);
check($q->options($po,'partner_id')['options']===[['value'=>10,'label'=>'Visible']]);
$manager=new ReportQuery($s,['role'=>'manager']);check($manager->execute(['model'=>$po,'fields'=>['id'],'limit'=>1],true)['total']===2);
$m=new ReportQuery($s,['role'=>'manager'],$main);
foreach ([$pr,$po,$pl,$ol] as $model) {
    check(ReportController::catalog()[$model]['buyer']==='text');
    $r=$m->execute(['model'=>$model,'fields'=>['buyer'],'filters'=>[['field'=>'buyer','op'=>'in','value'=>['A']]]],true);
    check($r['total']===1&&$r['rows'][0]['cells']['buyer']==='A');
    check($q->options($model,'buyer')['options']===[['value'=>'A','label'=>'A']]);
}
check($q->execute(['model'=>$ol,'fields'=>['buyer','order_id.buyer','order_id.request_id.buyer']])['rows'][0]['cells']===['buyer'=>'A','order_id.buyer'=>'A','order_id.request_id.buyer'=>null]);
check($m->execute(['model'=>$ol,'fields'=>['buyer','order_id.request_id.buyer']])['rows'][0]['cells']===['buyer'=>'A','order_id.request_id.buyer'=>'B']);
$r=$m->execute(['model'=>$po,'fields'=>['buyer'],'sort'=>[['field'=>'buyer','direction'=>'desc']]]);
check($r['rows'][0]['cells']['buyer']==='B');
[$status,$response]=ReportController::preview(['role'=>'manager'],'{"model":"purchase.order","fields":["buyer"]}',fn()=>$s,false,fn()=>$main,true);
check($status===200&&$response['result']['rows'][0]['cells']['buyer']==='A');
[$status,$response]=ReportController::preview(['role'=>'manager'],'{"model":"purchase.order","field":"buyer"}',fn()=>$s,true,fn()=>$main);
check($status===200&&count($response['result']['options'])===2);
$main['spend_records'][]=['oc_odoo'=>'OC1','comprador'=>'B'];check((new ReportQuery($s,$u,$main))->execute(['model'=>$po,'fields'=>['id']])['total']===0);
$ambiguous=new ReportQuery($s,['role'=>'manager'],$main);
check($ambiguous->execute(['model'=>$po,'fields'=>['buyer']])['rows'][0]['cells']['buyer']===null);
$dir=sys_get_temp_dir().'/cresta-design-'.bin2hex(random_bytes(8));mkdir($dir);
try{
$store=new ReportDesignStore($dir);$body=['op'=>'save','name'=>'Test','query'=>['model'=>$po,'fields'=>['id'],'filters'=>[],'sort'=>[]]];
$r=$store->handle($u,$body);check(count($r['items'])===1);$id=$r['id'];
$other=array_replace($u,['username'=>'b']);check($store->handle($other,['op'=>'list'])['items']===[]);
try{$store->handle($other,['op'=>'delete','id'=>$id]);throw new LogicException('Cross-account delete');}catch(InvalidArgumentException){}
$body['id']=$id;$body['visibility']='public';$r=$store->handle($u,$body);
check($r['items'][0]['editable']===true&&$r['items'][0]['visibility']==='public');
$shared=$store->handle($other,['op'=>'list'])['items'];
check(count($shared)===1&&$shared[0]['id']===$id&&$shared[0]['editable']===false);
try{$store->handle($other,$body);throw new LogicException('Cross-account update');}catch(InvalidArgumentException){}
try{$store->handle($other,['op'=>'delete','id'=>$id]);throw new LogicException('Cross-account public delete');}catch(InvalidArgumentException){}
$managerUser=['role'=>'manager','username'=>'manager'];
check(count($store->handle($managerUser,['op'=>'list'])['items'])===1);
$copy=$body;unset($copy['id']);$copy['visibility']='private';
$r=$store->handle($other,$copy);check($r['id']!==$id&&count($r['items'])===2);
$body['visibility']='private';$store->handle($u,$body);
check(count($store->handle($other,['op'=>'list'])['items'])===1);
check($store->handle($managerUser,['op'=>'list'])['items']===[]);
check($store->handle($u,['op'=>'delete','id'=>$id])['items']===[]);
}finally{foreach(glob($dir.'/*') as $file)unlink($file);rmdir($dir);}
echo "Stage 7 OK\n";
