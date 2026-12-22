<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\SafeHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ComunicadoNoticia extends Model
{
    use SoftDeletes;

    protected $table = 'comunicados_noticias';

    protected $fillable = [
        'institucion_id', 'sede_id', 'nivel_id', 'grado_id', 'seccion_id', 'autor_id', 'titulo', 'contenido_html',
        'imagen_portada_path', 'archivos_adjuntos_json', 'permite_comentarios', 'fijado', 'fecha_publicacion',
    ];

    protected function casts(): array
    {
        return [
            'archivos_adjuntos_json' => 'array', 'permite_comentarios' => 'boolean', 'fijado' => 'boolean',
            'fecha_publicacion' => 'datetime',
        ];
    }

    public function institucion(): BelongsTo { return $this->belongsTo(Institucion::class); }
    public function sede(): BelongsTo { return $this->belongsTo(Sede::class); }
    public function nivel(): BelongsTo { return $this->belongsTo(NivelEducativo::class, 'nivel_id'); }
    public function grado(): BelongsTo { return $this->belongsTo(Grado::class); }
    public function seccion(): BelongsTo { return $this->belongsTo(Seccion::class); }
    public function autor(): BelongsTo { return $this->belongsTo(User::class, 'autor_id'); }

    public function getContenidoSeguroAttribute(): string
    {
        return SafeHtml::sanitize((string) $this->contenido_html);
    }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->where('institucion_id', $institutionId);
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->where(fn (Builder $segment) => $segment->whereNull('sede_id')->orWhere('sede_id', $sedeId));
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->where(fn (Builder $scope) => $scope
            ->whereHas('sede', fn (Builder $sede) => $sede->whereHas('institucion.aniosEscolares', fn (Builder $year) => $year->whereKey($schoolYearId)))
            ->orWhereNull('sede_id'));
    }
}
