<?php
declare(strict_types=1);

/** Match the existing purchase attribution rules using live linked documents, without a date cutoff. */
final class ReceiptOrderAttribution
{
    private static function name(mixed $v): string {
        return is_array($v)&&is_string($v[1]??null)?trim($v[1]):'';
    }
    private static function id(mixed $v): ?int {
        if(is_array($v))$v=$v[0]??null;
        return is_int($v)&&$v>0?$v:null;
    }
    public static function resolve(array $po,?array $pr): array {
        $buyer=self::name($pr['follower_id']??null);
        if($buyer===''||$buyer==='Sin asignar')$buyer=self::name($po['follower_id']??null)?:self::name($po['user_id']??null);
        $soc=$pr!==null?(self::name($pr['company_select']??null)?:self::name($pr['company_id']??null)):(self::name($po['company_select']??null)?:self::name($po['company_id']??null));
        return ['buyer'=>$buyer?:'Sin asignar','society'=>$soc?:'Sin sociedad','supplier'=>self::name($po['partner_id']??null),'requester'=>self::name($pr['requested_by']??null),'source'=>'odoo_linked_order'];
    }
    public static function collect(array $orders,callable $read): array {
        $po=array_column($orders,null,'id');$pr=[];
        foreach($po as $row)if(array_diff(['request_id','follower_id','user_id','company_select','company_id','partner_id'],array_keys($row)))throw new RuntimeException('Campos de atribución OC ausentes.');
        $requests=[];
        foreach($po as $row)if(($id=self::id($row['request_id']??null))!==null)$requests[$id]=true;
        foreach(array_chunk(array_keys($requests),2000) as $chunk)foreach($read('purchase.request',[['id','in',$chunk]],['id','follower_id','company_select','company_id','requested_by']) as $row){
            if(!in_array($row['id']??null,$chunk,true)||isset($pr[$row['id']]))throw new RuntimeException('Atribución PR inválida.');
            $pr[$row['id']]=$row;
        }
        $result=[];
        foreach($po as $id=>$row){
            $request=self::id($row['request_id']??null);
            // Do not silently substitute the OC if its linked PR is inaccessible.
            $result[$id]=$request!==null&&!isset($pr[$request])?['buyer'=>'Sin atribución','society'=>'Sin atribución','supplier'=>self::name($row['partner_id']??null),'requester'=>'','source'=>'missing_request']:self::resolve($row,$pr[$request]??null);
        }
        return $result;
    }
}
