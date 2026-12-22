<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CriterioEvaluacion extends Model
{
    protected $table = 'criterios_evaluacion';
    protected $fillable = ['malla_curricular_id', 'competencia_id', 'periodo_id', 'tipo_matriz', 'nombre', 'peso_porcentual', 'orden'];

    protected function casts(): array { return ['peso_porcentual' => 'decimal:2', 'orden' => 'integer']; }
    public function malla(): BelongsTo { return $this->belongsTo(MallaCurricular::class, 'malla_curricular_id'); }
    public function competencia(): BelongsTo { return $this->belongsTo(Competencia::class, 'competencia_id'); }
    public function periodo(): BelongsTo { return $this->belongsTo(PeriodoEvaluacion::class, 'periodo_id'); }
    public function calificaciones(): HasMany { return $this->hasMany(CalificacionDetalle::class, 'criterio_evaluacion_id'); }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('malla', fn (Builder $mesh) => $mesh->where('anio_escolar_id', $schoolYearId));
    }
    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('malla', fn (Builder $mesh) => $mesh->forSede($sedeId));
    }
    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('malla', fn (Builder $mesh) => $mesh->forInstitution($institutionId));
    }
}
