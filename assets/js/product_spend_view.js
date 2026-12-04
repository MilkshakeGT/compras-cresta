/* UI for product comparison. Uses only scoped firm lines. */
let productFilterReady;
let productComparisonCharts=[];
let productComparisonData=null;
let productComparisonLines=[];
let productComparisonRender=Promise.resolve();
const productStorageKey=()=>moduleFilterKey()+'.product';
function prepareProductSpendFilter(){
    if(!productFilterReady) productFilterReady=(async()=>{
        const select=document.getElementById('filterProduct');
        await ensureFirmLinesLoaded();
        for(const p of ProductSpend.catalog(firmLinesCache||[])){
            const option=document.createElement('option');
            option.value=String(p.id);option.textContent=p.name+' · ID '+p.id;select.append(option);
        }
        select.disabled=select.options.length===1;
        try {
            const saved=sessionStorage.getItem(productStorageKey());
            if([...select.options].some(o=>o.value===saved))select.value=saved;
        } catch (_) {}
        select.addEventListener('change',()=>{try{sessionStorage.setItem(productStorageKey(),select.value);}catch(_){}});
        syncSearchableFilters();
    })();
    return productFilterReady;
}
function renderProductSpendComparison(lines){
    const root=document.getElementById('productSpendComparison');
    for(const chart of productComparisonCharts)chart.destroy();
    productComparisonCharts=[];root.replaceChildren();
    root.classList.toggle('hidden',lines===null);
    productComparisonLines=lines||[];
    productComparisonData=lines===null?null:ProductSpend.compare(lines);
    const pending=[];
    productComparisonRender=Promise.resolve();
    if(!productComparisonData)return;
    const add=(parent,tag,txt,cls='')=>{const el=document.createElement(tag);el.className=cls;el.textContent=txt;parent.append(el);return el;};
    add(root,'h2','Inteligencia de precios por proveedor','text-lg font-bold text-cresta-navy dark:text-white');
    add(root,'p',document.getElementById('filterProduct').selectedOptions[0].textContent,'text-sm font-bold text-cresta-blue dark:text-sky-300');
    add(root,'p','Precio neto ponderado · OC firmes · '+getActivePeriodLabel()+' · '+productComparisonData.excluded+' líneas no comparables','text-xs text-slate-500');
    const button=add(root,'button','Exportar comparativo Excel','px-3 py-2 rounded bg-cresta-navy text-white text-xs font-bold');
    button.type='button';button.onclick=()=>exportProductComparison();
    if(!productComparisonData.groups.length)add(root,'p','No hay líneas comparables en el periodo.');
    for(const [index,g] of productComparisonData.groups.entries()){
        const block=add(root,'div','','border-t border-slate-200 dark:border-gray-700 pt-4 space-y-3');
        add(block,'h3',g.uom+' · '+g.currency,'font-bold');
        const money=v=>formatMoney(v);
        const cards=add(block,'div','','grid grid-cols-2 lg:grid-cols-4 gap-3');
        for(const [label,value,color] of [['Menor precio',money(g.min),'text-emerald-600 dark:text-emerald-400'],['Mayor precio',money(g.max),'text-cresta-red dark:text-red-400'],['Brecha',g.gap===null?'N/D':g.gap.toFixed(2)+'%','text-cresta-navy dark:text-white'],['Proveedores',String(g.suppliers.length),'text-cresta-blue dark:text-sky-300']]){
            const card=add(cards,'div','','border border-slate-200 dark:border-gray-700 rounded-xl p-3 shadow-sm');
            add(card,'p',label,'text-xs uppercase font-bold text-slate-500 dark:text-gray-400');
            add(card,'p',value,'text-lg font-bold mt-2 '+color);
        }
        const grid=add(block,'div','','grid grid-cols-1 xl:grid-cols-2 gap-4');
        const left=add(grid,'div','','min-w-0 border border-slate-200 dark:border-gray-700 rounded-xl p-3');
        add(left,'h4','Precio neto por proveedor','text-sm font-bold');
        const bar=add(left,'div','');
        const right=add(grid,'div','','min-w-0 border border-slate-200 dark:border-gray-700 rounded-xl p-3');
        add(right,'h4','Evolución mensual del precio neto','text-sm font-bold');
        const theme=getChartThemeConfig();
        const chart=new ApexCharts(bar,{chart:{type:'bar',height:Math.max(300,g.suppliers.length*35+70),background:'transparent',fontFamily:'Verdana',toolbar:{show:false}},theme:{mode:theme.mode},plotOptions:{bar:{horizontal:true,borderRadius:4,barHeight:'60%'}},dataLabels:{enabled:true,formatter:money,style:{fontSize:'10px'}},yaxis:{labels:{maxWidth:180,style:{fontSize:'10px',colors:theme.labelColor}}},grid:{borderColor:theme.gridColor,strokeDashArray:4},series:[{name:'Precio neto',data:g.suppliers.map(p=>p.price)}],xaxis:{categories:g.suppliers.map(p=>escapeHtml(p.name)),labels:{formatter:money}},tooltip:{x:{formatter:(_v,{dataPointIndex})=>escapeHtml(g.suppliers[dataPointIndex]?.name||'')},y:{formatter:money}},colors:[isDark?'#60A5FA':'#264073']});
        productComparisonCharts.push(chart);pending.push(chart.render());
        const year=periodMode==='compare_q'?document.getElementById('filterCompareQ1').value.split('-')[0]:document.getElementById('filterYear').value;
        const months=Array.from({length:12},(_,i)=>year+'-'+String(i+1).padStart(2,'0'));
        const trend=new ApexCharts(add(right,'div',''),{chart:{type:'line',height:Math.max(300,g.suppliers.length*35+70),background:'transparent',fontFamily:'Verdana',toolbar:{show:false}},theme:{mode:theme.mode},series:g.suppliers.map(p=>({name:escapeHtml(p.name),data:months.map(m=>p.months[m]??null)})),xaxis:{categories:months,labels:{rotate:-45,style:{fontSize:'9px',colors:theme.labelColor}}},yaxis:{labels:{formatter:money,style:{colors:theme.labelColor}}},grid:{borderColor:theme.gridColor,strokeDashArray:4},stroke:{width:2},markers:{size:4},tooltip:{y:{formatter:money}}});
        productComparisonCharts.push(trend);pending.push(trend.render());
        const wrap=add(block,'div','','overflow-x-auto');
        const table=add(wrap,'table','','w-full text-xs');
        const head=table.createTHead().insertRow();head.className='bg-cresta-navy text-white';
        for(const label of ['Proveedor','Cantidad','Subtotal neto','Precio ponderado','OC únicas','Brecha'])add(head,'th',label,'text-left p-2');
        const body=table.createTBody();body.id='productComparisonBody'+index;
        for(const p of g.suppliers){const row=body.insertRow();for(const value of [p.name,p.qty.toLocaleString(),money(p.net),money(p.price),String(p.orderCount),p.gap.toFixed(2)+'%'])add(row,'td',value,'p-2 border-t border-slate-200 dark:border-gray-700');const cell=row.cells[4];cell.replaceChildren();const link=add(cell,'button',String(p.orderCount),'underline font-bold text-cresta-blue dark:text-sky-300');link.type='button';link.onclick=()=>openProductSupplierOrders(g,p);}
    }
    productComparisonRender=Promise.allSettled(pending);
}
function openProductSupplierOrders(g,p){
    const keys=new Set(p.orderKeys);
    const lines=productComparisonLines.filter(l=>l.product_id===g.productId&&l.uom_id===g.uomId&&l.divisa===g.currency&&l.proveedor===p.name&&l.cantidad>0&&typeof l.subtotal==='number'&&l.subtotal>0&&keys.has(JSON.stringify([l.oc_odoo,l.sociedad,l.divisa])));
    const rows=ProductSpend.orders(lines,RAW_DATA.spend_records||[]);
    const dialog=document.createElement('dialog');
    dialog.className='rounded-2xl p-0 w-[94vw] max-w-4xl max-h-[90vh] overflow-y-auto bg-white dark:bg-gray-900 dark:text-white shadow-2xl backdrop:bg-black/50 border-b-4 border-cresta-red';
    const add=(parent,tag,txt,cls='')=>{const el=document.createElement(tag);el.className=cls;el.textContent=txt;parent.append(el);return el;};
    const header=add(dialog,'header','','bg-cresta-navy text-white p-5 border-b-4 border-cresta-red');
    const top=add(header,'div','','flex justify-between items-center gap-3');
    add(top,'p','GRUPO CRESTA · AUDITORÍA DE COMPRAS','text-xs font-bold text-slate-300');
    const close=add(top,'button','×','text-2xl font-bold px-2');close.type='button';close.setAttribute('aria-label','Cerrar');close.onclick=()=>dialog.close();
    add(header,'h2','Órdenes de compra por producto','text-lg font-bold');
    add(header,'p',p.name,'text-sm mt-1');
    add(header,'p',document.getElementById('filterProduct').selectedOptions[0].textContent+' · '+g.uom+' · '+g.currency,'text-xs text-slate-300 mt-1');
    const content=add(dialog,'div','','p-5 space-y-4');
    const cards=add(content,'div','','grid grid-cols-1 sm:grid-cols-3 gap-3');
    for(const [label,value] of [['Órdenes firmes',String(rows.length)],['Importe total',formatMoney(rows.reduce((sum,r)=>sum+r.monto,0))],['Precio neto ponderado',formatMoney(p.price)]]){
        const card=add(cards,'div','','rounded-xl border border-slate-200 dark:border-gray-700 p-3');
        add(card,'p',label,'text-xs text-slate-500 dark:text-gray-400 font-bold uppercase');
        add(card,'p',value,'text-lg font-bold text-cresta-navy dark:text-white mt-1');
    }
    const toolbar=add(content,'div','','flex items-center justify-between gap-2');
    add(toolbar,'h3','Detalle de órdenes','font-bold text-sm');
    const excel=add(toolbar,'button','Exportar Excel','bg-emerald-700 text-white rounded-lg px-3 py-2 text-xs font-bold');excel.type='button';excel.onclick=()=>exportToExcel(['OC','Sociedad','Fecha','Proveedor','Importe producto'],rows.map(r=>[r.oc_odoo,r.sociedad,r.fecha,r.proveedor,r.monto]),'ordenes-producto','OC');
    const wrap=add(content,'div','','overflow-x-auto rounded-lg border border-slate-200 dark:border-gray-700');
    const table=add(wrap,'table','','w-full text-sm');
    const head=table.createTHead().insertRow();head.className='bg-cresta-navy text-white';
    for(const label of ['OC Odoo','Sociedad','Fecha','Importe producto'])add(head,'th',label,'text-left p-3');
    const body=table.createTBody();
    for(const r of rows){
        const row=body.insertRow();row.className='border-t border-slate-200 dark:border-gray-700 hover:bg-slate-50 dark:hover:bg-gray-800';
        const cell=add(row,'td','','p-3');
        const button=add(cell,'button',r.oc_odoo,'font-bold underline text-cresta-blue dark:text-sky-300');button.type='button';button.onclick=()=>{dialog.close();openDocumentDetail('oc',r.oc_odoo);};
        add(row,'td',r.sociedad,'p-3');add(row,'td',r.fecha||'','p-3');add(row,'td',formatMoney(r.monto),'p-3 text-right font-bold');
    }
    add(content,'p','Importes de líneas comparables del producto, con impuestos. El precio ponderado es neto. Al abrir una OC se muestra su detalle completo.','text-xs text-slate-500 dark:text-gray-400');
    dialog.addEventListener('close',()=>dialog.remove(),{once:true});document.body.append(dialog);dialog.showModal();
}
function exportProductComparison(){
    if(!productComparisonData)return;
    const rows=productComparisonData.groups.flatMap(g=>g.suppliers.map(p=>[g.productId,g.currency,g.uom,p.name,p.qty,p.net,p.price,p.orderCount,p.gap]));
    exportToExcel(['ID producto','Moneda','Unidad','Proveedor','Cantidad','Subtotal neto','Precio ponderado','OC únicas','Brecha %'],rows,'comparativo-producto','Comparativo');
}
