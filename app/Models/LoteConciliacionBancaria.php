<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoteConciliacionBancaria extends Model
{
    protected $table = 'lotes_conciliacion_bancaria';
    protected $fillable = [
        'sede_id', 'banco', 'nombre_archivo', 'fecha_proceso', 'total_registros', 'registros_conciliados',
        'registros_observados', 'monto_total_conciliado', 'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_proceso' => 'datetime', 'total_registros' => 'integer', 'registros_conciliados' => 'integer',
            'registros_observados' => 'integer', 'monto_total_conciliado' => 'decimal:2',
        ];
    }

    public function sede(): BelongsTo { return $this->belongsTo(Sede::class); }
    public function usuario(): BelongsTo { return $this->belongsTo(User::class, 'usuario_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('sede', fn (Builder $sede) => $sede->where('institucion_id', $institutionId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder { return $query->where('sede_id', $sedeId); }
}
