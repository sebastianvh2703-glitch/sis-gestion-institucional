<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalCapacitacion extends Model
{
    protected $table = 'personal_capacitaciones';

    protected $fillable = [
        'personal_id',
        'titulo',
        'institucion_emisora',
        'horas_lectivas',
        'fecha_obtencion',
        'archivo_certificado_path',
    ];

    protected function casts(): array
    {
        return [
            'horas_lectivas' => 'integer',
            'fecha_obtencion' => 'date',
        ];
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(PersonalInstitucional::class, 'personal_id');
    }
}
