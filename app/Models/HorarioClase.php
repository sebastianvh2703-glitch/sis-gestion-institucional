<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HorarioClase extends Model
{
    protected $table = 'horarios_clases';
    protected $fillable = ['asignacion_docente_id', 'dia_semana', 'hora_inicio', 'hora_fin', 'aula', 'meet_link'];

    protected function casts(): array { return ['dia_semana' => 'integer']; }
    public function asignacion(): BelongsTo { return $this->belongsTo(AsignacionDocente::class, 'asignacion_docente_id'); }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('asignacion', fn (Builder $assignment) => $assignment->forAnioEscolar($schoolYearId));
    }
    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('asignacion', fn (Builder $assignment) => $assignment->forSede($sedeId));
    }
    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('asignacion', fn (Builder $assignment) => $assignment->forInstitution($institutionId));
    }
}
