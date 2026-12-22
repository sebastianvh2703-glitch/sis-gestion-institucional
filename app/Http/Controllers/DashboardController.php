<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\PersonalInstitucional;
use App\Services\Portal\PortalService;
use App\Support\QuotaUsage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, PortalService $portal): View
    {
        /** @var Institucion|null $institucion */
        $institucion = $request->attributes->get('institution');
        $sede = $request->attributes->get('active_sede');
        $anioEscolar = $request->attributes->get('active_school_year');
        $suscripcion = $request->attributes->get('active_subscription');

        if ($institucion !== null) {
            $portalDashboard = $portal->dashboard($request->user(), $institucion, $anioEscolar);
            if ($portalDashboard !== null) {
                return view('dashboard', [
                    'portalDashboard' => $portalDashboard,
                    'sedeActiva' => $sede,
                    'anioEscolarActivo' => $anioEscolar,
                    'suscripcion' => $suscripcion,
                ]);
            }
        }

        $sedesCount = $institucion?->sedes()->where('activo', true)->count() ?? 0;
        $personalCount = $institucion
            ? PersonalInstitucional::query()
                ->where('estado_laboral', 'activo')
                ->whereHas('sede', fn ($query) => $query->where('institucion_id', $institucion->id))
                ->count()
            : 0;
        $periodoAbierto = $anioEscolar?->periodos()
            ->where('estado', 'abierto')
            ->orderBy('numero_orden')
            ->first();

        $activeStudentsCount = $institucion && $anioEscolar
            ? Matricula::query()->forInstitution((int) $institucion->id)
                ->forAnioEscolar((int) $anioEscolar->id)
                ->whereIn('estado', ['pre_matriculado', 'matriculado'])
                ->distinct()->count('estudiante_id')
            : 0;
        $studentLimitOverride = $suscripcion?->limites_override_json['max_estudiantes'] ?? null;
        $studentLimit = $suscripcion?->plan
            ? (is_numeric($studentLimitOverride)
                ? max(0, (int) $studentLimitOverride)
                : (int) $suscripcion->plan->max_estudiantes)
            : null;
        $studentQuotaPercent = QuotaUsage::percentage($activeStudentsCount, $studentLimit);

        $checklist = [
            [
                'title' => 'Perfil institucional',
                'detail' => 'Razón social y RUC registrados',
                'done' => $institucion !== null && filled($institucion->ruc) && filled($institucion->razon_social),
                'icon' => 'fa-building-columns',
            ],
            [
                'title' => 'Sedes habilitadas',
                'detail' => 'Al menos una sede activa para operar',
                'done' => $sedesCount > 0,
                'icon' => 'fa-school',
            ],
            [
                'title' => 'Año escolar activo',
                'detail' => $anioEscolar?->nombre ?? 'Selecciona o crea un año escolar',
                'done' => $anioEscolar !== null,
                'icon' => 'fa-calendar-days',
            ],
            [
                'title' => 'Período de notas abierto',
                'detail' => $periodoAbierto?->nombre ?? 'Aún no hay un período abierto',
                'done' => $periodoAbierto !== null,
                'icon' => 'fa-book-open',
            ],
        ];

        $checklistCompletado = collect($checklist)->where('done', true)->count();

        return view('dashboard', [
            'sedeActiva' => $sede,
            'anioEscolarActivo' => $anioEscolar,
            'suscripcion' => $suscripcion,
            'sedesCount' => $sedesCount,
            'personalCount' => $personalCount,
            'activeStudentsCount' => $activeStudentsCount,
            'studentLimit' => $studentLimit,
            'studentQuotaPercent' => $studentQuotaPercent,
            'studentQuotaLabel' => QuotaUsage::label($studentQuotaPercent),
            'studentQuotaBarWidth' => QuotaUsage::barWidth($studentQuotaPercent),
            'periodoAbierto' => $periodoAbierto,
            'checklist' => $checklist,
            'checklistCompletado' => $checklistCompletado,
            'portalDashboard' => null,
        ]);
    }
}
