<?php
declare(strict_types=1);
require_once __DIR__.'/ReceiptOrderAttribution.php';
require_once __DIR__.'/../../Security/ModulePermissions.php';

final class ReceiptOrderDetail
{
    private static function label(mixed $v): string {return is_array($v)&&is_string($v[1]??null)?$v[1]:'';}
    private static function timestamp(mixed $v): ?int {
        if(!is_string($v)||trim($v)==='')return null;
        $v=trim($v);$dateOnly=preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)===1;
        $format=$dateOnly?'Y-m-d H:i:s':'Y-m-d H:i:s';
        $value=$dateOnly?$v.' 12:00:00':$v;
        $d=DateTimeImmutable::createFromFormat('!'.$format,$value,new DateTimeZone($dateOnly?'America/Guatemala':'UTC'));
        return $d&&$d->format($format)===$value?$d->getTimestamp():null;
    }
    private static function local(?int $ts): ?string {
        return $ts===null?null:(new DateTimeImmutable('@'.$ts))->setTimezone(new DateTimeZone('America/Guatemala'))->format('Y-m-d H:i');
    }
    private static function days(?int $a,?int $b,bool $strict=false): ?float {
        return $a===null||$b===null||($strict&&$b<$a)?null:round(max(0,($b-$a)/86400),2);
    }
    public static function read(string $name,array $user,callable $read,?int $alertOrderId=null): array {
        if(($user['role']??'')!=='manager'&&($alertOrderId===null||$alertOrderId<=0||!ModulePermissions::allows($user,'alerts')))throw new DomainException('Acceso denegado.');
        $name=trim($name);
        if($name===''||strlen($name)>128)throw new InvalidArgumentException();
        $orders=$read('purchase.order',($alertOrderId===null?[['name','=',$name]]:[['name','=',$name],['id','=',$alertOrderId]]),['id','name','request_id','partner_id','currency_id','company_select','company_id','follower_id','user_id','create_date','date_approve','state','doc_num','sap_date','autorizador_1','autorizador_2'],2);
        if(count($orders)!==1||($orders[0]['name']??null)!==$name)return ['found'=>false,'error'=>'Orden no disponible o referencia ambigua en Odoo.'];
        $o=$orders[0];$id=$o['id'];
        if(!is_int($id)||$id<=0||($alertOrderId!==null&&$id!==$alertOrderId))throw new RuntimeException('Identificador inválido.');
        $pr=null;$rid=$o['request_id'][0]??null;
        if(is_int($rid)&&$rid>0){
            $prs=$read('purchase.request',[['id','=',$rid]],['id','requested_by','follower_id','company_select','company_id','create_date','date_start','approval_date','assigned_to','state'],2);
            if(count($prs)===1&&$prs[0]['id']===$rid)$pr=$prs[0];
        }
        $a=ReceiptOrderAttribution::resolve($o,$pr);
        $lines=[];$last=0;
        do{
            $batch=$read('purchase.order.line',[['order_id','=',$id],['id','>',$last]],['id','order_id','name','product_id','product_qty','price_unit','price_total','price_subtotal','qty_received','product_uom'],500);
            foreach($batch as $l){
                if(($l['order_id'][0]??null)!==$id||!is_int($l['id']??null)||$l['id']<=$last)throw new RuntimeException('Línea inválida.');
                $last=$l['id'];
                foreach(['product_qty','price_unit','price_total'] as $k)if(!is_numeric($l[$k]??null))throw new RuntimeException('Importe o cantidad no disponible.');
                $lines[]=['producto'=>trim((string)($l['name']??''))?:self::label($l['product_id']??null),'cantidad'=>round((float)$l['product_qty'],4),'cantidad_recibida'=>is_numeric($l['qty_received']??null)?round((float)$l['qty_received'],4):null,'line_id'=>$l['id'],'uom_name'=>self::label($l['product_uom']??null),'precio_unitario'=>round((float)$l['price_unit'],4),'total'=>round((float)$l['price_total'],2)];
                if(count($lines)>10000)throw new RuntimeException('Documento demasiado extenso.');
            }
        }while(count($batch)===500);
        $crePr=self::timestamp($pr['create_date']??null)??self::timestamp($pr['date_start']??null);
        $aprPr=self::timestamp($pr['approval_date']??null);
        $creOc=self::timestamp($o['create_date']??null);
        $aprOc=self::timestamp($o['date_approve']??null);
        $sap=self::timestamp($o['sap_date']??null);
        $date=substr(self::local($creOc)??'',0,10);
        $currency=self::label($o['currency_id']??null);if($currency==='')throw new RuntimeException('Divisa no disponible.');
        $meta=['oc_odoo'=>$name,'fecha'=>$date,'sociedad'=>$a['society'],'comprador'=>$a['buyer'],'solicitado_por'=>$a['requester']??'','solicitud'=>self::label($o['request_id']??null),'proveedor'=>$a['supplier'],'divisa'=>$currency,'oc_sap'=>is_scalar($o['doc_num']??null)?(string)($o['doc_num']?:''):'','estado_oc'=>['draft'=>'Borrador','sent'=>'Enviada','to approve'=>'Por aprobar','purchase'=>'Orden de compra','done'=>'Finalizada','cancel'=>'Cancelada'][$o['state']??'']??''];
        $meta+=['f_creacion_sol'=>self::local($crePr),'f_aprobacion_sol'=>self::local($aprPr),'f_creacion_oc'=>self::local($creOc),'f_aprobacion_oc'=>self::local($aprOc),'f_creacion_sap'=>self::local($sap),'autorizador_sol'=>self::label($pr['assigned_to']??null),'autorizador_oc_1'=>trim((string)($o['autorizador_1']??'')),'autorizador_oc_2'=>trim((string)($o['autorizador_2']??'')),'d_aprob_sol'=>self::days($crePr,$aprPr,true),'d_comprador'=>self::days($aprPr,$creOc),'d_aprob_oc'=>self::days($creOc,$aprOc),'d_to_sap_oc'=>self::days($creOc,$sap),'is_cancelada'=>($o['state']??'')==='cancel','en_sap'=>$meta['oc_sap']!=='','estado_sol'=>['draft'=>'Borrador','to_approve'=>'Por aprobar','approved'=>'Aprobado','done'=>'hecho','rejected'=>'Rechazado'][$pr['state']??'']??'','timeline_direct'=>true];
        return ['found'=>true,'type'=>'oc','id'=>$name,'meta'=>$meta,'detail'=>['proveedor'=>$a['supplier'],'divisa'=>$currency,'lineas'=>$lines],'sol_meta'=>null,'can_edit_note'=>false,'source'=>'odoo_on_demand'];
    }
}
