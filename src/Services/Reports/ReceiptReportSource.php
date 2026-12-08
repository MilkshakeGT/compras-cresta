<?php
declare(strict_types=1);
require_once __DIR__.'/../Inventory/ReceiptTrace.php';
require_once __DIR__.'/ReportDateTime.php';

final class ReceiptReportSource
{
    public const MODEL='receipt.move';
    public const FIELDS=['id'=>'number','document'=>'text','picking_id'=>'number','order'=>'text','order_id'=>'number','request'=>'text','request_id'=>'number','line_id'=>'number','buyer'=>'text','requester'=>'text','society'=>'text','supplier'=>'text','product'=>'text','warehouse'=>'text','kind'=>'text','date'=>'datetime','date_basis'=>'text','quantity'=>'number','original'=>'number','uom'=>'text','original_uom'=>'text','ordered'=>'number','gross'=>'number','returned'=>'number','net'=>'number','odoo_received'=>'number','reconciliation'=>'text','documentary_status'=>'text','location_exception'=>'text','issue'=>'text','origin'=>'text','destination'=>'text','backorder_id'=>'number','return_move_id'=>'number'];
    public static function snapshot(array $p): array {
        $rows=[];$from=null;$to=null;
        foreach($p['rows'] as $r){
            $row=array_intersect_key($r,self::FIELDS);$row['id']=$r['move_id'];
            $row['location_exception']=($r['location_exception']??false)?'yes':'no';
            $date=$r['date']??null;$row['date']=$date!==null?ReportDateTime::toUtc($date):null;
            if($row['date']!==null){$from=$from===null?$row['date']:min($from,$row['date']);$to=$to===null?$row['date']:max($to,$row['date']);}
            $rows[]=$row;
        }
        return ['source'=>'odoo_api','schema_v'=>1,'coverage'=>['utc_from'=>$from,'utc_to'=>$to,'receipt_documentary'=>true,'published_at_utc'=>$p['published_at_utc']??null],'models'=>[self::MODEL=>$rows]];
    }
}
