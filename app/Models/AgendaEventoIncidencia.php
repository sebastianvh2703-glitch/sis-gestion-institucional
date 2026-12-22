<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaEventoIncidencia extends Model
{
    protected $table = 'agenda_eventos_incidencias';

    protected $fillable = [
        'matricula_id', 'autor_id', 'tipo', 'titulo', 'descripcion', 'sticker_codigo', 'fecha_evento',
        'fecha_entrega', 'requiere_firma_padre', 'firmado_por_apoderado_id', 'fecha_firma_lectura',
    ];

    protected function casts(): array
    {
        return [
            'fecha_evento' => 'date', 'fecha_entrega' => 'datetime', 'fecha_firma_lectura' => 'datetime',
            'requiere_firma_padre' => 'boolean',
        ];
    }

    public function matricula(): BelongsTo { return $this->belongsTo(Matricula::class, 'matricula_id'); }
    public function autor(): BelongsTo { return $this->belongsTo(User::class, 'autor_id'); }
    public function firmadoPorApoderado(): BelongsTo { return $this->belongsTo(Apoderado::class, 'firmado_por_apoderado_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('matricula', fn (Builder $matricula) => $matricula->forInstitution($institutionId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('matricula', fn (Builder $matricula) => $matricula->forSede($sedeId));
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('matricula', fn (Builder $matricula) => $matricula->forAnioEscolar($schoolYearId));
    }
}
