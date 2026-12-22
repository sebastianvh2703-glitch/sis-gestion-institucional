<?php

declare(strict_types=1);

namespace App\Services\Institutional;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\Institucion;
use App\Models\SuscripcionInstitucion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlanFeatureAccess
{
    public function currentSubscription(Institucion $institution): ?SuscripcionInstitucion
    {
        return $institution->suscripciones()->with('plan')
            ->whereIn('estado', ['trial', 'activa', 'por_vencer'])
            ->whereDate('fecha_inicio', '<=', today())
            ->where(fn ($query) => $query->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', today()))
            ->whereHas('plan', fn ($query) => $query->where('activo', true))
            ->orderByDesc('fecha_inicio')->orderByDesc('id')->first();
    }

    public function effectiveLimit(?SuscripcionInstitucion $subscription, string $limit): ?int
    {
        if ($subscription === null || $subscription->plan === null) {
            return null;
        }

        $overrides = $subscription->limites_override_json ?? [];
        $override = is_array($overrides) ? ($overrides[$limit] ?? null) : null;
        $value = is_numeric($override) ? (int) $override : $subscription->plan->{$limit};

        return $value === null ? null : (int) $value;
    }

    public function allows(Institucion $institution, string $feature): bool
    {
        if (Auth::user()?->es_superadmin) {
            return true;
        }

        return $this->allowsFromSubscription($this->currentSubscription($institution), $feature);
    }

    public function assertEnabled(Institucion $institution, string $feature): void
    {
        if (! $this->allows($institution, $feature)) {
            throw new InstitutionalRuleViolation($this->messageFor($feature), $this->titleFor($feature), 403, ['modulo' => $feature]);
        }
    }

    public function allowsFromSubscription(?SuscripcionInstitucion $subscription, string $feature): bool
    {
        if ($subscription === null || $subscription->plan === null || ! $subscription->plan->activo) {
            return false;
        }
        $overrides = $subscription->limites_override_json ?? [];
        $overrideModules = is_array($overrides) ? ($overrides['modulos_habilitados'] ?? null) : null;
        if (is_array($overrideModules)) {
            if (array_is_list($overrideModules)) {
                return in_array($feature, $overrideModules, true);
            }
            if (array_key_exists($feature, $overrideModules)) {
                return $overrideModules[$feature] === true;
            }
        }

        if ($feature === 'comunicados') {
            return true;
        }
        if ($feature === 'alertas_riesgo' && $subscription->plan->slug !== 'enterprise') {
            return false;
        }
        if ($feature === 'analitica_avanzada' && ! in_array($subscription->plan->slug, ['pro', 'enterprise'], true)) {
            return false;
        }

        $modules = $subscription->plan->modulos_habilitados_json ?? [];
        if (! is_array($modules)) {
            return false;
        }

        return array_is_list($modules)
            ? in_array($feature, $modules, true)
            : ($modules[$feature] ?? false) === true;
    }

    public function abortUnlessAllowed(Institucion $institution, string $feature, Request $request): void
    {
        if ($this->allows($institution, $feature)) {
            return;
        }

        if ($request->expectsJson()) {
            throw new InstitutionalRuleViolation($this->messageFor($feature), $this->titleFor($feature), 403, ['modulo' => $feature]);
        }

        abort(403, $this->messageFor($feature));
    }

    private function messageFor(string $feature): string
    {
        return match ($feature) {
            'agenda' => 'La Agenda Digital requiere un plan Pro o Enterprise.',
            'analitica_avanzada' => 'La analítica avanzada está disponible en los planes Pro y Enterprise.',
            'chat' => 'El Chat Auditado requiere un plan Pro o Enterprise.',
            'alertas_riesgo' => 'Las Alertas de Riesgo Estudiantil están disponibles exclusivamente en el plan Enterprise.',
            default => 'Esta función requiere una mejora de plan.',
        };
    }

    private function titleFor(string $feature): string
    {
        return match ($feature) {
            'alertas_riesgo' => 'Disponible en plan Enterprise',
            'analitica_avanzada', 'agenda', 'chat', 'tesoreria', 'asistencia' => 'Disponible en plan Pro',
            default => 'Función no incluida en el plan actual',
        };
    }
}
