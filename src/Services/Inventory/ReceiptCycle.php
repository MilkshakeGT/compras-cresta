<?php
declare(strict_types=1);

/** Documentary closure only, from one compact publication. No operational compliance inference. */
final class ReceiptCycle
{
    public static function summarize(array $rows,mixed $expected): array {
        $lines=[];$first=null;$last=null;$unresolved=false;$returns=false;$receiptCount=0;
        foreach($rows as $r){
            $id=$r['line_id']??null;
            if(($r['kind']??'')==='unresolved')$unresolved=true;
            if(($r['kind']??'')==='return')$returns=true;
            if(is_int($id)&&$id>0){
                $status=$r['documentary_status']??null;$reconciliation=$r['reconciliation']??null;
                $pair=[$status,$reconciliation];
                if(isset($lines[$id])&&$lines[$id]!==$pair)$unresolved=true;
                $lines[$id]=$pair;
            }
            if(($r['kind']??'')==='receipt'){
                $receiptCount++;
                $date=$r['date']??null;
                if(($r['date_basis']??null)!=='done'||!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$date)){$unresolved=true;continue;}
                $first=$first===null?$date:min($first,$date);$last=$last===null?$date:max($last,$date);
            }
        }
        $known=is_array($expected)&&array_is_list($expected)&&count($expected)>0;
        if($known)foreach($expected as $id)if(!is_int($id)||$id<=0||!isset($lines[$id])){$known=false;break;}
        if($known&&count(array_unique($expected))!==count($lines))$known=false;
        $allComplete=$known;$partial=false;
        foreach($lines as [$status,$reconciliation]){
            if($status==='undetermined'||$reconciliation!=='matched'||!in_array($status,['none','partial','complete','above_ordered'],true))$unresolved=true;
            if($status!=='complete')$allComplete=false;
            if(in_array($status,['partial','complete','above_ordered'],true))$partial=true;
        }
        $state='indeterminate';$completion=null;
        if(!$unresolved){
            if(!$receiptCount)$state='none';
            elseif($allComplete&&$last!==null){$state='complete';if(!$returns)$completion=$last;}
            elseif($known&&$partial)$state='partial';
        }
        return ['state'=>$state,'first_receipt'=>$first,'last_receipt'=>$last,'completion_date'=>$completion,'receipt_count'=>$receiptCount,'expected_lines'=>$known?count($expected):null,'observed_lines'=>count($lines),'has_returns'=>$returns];
    }
}
