<?php
declare(strict_types=1);
require_once __DIR__.'/ReceiptSnapshot.php';
require_once __DIR__.'/ReceiptNormalizer.php';
require_once __DIR__.'/ReceiptDashboard.php';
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
                $old=null;
                if(!$rebuild&&is_file($path)){
                    $old=json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
                    if(!is_array($old)) throw new RuntimeException('Caché de recepciones inválida.');
                }
                $payload=ReceiptSnapshot::refresh($read,$old);unset($old);
                $payload['normalized']=(new ReceiptNormalizer())->normalize($payload);
                $payload['meta']['normalization']=$payload['normalized']['summary'];
                $meta=$payload['meta'];
                $dashboard=ReceiptDashboard::project($payload);
                CacheWriter::write($path,$payload);unset($payload);
                try { CacheWriter::write($directory.'/'.ReceiptDashboard::FILE,$dashboard); } catch(Throwable $e) { error_log('Receipt dashboard publication failed: '.get_class($e)); $meta['dashboard_error']=true; }
                unset($dashboard);
                CacheWriter::write($statusPath,['state'=>'ok','last_success'=>$meta]);
                return ['ok'=>true,'message'=>'Recepciones: '.$meta['counts']['stock.picking']['total'].' documentos vinculados/candidatos, '.$meta['counts']['stock.move']['total'].' movimientos.','meta'=>$meta];
            }catch(Throwable $e){
                error_log('ReceiptSync failed: '.get_class($e));
                try{CacheWriter::write($statusPath,['state'=>'error','failed_at_utc'=>gmdate('Y-m-d H:i:s'),'last_success'=>$last]);}catch(Throwable $ignored){}
                return ['ok'=>false,'message'=>'Recepciones: error de sincronización; se conserva la última publicación válida.'];
            }
        }finally{fclose($lock);}
    }
}
