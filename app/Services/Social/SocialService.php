<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\AgendaEventoIncidencia;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\AsignacionDocente;
use App\Models\ChatConversacion;
use App\Models\ChatMensaje;
use App\Models\ChatParticipante;
use App\Models\ComunicadoNoticia;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\NivelEducativo;
use App\Models\PersonalInstitucional;
use App\Models\Seccion;
use App\Models\Sede;
use App\Models\User;
use App\Services\Institutional\PlanFeatureAccess;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationCenterService;
use App\Support\SafeHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SocialService
{
    private const STICKERS = ['estrella_dorada', 'corazon_azul', 'manos_amigas', 'libro_lector', 'gran_esfuerzo', 'semilla_verde'];

    public function __construct(
        private readonly PlanFeatureAccess $features,
        private readonly AuditLogger $auditLogger,
        private readonly NotificationCenterService $notifications,
    ) {}

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function communicationPage(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, array $filters): array
    {
        Gate::authorize('social.viewCommunications', $institution);
        $this->assertContext($institution, $sede, $year);

        $query = ComunicadoNoticia::query()->forInstitution((int) $institution->id)
            ->with(['sede:id,nombre', 'nivel:id,nombre', 'grado:id,nombre', 'seccion:id,nombre', 'autor:id,name'])
            ->when(filled($filters['sede_id'] ?? null), fn (Builder $q) => $q->where('sede_id', (int) $filters['sede_id']))
            ->when(filled($filters['nivel_id'] ?? null), fn (Builder $q) => $q->where('nivel_id', (int) $filters['nivel_id']))
            ->when(filled($filters['grado_id'] ?? null), fn (Builder $q) => $q->where('grado_id', (int) $filters['grado_id']))
            ->when(filled($filters['seccion_id'] ?? null), fn (Builder $q) => $q->where('seccion_id', (int) $filters['seccion_id']))
            ->when(filled($filters['alcance'] ?? null), function (Builder $q) use ($filters): void {
                match ($filters['alcance']) {
                    'institucion' => $q->whereNull('sede_id')->whereNull('nivel_id')->whereNull('grado_id')->whereNull('seccion_id'),
                    'sede' => $q->whereNotNull('sede_id')->whereNull('nivel_id')->whereNull('grado_id')->whereNull('seccion_id'),
                    'nivel' => $q->whereNotNull('nivel_id')->whereNull('grado_id')->whereNull('seccion_id'),
                    'grado' => $q->whereNotNull('grado_id')->whereNull('seccion_id'),
                    'seccion' => $q->whereNotNull('seccion_id'),
                    default => null,
                };
            });

        if (! $this->isCommunicationsStaff($user, $institution)) {
            $audience = $this->audienceSegments($institution, $year, $sede, $user);
            $query->where(fn (Builder $scope) => $this->restrictSegment($scope, 'sede_id', $audience['sedes'])
                ->where(fn (Builder $target) => $this->restrictSegment($target, 'nivel_id', $audience['niveles']))
                ->where(fn (Builder $target) => $this->restrictSegment($target, 'grado_id', $audience['grados']))
                ->where(fn (Builder $target) => $this->restrictSegment($target, 'seccion_id', $audience['secciones'])));
        }

        return [
            'posts' => $query->orderByDesc('fijado')->orderByDesc('fecha_publicacion')->paginate(16)->withQueryString(),
            'sedes' => Sede::query()->where('institucion_id', $institution->id)->where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
            'niveles' => NivelEducativo::query()->whereHas('sede', fn (Builder $q) => $q->where('institucion_id', $institution->id))
                ->with('sede:id,nombre')->orderBy('nombre')->get(['id', 'sede_id', 'nombre']),
            'grados' => Grado::query()->whereHas('nivel.sede', fn (Builder $q) => $q->where('institucion_id', $institution->id))
                ->with('nivel:id,nombre,sede_id')->orderBy('orden')->get(['id', 'nivel_id', 'nombre']),
            'secciones' => Seccion::query()->forInstitution((int) $institution->id)->forAnioEscolar((int) $year->id)
                ->with('grado:id,nombre')->orderBy('nombre')->get(['id', 'grado_id', 'nombre']),
            'can_publish' => Gate::allows('social.publishCommunications', $institution),
            'filters' => $filters,
        ];
    }

    /** @param array<string, mixed> $data */
    public function publishCommunication(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, array $data): ComunicadoNoticia
    {
        return DB::transaction(function () use ($institution, $sede, $year, $user, $data): ComunicadoNoticia {
            Gate::authorize('social.publishCommunications', $institution);
            $this->assertContext($institution, $sede, $year, true);
            $segment = $this->resolveSegment($institution, $sede, $year, $data);

            $communication = ComunicadoNoticia::query()->create([
                'institucion_id' => $institution->id,
                ...$segment,
                'autor_id' => $user->id,
                'titulo' => trim($data['titulo']),
                'contenido_html' => SafeHtml::sanitize((string) $data['contenido_html']),
                'permite_comentarios' => (bool) ($data['permite_comentarios'] ?? false),
                'fijado' => (bool) ($data['fijado'] ?? false),
                'fecha_publicacion' => now(),
            ])->load(['sede:id,nombre', 'nivel:id,nombre', 'grado:id,nombre', 'seccion:id,nombre', 'autor:id,name']);

            $this->notifications->notifyMany(
                $this->communicationRecipients($institution, $year, $communication, $user),
                $institution, 'comunicados', 'nuevo_comunicado', 'normal',
                'Nuevo comunicado: '.$communication->titulo,
                'Hay una nueva publicación dirigida a tu comunidad educativa.',
                '/social/comunicados', ['comunicado_id' => (int) $communication->id],
            );

            return $communication;
        });
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function agendaPage(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, array $filters): array
    {
        $this->features->assertEnabled($institution, 'agenda');
        Gate::authorize('social.viewAgenda', $institution);
        $this->assertContext($institution, $sede, $year);

        $query = AgendaEventoIncidencia::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)
            ->with(['matricula.estudiante.apoderados', 'matricula.seccion.grado.nivel', 'autor:id,name', 'firmadoPorApoderado:id,nombres,apellido_paterno,apellido_materno'])
            ->when(filled($filters['seccion_id'] ?? null), fn (Builder $q) => $q->whereHas('matricula', fn (Builder $m) => $m->where('seccion_id', (int) $filters['seccion_id'])))
            ->when(filled($filters['estudiante_id'] ?? null), fn (Builder $q) => $q->whereHas('matricula', fn (Builder $m) => $m->where('estudiante_id', (int) $filters['estudiante_id'])))
            ->when(filled($filters['tipo'] ?? null), fn (Builder $q) => $q->where('tipo', $filters['tipo']));

        $sections = null;
        if (! $this->isStaff($user, $institution)) {
            $studentIds = $this->linkedStudentIds($institution, $year, $sede, $user);
            $query->whereHas('matricula', fn (Builder $m) => $m->whereIn('estudiante_id', $studentIds));
            $sections = $studentIds === [] ? [] : Matricula::query()->forInstitution((int) $institution->id)
                ->forAnioEscolar((int) $year->id)->forSede((int) $sede->id)->whereIn('estudiante_id', $studentIds)->pluck('seccion_id')->unique()->all();
        } elseif (! $this->hasAnyRole($user, $institution, ['promotor_director', 'coordinador_academico'])
            && $this->hasRole($user, $institution, 'docente')) {
            $sections = $this->teacherSectionIds($institution, $sede, $year, $user);
            $query->whereHas('matricula', fn (Builder $m) => $m->whereIn('seccion_id', $sections));
        }

        $events = $query->orderByDesc('fecha_evento')->orderByDesc('id')->paginate(30)->withQueryString();
        $matriculas = Matricula::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->where('estado', 'matriculado')
            ->when(is_array($sections), fn (Builder $q) => $q->whereIn('seccion_id', $sections))
            ->with(['estudiante:id,nombres,apellido_paterno,apellido_materno', 'seccion:id,nombre,grado_id', 'seccion.grado:id,nombre,nivel_id', 'seccion.grado.nivel:id,nombre'])
            ->orderBy('seccion_id')->get();

        return [
            'events' => $events,
            'sections' => Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->where('activo', true)->when(is_array($sections), fn (Builder $q) => $q->whereIn('id', $sections))
                ->with('grado:id,nombre')->orderBy('nombre')->get(['id', 'grado_id', 'nombre']),
            'students' => $matriculas->map(fn (Matricula $m): array => [
                'id' => (int) $m->estudiante_id,
                'matricula_id' => (int) $m->id,
                'name' => trim(($m->estudiante?->nombres ?? '').' '.($m->estudiante?->apellido_paterno ?? '').' '.($m->estudiante?->apellido_materno ?? '')),
                'section_id' => (int) $m->seccion_id,
                'section' => $m->seccion?->grado?->nombre.' · '.$m->seccion?->nombre,
                'level' => $m->seccion?->grado?->nivel?->nombre,
            ])->values(),
            'types' => ['tarea', 'conducta_positiva', 'conducta_negativa', 'incidencia_medica', 'comunicado_aula', 'citacion'],
            'stickers' => self::STICKERS,
            'can_create' => Gate::allows('social.manageAgenda', $institution),
            'filters' => $filters,
        ];
    }

    /** @param array<string, mixed> $data */
    public function createAgendaEvent(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, array $data): AgendaEventoIncidencia
    {
        return DB::transaction(function () use ($institution, $sede, $year, $user, $data): AgendaEventoIncidencia {
            $this->features->assertEnabled($institution, 'agenda');
            Gate::authorize('social.manageAgenda', $institution);
            $this->assertContext($institution, $sede, $year, true);
            $enrollment = Matricula::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->where('estado', 'matriculado')->with('seccion.grado.nivel')->lockForUpdate()
                ->findOrFail((int) $data['matricula_id']);
            if (! $this->hasAnyRole($user, $institution, ['promotor_director', 'coordinador_academico'])
                && $this->hasRole($user, $institution, 'docente')
                && ! in_array((int) $enrollment->seccion_id, $this->teacherSectionIds($institution, $sede, $year, $user), true)) {
                throw new InstitutionalRuleViolation('Solo puedes publicar eventos para las secciones que tienes asignadas.', 'Sección fuera de alcance', 403);
            }

            $sticker = $data['sticker_codigo'] ?? null;
            if ($sticker !== null) {
                $level = $enrollment->seccion?->grado?->nivel?->nombre;
                if ($data['tipo'] !== 'conducta_positiva' || ! $this->supportsPositiveStickers((string) $level) || ! in_array($sticker, self::STICKERS, true)) {
                    throw new InstitutionalRuleViolation('Los stickers de refuerzo se usan en conductas positivas de Inicial o Primaria.', 'Sticker no permitido', 422);
                }
            }

            $event = AgendaEventoIncidencia::query()->create([
                'matricula_id' => $enrollment->id, 'autor_id' => $user->id, 'tipo' => $data['tipo'],
                'titulo' => trim($data['titulo']), 'descripcion' => trim($data['descripcion']), 'sticker_codigo' => $sticker,
                'fecha_evento' => $data['fecha_evento'], 'fecha_entrega' => $data['fecha_entrega'] ?? null,
                'requiere_firma_padre' => (bool) ($data['requiere_firma_padre'] ?? true),
            ])->load(['matricula.estudiante.apoderados.user', 'matricula.seccion.grado.nivel', 'autor:id,name', 'firmadoPorApoderado']);

            $guardians = $event->matricula?->estudiante?->apoderados
                ?->map(fn (Apoderado $guardian): ?User => $guardian->user)
                ->filter(fn (?User $recipient): bool => $recipient !== null && (int) $recipient->id !== (int) $user->id)
                ?? collect();
            $this->notifications->notifyMany(
                $guardians, $institution, 'agenda', 'nuevo_evento', 'normal',
                'Nueva actualización en la agenda',
                'Hay una nueva actualización relacionada con un estudiante vinculado a tu familia.',
                '/social/agenda', ['evento_id' => (int) $event->id],
            );

            return $event;
        });
    }

    public function signAgendaEvent(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, int $eventId): AgendaEventoIncidencia
    {
        return DB::transaction(function () use ($institution, $sede, $year, $user, $eventId): AgendaEventoIncidencia {
            $this->features->assertEnabled($institution, 'agenda');
            Gate::authorize('social.signAgenda', $institution);
            $this->assertContext($institution, $sede, $year, true);
            $guardian = Apoderado::query()->forInstitution((int) $institution->id)->where('user_id', $user->id)->firstOrFail();
            $event = AgendaEventoIncidencia::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->with('matricula.estudiante')->lockForUpdate()->findOrFail($eventId);
            $linked = $event->matricula?->estudiante?->apoderados()->whereKey($guardian->id)->exists() ?? false;
            if (! $linked) {
                abort(404, 'El evento no pertenece a un estudiante vinculado a tu cuenta.');
            }
            if (! $event->requiere_firma_padre) {
                throw new InstitutionalRuleViolation('Este evento no requiere confirmación de lectura.', 'Firma no requerida', 422);
            }
            if ($event->fecha_firma_lectura !== null) {
                if ((int) $event->firmado_por_apoderado_id !== (int) $guardian->id) {
                    throw new InstitutionalRuleViolation('Este evento ya fue confirmado por otro apoderado autorizado.', 'Evento ya confirmado', 409);
                }
                return $event->load(['matricula.estudiante.apoderados', 'matricula.seccion.grado.nivel', 'autor:id,name', 'firmadoPorApoderado']);
            }

            $event->update(['firmado_por_apoderado_id' => $guardian->id, 'fecha_firma_lectura' => now()]);

            return $event->load(['matricula.estudiante.apoderados', 'matricula.seccion.grado.nivel', 'autor:id,name', 'firmadoPorApoderado']);
        });
    }

    /** @return array<string, mixed> */
    public function chatPage(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, ?int $conversationId): array
    {
        $this->features->assertEnabled($institution, 'chat');
        Gate::authorize('social.viewChat', $institution);
        $this->assertContext($institution, $sede, $year);

        $query = ChatConversacion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)
            ->with(['participantes.user:id,name,avatar_path', 'ultimoMensaje.remitente:id,name', 'estudianteReferencia:id,nombres,apellido_paterno,apellido_materno']);
        if (! $this->isChatDirector($user, $institution)) {
            $query->whereHas('participantes', fn (Builder $participant) => $participant->where('user_id', $user->id));
        }
        if ($this->isTreasury($user, $institution)) {
            $query->whereIn('tipo', ['administracion_apoderado', 'interno_personal']);
        }
        $conversations = $query->orderByDesc('ultimo_mensaje_at')->orderByDesc('id')->limit(100)->get();
        $selected = $conversationId !== null ? $conversations->firstWhere('id', $conversationId) : $conversations->first();
        $targets = $this->conversationTargets($institution, $sede, $year, $user);
        $studentOptions = $this->conversationStudentOptions($institution, $sede, $year, $user);

        return [
            'conversations' => $conversations,
            'selected' => $selected,
            'conversation_targets' => $targets,
            'conversation_students' => $studentOptions,
            'create_conversation_url' => route('social.chat.store'),
            'can_block' => Gate::allows('social.blockChat', $institution),
            'is_director' => $this->isChatDirector($user, $institution),
        ];
    }

    /** @return array<int, User> */
    private function conversationTargets(Institucion $institution, Sede $sede, AnioEscolar $year, User $user): array
    {
        $actorRoles = $user->roles()->where('institucion_id', $institution->id)->pluck('name')->all();
        $placements = Matricula::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->where('estado', 'matriculado')->get(['id', 'estudiante_id', 'seccion_id']);
        $sections = $placements->pluck('seccion_id')->map(fn ($id): int => (int) $id)->all();

        if (in_array('padre_apoderado', $actorRoles, true)) {
            $guardian = Apoderado::query()->forInstitution((int) $institution->id)->where('user_id', $user->id)->first();
            $studentIds = $guardian?->estudiantes()->whereIn('estudiantes.id', $placements->pluck('estudiante_id'))->pluck('estudiantes.id')->all() ?? [];
            $familySections = $placements->whereIn('estudiante_id', $studentIds)->pluck('seccion_id')->map(fn ($id): int => (int) $id)->all();
            $teacherIds = PersonalInstitucional::query()->whereHas('sede', fn (Builder $site) => $site->where('institucion_id', $institution->id))
                ->where(function (Builder $query) use ($familySections): void {
                $query->whereHas('seccionesTutoreadas', fn (Builder $sectionsQuery) => $sectionsQuery->whereIn('secciones.id', $familySections))
                    ->orWhereHas('asignacionesDocentes.seccion', fn (Builder $sectionsQuery) => $sectionsQuery->whereIn('secciones.id', $familySections));
            })->pluck('user_id')->all();
            return User::query()->where('institucion_id', $institution->id)->where('estado', 'activo')->where('id', '!=', $user->id)
                ->where(function (Builder $query) use ($institution, $teacherIds): void {
                    $query->whereHas('roles', fn (Builder $roles) => $roles->where('institucion_id', $institution->id)
                        ->whereIn('name', ['promotor_director', 'administrativo_tesoreria']))
                        ->orWhereIn('id', $teacherIds);
                })->orderBy('name')->get(['id', 'name'])->all();
        }

        $allowedSections = in_array('docente', $actorRoles, true)
            && array_intersect($actorRoles, ['promotor_director', 'coordinador_academico']) === []
            ? $this->teacherSectionIds($institution, $sede, $year, $user)
            : $sections;
        $allowedStudents = $placements->whereIn('seccion_id', $allowedSections)->pluck('estudiante_id')->unique()->all();
        $guardianUsers = Apoderado::query()->forInstitution((int) $institution->id)->whereHas('estudiantes', fn (Builder $students) => $students->whereIn('estudiantes.id', $allowedStudents))
            ->with('user:id,name,institucion_id,estado')->get()->pluck('user')->filter(fn (?User $candidate): bool => $candidate !== null && (int) $candidate->id !== (int) $user->id && $candidate->estado === 'activo');
        $staffUsers = User::query()->where('institucion_id', $institution->id)->where('estado', 'activo')->where('id', '!=', $user->id)
            ->whereHas('roles', fn (Builder $roles) => $roles->where('institucion_id', $institution->id)
                ->whereIn('name', ['promotor_director', 'coordinador_academico', 'docente', 'administrativo_tesoreria']))
            ->get(['id', 'name']);

        return $guardianUsers->merge($staffUsers)->unique('id')->sortBy('name')->values()->all();
    }

    /** @return array<int, Estudiante> */
    private function conversationStudentOptions(Institucion $institution, Sede $sede, AnioEscolar $year, User $user): array
    {
        $query = Estudiante::query()->forInstitution((int) $institution->id)
            ->whereHas('matriculas', fn (Builder $matriculas) => $matriculas->forInstitution((int) $institution->id)
                ->forSede((int) $sede->id)->forAnioEscolar((int) $year->id)->where('estado', 'matriculado'));
        if ($this->hasRole($user, $institution, 'padre_apoderado')) {
            $guardian = Apoderado::query()->forInstitution((int) $institution->id)->where('user_id', $user->id)->first();
            if ($guardian === null) return [];
            $query->whereHas('apoderados', fn (Builder $guardians) => $guardians->whereKey($guardian->id));
        } elseif ($this->hasRole($user, $institution, 'docente')
            && ! $this->hasAnyRole($user, $institution, ['promotor_director', 'coordinador_academico'])) {
            $query->whereHas('matriculas', fn (Builder $matriculas) => $matriculas->forInstitution((int) $institution->id)
                ->forSede((int) $sede->id)->forAnioEscolar((int) $year->id)->whereIn('seccion_id', $this->teacherSectionIds($institution, $sede, $year, $user)));
        }

        return $query->orderBy('apellido_paterno')->orderBy('nombres')->get(['id', 'nombres', 'apellido_paterno', 'apellido_materno'])->all();
    }

    /** @param array<string, mixed> $data */
    public function createConversation(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, array $data): ChatConversacion
    {
        return DB::transaction(function () use ($institution, $sede, $year, $user, $data): ChatConversacion {
            $this->features->assertEnabled($institution, 'chat');
            Gate::authorize('social.viewChat', $institution);
            $this->assertContext($institution, $sede, $year);

            $recipient = User::query()->where('institucion_id', $institution->id)->where('estado', 'activo')
                ->whereKey((int) $data['recipient_user_id'])->firstOrFail();
            if ((int) $recipient->id === (int) $user->id) {
                throw new InstitutionalRuleViolation('Selecciona a otra persona de la institución.', 'Destinatario no válido', 422);
            }

            $actorRoles = $user->roles()->where('institucion_id', $institution->id)->pluck('name')->all();
            $targetRoles = $recipient->roles()->where('institucion_id', $institution->id)->pluck('name')->all();
            $familyRoles = ['promotor_director', 'coordinador_academico', 'docente', 'administrativo_tesoreria'];
            $staffRoles = ['promotor_director', 'coordinador_academico', 'docente', 'administrativo_tesoreria'];
            $actorIsFamily = in_array('padre_apoderado', $actorRoles, true)
                && array_intersect($actorRoles, ['promotor_director', 'coordinador_academico']) === [];
            $targetIsFamily = in_array('padre_apoderado', $targetRoles, true)
                && Apoderado::query()->forInstitution((int) $institution->id)->where('user_id', $recipient->id)->exists();

            $placements = Matricula::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->where('estado', 'matriculado')->with('seccion:id,anio_escolar_id')->get();
            $allowedStudentIds = [];
            $allowedSectionIds = [];
            $type = 'interno_personal';

            if ($actorIsFamily) {
                if (array_intersect($targetRoles, ['docente', 'promotor_director', 'administrativo_tesoreria']) === []) {
                    throw new InstitutionalRuleViolation('Las familias pueden conversar con docentes, coordinación, Dirección o Tesorería.', 'Destinatario no permitido', 403);
                }
                $guardian = Apoderado::query()->forInstitution((int) $institution->id)->where('user_id', $user->id)->firstOrFail();
                $allowedStudentIds = $guardian->estudiantes()->whereIn('estudiantes.id', $placements->pluck('estudiante_id'))->pluck('estudiantes.id')->map(fn ($id): int => (int) $id)->all();
                $allowedSectionIds = $placements->whereIn('estudiante_id', $allowedStudentIds)->pluck('seccion_id')->map(fn ($id): int => (int) $id)->unique()->all();
                if (in_array('docente', $targetRoles, true) && array_intersect($targetRoles, ['promotor_director', 'coordinador_academico', 'administrativo_tesoreria']) === []) {
                    $teacherSections = $this->teacherSectionIds($institution, $sede, $year, $recipient);
                    if (array_intersect($teacherSections, $allowedSectionIds) === []) {
                        throw new InstitutionalRuleViolation('Ese docente no tiene una asignación vinculada a tus hijos en esta sede y año.', 'Destinatario fuera de alcance', 403);
                    }
                    $allowedSectionIds = array_values(array_intersect($teacherSections, $allowedSectionIds));
                    $type = 'docente_apoderado';
                } else {
                    $type = 'administracion_apoderado';
                }
            } elseif (array_intersect($actorRoles, $staffRoles) !== []) {
                if ($targetIsFamily) {
                    $guardian = Apoderado::query()->forInstitution((int) $institution->id)->where('user_id', $recipient->id)->firstOrFail();
                    $allowedStudentIds = $guardian->estudiantes()->whereIn('estudiantes.id', $placements->pluck('estudiante_id'))->pluck('estudiantes.id')->map(fn ($id): int => (int) $id)->all();
                    $allowedSectionIds = $placements->whereIn('estudiante_id', $allowedStudentIds)->pluck('seccion_id')->map(fn ($id): int => (int) $id)->all();
                    if (in_array('docente', $actorRoles, true) && array_intersect($actorRoles, ['promotor_director', 'coordinador_academico']) === []) {
                        $teacherSections = $this->teacherSectionIds($institution, $sede, $year, $user);
                        $allowedSectionIds = array_values(array_intersect($teacherSections, $allowedSectionIds));
                        $allowedStudentIds = $placements->whereIn('seccion_id', $allowedSectionIds)->whereIn('estudiante_id', $allowedStudentIds)->pluck('estudiante_id')->map(fn ($id): int => (int) $id)->unique()->all();
                    }
                    if ($allowedStudentIds === []) {
                        throw new InstitutionalRuleViolation('Ese apoderado no tiene estudiantes dentro de tu alcance institucional.', 'Destinatario fuera de alcance', 403);
                    }
                    $type = in_array('promotor_director', $actorRoles, true) || in_array('administrativo_tesoreria', $actorRoles, true)
                        ? 'administracion_apoderado'
                        : (in_array('coordinador_academico', $actorRoles, true) ? 'coordinacion_apoderado' : 'docente_apoderado');
                } elseif (array_intersect($targetRoles, $staffRoles) !== []) {
                    $type = 'interno_personal';
                } else {
                    throw new InstitutionalRuleViolation('Solo puedes iniciar conversaciones con apoderados de tu alcance o personal activo.', 'Destinatario no permitido', 403);
                }
            } else {
                throw new InstitutionalRuleViolation('Tu perfil no puede iniciar conversaciones institucionales.', 'Acción no permitida', 403);
            }

            $studentId = filled($data['estudiante_referencia_id'] ?? null) ? (int) $data['estudiante_referencia_id'] : null;
            if ($studentId !== null && ! in_array($studentId, $allowedStudentIds, true)) {
                throw new InstitutionalRuleViolation('El estudiante de referencia no pertenece al alcance de esta conversación.', 'Estudiante fuera de alcance', 403);
            }
            $placement = $studentId === null ? null : $placements->firstWhere('estudiante_id', $studentId);
            if ($studentId !== null && $placement === null) {
                throw new InstitutionalRuleViolation('El estudiante no tiene matrícula activa en la sede y año seleccionados.', 'Matrícula no disponible', 422);
            }
            if ($type === 'docente_apoderado' && $studentId === null) {
                $studentId = $allowedStudentIds[0] ?? null;
                $placement = $studentId === null ? null : $placements->firstWhere('estudiante_id', $studentId);
            }
            if ($placement !== null && $allowedSectionIds !== [] && ! in_array((int) $placement->seccion_id, $allowedSectionIds, true)) {
                throw new InstitutionalRuleViolation('La sección del estudiante no coincide con tu alcance.', 'Sección fuera de alcance', 403);
            }

            $participantIds = [(int) $user->id, (int) $recipient->id];
            sort($participantIds);
            $candidates = ChatConversacion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->where('tipo', $type)->where('estado', 'activa')
                ->where('estudiante_referencia_id', $studentId)->with('participantes:id,conversacion_id,user_id')->get();
            foreach ($candidates as $existing) {
                $existingIds = $existing->participantes->pluck('user_id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
                if ($existingIds === $participantIds) {
                    return $existing->load(['participantes.user:id,name,avatar_path', 'ultimoMensaje.remitente:id,name', 'estudianteReferencia']);
                }
            }

            $contextSectionId = $placement?->seccion_id;
            if ($contextSectionId === null) {
                $contextSectionId = $allowedSectionIds[0] ?? Seccion::query()->forInstitution((int) $institution->id)
                    ->forSede((int) $sede->id)->forAnioEscolar((int) $year->id)->where('activo', true)->value('id');
            }
            $conversation = ChatConversacion::query()->create([
                'anio_escolar_id' => $year->id, 'tipo' => $type,
                'seccion_id' => $contextSectionId, 'estudiante_referencia_id' => $studentId,
                'estado' => 'activa',
            ]);
            $conversation->participantes()->createMany([
                ['user_id' => $user->id, 'rol_en_chat' => $actorIsFamily ? 'apoderado' : ($type === 'interno_personal' ? 'personal' : 'personal'), 'puede_escribir' => true],
                ['user_id' => $recipient->id, 'rol_en_chat' => $targetIsFamily ? 'apoderado' : ($type === 'interno_personal' ? 'personal' : 'personal'), 'puede_escribir' => true],
            ]);

            return $conversation->load(['participantes.user:id,name,avatar_path', 'ultimoMensaje.remitente:id,name', 'estudianteReferencia']);
        });
    }

    /** @return Collection<int, ChatMensaje> */
    public function messages(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, int $conversationId): Collection
    {
        $this->features->assertEnabled($institution, 'chat');
        Gate::authorize('social.viewChat', $institution);
        $this->assertContext($institution, $sede, $year);

        return DB::transaction(function () use ($institution, $sede, $year, $user, $conversationId): Collection {
            $conversation = $this->conversationForUser($institution, $sede, $year, $user, $conversationId, false);
            $participant = ChatParticipante::query()->where('conversacion_id', $conversation->id)->where('user_id', $user->id)->lockForUpdate()->first();
            if ($participant !== null) {
                $participant->update(['ultimo_leido_at' => now()]);
                ChatMensaje::query()->where('conversacion_id', $conversation->id)->where('remitente_id', '!=', $user->id)->where('leido', false)->update(['leido' => true, 'updated_at' => now()]);
            }

            return $conversation->mensajes()->with('remitente:id,name')->orderByDesc('id')->limit(250)->get()->reverse()->values();
        });
    }

    /** @param array<string, mixed> $data */
    public function sendMessage(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, int $conversationId, array $data): ChatMensaje
    {
        return DB::transaction(function () use ($institution, $sede, $year, $user, $conversationId, $data): ChatMensaje {
            $this->features->assertEnabled($institution, 'chat');
            Gate::authorize('social.viewChat', $institution);
            $this->assertContext($institution, $sede, $year, true);
            $conversation = $this->conversationForUser($institution, $sede, $year, $user, $conversationId, true, true);
            if ($conversation->estado !== 'activa') {
                throw new InstitutionalRuleViolation('La conversación está archivada o bloqueada por Dirección y no admite nuevos mensajes.', 'Conversación cerrada', 403);
            }
            $participant = ChatParticipante::query()->where('conversacion_id', $conversation->id)->where('user_id', $user->id)->lockForUpdate()->first();
            if ($participant === null || ! $participant->puede_escribir) {
                throw new InstitutionalRuleViolation('Tu participación no tiene permiso para enviar mensajes.', 'Envío no permitido', 403);
            }

            $content = trim((string) $data['contenido']);
            [$flagged, $reason] = $this->auditMessage($content);
            $message = $conversation->mensajes()->create([
                'remitente_id' => $user->id, 'tipo_mensaje' => 'texto', 'contenido' => $content,
                'flag_auditoria_alerta' => $flagged, 'motivo_alerta' => $reason, 'leido' => false,
            ]);
            $conversation->update(['ultimo_mensaje_at' => $message->created_at]);

            $recipients = User::query()->whereIn('id', ChatParticipante::query()
                ->where('conversacion_id', $conversation->id)->where('user_id', '!=', $user->id)->select('user_id'))
                ->where('estado', 'activo')->get();
            $this->notifications->notifyMany(
                $recipients, $institution, 'chat', 'nuevo_mensaje', 'normal',
                'Nuevo mensaje en AulaCore', 'Tienes un nuevo mensaje. Abre AulaCore para consultarlo.',
                '/social/chat', ['conversacion_id' => (int) $conversation->id],
            );
            if ($flagged) {
                $directors = $this->notifications->institutionalUsers($institution, ['promotor_director'])
                    ->reject(fn (User $recipient): bool => (int) $recipient->id === (int) $user->id);
                $this->notifications->notifyMany(
                    $directors, $institution, 'chat', 'mensaje_para_revision', 'alta',
                    'Mensaje pendiente de revisión', 'Dirección debe revisar una alerta de moderación en el chat.',
                    '/social/chat', ['conversacion_id' => (int) $conversation->id],
                );
            }

            return $message->load('remitente:id,name');
        });
    }

    public function blockConversation(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, int $conversationId): ChatConversacion
    {
        return DB::transaction(function () use ($institution, $sede, $year, $user, $conversationId): ChatConversacion {
            $this->features->assertEnabled($institution, 'chat');
            Gate::authorize('social.blockChat', $institution);
            $this->assertContext($institution, $sede, $year, true);
            $conversation = ChatConversacion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->lockForUpdate()->findOrFail($conversationId);
            if ($conversation->estado === 'bloqueada_por_direccion') {
                return $conversation;
            }
            $before = ['estado' => $conversation->estado];
            $conversation->update(['estado' => 'bloqueada_por_direccion']);
            $this->auditLogger->log(
                (int) $institution->id, (int) $user->id, 'BLOQUEO_CONVERSACION_CHAT', 'chat_conversaciones', (int) $conversation->id,
                $before, ['estado' => $conversation->estado],
            );

            return $conversation->load(['participantes.user:id,name', 'ultimoMensaje.remitente:id,name']);
        });
    }

    /** @param array<string, mixed> $data
     * @return array{sede_id:?int,nivel_id:?int,grado_id:?int,seccion_id:?int}
     */
    private function resolveSegment(Institucion $institution, Sede $activeSite, AnioEscolar $year, array $data): array
    {
        $siteId = filled($data['sede_id'] ?? null) ? (int) $data['sede_id'] : null;
        $levelId = filled($data['nivel_id'] ?? null) ? (int) $data['nivel_id'] : null;
        $gradeId = filled($data['grado_id'] ?? null) ? (int) $data['grado_id'] : null;
        $sectionId = filled($data['seccion_id'] ?? null) ? (int) $data['seccion_id'] : null;
        $site = $siteId !== null
            ? Sede::query()->where('institucion_id', $institution->id)->where('activo', true)->findOrFail($siteId)
            : null;
        $level = $levelId !== null
            ? NivelEducativo::query()->whereKey($levelId)->whereHas('sede', fn (Builder $q) => $q->where('institucion_id', $institution->id))->firstOrFail()
            : null;
        $grade = $gradeId !== null
            ? Grado::query()->whereKey($gradeId)->with('nivel')->whereHas('nivel.sede', fn (Builder $q) => $q->where('institucion_id', $institution->id))->firstOrFail()
            : null;
        $section = $sectionId !== null
            ? Seccion::query()->forInstitution((int) $institution->id)->forAnioEscolar((int) $year->id)->where('activo', true)->with('grado.nivel')->findOrFail($sectionId)
            : null;

        $resolvedLevel = $section?->grado?->nivel ?? $grade?->nivel ?? $level;
        $resolvedSiteId = $section?->grado?->nivel?->sede_id ?? $resolvedLevel?->sede_id ?? $site?->id;
        if (($site !== null && $resolvedSiteId !== null && (int) $site->id !== (int) $resolvedSiteId)
            || ($level !== null && $resolvedLevel !== null && (int) $level->id !== (int) $resolvedLevel->id)
            || ($grade !== null && $section !== null && (int) $grade->id !== (int) $section->grado_id)) {
            throw new InstitutionalRuleViolation('La segmentación seleccionada no coincide entre sede, nivel, grado y sección.', 'Segmentación inconsistente', 422);
        }

        $siteId = $resolvedSiteId === null ? null : (int) $resolvedSiteId;
        if ($siteId !== null && (int) $siteId === (int) $activeSite->id) {
            $siteId = (int) $activeSite->id;
        }

        return [
            'sede_id' => $siteId,
            'nivel_id' => $resolvedLevel?->id === null ? null : (int) $resolvedLevel->id,
            'grado_id' => $section?->grado_id === null ? ($grade?->id === null ? null : (int) $grade->id) : (int) $section->grado_id,
            'seccion_id' => $section?->id === null ? null : (int) $section->id,
        ];
    }

    /** @return \Illuminate\Support\Collection<int, User> */
    private function communicationRecipients(
        Institucion $institution,
        AnioEscolar $year,
        ComunicadoNoticia $communication,
        User $author,
    ): \Illuminate\Support\Collection {
        $placements = Matricula::query()->forInstitution((int) $institution->id)
            ->forAnioEscolar((int) $year->id)->where('estado', 'matriculado')
            ->when($communication->seccion_id !== null, fn (Builder $query) => $query->where('seccion_id', $communication->seccion_id))
            ->when($communication->grado_id !== null, fn (Builder $query) => $query->whereHas('seccion', fn (Builder $section) => $section->where('grado_id', $communication->grado_id)))
            ->when($communication->nivel_id !== null, fn (Builder $query) => $query->whereHas('seccion.grado', fn (Builder $grade) => $grade->where('nivel_id', $communication->nivel_id)))
            ->when($communication->sede_id !== null, fn (Builder $query) => $query->forSede((int) $communication->sede_id))
            ->with(['estudiante.user', 'estudiante.apoderados.user'])->get();

        $familyRecipients = $placements->flatMap(function (Matricula $placement): array {
            $student = $placement->estudiante;
            return [
                $student?->user,
                ...($student?->apoderados?->map(fn (Apoderado $guardian): ?User => $guardian->user)->all() ?? []),
            ];
        })->filter(fn (?User $recipient): bool => $recipient !== null)->keyBy('id');

        $staff = $this->notifications->institutionalUsers($institution, ['promotor_director', 'coordinador_academico', 'docente'])
            ->when($communication->sede_id !== null, fn (\Illuminate\Support\Collection $users): \Illuminate\Support\Collection => $users
                ->filter(fn (User $recipient): bool => (int) $recipient->sede_default_id === (int) $communication->sede_id));

        return $familyRecipients->merge($staff)->reject(fn (User $recipient): bool => (int) $recipient->id === (int) $author->id)
            ->unique('id')->values();
    }

    private function conversationForUser(
        Institucion $institution,
        Sede $sede,
        AnioEscolar $year,
        User $user,
        int $conversationId,
        bool $requireParticipant,
        bool $lock = false,
    ): ChatConversacion {
        $query = ChatConversacion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id);
        if ($lock) {
            $query->lockForUpdate();
        }
        $conversation = $query->findOrFail($conversationId);
        if ($this->isTreasury($user, $institution)
            && ! in_array($conversation->tipo, ['administracion_apoderado', 'interno_personal'], true)) {
            abort(404, 'La conversación no existe o no pertenece a los tipos habilitados para tu perfil.');
        }
        $participant = ChatParticipante::query()->where('conversacion_id', $conversation->id)->where('user_id', $user->id)->exists();
        if (! $participant && ! $this->isChatDirector($user, $institution)) {
            abort(404, 'La conversación no existe o no pertenece a tu cuenta.');
        }
        if ($requireParticipant && ! $participant) {
            throw new InstitutionalRuleViolation('Debes formar parte de la conversación para enviar o leer mensajes.', 'Participación requerida', 403);
        }

        return $conversation;
    }

    /** @return array{sedes:list<int>,niveles:list<int>,grados:list<int>,secciones:list<int>} */
    private function audienceSegments(Institucion $institution, AnioEscolar $year, Sede $sede, User $user): array
    {
        $studentIds = $this->linkedStudentIds($institution, $year, $sede, $user);
        $placements = $studentIds === [] ? collect() : Matricula::query()->forInstitution((int) $institution->id)
            ->forAnioEscolar((int) $year->id)->forSede((int) $sede->id)->whereIn('estudiante_id', $studentIds)
            ->with('seccion.grado.nivel')->get();

        return [
            'sedes' => $placements->map(fn (Matricula $m) => (int) ($m->seccion?->grado?->nivel?->sede_id ?? 0))->filter()->unique()->values()->all(),
            'niveles' => $placements->map(fn (Matricula $m) => (int) ($m->seccion?->grado?->nivel_id ?? 0))->filter()->unique()->values()->all(),
            'grados' => $placements->map(fn (Matricula $m) => (int) ($m->seccion?->grado_id ?? 0))->filter()->unique()->values()->all(),
            'secciones' => $placements->pluck('seccion_id')->map(fn ($id): int => (int) $id)->unique()->values()->all(),
        ];
    }

    /** @param list<int> $allowed */
    private function restrictSegment(Builder $query, string $column, array $allowed): Builder
    {
        return $query->where(fn (Builder $scope) => $scope->whereNull($column)->orWhereIn($column, $allowed));
    }

    /** @return list<int> */
    private function linkedStudentIds(Institucion $institution, AnioEscolar $year, Sede $sede, User $user): array
    {
        $guardianId = Apoderado::query()->forInstitution((int) $institution->id)->where('user_id', $user->id)->value('id');
        return Estudiante::query()->forInstitution((int) $institution->id)
            ->where(function (Builder $students) use ($user, $guardianId, $institution): void {
                $students->where('user_id', $user->id);
                if ($guardianId !== null) {
                    $students->orWhereHas('apoderados', fn (Builder $guardians) => $guardians
                        ->where('institucion_id', $institution->id)->whereKey($guardianId));
                }
            })
            ->whereHas('matriculas', fn (Builder $matriculas) => $matriculas->forInstitution((int) $institution->id)
                ->forAnioEscolar((int) $year->id)->forSede((int) $sede->id)->where('estado', 'matriculado'))
            ->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    /** @return list<int> */
    private function teacherSectionIds(Institucion $institution, Sede $sede, AnioEscolar $year, User $user): array
    {
        $personal = PersonalInstitucional::query()->where('user_id', $user->id)
            ->whereHas('sede', fn (Builder $q) => $q->where('institucion_id', $institution->id)->where('activo', true))
            ->first();
        if ($personal === null) {
            return [];
        }
        $tutored = Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->where('tutor_id', $personal->id)->pluck('id');
        $assigned = AsignacionDocente::query()->where('docente_id', $personal->id)
            ->whereHas('seccion', fn (Builder $section) => $section->forInstitution((int) $institution->id)
                ->forSede((int) $sede->id)->forAnioEscolar((int) $year->id))
            ->with('seccion:id')->get()->pluck('seccion_id');

        return $tutored->merge($assigned)->map(fn ($id): int => (int) $id)->unique()->values()->all();
    }

    private function assertContext(Institucion $institution, Sede $sede, AnioEscolar $year, bool $lock = false): void
    {
        $siteQuery = Sede::query()->where('institucion_id', $institution->id)->where('activo', true);
        $yearQuery = AnioEscolar::query()->where('institucion_id', $institution->id)->where('estado', 'activo');
        $siteQuery->findOrFail($sede->id);
        $yearQuery->findOrFail($year->id);
    }

    private function isStaff(User $user, Institucion $institution): bool
    {
        return (bool) $user->es_superadmin || $this->hasAnyRole($user, $institution, ['promotor_director', 'coordinador_academico', 'docente']);
    }

    private function isCommunicationsStaff(User $user, Institucion $institution): bool
    {
        return $this->isStaff($user, $institution) || $this->hasRole($user, $institution, 'administrativo_tesoreria');
    }

    private function isTreasury(User $user, Institucion $institution): bool
    {
        return ! $user->es_superadmin
            && ! $this->hasAnyRole($user, $institution, ['promotor_director', 'coordinador_academico'])
            && $this->hasRole($user, $institution, 'administrativo_tesoreria');
    }

    private function supportsPositiveStickers(string $level): bool
    {
        $normalized = mb_strtolower(trim($level));
        $normalized = preg_replace('/^(?:educaci[oó]n|nivel)\s+/u', '', $normalized) ?? $normalized;

        return in_array($normalized, ['inicial', 'primaria'], true);
    }

    private function isChatDirector(User $user, Institucion $institution): bool
    {
        return (bool) $user->es_superadmin || $this->hasRole($user, $institution, 'promotor_director');
    }

    /** @param list<string> $roles */
    private function hasAnyRole(User $user, Institucion $institution, array $roles): bool
    {
        return $user->roles()->where('institucion_id', $institution->id)->whereIn('name', $roles)->exists();
    }

    private function hasRole(User $user, Institucion $institution, string $role): bool
    {
        return $user->roles()->where('institucion_id', $institution->id)->where('name', $role)->exists();
    }

    /** @return array{0:bool,1:?string} */
    private function auditMessage(string $content): array
    {
        $rules = [
            'amenazas o intimidación' => '/\b(?:amenaza|amenazar|amenazas)\b/ui',
            'violencia física' => '/\b(?:matar|golpear|violencia|agredir)\b/ui',
            'riesgo de autolesión' => '/\b(?:suicidio|autolesi[oó]n|hacerme da[nñ]o)\b/ui',
            'abuso o acoso' => '/\b(?:abuso|acoso|extorsi[oó]n)\b/ui',
        ];
        foreach ($rules as $reason => $pattern) {
            if (preg_match($pattern, $content) === 1) {
                return [true, $reason];
            }
        }

        return [false, null];
    }
}
