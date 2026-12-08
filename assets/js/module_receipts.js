(function(){
const el=id=>document.getElementById(id);if(!el('receiptsModule'))return;
const labels={receipt:'Recepción',return:'Devolución',pending:'Pendiente',cancelled:'Cancelado',internal:'Interno',scrap:'Desecho',unresolved:'Sin resolver',matched:'Coincide',difference:'Diferencia',undetermined:'Indeterminado',none:'Sin recepción neta',partial:'Parcial',complete:'Completo',above_ordered:'Superior a lo ordenado',done:'Efectiva',scheduled:'Programada',created:'Creación'};
const columns=[['move_id','ID movimiento'],['document','Documento'],['order','OC'],['line_id','ID línea OC'],['date','Fecha Guatemala'],['date_basis','Base fecha'],['kind','Tipo'],['buyer','Comprador'],['society','Sociedad'],['supplier','Proveedor OC'],['document_partner','Tercero documento'],['attribution_source','Origen atribución'],['product','Producto'],['warehouse','Almacén'],['quantity','Cantidad normalizada'],['uom','Unidad OC'],['original','Cantidad original'],['original_uom','Unidad original'],['ordered','Ordenado histórico'],['gross','Bruto histórico'],['returned','Devuelto histórico'],['net','Neto histórico'],['odoo_received','Recibido Odoo'],['reconciliation','Conciliación histórica'],['documentary_status','Estado histórico'],['issue','Excepción técnica'],['location_exception','Excepción ubicación'],['origin','Origen'],['destination','Destino'],['backorder_id','ID entrega pendiente'],['return_move_id','ID movimiento original']];
const visible=columns.filter(([k])=>['document','order','date','kind','buyer','society','supplier','product','quantity','uom'].includes(k));
let offset=0,last=null,applied=null,charts=[],busy=false,drill='';
const controls=[...document.querySelectorAll('[data-rc-field]')];
function val(k,v){if(v===null||v===undefined)return '';if(typeof v==='boolean')return v?'Sí':'No';return ['kind','date_basis','reconciliation','documentary_status'].includes(k)?labels[v]||v:v;}
function period(){const d=new Intl.DateTimeFormat('en-CA',{timeZone:'America/Guatemala',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());const parts=Object.fromEntries(d.map(x=>[x.type,x.value]));const today=parts.year+'-'+parts.month+'-'+parts.day;if(el('rcPeriod').value!=='custom'){el('rcTo').value=today;el('rcFrom').value=parts.year+'-'+(el('rcPeriod').value==='ytd'?'01':parts.month)+'-01';}}
function build(){const q={from:el('rcFrom').value,to:el('rcTo').value,undated:el('rcUndated').checked};for(const c of controls)q[c.dataset.rcField]=c.value;return q;}
async function api(q){const r=await fetch('?action=receipts_query',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CRESTA_CSRF},body:JSON.stringify(q),cache:'no-store',credentials:'same-origin'});const d=await r.json();if(!r.ok||!d.ok)throw Error(d.error||'Consulta no disponible');return d.result;}
function text(tag,s,cls){const e=document.createElement(tag);e.textContent=String(s??'');if(cls)e.className=cls;return e;}
function render(r){
last=r;for(const c of controls){const old=c.value;c.replaceChildren(new Option('Todos',''));for(const v of r.options[c.dataset.rcField]||[])c.add(new Option(val(c.dataset.rcField,v),v));if(old&&!Array.from(c.options).some(o=>o.value===old))c.add(new Option(old,old));c.value=old;}
const kpis=[['Recepciones (movimientos)',r.counts.receipt||0,'receipt'],['Devoluciones (movimientos)',r.counts.return||0,'return'],['Documentos distintos',r.documents,'documents'],['OC distintas',r.orders,'orders'],['Pendientes documentales',r.counts.pending||0,'pending'],['Cancelados',r.counts.cancelled||0,'cancelled'],['Sin resolver',r.counts.unresolved||0,'unresolved'],['Excepciones efectivas',r.exceptions,'exception_done'],['Excepciones pendientes',r.pending_exceptions,'exception_pending'],['Otras excepciones',r.other_exceptions,'exception_other']];
el('rcKpis').replaceChildren(...kpis.map(([k,v,key])=>{const b=text('button','','text-left bg-white dark:bg-gray-900 border rounded-xl p-4 hover:border-cresta-red '+(drill===key?'ring-2 ring-cresta-red':''));b.type='button';b.setAttribute('aria-pressed',String(drill===key));b.append(text('p',k,'text-xs'),text('p',v.toLocaleString('es-GT'),'text-2xl font-bold text-cresta-navy dark:text-white'));b.addEventListener('click',()=>{if(!busy&&applied){drill=drill===key?'':key;offset=0;load(applied);}});return b;}));
el('rcDrillLabel').textContent=drill?'Selección: '+(kpis.find(k=>k[2]===drill)?.[0]||drill):'Todos los movimientos';el('rcClearDrill').hidden=!drill;
const tr=document.createElement('tr');for(const [,l] of visible)tr.append(text('th',l,'p-2 text-left border-b'));el('rcHead').replaceChildren(tr);
el('rcBody').replaceChildren(...r.rows.map(row=>{const tr=document.createElement('tr');for(const [k] of visible){const td=text('td','','p-2 border-b border-slate-200 dark:border-gray-700');if(k==='document'){const b=text('button',row[k]||'Ver detalle','underline text-cresta-blue dark:text-indigo-300');b.type='button';b.addEventListener('click',()=>{ReceiptPresentation.detail(row,columns,val);
const detail=document.getElementById('rcRowDetail');if(window.ReceiptTraceUI){const links=document.createElement('div');links.className='flex flex-wrap gap-3 p-3 border rounded-xl';for(const [label,mode,id] of [['Ver documento completo','picking',row.picking_id],['Recepciones de la OC','order',row.order]]){if(!id)continue;const b=document.createElement('button');b.type='button';b.className='underline font-bold text-cresta-blue dark:text-sky-300';b.textContent=label;b.onclick=()=>ReceiptTraceUI.open(mode,id);links.append(b);}detail.prepend(links);}});td.append(b);}else td.textContent=val(k,row[k]);tr.append(td);}return tr;}));
el('rcPage').textContent=r.total?(offset+1)+'–'+(offset+r.rows.length)+' de '+r.total:'Sin resultados';el('rcPrev').disabled=offset===0;el('rcNext').disabled=offset+r.rows.length>=r.total;
el('rcStatus').textContent='Publicación: '+r.published_at+' Guatemala. '+(r.direct_attribution?'Atribución por OC/PR de Odoo.': 'Proyección anterior: sincroniza recepciones para actualizar atribución.');
charts.forEach(c=>c.destroy());charts=[];if(typeof ApexCharts!=='undefined'){
const kinds=Object.keys(r.counts),months=Object.keys(r.months),dark=document.documentElement.classList.contains('dark');
const a=new ApexCharts(el('rcTypes'),{chart:{type:'bar',height:270,toolbar:{show:false}},theme:{mode:dark?'dark':'light'},colors:['#264073','#C8102E'],series:[{name:'Movimientos',data:kinds.map(k=>r.counts[k])}],xaxis:{categories:kinds.map(k=>labels[k]||k)}});a.render();charts.push(a);
const b=new ApexCharts(el('rcMonths'),{chart:{type:'bar',height:270,toolbar:{show:false}},theme:{mode:dark?'dark':'light'},colors:['#264073','#C8102E'],series:['receipt','return'].map(k=>({name:labels[k],data:months.map(m=>r.months[m][k]||0)})),xaxis:{categories:months}});b.render();charts.push(b);
}}
async function load(q){if(busy)return;busy=true;el('rcStatus').textContent='Consultando…';try{render(await api({...q,offset,drill}));applied={...q};}catch(e){last=null;applied=null;el('rcKpis').replaceChildren();el('rcBody').replaceChildren();el('rcPage').textContent='';charts.forEach(c=>c.destroy());charts=[];el('rcStatus').textContent=e.message;}finally{busy=false;}}
el('rcPeriod').addEventListener('change',period);for(const id of ['rcFrom','rcTo'])el(id).addEventListener('change',()=>el('rcPeriod').value='custom');
el('receiptFilters').addEventListener('submit',e=>{e.preventDefault();if(busy)return;drill='';offset=0;load(build());});
el('rcPrev').addEventListener('click',()=>{if(!busy&&applied&&offset>=25){offset-=25;load(applied);}});el('rcNext').addEventListener('click',()=>{if(!busy&&applied&&last&&offset+25<last.total){offset+=25;load(applied);}});
el('rcClearDrill').addEventListener('click',()=>{if(!busy&&applied){drill='';offset=0;load(applied);}});
el('rcExcel').addEventListener('click',async()=>{if(!applied||busy)return;busy=true;try{let r=null;const rows=[];const batch=1000;
while(true){
    const next=await api({...applied,drill,export:true,batch,offset:rows.length,...(r?{generation:r.generation}:{})});
    if(!r){r=next;if(!r.generation)throw Error('Publicación no identificada');}
    if(next.generation!==r.generation||next.total!==r.total)throw Error('La publicación cambió; repite la exportación.');
    rows.push(...next.rows);
    if(rows.length===r.total)break;
    if(!next.rows.length||rows.length>r.total)throw Error('Exportación incompleta');
    el('rcStatus').textContent='Exportando '+rows.length+' de '+r.total+' movimientos…';
}
ReceiptPresentation.excel({...r,rows},applied,drill,columns,controls,val);
el('rcStatus').textContent='Excel generado: '+rows.length+' movimientos.';}catch(e){el('rcStatus').textContent=e.message;}finally{busy=false;}});
el('rcPdf').addEventListener('click',()=>{if(!last||!applied)return;try{ReceiptPresentation.pdf(last,applied,drill,controls,val);}catch(e){el('rcStatus').textContent=e.message;}});
period();load(build());
})();
