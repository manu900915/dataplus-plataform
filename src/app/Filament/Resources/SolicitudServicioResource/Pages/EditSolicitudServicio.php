<?php

namespace App\Filament\Resources\SolicitudServicioResource\Pages;

use App\Filament\Resources\SolicitudServicioResource;
use App\Models\Brigada;
use App\Models\SolicitudServicio;
use App\Support\SolicitudAccess;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSolicitudServicio extends EditRecord
{
    protected static string $resource = SolicitudServicioResource::class;

    public bool $continuarDespuesDeGuardar = false;
    public ?string $tabActual = null;
    protected ?string $previousEstado = null;

    public function mount(int | string $record): void
    {
        parent::mount($record);
        $slugs = [
            1 => 'entrada',
            2 => 'distribucion',
            3 => 'instalacion',
            4 => 'cerrado',
            5 => 'analisis-posterior',
        ];
        $tabIdx = SolicitudServicioResource::resolverTabInicial($this->record, request()->query('tab'));
        $this->tabActual = $slugs[$tabIdx] ?? 'entrada';
    }

    public function saveAndContinue(): void
    {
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
                ->color('info'),

            Actions\Action::make('cancel')
                ->label('Cancelar')
                ->icon('heroicon-m-x-mark')
                ->url(fn () => static::getResource()::getUrl('index'))
                ->color('gray'),
        ];
    }

    protected function siguienteTab(SolicitudServicio $record): string
    {
        if (!$record->tieneDistribucionHabilitada()) {
            return 'entrada';
        }
        if (!$record->tieneInstalacionHabilitada()) {
            return 'distribucion';
        }
        if (!$record->tieneCerradoHabilitado()) {
            return 'instalacion';
        }
        if (!$record->tieneAnalisisHabilitado()) {
            return 'cerrado';
        }
        return 'analisis-posterior';
    }

    protected function getRedirectUrl(): ?string
    {
        $record = $this->record;
        if ($this->continuarDespuesDeGuardar && $record) {
            $record->refresh();
            return static::getResource()::getUrl('edit', ['record' => $record]) . '?tab=' . $this->siguienteTab($record);
        }

        return static::getResource()::getUrl('index');
    }

    protected function beforeSave(): void
    {
        $this->previousEstado = $this->record?->estado;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();

        // Protección en servidor: Comercial/Técnico nunca alteran campos de presupuesto
        if (!SolicitudAccess::canVerPresupuesto($user)) {
            unset(
                $data['tiene_presupuesto_diseno'],
                $data['fecha_visita_real'],
                $data['presupuesto_inicial_equipos'],
                $data['presupuesto_inicial_mano_obra'],
                $data['presupuesto_inicial_materiales'],
                $data['presupuesto_estimado'],
                $data['descripcion_ejecucion'],
                $data['planos_diseno'],
                $data['geolocalizacion'],
                $data['alcance_tipo'],
                $data['aprobado_cliente'],
                $data['gasto_transporte'],
                $data['gasto_almuerzo'],
                $data['costo_estimado'],
                $data['monto_facturado'],
                $data['detalle_gastos'],
                $data['presupuesto_final_materiales'],
                $data['presupuesto_final'],
                $data['notas_supervisor']
            );
        }

        if (!SolicitudAccess::canEditarDistribucionGeneral($user, $this->record)) {
            unset(
                $data['asignar_brigada'],
                $data['brigada_id'],
                $data['supervisor_id'],
                $data['comercial_id'],
                $data['equipamiento_preorden'],
                $data['materiales_preorden']
            );
        }

        // Conservar costo_unitario previo si quien guarda materiales_usados no es Supervisor
        if (!SolicitudAccess::canVerPresupuesto($user) && isset($data['materiales_usados']) && is_array($data['materiales_usados'])) {
            $previos = is_array($this->record?->materiales_usados) ? $this->record->materiales_usados : [];
            $costosPorNombre = [];
            foreach ($previos as $p) {
                $key = mb_strtolower(trim((string) ($p['nombre'] ?? '')));
                if ($key !== '') {
                    $costosPorNombre[$key] = (float) ($p['costo_unitario'] ?? 0);
                }
            }
            foreach ($data['materiales_usados'] as $idx => $item) {
                $key = mb_strtolower(trim((string) ($item['nombre'] ?? '')));
                $data['materiales_usados'][$idx]['costo_unitario'] = $costosPorNombre[$key] ?? 0;
            }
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

        // Generar OT automáticamente al pasar a Asignada o Instalación
        if (in_array($record->estado, ['Asignada', 'Instalacion'], true)) {
            $ot = SolicitudServicioResource::generarOtParaSolicitud($record, $user);
            if ($ot) {
                Notification::make()
                    ->title("OT {$ot->numero_ot} generada")
                    ->body('Se creó la Orden de Trabajo de Instalación vinculada a esta solicitud.')
                    ->info()
                    ->send();
            }
        }

        if ($this->previousEstado && $record->estado !== $this->previousEstado) {
            Notification::make()
                ->title('Fase actualizada: ' . $record->etapa_label)
                ->success()
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('tomar_solicitud')
                ->label('Tomar solicitud')
                ->icon('heroicon-m-hand-raised')
                ->color('warning')
                ->visible(fn () => $this->record !== null && SolicitudAccess::canTomarSolicitud(auth()->user(), $this->record))
                ->requiresConfirmation()
                ->modalHeading('Tomar solicitud no asignada')
                ->modalDescription('Se te asignará esta solicitud y se generará la Orden de Trabajo de Instalación.')
                ->action(function () {
                    $user = auth()->user();
                    $record = $this->record;
                    if (!$user || !$record || !SolicitudAccess::canTomarSolicitud($user, $record)) {
                        return;
                    }
                    $brigada = Brigada::where('jefe_id', $user->id)->where('activa', true)->first()
                        ?? Brigada::whereHas('tecnicos', fn ($q) => $q->where('users.id', $user->id))->where('activa', true)->first();

                    $record->update([
                        'tecnico_id'      => $user->id,
                        'brigada_id'      => $record->brigada_id ?: $brigada?->id,
                        'asignar_brigada' => true,
                        'estado'          => 'Asignada',
                    ]);

                    SolicitudServicioResource::generarOtParaSolicitud($record, $user);

                    Notification::make()
                        ->title("Solicitud {$record->codigo} tomada")
                        ->body('Quedó asignada y lista para Instalación.')
                        ->success()
                        ->send();

                    $this->redirect(static::getResource()::getUrl('edit', ['record' => $record]) . '?tab=instalacion');
                }),

            Actions\Action::make('descargar_presupuesto')
                ->label('Descargar Presupuesto Final (PDF)')
                ->icon('heroicon-m-arrow-down-tray')
                ->color('info')
                ->url(fn () => route('solicitudes.presupuesto-final.pdf', $this->record))
                ->openUrlInNewTab()
                ->visible(fn () => $this->record !== null && SolicitudAccess::canDescargarPresupuestoFinal(auth()->user(), $this->record)),

            Actions\DeleteAction::make()
                ->visible(fn () => SolicitudAccess::isSupervisorOrAdmin(auth()->user())),
        ];
    }
}
