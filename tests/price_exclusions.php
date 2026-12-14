<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Alerts/PriceExclusions.php';
$d=sys_get_temp_dir().'/cresta-exclusion-'.bin2hex(random_bytes(8));mkdir($d,0700);
function checkExclusion(bool $v):void{if(!$v)throw new RuntimeException('Exclusion assertion failed');}
try{
 $u=['role'=>'manager','username'=>'manager'];$a=['a'=>['evaluation'=>['references'=>[['line_id'=>7,'order_id'=>8]]]]];
 $q=['op'=>'exclusion_update','id'=>'a','line_id'=>7,'exclude'=>true,'note'=>'Confirmed irregular reference'];
 $s=PriceExclusions::handle($d,$u,$q,$a);checkExclusion(PriceExclusions::ids($d)===[7]&&count($s['audit'])===1);
 $s=PriceExclusions::handle($d,$u,$q,$a);checkExclusion(count($s['audit'])===1);
 $q['exclude']=false;$s=PriceExclusions::handle($d,$u,$q,$a);checkExclusion(PriceExclusions::ids($d)===[]&&count($s['audit'])===2);
 foreach([['role'=>'buyer','username'=>'buyer'],$u] as $i=>$user){$q['exclude']=true;$q['line_id']=99;$rejected=false;try{PriceExclusions::handle($d,$user,$q,$a);}catch(InvalidArgumentException){$rejected=true;}checkExclusion($rejected);}
 echo "Exclusions OK\n";
}finally{foreach(glob($d.'/*') as $p)unlink($p);rmdir($d);}
