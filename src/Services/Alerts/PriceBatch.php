<?php
declare(strict_types=1);
require_once __DIR__.'/PriceEngine.php';

/** Read-only candidate evaluation with independent rolling Odoo history. */
final class PriceBatch
{
    
    private static function id(mixed $v): int {return is_array($v)?(int)($v[0]??0):0;}
    private static function name(mixed $v): string {return is_array($v)?(string)($v[1]??''):'';}
    private static function rows(callable $rpc,string $model,array $domain,array $fields): array
    {
        $count=$rpc($model,'search_count',[$domain],[]);
        if (!is_int($count)||$count<0||$count>10000) throw new RuntimeException('Coverage limit');
        $rows=[];$last=0;
        while(count($rows)<$count){
            $page=$rpc($model,'search_read',[[...$domain,['id','>',$last]]],['fields'=>$fields,'limit'=>500,'order'=>'id asc','context'=>['active_test'=>false]]);
            if (!is_array($page)||!$page) throw new RuntimeException('Incomplete coverage');
            foreach($page as $r){
                if (!is_int($r['id']??null)||$r['id']<=$last) throw new RuntimeException('Invalid page');
                $last=$r['id'];$rows[]=$r;
            }
            if(count($rows)>$count) throw new RuntimeException('Changed coverage');
        }
        if($rpc($model,'search_count',[$domain],[])!==$count) throw new RuntimeException('Changed coverage');
        return $rows;
    }
    public static function candidates(callable $rpc, ?string $watermark, DateTimeImmutable $at): array
    {
        $from=$watermark===null?$at->modify('-30 minutes')->format('Y-m-d H:i:s'):
            (new DateTimeImmutable($watermark,new DateTimeZone('UTC')))->modify('-15 minutes')->format('Y-m-d H:i:s');
        $fields=['id','name','state','partner_id','currency_id','company_select','assigned_to','create_date','date_approve','write_date'];
        $active=['state','in',['to approve','approval_2','purchase','done']];
        $orders=[];
        foreach(self::rows($rpc,'purchase.order',[$active,'|',['state','in',['to approve','approval_2']],['write_date','>=',$from]],$fields) as $o) $orders[$o['id']]=$o;
        $ids=[];
        foreach(self::rows($rpc,'purchase.order.line',[['write_date','>=',$from],['order_id.state','in',['purchase','done','to approve','approval_2']]],['id','order_id']) as $l) $ids[]=self::id($l['order_id']);
        foreach(array_chunk(array_values(array_unique(array_filter($ids))),500) as $chunk)
            foreach(self::rows($rpc,'purchase.order',[$active,['id','in',$chunk]],$fields) as $o) $orders[$o['id']]=$o;
        return array_values($orders);
    }
    public static function evaluateOrders(array $orders,callable $rpc,array $excludedNames,DateTimeImmutable $at): array
    {
        $of=['id','name','state','partner_id','currency_id','company_select','assigned_to','create_date','date_approve','write_date'];
        $lf=['id','order_id','product_id','product_qty','product_uom','price_subtotal','display_type','create_date','write_date'];
        $lines=[];$byOrder=[];
        foreach($orders as $oc) $byOrder[$oc['id']]=$oc;
        foreach(array_chunk(array_keys($byOrder),200) as $ids)
            foreach(self::rows($rpc,'purchase.order.line',[['order_id','in',$ids],['display_type','=',false]],$lf) as $l) $lines[]=$l;
        if (!$lines) return [];
        $products=array_values(array_unique(array_filter(array_map(fn($l)=>self::id($l['product_id']),$lines))));
        $from=$at->sub(new DateInterval('P365D'))->format('Y-m-d H:i:s');
        $history=[];
        $currencies=array_values(array_unique(array_map(fn($o)=>self::id($o['currency_id']),$orders)));
        foreach(array_chunk($products,100) as $chunk)
            foreach(self::rows($rpc,'purchase.order.line',[['product_id','in',$chunk],['display_type','=',false],
            ['order_id.state','in',['purchase','done']],['order_id.currency_id','in',$currencies],
            ['order_id.date_approve','>=',$from],['order_id.date_approve','<',$at->format('Y-m-d H:i:s')]],$lf) as $l) $history[]=$l;
        $headers=[];
        foreach(array_chunk(array_values(array_unique(array_map(fn($l)=>self::id($l['order_id']),$history))),500) as $ids)
            foreach(self::rows($rpc,'purchase.order',[['id','in',$ids]],$of) as $o) $headers[$o['id']]=$o;
        $base=[];$units=[];
        foreach(array_chunk($products,500) as $chunk)
        foreach(self::rows($rpc,'product.product',[['id','in',$chunk]],['id','uom_id']) as $p) $base[$p['id']]=self::id($p['uom_id']);
        $uids=array_values(array_unique(array_filter([...array_values($base),...array_map(fn($l)=>self::id($l['product_uom']),[...$lines,...$history])])));
        foreach(self::rows($rpc,'uom.uom',[['id','in',$uids]],['id','category_id','factor']) as $u)
            $units[$u['id']]=['category_id'=>self::id($u['category_id']),'factor'=>$u['factor']];
        $excluded=[];
        foreach([...$orders,...array_values($headers)] as $o) if(in_array(self::name($o['partner_id']),$excludedNames,true)) $excluded[]=self::id($o['partner_id']);
        $canonical=static fn($l,$o)=>['line_id'=>$l['id'],'order_id'=>$o['id'],'product_id'=>self::id($l['product_id']),
            'currency_id'=>self::id($o['currency_id']),'currency_code'=>self::name($o['currency_id']),
            'supplier_id'=>self::id($o['partner_id']),'uom_id'=>self::id($l['product_uom']),
            'quantity'=>$l['product_qty'],'subtotal'=>$l['price_subtotal'],'display_type'=>$l['display_type'],
            'state'=>$o['state'],'date_approve'=>$o['date_approve']];
        $refs=[];
        foreach($history as $l){
            $o=$headers[self::id($l['order_id'])]??null;
            if(!$o) throw new RuntimeException('Missing history header');
            $c=$canonical($l,$o);
            $refs[$c['product_id'].':'.$c['currency_id']][]=$c;
        }
        $engine=new PriceEngine($units,$base,array_values(array_unique($excluded)));
        $results=[];
        foreach($lines as $l) {
            $oc=$byOrder[self::id($l['order_id'])]??null;
            if(!$oc) throw new RuntimeException('Missing candidate header');
            $c=$canonical($l,$oc);
            $revision=$c; unset($revision['state'],$revision['date_approve']);
            $revision['company_id']=self::id($oc['company_select']);
            $revision['buyer_id']=self::id($oc['assigned_to']);
            $results[]=['line_id'=>$l['id'],'revision'=>$revision,'source'=>['order'=>$oc,'line'=>$l],'evaluation'=>$engine->evaluate($c,$refs[$c['product_id'].':'.$c['currency_id']]??[],$at)];
        }
        return $results;
    }
}
