<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Alerts/AlertNotifications.php';
$d=sys_get_temp_dir().'/cresta-notify-'.bin2hex(random_bytes(8));mkdir($d,0700);
function checkNotification(bool $ok):void{if(!$ok)throw new RuntimeException('Notification assertion failed');}
try{
 $a=['id1'=>['created_at'=>'2026-12-14T00:00:00Z','status'=>'pending'],'id2'=>['created_at'=>'2026-12-14T01:00:00Z','status'=>'closed']];
 $u=['role'=>'manager','username'=>'one'];$v=['role'=>'manager','username'=>'two'];
 $call=fn($user,$op,$extra=[])=>AlertNotifications::handle($d,$user,['op'=>$op]+$extra,$a);
 checkNotification($call($u,'notifications')['unread']===2);
 checkNotification($call($u,'notification_read',['id'=>'id1'])['unread']===1);
 checkNotification($call($u,'notification_read',['id'=>'id1'])['unread']===1);
 checkNotification($call($v,'notifications')['unread']===2);
 checkNotification($call($u,'notifications')['items'][0]['id']==='id2');
 foreach([[$u,'notification_read',['id'=>'unknown']],[['role'=>'buyer','username'=>'one'],'notifications',[]]] as [$user,$op,$extra]){
  $rejected=false;try{$call($user,$op,$extra);}catch(InvalidArgumentException){$rejected=true;}checkNotification($rejected);
 }
 echo "Notification tests passed\n";
}finally{foreach(glob($d.'/*') as $p)unlink($p);rmdir($d);}
