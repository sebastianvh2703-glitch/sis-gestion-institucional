<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AreaCurricular extends Model
{
    protected $table = 'areas_curriculares';
    protected $fillable = ['nivel_id', 'codigo_siagie', 'nombre', 'abreviatura', 'es_oficial_minedu', 'orden_libreta'];

    protected function casts(): array { return ['es_oficial_minedu' => 'boolean', 'orden_libreta' => 'integer']; }
    public function nivel(): BelongsTo { return $this->belongsTo(NivelEducativo::class, 'nivel_id'); }
    public function mallas(): HasMany { return $this->hasMany(MallaCurricular::class, 'area_id'); }
    public function competencias(): HasMany { return $this->hasMany(Competencia::class, 'area_id')->orderBy('orden'); }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('nivel', fn (Builder $nivel) => $nivel->where('sede_id', $sedeId));
    }
    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('nivel.sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }
}
