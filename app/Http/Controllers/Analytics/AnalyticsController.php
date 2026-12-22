<?php

declare(strict_types=1);

namespace App\Http\Controllers\Analytics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Analytics\AnalyticsFilterRequest;
use App\Http\Resources\Analytics\AnalyticsDashboardResource;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class AnalyticsController extends Controller
{
    public function index(AnalyticsFilterRequest $request, AnalyticsService $service): Response
    {
        $institution = $this->institution($request->attributes->get('institution'));
        $options = $service->filterOptions(
            $institution,
            $request->validated(),
            $request->attributes->get('active_sede') instanceof Sede ? $request->attributes->get('active_sede') : null,
            $request->attributes->get('active_school_year') instanceof AnioEscolar ? $request->attributes->get('active_school_year') : null,
        );

        return response()->view('analytics.index', [
            'filterOptions' => $options,
            'dataUrl' => route('analytics.data'),
            'exportUrl' => route('analytics.export'),
        ]);
    }

    public function data(AnalyticsFilterRequest $request, AnalyticsService $service): JsonResponse
    {
        $institution = $this->institution($request->attributes->get('institution'));
        $payload = $service->dashboard(
            $institution,
            $request->validated(),
            $request->attributes->get('active_sede') instanceof Sede ? $request->attributes->get('active_sede') : null,
            $request->attributes->get('active_school_year') instanceof AnioEscolar ? $request->attributes->get('active_school_year') : null,
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'title' => 'Analítica actualizada',
            'message' => 'Los indicadores corresponden a los filtros seleccionados.',
            'data' => (new AnalyticsDashboardResource($payload))->resolve($request),
        ]);
    }

    public function export(AnalyticsFilterRequest $request, AnalyticsService $service): Response
    {
        $institution = $this->institution($request->attributes->get('institution'));
        $payload = $service->dashboard(
            $institution,
            $request->validated(),
            $request->attributes->get('active_sede') instanceof Sede ? $request->attributes->get('active_sede') : null,
            $request->attributes->get('active_school_year') instanceof AnioEscolar ? $request->attributes->get('active_school_year') : null,
            $request->user(),
        );
        $filename = 'aulacore-analitica-'.($payload['filters']['year'] ?? 'sin-anio').'.csv';

        return response($service->exportCsv($payload), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function institution(mixed $value): Institucion
    {
        abort_unless($value instanceof Institucion, 403, 'No hay una institución activa en el contexto.');

        return $value;
    }
}
