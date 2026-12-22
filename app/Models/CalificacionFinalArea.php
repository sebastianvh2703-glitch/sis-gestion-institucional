<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalificacionFinalArea extends Model
{
    protected $table = 'calificaciones_finales_area';
    protected $fillable = [
        'matricula_id', 'malla_curricular_id', 'calificacion_anual_literal', 'calificacion_anual_numerica',
        'requiere_recuperacion', 'nota_recuperacion_literal', 'nota_recuperacion_numerica',
        'calificacion_final_acta', 'estado_final',
    ];

    protected function casts(): array
    {
        return [
            'calificacion_anual_numerica' => 'decimal:2',
            'nota_recuperacion_numerica' => 'decimal:2',
            'requiere_recuperacion' => 'boolean',
        ];
    }

    public function matricula(): BelongsTo { return $this->belongsTo(Matricula::class, 'matricula_id'); }
    public function malla(): BelongsTo { return $this->belongsTo(MallaCurricular::class, 'malla_curricular_id'); }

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
