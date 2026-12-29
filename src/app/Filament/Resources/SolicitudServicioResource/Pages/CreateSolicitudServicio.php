<?php

namespace App\Filament\Resources\SolicitudServicioResource\Pages;

use App\Filament\Resources\SolicitudServicioResource;
use App\Support\SolicitudAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateSolicitudServicio extends CreateRecord
{
    protected static string $resource = SolicitudServicioResource::class;

    public bool $continuarDespuesDeCrear = false;

    public function entradaCompleta(): bool
    {
        if (!SolicitudAccess::canCrear(auth()->user())) {
            return false;
        }

        $d = is_array($this->data) ? $this->data : [];

        $generalOk = trim((string) ($d['nombre_contacto'] ?? '')) !== ''
            && trim((string) ($d['numero_contacto'] ?? '')) !== ''
            && !empty($d['origen_conocimiento'])
            && trim((string) ($d['titulo'] ?? '')) !== ''
            && !empty($d['tipo_proyecto_id']);

        if (!$generalOk) {
            return false;
        }

        if (SolicitudAccess::canEditarPresupuestoDiseno(auth()->user()) && !empty($d['tiene_presupuesto_diseno'])) {
            return !empty($d['fecha_visita_real'])
                && isset($d['presupuesto_inicial_equipos']) && $d['presupuesto_inicial_equipos'] !== ''
                && isset($d['presupuesto_inicial_mano_obra']) && $d['presupuesto_inicial_mano_obra'] !== ''
                && isset($d['presupuesto_inicial_materiales']) && $d['presupuesto_inicial_materiales'] !== ''
                && trim((string) ($d['descripcion_ejecucion'] ?? '')) !== '';
        }

        return true;
    }

    protected function validarEntradaOCortar(): bool
    {
        if ($this->entradaCompleta()) {
            return true;
        }

        Notification::make()
            ->title('Faltan datos obligatorios en Entrada')
            ->body('Completa todos los campos obligatorios de Entrada antes de guardar o continuar.')
            ->warning()
            ->send();

        return false;
    }

    public function createAnother(): void
    {
        if (!$this->validarEntradaOCortar()) {
            return;
        }
        $this->continuarDespuesDeCrear = false;
        $this->create(another: true);
    }

    public function createAndContinue(): void
    {
        if (!$this->validarEntradaOCortar()) {
            return;
        }
        $this->continuarDespuesDeCrear = true;
        $this->create();
    }

    protected function beforeCreate(): void
    {
        if (!$this->validarEntradaOCortar()) {
            $this->halt();
        }
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('create')
                ->label('Aceptar')
                ->icon('heroicon-m-check')
                ->submit('create')
                ->keyBindings(['mod+s'])
                ->disabled(fn () => !$this->entradaCompleta())
                ->color('primary'),

            Action::make('createAnother')
                ->label('Aceptar y crear otra')
                ->icon('heroicon-m-plus-circle')
                ->action('createAnother')
                ->disabled(fn () => !$this->entradaCompleta())
                ->color('gray'),

            Action::make('createAndContinue')
                ->label('Aceptar y seguir')
                ->icon('heroicon-m-arrow-right')
                ->action('createAndContinue')
                ->disabled(fn () => !$this->entradaCompleta())
                ->color('info'),

            Action::make('cancel')
                ->label('Cancelar')
                ->icon('heroicon-m-x-mark')
                ->url(fn () => static::getResource()::getUrl('index'))
                ->color('gray'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        $record = $this->getRecord();
        if ($this->continuarDespuesDeCrear && $record) {
            $record->refresh();
            if ($record->tieneDistribucionHabilitada()) {
                return static::getResource()::getUrl('edit', ['record' => $record]) . '?tab=distribucion';
            }

            Notification::make()
                ->title('Solicitud guardada en fase ' . $record->etapa_label)
                ->body('Para avanzar a Distribución debe activarse Presupuesto y Diseño y aprobarse por el cliente.')
                ->info()
                ->send();

            return static::getResource()::getUrl('edit', ['record' => $record]) . '?tab=entrada';
        }

        return static::getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['comercial_id'] = $data['comercial_id'] ?? (auth()->id() ?? 1);

        if (!SolicitudAccess::canEditarPresupuestoDiseno(auth()->user())) {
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
                $data['aprobado_cliente']
            );
            $data['estado'] = 'Entrada';
        }

        return $data;
    }
}
