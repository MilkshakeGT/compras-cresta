<?php
declare(strict_types=1);
require_once __DIR__.'/ReportQuery.php';
require_once __DIR__.'/../../CacheWriter.php';

/** Private or internally shared templates; never stores report results. */
final class ReportDesignStore
{
    public function __construct(private string $directory) {}
    private function visible(string $base,array $own,array $user): array
    {
        $result=[];
        foreach ($own as $item) {
            $item['visibility']=$item['visibility']??'private';$item['editable']=true;
            $result[]=$item;
        }
        foreach (glob($this->directory.'/report-designs-*.json') ?: [] as $path) {
            if ($path===$base.'.json' || !preg_match('/^report-designs-[a-f0-9]{64}\\.json$/D',basename($path)) || is_link($path)) continue;
            $items=json_decode((string)file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
            if (!is_array($items)) throw new RuntimeException('Diseños inválidos.');
            foreach ($items as $item) {
                if (($item['visibility']??'private')!=='public') continue;
                $item['editable']=false;$result[]=$item;
            }
        }
        if(!ModulePermissions::allows($user,'receipts'))$result=array_values(array_filter($result,static fn($item)=>($item['query']['model']??null)!==ReceiptReportSource::MODEL));
        usort($result,static fn($a,$b)=>($b['editable']<=>$a['editable'])?:strnatcasecmp($a['name'],$b['name'])?:strcmp($a['id'],$b['id']));
        return $result;
    }

    public function handle(array $user,array $input): array
    {
        if (!ModulePermissions::allows($user,'reports')) throw new DomainException('Acceso denegado.');
        $owner=$user['username']??null;
        if (!is_string($owner)||$owner==='') throw new DomainException('Usuario inválido.');
        $base=$this->directory.'/report-designs-'.hash('sha256',$owner);
        $lock=fopen($this->directory.'/report-designs-global.lock','c');
        if (!$lock) throw new RuntimeException('No se pudo abrir el almacenamiento.');
        try {
            if (!flock($lock,LOCK_EX)) throw new RuntimeException('No se pudo bloquear el almacenamiento.');
            $path=$base.'.json';
            $items=is_file($path)?json_decode((string)file_get_contents($path),true,32,JSON_THROW_ON_ERROR):[];
            if (!is_array($items)) throw new RuntimeException('Diseños inválidos.');
            $op=$input['op']??'list';
            if ($op==='list') return ['items'=>$this->visible($base,$items,$user)];
            $id=$input['id']??null;
            if ($id!==null && (!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)||!isset($items[$id]))) throw new InvalidArgumentException('Diseño inexistente.');
            if ($op==='delete') {
                if ($id===null) throw new InvalidArgumentException('Selecciona un diseño.');
                unset($items[$id]);
            } elseif ($op==='save') {
                $name=$input['name']??null;$query=$input['query']??null;
                $visibility=$input['visibility']??($items[$id]['visibility']??'private');
                if (!in_array($visibility,['private','public'],true)) throw new InvalidArgumentException('Visibilidad inválida.');
                if (!is_string($name)||trim($name)===''||mb_strlen($name)>100||!is_array($query)) throw new InvalidArgumentException('Nombre o consulta inválidos.');
                $query=array_intersect_key($query,array_flip(['model','fields','filters','sort']));
                $query['timezone']=ReportDateTime::ZONE;
                // Validate with an empty schema, without loading business data.
                $empty=['source'=>'odoo_api','schema_v'=>1,'coverage'=>[],'models'=>array_fill_keys(array_keys(RelationalSnapshot::MODELS),[])];
                if(($query['model']??null)===ReceiptReportSource::MODEL){
                    if(!ModulePermissions::allows($user,'receipts'))throw new DomainException('No tienes acceso a Recepciones.');
                    $empty=ReceiptReportSource::snapshot(['rows'=>[]]);
                }
                (new ReportQuery($empty,['role'=>'manager']))->execute($query);
                if ($id===null && count($items)>=50) throw new InvalidArgumentException('Máximo 50 diseños por cuenta.');
                $id??=bin2hex(random_bytes(16));
                $labels=$input['labels']??[];
                if (!is_array($labels)||strlen(json_encode($labels,JSON_THROW_ON_ERROR))>32768) throw new InvalidArgumentException('Etiquetas inválidas.');
                // Labels are untrusted display hints owned by this account, not authorization.
                $items[$id]=['id'=>$id,'name'=>trim($name),'query'=>$query,'labels'=>$labels,'visibility'=>$visibility,'author'=>(string)($user['display_name']??$owner),'updated_at'=>date('Y-m-d H:i:s')];
            } else throw new InvalidArgumentException('Operación inválida.');
            CacheWriter::write($path,$items);
            return ['items'=>$this->visible($base,$items,$user),'id'=>$id];
        } finally { fclose($lock); }
    }
}
