<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Institucion;
use App\Models\User;
use App\Services\Institutional\RolePermissionAccess;

final class SocialPolicy
{
    public function __construct(private readonly RolePermissionAccess $permissions) {}

    public function viewCommunications(User $user, Institucion $institution): bool
    {
        return $this->permissions->allowsAny($user, $institution, [
            'social.comunicaciones.ver', 'social.comunicaciones.gestionar',
        ]);
    }

    public function publishCommunications(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'social.comunicaciones.gestionar');
    }

    public function viewAgenda(User $user, Institucion $institution): bool
    {
        return $this->permissions->allowsAny($user, $institution, ['social.agenda.ver', 'social.agenda.gestionar']);
    }

    public function manageAgenda(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'social.agenda.gestionar');
    }

    public function signAgenda(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'social.agenda.firmar');
    }

    public function viewChat(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'social.chat.participar');
    }

    public function moderateAuditedChat(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'social.chat.moderar');
    }

    public function blockChat(User $user, Institucion $institution): bool
    {
        return $this->moderateAuditedChat($user, $institution);
    }
}
