<?php

declare(strict_types=1);

namespace App\Services\Institutional;

final class RolePermissionCatalog
{
    /** @return array<string, array{label: string, permissions: array<string, string>}> */
    public static function groups(): array
    {
        return [
            'institucional' => ['label' => 'Institucional', 'permissions' => [
                'institucional.configuracion.ver' => 'Ver configuración',
                'institucional.configuracion.editar' => 'Editar configuración',
                'institucional.sedes.ver' => 'Ver sedes',
                'institucional.sedes.gestionar' => 'Gestionar sedes',
                'institucional.anios.ver' => 'Ver años escolares',
                'institucional.anios.gestionar' => 'Gestionar años y periodos',
                'institucional.roles.gestionar' => 'Gestionar permisos de roles',
                'institucional.auditoria.ver' => 'Consultar auditoría institucional',
            ]],
            'talento_humano' => ['label' => 'Talento humano', 'permissions' => [
                'talento_humano.personal.ver' => 'Ver personal',
                'talento_humano.personal.gestionar' => 'Gestionar personal y cuentas',
                'talento_humano.capacitaciones.gestionar' => 'Gestionar capacitaciones',
            ]],
            'academica' => ['label' => 'Académica', 'permissions' => [
                'academica.estructura.ver' => 'Ver niveles y grados',
                'academica.estructura.gestionar' => 'Gestionar niveles y grados',
                'academica.secciones.gestionar' => 'Gestionar secciones y tutores',
                'academica.curriculo.ver' => 'Ver currículo y cuadro de horas',
                'academica.curriculo.gestionar' => 'Gestionar currículo y asignaciones',
                'academica.matricula.ver' => 'Ver matrículas',
                'academica.matricula.gestionar' => 'Gestionar matrículas',
                'academica.asistencia.gestionar' => 'Gestionar asistencia',
                'academica.evaluacion.ver' => 'Ver evaluaciones',
                'academica.evaluacion.criterios.gestionar' => 'Gestionar criterios y escalas',
                'academica.notas.gestionar' => 'Registrar y editar notas',
                'academica.alertas_riesgo.ver' => 'Ver alertas de riesgo',
                'academica.alertas_riesgo.gestionar' => 'Atender alertas de riesgo',
            ]],
            'administrativa' => ['label' => 'Administrativa', 'permissions' => [
                'administrativa.tesoreria.ver' => 'Ver tesorería',
                'administrativa.tesoreria.gestionar' => 'Gestionar tesorería',
                'administrativa.reportes.ver' => 'Ver reportes',
            ]],
            'social' => ['label' => 'Social', 'permissions' => [
                'social.comunicaciones.ver' => 'Ver comunicaciones',
                'social.comunicaciones.gestionar' => 'Gestionar comunicaciones',
                'social.agenda.ver' => 'Ver agenda digital',
                'social.agenda.gestionar' => 'Gestionar agenda',
                'social.agenda.firmar' => 'Firmar lectura de agenda',
                'social.chat.participar' => 'Participar en conversaciones',
                'social.chat.moderar' => 'Moderar y bloquear conversaciones',
            ]],
            'portal' => ['label' => 'Mi portal', 'permissions' => [
                'portal.notas.ver' => 'Consultar libreta de notas',
                'portal.asistencia.ver' => 'Consultar asistencia',
                'portal.estado_cuenta.ver' => 'Consultar estado de cuenta familiar',
            ]],
        ];
    }

    /** @return array<string, list<string>> */
    public static function defaultsByRole(): array
    {
        return [
            'promotor_director' => self::names(),
            'coordinador_academico' => [
                'institucional.configuracion.ver', 'institucional.sedes.ver', 'institucional.anios.ver',
                'talento_humano.personal.ver',
                'academica.estructura.ver', 'academica.estructura.gestionar', 'academica.secciones.gestionar',
                'academica.curriculo.ver', 'academica.curriculo.gestionar', 'academica.matricula.ver',
                'academica.matricula.gestionar', 'academica.asistencia.gestionar', 'academica.evaluacion.ver',
                'academica.evaluacion.criterios.gestionar', 'academica.notas.gestionar',
                'academica.alertas_riesgo.ver', 'academica.alertas_riesgo.gestionar',
                'administrativa.reportes.ver', 'social.comunicaciones.ver', 'social.comunicaciones.gestionar',
                'social.agenda.ver', 'social.agenda.gestionar', 'social.chat.participar', 'social.chat.moderar',
            ],
            'docente' => [
                'academica.estructura.ver', 'academica.curriculo.ver', 'academica.evaluacion.ver',
                'academica.notas.gestionar', 'academica.asistencia.gestionar',
                'social.comunicaciones.ver', 'social.comunicaciones.gestionar', 'social.agenda.ver',
                'social.agenda.gestionar', 'social.chat.participar',
            ],
            'administrativo_tesoreria' => [
                'administrativa.tesoreria.ver', 'administrativa.tesoreria.gestionar',
                'social.comunicaciones.ver', 'social.chat.participar',
            ],
            'padre_apoderado' => [
                'social.comunicaciones.ver', 'social.agenda.ver', 'social.agenda.firmar', 'social.chat.participar',
                'portal.notas.ver', 'portal.asistencia.ver', 'portal.estado_cuenta.ver',
            ],
            'estudiante' => [
                'social.comunicaciones.ver', 'social.agenda.ver', 'portal.notas.ver', 'portal.asistencia.ver',
            ],
        ];
    }

    /** @return list<string> */
    public static function names(): array
    {
        $names = [];
        foreach (self::groups() as $group) {
            array_push($names, ...array_keys($group['permissions']));
        }

        return $names;
    }
}
