(()=>{'use strict';
const navy=[25,43,73],red=[197,34,53],gray=[71,85,105];
const labels={critical:'Crítica',high:'Alta',moderate:'Moderada'};
const fmt=(v,d)=>typeof v==='number'&&Number.isFinite(v)?v.toLocaleString('es-GT',{minimumFractionDigits:d===2?2:0,maximumFractionDigits:d}):'—';
window.CrestaAlertPdf=async function({title,subtitle,filters,metrics,rows,filename,impactText}){
 const p=new jspdf.jsPDF({orientation:'landscape',unit:'mm',format:'a4'}),W=297,H=210,M=12;
 let logo=null;try{const img=new Image();img.src='assets/pwa/icon-192.png';await img.decode();logo=img;}catch(_){}
 const text=(s,x,y,size=9,color=navy,bold=false)=>{p.setFont('helvetica',bold?'bold':'normal');p.setFontSize(size);p.setTextColor(...color);p.text(String(s),x,y);};
 const wrap=(s,w,size=8,bold=false)=>{p.setFont('helvetica',bold?'bold':'normal');p.setFontSize(size);return p.splitTextToSize(String(s??'—'),w);};
 const header=()=>{p.setFillColor(...navy);p.rect(0,0,W,29,'F');p.setFillColor(...red);p.rect(0,29,W,1.5,'F');if(logo)p.addImage(logo,'PNG',M,5,18,18);const x=logo?34:M;text('GRUPO CRESTA | Compras y Suministros',x,9,10,[255,255,255],true);text(title,x,18,17,[255,255,255],true);text(subtitle,x,25,9,[230,235,242]);};
 const cols=[['OC / fecha',25],['Producto / línea',58],['Proveedor / comprador / sociedad',65],['Mon.',12],['Precio',20],['Promedio',20],['Mejor',20],['Desv. prom.',18],['Desv. mejor',18],['Severidad / estado',17]];
 const tableHead=y=>{p.setFillColor(...navy);p.rect(M,y,W-2*M,12,'F');let x=M;for(const [label,w] of cols){const ls=wrap(label,w-3,7,true);p.setTextColor(255,255,255);p.text(ls,x+1.5,y+4);x+=w;}return y+12;};
 header();let y=38;
 const filterLines=wrap(filters.map(([k,v])=>k+': '+(v||'Todos')).join('   |   '),W-2*M,9);
 p.setTextColor(...gray);p.text(filterLines,M,y);y+=filterLines.length*4+4;
 const cw=(W-2*M)/Math.max(1,metrics.length);
 metrics.forEach(([k,v],i)=>{const x=M+i*cw;p.setFillColor(241,245,249);p.roundedRect(x,y,cw-2,17,2,2,'F');text(k,x+3,y+5,8,gray);text(v,x+3,y+13,14,navy,true);});y+=22;
 if(impactText){const ls=wrap(impactText,W-2*M,8);p.setTextColor(...gray);p.text(ls,M,y);y+=ls.length*4+3;}
 text('Detalle de hallazgos',M,y,11,navy,true);y=tableHead(y+3);
 for(const [i,r] of rows.entries()){
  const vals=[r.OC+'\n'+(r.Fecha||r.Deteccion||'')+(r.Referencias!=null?'\nRefs.: '+r.Referencias:''),r.Producto+(r.Linea!=null?'\nLínea '+r.Linea:''),[r.Proveedor,r.Comprador,r.Sociedad].filter(Boolean).join('\n'),r.Moneda,fmt(r.Precio,4),fmt(r.Promedio,4),fmt(r.Mejor,4),fmt(r.DesviacionPromedio,2)+'%',fmt(r.DesviacionMejor,2)+'%',(labels[r.Severidad]||r.Severidad)+(r.Estado?'\n'+r.Estado:'')+(r.ImpactoPotencial!=null?'\nImpacto: '+fmt(r.ImpactoPotencial,2):'')];
  const cells=vals.map((v,j)=>wrap(v,cols[j][1]-3,7.5));
  const max=Math.max(...cells.map(c=>c.length));let offset=0;
  while(offset<max){if(y+Math.min(max-offset,Math.floor((H-22-y)/3.6))*3.6+4>H-18||H-22-y<8){p.addPage();header();y=tableHead(36);}
   const n=Math.min(max-offset,Math.max(1,Math.floor((H-22-y)/3.6)));const h=n*3.6+4;
   p.setFillColor(...(i%2?[241,245,249]:[255,255,255]));p.rect(M,y,W-2*M,h,'F');let x=M;
   cells.forEach((c,j)=>{p.setFont('helvetica','normal');p.setFontSize(7.5);p.setTextColor(...((j===9&&['critical','Crítica'].includes(r.Severidad))||(j===7&&r.DesviacionPromedio>5)||(j===8&&r.DesviacionMejor>5)?red:navy));const part=c.slice(offset,offset+n);if(part.length)p.text(part,x+1.5,y+3.5,{lineHeightFactor:1.36});x+=cols[j][1];});y+=h;offset+=n;
  }
 }
 if(!rows.length)text('Sin hallazgos para los filtros seleccionados.',M,y+7,10);
 const pages=p.getNumberOfPages();for(let i=1;i<=pages;i++){p.setPage(i);p.setDrawColor(...red);p.line(M,H-14,W-M,H-14);text('Las desviaciones no constituyen por sí mismas evidencia de irregularidad o pérdida económica.',M,H-10,8,gray);text('Grupo Cresta · Uso interno',M,H-5,8,gray);text('Página '+i+' de '+pages,W-43,H-5,8,gray);}
 p.save(filename);
};
})();