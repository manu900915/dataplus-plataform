<?php

namespace App\Filament\Resources\IncidenciaResource\RelationManagers;

use App\Models\IncidenciaDocumento;
use App\Support\IncidenciaAccess;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class DocumentosRelationManager extends RelationManager
{
    protected static string $relationship = 'documentos';
    protected static ?string $title = 'Documentos y Trazabilidad';
    protected static ?string $modelLabel = 'Documento';
    protected static ?string $pluralModelLabel = 'Documentos';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('tramo')
                    ->label('Etapa del Flujo')
                    ->options([
                        0 => 'Vía Directa',
                        1 => 'Entrada',
                        2 => 'Asignación',
                        3 => 'Diagnóstico Técnico',
                        4 => 'Intervención en Campo',
                        5 => 'Cierre',
                        6 => 'Análisis Post-Incidente y Base de Conocimiento',
                    ])
                    ->default(1)
                    ->required()
                    ->native(false),

                Forms\Components\Select::make('tipo_documento')
                    ->label('Tipo de Documento')
                    ->options(IncidenciaDocumento::TIPOS_LABELS)
                    ->searchable()
                    ->required(),

                Forms\Components\TextInput::make('titulo')
                    ->label('Título del Documento')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Forms\Components\Textarea::make('resumen')
                    ->label('Contenido / Resumen')
                    ->rows(3)
                    ->columnSpanFull(),

                Forms\Components\FileUpload::make('archivo_path')
                    ->label('Archivo Adjunto (Foto, PDF, Log, Acta)')
                    ->disk('public')
                    ->directory('incidencias/documentos')
                    ->openable()
                    ->downloadable()
                    ->maxSize(15360)
                    ->columnSpanFull(),

                Forms\Components\Toggle::make('obligatorio')
                    ->label('Documento Obligatorio de la Etapa')
                    ->default(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tramo')
                    ->label('Etapa')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ((int) $state) {
                        0 => 'Vía Directa',
                        1 => 'Entrada',
                        2 => 'Asignación',
                        3 => 'Diagnóstico Técnico',
                        4 => 'Intervención en Campo',
                        5 => 'Cierre',
                        6 => 'Análisis Post-Incidente',
                        default => 'General',
                    })
                    ->color(fn ($state) => match ((int) $state) {
                        0 => 'warning',
                        1, 2 => 'info',
                        3 => 'primary',
                        4 => 'warning',
                        5, 6 => 'success',
                        default => 'gray',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('tipo_documento')
                    ->label('Tipo')
                    ->formatStateUsing(fn ($state) => IncidenciaDocumento::TIPOS_LABELS[$state] ?? $state)
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('titulo')
                    ->label('Documento')
                    ->searchable()
                    ->limit(40),

                Tables\Columns\TextColumn::make('autor.name')
                    ->label('Registrado por')
                    ->placeholder('Sistema'),

                Tables\Columns\IconColumn::make('obligatorio')
                    ->label('Oblig.')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('tramo', 'asc')
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Adjuntar Documento')
                    ->visible(fn () => IncidenciaAccess::canGestionarDocumentos(auth()->user(), $this->getOwnerRecord())),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn () => IncidenciaAccess::canGestionarDocumentos(auth()->user(), $this->getOwnerRecord())),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn () => IncidenciaAccess::isSupervisorOrAdmin(auth()->user())),
            ]);
    }
}
