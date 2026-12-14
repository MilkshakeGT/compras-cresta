<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Alerts/PriceLedger.php';
$dir=sys_get_temp_dir().'/cresta-alert-test-'.bin2hex(random_bytes(8));
mkdir($dir,0700);
function check(bool $ok): void {if(!$ok) throw new RuntimeException('Ledger assertion failed');}
try {
    $at=new DateTimeImmutable('2026-12-14 12:00:00',new DateTimeZone('UTC'));
    $row=['line_id'=>1,'revision'=>['price'=>120],'source'=>['id'=>1],'evaluation'=>['status'=>'alert']];
    $read=static fn($w,$a)=>[$row];
    check(PriceLedger::run($dir,$read,$at)['created']===1);
    check(PriceLedger::run($dir,$read,$at->modify('+30 minutes'))['created']===0);
    $before=file_get_contents($dir.'/price_alerts.json');
    try {PriceLedger::run($dir,static function(){throw new RuntimeException('RPC failure');},$at);check(false);}
    catch(RuntimeException $e){check($e->getMessage()==='RPC failure');}
    check(file_get_contents($dir.'/price_alerts.json')===$before);
    $row['revision']['price']=130;
    check(PriceLedger::run($dir,static fn()=>[$row],$at->modify('+60 minutes'))['created']===1);
    $state=json_decode(file_get_contents($dir.'/price_alerts.json'),true,512,JSON_THROW_ON_ERROR);
    check(count($state['alerts'])===2);
    echo "Price ledger OK\n";
} finally {foreach(glob($dir.'/*') as $p) unlink($p);rmdir($dir);}
