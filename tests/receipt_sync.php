<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Inventory/ReceiptSync.php';
require_once __DIR__.'/../src/Core/ActionRouter.php';
function check(bool $ok):void{if(!$ok)throw new RuntimeException('Receipt assertion');}
function row(string $m,int $id,array $v=[]):array{return array_replace(array_fill_keys(ReceiptSnapshot::FIELDS[$m],false),['id'=>$id,'write_date'=>'2026-01-01 00:00:00'],$v);}
$models=array_fill_keys(array_keys(ReceiptSnapshot::FIELDS),[]);
$models['stock.move']=[row('stock.move',1,['purchase_line_id'=>[10,'L'],'picking_id'=>[20,'P'],'quantity'=>3]),row('stock.move',2,['origin_returned_move_id'=>[1,'M'],'picking_id'=>[21,'R'],'quantity'=>1])];
$models['stock.move.line']=[row('stock.move.line',30,['move_id'=>[1,'M']])];
$models['stock.picking']=[row('stock.picking',20),row('stock.picking',21,['return_id'=>[20,'P']])];
$models['purchase.order.line']=[row('purchase.order.line',10,['order_id'=>[40,'OC']])];
$models['purchase.order']=[array_replace(row('purchase.order',40),['request_id'=>false,'follower_id'=>[1,'Ana'],'user_id'=>false,'company_select'=>[1,'Sociedad'],'partner_id'=>[1,'Proveedor'],'currency_id'=>[1,'GTQ'],'create_date'=>'2026-01-01 12:00:00','sap_date'=>'2026-01-02 12:00:00'])];
$orderReads=0;
$read=function($model,$domain,$fields)use(&$models,&$orderReads){
    if($model==='purchase.order')$orderReads++;
    $rows=$models[$model];
    foreach($domain as $term){
        if(!is_array($term))continue;
        if($term[1]==='>='){[$field,,$value]=$term;$rows=array_values(array_filter($rows,fn($r)=>($r[$field]??'') >= $value));continue;}
        if($term[1]!=='in')continue;
        [$field,,$ids]=$term;
        $rows=array_values(array_filter($rows,static function($r)use($field,$ids){$v=$r[$field]??null;return in_array(is_array($v)?$v[0]:$v,$ids,true);}));
    }
    return array_map(fn($r)=>array_intersect_key($r,array_fill_keys($fields,true)),$rows);
};
$dir=sys_get_temp_dir().'/cresta-receipt-'.bin2hex(random_bytes(8));mkdir($dir);
try{
    $r=ReceiptSync::run($dir,$read);check($r['ok']&&$r['meta']['mode']==='historical'&&$r['meta']['counts']['stock.move']['total']===2);
    check($orderReads===1);
    $dashboard=json_decode((string)file_get_contents($dir.'/'.ReceiptDashboard::FILE),true,512,JSON_THROW_ON_ERROR);check(count($dashboard['rows'])===2&&$dashboard['rows'][0]['move_id']===1);check(array_key_exists(40,$dashboard['order_lines']));
    $r=ReceiptSync::run($dir,$read);check($r['ok']&&$r['meta']['mode']==='incremental'&&$r['meta']['counts']['stock.move']['fetched']===0);
    check($orderReads===2);
    check($r['meta']['linked_mode']==='selective'&&$r['meta']['counts']['purchase.order']['fetched']===0);
    $models['purchase.order.line'][0]['qty_received']=2;
    $models['purchase.order.line'][0]['write_date']=gmdate('Y-m-d H:i:s');
    $r=ReceiptSync::run($dir,$read);check($r['ok']&&$r['meta']['counts']['purchase.order.line']['fetched']===1);
    $raw=json_decode((string)file_get_contents($dir.'/'.ReceiptSnapshot::FILE),true,512,JSON_THROW_ON_ERROR);
    check($raw['models']['purchase.order.line'][0]['qty_received']===2);
    $models['stock.move'][0]['quantity']=4;$models['stock.move'][0]['write_date']='2026-01-02 00:00:00';
    $models['stock.move.line']=[];
    $r=ReceiptSync::run($dir,$read);check($r['ok']&&$r['meta']['counts']['stock.move']['fetched']===1&&$r['meta']['counts']['stock.move.line']['removed']===1);
    $path=$dir.'/'.ReceiptSnapshot::FILE;$before=hash_file('sha256',$path);
    $r=ReceiptSync::run($dir,fn()=>throw new RuntimeException('RPC'));check(!$r['ok']&&hash_file('sha256',$path)===$before&&ReceiptSync::status($dir)['state']==='error');
    $r=ReceiptSync::run($dir,$read,true);check($r['ok']&&$r['meta']['mode']==='historical');
    session_start();$token=CsrfProtection::token();
    check(ActionRouter::authorize(['role'=>'manager'],'sync_receipts','POST',$token)===200);
    check(ActionRouter::authorize(['role'=>'buyer','modules'=>['reports']],'rebuild_receipts','POST',$token)===403);
    check(ActionRouter::authorize(['role'=>'manager'],'sync_receipts','POST',null)===403);
    echo "Receipt sync OK\n";
}finally{foreach(glob($dir.'/*') as $file)unlink($file);rmdir($dir);}
