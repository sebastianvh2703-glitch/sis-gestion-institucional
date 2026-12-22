<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asistencia extends Model
{
    protected $table = 'asistencias';
    protected $fillable = [
        'matricula_id', 'fecha', 'asignacion_docente_id', 'estado', 'hora_registro', 'origen', 'observacion', 'usuario_registro_id',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function matricula(): BelongsTo { return $this->belongsTo(Matricula::class, 'matricula_id'); }
    public function asignacion(): BelongsTo { return $this->belongsTo(AsignacionDocente::class, 'asignacion_docente_id'); }
    public function usuarioRegistro(): BelongsTo { return $this->belongsTo(User::class, 'usuario_registro_id'); }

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
