<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Seccion extends Model
{
    protected $table = 'secciones';
    protected $fillable = ['anio_escolar_id', 'grado_id', 'tutor_id', 'nombre', 'aforo_maximo', 'turno', 'aula_fisica', 'google_classroom_id', 'activo'];

    protected function casts(): array { return ['aforo_maximo' => 'integer', 'activo' => 'boolean']; }
    public function anioEscolar(): BelongsTo { return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id'); }
    public function grado(): BelongsTo { return $this->belongsTo(Grado::class); }
    public function tutor(): BelongsTo { return $this->belongsTo(PersonalInstitucional::class, 'tutor_id'); }
    public function asignaciones(): HasMany { return $this->hasMany(AsignacionDocente::class); }
    public function matriculas(): HasMany { return $this->hasMany(Matricula::class, 'seccion_id'); }
    public function comunicados(): HasMany { return $this->hasMany(ComunicadoNoticia::class, 'seccion_id'); }
    public function conversacionesChat(): HasMany { return $this->hasMany(ChatConversacion::class, 'seccion_id'); }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder { return $query->where('anio_escolar_id', $schoolYearId); }
    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('grado.nivel', fn (Builder $nivel) => $nivel->where('sede_id', $sedeId));
    }
    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('anioEscolar', fn (Builder $year) => $year->where('institucion_id', $institutionId))
            ->whereHas('grado.nivel.sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }
}
