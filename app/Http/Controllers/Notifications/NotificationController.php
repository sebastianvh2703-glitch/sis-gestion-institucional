<?php

declare(strict_types=1);

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notifications\NotificationActionRequest;
use App\Http\Requests\Notifications\PushSubscriptionRequest;
use App\Http\Requests\Notifications\PushUnsubscribeRequest;
use App\Http\Resources\Notifications\NotificationResource;
use App\Models\Institucion;
use App\Models\User;
use App\Services\Notifications\NotificationCenterService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(NotificationActionRequest $request, NotificationCenterService $service): View
    {
        return view('notifications.index', [
            'notifications' => $service->list($this->user($request), $this->institution($request)),
        ]);
    }

    public function summary(NotificationActionRequest $request, NotificationCenterService $service): JsonResponse
    {
        $result = $service->summary($this->user($request), $this->institution($request));
        return JsonApiResponse::success('Notificaciones', 'Resumen actualizado.', [
            'unread_count' => $result['unread_count'],
            'items' => NotificationResource::collection($result['items'])->resolve($request),
        ]);
    }

    public function show(NotificationActionRequest $request, int $notificacion, NotificationCenterService $service): JsonResponse
    {
        $record = $service->findVisible($this->user($request), $this->institution($request), $notificacion);
        return JsonApiResponse::success('Notificación', 'Detalle disponible.', NotificationResource::make($record)->resolve($request));
    }

    public function markRead(NotificationActionRequest $request, int $notificacion, NotificationCenterService $service): JsonResponse
    {
        $record = $service->markRead($this->user($request), $this->institution($request), $notificacion);
        return JsonApiResponse::success('Notificación leída', 'La notificación quedó marcada como leída.', [
            'notification' => NotificationResource::make($record)->resolve($request),
            'url_accion' => $record->url_accion,
        ]);
    }

    public function markAllRead(NotificationActionRequest $request, NotificationCenterService $service): JsonResponse
    {
        $count = $service->markAllRead($this->user($request), $this->institution($request));
        return JsonApiResponse::success('Bandeja actualizada', 'Se marcaron todas las notificaciones como leídas.', ['marcadas' => $count]);
    }

    public function preferences(NotificationActionRequest $request): View
    {
        $user = $this->user($request);
        return view('notifications.preferences', [
            'pushEnabled' => (bool) config('webpush.enabled'),
            'publicKey' => (string) config('webpush.vapid.public_key', ''),
            'activeSubscriptions' => $user->pushSubscriptions()->where('activo', true)->count(),
            'subscribeUrl' => route('notifications.push.subscribe'),
            'unsubscribeUrl' => route('notifications.push.unsubscribe'),
            'testUrl' => route('notifications.test'),
        ]);
    }

    public function subscribe(PushSubscriptionRequest $request, NotificationCenterService $service): JsonResponse
    {
        $subscription = $service->subscribe(
            $this->user($request), $this->institution($request), $request->validated(), $request->userAgent(),
        );
        return JsonApiResponse::success('Dispositivo activado', 'Este dispositivo quedó suscrito a las alertas.', [
            'id' => $subscription->id, 'dispositivo_tipo' => $subscription->dispositivo_tipo, 'activo' => $subscription->activo,
        ], 201);
    }

    public function unsubscribe(PushUnsubscribeRequest $request, NotificationCenterService $service): JsonResponse
    {
        $service->unsubscribe($this->user($request), (string) $request->validated('endpoint'));
        return JsonApiResponse::success('Dispositivo desactivado', 'Se desactivó la suscripción de este dispositivo.');
    }

    public function test(NotificationActionRequest $request, NotificationCenterService $service): JsonResponse
    {
        $record = $service->testPush($this->user($request), $this->institution($request));
        return JsonApiResponse::success('Prueba enviada', 'La notificación quedó en la campanita y se encoló para los dispositivos activos.',
            NotificationResource::make($record)->resolve($request), 201);
    }

    private function user(NotificationActionRequest|PushSubscriptionRequest|PushUnsubscribeRequest $request): User
    {
        abort_unless($request->user() instanceof User, 401);
        return $request->user();
    }

    private function institution(NotificationActionRequest|PushSubscriptionRequest|PushUnsubscribeRequest $request): ?Institucion
    {
        $institution = $request->attributes->get('institution');
        return $institution instanceof Institucion ? $institution : null;
    }
}
