<?php
declare(strict_types=1);

/** Product-scoped rolling history, refreshed by changed order and line IDs. */
final class PriceHistory
{
    private const OF=['id','name','state','partner_id','currency_id','company_select','assigned_to','create_date','date_approve','write_date'];
    private const LF=['id','order_id','product_id','product_qty','product_uom','price_subtotal','display_type','create_date','write_date'];
    public static function refresh(string $dir,array $products,callable $read,DateTimeImmutable $at): array
    {
        $path=$dir.'/price_history.json';
        $s=is_file($path)?json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR):['schema'=>1,'coverage'=>[],'lines'=>[],'headers'=>[]];
        if(($s['schema']??null)!==1||!is_array($s['coverage']??null)||!is_array($s['lines']??null)||!is_array($s['headers']??null)) throw new RuntimeException('Invalid price history');
        $from=$at->modify('-365 days')->format('Y-m-d H:i:s');
        $now=$at->format('Y-m-d H:i:s');
        $s['full_coverage']=$s['full_coverage']??[];
        if(!is_array($s['full_coverage'])) throw new RuntimeException('Invalid full coverage');
        $groups=[];
        foreach($products as $p){
            $fullStamp=$s['full_coverage'][$p]??null;
            $key=!is_string($fullStamp)||$fullStamp<=$at->modify('-24 hours')->format('Y-m-d H:i:s')?'new':($s['coverage'][$p]??'new');
            $groups[$key][]=$p;
        }
        foreach($groups as $stamp=>$ids) foreach(array_chunk($ids,100) as $chunk){
            $domain=[['product_id','in',$chunk],['display_type','=',false],['order_id.state','in',['purchase','done']],['order_id.date_approve','>=',$from],['order_id.date_approve','<',$now]];
            $full=$stamp==='new'||$stamp<$at->modify('-24 hours')->format('Y-m-d H:i:s');
            if(!$full){
                $since=(new DateTimeImmutable($stamp,new DateTimeZone('UTC')))->modify('-15 minutes')->format('Y-m-d H:i:s');
                $domain=[...$domain,'|',['write_date','>=',$since],['order_id.write_date','>=',$since]];
                // Re-read changed headers including cancelled orders, then replace their cached lines.
                $changed=$read('purchase.order',[['write_date','>=',$since]],self::OF);
                $changedIds=array_fill_keys(array_column($changed,'id'),true);
                foreach($s['lines'] as $id=>$l) if(in_array((int)$l['product_id'][0],$chunk,true)&&isset($changedIds[$l['order_id'][0]])) unset($s['lines'][$id]);
            }else{
                foreach($s['lines'] as $id=>$l) if(in_array((int)$l['product_id'][0],$chunk,true)) unset($s['lines'][$id]);
            }
            foreach($read('purchase.order.line',$domain,self::LF) as $l) $s['lines'][$l['id']]=$l;
            foreach($chunk as $p){$s['coverage'][$p]=$now;if($full)$s['full_coverage'][$p]=$now;}
        }
        $selected=array_fill_keys($products,true);
        $lines=[];$ids=[];
        foreach($s['lines'] as $l) if(isset($selected[$l['product_id'][0]])){ $lines[]=$l;$ids[$l['order_id'][0]]=true; }
        $headers=[];
        foreach(array_chunk(array_keys($ids),500) as $chunk)
            foreach($read('purchase.order',[['id','in',$chunk]],self::OF) as $o) $headers[$o['id']]=$o;
        foreach($lines as $l){
            $o=$headers[$l['order_id'][0]]??null;
            if(!$o) throw new RuntimeException('Missing history header');
            if(!in_array($o['state'],['purchase','done'],true)||!is_string($o['date_approve'])||$o['date_approve']<$from) unset($s['lines'][$l['id']]);
        }
        $lines=array_values(array_filter($lines,fn($l)=>isset($s['lines'][$l['id']])));
        // Bound retained coverage; unused products are bootstrapped again on demand.
        foreach($s['coverage'] as $p=>$stamp) if($stamp<$at->modify('-7 days')->format('Y-m-d H:i:s')) {unset($s['coverage'][$p],$s['full_coverage'][$p]);}
        foreach($s['lines'] as $id=>$l) if(!isset($s['coverage'][$l['product_id'][0]])) unset($s['lines'][$id]);
        $s['headers']=[];
        $tmp=tempnam($dir,'price-history-');
        if($tmp===false) throw new RuntimeException('History temporary file unavailable');
        try{
            chmod($tmp,0600);
            $json=json_encode($s,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            if(file_put_contents($tmp,$json)!==strlen($json)||!rename($tmp,$path)) throw new RuntimeException('History publication failed');
        }finally{if(is_file($tmp)) unlink($tmp);}
        return [$lines,$headers];
    }
}
