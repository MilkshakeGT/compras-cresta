const assert=require('node:assert/strict');
const {summarizeApproverRejections,summarizeOcRejections}=require('../assets/js/cycle_rejections');
const rows=Array.from({length:5},(_,i)=>({id:i+1,oc_odoo:'P'+i,decision_history:{decisions:[{user_id:1,name:'A',outcome:i===0?'rejected':'approved'},{user_id:2,name:'B',outcome:'approved'}],unknown:0,operational:1}}));
for(const fn of [summarizeApproverRejections,summarizeOcRejections]){
 const r=fn([...rows,rows[0]]);assert.equal(r.total,10);assert.equal(r.rejected,1);assert.equal(r.summary[0].pct,20);assert.equal(r.summary[1].pct,0);assert.deepEqual(r.summary[0].rejectedRows,[rows[0]]);assert.equal(r.summary[0].rejectedRows.length,r.summary[0].rejected);assert.deepEqual(r.summary[1].rejectedRows,[]);
 assert.equal(fn([{id:9,oc_odoo:'P9',estado_oc:'Cancelado'}]).missingSecond,1);
 assert.equal(fn([{...rows[0],is_caja_chica:true}],true).total,0);
}
console.log('Decision history aggregation tests passed');

for(const fn of [summarizeApproverRejections,summarizeOcRejections]){
 const row={...rows[0],decision_history:{...rows[0].decision_history,unknown:2,exceptions:[{reason:'third_party_approval'},{reason:'unknown_actor'}]}};
 const r=fn([row,row,...rows.slice(1)]);
 assert.equal(r.exceptionRows.length,1);assert.equal(r.exceptionRows[0].auditIssues.length,2);assert.equal(r.total,10);assert.equal(r.rejected,1);
 assert.equal(fn([{...row,is_caja_chica:true}],true).exceptionRows.length,0);
}
