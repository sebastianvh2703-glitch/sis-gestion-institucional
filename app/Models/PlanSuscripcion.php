<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanSuscripcion extends Model
{
    protected $table = 'planes_suscripcion';

    protected $fillable = [
        'slug',
        'nombre',
        'precio_mensual',
        'precio_anual',
        'max_sedes',
        'max_estudiantes',
        'max_almacenamiento_mb',
        'marca_blanca',
        'modulos_habilitados_json',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'precio_mensual' => 'decimal:2',
            'precio_anual' => 'decimal:2',
            'marca_blanca' => 'boolean',
            'modulos_habilitados_json' => 'array',
            'activo' => 'boolean',
        ];
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(SuscripcionInstitucion::class, 'plan_id');
    }
}
