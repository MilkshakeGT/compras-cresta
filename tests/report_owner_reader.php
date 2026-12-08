<?php
declare(strict_types=1);
require_once __DIR__.'/../src/CacheRepository.php';
function check(bool $ok):void{if(!$ok)throw new RuntimeException('Owner reader assertion');}
$dir=sys_get_temp_dir().'/cresta-owner-'.bin2hex(random_bytes(8));mkdir($dir);
try {
    $path=$dir.'/cache.json';$h=fopen($path,'wb');
    // Stream a synthetic cache larger than the process memory limit.
    fwrite($h,'{"source":"odoo_api","schema_v":17,"filters":'.json_encode(['nested'=>[true,null,['escaped'=>'x"y']]],JSON_THROW_ON_ERROR).',"oc_stats":{},"oc_records":[');
    $large=str_repeat('x',65500);
    for($i=0;$i<600;$i++) {
        if($i)fwrite($h,',');
        fwrite($h,json_encode(['unneeded'=>$large,'id'=>$i],JSON_THROW_ON_ERROR));
    }
    fwrite($h,'],"records":[{"id":"PR1","comprador":"José","ignored":{"x":[1,2,3]}},{"id":"PR2","comprador":"Sin asignar"}],"spend_records":[{"oc_odoo":"OC1","comprador":"Ana"},{"oc_odoo":"OC1","comprador":"Luis"}]}');
    fclose($h);
    $repo=new CacheRepository($path,$dir.'/details_cache.json');
    $actual=$repo->readReportOwners();
    check($actual===['records'=>[['id'=>'PR1','comprador'=>'José'],['id'=>'PR2','comprador'=>'Sin asignar']],'spend_records'=>[['oc_odoo'=>'OC1','comprador'=>'Ana'],['oc_odoo'=>'OC1','comprador'=>'Luis']]]);
    check(filesize($path)>32*1024*1024);
    check(memory_get_peak_usage(true)<32*1024*1024);
    foreach (['{"source":"odoo_api","schema_v":17,"records":[],"spend_records":[','{"source":"wrong","schema_v":17,"records":[],"spend_records":[]}','{"source":"odoo_api","schema_v":17,"records":[{"id":"PR","comprador":"A","comprador":"B"}],"spend_records":[]}'] as $bad) {
        file_put_contents($path,$bad);
        try {$repo->readReportOwners();throw new LogicException('Expected invalid cache rejection');}catch(CacheReadException){}
    }
    echo 'Owner reader OK; peak='.memory_get_peak_usage(true)."\n";
}finally{unset($repo);foreach(glob($dir.'/*') as $file)unlink($file);rmdir($dir);}
