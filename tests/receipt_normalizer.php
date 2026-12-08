<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Inventory/ReceiptNormalizer.php';
function check(bool $ok):void{if(!$ok)throw new RuntimeException('Normalizer assertion');}
function row(string $m,int $id,array $v=[]):array{return array_replace(array_fill_keys(ReceiptSnapshot::FIELDS[$m],false),['id'=>$id],$v);}
$m=array_fill_keys(array_keys(ReceiptSnapshot::FIELDS),[]);
$m['uom.uom']=[row('uom.uom',1,['category_id'=>[1,'Units'],'factor'=>1,'rounding'=>0.01]),row('uom.uom',2,['category_id'=>[1,'Units'],'factor'=>1/12,'rounding'=>0.01]),row('uom.uom',3,['category_id'=>[2,'Other'],'factor'=>1,'rounding'=>0.01])];
$m['stock.location']=[row('stock.location',1,['usage'=>'supplier']),row('stock.location',2,['usage'=>'customer']),row('stock.location',3,['usage'=>'internal'])];
$m['purchase.order']=[row('purchase.order',10,['company_id'=>[1,'C']])];
$m['purchase.order.line']=[row('purchase.order.line',11,['order_id'=>[10,'OC'],'product_id'=>[5,'P'],'product_uom'=>[1,'Unit'],'product_qty'=>30,'qty_received'=>22])];
$m['stock.picking']=[row('stock.picking',20,['state'=>'done','company_id'=>[1,'C'],'date_done'=>'2026-12-08 05:30:00']),row('stock.picking',21,['state'=>'done','company_id'=>[1,'C'],'date_done'=>'2026-12-08 06:30:00','backorder_id'=>[20,'P']]),row('stock.picking',22,['state'=>'assigned','company_id'=>[1,'C']])];
$base=['purchase_line_id'=>[11,'L'],'product_id'=>[5,'P'],'product_uom'=>[2,'Dozen'],'quantity'=>2,'state'=>'done','company_id'=>[1,'C'],'picking_id'=>[20,'P'],'location_id'=>[1,'Vendor'],'location_dest_id'=>[2,'Customer']];
$m['stock.move']=[row('stock.move',1,$base),row('stock.move',2,array_replace($base,['purchase_line_id'=>false,'origin_returned_move_id'=>[1,'M'],'product_uom'=>[1,'Unit'],'quantity'=>2,'location_id'=>[2,'Customer'],'location_dest_id'=>[1,'Vendor'],'picking_id'=>[21,'R'],'to_refund'=>true])),row('stock.move',3,array_replace($base,['state'=>'assigned','picking_id'=>[22,'Pending']]))];
$s=['source'=>'odoo_api','schema_v'=>1,'meta'=>[],'models'=>$m];
$r=(new ReceiptNormalizer())->normalize($s);$l=$r['lines'][0];
check(abs($l['gross']-24)<1e-8&&abs($l['returned']-2)<1e-8&&abs($l['net']-22)<1e-8);
check($l['reconciliation']==='matched'&&$l['documentary_status']==='partial'&&$l['applicability']==='undetermined');
check($r['events'][0]['customer_destination_exception']&&$r['events'][1]['kind']==='return'&&$r['events'][2]['qty_purchase_uom']===null);
$s['models']['stock.move'][]=row('stock.move',4,array_replace($base,['product_uom'=>[3,'Other']]));
$r=(new ReceiptNormalizer())->normalize($s);check($r['events'][3]['issue']==='invalid_quantity_or_uom'&&$r['lines'][0]['reconciliation']==='undetermined');
echo "Receipt normalizer OK\n";
