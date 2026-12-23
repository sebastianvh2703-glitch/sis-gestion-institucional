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
        'cliente_nombre_razon', 'cliente_direccion', 'subtotal', 'op_gravada', 'op_exonerada', 'igv',
        'total', 'estado_sunat', 'hash_cpe', 'xml_path', 'cdr_path', 'pdf_ticket_path',
        'mensaje_respuesta_sunat', 'comprobante_referencia_id', 'motivo_nota_credito_codigo',
        'motivo_nota_credito_descripcion', 'sunat_codigo_respuesta', 'sunat_mensaje_respuesta',
        'sunat_enviado_at', 'payload_sunat_json',
    ];

    protected function casts(): array
    {
        return [
            'correlativo' => 'integer',
            'subtotal' => 'decimal:2',
            'op_gravada' => 'decimal:2',
            'op_exonerada' => 'decimal:2',
            'igv' => 'decimal:2',
            'total' => 'decimal:2',
            'sunat_enviado_at' => 'datetime',
            'payload_sunat_json' => 'array',
        ];
    }

    public function pago(): BelongsTo { return $this->belongsTo(PagoRecibo::class, 'pago_id'); }
    public function referencia(): BelongsTo { return $this->belongsTo(self::class, 'comprobante_referencia_id'); }
    public function notaCredito(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(self::class, 'comprobante_referencia_id');
    }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('pago.sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('pago', fn (Builder $pago) => $pago->where('sede_id', $sedeId));
    }
}
