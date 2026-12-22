<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificacionUsuario extends Model
{
    protected $table = 'notificaciones_usuario';

    protected $fillable = [
        'institucion_id', 'user_id', 'modulo', 'tipo', 'prioridad', 'titulo', 'mensaje',
        'url_accion', 'datos_json', 'leida_at',
    ];

    protected function casts(): array
    {
        return ['datos_json' => 'array', 'leida_at' => 'datetime'];
    }

    public function institucion(): BelongsTo { return $this->belongsTo(Institucion::class); }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
