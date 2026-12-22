<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Jobs\SendNotificationPush;
use App\Exceptions\InstitutionalRuleViolation;
use App\Models\Institucion;
use App\Models\NotificacionUsuario;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class NotificationCenterService
{
    /** @return array{unread_count:int,items:Collection<int,NotificacionUsuario>} */
    public function summary(User $user, ?Institucion $institution): array
    {
        $query = $this->visibleNotifications($user, $institution);

        return [
            'unread_count' => (clone $query)->whereNull('leida_at')->count(),
            'items' => $query->latest()->limit(8)->get(),
        ];
    }

    /** @return Collection<int,NotificacionUsuario> */
    public function list(User $user, ?Institucion $institution): Collection
    {
        return $this->visibleNotifications($user, $institution)->latest()->limit(100)->get();
    }

    public function findVisible(User $user, ?Institucion $institution, int $notificationId): NotificacionUsuario
    {
        return $this->visibleNotifications($user, $institution)->findOrFail($notificationId);
    }

    public function markRead(User $user, ?Institucion $institution, int $notificationId): NotificacionUsuario
    {
        $notification = $this->findVisible($user, $institution, $notificationId);
        if ($notification->leida_at === null) {
            $notification->forceFill(['leida_at' => now()])->save();
        }

        return $notification->refresh();
    }

    public function markAllRead(User $user, ?Institucion $institution): int
    {
        return $this->visibleNotifications($user, $institution)->whereNull('leida_at')->update(['leida_at' => now()]);
    }

    /** @param array<string,mixed> $data */
    public function notify(
        User $recipient,
        ?Institucion $institution,
        string $module,
        string $type,
        string $priority,
        string $title,
        string $message,
        ?string $actionUrl = null,
        array $data = [],
    ): NotificacionUsuario {
        $institutionId = $institution?->id ?? ($recipient->es_superadmin ? null : $recipient->institucion_id);
        if (! $recipient->es_superadmin && ($institutionId === null || (int) $recipient->institucion_id !== (int) $institutionId)) {
            throw new NotFoundHttpException('No se encontró el usuario en la institución activa.');
        }

        $notification = NotificacionUsuario::query()->create([
            'institucion_id' => $institutionId,
            'user_id' => $recipient->id,
            'modulo' => Str::limit($module, 50, ''),
            'tipo' => Str::limit($type, 50, ''),
            'prioridad' => in_array($priority, ['baja', 'normal', 'alta', 'critica'], true) ? $priority : 'normal',
            'titulo' => Str::limit($title, 180),
            'mensaje' => Str::limit($message, 5000),
            'url_accion' => $this->localActionUrl($actionUrl),
            'datos_json' => $data === [] ? null : $data,
        ]);

        if ($recipient->pushSubscriptions()->where('activo', true)->exists()) {
            SendNotificationPush::dispatch((int) $notification->id)->afterCommit();
        }

        return $notification;
    }

    /** @param iterable<User> $recipients @param array<string,mixed> $data @return Collection<int,NotificacionUsuario> */
    public function notifyMany(
        iterable $recipients,
        Institucion $institution,
        string $module,
        string $type,
        string $priority,
        string $title,
        string $message,
        ?string $actionUrl = null,
        array $data = [],
    ): Collection {
        return collect($recipients)->unique('id')->map(fn (User $recipient): NotificacionUsuario => $this->notify(
            $recipient, $institution, $module, $type, $priority, $title, $message, $actionUrl, $data,
        ));
    }

    /** @param list<string> $roles @return Collection<int, User> */
    public function institutionalUsers(Institucion $institution, array $roles): Collection
    {
        return User::query()->where('institucion_id', $institution->id)->where('estado', 'activo')
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('name', $roles)
                ->where(fn (Builder $scope) => $scope->where('institucion_id', $institution->id)->orWhereNull('institucion_id')))
            ->get();
    }

    /** @param array<string,mixed> $data */
    public function subscribe(User $user, ?Institucion $institution, array $data, ?string $userAgent): PushSubscription
    {
        $institutionId = $institution?->id ?? ($user->es_superadmin ? null : $user->institucion_id);
        abort_unless($user->es_superadmin || ($institutionId !== null && (int) $user->institucion_id === (int) $institutionId), 404);

        $endpoint = trim((string) $data['endpoint']);
        $hash = hash('sha256', $endpoint);
        return DB::transaction(function () use ($user, $institutionId, $data, $userAgent, $endpoint, $hash): PushSubscription {
            $subscription = PushSubscription::query()->where('endpoint_hash', $hash)->lockForUpdate()->first();
            if ($subscription !== null && (int) $subscription->user_id !== (int) $user->id && (bool) $subscription->activo) {
                throw new ConflictHttpException('Este dispositivo ya está vinculado a otra cuenta. Desactiva primero la suscripción anterior.');
            }
            $subscription ??= new PushSubscription();
            $subscription->fill([
                'institucion_id' => $institutionId,
                'user_id' => $user->id,
                'endpoint' => $endpoint,
                'endpoint_hash' => $hash,
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['content_encoding'] ?? 'aes128gcm',
                'dispositivo_tipo' => $data['dispositivo_tipo'] ?? 'desconocido',
                'user_agent' => $userAgent === null ? null : Str::limit($userAgent, 255, ''),
                'activo' => true,
            ])->save();

            return $subscription->refresh();
        });
    }

    public function unsubscribe(User $user, string $endpoint): bool
    {
        $subscription = PushSubscription::query()->where('user_id', $user->id)
            ->where('endpoint_hash', hash('sha256', trim($endpoint)))->firstOrFail();

        return $subscription->update(['activo' => false]);
    }

    public function testPush(User $user, ?Institucion $institution): NotificacionUsuario
    {
        if (! $user->pushSubscriptions()->where('activo', true)->exists()) {
            throw new InstitutionalRuleViolation(
                'Activa primero las notificaciones en este dispositivo para recibir la prueba nativa.',
                'Dispositivo sin suscripción activa', 422,
            );
        }

        return $this->notify(
            $user,
            $institution,
            'sistema',
            'prueba_push',
            'normal',
            'Notificación de prueba',
            'Esta prueba confirma que AulaCore puede enviar alertas a este dispositivo.',
            '/notificaciones',
        );
    }

    private function visibleNotifications(User $user, ?Institucion $institution): Builder
    {
        $query = NotificacionUsuario::query()->where('user_id', $user->id);
        $institutionId = $institution?->id ?? ($user->es_superadmin ? null : $user->institucion_id);

        if ($user->es_superadmin && $institutionId !== null) {
            return $query->where(fn (Builder $builder) => $builder->where('institucion_id', $institutionId)->orWhereNull('institucion_id'));
        }

        return $institutionId === null
            ? $query->whereNull('institucion_id')
            : $query->where('institucion_id', $institutionId);
    }

    private function localActionUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $parts = parse_url(trim($url));
        if ($parts === false) {
            return '/notificaciones';
        }

        $path = (string) ($parts['path'] ?? '');
        if (isset($parts['host'])) {
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            if ($appHost === null || strcasecmp($parts['host'], $appHost) !== 0) {
                return '/notificaciones';
            }
        }

        if (! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return '/notificaciones';
        }

        return $path.(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}
