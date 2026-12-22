<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\NotificacionUsuario;
use App\Models\PushSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class SendNotificationPush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [20, 90, 240];

    public function __construct(public readonly int $notificationId) {}

    public function handle(): void
    {
        $notification = NotificacionUsuario::query()->find($this->notificationId);
        if ($notification === null || ! config('webpush.enabled')) {
            return;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => config('webpush.vapid.subject'),
                'publicKey' => config('webpush.vapid.public_key'),
                'privateKey' => config('webpush.vapid.private_key'),
            ],
        ]);

        // El push deliberadamente no incluye mensaje ni datos_json: puede tratarse de deuda o salud.
        $payload = json_encode([
            'title' => (string) config('app.name', 'AulaCore'),
            'body' => 'Tienes una nueva notificación. Abre AulaCore para consultar el detalle.',
            'url_accion' => $this->safePath($notification->url_accion),
            'notification_id' => $notification->id,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $subscriptions = PushSubscription::query()->where('user_id', $notification->user_id)->where('activo', true)->get();
        foreach ($subscriptions as $storedSubscription) {
            try {
                $subscription = Subscription::create([
                    'endpoint' => $storedSubscription->endpoint,
                    'publicKey' => $storedSubscription->public_key,
                    'authToken' => $storedSubscription->auth_token,
                    'contentEncoding' => $storedSubscription->content_encoding,
                ]);
                $report = $webPush->sendOneNotification($subscription, $payload);
                $statusCode = $report->getResponse()?->getStatusCode();

                if ($report->isSuccess()) {
                    $storedSubscription->forceFill(['ultimo_envio_at' => now()])->save();
                } elseif (in_array($statusCode, [404, 410], true)) {
                    $storedSubscription->forceFill(['activo' => false])->save();
                } else {
                    Log::warning('Web Push no pudo entregarse.', [
                        'subscription_id' => $storedSubscription->id,
                        'status' => $statusCode,
                    ]);
                }
            } catch (Throwable $exception) {
                Log::warning('Web Push falló para una suscripción activa.', [
                    'subscription_id' => $storedSubscription->id,
                    'exception' => $exception::class,
                ]);
            }
        }
    }

    private function safePath(?string $url): string
    {
        $path = parse_url((string) $url, PHP_URL_PATH);
        return is_string($path) && str_starts_with($path, '/') && ! str_starts_with($path, '//')
            ? $path
            : '/notificaciones';
    }
}
