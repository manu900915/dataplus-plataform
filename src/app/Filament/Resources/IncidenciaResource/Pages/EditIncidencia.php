<?php

namespace App\Filament\Resources\IncidenciaResource\Pages;

use App\Filament\Resources\IncidenciaResource;
use App\Models\Incidencia;
use App\Models\OrdenTrabajo;
use App\Models\User;
use App\Services\IncidenciaNotificationService;
use App\Support\IncidenciaAccess;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditIncidencia extends EditRecord
{
    protected static string $resource = IncidenciaResource::class;

    protected ?int $previousTecnicoId = null;
    protected array $previousConvocados = [];
    protected bool $previousRequiereCampo = false;
    protected ?string $previousEstado = null;
    protected bool $previousDiagnosticoCompleto = false;
    public bool $continuarDespuesDeGuardar = false;
    public ?string $tabActual = null;

    public function mount(int | string $record): void
    {
        parent::mount($record);
        $slugs = [
            1 => 'entrada',
            2 => 'asignacion',
            3 => 'diagnostico',
            4 => 'campo',
            5 => 'cierre',
            6 => 'post-incidente',
        ];
        $tabIdx = IncidenciaResource::resolverTabInicial($this->record, request()->query('tab'));
        $this->tabActual = $slugs[$tabIdx] ?? 'entrada';
    }

    protected function valorActualCampo(string $campo): mixed
    {
        $d = is_array($this->data) ? $this->data : [];
        if (array_key_exists($campo, $d)) {
            return $d[$campo];
        }

        return $this->record?->{$campo};
    }

    protected function tieneArchivosCargados(mixed $valor): bool
    {
        if (is_array($valor)) {
            return count(array_filter($valor, fn ($v) => !empty($v))) > 0;
        }

        return !empty($valor);
    }

    public function puedeAvanzarDesdeTabActual(): bool
    {
        $record = $this->record;
        $user = auth()->user();
        if (!$record || !$user) {
            return false;
        }

        $actual = $this->tabActual ?: 'entrada';

        return match ($actual) {
            'entrada' => !empty($this->valorActualCampo('canal_entrada'))
                && !empty($this->valorActualCampo('cliente_id'))
                && trim((string) ($this->valorActualCampo('ventana_horaria') ?? '')) !== ''
                && !empty($this->valorActualCampo('tipo'))
                && !empty($this->valorActualCampo('prioridad'))
                && trim((string) ($this->valorActualCampo('titulo') ?? '')) !== ''
                && trim((string) ($this->valorActualCampo('descripcion') ?? '')) !== ''
                && (IncidenciaAccess::canEditarEntrada($user, $record) || $record->tieneEntradaCompleta()),

            'asignacion' => !empty($this->valorActualCampo('tecnico_id'))
                && (IncidenciaAccess::canAsignar($user, $record) || $record->tieneAsignacionBaseCompleta()),

            'diagnostico' => trim((string) ($this->valorActualCampo('diagnostico') ?? '')) !== ''
                && trim((string) ($this->valorActualCampo('propuesta_solucion') ?? '')) !== ''
                && ((float) ($this->valorActualCampo('tiempo_estimado_horas') ?? 0)) > 0
                && (IncidenciaAccess::canEditarDiagnostico($user, $record) || $record->tieneDiagnosticoCompleto()),

            'campo' => (
                !(bool) $this->valorActualCampo('requiere_visita_campo')
                || (
                    $this->tieneArchivosCargados($this->valorActualCampo('fotos_antes'))
                    && $this->tieneArchivosCargados($this->valorActualCampo('fotos_despues'))
                    && (
                        !in_array($this->valorActualCampo('acta_conformidad_estado'), ['conforme', 'no_conforme'], true)
                        || $this->tieneArchivosCargados($this->valorActualCampo('acta_conformidad_archivo'))
                    )
                    && (
                        !(bool) $this->valorActualCampo('escalada_nivel_3')
                        || !empty($this->valorActualCampo('nivel_3_departamento'))
                    )
                )
            ) && (IncidenciaAccess::canEditarCampo($user, $record) || $record->tieneCierreHabilitado()),

            'cierre' => $record->estado === 'Cerrada',

            default => false,
        };
    }

    public function saveAndContinue(): void
    {
        if (!$this->puedeAvanzarDesdeTabActual()) {
            Notification::make()
                ->title('Aún no puedes avanzar')
                ->body('Completa los campos obligatorios de esta etapa (con el rol responsable) para desbloquear la siguiente pestaña.')
                ->warning()
                ->send();
            return;
        }
        $this->continuarDespuesDeGuardar = true;
        $this->save();
    }

    protected function getFormActions(): array
    {
        return [
            Actions\Action::make('save')
                ->label('Aceptar')
                ->icon('heroicon-m-check')
                ->submit('save')
                ->keyBindings(['mod+s'])
                ->color('primary'),

            Actions\Action::make('saveAndContinue')
                ->label('Aceptar y seguir')
                ->icon('heroicon-m-arrow-right')
                ->action('saveAndContinue')
                ->disabled(fn () => !$this->puedeAvanzarDesdeTabActual())
                ->color('info'),

            Actions\Action::make('cancel')
                ->label('Cancelar')
                ->icon('heroicon-m-x-mark')
                ->url(fn () => static::getResource()::getUrl('index'))
                ->color('gray'),
        ];
    }

    protected function siguienteTabDespuesDeGuardar(Incidencia $record): ?string
    {
        if (!$record->tieneEntradaCompleta()) {
            return 'entrada';
        }
        if (!$record->tieneAsignacionBaseCompleta()) {
            return 'asignacion';
        }
        if (!$record->tieneDiagnosticoCompleto()) {
            return 'diagnostico';
        }
        if ($record->requiere_visita_campo && in_array($record->estado, ['En_Progreso', 'En_Espera'], true) && !$record->tieneCierreTecnicoCompleto()) {
            return 'campo';
        }
        if ($record->estado !== 'Cerrada') {
            return 'cierre';
        }

        return 'post-incidente';
    }

    protected function getRedirectUrl(): ?string
    {
        $record = $this->record;
        if ($this->continuarDespuesDeGuardar && $record) {
            $record->refresh();
            $next = $this->siguienteTabDespuesDeGuardar($record);
            if ($next) {
                return static::getResource()::getUrl('edit', ['record' => $record]) . '?tab=' . $next;
            }
            return static::getResource()::getUrl('edit', ['record' => $record]) . '?tab=' . ($this->tabActual ?: 'entrada');
        }

        return static::getResource()::getUrl('index');
    }

    protected function beforeSave(): void
    {
        $rec = $this->record;
        $this->previousTecnicoId = $rec?->tecnico_id ? (int) $rec->tecnico_id : null;
        $this->previousConvocados = $rec ? $rec->tecnicos_convocados_ids : [];
        $this->previousRequiereCampo = (bool) ($rec?->requiere_visita_campo ?? false);
        $this->previousEstado = $rec?->estado;
        $this->previousDiagnosticoCompleto = $rec ? $rec->tieneDiagnosticoCompleto() : false;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->record;
        $user = auth()->user();

        if ($record && empty(trim((string) ($data['ventana_horaria'] ?? $record->ventana_horaria)))) {
            $data['ventana_horaria'] = '09:00';
        }

        // Si el responsable asignado es Comercial, bloquear paso a Intervención en Campo
        $tecnicoFinalId = array_key_exists('tecnico_id', $data) ? $data['tecnico_id'] : $record?->tecnico_id;
        if (!empty($tecnicoFinalId)) {
            $tecnicoFinal = User::find($tecnicoFinalId);
            if ($tecnicoFinal && IncidenciaAccess::isComercial($tecnicoFinal)) {
                $data['requiere_visita_campo'] = false;
                $data['tipo_atencion'] = 'remoto';
            }
        }

        // Si se marcó actualización de KB tomando un artículo existente, completar título/procedimiento si vienen vacíos
        if (!empty($data['actualizo_base_conocimiento']) && !empty($data['kb_origen_incidencia_id'])) {
            $origen = Incidencia::find($data['kb_origen_incidencia_id']);
            if ($origen) {
                if (empty(trim((string) ($data['kb_titulo'] ?? '')))) {
                    $data['kb_titulo'] = $origen->kb_titulo;
                }
                if (empty(trim((string) ($data['kb_procedimiento'] ?? '')))) {
                    $data['kb_procedimiento'] = $origen->kb_procedimiento;
                }
            }
        }

        // Si el usuario guardó Análisis Post-Incidente con los obligatorios completos, marcar completado
        if (
            $record
            && IncidenciaAccess::canAgregarAnalisisPostIncidente($user, $record)
            && !empty(trim((string) ($data['leccion_aprendida'] ?? $record->leccion_aprendida)))
            && !empty(trim((string) ($data['accion_correctiva'] ?? $record->accion_correctiva)))
        ) {
            if (!array_key_exists('postmortem_completado', $data) || $data['postmortem_completado'] === true) {
                $data['postmortem_completado'] = true;
                $data['postmortem_fecha'] = $record->postmortem_fecha ?: now();
                $data['postmortem_responsable_id'] = $data['postmortem_responsable_id'] ?? $user?->id;
            }
        }

        // Recalcular horas automáticamente antes de guardar
        if ($record) {
            $temp = clone $record;
            $temp->fill($data);
            $horas = $temp->calcularHorasAutomaticas();
            $data['horas_centro_gestion'] = $horas['horas_centro_gestion'];
            $data['horas_soporte_id'] = $horas['horas_soporte_id'];
            $data['horas_operaciones'] = $horas['horas_operaciones'];
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->record;
        if (!$record) {
            return;
        }
        $record->refresh();
        $user = auth()->user();

        // Notificar cambio de técnico principal
        $nuevoTecnicoId = $record->tecnico_id ? (int) $record->tecnico_id : null;
        if ($nuevoTecnicoId && $nuevoTecnicoId !== $this->previousTecnicoId) {
            $tecnico = User::find($nuevoTecnicoId);
            if ($tecnico) {
                IncidenciaNotificationService::notificarIncidenciaAsignada($record, $tecnico, $user);
            }
        }

        // Notificar nuevos técnicos convocados adicionales
        $nuevosConvocados = array_diff($record->tecnicos_convocados_ids, $this->previousConvocados);
        foreach ($nuevosConvocados as $uid) {
            if ($uid === $nuevoTecnicoId) {
                continue;
            }
            $convocado = User::find($uid);
            if ($convocado) {
                IncidenciaNotificationService::notificarIncidenciaAsignada($record, $convocado, $user);
            }
        }

        // Activar OT automáticamente al completar Diagnóstico Técnico (remota sin checklist/materiales) o al pasar a Campo
        $diagnosticoAhoraCompleto = $record->tieneDiagnosticoCompleto();
        $pasoACampo = !$this->previousRequiereCampo && (bool) $record->requiere_visita_campo && !$record->esAsignadaAComercial();
        $diagnosticoRecienCompletado = !$this->previousDiagnosticoCompleto && $diagnosticoAhoraCompleto;

        if ($diagnosticoRecienCompletado && !$record->requiere_visita_campo) {
            $tieneOtDiag = $record->ordenesTrabajo()->where('tipo_ot', 'diagnostico')->exists();
            if (!$tieneOtDiag) {
                $ot = OrdenTrabajo::create([
                    'incidencia_id'        => $record->id,
                    'tipo_ot'              => 'diagnostico',
                    'departamento_destino' => 'Soporte_ID',
                    'especialista_id'      => $record->tecnico_id,
                    'brigada_id'           => $record->brigada_id,
                    'alcance'              => $record->propuesta_solucion ?: $record->diagnostico,
                    'sla_objetivo_at'      => $record->fecha_limite,
                    'ventana_horaria'      => $record->ventana_horaria,
                    'contacto_sitio'       => $record->contacto_local,
                    'telefono_sitio'       => $record->telefono_local,
                    'es_retroactiva'       => (bool) $record->es_retroactiva,
                ]);
                $record->registrarDocumento(
                    3,
                    'ot',
                    "Orden de Trabajo {$ot->numero_ot} (Diagnóstico remoto)",
                    'Activada automáticamente al completar Diagnóstico Técnico. Sin checklist ni materiales.',
                    null,
                    true
                );
                IncidenciaNotificationService::notificarOtEmitida($ot, $user);
                Notification::make()
                    ->title("OT {$ot->numero_ot} activada")
                    ->body('Se generó la OT de diagnóstico remoto (sin checklist ni materiales) y la incidencia pasó a Diagnóstico Técnico.')
                    ->info()
                    ->send();
            }
        } elseif (($pasoACampo || ($diagnosticoRecienCompletado && $record->requiere_visita_campo)) && !in_array($record->estado, ['Cerrada', 'Cancelada'], true)) {
            $tieneOtCampo = $record->ordenesTrabajo()->where('tipo_ot', 'campo')->exists();
            if (!$tieneOtCampo) {
                $ot = OrdenTrabajo::create([
                    'incidencia_id'        => $record->id,
                    'tipo_ot'              => 'campo',
                    'departamento_destino' => 'Operacion_Instalaciones',
                    'especialista_id'      => $record->tecnico_id,
                    'brigada_id'           => $record->brigada_id,
                    'alcance'              => $record->propuesta_solucion ?: ($record->diagnostico ?: $record->descripcion),
                    'sla_objetivo_at'      => $record->fecha_limite,
                    'ventana_horaria'      => $record->ventana_horaria,
                    'contacto_sitio'       => $record->contacto_local,
                    'telefono_sitio'       => $record->telefono_local,
                    'es_retroactiva'       => (bool) $record->es_retroactiva,
                ]);
                $record->registrarDocumento(
                    4,
                    'ot',
                    "Orden de Trabajo {$ot->numero_ot} (Intervención en Campo)",
                    'Activada con Checklist de Intervención y Registro de Materiales.',
                    null,
                    true
                );
                IncidenciaNotificationService::notificarOtEmitida($ot, $user);
                Notification::make()
                    ->title("OT de campo {$ot->numero_ot} activada")
                    ->body('La incidencia pasó a Intervención en Campo con checklist y materiales habilitados.')
                    ->info()
                    ->send();
            }
        }

        // Si hubo cambio de estado automático, avisar al usuario
        if ($this->previousEstado && $record->estado !== $this->previousEstado) {
            $etiquetaNueva = Incidencia::ESTADO_LABELS[$record->estado] ?? $record->estado;
            $record->registrarDocumento(
                $record->tramo_actual,
                'ticket',
                'Avance automático del flujo',
                (Incidencia::ESTADO_LABELS[$this->previousEstado] ?? $this->previousEstado)
                    . ' → ' . $etiquetaNueva . ' · Por: ' . ($user?->name ?? 'Sistema'),
                null,
                false
            );
            Notification::make()
                ->title("Estado actualizado: {$etiquetaNueva}")
                ->success()
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('pedir_asignacion')
                ->label('Pedir asignación')
                ->icon('heroicon-m-hand-raised')
                ->color('warning')
                ->visible(fn () => $this->record !== null && IncidenciaAccess::canPedirAsignacion(auth()->user(), $this->record))
                ->requiresConfirmation()
                ->modalHeading('Pedir asignación')
                ->modalDescription('Se notificará al supervisor y al comercial para que evalúen asignarte esta incidencia.')
                ->action(function () {
                    $user = auth()->user();
                    $record = $this->record;
                    if (!$user || !$record || !IncidenciaAccess::canPedirAsignacion($user, $record)) {
                        Notification::make()->title('Acción no disponible')->danger()->send();
                        return;
                    }
                    $record->registrarDocumento(
                        1,
                        'solicitud_asignacion',
                        "Solicitud de asignación de {$user->name}",
                        "El técnico/especialista {$user->name} solicitó que se le asigne la incidencia {$record->codigo}.",
                        null,
                        false
                    );
                    IncidenciaNotificationService::notificarSolicitudAsignacion($record, $user);
                    Notification::make()
                        ->title('Solicitud enviada')
                        ->body("Se notificó al supervisor y comercial sobre {$record->codigo}.")
                        ->success()
                        ->send();
                }),

            Actions\DeleteAction::make()
                ->visible(fn () => IncidenciaAccess::isSupervisorOrAdmin(auth()->user())),
        ];
    }
}