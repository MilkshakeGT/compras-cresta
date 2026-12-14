<?php
declare(strict_types=1);

/** Temporary, bounded, read-only Odoo price discovery. */
final class PriceDiscovery
{
    public const FIELDS = [
        'purchase.order'=>['id','state','company_id','company_select','currency_id','currency_rate','partner_id','assigned_to','date_order','date_approve','create_date','write_date','order_line','autorizador_1','autorizador_2'],
        'purchase.order.line'=>['id','order_id','product_id','product_qty','product_uom','product_uom_id','price_unit','price_subtotal','discount','display_type','create_date','write_date'],
        'product.product'=>['id','uom_id','uom_po_id','type','active'],
        'uom.uom'=>['id','name','category_id','factor','factor_inv','relative_uom_id','relative_factor','rounding','active'],
        'res.currency'=>['id','name','rounding','active'],
        'res.currency.rate'=>['id','name','currency_id','company_id','rate','company_rate','inverse_company_rate'],
        'res.company'=>['id','currency_id'],
    ];

    public static function inspect(string $model, callable $rpc): array
    {
        if (!isset(self::FIELDS[$model])) throw new InvalidArgumentException('Modelo no permitido.');
        $meta=$rpc($model,'fields_get',[],['attributes'=>['type','relation','selection','store','readonly']]);
        if (!is_array($meta)||!isset($meta['id'])) throw new RuntimeException('Metadatos no disponibles.');
        $fields=array_values(array_intersect(self::FIELDS[$model],array_keys($meta)));
        $result=['fields'=>array_intersect_key($meta,array_fill_keys($fields,true)),
            'missing'=>array_values(array_diff(self::FIELDS[$model],$fields)), 'probes'=>[]];
        $since=gmdate('Y-m-d H:i:s',time()-365*86400);
        $domains=['recent'=>[]];
        if ($model==='purchase.order' && isset($meta['state'],$meta['date_approve'])) {
            $domains['approved_365']=[['state','in',['purchase','done']],['date_approve','>=',$since]];
            $domains['pending']=[['state','in',['to approve','approval_2']]];
            $domains['oldest_approved']=[['state','in',['purchase','done']],['date_approve','!=',false]];
        }
        if ($model==='purchase.order.line' && isset($meta['order_id'])) {
            $domains['approved_365']=[['order_id.state','in',['purchase','done']],['order_id.date_approve','>=',$since]];
        }
        if ($model==='res.currency.rate' && isset($meta['name'])) {
            $domains['rates_365']=[['name','>=',substr($since,0,10)]];
        }
        foreach ($domains as $label=>$domain) {
            $probe=['domain'=>$domain];
            try {
                $count=$rpc($model,'search_count',[$domain],[]);
                if (!is_int($count)||$count<0) throw new RuntimeException();
                $probe['count']=$count;
            } catch (Throwable $e) { $probe['count_error']='Conteo no disponible.'; }
            try {
                $limit=20;
                $order=$label==='oldest_approved'?'date_approve asc, id asc':'id desc';
                $rows=$rpc($model,'search_read',[$domain],['fields'=>$fields,'limit'=>$limit,'order'=>$order]);
                if (!is_array($rows)||!array_is_list($rows)||count($rows)>$limit) throw new RuntimeException();
                $probe['rows']=$rows;
                $probe['sample_only']=true;
            } catch (Throwable $e) { $probe['read_error']='Lectura no disponible.'; }
            $result['probes'][$label]=$probe;
        }
        return $result;
    }
}
