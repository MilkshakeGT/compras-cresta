const assert=require('node:assert/strict');
const {summarizeApproverRejections}=require('../assets/js/cycle_rejections');
const row=(id,extra={})=>({id,autorizador_sol:'A',f_aprobacion_sol:'2026-12-01',...extra});
const rows=[row(1,{is_rechazada:true,excluida:true}),row(2,{excluida:true,aprobada:false}),row(3),row(4),row(5),row(5),row(6,{f_aprobacion_sol:null}),row(7,{is_borrador:true}),row(8,{aprob_sol_excluido:true}),row(9,{autorizador_sol:'B',is_rechazada:true}),row(10,{autorizador_sol:'Sin asignar',is_rechazada:true}),row(11,{is_caja_chica:true})];
assert.deepEqual(summarizeApproverRejections(rows,true),[{name:'A',approved:4,rejected:1,total:5,pct:20}]);
assert.equal(summarizeApproverRejections(rows,false)[0].total,6);
assert.deepEqual(summarizeApproverRejections(rows.slice(0,4)),[]);
assert.equal(summarizeApproverRejections(Array.from({length:5},(_,i)=>row(i+20,{estado_sol:'Rechazado'})))[0].pct,100);
console.log('Approver rejection tests passed');
