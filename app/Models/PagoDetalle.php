<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PagoDetalle extends Model
{
    protected $table = 'pago_detalles';
    protected $fillable = ['pago_id', 'cuenta_por_cobrar_id', 'monto_aplicado'];

    protected function casts(): array { return ['monto_aplicado' => 'decimal:2']; }

    public function pago(): BelongsTo { return $this->belongsTo(PagoRecibo::class, 'pago_id'); }
    public function cuenta(): BelongsTo { return $this->belongsTo(CuentaPorCobrar::class, 'cuenta_por_cobrar_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('pago.sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('pago', fn (Builder $pago) => $pago->where('sede_id', $sedeId));
    }
}
