<?php
declare(strict_types=1);
require_once __DIR__.'/PriceReplay.php';

final class MonthlyPriceAudit
{
    public static function bounds(mixed $month): array
    {
        $tz=new DateTimeZone('America/Guatemala');
        if(!is_string($month)||!preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D',$month))throw new InvalidArgumentException('Invalid month');
        $start=DateTimeImmutable::createFromFormat('!Y-m',$month,$tz);
        if(!$start||$start->format('Y-m')!==$month||$start>=new DateTimeImmutable('first day of this month midnight',$tz))throw new InvalidArgumentException('Past month required');
        $utc=new DateTimeZone('UTC');
        return [$start->setTimezone($utc)->format('Y-m-d H:i:s'),$start->modify('+1 month')->setTimezone($utc)->format('Y-m-d H:i:s')];
    }
    private static function buyerDomain(string $term): array
    {
        return ['|',['request_id.follower_id.name','ilike',$term],'&',['request_id.follower_id','=',false],'|',['follower_id.name','ilike',$term],'&',['follower_id','=',false],['user_id.name','ilike',$term]];
    }
    private static function buyers(array $orders,callable $rpc): array
    {
        $ids=array_values(array_unique(array_filter(array_map(fn($o)=>$o['request_id'][0]??null,$orders))));
        $requests=[];
        foreach(array_chunk($ids,500) as $chunk)foreach(PriceReplay::rows($rpc,'purchase.request',[['id','in',$chunk]],['id','follower_id']) as $pr)$requests[$pr['id']]=$pr;
        foreach($orders as &$o){
            $id=$o['request_id'][0]??null;
            $o['audit_buyer']=$id!==null&&!isset($requests[$id])?false:(($requests[$id]['follower_id']??false)?:($o['follower_id']??false)?:($o['user_id']??false));
        }
        unset($o);
        return $orders;
    }
    public static function run(array $q,callable $rpc,array $excluded,array $excludedLines=[]): array
    {
        [$from,$to]=self::bounds($q['month']??null);
        if(($q['op']??'')==='suggest'){
            $field=['supplier'=>'partner_id','buyer'=>'assigned_to','company'=>'company_select'][$q['field']??'']??null;
            $term=$q['term']??null;
            if(!$field||!is_string($term)||strlen($term)>200||strlen(trim($term))<2)throw new InvalidArgumentException('Invalid suggestion');
            $domain=[['create_date','>=',$from],['create_date','<',$to],['state','in',['purchase','done']],...($field==='assigned_to'?self::buyerDomain(trim($term)):[[$field,'ilike',trim($term)]])];
            foreach(['supplier'=>'partner_id','buyer'=>'assigned_to','company'=>'company_select'] as $key=>$other){
                if($other===$field)continue;
                $v=$q[$key]??'';
                if(!is_string($v)||strlen($v)>200)throw new InvalidArgumentException('Invalid filter');
                if(trim($v)!=='')$domain=array_merge($domain,$other==='assigned_to'?self::buyerDomain(trim($v)):[[$other,'ilike',trim($v)]]);
            }
            $rows=PriceReplay::rows($rpc,'purchase.order',$domain,$field==='assigned_to'?['id','request_id','follower_id','user_id']:['id',$field]);
            if($field==='assigned_to'){$rows=self::buyers($rows,$rpc);$field='audit_buyer';}
            $names=array_values(array_unique(array_filter(array_map(fn($g)=>is_array($g[$field]??null)?$g[$field][1]:null,$rows))));
            sort($names,SORT_NATURAL|SORT_FLAG_CASE);
            return ['suggestions'=>array_slice($names,0,20)];
        }
        $cursor=$q['cursor']??0;
        if(!is_int($cursor)||$cursor<0)throw new InvalidArgumentException('Invalid cursor');
        $domain=[['create_date','>=',$from],['create_date','<',$to],['state','in',['purchase','done']]];
        foreach(['supplier'=>'partner_id','buyer'=>'assigned_to','company'=>'company_select'] as $key=>$field){
            $v=$q[$key]??'';
            if(!is_string($v)||strlen($v)>200)throw new InvalidArgumentException('Invalid filter');
            if(trim($v)!=='')$domain=array_merge($domain,$key==='buyer'?self::buyerDomain(trim($v)):[[$field,'ilike',trim($v)]]);
        }
        if(($q['op']??'')==='count'){
            $total=$rpc('purchase.order','search_count',[$domain],[]);
            if(!is_int($total)||$total<0)throw new RuntimeException('Invalid audit count');
            return ['total'=>$total];
        }
        $fields=['id','name','state','partner_id','currency_id','company_select','assigned_to','request_id','follower_id','user_id','create_date','date_approve','write_date'];
        $orders=$rpc('purchase.order','search_read',[[...$domain,['id','>',$cursor]]],['fields'=>$fields,'limit'=>2,'order'=>'id asc']);
        if(!is_array($orders)||count($orders)>2)throw new RuntimeException('Invalid page');
        if(!$orders)return ['next'=>null,'orders'=>[]];
        $o=$orders[0];
        if(!is_int($o['id']??null)||$o['id']<=$cursor)throw new RuntimeException('Invalid order');
        $o=self::buyers([$o],$rpc)[0];
        $result=PriceReplay::evaluateOrder($o,$rpc,$excluded,$excludedLines);
        return ['next'=>count($orders)===2?$o['id']:null,'orders'=>[$result]];
    }
}
