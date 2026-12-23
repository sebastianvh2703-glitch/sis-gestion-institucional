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
2. **Assets locales y CSP (completado, 22-12-2026).** Los assets se sirven directamente desde `public/vendor/`, sin requerir Vite en runtime; no se modificaron manifiestos npm ni configuración Vite. Versiones fijadas: Bootstrap 5.3.9, Font Awesome Free 6.7.2, Simple-Notify 1.0.6, SweetAlert2 11.26.28, jQuery 3.7.1, DataTables 2.3.8 (`datatables.net` y `datatables.net-bs5`), traducción española de DataTables 2.3.8, Chart.js 4.6.1, Manrope Variable 5.3.2 e Instrument Sans Variable 5.3.1. Se consolidaron las vistas que cargaban DataTables 2.3.2/2.3.8 a 2.3.8. CSP elimina los hosts de CDN y conserva el nonce por respuesta y `'unsafe-inline'` solo en `style-src`. `NonFunctionalHardeningTest` comprueba vistas, referencias a archivos locales y dependencias relativas de CSS; la descarga de traducción española se guardó desde la ruta versionada `cdn.datatables.net/plug-ins/2.3.8/i18n/es-ES.json`.
3. **Paginación server-side para listados grandes.** Tocar `app/Http/Controllers/Enrollment/{StudentController,EnrollmentController}.php`, `app/Services/Enrollment/{StudentService,EnrollmentService}.php`, `app/Http/Controllers/Treasury/TreasuryController.php`, `app/Services/Treasury/TreasuryService.php`, `app/Services/Audit/AuditService.php`, `app/Http/Controllers/Institutional/AuditController.php`, `app/Http/Requests/Institutional/AuditIndexRequest.php`, `resources/views/administration/{students,enrollments}/index.blade.php`, `resources/views/treasury/movements.blade.php`, `resources/views/institutional/audit/index.blade.php` y `public/js/{enrollment/{students,enrollments},treasury/movements,audit/audit}.js`; crear requests de filtro por dominio solo si los actuales no cubren los filtros. Crear `tests/Feature/ServerSideListingsTest.php`. Criterios: paginación, búsqueda, orden y filtros ejecutados en servidor, conteos estables y cada query tenant-scoped. Tests: página/total, filtros combinados, anti-IDOR y sin lazy loading.
4. **Facturación electrónica SUNAT Perú (completado, 22-12-2026).** Series por sede y afectación IGV por concepto con Catálogo 07; importes conciliados en centavos enteros. `config/billing.php` y el contrato `App\Contracts\Billing\ElectronicBillingGateway` aíslan el adaptador; `SimulatedSunatGateway` es el driver predeterminado y no representa una integración PSE/OSE certificada. La migración aditiva incorpora estados, payload y referencia de Nota de Crédito; errores de gateway conservan el cobro y permiten reenvío auditado con RBAC/plan. `TreasuryService` emite la Nota de Crédito vinculada al anular. UI incluye estados/reenvío en Movimientos y desglose/hash/referencia/motivo en ticket. `SunatBillingTest` cubre IGV, series, reintentos, autorización/tenant y notas. Verificado: suite **110 tests / 1.797 aserciones**, `view:cache`, sintaxis de 29 PHP y 3 JS y QA visual en `sis_gestion_qa_20261217_ola2`. Se probaron el reenvío de un comprobante existente, su ticket y anulación con Nota de Crédito visible y ticket con referencia, motivo, desglose y hash; la caja se abrió y cerró con saldo cero. Migración aplicada solo a la base QA; `.env` y `sis_institucional` intactos. Antes de producción: implementar/configurar un PSE/OSE certificado y validar el proceso SUNAT real.
5. **Exportaciones Oficiales SIAGIE — completado (22-12-2026).** Se implementaron `app/Services/Academic/SiagieExportService.php`, `app/Http/Controllers/Academic/SiagieExportController.php`, `SiagieNominaRequest`, `SiagieActaRequest`, `SiagieExportPolicy`, las rutas `/academica/siagie/nomina/{seccion}` y `/academica/siagie/acta/{seccion}` con descarga CSV, y vistas A4 imprimibles locales. Se reutilizan permisos existentes de matrícula/evaluación para Dirección y Coordinación; no se agregaron permisos, migraciones ni dependencias. CSV usa UTF-8 BOM y saneamiento anti-formula-injection compartido con Analítica; el acta cuenta control general de ingreso, no registros por curso. `SiagieExportsTest` cubre orden/datos, calificaciones de periodo/anuales, CSV, auditoría, autorización y aislamiento por institución/sede/año. Verificación final: **115 tests / 1.854 aserciones**, lint PHP/JS, `view:cache` y `git diff --check`. QA visual como Director en `sis_gestion_qa_20261217_ola2`: vistas de nómina y acta por periodo/anual correctas; las tres descargas respondieron `200` con `Content-Disposition: attachment` y BOM. Cero errores/advertencias de consola, fallos de red, violaciones CSP o respuestas inesperadas `4xx/5xx`. Servidor detenido, puerto cerrado y hash `.env` intacto. No se migró ni modificó `sis_institucional` ni se ejecutó `db:seed`.
6. **Módulo `asistente_ia` con tool-calling.** Crear `config/ai.php`, `app/Http/Controllers/AI/AssistantController.php`, `app/Http/Requests/AI/AssistantPromptRequest.php`, `app/Services/AI/{AssistantToolRegistry,AssistantToolCallingService,AssistantQuotaService}.php`, `resources/views/assistant/index.blade.php`, `public/js/assistant/index.js` y `tests/Feature/AssistantToolCallingTest.php`; tocar `RolePermissionCatalog`, `PlanFeatureAccess`, `DatabaseSeeder`, `EnsurePlanFeature` si el gate exige una clave nueva, `routes/web.php` y Sidebar. Criterios: tools llaman Services existentes con permisos del usuario, datos tenant-scoped, PII de menores anonimizada antes de enviar al proveedor, cuota/feature gate por plan, timeout y auditoría sin datos sensibles. Tests: rol/plan/cuota, anti-IDOR, anonimización y tool fake.
7. **Kit de despliegue Linux.** Crear `docs/deploy-linux.md`, `deploy/nginx/aulacore.conf`, `deploy/supervisor/aulacore-queue.conf`, `deploy/scripts/backup-mysql.sh` y `.github/workflows/ci.yml`. Criterios: PHP-FPM/Nginx con HTTPS y document root `public`, worker supervisado, backup cifrado/verificable con retención y CI ejecutando tests SQLite, `view:cache`, lint PHP y `node --check`. Verificar configuración con validadores Linux; no incluir `.env`, claves ni datos de colegios.

## Reglas de oro para Copilot

- Mantener PHPUnit en SQLite `:memory:` y `Model::preventLazyLoading()` activo en local/testing; no cambiar `.env` para correr pruebas.
- No usar `Institucion::lockForUpdate()`; bloquear solo filas del recurso y contexto realmente concurrentes.
- Autorizar con RBAC real de `role_has_permissions` mediante `RolePermissionAccess`/Policies; usar `RolePermissionCatalog` como única fuente de slugs/roles base y sincronizar aditivamente con `aulacore:sync-rbac`.
- Usar `PlanFeatureAccess` para gates y cuotas; no duplicar mapas de plan en controladores, vistas o comandos.
- Auditar operaciones sensibles con `AuditLogger`. Mantener cifrados los campos médicos y no reemplazar/regenerar `APP_KEY` para datos existentes.
- Respetar CSP con nonce para scripts inline y no abrir hosts externos sin actualizar la política y justificar el recurso.
