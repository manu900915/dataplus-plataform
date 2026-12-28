<?php

namespace App\Filament\Resources\IncidenciaResource\Pages;

use App\Filament\Resources\IncidenciaResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateIncidencia extends CreateRecord
{
    protected static string $resource = IncidenciaResource::class;

    public bool $continuarDespuesDeCrear = false;

    public function createAnother(): void
    {
        $this->continuarDespuesDeCrear = false;
        $this->create(another: true);
    }

    public function createAndContinue(): void
    {
        $this->continuarDespuesDeCrear = true;
        $this->create();
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('create')
                ->label('Aceptar')
                ->icon('heroicon-m-check')
                ->submit('create')
                ->keyBindings(['mod+s'])
                ->color('primary'),

            Action::make('createAnother')
                ->label('Aceptar y crear otra')
                ->icon('heroicon-m-plus-circle')
                ->action('createAnother')
                ->color('gray'),

            Action::make('createAndContinue')
                ->label('Aceptar y seguir')
                ->icon('heroicon-m-arrow-right')
                ->action('createAndContinue')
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
        if ($this->continuarDespuesDeCrear && $this->getRecord()) {
            return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]) . '?tab=asignacion';
        }

        return static::getResource()::getUrl('index');
    }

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
}