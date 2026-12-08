<?php
declare(strict_types=1);
require_once __DIR__.'/ReceiptDashboard.php';
require_once __DIR__.'/ReceiptCycle.php';
final class ReceiptTrace
{
    public static function load(string $dir,array $user): array {
        if(($user['role']??'')!=='manager'||(isset($user['active'])&&!$user['active']))throw new DomainException('Acceso denegado.');
        $raw=file_get_contents($dir.'/'.ReceiptDashboard::FILE);
        if($raw===false)throw new RuntimeException('Recepciones no disponibles.');
        $p=json_decode($raw,true,512,JSON_THROW_ON_ERROR);unset($raw);
        if(($p['source']??null)!=='odoo_api'||($p['schema_v']??null)!==2||!is_array($p['rows']??null))throw new RuntimeException('Proyección no disponible.');
        return $p;
    }
    public static function stream(Generator $source,string $mode,string $value,int $offset=0): array {
        if(!in_array($mode,['search','documents','picking','order','move'],true)||trim($value)===''||strlen($value)>512||$offset<0)throw new InvalidArgumentException();
        if(in_array($mode,['picking','move'],true)&&(!ctype_digit($value)||(int)$value<=0))throw new InvalidArgumentException();
        $q=self::norm($value);$selected=[];
        foreach($source as $row){
            $pid=$row['picking_id']??null;$doc=(string)($row['document']??'');$order=(string)($row['order']??'');
            $hay=self::norm(implode(' ',[$doc,$order,$row['product']??'',$row['supplier']??'',$row['buyer']??'',$row['request']??'',$row['society']??'',$row['requester']??'']));
            if($mode==='documents'){
                // Compact subset of fields; keep all rows of each picking for relationship aggregation.
                if($pid)$selected[]=array_intersect_key($row,array_flip(['picking_id','document','order_id','order','order_date','request','product','supplier','buyer','society','requester','date']));
                continue;
            }
            $match=match($mode){
                'picking'=>$pid===(int)$value,'move'=>($row['move_id']??null)===(int)$value,'order'=>self::norm($order)===$q,
                default=>str_contains(self::norm(implode(' ',[$doc,$order,$row['product']??'',$row['supplier']??'',$row['buyer']??'',$row['request']??''])),$q)
            };
            if($match){
                if(count($selected)<$offset+100||$mode==='documents')$selected[]=$row;
                else $selected[]=array_intersect_key($row,array_flip(['move_id','picking_id','document','order_id','order','line_id','kind','date','date_basis','documentary_status','reconciliation','product','supplier','buyer','request']));
            }
        }
        $meta=$source->getReturn();$meta['rows']=$selected;
        return self::find($meta,$mode,$value,$offset);
    }
    private static function norm(string $v): string {return mb_strtolower(trim($v),'UTF-8');}
    public static function find(array $p,string $mode,string $value,int $offset=0): array {
        if(!in_array($mode,['search','documents','picking','order','move'],true)||trim($value)===''||strlen($value)>512||$offset<0)throw new InvalidArgumentException();
        if(in_array($mode,['picking','move'],true)&&(!ctype_digit($value)||(int)$value<=0))throw new InvalidArgumentException();
        if($mode==='documents')return self::documents($p,$value);
        $q=self::norm($value);$rows=[];$total=0;$exact=[];$documents=[];$orderIds=[];$cycleRows=[];
        foreach($p['rows'] as $row){
            $pid=$row['picking_id']??null;$doc=(string)($row['document']??'');
            $order=(string)($row['order']??'');
            if($mode==='order'&&self::norm($order)===$q&&isset($row['order_id']))$orderIds[$row['order_id']]=true;
            if($mode==='search'&&$pid&&self::norm($doc)===$q)$exact[$pid]=['id'=>(string)$pid,'document'=>$doc];
            $match=match($mode){
                'picking'=>$pid===(int)$value,
                'move'=>($row['move_id']??null)===(int)$value,
                'order'=>self::norm($order)===$q,
                default=>str_contains(self::norm(implode(' ',[$doc,$order,$row['product']??'',$row['supplier']??'',$row['buyer']??'',$row['request']??''])),$q)
            };
            if(!$match)continue;
            if($mode==='order')$cycleRows[]=$row;
            if($pid)$documents[$pid]=true;
            if($total>=$offset&&count($rows)<100)$rows[]=$row;
            $total++;
        }
        // A name is not a stable identifier if it denotes multiple orders.
        if($mode==='order'&&count($orderIds)>1)throw new DomainException('Referencia OC ambigua.');
        return ['rows'=>$rows,'total'=>$total,'documents'=>count($documents),'exact'=>array_values($exact),'published_at_utc'=>$p['published_at_utc']??null,'cycle'=>$mode==='order'?ReceiptCycle::summarize($cycleRows,$p['order_lines'][array_key_first($orderIds)??0]??null):null];
    }

    private static function documents(array $p,string $value): array {
        $q=self::norm($value);$matched=[];$exact=[];$docs=[];$linkedOrders=[];
        foreach($p['rows'] as $row){
            $id=$row['picking_id']??null;if(!$id)continue;
            $name=(string)($row['document']??'');
            $oid=$row['order_id']??null;$oname=(string)($row['order']??'');
            if($oid&&self::norm($oname)===$q){
                $linkedOrders[$oid]=['doc_type'=>'oc','doc_id'=>$oname,'related_doc'=>$row['request']??'','fecha'=>$row['order_date']??'','comprador'=>$row['buyer']??'','solicitante'=>$row['requester']??'','sociedad'=>$row['society']??'','proveedor'=>$row['supplier']??'','receipt_source'=>true];
            }
            if(self::norm($name)===$q)$exact[$id]=['id'=>(string)$id,'document'=>$name];
            $hay=self::norm(implode(' ',[$name,$row['order']??'',$row['request']??'',$row['product']??'',$row['supplier']??'',$row['buyer']??'',$row['society']??'',$row['requester']??'']));
            $ok=true;foreach(preg_split('/\s+/u',$q) as $token)if(!str_contains($hay,$token)){$ok=false;break;}
            if($ok)$matched[$id]=true;
        }
        foreach($p['rows'] as $row){
            $id=$row['picking_id']??null;if(!isset($matched[$id]))continue;
            if(!isset($docs[$id]))$docs[$id]=['doc_type'=>'receipt','doc_id'=>$row['document'],'picking_id'=>$id,'fecha'=>'','comprador'=>'','sociedad'=>'','proveedor'=>'','solicitante'=>'','orders'=>[],'requests'=>[],'buyers'=>[],'societies'=>[],'suppliers'=>[],'requesters'=>[]];
            $d=&$docs[$id];$d['fecha']=max($d['fecha'],(string)($row['date']??''));
            foreach(['order'=>'orders','request'=>'requests','buyer'=>'buyers','society'=>'societies','supplier'=>'suppliers','requester'=>'requesters'] as $key=>$field){$v=trim((string)($row[$key]??''));if($v!=='')$d[$field][$v]=true;}
            unset($d);
        }
        foreach($docs as &$d){foreach(['orders','requests','buyers','societies','suppliers','requesters'] as $k)$d[$k]=array_keys($d[$k]);$d['comprador']=implode(' / ',$d['buyers']);$d['sociedad']=implode(' / ',$d['societies']);$d['proveedor']=implode(' / ',$d['suppliers']);$d['solicitante']=implode(' / ',$d['requesters']);}unset($d);
        return ['rows'=>array_values($docs),'total'=>count($docs),'linked_orders'=>array_values($linkedOrders),'exact'=>array_values($exact),'published_at_utc'=>$p['published_at_utc']??null];
    }
}
