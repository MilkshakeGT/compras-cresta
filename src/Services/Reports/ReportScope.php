<?php
declare(strict_types=1);
require_once __DIR__.'/../../Security/ModulePermissions.php';

/** Fail closed on missing or ambiguous ownership. Same generation as relational data. */
final class ReportScope
{
    private static function norm(string $value): string
    {
        $s=mb_strtolower(trim($value),'UTF-8');
        $s=strtr($s,['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ä'=>'a','ë'=>'e','ï'=>'i','ö'=>'o','ü'=>'u','ñ'=>'n']);
        return preg_replace('/\s+/',' ',$s);
    }

    public static function apply(array $snapshot,array $main,array $user): array
    {
        if (!ModulePermissions::allows($user,'reports')) throw new DomainException('Acceso denegado.');
        if (($user['role']??null)==='manager') return $snapshot;
        $allowed=[];
        foreach ($user['odoo_buyers']??[] as $name) if (is_string($name)&&self::norm($name)!=='') $allowed[self::norm($name)]=true;
        $models=$snapshot['models'];
        $parents=[];
        foreach (['purchase.request'=>['records','id'],'purchase.order'=>['spend_records','oc_odoo']] as $model=>[$collection,$key]) {
            $owners=[];$names=[];
            foreach ($main[$collection]??[] as $row) {
                $name=self::norm((string)($row[$key]??''));$buyer=self::norm((string)($row['comprador']??''));
                if ($name!=='') $owners[$name][$buyer]=true;
            }
            foreach ($models[$model] as $row) {
                $name=self::norm((string)($row['name']??''));
                $names[$name]=($names[$name]??0)+1;
            }
            $models[$model]=array_values(array_filter($models[$model],static function($row) use ($owners,$names,$allowed) {
                $name=self::norm((string)($row['name']??''));$buyers=$owners[$name]??[];
                return $name!=='' && ($names[$name]??0)===1 && count($buyers)===1 && isset($allowed[array_key_first($buyers)]);
            }));
            $parents[$model]=array_fill_keys(array_column($models[$model],'id'),true);
        }
        foreach (['purchase.request.line'=>['request_id','purchase.request'],'purchase.order.line'=>['order_id','purchase.order']] as $model=>[$field,$parent]) {
            $models[$model]=array_values(array_filter($models[$model],static function($row) use ($field,$parent,$parents) {
                $id=$row[$field]??null;if(is_array($id))$id=$id[0]??null;
                return is_int($id)&&isset($parents[$parent][$id]);
            }));
        }
        $snapshot['models']=$models;
        return $snapshot;
    }
}
