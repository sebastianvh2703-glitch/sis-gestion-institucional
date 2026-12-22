<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MallaCurricular extends Model
{
    protected $table = 'malla_curricular';
    protected $fillable = ['anio_escolar_id', 'grado_id', 'area_id', 'horas_semanales', 'peso_area', 'se_promedia'];

    protected function casts(): array { return ['horas_semanales' => 'integer', 'peso_area' => 'decimal:2', 'se_promedia' => 'boolean']; }
    public function anioEscolar(): BelongsTo { return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id'); }
    public function grado(): BelongsTo { return $this->belongsTo(Grado::class); }
    public function area(): BelongsTo { return $this->belongsTo(AreaCurricular::class, 'area_id'); }
    public function criterios(): HasMany { return $this->hasMany(CriterioEvaluacion::class, 'malla_curricular_id'); }
    public function asignaciones(): HasMany { return $this->hasMany(AsignacionDocente::class, 'malla_curricular_id'); }
    public function calificacionesFinales(): HasMany { return $this->hasMany(CalificacionFinalArea::class, 'malla_curricular_id'); }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder { return $query->where('anio_escolar_id', $schoolYearId); }
    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('grado.nivel', fn (Builder $nivel) => $nivel->where('sede_id', $sedeId))
            ->whereHas('area.nivel', fn (Builder $nivel) => $nivel->where('sede_id', $sedeId));
    }
    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('anioEscolar', fn (Builder $year) => $year->where('institucion_id', $institutionId))
            ->whereHas('grado.nivel.sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId))
            ->whereHas('area.nivel.sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }
}
