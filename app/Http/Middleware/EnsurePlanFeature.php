<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Institucion;
use App\Services\Institutional\PlanFeatureAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlanFeature
{
    public function __construct(private readonly PlanFeatureAccess $features) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');
        $this->features->abortUnlessAllowed($institution, $feature, $request);

        return $next($request);
    }
}
