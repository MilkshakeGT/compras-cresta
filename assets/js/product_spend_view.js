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
    add(root,'p','Precio neto ponderado · OC firmes · '+getActivePeriodLabel()+' · '+productComparisonData.excluded+' líneas no comparables','text-xs text-slate-500');
    const button=add(root,'button','Exportar comparativo Excel','px-3 py-2 rounded bg-cresta-navy text-white text-xs font-bold');
    button.type='button';button.onclick=()=>exportProductComparison();
    if(!productComparisonData.groups.length)add(root,'p','No hay líneas comparables en el periodo.');
    for(const [index,g] of productComparisonData.groups.entries()){
        const block=add(root,'div','','border-t border-slate-200 dark:border-gray-700 pt-4 space-y-3');
        add(block,'h3',g.uom+' · '+g.currency,'font-bold');
        const money=v=>formatMoney(v);
        add(block,'p','Menor: '+money(g.min)+' · Mayor: '+money(g.max)+' · Brecha: '+(g.gap===null?'N/D':g.gap.toFixed(2)+'%')+' · '+g.suppliers.length+' proveedores','text-sm font-bold');
        const bar=add(block,'div','');
        const theme=getChartThemeConfig();
        const chart=new ApexCharts(bar,{chart:{type:'bar',height:Math.max(220,g.suppliers.length*35+70),toolbar:{show:false}},theme:{mode:theme.mode},plotOptions:{bar:{horizontal:true}},series:[{name:'Precio neto',data:g.suppliers.map(p=>p.price)}],xaxis:{categories:g.suppliers.map(p=>escapeHtml(p.name)),labels:{formatter:money}},tooltip:{y:{formatter:money}},colors:['#264073']});
        productComparisonCharts.push(chart);pending.push(chart.render());
        const months=[...new Set(g.suppliers.flatMap(p=>Object.keys(p.months)))].sort();
        const trend=new ApexCharts(add(block,'div',''),{chart:{type:'line',height:300,toolbar:{show:false}},theme:{mode:theme.mode},series:g.suppliers.map(p=>({name:escapeHtml(p.name),data:months.map(m=>p.months[m]??null)})),xaxis:{categories:months},yaxis:{labels:{formatter:money}},stroke:{width:2},markers:{size:4},tooltip:{y:{formatter:money}}});
        productComparisonCharts.push(trend);pending.push(trend.render());
        const wrap=add(block,'div','','overflow-x-auto');
        const table=add(wrap,'table','','w-full text-xs');
        const head=table.createTHead().insertRow();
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
    const dialog=document.createElement('dialog');dialog.className='rounded-xl p-5 w-[90vw] max-w-3xl bg-white dark:bg-gray-900 dark:text-white';
    const heading=document.createElement('h2');heading.textContent=p.name+' · '+g.uom;dialog.append(heading);
    const note=document.createElement('p');note.textContent='Importes de líneas comparables del producto; detalle de OC completo al abrir.';dialog.append(note);
    const close=document.createElement('button');close.textContent='Cerrar';close.className='p-2 underline';close.onclick=()=>dialog.close();dialog.append(close);
    const excel=document.createElement('button');excel.textContent='Excel';excel.className='p-2 underline';excel.onclick=()=>exportToExcel(['OC','Sociedad','Fecha','Proveedor','Importe producto'],rows.map(r=>[r.oc_odoo,r.sociedad,r.fecha,r.proveedor,r.monto]),'ordenes-producto','OC');dialog.append(excel);
    const list=document.createElement('div');list.className='max-h-[60vh] overflow-auto';dialog.append(list);
    for(const r of rows){const button=document.createElement('button');button.className='block w-full text-left border-t p-2';button.textContent=r.oc_odoo+' · '+r.sociedad+' · '+formatMoney(r.monto);button.onclick=()=>{dialog.close();openDocumentDetail('oc',r.oc_odoo);};list.append(button);}
    dialog.addEventListener('close',()=>dialog.remove(),{once:true});document.body.append(dialog);dialog.showModal();
}
function exportProductComparison(){
    if(!productComparisonData)return;
    const rows=productComparisonData.groups.flatMap(g=>g.suppliers.map(p=>[g.productId,g.currency,g.uom,p.name,p.qty,p.net,p.price,p.orderCount,p.gap]));
    exportToExcel(['ID producto','Moneda','Unidad','Proveedor','Cantidad','Subtotal neto','Precio ponderado','OC únicas','Brecha %'],rows,'comparativo-producto','Comparativo');
}
