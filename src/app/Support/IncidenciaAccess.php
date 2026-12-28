<?php

namespace App\Support;

use App\Models\Incidencia;
use App\Models\OrdenTrabajo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Fuente única de verdad para permisos por rol en el flujo de Incidencias y OTs:
 * - Supervisor / Admin: control total en todo momento sobre incidencias, OTs y documentos.
 * - Comercial: crea incidencias (vía directa o formal); al ser aceptada por el técnico
 *   puede derivar a campo, revisar el curso, completar el cierre comercial y registrar
 *   el Análisis Post-Incidente. Solo descarga/imprime OTs cuando la incidencia está Cerrada.
 * - Técnico / Especialista: visualiza incidencias aceptadas/disponibles, asignadas o
 *   donde fue convocado; puede tomarlas, completar diagnóstico/campo/cierre técnico
 *   y descargar/imprimir OTs acusadas.
 */
class IncidenciaAccess
{
    private static function normalizedRoles(?User $user): array
    {
        if (!$user || !method_exists($user, 'getRoleNames')) {
            return [];
        }

        return $user->getRoleNames()
            ->map(function ($role) {
                $r = mb_strtolower(trim((string) $role));
                return str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], $r);
            })
            ->values()
            ->all();
    }

    public static function isSupervisorOrAdmin(?User $user): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }

        if ($user->can('administrar')) {
            return true;
        }

        $roles = static::normalizedRoles($user);
        foreach ($roles as $r) {
            if (in_array($r, ['supervisor', 'admin', 'administrador', 'superadmin', 'super_admin'], true)) {
                return true;
            }
        }

        return false;
    }

    public static function isComercial(?User $user): bool
    {
        $user = $user ?? auth()->user();
        if (!$user || static::isSupervisorOrAdmin($user)) {
            return false;
        }

        return in_array('comercial', static::normalizedRoles($user), true);
    }

    public static function isTecnico(?User $user): bool
    {
        $user = $user ?? auth()->user();
        if (!$user || static::isSupervisorOrAdmin($user) || static::isComercial($user)) {
            return false;
        }

        $roles = static::normalizedRoles($user);
        foreach ($roles as $r) {
            if (in_array($r, ['tecnico', 'especialista'], true)) {
                return true;
            }
        }

        return false;
    }

    public static function roleKey(?User $user = null): string
    {
        $user = $user ?? auth()->user();
        if (static::isSupervisorOrAdmin($user)) {
            return 'supervisor';
        }
        if (static::isComercial($user)) {
            return 'comercial';
        }
        if (static::isTecnico($user)) {
            return 'tecnico';
        }
        return 'lectura';
    }

    public static function esTecnicoInvolucrado(?User $user, Incidencia $incidencia): bool
    {
        if (!$user) {
            return false;
        }

        if ((int) $incidencia->tecnico_id === (int) $user->id) {
            return true;
        }

        if ($incidencia->estaConvocado($user)) {
            return true;
        }

        return $incidencia->ordenesTrabajo->contains(fn ($ot) => (int) $ot->especialista_id === (int) $user->id);
    }

    public static function canCrear(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }

        return static::isSupervisorOrAdmin($user) || static::isComercial($user);
    }

    public static function canPedirAsignacion(?User $user, Incidencia $incidencia): bool
    {
        if (!$user) {
            return false;
        }

        if ($incidencia->estado !== 'Pendiente' || !empty($incidencia->tecnico_id)) {
            return false;
        }

        return static::isTecnico($user);
    }

    public static function canTomar(?User $user, Incidencia $incidencia): bool
    {
        if (!$user) {
            return false;
        }

        if (!in_array($incidencia->estado, ['Pendiente', 'Asignada'], true)) {
            return false;
        }

        if (!empty($incidencia->tecnico_id)) {
            return false;
        }

        return static::isSupervisorOrAdmin($user);
    }

    public static function canEditarEntrada(?User $user, ?Incidencia $incidencia = null): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }

        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }

        if ($incidencia === null) {
            return static::canCrear($user);
        }

        if (static::isComercial($user)) {
            return empty($incidencia->tecnico_id)
                && in_array($incidencia->estado, ['Registro_Diferido', 'Pendiente'], true);
        }

        return false;
    }

    public static function canAsignar(?User $user, ?Incidencia $incidencia = null): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }

        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }

        if (static::isComercial($user)) {
            if ($incidencia === null) {
                return true;
            }
            if (in_array($incidencia->estado, ['Cerrada', 'Cancelada', 'En_Progreso', 'En_Espera', 'Resuelta', 'Revisada_Supervisor'], true)) {
                return false;
            }
            return empty($incidencia->tecnico_id) || (int) $incidencia->tecnico_id === (int) $user->id;
        }

        return false;
    }

    public static function canEditarVentanaHoraria(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        return static::isSupervisorOrAdmin($user) || static::isComercial($user);
    }

    public static function canEditarDiagnostico(?User $user, ?Incidencia $incidencia): bool
    {
        $user = $user ?? auth()->user();
        if (!$user || !$incidencia) {
            return false;
        }

        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }

        if (in_array($incidencia->estado, ['Cerrada', 'Cancelada', 'Registro_Diferido'], true)) {
            return false;
        }

        if (static::isComercial($user)) {
            // Comercial solo edita diagnóstico técnico si se la asignó a sí mismo
            return !empty($incidencia->tecnico_id) && (int) $incidencia->tecnico_id === (int) $user->id;
        }

        if (static::isTecnico($user)) {
            return static::esTecnicoInvolucrado($user, $incidencia);
        }

        return false;
    }

    public static function canEditarCampo(?User $user, ?Incidencia $incidencia): bool
    {
        $user = $user ?? auth()->user();
        if (!$user || !$incidencia) {
            return false;
        }

        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }

        if (in_array($incidencia->estado, ['Cerrada', 'Cancelada', 'Registro_Diferido'], true)) {
            return false;
        }

        // Comercial nunca puede editar ni ejecutarse como intervención de campo
        if (static::isTecnico($user)) {
            return static::esTecnicoInvolucrado($user, $incidencia);
        }

        return false;
    }

    public static function canSolicitarCampo(?User $user, ?Incidencia $incidencia): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }
        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }
        if ($incidencia && in_array($incidencia->estado, ['Cerrada', 'Cancelada'], true)) {
            return false;
        }
        if (static::isComercial($user)) {
            // Comercial NO puede asignarse la incidencia a sí mismo como intervención de campo
            if ($incidencia === null) {
                return false;
            }
            if ((int) $incidencia->tecnico_id === (int) $user->id) {
                return false;
            }
            return !empty($incidencia->tecnico_id) && !$incidencia->esAsignadaAComercial();
        }
        if (static::isTecnico($user)) {
            return $incidencia !== null && static::esTecnicoInvolucrado($user, $incidencia);
        }
        return false;
    }

    public static function canEditarDatos(?User $user, ?Incidencia $incidencia): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }

        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }

        if ($incidencia === null) {
            return static::canCrear($user);
        }

        if (static::isComercial($user)) {
            if (in_array($incidencia->estado, ['Cerrada', 'Cancelada'], true)) {
                return false;
            }
            return empty($incidencia->tecnico_id)
                || (int) $incidencia->tecnico_id === (int) $user->id;
        }

        if (static::isTecnico($user)) {
            if (in_array($incidencia->estado, ['Cerrada', 'Cancelada', 'Registro_Diferido'], true)) {
                return false;
            }
            return static::esTecnicoInvolucrado($user, $incidencia);
        }

        return false;
    }

    public static function canEditarCierreTecnico(?User $user, ?Incidencia $incidencia): bool
    {
        $user = $user ?? auth()->user();
        if (!$user || !$incidencia) {
            return false;
        }
        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }
        if (static::isTecnico($user)) {
            return !in_array($incidencia->estado, ['Cerrada', 'Cancelada', 'Registro_Diferido'], true)
                && static::esTecnicoInvolucrado($user, $incidencia);
        }
        return false;
    }

    public static function canEditarCierreComercial(?User $user, ?Incidencia $incidencia): bool
    {
        $user = $user ?? auth()->user();
        if (!$user || !$incidencia) {
            return false;
        }
        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }
        if (static::isComercial($user)) {
            return in_array($incidencia->estado, ['Resuelta', 'Revisada_Supervisor', 'Cerrada'], true);
        }
        return false;
    }

    public static function canEditarCierreSupervisor(?User $user): bool
    {
        return static::isSupervisorOrAdmin($user ?? auth()->user());
    }

    public static function canCambiarEstado(?User $user = null, ?Incidencia $incidencia = null, ?string $nuevoEstado = null): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }

        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }

        if (static::isComercial($user)) {
            if ($incidencia === null) {
                return false;
            }

            if (!$incidencia->fueAceptadaPorTecnico()) {
                return $nuevoEstado === null
                    || in_array($nuevoEstado, ['Registro_Diferido', 'Pendiente', 'Cancelada'], true);
            }

            if ($incidencia->estado === 'Revisada_Supervisor') {
                return $nuevoEstado === null || $nuevoEstado === 'Cerrada';
            }

            return false;
        }

        if (static::isTecnico($user) && $incidencia !== null) {
            if (!static::esTecnicoInvolucrado($user, $incidencia)) {
                return false;
            }

            $estadosPermitidos = ['Asignada', 'En_Diagnostico', 'En_Progreso', 'En_Espera', 'Resuelta'];
            if (!in_array($incidencia->estado, $estadosPermitidos, true)) {
                return false;
            }

            return $nuevoEstado === null || in_array($nuevoEstado, $estadosPermitidos, true);
        }

        return false;
    }

    public static function canValidarCierre(?User $user, Incidencia $incidencia): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }

        if (static::isSupervisorOrAdmin($user)) {
            return in_array($incidencia->estado, ['Resuelta', 'Revisada_Supervisor'], true);
        }

        if (static::isComercial($user)) {
            return $incidencia->estado === 'Revisada_Supervisor';
        }

        return false;
    }

    public static function canAgregarAnalisisPostIncidente(?User $user, Incidencia $incidencia): bool
    {
        $user = $user ?? auth()->user();
        if (!$user || $incidencia->estado !== 'Cerrada') {
            return false;
        }

        if (static::isSupervisorOrAdmin($user) || static::isComercial($user)) {
            return true;
        }

        if (static::isTecnico($user)) {
            return static::esTecnicoInvolucrado($user, $incidencia);
        }

        return false;
    }

    public static function canGestionarDocumentos(?User $user, Incidencia $incidencia): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }

        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }

        if (static::isTecnico($user)) {
            if (in_array($incidencia->estado, ['Cerrada', 'Cancelada'], true)) {
                return false;
            }
            return static::esTecnicoInvolucrado($user, $incidencia);
        }

        if (static::isComercial($user)) {
            if (in_array($incidencia->estado, ['Cerrada', 'Cancelada'], true)) {
                return false;
            }
            return empty($incidencia->tecnico_id) || (int) $incidencia->tecnico_id === (int) $user->id;
        }

        return false;
    }

    public static function canDescargarOImprimirOt(?User $user, OrdenTrabajo $ot): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }

        if (static::isSupervisorOrAdmin($user)) {
            return true;
        }

        $incidencia = $ot->incidencia;

        if (static::isComercial($user)) {
            return $incidencia?->estado === 'Cerrada';
        }

        if (static::isTecnico($user)) {
            return $ot->estaAcusada();
        }

        return false;
    }

    public static function motivoBloqueoDescargaOt(?User $user, OrdenTrabajo $ot): ?string
    {
        $user = $user ?? auth()->user();
        if (static::canDescargarOImprimirOt($user, $ot)) {
            return null;
        }

        if (static::isComercial($user)) {
            return 'Como Comercial, solo puedes descargar o imprimir los documentos cuando la incidencia esté Cerrada.';
        }

        if (static::isTecnico($user)) {
            return 'La Orden de Trabajo debe ser acusada por el especialista o departamento antes de descargarla o imprimirla.';
        }

        return 'No tienes permisos para descargar o imprimir esta Orden de Trabajo.';
    }

    public static function scopeQueryForUser(Builder $query, ?User $user): Builder
    {
        $user = $user ?? auth()->user();
        if (!$user || static::isSupervisorOrAdmin($user) || static::isComercial($user)) {
            return $query;
        }

        if (static::isTecnico($user)) {
            $uid = (int) $user->id;
            return $query
                ->where('estado', '!=', 'Registro_Diferido')
                ->where(function (Builder $q) use ($uid) {
                    $q->whereNull('tecnico_id')
                        ->orWhere('tecnico_id', $uid)
                        ->orWhereJsonContains('tecnicos_convocados', $uid)
                        ->orWhereJsonContains('tecnicos_convocados', (string) $uid)
                        ->orWhereHas('ordenesTrabajo', fn (Builder $ot) => $ot->where('especialista_id', $uid));
                });
        }

        return $query;
    }
}
