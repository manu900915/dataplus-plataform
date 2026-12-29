<?php

namespace App\Filament\Resources\SolicitudServicioResource\Pages;

use App\Filament\Resources\SolicitudServicioResource;
use App\Models\SolicitudServicio;
use App\Support\SolicitudAccess;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListSolicitudServicios extends ListRecords
{
    protected static string $resource = SolicitudServicioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Nueva Solicitud')
                ->visible(fn () => SolicitudAccess::canCrear(auth()->user())),
        ];
    }

    public function getTabs(): array
    {
        $base = fn () => SolicitudAccess::scopeQueryForUser(SolicitudServicio::query(), auth()->user());

        return [
            'todas' => Tab::make('Todas')
                ->badge($base()->count()),

            'entrada' => Tab::make('Entrada')
                ->badge($base()->whereIn('estado', ['Entrada', 'Pendiente_Aprobacion'])->count())
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $q) => $q->whereIn('estado', ['Entrada', 'Pendiente_Aprobacion'])),

            'aprobadas' => Tab::make('Aprobadas')
                ->badge($base()->where('estado', 'Aprobada')->count())
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado', 'Aprobada')),

            'no_aprobadas' => Tab::make('No Aprobadas')
                ->badge($base()->whereIn('estado', ['No_Aprobada', 'Rechazada'])->count())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $q) => $q->whereIn('estado', ['No_Aprobada', 'Rechazada'])),

            'asignadas' => Tab::make('Asignadas')
                ->badge($base()->where('estado', 'Asignada')->count())
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado', 'Asignada')),

            'no_asignadas' => Tab::make('No Asignadas')
                ->badge($base()->where('estado', 'No_Asignada')->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado', 'No_Asignada')),

            'instalacion' => Tab::make('Instalación')
                ->badge($base()->where('estado', 'Instalacion')->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado', 'Instalacion')),

            'cerradas' => Tab::make('Cerradas')
                ->badge($base()->where('estado', 'Cerrada')->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado', 'Cerrada')),

            'analisis' => Tab::make('Análisis Posterior')
                ->badge($base()->where('estado', 'Analisis_Posterior')->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado', 'Analisis_Posterior')),
        ];
    }
}
