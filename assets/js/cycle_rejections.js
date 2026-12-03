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
