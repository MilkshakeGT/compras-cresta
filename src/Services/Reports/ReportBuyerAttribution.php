<?php
declare(strict_types=1);

/** Same ownership attribution as the analytical cache; no invented buyer IDs. */
final class ReportBuyerAttribution
{
    public const PARENTS=['purchase.request'=>['records','id'],'purchase.order'=>['spend_records','oc_odoo']];
    public const LINES=['purchase.request.line'=>['request_id','purchase.request'],'purchase.order.line'=>['order_id','purchase.order']];

    public static function norm(string $value): string
    {
        $s=mb_strtolower(trim($value),'UTF-8');
        $s=strtr($s,['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ä'=>'a','ë'=>'e','ï'=>'i','ö'=>'o','ü'=>'u','ñ'=>'n']);
        return preg_replace('/\s+/',' ',$s);
    }

    public static function build(array $models,array $main): array
    {
        $result=[];
        foreach (self::PARENTS as $model=>[$collection,$key]) {
            $owners=[];$names=[];
            foreach ($main[$collection]??[] as $row) {
                $name=self::norm((string)($row[$key]??''));
                $label=trim((string)($row['comprador']??''));
                if ($name!=='') $owners[$name][self::norm($label)]=$label;
            }
            foreach ($models[$model] as $row) {
                $name=self::norm((string)($row['name']??''));
                $names[$name]=($names[$name]??0)+1;
            }
            foreach ($models[$model] as $row) {
                $name=self::norm((string)($row['name']??''));
                $buyers=$owners[$name]??[];
                if ($name!=='' && ($names[$name]??0)===1 && count($buyers)===1) {
                    $label=reset($buyers);
                    if ($label!=='') $result[$model][$row['id']]=$label;
                }
            }
        }
        return $result;
    }

    public static function value(array $index,string $model,array $row): ?string
    {
        if (isset(self::LINES[$model])) {
            [$field,$parent]=self::LINES[$model];
            $id=$row[$field]??null;
            if (is_array($id)) $id=$id[0]??null;
            return is_int($id)?($index[$parent][$id]??null):null;
        }
        return $index[$model][$row['id']]??null;
    }
}
