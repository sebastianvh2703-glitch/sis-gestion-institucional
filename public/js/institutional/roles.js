(() => {
    'use strict';

    const root = document.querySelector('[data-roles-module]');
    if (!root || !window.AppCore) return;

    const baseUrl = root.dataset.resourceBase;
    const title = root.querySelector('[data-role-title]');
    const description = root.querySelector('[data-role-description]');
    const groupsContainer = root.querySelector('[data-permission-groups]');
    const saveButton = root.querySelector('[data-role-save]');
    let activeRoleId = null;
    let activeRoleName = '';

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
                const options = Object.entries(group.permissions).map(([name, label]) => {
                    const id = catalog.get(name);
                    if (!id) return '';
                    const checked = selected.has(name);
                    return `<label class="permission-option"><input class="form-check-input" type="checkbox" value="${Number(id)}" data-permission-name="${escapeHtml(name)}" ${checked ? 'checked' : ''}><span class="permission-option-copy"><strong>${escapeHtml(label)}</strong><small>${escapeHtml(name)}</small></span></label>`;
                }).join('');
                return `<section class="permission-group" data-permission-group="${escapeHtml(key)}"><header><span class="permission-group-icon"><i class="fa-solid ${key === 'institucional' ? 'fa-building' : (key === 'academica' ? 'fa-graduation-cap' : (key === 'talento_humano' ? 'fa-people-group' : (key === 'administrativa' ? 'fa-chart-pie' : 'fa-comments')))}"></i></span><div><strong>${escapeHtml(group.label)}</strong><small>Permisos de módulo</small></div><span class="permission-count">${Object.keys(group.permissions).length}</span></header><div class="permission-options">${options}</div></section>`;
            }).join('');
            saveButton.disabled = false;
        } catch (error) {
            groupsContainer.innerHTML = '<div class="role-empty-state is-error"><i class="fa-solid fa-triangle-exclamation"></i><span>No se pudo cargar la matriz.</span></div>';
            window.AppCore.notify('error', 'No se pudo cargar el rol', error.message);
        }
    };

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
            window.AppCore.notify('success', response.title, response.message);
        } catch (error) {
            window.AppCore.notify('error', error.status === 403 ? 'Acceso denegado' : 'No se guardaron los permisos', error.message);
        } finally {
            setBusy(saveButton, false);
        }
    });

    loadRole(root.dataset.initialRole);
})();
