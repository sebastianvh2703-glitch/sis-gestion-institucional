<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PersonalInstitucional extends Model
{
    use SoftDeletes;

    protected $table = 'personal_institucional';

    protected $fillable = [
        'user_id',
        'sede_id',
        'codigo_empleado',
        'cargo',
        'especialidad_pedagogica',
        'tipo_contrato',
        'fecha_ingreso',
        'fecha_cese',
        'numero_colegiatura',
        'ficha_medica_json',
        'estado_laboral',
    ];

    protected function casts(): array
    {
        return [
            'fecha_ingreso' => 'date',
            'fecha_cese' => 'date',
            'ficha_medica_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class);
    }

    public function capacitaciones(): HasMany
    {
        return $this->hasMany(PersonalCapacitacion::class, 'personal_id');
    }

    public function seccionesTutoreadas(): HasMany
    {
        return $this->hasMany(Seccion::class, 'tutor_id');
    }

    public function asignacionesDocentes(): HasMany
    {
        return $this->hasMany(AsignacionDocente::class, 'docente_id');
    }
}
