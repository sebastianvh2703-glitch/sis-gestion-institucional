<?php

declare(strict_types=1);

namespace App\Http\Requests\Institutional;

use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use App\Models\Role;
use App\Services\Institutional\RolePermissionCatalog;

class SyncRolePermissionsRequest extends InstitutionalRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');
        $role = $this->route('role');

        return parent::authorize()
            && $institution !== null
            && Gate::allows('manageRoles', $institution)
            && $role instanceof Role
            && (int) $role->institucion_id === (int) $institution->id
            && Gate::allows('update', $role);
    }

    public function rules(): array
    {
        return [
            'permission_ids' => ['present', 'array'],
            'permission_ids.*' => ['integer', Rule::exists('permissions', 'id')->where('guard_name', 'web')->whereIn('name', RolePermissionCatalog::names())],
        ];
    }
}
