<?php
declare(strict_types=1);
require_once __DIR__ . '/QueryFieldCatalog.php';
require_once __DIR__ . '/ReportValueLabels.php';
require_once __DIR__ . '/ReportDateTime.php';
require_once __DIR__ . '/ReportScope.php';
require_once __DIR__ . '/../Inventory/ReceiptAccess.php';

/** Authorized report queries. No arbitrary expressions or writes. */
final class ReportQuery
{
    private RelationResolver $resolver;
    private array $models;
    private array $coverage;
    private array $buyers=[];
    private const MAX_ROWS = 10000;

    public function __construct(array $snapshot, array $user, ?array $main=null)
    {
        if (!ModulePermissions::allows($user,'reports') || (($user['role']??null)!=='manager' && $main===null && !array_key_exists(ReceiptReportSource::MODEL,$snapshot['models']))) {
            throw new DomainException('Consulta interna restringida a Manager.');
        }
        if (array_key_exists(ReceiptReportSource::MODEL,$snapshot['models'])) {
            if (!ReceiptAccess::allowed($user)||count($snapshot['models'])!==1) throw new DomainException('Acceso denegado a Recepciones.');
            if(($user['role']??null)!=='manager'){
                $buyers=ReceiptAccess::buyers($user);
                $snapshot['models'][ReceiptReportSource::MODEL]=array_values(array_filter($snapshot['models'][ReceiptReportSource::MODEL],static fn($row)=>ReceiptAccess::owns($row,$buyers)));
            }
            $this->models=$snapshot['models'];$this->coverage=$snapshot['coverage'];return;
        }
        if ($main!==null) $this->buyers=ReportBuyerAttribution::build($snapshot['models'],$main);
        if (($user['role']??null)!=='manager') $snapshot=ReportScope::apply($snapshot,$main,$user,$this->buyers);
        $this->resolver=RelationalSnapshot::validate($snapshot);
        if (!empty($snapshot['coverage']['stale'])) throw new RuntimeException('Cobertura pendiente de sincronización.');
        $this->models=$snapshot['models'];
        $this->coverage=$snapshot['coverage'];
    }

    /** AND has precedence over OR; legacy filters without connectors are ANDed. */
    public function execute(array $query, bool $all=false): array
    {
        $model=$query['model']??null;
        $fields=$query['fields']??null;
        $filters=$query['filters']??[];
        $sort=$query['sort']??[];
        $limit=$query['limit']??500;
        $offset=$query['offset']??0;
        $timezone=$query['timezone']??'UTC';
        if (!in_array($timezone,['UTC',ReportDateTime::ZONE],true)) throw new InvalidArgumentException('Zona horaria no admitida.');
        if (!is_string($model) || !isset(QueryFieldCatalog::FIELDS[$model]) || !isset($this->models[$model]) ||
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
        foreach ($filters as $index=>$f) {
            if (!is_array($f) || !in_array($f['join']??'and',['and','or'],true) || ($index===0 && ($f['join']??'and')!=='and')) throw new InvalidArgumentException('Filtro inválido.');
            $def=$compile($f['field']??null);
            $op=$f['op']??null;
            if (!in_array($op,['eq','ne','in','not_in','lt','lte','gt','gte','contains','is_null'],true)) throw new InvalidArgumentException('Operador inválido.');
            if ($op==='contains' && $def['type']!=='text') throw new InvalidArgumentException('Contiene requiere texto.');
            if (in_array($op,['in','not_in'],true)) {
                $list=$f['value']??null;
                if (!is_array($list) || !array_is_list($list) || !$list || count($list)>100) throw new InvalidArgumentException('Selección múltiple inválida.');
                foreach ($list as $v) self::validateValue($v,$def['type']);
            } elseif ($op!=='is_null') self::validateValue($f['value']??null,$def['type']);
            if ($timezone===ReportDateTime::ZONE && $def['type']==='datetime' && $op!=='is_null') {
                $filters[$index]['value']=in_array($op,['in','not_in'],true)
                    ? array_map([ReportDateTime::class,'toUtc'],$f['value'])
                    : ReportDateTime::toUtc($f['value']);
            }
        }
        foreach ($sort as $s) {
            if (!is_array($s)) throw new InvalidArgumentException('Orden inválido.');
            $compile($s['field']??null);
            if (!in_array($s['direction']??null,['asc','desc'],true)) throw new InvalidArgumentException('Dirección inválida.');
        }
        $matches=[]; $missing=0;
        $sortFields=array_fill_keys(array_column($sort,'field'),true);
        $total=0;
        foreach ($this->models[$model] as $rowIndex=>$row) {
            $values=[];
            foreach ($paths as $path=>$def) $values[$path]=$this->value($row,$def,$missing);
            if (!self::matchesFilters($values,$filters)) continue;
            $total++;
            $matches[]=['id'=>$row['id'],'values'=>array_intersect_key($values,$sortFields),'index'=>$model===ReceiptReportSource::MODEL?$rowIndex:null];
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
        if($all&&$model===ReceiptReportSource::MODEL&&$total>self::MAX_ROWS)throw new InvalidArgumentException('Refina los filtros para exportar hasta 10000 movimientos por archivo.');
        $rows=array_map(function(array $r) use ($fields,$paths,$model,$timezone): array {
            $cells=[];
            $root=$model===ReceiptReportSource::MODEL?$this->models[$model][$r['index']]:$this->resolver->get($model,$r['id']);
            $ignored=0;
            foreach ($fields as $f) {
                $v=$this->value($root,$paths[$f],$ignored);
                $cells[$f]=$v!==null && $paths[$f]['type']==='datetime' && $timezone===ReportDateTime::ZONE
                    ? ReportDateTime::toLocal($v) : $v;
            }
            return ['id'=>$r['id'],'cells'=>$cells];
        },$all?$matches:array_slice($matches,$offset,$limit));
        return ['model'=>$model,'fields'=>$fields,'rows'=>$rows,'total'=>$total,'offset'=>$all?0:$offset,'limit'=>$all?$total:$limit,
            'has_more'=>!$all && $offset+count($rows)<$total,'unresolved_values'=>$missing,'timezone'=>$timezone,'coverage'=>ReportDateTime::coverage($this->coverage)];
    }

    /** Distinct values from the root universe, including related fields. Bounded response. */
    public function options(string $model,string $field,string $search='',string $timezone='UTC'): array
    {
        if (strlen($search)>256 || !in_array($timezone,['UTC',ReportDateTime::ZONE],true)) throw new InvalidArgumentException('Búsqueda o zona horaria inválida.');
        if(!isset($this->models[$model]))throw new InvalidArgumentException('Modelo no disponible.');
        $def=QueryFieldCatalog::resolve($model,$field);
        $found=[]; $missing=0; $more=false;
        foreach ($this->models[$model] as $row) {
            $v=$this->value($row,$def,$missing);
            if ($v===null) continue;
            if ($def['type']==='datetime' && $timezone===ReportDateTime::ZONE) $v=ReportDateTime::toLocal($v);
            $label=ReportValueLabels::label($def,$v);
            $key=is_array($v)?$v['id']:$v;
            if ($search!=='' && mb_stripos($label,$search,0,'UTF-8')===false && mb_stripos((string)$key,$search,0,'UTF-8')===false) continue;
            $unique=json_encode($key,JSON_THROW_ON_ERROR);
            if (isset($found[$unique])) continue;
            if (count($found)>=100) { $more=true; break; }
            $found[$unique]=['value'=>$key,'label'=>$label];
        }
        $options=array_values($found);
        usort($options,static fn($a,$b)=>strnatcasecmp($a['label'],$b['label'])?:strcmp((string)$a['value'],(string)$b['value']));
        return ['options'=>$options,'has_more'=>$more];
    }

    private static function matchesFilters(array $values,array $filters): bool
    {
        if (!$filters) return true;
        $group=true; $any=false;
        foreach ($filters as $f) {
            if (($f['join']??'and')==='or') { $any=$any||$group; $group=true; }
            $group=$group && self::matches($values[$f['field']],$f['op'],$f['value']??null);
        }
        return $any||$group;
    }

    private function value(array $row,array $def,int &$missing): mixed
    {
        foreach ($def['steps'] as [$model,$field]) {
            $rel=$this->resolver->related($model,$row['id'],$field);
            if (!$rel['known'] || $rel['missing_ids']) { $missing++; return null; }
            if (!$rel['rows']) return null;
            $row=$rel['rows'][0];
        }
        if ($def['field']==='buyer' && $def['model']!==ReceiptReportSource::MODEL) {
            $buyer=ReportBuyerAttribution::value($this->buyers,$def['model'],$row);
            if ($buyer===null) $missing++;
            return $buyer;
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
        if ($op==='in'||$op==='not_in') {
            $included=false;
            foreach ($expected as $v) if (self::compare($actual,$v)===0) { $included=true; break; }
            return $op==='in'?$included:!$included;
        }
        $c=self::compare($actual,$expected);
        return match($op) {'eq'=>$c===0,'ne'=>$c!==0,'lt'=>$c<0,'lte'=>$c<=0,'gt'=>$c>0,'gte'=>$c>=0};
    }
}
