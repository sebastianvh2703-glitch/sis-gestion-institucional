<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academic;

use App\Http\Requests\Academic\SiagieActaRequest;
use App\Http\Requests\Academic\SiagieNominaRequest;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use App\Services\Academic\SiagieExportService;
use Illuminate\Http\Response;
use Illuminate\View\View;

final class SiagieExportController extends AcademicController
{
    public function nomina(SiagieNominaRequest $request, int $seccion, SiagieExportService $service): View
    {
        [$institution, $site, $year] = $this->context($request);
        $report = $service->nomina($institution, $site, $year, $request->user(), $seccion, 'html');

        return view('academic.siagie.nomina', [
            'report' => $report,
            'csvUrl' => route('academic.siagie.nomina.csv', ['seccion' => $seccion]),
        ]);
    }

    public function nominaCsv(SiagieNominaRequest $request, int $seccion, SiagieExportService $service): Response
    {
        [$institution, $site, $year] = $this->context($request);
        $report = $service->nomina($institution, $site, $year, $request->user(), $seccion, 'csv');

        return $this->csvResponse(
            $service->nominaCsv($report),
            'nomina-siagie-'.$year->anio.'-'.$seccion.'.csv',
        );
    }

    public function acta(SiagieActaRequest $request, int $seccion, SiagieExportService $service): View
    {
        [$institution, $site, $year] = $this->context($request);
        $periodId = $request->validated('periodo_id');
        $report = $service->acta(
            $institution,
            $site,
            $year,
            $request->user(),
            $seccion,
            $periodId === null ? null : (int) $periodId,
            'html',
        );

        return view('academic.siagie.acta', [
            'report' => $report,
            'sectionId' => $seccion,
            'csvUrl' => route('academic.siagie.acta.csv', ['seccion' => $seccion] + $request->query()),
        ]);
    }

    public function actaCsv(SiagieActaRequest $request, int $seccion, SiagieExportService $service): Response
    {
        [$institution, $site, $year] = $this->context($request);
        $periodId = $request->validated('periodo_id');
        $report = $service->acta(
            $institution,
            $site,
            $year,
            $request->user(),
            $seccion,
            $periodId === null ? null : (int) $periodId,
            'csv',
        );

        return $this->csvResponse(
            $service->actaCsv($report),
            'acta-siagie-'.$year->anio.'-'.$seccion.($periodId === null ? '-anual' : '-periodo-'.$periodId).'.csv',
        );
    }

    /** @return array{0:Institucion,1:Sede,2:AnioEscolar} */
    private function context(SiagieNominaRequest|SiagieActaRequest $request): array
    {
        $institution = $this->institution($request);
        $site = $this->activeSede($request);
        $year = $this->activeSchoolYear($request);

        return [$institution, $site, $year];
    }

    private function csvResponse(string $content, string $filename): Response
    {
        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
