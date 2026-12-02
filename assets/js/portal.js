'use strict';
document.getElementById('theme').addEventListener('click',()=>{
    const dark=document.documentElement.classList.toggle('dark');
    try{localStorage.setItem('cresta_dashboard_theme',dark?'dark':'light')}catch(e){}
});
document.getElementById('portal-search').addEventListener('submit',handleQuickDocLookup);
if('serviceWorker' in navigator)navigator.serviceWorker.register('./sw.js').catch(()=>{});
