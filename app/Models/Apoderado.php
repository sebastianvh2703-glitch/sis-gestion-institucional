<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Apoderado extends Model
{
    use SoftDeletes;

    protected $table = 'apoderados';

    protected $fillable = [
        'institucion_id',
        'user_id',
        'tipo_documento',
        'numero_documento',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'parentesco_principal',
        'ocupacion',
        'centro_trabajo',
        'telefono_principal',
        'telefono_emergencia',
        'email',
        'direccion',
    ];

    public function institucion(): BelongsTo { return $this->belongsTo(Institucion::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function estudiantes(): BelongsToMany
    {
        return $this->belongsToMany(Estudiante::class, 'estudiante_apoderado', 'apoderado_id', 'estudiante_id')
            ->using(EstudianteApoderado::class)
            ->withPivot(['id', 'parentesco', 'es_responsable_economico', 'es_contacto_emergencia', 'autorizado_recojo', 'vive_con_estudiante'])
            ->withTimestamps();
    }
    public function firmasAgenda(): HasMany { return $this->hasMany(AgendaEventoIncidencia::class, 'firmado_por_apoderado_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->where('institucion_id', $institutionId);
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('estudiantes.matriculas', fn (Builder $matricula) => $matricula
            ->where('anio_escolar_id', $schoolYearId));
    }
}
