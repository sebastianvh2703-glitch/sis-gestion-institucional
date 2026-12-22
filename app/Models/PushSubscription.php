<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushSubscription extends Model
{
    protected $fillable = [
        'institucion_id', 'user_id', 'endpoint', 'endpoint_hash', 'public_key', 'auth_token',
        'content_encoding', 'dispositivo_tipo', 'user_agent', 'activo', 'ultimo_envio_at',
    ];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'ultimo_envio_at' => 'datetime'];
    }

    public function institucion(): BelongsTo { return $this->belongsTo(Institucion::class); }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
