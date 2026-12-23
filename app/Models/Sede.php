<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sede extends Model
{
    use SoftDeletes;

    protected $table = 'sedes';

    protected $fillable = [
        'institucion_id',
        'codigo_local',
        'nombre',
        'direccion',
        'ubigeo',
        'telefono',
        'es_principal',
        'activo',
        'serie_boleta',
        'serie_factura',
        'serie_nota_credito_boleta',
        'serie_nota_credito_factura',
    ];

    protected function casts(): array
    {
        return [
            'es_principal' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function institucion(): BelongsTo
    {
        return $this->belongsTo(Institucion::class);
    }

    public function personal(): HasMany
    {
        return $this->hasMany(PersonalInstitucional::class);
    }

    public function nivelesEducativos(): HasMany
    {
        return $this->hasMany(NivelEducativo::class, 'sede_id')->orderBy('id');
    }

    public function usuariosPredeterminados(): HasMany
    {
        return $this->hasMany(User::class, 'sede_default_id');
    }

    public function cajasChicas(): HasMany { return $this->hasMany(CajaChica::class, 'sede_id'); }
    public function pagosRecibos(): HasMany { return $this->hasMany(PagoRecibo::class, 'sede_id'); }
    public function lotesConciliacion(): HasMany { return $this->hasMany(LoteConciliacionBancaria::class, 'sede_id'); }
    public function proveedoresEgresos(): HasMany { return $this->hasMany(ProveedorEgreso::class, 'sede_id'); }
    public function comunicados(): HasMany { return $this->hasMany(ComunicadoNoticia::class, 'sede_id'); }
}
