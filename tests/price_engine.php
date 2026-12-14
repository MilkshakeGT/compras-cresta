<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Alerts/PriceEngine.php';
function pe(bool $ok):void {if(!$ok)throw new RuntimeException('Price engine assertion failed');}
$units=[1=>['factor'=>1,'category_id'=>1],2=>['factor'=>1/12,'category_id'=>1],3=>['factor'=>1,'category_id'=>2]];
$engine=new PriceEngine($units,[7=>1],[99],[88]);
$at=new DateTimeImmutable('2026-12-14 12:00:00',new DateTimeZone('UTC'));
$line=['line_id'=>10,'order_id'=>10,'product_id'=>7,'currency_id'=>1,'currency_code'=>'GTQ','supplier_id'=>1,'uom_id'=>1,'quantity'=>10,'subtotal'=>1050,'state'=>'to approve'];
$history=[];
foreach ([1,2,3] as $i) $history[]=array_replace($line,['line_id'=>$i,'order_id'=>$i,'subtotal'=>1000,'state'=>'purchase','date_approve'=>'2026-11-01 00:00:00']);
pe($engine->evaluate($line,$history,$at)['status']==='normal');
$r=$engine->evaluate(array_replace($line,['subtotal'=>1060]),$history,$at);
pe($r['status']==='alert'&&count($r['rules'])===2&&$r['severity']==='moderate');
pe($engine->evaluate(array_replace($line,['currency_id'=>2,'currency_code'=>'USD']),$history,$at)['reason']==='insufficient_history');
pe($engine->evaluate($line,[$history[0],$history[0],$history[1]],$at)['reason']==='insufficient_history');
pe($engine->evaluate(array_replace($line,['uom_id'=>3]),$history,$at)['reason']==='invalid_price_or_uom');
pe(abs(PriceNormalizer::normalize(['quantity'=>2,'subtotal'=>240,'uom_id'=>2],$units,1)['price']-10)<1e-9);
$h=$history;$h[0]['subtotal']=900;$h[1]['subtotal']=1100;
$r=$engine->evaluate(array_replace($line,['subtotal'=>1030]),$h,$at);
pe($r['rules']===['best']);
$h[] = array_replace($history[0],['line_id'=>88,'order_id'=>88,'subtotal'=>1]);
$h[] = array_replace($history[0],['line_id'=>99,'order_id'=>99,'supplier_id'=>99,'subtotal'=>1]);
$h[] = array_replace($history[0],['line_id'=>100,'order_id'=>10,'subtotal'=>1]);
$h[] = array_replace($history[0],['line_id'=>101,'order_id'=>101,'date_approve'=>'2027-01-01 00:00:00','subtotal'=>1]);
pe($engine->evaluate($line,$h,$at)['order_count']===3);
pe($engine->evaluate(array_replace($line,['state'=>'cancel']),$h,$at)['status']==='not_applicable');
echo "Price engine OK\n";
