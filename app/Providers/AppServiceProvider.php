<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Billing\ElectronicBillingGateway;
use App\Models\Institucion;
use App\Models\NivelEducativo;
use App\Models\Grado;
use App\Models\Seccion;
use App\Models\AreaCurricular;
use App\Models\MallaCurricular;
use App\Models\Competencia;
use App\Models\CriterioEvaluacion;
use App\Models\AsignacionDocente;
use App\Models\HorarioClase;
use App\Models\Estudiante;
use App\Models\EstudianteApoderado;
use App\Models\Apoderado;
use App\Models\Matricula;
use App\Models\MovimientoMatricula;
use App\Models\EscalaCalificacion;
use App\Models\CalificacionDetalle;
use App\Models\CalificacionCompetenciaPeriodo;
use App\Models\CalificacionFinalArea;
use App\Models\Asistencia;
use App\Policies\AcademicRecordPolicy;
use App\Policies\StudentRecordPolicy;
use App\Policies\EvaluationPolicy;
use App\Policies\TreasuryPolicy;
use App\Policies\SocialPolicy;
use App\Policies\AuditPolicy;
use App\Policies\RiskAlertPolicy;
use App\Policies\SiagieExportPolicy;
use App\Policies\InstitucionPolicy;
use App\Models\PersonalInstitucional;
use App\Models\Role;
use App\Policies\PersonalInstitucionalPolicy;
use App\Policies\RolePolicy;
use App\Policies\PortalPolicy;
use App\Policies\AnalyticsPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Services\Institutional\RolePermissionAccess;
use App\Services\Billing\SimulatedSunatGateway;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(RolePermissionAccess::class);
        $this->app->bind(ElectronicBillingGateway::class, function (): ElectronicBillingGateway {
            if (config('billing.driver') !== 'simulated') {
                throw new \InvalidArgumentException('El driver de facturación configurado no está disponible.');
            }

            return new SimulatedSunatGateway();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        RateLimiter::for('login', static function (Request $request): array {
            $identifier = Str::transliterate(Str::lower(trim((string) $request->input('identifier'))));
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(5)->by('login-identity:'.$identifier.'|'.$ip),
                Limit::perMinute(30)->by('login-ip:'.$ip),
            ];
        });
        RateLimiter::for('password-email', static function (Request $request): array {
            $email = Str::transliterate(Str::lower(trim((string) $request->input('email'))));
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(5)->by('password-email:'.$email.'|'.$ip),
                Limit::perMinute(30)->by('password-email-ip:'.$ip),
            ];
        });
        RateLimiter::for('password-update', static fn (Request $request): Limit =>
            Limit::perMinute(10)->by('password-update:'.$request->ip()));
        RateLimiter::for('push-subscribe', static fn (Request $request): Limit =>
            Limit::perMinute(10)->by('push-subscribe:'.$request->user()?->id.'|'.$request->ip()));
        RateLimiter::for('notification-test', static fn (Request $request): Limit =>
            Limit::perMinute(5)->by('notification-test:'.$request->user()?->id.'|'.$request->ip()));
        RateLimiter::for('risk-scan', static fn (Request $request): Limit =>
            Limit::perMinute(2)->by('risk-scan:'.$request->attributes->get('institution')?->id.'|'.$request->user()?->id.'|'.$request->ip()));

        Gate::policy(Institucion::class, InstitucionPolicy::class);
        Gate::define('portal.access', fn (User $user, Institucion $institution): bool => app(PortalPolicy::class)->access($user, $institution));
        Gate::define('portal.viewAcademicRecord', fn (User $user, Estudiante $student, Institucion $institution): bool =>
            app(PortalPolicy::class)->viewAcademicRecord($user, $student, $institution));
        Gate::define('portal.viewFamilyAccount', fn (User $user, Estudiante $student, Institucion $institution): bool =>
            app(PortalPolicy::class)->viewFamilyAccount($user, $student, $institution));
        Gate::define('portal.viewAttendance', fn (User $user, Estudiante $student, Institucion $institution): bool =>
            app(PortalPolicy::class)->viewAttendance($user, $student, $institution));
        Gate::define('portal.viewReceipt', fn (User $user, \App\Models\ComprobanteElectronico $receipt, Institucion $institution): bool =>
            app(PortalPolicy::class)->viewReceipt($user, $receipt, $institution));
        Gate::define('analytics.view', fn (User $user, Institucion $institution): bool => app(AnalyticsPolicy::class)->view($user, $institution));
        Gate::define('evaluation.view', fn (User $user, Institucion $institution): bool => app(EvaluationPolicy::class)->viewInstitution($user, $institution));
        Gate::define('siagie.nomina', fn (User $user, Institucion $institution): bool => app(SiagieExportPolicy::class)->nomina($user, $institution));
        Gate::define('siagie.acta', fn (User $user, Institucion $institution): bool => app(SiagieExportPolicy::class)->acta($user, $institution));
        Gate::define('evaluation.manageCriteria', fn (User $user, Institucion $institution): bool => app(EvaluationPolicy::class)->manageCriteria($user, $institution));
        Gate::define('evaluation.recordGeneralAttendance', fn (User $user, Institucion $institution): bool => app(EvaluationPolicy::class)->recordGeneralAttendance($user, $institution));
        Gate::define('treasury.view', fn (User $user, Institucion $institution): bool => app(TreasuryPolicy::class)->view($user, $institution));
        Gate::define('treasury.manage', fn (User $user, Institucion $institution): bool => app(TreasuryPolicy::class)->manage($user, $institution));
        Gate::define('social.viewCommunications', fn (User $user, Institucion $institution): bool => app(SocialPolicy::class)->viewCommunications($user, $institution));
        Gate::define('social.publishCommunications', fn (User $user, Institucion $institution): bool => app(SocialPolicy::class)->publishCommunications($user, $institution));
        Gate::define('social.viewAgenda', fn (User $user, Institucion $institution): bool => app(SocialPolicy::class)->viewAgenda($user, $institution));
        Gate::define('social.manageAgenda', fn (User $user, Institucion $institution): bool => app(SocialPolicy::class)->manageAgenda($user, $institution));
        Gate::define('social.signAgenda', fn (User $user, Institucion $institution): bool => app(SocialPolicy::class)->signAgenda($user, $institution));
        Gate::define('social.viewChat', fn (User $user, Institucion $institution): bool => app(SocialPolicy::class)->viewChat($user, $institution));
        Gate::define('social.moderateChat', fn (User $user, Institucion $institution): bool => app(SocialPolicy::class)->moderateAuditedChat($user, $institution));
        Gate::define('social.blockChat', fn (User $user, Institucion $institution): bool => app(SocialPolicy::class)->blockChat($user, $institution));
        Gate::define('audit.viewInstitution', fn (User $user, Institucion $institution): bool => app(AuditPolicy::class)->viewInstitution($user, $institution));
        Gate::define('audit.viewGlobal', fn (User $user): bool => app(AuditPolicy::class)->viewGlobal($user));
        Gate::define('risk.view', fn (User $user, Institucion $institution): bool => app(RiskAlertPolicy::class)->view($user, $institution));
        Gate::define('risk.manage', fn (User $user, Institucion $institution): bool => app(RiskAlertPolicy::class)->manage($user, $institution));
        Gate::policy(PersonalInstitucional::class, PersonalInstitucionalPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        foreach ([
            NivelEducativo::class,
            Grado::class,
            Seccion::class,
            AreaCurricular::class,
            MallaCurricular::class,
            Competencia::class,
            HorarioClase::class,
        ] as $academicModel) {
            Gate::policy($academicModel, AcademicRecordPolicy::class);
        }
        foreach ([
            Estudiante::class,
            EstudianteApoderado::class,
            Apoderado::class,
            Matricula::class,
            MovimientoMatricula::class,
        ] as $enrollmentModel) {
            Gate::policy($enrollmentModel, StudentRecordPolicy::class);
        }
        foreach ([
            EscalaCalificacion::class,
            CriterioEvaluacion::class,
            CalificacionDetalle::class,
            CalificacionCompetenciaPeriodo::class,
            CalificacionFinalArea::class,
            Asistencia::class,
            AsignacionDocente::class,
        ] as $evaluationModel) {
            Gate::policy($evaluationModel, EvaluationPolicy::class);
        }
    }
}
