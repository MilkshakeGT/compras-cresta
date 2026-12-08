<?php
declare(strict_types=1);
require_once __DIR__.'/ReportQuery.php';
require_once __DIR__.'/../../CacheWriter.php';

/** Private per-account templates; never stores report results. */
final class ReportDesignStore
{
    public function __construct(private string $directory) {}
    public function handle(array $user,array $input): array
    {
        if (!ModulePermissions::allows($user,'reports')) throw new DomainException('Acceso denegado.');
        $owner=$user['username']??null;
        if (!is_string($owner)||$owner==='') throw new DomainException('Usuario inválido.');
        $base=$this->directory.'/report-designs-'.hash('sha256',$owner);
        $lock=fopen($base.'.lock','c');
        if (!$lock) throw new RuntimeException('No se pudo abrir el almacenamiento.');
        try {
            if (!flock($lock,LOCK_EX)) throw new RuntimeException('No se pudo bloquear el almacenamiento.');
            $path=$base.'.json';
            $items=is_file($path)?json_decode((string)file_get_contents($path),true,32,JSON_THROW_ON_ERROR):[];
            if (!is_array($items)) throw new RuntimeException('Diseños inválidos.');
            $op=$input['op']??'list';
            if ($op==='list') return ['items'=>array_values($items)];
            $id=$input['id']??null;
            if ($id!==null && (!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)||!isset($items[$id]))) throw new InvalidArgumentException('Diseño inexistente.');
            if ($op==='delete') {
                if ($id===null) throw new InvalidArgumentException('Selecciona un diseño.');
                unset($items[$id]);
            } elseif ($op==='save') {
                $name=$input['name']??null;$query=$input['query']??null;
                if (!is_string($name)||trim($name)===''||mb_strlen($name)>100||!is_array($query)) throw new InvalidArgumentException('Nombre o consulta inválidos.');
                $query=array_intersect_key($query,array_flip(['model','fields','filters','sort']));
                $query['timezone']=ReportDateTime::ZONE;
                // Validate with an empty schema, without loading business data.
                $empty=['source'=>'odoo_api','schema_v'=>1,'coverage'=>[],'models'=>array_fill_keys(array_keys(RelationalSnapshot::MODELS),[])];
                (new ReportQuery($empty,['role'=>'manager']))->execute($query);
                if ($id===null && count($items)>=50) throw new InvalidArgumentException('Máximo 50 diseños por cuenta.');
                $id??=bin2hex(random_bytes(16));
                $labels=$input['labels']??[];
                if (!is_array($labels)||strlen(json_encode($labels,JSON_THROW_ON_ERROR))>32768) throw new InvalidArgumentException('Etiquetas inválidas.');
                // Labels are untrusted display hints owned by this account, not authorization.
                $items[$id]=['id'=>$id,'name'=>trim($name),'query'=>$query,'labels'=>$labels,'updated_at'=>date('Y-m-d H:i:s')];
            } else throw new InvalidArgumentException('Operación inválida.');
            CacheWriter::write($path,$items);
            return ['items'=>array_values($items),'id'=>$id];
        } finally { fclose($lock); }
    }
}
