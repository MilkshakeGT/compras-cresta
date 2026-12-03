/* Transient, on-demand Odoo history. Never persist message content. */
const DocumentHistory = (() => {
    let doc=null, controller=null, generation=0, cursor=null, opened=false;
    const el=id=>document.getElementById(id);
    function close(){
        generation++;
        controller?.abort();controller=null;cursor=null;opened=false;
        el('docHistoryList').replaceChildren();
        el('docHistoryStatus').textContent='';
        el('docHistoryPanel').classList.add('hidden');
        el('docHistoryMore').classList.add('hidden');
        el('docHistoryToggle').textContent='Consultar historial';
        el('docHistoryToggle').setAttribute('aria-expanded','false');
    }
    function reset(){close();doc=null;el('docHistoryToggle').disabled=true;}
    function bind(type,id){reset();doc={type,id};el('docHistoryToggle').disabled=false;}
    function node(tag,cls,value){const n=document.createElement(tag);n.className=cls;n.textContent=value??'';return n;}
    function append(message){
        const item=node('article','border-l-2 border-slate-300 dark:border-gray-600 pl-3 py-2 space-y-1 break-words','');
        item.append(node('div','font-bold text-cresta-navy dark:text-sky-300',message.author||'Autor no identificado'));
        item.append(node('div','text-[10px] text-slate-500 dark:text-gray-400',message.date||''));
        if(message.subject)item.append(node('div','font-semibold',message.subject));
        if(message.body)item.append(node('div','whitespace-pre-wrap',message.body));
        for(const change of message.changes||[]){
            const row=node('div','rounded bg-slate-100 dark:bg-gray-800 p-2 whitespace-pre-wrap','');
            row.append(node('div','font-semibold',change.field),node('div','', (change.old||'—')+' → '+(change.new||'—')));
            item.append(row);
        }
        if(message.attachment_count)item.append(node('div','text-slate-500 dark:text-gray-400',message.attachment_count+' adjunto(s) · visualización pendiente'));
        el('docHistoryList').append(item);
    }
    async function load(){
        if(!doc||!opened||controller)return;
        const token=generation, request=new AbortController();controller=request;
        el('docHistoryMore').disabled=true;
        el('docHistoryStatus').textContent='Consultando Odoo…';
        try{
            const response=await fetch('?action=document_history',{method:'POST',cache:'no-store',credentials:'same-origin',headers:{'X-CSRF-Token':CRESTA_CSRF},body:new URLSearchParams({...doc,before:String(cursor||0)}),signal:request.signal});
            if(!response.ok)throw Error('No fue posible consultar el historial.');
            const result=await response.json();
            if(token!==generation||!opened)return;
            if(!result.ok||!Array.isArray(result.messages))throw Error('Respuesta no disponible.');
            result.messages.forEach(append);
            cursor=result.next_before||null;
            el('docHistoryStatus').textContent=el('docHistoryList').childElementCount?'Historial de Odoo · hora Guatemala':'No hay mensajes disponibles.';
            el('docHistoryMore').textContent='Cargar mensajes anteriores';
            el('docHistoryMore').classList.toggle('hidden',!cursor);
        }catch(e){
            if(token!==generation||request.signal.aborted)return;
            el('docHistoryStatus').textContent='No fue posible consultar el historial. Puedes reintentar.';
            el('docHistoryMore').textContent='Reintentar';
            el('docHistoryMore').classList.remove('hidden');
        }finally{
            if(token===generation){controller=null;el('docHistoryMore').disabled=false;}
        }
    }
    function toggle(){
        if(!doc)return;
        if(opened){close();return;}
        opened=true;el('docHistoryPanel').classList.remove('hidden');
        el('docHistoryToggle').textContent='Cerrar historial';
        el('docHistoryToggle').setAttribute('aria-expanded','true');
        load();
    }
    window.addEventListener('pagehide',reset);
    return {bind,reset,toggle,load};
})();
