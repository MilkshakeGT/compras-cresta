<?php
declare(strict_types=1);
require_once __DIR__.'/ReportQuery.php';
require_once __DIR__.'/../../Security/ModulePermissions.php';

final class ReportController
{
    public static function catalog(?array $user=null): array
    {
        $models=[];
        foreach (QueryFieldCatalog::FIELDS as $root=>$unused) {
            if($root===ReceiptReportSource::MODEL&&$user!==null&&!ModulePermissions::allows($user,'receipts'))continue;
            $fields=[];
            self::collect($root,'',0,$fields);
            $models[$root]=$fields;
        }
        return $models;
    }

    private static function collect(string $model,string $prefix,int $depth,array &$fields): void
    {
        foreach (QueryFieldCatalog::FIELDS[$model] as $name=>$type) $fields[$prefix.$name]=$type;
        if ($depth>=2) return;
        foreach (FieldCatalog::relations($model) as $field=>[$target,$many]) {
            if (!$many && isset(QueryFieldCatalog::FIELDS[$target])) self::collect($target,$prefix.$field.'.',$depth+1,$fields);
        }
    }

    public static function preview(?array $user,mixed $body,callable $read,bool $options=false, ?callable $readMain=null, bool $export=false, ?callable $readReceipts=null): array
    {
        if (!ModulePermissions::allows($user,'reports')) return [403,['ok'=>false,'error'=>'Acceso denegado.']];
        if (!is_string($body) || strlen($body)>65536) return [400,['ok'=>false,'error'=>'Consulta demasiado extensa.']];
        try {
            $query=json_decode($body,true,32,JSON_THROW_ON_ERROR);
            if (!is_array($query) || array_is_list($query)) throw new InvalidArgumentException();
            $receipt=($query['model']??null)===ReceiptReportSource::MODEL;
            if($receipt&&!ModulePermissions::allows($user,'receipts'))return [403,['ok'=>false,'error'=>'No tienes acceso a Recepciones.']];
            if($receipt){
                $paths=$options?[$query['field']??null]:array_merge(is_array($query['fields']??null)?$query['fields']:[],is_array($query['filters']??null)?array_column($query['filters'],'field'):[],is_array($query['sort']??null)?array_column($query['sort'],'field'):[]);
                foreach($paths as $path){if(!is_string($path))throw new InvalidArgumentException();QueryFieldCatalog::resolve(ReceiptReportSource::MODEL,$path);}
                $paths=array_values(array_unique(array_merge($paths,['buyer','order_id'])));
                $read=static function()use($readReceipts,$paths){$source=$readReceipts!==null?$readReceipts():throw new RuntimeException('Recepciones no disponibles.');return is_array($source)?ReceiptReportSource::snapshot($source,$paths):ReceiptReportSource::fromRows($source,$paths);};
            }
            $needsMain=($user['role']??null)==='buyer';
            if (!$needsMain) {
                $paths=$options?[$query['field']??null]:array_merge(
                    is_array($query['fields']??null)?$query['fields']:[],
                    is_array($query['filters']??null)?array_column($query['filters'],'field'):[],
                    is_array($query['sort']??null)?array_column($query['sort'],'field'):[]
                );
                foreach ($paths as $path) if (is_string($path) && ($path==='buyer'||str_ends_with($path,'.buyer'))) { $needsMain=true; break; }
            }
            $main=$needsMain&&!$receipt?($readMain!==null?$readMain():throw new RuntimeException('Atribución de comprador no disponible.')):null;
            if ($options) {
                if (!is_string($query['model']??null)||!is_string($query['field']??null)||!is_string($query['search']??'')) throw new InvalidArgumentException();
                QueryFieldCatalog::resolve($query['model'],$query['field']);
                $result=(new ReportQuery($read(),$user,$main))->options($query['model'],$query['field'],$query['search']??'',ReportDateTime::ZONE);
                return [200,['ok'=>true,'result'=>$result]];
            }
            $limit=$query['limit']??100;
            if (!is_int($limit) || $limit<1 || $limit>200) throw new InvalidArgumentException();
            $query['limit']=$limit;
            $query['timezone']=ReportDateTime::ZONE;
            $result=(new ReportQuery($read(),$user,$main))->execute($query,$export);
            return [200,['ok'=>true,'result'=>$result]];
        } catch (InvalidArgumentException|JsonException $e) {
            return [400,['ok'=>false,'error'=>'Consulta inválida. Revisa campos, filtros y orden.']];
        } catch (Throwable $e) {
            error_log('Cresta report_query: '.get_class($e).' peak_bytes='.memory_get_peak_usage(true));
            return [503,['ok'=>false,'error'=>'Datos relacionales no disponibles. Verifica la sincronización con Odoo.']];
        }
    }
}
