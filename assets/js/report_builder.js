'use strict';
(() => {
    const el=id=>document.getElementById(id);
    const catalog=JSON.parse(el('reportCatalog').textContent);
    const model=el('reportModel');
    const valueLabels=JSON.parse(el('reportValueLabels').textContent);
    const labels={id:'ID Odoo',buyer:'Comprador',name:'Nombre / referencia',state:'Estado',create_date:'Fecha de creación (Guatemala)',company_id:'Compañía',company_select:'Sociedad',requested_by:'Solicitante',assigned_to:'Autorizador asignado',partner_id:'Proveedor',currency_id:'Moneda',amount_total:'Total OC',product_id:'Producto',product_qty:'Cantidad',product_uom_id:'Unidad',product_uom:'Unidad',price_unit:'Precio unitario',price_total:'Total línea',price_subtotal:'Subtotal línea',qty_received:'Cantidad recibida',display_type:'Tipo de línea',request_id:'Solicitud',order_id:'Orden',document:'Documento de recepción',picking_id:'ID recepción',order:'OC',request:'PR',request_id:'Solicitud',line_id:'ID línea OC',requester:'Solicitante',society:'Sociedad operativa',supplier:'Proveedor OC',product:'Producto',warehouse:'Almacén',kind:'Tipo documental',date:'Fecha documental (Guatemala)',date_basis:'Base fecha',quantity:'Cantidad normalizada',original:'Cantidad original',uom:'Unidad OC',original_uom:'Unidad original',ordered:'Ordenado histórico',gross:'Bruto histórico',returned:'Devuelto histórico',net:'Neto histórico',odoo_received:'Recibido Odoo',reconciliation:'Conciliación histórica',documentary_status:'Estado histórico línea',location_exception:'Excepción ubicación',issue:'Excepción técnica',origin:'Origen',destination:'Destino',backorder_id:'ID entrega anterior',return_move_id:'ID movimiento original'};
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
    function refreshJoins(){
        [...el('reportFilters').children].forEach((row,i)=>{
            const join=row.querySelector('.report-join');
            join.disabled=i===0;if(i===0)join.value='and';
        });
    }
    function addFilter(saved=null,hints=[]){
        const list=el('reportFilters');if(list.children.length>=20)return;
        const row=node('div',undefined,'grid grid-cols-1 sm:grid-cols-[70px_1fr_145px_2fr_auto] gap-2 items-start report-filter border-b border-slate-200 dark:border-gray-700 pb-2');
        const join=select([['and','Y'],['or','O']],'Conector lógico');join.classList.add('report-join');
        const field=select(fieldOptions(),'Campo de filtro');
        const op=select([],'Operador');
        const valueBox=node('div',undefined,'min-w-0');
        let values=new Map(), pending=null, epoch=0, timer=null, input=null;
        const stop=()=>{epoch++;pending?.abort();clearTimeout(timer);};
        row.readLabels=()=>[...values.values()];
        row.readFilter=()=>{
            const item={join:join.value,field:field.value,op:op.value};
            if(op.value==='is_null')return item;
            if(op.value==='in'||op.value==='not_in'){
                if(!values.size)throw Error('Selecciona al menos un valor para '+label(field.value)+'.');
                item.value=[...values.values()].map(x=>x.value);return item;
            }
            let value=input.value;
            if(fields()[field.value]==='number'){
                if(value.trim()===''||!Number.isFinite(Number(value)))throw Error('Ingresa un número válido.');
                value=Number(value);
            }else if(fields()[field.value]==='datetime'){
                if(!value)throw Error('Selecciona una fecha y hora de Guatemala.');
                value=value.replace('T',' ');if(value.length===16)value+=':00';
            }else if(!value.trim())throw Error('Ingresa un texto de búsqueda.');
            item.value=value;return item;
        };
        function updateValue(){
            stop();values=new Map();input=null;valueBox.replaceChildren();invalidate();
            if(op.value==='is_null')return;
            if(op.value==='in'||op.value==='not_in'){
                const details=node('details',undefined,'border rounded bg-white dark:bg-gray-800 p-2');
                const summary=node('summary','Seleccionar valores','cursor-pointer font-medium');
                const selectedBox=node('div',undefined,'flex flex-wrap gap-1 mt-2');
                const search=node('input',undefined,cls+' w-full mt-2');search.type='search';search.placeholder='Buscar opciones…';search.setAttribute('aria-label','Buscar valores');
                const status=node('p','', 'text-xs mt-1');status.setAttribute('role','status');
                const choices=node('div',undefined,'max-h-48 overflow-auto space-y-1 mt-1');
                let loaded=false;
                function showSelected(){
                    summary.textContent=values.size?values.size+' seleccionado(s)':'Seleccionar valores';
                    selectedBox.replaceChildren();
                    for(const [key,entry] of values){
                        const b=button(entry.label+' ×',()=>{values.delete(key);showSelected();drawChoices();invalidate();});
                        b.setAttribute('aria-label','Quitar '+entry.label);selectedBox.append(b);
                    }
                }
                let available=[];
                if(saved && saved.op===op.value && Array.isArray(saved.value)) {
                    for(const v of saved.value){const hint=hints.find(x=>x&&x.value===v&&typeof x.label==='string');values.set(JSON.stringify(v),{value:v,label:hint?.label??String(v)});}
                    showSelected();
                }
                function drawChoices(){
                    choices.replaceChildren();
                    for(const entry of available){
                        const key=JSON.stringify(entry.value);
                        const l=node('label',undefined,'flex gap-2 items-center cursor-pointer');
                        const check=node('input');check.type='checkbox';check.checked=values.has(key);
                        check.addEventListener('change',()=>{
                            if(check.checked&&values.size>=100){check.checked=false;status.textContent='Máximo 100 valores por filtro.';return;}
                            if(check.checked)values.set(key,entry);else values.delete(key);
                            showSelected();invalidate();
                        });
                        l.append(check,node('span',entry.label));choices.append(l);
                    }
                }
                async function load(){
                    pending?.abort();const request=++epoch;pending=new AbortController();
                    status.textContent='Cargando opciones…';available=[];drawChoices();
                    try{
                        const response=await fetch('?action=report_options',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CRESTA_CSRF},body:JSON.stringify({model:model.value,field:field.value,search:search.value.trim()}),signal:pending.signal,cache:'no-store',credentials:'same-origin'});
                        const data=await response.json();
                        if(request!==epoch||!row.isConnected)return;
                        if(!response.ok||!data?.ok)throw Error(data?.error||'No se pudieron cargar las opciones.');
                        available=data.result.options;loaded=true;drawChoices();
                        status.textContent=data.result.has_more?'Hay más opciones: escribe para buscar.':available.length?'Marca uno o varios valores.':'No hay valores disponibles.';
                    }catch(e){if(request===epoch&&e.name!=='AbortError'){loaded=false;status.textContent='No se pudieron cargar las opciones. Cierra y vuelve a abrir el selector.';}}
                }
                details.addEventListener('toggle',()=>{if(details.open&&!loaded)load();});
                search.addEventListener('input',()=>{stop();available=[];drawChoices();status.textContent='Buscando…';timer=setTimeout(load,300);});
                details.append(summary,selectedBox,search,status,choices);valueBox.append(details);
                return;
            }
            const type=fields()[field.value];input=node('input',undefined,cls+' w-full');
            input.setAttribute('aria-label','Valor de filtro');
            input.type=type==='number'?'number':type==='datetime'?'datetime-local':'text';
            input.step=type==='datetime'?'1':'any';input.placeholder=type==='datetime'?'Fecha y hora de Guatemala':'Valor';
            if(saved&&saved.op===op.value&&saved.value!==undefined)input.value=String(saved.value).replace(' ','T');
            if(saved&&type!=='datetime'&&saved.op===op.value)input.value=String(saved.value??'');
            input.addEventListener('input',invalidate);valueBox.append(input);
        }
        function update(){
            const type=fields()[field.value],categorical=type==='reference'||Boolean(valueLabels[model.value]?.[field.value]);
            const ops=[['in','Igual a'],['not_in','Distinto de']];
            if(!categorical&&type==='text')ops.push(['contains','Contiene']);
            if(!categorical&&(type==='number'||type==='datetime'))ops.push(['lt','Menor'],['lte','Menor o igual'],['gt','Mayor'],['gte','Mayor o igual']);
            ops.push(['is_null','Sin valor']);op.replaceChildren();
            for(const [v,t] of ops){const o=node('option',t);o.value=v;op.append(o);}
            updateValue();
        }
        join.addEventListener('change',invalidate);field.addEventListener('change',update);op.addEventListener('change',updateValue);
        row.append(join,field,op,valueBox,button('Quitar',()=>{stop();row.remove();refreshJoins();invalidate();}));list.append(row);
        if(saved){field.value=saved.field;join.value=saved.join||'and';}
        refreshJoins();update();if(saved){op.value=saved.op;updateValue();saved=null;}
    }
    function addSort(saved=null){
        const list=el('reportSort');if(list.children.length>=5)return;
        const row=node('div',undefined,'grid grid-cols-1 sm:grid-cols-3 gap-2');
        const field=select(fieldOptions(),'Campo de orden');
        const direction=select([['asc','Ascendente'],['desc','Descendente']],'Dirección');
        field.addEventListener('change',invalidate);direction.addEventListener('change',invalidate);
        row.append(field,direction,button('Quitar',()=>{row.remove();invalidate();}));list.append(row);if(saved){field.value=saved.field;direction.value=saved.direction;}invalidate();
    }
    function build(){
        if(!selected.length)throw Error('Selecciona al menos una columna.');
        const filters=[...el('reportFilters').children].map(row=>row.readFilter());
        const sort=[...el('reportSort').children].map(row=>({field:row.children[0].value,direction:row.children[1].value}));
        return {model:model.value,fields:[...selected],filters,sort,limit:100,offset:0};
    }
    function cell(value,field){if(value===null)return '—';if(typeof value==='object')return value.label;const map=valueLabels[model.value]?.[field];return map?(map[value]??('Estado o tipo sin traducción ('+value+')')):String(value);}
    function draw(r){
        const head=node('tr');for(const f of r.fields)head.append(node('th',label(f),'p-2 font-bold border-b'));
        el('reportHead').replaceChildren(head);
        const fragment=document.createDocumentFragment();
        for(const row of r.rows){const tr=node('tr',undefined,'border-b border-slate-100 dark:border-gray-800');for(const f of r.fields)tr.append(node('td',cell(row.cells[f],f),'p-2'));fragment.append(tr);}
        el('reportBody').replaceChildren(fragment);
        el('reportCoverage').textContent='Cobertura (Guatemala): '+(r.coverage.local_from||'—')+' a '+(r.coverage.local_to||'—');
        el('reportWarning').textContent=(r.coverage.receipt_documentary?'Recepciones documentadas, no existencias ni cumplimiento. Acumulados históricos por línea pueden repetirse; no sumarlos. ':'')+(r.unresolved_values?'Valores no resueltos en el universo evaluado: '+r.unresolved_values+'. Se muestran vacíos, no ceros.':'');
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
    async function api(action,body){
        const response=await fetch('?action='+action,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CRESTA_CSRF},body:JSON.stringify(body),cache:'no-store',credentials:'same-origin'});
        const data=await response.json();if(!response.ok||!data?.ok)throw Error(data?.error||'Operación no disponible.');return data.result;
    }
    let designs=[];
    function drawDesigns(items,id=''){
        designs=items;const s=el('reportDesign');s.replaceChildren();
        const first=node('option','Nuevo diseño');first.value='';s.append(first);
        for(const [title,list] of [['Mis diseños',items.filter(x=>x.editable)],['Compartidos por otros',items.filter(x=>!x.editable)]]){
            if(!list.length)continue;const group=node('optgroup');group.label=title;
            for(const item of list){const o=node('option',item.name+' · '+(item.visibility==='public'?'Público':'Privado')+(!item.editable?' · '+(item.author||'Otro usuario'):''));o.value=item.id;group.append(o);}s.append(group);
        }
        s.value=id;updateDesignControls();
    }
    function updateDesignControls(){
        const item=designs.find(x=>x.id===el('reportDesign').value);
        el('reportLoadDesign').disabled=!item;
        el('reportDeleteDesign').disabled=!item?.editable;
        el('reportSaveDesign').textContent=item&&!item.editable?'Guardar copia':'Guardar';
    }
    async function designAction(op){
        const status=el('reportDesignStatus'),id=el('reportDesign').value;
        const buttons=['reportLoadDesign','reportSaveDesign','reportDeleteDesign'].map(el);
        buttons.forEach(b=>b.disabled=true);
        try{
            if(op==='load'){
                const item=designs.find(x=>x.id===id);if(!item)throw Error('Selecciona un diseño.');
                const q=item.query;
                if(!q||!Object.hasOwn(catalog,q.model)||![...model.options].some(o=>o.value===q.model))throw Error('Este diseño utiliza un modelo al que no tienes acceso.');
                const filters=(q.filters||[]).map(f=>f.op==='eq'||f.op==='ne'?{...f,op:f.op==='eq'?'in':'not_in',value:[f.value]}:{...f});
                const available=catalog[q.model];
                if(!Array.isArray(q.fields)||!q.fields.length||q.fields.some(f=>!Object.hasOwn(available,f))||filters.some(f=>!Object.hasOwn(available,f.field))||(q.sort||[]).some(s=>!Object.hasOwn(available,s.field)))throw Error('El diseño contiene campos no disponibles.');
                model.value=q.model;reset();selected=[...q.fields];renderFields();
                filters.forEach((filter,i)=>addFilter(filter,item.labels?.[i]||[]));
                (q.sort||[]).forEach(addSort);
                const restored=build();
                const normalized=f=>({join:f.join||'and',field:f.field,op:f.op,...(f.op==='is_null'?{}:{value:f.value})});
                if(restored.model!==q.model||JSON.stringify(restored.fields)!==JSON.stringify(q.fields)||JSON.stringify(restored.filters.map(normalized))!==JSON.stringify(filters.map(normalized))||JSON.stringify(restored.sort.map(s=>[s.field,s.direction]))!==JSON.stringify((q.sort||[]).map(s=>[s.field,s.direction])))throw Error('No se pudo restaurar el diseño completo. Revisa sus filtros.');
                el('reportDesignName').value=item.name;el('reportDesignVisibility').value=item.editable?item.visibility:'private';status.textContent=item.editable?'Diseño cargado.':'Diseño compartido cargado. Puedes guardar una copia propia.';return;
            }
            const item=designs.find(x=>x.id===id);
            if(op==='delete'&&(!item?.editable||!window.confirm('¿Eliminar este diseño?')))return;
            const body={op};
            if(item?.editable&&op!=='list')body.id=id;
            if(op==='save'){
                body.visibility=el('reportDesignVisibility').value;
                if(body.visibility==='public'&&!window.confirm('Compartirás el nombre, filtros y valores del diseño con todos los usuarios autorizados al constructor. No se compartirán resultados. ¿Continuar?'))return;
                body.name=el('reportDesignName').value;body.query=build();body.labels=[...el('reportFilters').children].map(row=>row.readLabels());
            }
            const data=await api('report_designs',body);drawDesigns(data.items,op==='save'?data.id:'');
            if(op==='delete'){el('reportDesignName').value='';el('reportDesignVisibility').value='private';}
            status.textContent=op==='save'?'Diseño guardado.':op==='delete'?'Diseño eliminado.':'';
        }catch(e){status.textContent=e.message;}finally{buttons.forEach(b=>b.disabled=false);updateDesignControls();}
    }
    el('reportDesign').addEventListener('change',()=>{const item=designs.find(x=>x.id===el('reportDesign').value);el('reportDesignName').value=item?.name||'';el('reportDesignVisibility').value=item?.editable?item.visibility:'private';updateDesignControls();});
    el('reportLoadDesign').addEventListener('click',()=>designAction('load'));
    el('reportSaveDesign').addEventListener('click',()=>designAction('save'));
    el('reportDeleteDesign').addEventListener('click',()=>designAction('delete'));
    el('reportExport').addEventListener('click',async()=>{
        const b=el('reportExport');b.disabled=true;
        try{
            const query=build();el('reportStatus').textContent='Preparando Excel…';
            const r=await api('report_export',query);
            if(r.rows.length!==r.total)throw Error('Exportación incompleta.');
            if(typeof XLSX==='undefined')throw Error('Biblioteca Excel no disponible.');
            if(r.total>1048575)throw Error('El resultado supera el límite de filas de Excel.');
            const data=[r.fields.map(label),...r.rows.map(row=>r.fields.map(f=>{
                const v=row.cells[f];if(v===null)return null;if(typeof v==='number')return v;
                const map=valueLabels[query.model]?.[f];
                return typeof v==='object'?v.label:map?(map[v]??('Estado o tipo sin traducción ('+v+')')):String(v);
            }))];
            const sheet=XLSX.utils.aoa_to_sheet(data);
            const book=XLSX.utils.book_new();XLSX.utils.book_append_sheet(book,sheet,'Reporte');
            XLSX.writeFile(book,'Reporte-Cresta.xlsx');el('reportStatus').textContent='Excel generado: '+r.total+' registros.';
        }catch(e){el('reportStatus').textContent=e.message;}finally{b.disabled=false;}
    });
    designAction('list');
    model.addEventListener('change',reset);el('reportReset').addEventListener('click',reset);
    el('reportFieldSearch').addEventListener('input',renderFields);
    el('reportAddFilter').addEventListener('click',()=>addFilter());el('reportAddSort').addEventListener('click',()=>addSort());
    el('reportForm').addEventListener('submit',e=>{e.preventDefault();try{run(build());}catch(error){el('reportStatus').textContent=error.message;}});
    el('reportPrev').addEventListener('click',()=>{if(lastQuery&&result)run({...lastQuery,offset:Math.max(0,result.offset-result.limit)});});
    el('reportNext').addEventListener('click',()=>{if(lastQuery&&result&&result.has_more)run({...lastQuery,offset:result.offset+result.limit});});
    reset();
})();
