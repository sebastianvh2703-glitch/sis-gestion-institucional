<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComprobanteElectronico extends Model
{
    protected $table = 'comprobantes_electronicos';
    protected $fillable = [
        'pago_id', 'tipo_comprobante', 'serie', 'correlativo', 'cliente_tipo_doc', 'cliente_num_doc',
        'cliente_nombre_razon', 'cliente_direccion', 'subtotal', 'igv', 'total', 'estado_sunat',
        'hash_cpe', 'xml_path', 'cdr_path', 'pdf_ticket_path', 'mensaje_respuesta_sunat',
    ];

    protected function casts(): array
    {
        return ['correlativo' => 'integer', 'subtotal' => 'decimal:2', 'igv' => 'decimal:2', 'total' => 'decimal:2'];
    }

    public function pago(): BelongsTo { return $this->belongsTo(PagoRecibo::class, 'pago_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('pago.sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('pago', fn (Builder $pago) => $pago->where('sede_id', $sedeId));
    }
}
