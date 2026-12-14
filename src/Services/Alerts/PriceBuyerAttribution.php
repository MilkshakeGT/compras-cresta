<?php
declare(strict_types=1);
final class PriceBuyerAttribution
{
    public static function resolve(array $orders,callable $read): array
    {
        $ids=array_values(array_unique(array_filter(array_map(fn($o)=>$o['request_id'][0]??null,$orders))));
        $requests=[];
        foreach(array_chunk($ids,500) as $chunk)foreach($read('purchase.request',[['id','in',$chunk]],['id','follower_id']) as $pr)$requests[$pr['id']]=$pr;
        foreach($orders as &$o){
            $id=$o['request_id'][0]??null;
            $o['audit_buyer']=$id!==null&&!isset($requests[$id])?false:(($requests[$id]['follower_id']??false)?:($o['follower_id']??false)?:($o['user_id']??false));
        }
        unset($o);
        return $orders;
    }
}
