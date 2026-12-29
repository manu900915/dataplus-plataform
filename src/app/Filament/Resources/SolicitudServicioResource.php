<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SolicitudServicioResource\Pages;
use App\Models\Brigada;
use App\Models\Cliente;
use App\Models\ClienteUbicacion;
use App\Models\Incidencia;
use App\Models\OrdenTrabajo;
use App\Models\Proyecto;
use App\Models\SolicitudServicio;
use App\Models\TipoProyecto;
use App\Models\User;
use App\Support\IncidenciaAccess;
use App\Support\SolicitudAccess;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class SolicitudServicioResource extends Resource
{
    protected static ?string $model = SolicitudServicio::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-plus';
    protected static ?string $navigationGroup = 'Operaciones';
    protected static ?string $navigationLabel = 'Solicitudes';
    protected static ?string $modelLabel = 'Solicitud';
    protected static ?string $pluralModelLabel = 'Solicitudes';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'codigo';

    public static function canCreate(): bool
    {
        return SolicitudAccess::canCrear(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return SolicitudAccess::isSupervisorOrAdmin(auth()->user());
    }

    public static function canDeleteAny(): bool
    {
        return SolicitudAccess::isSupervisorOrAdmin(auth()->user());
    }

    public static function getEloquentQuery(): Builder
    {
        return SolicitudAccess::scopeQueryForUser(parent::getEloquentQuery(), auth()->user());
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $pendientes = static::getModel()::whereIn('estado', ['Entrada', 'Pendiente_Aprobacion'])->count();
            return $pendientes > 0 ? (string) $pendientes : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /**
     * Pestañas bloqueadas (1..5) según el progreso real del registro.
     */
    public static function getLockedTabs(?SolicitudServicio $record): array
    {
        if ($record === null || !$record->exists) {
            return [2, 3, 4, 5];
        }

        $locked = [];

        if (!$record->tieneDistribucionHabilitada()) {
            $locked[] = 2;
        }
        if (!$record->tieneInstalacionHabilitada()) {
            $locked[] = 3;
        }
        if (!$record->tieneCerradoHabilitado()) {
            $locked[] = 4;
        }
        if (!$record->tieneAnalisisHabilitado()) {
            $locked[] = 5;
        }

        return $locked;
    }

    public static function resolverTabInicial(?SolicitudServicio $record, ?string $solicitado): int
    {
        $slugs = [
            'entrada'            => 1,
            'distribucion'       => 2,
            'instalacion'        => 3,
            'cerrado'            => 4,
            'analisis-posterior' => 5,
        ];

        $tab = $slugs[$solicitado ?? ''] ?? 1;
        $locked = static::getLockedTabs($record);

        if (in_array($tab, $locked, true)) {
            for ($i = $tab - 1; $i >= 1; $i--) {
                if (!in_array($i, $locked, true)) {
                    return $i;
                }
            }
            return 1;
        }

        return $tab;
    }

    public static function generarOtParaSolicitud(SolicitudServicio $solicitud, ?User $actor = null): ?OrdenTrabajo
    {
        if ($solicitud->ordenesTrabajo()->where('tipo_ot', 'campo')->exists()) {
            return null;
        }

        $jefeId = $solicitud->tecnico_id;
        if (!$jefeId && $solicitud->brigada_id) {
            $brigada = $solicitud->relationLoaded('brigada') ? $solicitud->brigada : Brigada::find($solicitud->brigada_id);
            $jefeId = $brigada?->jefe_id;
        }

        $ot = OrdenTrabajo::create([
            'incidencia_id'         => null,
            'solicitud_servicio_id' => $solicitud->id,
            'tipo_ot'               => 'campo',
            'departamento_destino'  => 'Operacion_Instalaciones',
            'especialista_id'       => $jefeId,
            'brigada_id'            => $solicitud->brigada_id,
            'alcance'               => $solicitud->descripcion_ejecucion ?: $solicitud->descripcion,
            'contacto_sitio'        => $solicitud->nombre_contacto,
            'telefono_sitio'        => $solicitud->numero_contacto,
            'creado_por'            => $actor?->id ?? auth()->id(),
        ]);

        return $ot;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\View::make('filament.resources.solicitud-servicio-resource.components.wizard-tab-guard')
                    ->columnSpanFull(),

                Forms\Components\Tabs::make('Flujo de Solicitud')
                    ->extraAttributes(['data-sol-wizard-tabs' => '1'])
                    ->columnSpanFull()
                    ->activeTab(fn (?SolicitudServicio $record) => static::resolverTabInicial($record, request()->query('tab')))
                    ->tabs([
                        // ═══════════════════════════════════════════
                        // 1. ENTRADA
                        // ═══════════════════════════════════════════
                        Forms\Components\Tabs\Tab::make('Entrada')
                            ->id('entrada')
                            ->icon('heroicon-o-inbox-arrow-down')
                            ->schema([
                                Forms\Components\Section::make('Datos Generales')
                                    ->description('Información de contacto y requerimiento inicial.')
                                    ->columns(3)
                                    ->disabled(fn (?SolicitudServicio $record) => !SolicitudAccess::canEditarEntradaGeneral(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\TextInput::make('nombre_contacto')
                                            ->label('Nombre de quien contacta')
                                            ->required()
                                            ->live(debounce: 300)
                                            ->maxLength(150),

                                        Forms\Components\TextInput::make('numero_contacto')
                                            ->label('Número de contacto')
                                            ->tel()
                                            ->required()
                                            ->live(debounce: 300)
                                            ->maxLength(60),

                                        Forms\Components\Select::make('origen_conocimiento')
                                            ->label('¿Por dónde nos conoció?')
                                            ->options(SolicitudServicio::ORIGEN_LABELS)
                                            ->required()
                                            ->live()
                                            ->native(false),

                                        Forms\Components\TextInput::make('titulo')
                                            ->label('Título de la solicitud')
                                            ->required()
                                            ->live(debounce: 300)
                                            ->columnSpan(2)
                                            ->maxLength(255)
                                            ->placeholder('Ej: Instalación de CCTV 16 cámaras y enlace inalámbrico'),

                                        Forms\Components\Select::make('tipo_proyecto_id')
                                            ->label('Tipo de solicitud (proyecto)')
                                            ->relationship('tipoProyecto', 'nombre')
                                            ->searchable()
                                            ->preload()
                                            ->required()
                                            ->live(),

                                        Forms\Components\Select::make('via_contacto')
                                            ->label('Vía de contacto con nosotros')
                                            ->options(SolicitudServicio::VIA_CONTACTO_LABELS)
                                            ->native(false),

                                        Forms\Components\Select::make('prioridad')
                                            ->label('Prioridad')
                                            ->options([
                                                'Baja'    => 'Baja',
                                                'Media'   => 'Media',
                                                'Alta'    => 'Alta',
                                                'Urgente' => 'Urgente',
                                            ])
                                            ->default('Media')
                                            ->native(false),

                                        Forms\Components\DateTimePicker::make('fecha_visita_estimada')
                                            ->label('Fecha de visita de trabajo estimada')
                                            ->native(false),

                                        Forms\Components\Textarea::make('descripcion')
                                            ->label('Breve descripción')
                                            ->rows(3)
                                            ->columnSpanFull()
                                            ->placeholder('Detalle breve de lo que necesita el contacto...'),
                                    ]),

                                Forms\Components\Section::make('Presupuesto y Diseño')
                                    ->description('Activa el interruptor para registrar la visita real, presupuesto inicial estimado, diseño y aprobación del cliente. Solo visible y editable por Supervisores.')
                                    ->visible(fn () => SolicitudAccess::canVerPresupuesto(auth()->user()))
                                    ->disabled(fn (?SolicitudServicio $record) => !SolicitudAccess::canEditarPresupuestoDiseno(auth()->user(), $record))
                                    ->columns(3)
                                    ->schema([
                                        Forms\Components\Toggle::make('tiene_presupuesto_diseno')
                                            ->label('Activar Presupuesto y Diseño')
                                            ->live()
                                            ->inline(false)
                                            ->columnSpan(2),

                                        Forms\Components\Toggle::make('aprobado_cliente')
                                            ->label('¿Aprobado por el cliente?')
                                            ->helperText('Sí = fase Aprobada · No = fase No Aprobada')
                                            ->visible(fn (Get $get) => (bool) $get('tiene_presupuesto_diseno'))
                                            ->live()
                                            ->inline(false),

                                        Forms\Components\DateTimePicker::make('fecha_visita_real')
                                            ->label('Fecha real de visita')
                                            ->visible(fn (Get $get) => (bool) $get('tiene_presupuesto_diseno'))
                                            ->required(fn (Get $get) => SolicitudAccess::canEditarPresupuestoDiseno(auth()->user()) && (bool) $get('tiene_presupuesto_diseno'))
                                            ->live()
                                            ->native(false),

                                        Forms\Components\Select::make('alcance_tipo')
                                            ->label('Alcance según percepción del supervisor')
                                            ->options(SolicitudServicio::ALCANCE_LABELS)
                                            ->visible(fn (Get $get) => (bool) $get('tiene_presupuesto_diseno'))
                                            ->native(false),

                                        Forms\Components\TextInput::make('geolocalizacion')
                                            ->label('Geolocalización del lugar')
                                            ->placeholder('Ej: 23.1136, -82.3666 o enlace de mapa')
                                            ->visible(fn (Get $get) => (bool) $get('tiene_presupuesto_diseno')),

                                        Forms\Components\Fieldset::make('Presupuesto Inicial (Estimado)')
                                            ->visible(fn (Get $get) => (bool) $get('tiene_presupuesto_diseno'))
                                            ->columns(4)
                                            ->schema([
                                                Forms\Components\TextInput::make('presupuesto_inicial_equipos')
                                                    ->label('Equipos ($)')
                                                    ->numeric()
                                                    ->prefix('$')
                                                    ->default(0)
                                                    ->live(debounce: 250)
                                                    ->required(fn (Get $get) => SolicitudAccess::canEditarPresupuestoDiseno(auth()->user()) && (bool) $get('tiene_presupuesto_diseno')),

                                                Forms\Components\TextInput::make('presupuesto_inicial_mano_obra')
                                                    ->label('Mano de Obra ($)')
                                                    ->numeric()
                                                    ->prefix('$')
                                                    ->default(0)
                                                    ->live(debounce: 250)
                                                    ->required(fn (Get $get) => SolicitudAccess::canEditarPresupuestoDiseno(auth()->user()) && (bool) $get('tiene_presupuesto_diseno')),

                                                Forms\Components\TextInput::make('presupuesto_inicial_materiales')
                                                    ->label('Materiales ($)')
                                                    ->numeric()
                                                    ->prefix('$')
                                                    ->default(0)
                                                    ->live(debounce: 250)
                                                    ->required(fn (Get $get) => SolicitudAccess::canEditarPresupuestoDiseno(auth()->user()) && (bool) $get('tiene_presupuesto_diseno')),

                                                Forms\Components\Placeholder::make('presupuesto_inicial_total_preview')
                                                    ->label('Total Inicial Estimado')
                                                    ->content(function (Get $get) {
                                                        $total = (float) ($get('presupuesto_inicial_equipos') ?? 0)
                                                            + (float) ($get('presupuesto_inicial_mano_obra') ?? 0)
                                                            + (float) ($get('presupuesto_inicial_materiales') ?? 0);
                                                        return '$' . number_format($total, 2);
                                                    }),
                                            ]),

                                        Forms\Components\Textarea::make('descripcion_ejecucion')
                                            ->label('Descripción de la ejecución del proyecto')
                                            ->rows(3)
                                            ->columnSpanFull()
                                            ->visible(fn (Get $get) => (bool) $get('tiene_presupuesto_diseno'))
                                            ->required(fn (Get $get) => SolicitudAccess::canEditarPresupuestoDiseno(auth()->user()) && (bool) $get('tiene_presupuesto_diseno'))
                                            ->live(debounce: 300),

                                        Forms\Components\FileUpload::make('planos_diseno')
                                            ->label('Planos del diseño')
                                            ->multiple()
                                            ->disk('public')
                                            ->directory('solicitudes/planos')
                                            ->openable()
                                            ->downloadable()
                                            ->columnSpanFull()
                                            ->visible(fn (Get $get) => (bool) $get('tiene_presupuesto_diseno')),
                                    ]),
                            ]),

                        // ═══════════════════════════════════════════
                        // 2. DISTRIBUCIÓN
                        // ═══════════════════════════════════════════
                        Forms\Components\Tabs\Tab::make('Distribución')
                            ->id('distribucion')
                            ->icon(fn (?SolicitudServicio $record) => in_array(2, static::getLockedTabs($record), true) ? 'heroicon-o-lock-closed' : 'heroicon-o-paper-airplane')
                            ->disabled(fn (?SolicitudServicio $record) => in_array(2, static::getLockedTabs($record), true))
                            ->schema([
                                Forms\Components\Section::make('Datos Generales de Distribución y Pre-orden de Despacho')
                                    ->description('El interruptor y selección de brigada colocan la solicitud en Asignada o No Asignada. Solo editable por Supervisor.')
                                    ->columns(3)
                                    ->disabled(fn (?SolicitudServicio $record) => in_array(2, static::getLockedTabs($record), true) || !SolicitudAccess::canEditarDistribucionGeneral(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Toggle::make('asignar_brigada')
                                            ->label('¿Asignar brigada ahora?')
                                            ->helperText('Sí = Asignada · No = No Asignada (los técnicos podrán tomarla)')
                                            ->live()
                                            ->inline(false),

                                        Forms\Components\Select::make('brigada_id')
                                            ->label('Seleccionar brigada')
                                            ->relationship('brigada', 'nombre', fn (Builder $q) => $q->where('activa', true))
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->required(fn (?SolicitudServicio $record, Get $get) => $record !== null
                                                && $record->tieneDistribucionHabilitada()
                                                && SolicitudAccess::canEditarDistribucionGeneral(auth()->user(), $record)
                                                && (bool) $get('asignar_brigada'))
                                            ->visible(fn (Get $get) => (bool) $get('asignar_brigada')),

                                        Forms\Components\Select::make('supervisor_id')
                                            ->label('Seleccionar supervisor')
                                            ->relationship('supervisor', 'name')
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->required(fn (?SolicitudServicio $record) => $record !== null
                                                && $record->tieneDistribucionHabilitada()
                                                && SolicitudAccess::canEditarDistribucionGeneral(auth()->user(), $record)),

                                        Forms\Components\Select::make('comercial_id')
                                            ->label('Seleccionar comercial')
                                            ->relationship('comercial', 'name')
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->required(fn (?SolicitudServicio $record) => $record !== null
                                                && $record->tieneDistribucionHabilitada()
                                                && SolicitudAccess::canEditarDistribucionGeneral(auth()->user(), $record)),

                                        Forms\Components\Repeater::make('equipamiento_preorden')
                                            ->label('Lista de equipamiento (Pre-orden de despacho)')
                                            ->defaultItems(0)
                                            ->columnSpanFull()
                                            ->columns(4)
                                            ->addActionLabel('Agregar equipo')
                                            ->schema([
                                                Forms\Components\TextInput::make('nombre')
                                                    ->label('Equipo')
                                                    ->columnSpan(2)
                                                    ->required(fn (?SolicitudServicio $record) => $record !== null && $record->tieneDistribucionHabilitada()),
                                                Forms\Components\TextInput::make('cantidad')
                                                    ->label('Cant.')
                                                    ->numeric()
                                                    ->default(1),
                                                Forms\Components\TextInput::make('notas')
                                                    ->label('Especificaciones / Notas'),
                                            ]),

                                        Forms\Components\Repeater::make('materiales_preorden')
                                            ->label('Lista de materiales (Pre-orden de despacho)')
                                            ->defaultItems(0)
                                            ->columnSpanFull()
                                            ->columns(4)
                                            ->addActionLabel('Agregar material')
                                            ->schema([
                                                Forms\Components\TextInput::make('nombre')
                                                    ->label('Material')
                                                    ->columnSpan(2)
                                                    ->required(fn (?SolicitudServicio $record) => $record !== null && $record->tieneDistribucionHabilitada()),
                                                Forms\Components\TextInput::make('cantidad')
                                                    ->label('Cant.')
                                                    ->numeric()
                                                    ->default(1),
                                                Forms\Components\TextInput::make('notas')
                                                    ->label('Unidad / Notas'),
                                            ]),
                                    ]),

                                Forms\Components\Section::make('Ficha de Cliente')
                                    ->description('Editable por Comercial y Supervisor. Puedes crear un nuevo cliente directamente desde el botón "+" o abrir el módulo de clientes.')
                                    ->columns(3)
                                    ->disabled(fn (?SolicitudServicio $record) => in_array(2, static::getLockedTabs($record), true) || !SolicitudAccess::canEditarFichaCliente(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Select::make('cliente_id')
                                            ->label('Seleccionar cliente')
                                            ->relationship('cliente', 'nombre')
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->required(fn (?SolicitudServicio $record) => $record !== null
                                                && $record->tieneDistribucionHabilitada()
                                                && SolicitudAccess::canEditarFichaCliente(auth()->user(), $record))
                                            ->afterStateUpdated(fn (Set $set) => $set('cliente_ubicacion_id', null))
                                            ->createOptionForm(fn () => IncidenciaResource::getQuickClienteFormSchema())
                                            ->createOptionUsing(fn (array $data) => IncidenciaResource::createQuickCliente($data))
                                            ->helperText(fn () => new HtmlString(
                                                '¿Cliente nuevo? Usa el botón <strong>+</strong> o <a href="' . e(ClienteResource::getUrl('create')) . '" target="_blank" class="text-primary-500 underline">crear cliente completo</a>.'
                                            )),

                                        Forms\Components\Select::make('cliente_ubicacion_id')
                                            ->label('Ubicación / Sede (opcional)')
                                            ->options(function (Get $get) {
                                                $clienteId = $get('cliente_id');
                                                if (!$clienteId) {
                                                    return [];
                                                }
                                                return ClienteUbicacion::where('cliente_id', $clienteId)->pluck('nombre', 'id');
                                            })
                                            ->searchable()
                                            ->preload(),

                                        Forms\Components\Select::make('tipo_cliente')
                                            ->label('Tipo de cliente')
                                            ->options(SolicitudServicio::TIPO_CLIENTE_LABELS)
                                            ->native(false),
                                    ]),
                            ]),

                        // ═══════════════════════════════════════════
                        // 3. INSTALACIÓN (Idéntico a Intervención en Campo de Incidencias)
                        // ═══════════════════════════════════════════
                        Forms\Components\Tabs\Tab::make('Instalación')
                            ->id('instalacion')
                            ->icon(fn (?SolicitudServicio $record) => in_array(3, static::getLockedTabs($record), true) ? 'heroicon-o-lock-closed' : 'heroicon-o-wrench-screwdriver')
                            ->disabled(fn (?SolicitudServicio $record) => in_array(3, static::getLockedTabs($record), true))
                            ->schema([
                                Forms\Components\Section::make('Checklist de Intervención')
                                    ->description('Se incluye automáticamente en la Orden de Trabajo de Instalación.')
                                    ->disabled(fn (?SolicitudServicio $record) => in_array(3, static::getLockedTabs($record), true) || !SolicitudAccess::canEditarInstalacion(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Repeater::make('checklist_intervencion')
                                            ->label('Pasos Ejecutados y Pruebas')
                                            ->defaultItems(0)
                                            ->schema([
                                                Forms\Components\TextInput::make('paso')
                                                    ->label('Paso / Verificación')
                                                    ->required(fn (?SolicitudServicio $record) => $record !== null && $record->tieneInstalacionHabilitada())
                                                    ->columnSpan(2),
                                                Forms\Components\Toggle::make('completado')
                                                    ->label('Hecho')
                                                    ->inline(false),
                                                Forms\Components\TextInput::make('notas')
                                                    ->label('Observación')
                                                    ->columnSpan(2),
                                            ])
                                            ->columns(5)
                                            ->addActionLabel('Agregar paso'),
                                    ]),

                                Forms\Components\Section::make('Registro de Materiales y Repuestos Utilizados')
                                    ->description('Los materiales registrados ajustan el presupuesto inicial para conformar el presupuesto final (visible solo para Supervisores).')
                                    ->disabled(fn (?SolicitudServicio $record) => in_array(3, static::getLockedTabs($record), true) || !SolicitudAccess::canEditarInstalacion(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Repeater::make('materiales_usados')
                                            ->label('Repuestos / Materiales (con serial)')
                                            ->defaultItems(0)
                                            ->schema([
                                                Forms\Components\TextInput::make('nombre')
                                                    ->label('Material / Repuesto')
                                                    ->required(fn (?SolicitudServicio $record) => $record !== null && $record->tieneInstalacionHabilitada())
                                                    ->columnSpan(2),
                                                Forms\Components\TextInput::make('serial')
                                                    ->label('Serial / Lote'),
                                                Forms\Components\TextInput::make('cantidad')
                                                    ->label('Cant.')
                                                    ->numeric()
                                                    ->default(1),
                                                Forms\Components\TextInput::make('costo_unitario')
                                                    ->label('Costo Unit. ($)')
                                                    ->numeric()
                                                    ->default(0)
                                                    ->visible(fn () => SolicitudAccess::canVerPresupuesto(auth()->user())),
                                            ])
                                            ->columns(5)
                                            ->addActionLabel('Agregar material'),
                                    ]),

                                Forms\Components\Section::make('Evidencia Fotográfica Obligatoria (Antes / Después) y Acta de Conformidad')
                                    ->columns(2)
                                    ->disabled(fn (?SolicitudServicio $record) => in_array(3, static::getLockedTabs($record), true) || !SolicitudAccess::canEditarInstalacion(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\FileUpload::make('fotos_antes')
                                            ->label('Fotos ANTES de la instalación')
                                            ->image()
                                            ->multiple()
                                            ->live()
                                            ->required(fn (?SolicitudServicio $record) => $record !== null && $record->tieneInstalacionHabilitada() && SolicitudAccess::canEditarInstalacion(auth()->user(), $record))
                                            ->disk('public')
                                            ->directory('solicitudes/fotos-antes')
                                            ->openable()
                                            ->downloadable(),

                                        Forms\Components\FileUpload::make('fotos_despues')
                                            ->label('Fotos DESPUÉS y etiquetado')
                                            ->image()
                                            ->multiple()
                                            ->live()
                                            ->required(fn (?SolicitudServicio $record) => $record !== null && $record->tieneInstalacionHabilitada() && SolicitudAccess::canEditarInstalacion(auth()->user(), $record))
                                            ->disk('public')
                                            ->directory('solicitudes/fotos-despues')
                                            ->openable()
                                            ->downloadable(),

                                        Forms\Components\Select::make('acta_conformidad_estado')
                                            ->label('Estado del Acta de Conformidad')
                                            ->options([
                                                'pendiente'   => 'Pendiente',
                                                'conforme'    => 'Conforme (Firmada)',
                                                'no_conforme' => 'No Conforme (Con observaciones)',
                                            ])
                                            ->default('pendiente')
                                            ->live()
                                            ->native(false),

                                        Forms\Components\TextInput::make('acta_conformidad_firma_nombre')
                                            ->label('Responsable que Firma en Sitio'),

                                        Forms\Components\FileUpload::make('acta_conformidad_archivo')
                                            ->label('Evidencia del Acta de Conformidad (Escaneo / Foto)')
                                            ->live()
                                            ->required(fn (?SolicitudServicio $record, Get $get) => $record !== null && $record->tieneInstalacionHabilitada() && in_array($get('acta_conformidad_estado'), ['conforme', 'no_conforme'], true))
                                            ->disk('public')
                                            ->directory('solicitudes/actas')
                                            ->openable()
                                            ->downloadable(),

                                        Forms\Components\Toggle::make('resuelta_primera_visita')
                                            ->label('¿Instalación concluida en primera visita?'),

                                        Forms\Components\Textarea::make('acta_conformidad_notas')
                                            ->label('Notas del Acta / No Conformidad')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                    ]),

                                Forms\Components\Section::make('Segunda Intervención y Escalamiento a Nivel 3')
                                    ->columns(2)
                                    ->disabled(fn (?SolicitudServicio $record) => in_array(3, static::getLockedTabs($record), true) || !SolicitudAccess::canEditarInstalacion(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Toggle::make('requiere_segunda_intervencion')
                                            ->label('¿Requiere segunda intervención?')
                                            ->live(),

                                        Forms\Components\Toggle::make('escalada_nivel_3')
                                            ->label('¿Escalar a Nivel 3 (Inversiones / Desarrollo Tecnológico)?')
                                            ->live(),

                                        Forms\Components\Select::make('nivel_3_departamento')
                                            ->label('Área Nivel 3')
                                            ->options(Incidencia::NIVEL_3_LABELS)
                                            ->live()
                                            ->required(fn (?SolicitudServicio $record, Get $get) => $record !== null && $record->tieneInstalacionHabilitada() && (bool) $get('escalada_nivel_3'))
                                            ->visible(fn (Get $get) => (bool) $get('escalada_nivel_3'))
                                            ->native(false)
                                            ->columnSpanFull(),

                                        Forms\Components\Textarea::make('nivel_3_notas')
                                            ->label('Motivo / Alcance de Segunda Intervención o Escalamiento Nivel 3')
                                            ->rows(2)
                                            ->columnSpanFull()
                                            ->visible(fn (Get $get) => (bool) $get('escalada_nivel_3') || (bool) $get('requiere_segunda_intervencion')),
                                    ]),
                            ]),

                        // ═══════════════════════════════════════════
                        // 4. CERRADO
                        // ═══════════════════════════════════════════
                        Forms\Components\Tabs\Tab::make('Cerrado')
                            ->id('cerrado')
                            ->icon(fn (?SolicitudServicio $record) => in_array(4, static::getLockedTabs($record), true) ? 'heroicon-o-lock-closed' : 'heroicon-o-check-badge')
                            ->disabled(fn (?SolicitudServicio $record) => in_array(4, static::getLockedTabs($record), true))
                            ->schema([
                                Forms\Components\Section::make('Técnico (Jefe de Brigada) / Especialista · Observaciones Técnicas')
                                    ->columns(2)
                                    ->disabled(fn (?SolicitudServicio $record) => in_array(4, static::getLockedTabs($record), true) || !SolicitudAccess::canEditarCierreTecnico(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Textarea::make('causa_raiz_definitiva')
                                            ->label('Observaciones Técnicas / Contingencias Encontradas')
                                            ->rows(3),

                                        Forms\Components\Textarea::make('solucion')
                                            ->label('Trabajo Ejecutado / Solución Aplicada')
                                            ->rows(3),

                                        Forms\Components\DateTimePicker::make('fecha_resolucion')
                                            ->label('Fecha y Hora de Culminación Técnica')
                                            ->native(false),

                                        Forms\Components\DatePicker::make('proximo_mantenimiento')
                                            ->label('Próximo Mantenimiento Recomendado')
                                            ->native(false),
                                    ]),

                                Forms\Components\Section::make('Comercial · Observación sobre la Instalación')
                                    ->description('El rol Comercial únicamente registra su observación sobre la instalación en esta ventana.')
                                    ->disabled(fn (?SolicitudServicio $record) => in_array(4, static::getLockedTabs($record), true) || !SolicitudAccess::canEditarCierreComercial(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Textarea::make('observaciones_cierre_comercial')
                                            ->label('Observación Comercial sobre la Instalación')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ]),

                                Forms\Components\Section::make('Supervisor · Presupuesto Final, Costos y Dictamen')
                                    ->description('Exclusivo de Supervisión. El presupuesto final se conforma con el presupuesto inicial ajustado por los materiales reales utilizados y gastos operativos.')
                                    ->visible(fn () => SolicitudAccess::canVerPresupuesto(auth()->user()))
                                    ->disabled(fn (?SolicitudServicio $record) => in_array(4, static::getLockedTabs($record), true) || !SolicitudAccess::canEditarCierreSupervisor(auth()->user()))
                                    ->columns(4)
                                    ->schema([
                                        Forms\Components\Placeholder::make('resumen_presupuesto_inicial')
                                            ->label('Presupuesto Inicial')
                                            ->content(fn (?SolicitudServicio $record) => '$' . number_format((float) ($record?->calcularPresupuestoInicial() ?? 0), 2)),

                                        Forms\Components\Placeholder::make('resumen_materiales_reales')
                                            ->label('Materiales Reales Usados')
                                            ->content(fn (?SolicitudServicio $record) => '$' . number_format((float) ($record?->calcularPresupuestoFinal()['presupuesto_final_materiales'] ?? 0), 2)),

                                        Forms\Components\Placeholder::make('resumen_presupuesto_final')
                                            ->label('Presupuesto Final Total')
                                            ->content(fn (?SolicitudServicio $record) => '$' . number_format((float) ($record?->calcularPresupuestoFinal()['presupuesto_final'] ?? 0), 2)),

                                        Forms\Components\Placeholder::make('descargar_presupuesto_link')
                                            ->label('Documento')
                                            ->content(fn (?SolicitudServicio $record) => $record
                                                ? new HtmlString('<a href="' . e(route('solicitudes.presupuesto-final.pdf', $record)) . '" target="_blank" class="fi-btn inline-flex items-center gap-1 rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-500">Descargar Presupuesto Final (PDF)</a>')
                                                : 'Guarda primero'),

                                        Forms\Components\TextInput::make('gasto_transporte')
                                            ->label('Transporte ($)')
                                            ->numeric()
                                            ->prefix('$')
                                            ->default(0),

                                        Forms\Components\TextInput::make('gasto_almuerzo')
                                            ->label('Almuerzo / Dieta ($)')
                                            ->numeric()
                                            ->prefix('$')
                                            ->default(0),

                                        Forms\Components\TextInput::make('costo_estimado')
                                            ->label('Materiales ($)')
                                            ->numeric()
                                            ->prefix('$')
                                            ->default(0),

                                        Forms\Components\TextInput::make('monto_facturado')
                                            ->label('Facturado al Cliente ($)')
                                            ->numeric()
                                            ->prefix('$'),

                                        Forms\Components\Textarea::make('detalle_gastos')
                                            ->label('Detalle de Gastos Operativos')
                                            ->columnSpanFull()
                                            ->rows(2),

                                        Forms\Components\Toggle::make('conformidad_cliente')
                                            ->label('Conformidad del cliente')
                                            ->default(false),

                                        Forms\Components\Select::make('confirmacion_cliente_via')
                                            ->label('Canal de Confirmación')
                                            ->options([
                                                'firma_sitio' => 'Firma en Sitio',
                                                'whatsapp'    => 'WhatsApp / Chatwoot',
                                                'llamada'     => 'Llamada Telefónica',
                                                'correo'      => 'Correo Electrónico',
                                            ])
                                            ->native(false)
                                            ->columnSpan(3),

                                        Forms\Components\Textarea::make('notas_supervisor')
                                            ->label('Dictamen Final del Supervisor')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        // ═══════════════════════════════════════════
                        // 5. ANÁLISIS POSTERIOR
                        // ═══════════════════════════════════════════
                        Forms\Components\Tabs\Tab::make('Análisis Posterior')
                            ->id('analisis-posterior')
                            ->icon(fn (?SolicitudServicio $record) => in_array(5, static::getLockedTabs($record), true) ? 'heroicon-o-lock-closed' : 'heroicon-o-light-bulb')
                            ->disabled(fn (?SolicitudServicio $record) => in_array(5, static::getLockedTabs($record), true))
                            ->schema([
                                Forms\Components\Section::make('Análisis Posterior y Base de Conocimiento')
                                    ->description('Captura de problemáticas durante el proceso, nuevas soluciones e incremento de la base de conocimiento.')
                                    ->columns(2)
                                    ->disabled(fn (?SolicitudServicio $record) => in_array(5, static::getLockedTabs($record), true) || !SolicitudAccess::canEditarAnalisisPosterior(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Toggle::make('postmortem_completado')
                                            ->label('Análisis Posterior completado'),

                                        Forms\Components\Toggle::make('es_reincidente')
                                            ->label('¿Problemática reincidente?'),

                                        Forms\Components\Textarea::make('problematicas_proceso')
                                            ->label('Problemáticas durante el proceso')
                                            ->rows(3)
                                            ->required(fn (?SolicitudServicio $record) => $record !== null && $record->tieneAnalisisHabilitado()),

                                        Forms\Components\Textarea::make('nuevas_soluciones')
                                            ->label('Nuevas soluciones aplicadas')
                                            ->rows(3),

                                        Forms\Components\Textarea::make('leccion_aprendida')
                                            ->label('Lección Aprendida')
                                            ->rows(3),

                                        Forms\Components\Textarea::make('accion_correctiva')
                                            ->label('Acción Correctiva')
                                            ->rows(3),

                                        Forms\Components\Select::make('postmortem_responsable_id')
                                            ->label('Responsable del análisis')
                                            ->relationship('postmortemResponsable', 'name')
                                            ->searchable()
                                            ->preload(),

                                        Forms\Components\Toggle::make('actualizo_base_conocimiento')
                                            ->label('¿Incrementar Base de Conocimiento (KB)?')
                                            ->live(),

                                        Forms\Components\TextInput::make('kb_titulo')
                                            ->label('Título del Artículo / Procedimiento (KB)')
                                            ->required(fn (?SolicitudServicio $record, Get $get) => $record !== null && $record->tieneAnalisisHabilitado() && (bool) $get('actualizo_base_conocimiento'))
                                            ->visible(fn (Get $get) => (bool) $get('actualizo_base_conocimiento'))
                                            ->columnSpanFull(),

                                        Forms\Components\Textarea::make('kb_procedimiento')
                                            ->label('Procedimiento / Conocimiento Nuevo (KB)')
                                            ->required(fn (?SolicitudServicio $record, Get $get) => $record !== null && $record->tieneAnalisisHabilitado() && (bool) $get('actualizo_base_conocimiento'))
                                            ->visible(fn (Get $get) => (bool) $get('actualizo_base_conocimiento'))
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        Forms\Components\Textarea::make('propuesta_mejora')
                                            ->label('Propuesta de Mejora')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('codigo')
                    ->label('Código')
                    ->weight('font-bold')
                    ->searchable()
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('estado')
                    ->label('Fase')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'Entrada', 'Pendiente_Aprobacion' => 'gray',
                        'Aprobada'                        => 'info',
                        'No_Aprobada', 'Rechazada'        => 'danger',
                        'Asignada'                        => 'primary',
                        'No_Asignada', 'Instalacion'      => 'warning',
                        'Cerrada', 'Analisis_Posterior', 'Convertida_Proyecto' => 'success',
                        default                           => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => SolicitudServicio::ESTADO_LABELS[$state] ?? match ($state) {
                        'Pendiente_Aprobacion' => 'Entrada',
                        'Rechazada'            => 'No Aprobada',
                        'Convertida_Proyecto'  => 'Proyecto Creado',
                        default                => (string) $state,
                    }),

                Tables\Columns\TextColumn::make('titulo')
                    ->label('Título')
                    ->searchable()
                    ->limit(32)
                    ->tooltip(fn ($record) => $record->titulo),

                Tables\Columns\TextColumn::make('nombre_contacto')
                    ->label('Contacto')
                    ->searchable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('cliente.nombre')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Sin asignar'),

                Tables\Columns\TextColumn::make('tipoProyecto.nombre')
                    ->label('Tipo')
                    ->placeholder('General'),

                Tables\Columns\TextColumn::make('brigada.nombre')
                    ->label('Brigada')
                    ->placeholder('Sin asignar')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('presupuesto_estimado')
                    ->label('Presupuesto Ini.')
                    ->money('USD')
                    ->sortable()
                    ->placeholder('$0.00')
                    ->visible(fn () => SolicitudAccess::canVerPresupuesto(auth()->user())),

                Tables\Columns\TextColumn::make('presupuesto_final')
                    ->label('Presupuesto Final')
                    ->money('USD')
                    ->sortable()
                    ->placeholder('$0.00')
                    ->visible(fn () => SolicitudAccess::canVerPresupuesto(auth()->user())),

                Tables\Columns\TextColumn::make('comercial.name')
                    ->label('Comercial')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('estado')
                    ->label('Fase')
                    ->options(SolicitudServicio::ESTADO_LABELS),
                Tables\Filters\SelectFilter::make('cliente_id')
                    ->relationship('cliente', 'nombre')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\Action::make('tomar_solicitud')
                    ->label('Tomar')
                    ->icon('heroicon-m-hand-raised')
                    ->color('warning')
                    ->visible(fn (SolicitudServicio $record) => SolicitudAccess::canTomarSolicitud(auth()->user(), $record))
                    ->requiresConfirmation()
                    ->modalHeading('Tomar solicitud no asignada')
                    ->modalDescription('Se te asignará esta solicitud y se generará su Orden de Trabajo de Instalación.')
                    ->action(function (SolicitudServicio $record) {
                        $user = auth()->user();
                        if (!$user || !SolicitudAccess::canTomarSolicitud($user, $record)) {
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

                        static::generarOtParaSolicitud($record, $user);

                        Notification::make()
                            ->title("Solicitud {$record->codigo} tomada")
                            ->body('Quedó asignada a ti y lista para Instalación.')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('descargar_presupuesto')
                    ->label('PDF Final')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->color('info')
                    ->url(fn (SolicitudServicio $record) => route('solicitudes.presupuesto-final.pdf', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (SolicitudServicio $record) => SolicitudAccess::canDescargarPresupuestoFinal(auth()->user(), $record)),

                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => SolicitudAccess::isSupervisorOrAdmin(auth()->user())),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListSolicitudServicios::route('/'),
            'create' => Pages\CreateSolicitudServicio::route('/create'),
            'edit'   => Pages\EditSolicitudServicio::route('/{record}/edit'),
        ];
    }
}
