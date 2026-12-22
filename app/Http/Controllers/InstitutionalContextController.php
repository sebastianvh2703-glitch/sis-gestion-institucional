<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Context\SelectAnioEscolarRequest;
use App\Http\Requests\Context\SelectSedeRequest;
use App\Services\InstitutionalContextService;
use Illuminate\Http\JsonResponse;

class InstitutionalContextController extends Controller
{
    public function selectSede(
        SelectSedeRequest $request,
        InstitutionalContextService $contextService,
    ): JsonResponse {
        $sede = $contextService->selectSede(
            $request,
            $request->user(),
            (int) $request->validated('sede_id'),
        );

        return response()->json([
            'success' => true,
            'title' => 'Sede actualizada',
            'message' => "El contexto ahora corresponde a {$sede->nombre}.",
            'data' => ['sede_id' => $sede->id],
        ]);
    }

    public function selectAnioEscolar(
        SelectAnioEscolarRequest $request,
        InstitutionalContextService $contextService,
    ): JsonResponse {
        $anio = $contextService->selectAnioEscolar(
            $request,
            $request->user(),
            (int) $request->validated('anio_escolar_id'),
        );

        return response()->json([
            'success' => true,
            'title' => 'Año escolar actualizado',
            'message' => "El contexto ahora corresponde a {$anio->nombre}.",
            'data' => ['anio_escolar_id' => $anio->id],
        ]);
    }
}
