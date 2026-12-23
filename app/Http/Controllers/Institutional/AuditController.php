<?php

declare(strict_types=1);

namespace App\Http\Controllers\Institutional;

use App\Http\Controllers\Controller;
use App\Http\Requests\Audit\AuditDetailRequest;
use App\Http\Requests\Audit\AuditIndexRequest;
use App\Http\Requests\Audit\AuditTableRequest;
use App\Http\Resources\Audit\AuditEventResource;
use App\Models\Institucion;
use App\Services\Audit\AuditService;
use App\Support\JsonApiResponse;
use App\Support\DataTableParameters;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(AuditIndexRequest $request, AuditService $service): View
    {
        $global = (bool) $request->user()->es_superadmin;
        $institution = $global ? null : $request->attributes->get('institution');
        abort_unless($global || $institution instanceof Institucion, 403);
        $data = $service->page($institution, $request->validated(), $global);

        return view('institutional.audit.index', $data + [
            'detailBase' => url('/institucional/auditoria'), 'global' => $global,
            'dataUrl' => route('institutional.audit.data'),
            'filters' => $request->validated(),
        ]);
    }

    public function data(AuditTableRequest $request, AuditService $service): JsonResponse
    {
        $global = (bool) $request->user()->es_superadmin;
        $institution = $global ? null : $request->attributes->get('institution');
        abort_unless($global || $institution instanceof Institucion, 403);
        $columns = $global
            ? [0 => 'institucion_id', 1 => 'created_at', 2 => 'accion', 3 => 'tabla_afectada', 4 => 'user_id']
            : [0 => 'created_at', 1 => 'accion', 2 => 'tabla_afectada', 3 => 'user_id'];

        return response()->json($service->dataTable(
            $institution,
            $request->validated(),
            $global,
            DataTableParameters::fromRequest($request, $columns, 'created_at', 'desc'),
        ));
    }

    public function show(AuditDetailRequest $request, int $event, AuditService $service): JsonResponse
    {
        $global = (bool) $request->user()->es_superadmin;
        $institution = $global ? null : $request->attributes->get('institution');
        abort_unless($global || $institution instanceof Institucion, 403);
        $record = $service->find($institution, $event, $global);

        return JsonApiResponse::success('Detalle de auditoría', 'Valores registrados para este evento.', AuditEventResource::make($record)->resolve($request));
    }
}
