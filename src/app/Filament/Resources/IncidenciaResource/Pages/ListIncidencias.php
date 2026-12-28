<?php

namespace App\Filament\Resources\IncidenciaResource\Pages;

use App\Filament\Resources\ClienteResource;
use App\Filament\Resources\IncidenciaResource;
use App\Filament\Resources\IncidenciaResource\Widgets\IncidenciasWorkflowStats;
use App\Models\Incidencia;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListIncidencias extends ListRecords
{
    protected static string $resource = IncidenciaResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            IncidenciasWorkflowStats::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            // Aviso rápido de 30 segundos para Vía Directa del Dueño (Tramo 0)
            Actions\Action::make('aviso_via_directa')
                ->label('Aviso Vía Directa (≤24h)')
                ->icon('heroicon-o-bolt')
                ->color('warning')
                ->visible(fn () => \App\Support\IncidenciaAccess::canCrear())
                ->modalHeading('Aviso Rápido · Vía Directa del Dueño')
                ->modalDescription('Registra la incidencia en 30 segundos. El Centro de Gestión tendrá ≤ 24 h para formalizar el ticket y mantener trazabilidad.')
                ->form([
                    Forms\Components\Select::make('cliente_id')
                        ->label('Cliente')
                        ->relationship('cliente', 'nombre')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->createOptionForm(fn () => IncidenciaResource::getQuickClienteFormSchema())
                        ->createOptionUsing(fn (array $data) => IncidenciaResource::createQuickCliente($data))
                        ->createOptionAction(fn (Forms\Components\Actions\Action $action) => $action
                            ->label('Crear cliente')
                            ->tooltip('Crear un cliente nuevo sin salir del aviso')
                            ->modalHeading('Crear Nuevo Cliente')
                            ->modalSubmitActionLabel('Crear y seleccionar')
                            ->modalWidth('xl'))
                        ->hintAction(
                            Forms\Components\Actions\Action::make('ir_crear_cliente_vd')
                                ->label('Crear cliente completo ↗')
                                ->icon('heroicon-m-user-plus')
                                ->color('primary')
                                ->url(fn () => ClienteResource::getUrl('create'), shouldOpenInNewTab: true)
                        ),
                    Forms\Components\Select::make('tipo')
                        ->label('Servicio')
                        ->options([
                            'CCTV'           => 'CCTV',
                            'SACI'           => 'SACI',
                            'Alarma'         => 'Alarma',
                            'Control_Acceso' => 'Control de Acceso',
                            'Redes'          => 'Redes',
                            'Gestion_Remota' => 'Gestión Remota',
                        ])
                        ->default('CCTV')
                        ->required(),
                    Forms\Components\TextInput::make('titulo')
                        ->label('Resumen breve')
                        ->required()
                        ->placeholder('Ej. Cámara del portón caída (llamada directa dueño)'),
                    Forms\Components\Textarea::make('descripcion')
                        ->label('Descripción recibida')
                        ->required()
                        ->rows(2),
                    Forms\Components\Toggle::make('es_retroactiva')
                        ->label('¿La atención ya se ejecutó (requiere OT retroactiva)?')
                        ->default(false),
                ])
                ->action(function (array $data) {
                    if (!\App\Support\IncidenciaAccess::canCrear()) {
                        Notification::make()->title('Permiso denegado')->danger()->send();
                        return;
                    }
                    $inc = Incidencia::create([
                        'canal_entrada'         => 'via_directa_dueno',
                        'origen_incidencia'     => 'dueno',
                        'cliente_id'            => $data['cliente_id'],
                        'tipo'                  => $data['tipo'],
                        'titulo'                => $data['titulo'],
                        'descripcion'           => $data['descripcion'],
                        'prioridad'             => 'Alta',
                        'estado'                => 'Registro_Diferido',
                        'es_retroactiva'        => $data['es_retroactiva'] ?? false,
                        'notificado_por_id'     => auth()->id(),
                        'notificado_por_nombre' => auth()->user()?->name ?? 'Especialista',
                        'fecha_via_directa'     => now(),
                        'limite_formalizacion_at' => now()->addHours(24),
                    ]);

                    Notification::make()
                        ->title('Aviso rápido creado')
                        ->body("{$inc->codigo} quedó en cola del Centro de Gestión para formalizar en ≤ 24 h.")
                        ->warning()
                        ->send();
                }),

            Actions\Action::make('seguimiento_kanban')
                ->label('Seguimiento Kanban')
                ->icon('heroicon-o-view-columns')
                ->color('info')
                ->url(IncidenciaResource::getUrl('kanban')),

            Actions\CreateAction::make()
                ->label('Nuevo Ticket Formal')
                ->visible(fn () => \App\Support\IncidenciaAccess::canCrear()),
        ];
    }

    /**
     * Genera el tooltip adaptativo (claro/oscuro) de Tippy/Alpine usado por Filament v3.
     */
    private function tooltipAttr(string $texto): array
    {
        $contenido = json_encode($texto, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS);

        return [
            'x-tooltip' => "{ content: {$contenido}, theme: \$store.theme }",
        ];
    }

    public function getTabs(): array
    {
        $base = fn () => \App\Support\IncidenciaAccess::scopeQueryForUser(Incidencia::query(), auth()->user());

        return [
            'todas' => Tab::make('Todas')
                ->badge($base()->count())
                ->extraAttributes($this->tooltipAttr('Muestra las incidencias visibles según tu rol.')),

            'via_directa' => Tab::make('0. Vía Directa')
                ->badge($base()->where('estado', 'Registro_Diferido')->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('estado', 'Registro_Diferido'))
                ->extraAttributes($this->tooltipAttr('Avisos recibidos directo del dueño, pendientes de formalizar en ≤24 h.')),

            'triaje' => Tab::make('1. Triaje CG')
                ->badge($base()->where('estado', 'Pendiente')->count())
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('estado', 'Pendiente'))
                ->extraAttributes($this->tooltipAttr('Tickets recién abiertos pendientes de clasificar y asignar SLA.')),

            'distribucion' => Tab::make('2. Distribución / OT')
                ->badge($base()->where('estado', 'Asignada')->count())
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('estado', 'Asignada'))
                ->extraAttributes($this->tooltipAttr('Tickets asignados con Orden de Trabajo emitida al departamento.')),

            'diagnostico' => Tab::make('3. Diagnóstico I+D')
                ->badge($base()->where('estado', 'En_Diagnostico')->count())
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('estado', 'En_Diagnostico'))
                ->extraAttributes($this->tooltipAttr('Incidencias en análisis técnico remoto o pruebas por Soporte I+D.')),

            'campo' => Tab::make('4. Campo / Reprog.')
                ->badge($base()->whereIn('estado', ['En_Progreso', 'En_Espera'])->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('estado', ['En_Progreso', 'En_Espera']))
                ->extraAttributes($this->tooltipAttr('Intervenciones en sitio o reprogramadas tras la primera visita.')),

            'cierre' => Tab::make('5. VºBº / Cierre')
                ->badge($base()->whereIn('estado', ['Resuelta', 'Revisada_Supervisor'])->count())
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('estado', ['Resuelta', 'Revisada_Supervisor']))
                ->extraAttributes($this->tooltipAttr('Incidencias resueltas pendientes de revisión y cierre comercial.')),

            'postmortem' => Tab::make('6. Cerradas / Post-Incidente')
                ->badge($base()->where('estado', 'Cerrada')->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('estado', 'Cerrada'))
                ->extraAttributes($this->tooltipAttr('Tickets cerrados con costes y Análisis Post-Incidente documentado.')),
        ];
    }
}
