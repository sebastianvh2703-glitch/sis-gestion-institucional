<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatParticipante extends Model
{
    protected $table = 'chat_participantes';
    protected $fillable = ['conversacion_id', 'user_id', 'rol_en_chat', 'puede_escribir', 'ultimo_leido_at'];

    protected function casts(): array { return ['puede_escribir' => 'boolean', 'ultimo_leido_at' => 'datetime']; }

    public function conversacion(): BelongsTo { return $this->belongsTo(ChatConversacion::class, 'conversacion_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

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
