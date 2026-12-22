<?php

declare(strict_types=1);

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Saas\OperateInstitutionRequest;
use App\Http\Requests\Saas\StoreInstitutionOnboardingRequest;
use App\Http\Requests\Saas\UpdatePlanRequest;
use App\Http\Requests\Saas\UpdateSubscriptionRequest;
use App\Http\Resources\Saas\PlanResource;
use App\Http\Resources\Saas\SaasInstitutionResource;
use App\Models\Institucion;
use App\Models\PlanSuscripcion;
use App\Services\Saas\SaasAdminService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaasAdminController extends Controller
{
    public function institutions(Request $request, SaasAdminService $service): View
    {
        $institutions = $service->institutionsPage();
        $rows = SaasInstitutionResource::collection($institutions)->resolve($request);

        return view('saas.institutions.index', [
            'institutions' => $rows,
            'plans' => PlanResource::collection($service->plans())->resolve($request),
            'createUrl' => route('saas.institutions.store'),
            'subscriptionBase' => url('/saas/instituciones'),
        ]);
    }

    public function storeInstitution(StoreInstitutionOnboardingRequest $request, SaasAdminService $service): JsonResponse
    {
        $institution = $service->onboard($request->validated(), $request->user());

        return JsonApiResponse::success('Institución creada', 'Se creó el colegio con sede, año escolar, plan, roles y cuenta directiva.', [
            'id' => (int) $institution->id, 'nombre' => $institution->nombre_comercial,
        ], 201);
    }

    public function updateSubscription(UpdateSubscriptionRequest $request, Institucion $institucion, SaasAdminService $service): JsonResponse
    {
        $subscription = $service->updateSubscription($institucion, $request->validated(), $request->user());
        $subscription->load('plan');

        return JsonApiResponse::success('Suscripción actualizada', 'El plan y los límites quedaron actualizados.', [
            'plan' => $subscription->plan?->nombre, 'ciclo' => $subscription->ciclo,
            'estado' => $subscription->estado, 'fecha_fin' => $subscription->fecha_fin?->toDateString(),
        ]);
    }

    public function operate(OperateInstitutionRequest $request, Institucion $institucion, SaasAdminService $service): RedirectResponse
    {
        $oldInstitutionId = $request->session()->get('institucion_activa_id');
        $service->auditContextSwitch($oldInstitutionId === null ? null : (int) $oldInstitutionId, $institucion, $request->user());
        $request->session()->put('institucion_activa_id', $institucion->id);
        $request->session()->forget(['sede_activa_id', 'anio_escolar_activo_id']);
        $siteId = $institucion->sedes()->where('activo', true)->orderByDesc('es_principal')->value('id');
        $yearId = $institucion->aniosEscolares()->where('estado', 'activo')->orderByDesc('anio')->value('id');
        if ($siteId !== null) $request->session()->put('sede_activa_id', $siteId);
        if ($yearId !== null) $request->session()->put('anio_escolar_activo_id', $yearId);

        return redirect()->route('dashboard')->with('notify', [
            'status' => 'success', 'title' => 'Contexto institucional activo',
            'text' => 'Ahora estás operando en '.($institucion->nombre_comercial ?? $institucion->razon_social).'.',
        ]);
    }

    public function plans(Request $request, SaasAdminService $service): View
    {
        return view('saas.plans.index', [
            'plans' => PlanResource::collection($service->plans())->resolve($request),
            'updateBase' => url('/saas/planes'),
            'modules' => [
                'institucional' => 'Institucional', 'academica' => 'Académica', 'asistencia' => 'Asistencia',
                'tesoreria' => 'Tesorería', 'agenda' => 'Agenda Digital', 'chat' => 'Chat Auditado',
                'social' => 'Social', 'comunicados' => 'Comunicados', 'analitica_avanzada' => 'Analítica avanzada',
                'asistente_ia' => 'Asistente IA', 'alertas_riesgo' => 'Alertas de riesgo',
            ],
        ]);
    }

    public function updatePlan(UpdatePlanRequest $request, PlanSuscripcion $plan, SaasAdminService $service): JsonResponse
    {
        $updated = $service->updatePlan($plan, $request->validated(), $request->user());

        return JsonApiResponse::success('Plan actualizado', 'Precios, límites y módulos quedaron guardados.', PlanResource::make($updated)->resolve($request));
    }
}
