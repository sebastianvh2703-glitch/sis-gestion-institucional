<?php

declare(strict_types=1);

namespace App\Services\Institutional;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\Institucion;
use App\Models\SuscripcionInstitucion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class InstitutionConfigurationService
{
    /** @param array<string, mixed> $data */
    public function update(Institucion $institution, array $data, ?UploadedFile $logo, bool $isSuperAdmin = false): Institucion
    {
        if ($logo !== null && ! $this->whiteLabelEnabled($institution, $isSuperAdmin)) {
            throw new InstitutionalRuleViolation(
                'La carga de logotipo y personalización avanzada está disponible desde el plan Pro.',
                'Función disponible en Pro',
                403,
                ['feature' => 'marca_blanca'],
            );
        }

        $oldPath = $institution->logo_path;
        $newPath = null;

        try {
            DB::transaction(function () use ($institution, $data, $logo, &$newPath): void {
                $attributes = Arr::only($data, [
                    'razon_social',
                    'nombre_comercial',
                    'codigo_modular_general',
                    'direccion_fiscal',
                    'telefono',
                    'email_contacto',
                ]);
                $configuration = $data['configuracion'];
                $configuration['redondeo'] = (int) $configuration['redondeo'];
                $attributes['configuracion_json'] = array_replace(
                    $institution->configuracion_json ?? [],
                    $configuration,
                );

                if ($logo !== null) {
                    $newPath = $logo->store('instituciones/logos', 'public');
                    if (! is_string($newPath)) {
                        throw new \RuntimeException('No se pudo almacenar el archivo del logotipo.');
                    }
                    $attributes['logo_path'] = $newPath;
                }

                $institution->fill($attributes)->save();
            });
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath !== null && $oldPath !== null && $oldPath !== $newPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return $institution->refresh();
    }

    public function whiteLabelEnabled(Institucion $institution, bool $isSuperAdmin = false): bool
    {
        if ($isSuperAdmin) {
            return true;
        }

        $subscription = $this->currentSubscription($institution);

        return (bool) ($subscription?->plan?->marca_blanca ?? false);
    }

    private function currentSubscription(Institucion $institution): ?SuscripcionInstitucion
    {
        return $institution->suscripciones()
            ->with('plan')
            ->whereIn('estado', ['trial', 'activa', 'por_vencer'])
            ->whereDate('fecha_inicio', '<=', today())
            ->where(fn ($query) => $query->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', today()))
            ->whereHas('plan', fn ($query) => $query->where('activo', true))
            ->orderByDesc('fecha_inicio')
            ->first();
    }
}
