<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuscripcionInstitucion extends Model
{
    protected $table = 'suscripciones_institucion';

    protected $fillable = [
        'institucion_id',
        'plan_id',
        'ciclo',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'limites_override_json',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'limites_override_json' => 'array',
        ];
    }

    public function institucion(): BelongsTo
    {
        return $this->belongsTo(Institucion::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanSuscripcion::class, 'plan_id');
    }
}
