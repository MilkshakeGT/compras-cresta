<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Core/ActionRouter.php';
require_once __DIR__.'/../src/Services/Reports/ReportController.php';
function check(bool $ok):void {if(!$ok)throw new RuntimeException('Report controller test failed');}
session_start();$token=CsrfProtection::token();$manager=['role'=>'manager'];$buyer=['role'=>'buyer','modules'=>['reports','cycle']];
check(ActionRouter::authorize($manager,'report_query','POST',$token)===200);
check(ActionRouter::authorize($manager,'report_query','POST',null)===403);
check(ActionRouter::authorize($manager,'report_query','GET',$token)===405);
check(ActionRouter::authorize($buyer,'report_query','POST',$token)===403);
check(ActionRouter::authorize(null,'report_query','POST',$token)===401);
$never=fn()=>throw new LogicException('Unexpected read');
check(ReportController::preview($buyer,'{}',$never)[0]===403);
check(ReportController::preview($manager,'bad',$never)[0]===400);
check(ReportController::preview($manager,'{"limit":201}',$never)[0]===400);
$catalog=ReportController::catalog();
foreach($catalog as $model=>$fields)foreach($fields as $path=>$type)check(QueryFieldCatalog::resolve($model,$path)['type']===$type);
check(isset($catalog['purchase.order.line']['order_id.request_id.name']));
check(!isset($catalog['purchase.order']['order_line.price_total']));
$models=array_fill_keys(array_keys(RelationalSnapshot::MODELS),[]);
$snapshot=['source'=>'odoo_api','schema_v'=>1,'coverage'=>[],'models'=>$models];
[$status,$response]=ReportController::preview($manager,'{"model":"purchase.order","fields":["id"]}',fn()=>$snapshot);
check($status===200&&$response['ok']&&$response['result']['total']===0);
check(ReportController::preview($manager,'{"model":"purchase.order","fields":["id"]}',$never)[0]===503);
echo "Report controller OK\n";
