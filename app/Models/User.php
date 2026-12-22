<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\QueuedPasswordResetLink;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'institucion_id',
        'sede_default_id',
        'tipo_documento',
        'numero_documento',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'email',
        'telefono_movil',
        'avatar_path',
        'google_id',
        'estado',
        'email_verified_at',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'es_superadmin' => 'boolean',
        ];
    }

    public function institucion(): BelongsTo
    {
        return $this->belongsTo(Institucion::class);
    }

    public function sedeDefault(): BelongsTo
    {
        return $this->belongsTo(Sede::class, 'sede_default_id');
    }

    public function personalInstitucional(): HasOne
    {
        return $this->hasOne(PersonalInstitucional::class);
    }

    public function estudiante(): HasOne
    {
        return $this->hasOne(Estudiante::class);
    }

    public function apoderado(): HasOne
    {
        return $this->hasOne(Apoderado::class);
    }

    public function calificacionesRegistradas(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CalificacionDetalle::class, 'docente_registro_id');
    }

    public function asistenciasRegistradas(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Asistencia::class, 'usuario_registro_id');
    }

    public function cajasComoCajero(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(CajaChica::class, 'usuario_cajero_id'); }
    public function pagosRegistrados(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(PagoRecibo::class, 'usuario_registro_id'); }
    public function conciliacionesBancarias(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(LoteConciliacionBancaria::class, 'usuario_id'); }
    public function egresosRegistrados(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(ProveedorEgreso::class, 'usuario_registro_id'); }
    public function comunicadosPublicados(): HasMany { return $this->hasMany(ComunicadoNoticia::class, 'autor_id'); }
    public function agendaCreada(): HasMany { return $this->hasMany(AgendaEventoIncidencia::class, 'autor_id'); }
    public function chatParticipaciones(): HasMany { return $this->hasMany(ChatParticipante::class, 'user_id'); }
    public function chatMensajes(): HasMany { return $this->hasMany(ChatMensaje::class, 'remitente_id'); }
    public function auditoriaEventos(): HasMany { return $this->hasMany(AuditoriaSistema::class, 'user_id'); }
    public function alertasResponsable(): HasMany { return $this->hasMany(AlertaRiesgoEstudiantil::class, 'responsable_atencion_id'); }
    public function centroNotificaciones(): HasMany { return $this->hasMany(NotificacionUsuario::class); }
    public function pushSubscriptions(): HasMany { return $this->hasMany(PushSubscription::class); }

    public function roles(): MorphToMany
    {
        return $this->morphToMany(Role::class, 'model', 'model_has_roles', 'model_id', 'role_id');
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new QueuedPasswordResetLink((string) $token));
    }
}
