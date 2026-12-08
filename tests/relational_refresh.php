<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Reports/RelationalSnapshot.php';
function verify(bool $ok): void { if (!$ok) throw new RuntimeException('Refresh assertion failed'); }
$rows=[];
foreach(RelationalSnapshot::MODELS as $model=>$fields) $rows[$model]=[array_replace(array_fill_keys($fields,false),['id'=>1,'write_date'=>'2026-12-08 00:00:00'])];
$rows['purchase.request.line'][0]['request_id']=[1,'PR'];
$rows['purchase.order.line'][0]['order_id']=[1,'OC'];
$full=0;
$read=function($model,$domain,$fields)use(&$rows,&$full){
 if(count($fields)>2) $full++;
 $out=$rows[$model];
 foreach($domain as [$field,$op,$value]) if($op==='in') $out=array_values(array_filter($out,fn($r)=>in_array(is_array($r[$field])?$r[$field][0]:$r[$field],$value,true)));
 return array_map(fn($r)=>array_intersect_key($r,array_flip($fields)),$out);
};
$from='2026-01-01 00:00:00'; $to='2026-12-08 23:59:59';
$first=RelationalSnapshot::refresh($read,$from,$to,null); verify($full===4);
$full=0; verify(RelationalSnapshot::refresh($read,$from,$to,$first)===$first); verify($full===0);
$rows['purchase.order.line'][0]['write_date']='2026-12-08 01:00:00'; $rows['purchase.order.line'][0]['product_qty']=5;
$next=RelationalSnapshot::refresh($read,$from,$to,$first); verify($full===1); verify($next['models']['purchase.order.line'][0]['product_qty']===5);
$rows['purchase.order.line']=[]; $next=RelationalSnapshot::refresh($read,$from,$to,$next); verify($next['models']['purchase.order.line']===[]);
$rows['purchase.order']=[]; $next=RelationalSnapshot::refresh($read,$from,$to,$next); verify($next['models']['purchase.order']===[]);
echo "Relational refresh: 7 checks passed\n";
