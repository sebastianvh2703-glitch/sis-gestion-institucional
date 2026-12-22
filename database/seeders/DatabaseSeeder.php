<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AnioEscolar;
use App\Models\AlertaRiesgoEstudiantil;
use App\Models\AgendaEventoIncidencia;
use App\Models\AuditoriaSistema;
use App\Models\Apoderado;
use App\Models\AreaCurricular;
use App\Models\Asistencia;
use App\Models\AsignacionDocente;
use App\Models\CalificacionCompetenciaPeriodo;
use App\Models\CalificacionFinalArea;
use App\Models\Competencia;
use App\Models\ComprobanteElectronico;
use App\Models\CriterioEvaluacion;
use App\Models\ConceptoCobro;
use App\Models\ComunicadoNoticia;
use App\Models\CuentaPorCobrar;
use App\Models\ChatConversacion;
use App\Models\ChatMensaje;
use App\Models\ChatParticipante;
use App\Models\EscalaCalificacion;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\MallaCurricular;
use App\Models\NivelEducativo;
use App\Models\NotificacionUsuario;
use App\Models\PeriodoEvaluacion;
use App\Models\PagoDetalle;
use App\Models\PagoRecibo;
use App\Models\PersonalInstitucional;
use App\Models\PlanSuscripcion;
use App\Models\Role;
use App\Models\Sede;
use App\Models\Seccion;
use App\Models\SuscripcionInstitucion;
use App\Models\User;
use App\Models\Permission;
use App\Services\Institutional\RolePermissionCatalog;
use App\Support\SafeHtml;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const DEMO_PASSWORD = 'Demo2026!';

    public function run(): void
    {
        DB::transaction(function (): void {
            $plans = $this->seedPlans();

            $institution = Institucion::query()->updateOrCreate(
                ['ruc' => '20609988776'],
                [
                    'razon_social' => 'Colegio Innova EBR S.A.C.',
                    'nombre_comercial' => 'Colegio Innova EBR',
                    'codigo_modular_general' => '1501234',
                    'logo_path' => null,
                    'direccion_fiscal' => 'Av. Los Educadores 450, San Isidro, Lima',
                    'telefono' => '+51 1 555 0140',
                    'email_contacto' => 'contacto@innova-ebr.demo',
                    'configuracion_json' => [
                        'moneda' => 'PEN',
                        'zona_horaria' => 'America/Lima',
                        'redondeo' => 2,
                    ],
                    'activo' => true,
                ],
            );

            $principal = Sede::query()->withTrashed()->firstOrNew([
                'institucion_id' => $institution->id,
                'codigo_local' => '1501311',
            ]);
            $principal->fill([
                'nombre' => 'Sede Principal',
                'direccion' => 'Av. Los Educadores 450, San Isidro, Lima',
                'ubigeo' => '150131',
                'telefono' => '+51 1 555 0141',
                'es_principal' => true,
                'activo' => true,
            ])->save();
            if ($principal->trashed()) {
                $principal->restore();
            }

            $anexo = Sede::query()->withTrashed()->firstOrNew([
                'institucion_id' => $institution->id,
                'codigo_local' => '1501401',
            ]);
            $anexo->fill([
                'nombre' => 'Sede Anexo Surco',
                'direccion' => 'Jr. Las Aulas 180, Santiago de Surco, Lima',
                'ubigeo' => '150140',
                'telefono' => '+51 1 555 0142',
                'es_principal' => false,
                'activo' => true,
            ])->save();
            if ($anexo->trashed()) {
                $anexo->restore();
            }

            $schoolYear = AnioEscolar::query()->updateOrCreate(
                ['institucion_id' => $institution->id, 'anio' => 2026],
                [
                    'nombre' => 'Año Escolar 2026',
                    'fecha_inicio' => '2026-01-01',
                    'fecha_fin' => '2026-12-31',
                    'estado' => 'activo',
                    'permitir_notas_extemporaneas' => false,
                ],
            );

            $periods = [
                ['I Bimestre', 1, '2026-03-02', '2026-05-08', 'abierto'],
                ['II Bimestre', 2, '2026-05-11', '2026-07-24', 'pendiente'],
                ['III Bimestre', 3, '2026-08-03', '2026-10-09', 'pendiente'],
                ['IV Bimestre', 4, '2026-10-12', '2026-12-18', 'pendiente'],
            ];

            foreach ($periods as [$name, $order, $start, $end, $state]) {
                PeriodoEvaluacion::query()->updateOrCreate(
                    ['anio_escolar_id' => $schoolYear->id, 'numero_orden' => $order],
                    [
                        'tipo_periodo' => 'bimestre',
                        'nombre' => $name,
                        'fecha_inicio' => $start,
                        'fecha_fin' => $end,
                        'fecha_cierre_notas' => null,
                        'estado' => $state,
                    ],
                );
            }

            $subscription = SuscripcionInstitucion::query()
                ->where('institucion_id', $institution->id)
                ->where('ciclo', 'anual')
                ->first();
            $subscription ??= new SuscripcionInstitucion();
            $subscription->fill([
                'institucion_id' => $institution->id,
                'plan_id' => $plans['pro']->id,
                'ciclo' => 'anual',
                'fecha_inicio' => '2026-01-01',
                'fecha_fin' => '2027-01-01',
                'estado' => 'activa',
                'limites_override_json' => null,
            ])->save();

            $baseRoles = $this->seedRoles();
            $institutionRoles = $this->seedInstitutionRoles($institution);
            $superAdmin = $this->seedUser([
                'email' => 'superadmin@sistema.pe',
                'numero_documento' => '70000001',
                'name' => 'SuperAdmin SaaS',
                'nombres' => 'SuperAdmin',
                'apellido_paterno' => 'Plataforma',
                'apellido_materno' => null,
                'tipo_documento' => 'DNI',
                'institucion_id' => null,
                'sede_default_id' => null,
                'es_superadmin' => true,
                'telefono_movil' => '+51 900 000 001',
            ]);
            $superAdmin->roles()->syncWithoutDetaching([$baseRoles['superadmin_saas']->id]);

            $director = $this->seedUser([
                'email' => 'director@innova-ebr.demo',
                'numero_documento' => '71234567',
                'name' => 'Lucía Fernández Rojas',
                'nombres' => 'Lucía',
                'apellido_paterno' => 'Fernández',
                'apellido_materno' => 'Rojas',
                'tipo_documento' => 'DNI',
                'institucion_id' => $institution->id,
                'sede_default_id' => $principal->id,
                'es_superadmin' => false,
                'telefono_movil' => '+51 987 321 400',
            ]);
            $director->roles()->sync([$institutionRoles['promotor_director']->id]);
            $this->seedStaff($director, $principal, [
                'codigo_empleado' => 'DIR-2026-001',
                'cargo' => 'Directora general',
                'especialidad_pedagogica' => null,
                'tipo_contrato' => 'planilla',
                'fecha_ingreso' => '2022-03-01',
                'fecha_cese' => null,
                'numero_colegiatura' => null,
                'estado_laboral' => 'activo',
            ]);

            $teacher = $this->seedUser([
                'email' => 'docente@innova-ebr.demo',
                'numero_documento' => '72345678',
                'name' => 'Marco Salazar Paredes',
                'nombres' => 'Marco',
                'apellido_paterno' => 'Salazar',
                'apellido_materno' => 'Paredes',
                'tipo_documento' => 'DNI',
                'institucion_id' => $institution->id,
                'sede_default_id' => $principal->id,
                'es_superadmin' => false,
                'telefono_movil' => '+51 987 321 401',
            ]);
            $teacher->roles()->sync([$institutionRoles['docente']->id]);
            $this->seedStaff($teacher, $principal, [
                'codigo_empleado' => 'DOC-2026-014',
                'cargo' => 'Docente de Educación Primaria',
                'especialidad_pedagogica' => 'Educación Primaria',
                'tipo_contrato' => 'planilla',
                'fecha_ingreso' => '2023-03-01',
                'fecha_cese' => null,
                'numero_colegiatura' => null,
                'estado_laboral' => 'activo',
            ]);

            $coordinator = $this->seedUser([
                'email' => 'coordinacion@innova-ebr.demo',
                'numero_documento' => '73456709',
                'name' => 'Andrea Paredes Núñez',
                'nombres' => 'Andrea',
                'apellido_paterno' => 'Paredes',
                'apellido_materno' => 'Núñez',
                'tipo_documento' => 'DNI',
                'institucion_id' => $institution->id,
                'sede_default_id' => $principal->id,
                'es_superadmin' => false,
                'telefono_movil' => '+51 987 321 409',
            ]);
            $coordinator->roles()->sync([$institutionRoles['coordinador_academico']->id]);
            $this->seedStaff($coordinator, $principal, [
                'codigo_empleado' => 'COO-2026-002',
                'cargo' => 'Coordinadora académica',
                'especialidad_pedagogica' => 'Gestión curricular EBR',
                'tipo_contrato' => 'planilla',
                'fecha_ingreso' => '2023-03-01',
                'fecha_cese' => null,
                'numero_colegiatura' => null,
                'estado_laboral' => 'activo',
            ]);

            $cashier = $this->seedUser([
                'email' => 'tesoreria@innova-ebr.demo',
                'numero_documento' => '73456710',
                'name' => 'Jorge Medina Torres',
                'nombres' => 'Jorge',
                'apellido_paterno' => 'Medina',
                'apellido_materno' => 'Torres',
                'tipo_documento' => 'DNI',
                'institucion_id' => $institution->id,
                'sede_default_id' => $principal->id,
                'es_superadmin' => false,
                'telefono_movil' => '+51 987 321 410',
            ]);
            $cashier->roles()->sync([$institutionRoles['administrativo_tesoreria']->id]);
            $this->seedStaff($cashier, $principal, [
                'codigo_empleado' => 'TES-2026-003',
                'cargo' => 'Administrativo de tesorería',
                'especialidad_pedagogica' => null,
                'tipo_contrato' => 'planilla',
                'fecha_ingreso' => '2024-01-08',
                'fecha_cese' => null,
                'numero_colegiatura' => null,
                'estado_laboral' => 'activo',
            ]);

            $this->seedAcademicCatalog(
                $principal,
                $schoolYear,
                $teacher->personalInstitucional()->firstOrFail(),
                $director->personalInstitucional()->firstOrFail(),
            );
            $this->seedDemoStudents($institution, $principal, $schoolYear);
            $this->seedDemoEvaluations($institution, $schoolYear);
            $this->seedDemoTreasury($institution, $schoolYear);
            $this->seedDemoPortalRecords($institution, $schoolYear);
            $this->seedDemoSocial($institution, $principal, $schoolYear, $director, $teacher);
            $this->seedDemoAuditAndRisk($institution, $schoolYear, $director);
            $this->seedDemoNotifications($institution, $director, $teacher);
        });
    }

    private function seedDemoNotifications(Institucion $institution, User $director, User $teacher): void
    {
        $guardianUser = User::query()->where('institucion_id', $institution->id)
            ->where('email', 'rosa.ramos@familia.innova-ebr.demo')->first();
        $items = [
            [$director, 'institucional', 'auditoria', 'normal', 'Registro institucional actualizado', 'Hay actividad institucional disponible para revisión.', '/institucional/auditoria'],
            [$director, 'institucional', 'nuevo_comunicado', 'normal', 'Comunicado publicado', 'Tu institución publicó una actualización para la comunidad educativa.', '/social/comunicados'],
            [$teacher, 'social', 'nuevo_mensaje', 'normal', 'Nuevo mensaje en AulaCore', 'Tienes un mensaje pendiente de revisar en el chat institucional.', '/social/chat'],
            [$guardianUser, 'agenda', 'nuevo_evento', 'normal', 'Nueva actualización en la agenda', 'Hay una nueva actualización relacionada con un estudiante vinculado a tu familia.', '/social/agenda'],
        ];

        foreach ($items as [$recipient, $module, $type, $priority, $title, $message, $url]) {
            if (! $recipient instanceof User) {
                continue;
            }

            NotificacionUsuario::query()->updateOrCreate(
                ['institucion_id' => $institution->id, 'user_id' => $recipient->id, 'modulo' => $module, 'tipo' => $type, 'titulo' => $title],
                ['prioridad' => $priority, 'mensaje' => $message, 'url_accion' => $url, 'datos_json' => ['demo' => true], 'leida_at' => null],
            );
        }
    }

    /** @return array<string, PlanSuscripcion> */
    private function seedPlans(): array
    {
        $definitions = [
            'basico' => [
                'nombre' => 'Básico',
                'precio_mensual' => 129.00,
                'precio_anual' => 1290.00,
                'max_sedes' => 1,
                'max_estudiantes' => 800,
                'max_almacenamiento_mb' => 5120,
                'marca_blanca' => false,
                'modulos_habilitados_json' => ['institucional', 'academica', 'matricula', 'comunicados'],
            ],
            'pro' => [
                'nombre' => 'Pro',
                'precio_mensual' => 279.00,
                'precio_anual' => 2790.00,
                'max_sedes' => 5,
                'max_estudiantes' => 5000,
                'max_almacenamiento_mb' => 20480,
                'marca_blanca' => true,
                'modulos_habilitados_json' => ['institucional', 'academica', 'matricula', 'asistencia', 'tesoreria', 'agenda', 'chat', 'social', 'comunicados', 'analitica_avanzada'],
            ],
            'enterprise' => [
                'nombre' => 'Enterprise',
                'precio_mensual' => 649.00,
                'precio_anual' => 6490.00,
                'max_sedes' => 50,
                'max_estudiantes' => 25000,
                'max_almacenamiento_mb' => 102400,
                'marca_blanca' => true,
                'modulos_habilitados_json' => [
                    'institucional',
                    'academica',
                    'matricula',
                    'asistencia',
                    'tesoreria',
                    'agenda',
                    'chat',
                    'social',
                    'comunicados',
                    'analitica_avanzada',
                    'asistente_ia',
                    'alertas_riesgo',
                ],
            ],
        ];

        $plans = [];

        foreach ($definitions as $slug => $attributes) {
            $plans[$slug] = PlanSuscripcion::query()->updateOrCreate(
                ['slug' => $slug],
                [...$attributes, 'activo' => true],
            );
        }

        return $plans;
    }

    /** @return array<string, Role> */
    private function seedRoles(): array
    {
        $names = [
            'promotor_director',
            'coordinador_academico',
            'docente',
            'administrativo_tesoreria',
            'padre_apoderado',
            'estudiante',
            'superadmin_saas',
        ];

        $roles = [];

        foreach ($names as $name) {
            $roles[$name] = Role::query()->updateOrCreate(
                ['institucion_id' => null, 'name' => $name, 'guard_name' => 'web'],
            );
        }

        foreach (RolePermissionCatalog::names() as $permissionName) {
            Permission::query()->updateOrCreate(
                ['name' => $permissionName, 'guard_name' => 'web'],
            );
        }

        return $roles;
    }

    /** @return array<string, Role> */
    private function seedInstitutionRoles(Institucion $institution): array
    {
        $permissions = Permission::query()->where('guard_name', 'web')->get()->keyBy('name');
        $defaultPermissions = RolePermissionCatalog::defaultsByRole();
        $roles = [];

        foreach ($defaultPermissions as $name => $permissionNames) {
            $role = Role::query()->updateOrCreate(
                ['institucion_id' => $institution->id, 'name' => $name, 'guard_name' => 'web'],
            );
            $role->permissions()->sync(collect($permissionNames)
                ->map(fn (string $permissionName): ?int => $permissions->get($permissionName)?->id)
                ->filter()->all());
            $roles[$name] = $role;
        }

        return $roles;
    }

    /** @param array<string, mixed> $attributes */
    private function seedUser(array $attributes): User
    {
        $isSuperAdmin = (bool) ($attributes['es_superadmin'] ?? false);
        unset($attributes['es_superadmin']);
        $user = User::query()->withTrashed()->firstOrNew(['email' => $attributes['email']]);
        if ($user->trashed()) {
            $user->restore();
        }

        $user->fill([
            ...$attributes,
            'estado' => 'activo',
            'email_verified_at' => now(),
            'password' => self::DEMO_PASSWORD,
        ])->save();
        $user->es_superadmin = $isSuperAdmin;
        $user->save();

        return $user;
    }

    /** @param array<string, mixed> $attributes */
    private function seedStaff(User $user, Sede $sede, array $attributes): void
    {
        $personal = PersonalInstitucional::query()->withTrashed()->firstOrNew(['user_id' => $user->id]);
        if ($personal->trashed()) {
            $personal->restore();
        }

        $personal->fill([
            ...$attributes,
            'user_id' => $user->id,
            'sede_id' => $sede->id,
        ])->save();
    }

    private function seedAcademicCatalog(
        Sede $sede,
        AnioEscolar $schoolYear,
        PersonalInstitucional $teacher,
        PersonalInstitucional $director,
    ): void {
        $catalog = [
            'Inicial' => [
                'codigo_modular' => '1501234', 'tipo_calificacion' => 'literal',
                'grades' => [['INI03', '3 Años', 1, 3], ['INI04', '4 Años', 2, 4], ['INI05', '5 Años', 3, 5]],
                'areas' => [
                    ['MAT', 'Matemática', 'MAT', 1, 4, ['Resuelve problemas de cantidad', 'Resuelve problemas de forma, movimiento y localización']],
                    ['COM', 'Comunicación', 'COM', 2, 5, ['Se comunica oralmente en su lengua materna', 'Lee diversos tipos de textos escritos en su lengua materna', 'Escribe diversos tipos de textos en su lengua materna']],
                    ['PS', 'Personal Social', 'PS', 3, 4, ['Construye su identidad', 'Convive y participa democráticamente en la búsqueda del bien común']],
                    ['CYT', 'Ciencia y Tecnología', 'CyT', 4, 4, ['Indaga mediante métodos científicos para construir sus conocimientos']],
                ],
            ],
            'Primaria' => [
                'codigo_modular' => '1501235', 'tipo_calificacion' => 'literal',
                'grades' => [
                    ['PRI01', '1° Primaria', 1, 6], ['PRI02', '2° Primaria', 2, 7], ['PRI03', '3° Primaria', 3, 8],
                    ['PRI04', '4° Primaria', 4, 9], ['PRI05', '5° Primaria', 5, 10], ['PRI06', '6° Primaria', 6, 11],
                ],
                'areas' => [
                    ['MAT', 'Matemática', 'MAT', 1, 5, ['Resuelve problemas de cantidad', 'Resuelve problemas de regularidad, equivalencia y cambio', 'Resuelve problemas de forma, movimiento y localización', 'Resuelve problemas de gestión de datos e incertidumbre']],
                    ['COM', 'Comunicación', 'COM', 2, 5, ['Se comunica oralmente en su lengua materna', 'Lee diversos tipos de textos escritos en su lengua materna', 'Escribe diversos tipos de textos en su lengua materna']],
                    ['PS', 'Personal Social', 'PS', 3, 3, ['Construye su identidad', 'Convive y participa democráticamente en la búsqueda del bien común', 'Construye interpretaciones históricas', 'Gestiona responsablemente el espacio y el ambiente', 'Gestiona responsablemente los recursos económicos']],
                    ['CYT', 'Ciencia y Tecnología', 'CyT', 4, 3, ['Indaga mediante métodos científicos para construir sus conocimientos', 'Explica el mundo físico basándose en conocimientos sobre los seres vivos, materia y energía, biodiversidad, Tierra y universo', 'Diseña y construye soluciones tecnológicas para resolver problemas de su entorno']],
                    ['ING', 'Inglés como lengua extranjera', 'ING', 5, 2, ['Se comunica oralmente en inglés como lengua extranjera', 'Lee diversos tipos de textos en inglés como lengua extranjera', 'Escribe diversos tipos de textos en inglés como lengua extranjera']],
                ],
            ],
            'Secundaria' => [
                'codigo_modular' => '1501236', 'tipo_calificacion' => 'mixto',
                'grades' => [
                    ['SEC01', '1° Secundaria', 1, 12], ['SEC02', '2° Secundaria', 2, 13], ['SEC03', '3° Secundaria', 3, 14],
                    ['SEC04', '4° Secundaria', 4, 15], ['SEC05', '5° Secundaria', 5, 16],
                ],
                'areas' => [
                    ['MAT', 'Matemática', 'MAT', 1, 6, ['Resuelve problemas de cantidad', 'Resuelve problemas de regularidad, equivalencia y cambio', 'Resuelve problemas de forma, movimiento y localización', 'Resuelve problemas de gestión de datos e incertidumbre']],
                    ['COM', 'Comunicación', 'COM', 2, 5, ['Se comunica oralmente en su lengua materna', 'Lee diversos tipos de textos escritos en su lengua materna', 'Escribe diversos tipos de textos en su lengua materna']],
                    ['DPCC', 'Desarrollo Personal, Ciudadanía y Cívica', 'DPCC', 3, 3, ['Construye su identidad', 'Convive y participa democráticamente en la búsqueda del bien común']],
                    ['CYT', 'Ciencia y Tecnología', 'CyT', 4, 5, ['Indaga mediante métodos científicos para construir sus conocimientos', 'Explica el mundo físico basándose en conocimientos sobre los seres vivos, materia y energía, biodiversidad, Tierra y universo', 'Diseña y construye soluciones tecnológicas para resolver problemas de su entorno']],
                    ['ING', 'Inglés como lengua extranjera', 'ING', 5, 3, ['Se comunica oralmente en inglés como lengua extranjera', 'Lee diversos tipos de textos en inglés como lengua extranjera', 'Escribe diversos tipos de textos en inglés como lengua extranjera']],
                ],
            ],
        ];

        foreach ($catalog as $levelName => $definition) {
            $level = NivelEducativo::query()->updateOrCreate(
                ['sede_id' => $sede->id, 'nombre' => $levelName],
                [
                    'codigo_modular' => $definition['codigo_modular'],
                    'tipo_calificacion' => $definition['tipo_calificacion'],
                    'activo' => true,
                ],
            );

            $grades = [];
            foreach ($definition['grades'] as [$code, $name, $order, $age]) {
                $grades[$code] = Grado::query()->updateOrCreate(
                    ['nivel_id' => $level->id, 'codigo_siagie' => $code],
                    ['nombre' => $name, 'orden' => $order, 'edad_normativa' => $age],
                );
            }

            $areas = [];
            foreach ($definition['areas'] as [$code, $name, $abbr, $order, $hours, $competencyNames]) {
                $area = AreaCurricular::query()->updateOrCreate(
                    ['nivel_id' => $level->id, 'codigo_siagie' => $code],
                    [
                        'nombre' => $name,
                        'abreviatura' => $abbr,
                        'es_oficial_minedu' => true,
                        'orden_libreta' => $order,
                    ],
                );
                $areas[$code] = $area;

                foreach ($competencyNames as $orderCompetency => $competencyName) {
                    Competencia::query()->updateOrCreate(
                        ['area_id' => $area->id, 'nombre' => $competencyName],
                        [
                            'codigo_siagie' => null,
                            'descripcion' => null,
                            'orden' => $orderCompetency + 1,
                            'activo' => true,
                        ],
                    );
                }

                foreach ($grades as $grade) {
                    MallaCurricular::query()->updateOrCreate(
                        ['anio_escolar_id' => $schoolYear->id, 'grado_id' => $grade->id, 'area_id' => $area->id],
                        ['horas_semanales' => $hours, 'peso_area' => 100.00, 'se_promedia' => true],
                    );
                }
            }

            $firstGrade = array_values($grades)[0];
            $sectionName = $levelName === 'Inicial' ? 'Abejas' : 'A';
            $section = Seccion::query()->updateOrCreate(
                ['anio_escolar_id' => $schoolYear->id, 'grado_id' => $firstGrade->id, 'nombre' => $sectionName],
                [
                    'tutor_id' => $levelName === 'Primaria' ? $teacher->id : $director->id,
                    'aforo_maximo' => $levelName === 'Inicial' ? 22 : 30,
                    'turno' => 'manana',
                    'aula_fisica' => $levelName === 'Inicial' ? 'Aula Arcoíris' : 'Aula '.$levelName.' 01',
                    'google_classroom_id' => null,
                    'activo' => true,
                ],
            );

            if ($levelName === 'Primaria') {
                $math = $areas['MAT'];
                $mesh = MallaCurricular::query()->where('anio_escolar_id', $schoolYear->id)
                    ->where('grado_id', $firstGrade->id)->where('area_id', $math->id)->firstOrFail();
                AsignacionDocente::query()->updateOrCreate(
                    ['seccion_id' => $section->id, 'malla_curricular_id' => $mesh->id, 'docente_id' => $teacher->id],
                    ['es_titular' => true, 'fecha_inicio' => '2026-03-02', 'fecha_fin' => null],
                );
            }
        }
    }

    private function seedDemoStudents(Institucion $institution, Sede $sede, AnioEscolar $schoolYear): void
    {
        $role = Role::query()->where('institucion_id', $institution->id)
            ->where('name', 'padre_apoderado')->where('guard_name', 'web')->firstOrFail();
        $studentRole = Role::query()->where('institucion_id', $institution->id)
            ->where('name', 'estudiante')->where('guard_name', 'web')->firstOrFail();
        $demoRecords = [
            [
                'code' => 'EBR26-INI-001',
                'document' => '73456701',
                'names' => 'Valentina',
                'paternal' => 'Quispe',
                'maternal' => 'Ramos',
                'birth' => '2022-05-15',
                'sex' => 'F',
                'level' => 'Inicial',
                'grade_code' => 'INI03',
                'guardian' => [
                    'document' => '41456701',
                    'names' => 'Rosa Elena',
                    'paternal' => 'Ramos',
                    'maternal' => 'Paredes',
                    'email' => 'rosa.ramos@familia.innova-ebr.demo',
                    'phone' => '+51 987 400 101',
                    'relationship' => 'madre',
                ],
            ],
            [
                'code' => 'EBR26-PRI-001',
                'document' => '73456702',
                'names' => 'Thiago',
                'paternal' => 'Salazar',
                'maternal' => 'Mendoza',
                'birth' => '2019-08-21',
                'sex' => 'M',
                'level' => 'Primaria',
                'grade_code' => 'PRI01',
                'guardian' => [
                    'document' => '41456701',
                    'names' => 'Rosa Elena',
                    'paternal' => 'Ramos',
                    'maternal' => 'Paredes',
                    'email' => 'rosa.ramos@familia.innova-ebr.demo',
                    'phone' => '+51 987 400 101',
                    'relationship' => 'madre',
                ],
            ],
            [
                'code' => 'EBR26-SEC-001',
                'document' => '73456703',
                'names' => 'Luciana',
                'paternal' => 'Fernández',
                'maternal' => 'Rojas',
                'birth' => '2014-02-08',
                'sex' => 'F',
                'level' => 'Secundaria',
                'grade_code' => 'SEC01',
                'guardian' => [
                    'document' => '41456703',
                    'names' => 'Patricia',
                    'paternal' => 'Rojas',
                    'maternal' => 'Vargas',
                    'email' => 'patricia.rojas@familia.innova-ebr.demo',
                    'phone' => '+51 987 400 103',
                    'relationship' => 'madre',
                ],
                'portal' => [
                    'email' => 'estudiante.luciana@innova-ebr.demo',
                    'document' => '73456703',
                ],
            ],
        ];

        foreach ($demoRecords as $index => $record) {
            $grade = Grado::query()->where('codigo_siagie', $record['grade_code'])
                ->whereHas('nivel', fn ($query) => $query
                    ->where('nombre', $record['level'])
                    ->where('sede_id', $sede->id))
                ->firstOrFail();
            $section = Seccion::query()->where('anio_escolar_id', $schoolYear->id)
                ->where('grado_id', $grade->id)->firstOrFail();

            $guardianData = $record['guardian'];
            $guardianEmail = $guardianData['email'];
            $guardianFullName = trim($guardianData['names'].' '.$guardianData['paternal'].' '.$guardianData['maternal']);
            $guardianUser = $this->seedUser([
                'email' => $guardianEmail,
                'numero_documento' => $guardianData['document'],
                'name' => $guardianFullName,
                'nombres' => $guardianData['names'],
                'apellido_paterno' => $guardianData['paternal'],
                'apellido_materno' => $guardianData['maternal'],
                'tipo_documento' => 'DNI',
                'institucion_id' => $institution->id,
                'sede_default_id' => $sede->id,
                'es_superadmin' => false,
                'telefono_movil' => $guardianData['phone'],
            ]);
            $guardianUser->roles()->syncWithoutDetaching([$role->id]);

            $guardian = Apoderado::query()->withTrashed()->firstOrNew([
                'institucion_id' => $institution->id,
                'numero_documento' => $guardianData['document'],
            ]);
            if ($guardian->trashed()) {
                $guardian->restore();
            }
            $guardian->fill([
                'user_id' => $guardianUser->id,
                'tipo_documento' => 'DNI',
                'nombres' => $guardianData['names'],
                'apellido_paterno' => $guardianData['paternal'],
                'apellido_materno' => $guardianData['maternal'],
                'parentesco_principal' => $guardianData['relationship'],
                'ocupacion' => $index === 0 ? 'Enfermera' : 'Profesional independiente',
                'centro_trabajo' => $index === 0 ? 'Clínica San Gabriel' : null,
                'telefono_principal' => $guardianData['phone'],
                'telefono_emergencia' => '+51 999 510 10'.($index + 1),
                'email' => $guardianEmail,
                'direccion' => $sede->direccion,
            ])->save();

            $studentUser = null;
            if (isset($record['portal'])) {
                $studentFullName = trim($record['names'].' '.$record['paternal'].' '.$record['maternal']);
                $studentUser = $this->seedUser([
                    'email' => $record['portal']['email'],
                    'numero_documento' => $record['portal']['document'],
                    'name' => $studentFullName,
                    'nombres' => $record['names'],
                    'apellido_paterno' => $record['paternal'],
                    'apellido_materno' => $record['maternal'],
                    'tipo_documento' => 'DNI',
                    'institucion_id' => $institution->id,
                    'sede_default_id' => $sede->id,
                    'es_superadmin' => false,
                    'telefono_movil' => null,
                ]);
                $studentUser->roles()->syncWithoutDetaching([$studentRole->id]);
            }

            $student = Estudiante::query()->withTrashed()->firstOrNew([
                'institucion_id' => $institution->id,
                'numero_documento' => $record['document'],
            ]);
            if ($student->trashed()) {
                $student->restore();
            }
            $student->fill([
                'user_id' => $studentUser?->id,
                'codigo_estudiante_siagie' => $record['code'],
                'tipo_documento' => 'DNI',
                'nombres' => $record['names'],
                'apellido_paterno' => $record['paternal'],
                'apellido_materno' => $record['maternal'],
                'fecha_nacimiento' => $record['birth'],
                'sexo' => $record['sex'],
                'foto_path' => null,
                'lengua_materna' => 'Castellano',
                'religion' => null,
                'tiene_discapacidad' => false,
                'detalle_nee' => null,
                'ficha_medica_json' => ['alergias' => null, 'grupo_sanguineo' => null, 'seguro_medico' => 'SIS', 'observaciones' => null],
                'estado_general' => 'activo',
            ])->save();

            $student->apoderados()->sync([
                $guardian->id => [
                    'parentesco' => $guardianData['relationship'],
                    'es_responsable_economico' => true,
                    'es_contacto_emergencia' => true,
                    'autorizado_recojo' => true,
                    'vive_con_estudiante' => true,
                ],
            ]);

            $enrollment = Matricula::withTrashed()->firstOrNew([
                'anio_escolar_id' => $schoolYear->id,
                'estudiante_id' => $student->id,
            ]);
            if ($enrollment->trashed()) {
                $enrollment->restore();
            }
            $enrollment->fill([
                'codigo_matricula' => sprintf('MAT-%d-%06d', $schoolYear->anio, $student->id),
                'seccion_id' => $section->id,
                'fecha_matricula' => '2026-03-02',
                'tipo_matricula' => 'regular',
                'condicion' => 'ingreso_nuevo',
                'estado' => 'matriculado',
                'observaciones' => 'Matrícula demo para validación visual de la Fase 4B.',
                'usuario_registro_id' => User::query()->where('email', 'director@innova-ebr.demo')->value('id'),
            ])->save();
        }
    }

    private function seedDemoEvaluations(Institucion $institution, AnioEscolar $schoolYear): void
    {
        $scale = [
            ['AD', 'Logro Destacado', 18.00, 20.00, 19.00, true, '#2F855A'],
            ['A', 'Logro Esperado', 14.00, 17.99, 16.00, true, '#3B82F6'],
            ['B', 'En Proceso', 11.00, 13.99, 12.00, true, '#D49A2A'],
            ['C', 'En Inicio', 0.00, 10.99, 8.00, false, '#D76A5B'],
        ];

        foreach ($scale as [$code, $label, $min, $max, $equivalent, $passing, $color]) {
            EscalaCalificacion::query()->updateOrCreate(
                ['institucion_id' => $institution->id, 'nivel_id' => null, 'codigo' => $code],
                [
                    'etiqueta' => $label,
                    'valor_numerico_min' => $min,
                    'valor_numerico_max' => $max,
                    'valor_equivalente' => $equivalent,
                    'es_aprobatorio' => $passing,
                    'color_hex' => $color,
                ],
            );
        }

        $firstPeriod = PeriodoEvaluacion::query()->where('anio_escolar_id', $schoolYear->id)
            ->where('numero_orden', 1)->firstOrFail();
        $meshes = MallaCurricular::query()->where('anio_escolar_id', $schoolYear->id)
            ->with(['grado', 'area.competencias'])->get()
            ->filter(fn (MallaCurricular $mesh): bool => (int) $mesh->grado?->orden === 1);

        foreach ($meshes as $mesh) {
            foreach ($mesh->area?->competencias ?? [] as $order => $competency) {
                CriterioEvaluacion::query()->updateOrCreate(
                    [
                        'malla_curricular_id' => $mesh->id,
                        'competencia_id' => $competency->id,
                        'periodo_id' => $firstPeriod->id,
                        'tipo_matriz' => 'academico',
                        'orden' => 1,
                    ],
                    [
                        'nombre' => 'Evidencia de aprendizaje: '.$competency->nombre,
                        'peso_porcentual' => 100.00,
                    ],
                );
            }
        }
    }

    private function seedDemoTreasury(Institucion $institution, AnioEscolar $schoolYear): void
    {
        $definitions = [
            [
                'codigo_interno' => 'MAT-2026', 'nombre' => 'Matrícula 2026', 'tipo' => 'matricula',
                'monto_base' => '400.00', 'afecto_mora' => false, 'mora_diaria' => '0.00',
                'descripcion_cuota' => 'Matrícula 2026', 'fecha_emision' => '2026-02-01', 'fecha_vencimiento' => '2026-02-28',
            ],
            [
                'codigo_interno' => 'PEN-MAR-2026', 'nombre' => 'Pensión Marzo 2026', 'tipo' => 'pension',
                'monto_base' => '520.00', 'afecto_mora' => true, 'mora_diaria' => '0.50',
                'descripcion_cuota' => 'Pensión Marzo 2026', 'fecha_emision' => '2026-03-01', 'fecha_vencimiento' => '2026-03-10',
            ],
            [
                'codigo_interno' => 'PEN-ABR-2026', 'nombre' => 'Pensión Abril 2026', 'tipo' => 'pension',
                'monto_base' => '520.00', 'afecto_mora' => true, 'mora_diaria' => '0.50',
                'descripcion_cuota' => 'Pensión Abril 2026', 'fecha_emision' => '2026-04-01', 'fecha_vencimiento' => '2026-04-10',
            ],
        ];

        $concepts = [];
        foreach ($definitions as $definition) {
            $concepts[$definition['codigo_interno']] = ConceptoCobro::query()->updateOrCreate(
                ['institucion_id' => $institution->id, 'codigo_interno' => $definition['codigo_interno']],
                collect($definition)->except(['descripcion_cuota', 'fecha_emision', 'fecha_vencimiento'])->all() + ['activo' => true],
            );
        }

        $enrollments = Matricula::query()->forInstitution((int) $institution->id)
            ->forAnioEscolar((int) $schoolYear->id)->where('estado', 'matriculado')->get();
        foreach ($enrollments as $enrollment) {
            foreach ($definitions as $definition) {
                $concept = $concepts[$definition['codigo_interno']];
                CuentaPorCobrar::query()->firstOrCreate(
                    [
                        'matricula_id' => $enrollment->id,
                        'concepto_id' => $concept->id,
                        'descripcion_cuota' => $definition['descripcion_cuota'],
                    ],
                    [
                        'fecha_emision' => $definition['fecha_emision'],
                        'fecha_vencimiento' => $definition['fecha_vencimiento'],
                        'monto_original' => $definition['monto_base'],
                        'descuento_beca' => '0.00',
                        'mora_acumulada' => '0.00',
                        'monto_total' => $definition['monto_base'],
                        'saldo_pendiente' => $definition['monto_base'],
                        'estado' => 'vencido',
                    ],
                );
            }
        }
    }

    private function seedDemoPortalRecords(Institucion $institution, AnioEscolar $schoolYear): void
    {
        $period = PeriodoEvaluacion::query()->where('anio_escolar_id', $schoolYear->id)
            ->where('numero_orden', 1)->firstOrFail();
        $enrollments = Matricula::query()->forInstitution((int) $institution->id)
            ->forAnioEscolar((int) $schoolYear->id)->where('estado', 'matriculado')
            ->with(['estudiante.apoderados', 'seccion.grado'])->orderBy('id')->get();
        $directorId = User::query()->where('email', 'director@innova-ebr.demo')->value('id');
        $literals = ['AD', 'A', 'B', 'C'];

        foreach ($enrollments as $enrollment) {
            $gradeId = (int) $enrollment->seccion?->grado_id;
            $meshes = MallaCurricular::query()->forInstitution((int) $institution->id)
                ->forAnioEscolar((int) $schoolYear->id)->where('grado_id', $gradeId)
                ->with('area.competencias')->get();
            $competencies = $meshes->flatMap(fn (MallaCurricular $mesh) => $mesh->area?->competencias ?? collect())->values();

            foreach ($competencies as $index => $competency) {
                $literal = $literals[$index % count($literals)];
                CalificacionCompetenciaPeriodo::query()->updateOrCreate(
                    ['matricula_id' => $enrollment->id, 'competencia_id' => $competency->id, 'periodo_id' => $period->id],
                    [
                        'nivel_logro_literal' => $literal,
                        'promedio_numerico' => match ($literal) { 'AD' => 19.00, 'A' => 16.00, 'B' => 12.00, default => 8.00 },
                        'conclusion_descriptiva' => 'Evidencia avances en la competencia y continúa desarrollando estrategias para aplicar lo aprendido.',
                        'bloqueado' => false,
                    ],
                );
            }

            foreach ($meshes as $mesh) {
                CalificacionFinalArea::query()->updateOrCreate(
                    ['matricula_id' => $enrollment->id, 'malla_curricular_id' => $mesh->id],
                    [
                        'calificacion_anual_literal' => 'A',
                        'calificacion_anual_numerica' => 16.00,
                        'requiere_recuperacion' => false,
                        'nota_recuperacion_literal' => null,
                        'nota_recuperacion_numerica' => null,
                        'calificacion_final_acta' => 'A',
                        'estado_final' => 'aprobado',
                    ],
                );
            }

            foreach ([
                'presente', 'presente', 'tardanza_justificada', 'falta_injustificada', 'falta_justificada',
            ] as $dayOffset => $attendanceState) {
                $date = sprintf('%d-12-%02d', $schoolYear->anio, $dayOffset + 1);
                $attendance = Asistencia::query()->where('matricula_id', $enrollment->id)
                    ->whereDate('fecha', $date)->whereNull('asignacion_docente_id')->first()
                    ?? new Asistencia([
                        'matricula_id' => $enrollment->id,
                        'fecha' => $date,
                        'asignacion_docente_id' => null,
                    ]);
                $attendance->fill([
                    'estado' => $attendanceState,
                    'hora_registro' => $attendanceState === 'presente' ? '07:35:00' : null,
                    'origen' => 'docente_web',
                    'observacion' => $attendanceState === 'falta_justificada' ? 'Justificación presentada por la familia.' : null,
                    'usuario_registro_id' => $directorId,
                ])->save();
            }
        }

        $guardian = Apoderado::query()->where('institucion_id', $institution->id)
            ->where('email', 'rosa.ramos@familia.innova-ebr.demo')->first();
        $enrollment = $guardian?->estudiantes()->with('matriculas')
            ->where('estudiantes.institucion_id', $institution->id)
            ->orderBy('estudiantes.id')->first()?->matriculas()
            ->where('anio_escolar_id', $schoolYear->id)->where('estado', 'matriculado')->first();

        if (! $guardian instanceof Apoderado || ! $enrollment instanceof Matricula) {
            return;
        }

        $charge = CuentaPorCobrar::query()->where('matricula_id', $enrollment->id)
            ->where('descripcion_cuota', 'Pensión Marzo 2026')->first();
        if ($charge === null) {
            return;
        }

        $paidAmount = min(150.00, (float) $charge->monto_total);
        $remaining = max(0, (float) $charge->monto_total - $paidAmount);
        $payment = PagoRecibo::query()->updateOrCreate(
            ['numero_operacion_interna' => 'DEMO-REC-2026-0001'],
            [
                'sede_id' => Sede::query()->where('institucion_id', $institution->id)->where('es_principal', true)->value('id'),
                'caja_id' => null,
                'apoderado_pagador_id' => $guardian->id,
                'fecha_pago' => '2026-12-10 10:30:00',
                'metodo_pago' => 'billetera_digital_qr',
                'banco_origen' => null,
                'numero_operacion_bancaria' => 'DEMO-QR-0001',
                'monto_pagado' => number_format($paidAmount, 2, '.', ''),
                'estado' => 'procesado',
                'usuario_registro_id' => $directorId,
            ],
        );
        PagoDetalle::query()->updateOrCreate(
            ['pago_id' => $payment->id, 'cuenta_por_cobrar_id' => $charge->id],
            ['monto_aplicado' => number_format($paidAmount, 2, '.', '')],
        );
        $charge->update([
            'saldo_pendiente' => number_format($remaining, 2, '.', ''),
            'estado' => $remaining > 0 ? 'pagado_parcial' : 'pagado',
        ]);

        $comprobante = ComprobanteElectronico::query()->updateOrCreate(
            ['pago_id' => $payment->id],
            [
                'tipo_comprobante' => 'boleta',
                'serie' => 'B001',
                'correlativo' => 26000001,
                'cliente_tipo_doc' => $guardian->tipo_documento,
                'cliente_num_doc' => $guardian->numero_documento,
                'cliente_nombre_razon' => trim($guardian->nombres.' '.$guardian->apellido_paterno.' '.$guardian->apellido_materno),
                'cliente_direccion' => $guardian->direccion,
                'subtotal' => number_format($paidAmount, 2, '.', ''),
                'igv' => '0.00',
                'total' => number_format($paidAmount, 2, '.', ''),
                'estado_sunat' => 'pendiente_envio',
            ],
        );
    }

    private function seedDemoSocial(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, User $director, User $teacher): void
    {
        $placements = Matricula::query()->forInstitution((int) $institution->id)->forAnioEscolar((int) $schoolYear->id)
            ->where('estado', 'matriculado')->with(['estudiante.apoderados', 'seccion.grado.nivel'])->get();
        $initial = $placements->first(fn (Matricula $matricula): bool => $matricula->seccion?->grado?->nivel?->nombre === 'Inicial');
        $primary = $placements->first(fn (Matricula $matricula): bool => $matricula->seccion?->grado?->nivel?->nombre === 'Primaria');
        $secondary = $placements->first(fn (Matricula $matricula): bool => $matricula->seccion?->grado?->nivel?->nombre === 'Secundaria');

        if ($initial === null || $primary === null || $secondary === null) {
            return;
        }

        $initialLevel = $initial->seccion?->grado?->nivel;
        ComunicadoNoticia::query()->updateOrCreate(
            ['institucion_id' => $institution->id, 'titulo' => 'Bienvenidas familias al cierre del año escolar'],
            [
                'sede_id' => null, 'nivel_id' => null, 'grado_id' => null, 'seccion_id' => null,
                'autor_id' => $director->id,
                'contenido_html' => SafeHtml::sanitize('<p>Gracias por acompañar a nuestros estudiantes durante este año. Compartimos las fechas de las actividades de cierre y los canales de atención.</p><p>Dirección · Colegio Innova EBR</p>'),
                'permite_comentarios' => true, 'fijado' => true, 'fecha_publicacion' => now()->subDays(2),
            ],
        );
        ComunicadoNoticia::query()->updateOrCreate(
            ['institucion_id' => $institution->id, 'titulo' => 'Inicial: semana de lectura en familia'],
            [
                'sede_id' => $sede->id, 'nivel_id' => $initialLevel?->id, 'grado_id' => null, 'seccion_id' => null,
                'autor_id' => $director->id,
                'contenido_html' => SafeHtml::sanitize('<p>Esta semana los niños elegirán un cuento para compartir en casa. Pueden enviar una foto o una breve nota de lectura.</p><ul><li>Lectura breve cada noche</li><li>Traer el cuento el viernes</li></ul>'),
                'permite_comentarios' => true, 'fijado' => false, 'fecha_publicacion' => now()->subDay(),
            ],
        );

        $events = [
            [
                'matricula' => $initial, 'tipo' => 'conducta_positiva', 'titulo' => '¡Excelente participación en aula!',
                'autor_id' => $director->id,
                'descripcion' => 'Compartió materiales y ayudó a sus compañeros durante una actividad grupal.',
                'sticker_codigo' => 'estrella_dorada', 'fecha_evento' => '2026-12-15', 'fecha_entrega' => null,
            ],
            [
                'matricula' => $primary, 'tipo' => 'tarea', 'titulo' => 'Lectura comprensiva: una historia familiar',
                'autor_id' => $teacher->id,
                'descripcion' => 'Lee un cuento breve y escribe tres ideas principales en el cuaderno de Comunicación.',
                'sticker_codigo' => null, 'fecha_evento' => '2026-12-15', 'fecha_entrega' => '2026-12-18 18:00:00',
            ],
            [
                'matricula' => $secondary, 'tipo' => 'comunicado_aula', 'titulo' => 'Materiales para el proyecto de ciencias',
                'autor_id' => $director->id,
                'descripcion' => 'Traer el cuaderno de laboratorio y los materiales acordados con el equipo.',
                'sticker_codigo' => null, 'fecha_evento' => '2026-12-16', 'fecha_entrega' => null,
            ],
        ];

        foreach ($events as $item) {
            /** @var Matricula $matricula */
            $matricula = $item['matricula'];
            AgendaEventoIncidencia::query()->firstOrCreate(
                ['matricula_id' => $matricula->id, 'tipo' => $item['tipo'], 'titulo' => $item['titulo']],
                [
                    'autor_id' => $item['autor_id'],
                    'descripcion' => $item['descripcion'],
                    'sticker_codigo' => $item['sticker_codigo'],
                    'fecha_evento' => $item['fecha_evento'],
                    'fecha_entrega' => $item['fecha_entrega'],
                    'requiere_firma_padre' => true,
                    'firmado_por_apoderado_id' => null,
                    'fecha_firma_lectura' => null,
                ],
            );
        }

        $guardian = $primary->estudiante?->apoderados?->first();
        if ($guardian === null) {
            return;
        }
        $conversation = ChatConversacion::query()->firstOrCreate(
            [
                'anio_escolar_id' => $schoolYear->id,
                'tipo' => 'docente_apoderado',
                'seccion_id' => $primary->seccion_id,
                'estudiante_referencia_id' => $primary->estudiante_id,
            ],
            ['estado' => 'activa', 'ultimo_mensaje_at' => null],
        );
        ChatParticipante::query()->updateOrCreate(
            ['conversacion_id' => $conversation->id, 'user_id' => $teacher->id],
            ['rol_en_chat' => 'docente', 'puede_escribir' => true],
        );
        ChatParticipante::query()->updateOrCreate(
            ['conversacion_id' => $conversation->id, 'user_id' => $guardian->user_id],
            ['rol_en_chat' => 'apoderado', 'puede_escribir' => true],
        );

        $firstMessage = ChatMensaje::query()->firstOrCreate(
            ['conversacion_id' => $conversation->id, 'remitente_id' => $teacher->id, 'contenido' => 'Buenas tardes, comparto una sugerencia para acompañar la lectura en casa esta semana.'],
            ['tipo_mensaje' => 'texto', 'flag_auditoria_alerta' => false, 'leido' => true],
        );
        $lastMessage = ChatMensaje::query()->firstOrCreate(
            ['conversacion_id' => $conversation->id, 'remitente_id' => $guardian->user_id, 'contenido' => 'Gracias, recibimos la indicación y la practicaremos en familia.'],
            ['tipo_mensaje' => 'texto', 'flag_auditoria_alerta' => false, 'leido' => false],
        );
        $conversation->update(['ultimo_mensaje_at' => $lastMessage->created_at ?? $firstMessage->created_at ?? now()]);

        // The initial-level demo family (Rosa Ramos) also needs a real,
        // authorized conversation so its seeded account can exercise chat.
        $initialGuardian = $initial->estudiante?->apoderados?->first();
        if ($initialGuardian !== null && $initialGuardian->user_id !== null) {
            $administrationConversation = ChatConversacion::query()->firstOrCreate(
                [
                    'anio_escolar_id' => $schoolYear->id,
                    'tipo' => 'administracion_apoderado',
                    'seccion_id' => $initial->seccion_id,
                    'estudiante_referencia_id' => $initial->estudiante_id,
                ],
                ['estado' => 'activa', 'ultimo_mensaje_at' => null],
            );
            ChatParticipante::query()->updateOrCreate(
                ['conversacion_id' => $administrationConversation->id, 'user_id' => $director->id],
                ['rol_en_chat' => 'direccion', 'puede_escribir' => true],
            );
            ChatParticipante::query()->updateOrCreate(
                ['conversacion_id' => $administrationConversation->id, 'user_id' => $initialGuardian->user_id],
                ['rol_en_chat' => 'apoderado', 'puede_escribir' => true],
            );

            $welcomeMessage = ChatMensaje::query()->firstOrCreate(
                [
                    'conversacion_id' => $administrationConversation->id,
                    'remitente_id' => $director->id,
                    'contenido' => 'Bienvenida al canal institucional de comunicación con Dirección.',
                ],
                ['tipo_mensaje' => 'texto', 'flag_auditoria_alerta' => false, 'leido' => true],
            );
            $administrationConversation->update(['ultimo_mensaje_at' => $welcomeMessage->created_at ?? now()]);
        }
    }

    private function seedDemoAuditAndRisk(Institucion $institution, AnioEscolar $schoolYear, User $director): void
    {
        AuditoriaSistema::query()->firstOrCreate(
            [
                'institucion_id' => $institution->id,
                'accion' => 'ALTA_INSTITUCION_DEMO',
                'tabla_afectada' => 'instituciones',
                'registro_id' => $institution->id,
            ],
            [
                'user_id' => $director->id,
                'valores_anteriores_json' => null,
                'valores_nuevos_json' => ['ruc' => $institution->ruc, 'plan' => 'pro', 'entorno' => 'demo'],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'DatabaseSeeder · Colegio Innova EBR',
            ],
        );

        $enrollments = Matricula::query()->forInstitution((int) $institution->id)
            ->forAnioEscolar((int) $schoolYear->id)->where('estado', 'matriculado')
            ->with('seccion.grado.nivel')->get();
        $initial = $enrollments->first(fn (Matricula $matricula): bool => $matricula->seccion?->grado?->nivel?->nombre === 'Inicial');
        $primary = $enrollments->first(fn (Matricula $matricula): bool => $matricula->seccion?->grado?->nivel?->nombre === 'Primaria');

        if ($initial !== null) {
            AlertaRiesgoEstudiantil::query()->firstOrCreate(
                ['matricula_id' => $initial->id, 'tipo_riesgo' => 'asistencia', 'origen_deteccion' => 'regla_sistema'],
                [
                    'nivel_severidad' => 'alto', 'puntaje_riesgo' => 78,
                    'factores_detectados_json' => ['reglas' => ['faltas_injustificadas' => 5, 'umbral_regla' => 3], 'demo' => true],
                    'estado_atencion' => 'pendiente', 'responsable_atencion_id' => $director->id,
                ],
            );
        }

        if ($primary !== null) {
            AlertaRiesgoEstudiantil::query()->firstOrCreate(
                ['matricula_id' => $primary->id, 'tipo_riesgo' => 'academico', 'origen_deteccion' => 'regla_sistema'],
                [
                    'nivel_severidad' => 'medio', 'puntaje_riesgo' => 58,
                    'factores_detectados_json' => ['reglas' => ['competencias_en_riesgo' => 1, 'calificaciones_c' => 1, 'umbral_literal' => 'C'], 'demo' => true],
                    'estado_atencion' => 'pendiente', 'responsable_atencion_id' => $director->id,
                ],
            );
        }
    }
}
