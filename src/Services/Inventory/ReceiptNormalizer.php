<?php
declare(strict_types=1);
require_once __DIR__.'/ReceiptSnapshot.php';

/** Documentary quantities only. No physical balances or compliance inference. */
final class ReceiptNormalizer
{
    private array $models=[];
    private static function id(mixed $v): ?int {
        if(is_array($v)) $v=$v[0]??null;
        return is_int($v)&&$v>0?$v:null;
    }
    private static function number(mixed $v): ?float {
        return (is_int($v)||is_float($v))&&is_finite((float)$v)?(float)$v:null;
    }
    private function get(string $model,mixed $id): ?array {
        return $this->models[$model][self::id($id)??0]??null;
    }
    private function convert(mixed $qty,mixed $from,mixed $to): ?float {
        $q=self::number($qty);$a=$this->get('uom.uom',$from);$b=$this->get('uom.uom',$to);
        if($q===null||$q<0||!$a||!$b||self::id($a['category_id'])===null||self::id($a['category_id'])!==self::id($b['category_id']))return null;
        $fa=self::number($a['factor']);$fb=self::number($b['factor']);
        if($fa===null||$fb===null||$fa<=0||$fb<=0)return null;
        $v=$q/$fa*$fb;return is_finite($v)?$v:null;
    }
    private function lineage(array $move): array {
        $seen=[];$lines=[];$current=$move;
        for($i=0;$i<64;$i++){
            $id=$current['id'];
            if(isset($seen[$id]))return [null,null,'return_cycle'];
            $seen[$id]=true;
            if(($line=self::id($current['purchase_line_id']))!==null)$lines[$line]=true;
            $parent=self::id($current['origin_returned_move_id']);
            if($parent===null){
                if(count($lines)!==1)return [null,null,count($lines)>1?'conflicting_purchase_line':'unlinked'];
                return [array_key_first($lines),$current,null];
            }
            $current=$this->get('stock.move',$parent);
            if(!$current)return [null,null,'missing_return_ancestor'];
        }
        return [null,null,'return_depth'];
    }
    private function direction(array $move): ?string {
        $src=$this->get('stock.location',$move['location_id'])['usage']??null;
        $dst=$this->get('stock.location',$move['location_dest_id'])['usage']??null;
        if($src==='supplier'&&in_array($dst,['internal','customer','transit'],true))return 'receipt';
        if($dst==='supplier'&&in_array($src,['internal','customer','transit'],true))return 'return';
        if($src==='internal'&&$dst==='internal')return 'internal';
        return null;
    }
    public function normalize(array $snapshot): array {
        ReceiptSnapshot::validate($snapshot);
        foreach($snapshot['models'] as $model=>$rows)$this->models[$model]=array_column($rows,null,'id');
        $lines=[];$events=[];$counts=[];
        foreach($this->models['purchase.order.line'] as $id=>$line){
            $lines[$id]=['line_id'=>$id,'order_id'=>self::id($line['order_id']),'product_id'=>self::id($line['product_id']),'uom_id'=>self::id($line['product_uom']),'ordered'=>self::number($line['product_qty']),'odoo_received'=>self::number($line['qty_received']),'method'=>$line['qty_received_method'],'gross'=>0.0,'returned'=>0.0,'net'=>0.0,'unresolved'=>0,'receipt_documents'=>[]];
        }
        foreach($this->models['stock.move'] as $id=>$move){
            [$lineId,$root,$issue]=$this->lineage($move);
            $line=$lineId!==null?$this->get('purchase.order.line',$lineId):null;
            $header=$this->get('stock.picking',$move['picking_id']);
            $direction=$this->direction($move);
            $kind='unresolved';$qty=null;
            if($issue===null&&!$line)$issue='missing_purchase_line';
            if($issue===null&&(!$header||!$this->get('purchase.order',$line['order_id'])))$issue='missing_document';
            if($issue===null&&(self::id($move['product_id'])===null||self::id($move['product_id'])!==self::id($line['product_id'])))$issue='product_mismatch';
            if($issue===null&&(self::id($move['company_id'])===null||self::id($move['company_id'])!==self::id($header['company_id'])||self::id($move['company_id'])!==self::id($this->get('purchase.order',$line['order_id'])['company_id'])))$issue='company_mismatch';
            if($issue===null){
                if($move['state']==='cancel'||$header['state']==='cancel')$kind='cancelled';
                elseif($move['state']!=='done')$kind='pending';
                elseif($header['state']!=='done')$issue='header_not_done';
                elseif($move['scrapped'])$kind='scrap';
                elseif($direction==='internal')$kind='internal';
                elseif($direction===null)$issue='unsupported_direction';
                elseif($direction==='return'&&(self::id($move['origin_returned_move_id'])===null||$this->direction($root)!=='receipt'||$root['state']!=='done'))$issue='unverified_return';
                elseif($direction==='receipt'&&self::id($move['origin_returned_move_id'])!==null&&($this->direction($root)!=='receipt'||$root['state']!=='done'))$issue='unverified_return_chain';
                else {
                    $qty=$this->convert($move['quantity'],$move['product_uom'],$line['product_uom']);
                    if($qty===null)$issue='invalid_quantity_or_uom';
                    elseif(!is_string($header['date_done'])||!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$header['date_done']))$issue='missing_effective_date';
                    else $kind=$direction;
                }
            }
            if($issue!==null){$kind='unresolved';$qty=null;}
            $dest=$this->get('stock.location',$move['location_dest_id'])['usage']??null;
            $events[]=['move_id'=>$id,'line_id'=>$lineId,'order_id'=>$line?self::id($line['order_id']):null,'picking_id'=>self::id($move['picking_id']),'kind'=>$kind,'issue'=>$issue,'state'=>$move['state'],'qty_original'=>self::number($move['quantity']),'uom_original'=>self::id($move['product_uom']),'qty_purchase_uom'=>$qty,'purchase_uom'=>$line?self::id($line['product_uom']):null,'date_done_utc'=>$header['date_done']??null,'backorder_id'=>self::id($header['backorder_id']??null),'origin_returned_move_id'=>self::id($move['origin_returned_move_id']),'to_refund'=>(bool)$move['to_refund'],'customer_destination_exception'=>$dest==='customer'&&$direction==='receipt'];
            $counts[$kind]=($counts[$kind]??0)+1;
            if($lineId!==null&&isset($lines[$lineId])){
                if($kind==='receipt'){$lines[$lineId]['gross']+=$qty;$lines[$lineId]['receipt_documents'][$header['id']]=true;}
                elseif($kind==='return')$lines[$lineId]['returned']+=$qty;
                elseif($kind==='unresolved')$lines[$lineId]['unresolved']++;
            }
        }
        foreach($lines as &$line){
            $line['net']=$line['gross']-$line['returned'];
            $line['receipt_documents']=array_keys($line['receipt_documents']);
            $line['delta_odoo']=$line['odoo_received']===null?null:$line['net']-$line['odoo_received'];
            $line['undocumented_quantity']=$line['ordered']===null||$line['unresolved']>0?null:max(0,$line['ordered']-$line['net']);
            $round=self::number($this->get('uom.uom',$line['uom_id'])['rounding']??null);
            $line['reconciliation']=$line['delta_odoo']===null||$round===null||$round<=0||$line['unresolved']>0?'undetermined':(abs($line['delta_odoo'])<$round/2?'matched':'difference');
            $line['documentary_status']=$line['ordered']===null||$round===null||$round<=0||$line['unresolved']>0||$line['net']<0?'undetermined':($line['net']<$round/2?'none':($line['net']+$round/2<$line['ordered']?'partial':($line['net']-$round/2>$line['ordered']?'above_ordered':'complete')));
            $line['applicability']='undetermined';
            $line['operational_coverage_confirmed']=false;
        }
        unset($line);
        $reconciliation=array_count_values(array_column($lines,'reconciliation'));
        $documentary=array_count_values(array_column($lines,'documentary_status'));
        return ['schema_v'=>1,'summary'=>['events'=>$counts,'reconciliation'=>$reconciliation,'documentary_status'=>$documentary,'lines'=>count($lines)],'events'=>$events,'lines'=>array_values($lines)];
    }
}
