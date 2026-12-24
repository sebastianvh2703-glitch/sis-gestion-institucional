(() => {
    'use strict';

    const root = document.querySelector('[data-roles-module]');
    if (!root || !window.AppCore) return;

    const baseUrl = root.dataset.resourceBase;
    const title = root.querySelector('[data-role-title]');
    const description = root.querySelector('[data-role-description]');
    const groupsContainer = root.querySelector('[data-permission-groups]');
    const saveButton = root.querySelector('[data-role-save]');
    const saveStatus = root.querySelector('[data-role-save-status]');
    let activeRoleId = null;
    let activeRoleName = '';
    let initialPermissionIds = [];

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    })[character]);

    const setBusy = (button, busy) => {
        if (!button) return;
        if (busy) {
            button.dataset.originalContent = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Procesando...';
        } else {
            button.disabled = false;
            if (button.dataset.originalContent) button.innerHTML = button.dataset.originalContent;
            delete button.dataset.originalContent;
        }
    };

    const loadRole = async (roleId) => {
        if (!roleId) return;
        groupsContainer.innerHTML = '<div class="role-empty-state"><i class="fa-solid fa-spinner fa-spin"></i><span>Cargando permisos…</span></div>';
        saveButton.disabled = true;
        try {
            const response = await window.AppCore.request(`${baseUrl}/${roleId}`);
            const role = response.data.role;
            const catalog = new Map(response.data.permissions.map((permission) => [permission.name, permission.id]));
            activeRoleId = Number(role.id);
            activeRoleName = role.label;
            title.textContent = role.label;
            description.textContent = `Configura los accesos del perfil ${role.label.toLowerCase()} dentro de esta institución.`;
            const selected = new Set(role.permissions);

            groupsContainer.innerHTML = Object.entries(response.data.groups).map(([key, group]) => {
                const permissionOptions = Object.entries(group.permissions).map(([name, label]) => {
                    const id = catalog.get(name);
                    if (!id) return null;
                    const checked = selected.has(name);
                    return { id: Number(id), checked, html: `<label class="permission-option"><input class="form-check-input" type="checkbox" value="${Number(id)}" data-permission-name="${escapeHtml(name)}" ${checked ? 'checked' : ''}><span class="permission-option-copy"><strong>${escapeHtml(label)}</strong><small>${escapeHtml(name)}</small></span></label>` };
                }).filter(Boolean);
                const checkedCount = permissionOptions.filter((permission) => permission.checked).length;
                const options = permissionOptions.map((permission) => permission.html).join('');
                const icon = key === 'institucional' ? 'fa-building' : (key === 'academica' ? 'fa-graduation-cap' : (key === 'talento_humano' ? 'fa-people-group' : (key === 'administrativa' ? 'fa-chart-pie' : 'fa-comments')));
                return `<section class="permission-group" data-permission-group="${escapeHtml(key)}"><header><span class="permission-group-icon rounded-circle"><i class="fa-solid ${icon}"></i></span><div><strong>${escapeHtml(group.label)}</strong><small>Permisos activos</small></div><span class="permission-count" data-module-count>${checkedCount} / ${permissionOptions.length}</span></header><div class="permission-options">${options}</div></section>`;
            }).join('');
            initialPermissionIds = Array.from(groupsContainer.querySelectorAll('input[type="checkbox"]:checked'))
                .map((input) => Number(input.value)).sort((a, b) => a - b);
            if (saveStatus) saveStatus.textContent = 'Sin cambios pendientes';
            saveButton.disabled = false;
        } catch (error) {
            groupsContainer.innerHTML = '<div class="role-empty-state is-error"><i class="fa-solid fa-triangle-exclamation"></i><span>No se pudo cargar la matriz.</span></div>';
            window.AppCore.notify('error', 'No se pudo cargar el rol', error.message);
        }
    };

    groupsContainer.addEventListener('change', (event) => {
        const checkbox = event.target.closest('input[type="checkbox"]');
        if (!checkbox) return;
        const group = checkbox.closest('[data-permission-group]');
        const counter = group?.querySelector('[data-module-count]');
        if (counter) {
            const options = [...group.querySelectorAll('input[type="checkbox"]')];
            counter.textContent = `${options.filter((input) => input.checked).length} / ${options.length}`;
        }
        const selected = Array.from(groupsContainer.querySelectorAll('input[type="checkbox"]:checked'))
            .map((input) => Number(input.value)).sort((a, b) => a - b);
        const changed = selected.length !== initialPermissionIds.length
            || selected.some((id, index) => id !== initialPermissionIds[index]);
        if (saveStatus) saveStatus.textContent = changed ? 'Cambios pendientes de guardar' : 'Sin cambios pendientes';
        root.classList.toggle('has-pending-permission-changes', changed);
    });

    root.querySelectorAll('[data-role-choice]').forEach((button) => {
        button.addEventListener('click', () => {
            root.querySelectorAll('[data-role-choice]').forEach((option) => {
                const selected = option === button;
                option.classList.toggle('is-selected', selected);
                option.setAttribute('aria-selected', String(selected));
            });
            loadRole(button.dataset.roleChoice);
        });
    });

    saveButton.addEventListener('click', async () => {
        if (!activeRoleId) return;
        const permissionIds = Array.from(groupsContainer.querySelectorAll('input[type="checkbox"]:checked'))
            .map((input) => Number(input.value));
        setBusy(saveButton, true);
        try {
            const response = await window.AppCore.request(`${baseUrl}/${activeRoleId}/permisos`, {
                method: 'PUT',
                body: { permission_ids: permissionIds },
            });
            const selectedButton = root.querySelector(`[data-role-choice="${activeRoleId}"] small`);
            if (selectedButton) selectedButton.textContent = `${response.data.permission_ids.length} permisos asignados`;
            initialPermissionIds = [...permissionIds].sort((a, b) => a - b);
            if (saveStatus) saveStatus.textContent = 'Cambios guardados';
            root.classList.remove('has-pending-permission-changes');
            window.AppCore.notify('success', response.title, response.message);
        } catch (error) {
            window.AppCore.notify('error', error.status === 403 ? 'Acceso denegado' : 'No se guardaron los permisos', error.message);
        } finally {
            setBusy(saveButton, false);
        }
    });

    loadRole(root.dataset.initialRole);
})();
