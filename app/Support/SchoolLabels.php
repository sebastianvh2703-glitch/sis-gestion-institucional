<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

final class SchoolLabels
{
    public static function value(?string $value): string
    {
        if ($value === null || $value === '') {
            return 'Sin dato';
        }

        return match ($value) {
            'pre_matriculado' => 'Pre-matrícula',
            'matriculado' => 'Matriculado',
            'trasladado_salida' => 'Traslado externo',
            'pagado_parcial' => 'Pago parcial',
            'pendiente_envio' => 'Pendiente de envío',
            'anulado_comunicacion_baja' => 'Baja comunicada',
            'anulado' => 'Anulado',
            'en_seguimiento' => 'En seguimiento',
            'financiero_morosidad' => 'Morosidad',
            'regla_sistema' => 'Regla del sistema',
            'reporte_docente' => 'Reporte docente',
            'modelo_ia' => 'Análisis automatizado',
            'trial' => 'Prueba',
            'mensual' => 'Mensual',
            'anual' => 'Anual',
            'academico' => 'Académico',
            'bimestre' => 'Bimestre',
            'trimestre' => 'Trimestre',
            'semestre' => 'Semestre',
            'abierta' => 'Abierta',
            'cerrada' => 'Cerrada',
            'cerrado' => 'Cerrado',
            'aceptado' => 'Aceptado',
            'rechazado' => 'Rechazado',
            'presente' => 'Presente',
            'tardanza_justificada' => 'Tardanza justificada',
            'tardanza_injustificada' => 'Tardanza',
            'falta_justificada' => 'Falta justificada',
            'falta_injustificada' => 'Falta injustificada',
            'promovido' => 'Promovido',
            'repitente' => 'Repitente',
            'ingreso_nuevo' => 'Ingreso nuevo',
            'traslado_ingreso' => 'Traslado de ingreso',
            'reincorporacion' => 'Reincorporación',
            'matricula' => 'Matrícula',
            'pension' => 'Pensión',
            'materiales' => 'Materiales',
            'tramite' => 'Trámite',
            'otro' => 'Otro',
            'critico' => 'Crítico',
            'alto' => 'Alto',
            'medio' => 'Medio',
            'bajo' => 'Bajo',
            'pendiente' => 'Pendiente',
            'resuelto' => 'Resuelto',
            'activo' => 'Activo',
            'inactivo' => 'Inactivo',
            'retirado' => 'Retirado',
            'trasladado' => 'Trasladado',
            'egresado' => 'Egresado',
            'vencido' => 'Vencido',
            'pagado' => 'Pagado',
            'anulado' => 'Anulado',
            'literal' => 'Literal',
            'vigesimal' => 'Vigesimal',
            'mixto' => 'Mixto',
            'conducta_positiva' => 'Reconocimiento positivo',
            'conducta_negativa' => 'Conducta por acompañar',
            'incidencia_medica' => 'Incidencia de salud',
            'comunicado_aula' => 'Aviso del aula',
            'administracion_apoderado' => 'Administración y familia',
            'interno_personal' => 'Comunicación interna',
            'docente_apoderado' => 'Docente y familia',
            'coordinacion_apoderado' => 'Coordinación y familia',
            'estrella_dorada' => 'Estrella dorada',
            'corazon_azul' => 'Corazón azul',
            'manos_amigas' => 'Manos amigas',
            'libro_lector' => 'Lectura',
            'gran_esfuerzo' => 'Gran esfuerzo',
            'semilla_verde' => 'Semilla de progreso',
            'recibo_honorarios' => 'Recibo por honorarios',
            'recaudacion_bancaria' => 'Recaudación bancaria',
            'billetera_digital_qr' => 'Billetera digital QR',
            'nota_credito' => 'Nota de crédito',
            'por_vencer' => 'Por vencer',
            'sin_suscripcion' => 'Sin suscripción',
            default => Str::of($value)->replace(['_', '-'], ' ')->ucfirst()->toString(),
        };
    }

    public static function table(string $table): string
    {
        return match ($table) {
            'anios_escolares' => 'Años escolares',
            'periodos_evaluacion' => 'Períodos de evaluación',
            'calificaciones_detalle' => 'Notas por criterio',
            'calificaciones_competencia_periodo' => 'Logros por competencia',
            'cuentas_por_cobrar' => 'Cuotas por cobrar',
            'pagos_recibos' => 'Pagos y recibos',
            'comprobantes_electronicos' => 'Comprobantes electrónicos',
            'chat_conversaciones' => 'Conversaciones institucionales',
            'suscripciones_institucion' => 'Suscripciones institucionales',
            'personal_institucional' => 'Personal institucional',
            'movimientos_matricula' => 'Movimientos de matrícula',
            'alertas_riesgo_estudiantil' => 'Alertas de acompañamiento',
            'agenda_eventos_incidencias' => 'Agenda digital',
            'auditoria_sistema' => 'Auditoría del sistema',
            'instituciones' => 'Instituciones',
            'sedes' => 'Sedes',
            'users' => 'Usuarios',
            'matriculas' => 'Matrículas',
            'estudiantes' => 'Estudiantes',
            'periodos' => 'Períodos',
            'planes_suscripcion' => 'Planes comerciales',
            default => self::value($table),
        };
    }

    public static function action(string $action): string
    {
        return match ($action) {
            'CIERRE_PERIODO', 'CERRAR_PERIODO', 'CIERRE_PERIODO_EVALUACION' => 'Cierre de período',
            'CIERRE_ANIO_ESCOLAR', 'CERRAR_ANIO_ESCOLAR' => 'Cierre del año escolar',
            'NOTA_EXTEMPORANEA', 'REGISTRO_NOTA_EXTEMPORANEA' => 'Registro de nota fuera de fecha',
            'ANULACION_RECIBO', 'ANULAR_RECIBO', 'ANULACION_RECIBO_COMPROBANTE' => 'Anulación de recibo',
            'BLOQUEO_CONVERSACION', 'BLOQUEAR_CONVERSACION', 'BLOQUEO_CONVERSACION_CHAT' => 'Bloqueo de conversación',
            'CAMBIO_PLAN', 'CAMBIO_SUSCRIPCION', 'CAMBIO_SUSCRIPCION_PLAN' => 'Actualización de plan o suscripción',
            'CREACION_INSTITUCION', 'ALTA_INSTITUCION_SAAS' => 'Registro de institución',
            'ACTUALIZACION_PLAN_SAAS' => 'Actualización de plan comercial',
            'CAMBIO_CONTEXTO_SUPERADMIN' => 'Cambio de institución operativa',
            'ANALISIS_RIESGO_EJECUTADO' => 'Escaneo de alertas de acompañamiento',
            'ACTUALIZACION_ALERTA_RIESGO' => 'Actualización de seguimiento de riesgo',
            default => Str::of($action)->lower()->replace('_', ' ')->ucfirst()->toString(),
        };
    }
}
