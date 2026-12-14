<?php
declare(strict_types=1);
require __DIR__.'/../src/Services/Alerts/MonthlyPriceAudit.php';
function check(bool $v):void{if(!$v)throw new RuntimeException('Monthly audit assertion');}
check(MonthlyPriceAudit::bounds('2024-02')===['2024-02-01 06:00:00','2024-03-01 06:00:00']);
foreach(['2024-13','2024-2','9999-01',date('Y-m'),null] as $v){
    try{MonthlyPriceAudit::bounds($v);throw new RuntimeException('Invalid month admitted');}catch(InvalidArgumentException $e){}
}
$r=MonthlyPriceAudit::run(['month'=>'2024-02','supplier'=>'Example'],function($model,$method,$args,$kwargs){
    check($model==='purchase.order'&&$method==='search_read'&&$kwargs['limit']===2);
    check(in_array(['partner_id.name','ilike','Example'],$args[0],true));
    return [];
},[]);
check($r===['next'=>null,'orders'=>[]]);
$r=MonthlyPriceAudit::run(['op'=>'count','month'=>'2024-02','supplier'=>'Example','buyer'=>'Buyer','company'=>'Company'],function($model,$method,$args,$kwargs){
    check($model==='purchase.order'&&$method==='search_count');
    check($args[0]===[['create_date','>=','2024-02-01 06:00:00'],['create_date','<','2024-03-01 06:00:00'],['state','in',['purchase','done']],['partner_id.name','ilike','Example'],['assigned_to.name','ilike','Buyer'],['company_select.name','ilike','Company']]);
    return 42;
},[]);
check($r===['total'=>42]);
echo "Monthly audit OK\n";
