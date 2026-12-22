<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Competencia extends Model
{
    protected $table = 'competencias';
    protected $fillable = ['area_id', 'codigo_siagie', 'nombre', 'descripcion', 'orden', 'activo'];

    protected function casts(): array { return ['orden' => 'integer', 'activo' => 'boolean']; }
    public function area(): BelongsTo { return $this->belongsTo(AreaCurricular::class, 'area_id'); }
    public function criterios(): HasMany { return $this->hasMany(CriterioEvaluacion::class, 'competencia_id'); }
    public function calificacionesConsolidadas(): HasMany { return $this->hasMany(CalificacionCompetenciaPeriodo::class, 'competencia_id'); }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('area.nivel', fn (Builder $nivel) => $nivel->where('sede_id', $sedeId));
    }
    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('area.nivel.sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }
}
