<?php
declare(strict_types=1);
require_once __DIR__.'/ReceiptOrderAttribution.php';

final class ReceiptOrderDetail
{
    private static function label(mixed $v): string {return is_array($v)&&is_string($v[1]??null)?$v[1]:'';}
    public static function read(string $name,array $user,callable $read): array {
        if(($user['role']??'')!=='manager')throw new DomainException('Acceso denegado.');
        $name=trim($name);
        if($name===''||strlen($name)>128)throw new InvalidArgumentException();
        $orders=$read('purchase.order',[['name','=',$name]],['id','name','request_id','partner_id','currency_id','company_select','company_id','follower_id','user_id','create_date','date_approve','state','doc_num'],2);
        if(count($orders)!==1||($orders[0]['name']??null)!==$name)return ['found'=>false,'error'=>'Orden no disponible o referencia ambigua en Odoo.'];
        $o=$orders[0];$id=$o['id'];
        if(!is_int($id)||$id<=0)throw new RuntimeException('Identificador inválido.');
        $pr=null;$rid=$o['request_id'][0]??null;
        if(is_int($rid)&&$rid>0){
            $prs=$read('purchase.request',[['id','=',$rid]],['id','requested_by','follower_id','company_select','company_id'],2);
            if(count($prs)===1&&$prs[0]['id']===$rid)$pr=$prs[0];
        }
        $a=ReceiptOrderAttribution::resolve($o,$pr);
        $lines=[];$last=0;
        do{
            $batch=$read('purchase.order.line',[['order_id','=',$id],['id','>',$last]],['id','order_id','name','product_id','product_qty','price_unit','price_total','price_subtotal'],500);
            foreach($batch as $l){
                if(($l['order_id'][0]??null)!==$id||!is_int($l['id']??null)||$l['id']<=$last)throw new RuntimeException('Línea inválida.');
                $last=$l['id'];
                foreach(['product_qty','price_unit','price_total'] as $k)if(!is_numeric($l[$k]??null))throw new RuntimeException('Importe o cantidad no disponible.');
                $lines[]=['producto'=>trim((string)($l['name']??''))?:self::label($l['product_id']??null),'cantidad'=>round((float)$l['product_qty'],4),'precio_unitario'=>round((float)$l['price_unit'],4),'total'=>round((float)$l['price_total'],2)];
                if(count($lines)>10000)throw new RuntimeException('Documento demasiado extenso.');
            }
        }while(count($batch)===500);
        $date='';
        if(is_string($o['create_date']??null)&&$o['create_date']!=='')$date=(new DateTimeImmutable($o['create_date'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Guatemala'))->format('Y-m-d');
        $currency=self::label($o['currency_id']??null);if($currency==='')throw new RuntimeException('Divisa no disponible.');
        $meta=['oc_odoo'=>$name,'fecha'=>$date,'sociedad'=>$a['society'],'comprador'=>$a['buyer'],'solicitado_por'=>$a['requester']??'','solicitud'=>self::label($o['request_id']??null),'proveedor'=>$a['supplier'],'divisa'=>$currency,'oc_sap'=>is_scalar($o['doc_num']??null)?(string)($o['doc_num']?:''):'','estado_oc'=>['draft'=>'Borrador','sent'=>'Enviada','to approve'=>'Por aprobar','purchase'=>'Orden de compra','done'=>'Finalizada','cancel'=>'Cancelada'][$o['state']??'']??''];
        return ['found'=>true,'type'=>'oc','id'=>$name,'meta'=>$meta,'detail'=>['proveedor'=>$a['supplier'],'divisa'=>$currency,'lineas'=>$lines],'sol_meta'=>null,'can_edit_note'=>false,'source'=>'odoo_on_demand'];
    }
}
