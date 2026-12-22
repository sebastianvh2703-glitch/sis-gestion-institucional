<?php

declare(strict_types=1);

namespace App\Http\Resources\Institutional;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'label' => str($this->name)->replace('_', ' ')->title()->toString(),
            'permission_ids' => $this->permissions->pluck('id')->values(),
            'permissions' => $this->permissions->pluck('name')->values(),
        ];
    }
}
