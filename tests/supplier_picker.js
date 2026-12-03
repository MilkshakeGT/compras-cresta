const assert=require('node:assert/strict');
const {matches}=require('../assets/js/supplier_picker.js');
const options=[{value:'ALL',label:'Todos'},{value:'a',label:'Distribución América'},{value:'b',label:'Otro'}];
assert.deepEqual(matches(options,' AMERICA ').map(o=>o.value),['a']);
assert.deepEqual(matches(options,'trib').map(o=>o.value),['a']);
assert.equal(matches(options,'').length,3);
assert.equal(matches(options,'xyz').length,0);
console.log('Supplier search tests passed');
