'use strict';
const byId = id => document.getElementById(id);
const editor = byId('editor'), confirmation = byId('confirm'), form = byId('userForm');
const token = document.querySelector('header form input[type=hidden]');
let page = 1, sort = 'id', dir = 'desc', current, catalog, revision = 0, selection = 0, debounce;

async function api(url, body) {
    if (body) body.set(token.name, token.value);
    const response = await fetch(url, {
        method: body ? 'POST' : 'GET', body, cache: 'no-store',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    });
    if (response.redirected || [401,419].includes(response.status)) {
        location.assign('/login');
        throw Error('Sign in again.');
    }
    const data = await response.json().catch(() => null);
    if (response.status === 403) throw Error('You do not have permission for this action.');
    if (response.status === 404) throw Error('This user no longer exists. Refresh the list.');
    if (!response.ok || !data) {
        if (data?.errors) throw Error(Object.values(data.errors).flat().join(' '));
        throw Error(response.status === 422 && data?.message || 'Request failed. Please try again.');
    }
    return data;
}
function options(select, items, placeholder, selected = '') {
    select.replaceChildren(new Option(placeholder, ''), ...items.map(item => new Option(item.name, item.id)));
    select.value = selected;
    if (select.selectedIndex < 0) select.selectedIndex = 0;
}
function notice(message, error = false) {
    byId('notice').textContent = message;
    byId('notice').className = error ? 'error' : '';
}
function action(cell, label, click) {
    const button = document.createElement('button');
    button.textContent = label;
    button.onclick = click;
    if (label === 'Delete') button.className = 'danger';
    cell.append(button);
}
function showPage(data, number, size, summary, previous, next) {
    const offset = (number - 1) * size;
    const pages = Math.max(1, Math.ceil(data.filtered / size));
    const range = data.rows.length ? (offset + 1) + '–' + (offset + data.rows.length) : '0';
    const total = data.filtered === data.total ? '' : ' (' + data.total + ' total)';
    byId(summary).textContent = 'Showing ' + range + ' of ' + data.filtered + total + ' · Page ' + number + ' of ' + pages;
    byId(previous).disabled = number <= 1;
    byId(next).disabled = number >= pages;
}
function bindRefresh(button, fetchRows, report) {
    button.title = 'Load the latest records without changing filters or page';
    button.onclick = async () => {
        button.disabled = true;
        button.textContent = 'Refreshing…';
        report('');
        try {
            if (await fetchRows()) {
                report('List refreshed at ' + new Date().toLocaleTimeString());
            }
        } finally {
            button.textContent = 'Refresh';
            button.disabled = false;
        }
    };
}
async function load() {
    const version = ++revision;
    const size = Number(byId('userSize').value);
    const params = new URLSearchParams({page, per_page:size, sort, dir, search: byId('search').value.trim(),
        unit: byId('unitFilter').value, group: byId('roleFilter').value});
    try {
        const data = await api('/users?' + params);
        if (version !== revision) return;
        if (!data.rows.length && page > 1) {
            page = Math.max(1, Math.ceil(data.filtered / size));
            return load();
        }
        catalog = data;
        byId('add').hidden = !data.create;
        options(byId('unitFilter'), data.units, 'All units', params.get('unit'));
        options(byId('roleFilter'), data.groups, 'All roles', params.get('group'));
        const body = byId('rows');
        body.replaceChildren();
        for (const row of data.rows) {
            const tr = body.insertRow();
            for (const key of ['name','email','roles','unit','department']) tr.insertCell().textContent = row[key];
            const cell = tr.insertCell();
            if (row.edit) action(cell, 'Edit', () => openForm(row));
            if (row.delete) action(cell, 'Delete', () => {
                current = row;
                byId('question').textContent = 'Permanently delete ' + row.name + ' (' + row.email + ')?';
                confirmation.showModal();
            });
            if (!cell.children.length) cell.textContent = '—';
        }
        if (!data.rows.length) {
            const cell = body.insertRow().insertCell();
            cell.colSpan = 6;
            cell.textContent = 'No matching users.';
        }
        showPage(data, page, size, 'count', 'prev', 'next');
        return true;
    } catch (error) {
        if (version !== revision) return;
        byId('rows').replaceChildren();
        byId('count').textContent = '';
        byId('add').hidden = true;
        notice(error.message, true);
    }
}
async function departments(selected = '') {
    const version = ++selection, unit = byId('unit').value;
    const target = byId('department');
    target.disabled = byId('save').disabled = true;
    options(target, [], unit ? 'Loading…' : 'Select a unit first');
    if (!unit) return;
    try {
        const items = await api('/units/' + unit + '/departments');
        if (version !== selection) return;
        options(target, items, items.length ? 'Select department' : 'No departments', selected);
        target.disabled = byId('save').disabled = !items.length;
    } catch (error) {
        if (version === selection) byId('editorError').textContent = error.message;
    }
}
function openForm(row) {
    current = row;
    form.reset();
    byId('editorError').textContent = '';
    byId('heading').textContent = row ? 'Edit user' : 'Add user';
    byId('fullName').value = row?.name ?? '';
    byId('mail').value = row?.email ?? '';
    byId('passwordBox').hidden = byId('newPassword').disabled = !!row;
    byId('roles').disabled = !!row && !row.manage;
    byId('choices').replaceChildren();
    for (const group of catalog.groups) {
        const label = document.createElement('label'), check = document.createElement('input');
        check.type = 'checkbox';
        check.name = 'group_ids[]';
        check.value = group.id;
        check.checked = row?.groupIds.includes(group.id) ?? false;
        label.append(check, ' ' + group.name);
        byId('choices').append(label);
    }
    options(byId('unit'), catalog.units, 'Select unit', row?.unitId);
    departments(row?.departmentId);
    editor.showModal();
}
async function submit(remove) {
    const button = byId(remove ? 'remove' : 'save');
    const dialog = remove ? confirmation : editor;
    const body = remove ? new FormData() : new FormData(form);
    if (!remove && !byId('roles').disabled && !body.has('group_ids[]')) {
        byId('editorError').textContent = 'Select at least one role.';
        return;
    }
    button.disabled = true;
    try {
        const path = current ? '/users/' + current.id : '/users';
        const result = await api(path + (remove ? '/delete' : ''), body);
        dialog.close();
        if (!current) {
            byId('search').value = byId('roleFilter').value = byId('unitFilter').value = '';
            page = 1; sort = 'id'; dir = 'desc';
        }
        notice(result.message);
        await load();
    } catch (error) {
        if (remove) { dialog.close(); notice(error.message, true); }
        else byId('editorError').textContent = error.message;
    } finally { button.disabled = false; }
}
byId('add').onclick = () => openForm(null);
byId('cancel').onclick = () => editor.close();
editor.onclose = () => form.reset();
byId('keep').onclick = () => confirmation.close();
byId('remove').onclick = () => submit(true);
form.onsubmit = event => { event.preventDefault(); submit(false); };
byId('unit').onchange = () => departments();
byId('userSize').onchange = () => { page = 1; load(); };
byId('prev').onclick = () => { page = Math.max(1, page - 1); load(); };
byId('next').onclick = () => { page++; load(); };
bindRefresh(byId('refresh'), load, notice);
byId('search').oninput = () => {
    clearTimeout(debounce);
    debounce = setTimeout(() => { page = 1; load(); }, 250);
};
byId('roleFilter').onchange = byId('unitFilter').onchange = () => { page = 1; load(); };
document.querySelectorAll('[data-sort]').forEach(button => button.onclick = () => {
    dir = sort === button.dataset.sort && dir === 'asc' ? 'desc' : 'asc';
    sort = button.dataset.sort;
    page = 1;
    load();
});
setInterval(() => {
    if (!byId('refresh').disabled && !byId('directory').hidden && !document.hidden && !editor.open && !confirmation.open &&
        !document.activeElement.matches('input,select')) load();
}, 15000);
(() => {
    const section = byId('access');
    let tab, data, editing, index, order, direction, request = 0, timer;
    const sizes = {groups:10, rights:10};
    const notify = (message, error = false) => {
        byId('feedback').textContent = message;
        byId('feedback').className = error ? 'error' : '';
    };
    function openGroup(group) {
        editing = group;
        byId('groupError').textContent = '';
        byId('groupName').value = group?.name || '';
        byId('groupTitle').textContent = group ? 'Edit group' : 'Add group';
        const box = byId('permissions');
        box.replaceChildren();
        let field, last;
        for (const permission of data.permissions) {
            if (permission.module !== last) {
                field = document.createElement('fieldset');
                field.append(document.createElement('legend'));
                field.firstChild.textContent = permission.module;
                last = permission.module;
                box.append(field);
            }
            const label = document.createElement('label'), checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'permission_ids[]';
            checkbox.value = permission.id;
            checkbox.checked = group?.permissionIds.includes(permission.id) || false;
            label.append(checkbox, ' ' + permission.code.split('.')[1]);
            field.append(label);
        }
        byId('groupDialog').showModal();
    }
    function groupRow(row, item) {
        row.insertCell().textContent = item.name;
        row.insertCell().textContent = item.members;
        if (data.permissions.length) row.insertCell().textContent = item.permissionIds.length;
        const actions = row.insertCell();
        if (data.edit) action(actions, 'Edit', () => openGroup(item));
        if (data.delete && item.members === 0) action(actions, 'Delete', async () => {
            if (!window.confirm('Delete ' + item.name + '?')) return;
            try {
                notify((await api('/groups/' + item.id + '/delete', new FormData())).message);
                await reload();
            } catch (e) { notify(e.message, true); }
        });
    }
    function rightRow(row, item) {
        for (const value of [item.name, item.email, item.code, item.grant ? 'Allow' : 'Deny'])
            row.insertCell().textContent = value;
        const select = document.createElement('select');
        select.setAttribute('aria-label', item.email + ' ' + item.code);
        for (const decision of ['Inherit','Allow','Deny']) select.add(new Option(decision, decision.toLowerCase()));
        select.value = item.decision;
        select.disabled = !data.edit;
        select.onchange = async () => {
            select.disabled = true;
            const body = new FormData();
            body.set('decision', select.value);
            try {
                notify((await api('/rights/' + item.id + '/' + item.permissionId, body)).message);
                await reload();
            } catch (e) { select.value = item.decision; select.disabled = false; notify(e.message, true); }
        };
        row.insertCell().append(select);
        row.insertCell().textContent = item.allowed ? 'Allowed' : 'Denied';
    }
    async function reload() {
        if (!tab || tab === 'users') return;
        const id = ++request, groups = tab === 'groups';
        const size = sizes[tab];
        const params = new URLSearchParams({page:index, per_page:size, search:byId('query').value, sort:order, dir:direction,
            module:byId('module').value, group:byId('role').value});
        try {
            const result = await api('/' + tab + '?' + params);
            if (id !== request) return;
            data = result;
            if (index > 1 && !data.rows.length) {
                index = Math.max(1, Math.ceil(data.filtered / size));
                return reload();
            }
            byId('addGroup').hidden = !groups || !data.create;
            const modules = groups ? [...new Set(data.permissions.map(p => p.module))] : data.modules;
            options(byId('module'), modules.map(m => ({id:m,name:m})), 'All modules', params.get('module'));
            byId('module').hidden = modules.length === 0;
            byId('role').hidden = groups;
            options(byId('role'), data.groups || [], 'All roles', params.get('group'));
            const columns = groups ? ['Name','Members',...(data.permissions.length ? ['Permissions'] : []),'Actions']
                : ['Name','Email','Permission','Group grant','Override','Effective'];
            byId('columns').replaceChildren();
            for (const title of columns) {
                const cell = document.createElement('th');
                if (['Name','Permission'].includes(title)) action(cell, title + ' ↕', () => {
                    const key = title === 'Name' ? 'name' : 'code';
                    direction = order === key && direction === 'asc' ? 'desc' : 'asc';
                    order = key; index = 1; reload();
                });
                else cell.textContent = title;
                byId('columns').append(cell);
            }
            const body = byId('items');
            body.replaceChildren();
            for (const item of data.rows) (groups ? groupRow : rightRow)(body.insertRow(), item);
            if (!data.rows.length) {
                const cell = body.insertRow().insertCell();
                cell.colSpan = columns.length;
                cell.textContent = 'No results.';
            }
            showPage(data, index, size, 'info', 'back', 'forward');
            return true;
        } catch (e) {
            if (id !== request) return;
            byId('items').replaceChildren();
            notify(e.message, true);
        }
    }
    byId('groupForm').onsubmit = async event => {
        event.preventDefault();
        byId('saveGroup').disabled = true;
        try {
            const result = await api('/groups' + (editing ? '/' + editing.id : ''), new FormData(event.target));
            byId('groupDialog').close();
            notify(result.message);
            await reload();
        } catch (e) { byId('groupError').textContent = e.message; }
        finally { byId('saveGroup').disabled = false; }
    };
    byId('addGroup').onclick = () => openGroup(null);
    byId('closeGroup').onclick = () => byId('groupDialog').close();
    byId('accessSize').onchange = () => {
        sizes[tab] = Number(byId('accessSize').value);
        index = 1;
        reload();
    };
    byId('back').onclick = () => { index = Math.max(1, index - 1); reload(); };
    byId('forward').onclick = () => { index++; reload(); };
    byId('query').oninput = () => {
        clearTimeout(timer);
        timer = setTimeout(() => { index = 1; reload(); }, 250);
    };
    byId('module').onchange = byId('role').onchange = () => { index = 1; reload(); };
    bindRefresh(byId('reload'), reload, notify);
    const tabs = document.querySelectorAll('[data-tab]');
    for (const button of tabs) button.onclick = () => {
        request++;
        tab = button.dataset.tab;
        for (const b of tabs) b.classList.toggle('active', b === button);
        byId('directory').hidden = tab !== 'users';
        section.hidden = tab === 'users';
        if (section.hidden) { load(); return; }
        byId('accessSize').value = sizes[tab];
        notify('');
        byId('items').replaceChildren();
        byId('addGroup').hidden = true;
        byId('title').textContent = button.textContent;
        byId('query').placeholder = tab === 'groups' ? 'Search group name' : 'Search name, email or permission';
        byId('query').value = byId('module').value = byId('role').value = '';
        index = 1; order = 'name'; direction = 'asc';
        reload();
    };
    if (tabs.length) tabs[0].click();
    else noticeNoAccess();

    function noticeNoAccess() {
        const message = document.createElement('p');
        message.textContent = 'No sections are available. Contact your administrator for access.';
        document.querySelector('nav').after(message);
    }
})();
