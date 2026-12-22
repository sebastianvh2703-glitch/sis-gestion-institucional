<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalificacionCompetenciaPeriodo extends Model
{
    protected $table = 'calificaciones_competencia_periodo';
    protected $fillable = [
        'matricula_id', 'competencia_id', 'periodo_id', 'nivel_logro_literal', 'promedio_numerico',
        'conclusion_descriptiva', 'bloqueado',
    ];

    protected function casts(): array
    {
        return ['promedio_numerico' => 'decimal:2', 'bloqueado' => 'boolean'];
    }

    public function matricula(): BelongsTo { return $this->belongsTo(Matricula::class, 'matricula_id'); }
    public function competencia(): BelongsTo { return $this->belongsTo(Competencia::class, 'competencia_id'); }
    public function periodo(): BelongsTo { return $this->belongsTo(PeriodoEvaluacion::class, 'periodo_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('matricula', fn (Builder $enrollment) => $enrollment->forInstitution($institutionId));
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('periodo', fn (Builder $period) => $period->where('anio_escolar_id', $schoolYearId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('matricula.seccion', fn (Builder $section) => $section->forSede($sedeId));
    }
}
