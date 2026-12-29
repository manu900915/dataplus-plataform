<?php

namespace App\Support;

use App\Models\SolicitudServicio;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Fuente única de verdad para permisos por rol en el módulo de Solicitudes:
 * - Supervisor / Admin: acceso total (incluye presupuesto inicial/final y descarga PDF).
 * - Comercial: crea solicitudes, edita Datos Generales de Entrada (NO Presupuesto y diseño),
 *   edita Ficha de Cliente en Distribución (NO el resto), agrega observación sobre la instalación
 *   en Cerrado (nada más en esa ventana) y trabaja todos los campos en Análisis Posterior.
 * - Técnico (jefe de brigada) / Especialista: toma solicitudes No_Asignada, edita Instalación,
 *   edita su sección técnica en Cerrado y aporta su conocimiento en Análisis Posterior.
 * - Presupuesto (inicial y final): SOLO visible para Supervisor / Admin.
 */
class SolicitudAccess
{
    public static function isSupervisorOrAdmin(?User $user = null): bool
    {
        return IncidenciaAccess::isSupervisorOrAdmin($user ?? auth()->user());
    }

    public static function isComercial(?User $user = null): bool
    {
        return IncidenciaAccess::isComercial($user ?? auth()->user());
    }

    public static function isTecnico(?User $user = null): bool
    {
        return IncidenciaAccess::isTecnico($user ?? auth()->user());
    }

    public static function canCrear(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        return static::isSupervisorOrAdmin($user) || static::isComercial($user);
    }

    public static function canVerPresupuesto(?User $user = null): bool
    {
        return static::isSupervisorOrAdmin($user ?? auth()->user());
    }

    public static function canDescargarPresupuestoFinal(?User $user, SolicitudServicio $solicitud): bool
    {
        $user = $user ?? auth()->user();
        return static::isSupervisorOrAdmin($user);
    }

    public static function esTecnicoInvolucrado(?User $user, SolicitudServicio $solicitud): bool
    {
        if (!$user) {
            return false;
        }

        if ((int) $solicitud->tecnico_id === (int) $user->id) {
            return true;
        }

        if ($solicitud->brigada_id) {
            $brigada = $solicitud->relationLoaded('brigada') ? $solicitud->brigada : $solicitud->brigada()->with('tecnicos')->first();
            if ($brigada) {
                if ((int) $brigada->jefe_id === (int) $user->id) {
                    return true;
                }
                if ($brigada->relationLoaded('tecnicos')
                    ? $brigada->tecnicos->contains('id', $user->id)
                    : $brigada->tecnicos()->where('users.id', $user->id)->exists()
                ) {
                    return true;
                }
            }
        }

        return $solicitud->ordenesTrabajo->contains(fn ($ot) => (int) $ot->especialista_id === (int) $user->id);
    }

    public static function canEditarEntradaGeneral(?User $user, ?SolicitudServicio $solicitud = null): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }
        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }
        if ($solicitud === null) {
            return static::canCrear($user);
        }
        if (static::isComercial($user)) {
            return in_array($solicitud->estado, ['Entrada', 'Pendiente_Aprobacion'], true);
        }
        return false;
    }

    public static function canEditarPresupuestoDiseno(?User $user, ?SolicitudServicio $solicitud = null): bool
    {
        return static::isSupervisorOrAdmin($user ?? auth()->user());
    }

    public static function canEditarDistribucionGeneral(?User $user, ?SolicitudServicio $solicitud = null): bool
    {
        return static::isSupervisorOrAdmin($user ?? auth()->user());
    }

    public static function canEditarFichaCliente(?User $user, ?SolicitudServicio $solicitud = null): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }
        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }
        if (static::isComercial($user) && $solicitud !== null) {
            return !in_array($solicitud->estado, ['No_Aprobada', 'Rechazada', 'Cerrada', 'Analisis_Posterior'], true);
        }
        return false;
    }

    public static function canTomarSolicitud(?User $user, SolicitudServicio $solicitud): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }
        if ($solicitud->estado !== 'No_Asignada' && !($solicitud->estado === 'Aprobada' && empty($solicitud->brigada_id) && empty($solicitud->tecnico_id))) {
            return false;
        }
        return static::isTecnico($user) || static::isSupervisorOrAdmin($user);
    }

    public static function canEditarInstalacion(?User $user, ?SolicitudServicio $solicitud): bool
    {
        $user = $user ?? auth()->user();
        if (!$user || !$solicitud) {
            return false;
        }
        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }
        if (in_array($solicitud->estado, ['Entrada', 'Aprobada', 'No_Aprobada', 'No_Asignada', 'Cerrada', 'Analisis_Posterior'], true)) {
            return false;
        }
        if (static::isTecnico($user)) {
            return static::esTecnicoInvolucrado($user, $solicitud);
        }
        return false;
    }

    public static function canEditarCierreTecnico(?User $user, ?SolicitudServicio $solicitud): bool
    {
        $user = $user ?? auth()->user();
        if (!$user || !$solicitud) {
            return false;
        }
        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }
        if (static::isTecnico($user)) {
            return in_array($solicitud->estado, ['Asignada', 'Instalacion', 'Cerrada'], true)
                && static::esTecnicoInvolucrado($user, $solicitud);
        }
        return false;
    }

    public static function canEditarCierreComercial(?User $user, ?SolicitudServicio $solicitud): bool
    {
        $user = $user ?? auth()->user();
        if (!$user || !$solicitud) {
            return false;
        }
        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }
        if (static::isComercial($user)) {
            return in_array($solicitud->estado, ['Instalacion', 'Cerrada'], true);
        }
        return false;
    }

    public static function canEditarCierreSupervisor(?User $user = null): bool
    {
        return static::isSupervisorOrAdmin($user ?? auth()->user());
    }

    public static function canEditarAnalisisPosterior(?User $user, ?SolicitudServicio $solicitud): bool
    {
        $user = $user ?? auth()->user();
        if (!$user || !$solicitud) {
            return false;
        }
        if (!in_array($solicitud->estado, ['Cerrada', 'Analisis_Posterior'], true)) {
            return false;
        }
        if (static::isSupervisorOrAdmin($user) || static::isComercial($user)) {
            return true;
        }
        if (static::isTecnico($user)) {
            return static::esTecnicoInvolucrado($user, $solicitud);
        }
        return false;
    }

    public static function scopeQueryForUser(Builder $query, ?User $user = null): Builder
    {
        $user = $user ?? auth()->user();
        if (!$user || static::isSupervisorOrAdmin($user) || static::isComercial($user)) {
            return $query;
        }

        if (static::isTecnico($user)) {
            $uid = (int) $user->id;
            return $query->where(function (Builder $q) use ($uid) {
                $q->where('estado', 'No_Asignada')
                    ->orWhere('tecnico_id', $uid)
                    ->orWhereHas('brigada', function (Builder $b) use ($uid) {
                        $b->where('jefe_id', $uid)
                            ->orWhereHas('tecnicos', fn (Builder $t) => $t->where('users.id', $uid));
                    })
                    ->orWhereHas('ordenesTrabajo', fn (Builder $ot) => $ot->where('especialista_id', $uid));
            });
        }

        return $query;
    }
}
