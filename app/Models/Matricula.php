<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Matricula extends Model
{
    use SoftDeletes;

    protected $table = 'matriculas';

    protected $fillable = [
        'codigo_matricula',
        'anio_escolar_id',
        'estudiante_id',
        'seccion_id',
        'fecha_matricula',
        'tipo_matricula',
        'condicion',
        'estado',
        'observaciones',
        'usuario_registro_id',
    ];

    protected function casts(): array
    {
        return ['fecha_matricula' => 'date'];
    }

    public function anioEscolar(): BelongsTo { return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id'); }
    public function estudiante(): BelongsTo { return $this->belongsTo(Estudiante::class, 'estudiante_id'); }
    public function seccion(): BelongsTo { return $this->belongsTo(Seccion::class, 'seccion_id'); }
    public function usuarioRegistro(): BelongsTo { return $this->belongsTo(User::class, 'usuario_registro_id'); }
    public function movimientos(): HasMany { return $this->hasMany(MovimientoMatricula::class, 'matricula_id')->orderByDesc('fecha_efectiva'); }
    public function calificaciones(): HasMany { return $this->hasMany(CalificacionDetalle::class, 'matricula_id'); }
    public function calificacionesConsolidadas(): HasMany { return $this->hasMany(CalificacionCompetenciaPeriodo::class, 'matricula_id'); }
    public function calificacionesFinales(): HasMany { return $this->hasMany(CalificacionFinalArea::class, 'matricula_id'); }
    public function asistencias(): HasMany { return $this->hasMany(Asistencia::class, 'matricula_id'); }
    public function cuentasPorCobrar(): HasMany { return $this->hasMany(CuentaPorCobrar::class, 'matricula_id'); }
    public function agendaEventos(): HasMany { return $this->hasMany(AgendaEventoIncidencia::class, 'matricula_id'); }
    public function alertasRiesgo(): HasMany { return $this->hasMany(AlertaRiesgoEstudiantil::class, 'matricula_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query->whereHas('estudiante', fn (Builder $student) => $student->where('institucion_id', $institutionId));
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->where('anio_escolar_id', $schoolYearId);
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('seccion', fn (Builder $section) => $section->forSede($sedeId));
    }
}
