/* Product analytics: pure functions over authorized firm purchase lines. */
(function(root){
    'use strict';
    const validId = value => Number.isInteger(value) && value > 0;
    const finite = value => typeof value === 'number' && Number.isFinite(value);
    const key = row => JSON.stringify([row.oc_odoo,row.sociedad,row.divisa]);
    function catalog(lines) {
        const products = new Map();
        for (const l of lines) {
            if (!validId(l.product_id) || !l.product_name) continue;
            if (!products.has(l.product_id)) products.set(l.product_id,{id:l.product_id,name:l.product_name});
        }
        return [...products.values()].sort((a,b)=>a.name.localeCompare(b.name,'es') || a.id-b.id);
    }
    function select(lines,id) {
        return lines.filter(l=>validId(l.product_id) && String(l.product_id)===String(id));
    }
    function orders(lines,records) {
        const totals = new Map();
        for (const l of lines) {
            if (!l.oc_odoo || !finite(l.total)) continue;
            const k=key(l);
            totals.set(k,(totals.get(k)??0)+l.total);
        }
        const seen=new Set();
        return records.filter(r=>r.is_firm && totals.has(key(r)) && !seen.has(key(r)) && seen.add(key(r)))
            .map(r=>({...r,monto:totals.get(key(r))}));
    }
    function compare(lines) {
        const groups=new Map();
        let excluded=0;
        for(const l of lines){
            if(!validId(l.product_id)||!validId(l.uom_id)||!l.uom_name||!l.divisa||!l.proveedor||!l.oc_odoo||
               !finite(l.cantidad)||l.cantidad<=0||!finite(l.subtotal)||l.subtotal<=0){excluded++;continue;}
            const k=JSON.stringify([l.product_id,l.divisa,l.uom_id]);
            if(!groups.has(k))groups.set(k,{productId:l.product_id,currency:l.divisa,uomId:l.uom_id,uom:l.uom_name,suppliers:new Map()});
            const g=groups.get(k);
            if(!g.suppliers.has(l.proveedor))g.suppliers.set(l.proveedor,{name:l.proveedor,qty:0,net:0,orders:new Set(),months:new Map()});
            const p=g.suppliers.get(l.proveedor);
            p.qty+=l.cantidad;p.net+=l.subtotal;p.orders.add(key(l));
            if(l.ym){const m=p.months.get(l.ym)||{qty:0,net:0};m.qty+=l.cantidad;m.net+=l.subtotal;p.months.set(l.ym,m);}
        }
        return {excluded,groups:[...groups.values()].map(g=>{
            const suppliers=[...g.suppliers.values()].map(p=>({name:p.name,qty:p.qty,net:p.net,orderCount:p.orders.size,orderKeys:[...p.orders],price:p.net/p.qty,months:Object.fromEntries([...p.months].map(([m,v])=>[m,v.net/v.qty]))})).sort((a,b)=>a.price-b.price||a.name.localeCompare(b.name,'es'));
            const min=suppliers[0].price,max=suppliers[suppliers.length-1].price;
            return {...g,suppliers:suppliers.map(p=>({...p,gap:(p.price/min-1)*100})),min,max,gap:suppliers.length>1?(max/min-1)*100:null};
        })};
    }
    const api={catalog,select,orders,compare};
    if(typeof module!=='undefined'&&module.exports)module.exports=api;
    else root.ProductSpend=api;
})(typeof globalThis!=='undefined'?globalThis:this);
