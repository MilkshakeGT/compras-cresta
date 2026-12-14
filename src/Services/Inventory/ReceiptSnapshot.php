<?php
declare(strict_types=1);

/** Raw documentary acquisition only. No inventory balances or compliance rules. */
final class ReceiptSnapshot
{
    public const FILE='odoo_receipts.json';
    public const FIELDS=[
        'stock.move'=>['id','name','state','picking_id','purchase_line_id','product_id','product_uom','product_uom_qty','quantity','product_qty','date','create_date','write_date','company_id','location_id','location_dest_id','origin_returned_move_id','returned_move_ids','move_line_ids','scrapped','to_refund','picked'],
        'stock.picking'=>['id','name','state','picking_type_id','company_id','partner_id','origin','backorder_id','location_id','location_dest_id','scheduled_date','date_done','create_date','write_date','move_ids','return_id','return_ids'],
        'stock.move.line'=>['id','move_id','picking_id','product_id','product_uom_id','quantity','quantity_product_uom','state','date','write_date','company_id','location_id','location_dest_id','lot_id','picked'],
        'purchase.order.line'=>['id','order_id','product_id','product_qty','product_uom','qty_received','qty_received_method','move_ids','date_planned','write_date'],
        'purchase.order'=>['id','name','state','company_id','picking_ids','order_line','date_order','date_approve','write_date'],
        'stock.picking.type'=>['id','name','code','company_id','warehouse_id','default_location_src_id','default_location_dest_id','active','return_picking_type_id'],
        'stock.location'=>['id','name','complete_name','usage','company_id','location_id','active','scrap_location','return_location'],
        'uom.uom'=>['id','name','category_id','uom_type','factor','factor_inv','rounding','active'],
    ];
    public const ORDER_ATTRIBUTION_FIELDS=['request_id','follower_id','user_id','company_select','partner_id','currency_id','create_date','sap_date'];
    private const BATCH=2000;
    private const RECONCILE_SECONDS=3600;

    private static function id(mixed $v): ?int
    {
        if (is_array($v)) $v=$v[0]??null;
        return is_int($v)&&$v>0?$v:null;
    }

    private static function refs(array $rows,string $field): array
    {
        $ids=[];
        foreach ($rows as $r) if (($id=self::id($r[$field]??null))!==null) $ids[$id]=true;
        return array_keys($ids);
    }

    private static function domains(string $field,array $ids): array
    {
        return array_map(static fn($chunk)=>[[$field,'in',$chunk]],array_chunk(array_values(array_unique($ids)),self::BATCH));
    }

    private static function rows(callable $read,string $model,array $domains,array $fields): array
    {
        $result=[];
        foreach ($domains as $domain) foreach ($read($model,$domain,$fields) as $row) {
            if (!is_array($row)||array_diff($fields,array_keys($row))||!is_int($row['id']??null)||$row['id']<=0||isset($result[$row['id']])) throw new RuntimeException('Respuesta de recepciones inválida.');
            $result[$row['id']]=$row;
        }
        ksort($result,SORT_NUMERIC);
        return $result;
    }

    private static function reconcile(callable $read,string $model,array $domains,array $old,array &$stats): array
    {
        $manifest=self::rows($read,$model,$domains,['id','write_date']);
        $index=array_column($old,null,'id');
        $result=[];$changed=[];
        foreach ($manifest as $id=>$row) {
            $version=$row['write_date'];
            if (!is_string($version)||$version==='') throw new RuntimeException('Versión de recepción inválida.');
            if (isset($index[$id])&&$index[$id]['write_date']===$version) $result[$id]=$index[$id];
            else $changed[]=$id;
        }
        $fresh=self::rows($read,$model,self::domains('id',$changed),self::FIELDS[$model]);
        if (count($fresh)!==count($changed)) throw new RuntimeException('Cambió el universo durante la consulta.');
        foreach ($fresh as $id=>$row) {
            if (!isset($manifest[$id])||$row['write_date']!==$manifest[$id]['write_date']) throw new RuntimeException('Cambió un documento durante la consulta.');
            $result[$id]=$row;
        }
        $stats[$model]=['total'=>count($result),'fetched'=>count($fresh),'removed'=>count(array_diff_key($index,$manifest))];
        ksort($result,SORT_NUMERIC);
        return array_values($result);
    }

    private static function linked(callable $read,string $model,array $ids,array $old,array $fields,array $dirty,bool $full,array &$stats,string $since): array
    {
        if($full) {
            $rows=self::rows($read,$model,self::domains('id',$ids),$fields);
            $stats[$model]=['total'=>count($rows),'fetched'=>count($rows),'removed'=>count(array_diff(array_column($old,'id'),array_keys($rows)))];
            return $rows;
        }
        // Query recent changes once per model; retain only currently linked IDs.
        $index=array_column($old,null,'id');
        $wanted=array_fill_keys($ids,true);
        $recent=self::rows($read,$model,[[['write_date','>=',$since]]],['id','write_date']);
        $result=[];$changed=[];
        foreach($wanted as $id=>$_){
            if(isset($index[$id])&&!isset($dirty[$id])&&!isset($recent[$id])&&!array_diff($fields,array_keys($index[$id]))) $result[$id]=$index[$id];
            else $changed[]=$id;
        }
        $fresh=self::rows($read,$model,self::domains('id',$changed),$fields);
        self::completeRefs($fresh,$changed);
        foreach($fresh as $id=>$row) if(isset($recent[$id])&&$row['write_date']!==$recent[$id]['write_date']) throw new RuntimeException('Cambió un documento durante la consulta.');
        $result+=$fresh;
        $stats[$model]=['total'=>count($result),'fetched'=>count($fresh),'removed'=>count(array_diff_key($index,$wanted))];
        ksort($result,SORT_NUMERIC);return $result;
    }

    private static function dirtyRefs(array $old,array $new,string $field): array
    {
        $a=array_column($old,null,'id');$b=array_column($new,null,'id');$dirty=[];
        foreach(array_unique(array_merge(array_keys($a),array_keys($b))) as $id){
            if(($a[$id]??null)===($b[$id]??null)) continue;
            foreach([$a[$id]??[], $b[$id]??[]] as $row) if(($ref=self::id($row[$field]??null))!==null) $dirty[$ref]=true;
        }
        return $dirty;
    }

    private static function completeRefs(array $rows,array $expected): void
    {
        if (array_diff($expected,array_column($rows,'id'))) throw new RuntimeException('Relación de recepción no accesible.');
    }

    public static function validate(array $p): void
    {
        if (($p['source']??null)!=='odoo_api'||($p['schema_v']??null)!==1||!is_array($p['meta']??null)||!is_array($p['models']??null)) throw new RuntimeException('Caché de recepciones inválida.');
        foreach(self::FIELDS as $model=>$fields){
            $rows=$p['models'][$model]??null;
            if(!is_array($rows)||!array_is_list($rows)) throw new RuntimeException('Modelo de recepciones ausente.');
            $seen=[];
            foreach($rows as $row){
                if(!is_array($row)||array_diff($fields,array_keys($row))||!is_int($row['id']??null)||$row['id']<=0||isset($seen[$row['id']])) throw new RuntimeException('Registro de recepciones inválido.');
                $seen[$row['id']]=true;
            }
        }
    }

    public static function refresh(callable $read,?array $previous): array
    {
        if($previous!==null) self::validate($previous);
        $old=$previous['models']??[];$models=[];$stats=[];
        $started=gmdate('Y-m-d H:i:s');
        $watermark=$previous['meta']['linked_watermark_utc']??null;
        $stamp=is_string($watermark)?strtotime($watermark.' UTC'):false;
        $since=gmdate('Y-m-d H:i:s',($stamp===false?time():$stamp)-900);
        $lastFull=$previous['meta']['last_full_linked_utc']??null;
        $full=$stamp===false||$stamp>time()||!is_string($lastFull)||strtotime($lastFull.' UTC')<=time()-self::RECONCILE_SECONDS;
        // Acquire all linked purchase movements and return candidates; no purchase creation-date cutoff.
        // Unlinked returns are retained as candidates, never classified as purchases here.
        $domain=['|',['purchase_line_id','!=',false],['origin_returned_move_id','!=',false]];
        $models['stock.move']=self::reconcile($read,'stock.move',[$domain],$old['stock.move']??[],$stats);
        // Fetch missing ancestors of return candidates, even if no direct purchase link.
        $known=array_column($models['stock.move'],null,'id');
        for($depth=0;;$depth++){
            $missing=array_values(array_diff(self::refs($known,'origin_returned_move_id'),array_keys($known)));
            if(!$missing) break;
            if($depth>=32) throw new RuntimeException('Cadena de devolución demasiado profunda.');
            $ancestors=self::rows($read,'stock.move',self::domains('id',$missing),self::FIELDS['stock.move']);
            self::completeRefs($ancestors,$missing);
            $known+=$ancestors;
            $stats['stock.move']['fetched']+=count($ancestors);
        }
        ksort($known,SORT_NUMERIC);$models['stock.move']=array_values($known);
        $stats['stock.move']['total']=count($known);
        $stats['stock.move']['removed']=count(array_diff(array_column($old['stock.move']??[],'id'),array_keys($known)));
        unset($known,$ancestors);

        $moveIds=array_column($models['stock.move'],'id');
        $models['stock.move.line']=self::reconcile($read,'stock.move.line',self::domains('move_id',$moveIds),$old['stock.move.line']??[],$stats);
        // Re-read linked headers and purchase lines: computed relationships/quantities can change without a parent write_date.
        $pickingIds=self::refs($models['stock.move'],'picking_id');
        $dirtyMoves=self::dirtyRefs($old['stock.move.line']??[],$models['stock.move.line'],'move_id');
        $dirtyPickings=self::dirtyRefs($old['stock.move']??[],$models['stock.move'],'picking_id');
        $dirtyLines=self::dirtyRefs($old['stock.move']??[],$models['stock.move'],'purchase_line_id');
        foreach(array_merge($old['stock.move']??[],$models['stock.move']) as $move) if(isset($dirtyMoves[$move['id']])){
            if(($id=self::id($move['picking_id']))!==null)$dirtyPickings[$id]=true;
            if(($id=self::id($move['purchase_line_id']))!==null)$dirtyLines[$id]=true;
        }
        $headers=self::linked($read,'stock.picking',$pickingIds,$old['stock.picking']??[],self::FIELDS['stock.picking'],$dirtyPickings,$full,$stats,$since);
        self::completeRefs($headers,$pickingIds);
        for($depth=0;;$depth++){
            $missing=array_values(array_diff(array_unique(array_merge(self::refs($headers,'backorder_id'),self::refs($headers,'return_id'))),array_keys($headers)));
            if(!$missing) break;
            if($depth>=32) throw new RuntimeException('Cadena documental demasiado profunda.');
            $more=self::rows($read,'stock.picking',self::domains('id',$missing),self::FIELDS['stock.picking']);
            self::completeRefs($more,$missing);$headers+=$more;
            $stats['stock.picking']['fetched']+=count($more);
        }
        $stats['stock.picking']['total']=count($headers);
        $stats['stock.picking']['removed']=count(array_diff(array_column($old['stock.picking']??[],'id'),array_keys($headers)));
        ksort($headers,SORT_NUMERIC);$models['stock.picking']=array_values($headers);unset($headers,$more);
        $lineIds=self::refs($models['stock.move'],'purchase_line_id');
        $models['purchase.order.line']=array_values(self::linked($read,'purchase.order.line',$lineIds,$old['purchase.order.line']??[],self::FIELDS['purchase.order.line'],$dirtyLines,$full,$stats,$since));
        self::completeRefs($models['purchase.order.line'],$lineIds);
        $orderIds=self::refs($models['purchase.order.line'],'order_id');
        $models['purchase.order']=array_values(self::linked($read,'purchase.order',$orderIds,$old['purchase.order']??[],array_merge(self::FIELDS['purchase.order'],self::ORDER_ATTRIBUTION_FIELDS),self::dirtyRefs($old['purchase.order.line']??[],$models['purchase.order.line'],'order_id'),$full,$stats,$since));
        self::completeRefs($models['purchase.order'],$orderIds);
        foreach(['stock.picking.type','stock.location','uom.uom'] as $model) $models[$model]=array_values(self::rows($read,$model,[[]],self::FIELDS[$model]));
        foreach($models as $model=>$rows) if(!isset($stats[$model])) $stats[$model]=['total'=>count($rows),'fetched'=>count($rows),'removed'=>count(array_diff(array_column($old[$model]??[],'id'),array_column($rows,'id')))];
        $payload=['source'=>'odoo_api','schema_v'=>1,'meta'=>['mode'=>$previous===null?'historical':'incremental','published_at_utc'=>gmdate('Y-m-d H:i:s'),'last_full_linked_utc'=>$full?gmdate('Y-m-d H:i:s'):$lastFull,'linked_mode'=>$full?'full':'selective','linked_watermark_utc'=>$started,'coverage'=>'all_visible_purchase_moves_and_return_candidates','operational_coverage_confirmed'=>false,'counts'=>$stats],'models'=>$models];
        self::validate($payload);return $payload;
    }
}
