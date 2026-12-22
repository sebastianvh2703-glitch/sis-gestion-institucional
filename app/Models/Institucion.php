<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Institucion extends Model
{
    protected $table = 'instituciones';

    protected $fillable = [
        'ruc',
        'razon_social',
        'nombre_comercial',
        'codigo_modular_general',
        'logo_path',
        'direccion_fiscal',
        'telefono',
        'email_contacto',
        'configuracion_json',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'configuracion_json' => 'array',
            'activo' => 'boolean',
        ];
    }

    public function sedes(): HasMany
    {
        return $this->hasMany(Sede::class);
    }

    public function aniosEscolares(): HasMany
    {
        return $this->hasMany(AnioEscolar::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function estudiantes(): HasMany
    {
        return $this->hasMany(Estudiante::class, 'institucion_id');
    }

    public function apoderados(): HasMany
    {
        return $this->hasMany(Apoderado::class, 'institucion_id');
    }

    public function escalasCalificacion(): HasMany
    {
        return $this->hasMany(EscalaCalificacion::class, 'institucion_id');
    }

    public function conceptosCobro(): HasMany
    {
        return $this->hasMany(ConceptoCobro::class, 'institucion_id');
    }

    public function comunicados(): HasMany
    {
        return $this->hasMany(ComunicadoNoticia::class, 'institucion_id');
    }

    public function auditoriaEventos(): HasMany
    {
        return $this->hasMany(AuditoriaSistema::class, 'institucion_id');
    }

    public function notificacionesUsuario(): HasMany
    {
        return $this->hasMany(NotificacionUsuario::class, 'institucion_id');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class, 'institucion_id');
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(SuscripcionInstitucion::class);
    }

    public function suscripcionVigente(): HasOne
    {
        return $this->hasOne(SuscripcionInstitucion::class)->ofMany([
            'fecha_inicio' => 'max',
            'id' => 'max',
        ]);
    }
}
