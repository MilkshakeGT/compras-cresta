<?php
declare(strict_types=1);
final class PriceExclusions
{
    private static function read(string $dir): array
    {
        $p=$dir.'/price_exclusions.json';
        $s=is_file($p)?json_decode((string)file_get_contents($p),true,512,JSON_THROW_ON_ERROR):['active'=>[],'audit'=>[]];
        if(!is_array($s['active']??null)||!is_array($s['audit']??null))throw new RuntimeException('Invalid exclusions');
        return $s;
    }
    public static function ids(string $dir): array{return array_map('intval',array_keys(self::read($dir)['active']));}
    public static function handle(string $dir,array $user,array $q,array $alerts): array
    {
        if(($user['role']??null)!=='manager'||empty($user['username']))throw new InvalidArgumentException('Manager required');
        if(($q['op']??null)==='exclusions')return self::read($dir);
        $id=$q['line_id']??null;$note=$q['note']??null;$exclude=$q['exclude']??null;
        if(!is_int($id)||$id<=0||!is_bool($exclude)||!is_string($note)||trim($note)===''||strlen($note)>4000)throw new InvalidArgumentException('Invalid exclusion');
        $lock=fopen($dir.'/price_exclusions.lock','c');
        if(!$lock)throw new RuntimeException('Exclusion lock unavailable');
        try{
            if(!flock($lock,LOCK_EX))throw new RuntimeException('Exclusion lock unavailable');
            $s=self::read($dir);
            $ref=null;
            foreach(($alerts[$q['id']??'']['evaluation']['references']??[]) as $r)if(($r['line_id']??null)===$id){$ref=$r;break;}
            if($exclude&&!$ref)throw new InvalidArgumentException('Unknown historical reference');
            if(isset($s['active'][$id])===$exclude)return $s;
            $event=['line_id'=>$id,'exclude'=>$exclude,'note'=>trim($note),'actor'=>$user['username'],'at'=>gmdate(DATE_ATOM),'reference'=>$ref??$s['active'][$id]['reference']];
            if($exclude)$s['active'][$id]=$event;else unset($s['active'][$id]);
            $s['audit'][]=$event;
            $tmp=tempnam($dir,'price-exclusion-');
            if($tmp===false)throw new RuntimeException('Temporary file unavailable');
            try{chmod($tmp,0600);$json=json_encode($s,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);if(file_put_contents($tmp,$json)!==strlen($json)||!rename($tmp,$dir.'/price_exclusions.json'))throw new RuntimeException('Exclusion publication failed');}finally{if(is_file($tmp))unlink($tmp);}
            return $s;
        }finally{fclose($lock);}
    }
}
