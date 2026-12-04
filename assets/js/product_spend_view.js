/* UI for product comparison. Uses only scoped firm lines. */
let productFilterReady;
let productComparisonCharts=[];
let productComparisonData=null;
function prepareProductSpendFilter(){
    if(!productFilterReady) productFilterReady=(async()=>{
        const select=document.getElementById('filterProduct');
        await ensureFirmLinesLoaded();
        for(const p of ProductSpend.catalog(firmLinesCache||[])){
            const option=document.createElement('option');
            option.value=String(p.id);option.textContent=p.name+' · ID '+p.id;select.append(option);
        }
        select.disabled=select.options.length===1;
        syncSearchableFilters();
    })();
    return productFilterReady;
}
function renderProductSpendComparison(lines){
    const root=document.getElementById('productSpendComparison');
    for(const chart of productComparisonCharts)chart.destroy();
    productComparisonCharts=[];root.replaceChildren();
    root.classList.toggle('hidden',lines===null);
    productComparisonData=lines===null?null:ProductSpend.compare(lines);
    if(!productComparisonData)return;
    const add=(parent,tag,txt,cls='')=>{const el=document.createElement(tag);el.className=cls;el.textContent=txt;parent.append(el);return el;};
    add(root,'h2','Inteligencia de precios por proveedor','text-lg font-bold text-cresta-navy dark:text-white');
    add(root,'p','Precio neto ponderado · OC firmes · '+getActivePeriodLabel()+' · '+productComparisonData.excluded+' líneas no comparables','text-xs text-slate-500');
    const button=add(root,'button','Exportar comparativo Excel','px-3 py-2 rounded bg-cresta-navy text-white text-xs font-bold');
    button.type='button';button.onclick=()=>exportProductComparison();
    if(!productComparisonData.groups.length)add(root,'p','No hay líneas comparables en el periodo.');
    for(const g of productComparisonData.groups){
        const block=add(root,'div','','border-t border-slate-200 dark:border-gray-700 pt-4 space-y-3');
        add(block,'h3',g.uom+' · '+g.currency,'font-bold');
        const money=v=>formatMoney(v);
        add(block,'p','Menor: '+money(g.min)+' · Mayor: '+money(g.max)+' · Brecha: '+(g.gap===null?'N/D':g.gap.toFixed(2)+'%')+' · '+g.suppliers.length+' proveedores','text-sm font-bold');
        const bar=add(block,'div','');
        const theme=getChartThemeConfig();
        const chart=new ApexCharts(bar,{chart:{type:'bar',height:Math.max(220,g.suppliers.length*35+70),toolbar:{show:false}},theme:{mode:theme.mode},plotOptions:{bar:{horizontal:true}},series:[{name:'Precio neto',data:g.suppliers.map(p=>p.price)}],xaxis:{categories:g.suppliers.map(p=>escapeHtml(p.name)),labels:{formatter:money}},tooltip:{y:{formatter:money}},colors:['#264073']});
        productComparisonCharts.push(chart);chart.render();
        const months=[...new Set(g.suppliers.flatMap(p=>Object.keys(p.months)))].sort();
        const trend=new ApexCharts(add(block,'div',''),{chart:{type:'line',height:300,toolbar:{show:false}},theme:{mode:theme.mode},series:g.suppliers.map(p=>({name:escapeHtml(p.name),data:months.map(m=>p.months[m]??null)})),xaxis:{categories:months},yaxis:{labels:{formatter:money}},stroke:{width:2},markers:{size:4},tooltip:{y:{formatter:money}}});
        productComparisonCharts.push(trend);trend.render();
        const wrap=add(block,'div','','overflow-x-auto');
        const table=add(wrap,'table','','w-full text-xs');
        const head=table.createTHead().insertRow();
        for(const label of ['Proveedor','Cantidad','Subtotal neto','Precio ponderado','OC únicas','Brecha'])add(head,'th',label,'text-left p-2');
        const body=table.createTBody();
        for(const p of g.suppliers){const row=body.insertRow();for(const value of [p.name,p.qty.toLocaleString(),money(p.net),money(p.price),String(p.orderCount),p.gap.toFixed(2)+'%'])add(row,'td',value,'p-2 border-t border-slate-200 dark:border-gray-700');}
    }
}
function exportProductComparison(){
    if(!productComparisonData)return;
    const rows=productComparisonData.groups.flatMap(g=>g.suppliers.map(p=>[g.productId,g.currency,g.uom,p.name,p.qty,p.net,p.price,p.orderCount,p.gap]));
    exportToExcel(['ID producto','Moneda','Unidad','Proveedor','Cantidad','Subtotal neto','Precio ponderado','OC únicas','Brecha %'],rows,'comparativo-producto','Comparativo');
}
