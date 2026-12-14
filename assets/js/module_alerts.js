(() => {
'use strict';
const $=id=>document.getElementById(id);
const states={pending:'Pendiente',investigating:'En investigación',justified:'Justificada',corrected:'Corregida',escalated:'Escalada',closed:'Cerrada'};
const severity={critical:'Crítica',high:'Alta',moderate:'Moderada'};
const name=v=>Array.isArray(v)?String(v[1]??''):'';
const num=v=>Number.isFinite(v)?v.toLocaleString('es-GT',{maximumFractionDigits:4}):'—';
const node=(tag,text,cls)=>{const e=document.createElement(tag);e.textContent=text;if(cls)e.className=cls;return e;};
let all=[],visible=[],selected=null;
const fields={buyer:['Comprador',a=>name(a.source.order.assigned_to)],company:['Sociedad',a=>name(a.source.order.company_select)],supplier:['Proveedor',a=>name(a.source.order.partner_id)],product:['Producto',a=>name(a.source.line.product_id)],status:['Estado',a=>states[a.status]||a.status],severity:['Severidad',a=>severity[a.evaluation.severity]]};
const api=async body=>{const r=await fetch('?action=alerts_dashboard',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CRESTA_CSRF},body:JSON.stringify(body),cache:'no-store'});const j=await r.json();if(!r.ok||!j.ok)throw Error(j.error||'Consulta no disponible');return j.result;};
const impact=a=>Math.max(0,...a.evaluation.rules.map(k=>a.evaluation.metrics[k].impact));
function render(){
 visible=all.filter(a=>Object.entries(fields).every(([k,[,get]])=>!$('af_'+k).value||get(a)===$('af_'+k).value));
 const k=$('alertKpis');k.replaceChildren();
 for(const [label,n] of [['Detecciones',visible.length],...Object.entries(severity).map(([s,l])=>[l,visible.filter(a=>a.evaluation.severity===s).length])]){
 const c=node('div','', 'bg-white dark:bg-gray-900 rounded-lg p-4 border');c.append(node('p',label,'text-xs'),node('strong',String(n),'text-2xl'));k.append(c);}
 const totals=new Map(),latest=new Map();
 for(const a of all){const id=a.source.line.id;const old=latest.get(id);if(!old||a.created_at>=old.created_at)latest.set(id,a);}
 for(const a of visible){if(latest.get(a.source.line.id)!==a||!['pending','investigating','escalated'].includes(a.status))continue;const c=a.evaluation.currency_code||String(a.evaluation.currency_id);totals.set(c,(totals.get(c)||0)+impact(a));}
 $('alertImpact').textContent='Impacto potencial de últimas detecciones abiertas (sin sumar revisiones ni reglas): '+([...totals].map(([c,v])=>c+' '+num(v)).join(' · ')||'—');
 const rows=$('alertRows');rows.replaceChildren();
 for(const a of visible){const o=a.source.order,e=a.evaluation,tr=node('tr','','border-b align-top');
 for(const t of [o.name+' / '+name(a.source.line.product_id),name(o.partner_id)+' / '+name(o.assigned_to),e.currency_code+' '+num(e.current.price),num(e.metrics.average.reference)+' / '+num(e.metrics.best.reference),severity[e.severity],states[a.status]])tr.append(node('td',t,'p-2'));
 const td=node('td','','p-2'),b=node('button','Ver','underline text-cresta-blue dark:text-blue-300');b.onclick=()=>detail(a);td.append(b);tr.append(td);rows.append(tr);}
}
function detail(a){selected=a;const e=a.evaluation,o=a.source.order,d=$('alertEvidence');d.replaceChildren();
 for(const t of [o.name+' · '+name(a.source.line.product_id),name(o.company_select)+' · '+name(o.partner_id)+' · '+name(o.assigned_to),'Detección: '+a.created_at+' · '+(e.post_approval?'Posterior a aprobación':'Pendiente al detectar'),'Precio neto normalizado: '+num(e.current.price)+' '+e.currency_code+' · UDM base ID '+(e.current.uom_id??'—'),'OC históricas: '+e.order_count+' · Reglas: '+e.rules.join(', '),'Promedio: '+num(e.metrics.average.reference)+' · desviación '+num(e.metrics.average.deviation)+'% · impacto '+num(e.metrics.average.impact),'Mejor: '+num(e.metrics.best.reference)+' · desviación '+num(e.metrics.best.deviation)+'% · impacto '+num(e.metrics.best.impact),'Último precio: '+num(e.last.price)])d.append(node('p',t));
 d.append(node('h4','Referencias históricas (IDs Odoo)','font-bold'));
 for(const r of e.references)d.append(node('p','OC '+r.order_id+' · proveedor '+r.supplier_id+' · línea '+r.line_id+' · '+r.date_approve+' · '+num(r.price)+' · cantidad '+num(r.quantity)));
 d.append(node('h4','Historial de gestión','font-bold'));for(const h of a.audit||[])d.append(node('p',h.at+' · '+h.actor+' · '+states[h.from]+' → '+states[h.to]+' · '+h.note));
 $('alertState').value=a.status;$('alertNote').value='';$('alertReviewMessage').textContent='';$('alertDetail').showModal();
}
function exportRows(){return visible.map(a=>({OC:a.source.order.name,Producto:name(a.source.line.product_id),Proveedor:name(a.source.order.partner_id),Comprador:name(a.source.order.assigned_to),Sociedad:name(a.source.order.company_select),Moneda:a.evaluation.currency_code,Precio:a.evaluation.current.price,Promedio:a.evaluation.metrics.average.reference,Mejor:a.evaluation.metrics.best.reference,DesviacionPromedio:a.evaluation.metrics.average.deviation,DesviacionMejor:a.evaluation.metrics.best.deviation,ImpactoPotencial:impact(a),Severidad:severity[a.evaluation.severity],Estado:states[a.status],Deteccion:a.created_at}));}
$('alertExcel').onclick=()=>{try{const w=XLSX.utils.book_new();XLSX.utils.book_append_sheet(w,XLSX.utils.json_to_sheet(exportRows()),'Alertas');XLSX.writeFile(w,'alertas-cresta.xlsx');}catch(e){$('alertMessage').textContent='Exportación Excel no disponible';}};
$('alertPdf').onclick=()=>{try{const p=new jspdf.jsPDF();let y=18;p.setFontSize(12);p.text('Grupo Cresta - Alertas de compras',12,y);p.setFontSize(9);for(const r of exportRows()){const lines=p.splitTextToSize(Object.entries(r).map(([k,v])=>k+': '+v).join(' | '),185);for(const line of lines){if(y>275){p.addPage();y=12;}y+=5;p.text(line,12,y);}y+=3;}p.save('alertas-cresta.pdf');}catch(e){$('alertMessage').textContent='Exportación PDF no disponible';}};
$('alertClose').onclick=()=>$('alertDetail').close();
for(const [k,v] of Object.entries(states))$('alertState').append(new Option(v,k));
$('alertReview').onsubmit=async ev=>{ev.preventDefault();const b=ev.submitter;if(b)b.disabled=true;try{const a=await api({op:'update',id:selected.id,status:$('alertState').value,note:$('alertNote').value,expected:selected.status,version:(selected.audit||[]).length});all=all.map(x=>x.id===a.id?a:x);$('alertDetail').close();render();}catch(e){$('alertReviewMessage').textContent=e.message;}finally{if(b)b.disabled=false;}};
api({op:'list'}).then(r=>{all=r.alerts.sort((a,b)=>b.created_at.localeCompare(a.created_at));$('alertMessage').textContent='Última evaluación publicada (UTC): '+(r.watermark||'—');for(const [k,[label,get]] of Object.entries(fields)){const l=node('label',label,'text-xs'),s=node('select','','block w-full border rounded p-2 dark:bg-gray-800');s.id='af_'+k;s.append(new Option('Todos',''));for(const v of [...new Set(all.map(get).filter(Boolean))].sort())s.append(new Option(v,v));s.onchange=render;l.append(s);$('alertFilters').append(l);}render();}).catch(e=>$('alertMessage').textContent=e.message);
})();
