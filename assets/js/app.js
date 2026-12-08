/* =========================================================================
 * NÚCLEO GLOBAL · ESTADO, UTILIDADES, FILTROS Y NAVEGACIÓN (app.js)
 * ========================================================================= */

let mainTab = CRESTA_MODULE === 'config' ? 'cycle' : CRESTA_MODULE; // 'cycle' | 'spend' | 'supplier'
let periodMode = 'month'; // 'month' | 'quarter' | 'compare_q' | 'ytd'
let activeCurrency = 'GTQ'; // 'GTQ' | 'USD'
let charts = {};
let isDark = false;
let currentTop5ProvidersSet = new Set();
let activeDocDetail = null;

// Caché bajo demanda de líneas de OCs firmes (Odoo API)
let firmLinesCache = null;
let firmLinesPromise = null;
let cachedSup360Products = [];
let cachedSup360Ocs = [];

if (window.location.search.includes('sync=1')) {
    const url = new URL(window.location.href);
    url.searchParams.delete('sync');
    window.history.replaceState({}, document.title, url);
}

const MONTH_NAMES = {
    '01': 'Ene', '02': 'Feb', '03': 'Mar', '04': 'Abr',
    '05': 'May', '06': 'Jun', '07': 'Jul', '08': 'Ago',
    '09': 'Sep', '10': 'Oct', '11': 'Nov', '12': 'Dic'
};

const QUARTER_DEFS = [
    { id: 'Q1', label: 'Q1 (Ene–Mar)', short: 'Q1', months: ['01', '02', '03'] },
    { id: 'Q2', label: 'Q2 (Abr–Jun)', short: 'Q2', months: ['04', '05', '06'] },
    { id: 'Q3', label: 'Q3 (Jul–Sep)', short: 'Q3', months: ['07', '08', '09'] },
    { id: 'Q4', label: 'Q4 (Oct–Dic)', short: 'Q4', months: ['10', '11', '12'] }
];

// =========================================================================
// CARGA BAJO DEMANDA DE LÍNEAS DE OCs EN FIRME
// =========================================================================
async function ensureFirmLinesLoaded() {
    if (firmLinesCache !== null) return firmLinesCache;
    if (!firmLinesPromise) {
        firmLinesPromise = fetch('?action=firm_lines')
            .then(r => r.json())
            .then(data => {
                firmLinesCache = data.lines || [];
                return firmLinesCache;
            })
            .catch(() => {
                firmLinesCache = [];
                return firmLinesCache;
            });
    }
    return firmLinesPromise;
}

// =========================================================================
// UTILIDADES DE FORMATEO Y ESTADÍSTICA
// =========================================================================
function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function getQuarterFromYm(ym) {
    const m = ym.split('-')[1];
    const found = QUARTER_DEFS.find(q => q.months.includes(m));
    return found ? found.id : 'Q1';
}

function formatMoney(val, curr = activeCurrency) {
    if (val === null || val === undefined || isNaN(val)) return curr === 'USD' ? '$ 0.00' : 'Q 0.00';
    const prefix = curr === 'USD' ? '$ ' : 'Q ';
    return prefix + Number(val).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatMoneyCompact(val, curr = activeCurrency) {
    const prefix = curr === 'USD' ? '$' : 'Q';
    if (Math.abs(val) >= 1000000) return `${prefix}${(val / 1000000).toFixed(2)}M`;
    if (Math.abs(val) >= 1000) return `${prefix}${(val / 1000).toFixed(1)}k`;
    return `${prefix}${val.toFixed(0)}`;
}

function formatYm(ym) {
    const [y, m] = ym.split('-');
    return `${MONTH_NAMES[m] || m} ${y}`;
}

function formatMonthOnly(ym) {
    const m = ym.split('-')[1];
    return MONTH_NAMES[m] || m;
}

function formatYearQuarter(yq) {
    const [y, qId] = yq.split('-');
    const qObj = QUARTER_DEFS.find(q => q.id === qId);
    return qObj ? `${qObj.short} ${y} (${qObj.label.split(' ')[1]})` : yq;
}

function formatYearQuarterShort(yq) {
    const [y, qId] = yq.split('-');
    return `${qId} ${y}`;
}

function shortName(fullName) {
    const clean = String(fullName || '').trim().replace(/\s+/g, ' ');
    if (!clean) return '';

    const lower = clean.toLowerCase();
    if (lower === 'sin asignar' || lower === 'sin solicitante') {
        return clean;
    }

    const parts = clean.split(' ');
    if (parts.length <= 2) {
        return clean;
    }

    const particles = new Set(['de', 'del', 'la', 'las', 'los', 'y', 'san', 'santa']);
    if (parts.length === 3) {
        if (particles.has(parts[1].toLowerCase())) {
            return `${parts[0]} ${parts[1]} ${parts[2]}`;
        }
        return `${parts[0]} ${parts[1]}`;
    }

    let surnameIdx = 2;
    if (particles.has(parts[1].toLowerCase()) && parts.length >= 4) {
        surnameIdx = 3;
    }

    if (particles.has(parts[surnameIdx]?.toLowerCase()) && parts[surnameIdx + 1]) {
        return `${parts[0]} ${parts[surnameIdx]} ${parts[surnameIdx + 1]}`;
    }

    return `${parts[0]} ${parts[surnameIdx] || parts[1]}`;
}

function shortSupplier(name) {
    return name.length > 26 ? name.slice(0, 25) + '…' : name;
}

function shortProduct(name) {
    return name.length > 32 ? name.slice(0, 31) + '…' : name;
}

function chartProductLabel(name) {
    const original = String(name ?? '').trim();
    const description = original.replace(/^(?:\[[^\[\]]+\][\s\u200B\uFEFF]*)+/, '').trim();
    return shortProduct(description || original);
}

function median(arr) {
    if (!arr.length) return 0;
    const s = [...arr].sort((a, b) => a - b);
    const mid = Math.floor(s.length / 2);
    return s.length % 2 !== 0 ? s[mid] : (s[mid - 1] + s[mid]) / 2;
}

function avg(arr) {
    if (!arr.length) return 0;
    return arr.reduce((a, b) => a + b, 0) / arr.length;
}

function getChartThemeConfig() {
    return {
        mode: isDark ? 'dark' : 'light',
        labelColor: isDark ? '#9CA3AF' : '#475569',
        gridColor: isDark ? '#374151' : '#E2E8F0'
    };
}

// =========================================================================
// TEMA CLARO / OSCURO Y NAVEGACIÓN DE PESTAÑAS
// =========================================================================
function initTheme() {
    const saved = localStorage.getItem('cresta_dashboard_theme');
    isDark = (saved === 'dark');
    applyThemeUI();
}

function toggleTheme() {
    isDark = !isDark;
    localStorage.setItem('cresta_dashboard_theme', isDark ? 'dark' : 'light');
    applyThemeUI();
    if (['cycle','spend','supplier'].includes(CRESTA_MODULE)) renderDashboard();
}

function applyThemeUI() {
    const htmlEl = document.documentElement;
    const iconEl = document.getElementById('themeIcon');
    const labelEl = document.getElementById('themeLabel');

    if (isDark) {
        htmlEl.classList.add('dark');
        iconEl.textContent = '☀️';
        labelEl.textContent = 'Claro';
    } else {
        htmlEl.classList.remove('dark');
        iconEl.textContent = '🌙';
        labelEl.textContent = 'Oscuro';
    }
    if (['cycle','spend','supplier'].includes(CRESTA_MODULE)) {
        updateMainTabButtons();
        updatePeriodButtons();
        updateCurrencyButtons();
    }
}

function setMainTab(tab) {
    if (tab !== CRESTA_MODULE && CRESTA_MODULE !== 'config') return;
    mainTab = tab;
    updateMainTabButtons();
    renderDashboard();
}

function updateMainTabButtons() {
    const sections = {cycle:'viewCycleSection',spend:'viewSpendSection',supplier:'viewSupplierSection'};
    for (const [module,id] of Object.entries(sections)) {
        document.getElementById(id)?.classList.toggle('hidden', module !== mainTab);
    }
    document.getElementById('spendOnlyFilters')?.classList.toggle('hidden', mainTab === 'cycle');
    document.getElementById('filterProveedor')?.classList.toggle('hidden', mainTab === 'supplier');
}

function setCurrency(curr) {
    activeCurrency = curr;
    updateCurrencyButtons();
    renderDashboard();
}

function updateCurrencyButtons() {
    const btnG = document.getElementById('btnCurrGTQ');
    const btnU = document.getElementById('btnCurrUSD');
    const activeCls = 'px-2.5 py-1 rounded-md font-bold text-white bg-cresta-navy dark:bg-cresta-red transition';
    const inactiveCls = 'px-2.5 py-1 rounded-md font-bold text-slate-600 dark:text-gray-400 hover:text-slate-900 dark:hover:text-white transition';

    btnG.className = activeCurrency === 'GTQ' ? activeCls : inactiveCls;
    btnU.className = activeCurrency === 'USD' ? activeCls : inactiveCls;
}

// Fechas civiles de Guatemala: no convertir a UTC ni truncar al mes.
function validCivilDate(value) {
    if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
    const d = new Date(value + 'T00:00:00Z');
    return Number.isFinite(d.getTime()) && d.toISOString().slice(0,10) === value;
}
function validCustomRange(from, to) {
    return validCivilDate(from) && validCivilDate(to) && from <= to;
}
function customRange() {
    return [document.getElementById('filterDateFrom').value, document.getElementById('filterDateTo').value];
}
function filterCivilRange(records, from, to) {
    if (!validCustomRange(from,to)) return [];
    return records.filter(r => validCivilDate(r.fecha) && r.fecha >= from && r.fecha <= to);
}
function customMonths() {
    const [from,to] = customRange();
    if (!validCustomRange(from,to)) return [];
    return RAW_DATA.filters.meses.filter(m => m >= from.slice(0,7) && m <= to.slice(0,7));
}
function rangeAwareRows(records) {
    return periodMode === 'custom' ? filterByActivePeriod(records) : records;
}
function rangeAwareMonths(months) {
    return periodMode === 'custom' ? customMonths() : months;
}
function applyCustomRange() {
    const [from,to] = customRange();
    const error = document.getElementById('customRangeError');
    if (!validCustomRange(from,to)) {
        error.textContent = 'Indique fechas válidas; Desde no puede superar Hasta.';
        return;
    }
    error.textContent = '';
    renderDashboard();
}
function setPeriodMode(mode) {
    periodMode = mode;
    updatePeriodButtons();
    renderDashboard();
}

function updatePeriodButtons() {
    const btnM = document.getElementById('btnModeMonth');
    const btnQ = document.getElementById('btnModeQuarter');
    const btnCQ = document.getElementById('btnModeCompareQ');
    const btnY = document.getElementById('btnModeYTD');
    const btnR = document.getElementById('btnModeCustom');

    const selYear = document.getElementById('filterYear');
    const selMes = document.getElementById('filterMes');
    const selQ = document.getElementById('filterQuarter');
    const compQBox = document.getElementById('compareQControls');
    const compQSec = document.getElementById('quarterComparisonSection');
    const spendCompQSec = document.getElementById('spendCompareQSection');
    const supCompQSec = document.getElementById('sup360CompareQSection');

    const activeCls = 'px-2.5 py-1 rounded-md font-bold text-white bg-cresta-navy dark:bg-cresta-red transition';
    const inactiveCls = 'px-2.5 py-1 rounded-md font-bold text-slate-600 dark:text-gray-400 hover:text-slate-900 dark:hover:text-white transition';

    btnM.className = periodMode === 'month' ? activeCls : inactiveCls;
    btnQ.className = periodMode === 'quarter' ? activeCls : inactiveCls;
    btnCQ.className = periodMode === 'compare_q' ? activeCls : inactiveCls;
    btnY.className = periodMode === 'ytd' ? activeCls : inactiveCls;
    btnR.className = periodMode === 'custom' ? activeCls : inactiveCls;
    document.getElementById('customRangeControls').classList.toggle('hidden', periodMode !== 'custom');

    selYear.classList.add('hidden');
    selMes.classList.add('hidden');
    selQ.classList.add('hidden');
    compQBox.classList.add('hidden');
    compQSec?.classList.add('hidden');
    spendCompQSec?.classList.add('hidden');
    supCompQSec?.classList.add('hidden');

    if (periodMode === 'custom') {
        return;
    } else if (periodMode === 'compare_q') {
        compQBox.classList.remove('hidden');
        compQSec?.classList.remove('hidden');
        spendCompQSec?.classList.remove('hidden');
        supCompQSec?.classList.remove('hidden');
    } else if (periodMode === 'quarter') {
        selYear.classList.remove('hidden');
        selQ.classList.remove('hidden');
    } else {
        selYear.classList.remove('hidden');
        selMes.classList.remove('hidden');
    }
}

// =========================================================================
// INICIALIZACIÓN Y MOTOR DE FILTRADO GLOBAL
// =========================================================================
function populateYearPeriodOptions(year) {
    const selMes = document.getElementById('filterMes');
    const selQ = document.getElementById('filterQuarter');
    const yearMeses = RAW_DATA.filters.meses.filter(ym => ym.startsWith(`${year}-`));

    selMes.innerHTML = '';
    yearMeses.forEach(ym => {
        const opt = document.createElement('option');
        opt.value = ym;
        opt.textContent = formatYm(ym);
        selMes.appendChild(opt);
    });
    if (yearMeses.length > 0) {
        selMes.value = yearMeses[yearMeses.length - 1];
    }

    const availableQs = new Set(yearMeses.map(getQuarterFromYm));
    selQ.innerHTML = '';
    QUARTER_DEFS.forEach(q => {
        if (availableQs.has(q.id)) {
            const opt = document.createElement('option');
            opt.value = q.id;
            opt.textContent = `${q.label} ${year}`;
            selQ.appendChild(opt);
        }
    });
    if (selQ.options.length > 0) {
        selQ.value = selQ.options[selQ.options.length - 1].value;
    }
}

function populateAllCompareQuarters() {
    const selCQ1 = document.getElementById('filterCompareQ1');
    const selCQ2 = document.getElementById('filterCompareQ2');

    const yqSet = new Set(RAW_DATA.filters.meses.map(ym => `${ym.split('-')[0]}-${getQuarterFromYm(ym)}`));
    const allYQs = [...yqSet].sort();

    selCQ1.innerHTML = '';
    selCQ2.innerHTML = '';

    allYQs.forEach(yq => {
        const o1 = document.createElement('option');
        o1.value = yq;
        o1.textContent = formatYearQuarter(yq);
        selCQ1.appendChild(o1);

        const o2 = document.createElement('option');
        o2.value = yq;
        o2.textContent = formatYearQuarter(yq);
        selCQ2.appendChild(o2);
    });

    if (allYQs.length >= 2) {
        selCQ1.value = allYQs[allYQs.length - 1];
        selCQ2.value = allYQs[allYQs.length - 2];
    } else if (allYQs.length === 1) {
        selCQ1.value = allYQs[0];
        selCQ2.value = allYQs[0];
    }
}

function initFilters() {
    const selYear = document.getElementById('filterYear');
    const selSoc = document.getElementById('filterSociedad');
    const selComp = document.getElementById('filterComprador');
    const selSol = document.getElementById('filterSolicitante');
    const selProv = document.getElementById('filterProveedor');
    const selSup360 = document.getElementById('sup360Selector');

    const years = [...new Set(RAW_DATA.filters.meses.map(ym => ym.split('-')[0]))].sort();
    years.forEach(y => {
        const opt = document.createElement('option');
        opt.value = y;
        opt.textContent = `Año ${y}`;
        selYear.appendChild(opt);
    });
    const latestYear = years.length > 0 ? years[years.length - 1] : String(new Date().getFullYear());
    selYear.value = latestYear;

    populateYearPeriodOptions(latestYear);
    const months = [...RAW_DATA.filters.meses].sort();
    const first = months[0] || latestYear + '-01';
    const last = months.at(-1) || latestYear + '-12';
    document.getElementById('filterDateFrom').value = first + '-01';
    const [y,m] = last.split('-').map(Number);
    document.getElementById('filterDateTo').value = last + '-' + String(new Date(Date.UTC(y,m,0)).getUTCDate()).padStart(2,'0');
    populateAllCompareQuarters();

    RAW_DATA.filters.sociedades.forEach(s => {
        const opt = document.createElement('option');
        opt.value = s;
        opt.textContent = s;
        selSoc.appendChild(opt);
    });

    // Configurar selector de Comprador según rol RBAC (Manager vs Buyer 1 o Multi-Buyer)
    const userCtx = RAW_DATA.user_context || { role: 'manager', allowed_buyers: [] };
    const compsList = RAW_DATA.filters.compradores || [];

    if (userCtx.role === 'buyer') {
        selComp.innerHTML = '';
        if (compsList.length === 1) {
            const opt = document.createElement('option');
            opt.value = compsList[0];
            opt.textContent = `Comprador: ${shortName(compsList[0])}`;
            selComp.appendChild(opt);
            selComp.value = compsList[0];
            selComp.disabled = true;
            selComp.classList.add('opacity-90', 'cursor-not-allowed', 'bg-slate-100', 'dark:bg-gray-800/80');
        } else if (compsList.length > 1) {
            const optAllAssigned = document.createElement('option');
            optAllAssigned.value = 'ALL';
            optAllAssigned.textContent = `Mis Compradores Asignados (${compsList.length})`;
            selComp.appendChild(optAllAssigned);

            compsList.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c;
                opt.textContent = shortName(c);
                selComp.appendChild(opt);
            });
            selComp.value = 'ALL';
        }
    } else {
        compsList.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c;
            opt.textContent = shortName(c);
            selComp.appendChild(opt);
        });
    }

    (RAW_DATA.filters.solicitantes || []).forEach(sol => {
        const opt = document.createElement('option');
        opt.value = sol;
        opt.textContent = shortName(sol);
        selSol.appendChild(opt);
    });

    (RAW_DATA.filters.proveedores || []).forEach(p => {
        const opt = document.createElement('option');
        opt.value = p;
        opt.textContent = p;
        selProv?.appendChild(opt);

        const opt360 = document.createElement('option');
        opt360.value = p;
        opt360.textContent = p;
        selSup360?.appendChild(opt360);
    });
}

function onYearChange() {
    const year = document.getElementById('filterYear').value;
    populateYearPeriodOptions(year);
    renderDashboard();
}

function filterByEntity(records) {
    const soc = document.getElementById('filterSociedad').value;
    const comp = document.getElementById('filterComprador').value;
    const sol = document.getElementById('filterSolicitante').value;
    return records.filter(r => {
        if (soc !== 'ALL' && r.sociedad !== soc) return false;
        if (comp !== 'ALL' && r.comprador !== comp) return false;
        if (sol !== 'ALL' && r.solicitado_por !== sol) return false;
        return true;
    });
}

function filterSpendRecordsBase(records, overrideProv = null) {
    const soc = document.getElementById('filterSociedad').value;
    const comp = document.getElementById('filterComprador').value;
    const sol = document.getElementById('filterSolicitante').value;
    const prov = overrideProv !== null ? overrideProv : document.getElementById('filterProveedor').value;
    const hidePetty = document.getElementById('chkExcludePettyCash').checked;

    return records.filter(r => {
        if (r.divisa !== activeCurrency) return false;
        if (soc !== 'ALL' && r.sociedad !== soc) return false;
        if (comp !== 'ALL' && r.comprador !== comp) return false;
        if (sol !== 'ALL' && r.solicitado_por !== sol) return false;
        if (prov !== 'ALL' && r.proveedor !== prov) return false;
        if (hidePetty && r.is_caja_chica) return false;
        return true;
    });
}

function filterBySociedadOnly(records) {
    const soc = document.getElementById('filterSociedad').value;
    const sol = document.getElementById('filterSolicitante').value;
    return records.filter(r => {
        if (soc !== 'ALL' && r.sociedad !== soc) return false;
        if (sol !== 'ALL' && r.solicitado_por !== sol) return false;
        return true;
    });
}

function filterRecordsByYearQuarter(records, yq) {
    const [year, qId] = yq.split('-');
    const qDef = QUARTER_DEFS.find(q => q.id === qId) || QUARTER_DEFS[0];
    return records.filter(r => r.ym.startsWith(`${year}-`) && qDef.months.includes(r.ym.split('-')[1]));
}

function getMaxYmForYearQuarter(yq) {
    const [year, qId] = yq.split('-');
    const qDef = QUARTER_DEFS.find(q => q.id === qId) || QUARTER_DEFS[0];
    const qMeses = RAW_DATA.filters.meses.filter(ym => ym.startsWith(`${year}-`) && qDef.months.includes(ym.split('-')[1]));
    return qMeses.length ? qMeses[qMeses.length - 1] : `${year}-${qDef.months[2]}`;
}

function getMaxYmForCurrentSelection() {
    if (periodMode === 'custom') return customRange()[1].slice(0,7);
    const year = document.getElementById('filterYear').value;
    if (periodMode === 'compare_q') {
        return getMaxYmForYearQuarter(document.getElementById('filterCompareQ1').value);
    }
    if (periodMode === 'quarter') {
        return getMaxYmForYearQuarter(`${year}-${document.getElementById('filterQuarter').value}`);
    }
    return document.getElementById('filterMes').value;
}

function filterByActivePeriod(records) {
    if (periodMode === 'custom') return filterCivilRange(records, ...customRange());
    const year = document.getElementById('filterYear').value;
    if (periodMode === 'compare_q') {
        return filterRecordsByYearQuarter(records, document.getElementById('filterCompareQ1').value);
    }
    if (periodMode === 'month') {
        const targetYm = document.getElementById('filterMes').value;
        return records.filter(r => r.ym === targetYm);
    }
    if (periodMode === 'quarter') {
        return filterRecordsByYearQuarter(records, `${year}-${document.getElementById('filterQuarter').value}`);
    }
    const targetYm = document.getElementById('filterMes').value;
    return records.filter(r => r.ym.startsWith(`${year}-`) && r.ym <= targetYm);
}

function getActivePeriodLabel() {
    if (periodMode === 'custom') return customRange().join(' a ');
    const year = document.getElementById('filterYear').value;
    if (periodMode === 'compare_q') {
        return `${formatYearQuarterShort(document.getElementById('filterCompareQ1').value)} vs ${formatYearQuarterShort(document.getElementById('filterCompareQ2').value)}`;
    }
    if (periodMode === 'quarter') {
        return `${document.getElementById('filterQuarter').value} ${year}`;
    }
    if (periodMode === 'ytd') {
        return `YTD ${year} (hasta ${formatYm(document.getElementById('filterMes').value)})`;
    }
    return formatYm(document.getElementById('filterMes').value);
}

// =========================================================================
// ENRUTADOR PRINCIPAL DEL DASHBOARD
// =========================================================================
function renderDashboard() {
    if (typeof syncSearchableFilters === 'function') syncSearchableFilters();
    if (!['cycle','spend','supplier'].includes(CRESTA_MODULE)) return;
    if (periodMode === 'custom' && !validCustomRange(...customRange())) return;
    saveModuleFilters();
    if (mainTab === 'cycle') {
        renderCycleView();
    } else if (mainTab === 'spend') {
        renderSpendView();
    } else {
        renderSupplier360View();
    }
}

const MODULE_FILTER_IDS = ['filterDateFrom','filterDateTo','filterYear','filterMes','filterQuarter','filterCompareQ1','filterCompareQ2','filterSociedad','filterComprador','filterSolicitante','filterProveedor','sup360Selector','chkExcludePettyCash'];
function moduleFilterKey() {
    return 'cresta.filters.' + JSON.stringify([RAW_DATA.user_context?.username || '', CRESTA_MODULE]);
}
function saveModuleFilters() {
    try {
        const values = {};
        for (const id of MODULE_FILTER_IDS) {
            const el = document.getElementById(id);
            if (el) values[id] = el.type === 'checkbox' ? el.checked : el.value;
        }
        sessionStorage.setItem(moduleFilterKey(), JSON.stringify({values,periodMode,activeCurrency}));
    } catch (_) {}
}
function restoreModuleFilters() {
    try {
        const state = JSON.parse(sessionStorage.getItem(moduleFilterKey()) || '{}');
        const values = state.values || {};
        const restore = id => {
            const el = document.getElementById(id);
            if (!el || !Object.hasOwn(values,id) || el.disabled) return;
            if (el.type === 'checkbox') el.checked = values[id] === true;
            else if (el.type === 'date' && validCivilDate(values[id])) el.value = values[id];
            else if (el.options && Array.from(el.options).some(o => o.value === values[id])) el.value = values[id];
        };
        restore('filterYear');
        populateYearPeriodOptions(document.getElementById('filterYear').value);
        MODULE_FILTER_IDS.filter(id => id !== 'filterYear').forEach(restore);
        if (['month','quarter','compare_q','ytd','custom'].includes(state.periodMode) && (state.periodMode !== 'custom' || validCustomRange(...customRange()))) periodMode = state.periodMode;
        if (['GTQ','USD'].includes(state.activeCurrency)) activeCurrency = state.activeCurrency;
    } catch (_) {}
    if (CRESTA_MODULE === 'supplier') {
        const url = new URL(location.href);
        const provider = url.searchParams.get('provider');
        const el = document.getElementById('sup360Selector');
        if (provider && el && Array.from(el.options).some(o => o.value === provider)) {
            el.value = provider;
            url.searchParams.delete('provider');
            history.replaceState(history.state, '', url);
        }
    }
}
