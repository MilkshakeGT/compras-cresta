<?php
declare(strict_types=1);
require_once __DIR__.'/PriceEngine.php';
require_once __DIR__.'/../IntercompanyExclusions.php';

/** Independent atomic ledger; no changes to the published purchasing cache. */
final class PriceLedger
{
    public static function run(string $dir, callable $evaluate, DateTimeImmutable $at, ?callable $resolveBuyers=null): array
    {
        $path=$dir.'/price_alerts.json';
        $lock=fopen($dir.'/price_alerts.lock','c');
        if (!$lock) throw new RuntimeException('Alert lock unavailable');
        try {
            if (!flock($lock,LOCK_EX|LOCK_NB)) return ['ok'=>true,'message'=>'Alertas: sincronización en curso.'];
            $state=is_file($path)?json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR):
                ['schema'=>1,'watermark'=>null,'lines'=>[],'alerts'=>[]];
            if (($state['schema']??null)!==1||!is_array($state['lines']??null)||!is_array($state['alerts']??null)) throw new RuntimeException('Invalid alert ledger');
            $corrected=0;
            if ($resolveBuyers!==null) {
                $ids=[];
                foreach($state['alerts'] as $alert) {
                    $o=$alert['source']['order']??[];
                    if(!array_key_exists('audit_buyer',$o)&&!isset($alert['buyer_attribution'])&&is_int($o['id']??null)&&$o['id']>0) $ids[]=$o['id'];
                }
                if($ids) {
                    $buyers=$resolveBuyers(array_values(array_unique($ids)));
                    foreach($state['alerts'] as &$alert) {
                        $o=$alert['source']['order']??[];
                        if(array_key_exists('audit_buyer',$o)||isset($alert['buyer_attribution'])||!array_key_exists($o['id']??0,$buyers)) continue;
                        $alert['buyer_attribution']=['buyer'=>$buyers[$o['id']],'resolved_at'=>$at->format(DATE_ATOM),'source'=>'odoo_current'];
                        $corrected++;
                    }
                    unset($alert);
                }
            }
            $count=0;
            foreach ($evaluate($state['watermark'],$at) as $row) {
                $id=(string)$row['line_id'];
                $fingerprint=hash('sha256',json_encode($row['revision'],JSON_THROW_ON_ERROR));
                if (($state['lines'][$id]['fingerprint']??null)===$fingerprint) continue;
                $state['lines'][$id]=['fingerprint'=>$fingerprint,'status'=>$row['evaluation']['status'],'evaluated_at'=>$at->format(DATE_ATOM)];
                if ($row['evaluation']['status']==='alert') {
                    $key=hash('sha256',$id.':'.$fingerprint.':'.$at->format(DATE_ATOM));
                    $state['alerts'][$key]=['id'=>$key,'created_at'=>$at->format(DATE_ATOM),'status'=>'pending','source'=>$row['source'],'evaluation'=>$row['evaluation']];
                    $count++;
                }
            }
            $state['watermark']=$at->format('Y-m-d H:i:s');
            $tmp=tempnam($dir,'price-alert-');
            if ($tmp===false) throw new RuntimeException('Alert temporary file unavailable');
            try {
                chmod($tmp,0600);
                $json=json_encode($state,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
                if (file_put_contents($tmp,$json)!==strlen($json)||!rename($tmp,$path)) throw new RuntimeException('Alert publication failed');
            } finally {if(is_file($tmp)) unlink($tmp);}
            return ['ok'=>true,'created'=>$count,'message'=>'Alertas: '.$count.' nuevas; '.$corrected.' atribuciones corregidas.'];
        } finally {fclose($lock);}
    }
}
