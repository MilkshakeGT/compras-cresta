<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Inventory/ReceiptOrderDetail.php';
function check(bool $v):void{if(!$v)throw new RuntimeException('Order detail assertion');}
$read=static function($model,$domain,$fields,$limit){
 return match($model){
 'purchase.order'=>[['id'=>10,'name'=>'P100','request_id'=>[20,'PR1'],'currency_id'=>[1,'USD'],'partner_id'=>[2,'Proveedor'],'create_date'=>'2026-12-08 05:30:00','state'=>'purchase','date_approve'=>'2026-12-08 15:00:00','sap_date'=>'2026-12-08','doc_num'=>104311,'autorizador_1'=>'Autorizador OC']],
 'purchase.request'=>[['id'=>20,'requested_by'=>[3,'Solicitante'],'follower_id'=>[4,'Comprador'],'company_select'=>[5,'Sociedad'],'create_date'=>'2026-12-06 16:00:00','approval_date'=>'2026-12-07 16:00:00','assigned_to'=>[6,'Autorizador PR'],'state'=>'approved']],
 'purchase.order.line'=>[['id'=>30,'order_id'=>[10,'P100'],'name'=>'Producto','product_qty'=>2,'qty_received'=>1,'price_unit'=>10,'price_total'=>22]],
 default=>throw new LogicException()};
};
$d=ReceiptOrderDetail::read('P100',['role'=>'manager'],$read);
check($d['found']);
check($d['meta']['fecha']==='2026-12-07');
check($d['meta']['solicitado_por']==='Solicitante');
check($d['detail']['lineas'][0]['total']===22.0);
check($d['detail']['lineas'][0]['cantidad_recibida']===1.0&&$d['detail']['lineas'][0]['line_id']===30);
check($d['detail']['divisa']==='USD');
check($d['meta']['comprador']==='Comprador'&&$d['meta']['sociedad']==='Sociedad');
check($d['meta']['f_creacion_sol']==='2026-12-06 10:00');
check($d['meta']['f_aprobacion_sol']==='2026-12-07 10:00');
check($d['meta']['f_aprobacion_oc']==='2026-12-08 09:00');
check($d['meta']['f_creacion_sap']==='2026-12-08 12:00');
check($d['meta']['en_sap']===true&&$d['meta']['oc_sap']==='104311');
check($d['meta']['autorizador_sol']==='Autorizador PR'&&$d['meta']['d_aprob_sol']===1.0);
$missing=ReceiptOrderDetail::read('P100',['role'=>'manager'],static function($model,$domain,$fields,$limit)use($read){$rows=$read($model,$domain,$fields,$limit);if($model==='purchase.order'){unset($rows[0]['date_approve'],$rows[0]['sap_date']);}return $rows;});
check($missing['meta']['en_sap']===true&&$missing['meta']['f_aprobacion_oc']===null&&$missing['meta']['f_creacion_sap']===null);
$collected=ReceiptOrderAttribution::collect([['id'=>10,'request_id'=>[20,'PR1'],'follower_id'=>false,'user_id'=>false,'company_select'=>false,'company_id'=>[5,'Sociedad'],'partner_id'=>[2,'Proveedor']]],static function($model,$domain,$fields){
    check($model==='purchase.request'&&in_array('requested_by',$fields,true));
    return [['id'=>20,'requested_by'=>[3,'Solicitante'],'follower_id'=>[4,'Comprador'],'company_select'=>[5,'Sociedad']]];
});
check($collected[10]['requester']==='Solicitante');
try{ReceiptOrderDetail::read('P100',['role'=>'buyer'],fn()=>throw new LogicException());throw new LogicException();}catch(DomainException){}
check(!ReceiptOrderDetail::read('P100',['role'=>'manager'],fn()=>[])['found']);
echo "Receipt order detail OK\n";
