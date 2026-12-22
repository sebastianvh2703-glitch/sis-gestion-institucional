<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use App\Models\SuscripcionInstitucion;
use App\Services\Institutional\PlanFeatureAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetInstitutionalContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $institutionId = $user->es_superadmin
            ? $request->session()->get('institucion_activa_id')
            : $user->institucion_id;

        if ($user->es_superadmin && ! $institutionId) {
            $institutionId = Institucion::query()->where('activo', true)->orderBy('id')->value('id');
        }

        $institutionQuery = Institucion::query()->with(['sedes', 'aniosEscolares']);
        if (! $user->es_superadmin) {
            $institutionQuery->where('activo', true);
        }
        $institucion = $institutionId ? $institutionQuery->find($institutionId) : null;

        if (! $user->es_superadmin && $institucion === null && $user->institucion_id !== null) {
            abort(403, 'La institución asociada a esta cuenta no está disponible.');
        }

        if ($institucion !== null) {
            $request->session()->put('institucion_activa_id', $institucion->id);
        }
        $user->loadMissing('personalInstitucional');

        $sedesDisponibles = $institucion?->sedes
            ->where('activo', true)
            ->sortByDesc('es_principal')
            ->values() ?? collect();

        $sedeId = $request->session()->get('sede_activa_id');
        $sede = $sedesDisponibles->firstWhere('id', (int) $sedeId);

        if ($sede === null && $user->sede_default_id !== null) {
            $sede = $sedesDisponibles->firstWhere('id', (int) $user->sede_default_id);
        }

        $sede ??= $sedesDisponibles->firstWhere('es_principal', true) ?? $sedesDisponibles->first();

        if ($sede instanceof Sede) {
            $request->session()->put('sede_activa_id', $sede->id);
        } else {
            $request->session()->forget('sede_activa_id');
        }

        $aniosDisponibles = $institucion?->aniosEscolares
            ->where('estado', 'activo')
            ->sortByDesc('anio')
            ->values() ?? collect();

        $anioId = $request->session()->get('anio_escolar_activo_id');
        $anioEscolar = $aniosDisponibles->firstWhere('id', (int) $anioId) ?? $aniosDisponibles->first();

        if ($anioEscolar instanceof AnioEscolar) {
            $request->session()->put('anio_escolar_activo_id', $anioEscolar->id);
        } else {
            $request->session()->forget('anio_escolar_activo_id');
        }

        $features = app(PlanFeatureAccess::class);
        $suscripcionActiva = $institucion ? $features->currentSubscription($institucion) : null;
        $suscripcionMasReciente = $institucion?->suscripciones()
            ->with('plan')
            ->whereDate('fecha_inicio', '<=', today())
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->first();
        $estadoBloqueoSuscripcion = $this->subscriptionBlockState($suscripcionMasReciente);
        if (! $user->es_superadmin && $institucion !== null && $suscripcionActiva === null) {
            $estadoBloqueoSuscripcion ??= 'sin_suscripcion_vigente';
        }

        $planPermite = static fn (string $modulo): bool => (bool) $user->es_superadmin
            || ($suscripcionActiva !== null && $features->allowsFromSubscription($suscripcionActiva, $modulo));

        $request->attributes->set('institution', $institucion);
        $request->attributes->set('active_sede', $sede);
        $request->attributes->set('active_school_year', $anioEscolar);
        $request->attributes->set('active_subscription', $suscripcionActiva);
        $request->attributes->set('blocked_subscription', $estadoBloqueoSuscripcion === null ? null : $suscripcionMasReciente);
        $request->attributes->set('subscription_block_state', $estadoBloqueoSuscripcion);

        View::share([
            'institucion' => $institucion,
            'sede' => $sede,
            'anio_escolar' => $anioEscolar,
            'suscripcionActiva' => $suscripcionActiva,
            'suscripcionBloqueada' => $estadoBloqueoSuscripcion === null ? null : $suscripcionMasReciente,
            'estadoBloqueoSuscripcion' => $estadoBloqueoSuscripcion,
            'sedesDisponibles' => $sedesDisponibles,
            'aniosDisponibles' => $aniosDisponibles,
            'planPermite' => $planPermite,
        ]);

        $routeName = $request->route()?->getName();

        if ($routeName === 'subscription.suspended'
            && ($user->es_superadmin || $estadoBloqueoSuscripcion === null)) {
            return redirect()->route('dashboard');
        }

        if (! $user->es_superadmin && $estadoBloqueoSuscripcion !== null) {
            if (! in_array($routeName, ['subscription.suspended', 'logout'], true)) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'title' => match ($estadoBloqueoSuscripcion) {
                            'suspendida' => 'Suscripción suspendida',
                            'cancelada' => 'Suscripción cancelada',
                            'sin_suscripcion_vigente' => 'La institución no tiene una suscripción vigente',
                            'no_vigente' => 'Suscripción no vigente',
                            default => 'Suscripción vencida',
                        },
                        'message' => 'La institución debe regularizar su suscripción para continuar usando el sistema.',
                        'data' => ['estado_suscripcion' => $estadoBloqueoSuscripcion],
                    ], 403);
                }

                return redirect()->route('subscription.suspended');
            }
        }

        return $next($request);
    }

    private function subscriptionBlockState(?SuscripcionInstitucion $subscription): ?string
    {
        if ($subscription === null) {
            return 'sin_suscripcion_vigente';
        }

        if ($subscription->estado === 'suspendida') {
            return 'suspendida';
        }

        if ($subscription->fecha_fin !== null && $subscription->fecha_fin->lt(today())) {
            return 'vencida';
        }

        if (! in_array($subscription->estado, ['trial', 'activa', 'por_vencer'], true)) {
            return $subscription->estado === 'cancelada' ? 'cancelada' : 'no_vigente';
        }

        return null;
    }
}
