<?php
declare(strict_types=1);

final class PriceNormalizer
{
    /** Odoo factor: quantity in reference UOM = quantity / factor. */
    public static function normalize(array $line, array $units, int $baseUnit): ?array
    {
        $qty=$line['quantity']??null; $subtotal=$line['subtotal']??null;
        $source=$units[$line['uom_id']??0]??null; $target=$units[$baseUnit]??null;
        if (!is_numeric($qty)||!is_numeric($subtotal)||!$source||!$target) return null;
        $a=$source['factor']??null; $b=$target['factor']??null;
        if (!is_numeric($a)||!is_numeric($b)||!isset($source['category_id'],$target['category_id'])||
            $source['category_id']!==$target['category_id']||$source['category_id']<=0) return null;
        foreach ([$qty,$subtotal,$a,$b] as $v) if (!is_finite((float)$v)||(float)$v<=0) return null;
        $q=(float)$qty/(float)$a*(float)$b;
        if (!is_finite($q)||$q<=0) return null;
        $p=(float)$subtotal/$q;
        if (!is_finite($p)||$p<=0) return null;
        return ['quantity'=>$q,'subtotal'=>(float)$subtotal,'price'=>$p,'uom_id'=>$baseUnit];
    }
}
