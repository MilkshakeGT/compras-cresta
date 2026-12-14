(() => {
'use strict';
const $=id=>document.getElementById(id),bell=$('alertBell');
if(!bell)return;
const dialog=$('notificationDialog'),items=$('notificationItems'),status=$('notificationStatus'),more=$('notificationMore'),badge=$('alertBellCount');
const labels={critical:'Crítica',high:'Alta',moderate:'Moderada'};
let offset=0,busy=false,pending=false,revision=0;
const api=async body=>{const r=await fetch('index.php?action=alerts_dashboard',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CRESTA_CSRF},body:JSON.stringify(body),cache:'no-store'});const j=await r.json();if(!r.ok||!j.ok)throw Error('Notificaciones no disponibles');return j.result;};
function count(r){badge.hidden=!r.unread;badge.textContent=r.unread>99?'99+':String(r.unread);bell.setAttribute('aria-label','Notificaciones de compras: '+r.unread+' sin leer');}
function element(tag,text,cls){const e=document.createElement(tag);e.textContent=text;e.className=cls;return e;}
async function refresh(reset=true){
 if(busy){if(reset)pending=true;return;}busy=true;const version=revision;
 try{
  const r=await api({op:'notifications',offset:reset?0:offset});if(version!==revision){pending=true;return;}count(r);bell.title='';
  if(!dialog.open)return;
  if(reset){items.replaceChildren();offset=0;}
  status.textContent=r.unread+' sin leer · '+r.total+' detecciones';
  for(const n of r.items){
   const a=element('a','','block border rounded-lg p-3 '+(n.read?'':'border-l-4 border-l-cresta-red bg-slate-50 dark:bg-gray-800'));
   a.href='index.php?module=alerts&alert='+encodeURIComponent(n.id);
   a.append(element('p',n.order+' · '+(labels[n.severity]||n.severity),'font-bold'),element('p',n.product,'text-sm'),element('p',(n.read?'Leída':'Sin leer')+' · '+(n.post_approval?'Posterior a aprobación':'Pendiente al detectar')+' · '+n.created_at.replace('T',' ').replace('+00:00',' UTC'),'text-xs'));
   items.append(a);
  }
  offset+=r.items.length;more.hidden=offset>=r.total;
 }catch(e){status.textContent='No se pudieron consultar las notificaciones. Intenta nuevamente.';bell.title=status.textContent;}finally{busy=false;if(pending){pending=false;refresh();}}
}
bell.onclick=()=>{dialog.showModal();items.replaceChildren();more.hidden=true;status.textContent='Consultando…';refresh();};
$('notificationClose').onclick=()=>dialog.close();
more.onclick=()=>refresh(false);
window.addEventListener('cresta-alert-opened',async e=>{try{revision++;await api({op:'notification_read',id:e.detail});revision++;refresh();}catch(err){bell.title='No se pudo registrar la lectura';}});
document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh();});
refresh();setInterval(()=>{if(!document.hidden&&!dialog.open)refresh();},60000);
})();
