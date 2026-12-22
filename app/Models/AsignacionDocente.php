<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AsignacionDocente extends Model
{
    protected $table = 'asignaciones_docentes';
    protected $fillable = ['seccion_id', 'malla_curricular_id', 'docente_id', 'es_titular', 'fecha_inicio', 'fecha_fin'];

    protected function casts(): array { return ['es_titular' => 'boolean', 'fecha_inicio' => 'date', 'fecha_fin' => 'date']; }
    public function seccion(): BelongsTo { return $this->belongsTo(Seccion::class); }
    public function malla(): BelongsTo { return $this->belongsTo(MallaCurricular::class, 'malla_curricular_id'); }
    public function docente(): BelongsTo { return $this->belongsTo(PersonalInstitucional::class, 'docente_id'); }
    public function horarios(): HasMany { return $this->hasMany(HorarioClase::class, 'asignacion_docente_id'); }
    public function asistencias(): HasMany { return $this->hasMany(Asistencia::class, 'asignacion_docente_id'); }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('seccion', fn (Builder $section) => $section->where('anio_escolar_id', $schoolYearId));
    }
    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('seccion', fn (Builder $section) => $section->forSede($sedeId));
    }
    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('seccion', fn (Builder $section) => $section->forInstitution($institutionId));
    }
}
