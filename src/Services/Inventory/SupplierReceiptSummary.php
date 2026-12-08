<?php
declare(strict_types=1);
require_once __DIR__.'/ReceiptCycle.php';
final class SupplierReceiptSummary
{
    public static function build(array $p,array $orders,?array $scope=null,array $excluded=[]): array {
        if(!array_is_list($orders)||count($orders)>20000)throw new InvalidArgumentException();
        $wanted=[];
        foreach($orders as $name){if(!is_string($name)||$name===''||strlen($name)>128)throw new InvalidArgumentException();$wanted[$name]=true;}
        $extra=[];
        if($scope!==null){
            foreach(['provider','buyer','society','requester','currency','from','to'] as $k)if(!is_string($scope[$k]??null))throw new InvalidArgumentException();
            foreach(['from','to'] as $k)if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$scope[$k]))throw new InvalidArgumentException();
            if($scope['from']>$scope['to'])throw new InvalidArgumentException();
            $excluded=array_fill_keys($excluded,true);
            foreach($p['rows'] as $row){
                $name=$row['order']??'';$supplier=$row['supplier']??'';$date=substr((string)($row['order_created']??''),0,10);
                if(!$name||isset($wanted[$name])||!$supplier||isset($excluded[$supplier])||!in_array($row['order_state']??null,['purchase','done'],true)||$date===''||$date<$scope['from']||$date>$scope['to'])continue;
                if(strtoupper((string)($row['order_currency']??''))!==strtoupper($scope['currency']))continue;
                $ok=true;foreach(['provider'=>'supplier','buyer'=>'buyer','society'=>'society','requester'=>'requester'] as $k=>$field)if($scope[$k]!=='ALL'&&$scope[$k]!==($row[$field]??'')){$ok=false;break;}
                if(!$ok)continue;
                if(!empty($scope['hide_petty']))continue;
                $wanted[$name]=true;$extra[$name]=$row['order_sap_date']??null;
            }
        }
        $groups=[];
        foreach($p['rows'] as $row){$name=$row['order']??'';$id=$row['order_id']??null;if(isset($wanted[$name])&&is_int($id)&&$id>0)$groups[$name][$id][]=$row;}
        $counts=['complete'=>0,'partial'=>0,'none'=>0,'indeterminate'=>0];$details=[];$returns=0;$docs=[];$receipts=0;
        foreach($wanted as $name=>$unused){
            $matches=$groups[$name]??[];
            if(count($matches)>1)$c=['state'=>'indeterminate','completion_date'=>null,'last_receipt'=>null,'receipt_count'=>0,'has_returns'=>false];
            else{
                $id=array_key_first($matches);$rows=$id===null?[]:$matches[$id];
                $c=ReceiptCycle::summarize($rows,$p['order_lines'][$id??0]??null);
                foreach($rows as $row){if(($row['kind']??'')==='receipt'){++$receipts;if(!empty($row['picking_id']))$docs[$row['picking_id']]=true;}if(($row['kind']??'')==='return')++$returns;}
            }
            ++$counts[$c['state']];$details[]=['order'=>(string)$name,'source'=>array_key_exists($name,$extra)?'receipt_projection':'purchase_cache','sap_date'=>$extra[$name]??null]+$c;
        }
        return ['counts'=>$counts,'orders'=>count($wanted),'additional_orders'=>count($extra),'supplement_excluded_petty'=>!empty($scope['hide_petty']),'receipt_movements'=>$receipts,'receipt_documents'=>count($docs),'return_movements'=>$returns,'details'=>$details,'published_at_utc'=>$p['published_at_utc']??null];
    }
}
