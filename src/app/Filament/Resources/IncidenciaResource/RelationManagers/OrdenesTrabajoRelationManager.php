<?php

namespace App\Filament\Resources\IncidenciaResource\RelationManagers;

use App\Filament\Resources\IncidenciaResource;
use App\Models\OrdenTrabajo;
use App\Services\IncidenciaNotificationService;
use App\Support\IncidenciaAccess;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdenesTrabajoRelationManager extends RelationManager
{
    protected static string $relationship = 'ordenesTrabajo';
    protected static ?string $title = 'Órdenes de Trabajo (OT) · Tramos 2–4';
    protected static ?string $modelLabel = 'Orden de Trabajo';
    protected static ?string $pluralModelLabel = 'Órdenes de Trabajo';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos de la Orden de Trabajo')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('numero_ot')
                            ->label('Nº OT')
                            ->default(fn () => OrdenTrabajo::generarNumeroOt())
                            ->required()
                            ->maxLength(40),

                        Forms\Components\Select::make('tipo_ot')
                            ->label('Tipo de OT')
                            ->options([
                                'diagnostico'    => 'Diagnóstico (Soporte I+D)',
                                'campo'          => 'Intervención en Campo',
                                'reprogramacion' => 'Reprogramación / Escalamiento',
                                'retroactiva'    => 'Retroactiva (Vía Directa)',
                            ])
                            ->default('campo')
                            ->required()
                            ->native(false),

                        Forms\Components\Select::make('departamento_destino')
                            ->label('Departamento Destino')
                            ->options([
                                'Soporte_ID'              => 'Soporte I+D',
                                'Operacion_Instalaciones' => 'Operación e Instalaciones',
                            ])
                            ->default('Operacion_Instalaciones')
                            ->required()
                            ->native(false),

                        Forms\Components\Select::make('especialista_id')
                            ->label('Especialista / Técnico')
                            ->relationship('especialista', 'name', fn (Builder $query) => IncidenciaResource::getUsuariosOperativosQuery())
                            ->searchable()
                            ->preload(),

                        Forms\Components\Select::make('brigada_id')
                            ->label('Brigada')
                            ->relationship('brigada', 'nombre')
                            ->searchable()
                            ->preload(),

                        Forms\Components\Select::make('estado_ot')
                            ->label('Estado OT')
                            ->options([
                                'emitida'      => 'Emitida (Por Acusar)',
                                'acusada'      => 'Acusada por Dpto.',
                                'en_ejecucion' => 'En Ejecución',
                                'completada'   => 'Completada',
                                'reprogramada' => 'Reprogramada',
                                'cancelada'    => 'Cancelada',
                            ])
                            ->default('emitida')
                            ->required()
                            ->native(false),

                        Forms\Components\DateTimePicker::make('sla_objetivo_at')
                            ->label('SLA Objetivo')
                            ->default(fn () => $this->getOwnerRecord()?->fecha_limite)
                            ->native(false),

                        Forms\Components\TextInput::make('ventana_horaria')
                            ->label('Ventana Horaria')
                            ->default(fn () => $this->getOwnerRecord()?->ventana_horaria)
                            ->placeholder('Ej. 09:00 - 13:00'),

                        Forms\Components\Toggle::make('es_retroactiva')
                            ->label('OT Retroactiva')
                            ->default(fn () => (bool) $this->getOwnerRecord()?->es_retroactiva),

                        Forms\Components\TextInput::make('contacto_sitio')
                            ->label('Contacto en Sitio')
                            ->default(fn () => $this->getOwnerRecord()?->contacto_local),

                        Forms\Components\TextInput::make('telefono_sitio')
                            ->label('Teléfono en Sitio')
                            ->default(fn () => $this->getOwnerRecord()?->telefono_local),

                        Forms\Components\Textarea::make('alcance')
                            ->label('Alcance / Instrucciones Técnicas')
                            ->columnSpanFull()
                            ->rows(2),

                        Forms\Components\Textarea::make('contexto_equipo')
                            ->label('Paquete de Contexto (Historial, Accesos, Planos)')
                            ->columnSpanFull()
                            ->rows(2),
                    ]),

                Forms\Components\Section::make('Ejecución en Campo, Firma y Escalamiento')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        Forms\Components\DateTimePicker::make('hora_inicio_visita')
                            ->label('Hora Inicio Visita')
                            ->native(false),

                        Forms\Components\DateTimePicker::make('hora_fin_visita')
                            ->label('Hora Fin Visita')
                            ->native(false),

                        Forms\Components\Toggle::make('firmada_cliente')
                            ->label('¿OT firmada por el cliente?'),

                        Forms\Components\TextInput::make('firma_cliente_nombre')
                            ->label('Nombre de quien firma en sitio'),

                        Forms\Components\FileUpload::make('ot_firmada_archivo')
                            ->label('Archivo OT Firmada / Escaneada')
                            ->disk('public')
                            ->directory('incidencias/ot-firmadas')
                            ->openable()
                            ->downloadable()
                            ->maxSize(10240)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('causa_raiz_parcial')
                            ->label('Causa Raíz Parcial (si no se resolvió)')
                            ->rows(2),

                        Forms\Components\Textarea::make('plan_accion')
                            ->label('Plan de Acción / Próxima Visita')
                            ->rows(2),

                        Forms\Components\Textarea::make('motivo_reprogramacion')
                            ->label('Justificación de Reprogramación')
                            ->columnSpanFull()
                            ->rows(2),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('numero_ot')
                    ->label('Nº OT')
                    ->badge()
                    ->color('info')
                    ->copyable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('tipo_ot')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'diagnostico'    => 'Diagnóstico I+D',
                        'campo'          => 'Campo',
                        'reprogramacion' => 'Reprogramación',
                        'retroactiva'    => 'Retroactiva',
                        default          => $state,
                    })
                    ->color(fn ($state) => match ($state) {
                        'diagnostico'    => 'info',
                        'reprogramacion' => 'warning',
                        'retroactiva'    => 'danger',
                        default          => 'primary',
                    }),

                Tables\Columns\TextColumn::make('departamento_destino')
                    ->label('Dpto.')
                    ->formatStateUsing(fn ($state) => $state === 'Soporte_ID' ? 'Soporte I+D' : 'Operación e Instal.'),

                Tables\Columns\TextColumn::make('especialista.name')
                    ->label('Especialista')
                    ->placeholder('Sin asignar'),

                Tables\Columns\TextColumn::make('estado_ot')
                    ->label('Estado')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'emitida'      => 'gray',
                        'acusada'      => 'info',
                        'en_ejecucion' => 'warning',
                        'completada'   => 'success',
                        'reprogramada' => 'danger',
                        default        => 'gray',
                    }),

                Tables\Columns\IconColumn::make('firmada_cliente')
                    ->label('Firmada')
                    ->boolean(),

                Tables\Columns\TextColumn::make('acuse_recibo_at')
                    ->label('Acuse Recibo')
                    ->dateTime('d/m H:i')
                    ->placeholder('Pendiente'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Emitir Nueva OT')
                    ->visible(fn () => IncidenciaAccess::isSupervisorOrAdmin(auth()->user()) || IncidenciaAccess::canEditarDatos(auth()->user(), $this->getOwnerRecord()))
                    ->after(function (OrdenTrabajo $record) {
                        $this->getOwnerRecord()?->registrarDocumento(
                            2,
                            'ot',
                            "Orden de Trabajo {$record->numero_ot}",
                            "Tipo: {$record->tipo_ot} · Destino: {$record->departamento_destino} · Alcance: " . ($record->alcance ?: 'Según ticket'),
                            null,
                            true
                        );
                        IncidenciaNotificationService::notificarOtEmitida($record, auth()->user());
                    }),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('vista_previa_ot')
                        ->label('Vista Previa OT')
                        ->icon('heroicon-m-eye')
                        ->color('info')
                        ->url(fn (OrdenTrabajo $record) => route('ordenes-trabajo.preview', $record))
                        ->openUrlInNewTab(),

                    Tables\Actions\Action::make('descargar_pdf')
                        ->label('Descargar PDF')
                        ->icon('heroicon-m-arrow-down-tray')
                        ->color('success')
                        ->visible(fn (OrdenTrabajo $record) => IncidenciaAccess::canDescargarOImprimirOt(auth()->user(), $record))
                        ->url(fn (OrdenTrabajo $record) => route('ordenes-trabajo.pdf', $record))
                        ->openUrlInNewTab(),

                    Tables\Actions\Action::make('imprimir_ot')
                        ->label('Imprimir OT')
                        ->icon('heroicon-m-printer')
                        ->color('gray')
                        ->visible(fn (OrdenTrabajo $record) => IncidenciaAccess::canDescargarOImprimirOt(auth()->user(), $record))
                        ->url(fn (OrdenTrabajo $record) => route('ordenes-trabajo.imprimir', $record))
                        ->openUrlInNewTab(),

                    Tables\Actions\Action::make('acusar_recibo')
                        ->label('Acusar Recibo')
                        ->icon('heroicon-m-hand-thumb-up')
                        ->color('info')
                        ->visible(fn (OrdenTrabajo $record) => empty($record->acuse_recibo_at) && (IncidenciaAccess::isSupervisorOrAdmin(auth()->user()) || IncidenciaAccess::isTecnico(auth()->user())))
                        ->action(function (OrdenTrabajo $record) {
                            $record->update([
                                'acuse_recibo_at'  => now(),
                                'acuse_recibo_por' => auth()->id(),
                                'estado_ot'        => 'acusada',
                            ]);
                            $this->getOwnerRecord()?->registrarDocumento(
                                2,
                                'acuse_recibo',
                                "Acuse de recibo {$record->numero_ot}",
                                'Recibida por ' . (auth()->user()?->name ?? 'Responsable') . ' el ' . now()->format('d/m/Y H:i'),
                                null,
                                true
                            );
                            IncidenciaNotificationService::notificarOtAcusada($record, auth()->user());
                            Notification::make()->title('Acuse registrado')->success()->send();
                        }),
                    Tables\Actions\EditAction::make()
                        ->visible(fn () => IncidenciaAccess::isSupervisorOrAdmin(auth()->user()) || IncidenciaAccess::canEditarDatos(auth()->user(), $this->getOwnerRecord())),
                    Tables\Actions\DeleteAction::make()
                        ->visible(fn () => IncidenciaAccess::isSupervisorOrAdmin(auth()->user())),
                ])
                    ->icon('heroicon-m-ellipsis-horizontal')
                    ->label('Acciones')
                    ->tooltip('Acciones')
                    ->color('gray'),
            ]);
    }
}
