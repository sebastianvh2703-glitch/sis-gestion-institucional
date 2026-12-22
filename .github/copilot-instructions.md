# AulaCore — instrucciones para GitHub Copilot

## Identidad y dominio
- AulaCore es un SaaS multi-tenant para Educación Básica Regular del Perú: Inicial, Primaria y Secundaria.
- Stack actual: Laravel 12, PHP 8.2+, Eloquent, MySQL/MariaDB en XAMPP Windows; las pruebas usan SQLite en memoria.
- Respeta `AGENT_INSTRUCTIONS.md` como referencia de dominio y esquema. Verifica el código antes de asumir que una capacidad existe.

## Arquitectura de cambios
- Mantén controladores delgados: `FormRequest` valida y autoriza; `Policy`/Gate impone rol y tenant; un Service ejecuta la operación de negocio.
- Envuelve cambios de varias filas/tablas en `DB::transaction()`; bloquea filas si hay concurrencia sobre cuotas, caja o correlativos.
- Lee `institucion_id` del usuario/contexto verificado, nunca de un dato de formulario sin autorización. Aísla listados, búsquedas, filtros, relaciones y route model binding.
- `es_superadmin=true` es el bypass administrativo global coherente. No exijas que tenga ficha en `personal_institucional`; conserva tenant/contexto explícito al operar sobre un colegio.
- Para respuestas JSON usa `JsonResource` y el contrato `{success,title,message,data}`; errores de validación Laravel `422` conservan `errors`.
- Registra con `AuditLogger` los cambios críticos y emite mediante `NotificationCenterService` los eventos que deben notificar. No registres montos de deuda ni diagnósticos médicos en payloads push.
- Eager load relaciones usadas por vistas/tablas; usa `SoftDeletes` donde el modelo ya lo aplica y conserva el historial de negocio.

## MySQL y SQLite
- En migraciones de negocio define `InnoDB`, `utf8mb4` y `utf8mb4_unicode_ci`.
- Moneda: `decimal(10,2)`; valores/calificaciones/pesos: `decimal(5,2)`; conciliación agregada puede usar `decimal(12,2)`. Nunca `float`/`double` para dinero.
- Nombra explícitamente índices, uniques y FKs; mantén cada nombre en 64 caracteres o menos. Usa claves compuestas que correspondan a consultas reales.
- Conserva como texto los códigos con posibles ceros iniciales (DNI, SIAGIE, códigos modulares y correlativos cuando aplique).
- Las consultas deben funcionar en MySQL y SQLite `:memory:`. Prefiere Eloquent/Query Builder y SQL portable; usa `CASE WHEN ... THEN ... ELSE ... END` para condicionales. Evita funciones exclusivas de MySQL (`IF`, `FIELD`, `DATE_FORMAT`) y collation/manual casts específicos del motor.
- No edites `.env` ni ejecutes `migrate:fresh` contra la base XAMPP de desarrollo para probar cambios.

## SaaS, planes y suscripción
- Los planes vigentes son `basico`, `pro` y `enterprise`; límites base se guardan en el plan y acuerdos particulares en `suscripciones_institucion.limites_override_json` (`max_sedes`, `max_estudiantes`, `max_almacenamiento_mb`).
- Usa `PlanFeatureAccess` y middleware `plan.feature` para el feature gating. Comunicados se permiten en todos los planes activos; asistencia, tesorería, agenda y chat requieren Pro/Enterprise; alertas de riesgo requieren Enterprise. Marca blanca está en Pro/Enterprise.
- Antes de crear sedes/estudiantes, aplica el límite efectivo del plan más sus overrides y responde `403` con explicación clara al superarlo.
- `SetInstitutionalContext` carga institución, sede, año y suscripción. Una suscripción suspendida o vencida restringe al tenant hacia `/suscripcion/estado` y devuelve `403` en JSON; conserva logout y acceso del SuperAdmin SaaS.

## Frontend
- Usa Blade, Bootstrap 5.3, FontAwesome 6, `public/css/app.css`, las cinco paletas claras (`data-palette`: `indigo`, `emerald`, `ocean`, `amber`, `slate`) y el único modo oscuro `data-bs-theme="dark"`.
- JavaScript nativo ES6+ es la base. Usa `fetch` mediante `public/js/app-core.js` para CSRF, errores, notificaciones y confirmación; organiza scripts por módulo en `public/js/`.
- jQuery está permitido únicamente para inicializar/operar DataTables y sus plugins dependientes. DataTables debe usar idioma español.
- Simple-Notify es para resultados/toasts; SweetAlert2 para confirmaciones críticas. No uses `alert()`, `confirm()` ni `console.log()`.
- Formularios deben reflejar la validación del backend, mostrar errores `422` en `.is-invalid`/`.invalid-feedback`, restaurar botones tras error y limpiar estado al reabrir modales.
- No dejes `href="#"`, handlers vacíos, controles mudos ni stubs. Un control bloqueado por una regla real debe explicar cómo resolverla.
- Escapa Blade por defecto; sanitiza HTML permitido explícitamente. Mantén diseño accesible, responsivo y legible en claro/oscuro.

## Cierre obligatorio de cada cambio
1. Ejecuta `C:\xampp\php\php.exe artisan test`; `phpunit.xml` fuerza SQLite `:memory:` para no tocar MySQL de desarrollo.
2. Verifica sintaxis PHP, vistas Blade y JavaScript afectado; revisa rutas y enlaces/controles sin acción.
3. No afirmes que pasó una verificación que no ejecutaste. Resume archivos, reglas afectadas, pruebas y cualquier límite pendiente.

## Invariantes de endurecimiento v1.1 y handoff
- Sigue `docs/COPILOT_HANDOFF.md` para el mapa real, el runbook de upgrade y el backlog por vertical slices.
- RBAC usa `role_has_permissions` mediante `RolePermissionAccess` y Policies; `RolePermissionCatalog` es la fuente única y `aulacore:sync-rbac` agrega en modo aditivo.
- Usa `PlanFeatureAccess` para planes/cuotas. Conserva el cifrado de `detalle_nee`/`ficha_medica_json` y la `APP_KEY` existente; CSP usa nonce por petición.
- Mantén SQLite `:memory:` y `Model::preventLazyLoading()` en pruebas/local; nunca bloquees globalmente `instituciones` con `lockForUpdate()`.
