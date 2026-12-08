<?php
declare(strict_types=1);

/** Stage 8 only: bounded read-only evidence, not a receipt classification engine. */
final class InventoryDiscovery
{
    public const FIELDS=[
        'stock.picking.type'=>['id','name','code','company_id','warehouse_id','default_location_src_id','default_location_dest_id','active','return_picking_type_id'],
        'stock.location'=>['id','name','complete_name','usage','company_id','location_id','active','scrap_location','return_location'],
        'stock.picking'=>['id','name','state','picking_type_id','picking_type_code','company_id','partner_id','origin','purchase_id','backorder_id','location_id','location_dest_id','scheduled_date','date_done','create_date','write_date','move_ids','move_ids_without_package','return_id','return_ids'],
        'stock.move'=>['id','name','state','picking_id','purchase_line_id','product_id','product_uom','product_uom_qty','quantity','quantity_done','product_qty','date','create_date','write_date','company_id','location_id','location_dest_id','origin_returned_move_id','returned_move_ids','move_line_ids','scrapped','to_refund','picked'],
        'stock.move.line'=>['id','move_id','picking_id','product_id','product_uom_id','quantity','qty_done','quantity_product_uom','reserved_uom_qty','state','date','write_date','company_id','location_id','location_dest_id','lot_id','picked'],
        'purchase.order'=>['id','name','state','company_id','picking_ids','order_line','date_order','date_approve','write_date'],
        'purchase.order.line'=>['id','order_id','product_id','product_qty','product_uom','qty_received','qty_received_method','move_ids','date_planned','write_date'],
        'uom.uom'=>['id','name','category_id','uom_type','factor','factor_inv','rounding','active'],
    ];

    /** Callback receives only fixed model/method/arguments from this service. */
    public static function inspect(string $model,callable $rpc): array
    {
        if (!isset(self::FIELDS[$model])) throw new InvalidArgumentException('Modelo no permitido.');
        $meta=$rpc($model,'fields_get',[],['attributes'=>['string','type','relation','selection','required','store','readonly']]);
        if (!is_array($meta)||!isset($meta['id'])) throw new RuntimeException('Metadatos no disponibles.');
        $fields=array_values(array_intersect(self::FIELDS[$model],array_keys($meta)));
        $metadata=array_intersect_key($meta,array_fill_keys($fields,true));
        $missing=array_values(array_diff(self::FIELDS[$model],$fields));
        $probes=['recientes'=>[]];
        if ($model==='stock.picking') {
            if (isset($meta['picking_type_code'],$meta['state'])) {
                $probes['entradas_hechas']=[['picking_type_code','=','incoming'],['state','=','done']];
                $probes['salidas_hechas']=[['picking_type_code','=','outgoing'],['state','=','done']];
            }
            if (isset($meta['backorder_id'])) $probes['backorders']=[['backorder_id','!=',false]];
        }
        if ($model==='stock.move') {
            if (isset($meta['purchase_line_id'],$meta['state'])) $probes['compras_hechas']=[['purchase_line_id','!=',false],['state','=','done']];
            if (isset($meta['origin_returned_move_id'])) $probes['devoluciones']=[['origin_returned_move_id','!=',false]];
        }
        if ($model==='purchase.order'&&isset($meta['picking_ids'])) $probes['con_recepciones']=[['picking_ids','!=',false]];
        if ($model==='purchase.order.line'&&isset($meta['move_ids'])) $probes['con_movimientos']=[['move_ids','!=',false]];
        if ($model==='stock.move.line'&&isset($meta['state'])) $probes['hechas']=[['state','=','done']];
        $samples=[];
        foreach ($probes as $name=>$domain) {
            try {
                $limit=in_array($model,['stock.picking.type','stock.location','uom.uom'],true)?100:12;
                $rows=$rpc($model,'search_read',[$domain],['fields'=>$fields,'limit'=>$limit,'order'=>'id desc']);
                if (!is_array($rows)||!array_is_list($rows)||count($rows)>$limit) throw new RuntimeException('Muestra inválida.');
                $samples[$name]=['domain'=>$domain,'limit'=>$limit,'rows'=>$rows,'possibly_truncated'=>count($rows)===$limit];
            } catch (Throwable $e) {
                $samples[$name]=['domain'=>$domain,'error'=>'Consulta no disponible; revisar permisos o dominio.'];
            }
        }
        return ['model'=>$model,'fields'=>$metadata,'missing_candidates'=>$missing,'samples'=>$samples];
    }
}
