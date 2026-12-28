<?php

namespace App\Support;

use App\Models\Incidencia;
use App\Models\OrdenTrabajo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Fuente única de verdad para permisos por rol en el flujo de Incidencias y OTs:
 * - Supervisor / Admin: control total en todo momento sobre incidencias, OTs y documentos.
 * - Comercial: crea incidencias (vía directa o triaje); al ser aceptada por el técnico
 *   solo puede revisar el curso hasta validar el cierre y registrar el Análisis Post-Incidente.
 *   Solo puede descargar/imprimir OTs y documentos cuando la incidencia está Cerrada.
 * - Técnico / Especialista: visualiza incidencias aceptadas/disponibles o asignadas a él,
 *   puede tomarlas o recibir asignación, las culmina, completa documentos y descarga/imprime OTs acusadas.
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

    public static function canCrear(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }

        return static::isSupervisorOrAdmin($user) || static::isComercial($user);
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

        return static::isTecnico($user) || static::isSupervisorOrAdmin($user);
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
            return $incidencia === null || !$incidencia->fueAceptadaPorTecnico();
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

        // Creación de nuevo registro
        if ($incidencia === null) {
            return static::canCrear($user);
        }

        if (static::isComercial($user)) {
            // Comercial solo edita antes de que la incidencia sea aceptada por el técnico
            return !$incidencia->fueAceptadaPorTecnico();
        }

        if (static::isTecnico($user)) {
            if (in_array($incidencia->estado, ['Cerrada', 'Cancelada', 'Registro_Diferido'], true)) {
                return false;
            }
            return (int) $incidencia->tecnico_id === (int) $user->id
                || $incidencia->ordenesTrabajo->contains(fn ($ot) => (int) $ot->especialista_id === (int) $user->id);
        }

        return false;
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
                return false; // En general no tiene control libre del Kanban
            }

            // Antes de ser aceptada: puede formalizar vía directa o cancelar
            if (!$incidencia->fueAceptadaPorTecnico()) {
                return $nuevoEstado === null
                    || in_array($nuevoEstado, ['Registro_Diferido', 'Pendiente', 'Cancelada'], true);
            }

            // Una vez revisada por el supervisor: solo puede validar cierre → Cerrada
            if ($incidencia->estado === 'Revisada_Supervisor') {
                return $nuevoEstado === null || $nuevoEstado === 'Cerrada';
            }

            return false;
        }

        if (static::isTecnico($user) && $incidencia !== null) {
            $esSuya = (int) $incidencia->tecnico_id === (int) $user->id
                || $incidencia->ordenesTrabajo->contains(fn ($ot) => (int) $ot->especialista_id === (int) $user->id);

            if (!$esSuya) {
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

        return static::isSupervisorOrAdmin($user) || static::isComercial($user);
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
            return (int) $incidencia->tecnico_id === (int) $user->id
                || $incidencia->ordenesTrabajo->contains(fn ($ot) => (int) $ot->especialista_id === (int) $user->id);
        }

        if (static::isComercial($user)) {
            return !$incidencia->fueAceptadaPorTecnico();
        }

        return false;
    }

    /**
     * Regla exacta de descarga e impresión de Orden de Trabajo (PDF / Imprimir):
     * - Supervisor / Admin: siempre habilitado (control total).
     * - Comercial: solo cuando la incidencia está Cerrada.
     * - Técnico / Especialista: solo cuando la OT ha sido acusada.
     */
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

    /**
     * Filtra las incidencias visibles según el rol:
     * - Supervisor / Admin y Comercial: ven todas las incidencias.
     * - Técnico / Especialista: solo ven incidencias aceptadas/formalizadas (no Registro_Diferido)
     *   que estén sin asignar (disponibles para tomar) o asignadas a ellos.
     */
    public static function scopeQueryForUser(Builder $query, ?User $user): Builder
    {
        $user = $user ?? auth()->user();
        if (!$user || static::isSupervisorOrAdmin($user) || static::isComercial($user)) {
            return $query;
        }

        if (static::isTecnico($user)) {
            return $query
                ->where('estado', '!=', 'Registro_Diferido')
                ->where(function (Builder $q) use ($user) {
                    $q->whereNull('tecnico_id')
                        ->orWhere('tecnico_id', $user->id)
                        ->orWhereHas('ordenesTrabajo', fn (Builder $ot) => $ot->where('especialista_id', $user->id));
                });
        }

        return $query;
    }
}
