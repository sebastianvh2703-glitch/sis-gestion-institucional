<?php

declare(strict_types=1);

namespace App\Services\Institutional;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\Institucion;
use App\Models\Sede;
use App\Models\SuscripcionInstitucion;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SedeService
{
    /** @param array<string, mixed> $data */
    public function create(Institucion $institution, array $data): Sede
    {
        return DB::transaction(function () use ($institution, $data): Sede {
            $lockedInstitution = Institucion::query()->lockForUpdate()->findOrFail($institution->id);
            $this->assertSedeCapacity($lockedInstitution);

            if ((bool) $data['es_principal'] && ! (bool) $data['activo']) {
                throw new InstitutionalRuleViolation(
                    'La sede principal debe estar activa.',
                    'La sede principal debe permanecer activa',
                    422,
                );
            }

            $isFirstActiveSede = (bool) $data['activo']
                && ! $lockedInstitution->sedes()->where('es_principal', true)->exists();
            $attributes = Arr::only($data, [
                'codigo_local', 'nombre', 'direccion', 'ubigeo', 'telefono', 'activo', 'es_principal',
            ]);
            $attributes['es_principal'] = $isFirstActiveSede || (bool) $attributes['es_principal'];

            if ($attributes['es_principal']) {
                $lockedInstitution->sedes()->update(['es_principal' => false]);
            }

            return $lockedInstitution->sedes()->create($attributes)->load('institucion:id,nombre_comercial');
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Institucion $institution, int $sedeId, array $data): Sede
    {
        return DB::transaction(function () use ($institution, $sedeId, $data): Sede {
            Institucion::query()->lockForUpdate()->findOrFail($institution->id);
            $sede = $institution->sedes()->lockForUpdate()->findOrFail($sedeId);
            $makePrincipal = (bool) $data['es_principal'];

            if ($makePrincipal && ! (bool) $data['activo']) {
                throw new InstitutionalRuleViolation(
                    'La sede principal debe estar activa.',
                    'La sede principal debe permanecer activa',
                    422,
                );
            }

            if ($sede->es_principal && (! $makePrincipal || ! (bool) $data['activo'])) {
                throw new InstitutionalRuleViolation(
                    'La sede principal debe permanecer activa. Marca otra sede como principal antes de cambiarla.',
                    'No se puede retirar la sede principal',
                    422,
                );
            }

            if ($makePrincipal) {
                $institution->sedes()->where('id', '!=', $sede->id)->update(['es_principal' => false]);
            }

            $sede->fill(Arr::only($data, [
                'codigo_local', 'nombre', 'direccion', 'ubigeo', 'telefono', 'activo', 'es_principal',
            ]))->save();

            return $sede->load('institucion:id,nombre_comercial')->loadCount('personal');
        });
    }

    public function find(Institucion $institution, int $sedeId): Sede
    {
        return $institution->sedes()->with('institucion:id,nombre_comercial')->withCount('personal')->findOrFail($sedeId);
    }

    public function delete(Institucion $institution, int $sedeId): void
    {
        DB::transaction(function () use ($institution, $sedeId): void {
            Institucion::query()->lockForUpdate()->findOrFail($institution->id);
            $sede = $institution->sedes()->lockForUpdate()->findOrFail($sedeId);

            if ($sede->es_principal) {
                throw new InstitutionalRuleViolation(
                    'La sede principal no se puede eliminar. Marca primero otra sede como principal.',
                    'No se puede eliminar la sede principal',
                    422,
                );
            }

            $sede->delete();
        });
    }

    /** @return array{used: int, limit: int|null, plan: string|null} */
    public function capacity(Institucion $institution): array
    {
        $subscription = $this->currentSubscription($institution);
        $limits = $subscription?->limites_override_json ?? [];
        $override = $limits['max_sedes'] ?? null;
        $limit = $subscription === null
            ? null
            : (is_numeric($override) ? max(0, (int) $override) : (int) $subscription->plan->max_sedes);

        return [
            'used' => $institution->sedes()->count(),
            'limit' => $limit,
            'plan' => $subscription?->plan?->nombre,
        ];
    }

    private function assertSedeCapacity(Institucion $institution): void
    {
        $subscription = $this->currentSubscription($institution);
        if ($subscription === null || $subscription->plan === null) {
            throw new InstitutionalRuleViolation(
                'No existe una suscripción vigente para esta institución. Activa un plan para crear más sedes.',
                'Suscripción no vigente',
                403,
            );
        }

        $limits = $subscription->limites_override_json ?? [];
        $override = $limits['max_sedes'] ?? null;
        $limit = is_numeric($override) ? max(0, (int) $override) : (int) $subscription->plan->max_sedes;
        $used = $institution->sedes()->count();

        if ($used >= $limit) {
            throw new InstitutionalRuleViolation(
                "Tu plan {$subscription->plan->nombre} permite hasta {$limit} sede(s). Ya tienes {$used}.",
                'Límite de sedes alcanzado',
                403,
                ['limite' => $limit, 'actuales' => $used],
            );
        }
    }

    private function currentSubscription(Institucion $institution): ?SuscripcionInstitucion
    {
        return $institution->suscripciones()
            ->with('plan')
            ->whereIn('estado', ['trial', 'activa', 'por_vencer'])
            ->whereDate('fecha_inicio', '<=', today())
            ->where(fn ($query) => $query->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', today()))
            ->whereHas('plan', fn ($query) => $query->where('activo', true))
            ->orderByDesc('fecha_inicio')
            ->first();
    }
}
