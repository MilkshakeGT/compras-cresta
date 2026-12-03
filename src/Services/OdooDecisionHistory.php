<?php
declare(strict_types=1);

final class OdooDecisionHistory
{
    private static function norm(mixed $value): string
    {
        return mb_strtolower(trim((string)$value), 'UTF-8');
    }

    public static function collect(callable $read, string $model, array $documents, int $level2=0, ?string $level2Name=null): array
    {
        if (!$documents) return [];
        $fields = $read('ir.model.fields', [['model','=',$model],['name','=','state']], ['id']);
        if (count($fields)!==1) throw new RuntimeException('Campo de trazabilidad no identificado');
        $fieldId=(int)$fields[0]['id'];
        $result=[];
        foreach (array_chunk($documents, 400) as $chunk) {
            $messages=$read('mail.message', [['model','=',$model],['res_id','in',array_column($chunk,'id')],['tracking_value_ids','!=',false]], ['id','res_id','date','author_id','create_uid']);
            $byMessage=array_column($messages,null,'id');
            $tracking=[];
            foreach(array_chunk(array_keys($byMessage), 800) as $ids) {
                foreach($read('mail.tracking.value',[['mail_message_id','in',$ids],['field_id','=',$fieldId]],['id','mail_message_id','old_value_char','new_value_char']) as $t) $tracking[]=$t;
            }
            $partners=array_values(array_unique(array_filter(array_map(fn($m)=>(int)($m['author_id'][0]??0),$messages))));
            $users=[];
            foreach(array_chunk($partners,800) as $ids) {
                foreach($read('res.users',[['partner_id','in',$ids]],['id','name','partner_id']) as $u) $users[(int)$u['partner_id'][0]][]=$u;
            }
            $events=[];
            foreach($tracking as $t) {
                $m=$byMessage[(int)$t['mail_message_id'][0]]??null;
                if (!$m) continue;
                $candidates=$users[(int)($m['author_id'][0]??0)]??[];
                $actor=count($candidates)===1?$candidates[0]:null;
                $events[(int)$m['res_id']][]=['id'=>(int)$m['id'],'date'=>$m['date'],'actor'=>$actor,'old'=>$t['old_value_char']??'','new'=>$t['new_value_char']??''];
            }
            foreach($chunk as $doc) $result[(string)$doc['name']]=self::classify($model,$doc,$events[(int)$doc['id']]??[],$level2,$level2Name);
        }
        return $result;
    }

    public static function classify(string $model,array $doc,array $events, int $level2=0, ?string $level2Name=null): array
    {
        usort($events,fn($a,$b)=>[$a['date'],$a['id']]<=>[$b['date'],$b['id']]);
        $pr=$model==='purchase.request';
        $decisions=[];$unknown=0;$operational=0;$exceptions=[];
        $assigned=(int)($doc['assigned_to'][0]??0);
        $issue=function(string $reason,array $e=[],?int $level=null) use ($doc,$level2,$level2Name): array {
            return ['reason'=>$reason,'actor'=>$e['actor']['name']??null,'actor_id'=>$e['actor']['id']??null,'date'=>$e['date']??null,'old'=>$e['old']??null,'new'=>$e['new']??null,'level'=>$level,'expected_id'=>$level===2?$level2:($level===1?(int)($doc['assigned_to'][0]??0):null),'expected_name'=>$level===2?($level2>0?$level2Name:null):($level===1?($doc['assigned_to'][1]??null):null)];
        };
        foreach($events as $e) {
            $old=self::norm($e['old']);$new=self::norm($e['new']);
            $reject=in_array($new,$pr?['rechazado','rejected']:['cancelado','cancel'],true);
            $approve=$pr?in_array($old,['para ser aprobado','to_approve'],true)&&in_array($new,['aprobado','approved'],true):
                (in_array($old,['para aprobar 1','para aprobar 2'],true)&&in_array($new,['para aprobar 2','orden de compra','purchase'],true)&&$old!==$new);
            if (!$reject&&!$approve) continue;
            $actor=$e['actor'];
            $level=(!$pr&&$old==='para aprobar 2')?2:1;
            if (!$actor) {$unknown++;$exceptions[]=$issue('unknown_actor',$e,$level);continue;}
            $assigned=(int)($doc['assigned_to'][0]??0);
            $first=$assigned>0&&$assigned===(int)$actor['id'];
            $second=!$pr&&$level2>0&&$level2===(int)$actor['id'];
            if ($reject&&!$first&&!$second) {
                if (!$assigned||(!$pr&&!$level2)) {$unknown++;$exceptions[]=$issue('missing_assignment',$e,$level);} else $operational++;
                continue;
            }
            if ($approve&&!($pr?$first:($old==='para aprobar 1'?$first:$second))) {$unknown++;$exceptions[]=$issue(($level===2?$level2:$assigned)?'third_party_approval':'missing_assignment',$e,$level);continue;}
            $decisions[(int)$actor['id']]=['user_id'=>(int)$actor['id'],'name'=>$actor['name'],'outcome'=>$reject?'rejected':'approved'];
        }
        $state=self::norm($doc['state']??'');
        if (!$events && in_array($state,['approved','done','rejected','purchase','cancel'],true)) {$unknown++;$exceptions[]=$issue('missing_state_history');}
        return ['decisions'=>array_values($decisions),'unknown'=>$unknown,'operational'=>$operational,'exceptions'=>$exceptions];
    }
}
