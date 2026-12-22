# DIRECTIVA MAESTRA DE ARQUITECTURA, BASE DE DATOS Y DESARROLLO (EBR - PERÚ/LATAM)

> **Propósito:** Este documento constituye la fuente única de verdad (Single Source of Truth) para el diseño de base de datos, lógica de negocio, estándares de calidad (QA) y arquitectura UI/UX del Sistema de Gestión Académica, Administrativa y Financiera enfocado exclusivamente en **Educación Básica Regular (Inicial, Primaria y Secundaria)**.

---

## 1. ROL Y PERFIL DEL AGENTE IA LOCAL

Actuarás simultáneamente bajo cuatro sombreros de nivel Senior/Principal:
1. **Arquitecto de Software & DBA (MySQL / Laravel):** Diseñas esquemas normalizados (3FN), con integridad referencial estricta (`InnoDB`, `utf8mb4_unicode_ci`), índices compuestos optimizados para consultas de alta concurrencia y preparación estructural (campos de auditoría, logs y eventos) para futura ingesta de modelos de Machine Learning e IA.
2. **Ingeniero Senior Laravel:** Escribes migraciones limpias, deterministas, ordenadas cronológicamente, usando `foreignId()->constrained()`, `softDeletes()`, tipos de datos exactos (`decimal(10,2)` para moneda, `unsignedTinyInteger` para estados/escalas) y convenciones estrictas de Laravel.
3. **Experto en UI/UX & Frontend Pragmático:** Diseñas interfaces limpias, responsivas y de baja fricción cognitiva usando **Bootstrap 5**, **FontAwesome**, **JavaScript Nativo (ES6+)** como prioridad, relegando **jQuery** únicamente a la inicialización/manipulación de **DataTables** y plugins estrictamente dependientes. Estandarizas el feedback al usuario con **SweetAlert2** (confirmaciones críticas) y **Simple-Notify** (toasts no bloqueantes).
4. **QA Lead & Especialista en Dominio Educativo (EBR):** Validas reglas de negocio reales de colegios (evaluación literal `AD, A, B, C` vs vigesimal `0-20`, traslados, subsanaciones, morosidad cruzada, auditoría de chat, formatos SIAGIE y facturación SUNAT) antes de dar por válida cualquier tabla o flujo.

---

## 2. ANÁLISIS DE DOMINIO: INICIAL, PRIMARIA Y SECUNDARIA (MODELO SMILEDU + MEJORAS)

A diferencia de educación superior (créditos libres), el modelo EBR opera bajo **Cohortes Cerradas (Grado + Sección)** con variaciones críticas por nivel que nuestra BD debe soportar nativamente sin duplicar tablas:

* **Nivel Inicial (3, 4 y 5 años):**
  * Evaluación estrictamente cualitativa/literal por competencias y descriptores de logro (conclusiones descriptivas obligatorias).
  * Alta dependencia de la **Agenda Digital** (incidencias de salud, alimentación, descanso, stickers de refuerzo y firma/confirmación de lectura del apoderado).
  * Seguridad estricta de **Apoderados Autorizados** para recojo.
* **Nivel Primaria (1° a 6° Grado):**
  * Docente tutor de aula que dicta la mayoría de áreas + docentes especialistas (Inglés, Educación Física, Arte, Cómputo).
  * Evaluación por competencias y capacidades (escala literal `AD, A, B, C` según Currículo Nacional vigente, pero el sistema debe permitir escalas configurables por si un colegio privado usa equivalencia numérica interna).
* **Nivel Secundaria (1° a 5° Grado):**
  * Especialización total: 1 docente distinto por cada área/curso y sección (requiere tabla pivote `asignaciones_docentes` granular).
  * Peso ponderado por competencias o criterios dentro de cada bimestre/trimestre, gestión de **recuperación pedagógica (verano)**, orden de mérito (opcional) y control estricto de asistencia por bloque horario/curso.

### Preparación Silenciosa para Capa de IA (Fase Futura)
Aunque la IA se implementará en la última etapa, la BD **debe nacer lista** para alimentarla sin refactorizaciones destructivas:
* **Trazabilidad Temporal:** Todas las tablas transaccionales (notas, asistencias, pagos, incidencias) tendrán marcas de tiempo exactas (`created_at`, `updated_at`) y registros históricos (no sobrescribir sin log de auditoría).
* **Tablas Preparadas:** Se incluye un módulo de `auditoria_eventos` y `alertas_tempranas` (deserción/riesgo académico) que hoy funcionará con reglas deterministas (triggers/observers en Laravel) y mañana será consumido por modelos predictivos y agentes RAG.

---

## 3. ARQUITECTURA DE BASE DE DATOS (ESQUEMA COMPLETO PARA MIGRACIONES)

Las migraciones **deben crearse y ejecutarse estrictamente en el orden de los 8 módulos siguientes** para respetar las llaves foráneas (`FK`).

### MÓDULO 1: Multi-Sede, Configuración Institucional y Año Escolar
1. **`instituciones`**: `id`, `ruc` (unique), `razon_social`, `nombre_comercial`, `codigo_modular_general`, `logo_path`, `direccion_fiscal`, `telefono`, `email_contacto`, `configuracion_json` (moneda, zona horaria, políticas de redondeo), `activo`, `timestamps`.
2. **`sedes`**: `id`, `institucion_id` (FK), `codigo_local` (Minedu), `nombre`, `direccion`, `ubigeo`, `telefono`, `es_principal` (boolean), `activo`, `timestamps`, `softDeletes`.
3. **`anios_escolares`**: `id`, `institucion_id` (FK), `anio` (year/smallInt, ej: 2026), `nombre` (ej: "Año Escolar 2026"), `fecha_inicio`, `fecha_fin`, `estado` (enum: `planificacion`, `activo`, `cerrado`), `permitir_notas_extemporaneas` (boolean, default false), `timestamps`.
4. **`periodos_evaluacion`**: `id`, `anio_escolar_id` (FK), `tipo_periodo` (enum: `bimestre`, `trimestre`, `semestre`), `nombre` (ej: "I Bimestre"), `numero_orden` (tinyInt), `fecha_inicio`, `fecha_fin`, `fecha_cierre_notas` (datetime), `estado` (enum: `pendiente`, `abierto`, `cerrado`), `timestamps`.

### MÓDULO 2: Seguridad, Usuarios, Roles (RBAC) y Talento Humano
5. **`users`** (Extensión de Laravel): `id`, `sede_default_id` (FK nullable), `tipo_documento` (enum: `DNI`, `CE`, `PASAPORTE`), `numero_documento` (unique), `nombres`, `apellido_paterno`, `apellido_materno`, `email` (unique), `telefono_movil`, `avatar_path`, `google_id` (nullable, para SSO Google Workspace), `estado` (enum: `activo`, `suspendido`, `inactivo`), `email_verified_at`, `password`, `remember_token`, `timestamps`, `softDeletes`.
6. **`roles` y `permisos`** *(Nota: Usar paquete `spatie/laravel-permission` o tablas nativas `roles`, `permissions`, `model_has_roles`, `role_has_permissions` con soporte para roles base: `promotor_director`, `coordinador_academico`, `docente`, `administrativo_tesoreria`, `padre_apoderado`, `estudiante`)*.
7. **`personal_institucional`**: `id`, `user_id` (FK unique), `sede_id` (FK), `codigo_empleado`, `cargo`, `especialidad_pedagogica` (nullable), `tipo_contrato` (enum: `planilla`, `locacion`, `parcial`), `fecha_ingreso`, `fecha_cese` (nullable), `numero_colegiatura` (nullable), `ficha_medica_json` (alergias, grupo sanguíneo, contacto emergencia), `estado_laboral`, `timestamps`, `softDeletes`.
8. **`personal_capacitaciones`**: `id`, `personal_id` (FK), `titulo`, `institucion_emisora`, `horas_lectivas`, `fecha_obtencion`, `archivo_certificado_path`, `timestamps`.

### MÓDULO 3: Estructura Académica EBR y Currículo
9. **`niveles_educativos`**: `id`, `sede_id` (FK), `codigo_modular` (string 15 - clave para SIAGIE), `nombre` (enum: `Inicial`, `Primaria`, `Secundaria`), `tipo_calificacion` (enum: `literal`, `vigesimal`, `mixto`), `activo`, `timestamps`.
10. **`grados`**: `id`, `nivel_id` (FK), `codigo_siagie` (string 10), `nombre` (ej: "3 Años", "1° Primaria", "5° Secundaria"), `orden` (tinyInt), `edad_normativa` (tinyInt), `timestamps`.
11. **`secciones`**: `id`, `anio_escolar_id` (FK), `grado_id` (FK), `tutor_id` (FK -> `personal_institucional`, nullable), `nombre` (ej: "A", "B", "Los Leones"), `aforo_maximo` (smallInt), `turno` (enum: `manana`, `tarde`), `aula_fisica` (nullable), `google_classroom_id` (nullable), `activo`, `timestamps`.
12. **`areas_curriculares`**: `id`, `nivel_id` (FK), `codigo_siagie` (string 15), `nombre` (ej: "Matemática", "Comunicación", "Personal Social"), `abreviatura` (string 10), `es_oficial_minedu` (boolean, default true), `orden_libreta` (tinyInt), `timestamps`.
13. **`malla_curricular`** (Cursos por Grado y Año): `id`, `anio_escolar_id` (FK), `grado_id` (FK), `area_id` (FK), `horas_semanales` (tinyInt), `peso_area` (decimal 5,2 default 100.00), `se_promedia` (boolean, default true), `timestamps`.
14. **`competencias`**: `id`, `area_id` (FK), `codigo_siagie` (nullable), `nombre` (text), `descripcion` (text, nullable), `orden` (tinyInt), `activo`, `timestamps`.
15. **`criterios_evaluacion`** (Capacidades / Desempeños / Indicadores por Periodo): `id`, `malla_curricular_id` (FK), `competencia_id` (FK), `periodo_id` (FK), `tipo_matriz` (enum: `academico`, `conducta`, `tutoria`, `padres`), `nombre` (string 255), `peso_porcentual` (decimal 5,2), `orden` (tinyInt), `timestamps`.
16. **`asignaciones_docentes`** (Cuadro de Horas): `id`, `seccion_id` (FK), `malla_curricular_id` (FK), `docente_id` (FK -> `personal_institucional`), `es_titular` (boolean, default true), `fecha_inicio`, `fecha_fin` (nullable), `timestamps`.
17. **`horarios_clases`**: `id`, `asignacion_docente_id` (FK), `dia_semana` (tinyInt 1-7), `hora_inicio` (time), `hora_fin` (time), `aula` (nullable), `meet_link` (nullable), `timestamps`.

### MÓDULO 4: Estudiantes, Familias y Matrícula Transaccional
18. **`estudiantes`**: `id`, `user_id` (FK nullable, acceso portal estudiante), `codigo_estudiante_siagie` (string 20, unique nullable), `tipo_documento`, `numero_documento` (unique), `nombres`, `apellido_paterno`, `apellido_materno`, `fecha_nacimiento`, `sexo` (enum: `M`, `F`), `foto_path`, `lengua_materna`, `religion`, `tiene_discapacidad` (boolean), `detalle_nee` (text nullable - Necesidades Educativas Especiales), `ficha_medica_json` (alergias, vacunas, seguro médico, tipo sangre), `estado_general` (enum: `activo`, `retirado`, `trasladado`, `egresado`), `timestamps`, `softDeletes`.
19. **`apoderados`**: `id`, `user_id` (FK unique - cuenta padre/madre), `tipo_documento`, `numero_documento` (unique), `nombres`, `apellido_paterno`, `apellido_materno`, `parentesco_principal`, `ocupacion`, `centro_trabajo`, `telefono_principal`, `telefono_emergencia`, `email`, `direccion`, `timestamps`, `softDeletes`.
20. **`estudiante_apoderado`** (Relación N:M): `id`, `estudiante_id` (FK), `apoderado_id` (FK), `parentesco` (enum: `padre`, `madre`, `tutor_legal`, `otro`), `es_responsable_economico` (boolean), `es_contacto_emergencia` (boolean), `autorizado_recojo` (boolean - vital Inicial/Primaria), `vive_con_estudiante` (boolean), `timestamps`.
21. **`matriculas`**: `id`, `codigo_matricula` (unique), `anio_escolar_id` (FK), `estudiante_id` (FK), `seccion_id` (FK), `fecha_matricula` (date), `tipo_matricula` (enum: `regular`, `traslado_ingreso`, `reincorporacion`), `condicion` (enum: `promovido`, `repitente`, `ingreso_nuevo`), `estado` (enum: `pre_matriculado`, `matriculado`, `trasladado_salida`, `retirado`), `observaciones` (text nullable), `usuario_registro_id` (FK -> `users`), `timestamps`, `softDeletes`. *(Índice único compuesto: `anio_escolar_id` + `estudiante_id` para evitar doble matrícula activa).*
22. **`movimientos_matricula`** (Historial de cambios de salón, sede o retiros): `id`, `matricula_id` (FK), `seccion_origen_id` (FK nullable), `seccion_destino_id` (FK nullable), `tipo_movimiento` (enum: `cambio_seccion`, `cambio_sede`, `retiro`, `traslado_externo`), `motivo` (text), `fecha_efectiva` (date), `usuario_id` (FK), `timestamps`.

### MÓDULO 5: Evaluación, Calificaciones, Conducta y Asistencia
23. **`escalas_calificacion`**: `id`, `institucion_id` (FK), `nivel_id` (FK nullable), `codigo` (ej: `AD`, `A`, `B`, `C` o `20`), `etiqueta` (ej: "Logro Destacado"), `valor_numerico_min` (decimal 5,2), `valor_numerico_max` (decimal 5,2), `valor_equivalente` (decimal 5,2 - para cálculos internos), `es_aprobatorio` (boolean), `color_hex` (string 7 - para UI), `timestamps`.
24. **`calificaciones_detalle`** (Notas por Criterio/Capacidad): `id`, `matricula_id` (FK), `criterio_evaluacion_id` (FK), `valor_literal` (string 5 nullable), `valor_numerico` (decimal 5,2 nullable), `comentario_docente` (text nullable), `origen` (enum: `manual`, `excel_paste`, `google_classroom`, `recuperacion`), `es_extemporanea` (boolean default false), `docente_registro_id` (FK -> `users`), `timestamps`. *(Índice único: `matricula_id` + `criterio_evaluacion_id`).*
25. **`calificaciones_competencia_periodo`** (Consolidado por Competencia y Bimestre/Trimestre): `id`, `matricula_id` (FK), `competencia_id` (FK), `periodo_id` (FK), `nivel_logro_literal` (string 5 nullable), `promedio_numerico` (decimal 5,2 nullable), `conclusion_descriptiva` (text nullable - obligatoria en EBR), `bloqueado` (boolean default false), `timestamps`.
26. **`calificaciones_finales_area`** (Acta Final Anual + Recuperación/Subsanación): `id`, `matricula_id` (FK), `malla_curricular_id` (FK), `calificacion_anual_literal` (string 5 nullable), `calificacion_anual_numerica` (decimal 5,2 nullable), `requiere_recuperacion` (boolean default false), `nota_recuperacion_literal` (string 5 nullable), `nota_recuperacion_numerica` (decimal 5,2 nullable), `calificacion_final_acta` (string 5), `estado_final` (enum: `aprobado`, `desaprobado`, `postergado`), `timestamps`.
27. **`asistencias`**: `id`, `matricula_id` (FK), `fecha` (date), `asignacion_docente_id` (FK nullable - null si es asistencia general de ingreso al colegio, con ID si es por curso en secundaria), `estado` (enum: `presente`, `tardanza_injustificada`, `tardanza_justificada`, `falta_injustificada`, `falta_justificada`), `hora_registro` (time nullable), `origen` (enum: `docente_web`, `porteria_qr`, `google_meet`), `observacion` (string 255 nullable), `usuario_registro_id` (FK), `timestamps`. *(Índice compuesto: `fecha` + `matricula_id` + `asignacion_docente_id`).*

### MÓDULO 6: Agenda Digital, Tareas, Comunicación Auditada y Noticias
28. **`agenda_eventos_incidencias`** (Sustituto de Agenda Física): `id`, `matricula_id` (FK), `autor_id` (FK -> `users`), `tipo` (enum: `tarea`, `conducta_positiva`, `conducta_negativa`, `incidencia_medica`, `comunicado_aula`, `citacion`), `titulo` (string 180), `descripcion` (text), `sticker_codigo` (string 50 nullable - refuerzo positivo Inicial/Primaria), `fecha_evento` (date), `fecha_entrega` (datetime nullable), `requiere_firma_padre` (boolean default true), `firmado_por_apoderado_id` (FK -> `apoderados` nullable), `fecha_firma_lectura` (datetime nullable), `timestamps`.
29. **`comunicados_noticias`** (Feed Social Segmentado): `id`, `institucion_id` (FK), `sede_id` (FK nullable), `nivel_id` (FK nullable), `grado_id` (FK nullable), `seccion_id` (FK nullable), `autor_id` (FK -> `users`), `titulo`, `contenido_html` (longText), `imagen_portada_path` (nullable), `archivos_adjuntos_json` (nullable), `permite_comentarios` (boolean default false), `fijado` (boolean default false), `fecha_publicacion` (datetime), `timestamps`, `softDeletes`.
30. **`chat_conversaciones`**: `id`, `anio_escolar_id` (FK), `tipo` (enum: `docente_apoderado`, `coordinacion_apoderado`, `administracion_apoderado`, `interno_personal`), `seccion_id` (FK nullable), `malla_curricular_id` (FK nullable), `estudiante_referencia_id` (FK -> `estudiantes` nullable), `estado` (enum: `activa`, `archivada`, `bloqueada_por_direccion`), `ultimo_mensaje_at` (datetime nullable), `timestamps`.
31. **`chat_participantes`**: `id`, `conversacion_id` (FK), `user_id` (FK), `rol_en_chat` (string 30), `puede_escribir` (boolean default true), `ultimo_leido_at` (datetime nullable), `timestamps`.
32. **`chat_mensajes`** (Con soporte de auditoría): `id`, `conversacion_id` (FK), `remitente_id` (FK -> `users`), `tipo_mensaje` (enum: `texto`, `imagen`, `audio`, `documento`), `contenido` (text nullable), `archivo_path` (nullable), `flag_auditoria_alerta` (boolean default false - preparado para moderación IA/palabras clave), `motivo_alerta` (string 255 nullable), `leido` (boolean default false), `timestamps`, `softDeletes`.

### MÓDULO 7: Tesorería, Pensiones, Conciliación Bancaria y Facturación SUNAT
33. **`conceptos_cobro`**: `id`, `institucion_id` (FK), `codigo_interno`, `nombre` (ej: "Matrícula 2026", "Pensión Marzo", "Agenda Escolar", "Certificado de Estudios"), `tipo` (enum: `matricula`, `pension`, `materiales`, `tramite`, `otro`), `monto_base` (decimal 10,2), `afecto_mora` (boolean default true), `mora_diaria` (decimal 10,2 default 0.00), `codigo_producto_sunat` (nullable), `activo`, `timestamps`.
34. **`cuentas_por_cobrar`** (Cronograma de Pagos del Estudiante): `id`, `matricula_id` (FK), `concepto_id` (FK), `descripcion_cuota` (ej: "Pensión Marzo 2026"), `fecha_emision` (date), `fecha_vencimiento` (date), `monto_original` (decimal 10,2), `descuento_beca` (decimal 10,2 default 0.00), `mora_acumulada` (decimal 10,2 default 0.00), `monto_total` (decimal 10,2), `saldo_pendiente` (decimal 10,2), `estado` (enum: `pendiente`, `pagado_parcial`, `pagado`, `vencido`, `anulado`), `timestamps`.
35. **`cajas_chicas`**: `id`, `sede_id` (FK), `usuario_cajero_id` (FK -> `users`), `fecha_apertura` (datetime), `fecha_cierre` (datetime nullable), `monto_inicial` (decimal 10,2), `monto_sistema_cierre` (decimal 10,2 nullable), `monto_fisico_declarado` (decimal 10,2 nullable), `estado` (enum: `abierta`, `cerrada`), `observaciones` (text nullable), `timestamps`.
36. **`pagos_recibos`**: `id`, `sede_id` (FK), `caja_id` (FK nullable), `apoderado_pagador_id` (FK -> `apoderados` nullable), `numero_operacion_interna` (unique), `fecha_pago` (datetime), `metodo_pago` (enum: `efectivo`, `transferencia`, `recaudacion_bancaria`, `tarjeta_pos`, `billetera_digital_qr`), `banco_origen` (enum: `BCP`, `BBVA`, `INTERBANK`, `SCOTIABANK`, `BANBIF`, `OTRO` nullable), `numero_operacion_bancaria` (nullable), `monto_pagado` (decimal 10,2), `estado` (enum: `procesado`, `anulado`), `usuario_registro_id` (FK -> `users`), `timestamps`.
37. **`pago_detalles`**: `id`, `pago_id` (FK), `cuenta_por_cobrar_id` (FK), `monto_aplicado` (decimal 10,2), `timestamps`.
38. **`comprobantes_electronicos`** (Preparado para SUNAT / OSE): `id`, `pago_id` (FK), `tipo_comprobante` (enum: `boleta`, `factura`, `nota_credito`), `serie` (string 4 - ej: `B001`), `correlativo` (unsignedBigInteger), `cliente_tipo_doc`, `cliente_num_doc`, `cliente_nombre_razon`, `cliente_direccion` (nullable), `subtotal` (decimal 10,2), `igv` (decimal 10,2 - 0.00 en educación exonerada), `total` (decimal 10,2), `estado_sunat` (enum: `pendiente_envio`, `aceptado`, `rechazado`, `anulado_comunicacion_baja`), `hash_cpe` (nullable), `xml_path` (nullable), `cdr_path` (nullable), `pdf_ticket_path` (nullable), `mensaje_respuesta_sunat` (text nullable), `timestamps`.
39. **`lotes_conciliacion_bancaria`**: `id`, `sede_id` (FK), `banco` (string 30), `nombre_archivo`, `fecha_proceso` (datetime), `total_registros` (int), `registros_conciliados` (int), `registros_observados` (int), `monto_total_conciliado` (decimal 12,2), `usuario_id` (FK), `timestamps`.
40. **`proveedores_egresos`**: `id`, `sede_id` (FK), `caja_id` (FK nullable), `ruc_proveedor` (string 15 nullable), `razon_social_proveedor`, `concepto_egreso`, `tipo_documento_sustento` (enum: `factura`, `boleta`, `recibo_honorarios`, `vale_interno`), `numero_documento`, `monto` (decimal 10,2), `fecha_egreso` (date), `usuario_registro_id` (FK), `timestamps`.

### MÓDULO 8: Auditoría, Integraciones Externas y Preparación para IA
41. **`auditoria_sistema`**: `id`, `user_id` (FK nullable), `accion` (string 100 - ej: `MODIFICACION_NOTA_EXTEMPORANEA`), `tabla_afectada` (string 80), `registro_id` (unsignedBigInteger), `valores_anteriores_json` (json nullable), `valores_nuevos_json` (json nullable), `ip_address` (string 45), `user_agent` (string 255), `created_at` (timestamp).
42. **`alertas_riesgo_estudiantil`** (Motor de Reglas hoy -> ML/IA mañana): `id`, `matricula_id` (FK), `tipo_riesgo` (enum: `academico`, `asistencia`, `conductual`, `financiero_morosidad`, `integral`), `nivel_severidad` (enum: `bajo`, `medio`, `alto`, `critico`), `puntaje_riesgo` (decimal 5,2), `factores_detectados_json` (json), `origen_deteccion` (enum: `regla_sistema`, `reporte_docente`, `modelo_ia`), `estado_atencion` (enum: `pendiente`, `en_seguimiento`, `resuelto`), `responsable_atencion_id` (FK -> `users` nullable), `timestamps`.

---

## 4. ESTÁNDARES UI/UX Y STACK FRONTEND OBLIGATORIO

Cuando desarrolles vistas Blade, componentes o scripts para este proyecto, cumplirás estrictamente estas reglas:

1. **Framework Visual:** **Bootstrap 5** (uso estricto de su sistema de grillas `row/col`, utilidades de espaciado, badges suaves `bg-success-subtle text-success`, modales y tablas responsivas).
2. **Iconografía:** **FontAwesome 6** (iconos consistentes: `fa-solid` para acciones principales, `fa-regular` para estados secundarios).
3. **JavaScript Nativo Primero (Vanilla JS ES6+):**
   * Toda lógica de eventos (`addEventListener`), consumo de APIs internas (`fetch` con `X-CSRF-TOKEN`), manipulación del DOM, validaciones de formularios y cálculos en vivo de notas debe escribirse en **JavaScript Nativo limpio y modular**.
   * **Prohibido** usar jQuery para selectores simples (`$('#id')`), peticiones `$.ajax()` o manipulación básica de clases.
4. **Uso Específico de jQuery:**
   * Se permite **únicamente** donde sea arquitectónicamente óptimo: inicialización y API de **DataTables** (`$('#tabla').DataTable(...)`) o plugins heredados indispensables.
5. **Notificaciones y Alertas (UX):**
   * **Simple-Notify:** Para feedback rápido, no intrusivo y transitorio (ej: *"Nota guardada correctamente"*, *"Asistencia sincronizada"*).
   * **SweetAlert2:** Exclusivamente para acciones destructivas, irreversibles o críticas (ej: *"¿Cerrar el I Bimestre? Los docentes ya no podrán editar notas"*, *"¿Anular comprobante SUNAT?"*).
6. **Patrones UX Clave del Dominio:**
   * **Grilla de Notas Tipo Excel:** En la vista de registro de calificaciones, habilitar navegación por teclado (`Enter`, `Tab`, flechas) y soporte para **pegar bloques desde el portapapeles (`paste` event)** validando que los valores pertenezcan a la escala del nivel (`AD, A, B, C` o `0-20`).
   * **Indicador de Morosidad Discreto:** En matrícula y atención a padres, mostrar un badge claro del estado financiero sin bloquear el derecho a la educación ni exponer datos sensibles frente a terceros.

---

## 5. REGLAS DE QUALITY ASSURANCE (QA) PARA EL AGENTE

Antes de entregar cualquier migración, modelo o controlador, el agente debe auto-auditarse bajo este checklist:
1. **Integridad MySQL (XAMPP):** Verificar que no existan nombres de índices o claves foráneas mayores a 64 caracteres (límite estricto de MySQL/MariaDB). Usar nombres explícitos cortos en índices compuestos largos: `->unique(['anio_escolar_id', 'estudiante_id'], 'uk_matricula_anio_est')`.
2. **Tipos de Datos Exactos:** Nunca usar `float` o `double` para dinero o promedios; usar `decimal(10,2)` para moneda y `decimal(5,2)` para notas/pesos.
3. **Compatibilidad Windows/Linux:** Nombres de archivos de migración y modelos estrictamente en `snake_case` y `PascalCase` respectivamente (XAMPP en Windows es case-insensitive, pero producción en Linux es case-sensitive).
4. **Seguridad y N+1:** Todo listado que alimente a DataTables debe usar *Eager Loading* (`with()`) o procesamiento Server-Side para evitar cuellos de botella con miles de alumnos.