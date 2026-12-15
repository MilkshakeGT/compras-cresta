<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Alerts/AlertNotifications.php';
function checkNotification(bool $ok):void{if(!$ok)throw new RuntimeException('Notification assertion failed');}
$a=['id1'=>['created_at'=>'2026-12-14T00:00:00Z','status'=>'pending'],'id2'=>['created_at'=>'2026-12-14T01:00:00Z','status'=>'closed']];
$u=['role'=>'manager','username'=>'one'];$v=['role'=>'buyer','username'=>'two','modules'=>['alerts']];
$call=function($user,$op='notifications')use(&$a){return AlertNotifications::handle(sys_get_temp_dir(),$user,['op'=>$op],$a);};
checkNotification($call($u)['unread']===1&&$call($v)['unread']===1);
checkNotification($call($v)['items'][0]['id']==='id1');
$a['id1']['status']='investigating';$a['id1']['audit']=[['actor'=>'two']];
checkNotification($call($u)['unread']===0&&$call($v)['unread']===0);
$a['id1']['status']='pending';
checkNotification($call($u)['unread']===1&&$call($v)['unread']===1);
foreach([[$u,'notification_read'],[['role'=>'buyer','username'=>'one'],'notifications']] as [$user,$op]){
 $rejected=false;try{$call($user,$op);}catch(InvalidArgumentException){$rejected=true;}checkNotification($rejected);
}
echo "Shared notification tests passed\n";
