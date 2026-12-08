<?php
require __DIR__.'/../src/Auth.php';
$d=sys_get_temp_dir().'/cresta-test-'.bin2hex(random_bytes(8)); mkdir($d); $a=new Auth($d.'/auth.config.php');
function check($v,$label){if(!$v)throw new RuntimeException($label);}
try {
$a->startSession(); $users=$a->getAllUsers(); $users['buyer']=['username'=>'buyer','display_name'=>'Test','role'=>'buyer','active'=>true,'odoo_buyers'=>['A'],'password_hash'=>password_hash('test-only',PASSWORD_DEFAULT)];
file_put_contents($d.'/users.json',json_encode($users));
$_SESSION=['cresta_auth'=>true,'cresta_user'=>['username'=>'buyer'],'cresta_last_activity'=>time()];
check($a->getAllowedModules()===ModuleRegistry::ANALYTICAL,'legacy');
check($a->getAllowedBuyers()===['A'],'scope');
check(!$a->canAccessModule('config'),'config');
$users['buyer']['modules']=['spend']; file_put_contents($d.'/users.json',json_encode($users));
check($a->canAccessModule('spend')&&!$a->canAccessModule('cycle'),'live update');
$users['buyer']['modules']=[]; file_put_contents($d.'/users.json',json_encode($users));
check($a->getAllowedModules()===[],'revocation');
$_SESSION['cresta_user']['username']='evelasquez'; check(count($a->getAllowedModules())===6,'manager');
$users['buyer']['active']=false; file_put_contents($d.'/users.json',json_encode($users));
$_SESSION['cresta_user']['username']='buyer'; check(!$a->isAuthenticated(),'disabled');
} finally {unlink($d.'/users.json');rmdir($d);}
echo "7 session integration checks passed\n";
