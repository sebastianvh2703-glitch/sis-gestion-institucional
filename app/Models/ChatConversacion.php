<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChatConversacion extends Model
{
    protected $table = 'chat_conversaciones';
    protected $fillable = [
        'anio_escolar_id', 'tipo', 'seccion_id', 'malla_curricular_id', 'estudiante_referencia_id', 'estado', 'ultimo_mensaje_at',
    ];

    protected function casts(): array { return ['ultimo_mensaje_at' => 'datetime']; }

    public function anioEscolar(): BelongsTo { return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id'); }
    public function seccion(): BelongsTo { return $this->belongsTo(Seccion::class); }
    public function mallaCurricular(): BelongsTo { return $this->belongsTo(MallaCurricular::class, 'malla_curricular_id'); }
    public function estudianteReferencia(): BelongsTo { return $this->belongsTo(Estudiante::class, 'estudiante_referencia_id'); }
    public function participantes(): HasMany { return $this->hasMany(ChatParticipante::class, 'conversacion_id'); }
    public function mensajes(): HasMany { return $this->hasMany(ChatMensaje::class, 'conversacion_id'); }
    public function ultimoMensaje(): HasOne { return $this->hasOne(ChatMensaje::class, 'conversacion_id')->latestOfMany(); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('anioEscolar', fn (Builder $year) => $year->where('institucion_id', $institutionId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->where(fn (Builder $scope) => $scope
            ->whereHas('seccion', fn (Builder $section) => $section->forSede($sedeId)
                ->whereColumn('secciones.anio_escolar_id', 'chat_conversaciones.anio_escolar_id'))
            ->orWhereHas('estudianteReferencia.matriculas', fn (Builder $matricula) => $matricula
                ->whereColumn('matriculas.anio_escolar_id', 'chat_conversaciones.anio_escolar_id')
                ->whereHas('seccion.grado.nivel', fn (Builder $level) => $level->where('sede_id', $sedeId))));
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->where('anio_escolar_id', $schoolYearId);
    }
}
