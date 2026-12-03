/* Independent decision metric; never uses SLA exclusion flags. */
function summarizeApproverRejections(records, excludePettyCash = false) {
    const seen = new Set();
    const groups = new Map();
    for (const r of records) {
        const id = String(r.id ?? '').trim();
        const name = String(r.autorizador_sol ?? '').trim();
        const state = String(r.estado_sol ?? '').trim().toLowerCase();
        if (!id || seen.has(id) || !name || name.toLowerCase() === 'sin asignar' ||
            r.aprob_sol_excluido || r.is_borrador || ['borrador','draft'].includes(state) ||
            (excludePettyCash && r.is_caja_chica)) continue;
        const rejected = Boolean(r.is_rechazada) || ['rechazado','rechazada','rejected'].includes(state);
        // Approval date survives downstream SLA exclusions (cancelled PO, legacy done, configuration).
        const approved = !rejected && (Boolean(r.f_aprobacion_sol) || Boolean(r.aprobada));
        if (!rejected && !approved) continue;
        seen.add(id);
        const group = groups.get(name) || {name, approved:0, rejected:0};
        group[rejected ? 'rejected' : 'approved']++;
        groups.set(name, group);
    }
    return [...groups.values()].map(g => ({...g,total:g.approved+g.rejected,
        pct:100*g.rejected/(g.approved+g.rejected)}))
        .filter(g => g.total >= 5)
        .sort((a,b) => b.pct-a.pct || b.total-a.total || a.name.localeCompare(b.name));
}
if (typeof module !== 'undefined' && module.exports) module.exports = {summarizeApproverRejections};

function summarizeOcRejections(records, excludePettyCash=false) {
    const groups=new Map(), orders=new Map();
    let missingSecond=0;
    for(const r of records) {
        const id=String(r.oc_odoo??'').trim();
        if(!id || (excludePettyCash && r.is_caja_chica)) continue;
        const state=String(r.estado_oc??'').trim().toLowerCase();
        const rejected=['cancelado','cancelada','cancelled','canceled','cancel'].includes(state);
        if(!rejected && (!r.f_aprobacion_oc || !['orden de compra','hecho','done','purchase'].includes(state))) continue;
        if(!Object.prototype.hasOwnProperty.call(r,'autorizador_oc_2')) missingSecond++;
        const names=[r.autorizador_oc_1,r.autorizador_oc_2].map(n=>String(n??'').trim()).filter(n=>n && !['sin asignar','false','0'].includes(n.toLowerCase()));
        const key=String(r.sociedad??'')+'|'+id;
        const order=orders.get(key)||{rejected:false,names:new Map()};
        order.rejected=order.rejected||rejected;
        for(const name of names) order.names.set(name.toLowerCase(),name);
        orders.set(key,order);
    }
    let total=0,rejected=0;
    for(const order of orders.values()){
        if(!order.names.size) continue;
        total++; if(order.rejected) rejected++;
        for(const [key,name] of order.names){
            const g=groups.get(key)||{name,approved:0,rejected:0};
            g[order.rejected?'rejected':'approved']++; groups.set(key,g);
        }
    }
    const summary=[...groups.values()].map(g=>({...g,total:g.approved+g.rejected,pct:100*g.rejected/(g.approved+g.rejected)})).filter(g=>g.total>=5).sort((a,b)=>b.pct-a.pct||b.total-a.total||a.name.localeCompare(b.name));
    return {summary,total,rejected,missingSecond};
}
if(typeof module!=='undefined'&&module.exports) module.exports.summarizeOcRejections=summarizeOcRejections;
