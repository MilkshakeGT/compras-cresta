<?php
declare(strict_types=1);
require_once __DIR__.'/../../Security/ModulePermissions.php';
require_once __DIR__.'/ReportBuyerAttribution.php';

/** Fail closed on missing or ambiguous ownership. Same generation as relational data. */
final class ReportScope
{
    public static function apply(array $snapshot,array $main,array $user,?array $attribution=null): array
    {
        if (!ModulePermissions::allows($user,'reports')) throw new DomainException('Acceso denegado.');
        if (($user['role']??null)==='manager') return $snapshot;
        $allowed=[];
        foreach ($user['odoo_buyers']??[] as $name) if (is_string($name)&&ReportBuyerAttribution::norm($name)!=='') $allowed[ReportBuyerAttribution::norm($name)]=true;
        $models=$snapshot['models'];
        $parents=[];
        $attribution??=ReportBuyerAttribution::build($models,$main);
        foreach (ReportBuyerAttribution::PARENTS as $model=>$unused) {
            $models[$model]=array_values(array_filter($models[$model],static function($row) use ($attribution,$model,$allowed) {
                $label=ReportBuyerAttribution::value($attribution,$model,$row);
                if ($label===null) return false;
                $key=ReportBuyerAttribution::norm($label);
                return $key!=='' && $key!=='sin asignar' && isset($allowed[$key]);
            }));
            $parents[$model]=array_fill_keys(array_column($models[$model],'id'),true);
        }
        foreach (['purchase.request.line'=>['request_id','purchase.request'],'purchase.order.line'=>['order_id','purchase.order']] as $model=>[$field,$parent]) {
            $models[$model]=array_values(array_filter($models[$model],static function($row) use ($field,$parent,$parents) {
                $id=$row[$field]??null;if(is_array($id))$id=$id[0]??null;
                return is_int($id)&&isset($parents[$parent][$id]);
            }));
        }
        $snapshot['models']=$models;
        return $snapshot;
    }
}
