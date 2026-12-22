<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoMatricula extends Model
{
    protected $table = 'movimientos_matricula';

    protected $fillable = [
        'matricula_id',
        'seccion_origen_id',
        'seccion_destino_id',
        'tipo_movimiento',
        'motivo',
        'fecha_efectiva',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return ['fecha_efectiva' => 'date'];
    }

    public function matricula(): BelongsTo { return $this->belongsTo(Matricula::class, 'matricula_id'); }
    public function seccionOrigen(): BelongsTo { return $this->belongsTo(Seccion::class, 'seccion_origen_id'); }
    public function seccionDestino(): BelongsTo { return $this->belongsTo(Seccion::class, 'seccion_destino_id'); }
    public function usuario(): BelongsTo { return $this->belongsTo(User::class, 'usuario_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('matricula', fn (Builder $enrollment) => $enrollment->forInstitution($institutionId));
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('matricula', fn (Builder $enrollment) => $enrollment->where('anio_escolar_id', $schoolYearId));
    }
}
