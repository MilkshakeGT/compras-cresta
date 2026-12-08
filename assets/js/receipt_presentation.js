/* Presentation only: no changes to receipt calculations or query scope. */
(function(root){
'use strict';
const navy=[27,42,74],red=[200,16,46],muted=[100,116,139],light=[241,245,249];
const groups=[
 ['Identificación documental',['document','order','move_id','line_id','date','date_basis','kind']],
 ['Responsables y proveedor',['buyer','society','supplier','document_partner','attribution_source']],
 ['Producto y almacén',['product','warehouse','origin','destination']],
 ['Cantidades del movimiento',['quantity','uom','original','original_uom']],
 ['Conciliación histórica de la línea',['ordered','gross','returned','net','odoo_received','reconciliation','documentary_status']],
 ['Trazabilidad y excepciones',['issue','location_exception','backorder_id','return_move_id']]
];
const numeric=new Set(['quantity','original','ordered','gross','returned','net','odoo_received']);
const sources={odoo_linked_order:'OC / PR vinculada en Odoo',missing_request:'PR vinculada no accesible',unlinked:'Sin vínculo comprobado'};
const selections={receipt:'Recepciones',return:'Devoluciones',pending:'Pendientes documentales',cancelled:'Cancelados',unresolved:'Sin resolver',documents:'Documentos vinculados',orders:'OC vinculadas',exception_done:'Excepciones efectivas',exception_pending:'Excepciones pendientes',exception_other:'Otras excepciones'};
function display(k,v,format){if(k==='attribution_source')return sources[v]||format(k,v);return format(k,v);}
function detail(row,columns,format){
 const dialog=document.getElementById('rcRowDialog'),body=document.getElementById('rcRowDetail');
 const node=(tag,value,cls)=>{const e=document.createElement(tag);e.textContent=String(value??'');if(cls)e.className=cls;return e;};
 document.getElementById('rcDetailTitle').textContent=row.document||'Movimiento '+row.move_id;
 document.getElementById('rcDetailSubtitle').textContent='OC '+(row.order||'Sin vínculo')+' · Movimiento '+row.move_id;
 const status=document.getElementById('rcDetailStatus');status.textContent=format('kind',row.kind);
 status.className='rounded px-2 py-1 text-xs font-bold '+(row.kind==='receipt'?'bg-emerald-700 text-white':row.kind==='return'?'bg-cresta-red text-white':'bg-white/20 text-white');
 body.replaceChildren();
 const labels=new Map(columns);
 for(const [title,keys] of groups){
   const section=node('section','','rounded-xl border border-slate-200 dark:border-gray-700 bg-white dark:bg-gray-900 overflow-hidden');
   section.append(node('h4',title,'px-4 py-2 bg-slate-100 dark:bg-gray-800 text-xs uppercase tracking-wide font-bold text-cresta-navy dark:text-white'));
   const grid=node('dl','','grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-3 p-4');
   for(const k of keys){if(!labels.has(k))continue;const cell=node('div','','min-w-0 '+(k==='product'?'sm:col-span-2':''));cell.append(node('dt',labels.get(k),'text-[11px] text-slate-500 dark:text-gray-400 font-medium'));const v=display(k,row[k],format);cell.append(node('dd',v===''?'—':v,'text-sm font-semibold break-words '+((k==='location_exception'&&row[k])||(k==='issue'&&row[k])?'text-amber-700 dark:text-amber-300':'text-slate-800 dark:text-gray-100')));grid.append(cell);}
   if(title.startsWith('Conciliación'))section.append(grid,node('p','Acumulados del histórico completo de la línea; no representan el período filtrado.','px-4 pb-3 text-xs text-slate-500 dark:text-gray-400'));else section.append(grid);
   body.append(section);
 }
 body.scrollTop=0;dialog.showModal();
}
function filterItems(q,controls,format){return [['Período',q.from+' a '+q.to],['Incluir sin fecha',q.undated?'Sí':'No'],...controls.filter(c=>q[c.dataset.rcField]).map(c=>[c.parentElement.firstChild.textContent.trim(),format(c.dataset.rcField,q[c.dataset.rcField])])];}
function excel(result,q,drill,columns,controls,format){
 const x=root.XLSX;if(!x)throw Error('Biblioteca Excel no disponible.');
 const headers=columns.map(c=>c[1]);
 const data=result.rows.map(row=>columns.map(([k])=>display(k,row[k],format)));
 const ws=x.utils.aoa_to_sheet([headers,...data]);
 ws['!cols']=columns.map(([k,h],i)=>{let w=h.length;for(const row of data)w=Math.max(w,String(row[i]??'').length);return {wch:Math.min(60,Math.max(12,w+3))};});
 if(ws['!ref'])ws['!autofilter']={ref:ws['!ref']};
 columns.forEach(([k],c)=>{for(let r=1;r<=data.length;r++){const cell=ws[x.utils.encode_cell({r,c})];if(!cell)continue;
   if(numeric.has(k)&&cell.t==='n')cell.z='#,##0.########';
   if(k==='date'&&cell.t==='s'&&/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(cell.v)){
     const ms=Date.parse(cell.v.replace(' ','T')+'Z');
     if(Number.isFinite(ms)){cell.t='n';cell.v=ms/86400000+25569;cell.z='dd/mm/yyyy hh:mm:ss';}
   }
 }});
 const meta=[['Grupo Cresta','Recepciones documentadas'],['Publicación Guatemala',result.published_at],['Selección',selections[drill]||'Todos'],['Movimientos exportados',result.rows.length],...filterItems(q,controls,format),['Alcance','No representa existencias físicas ni cumplimiento.'],['Nota','Los acumulados por línea son históricos y pueden repetirse entre movimientos.']];
 const summary=x.utils.aoa_to_sheet(meta);summary['!cols']=[{wch:30},{wch:85}];
 const book=x.utils.book_new();book.Props={Title:'Grupo Cresta · Recepciones documentadas',Company:'Grupo Cresta',Subject:'Detalle auditable'};
 x.utils.book_append_sheet(book,ws,'Recepciones');x.utils.book_append_sheet(book,summary,'Contexto');
 x.writeFile(book,'Recepciones-Cresta.xlsx',{compression:true});
}
function pdf(result,q,drill,controls,format){
 const C=root.jspdf?.jsPDF||root.jsPDF;if(!C)throw Error('Biblioteca PDF no disponible.');
 const d=new C({orientation:'portrait',unit:'mm',format:'letter',compress:true});
 const W=d.internal.pageSize.getWidth(),H=d.internal.pageSize.getHeight(),m=10,cw=W-2*m;let y=0;
 const safe=v=>typeof root.pdfSafeText==='function'?root.pdfSafeText(v):String(v??'');
 function header(){d.setFillColor(...navy);d.roundedRect(m,10,cw,23,2,2,'F');d.setFillColor(...red);d.rect(m,31,cw,2,'F');d.setTextColor(255);d.setFont('helvetica','bold');d.setFontSize(10);d.text('GRUPO CRESTA · COMPRAS Y SUMINISTROS',m+5,17);d.setFontSize(15);d.text('Informe ejecutivo · Recepciones',m+5,26);y=40;}
 function room(h){if(y+h>H-16){d.addPage();header();}}
 function line(s){d.setFont('helvetica','normal');d.setFontSize(9);d.setTextColor(...navy);for(const part of d.splitTextToSize(safe(s),cw-4)){room(5);d.text(part,m+2,y+3);y+=5;}}
 function section(s){room(10);d.setFillColor(...light);d.roundedRect(m,y,cw,8,1,1,'F');d.setFont('helvetica','bold');d.setFontSize(10);d.setTextColor(...navy);d.text(s,m+3,y+5.5);y+=11;}
 header();section('ALCANCE Y FILTROS');line('Publicación Guatemala: '+result.published_at);for(const [k,v] of filterItems(q,controls,format))line(k+': '+v);line('Selección de detalle: '+(selections[drill]||'Todos'));line('No representa existencias físicas ni indicadores de cumplimiento.');y+=3;
 section('INDICADORES DEL FILTRO BASE');
 const cards=[['Movimientos',result.base_total],['Recepciones',result.counts.receipt||0],['Devoluciones',result.counts.return||0],['Documentos distintos',result.documents],['OC distintas',result.orders],['Pendientes documentales',result.counts.pending||0],['Cancelados',result.counts.cancelled||0],['Sin resolver',result.counts.unresolved||0],['Excepciones efectivas',result.exceptions],['Excepciones pendientes',result.pending_exceptions],['Otras excepciones',result.other_exceptions],['Movimientos del detalle',result.total]];
 const w=(cw-6)/3;for(let i=0;i<cards.length;i+=3){room(21);for(let j=0;j<3&&i+j<cards.length;j++){const [label,value]=cards[i+j],x=m+j*(w+3);d.setDrawColor(226,232,240);d.setFillColor(255);d.roundedRect(x,y,w,18,1.5,1.5,'FD');d.setFillColor(...(label.startsWith('Excepciones')?red:navy));d.rect(x,y,1.5,18,'F');d.setTextColor(...muted);d.setFont('helvetica','normal');d.setFontSize(8);d.text(label,x+4,y+6);d.setTextColor(...navy);d.setFont('helvetica','bold');d.setFontSize(15);d.text(String(value??0),x+4,y+14);}y+=21;}
 y+=3;section('DISTRIBUCIÓN DOCUMENTAL');
 const entries=Object.entries(result.counts),max=Math.max(1,...entries.map(e=>e[1]));
 for(const [k,v] of entries){room(10);d.setFont('helvetica','normal');d.setFontSize(9);d.setTextColor(...navy);d.text(safe(format('kind',k)),m+2,y+4);const bx=m+53,bw=cw-72;d.setFillColor(...light);d.rect(bx,y,bw,5,'F');d.setFillColor(...(k==='return'?red:navy));if(v>0)d.rect(bx,y,bw*v/max,5,'F');d.text(String(v),W-m-2,y+4,{align:'right'});y+=9;}
 if(!entries.length)line('Sin movimientos en el período seleccionado.');
 for(let i=1;i<=d.getNumberOfPages();i++){d.setPage(i);d.setDrawColor(226,232,240);d.line(m,H-12,W-m,H-12);d.setFont('helvetica','normal');d.setFontSize(8);d.setTextColor(...muted);d.text('Grupo Cresta · Documento confidencial',m,H-7);d.text(i+' / '+d.getNumberOfPages(),W-m,H-7,{align:'right'});}
 d.save('Recepciones-resumen.pdf');
}
root.ReceiptPresentation={detail,excel,pdf,display,groups};
})(typeof window!=='undefined'?window:globalThis);
