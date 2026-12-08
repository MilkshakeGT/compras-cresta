<?php
declare(strict_types=1);
require_once __DIR__ . '/RelationResolver.php';

/** Private purchasing snapshot. Inventory is deliberately not loaded in this stage. */
final class RelationalSnapshot
{
    public const FILE = 'odoo_relational.json';
    public const MODELS = [
        'purchase.request' => ['id','name','state','create_date','write_date','company_id','company_select','requested_by','assigned_to','line_ids'],
        'purchase.order' => ['id','name','state','create_date','write_date','company_id','company_select','request_id','partner_id','currency_id','assigned_to','amount_total','order_line','picking_ids'],
        'purchase.request.line' => ['id','request_id','product_id','name','product_qty','product_uom_id','purchase_lines','write_date'],
        'purchase.order.line' => ['id','order_id','product_id','name','product_qty','product_uom','price_unit','price_total','price_subtotal','purchase_request_lines','move_ids','qty_received','qty_received_method','display_type','write_date'],
    ];

    /** A complete bounded read avoids stale deleted lines and orphaned parents. */
    public static function build(callable $read, string $from, string $to): array
    {
        $domain = [['create_date','>=',$from],['create_date','<=',$to]];
        $models = [];
        foreach (['purchase.request'=>'purchase.request.line','purchase.order'=>'purchase.order.line'] as $parent=>$child) {
            $models[$parent] = $read($parent,$domain,self::MODELS[$parent]);
            $models[$child] = [];
            $ids = array_column($models[$parent],'id');
            $foreign = $parent === 'purchase.request' ? 'request_id' : 'order_id';
            foreach (array_chunk($ids,500) as $chunk) {
                array_push($models[$child], ...$read($child,[[$foreign,'in',$chunk]],self::MODELS[$child]));
            }
        }
        $payload = ['source'=>'odoo_api','schema_v'=>1,'coverage'=>['utc_from'=>$from,'utc_to'=>$to,'inventory_loaded'=>false], 'models'=>$models];
        self::validate($payload);
        return $payload;
    }

    /** Reconcile lightweight ID/version manifests; fetch only new or changed rows.
     * Full manifests also detect deletions and changes of visibility or coverage.
     */
    public static function refresh(callable $read, string $from, string $to, ?array $previous): array
    {
        if ($previous !== null) {
            try { self::validate($previous); } catch (RuntimeException | InvalidArgumentException $e) { $previous = null; }
        }
        if ($previous === null || !empty($previous['coverage']['stale'])) return self::build($read, $from, $to);
        $models = [];
        $domain = [['create_date','>=',$from],['create_date','<=',$to]];
        foreach (['purchase.request'=>'purchase.request.line','purchase.order'=>'purchase.order.line'] as $parent=>$child) {
            $models[$parent] = self::reconcile($read, $parent, [$domain], $previous['models'][$parent]);
            $foreign = $parent === 'purchase.request' ? 'request_id' : 'order_id';
            $domains = array_map(fn($ids) => [[$foreign,'in',$ids]], array_chunk(array_column($models[$parent],'id'),500));
            $models[$child] = self::reconcile($read, $child, $domains, $previous['models'][$child]);
        }
        $payload = ['source'=>'odoo_api','schema_v'=>1,'coverage'=>['utc_from'=>$from,'utc_to'=>$to,'inventory_loaded'=>false], 'models'=>$models];
        self::validate($payload);
        return $payload;
    }

    private static function reconcile(callable $read, string $model, array $domains, array $old): array
    {
        $index = array_column($old, null, 'id');
        $manifest = [];
        foreach ($domains as $domain) {
            foreach ($read($model,$domain,['id','write_date']) as $row) {
                $id = $row['id'] ?? null;
                if (!is_int($id) || $id <= 0 || isset($manifest[$id]) || !is_string($row['write_date'] ?? null)) throw new RuntimeException('Manifiesto relacional inválido.');
                $manifest[$id] = $row['write_date'];
            }
        }
        $result = []; $changed = [];
        foreach ($manifest as $id=>$version) {
            if (isset($index[$id]) && ($index[$id]['write_date'] ?? null) === $version) $result[$id] = $index[$id];
            else $changed[] = $id;
        }
        foreach (array_chunk($changed,500) as $ids) {
            $expected = array_fill_keys($ids,true);
            foreach ($read($model,[['id','in',$ids]],self::MODELS[$model]) as $row) {
                $id = $row['id'] ?? null;
                if (!is_int($id) || !isset($expected[$id]) || ($row['write_date'] ?? null) !== $manifest[$id]) throw new RuntimeException('Odoo cambió durante la lectura relacional; reintentar sincronización.');
                $result[$id] = $row; unset($expected[$id]);
            }
            if ($expected) throw new RuntimeException('Registros relacionales desaparecieron durante la lectura.');
        }
        ksort($result,SORT_NUMERIC);
        return array_values($result);
    }

    public static function validate(array $payload): RelationResolver
    {
        if (($payload['source']??null)!=='odoo_api' || ($payload['schema_v']??null)!==1 || !is_array($payload['coverage']??null) || !is_array($payload['models']??null)) throw new RuntimeException('Caché relacional inválida.');
        foreach (self::MODELS as $model=>$fields) {
            if (!is_array($payload['models'][$model]??null) || !array_is_list($payload['models'][$model])) throw new RuntimeException('Modelo relacional ausente.');
            foreach ($payload['models'][$model] as $row) {
                if (!is_array($row) || array_diff($fields,array_keys($row))) throw new RuntimeException('Campos relacionales incompletos.');
            }
        }
        $resolver = new RelationResolver($payload['models'], false);
        foreach (['purchase.request.line'=>'request_id','purchase.order.line'=>'order_id'] as $model=>$field) {
            foreach ($payload['models'][$model] as $row) {
                $relation = $resolver->related($model,$row['id'],$field);
                if (count($relation['rows'])!==1 || $relation['missing_ids']) throw new RuntimeException('Línea sin documento padre en caché relacional.');
            }
        }
        return $resolver;
    }
}
