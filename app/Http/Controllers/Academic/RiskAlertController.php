<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Risk\RiskIndexRequest;
use App\Http\Requests\Risk\RunRiskScanRequest;
use App\Http\Requests\Risk\UpdateRiskAlertRequest;
use App\Http\Resources\Risk\RiskAlertResource;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Services\Risk\RiskAlertService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class RiskAlertController extends Controller
{
    public function index(RiskIndexRequest $request, RiskAlertService $service): View
    {
        $institution = $this->institution($request);
        $year = $this->year($request);
        $data = $service->overview($institution, $year, $request->validated());
        $data['alerts']->setCollection(collect(RiskAlertResource::collection($data['alerts']->getCollection())->resolve($request)));

        return view('academic.risk-alerts.index', $data + [
            'scanUrl' => route('academic.risk-alerts.scan'),
            'updateBase' => url('/academica/alertas-riesgo'),
        ]);
    }

    public function scan(RunRiskScanRequest $request, RiskAlertService $service): JsonResponse
    {
        $result = $service->scan($this->institution($request), $this->year($request), $request->user());

        return JsonApiResponse::success(
            'Análisis completado',
            "Se revisaron {$result['checked']} matrículas; se generaron {$result['created']} alertas y se actualizaron {$result['updated']}.",
            $result,
        );
    }

    public function update(UpdateRiskAlertRequest $request, int $alerta, RiskAlertService $service): JsonResponse
    {
        $record = $service->update($this->institution($request), $this->year($request), $alerta, $request->validated(), $request->user());

        return JsonApiResponse::success('Alerta actualizada', 'El seguimiento quedó guardado.', RiskAlertResource::make($record)->resolve($request));
    }

    private function institution(RiskIndexRequest|RunRiskScanRequest|UpdateRiskAlertRequest $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');
        return $institution;
    }

    private function year(RiskIndexRequest|RunRiskScanRequest|UpdateRiskAlertRequest $request): AnioEscolar
    {
        $year = $request->attributes->get('active_school_year');
        abort_unless($year instanceof AnioEscolar, 422, 'Activa un año escolar antes de revisar alertas.');
        return $year;
    }
}
