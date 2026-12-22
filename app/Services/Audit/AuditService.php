<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\AuditoriaSistema;
use App\Models\Institucion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class AuditService
{
    /** @param array<string, mixed> $filters
     * @return array{events:\Illuminate\Support\Collection,users:\Illuminate\Support\Collection,institutions:\Illuminate\Support\Collection}
     */
    public function page(?Institucion $institution, array $filters, bool $global): array
    {
        $query = $this->scopedQuery($institution, $global)
            ->with(['user:id,name,email', 'institucion:id,nombre_comercial,razon_social'])
            ->when(filled($filters['accion'] ?? null), fn (Builder $q) => $q->where('accion', 'like', '%'.trim((string) $filters['accion']).'%'))
            ->when(filled($filters['tabla_afectada'] ?? null), fn (Builder $q) => $q->where('tabla_afectada', 'like', '%'.trim((string) $filters['tabla_afectada']).'%'))
            ->when(filled($filters['user_id'] ?? null), fn (Builder $q) => $q->where('user_id', (int) $filters['user_id']))
            ->when(filled($filters['institucion_id'] ?? null) && $global, fn (Builder $q) => $q->where('institucion_id', (int) $filters['institucion_id']))
            ->when(filled($filters['fecha_desde'] ?? null), fn (Builder $q) => $q->where('created_at', '>=', CarbonImmutable::parse($filters['fecha_desde'])->startOfDay()))
            ->when(filled($filters['fecha_hasta'] ?? null), fn (Builder $q) => $q->where('created_at', '<', CarbonImmutable::parse($filters['fecha_hasta'])->addDay()->startOfDay()));

        $userIds = (clone $query)->whereNotNull('user_id')->distinct()->limit(500)->pluck('user_id');

        return [
            'events' => $query->orderByDesc('created_at')->orderByDesc('id')->limit(500)->get(),
            'users' => User::query()->whereIn('id', $userIds)->orderBy('name')->get(['id', 'name']),
            'institutions' => $global ? Institucion::query()->orderBy('nombre_comercial')->get(['id', 'nombre_comercial', 'razon_social']) : collect(),
        ];
    }

    public function find(?Institucion $institution, int $eventId, bool $global): AuditoriaSistema
    {
        return $this->scopedQuery($institution, $global)->with(['user:id,name,email', 'institucion:id,nombre_comercial,razon_social'])
            ->findOrFail($eventId);
    }

    private function scopedQuery(?Institucion $institution, bool $global): Builder
    {
        $query = AuditoriaSistema::query();
        if (! $global) {
            abort_unless($institution !== null, 403);
            $query->forInstitution((int) $institution->id);
        }

        return $query;
    }
}
