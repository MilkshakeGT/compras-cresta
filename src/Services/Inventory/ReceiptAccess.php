<?php
declare(strict_types=1);
require_once __DIR__.'/../../Security/ModulePermissions.php';
require_once __DIR__.'/../Reports/ReportBuyerAttribution.php';

/** Authorization before aggregation, options, trace or export. */
final class ReceiptAccess
{
    public static function allowed(array $user): bool {
        return ModulePermissions::allows($user,'receipts');
    }
    public static function buyers(array $user): array {
        $allowed=[];
        foreach($user['odoo_buyers']??[] as $name)if(is_string($name)){
            $key=ReportBuyerAttribution::norm($name);
            if(!in_array($key,['','sin asignar','sin atribucion'],true))$allowed[$key]=true;
        }
        return $allowed;
    }
    public static function owns(array $row,array $buyers): bool {
        $id=$row['order_id']??null;
        $buyer=$row['buyer']??null;
        return is_int($id)&&$id>0&&is_string($buyer)&&($row['attribution_source']??null)==='odoo_linked_order'
            &&isset($buyers[ReportBuyerAttribution::norm($buyer)]);
    }
}
