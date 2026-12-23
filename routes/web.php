<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstitutionalContextController;
use App\Http\Controllers\Institutional\AnioEscolarController;
use App\Http\Controllers\Institutional\InstitutionConfigurationController;
use App\Http\Controllers\Institutional\PeriodoEvaluacionController;
use App\Http\Controllers\Institutional\SedeController;
use App\Http\Controllers\Institutional\PersonalController;
use App\Http\Controllers\Institutional\PersonalCapacitacionController;
use App\Http\Controllers\Institutional\RoleManagementController;
use App\Http\Controllers\Academic\AcademicStructureController;
use App\Http\Controllers\Academic\AcademicSectionController;
use App\Http\Controllers\Academic\AcademicCurriculumController;
use App\Http\Controllers\Enrollment\EnrollmentController;
use App\Http\Controllers\Enrollment\StudentController;
use App\Http\Controllers\Evaluation\EvaluationController;
use App\Http\Controllers\Treasury\TreasuryController;
use App\Http\Controllers\Social\SocialController;
use App\Http\Controllers\Institutional\AuditController;
use App\Http\Controllers\Academic\RiskAlertController;
use App\Http\Controllers\Academic\SiagieExportController;
use App\Http\Controllers\Saas\SaasAdminController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Analytics\AnalyticsController;
use App\Http\Controllers\Account\AccountSecurityController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
    Route::get('/recuperar-contrasena', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/recuperar-contrasena', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-email')
        ->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/restablecer-contrasena', [NewPasswordController::class, 'store'])
        ->middleware('throttle:password-update')
        ->name('password.update');
});

Route::middleware(['auth', 'institutional.context'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/cuenta/seguridad', [AccountSecurityController::class, 'index'])->name('account.security.index');
    Route::put('/cuenta/contrasena', [AccountSecurityController::class, 'update'])->name('account.security.password.update');
    Route::prefix('analitica')->name('analytics.')->middleware('plan.feature:analitica_avanzada')->group(function (): void {
        Route::get('/', [AnalyticsController::class, 'index'])->name('index');
        Route::get('/datos', [AnalyticsController::class, 'data'])->name('data');
        Route::get('/exportar', [AnalyticsController::class, 'export'])->name('export');
    });
    Route::get('/suscripcion/estado', fn () => view('institutional.subscription-suspended'))
        ->name('subscription.suspended');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::patch('/contexto/sede', [InstitutionalContextController::class, 'selectSede'])
        ->name('context.sede');
    Route::patch('/contexto/anio-escolar', [InstitutionalContextController::class, 'selectAnioEscolar'])
        ->name('context.anio-escolar');

    Route::prefix('portal')->name('portal.')->group(function (): void {
        Route::get('/notas', [PortalController::class, 'grades'])
            ->middleware('plan.feature:academica')->name('grades.index');
        Route::get('/notas/{matricula}/libreta', [PortalController::class, 'report'])
            ->whereNumber('matricula')->middleware('plan.feature:academica')->name('grades.report');
        Route::get('/asistencia', [PortalController::class, 'attendance'])
            ->middleware('plan.feature:asistencia')->name('attendance.index');
        Route::get('/estado-cuenta', [PortalController::class, 'account'])
            ->middleware('plan.feature:tesoreria')->name('account.index');
        Route::get('/estado-cuenta/comprobantes/{comprobante}/ticket', [PortalController::class, 'ticket'])
            ->whereNumber('comprobante')->middleware('plan.feature:tesoreria')->name('account.ticket');
    });

    Route::prefix('notificaciones')->name('notifications.')->group(function (): void {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('/resumen', [NotificationController::class, 'summary'])->name('summary');
        Route::post('/leer-todas', [NotificationController::class, 'markAllRead'])->name('read-all');
        Route::get('/preferencias', [NotificationController::class, 'preferences'])->name('preferences');
        Route::post('/push/suscribir', [NotificationController::class, 'subscribe'])
            ->middleware('throttle:push-subscribe')->name('push.subscribe');
        Route::delete('/push/desuscribir', [NotificationController::class, 'unsubscribe'])->name('push.unsubscribe');
        Route::post('/prueba', [NotificationController::class, 'test'])
            ->middleware('throttle:notification-test')->name('test');
        Route::get('/{notificacion}', [NotificationController::class, 'show'])->whereNumber('notificacion')->name('show');
        Route::patch('/{notificacion}/leer', [NotificationController::class, 'markRead'])->whereNumber('notificacion')->name('read');
    });

    Route::prefix('academica')->name('academic.')->middleware('plan.feature:academica')->group(function (): void {
        Route::prefix('alertas-riesgo')->name('risk-alerts.')->middleware('plan.feature:alertas_riesgo')->group(function (): void {
            Route::get('/', [RiskAlertController::class, 'index'])->name('index');
            Route::post('/escaneo', [RiskAlertController::class, 'scan'])
                ->middleware('throttle:risk-scan')->name('scan');
            Route::patch('/{alerta}', [RiskAlertController::class, 'update'])->whereNumber('alerta')->name('update');
        });

        Route::prefix('evaluacion')->name('evaluation.')->group(function (): void {
            Route::get('/criterios', [EvaluationController::class, 'criteria'])->name('criteria.index');
            Route::post('/criterios', [EvaluationController::class, 'storeCriterion'])->name('criteria.store');
            Route::put('/criterios/{criterio}', [EvaluationController::class, 'updateCriterion'])->whereNumber('criterio')->name('criteria.update');
            Route::delete('/criterios/{criterio}', [EvaluationController::class, 'destroyCriterion'])->whereNumber('criterio')->name('criteria.destroy');
        });
        Route::get('/calificaciones', [EvaluationController::class, 'grades'])->name('grades.index');
        Route::get('/calificaciones/asignaciones', [EvaluationController::class, 'assignments'])->name('grades.assignments');
        Route::get('/calificaciones/matriz', [EvaluationController::class, 'matrix'])->name('grades.matrix');
        Route::put('/calificaciones', [EvaluationController::class, 'saveGrades'])->name('grades.save');
        Route::middleware('plan.feature:asistencia')->group(function (): void {
            Route::get('/asistencias', [EvaluationController::class, 'attendance'])->name('attendance.index');
            Route::get('/asistencias/listado', [EvaluationController::class, 'attendanceRoster'])->name('attendance.roster');
            Route::put('/asistencias', [EvaluationController::class, 'saveAttendance'])->name('attendance.save');
        });

        Route::get('/estructura', [AcademicStructureController::class, 'index'])->name('structure.index');
        Route::post('/niveles', [AcademicStructureController::class, 'storeLevel'])->name('levels.store');
        Route::get('/niveles/{nivel}', [AcademicStructureController::class, 'showLevel'])->whereNumber('nivel')->name('levels.show');
        Route::put('/niveles/{nivel}', [AcademicStructureController::class, 'updateLevel'])->whereNumber('nivel')->name('levels.update');
        Route::delete('/niveles/{nivel}', [AcademicStructureController::class, 'destroyLevel'])->whereNumber('nivel')->name('levels.destroy');
        Route::post('/niveles/{nivel}/grados', [AcademicStructureController::class, 'storeGrade'])->whereNumber('nivel')->name('grades.store');
        Route::get('/grados/{grado}', [AcademicStructureController::class, 'showGrade'])->whereNumber('grado')->name('grades.show');
        Route::put('/niveles/{nivel}/grados/{grado}', [AcademicStructureController::class, 'updateGrade'])->whereNumber('nivel')->whereNumber('grado')->name('grades.update');
        Route::delete('/niveles/{nivel}/grados/{grado}', [AcademicStructureController::class, 'destroyGrade'])->whereNumber('nivel')->whereNumber('grado')->name('grades.destroy');

        Route::get('/secciones', [AcademicSectionController::class, 'index'])->name('sections.index');
        Route::post('/secciones', [AcademicSectionController::class, 'store'])->name('sections.store');
        Route::get('/secciones/{seccion}', [AcademicSectionController::class, 'show'])->whereNumber('seccion')->name('sections.show');
        Route::put('/secciones/{seccion}', [AcademicSectionController::class, 'update'])->whereNumber('seccion')->name('sections.update');
        Route::delete('/secciones/{seccion}', [AcademicSectionController::class, 'destroy'])->whereNumber('seccion')->name('sections.destroy');

        Route::prefix('siagie')->name('siagie.')->group(function (): void {
            Route::get('/nomina/{seccion}', [SiagieExportController::class, 'nomina'])
                ->whereNumber('seccion')->name('nomina');
            Route::get('/nomina/{seccion}/csv', [SiagieExportController::class, 'nominaCsv'])
                ->whereNumber('seccion')->name('nomina.csv');
            Route::get('/acta/{seccion}', [SiagieExportController::class, 'acta'])
                ->whereNumber('seccion')->name('acta');
            Route::get('/acta/{seccion}/csv', [SiagieExportController::class, 'actaCsv'])
                ->whereNumber('seccion')->name('acta.csv');
        });

        Route::get('/curriculo', [AcademicCurriculumController::class, 'index'])->name('curriculum.index');
        Route::get('/areas/{area}', [AcademicCurriculumController::class, 'showArea'])->whereNumber('area')->name('areas.show');
        Route::post('/areas', [AcademicCurriculumController::class, 'storeArea'])->name('areas.store');
        Route::put('/areas/{area}', [AcademicCurriculumController::class, 'updateArea'])->whereNumber('area')->name('areas.update');
        Route::delete('/areas/{area}', [AcademicCurriculumController::class, 'destroyArea'])->whereNumber('area')->name('areas.destroy');
        Route::get('/competencias/{competencia}', [AcademicCurriculumController::class, 'showCompetencia'])->whereNumber('competencia')->name('competencies.show');
        Route::post('/competencias', [AcademicCurriculumController::class, 'storeCompetencia'])->name('competencies.store');
        Route::put('/competencias/{competencia}', [AcademicCurriculumController::class, 'updateCompetencia'])->whereNumber('competencia')->name('competencies.update');
        Route::delete('/competencias/{competencia}', [AcademicCurriculumController::class, 'destroyCompetencia'])->whereNumber('competencia')->name('competencies.destroy');
        Route::post('/malla', [AcademicCurriculumController::class, 'storeMesh'])->name('mesh.store');
        Route::get('/malla/{malla}', [AcademicCurriculumController::class, 'showMesh'])->whereNumber('malla')->name('mesh.show');
        Route::put('/malla/{malla}', [AcademicCurriculumController::class, 'updateMesh'])->whereNumber('malla')->name('mesh.update');
        Route::delete('/malla/{malla}', [AcademicCurriculumController::class, 'destroyMesh'])->whereNumber('malla')->name('mesh.destroy');
        Route::get('/asignaciones-docentes', [AcademicCurriculumController::class, 'assignments'])->name('assignments.index');
        Route::post('/asignaciones-docentes', [AcademicCurriculumController::class, 'storeAssignment'])->name('assignments.store');
        Route::get('/asignaciones-docentes/{asignacion}', [AcademicCurriculumController::class, 'showAssignment'])->whereNumber('asignacion')->name('assignments.show');
        Route::put('/asignaciones-docentes/{asignacion}', [AcademicCurriculumController::class, 'updateAssignment'])->whereNumber('asignacion')->name('assignments.update');
        Route::delete('/asignaciones-docentes/{asignacion}', [AcademicCurriculumController::class, 'destroyAssignment'])->whereNumber('asignacion')->name('assignments.destroy');
    });

    Route::prefix('tesoreria')->name('treasury.')->middleware('plan.feature:tesoreria')->group(function (): void {
        Route::get('/conceptos', [TreasuryController::class, 'concepts'])->name('concepts.index');
        Route::post('/conceptos', [TreasuryController::class, 'storeConcept'])->name('concepts.store');
        Route::put('/conceptos/{concepto}', [TreasuryController::class, 'updateConcept'])->whereNumber('concepto')->name('concepts.update');
        Route::delete('/conceptos/{concepto}', [TreasuryController::class, 'deactivateConcept'])->whereNumber('concepto')->name('concepts.destroy');
        Route::post('/conceptos/cuotas', [TreasuryController::class, 'generateFees'])->name('concepts.generate');

        Route::get('/caja', [TreasuryController::class, 'cash'])->name('cash.index');
        Route::post('/caja/abrir', [TreasuryController::class, 'openCashbox'])->name('cash.open');
        Route::put('/caja/cerrar', [TreasuryController::class, 'closeCashbox'])->name('cash.close');
        Route::get('/caja/resumen', [TreasuryController::class, 'cashSummary'])->name('cash.summary');
        Route::get('/caja/buscar', [TreasuryController::class, 'searchDebtors'])->name('cash.search');
        Route::post('/caja/cobrar', [TreasuryController::class, 'collectPayment'])->name('cash.collect');
        Route::post('/caja/pagos/{pago}/anular', [TreasuryController::class, 'voidPayment'])->whereNumber('pago')->name('cash.payments.void');

        Route::get('/movimientos', [TreasuryController::class, 'movements'])->name('movements.index');
        Route::get('/movimientos/datos/comprobantes', [TreasuryController::class, 'receiptData'])->name('movements.receipts.data');
        Route::get('/movimientos/datos/egresos', [TreasuryController::class, 'expenseData'])->name('movements.expenses.data');
        Route::post('/movimientos/egresos', [TreasuryController::class, 'storeExpense'])->name('movements.expenses');
        Route::get('/movimientos/comprobantes/{comprobante}/ticket', [TreasuryController::class, 'ticket'])->whereNumber('comprobante')->name('movements.ticket');
        Route::post('/movimientos/comprobantes/{comprobante}/reenviar-sunat', [TreasuryController::class, 'resendSunat'])
            ->whereNumber('comprobante')->name('movements.receipts.resend-sunat');
    });

    Route::prefix('social')->name('social.')->group(function (): void {
        Route::get('/comunicados', [SocialController::class, 'communications'])->middleware('plan.feature:comunicados')->name('communications.index');
        Route::post('/comunicados', [SocialController::class, 'publish'])->middleware('plan.feature:comunicados')->name('communications.store');

        Route::prefix('agenda')->name('agenda.')->middleware('plan.feature:agenda')->group(function (): void {
            Route::get('/', [SocialController::class, 'agenda'])->name('index');
            Route::post('/', [SocialController::class, 'createAgendaEvent'])->name('store');
            Route::post('/{evento}/firmar', [SocialController::class, 'signAgendaEvent'])->whereNumber('evento')->name('sign');
        });

        Route::prefix('chat')->name('chat.')->middleware('plan.feature:chat')->group(function (): void {
            Route::get('/', [SocialController::class, 'chat'])->name('index');
            Route::post('/', [SocialController::class, 'createConversation'])->name('store');
            Route::get('/{conversacion}/mensajes', [SocialController::class, 'messages'])->whereNumber('conversacion')->name('messages');
            Route::post('/{conversacion}/mensajes', [SocialController::class, 'sendMessage'])->whereNumber('conversacion')->name('send');
            Route::post('/{conversacion}/bloquear', [SocialController::class, 'blockConversation'])->whereNumber('conversacion')->name('block');
        });
    });

    Route::prefix('administracion')->name('administration.')->group(function (): void {
        Route::get('/estudiantes/datos', [StudentController::class, 'data'])->name('students.data');
        Route::get('/estudiantes/apoderados', [StudentController::class, 'guardianOptions'])->name('students.guardians');
        Route::get('/estudiantes', [StudentController::class, 'index'])->name('students.index');
        Route::post('/estudiantes', [StudentController::class, 'store'])->name('students.store');
        Route::get('/estudiantes/{estudiante}', [StudentController::class, 'show'])->whereNumber('estudiante')->name('students.show');
        Route::put('/estudiantes/{estudiante}', [StudentController::class, 'update'])->whereNumber('estudiante')->name('students.update');
        Route::delete('/estudiantes/{estudiante}', [StudentController::class, 'destroy'])->whereNumber('estudiante')->name('students.destroy');

        Route::middleware('plan.feature:matricula')->group(function (): void {
            Route::get('/matriculas/datos', [EnrollmentController::class, 'data'])->name('enrollments.data');
            Route::get('/matriculas/estudiantes-disponibles', [EnrollmentController::class, 'availableStudents'])->name('enrollments.students');
            Route::get('/matriculas', [EnrollmentController::class, 'index'])->name('enrollments.index');
            Route::post('/matriculas', [EnrollmentController::class, 'store'])->name('enrollments.store');
            Route::get('/matriculas/{matricula}', [EnrollmentController::class, 'show'])->whereNumber('matricula')->name('enrollments.show');
            Route::post('/matriculas/{matricula}/movimientos', [EnrollmentController::class, 'move'])->whereNumber('matricula')->name('enrollments.moves.store');
        });

        Route::get('/personal', [PersonalController::class, 'index'])->name('personal.index');
        Route::post('/personal', [PersonalController::class, 'store'])->name('personal.store');
        Route::get('/personal/{personal}', [PersonalController::class, 'show'])->whereNumber('personal')->name('personal.show');
        Route::put('/personal/{personal}', [PersonalController::class, 'update'])->whereNumber('personal')->name('personal.update');
        Route::delete('/personal/{personal}', [PersonalController::class, 'destroy'])->whereNumber('personal')->name('personal.destroy');

        Route::get('/personal/{personal}/capacitaciones', [PersonalCapacitacionController::class, 'index'])
            ->whereNumber('personal')->name('personal.training.index');
        Route::post('/personal/{personal}/capacitaciones', [PersonalCapacitacionController::class, 'store'])
            ->whereNumber('personal')->name('personal.training.store');
        Route::get('/personal/{personal}/capacitaciones/{capacitacion}/certificado', [PersonalCapacitacionController::class, 'download'])
            ->whereNumber('personal')->whereNumber('capacitacion')->name('personal.training.download');
        Route::delete('/personal/{personal}/capacitaciones/{capacitacion}', [PersonalCapacitacionController::class, 'destroy'])
            ->whereNumber('personal')->whereNumber('capacitacion')->name('personal.training.destroy');
    });

    Route::prefix('institucional')->name('institutional.')->middleware('plan.feature:institucional')->group(function (): void {
        Route::get('/auditoria/datos', [AuditController::class, 'data'])->name('audit.data');
        Route::get('/auditoria', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/auditoria/{event}', [AuditController::class, 'show'])->whereNumber('event')->name('audit.show');

        Route::get('/roles', [RoleManagementController::class, 'index'])->name('roles.index');
        Route::get('/roles/{role}', [RoleManagementController::class, 'show'])->whereNumber('role')->name('roles.show');
        Route::put('/roles/{role}/permisos', [RoleManagementController::class, 'sync'])->whereNumber('role')->name('roles.permissions.sync');

        Route::get('/configuracion', [InstitutionConfigurationController::class, 'index'])
            ->name('configuration.index');
        Route::put('/configuracion', [InstitutionConfigurationController::class, 'update'])
            ->name('configuration.update');

        Route::get('/sedes', [SedeController::class, 'index'])->name('sedes.index');
        Route::post('/sedes', [SedeController::class, 'store'])->name('sedes.store');
        Route::get('/sedes/{sede}', [SedeController::class, 'show'])->whereNumber('sede')->name('sedes.show');
        Route::put('/sedes/{sede}', [SedeController::class, 'update'])->whereNumber('sede')->name('sedes.update');
        Route::delete('/sedes/{sede}', [SedeController::class, 'destroy'])->whereNumber('sede')->name('sedes.destroy');

        Route::get('/anios-escolares', [AnioEscolarController::class, 'index'])->name('school-years.index');
        Route::post('/anios-escolares', [AnioEscolarController::class, 'store'])->name('school-years.store');
        Route::put('/anios-escolares/{anioEscolar}', [AnioEscolarController::class, 'update'])
            ->whereNumber('anioEscolar')->name('school-years.update');
        Route::patch('/anios-escolares/{anioEscolar}/activar', [AnioEscolarController::class, 'activate'])
            ->whereNumber('anioEscolar')->name('school-years.activate');
        Route::patch('/anios-escolares/{anioEscolar}/cerrar', [AnioEscolarController::class, 'close'])
            ->whereNumber('anioEscolar')->name('school-years.close');

        Route::get('/anios-escolares/{anioEscolar}/periodos', [PeriodoEvaluacionController::class, 'index'])
            ->whereNumber('anioEscolar')->name('periods.index');
        Route::post('/anios-escolares/{anioEscolar}/periodos', [PeriodoEvaluacionController::class, 'store'])
            ->whereNumber('anioEscolar')->name('periods.store');
        Route::post('/anios-escolares/{anioEscolar}/periodos/generar', [PeriodoEvaluacionController::class, 'generate'])
            ->whereNumber('anioEscolar')->name('periods.generate');
        Route::put('/periodos/{periodo}', [PeriodoEvaluacionController::class, 'update'])
            ->whereNumber('periodo')->name('periods.update');
        Route::patch('/periodos/{periodo}/abrir', [PeriodoEvaluacionController::class, 'open'])
            ->whereNumber('periodo')->name('periods.open');
        Route::patch('/periodos/{periodo}/cerrar', [PeriodoEvaluacionController::class, 'close'])
            ->whereNumber('periodo')->name('periods.close');
    });

    Route::prefix('saas')->name('saas.')->middleware('superadmin.only')->group(function (): void {
        Route::get('/instituciones', [SaasAdminController::class, 'institutions'])->name('institutions.index');
        Route::post('/instituciones', [SaasAdminController::class, 'storeInstitution'])->name('institutions.store');
        Route::put('/instituciones/{institucion}/suscripcion', [SaasAdminController::class, 'updateSubscription'])
            ->whereNumber('institucion')->name('institutions.subscription.update');
        Route::post('/instituciones/{institucion}/operar', [SaasAdminController::class, 'operate'])
            ->whereNumber('institucion')->name('institutions.operate');
        Route::get('/planes', [SaasAdminController::class, 'plans'])->name('plans.index');
        Route::put('/planes/{plan}', [SaasAdminController::class, 'updatePlan'])->whereNumber('plan')->name('plans.update');
    });
});
