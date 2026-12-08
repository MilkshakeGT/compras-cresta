<?php
declare(strict_types=1);
require_once __DIR__ . '/RelationalSnapshot.php';
require_once __DIR__ . '/ReceiptReportSource.php';

/** Explicit reporting fields; technical relations and inventory are not selectable. */
final class QueryFieldCatalog
{
    public const FIELDS = [
        ReceiptReportSource::MODEL => ReceiptReportSource::FIELDS,
        'purchase.request' => ['id'=>'number','buyer'=>'text','name'=>'text','state'=>'text','create_date'=>'datetime','company_id'=>'reference','company_select'=>'reference','requested_by'=>'reference','assigned_to'=>'reference'],
        'purchase.order' => ['id'=>'number','buyer'=>'text','name'=>'text','state'=>'text','create_date'=>'datetime','company_id'=>'reference','company_select'=>'reference','partner_id'=>'reference','currency_id'=>'reference','assigned_to'=>'reference','amount_total'=>'number'],
        'purchase.request.line' => ['id'=>'number','buyer'=>'text','product_id'=>'reference','name'=>'text','product_qty'=>'number','product_uom_id'=>'reference'],
        'purchase.order.line' => ['id'=>'number','buyer'=>'text','product_id'=>'reference','name'=>'text','product_qty'=>'number','product_uom'=>'reference','price_unit'=>'number','price_total'=>'number','price_subtotal'=>'number','qty_received'=>'number','display_type'=>'text'],
    ];

    /** Only to-one paths: one output row per root ID, no fan-out. */
    public static function resolve(string $model, string $path): array
    {
        if (!isset(self::FIELDS[$model]) || strlen($path)>150) throw new InvalidArgumentException('Modelo o campo no admitido.');
        $parts = explode('.', $path);
        if (count($parts)>3) throw new InvalidArgumentException('Ruta demasiado profunda.');
        $field = array_pop($parts);
        $steps = [];
        foreach ($parts as $step) {
            [$target,$many] = FieldCatalog::relations($model)[$step] ?? throw new InvalidArgumentException('Relación no admitida.');
            if ($many || !isset(self::FIELDS[$target])) throw new InvalidArgumentException('Use el modelo de línea como origen; no se permiten expansiones múltiples.');
            $steps[] = [$model,$step];
            $model = $target;
        }
        $type = self::FIELDS[$model][$field] ?? throw new InvalidArgumentException('Campo no admitido.');
        return ['steps'=>$steps,'model'=>$model,'field'=>$field,'type'=>$type];
    }
}
