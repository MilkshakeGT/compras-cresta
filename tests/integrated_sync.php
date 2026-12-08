<?php
declare(strict_types=1);
require_once __DIR__.'/../src/OdooConnector.php';
function check(bool $ok):void{if(!$ok)throw new RuntimeException('Integrated synchronization contract');}
$source=file_get_contents(__DIR__.'/../src/OdooConnector.php');
$view=file_get_contents(__DIR__.'/../views/components/sync_operations.php');
$admin=file_get_contents(__DIR__.'/../views/admin_users.php');
$js=file_get_contents(__DIR__.'/../assets/js/config.js');
check((new ReflectionMethod(OdooConnector::class,'syncFromOdoo'))->getParameters()[0]->getDefaultValue()===false);
foreach(['syncFromOdooLocked($rebuild)','syncReceipts($rebuild)','$rebuild ? null : $this->readPublishedJson','!$rebuild && $hasExistingCache','!$rebuild && file_exists($this->detailsCachePath)','!$rebuild && !empty($syncCfg'] as $contract)check(str_contains($source,$contract));
foreach(['sync_odoo_api','rebuild_odoo_api'] as $action)check(str_contains($view,'value="'.$action.'"'));
check(strpos($admin,'id="cfgPanelSync"')<strpos($admin,"components/receipt_sync.php"));
check(strpos($admin,"components/receipt_sync.php")<strpos($admin,'id="cfgPanelUsers"'));
check(str_contains($js,"sync: 'cfgPanelSync'"));
echo "Integrated synchronization contract OK\n";
