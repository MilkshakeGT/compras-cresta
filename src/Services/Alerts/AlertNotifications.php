<?php
declare(strict_types=1);

final class AlertNotifications
{
    public static function handle(string $dir,array $user,array $input,array $alerts): array
    {
        if(($user['role']??null)!=='manager'||!is_string($user['username']??null)||$user['username']==='') throw new InvalidArgumentException('Manager required');
        $path=$dir.'/alert-notifications-'.hash('sha256',$user['username']).'.json';
        $op=$input['op']??null;
        if(!in_array($op,['notifications','notification_read'],true)) throw new InvalidArgumentException('Invalid operation');
        $lock=fopen($path.'.lock','c');
        if(!$lock) throw new RuntimeException('Notification lock unavailable');
        try{
            if(!flock($lock,LOCK_EX)) throw new RuntimeException('Notification lock unavailable');
            $seen=is_file($path)?json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR):[];
            if(!is_array($seen)) throw new RuntimeException('Invalid notification state');
            if($op==='notification_read'){
                $id=$input['id']??null;
                if(!is_string($id)||!isset($alerts[$id])) throw new InvalidArgumentException('Unknown alert');
                if(!isset($seen[$id])){
                    $seen[$id]=gmdate(DATE_ATOM);
                    $tmp=tempnam($dir,'alert-notification-');
                    if($tmp===false) throw new RuntimeException('Temporary file unavailable');
                    try{
                        chmod($tmp,0600);
                        $json=json_encode($seen,JSON_THROW_ON_ERROR);
                        if(file_put_contents($tmp,$json)!==strlen($json)||!rename($tmp,$path)) throw new RuntimeException('Notification publication failed');
                    }finally{if(is_file($tmp))unlink($tmp);}
                }
            }
            $rows=[];$unread=0;
            foreach($alerts as $id=>$a){
                $read=isset($seen[$id]);if(!$read)$unread++;
                $rows[]=['id'=>$id,'read'=>$read,'created_at'=>$a['created_at'],'order'=>$a['source']['order']['name']??'','product'=>$a['source']['line']['product_id'][1]??'','severity'=>$a['evaluation']['severity']??'','post_approval'=>$a['evaluation']['post_approval']??false];
            }
            usort($rows,fn($a,$b)=>($a['read']<=>$b['read'])?:strcmp($b['created_at'],$a['created_at'])?:strcmp($a['id'],$b['id']));
            $offset=$input['offset']??0;
            if(!is_int($offset)||$offset<0)throw new InvalidArgumentException('Invalid offset');
            return ['unread'=>$unread,'total'=>count($rows),'items'=>array_slice($rows,$offset,30)];
        }finally{fclose($lock);}
    }
}
