<?php
declare(strict_types=1);
require_once __DIR__.'/../../Security/ModulePermissions.php';

final class AlertDashboard
{
    public const STATES=['pending','investigating','justified','corrected','escalated','closed'];

    private static function read(string $dir): array
    {
        $path=$dir.'/price_alerts.json';
        if(!is_file($path)) throw new RuntimeException('Alert ledger unavailable');
        $data=json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
        if(($data['schema']??null)!==1||!is_array($data['alerts']??null)) throw new RuntimeException('Invalid ledger');
        return $data;
    }

    public static function referenceIds(string $dir,array $user,mixed $id): array
    {
        if(!ModulePermissions::allows($user,'alerts')||empty($user['username'])||!is_string($id)||!preg_match('/^[a-f0-9]{64}$/D',$id))throw new InvalidArgumentException('Invalid alert');
        $a=self::read($dir)['alerts'][$id]??null;
        if(!$a)throw new InvalidArgumentException('Unknown alert');
        return array_values(array_unique(array_filter(array_column($a['evaluation']['references']??[],'order_id'),fn($v)=>is_int($v)&&$v>0)));
    }

    public static function handle(string $dir,array $user,array $input): array
    {
        if(!ModulePermissions::allows($user,'alerts')||empty($user['username'])) throw new InvalidArgumentException('Alert access required');
        if(in_array($input['op']??null,['exclusions','exclusion_update'],true)){
            if(($user['role']??null)!=='manager')throw new InvalidArgumentException('Manager required');
            require_once __DIR__.'/PriceExclusions.php';
            return PriceExclusions::handle($dir,$user,$input,self::read($dir)['alerts']);
        }
        if(in_array($input['op']??null,['notifications','notification_read'],true)){
            require_once __DIR__.'/AlertNotifications.php';
            return AlertNotifications::handle($dir,$user,$input,self::read($dir)['alerts']);
        }
        if(($input['op']??'list')==='list'){
            $data=self::read($dir);
            return ['watermark'=>$data['watermark']??null,'alerts'=>array_values($data['alerts'])];
        }
        $id=$input['id']??null;$status=$input['status']??null;$note=$input['note']??null;
        if(($input['op']??null)!=='update'||!is_string($id)||!preg_match('/^[a-f0-9]{64}$/D',$id)||!in_array($status,self::STATES,true)||!is_string($note)||trim($note)===''||strlen($note)>4000) throw new InvalidArgumentException('Invalid review');
        $lock=fopen($dir.'/price_alerts.lock','c');
        if(!$lock) throw new RuntimeException('Lock unavailable');
        try{
            if(!flock($lock,LOCK_EX|LOCK_NB)) throw new RuntimeException('Ledger busy');
            $data=self::read($dir);
            if(!isset($data['alerts'][$id])) throw new InvalidArgumentException('Unknown alert');
            $alert=&$data['alerts'][$id];
            if(($input['expected']??null)!==($alert['status']??null)||($input['version']??0)!==count($alert['audit']??[])) throw new InvalidArgumentException('Review changed');
            $alert['audit'][]=['from'=>$alert['status'],'to'=>$status,'note'=>trim($note),'actor'=>$user['username'],'at'=>gmdate(DATE_ATOM)];
            $alert['status']=$status;
            $tmp=tempnam($dir,'price-alert-');
            if($tmp===false) throw new RuntimeException('Temporary file unavailable');
            try{
                chmod($tmp,0600);
                $json=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
                if(file_put_contents($tmp,$json)!==strlen($json)||!rename($tmp,$dir.'/price_alerts.json')) throw new RuntimeException('Publication failed');
            }finally{if(is_file($tmp))unlink($tmp);}
            return $alert;
        }finally{fclose($lock);}
    }
}
