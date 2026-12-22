<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EscalaCalificacion extends Model
{
    protected $table = 'escalas_calificacion';

    protected $fillable = [
        'institucion_id', 'nivel_id', 'codigo', 'etiqueta', 'valor_numerico_min', 'valor_numerico_max',
        'valor_equivalente', 'es_aprobatorio', 'color_hex',
    ];

    protected function casts(): array
    {
        return [
            'valor_numerico_min' => 'decimal:2',
            'valor_numerico_max' => 'decimal:2',
            'valor_equivalente' => 'decimal:2',
            'es_aprobatorio' => 'boolean',
        ];
    }

    public function institucion(): BelongsTo { return $this->belongsTo(Institucion::class); }
    public function nivel(): BelongsTo { return $this->belongsTo(NivelEducativo::class, 'nivel_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->where('institucion_id', $institutionId);
    }

    public function scopeForNivel(Builder $query, int $levelId): Builder
    {
        return $query->where(fn (Builder $scale) => $scale->whereNull('nivel_id')->orWhere('nivel_id', $levelId));
    }
}
