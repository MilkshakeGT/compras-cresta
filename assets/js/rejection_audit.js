/* Reuses the existing audit shell, document detail and Excel exporter. */
let rejectionAudit = null;
function renderRejectionLinks(target,type,summary) {
    const id=target.id+'Links';
    let links=document.getElementById(id);
    if(!links){links=document.createElement('div');links.id=id;links.className='flex flex-wrap gap-2 px-2 pb-2';target.after(links);}
    links.replaceChildren();
    for(const group of summary){
        if(!group.rejected)continue;
        const button=document.createElement('button');
        button.type='button';
        button.className='text-xs font-semibold underline text-cresta-red dark:text-red-300';
        button.textContent=shortName(group.name)+' · '+group.rejected+' rech.';
        button.addEventListener('click',()=>openRejectionAudit(type,group));
        links.append(button);
    }
}
function openRejectionAudit(type,group){
    if(!group?.rejectedRows?.length)return;
    closeQuickAuditNote();
    rejectionAudit={type,name:group.name,rows:group.rejectedRows.slice()};
    document.getElementById('modalSearch').value='';
    document.getElementById('modalBadge').textContent='RECHAZOS';
    document.getElementById('modalTitle').textContent=(type==='oc'?'OC rechazadas':'Solicitudes rechazadas')+' — '+group.name;
    document.getElementById('modalTabsContainer').textContent='Decisiones verificadas';
    document.getElementById('modalTableHead').innerHTML='<tr>'+rejectionHeaders().map(h=>'<th class="py-2.5 px-3">'+escapeHtml(h)+'</th>').join('')+'</tr>';
    document.getElementById('auditModal').classList.remove('hidden');
    renderRejectionAudit();
}
function rejectionHeaders(){
    if(rejectionAudit.exceptions)return [rejectionAudit.type==='oc'?'OC Odoo':'Solicitud','Sociedad','Comprador','Nivel de autorización','Autorizador esperado','Autor efectivo','Fecha decisión','Estado anterior','Estado posterior','Tipo de incidencia'];
    return [rejectionAudit.type==='oc'?'OC Odoo':'Solicitud','Fecha creación','Sociedad','Comprador','Solicitante','Autorizador','Decisión'];
}
function rejectionValues(r){
    if(rejectionAudit.exceptions){const e=r.auditIssue;return [rejectionAudit.type==='oc'?r.oc_odoo:r.id,r.sociedad||'',r.comprador||'',e.level===1?'1':e.level===2?'2':'No determinado',e.expected_name||(e.expected_id?'ID '+e.expected_id:'No identificado'),e.actor||'No identificado',e.date||'',e.old||'',e.new||'',exceptionReason(e.reason)];}
    return [rejectionAudit.type==='oc'?r.oc_odoo:r.id,r.fecha||r.ym||'',r.sociedad||'',r.comprador||'',r.solicitado_por||'',rejectionAudit.name,'Rechazado'];
}
function rejectionFilteredRows(){
    const q=document.getElementById('modalSearch').value.trim().toLowerCase();
    return rejectionAudit.rows.filter(r=>rejectionValues(r).join(' ').toLowerCase().includes(q));
}
function renderRejectionAudit(){
    const rows=rejectionFilteredRows();
    document.getElementById('modalSubtitle').textContent=rejectionAudit.exceptions?rows.length+' de '+rejectionAudit.rows.length+' incidencias · '+rejectionAudit.documentCount+' documentos':rows.length+' de '+rejectionAudit.rows.length+' documentos rechazados';
    const body=document.getElementById('modalTableBody');body.replaceChildren();
    for(const r of rows){
        const tr=document.createElement('tr');tr.className='hover:bg-slate-50 dark:hover:bg-gray-800/50';
        rejectionValues(r).forEach((value,i)=>{
            const td=document.createElement('td');td.className='py-2 px-3';
            if(i===0){const button=document.createElement('button');button.type='button';button.className='font-bold underline text-cresta-blue dark:text-sky-400';button.textContent=value;const type=rejectionAudit.type;button.addEventListener('click',()=>openDocumentDetail(type,value));td.append(button);}
            else td.textContent=value;
            tr.append(td);
        });body.append(tr);
    }
    if(!rows.length){const tr=document.createElement('tr');const td=document.createElement('td');td.colSpan=rejectionHeaders().length;td.className='py-8 text-center';td.textContent='No hay documentos con esta búsqueda.';tr.append(td);body.append(tr);}
}
function exportRejectionAudit(){
    exportToExcel(rejectionHeaders(),rejectionFilteredRows().map(rejectionValues),(rejectionAudit.exceptions?'excepciones_':'rechazos_')+rejectionAudit.type+'_'+new Date().toISOString().slice(0,10)+'.xlsx',rejectionAudit.exceptions?'Excepciones':'Rechazos');
}

function exceptionReason(reason){
    return ({third_party_approval:'Aprobación por tercero (revisar soporte)',unknown_actor:'Autor no identificado',missing_assignment:'Asignación no identificada',missing_state_history:'Sin historial de estados',missing_cache_history:'Sin historial en caché',legacy_unknown:'Detalle pendiente de reconstrucción'})[reason]||'Incidencia indeterminada';
}
function renderExceptionBadge(id,type,rows,total,rejected){
    const badge=document.getElementById(id);
    badge.textContent=rows.length?rows.length+' excepciones':total?(100*rejected/total).toFixed(1)+'%':'N/D';
    badge.title=rows.length?'Consultar documentos con incidencias de trazabilidad':'Porcentaje de decisiones verificadas rechazadas';
    badge.disabled=!rows.length;
    badge.onclick=rows.length?()=>openExceptionAudit(type,rows):null;
}
function openExceptionAudit(type,rows){
    if(!rows.length)return;
    closeQuickAuditNote();
    rejectionAudit={type,exceptions:true,documentCount:rows.length,rows:rows.flatMap(r=>r.auditIssues.map(e=>({...r,auditIssue:e})))};
    document.getElementById('modalSearch').value='';
    document.getElementById('modalBadge').textContent='EXCEPCIONES';
    document.getElementById('modalTitle').textContent='Excepciones de trazabilidad — '+(type==='oc'?'OC':'Solicitudes');
    document.getElementById('modalTabsContainer').textContent='Incidencias observadas · No implican incumplimiento';
    document.getElementById('modalTableHead').innerHTML='<tr>'+rejectionHeaders().map(h=>'<th class="py-2.5 px-3">'+escapeHtml(h)+'</th>').join('')+'</tr>';
    document.getElementById('auditModal').classList.remove('hidden');
    renderRejectionAudit();
}
