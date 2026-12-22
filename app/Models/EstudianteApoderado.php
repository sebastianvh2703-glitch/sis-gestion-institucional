<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class EstudianteApoderado extends Pivot
{
    protected $table = 'estudiante_apoderado';
    protected $primaryKey = 'id';
    public $incrementing = true;

    protected $fillable = [
        'estudiante_id',
        'apoderado_id',
        'parentesco',
        'es_responsable_economico',
        'es_contacto_emergencia',
        'autorizado_recojo',
        'vive_con_estudiante',
    ];

    protected function casts(): array
    {
        return [
            'es_responsable_economico' => 'boolean',
            'es_contacto_emergencia' => 'boolean',
            'autorizado_recojo' => 'boolean',
            'vive_con_estudiante' => 'boolean',
        ];
    }

    public function estudiante(): BelongsTo { return $this->belongsTo(Estudiante::class, 'estudiante_id'); }
    public function apoderado(): BelongsTo { return $this->belongsTo(Apoderado::class, 'apoderado_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('estudiante', fn (Builder $student) => $student->where('institucion_id', $institutionId))
            ->whereHas('apoderado', fn (Builder $guardian) => $guardian->where('institucion_id', $institutionId));
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('estudiante.matriculas', fn (Builder $matricula) => $matricula
            ->where('anio_escolar_id', $schoolYearId));
    }
}
