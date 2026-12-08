'use strict';
(() => {
    const el=id=>document.getElementById(id);
    const catalog=JSON.parse(el('reportCatalog').textContent);
    const model=el('reportModel');
    const labels={id:'ID Odoo',name:'Nombre / referencia',state:'Estado',create_date:'Fecha de creación (UTC)',company_id:'Compañía',company_select:'Sociedad',requested_by:'Solicitante',assigned_to:'Autorizador asignado',partner_id:'Proveedor',currency_id:'Moneda',amount_total:'Total OC',product_id:'Producto',product_qty:'Cantidad',product_uom_id:'Unidad',product_uom:'Unidad',price_unit:'Precio unitario',price_total:'Total línea',price_subtotal:'Subtotal línea',qty_received:'Cantidad recibida',display_type:'Tipo de línea',request_id:'Solicitud',order_id:'Orden'};
    const label=path=>path.split('.').map(x=>labels[x]||x).join(' · ');
    const cls='rounded border px-2 py-1 bg-white dark:bg-gray-800 min-w-0';
    let selected=[], lastQuery=null, result=null, controller=null, serial=0;
    const fields=()=>catalog[model.value];
    function node(tag,text,classes){const n=document.createElement(tag);if(text!==undefined)n.textContent=text;if(classes)n.className=classes;return n;}
    function button(text,fn){const b=node('button',text,'border rounded px-2 py-1');b.type='button';b.addEventListener('click',fn);return b;}
    function select(options,aria){const s=node('select',undefined,cls);s.setAttribute('aria-label',aria);for(const [value,text] of options){const o=node('option',text);o.value=value;s.append(o);}return s;}
    function fieldOptions(){return Object.keys(fields()).map(k=>[k,label(k)]);}
    function invalidate(){
        serial++;controller?.abort();controller=null;lastQuery=null;result=null;
        el('reportHead').replaceChildren();el('reportBody').replaceChildren();
        el('reportCoverage').textContent='';el('reportWarning').textContent='';
        el('reportPage').textContent='Sin consulta';el('reportStatus').textContent='Consulta pendiente';
        el('reportPrev').disabled=true;el('reportNext').disabled=true;
    }
    function renderFields(){
        const term=el('reportFieldSearch').value.toLocaleLowerCase('es');
        el('reportAvailable').replaceChildren();el('reportSelected').replaceChildren();
        for(const field of Object.keys(fields())){
            if(!label(field).toLocaleLowerCase('es').includes(term)&&!field.includes(term))continue;
            const b=button('+ '+label(field),()=>{if(!selected.includes(field)&&selected.length<40){selected.push(field);invalidate();renderFields();}});
            b.className+=' block w-full text-left';b.disabled=selected.includes(field)||selected.length>=40;
            el('reportAvailable').append(b);
        }
        selected.forEach((field,i)=>{
            const row=node('div',undefined,'flex gap-1 items-center');
            const text=node('span',label(field),'flex-1 break-words');
            const move=delta=>{const j=i+delta;if(j>=0&&j<selected.length){[selected[i],selected[j]]=[selected[j],selected[i]];invalidate();renderFields();}};
            const up=button('↑',()=>move(-1));up.disabled=i===0;up.setAttribute('aria-label','Subir '+label(field));
            const down=button('↓',()=>move(1));down.disabled=i===selected.length-1;down.setAttribute('aria-label','Bajar '+label(field));
            const remove=button('×',()=>{selected.splice(i,1);invalidate();renderFields();});remove.setAttribute('aria-label','Quitar '+label(field));
            row.append(text,up,down,remove);el('reportSelected').append(row);
        });
    }
    function reset(){
        selected=['id','name'].filter(k=>Object.hasOwn(fields(),k));
        el('reportFilters').replaceChildren();el('reportSort').replaceChildren();el('reportFieldSearch').value='';
        invalidate();renderFields();
    }
    function addFilter(){
        const list=el('reportFilters');if(list.children.length>=20)return;
        const row=node('div',undefined,'grid grid-cols-1 sm:grid-cols-4 gap-2 report-filter');
        const field=select(fieldOptions(),'Campo de filtro');
        const op=select([],'Operador');
        const value=node('input',undefined,cls);value.setAttribute('aria-label','Valor de filtro');
        const update=()=>{
            const type=fields()[field.value];op.replaceChildren();
            const ops=[['eq','Igual'],['ne','Distinto'],['lt','Menor'],['lte','Menor o igual'],['gt','Mayor'],['gte','Mayor o igual'],['is_null','Sin valor']];
            if(type==='text')ops.splice(2,0,['contains','Contiene']);
            for(const [v,t] of ops){const o=node('option',t);o.value=v;op.append(o);}
            value.type=type==='number'||type==='reference'?'number':'text';value.step=type==='reference'?'1':'any';
            value.placeholder=type==='reference'?'ID Odoo':type==='datetime'?'AAAA-MM-DD HH:mm:ss (UTC)':'Valor';
            value.value='';value.disabled=false;invalidate();
        };
        field.addEventListener('change',update);op.addEventListener('change',()=>{value.disabled=op.value==='is_null';invalidate();});
        value.addEventListener('input',invalidate);
        row.append(field,op,value,button('Quitar',()=>{row.remove();invalidate();}));list.append(row);update();
    }
    function addSort(){
        const list=el('reportSort');if(list.children.length>=5)return;
        const row=node('div',undefined,'grid grid-cols-1 sm:grid-cols-3 gap-2');
        const field=select(fieldOptions(),'Campo de orden');
        const direction=select([['asc','Ascendente'],['desc','Descendente']],'Dirección');
        field.addEventListener('change',invalidate);direction.addEventListener('change',invalidate);
        row.append(field,direction,button('Quitar',()=>{row.remove();invalidate();}));list.append(row);invalidate();
    }
    function build(){
        if(!selected.length)throw Error('Selecciona al menos una columna.');
        const filters=[...el('reportFilters').children].map(row=>{
            const [field,op,input]=row.children;const item={field:field.value,op:op.value};
            if(op.value==='is_null')return item;
            const type=fields()[field.value];let value=input.value;
            if(type==='number'||type==='reference'){
                if(value.trim()===''||!Number.isFinite(Number(value)))throw Error('Ingresa un número válido.');
                value=Number(value);if(type==='reference'&&(!Number.isSafeInteger(value)||value<=0))throw Error('Ingresa un ID Odoo positivo.');
            }
            item.value=value;return item;
        });
        const sort=[...el('reportSort').children].map(row=>({field:row.children[0].value,direction:row.children[1].value}));
        return {model:model.value,fields:[...selected],filters,sort,limit:100,offset:0};
    }
    function cell(value){return value===null?'—':typeof value==='object'?value.label+' (#'+value.id+')':String(value);}
    function draw(r){
        const head=node('tr');for(const f of r.fields)head.append(node('th',label(f),'p-2 font-bold border-b'));
        el('reportHead').replaceChildren(head);
        const fragment=document.createDocumentFragment();
        for(const row of r.rows){const tr=node('tr',undefined,'border-b border-slate-100 dark:border-gray-800');for(const f of r.fields)tr.append(node('td',cell(row.cells[f]),'p-2'));fragment.append(tr);}
        el('reportBody').replaceChildren(fragment);
        el('reportCoverage').textContent='Cobertura UTC: '+(r.coverage.utc_from||'—')+' a '+(r.coverage.utc_to||'—');
        el('reportWarning').textContent=r.unresolved_values?'Valores no resueltos en el universo evaluado: '+r.unresolved_values+'. Se muestran vacíos, no ceros.':'';
        el('reportPage').textContent=(r.rows.length?r.offset+1:0)+'–'+(r.rows.length?r.offset+r.rows.length:0)+' de '+r.total;
        el('reportPrev').disabled=r.offset===0;el('reportNext').disabled=!r.has_more;
    }
    async function run(query){
        controller?.abort();const request=++serial;controller=new AbortController();
        el('reportStatus').textContent='Consultando…';el('reportPrev').disabled=true;el('reportNext').disabled=true;
        try{
            const response=await fetch('?action=report_query',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CRESTA_CSRF},body:JSON.stringify(query),signal:controller.signal,cache:'no-store',credentials:'same-origin'});
            const raw=await response.text();
            let data;
            try { data=JSON.parse(raw); } catch (_) {
                throw Error('El servidor devolvió una respuesta '+(raw.trim()?'no válida':'vacía')+' (HTTP '+response.status+'). Revisa el registro de errores de PHP.');
            }
            if(request!==serial)return;
            if(!response.ok||!data?.ok)throw Error(data?.error||'Consulta no disponible (HTTP '+response.status+').');
            result=data.result;lastQuery=query;draw(result);el('reportStatus').textContent='Consulta completada.';
        }catch(e){
            if(request!==serial||e.name==='AbortError')return;
            invalidate();el('reportStatus').textContent=e.message||'No fue posible consultar.';
        }
    }
    model.addEventListener('change',reset);el('reportReset').addEventListener('click',reset);
    el('reportFieldSearch').addEventListener('input',renderFields);
    el('reportAddFilter').addEventListener('click',addFilter);el('reportAddSort').addEventListener('click',addSort);
    el('reportForm').addEventListener('submit',e=>{e.preventDefault();try{run(build());}catch(error){el('reportStatus').textContent=error.message;}});
    el('reportPrev').addEventListener('click',()=>{if(lastQuery&&result)run({...lastQuery,offset:Math.max(0,result.offset-result.limit)});});
    el('reportNext').addEventListener('click',()=>{if(lastQuery&&result&&result.has_more)run({...lastQuery,offset:result.offset+result.limit});});
    reset();
})();
