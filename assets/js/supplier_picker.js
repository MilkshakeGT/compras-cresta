/* Shared searchable filters. Native selects remain the sole source of truth. */
(function(){
    'use strict';
    const normalize = value => String(value).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
    const matches = (options, query) => options.filter(o => normalize(o.label).includes(normalize(query.trim())));
    const fields = {filterSociedad:'sociedad',filterComprador:'comprador',filterSolicitante:'solicitante',filterProveedor:'proveedor',sup360Selector:'proveedor',filterProduct:'producto'};
    if (typeof module !== 'undefined' && module.exports) module.exports = {matches,fields};
    if (typeof document === 'undefined') return;
    const instances = [];
    let opened = null;
    window.syncSearchableFilters = () => instances.forEach(p=>p.sync());
    window.initSearchableFilters = function(){
        Object.entries(fields).forEach(([id,label])=>{
            const select=document.getElementById(id);
            if(!select || select.dataset.searchable || (id==='filterProveedor' && CRESTA_MODULE!=='spend')) return;
            init(select,label);
        });
    };
    function init(select,label){
        const root=document.createElement('div');
        root.className='inline-flex items-center gap-1 shrink-0 max-w-full';
        const input=document.createElement('input');
        input.type='text';input.autocomplete='off';input.setAttribute('role','combobox');
        input.setAttribute('aria-label','Buscar '+label);input.setAttribute('aria-autocomplete','list');
        input.setAttribute('aria-expanded','false');input.setAttribute('aria-controls',select.id+'-options');
        input.placeholder='Buscar '+label+'...';
        input.className='min-w-0 rounded-md border border-slate-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-2 py-1 font-medium '+(select.id==='sup360Selector'?'w-64 max-w-full py-2.5':'w-36');
        const all=document.createElement('button');all.type='button';all.textContent='×';
        all.title='Restablecer '+label;all.setAttribute('aria-label',all.title);
        all.className='px-2 py-1 rounded-md border border-slate-300 dark:border-gray-700 bg-white dark:bg-gray-800';
        const list=document.createElement('div');list.id=select.id+'-options';list.setAttribute('role','listbox');
        list.setAttribute('aria-label','Opciones de '+label);list.hidden=true;
        list.className='fixed z-[100] overflow-y-auto rounded-lg border border-slate-300 dark:border-gray-600 bg-white dark:bg-gray-900 shadow-lg text-xs';
        const status=document.createElement('span');status.className='sr-only';status.setAttribute('aria-live','polite');
        root.append(input,all,status);select.after(root);document.body.append(list);
        let results=[],active=-1;
        const sync=()=>{if(!list.hidden)return;input.value=select.selectedOptions[0]?.textContent||'';all.disabled=!Array.from(select.options).some(o=>o.value==='ALL')||select.value==='ALL';input.disabled=select.disabled;};
        const close=()=>{list.hidden=true;input.setAttribute('aria-expanded','false');input.removeAttribute('aria-activedescendant');active=-1;if(opened===close)opened=null;sync();};
        const choose=value=>{if(!Array.from(select.options).some(o=>o.value===value))return;const changed=select.value!==value;select.value=value;close();if(changed)select.dispatchEvent(new Event('change',{bubbles:true}));};
        const position=()=>{
            const r=input.getBoundingClientRect(),w=Math.min(Math.max(r.width,260),window.innerWidth-16);
            const below=window.innerHeight-r.bottom,above=r.top,up=below<180&&above>below;
            list.style.width=w+'px';list.style.left=Math.max(8,Math.min(r.left,window.innerWidth-w-8))+'px';
            list.style.maxHeight=Math.max(40,Math.min(256,(up?above:below)-8))+'px';
            list.style.top=up?'auto':(r.bottom+4)+'px';list.style.bottom=up?(window.innerHeight-r.top+4)+'px':'auto';
        };
        const highlight=i=>{
            active=i;Array.from(list.children).forEach((el,j)=>{el.classList.toggle('bg-slate-100',j===i);el.classList.toggle('dark:bg-gray-700',j===i);});
            if(i>=0){const el=list.children[i];input.setAttribute('aria-activedescendant',el.id);el.scrollIntoView({block:'nearest'});}
            else input.removeAttribute('aria-activedescendant');
        };
        const show=query=>{
            if(opened&&opened!==close)opened();opened=close;
            results=matches(Array.from(select.options).filter(o=>!o.disabled).map(o=>({value:o.value,label:o.textContent})),query);
            list.replaceChildren();
            results.forEach((o,i)=>{
                const el=document.createElement('div');el.id=list.id+'-'+i;el.setAttribute('role','option');el.setAttribute('aria-selected',String(o.value===select.value));
                el.className='px-3 py-2 cursor-pointer hover:bg-slate-100 dark:hover:bg-gray-700 break-words';el.textContent=o.label;
                el.addEventListener('mousedown',e=>e.preventDefault());el.addEventListener('click',()=>choose(o.value));list.append(el);
            });
            if(!results.length){const el=document.createElement('p');el.className='p-3 text-slate-500';el.textContent='Sin coincidencias';list.append(el);}
            status.textContent=results.length+' opciones';list.hidden=false;position();input.setAttribute('aria-expanded','true');highlight(-1);
        };
        input.addEventListener('focus',()=>{input.select();show('');});
        input.addEventListener('click',()=>{if(list.hidden)show('');});
        input.addEventListener('input',()=>show(input.value));
        input.addEventListener('keydown',e=>{
            if(e.key==='Escape'||e.key==='Tab'){if(e.key==='Escape')e.preventDefault();close();}
            else if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();if(list.hidden)show('');if(results.length)highlight(active<0?(e.key==='ArrowDown'?0:results.length-1):(active+(e.key==='ArrowDown'?1:-1)+results.length)%results.length);}
            else if(e.key==='Enter'&&!list.hidden){e.preventDefault();if(active>=0)choose(results[active].value);else if(results.length===1)choose(results[0].value);}
        });
        document.addEventListener('pointerdown',e=>{if(!root.contains(e.target)&&!list.contains(e.target))close();});
        document.addEventListener('focusin',e=>{if(!root.contains(e.target)&&!list.contains(e.target))close();});
        window.addEventListener('resize',()=>{if(!list.hidden)position();});
        window.addEventListener('scroll',e=>{if(!list.hidden&&!list.contains(e.target))position();},true);
        all.addEventListener('click',()=>choose('ALL'));select.addEventListener('change',close);
        new MutationObserver(()=>{close();}).observe(select,{childList:true,subtree:true,attributes:true,attributeFilter:['disabled']});
        select.hidden=true;select.dataset.searchable='1';instances.push({sync});sync();
    }
})();
