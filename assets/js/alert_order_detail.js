(() => {
'use strict';
window.CrestaAlertOrderDetail=order=>openDocumentDetail('oc',order.name,document.getElementById('alertsApp').dataset.canExclude==='1'?null:order);
})();
