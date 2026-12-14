(function(){
    const run=document.getElementById('priceDiscoveryRun'), download=document.getElementById('priceDiscoveryDownload');
    if(!run||!download)return;
    const status=document.getElementById('priceDiscoveryStatus'),summary=document.getElementById('priceDiscoverySummary');
    const models=['purchase.order','purchase.order.line','product.product','uom.uom','res.currency','res.currency.rate','res.company'];
    let evidence=null;
    run.addEventListener('click',async()=>{
        run.disabled=true;download.disabled=true;summary.textContent='';
        evidence={schema:1,generated_at:new Date().toISOString(),models:{}};
        try{
            for(const model of models){
                status.textContent='Consultando '+model+'…';
                try{
                    const response=await fetch('?action=price_discovery',{method:'POST',headers:{'X-CSRF-Token':CRESTA_CSRF},body:new URLSearchParams({model}),cache:'no-store',credentials:'same-origin'});
                    const data=await response.json();
                    if(!response.ok||!data?.ok)throw Error('Consulta no disponible');
                    evidence.models[model]=data.result;
                    const partial=Object.values(data.result.probes).some(p=>p.count_error||p.read_error);
                    summary.textContent+=model+': '+Object.keys(data.result.fields).length+' campos'+(partial?' · PARCIAL':'')+'\n';
                }catch(error){evidence.models[model]={error:'Consulta no disponible'};summary.textContent+=model+': ERROR\n';}
            }
            status.textContent='Diagnóstico terminado. Descarga el JSON, incluso si hay errores.';
            download.disabled=false;
        }finally{run.disabled=false;}
    });
    download.addEventListener('click',()=>{
        if(!evidence)return;
        const url=URL.createObjectURL(new Blob([JSON.stringify(evidence,null,2)],{type:'application/json'}));
        const a=document.createElement('a');a.href=url;a.download='odoo_price_discovery.json';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
    });
})();
