<?php
declare(strict_types=1);
require_once __DIR__.'/PriceNormalizer.php';

/** Pure evaluation: input IDs are canonical Odoo integers; dates are UTC. No IO or FX. */
final class PriceEngine
{
    public function __construct(private array $units, private array $baseUnits,
        private array $excludedSuppliers=[], private array $excludedLines=[],
        private int $days=365, private float $threshold=5.0, private int $minimumOrders=3,
        private array $economicThresholds=['GTQ'=>[1000,10000]])
    {
        if ($days<1||$minimumOrders<1||!is_finite($threshold)||$threshold<0) throw new InvalidArgumentException('Invalid price policy');
        foreach ($economicThresholds as $limits) {
            if (!is_array($limits)||count($limits)!==2||!isset($limits[0],$limits[1])||
                !is_numeric($limits[0])||!is_numeric($limits[1])||!is_finite((float)$limits[0])||
                !is_finite((float)$limits[1])||$limits[0]<=0||$limits[1]<$limits[0]) throw new InvalidArgumentException('Invalid severity limits');
        }
    }
    private function eligible(array $r): bool
    {
        foreach (['line_id','order_id','product_id','currency_id','supplier_id','uom_id'] as $key)
            if (!is_int($r[$key]??null)||$r[$key]<=0) return false;
        return empty($r['display_type'])&&!in_array($r['supplier_id'],$this->excludedSuppliers,true);
    }
    private static function date(mixed $v): ?DateTimeImmutable
    {
        if (!is_string($v)) return null;
        $d=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$v,new DateTimeZone('UTC'));
        return $d&&$d->format('Y-m-d H:i:s')===$v?$d:null;
    }
    public function evaluate(array $current, iterable $history, DateTimeImmutable $at): array
    {
        if (!in_array($current['state']??null,['to approve','approval_2','purchase','done'],true))
            return ['status'=>'not_applicable'];
        if (!$this->eligible($current)) return ['status'=>'not_evaluable','reason'=>'invalid_or_excluded_line'];
        $base=$this->baseUnits[$current['product_id']]??0;
        $now=PriceNormalizer::normalize($current,$this->units,$base);
        if (!$now) return ['status'=>'not_evaluable','reason'=>'invalid_price_or_uom'];
        $from=$at->sub(new DateInterval('P'.$this->days.'D'));
        $orders=[];$refs=[];$seen=[];$sum=0.0;$qty=0.0;
        foreach ($history as $r) {
            if (!$this->eligible($r)||$r['order_id']===$current['order_id']||
                $r['product_id']!==$current['product_id']||$r['currency_id']!==$current['currency_id']||
                !in_array($r['state']??null,['purchase','done'],true)||
                in_array($r['line_id'],$this->excludedLines,true)||isset($seen[$r['line_id']])) continue;
            $date=self::date($r['date_approve']??null);
            if (!$date||$date<$from||$date>=$at) continue;
            $n=PriceNormalizer::normalize($r,$this->units,$base);
            if (!$n) continue;
            $seen[$r['line_id']]=true;$orders[$r['order_id']]=true;
            $sum+=$n['subtotal'];$qty+=$n['quantity'];
            $refs[]=['line_id'=>$r['line_id'],'order_id'=>$r['order_id'],'supplier_id'=>$r['supplier_id'],
                'date_approve'=>$r['date_approve'],'price'=>$n['price'],'quantity'=>$n['quantity'],'subtotal'=>$n['subtotal']];
        }
        $count=count($orders);
        if ($count<$this->minimumOrders) return ['status'=>'not_evaluable','reason'=>'insufficient_history','order_count'=>$count];
        if (!is_finite($sum)||!is_finite($qty)||$qty<=0) return ['status'=>'not_evaluable','reason'=>'numeric_overflow'];
        $avg=$sum/$qty;
        usort($refs,fn($a,$b)=>[$a['price'],$a['line_id']]<=>[$b['price'],$b['line_id']]);
        $best=$refs[0];$last=$refs[0];
        foreach ($refs as $r) if ([$r['date_approve'],$r['line_id']]>[$last['date_approve'],$last['line_id']]) $last=$r;
        $rules=[];$metrics=[];
        foreach (['average'=>$avg,'best'=>$best['price']] as $key=>$ref) {
            if ($ref<=0||!is_finite($ref)) return ['status'=>'not_evaluable','reason'=>'invalid_reference'];
            $delta=($now['price']/$ref-1)*100;
            $impact=max(0.0,($now['price']-$ref)*$now['quantity']);
            if (!is_finite($delta)||!is_finite($impact)) return ['status'=>'not_evaluable','reason'=>'numeric_overflow'];
            $metrics[$key]=['reference'=>$ref,'deviation'=>$delta,'impact'=>$impact];
            if ($delta>$this->threshold+1e-9) $rules[]=$key;
        }
        $severity=null;
        if ($rules) {
            $dev=max(array_column($metrics,'deviation'));$impact=max(array_column($metrics,'impact'));
            $limits=$this->economicThresholds[$current['currency_code']??'']??null;
            $severity=$dev>=30-1e-9||($limits&&$impact>=$limits[1])?'critical':
                ($dev>=15-1e-9||($limits&&$impact>=$limits[0])?'high':'moderate');
        }
        return ['status'=>$rules?'alert':'normal','rules'=>$rules,'severity'=>$severity,'currency_id'=>$current['currency_id'],
            'currency_code'=>$current['currency_code']??null,'current'=>$now,'order_count'=>$count,'metrics'=>$metrics,
            'best'=>$best,'last'=>$last,'references'=>$refs,'evaluated_at'=>$at->format(DATE_ATOM),
            'window_start'=>$from->format(DATE_ATOM),'threshold'=>$this->threshold,
            'post_approval'=>in_array($current['state'],['purchase','done'],true)];
    }
}
