'use strict';
document.getElementById('theme').addEventListener('click',()=>{
    const dark=document.documentElement.classList.toggle('dark');
    try{localStorage.setItem('cresta_dashboard_theme',dark?'dark':'light')}catch(e){}
});
document.getElementById('portal-search').addEventListener('submit',async event=>{
    event.preventDefault();
    const q=document.getElementById('query').value.trim();
    if(q.length<2)return;
    const box=document.getElementById('search-results');
    box.hidden=false;box.textContent='Consultando…';
    try{
        const response=await fetch('?action=search&q='+encodeURIComponent(q),{cache:'no-store'});
        if(!response.ok)throw new Error('Consulta no disponible');
        const data=await response.json();
        const results=Array.isArray(data.results)?data.results:[];
        box.textContent=results.length+' resultados';
        for(const result of results){
            const row=document.createElement('article');
            for(const [key,value] of Object.entries(result)){
                if(value===null||typeof value==='object')continue;
                const line=document.createElement('div');
                line.textContent=key+': '+String(value);
                row.append(line);
            }
            box.append(row);
        }
    }catch(error){box.textContent='No fue posible completar la búsqueda.'}
});
if('serviceWorker' in navigator)navigator.serviceWorker.register('./sw.js').catch(()=>{});
