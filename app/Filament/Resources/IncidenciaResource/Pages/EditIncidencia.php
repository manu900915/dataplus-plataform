<?php

namespace App\Filament\Resources\IncidenciaResource\Pages;

use App\Filament\Resources\IncidenciaResource;
use App\Models\User;
use App\Services\IncidenciaNotificationService;
use App\Support\IncidenciaAccess;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditIncidencia extends EditRecord
{
    protected static string $resource = IncidenciaResource::class;

    protected ?int $previousTecnicoId = null;

    protected function beforeSave(): void
    {
        $this->previousTecnicoId = $this->record?->tecnico_id ? (int) $this->record->tecnico_id : null;
    }

    protected function afterSave(): void
    {
        $nuevoTecnicoId = $this->record?->tecnico_id ? (int) $this->record->tecnico_id : null;
        if ($nuevoTecnicoId && $nuevoTecnicoId !== $this->previousTecnicoId) {
            $tecnico = User::find($nuevoTecnicoId);
            if ($tecnico) {
                IncidenciaNotificationService::notificarIncidenciaAsignada($this->record, $tecnico, auth()->user());
            }
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->visible(fn () => IncidenciaAccess::isSupervisorOrAdmin(auth()->user())),
        ];
    }
}