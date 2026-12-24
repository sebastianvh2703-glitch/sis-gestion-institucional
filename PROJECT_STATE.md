# AulaCore — estado del proyecto

**Corte:** 22 de diciembre de 2026
**Referencia de arquitectura/dominio:** `AGENT_INSTRUCTIONS.md`

## Resumen

- Completados los Módulos 1–8, la capa SaaS y el Centro de Notificaciones con Web Push/PWA.
- Verificación más reciente: `C:\xampp\php\php.exe artisan test --compact` — **115 tests, 1.892 aserciones, todo verde** (SQLite `:memory:`).
- `phpunit.xml` fuerza `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:`. Las pruebas no borran ni migran la BD XAMPP.
- `.env` local apunta a MySQL `sis_institucional`. Esa BD de desarrollo quedó intacta. El recorrido E2E se hizo en el esquema separado `sis_gestion_qa_20261217_ola2`, que conserva datos de QA.
- Web Push usa `minishlink/web-push`, `config/webpush.php`, `public/sw.js`, `public/manifest.webmanifest` y `SendNotificationPush`. Para enviar push real configura VAPID y deja un worker en ejecución.
- Ola 3B-1 completada: portal de solo lectura para Familia/Estudiante con notas/libreta imprimible, asistencia y cuenta privada para apoderados. `FamilyStudentPortalTest` cubre multi-hijo, anti-IDOR, gates de plan y carga sin lazy loading.
- Ola 3B-2 completada: Analítica Avanzada con cuatro bloques agregados, filtros multi-tenant y exportación CSV segura; `analitica_avanzada` está habilitada para Pro y Enterprise.
- Ola 3C completada: precisión de cuotas, tablas más legibles, vacíos orientativos, textos de negocio, modales limpios y contraste revisado en paletas claras, modo oscuro e impresión.

## Comandos XAMPP (PowerShell)

Inicia MySQL/MariaDB desde el panel de XAMPP. Desde la raíz del proyecto:

```powershell
& 'C:\xampp\php\php.exe' artisan serve --host=127.0.0.1 --port=8000
& 'C:\xampp\php\php.exe' artisan queue:work --tries=3 --timeout=120
& 'C:\xampp\php\php.exe' artisan test
```

`artisan test` usa SQLite en memoria por configuración de PHPUnit. No uses `migrate:fresh` contra `sis_institucional`.

## Módulos implementados

1. Multi-sede, institución, año escolar y períodos.
2. Usuarios, RBAC, talento humano, capacitaciones.
3. Estructura EBR, currículo, secciones, cuadro de horas y asignaciones.
4. Estudiantes, familias, matrículas y movimientos.
5. Escalas, criterios, calificaciones, consolidación y asistencia.
6. Comunicados, Agenda Digital y Chat auditado.
7. Tesorería, cuotas, caja, pagos, comprobantes y egresos.
8. Auditoría del sistema y alertas deterministas de riesgo.
9. Capa SaaS: planes/suscripciones, cuotas, contexto multi-tenant y suspensión/vencimiento.
10. Notificaciones in-app, suscripciones push, Service Worker y manifest PWA.

## Mapa del código

### Modelos (agrupados por dominio)

- **Institución/SaaS/seguridad:** `Institucion`, `Sede`, `AnioEscolar`, `PeriodoEvaluacion`, `PlanSuscripcion`, `SuscripcionInstitucion`, `User`, `Role`, `Permission`, `PersonalInstitucional`, `PersonalCapacitacion`.
- **Académica:** `NivelEducativo`, `Grado`, `Seccion`, `AreaCurricular`, `MallaCurricular`, `Competencia`, `CriterioEvaluacion`, `AsignacionDocente`, `HorarioClase`.
- **Estudiantes/matrícula:** `Estudiante`, `Apoderado`, `EstudianteApoderado`, `Matricula`, `MovimientoMatricula`.
- **Evaluación:** `EscalaCalificacion`, `CalificacionDetalle`, `CalificacionCompetenciaPeriodo`, `CalificacionFinalArea`, `Asistencia`.
- **Tesorería:** `ConceptoCobro`, `CuentaPorCobrar`, `CajaChica`, `PagoRecibo`, `PagoDetalle`, `ComprobanteElectronico`, `LoteConciliacionBancaria`, `ProveedorEgreso`.
- **Social/notificaciones/auditoría:** `AgendaEventoIncidencia`, `ComunicadoNoticia`, `ChatConversacion`, `ChatParticipante`, `ChatMensaje`, `AuditoriaSistema`, `AlertaRiesgoEstudiantil`, `NotificacionUsuario`, `PushSubscription`.

### Servicios y seguridad

- Contexto/planes: `app/Services/InstitutionalContextService.php`, `app/Services/Institutional/PlanFeatureAccess.php`.
- Negocio clave: `app/Services/Institutional/{AnioEscolarService,InstitutionConfigurationService,PersonalService,RoleManagementService,SedeService}.php`; `app/Services/Academic/Academic{Structure,Section,Curriculum,Assignment}Service.php`; `app/Services/Enrollment/{StudentService,EnrollmentService}.php`; `app/Services/Evaluation/EvaluationService.php`.
- Integraciones: `app/Services/Treasury/TreasuryService.php`, `app/Services/Social/SocialService.php`, `app/Services/Saas/SaasAdminService.php`, `app/Services/Audit/AuditLogger.php`, `app/Services/Notifications/NotificationCenterService.php`, `app/Services/Risk/RiskAlertService.php`.
- Portal Familia/Estudiante: `app/Services/Portal/PortalService.php`, `app/Policies/PortalPolicy.php`, `app/Http/Controllers/Portal/PortalController.php`; Requests y Resources en `app/Http/{Requests,Resources}/Portal/`.
- Analítica: `app/Services/Analytics/AnalyticsService.php`, `app/Policies/AnalyticsPolicy.php`, `app/Http/Controllers/Analytics/AnalyticsController.php`, `app/Http/Requests/Analytics/AnalyticsFilterRequest.php`, `app/Http/Resources/Analytics/AnalyticsDashboardResource.php`.
- Middlewares (`bootstrap/app.php`): `SetInstitutionalContext`, `EnsurePlanFeature`, `EnsureSuperAdmin`.
- Policies: `InstitucionPolicy`, `AcademicRecordPolicy`, `StudentRecordPolicy`, `EvaluationPolicy`, `PersonalInstitucionalPolicy`, `RolePolicy`, `TreasuryPolicy`, `SocialPolicy`, `AuditPolicy`, `RiskAlertPolicy`, `PortalPolicy`, `AnalyticsPolicy`.
- Validación/API: Requests en `app/Http/Requests/{Academic,Audit,Auth,Context,Enrollment,Evaluation,Institutional,Notifications,Risk,Saas,Social,Treasury}`; Resources bajo `app/Http/Resources/` por dominio.
- Rutas web en `routes/web.php`; comandos, incluido `push:generate-vapid`, en `routes/console.php`.

### Interfaz

- Base: `resources/views/layouts/app.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/dashboard.blade.php`, `resources/views/components/appearance-menu.blade.php`.
- Vistas principales: `resources/views/{institutional,academic,administration,treasury,social,notifications,saas,portal,analytics}/`.
- CSS/JS global: `public/css/app.css`, `public/js/app-core.js`.
- JS por dominio: `public/js/{institutional,academic,enrollment,evaluation,treasury,social,notifications,audit,risk,saas,portal,analytics}/`.
- Push/PWA: `public/sw.js`, `public/manifest.webmanifest`, `public/icons/`, `config/webpush.php`, `app/Jobs/SendNotificationPush.php`.

## SaaS: límites y acceso

| Plan | Límites base | Funciones clave |
|---|---:|---|
| Básico | 1 sede, 800 estudiantes, 5.120 MB | Institucional, académica, matrícula y comunicados; sin marca blanca. |
| Pro | 5 sedes, 5.000 estudiantes, 20.480 MB | Básico + asistencia, tesorería, Agenda, Chat, Analítica Avanzada; marca blanca. |
| Enterprise | 50 sedes, 25.000 estudiantes, 102.400 MB | Pro + alertas de riesgo y `asistente_ia` (este último aún sin módulo funcional); marca blanca. |

- Los valores aplicables pueden sobreescribirse en `limites_override_json` de la suscripción.
- `EnsurePlanFeature`/`PlanFeatureAccess` controlan el acceso. Comunicados se habilitan en planes activos; agenda, chat, asistencia, tesorería y analítica avanzada requieren Pro/Enterprise; alertas de riesgo, Enterprise.
- Suscripción `suspendida` o vencida: tenant redirigido a `/suscripcion/estado`; solicitudes JSON reciben `403`. Logout sigue habilitado. SuperAdmin SaaS conserva acceso para reactivar.
- SuperAdmin (`es_superadmin=true`) tiene bypass administrativo global y no necesita registro de personal. Rutas `/saas/*` requieren `superadmin.only`.

## Perfiles demo

Contraseña compartida por el seeder: **`Demo2026!`**. En login se admite correo o número de documento.

| Perfil | Correo | DNI/documento | Rol |
|---|---|---:|---|
| SuperAdmin SaaS | `superadmin@sistema.pe` | `70000001` | `superadmin_saas`, `es_superadmin=true` |
| Dirección | `director@innova-ebr.demo` | `71234567` | `promotor_director` |
| Coordinación | `coordinacion@innova-ebr.demo` | `73456709` | `coordinador_academico` |
| Docente | `docente@innova-ebr.demo` | `72345678` | `docente` |
| Tesorería | `tesoreria@innova-ebr.demo` | `73456710` | `administrativo_tesoreria` |
| Apoderada Rosa | `rosa.ramos@familia.innova-ebr.demo` | `41456701` | `padre_apoderado` |
| Estudiante Luciana | `estudiante.luciana@innova-ebr.demo` | `73456703` | `estudiante` |

Resumen de acceso probado: todos pueden abrir Dashboard y Notificaciones; Dirección tiene gestión institucional; Coordinación acceso institucional/académico autorizado; Docente opera evaluación/asistencia y Social permitido; Tesorería usa tesorería, lee comunicados y participa en chats administrativos/internos; familia y estudiante tienen acceso Social limitado. Feature Tests cubren las respuestas `200/403`, aislamiento tenant y gates HTML/JSON.

## Backlog acordado — Ola 3

1. **Ola 3A — QA no funcional (completada, 18-12-2026)**
   - `Model::preventLazyLoading(! app()->isProduction())` activo; los listados probados y la suite completa pasan sin `LazyLoadingViolationException` ni N+1 reproducibles.
   - Ejecutado `EXPLAIN` MySQL/MariaDB en `sis_gestion_qa_20261217_ola2` para matrículas/morosidad, matriz/notas/consolidados, asistencia, deuda vencida, comprobantes/egresos, notificaciones, auditoría y alertas. Añadidos `ix_cpe_fecha_pago` e `ix_aud_global_fecha`; cambiados filtros de fecha no sargables por rangos/igualdad y comprobantes a join por sede/pago. Los planes con `type=ALL` restantes corresponden a tablas QA de 3–14 filas y tienen índices utilizables a escala.
   - Registrado `SecurityHeaders`; rate limits por identificador + IP en login y límites dedicados para suscripción push, notificación de prueba y escaneo de riesgo. Defaults de sesión: `http_only=true`, `same_site=lax`; HSTS solo bajo HTTPS. JSON sin traza ni ruta de archivo con `APP_DEBUG=false`.
   - Barrido case-sensitive: 221 archivos PHP, 32 Blade, 29 assets públicos y 4 iconos del manifest; sin discrepancias. `composer dump-autoload --optimize --strict-psr`, `php -l` en 298 archivos y `node --check` en 26 scripts JS pasaron; Blade compiló correctamente.
   - Verificación final aislada en SQLite `:memory:`: **52 tests, 1.033 aserciones**. Migración de índices aplicada únicamente al esquema MySQL QA; `.env` y `sis_institucional` intactos.
2. **Ola 3B — funcionalidades comerciales**
   - **3B-1 — Portal de solo lectura para Familia/Estudiante: completada (18-12-2026).** Rutas `/portal/notas`, `/portal/notas/{matricula}/libreta`, `/portal/asistencia`, `/portal/estado-cuenta` y ticket de comprobante. Verificación final: 59 tests / 1.087 aserciones; validación visual en MySQL QA con Rosa y Luciana. No se crearon migraciones.
   - **3B-2 — Analítica Avanzada: completada (18-12-2026).** Rutas `/analitica`, `/analitica/datos` y `/analitica/exportar`; cuatro bloques agregados SQL portables (rendimiento, asistencia, tesorería, matrícula/compromiso/riesgo), filtros tenant-scoped, exportación CSV con BOM y neutralización de fórmulas, Chart.js sensible a paletas/tema. `analitica_avanzada` disponible en Pro/Enterprise, solo Dirección/Coordinación/SuperAdmin. `AdvancedAnalyticsTest` cubre planes/roles, aislamiento, bloques SQLite, CSV y filtros vacíos. Suite final: **66 tests / 1.311 aserciones**; validación en navegador con MySQL QA, paletas Ámbar/Esmeralda, modo oscuro, filtros y descarga CSV; consola sin errores ni advertencias. Sin migraciones nuevas; `sis_institucional` intacta.
3. **Ola 3C — estandarización UI/UX (completada, 18-12-2026)**
   - Cuotas: `QuotaUsage` muestra `0%`, `< 1%` o porcentajes legibles; conserva valor exacto para accesibilidad y una franja visible mínima. `QuotaUsageTest` cubre cero, menos de uno y porcentaje regular.
   - Tablas: tipografía, interlineado, relleno, cabeceras y controles DataTables normalizados; Estudiantes, Matrículas, Tesorería, Auditoría y Panel SaaS agrupan datos secundarios y alinean importes. Estados vacíos describen qué falta y el siguiente paso en sus tablas principales.
   - Lenguaje y formularios: estados, tipos y stickers se presentan en lenguaje escolar; al cerrar la ficha de estudiante se limpian valores y validaciones.
   - Contraste: botones principales siguen los cinco acentos claros; se revisaron superficies, tablas, controles, chat, agenda y modales en modo oscuro. SweetAlert2 conserva superficie slate, y Simple-Notify usa los selectores reales `.sn-notify*` para fondo y texto legibles. Libreta y ticket imprimen en blanco con texto oscuro también bajo tema oscuro.
   - Navegador real en MySQL QA: Dashboard, Matrículas, Grilla de notas, Caja, Movimientos, Chat, Portal Familia, Analítica, Sedes, Años, Personal, Secciones, Criterios y Panel SaaS devolvieron `200` en las rutas autorizadas. Sin desbordamiento del documento a 1440 px ni 390 px; tablas densas conservan scroll dentro de su contenedor. Se verificó el vaciado de filtros, el empty state de búsqueda, reinicio modal, el selector de tema, las cinco paletas y modo oscuro. Consola: cero errores y cero advertencias; solicitudes dinámicas observadas: `200`.
   - Contraste del texto blanco sobre botón primario: mínimo observado **5,02:1** en paletas claras (Ámbar); modo oscuro **6,29:1**. Sin migraciones nuevas; `.env` y `sis_institucional` permanecieron intactos. `view:cache`, `node --check` en 11 scripts y suite final aislada en SQLite `:memory:` pasaron: **69 tests / 1.320 aserciones**.

## Endurecimiento arquitectónico v1.1

### Bloque 1 — Corrección de hallazgos críticos (completado, 21-12-2026)

- Cada modelo tiene una sola Policy autoritativa; gestión curricular y captura docente de notas/asistencia autorizan explícitamente por rol y asignación.
- Se retiraron bloqueos de fila sobre `instituciones`. Tesorería bloquea recursos de negocio; el cobro bloquea la sede activa para generar correlativos, sin bloquear el año escolar de toda la institución. Evaluación y riesgos bloquean solo año, período, sección, asignaciones y filas afectadas.
- La grilla de notas precarga detalles y consolidados una vez por matriz, suma ponderaciones en centésimas, deriva logros desde rangos configurados y conserva consolidados bloqueados. Los servicios de tesorería y riesgos cubren cuotas duplicadas, caja cerrada, responsables válidos, avisos consolidados y resolución automática.
- SaaS ordena suscripciones con desempate estable, prioriza overrides explícitos, bloquea suscripciones canceladas o ausentes y muestra su estado en lenguaje claro. Finanzas incluye matrículas retiradas/trasladadas y expone el alcance de egresos al filtrar por nivel.
- El layout corrige los permisos de enlaces, el usuario precarga su ficha laboral, `app-core.js` gestiona expiración 401/419 y selectores de contraseña relativos. CSP usa nonce por respuesta y conserva estilos requeridos de las librerías.
- Verificado: `php artisan test` sobre SQLite `:memory:` — **82 tests, 1.403 aserciones**; `view:cache`, sintaxis PHP y `node --check` pasaron. Login y rutas de evaluación, caja, analítica, notificaciones y alertas fueron comprobadas en MySQL QA; el plan Pro recibió el `403` previsto para Riesgos, y SuperAdmin abrió la vista sin errores, advertencias ni violaciones CSP. La migración de estado de suscripción se aplicó solo a `sis_gestion_qa_20261217_ola2`; `.env` y `sis_institucional` permanecen intactos.

### Bloque 2 — Policies, RBAC, Social, Portal, Matrículas y Onboarding SaaS (completado, 21-12-2026)

- EvaluationPolicy exige rol institucional promotor_director o coordinador_academico y el permiso de gestión correspondiente; las rutas docentes de notas/asistencia conservan autorización por asignación. RolePermissionAccess centraliza permisos y roles con caché por request; el servicio de roles invalida la caché al guardar cambios. Tesorería distingue administrativa.tesoreria.ver de administrativa.tesoreria.gestionar.
- Chat separa avisos normales de moderación privados para Dirección, devuelve los últimos 250 mensajes y permite iniciar/reutilizar conversaciones por matriz de roles, participantes y contexto. Social evita bloqueos globales y reconoce niveles con prefijos al validar stickers.
- El portal permite comprobantes compartidos entre apoderados vinculados al mismo estudiante y mantiene consulta de libretas/estado de cuenta tras retiro o traslado. Matrículas y estudiantes ya no bloquean la fila institucional; se auditan altas, movimientos y archivado. La creación de apoderados valida duplicados antes de cualquier colisión SQL.
- Onboarding activa la suscripción desde el día de alta aunque el año escolar empiece después, crea ficha laboral del director y escalas MINEDU. es_superadmin salió de asignación masiva. detalle_nee y ficha_medica_json se cifran al escribir y leen valores previos en texto plano; se agregó cambio autenticado de contraseña con auditoría y regeneración de sesión.
- Verificación final: **90 tests / 1.459 aserciones** en SQLite :memory:; view:cache, sintaxis PHP de 322 archivos y node --check de 28 JS pasaron. En sis_gestion_qa_20261217_ola2 se aplicó solo 2026_12_21_000002_encrypt_student_health_data y se sincronizó el seeder. Navegador QA: alta/reuso de conversación y cambio/restauración de contraseña; en la sesión limpia final hubo cero errores y cero advertencias de consola. .env y sis_institucional no fueron modificados ni migrados.

### v1.1-C — cierre operativo y handoff (completado, 21-12-2026)

- Añadidos `app/Console/Commands/SyncRbacCommand.php` (`aulacore:sync-rbac`) y `tests/Feature/SyncRbacCommandTest.php`. El comando reutiliza `RolePermissionCatalog`, permite `--institution`, `--dry-run` y `--mode=additive`; crea permisos faltantes del catálogo y agrega pivotes sin revocar permisos existentes ni personalizados.
- Creado `docs/COPILOT_HANDOFF.md` con mapa real, secuencia segura de upgrade, backlog priorizado por vertical slices y reglas de oro. `.github/copilot-instructions.md` enlaza el handoff y registra invariantes v1.1.
- Verificación: prueba dirigida **1 test / 11 aserciones** y suite completa **91 tests / 1.470 aserciones** en SQLite `:memory:`; `php -l` pasó para los dos PHP nuevos/editados. No se ejecutaron migraciones ni seeders MySQL; `.env` y `sis_institucional` permanecen intactos.

## Slice 1 — Recuperación de contraseña (completado, 22-12-2026)

- Rutas públicas guest con límites antiabuso, respuestas neutrales ante correo inexistente/inactivo, notificación AulaCore en cola con token y expiración configurada, y restablecimiento solo para cuentas activas, con política segura, rotación de `remember_token`, token de un uso y auditoría `RECUPERACION_CONTRASENA`.
- Vistas mantienen el diseño del login y CSP nonce; `public/js/auth/password-reset.js` usa `AppCore` para feedback y errores 422 con fallback HTML. Se reutilizó `password_reset_tokens`; no se añadieron migraciones.
- Verificado: **97 tests / 1.504 aserciones**, `view:cache`, `php -l` en PHP nuevo/modificado y `node --check` del JS nuevo. No se modificó `.env`, ni se ejecutó `db:seed`, ni se tocó `sis_institucional`.

## Slice 2 — Assets locales y CSP (completado, 22-12-2026)

- Se retiraron las cargas externas de Bootstrap, Font Awesome, Simple-Notify, SweetAlert2, jQuery, DataTables, Chart.js y las fuentes Manrope/Instrument Sans. Sus distribuciones fijadas, fuentes e iconos necesarios están bajo `public/vendor/`; las vistas siguen sirviendo assets directamente desde `public/`, sin requerir Vite en runtime.
- DataTables se unificó en 2.3.8 y sus diez configuraciones JS usan la traducción española local. La CSP ya no permite hosts CDN en `script-src`, `style-src`, `font-src`, `img-src` ni `connect-src`; mantiene `'self'`, nonce por petición y `'unsafe-inline'` solo en `style-src`.
- `NonFunctionalHardeningTest` valida páginas clave/listados, nonce y CSP, existencia de assets referenciados por Blade y rutas relativas de CSS a fuentes/iconos.
- Verificado: **98 tests / 1.619 aserciones** en SQLite `:memory:`, `view:cache`, `php -l` en PHP modificados, `node --check` en los 10 JS propios modificados y `git diff --check`. No se modificó `.env`, no se ejecutó `db:seed` y no se tocó `sis_institucional`.

## Cierre comercial v1.0

### Sincronizar el esquema local XAMPP

Con MySQL/MariaDB iniciado en XAMPP y desde la raíz del proyecto, aplica solo las migraciones pendientes. No uses `migrate:fresh` sobre `sis_institucional`.

```powershell
& 'C:\xampp\php\php.exe' artisan migrate
& 'C:\xampp\php\php.exe' artisan test --compact
& 'C:\xampp\php\php.exe' artisan db:seed
& 'C:\xampp\php\php.exe' artisan serve --host=127.0.0.1 --port=8000
& 'C:\xampp\php\php.exe' artisan queue:work --tries=3 --timeout=120
```

`db:seed` es opcional para refrescar los datos demo idempotentes; ejecútalo solo en una base de desarrollo o QA. `artisan test` permanece aislado en SQLite `:memory:`. Para la validación visual usa el esquema QA separado, nunca `sis_institucional`.

### Checklist de salida a producción

- Configurar `APP_ENV=production`, `APP_DEBUG=false`, URL canónica y HTTPS; generar una clave de aplicación propia.
- Configurar MySQL con backups probados, usuario de privilegios mínimos, charset `utf8mb4` y collation `utf8mb4_unicode_ci`.
- Configurar almacenamiento durable y `storage:link`; revisar permisos de logs y archivos privados.
- Definir VAPID, transporte de correo, cola persistente con supervisor del sistema y caché/Redis según carga.
- Aplicar migraciones con `php artisan migrate --force`; no ejecutar seeders demo en producción.
- Ejecutar `config:cache`, `route:cache`, `view:cache`, pruebas/smoke tests y verificación HTTPS, login, aislamiento tenant y envío push.
- Activar monitoreo de errores, alertas de cola, rotación de logs y rutina de recuperación desde backup antes de abrir el servicio a colegios.

## Slice 3 - Paginacion server-side (completado)

- Estudiantes, Matriculas, Movimientos de Tesoreria (comprobantes y egresos) y Auditoria cargan filas con DataTables server-side. Se agregaron endpoints JSON dedicados, validacion de parametros con limite de 10 a 100 filas, busqueda escapada y ordenamiento por whitelist.
- Los endpoints conservan autorizacion, RBAC y alcance institucional; matriculas y movimientos tambien respetan sede y ano escolar. Las vistas iniciales mantienen solo catalogos y contadores ligeros, y las mutaciones recargan la pagina actual de la tabla. Las filas se renderizan escapando datos en JavaScript.
- Se agregaron Feature Tests para paginacion, conteos, limite maximo, busqueda, orden, filtros, aislamiento por tenant/sede/ano y permisos. Auditoria usa el permiso `institucional.auditoria.ver` desde el catalogo RBAC.
- Verificado en SQLite `:memory:`: **103 tests / 1.709 aserciones**; `php -l` en PHP nuevos/modificados, `node --check` en los cuatro JS, `artisan view:cache` y `git diff --check` pasaron. No se modifico `.env`, no se ejecuto `db:seed` ni se toco `sis_institucional`.

## Slice 4 - Facturacion electronica SUNAT Peru (completado, 22-12-2026)

- Series SUNAT independientes por sede (boleta, factura y ambas notas de credito) con validacion de formato; afectacion IGV por concepto desde el Catalogo 07 (`20` exonerado por defecto, `10` gravado al 18%). Los montos se desglosan por linea en centavos enteros y concilian exactamente con el total.
- Se incorporaron `config/billing.php`, el contrato `ElectronicBillingGateway`, `BillingTransmissionResult` inmutable y `SimulatedSunatGateway` con payload estructurado y respuesta determinista. El driver por defecto es `simulated`; no se habilito envio a SUNAT de produccion.
- La migracion aditiva agrega referencias, importes tributarios, estados, hash, respuesta y payload SUNAT; soporta SQLite/MySQL y se aplico unicamente a `sis_gestion_qa_20261217_ola2`. Se conserva el indice requerido por la FK antes de retirar la unicidad previa por pago.
- Los errores de transmision no revierten el cobro; reenvio bajo RBAC `treasury.manage`, plan `tesoreria` y auditoria `REENVIO_COMPROBANTE_SUNAT`. La anulacion emite y audita la Nota de Credito vinculada, con importes espejo y serie propia.
- Formularios de sede/concepto, movimientos server-side y ticket muestran series, afectacion, estados SUNAT, reenvio, referencia, motivo, desglose y hash. Se agrego `SunatBillingTest`; la suite final en SQLite `:memory:` paso: **110 tests / 1.797 aserciones**. `php -l` paso en 29 PHP, `node --check` en 3 JS, `artisan view:cache` y `git diff --check` pasaron.
- QA visual completado como Director contra MySQL QA: modal de sede con las cuatro series; selector IGV; Caja abierta/cerrada con saldo cero; y Movimientos con tipos y estados. Se reenvio un comprobante preexistente y se verifico `Aceptado`, desglose exonerado y hash en el ticket. Su anulacion genero `BC01-00000002`, visible como Nota de Credito; el ticket mostró referencia `B001-00000001`, motivo `01`, desglose y hash. En las interacciones monitorizadas: cero errores/advertencias de consola, errores de pagina, violaciones CSP o respuestas HTTP `4xx/5xx`. Servidor temporal detenido.
- `.env` conserva SHA-256 `CBBE585018B8AE143BE63B636612DB6FFC1DBE0F5D085CA295422B5846F9D837`; no se ejecuto `db:seed` y no se migro ni modifico `sis_institucional`.

## Slice 5 — Exportaciones Oficiales SIAGIE (completado, 22-12-2026)

- Se implementaron Nómina Oficial de Matrícula y Acta Consolidada por sección, sede y año activo, usando situaciones reales de matrícula y consolidados de evaluación existentes. El Acta permite elegir un periodo o el cierre anual; presenta la escala configurada, asistencia acumulada, situación final registrada y firmas.
- `SiagieExportService` prepara consultas con relaciones precargadas, aislamiento institucional/sede/año y auditoría `EXPORTACION_NOMINA_SIAGIE` / `EXPORTACION_ACTA_SIAGIE`. Los FormRequests y `SiagieExportPolicy` usan permisos RBAC existentes (`academica.matricula.ver`, `academica.evaluacion.ver`) y los roles Dirección/Coordinación; las rutas heredan `institutional.context` y `plan.feature:academica`. La asistencia cuenta el control general de ingreso y no duplica registros por curso. No se añadieron permisos ni migraciones.
- Las descargas CSV incluyen UTF-8 BOM y neutralizan fórmulas peligrosas; `CsvCellSanitizer` se reutiliza también en Analítica. Las vistas imprimibles usan CSS/JS locales, formato A4 horizontal y sin recursos CDN. No se añadieron dependencias XLSX/PDF.
- `SiagieExportsTest` cubre listado ordenado, datos de matrícula/apoderado, notas de periodo y cierre anual, CSV/BOM, inyección de fórmulas, auditoría, RBAC y aislamiento por institución/sede/año. Verificación final SQLite `:memory:`: **115 tests / 1.854 aserciones**; `php -l` en todos los PHP nuevos/editados, `node --check`, `artisan view:cache` y `git diff --check` pasaron.
- QA visual completado como Director en `sis_gestion_qa_20261217_ola2`, configurando `DB_DATABASE` únicamente en el proceso del servidor temporal. Desde Secciones se abrieron Nómina y Acta; se revisaron encabezados, tablas, resumen, periodo/anual y firmas. CSV de nómina, acta por periodo y acta anual respondieron `200`, `Content-Disposition: attachment` y UTF-8 BOM. Consola/red: cero errores, advertencias, fallos de petición, violaciones CSP o respuestas inesperadas `4xx/5xx`. Servidor temporal detenido y puerto cerrado.
- `.env` conserva SHA-256 `CBBE585018B8AE143BE63B636612DB6FFC1DBE0F5D085CA295422B5846F9D837`; no se ejecutó `db:seed`, no se aplicaron migraciones y `sis_institucional` no se tocó.

## Ola UI-0 — Sistema de Diseño (completada, 22-12-2026)

- El shell adopta ejes independientes `data-palette` y `data-mode`, migración de preferencias heredadas y aplicación pre-pintado con nonce CSP. Las cinco paletas institucionales funcionan en claro y oscuro; el botón de modo conserva la paleta y Tema permite cambiarla también en oscuro. Bootstrap, SweetAlert2, Simple-Notify, DataTables y el helper de tokens para Chart.js siguen los valores activos.
- Se renovaron sidebar, topbar y navegación móvil; se añadieron componentes Blade compartidos (`page-header`, `stat-card`, `badge`, `empty-state`, `table-shell`, controles de tema) y `docs/UI_DESIGN_SYSTEM.md` como guía para UI-1 a UI-5. El skin global cubre tablas/DataTables 2.3.8, toolbar y paginación; `AppCore.initDataTable()` estandariza tablas principales en 10/[10, 25, 50, 100] y compactas en 5/[5, 10, 25, 50]. El backend mantiene 10 como default y admite el mínimo 5.
- QA visual como Director contra `sis_gestion_qa_20261217_ola2`: se recorrieron las 10 combinaciones paleta/modo, se comprobó persistencia al recargar, modo independiente y contraste AA o superior en tokens evaluados. Estudiantes y Movimientos cargaron sin errores de consola, fallos de red, violaciones CSP o respuestas inesperadas `4xx/5xx`; se revisaron tablas estándar/compactas, badges y modal en oscuro. En viewport de escritorio 1440×900 y móvil 390×844, el documento no desbordó horizontalmente; el menú móvil abrió/cerró y los controles superiores no se solaparon. El shell mantiene los selectores existentes de sede y año; no se añadió un periodo global porque el contexto actual no ofrece una selección única aplicable a todos los módulos.
- Verificación final SQLite `:memory:`: `artisan test --compact` — **115 tests / 1.865 aserciones**; `view:cache`, `php -l` en 14 PHP/Blade, `node --check` en 13 JS y `git diff --check` pasaron. No se modificó `.env`, no se ejecutó `db:seed` ni se tocó `sis_institucional`.
- `.env` conserva SHA-256 `CBBE585018B8AE143BE63B636612DB6FFC1DBE0F5D085CA295422B5846F9D837`; QA se ejecutó en un servidor temporal con `DB_DATABASE` pasado solo al proceso.

## Ola UI-1 — Acceso y autenticación (completada, 23-12-2026)

- Se creó `resources/views/components/access-layout.blade.php` para presentar Login, Recuperación, Restablecimiento y Suscripción restringida con la misma composición editorial, valores operativos reales, controles discretos de paleta/modo y `theme-bootstrap` con nonce antes de los estilos. El formulario es prioritario en móvil; todas las superficies, alertas, campos, controles y estados usan los tokens activos de UI-0. Se añadió `public/js/auth/access.js` para el estado visual de carga del login sin interceptar el envío nativo.
- Se conservaron rutas, nombres/IDs de campos, CSRF, redirects, rate limits, mensajes, toggles, notificaciones, `data-password-recovery-*`, `data-password-toggle`, el logout y el manejo de estado suspendido. No se modificó lógica de negocio.
- QA Playwright como Director contra `sis_gestion_qa_20261217_ola2`: Petróleo claro, Grafito oscuro, Esmeralda oscuro y Terracota claro; contraste medido para encabezado, texto secundario y botón primario por encima de WCAG AA. Tras recargar, el primer frame mantuvo Terracota claro. Se verificaron login y recuperación en escritorio/móvil, toggle de contraseña, respuesta neutral de recuperación para correo desconocido, error de credenciales accesible y login exitoso de Dirección con tema conservado al entrar a Dashboard. Sin overflow horizontal, errores/advertencias de consola, fallos de red, violaciones CSP o respuestas inesperadas `4xx/5xx`.
- La pantalla de suscripción restringida usa el layout y el motor de temas compartidos; las pruebas Feature la renderizan bajo suspensión y conservan sus textos y salida de sesión. El QA interactivo no cambió el estado de la suscripción QA.
- Verificación final SQLite `:memory:`: `artisan test --compact` — **115 tests / 1.888 aserciones**; `view:cache`, `php -l` en 6 PHP/Blade, `node --check` en el JS nuevo y `git diff --check` pasaron. No se modificó `.env`, no se ejecutó `db:seed` ni se tocó `sis_institucional`.
- `.env` conserva SHA-256 `CBBE585018B8AE143BE63B636612DB6FFC1DBE0F5D085CA295422B5846F9D837`; servidor temporal dirigido a la base QA detenido y puerto cerrado.

## Ola UI-2 — Dashboard, Analítica y Portal (completada, 23-12-2026)

- Dashboard, Analítica y las vistas del Portal utilizan los componentes UI compartidos, superficies y tablas redondeadas, estados vacíos, números tabulares y estilos responsivos. Se conservaron rutas, contratos, IDs y hooks existentes; no se modificaron controladores, servicios ni lógica de negocio.
- QA Playwright como Director contra `sis_gestion_qa_20261217_ola2`: Dashboard y Analítica en escritorio (CSS 1440×900) y móvil (CSS 390 px de ancho); cuatro combinaciones en vivo: Petróleo claro, Grafito oscuro, Esmeralda oscuro y Terracota claro. Los cinco charts renderizaron y cambiaron configuración de color sin recargar. Contraste mínimo medido: 5.99:1 para ejes/leyendas y 12.81:1 para tooltips. El runner aplica `devicePixelRatio=0.8`; el alto CSS móvil observado fue 843 px (un píxel menos que el viewport objetivo de 844).
- QA del Portal con la cuenta demo de Apoderada: dashboard, notas, asistencia y estado de cuenta en claro/oscuro y escritorio/móvil. El selector de estudiantes mostró tres opciones y llevó a las notas de la estudiante seleccionada. Contraste mínimo de texto/token medido: 5.55:1 en claro y 9.40:1 o superior en el acento oscuro. Las tablas amplias permanecen contenidas en su scroll responsive.
- Durante la inspección visual se corrigieron el desborde de los controles de topbar en anchos de hasta 420 px y la columna vacía de los KPI del Portal cuando se ocultan sus iconos en móvil. En las cargas estables de todas las pantallas probadas, `scrollWidth` fue igual a `clientWidth`. Respuestas: 0 errores HTTP 4xx/5xx inesperados, 0 peticiones fallidas, 0 errores/advertencias de consola y 0 violaciones CSP; las respuestas revisadas incluyeron `script-src-attr 'none'`.
- Verificación final: **115 tests / 1.888 aserciones** con `artisan test --compact`; `php -l` en los 10 PHP/Blade modificados, `node --check` en el JS modificado, `view:cache` y `git diff --check` pasaron. `.env` conservó el SHA-256 `CBBE585018B8AE143BE63B636612DB6FFC1DBE0F5D085CA295422B5846F9D837`; `db:seed` no se ejecutó y `sis_institucional` no se tocó. El servidor temporal apuntado a QA se detuvo y el puerto 8021 se verificó cerrado.

## Ola UI-3 — Institucional, Auditoría y Panel SaaS (completada)

- Se rediseñaron Sedes, Años Escolares/Períodos, Roles y Permisos, Personal/Capacitaciones, Auditoría y las vistas SaaS de Instituciones y Planes usando los componentes Blade compartidos, tokens, tablas redondeadas, números tabulares y estados tipo píldora. Se conservaron rutas, permisos, consultas, contratos JSON, nombres/IDs, atributos `data-*` y comportamiento AJAX; las cuatro series SUNAT mantienen sus nombres, validación y guardado.
- La matriz de roles presenta contadores por módulo y el estado de guardado; se comprobó alternar y revertir un permiso sin guardar. La tabla secundaria de períodos usa shell compacto y el modal cargó los cuatro bimestres. Personal conserva 10 registros por página; se revisaron los modales de colaborador y capacitaciones, incluido el estado vacío.
- QA Playwright contra `sis_gestion_qa_20261217_ola2`, con cuentas Director y SuperAdmin: Sedes, años, roles, personal, auditoría, Instituciones SaaS y Planes SaaS en Petróleo claro, Grafito oscuro, Esmeralda oscuro y Terracota claro, tanto escritorio como móvil. Escritorio: 1440×900 CSS; móvil: 390×843.75 CSS (≈390×844), limitado por el `devicePixelRatio=0.8` del runner. Las tablas principales mostraron 10 filas por página; filtros de auditoría sin solapamiento; desbordamiento horizontal documentado en 0 tras estabilizar cada vista/modal. El contraste mínimo medido entre variantes de badge fue 5.76:1.
- Se abrieron el modal de edición de sede (las cuatro series SUNAT), el detalle de períodos, la matriz de roles, los modales de personal/capacitaciones, el detalle de auditoría y la edición de suscripción SaaS; no se guardaron cambios. La ruta de Auditoría devuelve `403` al Director QA porque su rol no tiene `institucional.auditoria.ver`; se mantuvo RBAC intacto y se verificó la interfaz con SuperAdmin. Durante el QA se corrigió en `audit.js` la detección del modo global y el alcance de `escapeHtml`; el endpoint de detalle respondió `200` y su modal quedó operativo.
- En la verificación final de navegador: 0 errores/advertencias de consola, 0 peticiones a orígenes externos, 0 fallos HTTP inesperados y CSP con `script-src-attr 'none'` en las vistas verificadas. La respuesta `403` de Auditoría para Director es la restricción RBAC esperada descrita arriba.
- Verificación SQLite `:memory:`: `artisan test --compact` — **115 tests / 1.888 aserciones**; `artisan view:cache`, `node --check` en los 6 JS modificados y `git diff --check` pasaron. No se modificaron archivos PHP de aplicación; la compilación de Blade pasó. `.env` conserva SHA-256 `CBBE585018B8AE143BE63B636612DB6FFC1DBE0F5D085CA295422B5846F9D837`; servidor temporal detenido y puerto 8022 cerrado. No se ejecutó `db:seed` ni se tocó `sis_institucional`.

## Ola UI-4 — Módulo Académico y Matrículas (completada, 23-12-2026)

- Se rediseñaron Estudiantes, Matrículas, Secciones, Estructura EBR, Currículo/Cuadro de horas y asignaciones docentes, Criterios, Calificaciones y Asistencias con los componentes compartidos, tokens activos, shells de tablas redondeados, densidad compacta de cinco filas, badges píldora y números tabulares. Se conservaron formularios, campos sensibles y vínculos de apoderados; no se alteraron rutas, permisos, contratos JSON ni hooks funcionales.
- Se incorporó el conteo agregado de matrículas ocupadas en el listado de secciones y accesos autorizados a Nómina/Acta SIAGIE imprimibles y CSV. Los archivos de plantillas, layout y CSS imprimibles SIAGIE permanecen intactos. No existe vista dedicada de horarios: el cuadro de horas y las asignaciones están en Currículo.
- QA Playwright como Director sobre `sis_gestion_qa_20261217_ola2`: ocho pantallas × cuatro combinaciones (Petróleo claro, Grafito oscuro, Esmeralda oscuro y Terracota claro) × escritorio y móvil (**64 combinaciones**). Escritorio: 1440×900 CSS; móvil: 390×843 CSS (≈390×844, por `devicePixelRatio=0.8` del runner). En todas las vistas cargó el CSS del módulo, tablas estándar/compactas mostraron 10/5 como corresponde y no hubo desbordamiento horizontal estable. Contraste mínimo medido en badges: 5.71:1.
- Se abrieron el modal de Estudiantes, el de movimientos de Matrícula y la grilla de calificaciones; el pase de lista actualizó su resumen en vivo. El alta de matrícula quedó bloqueada correctamente porque QA no tiene estudiantes disponibles, y la interfaz explicó cómo resolverlo. Nómina y Acta imprimibles respondieron `200` con `siagie-print.css` y sin cargar el CSS del módulo; los cuatro CSV probados respondieron `200` como adjuntos `text/csv`.
- Durante el QA: 0 errores/advertencias de consola, 0 respuestas HTTP `4xx/5xx` inesperadas, 0 violaciones CSP y 0 atributos de evento inline; las respuestas incluyeron `script-src-attr 'none'`. La matriz móvil mantuvo su scroll interno y el documento quedó sin overflow horizontal.
- Verificación SQLite `:memory:`: `artisan test --compact` — **115 tests / 1.892 aserciones**; `view:cache`, `php -l` en los PHP modificados, `node --check` en los JS modificados y `git diff --check` pasaron. `.env` conserva SHA-256 `CBBE585018B8AE143BE63B636612DB6FFC1DBE0F5D085CA295422B5846F9D837`; servidor temporal detenido y puerto 50399 cerrado. No se ejecutó `db:seed` ni se tocó `sis_institucional`.

## Ola UI-5 — Tesorería/SUNAT y Social/Comunicación (completada, 23-12-2026)

- Conceptos de cobro, Caja, Movimientos, Agenda, Comunicados, Chat y las vistas dedicadas de Notificaciones usan los componentes compartidos, tokens UI-0, superficies/tablas redondeadas, estados vacíos, números tabulares y badges píldora. Se conservaron rutas, RBAC, PlanFeatureAccess, consultas, contratos JSON, selectores y atributos funcionales; el selector y guardado de afectación IGV mantienen sus opciones existentes.
- En Movimientos se conservaron el listado server-side de Recibos (10 por página), Egresos compactos (5), las acciones de ticket/reenvío/anulación con Nota de Crédito y sus hooks. El ticket fiscal no se modificó: el comprobante existente respondió `200` y mantuvo serie/correlativo, referencia y motivo de Nota de Crédito, desglose fiscal, hash y reglas de impresión.
- El Chat móvil usa una lista vertical de conversaciones sin scroll horizontal. Las burbujas propias/recibidas usan tokens de superficie y acento; badges y burbujas evaluados superaron contraste AA en claro y oscuro.
- QA Playwright como Director contra `sis_gestion_qa_20261217_ola2`: ocho vistas × cuatro combinaciones (Petróleo claro, Grafito oscuro, Esmeralda oscuro y Terracota claro) × escritorio y móvil (**64 combinaciones**). Viewport CSS escritorio 1440×900 y móvil 390×843 (≈390×844, por `devicePixelRatio=0.8`). Conceptos abrió el selector IGV; Recibos/Egresos confirmaron 10/5; el ticket fiscal respondió `200`. Las 64 vistas cargaron su CSS y quedaron sin overflow horizontal.
- Navegador: 0 errores/advertencias de consola, 0 fallos de petición, 0 solicitudes a orígenes externos, 0 respuestas inesperadas `4xx/5xx` y 0 violaciones CSP. La CSP incluyó nonce y `script-src-attr 'none'`; las vistas modificadas no añaden handlers inline ni scripts inline.
- Verificación final SQLite `:memory:`: `artisan test --compact` — **115 tests / 1.892 aserciones**; `view:cache`, `php -l` en las ocho vistas Blade modificadas, `node --check` en los tres JS modificados y `git diff --check` pasaron. `.env` conserva SHA-256 `CBBE585018B8AE143BE63B636612DB6FFC1DBE0F5D085CA295422B5846F9D837`; servidor QA detenido y puerto 50413 cerrado. No se ejecutó `db:seed`, no se aplicaron migraciones ni se tocó `sis_institucional`.

## Cierre integral del rediseño UI-0 a UI-5

Las seis olas están completadas: el sistema de diseño y shell común (UI-0), Acceso (UI-1), Dashboard/Analítica/Portal (UI-2), Institucional/Auditoría/SaaS (UI-3), Académico/Matrículas (UI-4) y Tesorería/SUNAT/Social/Comunicación (UI-5). Se mantienen las salvaguardas fiscales, de tenant/RBAC, suscripción, CSP y SQLite documentadas en las secciones de cada ola. La suite final pasa con **115 tests / 1.892 aserciones**; `.env` permanece intacto y no se tocó `sis_institucional`.
