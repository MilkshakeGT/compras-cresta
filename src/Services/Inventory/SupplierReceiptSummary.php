<?php
declare(strict_types=1);
require_once __DIR__.'/ReceiptCycle.php';
final class SupplierReceiptSummary
{
    private static function norm(string $v): string {return mb_strtolower(trim(preg_replace('/\s+/u',' ',$v)??$v),'UTF-8');}
    public static function build(array $p,array $orders,?array $scope=null,array $excluded=[]): array {
        return self::summarize($p['rows'],$orders,$scope,$excluded,$p);
    }
    public static function stream(Generator $rows,array $orders,?array $scope=null,array $excluded=[]): array {
        return self::summarize($rows,$orders,$scope,$excluded,[]);
    }
    private static function summarize(iterable $source,array $orders,?array $scope,array $excluded,array $p): array {
        if(!array_is_list($orders)||count($orders)>20000)throw new InvalidArgumentException();
        $wanted=[];
        foreach($orders as $name){if(!is_string($name)||$name===''||strlen($name)>128)throw new InvalidArgumentException();$wanted[$name]=true;}
        $extra=[];$diagnostics=['matched_supplier_orders'=>0,'missing_metadata'=>0,'excluded_state'=>0,'outside_period'=>0,'other_currency'=>0,'other_filters'=>0,'excluded_intercompany'=>0,'excluded_petty'=>0];$seen=[];
        if($scope!==null){
            foreach(['provider','buyer','society','requester','currency','from','to'] as $k)if(!is_string($scope[$k]??null))throw new InvalidArgumentException();
            foreach(['from','to'] as $k)if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$scope[$k]))throw new InvalidArgumentException();
            if($scope['from']>$scope['to'])throw new InvalidArgumentException();
            $excluded=array_fill_keys(array_map([self::class,'norm'],$excluded),true);
        }
        $groups=[];
        $cycleFields=array_flip(['line_id','kind','date','date_basis','documentary_status','reconciliation','picking_id']);
        foreach($source as $row){
            $name=$row['order']??'';$id=$row['order_id']??null;
            if($scope!==null){
                (static function()use($row,$scope,$excluded,&$seen,&$diagnostics,&$wanted,&$extra):void{
                $name=$row['order']??'';$supplier=$row['supplier']??'';$date=substr((string)($row['order_created']??''),0,10);
                if(!$name||!$supplier||($scope['provider']!=='ALL'&&self::norm($scope['provider'])!==self::norm($supplier)))return;
                if(isset($seen[$name]))return;$seen[$name]=true;++$diagnostics['matched_supplier_orders'];
                if(isset($wanted[$name]))return;
                if(isset($excluded[self::norm($supplier)])){++$diagnostics['excluded_intercompany'];return;}
                if($date===''||empty($row['order_currency'])||empty($row['order_state'])){++$diagnostics['missing_metadata'];return;}
                if(!in_array($row['order_state'],['purchase','done'],true)){++$diagnostics['excluded_state'];return;}
                if($date<$scope['from']||$date>$scope['to']){++$diagnostics['outside_period'];return;}
                if(self::norm($row['order_currency'])!==self::norm($scope['currency'])){++$diagnostics['other_currency'];return;}
                $ok=true;foreach(['buyer'=>'buyer','society'=>'society','requester'=>'requester'] as $k=>$field)if($scope[$k]!=='ALL'&&self::norm($scope[$k])!==self::norm((string)($row[$field]??''))){$ok=false;break;}
                if(!$ok){++$diagnostics['other_filters'];return;}
                if(!empty($scope['hide_petty'])){++$diagnostics['excluded_petty'];return;}
                $wanted[$name]=true;$extra[$name]=$row['order_sap_date']??null;
                })();
            }
            if(isset($wanted[$name])&&is_int($id)&&$id>0){
                $groups[$name][$id][]=array_intersect_key($row,$cycleFields);
            }
        }
        if($source instanceof Generator)$p=$source->getReturn();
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
        return ['counts'=>$counts,'orders'=>count($wanted),'additional_orders'=>count($extra),'diagnostics'=>$diagnostics,'scope_enabled'=>$scope!==null,'supplement_excluded_petty'=>!empty($scope['hide_petty']),'receipt_movements'=>$receipts,'receipt_documents'=>count($docs),'return_movements'=>$returns,'details'=>$details,'published_at_utc'=>$p['published_at_utc']??null];
    }
}
