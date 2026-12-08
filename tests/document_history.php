<?php
declare(strict_types=1);
require __DIR__.'/../src/Services/OdooChatterService.php';
require __DIR__.'/../src/Core/ActionRouter.php';
function check(bool $ok): void { if (!$ok) throw new RuntimeException('History assertion failed'); }
check(OdooChatterService::authorizedName(['found'=>false,'meta'=>['id'=>'X']],'sol')===null);
check(OdooChatterService::authorizedName(['found'=>true,'meta'=>null],'oc')===null);
check(OdooChatterService::authorizedName(['found'=>true,'meta'=>['oc_odoo'=>'X']],'oc')==='X');
check(OdooChatterService::directOrderName(['role'=>'manager'],'oc','X')==='X');
check(OdooChatterService::directOrderName(['role'=>'buyer'],'oc','X')===null);
check(OdooChatterService::directOrderName(['role'=>'manager','active'=>false],'oc','X')===null);
check(OdooChatterService::directOrderName(['role'=>'manager'],'sol','X')===null);
session_start();
$u=['role'=>'buyer','modules'=>[]];
check(ActionRouter::authorize(null,'document_history','POST',null)===401);
check(ActionRouter::authorize($u,'document_history','GET',null)===405);
check(ActionRouter::authorize($u,'document_history','POST',null)===403);
check(ActionRouter::authorize($u,'document_history','POST',CsrfProtection::token())===200);
$read=function($model,$domain,$fields,$limit,$order) {
    if ($model==='purchase.order') {check($domain===[['name','=','X']]);return [['id'=>8,'name'=>'X']];}
    if ($model==='mail.message') {check($domain===[['model','=','purchase.order'],['res_id','=',8],['id','<',50]]);check($limit===31);return [['id'=>49,'date'=>'2026-01-01 12:00:00','body'=>'<p>Hello</p><script>bad()</script>','attachment_ids'=>[4]]];}
    check($model==='mail.tracking.value' && $domain===[['mail_message_id','in',[49]]]);
    return [['mail_message_id'=>[49,''],'field_id'=>[1,'State'],'old_value_char'=>'A','new_value_char'=>'B']];
};
$r=OdooChatterService::page($read,'oc','X',50);
check($r['messages'][0]['body']==='Hello');
check($r['messages'][0]['date']==='2026-01-01 06:00:00');
check($r['messages'][0]['changes'][0]['new']==='B');
check($r['messages'][0]['attachment_count']===1 && $r['next_before']===null);
echo "Document history tests passed\n";

check(ActionRouter::authorize($u,'document_attachment','POST',null)===403);
check(ActionRouter::authorize($u,'document_attachment','POST',CsrfProtection::token())===200);
$attachmentRead=function($model,$domain,$fields,$limit,$order){
    if($model==='purchase.order')return [['id'=>8,'name'=>'X']];
    if($model==='mail.message'){check($domain===[['id','=',49],['model','=','purchase.order'],['res_id','=',8]]);return [['id'=>49,'attachment_ids'=>[4]]];}
    check($model==='ir.attachment'&&in_array(['res_id','=',8],$domain,true)&&in_array(['res_model','=','purchase.order'],$domain,true));
    if(in_array('datas',$fields,true))return [['id'=>4,'datas'=>base64_encode("%PDF-1.4\n%%EOF")]];
    return [['id'=>4,'name'=>'support.pdf','mimetype'=>'application/pdf','file_size'=>14]];
};
check(OdooChatterService::attachment($attachmentRead,'oc','X',49,4)['mime']==='application/pdf');
$denied=false;try{OdooChatterService::attachment($attachmentRead,'oc','X',49,5);}catch(RuntimeException $e){$denied=true;}check($denied);
echo "Attachment scope tests passed\n";
