<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Alerts/PriceHistory.php';
$dir=sys_get_temp_dir().'/cresta-history-'.bin2hex(random_bytes(8));
mkdir($dir,0700);
function ensure(bool $v):void {if(!$v) throw new RuntimeException('History assertion failed');}
try{
    $at=new DateTimeImmutable('2026-12-14 12:00:00',new DateTimeZone('UTC'));
    $line=['id'=>1,'product_id'=>[7,'P'],'order_id'=>[9,'OC']];
    $header=['id'=>9,'state'=>'purchase','date_approve'=>'2026-12-01 00:00:00'];
    $domains=[];
    $read=static function($model,$domain,$fields)use(&$domains,$line,$header){
        $domains[]=[$model,$domain];
        if($model==='purchase.order.line') return in_array('|',$domain,true)?[]:[$line];
        return $domain[0][0]==='write_date'?[]:[$header];
    };
    [$lines]=PriceHistory::refresh($dir,[7],$read,$at);
    ensure(count($lines)===1);
    [$lines]=PriceHistory::refresh($dir,[7],$read,$at->modify('+30 minutes'));
    ensure(count($lines)===1);
    ensure(count(array_filter($domains,fn($d)=>$d[0]==='purchase.order.line'&&in_array('|',$d[1],true)))===1);
    $before=file_get_contents($dir.'/price_history.json');
    try{PriceHistory::refresh($dir,[7],static function(){throw new RuntimeException('RPC failure');},$at->modify('+60 minutes'));ensure(false);}
    catch(RuntimeException $e){ensure($e->getMessage()==='RPC failure');}
    ensure(file_get_contents($dir.'/price_history.json')===$before);
    $empty=static function($model,$domain,$fields){return [];};
    [$lines]=PriceHistory::refresh($dir,[7],$empty,$at->modify('+24 hours'));
    ensure(count($lines)===0);
    echo "Price history OK\n";
}finally{foreach(glob($dir.'/*') as $p) unlink($p);rmdir($dir);}
