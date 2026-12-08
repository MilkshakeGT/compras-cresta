<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Inventory/ReceiptOrderDetail.php';
function check(bool $v):void{if(!$v)throw new RuntimeException('Order detail assertion');}
$read=static function($model,$domain,$fields,$limit){
 return match($model){
 'purchase.order'=>[['id'=>10,'name'=>'P100','request_id'=>[20,'PR1'],'currency_id'=>[1,'USD'],'partner_id'=>[2,'Proveedor'],'create_date'=>'2026-12-08 05:30:00','state'=>'purchase']],
 'purchase.request'=>[['id'=>20,'requested_by'=>[3,'Solicitante'],'follower_id'=>[4,'Comprador'],'company_select'=>[5,'Sociedad']]],
 'purchase.order.line'=>[['id'=>30,'order_id'=>[10,'P100'],'name'=>'Producto','product_qty'=>2,'price_unit'=>10,'price_total'=>22]],
 default=>throw new LogicException()};
};
$d=ReceiptOrderDetail::read('P100',['role'=>'manager'],$read);
check($d['found']);
check($d['meta']['fecha']==='2026-12-07');
check($d['meta']['solicitado_por']==='Solicitante');
check($d['detail']['lineas'][0]['total']===22.0);
check($d['detail']['divisa']==='USD');
check($d['meta']['comprador']==='Comprador'&&$d['meta']['sociedad']==='Sociedad');
$collected=ReceiptOrderAttribution::collect([['id'=>10,'request_id'=>[20,'PR1'],'follower_id'=>false,'user_id'=>false,'company_select'=>false,'company_id'=>[5,'Sociedad'],'partner_id'=>[2,'Proveedor']]],static function($model,$domain,$fields){
    check($model==='purchase.request'&&in_array('requested_by',$fields,true));
    return [['id'=>20,'requested_by'=>[3,'Solicitante'],'follower_id'=>[4,'Comprador'],'company_select'=>[5,'Sociedad']]];
});
check($collected[10]['requester']==='Solicitante');
try{ReceiptOrderDetail::read('P100',['role'=>'buyer'],fn()=>throw new LogicException());throw new LogicException();}catch(DomainException){}
check(!ReceiptOrderDetail::read('P100',['role'=>'manager'],fn()=>[])['found']);
echo "Receipt order detail OK\n";
