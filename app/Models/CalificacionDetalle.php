<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalificacionDetalle extends Model
{
    protected $table = 'calificaciones_detalle';
    protected $fillable = [
        'matricula_id', 'criterio_evaluacion_id', 'valor_literal', 'valor_numerico', 'comentario_docente',
        'origen', 'es_extemporanea', 'docente_registro_id',
    ];

    protected function casts(): array
    {
        return ['valor_numerico' => 'decimal:2', 'es_extemporanea' => 'boolean'];
    }

    public function matricula(): BelongsTo { return $this->belongsTo(Matricula::class, 'matricula_id'); }
    public function criterio(): BelongsTo { return $this->belongsTo(CriterioEvaluacion::class, 'criterio_evaluacion_id'); }
    public function docenteRegistro(): BelongsTo { return $this->belongsTo(User::class, 'docente_registro_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('matricula', fn (Builder $enrollment) => $enrollment->forInstitution($institutionId));
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('matricula', fn (Builder $enrollment) => $enrollment->where('anio_escolar_id', $schoolYearId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('matricula.seccion', fn (Builder $section) => $section->forSede($sedeId));
    }
}
