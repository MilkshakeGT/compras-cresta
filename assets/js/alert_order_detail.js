(() => {
'use strict';
const $=id=>document.getElementById(id);
const node=(tag,value,cls='')=>{const e=document.createElement(tag);e.textContent=String(value??'—');e.className=cls;return e;};
let revision=0;
window.CrestaAlertOrderDetail=async order=>{
 if($('alertsApp').dataset.canExclude==='1'){openDocumentDetail('oc',order.name);return;}
 const dialog=$('alertScopedOrder'),body=$('alertScopedContent'),version=++revision;
 body.replaceChildren(node('h3',order.name,'font-bold text-xl'),node('p','Consultando Odoo…'));
 if(!dialog.open)dialog.showModal();
 try{
  const r=await fetch('?action=alert_order_detail',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CRESTA_CSRF},body:JSON.stringify({id:order.id,name:order.name,token:order.alert_document_token}),cache:'no-store'});
  const j=await r.json();if(!r.ok||!j.ok||!j.result.found)throw Error(j.error||j.result?.error||'Documento no disponible');
  if(version!==revision)return;
  const d=j.result,m=d.meta;body.replaceChildren(node('h3',m.oc_odoo,'font-bold text-xl text-cresta-navy dark:text-white'),node('p','Consulta actual de Odoo · solo lectura','text-xs'));
  for(const [label,key] of [['Proveedor','proveedor'],['Comprador','comprador'],['Sociedad','sociedad'],['Estado','estado_oc'],['Solicitud','solicitud'],['Moneda','divisa'],['Fecha','fecha']])body.append(node('p',label+': '+(m[key]||'—')));
  const wrap=node('div','','overflow-x-auto'),table=node('table','','w-full text-sm'),head=node('tr','');
  for(const label of ['Producto','Cantidad','Recibida','Unidad','Precio unitario','Total'])head.append(node('th',label,'p-2 bg-cresta-navy text-white'));table.append(head);
  for(const l of d.detail.lineas){const tr=node('tr','','border-b');for(const key of ['producto','cantidad','cantidad_recibida','uom_name','precio_unitario','total'])tr.append(node('td',l[key],'p-2'));table.append(tr);}
  wrap.append(table);body.append(wrap);
 }catch(e){if(version===revision)body.append(node('p',e.message,'text-cresta-red'));}
};
$('alertScopedClose').onclick=()=>{revision++;$('alertScopedOrder').close();};
})();
