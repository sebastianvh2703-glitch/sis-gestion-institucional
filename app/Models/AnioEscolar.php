<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnioEscolar extends Model
{
    protected $table = 'anios_escolares';

    protected $fillable = [
        'institucion_id',
        'anio',
        'nombre',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'permitir_notas_extemporaneas',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'permitir_notas_extemporaneas' => 'boolean',
        ];
    }

    public function institucion(): BelongsTo
    {
        return $this->belongsTo(Institucion::class);
    }

    public function periodos(): HasMany
    {
        return $this->hasMany(PeriodoEvaluacion::class, 'anio_escolar_id');
    }

    public function secciones(): HasMany
    {
        return $this->hasMany(Seccion::class, 'anio_escolar_id');
    }

    public function mallas(): HasMany
    {
        return $this->hasMany(MallaCurricular::class, 'anio_escolar_id');
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class, 'anio_escolar_id');
    }

    public function conversacionesChat(): HasMany
    {
        return $this->hasMany(ChatConversacion::class, 'anio_escolar_id');
    }
}
