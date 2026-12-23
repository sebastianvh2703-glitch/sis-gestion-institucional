<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\AuditoriaSistema;
use App\Models\Institucion;
use App\Models\User;
use App\Support\DataTableParameters;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class AuditService
{
    /** @param array<string, mixed> $filters
     * @return array{users:\Illuminate\Support\Collection,institutions:\Illuminate\Support\Collection}
     */
    public function page(?Institucion $institution, array $filters, bool $global): array
    {
        $query = $this->applyFilters($this->scopedQuery($institution, $global), $filters, $global);

        $userIds = (clone $query)->whereNotNull('user_id')->distinct()->limit(500)->pluck('user_id');

        return [
            'users' => User::query()->whereIn('id', $userIds)->orderBy('name')->limit(500)->get(['id', 'name']),
            'institutions' => $global ? Institucion::query()->orderBy('nombre_comercial')->limit(200)->get(['id', 'nombre_comercial', 'razon_social']) : collect(),
        ];
    }

    /** @param array<string, mixed> $filters
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:array<int,array<string,mixed>>}
     */
    public function dataTable(
        ?Institucion $institution,
        array $filters,
        bool $global,
        DataTableParameters $parameters,
    ): array {
        $base = $this->scopedQuery($institution, $global);
        $recordsTotal = (clone $base)->count();
        $query = $this->applyFilters(clone $base, $filters, $global);
        if ($parameters->search !== '') {
            $pattern = '%'.DataTableParameters::escapeLike($parameters->search).'%';
            $query->where(function (Builder $search) use ($pattern, $global): void {
                $search->whereRaw("auditoria_sistema.accion LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("auditoria_sistema.tabla_afectada LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('user', fn (Builder $user) => $user->whereRaw("users.name LIKE ? ESCAPE '!'", [$pattern]));
                if ($global) {
                    $search->orWhereHas('institucion', fn (Builder $institution) => $institution
                        ->whereRaw("instituciones.nombre_comercial LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("instituciones.razon_social LIKE ? ESCAPE '!'", [$pattern]));
                }
            });
        }

        $recordsFiltered = (clone $query)->count();
        $events = $query->with(['user:id,name,email', 'institucion:id,nombre_comercial,razon_social'])
            ->orderBy($parameters->orderColumn ?? 'created_at', $parameters->orderDirection)
            ->orderBy('auditoria_sistema.id', 'desc')
            ->offset($parameters->start)->limit($parameters->length)->get();

        $data = $events->map(static fn (AuditoriaSistema $event): array => [
            'id' => (int) $event->id,
            'institucion' => $event->institucion?->nombre_comercial ?? $event->institucion?->razon_social ?? 'Plataforma SaaS',
            'accion' => $event->accion,
            'tabla_afectada' => $event->tabla_afectada,
            'registro_id' => (int) $event->registro_id,
            'usuario' => $event->user?->name ?? 'Sistema',
            'created_at' => $event->created_at?->toIso8601String(),
        ])->all();

        return $parameters->response($recordsTotal, $recordsFiltered, $data);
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

    /** @param array<string, mixed> $filters */
    private function applyFilters(Builder $query, array $filters, bool $global): Builder
    {
        $action = trim((string) ($filters['accion'] ?? ''));
        $table = trim((string) ($filters['tabla_afectada'] ?? ''));

        return $query
            ->when($action !== '', fn (Builder $builder) => $builder->whereRaw(
                "auditoria_sistema.accion LIKE ? ESCAPE '!'",
                ['%'.DataTableParameters::escapeLike($action).'%'],
            ))
            ->when($table !== '', fn (Builder $builder) => $builder->whereRaw(
                "auditoria_sistema.tabla_afectada LIKE ? ESCAPE '!'",
                ['%'.DataTableParameters::escapeLike($table).'%'],
            ))
            ->when(filled($filters['user_id'] ?? null), fn (Builder $builder) => $builder->where('user_id', (int) $filters['user_id']))
            ->when(filled($filters['institucion_id'] ?? null) && $global, fn (Builder $builder) => $builder->where('institucion_id', (int) $filters['institucion_id']))
            ->when(filled($filters['fecha_desde'] ?? null), fn (Builder $builder) => $builder->where('created_at', '>=', CarbonImmutable::parse($filters['fecha_desde'])->startOfDay()))
            ->when(filled($filters['fecha_hasta'] ?? null), fn (Builder $builder) => $builder->where('created_at', '<', CarbonImmutable::parse($filters['fecha_hasta'])->addDay()->startOfDay()));
    }
}
