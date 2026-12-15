(() => {
'use strict';
const $=id=>document.getElementById(id);
const states={pending:'Pendiente',investigating:'En investigación',justified:'Justificada',corrected:'Corregida',escalated:'Escalada',closed:'Cerrada'};
const severity={critical:'Crítica',high:'Alta',moderate:'Moderada'};
const name=v=>Array.isArray(v)?String(v[1]??''):'';
const buyer=a=>{const o=a.source.order;if(a.buyer_attribution)return name(a.buyer_attribution.buyer)||'Sin asignar';return Object.hasOwn(o,'audit_buyer')?(name(o.audit_buyer)||'Sin asignar'):'Sin atribución verificada';};
const num=v=>Number.isFinite(v)?v.toLocaleString('es-GT',{maximumFractionDigits:4}):'—';
const node=(tag,text,cls)=>{const e=document.createElement(tag);e.textContent=text;if(cls)e.className=cls;return e;};
const activeStates=['pending','investigating','escalated'];
const isActive=a=>activeStates.includes(a.status);
const descriptions={pending:'Detección pendiente de investigación.',investigating:'Se verifica la razonabilidad del precio.',justified:'Diferencia explicada y aceptada.',corrected:'Se tomó una acción correctiva.',escalated:'Requiere intervención superior.',closed:'Gestión administrativa concluida.'};
const tones={pending:'text-amber-700 dark:text-amber-300',investigating:'text-blue-700 dark:text-blue-300',escalated:'text-cresta-red',justified:'text-emerald-700 dark:text-emerald-300',corrected:'text-emerald-700 dark:text-emerald-300',closed:'text-slate-600 dark:text-gray-300',critical:'text-cresta-red',high:'text-amber-700 dark:text-amber-300',moderate:'text-slate-600 dark:text-gray-300'};
const moneyTotal=v=>v.toLocaleString('es-GT',{minimumFractionDigits:2,maximumFractionDigits:2});
let all=[],visible=[],selected=null,mode='active',page=0;
const pageSize=25;
function switchMode(next){mode=next;page=0;const filter=$('af_status');if(filter)filter.value='';render();}
function updateStatusOptions(){const filter=$('af_status');const old=filter.value;filter.replaceChildren(new Option('Todos',''));for(const [key,label] of Object.entries(states))if(activeStates.includes(key)===(mode==='active'))filter.append(new Option(label,label));if([...filter.options].some(o=>o.value===old))filter.value=old;}
const fields={buyer:['Comprador',a=>buyer(a)],company:['Sociedad',a=>name(a.source.order.company_select)],supplier:['Proveedor',a=>name(a.source.order.partner_id)],product:['Producto',a=>name(a.source.line.product_id)],status:['Estado',a=>states[a.status]||a.status],severity:['Severidad',a=>severity[a.evaluation.severity]]};
const api=async body=>{const r=await fetch('?action=alerts_dashboard',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CRESTA_CSRF},body:JSON.stringify(body),cache:'no-store'});const j=await r.json();if(!r.ok||!j.ok)throw Error(j.error||'Consulta no disponible');return j.result;};
const impact=a=>Math.max(0,...a.evaluation.rules.map(k=>a.evaluation.metrics[k].impact));
function render(){
 updateStatusOptions();
 const activeCount=all.filter(isActive).length;
 for(const [id,m,label,count] of [['alertActiveTab','active','Activas',activeCount],['alertManagedTab','managed','Gestionadas',all.length-activeCount]]){const b=$(id);b.textContent=label+' ('+count+')';b.setAttribute('aria-pressed',String(mode===m));b.className='px-4 py-2 rounded font-semibold '+(mode===m?'bg-cresta-navy text-white':'border');}
 $('alertHistoricalTotal').textContent='Detecciones históricas totales: '+all.length;
 visible=all.filter(a=>isActive(a)===(mode==='active')&&Object.entries(fields).every(([k,[,get]])=>!$('af_'+k).value||get(a)===$('af_'+k).value));
 const k=$('alertKpis');k.replaceChildren();
 const metrics=mode==='active'?[['Activas',visible.length],...Object.entries(severity).map(([s,l])=>[l,visible.filter(a=>a.evaluation.severity===s).length,s])]:[['Gestionadas',visible.length],...['justified','corrected','closed'].map(s=>[states[s],visible.filter(a=>a.status===s).length,s])];
 for(const [label,n,tone] of metrics){
 const c=node('div','', 'bg-white dark:bg-gray-900 rounded-lg p-4 border');c.append(node('p',label,'text-xs'),node('strong',String(n),'text-2xl '+(tones[tone]||'')));k.append(c);}
 const totals=new Map(),latest=new Map();
 for(const a of all){const id=a.source.line.id;const old=latest.get(id);if(!old||a.created_at>=old.created_at)latest.set(id,a);}
 for(const a of visible){if(latest.get(a.source.line.id)!==a||!['pending','investigating','escalated'].includes(a.status))continue;const c=a.evaluation.currency_code||String(a.evaluation.currency_id);totals.set(c,(totals.get(c)||0)+impact(a));}
 $('alertImpact').hidden=mode!=='active';
 $('alertImpact').textContent='Impacto potencial de últimas detecciones abiertas (sin sumar revisiones ni reglas): '+([...totals].map(([c,v])=>c+' '+moneyTotal(v)).join(' · ')||'—');
 const rows=$('alertRows');rows.replaceChildren();
 const pages=Math.max(1,Math.ceil(visible.length/pageSize));page=Math.min(page,pages-1);
 $('alertPageInfo').textContent=visible.length?'Mostrando '+(page*pageSize+1)+'–'+Math.min((page+1)*pageSize,visible.length)+' de '+visible.length:'Sin alertas para los filtros seleccionados';
 $('alertPrev').disabled=page===0;$('alertNext').disabled=page>=pages-1;
 for(const a of visible.slice(page*pageSize,(page+1)*pageSize)){const o=a.source.order,e=a.evaluation,tr=node('tr','','border-b align-top');
 for(const t of [o.name+' / '+name(a.source.line.product_id),name(o.partner_id)+' / '+buyer(a),e.currency_code+' '+num(e.current.price),num(e.metrics.average.reference)+' / '+num(e.metrics.best.reference)])tr.append(node('td',t,'p-2'));
 tr.append(node('td',severity[e.severity],'p-2 font-semibold '+(tones[e.severity]||'')),node('td',states[a.status],'p-2 font-semibold '+(tones[a.status]||'')));
 const td=node('td','','p-2'),b=node('button','Ver','underline text-cresta-blue dark:text-blue-300');b.onclick=()=>detail(a);td.append(b);tr.append(td);rows.append(tr);}
}
function detail(a){selected=a;const e=a.evaluation,o=a.source.order,d=$('alertEvidence');d.replaceChildren();
 const money=v=>e.currency_code+' '+num(v),pct=v=>Number.isFinite(v)?(v>0?'+':'')+v.toFixed(2)+'%':'—';
 const link=(label,order)=>{const b=node('button',label,'underline font-semibold text-cresta-blue dark:text-blue-300');b.type='button';b.onclick=()=>{$('alertDetail').close();CrestaAlertOrderDetail(order);};return b;};
 const header=node('div','','bg-cresta-navy text-white rounded-lg p-4 space-y-2');
 header.append(node('p',o.name+' · '+severity[e.severity],'font-bold text-lg'),node('p',name(a.source.line.product_id),'font-semibold'),node('p',name(o.partner_id)+' · '+buyer(a)+' · '+name(o.company_select)),node('p',(e.post_approval?'Posterior a aprobación':'Pendiente al detectar')+' · '+a.created_at.replace('T',' ').replace('+00:00',' UTC'),'text-xs'));d.append(header,link('Consultar OC '+o.name,o));if(a.buyer_attribution)d.append(node('p','Comprador recuperado de Odoo el '+a.buyer_attribution.resolved_at+'; corresponde a la asignación consultada, no necesariamente a la fecha de detección.','text-xs'));
 const grid=node('div','','grid grid-cols-1 sm:grid-cols-3 gap-3');
 for(const [label,value,delta] of [['Precio neto comprado',e.current.price,null],['Promedio histórico',e.metrics.average.reference,e.metrics.average.deviation],['Mejor precio histórico',e.metrics.best.reference,e.metrics.best.deviation]]){const c=node('div','','border rounded-lg p-3');c.append(node('p',label,'text-xs'),node('p',money(value),'font-bold text-xl'));if(delta!==null)c.append(node('p',pct(delta),delta>5?'text-cresta-red font-bold':'text-sm'));grid.append(c);}d.append(grid);
 const reason=node('div','','border-l-4 border-cresta-red p-3 space-y-1');reason.append(node('h4','Motivo de alerta','font-bold text-cresta-red'));
 for(const [key,label] of [['average','R01 · Promedio histórico'],['best','R02 · Mejor precio histórico']]){const m=e.metrics[key];reason.append(node('p',label+': '+pct(m.deviation)+(e.rules.includes(key)?' — umbral excedido · impacto potencial '+money(m.impact):' — regla no activada')));}
 reason.append(node('p','Impacto potencial sin sumar reglas: '+money(impact(a)),'font-semibold'));d.append(reason,node('p','Último precio: '+money(e.last?.price)+' · '+e.order_count+' OC históricas · UDM base ID '+(e.current.uom_id??'—')));
 d.append(node('h4','Referencias históricas','font-bold text-cresta-navy dark:text-white'));
 const msg=node('p','Consultando nombres actuales de documentos…','text-xs');d.append(msg);
 const wrap=node('div','','overflow-x-auto'),table=node('table','','w-full text-sm text-left'),head=node('tr','');
 for(const t of ['OC','Proveedor','Fecha aprobación (UTC)','Precio neto','Cantidad normalizada','Control de referencia'])head.append(node('th',t,'p-2 bg-cresta-navy text-white'));table.append(head);
 const cells=[];
 for(const r of e.references){const tr=node('tr','','border-b'),oc=node('td','ID '+r.order_id,'p-2'),supplier=node('td','ID '+r.supplier_id,'p-2');tr.append(oc,supplier);for(const t of [r.date_approve,money(r.price),num(r.quantity)])tr.append(node('td',t,'p-2'));const control=node('td','Consultando…','p-2');tr.append(control);table.append(tr);cells.push({r,oc,supplier,control});}
 wrap.append(table);d.append(wrap);
 const exclusionMessage=node('p','','text-sm');d.append(exclusionMessage);
 function showExclusions(result){
  for(const {r,control} of cells){
   const active=result.active[r.line_id];
   const b=node('button',active?'Restaurar referencia':'Excluir referencia','underline text-cresta-blue dark:text-blue-300');b.type='button';
   b.onclick=async()=>{const note=window.prompt(active?'Justificación de restauración':'Justificación de exclusión histórica confirmada');if(!note?.trim())return;b.disabled=true;try{showExclusions(await api({op:'exclusion_update',id:a.id,line_id:r.line_id,exclude:!active,note}));exclusionMessage.textContent='Cambio registrado. Aplica a futuras evaluaciones; evidencia original intacta.';}catch(err){exclusionMessage.textContent=err.message;}finally{b.disabled=false;}};
   control.replaceChildren(b);if(active)control.append(node('p',active.actor+' · '+active.note,'text-xs'));
  }
 }
 if($('alertsApp').dataset.canExclude==='1')api({op:'exclusions'}).then(showExclusions).catch(()=>{for(const {control} of cells)control.textContent='No disponible';});else for(const {control} of cells)control.textContent='Solo Manager';
 d.append(node('h4','Historial de gestión','font-bold text-cresta-navy dark:text-white'));if(!(a.audit||[]).length)d.append(node('p','Sin revisiones registradas.','text-sm'));for(const h of a.audit||[])d.append(node('p',h.at+' · '+h.actor+' · '+states[h.from]+' → '+states[h.to]+' · '+h.note,'border rounded p-2'));
 $('alertState').value=a.status;$('alertStateHelp').textContent=descriptions[a.status]||'';$('alertNote').value='';$('alertReviewMessage').textContent='';$('alertDetail').showModal();

 api({op:'references',id:a.id}).then(result=>{const map=new Map(result.map(x=>[x.id,x]));for(const {r,oc,supplier} of cells){const h=map.get(r.order_id);if(!h)continue;oc.replaceChildren(link(h.name,h));if(h.partner_id?.[0]===r.supplier_id)supplier.textContent=name(h.partner_id);}msg.textContent='Nombres consultados actualmente en Odoo; precios y cantidades conservados al detectar. IDs sin resolver se mantienen visibles.';}).catch(()=>{msg.textContent='No fue posible recuperar los nombres. Se conserva la evidencia original por ID.';});
}
function exportRows(){return visible.map(a=>({OC:a.source.order.name,Producto:name(a.source.line.product_id),Proveedor:name(a.source.order.partner_id),Comprador:buyer(a),Sociedad:name(a.source.order.company_select),Moneda:a.evaluation.currency_code,Precio:a.evaluation.current.price,Promedio:a.evaluation.metrics.average.reference,Mejor:a.evaluation.metrics.best.reference,DesviacionPromedio:a.evaluation.metrics.average.deviation,DesviacionMejor:a.evaluation.metrics.best.deviation,ImpactoPotencial:impact(a),Severidad:severity[a.evaluation.severity],Estado:states[a.status],Deteccion:a.created_at}));}
$('alertExcel').onclick=()=>{try{const w=XLSX.utils.book_new();XLSX.utils.book_append_sheet(w,XLSX.utils.json_to_sheet(exportRows()),'Alertas');XLSX.writeFile(w,'alertas-cresta-'+mode+'.xlsx');}catch(e){$('alertMessage').textContent='Exportación Excel no disponible';}};
$('alertPdf').onclick=async()=>{try{await CrestaAlertPdf({title:'Alertas preventivas - '+(mode==='active'?'Activas':'Gestionadas'),subtitle:'Generado: '+new Date().toLocaleString('es-GT',{timeZone:'America/Guatemala'}),filters:Object.entries(fields).map(([k,[label]])=>[label,$('af_'+k).value]),metrics:[['Detecciones',visible.length],...Object.entries(severity).map(([k,l])=>[l,visible.filter(a=>a.evaluation.severity===k).length])],rows:exportRows(),impactText:mode==='active'?$('alertImpact').textContent:'',filename:'alertas-cresta-'+mode+'.pdf'});}catch(e){$('alertMessage').textContent='Exportación PDF no disponible: '+e.message;}};
$('alertClose').onclick=()=>$('alertDetail').close();
for(const [k,v] of Object.entries(states))$('alertState').append(new Option(v,k));
$('alertState').onchange=()=>$('alertStateHelp').textContent=descriptions[$('alertState').value]||'';
$('alertActiveTab').onclick=()=>switchMode('active');$('alertManagedTab').onclick=()=>switchMode('managed');
$('alertPrev').onclick=()=>{page=Math.max(0,page-1);render();};$('alertNext').onclick=()=>{page++;render();};
$('alertReview').onsubmit=async ev=>{ev.preventDefault();const b=ev.submitter;if(b)b.disabled=true;try{const a=await api({op:'update',id:selected.id,status:$('alertState').value,note:$('alertNote').value,expected:selected.status,version:(selected.audit||[]).length});all=all.map(x=>x.id===a.id?a:x);window.dispatchEvent(new CustomEvent('cresta-alert-managed'));$('alertDetail').close();render();}catch(e){$('alertReviewMessage').textContent=e.message;}finally{if(b)b.disabled=false;}};
async function refreshShared(){if(document.hidden||$('alertDetail').open||!$('docDetailModal').classList.contains('hidden')||!$('af_buyer'))return;try{const r=await api({op:'list'});if($('alertDetail').open)return;all=r.alerts.sort((a,b)=>b.created_at.localeCompare(a.created_at));for(const [k,[,get]] of Object.entries(fields)){const s=$('af_'+k),old=s.value;s.replaceChildren(new Option('Todos',''));for(const v of [...new Set(all.map(get).filter(Boolean))].sort())s.append(new Option(v,v));s.value=old;}render();}catch(e){$('alertMessage').textContent=e.message;}}
setInterval(refreshShared,60000);document.addEventListener('visibilitychange',refreshShared);
api({op:'list'}).then(r=>{all=r.alerts.sort((a,b)=>b.created_at.localeCompare(a.created_at));$('alertMessage').textContent='Última evaluación publicada (UTC): '+(r.watermark||'—');for(const [k,[label,get]] of Object.entries(fields)){const l=node('label',label,'text-xs'),s=node('select','','block w-full border rounded p-2 dark:bg-gray-800');s.id='af_'+k;s.append(new Option('Todos',''));for(const v of [...new Set(all.map(get).filter(Boolean))].sort())s.append(new Option(v,v));s.onchange=()=>{page=0;render();};l.append(s);$('alertFilters').append(l);}render();const id=new URLSearchParams(location.search).get('alert');if(id){const a=all.find(x=>x.id===id);if(a){switchMode(isActive(a)?'active':'managed');detail(a);}else $('alertMessage').textContent='Alerta no disponible';}}).catch(e=>$('alertMessage').textContent=e.message);
})();
