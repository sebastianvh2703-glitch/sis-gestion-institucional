<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditoriaSistema extends Model
{
    protected $table = 'auditoria_sistema';

    public const UPDATED_AT = null;

    protected $fillable = [
        'institucion_id', 'user_id', 'accion', 'tabla_afectada', 'registro_id',
        'valores_anteriores_json', 'valores_nuevos_json', 'ip_address', 'user_agent', 'created_at',
    ];

    protected function casts(): array
    {
        return ['valores_anteriores_json' => 'array', 'valores_nuevos_json' => 'array', 'created_at' => 'datetime'];
    }

    public function institucion(): BelongsTo { return $this->belongsTo(Institucion::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->where('institucion_id', $institutionId);
    }
}
