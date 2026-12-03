/* Searchable supplier selector; native select remains canonical. */
(function(){
    'use strict';
    const normalize = value => String(value).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
    const matches = (options, query) => options.filter(o => normalize(o.label).includes(normalize(query.trim())));
    if (typeof module !== 'undefined' && module.exports) module.exports = {matches};
    if (typeof document === 'undefined') return;
    window.initSupplierPicker = function(){
        const root=document.getElementById('supplierPicker');
        if(!root || root.dataset.ready) return;
        const select=document.getElementById('sup360Selector');
        const input=document.getElementById('supplierPickerInput');
        const list=document.getElementById('supplierPickerList');
        const status=document.getElementById('supplierPickerStatus');
        const all=document.getElementById('supplierPickerAll');
        let results=[], active=-1;
        const sync=()=>{input.value=select.selectedOptions[0]?.textContent || '';};
        const close=()=>{list.hidden=true;input.setAttribute('aria-expanded','false');input.removeAttribute('aria-activedescendant');active=-1;sync();};
        const choose=value=>{const changed=select.value!==value;select.value=value;close();if(changed)select.dispatchEvent(new Event('change',{bubbles:true}));};
        const highlight=i=>{
            active=i;
            Array.from(list.children).forEach((el,j)=>{el.classList.toggle('bg-slate-100',j===i);el.classList.toggle('dark:bg-gray-700',j===i);});
            if(i>=0){const el=list.children[i];input.setAttribute('aria-activedescendant',el.id);el.scrollIntoView({block:'nearest'});}
            else input.removeAttribute('aria-activedescendant');
        };
        const show=query=>{
            results=matches(Array.from(select.options,o=>({value:o.value,label:o.textContent})),query);
            list.replaceChildren();
            results.forEach((o,i)=>{
                const el=document.createElement('div');el.id='supplier-option-'+i;el.setAttribute('role','option');el.setAttribute('aria-selected',String(o.value===select.value));el.className='px-3 py-2 cursor-pointer hover:bg-slate-100 dark:hover:bg-gray-700 break-words';el.textContent=o.label;
                el.addEventListener('pointerdown',e=>e.preventDefault());el.addEventListener('click',()=>choose(o.value));list.append(el);
            });
            if(!results.length){const el=document.createElement('p');el.className='p-3 text-slate-500';el.textContent='No se encontraron proveedores';list.append(el);}
            status.textContent=results.length+' opciones';
            list.hidden=false;input.setAttribute('aria-expanded','true');highlight(-1);
        };
        input.addEventListener('focus',()=>{input.select();show('');});
        input.addEventListener('click',()=>{if(list.hidden)show('');});
        input.addEventListener('input',()=>show(input.value));
        input.addEventListener('keydown',e=>{
            if(e.key==='Escape'){e.preventDefault();close();}
            else if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();if(list.hidden)show('');if(results.length)highlight(active<0?(e.key==='ArrowDown'?0:results.length-1):(active+(e.key==='ArrowDown'?1:-1)+results.length)%results.length);}
            else if(e.key==='Enter'&&!list.hidden){e.preventDefault();if(active>=0)choose(results[active].value);else if(results.length===1)choose(results[0].value);}
        });
        root.addEventListener('focusout',e=>{if(!root.contains(e.relatedTarget))close();});
        document.addEventListener('pointerdown',e=>{if(!root.contains(e.target))close();});
        all.addEventListener('click',()=>choose('ALL'));
        select.addEventListener('change',sync);
        sync();select.hidden=true;document.getElementById('supplierPickerUI').hidden=false;root.dataset.ready='1';
    };
})();
