<?php
declare(strict_types=1);
require_once __DIR__ . '/QueryFieldCatalog.php';

/** Manager-only query service. No arbitrary expressions or writes. */
final class ReportQuery
{
    private RelationResolver $resolver;
    private array $models;
    private array $coverage;
    private const MAX_ROWS = 10000;

    public function __construct(array $snapshot, array $user)
    {
        if (($user['role'] ?? null)!=='manager' || (array_key_exists('active',$user) && !$user['active'])) {
            throw new DomainException('Consulta interna restringida a Manager.');
        }
        $this->resolver=RelationalSnapshot::validate($snapshot);
        if (!empty($snapshot['coverage']['stale'])) throw new RuntimeException('Cobertura pendiente de sincronización.');
        $this->models=$snapshot['models'];
        $this->coverage=$snapshot['coverage'];
    }

    /** Filters are ANDed; relation references expose stable IDs, not names as keys. */
    public function execute(array $query): array
    {
        $model=$query['model']??null;
        $fields=$query['fields']??null;
        $filters=$query['filters']??[];
        $sort=$query['sort']??[];
        $limit=$query['limit']??500;
        $offset=$query['offset']??0;
        if (!is_string($model) || !isset(QueryFieldCatalog::FIELDS[$model]) ||
            !is_array($fields) || !array_is_list($fields) || !$fields || count($fields)>40 ||
            !is_array($filters) || !array_is_list($filters) || count($filters)>20 ||
            !is_array($sort) || !array_is_list($sort) || count($sort)>5 ||
            !is_int($limit) || $limit<1 || $limit>self::MAX_ROWS || !is_int($offset) || $offset<0) {
            throw new InvalidArgumentException('Consulta inválida.');
        }
        $paths=[];
        $compile=function(mixed $path) use ($model,&$paths): array {
            if (!is_string($path)) throw new InvalidArgumentException('Campo inválido.');
            return $paths[$path] ??= QueryFieldCatalog::resolve($model,$path);
        };
        foreach ($fields as $field) $compile($field);
        if (count(array_unique($fields))!==count($fields)) throw new InvalidArgumentException('Campos duplicados.');
        foreach ($filters as $f) {
            if (!is_array($f)) throw new InvalidArgumentException('Filtro inválido.');
            $def=$compile($f['field']??null);
            $op=$f['op']??null;
            if (!in_array($op,['eq','ne','lt','lte','gt','gte','contains','is_null'],true)) throw new InvalidArgumentException('Operador inválido.');
            if ($op==='contains' && $def['type']!=='text') throw new InvalidArgumentException('Contiene requiere texto.');
            if ($op!=='is_null') self::validateValue($f['value']??null,$def['type']);
        }
        foreach ($sort as $s) {
            if (!is_array($s)) throw new InvalidArgumentException('Orden inválido.');
            $compile($s['field']??null);
            if (!in_array($s['direction']??null,['asc','desc'],true)) throw new InvalidArgumentException('Dirección inválida.');
        }
        $matches=[]; $missing=0;
        $sortFields=array_fill_keys(array_column($sort,'field'),true);
        $total=0;
        foreach ($this->models[$model] as $row) {
            $values=[];
            foreach ($paths as $path=>$def) $values[$path]=$this->value($row,$def,$missing);
            foreach ($filters as $f) {
                if (!self::matches($values[$f['field']],$f['op'],$f['value']??null)) continue 2;
            }
            $total++;
            $matches[]=['id'=>$row['id'],'values'=>array_intersect_key($values,$sortFields)];
        }
        usort($matches,static function(array $a,array $b) use ($sort): int {
            foreach ($sort as $s) {
                $x=$a['values'][$s['field']]; $y=$b['values'][$s['field']];
                if ($x===null || $y===null) {
                    if ($x!==$y) return $x===null?1:-1;
                    continue;
                }
                $cmp=self::compare($x,$y);
                if ($cmp!==0) return $s['direction']==='desc'?-$cmp:$cmp;
            }
            return $a['id']<=>$b['id'];
        });
        $rows=array_map(function(array $r) use ($fields,$paths,$model): array {
            $cells=[];
            $root=$this->resolver->get($model,$r['id']);
            $ignored=0;
            foreach ($fields as $f) $cells[$f]=$this->value($root,$paths[$f],$ignored);
            return ['id'=>$r['id'],'cells'=>$cells];
        },array_slice($matches,$offset,$limit));
        return ['model'=>$model,'fields'=>$fields,'rows'=>$rows,'total'=>$total,'offset'=>$offset,'limit'=>$limit,
            'has_more'=>$offset+count($rows)<$total,'unresolved_values'=>$missing,'coverage'=>$this->coverage];
    }

    private function value(array $row,array $def,int &$missing): mixed
    {
        foreach ($def['steps'] as [$model,$field]) {
            $rel=$this->resolver->related($model,$row['id'],$field);
            if (!$rel['known'] || $rel['missing_ids']) { $missing++; return null; }
            if (!$rel['rows']) return null;
            $row=$rel['rows'][0];
        }
        $v=$row[$def['field']]??null;
        if ($v===false || $v===null) return null;
        if ($def['type']==='reference') {
            if (!is_array($v) || !is_int($v[0]??null) || $v[0]<=0 || !is_string($v[1]??null)) { $missing++; return null; }
            return ['id'=>$v[0],'label'=>$v[1]];
        }
        try { self::validateValue($v,$def['type']); } catch (InvalidArgumentException) { $missing++; return null; }
        return $v;
    }

    private static function validateValue(mixed $v,string $type): void
    {
        $valid=match($type) {
            'number'=>is_int($v)||(is_float($v)&&is_finite($v)),
            'reference'=>is_int($v)&&$v>0,
            'text'=>is_string($v)&&strlen($v)<=65535,
            'datetime'=>is_string($v)&&self::validDateTime($v),
            default=>false,
        };
        if (!$valid) throw new InvalidArgumentException('Tipo de valor incompatible.');
    }

    private static function validDateTime(string $v): bool
    {
        $d=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$v,new DateTimeZone('UTC'));
        return $d!==false && $d->format('Y-m-d H:i:s')===$v;
    }

    private static function compare(mixed $a,mixed $b): int
    {
        if (is_array($a)) $a=$a['id'];
        if (is_array($b)) $b=$b['id'];
        return is_string($a)&&is_string($b)?strcmp($a,$b):($a<=>$b);
    }

    private static function matches(mixed $actual,string $op,mixed $expected): bool
    {
        if ($op==='is_null') return $actual===null;
        if ($actual===null) return false;
        if ($op==='contains') return mb_stripos($actual,$expected,0,'UTF-8')!==false;
        $c=self::compare($actual,$expected);
        return match($op) {'eq'=>$c===0,'ne'=>$c!==0,'lt'=>$c<0,'lte'=>$c<=0,'gt'=>$c>0,'gte'=>$c>=0};
    }
}
