/* Transient, on-demand Odoo history. Never persist message content. */
const DocumentHistory = (() => {
    let doc=null, controller=null, generation=0, cursor=null, opened=false;
    let attachmentRequest=null, attachmentUrl=null, attachmentPanel=null;
    function clearAttachment(){attachmentRequest?.abort();attachmentRequest=null;if(attachmentUrl)URL.revokeObjectURL(attachmentUrl);attachmentUrl=null;attachmentPanel?.replaceChildren();attachmentPanel=null;}
    const el=id=>document.getElementById(id);
    function close(){
        generation++;clearAttachment();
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
        for(const [i,id] of (message.attachment_ids||[]).entries()){
            const button=node('button','block underline text-cresta-blue dark:text-sky-300','Consultar adjunto '+(i+1));
            button.type='button';
            const panel=node('div','space-y-2','');
            button.onclick=()=>openAttachment(message.id,id,panel);
            item.append(button,panel);
        }
        el('docHistoryList').append(item);
    }
    async function openAttachment(message,attachment,panel){
        if(!doc||!opened)return;
        if(attachmentPanel===panel){clearAttachment();return;}
        clearAttachment();attachmentPanel=panel;
        const request=new AbortController();attachmentRequest=request;
        const token=generation;
        panel.textContent='Consultando soporte…';
        try{
            const response=await fetch('?action=document_attachment',{method:'POST',cache:'no-store',credentials:'same-origin',headers:{'X-CSRF-Token':CRESTA_CSRF},body:new URLSearchParams({...doc,message:String(message),attachment:String(attachment)}),signal:request.signal});
            if(!response.ok)throw Error('Adjunto no disponible');
            const result=await response.json();
            if(token!==generation||attachmentRequest!==request)return;
            if(!result.ok||!['image/png','image/jpeg','image/gif','image/webp','application/pdf'].includes(result.mime))throw Error('Formato no disponible');
            const bytes=Uint8Array.from(atob(result.data),c=>c.charCodeAt(0));
            attachmentUrl=URL.createObjectURL(new Blob([bytes],{type:result.mime}));
            panel.replaceChildren(node('div','font-semibold',result.name));
            const closeButton=node('button','underline block','Cerrar soporte');closeButton.type='button';closeButton.onclick=clearAttachment;panel.append(closeButton);
            if(result.mime.startsWith('image/')){
                const img=node('img','max-w-full max-h-96 object-contain','');img.alt=result.name;img.src=attachmentUrl;panel.append(img);
            }else{
                const frame=node('iframe','w-full h-96 border rounded','');frame.title=result.name;frame.setAttribute('sandbox','');frame.src=attachmentUrl;panel.append(frame);
                panel.append(node('div','text-slate-500','La vista PDF depende del navegador.'));
            }
        }catch(e){if(token===generation&&attachmentRequest===request)panel.textContent='Soporte no disponible. Formatos admitidos: imágenes y PDF hasta 5 MiB.';}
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
