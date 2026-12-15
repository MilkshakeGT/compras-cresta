<?php
declare(strict_types=1);
require __DIR__.'/../src/Services/Alerts/AlertDashboard.php';
require __DIR__.'/../src/Core/ActionRouter.php';
function check(bool $ok):void{if(!$ok)throw new RuntimeException('Alert dashboard assertion');}
$d=sys_get_temp_dir().'/cresta-alert-'.bin2hex(random_bytes(8));mkdir($d);
$id=str_repeat('a',64);$user=['role'=>'manager','username'=>'manager'];
try{
    file_put_contents($d.'/price_alerts.json',json_encode(['schema'=>1,'watermark'=>'2026-12-14 00:00:00','lines'=>[],'alerts'=>[$id=>['id'=>$id,'status'=>'pending','source'=>['order'=>['id'=>1]],'evaluation'=>['status'=>'alert']]]]));
    check(count(AlertDashboard::handle($d,$user,['op'=>'list'])['alerts'])===1);
    try{AlertDashboard::handle($d,['role'=>'buyer','username'=>'buyer'],['op'=>'list']);throw new RuntimeException('Buyer admitted');}catch(InvalidArgumentException $e){}
    $input=['op'=>'update','id'=>$id,'status'=>'investigating','note'=>'Review','expected'=>'pending','version'=>0];
    $delegate=['role'=>'buyer','username'=>'coordinator','modules'=>['alerts']];
    check(count(AlertDashboard::handle($d,$delegate,['op'=>'list'])['alerts'])===1);
    try{AlertDashboard::handle($d,$delegate,['op'=>'exclusions']);throw new RuntimeException('Exclusion admitted');}catch(InvalidArgumentException $e){}
    $a=AlertDashboard::handle($d,$delegate,$input);
    check($a['status']==='investigating'&&$a['audit'][0]['actor']==='coordinator'&&$a['evaluation']['status']==='alert');
    try{AlertDashboard::handle($d,$user,$input);throw new RuntimeException('Stale update admitted');}catch(InvalidArgumentException $e){}
    session_start();$token=CsrfProtection::token();
    check(ActionRouter::authorize($user,'alerts_dashboard','POST',$token)===200);
    check(ActionRouter::authorize(['role'=>'buyer','modules'=>['alerts']],'alerts_dashboard','POST',$token)===200);
    check(ActionRouter::authorize($user,'alerts_dashboard','POST',null)===403);
    require_once __DIR__.'/../src/Services/Alerts/AlertDocumentScope.php';
    $secret=AlertDocumentScope::secret();
    $signed=AlertDocumentScope::sign(['id'=>1,'name'=>'P1'],$secret);
    $q=['id'=>1,'name'=>'P1','token'=>$signed['alert_document_token']];
    check(AlertDocumentScope::verify($q,$secret));
    check(!AlertDocumentScope::verify(array_replace($q,['id'=>2]),$secret));
    check(!AlertDocumentScope::verify(array_replace($q,['name'=>'P2']),$secret));
    check(!AlertDocumentScope::verify($q,bin2hex(random_bytes(32))));
    check(ActionRouter::authorize($delegate,'alert_order_detail','POST',$token)===200);
    check(ActionRouter::authorize(['role'=>'buyer','modules'=>['cycle']],'alert_order_detail','POST',$token)===403);
    echo "Alert dashboard OK\n";
}finally{foreach(glob($d.'/*') as $f)unlink($f);rmdir($d);}
