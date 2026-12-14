<?php
declare(strict_types=1);
require_once __DIR__.'/ReceiptSnapshot.php';
require_once __DIR__.'/ReceiptNormalizer.php';
require_once __DIR__.'/ReceiptDashboard.php';
require_once __DIR__.'/ReceiptOrderAttribution.php';
require_once __DIR__.'/../../CacheWriter.php';

/** Independent lock and atomic publication; purchases remain published if this fails. */
final class ReceiptSync
{
    public const STATUS='odoo_receipts_status.json';
    public static function status(string $directory): array
    {
        $path=$directory.'/'.self::STATUS;
        if(!is_file($path)) return ['state'=>'not_run'];
        $data=json_decode((string)file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
        return is_array($data)?$data:['state'=>'unavailable'];
    }

    public static function run(string $directory,callable $read,bool $rebuild=false): array
    {
        $lock=fopen($directory.'/odoo_receipts.lock','c');
        if(!$lock) throw new RuntimeException('Bloqueo de recepciones no disponible.');
        try{
            if(!flock($lock,LOCK_EX|LOCK_NB)) return ['ok'=>false,'message'=>'Recepciones: sincronización ya en curso.'];
            $path=$directory.'/'.ReceiptSnapshot::FILE;
            $statusPath=$directory.'/'.self::STATUS;
            try{$last=self::status($directory)['last_success']??null;}catch(Throwable $e){$last=null;}
            CacheWriter::write($statusPath,['state'=>'running','started_at_utc'=>gmdate('Y-m-d H:i:s'),'last_success'=>$last]);
            try{
                $phase='read_previous';
                $reserve=str_repeat(' ',262144);
                $finished=false;
                register_shutdown_function(static function()use(&$reserve,&$finished,&$phase,$statusPath,$last):void{
                    $reserve=null;if($finished)return;
                    $e=error_get_last();if(!$e||!in_array($e['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR,E_USER_ERROR],true))return;
                    $code=str_contains($e['message'],'Allowed memory size')?'MEMORY':(str_contains($e['message'],'Maximum execution time')?'TIMEOUT':'FATAL');
                    error_log('ReceiptSync '.$code.' phase='.$phase.' peak='.memory_get_peak_usage(true));
                    try{CacheWriter::write($statusPath,['state'=>'error','phase'=>$phase,'code'=>$code,'last_success'=>$last]);}catch(Throwable $ignored){}
                });
                $started=microtime(true);
                $mark=static function(string $next)use(&$phase,$statusPath,$last,$started):void{
                    $phase=$next;
                    CacheWriter::write($statusPath,['state'=>'running','phase'=>$phase,'elapsed_seconds'=>round(microtime(true)-$started,1),'last_success'=>$last]);
                };
                $mark('read_previous');
                $old=null;
                if(!$rebuild&&is_file($path)){
                    $old=json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
                    if(!is_array($old)) throw new RuntimeException('Caché de recepciones inválida.');
                    unset($old['normalized'],$old['order_attribution']);
                }
                $mark('refresh');
                $lastModel=null;$modelTiming=[];
                $trackedRead=static function(string $model,array $domain,array $fields)use($read,$mark,&$lastModel,&$modelTiming):iterable{
                    if($lastModel!==$model){$lastModel=$model;$mark('refresh:'.$model);}
                    $start=hrtime(true);$count=0;
                    try { foreach($read($model,$domain,$fields) as $row){$count++;yield $row;} }
                    finally {
                        $modelTiming[$model]['queries']=($modelTiming[$model]['queries']??0)+1;
                        $modelTiming[$model]['rows']=($modelTiming[$model]['rows']??0)+$count;
                        $modelTiming[$model]['seconds']=($modelTiming[$model]['seconds']??0)+(hrtime(true)-$start)/1e9;
                    }
                };
                $payload=ReceiptSnapshot::refresh($trackedRead,$old);unset($old);
                $payload['meta']['model_timing']=$modelTiming;
                error_log('Receipt acquisition: '.json_encode(['linked_mode'=>$payload['meta']['linked_mode']??null,'models'=>$modelTiming]));
                $mark('normalize');
                $payload['normalized']=(new ReceiptNormalizer())->normalize($payload);
                $payload['meta']['normalization']=$payload['normalized']['summary'];
                $meta=$payload['meta'];
                $mark('order_attribution');
                $payload['order_attribution']=ReceiptOrderAttribution::collect($payload['models']['purchase.order'],$read);
                $mark('publish_raw');
                CacheWriter::write($path,$payload);
                $mark('publish_dashboard');
                try { ReceiptDashboard::publish($directory,$payload); } catch(Throwable $e) { error_log('Receipt dashboard publication failed: '.get_class($e)); $meta['dashboard_error']=true; }
                unset($payload);
                CacheWriter::write($statusPath,['state'=>empty($meta['dashboard_error'])?'ok':'error','last_success'=>$meta,'phase'=>$phase,'elapsed_seconds'=>round(microtime(true)-$started,1)]);
                $finished=true;
                return ['ok'=>empty($meta['dashboard_error']),'message'=>(empty($meta['dashboard_error'])?'Recepciones: ':'Recepciones: proyección no actualizada. ').$meta['counts']['stock.picking']['total'].' documentos vinculados/candidatos, '.$meta['counts']['stock.move']['total'].' movimientos.','meta'=>$meta];
            }catch(Throwable $e){
                $finished=true;
                error_log('ReceiptSync failed: '.get_class($e).' phase='.($phase??'unknown').' code='.$e->getCode());
                try{CacheWriter::write($statusPath,['state'=>'error','phase'=>$phase??'unknown','code'=>'EXCEPTION','failed_at_utc'=>gmdate('Y-m-d H:i:s'),'last_success'=>$last]);}catch(Throwable $ignored){}
                return ['ok'=>false,'message'=>'Recepciones: error de sincronización; se conserva la última publicación válida.'];
            }
        }finally{fclose($lock);}
    }
}
