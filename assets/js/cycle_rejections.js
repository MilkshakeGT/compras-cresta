/* Only observed decisions; never infer rejection from current state. */
function summarizeDecisionHistory(records, key, excludePettyCash=false) {
    const groups=new Map(), seen=new Set();
    let missingSecond=0,total=0,rejected=0;
    const exceptionRows=[];
    for(const r of records) {
        const id=String(r[key]??'').trim();
        if(!id || (excludePettyCash&&r.is_caja_chica)) continue;
        const doc=String(r.sociedad??'')+'|'+id;
        if(seen.has(doc)) continue;
        seen.add(doc);
        const h=r.decision_history;
        if(!h||!Array.isArray(h.decisions)){
            // Draft status alone cannot prove that no previous decision occurred.
            missingSecond++;exceptionRows.push({...r,auditIssues:[{reason:'missing_cache_history'}]});continue;
        }
        missingSecond+=Number(h.unknown||0);
        if(Number(h.unknown||0)>0){exceptionRows.push({...r,auditIssues:Array.isArray(h.exceptions)&&h.exceptions.length?h.exceptions:[{reason:'legacy_unknown'}]});}
        const users=new Set();
        for(const d of h.decisions){
            if(!d.user_id||!d.name||users.has(d.user_id)||!['approved','rejected'].includes(d.outcome)) continue;
            users.add(d.user_id);
            const g=groups.get(d.user_id)||{name:d.name,approved:0,rejected:0,rejectedRows:[]};
            g[d.outcome]++;groups.set(d.user_id,g);total++;if(d.outcome==='rejected'){rejected++;g.rejectedRows.push(r);}
        }
    }
    const summary=[...groups.values()].map(g=>({...g,total:g.approved+g.rejected,pct:100*g.rejected/(g.approved+g.rejected)})).filter(g=>g.total>=5).sort((a,b)=>b.pct-a.pct||b.total-a.total||a.name.localeCompare(b.name));
    return {summary,total,rejected,missingSecond,exceptionRows,documentCount:seen.size};
}
function summarizeApproverRejections(records,excludePettyCash=false){return summarizeDecisionHistory(records,'id',excludePettyCash);}
function summarizeOcRejections(records,excludePettyCash=false){return summarizeDecisionHistory(records,'oc_odoo',excludePettyCash);}
if(typeof module!=='undefined'&&module.exports) module.exports={summarizeApproverRejections,summarizeOcRejections};
