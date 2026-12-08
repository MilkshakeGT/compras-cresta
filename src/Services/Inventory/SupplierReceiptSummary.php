<?php
declare(strict_types=1);
require_once __DIR__.'/ReceiptCycle.php';
final class SupplierReceiptSummary
{
    public static function build(array $p,array $orders): array {
        if(!array_is_list($orders)||count($orders)>20000)throw new InvalidArgumentException();
        $wanted=[];
        foreach($orders as $name){if(!is_string($name)||$name===''||strlen($name)>128)throw new InvalidArgumentException();$wanted[$name]=true;}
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
            ++$counts[$c['state']];$details[]=['order'=>(string)$name]+$c;
        }
        return ['counts'=>$counts,'orders'=>count($wanted),'receipt_movements'=>$receipts,'receipt_documents'=>count($docs),'return_movements'=>$returns,'details'=>$details,'published_at_utc'=>$p['published_at_utc']??null];
    }
}
