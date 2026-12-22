<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProveedorEgreso extends Model
{
    protected $table = 'proveedores_egresos';
    protected $fillable = [
        'sede_id', 'caja_id', 'ruc_proveedor', 'razon_social_proveedor', 'concepto_egreso',
        'tipo_documento_sustento', 'numero_documento', 'monto', 'fecha_egreso', 'usuario_registro_id',
    ];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2', 'fecha_egreso' => 'date'];
    }

    public function sede(): BelongsTo { return $this->belongsTo(Sede::class); }
    public function caja(): BelongsTo { return $this->belongsTo(CajaChica::class, 'caja_id'); }
    public function usuarioRegistro(): BelongsTo { return $this->belongsTo(User::class, 'usuario_registro_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder { return $query->where('sede_id', $sedeId); }
}
