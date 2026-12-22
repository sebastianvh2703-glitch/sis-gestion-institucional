<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\EncryptedLegacyArray;
use App\Casts\EncryptedLegacyString;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Estudiante extends Model
{
    use SoftDeletes;

    protected $table = 'estudiantes';

    protected $fillable = [
        'institucion_id',
        'user_id',
        'codigo_estudiante_siagie',
        'tipo_documento',
        'numero_documento',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'fecha_nacimiento',
        'sexo',
        'foto_path',
        'lengua_materna',
        'religion',
        'tiene_discapacidad',
        'detalle_nee',
        'ficha_medica_json',
        'estado_general',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'tiene_discapacidad' => 'boolean',
            'detalle_nee' => EncryptedLegacyString::class,
            'ficha_medica_json' => EncryptedLegacyArray::class,
        ];
    }

    public function institucion(): BelongsTo { return $this->belongsTo(Institucion::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function apoderados(): BelongsToMany
    {
        return $this->belongsToMany(Apoderado::class, 'estudiante_apoderado', 'estudiante_id', 'apoderado_id')
            ->using(EstudianteApoderado::class)
            ->withPivot(['id', 'parentesco', 'es_responsable_economico', 'es_contacto_emergencia', 'autorizado_recojo', 'vive_con_estudiante'])
            ->withTimestamps();
    }
    public function matriculas(): HasMany { return $this->hasMany(Matricula::class, 'estudiante_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->where('institucion_id', $institutionId);
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('matriculas', fn (Builder $matricula) => $matricula->where('anio_escolar_id', $schoolYearId));
    }
}
