<?php

declare(strict_types=1);

namespace App\Http\Controllers\Social;

use App\Http\Controllers\Controller;
use App\Http\Requests\Social\AgendaFeedRequest;
use App\Http\Requests\Social\BlockChatConversationRequest;
use App\Http\Requests\Social\ChatPageRequest;
use App\Http\Requests\Social\ComunicadoFeedRequest;
use App\Http\Requests\Social\CreateAgendaEventoRequest;
use App\Http\Requests\Social\CreateChatConversationRequest;
use App\Http\Requests\Social\PublishComunicadoRequest;
use App\Http\Requests\Social\SendChatMensajeRequest;
use App\Http\Requests\Social\SignAgendaEventoRequest;
use App\Http\Resources\Social\AgendaEventoResource;
use App\Http\Resources\Social\ChatConversacionResource;
use App\Http\Resources\Social\ChatMensajeResource;
use App\Http\Resources\Social\ComunicadoResource;
use App\Models\Apoderado;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use App\Services\Social\SocialService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SocialController extends Controller
{
    public function communications(ComunicadoFeedRequest $request, SocialService $service): View
    {
        $data = $service->communicationPage($this->institution($request), $this->sede($request), $this->year($request), $request->user(), $request->validated());
        return view('social.communications.index', $data + [
            'publishUrl' => route('social.communications.store'),
            'feedUrl' => route('social.communications.index'),
        ]);
    }

    public function publish(PublishComunicadoRequest $request, SocialService $service): JsonResponse
    {
        $post = $service->publishCommunication($this->institution($request), $this->sede($request), $this->year($request), $request->user(), $request->validated());
        return JsonApiResponse::success('Comunicado publicado', 'La publicación quedó disponible para su audiencia.', ComunicadoResource::make($post)->resolve($request), 201);
    }

    public function agenda(AgendaFeedRequest $request, SocialService $service): View
    {
        $institution = $this->institution($request);
        $this->prepareAgendaResourceContext($request, $institution);
        $data = $service->agendaPage($institution, $this->sede($request), $this->year($request), $request->user(), $request->validated());
        $data['events']->setCollection(collect(AgendaEventoResource::collection($data['events']->getCollection())->resolve($request)));
        return view('social.agenda.index', $data + [
            'createUrl' => route('social.agenda.store'),
            'signBase' => url('/social/agenda'),
        ]);
    }

    public function createAgendaEvent(CreateAgendaEventoRequest $request, SocialService $service): JsonResponse
    {
        $institution = $this->institution($request);
        $this->prepareAgendaResourceContext($request, $institution);
        $event = $service->createAgendaEvent($institution, $this->sede($request), $this->year($request), $request->user(), $request->validated());
        return JsonApiResponse::success('Evento agregado', 'El registro quedó visible en la agenda del estudiante.', AgendaEventoResource::make($event)->resolve($request), 201);
    }

    public function signAgendaEvent(SignAgendaEventoRequest $request, int $evento, SocialService $service): JsonResponse
    {
        $institution = $this->institution($request);
        $this->prepareAgendaResourceContext($request, $institution);
        $event = $service->signAgendaEvent($institution, $this->sede($request), $this->year($request), $request->user(), $evento);
        return JsonApiResponse::success('Lectura confirmada', 'La confirmación quedó registrada con fecha y apoderado.', AgendaEventoResource::make($event)->resolve($request));
    }

    public function chat(ChatPageRequest $request, SocialService $service): View
    {
        $selectedId = filled($request->validated('conversacion')) ? (int) $request->validated('conversacion') : null;
        $data = $service->chatPage($this->institution($request), $this->sede($request), $this->year($request), $request->user(), $selectedId);
        return view('social.chat.index', $data + [
            'messagesBase' => url('/social/chat'),
            'blockBase' => url('/social/chat'),
        ]);
    }

    public function messages(ChatPageRequest $request, int $conversacion, SocialService $service): JsonResponse
    {
        $institution = $this->institution($request);
        $this->prepareChatResourceContext($request, $institution);
        $messages = $service->messages($institution, $this->sede($request), $this->year($request), $request->user(), $conversacion);
        return JsonApiResponse::success('Mensajes cargados', 'Se actualizó el hilo de la conversación.', ChatMensajeResource::collection($messages)->resolve($request));
    }

    public function createConversation(CreateChatConversationRequest $request, SocialService $service): JsonResponse
    {
        $conversation = $service->createConversation(
            $this->institution($request), $this->sede($request), $this->year($request),
            $request->user(), $request->validated(),
        );

        return JsonApiResponse::success(
            'Conversación lista', 'El hilo autorizado está disponible para sus participantes.',
            ChatConversacionResource::make($conversation)->resolve($request), 201,
        );
    }

    public function sendMessage(SendChatMensajeRequest $request, int $conversacion, SocialService $service): JsonResponse
    {
        $institution = $this->institution($request);
        $this->prepareChatResourceContext($request, $institution);
        $message = $service->sendMessage($institution, $this->sede($request), $this->year($request), $request->user(), $conversacion, $request->validated());
        return JsonApiResponse::success('Mensaje enviado', 'El mensaje quedó guardado en el historial auditado.', ChatMensajeResource::make($message)->resolve($request), 201);
    }

    public function blockConversation(BlockChatConversationRequest $request, int $conversacion, SocialService $service): JsonResponse
    {
        $conversation = $service->blockConversation($this->institution($request), $this->sede($request), $this->year($request), $request->user(), $conversacion);
        return JsonApiResponse::success('Conversación bloqueada', 'Dirección bloqueó el hilo; no se aceptarán nuevos mensajes.', ChatConversacionResource::make($conversation)->resolve($request));
    }

    private function institution(Request $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');
        return $institution;
    }

    private function prepareAgendaResourceContext(Request $request, Institucion $institution): void
    {
        $request->attributes->set('social.can_sign_agenda', Gate::allows('social.signAgenda', $institution));
        $guardianId = Apoderado::query()->where('institucion_id', $institution->id)
            ->where('user_id', $request->user()?->id)->value('id');
        $request->attributes->set('social.guardian_id', $guardianId === null ? null : (int) $guardianId);
    }

    private function prepareChatResourceContext(Request $request, Institucion $institution): void
    {
        $request->attributes->set('social.can_moderate_chat', Gate::allows('social.moderateChat', $institution));
    }

    private function sede(Request $request): Sede
    {
        $site = $request->attributes->get('active_sede');
        abort_unless($site instanceof Sede, 422, 'Selecciona una sede activa.');
        return $site;
    }

    private function year(Request $request): AnioEscolar
    {
        $year = $request->attributes->get('active_school_year');
        abort_unless($year instanceof AnioEscolar, 422, 'Activa un año escolar para continuar.');
        return $year;
    }
}
