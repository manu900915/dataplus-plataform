<?php

namespace App\Filament\Resources\IncidenciaResource\Pages;

use App\Filament\Resources\IncidenciaResource;
use App\Models\OrdenTrabajo;
use App\Models\User;
use App\Services\IncidenciaNotificationService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateIncidencia extends CreateRecord
{
    protected static string $resource = IncidenciaResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $canal = $data['canal_entrada'] ?? 'formal';
        $data['estado'] = $canal === 'via_directa_dueno' ? 'Registro_Diferido' : 'Pendiente';

        if (empty(trim((string) ($data['ventana_horaria'] ?? '')))) {
            $data['ventana_horaria'] = '09:00';
        }

        if ($canal === 'via_directa_dueno') {
            $data['fecha_via_directa'] = $data['fecha_via_directa'] ?? now();
            $data['limite_formalizacion_at'] = $data['limite_formalizacion_at'] ?? now()->addHours(24);
            $data['notificado_por_id'] = auth()->id();
            $data['notificado_por_nombre'] = $data['notificado_por_nombre'] ?? (auth()->user()?->name ?? 'Comercial');
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->record;
        if (!$record) {
            return;
        }

        // Notificar técnico principal si fue asignado al crear
        if (!empty($record->tecnico_id)) {
            $tecnico = User::find($record->tecnico_id);
            if ($tecnico) {
                IncidenciaNotificationService::notificarIncidenciaAsignada($record, $tecnico, auth()->user());
            }
        }

        // Si ya completaron Asignación al crear, emitir OT automáticamente
        if ($record->tieneAsignacionCompleta()) {
            $tipoOt = $record->requiere_visita_campo ? 'campo' : 'diagnostico';
            $depto = $record->requiere_visita_campo ? 'Operacion_Instalaciones' : 'Soporte_ID';

            $ot = OrdenTrabajo::create([
                'incidencia_id'        => $record->id,
                'tipo_ot'              => $record->es_retroactiva ? 'retroactiva' : $tipoOt,
                'departamento_destino' => $depto,
                'especialista_id'      => $record->tecnico_id,
                'brigada_id'           => $record->brigada_id,
                'alcance'              => $record->propuesta_solucion ?: $record->diagnostico,
                'sla_objetivo_at'      => $record->fecha_limite,
                'ventana_horaria'      => $record->ventana_horaria,
                'contacto_sitio'       => $record->contacto_local,
                'telefono_sitio'       => $record->telefono_local,
                'es_retroactiva'       => (bool) $record->es_retroactiva,
            ]);

            $record->update([
                'estado' => $record->requiere_visita_campo ? 'En_Progreso' : 'En_Diagnostico',
                'departamento_asignado' => $depto,
            ]);

            $record->registrarDocumento(
                2,
                'ot',
                "Orden de Trabajo {$ot->numero_ot}",
                $tipoOt === 'diagnostico'
                    ? 'Activada automáticamente desde Asignación (Acción remota).'
                    : 'Activada automáticamente desde Asignación para Intervención en Campo.',
                null,
                true
            );

            IncidenciaNotificationService::notificarOtEmitida($ot, auth()->user());

            Notification::make()
                ->title("OT {$ot->numero_ot} generada automáticamente")
                ->body('La incidencia avanzó según los datos completados en Asignación.')
                ->info()
                ->send();
        }
    }
}