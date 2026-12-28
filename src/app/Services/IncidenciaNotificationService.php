<?php

namespace App\Services;

use App\Filament\Resources\IncidenciaResource;
use App\Models\Incidencia;
use App\Models\OrdenTrabajo;
use App\Models\User;
use App\Support\IncidenciaAccess;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class IncidenciaNotificationService
{
    private static function getSupervisoresYAdmins(): Collection
    {
        try {
            return User::query()
                ->where('activo', true)
                ->get()
                ->filter(fn (User $u) => IncidenciaAccess::isSupervisorOrAdmin($u))
                ->values();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    private static function mergeRecipients(iterable ...$groups): Collection
    {
        $map = [];
        foreach ($groups as $group) {
            foreach ($group as $user) {
                if ($user instanceof User && $user->id && $user->activo !== false) {
                    $map[$user->id] = $user;
                }
            }
        }
        return collect(array_values($map));
    }

    private static function dispatchDatabase(Collection $recipients, Notification $notification): void
    {
        if ($recipients->isEmpty()) {
            return;
        }

        try {
            $notification->sendToDatabase($recipients);
        } catch (\Throwable $e) {
            Log::warning('No se pudo guardar la notificación de incidencia en BD: ' . $e->getMessage());
        }
    }

    private static function editUrl(Incidencia $incidencia): string
    {
        try {
            return IncidenciaResource::getUrl('edit', ['record' => $incidencia]);
        } catch (\Throwable $e) {
            return url('/admin/incidencias');
        }
    }

    /**
     * Notifica cuando un técnico o especialista TOMA una incidencia disponible.
     */
    public static function notificarIncidenciaTomada(Incidencia $incidencia, User $tecnico): void
    {
        $creador = $incidencia->creador ? [$incidencia->creador] : [];
        $recipients = static::mergeRecipients(
            static::getSupervisoresYAdmins(),
            $creador,
            [$tecnico]
        );

        $notification = Notification::make()
            ->title("Incidencia tomada: {$incidencia->codigo}")
            ->body("{$tecnico->name} tomó la incidencia \"{$incidencia->titulo}\".")
            ->icon('heroicon-o-hand-raised')
            ->info()
            ->actions([
                NotificationAction::make('ver')
                    ->label('Ver incidencia')
                    ->url(static::editUrl($incidencia)),
            ]);

        static::dispatchDatabase($recipients, $notification);
    }

    /**
     * Notifica cuando un técnico o especialista SOLICITA asignación de una incidencia sin asignar.
     */
    public static function notificarSolicitudAsignacion(Incidencia $incidencia, User $tecnico): void
    {
        $creador = $incidencia->creador ? [$incidencia->creador] : [];
        $recipients = static::mergeRecipients(
            static::getSupervisoresYAdmins(),
            $creador
        );

        $notification = Notification::make()
            ->title("Solicitud de asignación: {$incidencia->codigo}")
            ->body("{$tecnico->name} solicitó que se le asigne la incidencia \"{$incidencia->titulo}\".")
            ->icon('heroicon-o-hand-raised')
            ->info()
            ->actions([
                NotificationAction::make('asignar')
                    ->label('Revisar y asignar')
                    ->url(static::editUrl($incidencia) . '?tab=asignacion'),
            ]);

        static::dispatchDatabase($recipients, $notification);
    }

    /**
     * Notifica cuando una incidencia es ASIGNADA a un técnico o especialista.
     */
    public static function notificarIncidenciaAsignada(Incidencia $incidencia, User $tecnico, ?User $asignadoPor = null): void
    {
        $creador = $incidencia->creador ? [$incidencia->creador] : [];
        $recipients = static::mergeRecipients(
            static::getSupervisoresYAdmins(),
            $creador,
            [$tecnico]
        );

        $porTexto = $asignadoPor ? " por {$asignadoPor->name}" : '';

        $notification = Notification::make()
            ->title("Incidencia asignada: {$incidencia->codigo}")
            ->body("Se asignó \"{$incidencia->titulo}\" a {$tecnico->name}{$porTexto}.")
            ->icon('heroicon-o-user-plus')
            ->warning()
            ->actions([
                NotificationAction::make('ver')
                    ->label('Abrir incidencia')
                    ->url(static::editUrl($incidencia)),
            ]);

        static::dispatchDatabase($recipients, $notification);
    }

    /**
     * Notifica cuando se emite una OT hacia un especialista.
     */
    public static function notificarOtEmitida(OrdenTrabajo $ot, ?User $actor = null): void
    {
        $inc = $ot->incidencia;
        if (!$inc) {
            return;
        }

        $especialista = $ot->especialista ? [$ot->especialista] : [];
        $creador = $inc->creador ? [$inc->creador] : [];
        $recipients = static::mergeRecipients(
            static::getSupervisoresYAdmins(),
            $creador,
            $especialista
        );

        $porTexto = $actor ? " por {$actor->name}" : '';

        $notification = Notification::make()
            ->title("Nueva OT emitida: {$ot->numero_ot}")
            ->body("Incidencia {$inc->codigo} · Asignada{$porTexto} a " . ($ot->especialista?->name ?? 'departamento') . '.')
            ->icon('heroicon-o-paper-airplane')
            ->info()
            ->actions([
                NotificationAction::make('ver')
                    ->label('Ver incidencia')
                    ->url(static::editUrl($inc)),
            ]);

        static::dispatchDatabase($recipients, $notification);
    }

    /**
     * Notifica cuando un especialista o departamento acusa recibo de una OT.
     */
    public static function notificarOtAcusada(OrdenTrabajo $ot, ?User $actor = null): void
    {
        $inc = $ot->incidencia;
        if (!$inc) {
            return;
        }

        $creador = $inc->creador ? [$inc->creador] : [];
        $recipients = static::mergeRecipients(
            static::getSupervisoresYAdmins(),
            $creador
        );

        $actorNombre = $actor?->name ?? 'Responsable';

        $notification = Notification::make()
            ->title("OT acusada: {$ot->numero_ot}")
            ->body("{$actorNombre} acusó recibo de la OT del ticket {$inc->codigo}.")
            ->icon('heroicon-o-check-badge')
            ->success()
            ->actions([
                NotificationAction::make('ver')
                    ->label('Ver incidencia')
                    ->url(static::editUrl($inc)),
            ]);

        static::dispatchDatabase($recipients, $notification);
    }
}
