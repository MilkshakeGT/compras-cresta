<?php
declare(strict_types=1);
require_once __DIR__.'/../../CacheRepository.php';
require_once __DIR__.'/../Reports/ReportBuyerAttribution.php';

/** Compact documentary projection; no physical balances or cross-product sums. */
final class ReceiptDashboard
{
    public const FILE='odoo_receipts_dashboard.json';
    private static function id(mixed $v): ?int {if(is_array($v))$v=$v[0]??null;return is_int($v)&&$v>0?$v:null;}
    private static function label(mixed $v): string {return is_array($v)&&is_string($v[1]??null)?$v[1]:'';}
    private static function local(mixed $v): ?string {
        if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$v))return null;
        $d=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$v,new DateTimeZone('UTC'));
        return $d&&$d->format('Y-m-d H:i:s')===$v?$d->setTimezone(new DateTimeZone('America/Guatemala'))->format('Y-m-d H:i:s'):null;
    }
    private static function projectedRows(array $s): iterable {
        $m=[];foreach(['stock.move','stock.picking','purchase.order','stock.picking.type','uom.uom'] as $k)$m[$k]=array_column($s['models'][$k],null,'id');
        $lines=array_column($s['normalized']['lines'],null,'line_id');
        foreach($s['normalized']['events'] as $e){
            $move=$m['stock.move'][$e['move_id']];$p=$m['stock.picking'][$e['picking_id']??0]??[];$o=$m['purchase.order'][$e['order_id']??0]??[];$l=$lines[$e['line_id']??0]??[];
            $type=$m['stock.picking.type'][self::id($p['picking_type_id']??null)??0]??[];
            $done=self::local($e['date_done_utc']);$planned=self::local($p['scheduled_date']??null);$created=self::local($p['create_date']??$move['create_date']??null);
            $date=$e['kind']==='receipt'||$e['kind']==='return'?$done:($done??$planned??$created);
            yield ['move_id'=>$e['move_id'],'picking_id'=>$e['picking_id'],'document'=>$p['name']??'','order_id'=>$e['order_id'],'order'=>$o['name']??'','order_date'=>self::local($o['date_order']??null),'order_created'=>self::local($o['create_date']??null),'order_currency'=>self::label($o['currency_id']??null),'order_state'=>$o['state']??null,'order_sap_date'=>self::local($o['sap_date']??null),'request_id'=>self::id($o['request_id']??null),'request'=>self::label($o['request_id']??null),'requester'=>$s['order_attribution'][$e['order_id']??0]['requester']??'','line_id'=>$e['line_id'],'product'=>self::label($move['product_id']),'buyer'=>$s['order_attribution'][$e['order_id']??0]['buyer']??'Sin atribución','society'=>$s['order_attribution'][$e['order_id']??0]['society']??'Sin atribución','attribution_source'=>$s['order_attribution'][$e['order_id']??0]['source']??'unlinked','supplier'=>$s['order_attribution'][$e['order_id']??0]['supplier']??'','document_partner'=>self::label($p['partner_id']??null),'warehouse'=>self::label($type['warehouse_id']??null),'kind'=>$e['kind'],'issue'=>$e['issue'],'date'=>$date,'date_basis'=>$date===null?'none':($date===$done?'done':($date===$planned?'scheduled':'created')),'quantity'=>$e['qty_purchase_uom'],'original'=>$e['qty_original'],'uom'=>$m['uom.uom'][$e['purchase_uom']??0]['name']??'','original_uom'=>$m['uom.uom'][$e['uom_original']??0]['name']??'','ordered'=>$l['ordered']??null,'gross'=>$l['gross']??null,'returned'=>$l['returned']??null,'net'=>$l['net']??null,'odoo_received'=>$l['odoo_received']??null,'reconciliation'=>$l['reconciliation']??null,'documentary_status'=>$l['documentary_status']??null,'location_exception'=>$e['customer_destination_exception'],'origin'=>self::label($move['location_id']),'destination'=>self::label($move['location_dest_id']),'backorder_id'=>$e['backorder_id'],'return_move_id'=>$e['origin_returned_move_id']];
        }
    }

    /** Stream rows into a temporary file, then atomically replace the previous projection. */
    public static function publish(string $directory,array $s): void {
        $path=$directory.'/'.self::FILE;
        $temp=tempnam($directory,'.cache-');
        if($temp===false)throw new RuntimeException('No se pudo preparar proyección.');
        $h=null;
        try {
            if(realpath(dirname($temp))!==realpath($directory))throw new RuntimeException('Directorio temporal inválido.');
            $h=fopen($temp,'wb');
            if(!$h)throw new RuntimeException('No se pudo abrir proyección.');
            $write=static function(string $value)use($h):void{
                if(fwrite($h,$value)!==strlen($value))throw new RuntimeException('Escritura incompleta.');
            };
            $header=json_encode(['source'=>'odoo_api','schema_v'=>2,'published_at_utc'=>$s['meta']['published_at_utc']],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            $write(substr($header,0,-1).',"rows":[');
            $first=true;
            foreach(self::projectedRows($s) as $row){
                $write(($first?'':',').json_encode($row,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));$first=false;
            }
            $write('],"order_lines":{');
            $first=true;
            foreach($s['models']['purchase.order'] as $order){
                if(!$first)$write(',');$first=false;
                $write(json_encode((string)$order['id'],JSON_THROW_ON_ERROR).':'.json_encode($order['order_line'],JSON_THROW_ON_ERROR));
            }
            $write('}}');
            if(!fflush($h))throw new RuntimeException('No se pudo vaciar proyección.');
            fclose($h);$h=null;
            if(!rename($temp,$path))throw new RuntimeException('No se pudo publicar proyección.');
        }finally{
            if(is_resource($h))fclose($h);
            if(is_file($temp))unlink($temp);
        }
    }
    private static function owners(array $rows,array $main): array {
        $names=[];$owners=[];
        foreach($rows as $row)if($row['order_id']!==null&&$row['order']!=='')$names[$row['order']][$row['order_id']]=true;
        foreach($main['spend_records']??[] as $r){
            $name=$r['oc_odoo']??'';if(!isset($names[$name])||count($names[$name])!==1)continue;
            foreach(['comprador','sociedad'] as $field){$v=trim((string)($r[$field]??''));$owners[$name][$field][ReportBuyerAttribution::norm($v)]=$v;}
        }
        $result=[];
        foreach($owners as $name=>$fields)foreach($fields as $field=>$values)if(count($values)===1)$result[$name][$field]=reset($values);
        return $result;
    }
    private static function day(mixed $v): string {
        if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))throw new InvalidArgumentException();
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
        if(!$d||$d->format('Y-m-d')!==$v)throw new InvalidArgumentException();return $v;
    }
    public static function filter(array $payload,array $main,array $q): array {
        return self::aggregate($payload['rows'],$payload,$main,$q);
    }
    private static function aggregate(iterable $source,array $payload,array $main,array $q): array {
        $from=self::day($q['from']??null);$to=self::day($q['to']??null);if($from>$to)throw new InvalidArgumentException();
        $fields=['buyer','society','supplier','product','warehouse','kind','reconciliation','documentary_status'];$filters=[];
        foreach($fields as $k){$v=$q[$k]??'';if(!is_string($v)||strlen($v)>1024)throw new InvalidArgumentException();$filters[$k]=$v;}
        $offset=$q['offset']??0;if(!is_int($offset)||$offset<0)throw new InvalidArgumentException();
        $export=$q['export']??false;if(!is_bool($export))throw new InvalidArgumentException();
        $batch=$q['batch']??null;if($batch!==null&&(!$export||!is_int($batch)||$batch<1||$batch>1000))throw new InvalidArgumentException();
        $undated=$q['undated']??false;if(!is_bool($undated))throw new InvalidArgumentException();
        $owners=($payload['schema_v']??1)===2?[]:self::owners($payload['rows'],$main);$options=[];$rows=[];$counts=[];$months=[];$docs=[];$orders=[];$total=0;$exceptions=0;$pendingExceptions=0;$otherExceptions=0;$detailTotal=0;
        $drill=$q['drill']??'';if(!in_array($drill,['','receipt','return','pending','cancelled','unresolved','documents','orders','exception_done','exception_pending','exception_other'],true))throw new InvalidArgumentException();
        foreach($source as $row){
            $row['buyer']=$row['buyer']??(($owners[$row['order']]['comprador']??'')?:'Sin atribución');
            $row['society']=$row['society']??(($owners[$row['order']]['sociedad']??'')?:'Sin atribución');
            foreach($fields as $k){$v=$row[$k]??'';if($v!=='')$options[$k][$v]=true;}
            $day=substr($row['date']??'',0,10);
            if($day===''?!$undated:($day<$from||$day>$to))continue;
            foreach($filters as $k=>$v)if($v!==''&&($row[$k]??'')!==$v)continue 2;
            $counts[$row['kind']]=($counts[$row['kind']]??0)+1;
            if($day!==''){$month=substr($day,0,7);$months[$month][$row['kind']]=($months[$month][$row['kind']]??0)+1;}
            if($row['picking_id']!==null)$docs[$row['picking_id']]=true;
            if($row['order_id']!==null)$orders[$row['order_id']]=true;
            if($row['location_exception']){
                if($row['kind']==='receipt')$exceptions++;
                elseif($row['kind']==='pending')$pendingExceptions++;
                else $otherExceptions++;
            }
            $total++;
            $match=match($drill){
                ''=>true,'documents'=>$row['picking_id']!==null,'orders'=>$row['order_id']!==null,
                'exception_done'=>$row['location_exception']&&$row['kind']==='receipt',
                'exception_pending'=>$row['location_exception']&&$row['kind']==='pending',
                'exception_other'=>$row['location_exception']&&!in_array($row['kind'],['receipt','pending'],true),
                default=>$row['kind']===$drill
            };
            if(!$match)continue;
            if(($export&&$batch===null)||($detailTotal>=$offset&&count($rows)<($batch??25)))$rows[]=$row;
            $detailTotal++;
        }
        if($source instanceof Generator)$payload=$source->getReturn();
        if(isset($q['generation'])&&(!is_string($q['generation'])||$q['generation']!==($payload['generation']??null)))throw new RuntimeException('La publicación cambió durante la exportación.');
        foreach($options as &$v){$v=array_map('strval',array_keys($v));sort($v,SORT_NATURAL|SORT_FLAG_CASE);}unset($v);ksort($months);
        return ['generation'=>$payload['generation']??null,'published_at'=>self::local($payload['published_at_utc']),'total'=>$detailTotal,'base_total'=>$total,'counts'=>$counts,'months'=>$months,'documents'=>count($docs),'orders'=>count($orders),'exceptions'=>$exceptions,'pending_exceptions'=>$pendingExceptions,'other_exceptions'=>$otherExceptions,'rows'=>$rows,'options'=>$options,'attribution_available'=>($payload['schema_v']??1)===2||!empty($main['spend_records']),'direct_attribution'=>($payload['schema_v']??1)===2];
    }
    public static function query(string $dir,array $q,array $user): array {
        require_once __DIR__.'/ReceiptAccess.php';
        if(!ReceiptAccess::allowed($user))throw new DomainException();
        require_once __DIR__.'/../Reports/ReceiptProjectionReader.php';
        if(($q['export']??false)===true&&!isset($q['batch']))$q['batch']=1000;
        return self::aggregate(ReceiptProjectionReader::rows($dir,$user),['schema_v'=>2],[],$q);
    }
}
