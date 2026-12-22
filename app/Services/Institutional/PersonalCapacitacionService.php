<?php

declare(strict_types=1);

namespace App\Services\Institutional;

use App\Models\Institucion;
use App\Models\PersonalCapacitacion;
use App\Models\PersonalInstitucional;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PersonalCapacitacionService
{
    public function list(Institucion $institution, int $personalId): array
    {
        return $this->personal($institution, $personalId)->capacitaciones()
            ->orderByDesc('fecha_obtencion')->orderByDesc('id')->get()->all();
    }

    /** @param array<string, mixed> $data */
    public function create(Institucion $institution, int $personalId, array $data): PersonalCapacitacion
    {
        $personal = $this->personal($institution, $personalId);
        $filePath = null;
        $file = $data['certificado'] ?? null;

        if ($file instanceof UploadedFile) {
            $filePath = $file->store('personal/certificados', 'local');
        }

        try {
            return DB::transaction(fn (): PersonalCapacitacion => $personal->capacitaciones()->create([
                'titulo' => trim($data['titulo']),
                'institucion_emisora' => $data['institucion_emisora'] ?? null,
                'horas_lectivas' => $data['horas_lectivas'] ?? null,
                'fecha_obtencion' => $data['fecha_obtencion'] ?? null,
                'archivo_certificado_path' => $filePath,
            ]));
        } catch (Throwable $exception) {
            if ($filePath !== null) Storage::disk('local')->delete($filePath);
            throw $exception;
        }
    }

    public function delete(Institucion $institution, int $personalId, int $trainingId): void
    {
        $training = $this->personal($institution, $personalId)->capacitaciones()->findOrFail($trainingId);
        $filePath = $training->archivo_certificado_path;

        DB::transaction(fn () => $training->delete());
        if ($filePath !== null) Storage::disk('local')->delete($filePath);
    }

    public function certificate(Institucion $institution, int $personalId, int $trainingId): PersonalCapacitacion
    {
        return $this->personal($institution, $personalId)->capacitaciones()->findOrFail($trainingId);
    }

    private function personal(Institucion $institution, int $personalId): PersonalInstitucional
    {
        return PersonalInstitucional::query()
            ->whereHas('sede', fn ($query) => $query->where('institucion_id', $institution->id))
            ->findOrFail($personalId);
    }
}
