<?php
declare(strict_types=1);
require_once __DIR__.'/PriceEngine.php';

/** Temporary read-only replay of explicitly selected purchase orders. */
final class PriceReplay
{
    public const CASES=['P17103','P17195','P17609'];
    private static function id(mixed $v): int {return is_array($v)?(int)($v[0]??0):0;}
    private static function name(mixed $v): string {return is_array($v)?(string)($v[1]??''):'';}
    public static function rows(callable $rpc,string $model,array $domain,array $fields): array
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
    public static function run(string $name,callable $rpc,array $excludedNames): array
    {
        if(!in_array($name,self::CASES,true)) throw new InvalidArgumentException('Unknown case');
        $of=['id','name','state','partner_id','currency_id','company_select','assigned_to','create_date','date_approve','write_date'];
        $lf=['id','order_id','product_id','product_qty','product_uom','price_subtotal','display_type','create_date','write_date'];
        $orders=self::rows($rpc,'purchase.order',[['name','=',$name]],$of);
        if(count($orders)!==1) throw new RuntimeException('Ambiguous order');
        return self::evaluateOrder($orders[0],$rpc,$excludedNames);
    }
    public static function evaluateOrder(array $oc,callable $rpc,array $excludedNames,array $excludedLines=[]): array
    { 
        $of=['id','name','state','partner_id','currency_id','company_select','assigned_to','create_date','date_approve','write_date'];
        $lf=['id','order_id','product_id','product_qty','product_uom','price_subtotal','display_type','create_date','write_date'];
        $at=new DateTimeImmutable($oc['create_date'],new DateTimeZone('UTC'));
        $lines=self::rows($rpc,'purchase.order.line',[['order_id','=',$oc['id']],['display_type','=',false]],$lf);
        $products=array_values(array_unique(array_filter(array_map(fn($l)=>self::id($l['product_id']),$lines))));
        $from=$at->sub(new DateInterval('P365D'))->format('Y-m-d H:i:s');
        $history=self::rows($rpc,'purchase.order.line',[['product_id','in',$products],['display_type','=',false],
            ['order_id.state','in',['purchase','done']],['order_id.currency_id','=',self::id($oc['currency_id'])],
            ['order_id.date_approve','>=',$from],['order_id.date_approve','<',$at->format('Y-m-d H:i:s')]],$lf);
        $headers=[];
        foreach(array_chunk(array_values(array_unique(array_map(fn($l)=>self::id($l['order_id']),$history))),500) as $ids)
            foreach(self::rows($rpc,'purchase.order',[['id','in',$ids]],$of) as $o) $headers[$o['id']]=$o;
        $base=[];$units=[];
        foreach(self::rows($rpc,'product.product',[['id','in',$products]],['id','uom_id']) as $p) $base[$p['id']]=self::id($p['uom_id']);
        $uids=array_values(array_unique(array_filter([...array_values($base),...array_map(fn($l)=>self::id($l['product_uom']),[...$lines,...$history])])));
        foreach(self::rows($rpc,'uom.uom',[['id','in',$uids]],['id','category_id','factor']) as $u)
            $units[$u['id']]=['category_id'=>self::id($u['category_id']),'factor'=>$u['factor']];
        $excluded=[];
        foreach([$oc,...array_values($headers)] as $o) if(in_array(self::name($o['partner_id']),$excludedNames,true)) $excluded[]=self::id($o['partner_id']);
        $canonical=static fn($l,$o)=>['line_id'=>$l['id'],'order_id'=>$o['id'],'product_id'=>self::id($l['product_id']),
            'currency_id'=>self::id($o['currency_id']),'currency_code'=>self::name($o['currency_id']),
            'supplier_id'=>self::id($o['partner_id']),'uom_id'=>self::id($l['product_uom']),
            'quantity'=>$l['product_qty'],'subtotal'=>$l['price_subtotal'],'display_type'=>$l['display_type'],
            'state'=>$o['state'],'date_approve'=>$o['date_approve']];
        $refs=[];
        foreach($history as $l){
            $o=$headers[self::id($l['order_id'])]??null;
            if(!$o) throw new RuntimeException('Missing history header');
            $refs[]=$canonical($l,$o);
        }
        $engine=new PriceEngine($units,$base,array_values(array_unique($excluded)),$excludedLines);
        $results=[];
        foreach($lines as $l) $results[]=['source'=>$l,'evaluation'=>$engine->evaluate($canonical($l,$oc),$refs,$at)];
        return ['order'=>$oc,'cutoff'=>$at->format(DATE_ATOM),'history_count'=>count($history),'history_headers'=>array_values($headers),
            'excluded_supplier_ids'=>array_values(array_unique($excluded)),'results'=>$results,
            'limitations'=>['Current Odoo values, not historical revisions','Creation date proxy for submission','Current intercompany configuration','Current audited line exclusions when supplied']];
    }
}
