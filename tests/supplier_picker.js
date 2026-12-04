const assert=require('node:assert/strict');
const {matches}=require('../assets/js/supplier_picker.js');
const options=[{value:'ALL',label:'Todos'},{value:'a',label:'Distribución América'},{value:'b',label:'Otro'}];
assert.deepEqual(matches(options,' AMERICA ').map(o=>o.value),['a']);
assert.deepEqual(matches(options,'trib').map(o=>o.value),['a']);
assert.equal(matches(options,'').length,3);
assert.equal(matches(options,'xyz').length,0);


const {fields}=require('../assets/js/supplier_picker.js');
assert.deepEqual(Object.keys(fields),['filterSociedad','filterComprador','filterSolicitante','filterProveedor','sup360Selector','filterProduct']);
assert.equal(matches([{value:'1',label:'José Álvarez'}],'jose alvarez').length,1);

assert.equal(fields.filterProduct,'producto');
const products=[{value:'101',label:'[M017463] Tornillo de Acéro · ID 101'},{value:'102',label:'[M017464] Tornillo de Acéro · ID 102'}];
assert.deepEqual(matches(products,'m017463').map(o=>o.value),['101']);
assert.deepEqual(matches(products,'acero').map(o=>o.value),['101','102']);
assert.deepEqual(matches(products,'ID 102').map(o=>o.value),['102']);
assert.equal(matches(products,'inexistente').length,0);
console.log('Shared searchable filter tests passed');
