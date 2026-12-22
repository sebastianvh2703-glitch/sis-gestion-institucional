<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CuentaPorCobrar extends Model
{
    protected $table = 'cuentas_por_cobrar';

    protected $fillable = [
        'matricula_id', 'concepto_id', 'descripcion_cuota', 'fecha_emision', 'fecha_vencimiento',
        'monto_original', 'descuento_beca', 'mora_acumulada', 'monto_total', 'saldo_pendiente', 'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'date', 'fecha_vencimiento' => 'date',
            'monto_original' => 'decimal:2', 'descuento_beca' => 'decimal:2',
            'mora_acumulada' => 'decimal:2', 'monto_total' => 'decimal:2', 'saldo_pendiente' => 'decimal:2',
        ];
    }

    public function matricula(): BelongsTo { return $this->belongsTo(Matricula::class, 'matricula_id'); }
    public function concepto(): BelongsTo { return $this->belongsTo(ConceptoCobro::class, 'concepto_id'); }
    public function pagosDetalle(): HasMany { return $this->hasMany(PagoDetalle::class, 'cuenta_por_cobrar_id'); }

    public function scopeForInstitution(Builder $query, int $institutionId): Builder
    {
        return $query
            ->whereHas('matricula.estudiante', fn (Builder $student) => $student->where('institucion_id', $institutionId))
            ->whereHas('concepto', fn (Builder $concept) => $concept->where('institucion_id', $institutionId));
    }

    public function scopeForSede(Builder $query, int $sedeId): Builder
    {
        return $query->whereHas('matricula.seccion', fn (Builder $section) => $section->forSede($sedeId));
    }

    public function scopeForAnioEscolar(Builder $query, int $schoolYearId): Builder
    {
        return $query->whereHas('matricula', fn (Builder $enrollment) => $enrollment->where('anio_escolar_id', $schoolYearId));
    }
}
