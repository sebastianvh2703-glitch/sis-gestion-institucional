<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChatMensaje extends Model
{
    use SoftDeletes;

    protected $table = 'chat_mensajes';
    protected $fillable = [
        'conversacion_id', 'remitente_id', 'tipo_mensaje', 'contenido', 'archivo_path', 'flag_auditoria_alerta', 'motivo_alerta', 'leido',
    ];

    protected function casts(): array { return ['flag_auditoria_alerta' => 'boolean', 'leido' => 'boolean']; }

    public function conversacion(): BelongsTo { return $this->belongsTo(ChatConversacion::class, 'conversacion_id'); }
    public function remitente(): BelongsTo { return $this->belongsTo(User::class, 'remitente_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('conversacion', fn (Builder $conversation) => $conversation->forInstitution($institutionId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('conversacion', fn (Builder $conversation) => $conversation->forSede($sedeId));
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('conversacion', fn (Builder $conversation) => $conversation->forAnioEscolar($schoolYearId));
    }
}
