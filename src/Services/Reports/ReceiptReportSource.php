<?php
declare(strict_types=1);
require_once __DIR__.'/../Inventory/ReceiptTrace.php';
require_once __DIR__.'/ReportDateTime.php';

final class ReceiptReportSource
{
    public const MODEL='receipt.move';
    public const FIELDS=['id'=>'number','document'=>'text','picking_id'=>'number','order'=>'text','order_id'=>'number','request'=>'text','request_id'=>'number','line_id'=>'number','buyer'=>'text','requester'=>'text','society'=>'text','supplier'=>'text','product'=>'text','warehouse'=>'text','kind'=>'text','date'=>'datetime','date_basis'=>'text','quantity'=>'number','original'=>'number','uom'=>'text','original_uom'=>'text','ordered'=>'number','gross'=>'number','returned'=>'number','net'=>'number','odoo_received'=>'number','reconciliation'=>'text','documentary_status'=>'text','location_exception'=>'text','issue'=>'text','origin'=>'text','destination'=>'text','backorder_id'=>'number','return_move_id'=>'number'];
    public static function snapshot(array $p, ?array $paths=null): array {
        return self::fromRows($p['rows'],$paths,$p['published_at_utc']??null);
    }
    public static function fromRows(iterable $source,?array $paths=null,?string $published=null): array {
        $rows=[];$from=null;$to=null;
        $keys=$paths===null?self::FIELDS:array_intersect_key(self::FIELDS,array_fill_keys($paths,true));
        foreach($source as $r){
            $row=array_intersect_key($r,$keys);if(isset($r['attribution_source']))$row['attribution_source']=$r['attribution_source'];$row['id']=$r['move_id'];
            if(isset($keys['location_exception']))$row['location_exception']=($r['location_exception']??false)?'yes':'no';
            $date=$r['date']??null;$utc=$date!==null?ReportDateTime::toUtc($date):null;
            if(isset($keys['date']))$row['date']=$utc;
            if($utc!==null){$from=$from===null?$utc:min($from,$utc);$to=$to===null?$utc:max($to,$utc);}
            $rows[]=$row;
        }
        if($source instanceof Generator){$meta=$source->getReturn();$published=$meta['published_at_utc']??null;}
        return ['source'=>'odoo_api','schema_v'=>1,'coverage'=>['utc_from'=>$from,'utc_to'=>$to,'receipt_documentary'=>true,'published_at_utc'=>$published],'models'=>[self::MODEL=>$rows]];
    }
}
