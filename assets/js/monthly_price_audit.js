(()=>{
'use strict';
const $=id=>document.getElementById(id);
const month=$('auditMonth'),form=$('monthlyAuditForm'),status=$('auditStatus');
const parts=new Intl.DateTimeFormat('en-CA',{timeZone:'America/Guatemala',year:'numeric',month:'2-digit'}).formatToParts(new Date());
const y=Number(parts.find(p=>p.type==='year').value),m=Number(parts.find(p=>p.type==='month').value);
month.max=(m===1?y-1:y)+'-'+String(m===1?12:m-1).padStart(2,'0');month.value=month.max;
let query=null,rows=[],count=0,lines=0,unevaluable=0,running=false,stop=false,complete=false;
const name=v=>Array.isArray(v)?v[1]:'';
const el=(tag,t)=>{const e=document.createElement(tag);e.textContent=t;return e;};
function render(){
 status.textContent=(complete?'Consulta finalizada':'Cobertura parcial')+' · '+count+' OC · '+lines+' líneas · '+unevaluable+' no evaluables · '+rows.length+' alertas';
 $('auditXlsx').disabled=$('auditPdf').disabled=!rows.length||running;
}
function append(o){
 count++;
 for(const r of o.results){
 lines++;const e=r.evaluation;if(e.status==='not_evaluable')unevaluable++;
 if(e.status!=='alert')continue;
 const row={Mes:query.month,OC:o.order.name,Fecha:o.order.create_date,Linea:r.source.id,Producto:name(r.source.product_id),Proveedor:name(o.order.partner_id),Comprador:name(o.order.assigned_to),Sociedad:name(o.order.company_select),Moneda:e.currency_code,Precio:e.current.price,Promedio:e.metrics.average.reference,Mejor:e.metrics.best.reference,DesviacionPromedio:e.metrics.average.deviation,DesviacionMejor:e.metrics.best.deviation,Severidad:e.severity,Referencias:e.order_count};
 rows.push(row);
 const d=el('details','');d.className='border-b p-2';d.append(el('summary',row.OC+' · '+row.Producto+' · '+row.Proveedor+' · '+row.Moneda+' '+row.Precio+' · '+row.Severidad));
 d.append(el('p',Object.entries(row).map(([k,v])=>k+': '+v).join(' | ')));
 const headers=new Map(o.history_headers.map(h=>[h.id,h]));
 for(const ref of e.references)d.append(el('p',(headers.get(ref.order_id)?.name||ref.order_id)+' · '+name(headers.get(ref.order_id)?.partner_id)+' · '+ref.date_approve+' · '+ref.price+' · cantidad '+ref.quantity));
 $('auditResults').append(d);
 }
}
async function run(){
 if(running||complete||!query)return;
 running=true;stop=false;form.querySelector('button[type=submit],button:not([type])').disabled=true;$('auditStop').disabled=false;$('auditResume').disabled=true;render();
 try{
 while(!stop&&!complete){
 const res=await fetch('?action=monthly_price_audit',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CRESTA_CSRF},body:JSON.stringify(query),cache:'no-store'});
 const j=await res.json();if(!res.ok||!j.ok)throw Error(j.error||'Consulta no disponible');
 for(const o of j.result.orders)append(o);
 complete=j.result.next===null;if(!complete)query.cursor=j.result.next;render();
 if(!complete&&!stop)await new Promise(resolve=>setTimeout(resolve,150));
 }
 }catch(e){render();status.textContent+=' · '+e.message;}
 finally{running=false;form.querySelector('button[type=submit],button:not([type])').disabled=false;$('auditStop').disabled=true;$('auditResume').disabled=complete; $('auditXlsx').disabled=$('auditPdf').disabled=!rows.length;}
}
form.onsubmit=e=>{e.preventDefault();if(running)return;query={month:month.value,buyer:$('auditBuyer').value,supplier:$('auditSupplier').value,company:$('auditCompany').value,cursor:0};rows=[];count=lines=unevaluable=0;complete=false;$('auditResults').replaceChildren();run();};
$('auditStop').onclick=()=>{stop=true;};$('auditResume').onclick=run;
const coverage=()=>complete?'Finalizada':'Parcial';
$('auditXlsx').onclick=()=>{const w=XLSX.utils.book_new();XLSX.utils.book_append_sheet(w,XLSX.utils.json_to_sheet(rows.map(r=>({...r,Cobertura:coverage()}))),'Auditoria');XLSX.writeFile(w,'auditoria-'+query.month+'.xlsx');};
$('auditPdf').onclick=()=>{const p=new jspdf.jsPDF();let y=15;p.setFontSize(10);p.text('Grupo Cresta - Auditoria '+query.month+' - '+coverage(),10,y);for(const r of rows){for(const t of p.splitTextToSize(Object.entries(r).map(([k,v])=>k+': '+v).join(' | '),190)){if(y>280){p.addPage();y=10;}y+=5;p.text(t,10,y);}y+=4;}p.save('auditoria-'+query.month+'.pdf');};
})();
