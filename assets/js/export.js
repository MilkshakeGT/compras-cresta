/* =========================================================================
 * MOTOR CENTRAL DE EXPORTACIÓN A EXCEL (.XLSX) Y PDF NATIVO VECTORIAL (export.js)
 * ========================================================================= */

function exportToExcel(headers, rowsMatrix, filename, sheetName = 'Reporte', extraSheets = []) {
    const cleanFilename = filename.replace(/\.csv$/i, '.xlsx');
    const finalName = cleanFilename.endsWith('.xlsx') ? cleanFilename : `${cleanFilename}.xlsx`;

    if (typeof XLSX === 'undefined') {
        alert('La librería de Excel aún se está cargando. Intenta de nuevo en un segundo.');
        return;
    }

    function makeSheet(headers, rowsMatrix) {
    const aoa = [headers, ...rowsMatrix];
    const ws = XLSX.utils.aoa_to_sheet(aoa);

    const colWidths = headers.map((h, colIdx) => {
        let maxLen = String(h ?? '').length;
        rowsMatrix.forEach(row => {
            const cellVal = row[colIdx] !== null && row[colIdx] !== undefined ? String(row[colIdx]) : '';
            if (cellVal.length > maxLen) {
                maxLen = Math.min(cellVal.length, 60);
            }
        });
        return { wch: maxLen + 4 };
    });
    ws['!cols'] = colWidths;

    if (ws['!ref']) ws['!autofilter'] = {ref: ws['!ref']};
    headers.forEach((header, c) => {
        const h = String(header).toLowerCase();
        for (let r = 1; r <= rowsMatrix.length; r++) {
            const cell = ws[XLSX.utils.encode_cell({r,c})];
            if (!cell) continue;
            if (cell.t === 'n') cell.z = /precio|unitario/.test(h) ? '#,##0.0000' : /monto|total|cantidad|dias|días|participaci/.test(h) ? '#,##0.00' : '#,##0.##';
            if (/^fecha/.test(h) && cell.t === 's' && /^\d{4}-\d{2}-\d{2}$/.test(cell.v)) {
                const d = new Date(cell.v+'T00:00:00Z');
                if (!Number.isNaN(d.getTime()) && d.toISOString().slice(0,10) === cell.v) { cell.t='n'; cell.v=d.getTime()/86400000+25569; cell.z='yyyy-mm-dd'; }
            }
        }
    });
    return ws;
    }
    const wb = XLSX.utils.book_new();
    wb.Props = {Title:'Grupo Cresta · Compras y Suministros',Company:'Grupo Cresta',Subject:sheetName};
    const ws = makeSheet(headers, rowsMatrix);
    XLSX.utils.book_append_sheet(wb, ws, (String(sheetName).replace(/[\\/?:*\[\]]/g, '_').slice(0, 31) || 'Reporte'));
    for (const sheet of extraSheets) XLSX.utils.book_append_sheet(wb, makeSheet(sheet.headers,sheet.rows),sheet.name);
    XLSX.writeFile(wb, finalName, {compression:true});
}

function getActiveFiltersSummaryList() {
    const periodTxt = getActivePeriodLabel();
    const soc = document.getElementById('filterSociedad').value;
    const comp = document.getElementById('filterComprador').value;
    const sol = document.getElementById('filterSolicitante').value;

    const items = [
        { label: 'Periodo', value: periodTxt },
        { label: 'Sociedad', value: soc === 'ALL' ? 'Todas' : soc },
        { label: 'Comprador', value: comp === 'ALL' ? 'Todos' : comp },
        { label: 'Solicitante', value: sol === 'ALL' ? 'Todos' : sol }
    ];

    if (mainTab === 'spend') {
        const prov = document.getElementById('filterProveedor').value;
        const hidePetty = document.getElementById('chkExcludePettyCash').checked;
        items.push({ label: 'Proveedor', value: prov === 'ALL' ? 'Todos' : prov });
        const product = document.getElementById('filterProduct');
        if (product && product.value !== 'ALL') items.push({label:'Producto',value:product.selectedOptions[0].textContent});
        items.push({ label: 'Divisa', value: activeCurrency });
        if (hidePetty) items.push({ label: 'Filtro', value: 'Sin Caja Chica' });
    } else if (mainTab === 'supplier') {
        const prov360 = document.getElementById('sup360Selector').value;
        const hidePetty = document.getElementById('chkExcludePettyCash').checked;
        items.push({ label: 'Proveedor', value: prov360 === 'ALL' ? 'Todos' : prov360 });
        items.push({ label: 'Divisa', value: activeCurrency });
        if (hidePetty) items.push({ label: 'Filtro', value: 'Sin Caja Chica' });
    }

    return items;
}

function pdfSafeText(value) {
    return String(value ?? '').replace(/≤/g,'<=').replace(/≥/g,'>=').replace(/→/g,'->').replace(/✓/g,'OK').replace(/\uFE0F/g,'').replace(/[\u{1F300}-\u{1FAFF}]/gu,'');
}

async function exportActiveTabPDF() {
    if (!['cycle','spend','supplier'].includes(CRESTA_MODULE)) return;
    const JsPDFCtor = (window.jspdf && window.jspdf.jsPDF) ? window.jspdf.jsPDF : window.jsPDF;
    if (!JsPDFCtor) {
        alert('La librería PDF no está disponible. Recarga la página e intenta de nuevo.');
        return;
    }

    const btn = document.getElementById('btnExportTabPDF');
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span>⏳</span><span>Generando PDF...</span>';

    const wasDark = isDark;

    try {
        if (wasDark) {
            isDark = false;
            applyThemeUI();
            renderDashboard();
            await new Promise(r => setTimeout(r, 450));
        }

        const doc = new JsPDFCtor({
            orientation: 'portrait',
            unit: 'mm',
            format: 'letter',
            compress: true
        });

        const originalText = doc.text.bind(doc);
        const originalSplit = doc.splitTextToSize.bind(doc);
        doc.text = (value,...args) => originalText(Array.isArray(value)?value.map(pdfSafeText):pdfSafeText(value),...args);
        doc.splitTextToSize = (value,...args) => originalSplit(Array.isArray(value)?value.map(pdfSafeText):pdfSafeText(value),...args);
        const pageW = doc.internal.pageSize.getWidth();
        const pageH = doc.internal.pageSize.getHeight();
        const margin = 10;
        const contentW = pageW - margin * 2;
        let y = margin;

        const ensureSpace = (neededH) => {
            if (y + neededH > pageH - margin) {
                doc.addPage();
                y = margin;
            }
        };

        let reportTitle = 'Informe Ejecutivo · Ciclo Operativo de Compras (SLA)';
        let filePrefix = 'ciclo_operativo';
        let kpiCards = [];
        let chartBlocks = [];

        if (mainTab === 'spend') { await prepareProductSpendFilter(); await renderSpendView(); await productComparisonRender; }
        const productMode = mainTab === 'spend' && document.getElementById('filterProduct')?.value !== 'ALL';
        if (mainTab === 'cycle') {
            reportTitle = 'Informe Ejecutivo · Ciclo Operativo de Compras (SLA)';
            filePrefix = 'ciclo_operativo';
            kpiCards = [
                {
                    title: 'SOLICITUDES VÁLIDAS',
                    val: document.getElementById('kpi1Value').textContent.trim(),
                    badge: document.getElementById('kpi1Badge').textContent.trim(),
                    sub: document.getElementById('kpi1Sub').textContent.trim(),
                    color: [27, 42, 74]
                },
                {
                    title: 'GESTIÓN COMPRADOR',
                    val: `${document.getElementById('kpiTimeValue').textContent.trim()} días`,
                    badge: document.getElementById('kpiTimeBadge').textContent.trim(),
                    sub: document.getElementById('kpiTimeSub').textContent.trim(),
                    color: [38, 64, 115]
                },
                {
                    title: 'SLA COMPRADOR ≤14D',
                    val: document.getElementById('kpi2Value').textContent.trim(),
                    badge: document.getElementById('kpi2Badge').textContent.trim(),
                    sub: document.getElementById('kpi2Sub').textContent.trim(),
                    color: [21, 128, 61]
                },
                {
                    title: 'EN SAP ≤14 DÍAS',
                    val: document.getElementById('kpi3Value').textContent.trim(),
                    badge: document.getElementById('kpi3Badge').textContent.trim(),
                    sub: document.getElementById('kpi3Sub').textContent.trim(),
                    color: [38, 64, 115]
                },
                {
                    title: 'REZAGO SIN SAP',
                    val: document.getElementById('kpi4Value').textContent.trim(),
                    badge: document.getElementById('kpi4Badge').textContent.trim(),
                    sub: document.getElementById('kpi4Sub').textContent.trim(),
                    color: [200, 16, 46]
                }
            ];

            const qTitleEl = document.getElementById('chartQuincenasTitle');
            const qSubEl   = document.getElementById('chartQuincenasSub');

            chartBlocks = [
                {
                    instance: charts.quincenas,
                    title: qTitleEl ? qTitleEl.textContent.trim() : '% Solicitudes en SAP dentro de plazo (por Quincena)',
                    sub: qSubEl ? qSubEl.textContent.trim() : 'Evaluado sobre solicitudes que cumplieron ventana de 7, 14 o 30 días',
                    cols: 1,
                    heightMm: 62
                },
                {
                    instance: charts.ciclo,
                    title: 'Desglose del Ciclo Promedio a SAP (Días)',
                    sub: 'Aprobación Solicitud vs. Gestión Comprador vs. Envío SAP',
                    cols: 2,
                    heightMm: 58
                },
                {
                    instance: charts.rezago,
                    title: 'Rezago Abierto Sin SAP por Mes de Origen',
                    sub: 'Solicitudes aprobadas pendientes de sincronizar en SAP',
                    cols: 2,
                    heightMm: 58
                },
                {
                    instance: charts.compradores,
                    title: 'Desempeño por Comprador (% OC en Odoo ≤14 días)',
                    sub: 'Incluye solicitudes, líneas atendidas y SKUs individuales (Meta 70%)',
                    cols: 1,
                    heightMm: 64
                },
                {
                    instance: charts.buyerWorkload,
                    title: 'Carga Operativa por Comprador: Líneas y SKUs Atendidos',
                    sub: `${document.getElementById('badgeTotalLineasComp').textContent} · ${document.getElementById('badgeTotalSkusComp').textContent}`,
                    cols: 1,
                    heightMm: 64
                },
                {
                    instance: charts.aprobSol,
                    title: 'Ranking Aprobadores de Solicitud (Días Promedio)',
                    sub: 'Creación Solicitud → Aprobación',
                    cols: 2,
                    heightMm: 62
                },
                {
                    instance: charts.aprobOc,
                    title: 'Ranking Aprobadores de OC Odoo (Días Promedio)',
                    sub: 'Creación OC → Aprobación OC (Autorizador 1)',
                    cols: 2,
                    heightMm: 62
                },
                {
                    instance: charts.aprobReject,
                    title: 'Rechazo de solicitudes por autorizador (%)',
                    sub: 'Rechazadas / decisiones · mínimo 5',
                    cols: 2,
                    heightMm: 76
                },
                {
                    instance: charts.ocReject,
                    title: 'Rechazo de OC por autorizador (%)',
                    sub: 'Canceladas / decisiones · autorizadores 1 y 2',
                    cols: 2,
                    heightMm: 76
                },
                {
                    instance: charts.compTrend,
                    title: document.getElementById('chartCompTrendTitle').textContent.trim(),
                    sub: 'Días promedio de respuesta por comprador',
                    cols: 1,
                    heightMm: 64
                },
                {
                    instance: charts.topSolReqs,
                    title: 'Top 10 Solicitantes Internos (Requisiciones)',
                    sub: 'Usuarios con mayor demanda de compra',
                    cols: 1,
                    heightMm: 62
                }
            ];
        } else if (mainTab === 'spend') {
            reportTitle = `Informe Ejecutivo · Gestión de Gasto y Productos (${activeCurrency})`;
            filePrefix = `gasto_productos_${activeCurrency}`;
            kpiCards = [
                {
                    title: 'GASTO COMPROMETIDO',
                    val: document.getElementById('spKpi1Value').textContent.trim(),
                    badge: document.getElementById('spKpi1Badge').textContent.trim(),
                    sub: document.getElementById('spKpi1Sub').textContent.trim(),
                    color: [27, 42, 74]
                },
                {
                    title: 'TICKET PROMEDIO OC',
                    val: document.getElementById('spKpi2Value').textContent.trim(),
                    badge: document.getElementById('spKpi2Badge').textContent.trim(),
                    sub: document.getElementById('spKpi2Sub').textContent.trim(),
                    color: [38, 64, 115]
                },
                {
                    title: 'PROVEEDORES ACTIVOS',
                    val: document.getElementById('spKpi3Value').textContent.trim(),
                    badge: document.getElementById('spKpi3Badge').textContent.trim(),
                    sub: document.getElementById('spKpi3Sub').textContent.trim(),
                    color: [21, 128, 61]
                },
                {
                    title: 'COTIZACIONES (RFQ)',
                    val: document.getElementById('spKpi4Value').textContent.trim(),
                    badge: document.getElementById('spKpi4Badge').textContent.trim(),
                    sub: document.getElementById('spKpi4Sub').textContent.trim(),
                    color: [217, 119, 6]
                },
                {
                    title: 'INTEGRACIÓN SAP',
                    val: document.getElementById('spKpi5Value').textContent.trim(),
                    badge: document.getElementById('spKpi5Badge').textContent.trim(),
                    sub: document.getElementById('spKpi5Sub').textContent.trim(),
                    color: [200, 16, 46]
                }
            ];

            chartBlocks = [
                {
                    instance: charts.spendTrend,
                    title: document.getElementById('spChartTrendTitle').textContent.trim(),
                    sub: 'Monto total comprometido vs. cantidad de órdenes emitidas',
                    cols: 1,
                    heightMm: 62
                },
                {
                    instance: charts.spendSoc,
                    title: 'Participación del Gasto por Sociedad',
                    sub: 'Distribución porcentual por empresa del grupo',
                    cols: 2,
                    heightMm: 62
                },
                {
                    instance: charts.topCompMonto,
                    title: 'Top Compradores por Monto Gestionado',
                    sub: 'Capital adjudicado en OCs firmes',
                    cols: 2,
                    heightMm: 62
                },
                {
                    instance: charts.topProvMonto,
                    title: 'Top 10 Proveedores por Monto Comprado',
                    sub: document.getElementById('badgeParetoInfo').textContent.trim(),
                    cols: 1,
                    heightMm: 64
                },
                {
                    instance: charts.topSolMonto,
                    title: 'Top 10 Solicitantes Internos por Monto',
                    sub: 'Áreas internas que originan el mayor gasto',
                    cols: 2,
                    heightMm: 62
                },
                {
                    instance: charts.topProvFreq,
                    title: 'Top 10 Proveedores por Frecuencia (OCs)',
                    sub: 'Proveedores de mayor recurrencia operativa',
                    cols: 2,
                    heightMm: 62
                },
                {
                    instance: charts.topProdsMonto,
                    title: 'Top 10 Productos por Monto Comprado',
                    sub: 'Insumos y servicios principales en OCs firmes',
                    cols: 1,
                    heightMm: 64
                },
                {
                    instance: charts.prodPriceTrend,
                    title: document.getElementById('prodTrendChartTitle').textContent.trim(),
                    sub: 'Evolución mensual de precio unitario promedio',
                    cols: 1,
                    heightMm: 60
                }
            ];
            if(productMode){
                chartBlocks=chartBlocks.slice(0,6);
                for(const [i,g] of productComparisonData.groups.entries()){
                    chartBlocks.push({instance:productComparisonCharts[i*2],title:'Precio neto por proveedor · '+g.uom,sub:'Menor '+formatMoney(g.min)+' / Mayor '+formatMoney(g.max)+' / Brecha '+(g.gap===null?'N/D':g.gap.toFixed(2)+'%'),cols:1,heightMm:80});
                    chartBlocks.push({instance:productComparisonCharts[i*2+1],title:'Evolución mensual · '+g.uom,sub:'Precio neto ponderado',cols:1,heightMm:65});
                }
            }
        } else {
            const provName = document.getElementById('sup360Selector').value;
            reportTitle = provName === 'ALL'
                ? `Portal 360° Proveedores · Consolidado (${activeCurrency})`
                : `Portal 360° Proveedor · ${provName} (${activeCurrency})`;
            filePrefix = `portal360_proveedor_${activeCurrency}`;

            kpiCards = [
                {
                    title: 'COMPRAS FIRMES',
                    val: document.getElementById('s360Kpi1Val').textContent.trim(),
                    badge: document.getElementById('s360Kpi1Badge').textContent.trim(),
                    sub: document.getElementById('s360Kpi1Sub').textContent.trim(),
                    color: [27, 42, 74]
                },
                {
                    title: 'TICKET PROMEDIO OC',
                    val: document.getElementById('s360Kpi2Val').textContent.trim(),
                    badge: document.getElementById('s360Kpi2Badge').textContent.trim(),
                    sub: document.getElementById('s360Kpi2Sub').textContent.trim(),
                    color: [38, 64, 115]
                },
                {
                    title: 'ARTÍCULOS DISTINTOS',
                    val: document.getElementById('s360Kpi3Val').textContent.trim(),
                    badge: document.getElementById('s360Kpi3Badge').textContent.trim(),
                    sub: 'Productos distintos comprados',
                    color: [21, 128, 61]
                },
                {
                    title: 'ÚLTIMA COMPRA',
                    val: document.getElementById('s360Kpi4Val').textContent.trim(),
                    badge: document.getElementById('s360Kpi4Badge').textContent.trim(),
                    sub: document.getElementById('s360Kpi4Sub').textContent.trim(),
                    color: [27, 42, 74]
                },
                {
                    title: 'SINCRONIZADO SAP',
                    val: document.getElementById('s360Kpi5Val').textContent.trim(),
                    badge: document.getElementById('s360Kpi5Badge').textContent.trim(),
                    sub: document.getElementById('s360Kpi5Sub').textContent.trim(),
                    color: [200, 16, 46]
                }
            ];

            chartBlocks = [
                {
                    instance: charts.sup360Trend,
                    title: 'Tendencia Mensual de Compras al Proveedor',
                    sub: 'Monto adjudicado y cantidad de órdenes por mes',
                    cols: 1,
                    heightMm: 64
                },
                {
                    instance: charts.sup360Products,
                    title: '¿Qué le Compramos? · Top 10 Productos / Servicios',
                    sub: 'Distribución del gasto por artículo comprado al proveedor',
                    cols: 1,
                    heightMm: 66
                }
            ];
        }

        doc.setFillColor(27, 42, 74);
        doc.roundedRect(margin, y, contentW, 20, 2, 2, 'F');

        doc.setTextColor(255, 255, 255);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(8);
        doc.text('GRUPO CRESTA · SUPPLY CHAIN MANAGEMENT', margin + 4, y + 6);

        doc.setFontSize(12);
        doc.text(doc.splitTextToSize(reportTitle, contentW - 55)[0], margin + 4, y + 13.5);

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(8);
        doc.text(`Corte: ${RAW_DATA.cutoff_date}`, pageW - margin - 4, y + 7, { align: 'right' });
        doc.text(`Generado: ${new Date().toLocaleDateString('es-GT')}`, pageW - margin - 4, y + 13.5, { align: 'right' });

        y += 23;

        const filterText = getActiveFiltersSummaryList().map(f => `${f.label}: ${f.value}`).join('   |   ');
        doc.setFillColor(241, 245, 249);
        doc.setDrawColor(203, 213, 225);
        const filterLines = doc.splitTextToSize(filterText, contentW - 6);
        const filterBoxH = Math.max(8, filterLines.length * 4.2 + 3.5);
        doc.roundedRect(margin, y, contentW, filterBoxH, 1.5, 1.5, 'FD');

        doc.setTextColor(30, 41, 59);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(7.5);
        doc.text(filterLines, margin + 3, y + 5);
        y += filterBoxH + 5;

        const gapKpi = 2.5;
        const cardW = (contentW - gapKpi * 4) / 5;
        const cardH = 22;
        ensureSpace(cardH + 4);

        kpiCards.forEach((c, idx) => {
            const cx = margin + idx * (cardW + gapKpi);
            doc.setFillColor(255, 255, 255);
            doc.setDrawColor(203, 213, 225);
            doc.roundedRect(cx, y, cardW, cardH, 1.5, 1.5, 'FD');

            doc.setFillColor(c.color[0], c.color[1], c.color[2]);
            doc.rect(cx, y, cardW, 1.4, 'F');

            doc.setTextColor(100, 116, 139);
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(6);
            doc.text(doc.splitTextToSize(c.title, cardW - 4)[0], cx + 2.2, y + 5.2);

            doc.setTextColor(c.color[0], c.color[1], c.color[2]);
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(10.5);
            while (doc.getTextWidth(pdfSafeText(c.val)) > cardW - 4 && doc.getFontSize() > 5) doc.setFontSize(doc.getFontSize()-0.5);
            doc.text(c.val, cx + 2.2, y + 11.8);

            doc.setTextColor(71, 85, 105);
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(5.8);
            doc.text(doc.splitTextToSize(c.badge, cardW - 4)[0], cx + 2.2, y + 16.2);

            doc.setTextColor(100, 116, 139);
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(5.4);
            doc.text(doc.splitTextToSize(c.sub, cardW - 4)[0], cx + 2.2, y + 19.8);
        });

        y += cardH + 6;

        let i = 0;
        while (i < chartBlocks.length) {
            const b1 = chartBlocks[i];

            if (b1.cols === 2 && i + 1 < chartBlocks.length && chartBlocks[i + 1].cols === 2) {
                const b2 = chartBlocks[i + 1];
                const rowH = Math.max(b1.heightMm, b2.heightMm) + 12;
                ensureSpace(rowH);

                const colW = (contentW - 4) / 2;
                await drawSingleChartCard(doc, b1, margin, y, colW, b1.heightMm);
                await drawSingleChartCard(doc, b2, margin + colW + 4, y, colW, b2.heightMm);

                y += rowH + 4;
                i += 2;
            } else {
                const rowH = b1.heightMm + 12;
                ensureSpace(rowH);

                await drawSingleChartCard(doc, b1, margin, y, contentW, b1.heightMm);
                y += rowH + 4;
                i += 1;
            }
        }

        if (mainTab === 'cycle') {
            drawDomTableInPdf(doc, '#monthlyTableHead', '#monthlyTableBody', document.getElementById('monthlyTableTitle').textContent.trim(), margin, contentW, pageH, () => y, (newY) => { y = newY; });
        } else if (mainTab === 'spend') {
            drawDomTableInPdf(doc, '#viewSpendSection table:last-of-type thead', '#topSuppliersTableBody', 'Ranking Detallado de Proveedores (Top 15 del Periodo)', margin, contentW, pageH, () => y, (newY) => { y = newY; });
        } else {
            drawDomTableInPdf(doc, '#viewSupplierSection table:first-of-type thead', '#sup360ProductsTableBody', 'Detalle de Productos y Precios Comprados al Proveedor', margin, contentW, pageH, () => y, (newY) => { y = newY; });
        }

        if (mainTab === 'spend' && !productMode) {
            ensureSpace(20);
            doc.setFontSize(9); doc.setTextColor(27,42,74);
            doc.text('Artículo seleccionado: '+(document.getElementById('selectProductTrack')?.selectedOptions[0]?.textContent || ''),margin,y+4,{maxWidth:contentW});
            y+=10;
            doc.setFontSize(7);
            const metrics=[['Gasto','prodKpiSpend'],['Cantidad','prodKpiQty'],['Precio promedio','prodKpiAvgPu'],['Rango','prodKpiRange']];
            doc.text(metrics.map(([label,id])=>label+': '+(document.getElementById(id)?.textContent || '')).join(' | '),margin,y,{maxWidth:contentW});
            y+=10;
        }
        if(productMode){
            for(const [i,g] of productComparisonData.groups.entries())drawDomTableInPdf(doc,'thead','#productComparisonBody'+i,'Comparativo neto · '+g.uom,margin,contentW,pageH,()=>y,v=>{y=v;});
        }
        const extraTables = {
            cycle: [['#buyerWorkloadTableBody','Carga operativa por comprador'],['#compareQTableBody','Comparación trimestral']],
            spend: [['#spendCompareQBody','Comparación trimestral']],
            supplier: [['#sup360OcsTableBody','Historial de órdenes de compra'],['#sup360CompareQBody','Comparación trimestral']]
        };
        for (const [selector,title] of extraTables[mainTab] || []) {
            drawDomTableInPdf(doc, 'thead', selector, title, margin, contentW, pageH, () => y, v => { y=v; });
        }
        const totalPages = doc.internal.getNumberOfPages();
        for (let p = 1; p <= totalPages; p++) {
            doc.setPage(p);
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(7);
            doc.setTextColor(148, 163, 184);
            doc.text('Grupo Cresta · Supply Chain · Documento Confidencial', margin, pageH - 4);
            doc.text(`Página ${p} de ${totalPages}`, pageW - margin, pageH - 4, { align: 'right' });
        }

        doc.save(`${filePrefix}_cresta_${RAW_DATA.cutoff_date}.pdf`);
    } catch (err) {
        alert('Error generando el PDF: ' + err.message);
    } finally {
        if (wasDark) {
            isDark = true;
            applyThemeUI();
            renderDashboard();
        }
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    }
}

async function drawSingleChartCard(doc, block, x, y, width, imgHeight) {
    const totalCardH = imgHeight + 12;
    doc.setFillColor(255, 255, 255);
    doc.setDrawColor(226, 232, 240);
    doc.roundedRect(x, y, width, totalCardH, 2, 2, 'FD');

    doc.setTextColor(27, 42, 74);
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(8.5);
    doc.text(doc.splitTextToSize(block.title, width - 6)[0], x + 3, y + 5.2);

    doc.setTextColor(100, 116, 139);
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(6.8);
    doc.text(doc.splitTextToSize(block.sub || '', width - 6)[0], x + 3, y + 9.2);

    if (block.instance && typeof block.instance.dataURI === 'function') {
        try {
            const uriRes = await block.instance.dataURI({ scale: 1.5 });
            if (uriRes && uriRes.imgURI) {
                const size = doc.getImageProperties(uriRes.imgURI);
                const ratio = Math.min((width-4)/size.width, imgHeight/size.height);
                const w=size.width*ratio, h=size.height*ratio;
                doc.addImage(uriRes.imgURI, 'PNG', x+(width-w)/2, y+10.5+(imgHeight-h)/2, w,h,undefined,'FAST');
            }
        } catch (e) {
            doc.setTextColor(148, 163, 184);
            doc.text('(Gráfica sin datos en este filtro)', x + 4, y + 25);
        }
    }
}

function drawDomTableInPdf(doc, headSelector, bodySelector, tableTitle, margin, contentW, pageH, getY, setY) {
    const bodyEl = document.querySelector(bodySelector);
    const headEl = bodyEl?.closest('table')?.querySelector('thead') || document.querySelector(headSelector);
    if (bodyEl?.closest('.hidden')) return;
    if (!headEl || !bodyEl) return;

    const headers = [...headEl.querySelectorAll('th')].map(th => th.textContent.trim());
    const rows = [...bodyEl.querySelectorAll('tr')]
        .map(tr => [...tr.querySelectorAll('td')].map(td => td.textContent.trim()))
        .filter(r => r.length === headers.length);

    if (!headers.length || !rows.length) return;

    let y = getY();
    if (y + 28 > pageH - margin) {
        doc.addPage();
        y = margin;
    }

    doc.setTextColor(27, 42, 74);
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9.5);
    doc.text(tableTitle, margin, y + 4);
    y += 7;

    const colCount = headers.length;
    const firstColW = Math.min(62, contentW * 0.34);
    const otherColW = (contentW - firstColW) / Math.max(1, colCount - 1);

    const widths = headers.map((_,i)=>i===0?firstColW:otherColW);
    const clean = v => String(v ?? '').replace(/≤/g,'<=').replace(/≥/g,'>=').replace(/→/g,'->').replace(/\uFE0F/g,'');
    const drawRow = (cells, currY, header, striped) => {
        doc.setFont('helvetica', header?'bold':'normal');
        doc.setFontSize(6.5);
        const lines = cells.map((v,i)=>doc.splitTextToSize(clean(v), widths[i]-3));
        const h=Math.max(6.5,Math.max(...lines.map(v=>v.length))*3.1+3);
        if (!header && currY+h>pageH-margin-4) {
            doc.addPage();
            currY=drawRow(headers,margin,true,false);
            doc.setFont('helvetica','normal');
            doc.setFontSize(6.5);
        }
        if(header || striped){doc.setFillColor(...(header?[27,42,74]:[248,250,252]));doc.rect(margin,currY,contentW,h,'F');}
        doc.setTextColor(...(header?[255,255,255]:[30,41,59]));
        let x=margin;
        lines.forEach((v,i)=>{doc.text(v,x+1.5,currY+3.5,{lineHeightFactor:1.35});x+=widths[i];});
        doc.setDrawColor(226,232,240);
        doc.line(margin,currY+h,margin+contentW,currY+h);
        return currY+h;
    };
    y=drawRow(headers,y,true,false);
    rows.forEach((row,i)=>{y=drawRow(row,y,false,i%2===1);});

    setY(y + 4);
}
