<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PagoRecibo extends Model
{
    protected $table = 'pagos_recibos';

    protected $fillable = [
        'sede_id', 'caja_id', 'apoderado_pagador_id', 'numero_operacion_interna', 'fecha_pago',
        'metodo_pago', 'banco_origen', 'numero_operacion_bancaria', 'monto_pagado', 'estado', 'usuario_registro_id',
    ];

    protected function casts(): array
    {
        return ['fecha_pago' => 'datetime', 'monto_pagado' => 'decimal:2'];
    }

    public function sede(): BelongsTo { return $this->belongsTo(Sede::class); }
    public function caja(): BelongsTo { return $this->belongsTo(CajaChica::class, 'caja_id'); }
    public function apoderadoPagador(): BelongsTo { return $this->belongsTo(Apoderado::class, 'apoderado_pagador_id'); }
    public function usuarioRegistro(): BelongsTo { return $this->belongsTo(User::class, 'usuario_registro_id'); }
    public function detalles(): HasMany { return $this->hasMany(PagoDetalle::class, 'pago_id'); }
    public function comprobante(): HasOne
    {
        return $this->hasOne(ComprobanteElectronico::class, 'pago_id')
            ->whereIn('tipo_comprobante', ['boleta', 'factura'])
            ->oldest('id');
    }
    public function comprobantes(): HasMany { return $this->hasMany(ComprobanteElectronico::class, 'pago_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->where('sede_id', $sedeId);
    }
}
