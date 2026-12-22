<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grado extends Model
{
    protected $table = 'grados';
    protected $fillable = ['nivel_id', 'codigo_siagie', 'nombre', 'orden', 'edad_normativa'];

    protected function casts(): array { return ['orden' => 'integer', 'edad_normativa' => 'integer']; }
    public function nivel(): BelongsTo { return $this->belongsTo(NivelEducativo::class, 'nivel_id'); }
    public function secciones(): HasMany { return $this->hasMany(Seccion::class); }
    public function mallas(): HasMany { return $this->hasMany(MallaCurricular::class, 'grado_id'); }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('nivel', fn (Builder $nivel) => $nivel->where('sede_id', $sedeId));
    }
    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('nivel.sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }
}
