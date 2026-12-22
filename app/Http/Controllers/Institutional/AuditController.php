<?php

declare(strict_types=1);

namespace App\Http\Controllers\Institutional;

use App\Http\Controllers\Controller;
use App\Http\Requests\Audit\AuditDetailRequest;
use App\Http\Requests\Audit\AuditIndexRequest;
use App\Http\Resources\Audit\AuditEventResource;
use App\Models\Institucion;
use App\Services\Audit\AuditService;
use App\Support\JsonApiResponse;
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
        $data['events'] = AuditEventResource::collection($data['events'])->resolve($request);

        return view('institutional.audit.index', $data + [
            'detailBase' => url('/institucional/auditoria'), 'global' => $global,
            'filters' => $request->validated(),
        ]);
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
