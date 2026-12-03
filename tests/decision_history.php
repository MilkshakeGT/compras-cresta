<?php
declare(strict_types=1);
require __DIR__.'/../src/Services/OdooDecisionHistory.php';
$event=fn($id,$actor,$old,$new)=>['id'=>$id,'date'=>'2026-11-06','actor'=>['id'=>$actor,'name'=>'User '.$actor],'old'=>$old,'new'=>$new];
$a=$event(1,209,'Para aprobar 1','PARA APROBAR 2');
$b=$event(2,16,'PARA APROBAR 2','Orden de compra');
$doc=['assigned_to'=>[209,'User 209'],'state'=>'cancel','autorizador_2'=>false];
$cases=[
['purchase.order',[$event(1,209,'Para aprobar 1','Orden de compra')],1,0],
['purchase.order',[$a,$b],2,0],
['purchase.order',[$event(1,209,'Para aprobar 1','Cancelado')],0,1],
['purchase.order',[$a,$event(2,16,'PARA APROBAR 2','Cancelado')],1,1],
['purchase.order',[$a,$b,$event(3,217,'Orden de compra','Cancelado')],2,0],
['purchase.order',[$event(1,217,'Para aprobar 1','Cancelado')],0,0],
['purchase.request',[$event(1,209,'Para ser aprobado','Aprobado'),$event(2,229,'Aprobado','Rechazado')],1,0],
['purchase.request',[$event(1,209,'Para ser aprobado','Rechazado')],0,1],
];
foreach($cases as $i=>[$model,$events,$approved,$rejected]){
 $r=OdooDecisionHistory::classify($model,$doc,$events,16);
 $counts=array_count_values(array_column($r['decisions'],'outcome'));
 if(($counts['approved']??0)!==$approved||($counts['rejected']??0)!==$rejected||$r['unknown']!==0) throw new RuntimeException('Case '.($i+1));
 if($i===3&&($r['decisions'][1]['user_id']??0)!==16) throw new RuntimeException('Wrong level 2 actor');
}
$r=OdooDecisionHistory::classify('purchase.order',$doc,[$a,$event(2,16,'PARA APROBAR 2','Cancelado')],0);
if($r['unknown']!==1||$r['operational']!==0) throw new RuntimeException('Unconfigured level 2');
echo "9 decision classification cases passed\n";

$r=OdooDecisionHistory::classify('purchase.order',$doc,[$event(1,217,'Para aprobar 1','Orden de compra')],16);
if($r['unknown']!==1||count($r['decisions'])!==0||$r['exceptions'][0]['reason']!=='third_party_approval'||$r['exceptions'][0]['expected_id']!==209||$r['exceptions'][0]['actor_id']!==217) throw new RuntimeException('Third party approval');
$e=$event(1,217,'Para aprobar 1','Orden de compra');$e['actor']=null;
$r=OdooDecisionHistory::classify('purchase.order',$doc,[$e],16);
if($r['exceptions'][0]['reason']!=='unknown_actor') throw new RuntimeException('Unknown actor');
$r=OdooDecisionHistory::classify('purchase.request',['state'=>'draft'],[],16);
if($r['unknown']!==0||$r['exceptions']!==[]) throw new RuntimeException('Draft without events');
echo "Exception classification tests passed\n";

$first=OdooDecisionHistory::classify('purchase.order',$doc,[$event(1,217,'Para aprobar 1','Orden de compra')],16,'Configured approver');
$second=OdooDecisionHistory::classify('purchase.order',$doc,[$a,$event(2,217,'PARA APROBAR 2','Orden de compra')],16,'Configured approver');
if($first['exceptions'][0]['level']!==1||$first['exceptions'][0]['expected_name']!=='User 209'||$first['exceptions'][0]['expected_id']!==209) throw new RuntimeException('First level metadata');
if($second['exceptions'][0]['level']!==2||$second['exceptions'][0]['expected_name']!=='Configured approver'||$second['exceptions'][0]['expected_id']!==16||count($second['decisions'])!==1) throw new RuntimeException('Second level metadata');
$missing=OdooDecisionHistory::classify('purchase.order',$doc,[],16,'Configured approver');
if($missing['exceptions'][0]['level']!==null||$missing['exceptions'][0]['expected_id']!==null) throw new RuntimeException('Unknown level metadata');
echo "Exception level metadata tests passed\n";
