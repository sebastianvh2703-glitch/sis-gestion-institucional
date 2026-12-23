<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConceptoCobro extends Model
{
    protected $table = 'conceptos_cobro';

    protected $fillable = [
        'institucion_id', 'codigo_interno', 'nombre', 'tipo', 'monto_base', 'afecto_mora',
        'mora_diaria', 'codigo_producto_sunat', 'tipo_afectacion_igv', 'activo',
    ];

    protected function casts(): array
    {
        return ['monto_base' => 'decimal:2', 'mora_diaria' => 'decimal:2', 'afecto_mora' => 'boolean', 'activo' => 'boolean'];
    }

    public function institucion(): BelongsTo { return $this->belongsTo(Institucion::class); }
    public function cuentas(): HasMany { return $this->hasMany(CuentaPorCobrar::class, 'concepto_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->where('institucion_id', $institutionId);
    }
}
