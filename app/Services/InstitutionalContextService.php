<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Http\Request;

class InstitutionalContextService
{
    public function selectSede(Request $request, User $user, int $sedeId): Sede
    {
        $institucion = $this->institutionFromRequest($request, $user);
        $sede = $institucion->sedes()->where('activo', true)->findOrFail($sedeId);

        $request->session()->put('sede_activa_id', $sede->id);

        return $sede;
    }

    public function selectAnioEscolar(Request $request, User $user, int $anioId): AnioEscolar
    {
        $institucion = $this->institutionFromRequest($request, $user);
        $anio = $institucion->aniosEscolares()
            ->where('estado', 'activo')
            ->findOrFail($anioId);

        $request->session()->put('anio_escolar_activo_id', $anio->id);

        return $anio;
    }

    private function institutionFromRequest(Request $request, User $user): Institucion
    {
        $institucion = $request->attributes->get('institution');

        abort_unless($institucion instanceof Institucion, 404, 'No hay una institución activa en el contexto.');
        abort_if(! $user->es_superadmin && (int) $user->institucion_id !== (int) $institucion->id, 403);

        return $institucion;
    }
}
