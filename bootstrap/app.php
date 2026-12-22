<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Http\Middleware\SetInstitutionalContext;
use App\Http\Middleware\EnsurePlanFeature;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Exceptions\InstitutionalRuleViolation;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->alias([
            'institutional.context' => SetInstitutionalContext::class,
            'plan.feature' => EnsurePlanFeature::class,
            'superadmin.only' => EnsureSuperAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (InstitutionalRuleViolation $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'success' => false,
                'title' => $exception->title,
                'message' => $exception->getMessage(),
                'data' => $exception->data,
            ], $exception->status);
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'success' => false,
                'title' => 'Acceso denegado',
                'message' => 'No tienes permiso para realizar esta acción.',
                'data' => [],
            ], 403);
        });

        $exceptions->render(function (ModelNotFoundException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'success' => false,
                'title' => 'Registro no encontrado',
                'message' => 'El registro solicitado no existe o no pertenece a la institución activa.',
                'data' => [],
            ], 404);
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            $status = $exception->getStatusCode();
            $title = match ($status) {
                400 => 'Solicitud incorrecta',
                403 => 'Acceso denegado',
                404 => 'Registro no encontrado',
                422 => 'No se puede completar la operación',
                default => 'No se pudo completar la solicitud',
            };
            $message = match ($status) {
                403 => 'No tienes permiso para realizar esta acción.',
                404 => 'El recurso solicitado no existe o no pertenece a la institución activa.',
                default => $exception->getMessage() ?: 'La solicitud no pudo ser procesada.',
            };

            return response()->json([
                'success' => false,
                'title' => $title,
                'message' => $message,
                'data' => [],
            ], $status);
        });
    })->create();
