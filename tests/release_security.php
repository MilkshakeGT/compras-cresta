<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Core/ActionRouter.php';
require_once __DIR__.'/../src/Services/Reports/ReportController.php';
session_start();
$token=CsrfProtection::token();
$manager=['role'=>'manager','active'=>true];
$buyer=['role'=>'buyer','active'=>true,'modules'=>['supplier','reports','cycle','spend']];
$n=0;
function expect(int $actual,int $expected,string $case):void{global $n;if($actual!==$expected)throw new RuntimeException($case.': '.$actual.' != '.$expected);++$n;}
foreach(['report_query','report_options','report_export','report_designs','supplier_receipts','receipts_query','sync_odoo_api','rebuild_odoo_api','sync_receipts','rebuild_receipts','document_history','document_attachment','save_intercompany','save_status_config'] as $action){
 expect(ActionRouter::authorize(null,$action,'POST',$token),401,$action.' anonymous');
 expect(ActionRouter::authorize(['role'=>'manager','active'=>false],$action,'POST',$token),401,$action.' inactive');
 expect(ActionRouter::authorize($manager,$action,'GET',$token),405,$action.' method');
 expect(ActionRouter::authorize($manager,$action,'POST',null),403,$action.' missing CSRF');
 expect(ActionRouter::authorize($manager,$action,'POST','invalid'),403,$action.' invalid CSRF');
 expect(ActionRouter::authorize($manager,$action,'POST',$token),200,$action.' manager');
}
foreach(['receipts_query','sync_odoo_api','rebuild_odoo_api','sync_receipts','rebuild_receipts','save_intercompany','save_status_config'] as $action)expect(ActionRouter::authorize($buyer,$action,'POST',$token),403,$action.' buyer');
expect(ActionRouter::authorize($buyer,'receipt_trace','GET'),403,'receipt trace buyer');
$never=fn()=>throw new LogicException('Unauthorized source read');
foreach([false,true] as $export){
 [$status]=ReportController::preview($buyer,'{"model":"receipt.move","fields":["id"]}',$never,false,$never,$export,$never);
 expect($status,403,'receipt report buyer');
}
echo "$n release security checks passed\n";
