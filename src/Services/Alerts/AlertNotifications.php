<?php
declare(strict_types=1);
require_once __DIR__.'/../../Security/ModulePermissions.php';

/** Shared attention derived from the atomic review ledger, never from opening a modal. */
final class AlertNotifications
{
    public static function handle(string $dir,array $user,array $input,array $alerts): array
    {
        if(!ModulePermissions::allows($user,'alerts')||empty($user['username']))throw new InvalidArgumentException('Alert access required');
        if(($input['op']??null)!=='notifications')throw new InvalidArgumentException('Invalid operation');
        $offset=$input['offset']??0;
        if(!is_int($offset)||$offset<0)throw new InvalidArgumentException('Invalid offset');
        $rows=[];$unread=0;
        foreach($alerts as $id=>$a){
            $read=($a['status']??'pending')!=='pending';
            if(!$read)$unread++;
            $last=empty($a['audit'])?null:$a['audit'][array_key_last($a['audit'])];
            $rows[]=['id'=>$id,'read'=>$read,'actor'=>$last['actor']??null,'created_at'=>$a['created_at'],'order'=>$a['source']['order']['name']??'','product'=>$a['source']['line']['product_id'][1]??'','severity'=>$a['evaluation']['severity']??'','post_approval'=>$a['evaluation']['post_approval']??false];
        }
        usort($rows,fn($a,$b)=>($a['read']<=>$b['read'])?:strcmp($b['created_at'],$a['created_at'])?:strcmp($a['id'],$b['id']));
        return ['unread'=>$unread,'total'=>count($rows),'items'=>array_slice($rows,$offset,30)];
    }
}
