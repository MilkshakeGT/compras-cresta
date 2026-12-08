<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Inventory/InventoryDiscovery.php';
require_once __DIR__.'/../src/Core/ActionRouter.php';
function check(bool $ok):void {if(!$ok)throw new RuntimeException('Inventory discovery assertion');}
session_start();$token=CsrfProtection::token();
check(ActionRouter::authorize(['role'=>'manager'],'inventory_discovery','POST',$token)===200);
check(ActionRouter::authorize(['role'=>'buyer','modules'=>['reports']],'inventory_discovery','POST',$token)===403);
check(ActionRouter::authorize(['role'=>'manager'],'inventory_discovery','POST',null)===403);
check(ActionRouter::authorize(['role'=>'manager'],'inventory_discovery','GET',$token)===405);
$calls=[];
$rpc=function($model,$method,$args,$kwargs)use(&$calls){
    $calls[]=[$model,$method,$args,$kwargs];
    if($method==='fields_get')return ['id'=>['type'=>'integer'],'state'=>['type'=>'selection'],'picking_type_code'=>['type'=>'selection'],'backorder_id'=>['type'=>'many2one','relation'=>'stock.picking']];
    check($method==='search_read'&&$kwargs['limit']<=100&&!in_array('purchase_id',$kwargs['fields'],true));
    return [['id'=>1]];
};
$r=InventoryDiscovery::inspect('stock.picking',$rpc);
check(in_array('purchase_id',$r['missing_candidates'],true)&&isset($r['samples']['entradas_hechas'],$r['samples']['backorders']));
check(count($calls)===5);
try{InventoryDiscovery::inspect('res.users',$rpc);throw new LogicException('Expected rejection');}catch(InvalidArgumentException){}
echo "Inventory discovery OK\n";
