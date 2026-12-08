<?php
declare(strict_types=1);
require_once __DIR__.'/../src/CacheRepository.php';
function check(bool $ok): void { if (!$ok) throw new RuntimeException('Assertion failed'); }
$rows=[];
foreach (RelationalSnapshot::MODELS as $model=>$fields) $rows[$model]=[array_replace(array_fill_keys($fields,false),['id'=>1])];
$rows['purchase.request.line'][0]['request_id']=[1,'PR'];
$rows['purchase.order.line'][0]['order_id']=[1,'OC'];
$payload=RelationalSnapshot::build(fn($model,$domain,$fields)=>$rows[$model],'2026-01-01 00:00:00','2026-12-08 23:59:59');
check(count($payload['models'])===4);
$dir=sys_get_temp_dir().'/cresta-rel-'.bin2hex(random_bytes(8)); mkdir($dir);
$names=['main.json','details.json',RelationalSnapshot::FILE];
try {
 CacheWriter::exclusive($dir,fn()=>CacheWriter::transaction($dir,$names,function($stage)use($payload,$names){
  CacheWriter::write($stage.'/'.$names[0],array_merge(['source'=>'odoo_api','schema_v'=>17],array_fill_keys(['filters','oc_stats','records','oc_records','spend_records'],[])));
  CacheWriter::write($stage.'/'.$names[1],['source'=>'odoo_api','schema_v'=>3,'sol'=>[],'oc'=>[]]);
  CacheWriter::write($stage.'/'.$names[2],$payload); return ['ok'=>true];
 }));
 $old=CacheWriter::snapshot($dir);
 $repo=new CacheRepository($dir.'/'.$names[0],$dir.'/'.$names[1]); check($repo->readRelational()===$payload); unset($repo);
 try { CacheWriter::exclusive($dir,fn()=>CacheWriter::transaction($dir,$names,function($stage)use($names){ CacheWriter::write($stage.'/'.$names[2],[]); throw new RuntimeException('Simulated failure'); })); throw new LogicException('Expected failure'); } catch(RuntimeException $e){check($e->getMessage()==='Simulated failure');}
 check(CacheWriter::snapshot($dir)===$old);
 $bad=$payload; $bad['models']['purchase.order.line'][0]['order_id']=99;
 try { RelationalSnapshot::validate($bad); throw new LogicException('Expected orphan rejection'); } catch(RuntimeException $e){check($e->getMessage()==='Línea sin documento padre en caché relacional.');}
 echo "Relational snapshot: 4 checks passed\n";
} finally { $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST); foreach($it as $f) {if($f->isDir())rmdir($f->getPathname());else unlink($f->getPathname());} rmdir($dir); }
