function switchConfigTab(tab) {
    const tabs = ['users', 'dates', 'statuses', 'authorization', 'intercompany'];
    const activeBtnCls   = 'px-3 py-1.5 rounded-lg text-xs font-bold transition bg-white text-cresta-navy';
    const inactiveBtnCls = 'px-3 py-1.5 rounded-lg text-xs font-bold transition bg-white/10 text-slate-200 hover:bg-white/20';

    const btnMap   = { users: 'cfgTabBtnUsers', dates: 'cfgTabBtnDates', statuses: 'cfgTabBtnStatuses', authorization: 'cfgTabBtnAuthorization', intercompany: 'cfgTabBtnIntercompany' };
    const panelMap = { users: 'cfgPanelUsers', dates: 'cfgPanelDates', statuses: 'cfgPanelStatuses', authorization: 'cfgPanelAuthorization', intercompany: 'cfgPanelIntercompany' };

    tabs.forEach(t => {
        const isTarget = (t === tab);
        const btn = document.getElementById(btnMap[t]);
        const pnl = document.getElementById(panelMap[t]);
        if (btn) btn.className = isTarget ? activeBtnCls : inactiveBtnCls;
        if (pnl) pnl.classList.toggle('hidden', !isTarget);
    });
}
function openAdminUsersModal() {
    document.getElementById('adminUsersModal').classList.remove('hidden');
}
function closeAdminUsersModal() {
    document.getElementById('adminUsersModal').classList.add('hidden');
}
function toggleBuyerCheckboxesBox() {
    const role = document.getElementById('ua_role').value;
    const box  = document.getElementById('ua_buyers_wrapper');
    document.querySelectorAll('.ua-module-chk').forEach(c => c.disabled = role === 'manager');
    if (role === 'manager') {
        box.classList.add('opacity-40', 'pointer-events-none');
    } else {
        box.classList.remove('opacity-40', 'pointer-events-none');
    }
}
function updateSelectedBuyersCounter() {
    const chks = document.querySelectorAll('.ua-buyer-chk:checked');
    document.getElementById('ua_selected_count').textContent = `${chks.length} seleccionado(s)`;
}
function resetUserAdminForm() {
    document.getElementById('ua_mode').value = 'create';
    document.getElementById('ua_form_title').textContent = 'Nuevo Usuario';
    const uInput = document.getElementById('ua_username');
    uInput.value = '';
    uInput.readOnly = false;
    uInput.classList.remove('bg-slate-100', 'dark:bg-gray-800');
    document.getElementById('ua_display_name').value = '';
    document.getElementById('ua_role').value = 'buyer';
    document.getElementById('ua_password').value = '';
    document.getElementById('ua_pass_hint').textContent = '(mín. 6 car.)';
    document.getElementById('ua_active').checked = true;
    document.querySelectorAll('.ua-module-chk').forEach(c => c.checked = false);
    document.querySelectorAll('.ua-buyer-chk').forEach(c => c.checked = false);
    toggleBuyerCheckboxesBox();
    updateSelectedBuyersCounter();
}
function editAdminUser(userObj) {
    document.getElementById('ua_mode').value = 'edit';
    document.getElementById('ua_form_title').textContent = `Editando: @${userObj.username}`;
    const uInput = document.getElementById('ua_username');
    uInput.value = userObj.username;
    uInput.readOnly = true;
    uInput.classList.add('bg-slate-100', 'dark:bg-gray-800');
    document.getElementById('ua_display_name').value = userObj.display_name || '';
    document.getElementById('ua_role').value = userObj.role || 'buyer';
    document.getElementById('ua_password').value = '';
    document.getElementById('ua_pass_hint').textContent = '(dejar vacío para no cambiar)';
    document.getElementById('ua_active').checked = !!userObj.active;

    document.querySelectorAll('.ua-module-chk').forEach(c => c.checked = (userObj.modules || []).includes(c.value));
    const assignedSet = new Set(userObj.odoo_buyers || []);
    document.querySelectorAll('.ua-buyer-chk').forEach(c => {
        c.checked = assignedSet.has(c.value);
    });
    toggleBuyerCheckboxesBox();
    updateSelectedBuyersCounter();
}

(function initIntercompany(){
    const form = document.getElementById('intercompanyForm');
    if (!form) return;
    const checks = Array.from(form.querySelectorAll('.intercompany-check'));
    const normalize = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
    const excluded = () => checks.filter(c=>!c.checked).map(c=>c.value);
    const update = () => {
        const n = excluded().length;
        document.getElementById('intercompanyCount').textContent = checks.length + ' detectados · ' + (checks.length-n) + ' incluidos · ' + n + ' excluidos';
    };
    form.addEventListener('change',update);
    document.getElementById('intercompanySearch').addEventListener('input', e=>{
        const q=normalize(e.target.value.trim());
        checks.forEach(c=>c.closest('.intercompany-row').classList.toggle('hidden',!normalize(c.value).includes(q)));
    });
    form.addEventListener('submit',()=>{document.getElementById('intercompanyJson').value=JSON.stringify(excluded());});
    update();
})();
