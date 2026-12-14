(()=>{
'use strict';
const $=id=>document.getElementById(id);
const month=$('auditMonth'),form=$('monthlyAuditForm'),status=$('auditStatus');
if(!form)return;
for(const [id,historical] of [['auditTabPreventive',false],['auditTabHistorical',true]])$(id).onclick=()=>{
 $('auditPreventivePanel').hidden=historical;$('auditHistoricalPanel').hidden=!historical;
 for(const [key,active] of [['auditTabPreventive',!historical],['auditTabHistorical',historical]]){$(key).className='px-4 py-2 rounded font-semibold '+(active?'bg-cresta-navy text-white':'border');$(key).setAttribute('aria-pressed',String(active));}
};
const parts=new Intl.DateTimeFormat('en-CA',{timeZone:'America/Guatemala',year:'numeric',month:'2-digit'}).formatToParts(new Date());
const y=Number(parts.find(p=>p.type==='year').value),m=Number(parts.find(p=>p.type==='month').value);
month.max=(m===1?y-1:y)+'-'+String(m===1?12:m-1).padStart(2,'0');month.value=month.max;
let query=null,rows=[],count=0,lines=0,unevaluable=0,running=false,stop=false,complete=false;
let total=null,phase='idle',elapsed=0,started=0,timer=null;
const duration=ms=>{const sec=Math.floor(ms/1000);return Math.floor(sec/3600)+':'+String(Math.floor(sec/60)%60).padStart(2,'0')+':'+String(sec%60).padStart(2,'0');};
function progress(){
 const ms=elapsed+(running?performance.now()-started:0);
 const percent=complete?100:total===null?null:total===0?0:Math.min(99,Math.floor(count/total*100));
 $('auditProgressPanel').hidden=!query;
 $('auditPhase').textContent=phase;
 $('auditPercent').textContent=percent===null?'—':percent+'%';
 if(percent===null)$('auditProgress').removeAttribute('value');else $('auditProgress').value=percent;
 $('auditCoverage').textContent=count+' OC procesadas'+(total===null?'':' de '+total+' previstas inicialmente · '+Math.max(0,total-count)+' pendientes estimadas')+(complete&&total!==null&&count!==total?' · El universo cambió durante la consulta':'');
 $('auditElapsed').textContent=duration(ms);
 $('auditEta').textContent=complete?'0:00:00':running&&count>0&&total!==null&&total>count?'≈ '+duration(ms/count*(total-count)):'—';
}
const name=v=>Array.isArray(v)?v[1]:'';
const el=(tag,t)=>{const e=document.createElement(tag);e.textContent=t;return e;};
function render(){
 $('auditKpis').replaceChildren(...[['OC auditadas',count],['Líneas analizadas',lines],['Alertas',rows.length],['No evaluables',unevaluable]].map(([label,value])=>{const c=styled('div','','border rounded-lg p-3');c.append(styled('p',label,'text-sm'),styled('p',String(value),'text-2xl font-bold'));return c;}));
 progress();
 status.textContent=(complete?'Consulta finalizada':'Cobertura parcial')+' · '+count+' OC · '+lines+' líneas · '+unevaluable+' no evaluables · '+rows.length+' alertas';
 $('auditXlsx').disabled=$('auditPdf').disabled=!rows.length||running;
}
const severity={critical:'Crítica',high:'Alta',moderate:'Moderada'};
const money=(v,c)=>Number.isFinite(v)?c+' '+v.toLocaleString('es-GT',{minimumFractionDigits:2,maximumFractionDigits:4}):'—';
const pct=v=>Number.isFinite(v)?(v>0?'+':'')+v.toFixed(2)+'%':'—';
const styled=(tag,t,cls)=>{const e=el(tag,t);e.className=cls;return e;};
function doc(reference,label){if(!reference)return el('span',label);const b=styled('button',label,'underline font-semibold text-cresta-navy dark:text-blue-300');b.type='button';b.onclick=()=>openDocumentDetail('oc',reference);return b;}
for(const [suffix,field] of [['Buyer','buyer'],['Supplier','supplier'],['Company','company']]){
 const input=$('audit'+suffix),list=$('audit'+suffix+'Options');let timer,seq=0;
 const close=()=>{list.hidden=true;list.replaceChildren();};
 const show=t=>{list.replaceChildren(styled('div',t,'p-3 text-sm'));list.hidden=false;};
 input.addEventListener('input',()=>{clearTimeout(timer);const n=++seq;close();if(input.value.trim().length<2||!month.validity.valid)return;
 show('Buscando…');
 timer=setTimeout(async()=>{try{const res=await fetch('?action=monthly_price_audit',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CRESTA_CSRF},body:JSON.stringify({op:'suggest',month:month.value,field,term:input.value,buyer:$('auditBuyer').value,supplier:$('auditSupplier').value,company:$('auditCompany').value}),cache:'no-store'});const j=await res.json();if(n!==seq)return;if(!res.ok||!j.ok)throw Error();list.replaceChildren();for(const v of j.result.suggestions){const b=styled('button',v,'block w-full text-left px-3 py-2 text-sm hover:bg-gray-100 dark:hover:bg-gray-700');b.type='button';b.onclick=()=>{input.value=v;++seq;close();input.focus();};list.append(b);}if(!list.children.length)show('Sin coincidencias');else list.hidden=false;}catch(e){if(n===seq)show('No se pudieron cargar sugerencias. Puedes escribir el nombre.');}},350);});
 input.addEventListener('keydown',e=>{if(e.key==='Escape'){++seq;close();}});
 document.addEventListener('click',e=>{if(!list.contains(e.target)&&e.target!==input){++seq;close();}});
 month.addEventListener('change',()=>{++seq;clearTimeout(timer);close();});
}
function append(o){
 count++;
 for(const r of o.results){
 lines++;const e=r.evaluation;if(e.status==='not_evaluable')unevaluable++;
 if(e.status!=='alert')continue;
 const row={Mes:query.month,OC:o.order.name,Fecha:o.order.create_date,Linea:r.source.id,Producto:name(r.source.product_id),Proveedor:name(o.order.partner_id),Comprador:name(o.order.audit_buyer)||'Sin asignar',Sociedad:name(o.order.company_select),Moneda:e.currency_code,Precio:e.current.price,Promedio:e.metrics.average.reference,Mejor:e.metrics.best.reference,DesviacionPromedio:e.metrics.average.deviation,DesviacionMejor:e.metrics.best.deviation,Severidad:e.severity,Referencias:e.order_count};
 rows.push(row);
 const d=styled('details','','border rounded-lg bg-white dark:bg-gray-900 overflow-hidden');
 const summary=styled('summary','','cursor-pointer p-3 font-semibold bg-cresta-navy text-white');
 summary.append(el('span',row.OC+' · '+row.Producto+' · '+severity[e.severity]+' · '+money(row.Precio,row.Moneda)));d.append(summary);
 const body=styled('div','','p-4 space-y-3');const title=styled('div','','flex flex-wrap gap-2 items-center');title.append(doc(o.order.name,row.OC),el('span',row.Proveedor+' · '+row.Comprador+' · '+row.Sociedad));body.append(title);
 const grid=styled('div','','grid grid-cols-1 sm:grid-cols-3 gap-2');
 for(const [label,value,delta] of [['Precio comprado',row.Precio,null],['Promedio histórico',row.Promedio,row.DesviacionPromedio],['Mejor precio histórico',row.Mejor,row.DesviacionMejor]]){const c=styled('div','','border rounded p-3');c.append(styled('p',label,'text-xs'),styled('p',money(value,row.Moneda),'text-xl font-bold'));if(delta!==null)c.append(styled('p',pct(delta),delta>5?'text-cresta-red font-bold':'text-sm'));grid.append(c);}body.append(grid);
 const reason=styled('div','','border-l-4 border-cresta-red p-3');reason.append(styled('h4','Motivo de alerta','font-bold text-cresta-red'));
 for(const [label,metric] of [['R01 · Promedio histórico',e.metrics.average],['R02 · Mejor precio histórico',e.metrics.best]])reason.append(el('p',label+': '+pct(metric.deviation)+(metric.deviation>5?' — supera umbral; impacto potencial '+money(metric.impact,row.Moneda):' — dentro del umbral')));body.append(reason);
 body.append(styled('h4','Referencias históricas · '+e.order_count+' OC','font-bold'));
 const headers=new Map(o.history_headers.map(h=>[h.id,h]));
 const wrap=styled('div','','overflow-x-auto');const table=styled('table','','w-full text-sm text-left');const head=el('tr','');for(const t of ['OC','Proveedor','Fecha aprobación (UTC)','Precio neto','Cantidad normalizada'])head.append(styled('th',t,'p-2 bg-cresta-navy text-white'));table.append(head);
 for(const ref of e.references){const h=headers.get(ref.order_id),tr=styled('tr','','border-b');const td=styled('td','','p-2');td.append(doc(h?.name,h?.name||'ID '+ref.order_id));tr.append(td);for(const t of [name(h?.partner_id),ref.date_approve,money(ref.price,row.Moneda),String(ref.quantity)])tr.append(styled('td',t,'p-2'));table.append(tr);}wrap.append(table);body.append(wrap);d.append(body);$('auditResults').append(d);
 }
}
async function run(){
 if(running||complete||!query)return;
 running=true;stop=false;started=performance.now();phase=total===null?'Calculando universo…':'En ejecución';timer=setInterval(progress,1000);form.querySelector('button[type=submit]').disabled=true;$('auditStop').disabled=false;$('auditResume').disabled=true;render();
 try{
 if(total===null){const res=await fetch('?action=monthly_price_audit',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CRESTA_CSRF},body:JSON.stringify({...query,op:'count'}),cache:'no-store'});const j=await res.json();if(!res.ok||!j.ok||!Number.isInteger(j.result?.total)||j.result.total<0)throw Error(j.error||'No se pudo contar el universo');total=j.result.total;}
 phase=stop?'Pausando…':'En ejecución';render();
 while(!stop&&!complete){
 const res=await fetch('?action=monthly_price_audit',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CRESTA_CSRF},body:JSON.stringify(query),cache:'no-store'});
 const j=await res.json();if(!res.ok||!j.ok)throw Error(j.error||'Consulta no disponible');
 for(const o of j.result.orders)append(o);
 complete=j.result.next===null;if(!complete)query.cursor=j.result.next;render();
 if(!complete&&!stop)await new Promise(resolve=>setTimeout(resolve,150));
 }
 phase=complete?'Finalizada':'Pausada';
 }catch(e){phase='Interrumpida: '+e.message;}
 finally{elapsed+=performance.now()-started;running=false;clearInterval(timer);render();form.querySelector('button[type=submit],button:not([type])').disabled=false;$('auditStop').disabled=true;$('auditResume').disabled=complete; $('auditXlsx').disabled=$('auditPdf').disabled=!rows.length;}
}
form.onsubmit=e=>{e.preventDefault();if(running)return;query={month:month.value,buyer:$('auditBuyer').value,supplier:$('auditSupplier').value,company:$('auditCompany').value,cursor:0};rows=[];count=lines=unevaluable=0;complete=false;total=null;elapsed=0;$('auditResults').replaceChildren();run();};
$('auditStop').onclick=()=>{stop=true;phase='Pausando…';progress();};$('auditResume').onclick=run;
const coverage=()=>complete?'Finalizada':'Parcial';
$('auditXlsx').onclick=()=>{const w=XLSX.utils.book_new();XLSX.utils.book_append_sheet(w,XLSX.utils.json_to_sheet(rows.map(r=>({...r,Cobertura:coverage()}))),'Auditoria');XLSX.writeFile(w,'auditoria-'+query.month+'.xlsx');};
$('auditPdf').onclick=async()=>{try{await CrestaAlertPdf({title:'Informe de auditoría de precios',subtitle:query.month+' | '+coverage()+' | Generado: '+new Date().toLocaleString('es-GT',{timeZone:'America/Guatemala'}),filters:[['Comprador',query.buyer],['Proveedor',query.supplier],['Sociedad',query.company]],metrics:[['OC auditadas',count],['Líneas analizadas',lines],['No evaluables',unevaluable],['Detecciones',rows.length],...Object.entries(severity).map(([k,l])=>[l,rows.filter(r=>r.Severidad===k).length])],rows,filename:'auditoria-'+query.month+'.pdf'});}catch(e){status.textContent='Exportación PDF no disponible: '+e.message;}};
})();
