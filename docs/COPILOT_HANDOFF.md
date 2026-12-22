# Handoff técnico para GitHub Copilot

## Arquitectura y mapa de archivos reales

- **HTTP:** `routes/web.php` → `app/Http/Controllers/` (agrupados por `Academic`, `Account`, `Analytics`, `Auth`, `Enrollment`, `Evaluation`, `Institutional`, `Notifications`, `Portal`, `Saas`, `Social`, `Treasury`) → requests dedicados en `app/Http/Requests/{dominio}/`. Los `FormRequest` aplican validación y autorización.
- **Negocio y permisos:** `app/Services/` contiene `Institutional/RolePermissionCatalog.php` (catálogo único), `Institutional/RolePermissionAccess.php` (RBAC efectivo), `Institutional/PlanFeatureAccess.php`, `Audit/AuditLogger.php`, `Notifications/NotificationCenterService.php`, `Enrollment/{EnrollmentService,StudentService}.php`, `Evaluation/EvaluationService.php`, `Treasury/TreasuryService.php`, `Social/SocialService.php`, `Portal/PortalService.php`, `Analytics/AnalyticsService.php`, `Risk/RiskAlertService.php` y `Saas/SaasAdminService.php`.
- **Policies y modelos:** policies en `app/Policies/`; registro de policies/Gates, lazy-loading guardrail y rate limits en `app/Providers/AppServiceProvider.php`. Modelos Eloquent en `app/Models/`. `app/Models/Estudiante.php` usa los casts cifrados `app/Casts/EncryptedLegacyString.php` y `EncryptedLegacyArray.php` para `detalle_nee` y `ficha_medica_json`.
- **Serialización y UI:** JSON Resources en `app/Http/Resources/{dominio}/`; vistas en `resources/views/{academic,account,administration,analytics,auth,institutional,notifications,portal,saas,social,treasury}/`; JavaScript por módulo en `public/js/`, con `public/js/app-core.js` como núcleo. Middleware y excepciones globales se registran en `bootstrap/app.php`; CSP con nonce en `app/Http/Middleware/SecurityHeaders.php`.
- **Pruebas:** `tests/TestCase.php`; helper de datos y contexto `tests/Feature/DemoFeatureTestCase.php` (`role()`, `enrollmentForLevel()`, `subscription()`, `onboardingPayload()`). Las Feature Tests usan SQLite `:memory:` por `phpunit.xml`.
- **Verificación local desde PowerShell:**

  ```powershell
  & 'C:\xampp\php\php.exe' artisan test --compact
  & 'C:\xampp\php\php.exe' artisan view:cache
  Get-ChildItem public/js -Recurse -Filter *.js | ForEach-Object { node --check $_.FullName }
  ```

## Actualización de `sis_institucional` y producción

Ejecutar desde la raíz, en este orden y con una ventana de mantenimiento. No hacer este procedimiento hasta aprobar la actualización del entorno objetivo.

1. **Respaldar la base MySQL y guardar una copia externa segura de `.env` y `APP_KEY`. Es obligatorio conservar la `APP_KEY` actual**: `detalle_nee` y `ficha_medica_json` se cifran en reposo; perder o reemplazar la clave vuelve ilegibles los valores cifrados. Verificar que el backup de BD y el respaldo de configuración puedan recuperarse.
2. Aplicar migraciones, sin `migrate:fresh`:

   ```powershell
   & 'C:\xampp\php\php.exe' artisan migrate --force
   ```

   Confirmar en la salida `2026_12_21_000001_allow_cancelled_subscription_state` y `2026_12_21_000002_encrypt_student_health_data`.
3. Revisar qué añadiría RBAC y luego aplicar la sincronización aditiva. Por defecto recorre todas las instituciones; `--institution=ID` limita el alcance:

   ```powershell
   & 'C:\xampp\php\php.exe' artisan aulacore:sync-rbac --dry-run
   & 'C:\xampp\php\php.exe' artisan aulacore:sync-rbac
   ```

   El comando conserva permisos personalizados y existentes. No usar un `db:seed` de producción para sincronizar RBAC.
4. Limpiar y recalentar cachés después de migrar y sincronizar:

   ```powershell
   & 'C:\xampp\php\php.exe' artisan optimize:clear
   & 'C:\xampp\php\php.exe' artisan config:cache
   & 'C:\xampp\php\php.exe' artisan route:cache
   & 'C:\xampp\php\php.exe' artisan view:cache
   ```

## Backlog modular en vertical slices

Cada slice debe completar flujo HTTP, autorización, UX y pruebas antes de comenzar el siguiente.

1. **Recuperación de contraseña — prioridad comercial alta.** Tocar `routes/web.php`, `config/auth.php`, `resources/views/auth/login.blade.php`; crear `app/Http/Controllers/Auth/PasswordResetLinkController.php`, `NewPasswordController.php`, `app/Http/Requests/Auth/SendPasswordResetLinkRequest.php`, `ResetPasswordRequest.php`, `app/Notifications/QueuedPasswordResetLink.php`, `resources/views/auth/forgot-password.blade.php`, `reset-password.blade.php`, `public/js/auth/password-reset.js` y `tests/Feature/PasswordRecoveryTest.php`. La tabla `password_reset_tokens` ya existe en `database/migrations/0001_01_01_000000_create_users_table.php`. Criterios: respuestas sin enumerar correos, token de un uso y con vencimiento, nueva contraseña con reglas actuales, notificación en cola y sesión/credenciales coherentes. Tests: cuenta existente/inexistente, token inválido/vencido/usado, cola y éxito.
2. **Assets locales y CSP.** Tocar `package.json`, lockfile npm, `vite.config.js`, `resources/js/app.js`, `resources/css/app.css`, `resources/views/layouts/app.blade.php`, `app/Http/Middleware/SecurityHeaders.php` y las vistas que hoy cargan CDN: `auth/login`, `institutional/subscription-suspended`, `administration/{students,enrollments}/index`, `academic/{sections/index,evaluation/criteria}`, `institutional/{audit/index,personal/index,sedes/index,anios-escolares/index}`, `treasury/{ticket,concepts,movements}`, `saas/institutions/index` y `analytics/index`. Criterios: Bootstrap, Font Awesome, DataTables/jQuery, SweetAlert2 y Simple-Notify servidos localmente; CSP permite solo recursos necesarios y conserva nonce. Tests: `NonFunctionalHardeningTest` ampliado, build Vite y ausencia de violaciones CSP en navegador cuando se autorice.
3. **Paginación server-side para listados grandes.** Tocar `app/Http/Controllers/Enrollment/{StudentController,EnrollmentController}.php`, `app/Services/Enrollment/{StudentService,EnrollmentService}.php`, `app/Http/Controllers/Treasury/TreasuryController.php`, `app/Services/Treasury/TreasuryService.php`, `app/Services/Audit/AuditService.php`, `app/Http/Controllers/Institutional/AuditController.php`, `app/Http/Requests/Institutional/AuditIndexRequest.php`, `resources/views/administration/{students,enrollments}/index.blade.php`, `resources/views/treasury/movements.blade.php`, `resources/views/institutional/audit/index.blade.php` y `public/js/{enrollment/{students,enrollments},treasury/movements,audit/audit}.js`; crear requests de filtro por dominio solo si los actuales no cubren los filtros. Crear `tests/Feature/ServerSideListingsTest.php`. Criterios: paginación, búsqueda, orden y filtros ejecutados en servidor, conteos estables y cada query tenant-scoped. Tests: página/total, filtros combinados, anti-IDOR y sin lazy loading.
4. **Adaptador de facturación electrónica SUNAT Perú.** Crear `config/sunat.php`, `app/Services/Treasury/Sunat/SunatBillingProvider.php`, `PseProvider.php`, `SunatService.php`, `app/Http/Controllers/Treasury/SunatWebhookController.php`, `app/Http/Requests/Treasury/SunatWebhookRequest.php`, `app/Models/ComprobanteSerie.php`, una migración para correlativos por sede/notas de crédito y `tests/Feature/SunatBillingWorkflowTest.php`; integrar emisión/anulación desde `TreasuryService` y rutas en `TreasuryController`/`routes/web.php`. Criterios: interfaz PSE/OSE reemplazable, credenciales fuera del repositorio, correlativo transaccional por sede, IGV configurable según configuración tributaria vigente, Nota de Crédito vinculada al comprobante original y estados SUNAT idempotentes. Tests: provider fake, correlativo, IGV, reintentos, aceptación/rechazo y nota de crédito. No activar producción SUNAT sin credenciales y certificación del proveedor.
5. **Exportaciones SIAGIE — nóminas y actas.** Crear `app/Http/Controllers/Academic/SiagieExportController.php`, `app/Http/Requests/Academic/SiagieExportRequest.php`, `app/Services/Academic/SiagieExportService.php`, `resources/views/academic/siagie/exports.blade.php`, `public/js/academic/siagie-exports.js` y `tests/Feature/SiagieExportTest.php`; conectar en `routes/web.php`. Criterios: formatos y columnas conformes a especificación SIAGIE vigente, filtros por institución/año/sede, codificación compatible con Excel y autorización de Dirección/Coordinación. Tests: contenido/encabezados, conteos, permisos y aislamiento multi-tenant.
6. **Módulo `asistente_ia` con tool-calling.** Crear `config/ai.php`, `app/Http/Controllers/AI/AssistantController.php`, `app/Http/Requests/AI/AssistantPromptRequest.php`, `app/Services/AI/{AssistantToolRegistry,AssistantToolCallingService,AssistantQuotaService}.php`, `resources/views/assistant/index.blade.php`, `public/js/assistant/index.js` y `tests/Feature/AssistantToolCallingTest.php`; tocar `RolePermissionCatalog`, `PlanFeatureAccess`, `DatabaseSeeder`, `EnsurePlanFeature` si el gate exige una clave nueva, `routes/web.php` y Sidebar. Criterios: tools llaman Services existentes con permisos del usuario, datos tenant-scoped, PII de menores anonimizada antes de enviar al proveedor, cuota/feature gate por plan, timeout y auditoría sin datos sensibles. Tests: rol/plan/cuota, anti-IDOR, anonimización y tool fake.
7. **Kit de despliegue Linux.** Crear `docs/deploy-linux.md`, `deploy/nginx/aulacore.conf`, `deploy/supervisor/aulacore-queue.conf`, `deploy/scripts/backup-mysql.sh` y `.github/workflows/ci.yml`. Criterios: PHP-FPM/Nginx con HTTPS y document root `public`, worker supervisado, backup cifrado/verificable con retención y CI ejecutando tests SQLite, `view:cache`, lint PHP y `node --check`. Verificar configuración con validadores Linux; no incluir `.env`, claves ni datos de colegios.

## Reglas de oro para Copilot

- Mantener PHPUnit en SQLite `:memory:` y `Model::preventLazyLoading()` activo en local/testing; no cambiar `.env` para correr pruebas.
- No usar `Institucion::lockForUpdate()`; bloquear solo filas del recurso y contexto realmente concurrentes.
- Autorizar con RBAC real de `role_has_permissions` mediante `RolePermissionAccess`/Policies; usar `RolePermissionCatalog` como única fuente de slugs/roles base y sincronizar aditivamente con `aulacore:sync-rbac`.
- Usar `PlanFeatureAccess` para gates y cuotas; no duplicar mapas de plan en controladores, vistas o comandos.
- Auditar operaciones sensibles con `AuditLogger`. Mantener cifrados los campos médicos y no reemplazar/regenerar `APP_KEY` para datos existentes.
- Respetar CSP con nonce para scripts inline y no abrir hosts externos sin actualizar la política y justificar el recurso.
