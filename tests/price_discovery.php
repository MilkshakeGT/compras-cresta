<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Alerts/PriceDiscovery.php';
require_once __DIR__.'/../src/Core/ActionRouter.php';
function checkPrice(bool $ok):void {if(!$ok)throw new RuntimeException('Price discovery assertion');}
session_start();$token=CsrfProtection::token();
checkPrice(ActionRouter::authorize(['role'=>'manager'],'price_discovery','POST',$token)===200);
checkPrice(ActionRouter::authorize(['role'=>'buyer'],'price_discovery','POST',$token)===403);
checkPrice(ActionRouter::authorize(['role'=>'manager'],'price_discovery','POST',null)===403);
checkPrice(ActionRouter::authorize(['role'=>'manager'],'price_discovery','GET',$token)===405);
$rpc=function($model,$method,$args,$kwargs){
    checkPrice($model==='purchase.order');
    if($method==='fields_get')return ['id'=>['type'=>'integer'],'state'=>['type'=>'selection'],'date_approve'=>['type'=>'datetime']];
    if($method==='search_count')return 42;
    checkPrice($method==='search_read'&&$kwargs['limit']===20&&!in_array('currency_rate',$kwargs['fields'],true));
    return [['id'=>1]];
};
$r=PriceDiscovery::inspect('purchase.order',$rpc);
checkPrice($r['probes']['approved_365']['count']===42&&isset($r['probes']['pending'],$r['probes']['oldest_approved']));
checkPrice(in_array('currency_rate',$r['missing'],true));
try{PriceDiscovery::inspect('res.users',$rpc);throw new LogicException('Expected rejection');}catch(InvalidArgumentException){}
echo "Price discovery OK\n";
