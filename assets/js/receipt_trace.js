(function(){
'use strict';
const el=id=>document.getElementById(id);if(!el('receiptTraceDialog'))return;
let request=0,relatedRequest=0,mode='',value='',offset=0,total=0;
const labels={receipt:'Recepción',return:'Devolución',pending:'Pendiente',cancelled:'Cancelado',unresolved:'Sin resolver',internal:'Interno',scrap:'Desecho'};
const node=(tag,v,cls)=>{const e=document.createElement(tag);e.textContent=String(v??'');if(cls)e.className=cls;return e;};
function button(label,fn){const b=node('button',label,'underline font-bold text-cresta-blue dark:text-sky-300 text-left');b.type='button';b.onclick=fn;return b;}
async function api(m,v,o=0){const q=new URLSearchParams({action:'receipt_trace',mode:m,value:String(v),offset:String(o)});const resp=await fetch('?'+q,{cache:'no-store'});const data=await resp.json();if(!resp.ok||!data.ok)throw Error(data.error||'Consulta no disponible');return data.result;}
function navigate(type,id){if(!id)return;for(const name of ['receiptTraceDialog','rcRowDialog']){const d=el(name);if(d?.open)d.close();}openDocumentDetail(type,id);}
function render(result){
 const body=el('receiptTraceBody');body.replaceChildren();total=result.total;
 body.append(node('p',total+' movimiento(s) · '+result.documents+' documento(s) distinto(s). Cantidades por producto; no representa existencias físicas.','text-xs text-slate-500'));
 if(!result.rows.length)body.append(node('p','Sin documentos relacionados en la publicación disponible.','p-4'));
 for(const row of result.rows){
   const card=node('section','','rounded-xl border border-slate-200 dark:border-gray-700 p-3 space-y-2');
   const top=node('div','','flex flex-wrap justify-between gap-2');top.append(button(row.document||('Movimiento '+row.move_id),()=>open('picking',row.picking_id)),node('span',labels[row.kind]||row.kind,'text-xs font-bold'));card.append(top);
   card.append(node('p',row.product,'font-semibold text-sm'),node('p',(row.date||'Sin fecha')+' · '+(row.date_basis==='done'?'Fecha efectiva':row.date_basis==='scheduled'?'Fecha programada':row.date_basis==='created'?'Fecha creación':'Sin base de fecha')+' · '+(row.buyer||'Sin atribución')+' · '+(row.society||''),'text-xs'));
   card.append(node('p','Cantidad normalizada: '+(row.quantity??'—')+' '+(row.uom||'')+' · Original: '+(row.original??'—')+' '+(row.original_uom||''),'text-xs'));
   const links=node('div','','flex flex-wrap gap-3 text-xs');
   if(row.order)links.append(button('OC '+row.order,()=>navigate('oc',row.order)));
   if(row.request)links.append(button('PR '+row.request,()=>navigate('sol',row.request)));
   if(row.backorder_id)links.append(button('Documento anterior #'+row.backorder_id,()=>open('picking',row.backorder_id)));
   if(row.return_move_id)links.append(button('Movimiento original #'+row.return_move_id,()=>open('move',row.return_move_id)));
   if(row.issue)links.append(node('span','Excepción: '+row.issue,'text-amber-700 dark:text-amber-300'));
   card.append(links);body.append(card);
 }
 el('receiptTracePage').textContent=total?(offset+1)+'–'+(offset+result.rows.length)+' de '+total:'0 resultados';
 el('receiptTracePrev').disabled=offset===0;el('receiptTraceNext').disabled=offset+result.rows.length>=total;
}
async function load(){const version=++request;const d=el('receiptTraceDialog');el('receiptTraceTitle').textContent=({search:'Recepciones · ',picking:'Documento #',order:'Recepciones de OC ',move:'Movimiento #'})[mode]+value;el('receiptTraceBody').replaceChildren(node('p','Consultando…'));el('receiptTracePrev').disabled=true;el('receiptTraceNext').disabled=true;el('receiptTracePage').textContent='';if(!d.open)d.showModal();try{const r=await api(mode,value,offset);if(version===request&&d.open)render(r);}catch(e){if(version===request)el('receiptTraceBody').replaceChildren(node('p',e.message,'text-cresta-red'));}}
function open(m,v){if(v===null||v===undefined||v==='')return;mode=m;value=String(v);offset=0;load();}
el('receiptTraceDialog').addEventListener('close',()=>++request);
el('receiptTracePrev').onclick=()=>{if(offset>=100){offset-=100;load();}};
el('receiptTraceNext').onclick=()=>{if(offset+100<total){offset+=100;load();}};
function resetRelated(){++relatedRequest;const box=el('receiptRelated');if(box){box.classList.add('hidden');box.replaceChildren();}}
async function related(type,id,data){resetRelated();if(type!=='oc')return;const version=relatedRequest,box=el('receiptRelated');if(!box)return;box.classList.remove('hidden');box.append(node('p','Consultando recepciones vinculadas…'));
 try{const r=await api('order',id);if(version!==relatedRequest)return;if(data){data.receipt_cycle=r.cycle;renderDocumentTimeline(data);}box.replaceChildren(node('h4','Recepciones documentadas','font-bold mb-2'),node('p',r.documents+' documento(s) · '+r.total+' movimiento(s).'));if(r.total)box.append(button('Consultar recepciones relacionadas',()=>open('order',id)));else box.append(node('p','Sin recepción vinculada en esta publicación; no demuestra incumplimiento.','text-slate-500'));}
 catch(e){if(version===relatedRequest){if(data){data.receipt_cycle={state:'indeterminate',receipt_count:0};renderDocumentTimeline(data);}box.replaceChildren(node('p',e.message,'text-slate-500'));}}
}
window.ReceiptTraceUI={open,related,resetRelated,search:(q)=>api('documents',q),searchTab:()=>{const q=typeof globalSearchQuery==='string'?globalSearchQuery:'';if(q)open('search',q);}};
})();
