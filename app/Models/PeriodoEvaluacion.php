<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodoEvaluacion extends Model
{
    protected $table = 'periodos_evaluacion';

    protected $fillable = [
        'anio_escolar_id',
        'tipo_periodo',
        'nombre',
        'numero_orden',
        'fecha_inicio',
        'fecha_fin',
        'fecha_cierre_notas',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'numero_orden' => 'integer',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'fecha_cierre_notas' => 'datetime',
        ];
    }

    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    public function criterios(): HasMany
    {
        return $this->hasMany(CriterioEvaluacion::class, 'periodo_id');
    }

    public function calificacionesConsolidadas(): HasMany
    {
        return $this->hasMany(CalificacionCompetenciaPeriodo::class, 'periodo_id');
    }
}
