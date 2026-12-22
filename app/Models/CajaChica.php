<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CajaChica extends Model
{
    protected $table = 'cajas_chicas';

    protected $fillable = [
        'sede_id', 'usuario_cajero_id', 'fecha_apertura', 'fecha_cierre', 'monto_inicial',
        'monto_sistema_cierre', 'monto_fisico_declarado', 'estado', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_apertura' => 'datetime', 'fecha_cierre' => 'datetime',
            'monto_inicial' => 'decimal:2', 'monto_sistema_cierre' => 'decimal:2', 'monto_fisico_declarado' => 'decimal:2',
        ];
    }

    public function sede(): BelongsTo { return $this->belongsTo(Sede::class); }
    public function cajero(): BelongsTo { return $this->belongsTo(User::class, 'usuario_cajero_id'); }
    public function pagos(): HasMany { return $this->hasMany(PagoRecibo::class, 'caja_id'); }
    public function egresos(): HasMany { return $this->hasMany(ProveedorEgreso::class, 'caja_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->where('sede_id', $sedeId);
    }
}
