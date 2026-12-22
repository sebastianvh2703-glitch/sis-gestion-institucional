<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NivelEducativo extends Model
{
    protected $table = 'niveles_educativos';

    protected $fillable = ['sede_id', 'codigo_modular', 'nombre', 'tipo_calificacion', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function sede(): BelongsTo { return $this->belongsTo(Sede::class); }
    public function grados(): HasMany { return $this->hasMany(Grado::class, 'nivel_id')->orderBy('orden'); }
    public function areas(): HasMany { return $this->hasMany(AreaCurricular::class, 'nivel_id')->orderBy('orden_libreta'); }
    public function escalasCalificacion(): HasMany { return $this->hasMany(EscalaCalificacion::class, 'nivel_id'); }

    public function scopeForSede(Builder $query, int $sedeId): Builder { return $query->where('sede_id', $sedeId); }
    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }
}
