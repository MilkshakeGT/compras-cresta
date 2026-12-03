const assert=require('node:assert/strict');
const {summarizeApproverRejections}=require('../assets/js/cycle_rejections');
const row=(id,extra={})=>({id,autorizador_sol:'A',f_aprobacion_sol:'2026-12-01',...extra});
const rows=[row(1,{is_rechazada:true,excluida:true}),row(2,{excluida:true,aprobada:false}),row(3),row(4),row(5),row(5),row(6,{f_aprobacion_sol:null}),row(7,{is_borrador:true}),row(8,{aprob_sol_excluido:true}),row(9,{autorizador_sol:'B',is_rechazada:true}),row(10,{autorizador_sol:'Sin asignar',is_rechazada:true}),row(11,{is_caja_chica:true})];
assert.deepEqual(summarizeApproverRejections(rows,true),[{name:'A',approved:4,rejected:1,total:5,pct:20}]);
assert.equal(summarizeApproverRejections(rows,false)[0].total,6);
assert.deepEqual(summarizeApproverRejections(rows.slice(0,4)),[]);
assert.equal(summarizeApproverRejections(Array.from({length:5},(_,i)=>row(i+20,{estado_sol:'Rechazado'})))[0].pct,100);
console.log('Approver rejection tests passed');

const {summarizeOcRejections}=require('../assets/js/cycle_rejections');
const oc=Array.from({length:5},(_,i)=>({oc_odoo:'P'+i,sociedad:'S',estado_oc:i===0?'Cancelado':'Orden de compra',f_aprobacion_oc:'2026-12-01',autorizador_oc_1:'A',autorizador_oc_2:i===0?'a':'B',is_cancelada:true}));
const result=summarizeOcRejections([...oc,oc[0],{...oc[1],oc_odoo:'pending',estado_oc:'Para aprobar 2'}]);
assert.equal(result.total,5);assert.equal(result.rejected,1);assert.equal(result.summary.length,1);assert.equal(result.summary[0].pct,20);
assert.equal(summarizeOcRejections([{...oc[0],autorizador_oc_2:undefined}]).total,1);
