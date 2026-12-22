<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlertaRiesgoEstudiantil extends Model
{
    protected $table = 'alertas_riesgo_estudiantil';

    protected $fillable = [
        'matricula_id', 'tipo_riesgo', 'nivel_severidad', 'puntaje_riesgo', 'factores_detectados_json',
        'origen_deteccion', 'estado_atencion', 'responsable_atencion_id',
    ];

    protected function casts(): array
    {
        return ['puntaje_riesgo' => 'decimal:2', 'factores_detectados_json' => 'array'];
    }

    public function matricula(): BelongsTo { return $this->belongsTo(Matricula::class, 'matricula_id'); }
    public function responsable(): BelongsTo { return $this->belongsTo(User::class, 'responsable_atencion_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('matricula', fn (Builder $matricula) => $matricula->forInstitution($institutionId));
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('matricula', fn (Builder $matricula) => $matricula->forAnioEscolar($schoolYearId));
    }
}
