<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IncidenciaResource\Pages;
use App\Filament\Resources\IncidenciaResource\RelationManagers;
use App\Models\Cliente;
use App\Models\ClienteUbicacion;
use App\Models\Incidencia;
use App\Models\OrdenTrabajo;
use App\Models\Servicio;
use App\Models\User;
use App\Services\IncidenciaNotificationService;
use App\Support\IncidenciaAccess;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class IncidenciaResource extends Resource
{
    protected static ?string $model = Incidencia::class;
    protected static ?string $navigationGroup = 'Operaciones';
    protected static ?string $navigationLabel = 'Incidencias';
    protected static ?string $modelLabel = 'Incidencia';
    protected static ?string $pluralModelLabel = 'Incidencias';
    protected static ?string $navigationIcon = 'heroicon-o-exclamation-circle';
    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['ordenesTrabajo', 'documentos']);
        return IncidenciaAccess::scopeQueryForUser($query, auth()->user());
    }

    public static function canCreate(): bool
    {
        return IncidenciaAccess::canCrear(auth()->user());
    }

    /**
     * Devuelve la lista de usuarios operativos (Técnicos, Especialistas, Supervisores y Administradores).
     */
    public static function getUsuariosOperativosQuery(): Builder
    {
        $rolesValidos = [
            'Técnico', 'tecnico', 'Tecnico',
            'Especialista', 'especialista',
            'Supervisor', 'supervisor',
            'Administrador', 'admin', 'superadmin',
        ];

        return User::query()
            ->where('activo', true)
            ->where(function (Builder $q) use ($rolesValidos) {
                $q->whereHas('roles', fn ($r) => $r->whereIn('name', $rolesValidos))
                    ->orWhereDoesntHave('roles');
            })
            ->orderBy('name');
    }

    /**
     * Usuarios que pueden figurar como responsables en Asignación (incluye Comercial para diagnóstico remoto).
     */
    public static function getUsuariosAsignablesQuery(): Builder
    {
        $rolesValidos = [
            'Técnico', 'tecnico', 'Tecnico',
            'Especialista', 'especialista',
            'Comercial', 'comercial',
            'Supervisor', 'supervisor',
            'Administrador', 'admin', 'superadmin',
        ];

        return User::query()
            ->where('activo', true)
            ->where(function (Builder $q) use ($rolesValidos) {
                $q->whereHas('roles', fn ($r) => $r->whereIn('name', $rolesValidos))
                    ->orWhereDoesntHave('roles');
            })
            ->orderBy('name');
    }

    /**
     * Solo Supervisor o Administrador tienen control total sobre todos los cambios de estado.
     * (Comercial y Técnico tienen transiciones acotadas validadas en IncidenciaAccess::canCambiarEstado.)
     */
    public static function canCambiarEstado(?User $user = null): bool
    {
        return IncidenciaAccess::isSupervisorOrAdmin($user ?? auth()->user());
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = Incidencia::whereNotIn('estado', ['Resuelta', 'Revisada_Supervisor', 'Cerrada', 'Cancelada'])->count();
            return $count > 0 ? (string) $count : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        try {
            $criticasOVencidas = Incidencia::whereNotIn('estado', ['Resuelta', 'Revisada_Supervisor', 'Cerrada', 'Cancelada'])
                ->where(function ($q) {
                    $q->where('prioridad', 'Critica')
                        ->orWhere(function ($sub) {
                            $sub->whereNotNull('fecha_limite')->where('fecha_limite', '<', now());
                        })
                        ->orWhere(function ($sub) {
                            $sub->where('estado', 'Registro_Diferido')
                                ->whereNotNull('limite_formalizacion_at')
                                ->where('limite_formalizacion_at', '<', now());
                        });
                })->exists();

            return $criticasOVencidas ? 'danger' : 'warning';
        } catch (\Throwable $e) {
            return 'warning';
        }
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Incidencias activas (incluye avisos de vía directa por formalizar ≤24h)';
    }

    /**
     * Esquema compacto para crear un cliente nuevo sin salir del formulario de incidencia.
     */
    public static function getQuickClienteFormSchema(): array
    {
        return [
            Forms\Components\Grid::make(2)
                ->schema([
                    Forms\Components\Select::make('tipo_persona')
                        ->label('Tipo de persona')
                        ->options([
                            'juridica' => 'Jurídica (Empresa / Negocio)',
                            'natural'  => 'Natural (Particular)',
                        ])
                        ->default('juridica')
                        ->required(),

                    Forms\Components\TextInput::make('telefono')
                        ->label('Teléfono principal')
                        ->tel()
                        ->placeholder('Ej: 52345678')
                        ->maxLength(20),
                ]),

            Forms\Components\TextInput::make('nombre')
                ->label('Nombre / Razón social')
                ->placeholder('Ej: Restaurante El Mirador / Juan Pérez')
                ->required()
                ->maxLength(255),

            Forms\Components\Grid::make(2)
                ->schema([
                    Forms\Components\TextInput::make('nombre_comercial')
                        ->label('Nombre comercial (opcional)')
                        ->maxLength(255),

                    Forms\Components\TextInput::make('email')
                        ->label('Correo (opcional)')
                        ->email()
                        ->maxLength(255),
                ]),

            Forms\Components\Grid::make(2)
                ->schema([
                    Forms\Components\TextInput::make('ubicacion_nombre')
                        ->label('Primera sede / ubicación (opcional)')
                        ->placeholder('Ej: Casa / Sede Principal')
                        ->maxLength(255),

                    Forms\Components\Select::make('ubicacion_tipo')
                        ->label('Tipo de sede')
                        ->options([
                            'negocio'     => 'Negocio',
                            'residencial' => 'Residencia',
                        ])
                        ->default('negocio'),
                ]),

            Forms\Components\TextInput::make('direccion')
                ->label('Dirección (opcional)')
                ->maxLength(255),
        ];
    }

    /**
     * Crea un cliente rápido con código correlativo CLI-YYYY-N y sede inicial opcional.
     */
    public static function createQuickCliente(array $data): int
    {
        $year = now()->year;
        $codigos = Cliente::where('codigo', 'like', "CLI-{$year}-%")->pluck('codigo');
        $maxId = 0;
        foreach ($codigos as $cod) {
            if (preg_match("/^CLI-{$year}-(\d+)$/", (string) $cod, $matches)) {
                $maxId = max($maxId, (int) $matches[1]);
            }
        }
        $codigo = "CLI-{$year}-" . ($maxId + 1);

        $cliente = Cliente::create([
            'codigo'           => $codigo,
            'tipo_persona'     => $data['tipo_persona'] ?? 'juridica',
            'nombre'           => trim($data['nombre']),
            'nombre_comercial' => !empty($data['nombre_comercial']) ? trim($data['nombre_comercial']) : null,
            'telefono'         => !empty($data['telefono']) ? trim($data['telefono']) : null,
            'email'            => !empty($data['email']) ? trim($data['email']) : null,
            'direccion'        => !empty($data['direccion']) ? trim($data['direccion']) : null,
            'activo'           => true,
        ]);

        if (!empty($data['ubicacion_nombre'])) {
            ClienteUbicacion::create([
                'cliente_id'        => $cliente->id,
                'nombre'            => trim($data['ubicacion_nombre']),
                'tipo'              => $data['ubicacion_tipo'] ?? 'negocio',
                'direccion'         => $cliente->direccion,
                'contacto_nombre'   => $cliente->nombre,
                'contacto_telefono' => $cliente->telefono,
                'activo'            => true,
            ]);
        }

        return $cliente->id;
    }

    /**
     * Devuelve los índices (1..6) de las pestañas bloqueadas porque faltan obligatorios de la etapa anterior.
     */
    public static function getLockedTabs(?Incidencia $record): array
    {
        if ($record === null) {
            return [2, 3, 4, 5, 6];
        }

        $locked = [];
        if (!$record->tieneEntradaCompleta()) {
            $locked[] = 2;
        }
        if (!$record->tieneEntradaCompleta() || !$record->tieneAsignacionBaseCompleta()) {
            $locked[] = 3;
        }
        if (!$record->tieneCampoHabilitado()) {
            $locked[] = 4;
        }
        if (!$record->tieneCierreHabilitado()) {
            $locked[] = 5;
        }
        if ($record->estado !== 'Cerrada') {
            $locked[] = 6;
        }

        return $locked;
    }

    /**
     * Impide abrir una pestaña bloqueada manipulando el parámetro ?tab= en la URL.
     */
    public static function resolverTabInicial(?Incidencia $record, ?string $tabQuery): int
    {
        $requested = match ($tabQuery) {
            'asignacion'     => 2,
            'diagnostico'    => 3,
            'campo'          => 4,
            'cierre'         => 5,
            'post-incidente' => 6,
            default          => 1,
        };

        $locked = static::getLockedTabs($record);
        if (!in_array($requested, $locked, true)) {
            return $requested;
        }

        for ($i = $requested - 1; $i >= 1; $i--) {
            if (!in_array($i, $locked, true)) {
                return $i;
            }
        }

        return 1;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\View::make('filament.resources.incidencia-resource.components.wizard-tab-guard')
                    ->columnSpanFull(),

                Forms\Components\Tabs::make('FlujoIncidencia')
                    ->columnSpanFull()
                    ->extraAttributes(['data-wizard-tabs' => '1'])
                    ->activeTab(fn (?Incidencia $record) => static::resolverTabInicial($record, request()->query('tab')))
                    ->tabs([
                        // ─── 1. ENTRADA ───
                        Forms\Components\Tabs\Tab::make('Entrada')
                            ->id('entrada')
                            ->icon('heroicon-o-inbox-arrow-down')
                            ->schema([
                                Forms\Components\Section::make('Canal de Entrada')
                                    ->description('El canal define la ubicación inicial en el tablero Kanban: Vía Directa o Sin Asignar.')
                                    ->columns(3)
                                    ->disabled(fn (?Incidencia $record) => !IncidenciaAccess::canEditarEntrada(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Select::make('canal_entrada')
                                            ->label('Canal de Entrada')
                                            ->options([
                                                'formal'            => 'Canal Formal (→ Sin Asignar)',
                                                'via_directa_dueno' => 'Vía Directa (≤24h)',
                                            ])
                                            ->default('formal')
                                            ->required()
                                            ->native(false)
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                if ($state === 'via_directa_dueno') {
                                                    $set('origen_incidencia', 'dueno');
                                                    $set('fecha_via_directa', now()->format('Y-m-d H:i'));
                                                    $set('limite_formalizacion_at', now()->addHours(24)->format('Y-m-d H:i'));
                                                }
                                            }),

                                        Forms\Components\Select::make('origen_incidencia')
                                            ->label('Origen de la Incidencia')
                                            ->options([
                                                'cliente'        => 'Cliente',
                                                'monitorizacion' => 'Monitorización / Alertas',
                                                'dueno'          => 'Dueño / Dirección',
                                                'tecnico'        => 'Técnico / Especialista',
                                                'correo'         => 'Correo Electrónico',
                                                'telefono'       => 'Teléfono',
                                                'whatsapp'       => 'WhatsApp / Chatwoot',
                                            ])
                                            ->default('cliente')
                                            ->native(false),

                                        Forms\Components\Toggle::make('es_retroactiva')
                                            ->label('¿Intervención retroactiva?')
                                            ->helperText('Marcar si ya se ejecutó la acción antes de abrir el ticket.'),

                                        Forms\Components\DateTimePicker::make('fecha_via_directa')
                                            ->label('Fecha/Hora Recibida (Vía Directa)')
                                            ->visible(fn (Get $get) => $get('canal_entrada') === 'via_directa_dueno')
                                            ->native(false),

                                        Forms\Components\DateTimePicker::make('limite_formalizacion_at')
                                            ->label('Límite Formalización (≤24h)')
                                            ->visible(fn (Get $get) => $get('canal_entrada') === 'via_directa_dueno')
                                            ->native(false),

                                        Forms\Components\TextInput::make('notificado_por_nombre')
                                            ->label('Recibida por')
                                            ->visible(fn (Get $get) => $get('canal_entrada') === 'via_directa_dueno')
                                            ->maxLength(255),
                                    ]),

                                Forms\Components\Section::make('Datos del Cliente, Sede y Equipo Afectado')
                                    ->columns(3)
                                    ->disabled(fn (?Incidencia $record) => !IncidenciaAccess::canEditarEntrada(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Select::make('cliente_id')
                                            ->label('Cliente')
                                            ->relationship('cliente', 'nombre')
                                            ->searchable()
                                            ->preload()
                                            ->required()
                                            ->live()
                                            ->createOptionForm(fn () => static::getQuickClienteFormSchema())
                                            ->createOptionUsing(fn (array $data) => static::createQuickCliente($data))
                                            ->createOptionAction(fn (Forms\Components\Actions\Action $action) => $action
                                                ->label('Crear cliente')
                                                ->tooltip('Crear un cliente nuevo sin salir de esta incidencia')
                                                ->modalHeading('Crear Nuevo Cliente')
                                                ->modalDescription('Se registrará con código automático CLI y quedará seleccionado en esta incidencia.')
                                                ->modalSubmitActionLabel('Crear y seleccionar')
                                                ->modalWidth('xl'))
                                            ->hintAction(
                                                Forms\Components\Actions\Action::make('ir_crear_cliente')
                                                    ->label('Crear cliente completo ↗')
                                                    ->icon('heroicon-m-user-plus')
                                                    ->color('primary')
                                                    ->url(fn () => ClienteResource::getUrl('create'), shouldOpenInNewTab: true)
                                            )
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                $set('servicio_id', null);
                                                $set('cliente_ubicacion_id', null);
                                                if (!$state) {
                                                    $set('direccion_incidencia', null);
                                                    $set('contacto_local', null);
                                                    $set('telefono_local', null);
                                                    return;
                                                }
                                                $cliente = Cliente::with(['ubicaciones', 'contactos'])->find($state);
                                                if (!$cliente) {
                                                    return;
                                                }
                                                $ubicaciones = $cliente->ubicaciones;
                                                if ($ubicaciones->count() === 1) {
                                                    $ub = $ubicaciones->first();
                                                    $set('cliente_ubicacion_id', $ub->id);
                                                    $set('direccion_incidencia', $ub->direccion ?: $cliente->direccion);
                                                    $set('contacto_local', $ub->contacto_nombre ?: ($cliente->contactos->first()?->nombre ?: $cliente->nombre));
                                                    $set('telefono_local', $ub->contacto_telefono ?: ($cliente->contactos->first()?->telefono ?: $cliente->telefono));
                                                } else {
                                                    $contacto = $cliente->contactos->first();
                                                    $set('direccion_incidencia', $cliente->direccion);
                                                    $set('contacto_local', $contacto?->nombre ?: $cliente->nombre);
                                                    $set('telefono_local', $contacto?->telefono ?: $cliente->telefono);
                                                }
                                            }),

                                        Forms\Components\Select::make('cliente_ubicacion_id')
                                            ->label('Ubicación / Sede')
                                            ->options(function (Get $get) {
                                                $clienteId = $get('cliente_id');
                                                if (!$clienteId) {
                                                    return [];
                                                }
                                                return ClienteUbicacion::where('cliente_id', $clienteId)->pluck('nombre', 'id');
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->placeholder('Seleccione sede...')
                                            ->afterStateUpdated(function (Set $set, Get $get, $state) {
                                                $set('servicio_id', null);
                                                if ($state) {
                                                    $ubicacion = ClienteUbicacion::find($state);
                                                    if ($ubicacion) {
                                                        $set('direccion_incidencia', $ubicacion->direccion);
                                                        $set('contacto_local', $ubicacion->contacto_nombre);
                                                        $set('telefono_local', $ubicacion->contacto_telefono);
                                                    }
                                                } elseif ($get('cliente_id')) {
                                                    $cliente = Cliente::find($get('cliente_id'));
                                                    if ($cliente) {
                                                        $set('direccion_incidencia', $cliente->direccion);
                                                        $set('contacto_local', $cliente->nombre);
                                                        $set('telefono_local', $cliente->telefono);
                                                    }
                                                }
                                            }),

                                        Forms\Components\Select::make('servicio_id')
                                            ->label('Servicio / Equipo Instalado')
                                            ->options(function (Get $get) {
                                                $ubicacionId = $get('cliente_ubicacion_id');
                                                $clienteId = $get('cliente_id');
                                                if (!$clienteId && !$ubicacionId) {
                                                    return [];
                                                }
                                                $query = Servicio::query()->with('ubicacion:id,nombre');

                                                if ($ubicacionId) {
                                                    $query->where('cliente_ubicacion_id', $ubicacionId);
                                                } else {
                                                    $query->whereHas('ubicacion', fn ($q) => $q->where('cliente_id', $clienteId));
                                                }

                                                return $query->get()->mapWithKeys(function ($serv) {
                                                    $sede = $serv->ubicacion?->nombre ? " [{$serv->ubicacion->nombre}]" : '';
                                                    $detalle = match ($serv->tipo) {
                                                        'CCTV'           => 'CCTV: ' . ($serv->cctv_marca ?? 'DVR/NVR') . ($serv->cctv_canales ? " ({$serv->cctv_canales} CH)" : ''),
                                                        'SACI'           => 'SACI: ' . ($serv->saci_marca ?? 'Alarma') . ($serv->saci_solucion ? " ({$serv->saci_solucion})" : ''),
                                                        'Gestion_Remota' => 'Gestión Remota: ' . ($serv->gr_tipo_solucion ?? 'Router'),
                                                        default          => "{$serv->tipo} - Estado: {$serv->estado}",
                                                    };
                                                    return [$serv->id => $detalle . $sede];
                                                });
                                            })
                                            ->searchable()
                                            ->live()
                                            ->placeholder(fn (Get $get) => $get('cliente_id') ? 'Seleccione servicio del cliente...' : 'Primero elija un cliente')
                                            ->helperText(function (Get $get) {
                                                $clienteId = $get('cliente_id');
                                                if (!$clienteId) {
                                                    return null;
                                                }
                                                $tiene = Servicio::whereHas('ubicacion', fn ($q) => $q->where('cliente_id', $clienteId))->exists();
                                                return $tiene ? null : 'Este cliente aún no tiene servicios registrados.';
                                            })
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                if ($state) {
                                                    $servicio = Servicio::find($state);
                                                    if ($servicio && in_array($servicio->tipo, ['CCTV', 'SACI', 'Alarma', 'Control_Acceso', 'Redes', 'Gestion_Remota'], true)) {
                                                        $set('tipo', $servicio->tipo);
                                                    }
                                                }
                                            }),

                                        Forms\Components\TextInput::make('contacto_local')
                                            ->label('Contacto en Sitio')
                                            ->maxLength(100),

                                        Forms\Components\TextInput::make('telefono_local')
                                            ->label('Teléfono de Contacto')
                                            ->tel()
                                            ->maxLength(50),

                                        Forms\Components\TextInput::make('ventana_horaria')
                                            ->label('Ventana Horaria')
                                            ->default('09:00')
                                            ->required()
                                            ->live(debounce: 350)
                                            ->disabled(fn () => !IncidenciaAccess::canEditarVentanaHoraria(auth()->user()))
                                            ->dehydrated(true)
                                            ->placeholder('09:00')
                                            ->helperText('Por defecto 09:00. Editable por Comercial o Supervisor.')
                                            ->maxLength(100),

                                        Forms\Components\TextInput::make('direccion_incidencia')
                                            ->label('Dirección de Intervención')
                                            ->columnSpanFull()
                                            ->maxLength(255),
                                    ]),

                                Forms\Components\Section::make('Matriz de Clasificación')
                                    ->description('El estado del flujo avanza automáticamente según las acciones y datos completados en cada ventana.')
                                    ->columns(3)
                                    ->disabled(fn (?Incidencia $record) => !IncidenciaAccess::canEditarEntrada(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Select::make('tipo')
                                            ->label('Servicio Afectado')
                                            ->options([
                                                'CCTV'           => 'CCTV (Videovigilancia)',
                                                'SACI'           => 'SACI (Alarma Contra Intrusión/Incendio)',
                                                'Alarma'         => 'Alarma (General)',
                                                'Control_Acceso' => 'Control de Acceso',
                                                'Redes'          => 'Redes y Telecomunicaciones',
                                                'Gestion_Remota' => 'Gestión Remota / Enlaces',
                                            ])
                                            ->required()
                                            ->default('CCTV')
                                            ->live()
                                            ->native(false),

                                        Forms\Components\Select::make('prioridad')
                                            ->label('Criticidad / SLA Objetivo')
                                            ->options(Incidencia::PRIORIDAD_LABELS)
                                            ->required()
                                            ->default('Media')
                                            ->live()
                                            ->native(false),

                                        Forms\Components\Select::make('tipo_atencion')
                                            ->label('Tipo de Atención')
                                            ->options([
                                                'remoto' => 'Remoto / Diagnóstico',
                                                'campo'  => 'Campo / Instalación',
                                                'mixto'  => 'Mixto (Remoto → Campo)',
                                            ])
                                            ->default('campo')
                                            ->native(false)
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                if ($state === 'remoto') {
                                                    $set('requiere_diagnostico_previo', true);
                                                    $set('requiere_visita_campo', false);
                                                } elseif ($state === 'mixto') {
                                                    $set('requiere_diagnostico_previo', true);
                                                    $set('requiere_visita_campo', true);
                                                } else {
                                                    $set('requiere_visita_campo', true);
                                                }
                                            }),

                                        Forms\Components\Placeholder::make('estado_actual_badge')
                                            ->label('Etapa Actual (Automática)')
                                            ->content(fn (?Incidencia $record, Get $get): string => $record
                                                ? (Incidencia::ESTADO_LABELS[$record->estado] ?? $record->estado)
                                                : ($get('canal_entrada') === 'via_directa_dueno' ? 'Vía Directa (≤24h)' : 'Sin Asignar')),
                                    ]),

                                Forms\Components\Section::make('Descripción')
                                    ->disabled(fn (?Incidencia $record) => !IncidenciaAccess::canEditarEntrada(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\TextInput::make('titulo')
                                            ->label('Asunto / Título de la Falla')
                                            ->required()
                                            ->live(debounce: 350)
                                            ->placeholder('Ej: Pérdida de señal en cámara entrada principal')
                                            ->maxLength(255),

                                        Forms\Components\Textarea::make('descripcion')
                                            ->label('Descripción Literal de la Falla')
                                            ->required()
                                            ->live(debounce: 350)
                                            ->rows(3),

                                        Forms\Components\FileUpload::make('evidencias_entrada')
                                            ->label('Evidencia Adjunta (Fotos, Capturas, Logs, Correos)')
                                            ->multiple()
                                            ->reorderable()
                                            ->openable()
                                            ->downloadable()
                                            ->disk('public')
                                            ->directory('incidencias/evidencias')
                                            ->maxSize(15360),
                                    ]),
                            ]),

                        // ─── ASIGNACIÓN ───
                        Forms\Components\Tabs\Tab::make('Asignación')
                            ->id('asignacion')
                            ->icon(fn (?Incidencia $record) => in_array(2, static::getLockedTabs($record), true) ? 'heroicon-o-lock-closed' : 'heroicon-o-paper-airplane')
                            ->disabled(fn (?Incidencia $record) => in_array(2, static::getLockedTabs($record), true))
                            ->schema([
                                Forms\Components\Section::make('Distribución y Equipo Convocado')
                                    ->description('Asigna un responsable para habilitar la pestaña Diagnóstico Técnico. Si Comercial se la asigna a sí mismo, solo podrá realizar diagnóstico remoto (sin Intervención en Campo).')
                                    ->columns(3)
                                    ->disabled(fn (?Incidencia $record) => in_array(2, static::getLockedTabs($record), true) || !IncidenciaAccess::canAsignar(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Select::make('tecnico_id')
                                            ->label('Responsable Principal')
                                            ->relationship('tecnico', 'name', fn (Builder $query) => static::getUsuariosAsignablesQuery())
                                            ->searchable()
                                            ->preload()
                                            ->required(fn (?Incidencia $record) => $record !== null && $record->tieneEntradaCompleta() && IncidenciaAccess::canAsignar(auth()->user(), $record))
                                            ->live()
                                            ->placeholder('Seleccione responsable...')
                                            ->helperText(function ($state) {
                                                if (!$state) {
                                                    return null;
                                                }
                                                $u = User::find($state);
                                                if ($u && IncidenciaAccess::isComercial($u)) {
                                                    return 'Comercial asignado: solo diagnóstico técnico remoto (sin campo).';
                                                }
                                                return null;
                                            })
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                if (!$state) {
                                                    return;
                                                }
                                                $u = User::find($state);
                                                if ($u && IncidenciaAccess::isComercial($u)) {
                                                    $set('requiere_visita_campo', false);
                                                    $set('tipo_atencion', 'remoto');
                                                }
                                            }),

                                        Forms\Components\Select::make('tecnicos_convocados')
                                            ->label('Técnicos / Especialistas Convocados')
                                            ->multiple()
                                            ->options(fn () => static::getUsuariosOperativosQuery()->pluck('name', 'id'))
                                            ->searchable()
                                            ->preload()
                                            ->placeholder('Agregar apoyo...'),

                                        Forms\Components\Select::make('brigada_id')
                                            ->label('Brigada Asignada')
                                            ->relationship('brigada', 'nombre')
                                            ->searchable()
                                            ->preload()
                                            ->placeholder('Sin brigada (opcional)'),

                                        Forms\Components\Select::make('departamento_asignado')
                                            ->label('Departamento Responsable')
                                            ->options(Incidencia::DEPARTAMENTO_LABELS)
                                            ->native(false),

                                        Forms\Components\DateTimePicker::make('fecha_asignacion')
                                            ->label('Fecha/Hora de Asignación')
                                            ->disabled(fn () => !IncidenciaAccess::isSupervisorOrAdmin(auth()->user()))
                                            ->native(false),

                                        Forms\Components\DateTimePicker::make('fecha_limite')
                                            ->label('Fecha Límite (SLA)')
                                            ->disabled(fn () => !IncidenciaAccess::isSupervisorOrAdmin(auth()->user()))
                                            ->native(false),

                                        Forms\Components\Placeholder::make('metrica_sla')
                                            ->label('Estado Actual del SLA')
                                            ->columnSpanFull()
                                            ->content(function (?Incidencia $record): string {
                                                if (!$record || $record->estado === 'Pendiente' || !$record->fecha_limite) {
                                                    return 'Sin asignar — se calculará automáticamente al asignar.';
                                                }
                                                if ($record->fecha_resolucion) {
                                                    if ($record->cumplio_sla === true) {
                                                        return '✅ CUMPLIDO (' . ($record->tiempo_resolucion_texto ?? '') . ')';
                                                    }
                                                    if ($record->cumplio_sla === false) {
                                                        return '❌ EXCEDIDO (superó el plazo SLA)';
                                                    }
                                                    return 'Resuelta';
                                                }
                                                if ($record->esta_vencida) {
                                                    return '⚠️ SLA Vencido hace ' . $record->horas_vencida . 'h';
                                                }
                                                return $record->horas_restantes !== null
                                                    ? '⏳ Restan ' . $record->horas_restantes . 'h de SLA'
                                                    : 'Sin fecha límite';
                                            }),
                                    ]),
                            ]),

                        // ─── DIAGNÓSTICO TÉCNICO Y PLAN DE ACCIÓN ───
                        Forms\Components\Tabs\Tab::make('Diagnóstico Técnico')
                            ->id('diagnostico')
                            ->icon(fn (?Incidencia $record) => in_array(3, static::getLockedTabs($record), true) ? 'heroicon-o-lock-closed' : 'heroicon-o-cpu-chip')
                            ->disabled(fn (?Incidencia $record) => in_array(3, static::getLockedTabs($record), true))
                            ->schema([
                                Forms\Components\Section::make('Modalidad de Atención')
                                    ->description('Define si la incidencia se atiende por diagnóstico remoto o requiere Intervención en Campo.')
                                    ->columns(2)
                                    ->disabled(fn (?Incidencia $record) => in_array(3, static::getLockedTabs($record), true))
                                    ->schema([
                                        Forms\Components\Toggle::make('requiere_visita_campo')
                                            ->label('¿Pasar a Intervención en Campo?')
                                            ->helperText(fn (?Incidencia $record) => ($record && $record->esAsignadaAComercial())
                                                ? 'No disponible: una incidencia asignada a Comercial solo puede atenderse por diagnóstico remoto.'
                                                : 'Actívalo para habilitar la pestaña Intervención en Campo y generar la OT con Checklist y Materiales.')
                                            ->live()
                                            ->disabled(fn (?Incidencia $record) => in_array(3, static::getLockedTabs($record), true) || !IncidenciaAccess::canSolicitarCampo(auth()->user(), $record))
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                $set('tipo_atencion', $state ? 'campo' : 'remoto');
                                            }),

                                        Forms\Components\Placeholder::make('modalidad_actual')
                                            ->label('Ruta seleccionada')
                                            ->content(fn (Get $get): string => $get('requiere_visita_campo')
                                                ? 'Intervención en Campo (activa Checklist y Materiales)'
                                                : 'Diagnóstico Remoto (OT sin Checklist ni Materiales)'),
                                    ]),

                                Forms\Components\Section::make('Diagnóstico Técnico y Plan de Acción')
                                    ->description('Activa la Orden de Trabajo correspondiente. Completa los 3 campos obligatorios para avanzar.')
                                    ->columns(2)
                                    ->disabled(fn (?Incidencia $record) => in_array(3, static::getLockedTabs($record), true) || !IncidenciaAccess::canEditarDiagnostico(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Textarea::make('diagnostico')
                                            ->label('Informe Diagnóstico / Síntomas Reproducidos')
                                            ->rows(3)
                                            ->live(debounce: 350)
                                            ->columnSpanFull()
                                            ->required(fn (?Incidencia $record) => $record !== null
                                                && $record->tieneAsignacionBaseCompleta()
                                                && IncidenciaAccess::canEditarDiagnostico(auth()->user(), $record)
                                                && in_array($record->estado, ['Asignada', 'En_Diagnostico'], true)),

                                        Forms\Components\Textarea::make('propuesta_solucion')
                                            ->label('Propuesta de Solución o Solución en sí')
                                            ->rows(3)
                                            ->live(debounce: 350)
                                            ->required(fn (?Incidencia $record) => $record !== null
                                                && $record->tieneAsignacionBaseCompleta()
                                                && IncidenciaAccess::canEditarDiagnostico(auth()->user(), $record)
                                                && in_array($record->estado, ['Asignada', 'En_Diagnostico'], true)),

                                        Forms\Components\TextInput::make('tiempo_estimado_horas')
                                            ->label('Tiempo Estimado (h)')
                                            ->numeric()
                                            ->step(0.5)
                                            ->minValue(0.25)
                                            ->live(debounce: 350)
                                            ->required(fn (?Incidencia $record) => $record !== null
                                                && $record->tieneAsignacionBaseCompleta()
                                                && IncidenciaAccess::canEditarDiagnostico(auth()->user(), $record)
                                                && in_array($record->estado, ['Asignada', 'En_Diagnostico'], true)),

                                        Forms\Components\Textarea::make('diagnostico_pruebas_logs')
                                            ->label('Registro de Pruebas / Logs (Opcional)')
                                            ->rows(2),

                                        Forms\Components\Textarea::make('diagnostico_causa_preliminar')
                                            ->label('Causa Preliminar / Hipótesis (Opcional)')
                                            ->rows(2),

                                        Forms\Components\Textarea::make('repuestos_sugeridos')
                                            ->label('Repuestos / Herramientas Sugeridas')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                    ]),

                                Forms\Components\Section::make('Satisfacción del Cliente (Acción Remota)')
                                    ->columns(2)
                                    ->visible(fn (Get $get) => !$get('requiere_visita_campo'))
                                    ->disabled(fn (?Incidencia $record) => in_array(3, static::getLockedTabs($record), true) || !IncidenciaAccess::canEditarDiagnostico(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Select::make('satisfaccion_remota_estado')
                                            ->label('Satisfacción del Cliente (Acción Remota)')
                                            ->options(Incidencia::SATISFACCION_REMOTA_LABELS)
                                            ->default('pendiente')
                                            ->native(false),

                                        Forms\Components\FileUpload::make('satisfaccion_remota_evidencia')
                                            ->label('Evidencia de Satisfacción (Captura, Audio, Correo)')
                                            ->disk('public')
                                            ->directory('incidencias/satisfaccion-remota')
                                            ->openable()
                                            ->downloadable(),

                                        Forms\Components\Textarea::make('satisfaccion_remota_notas')
                                            ->label('Observaciones de la Atención Remota')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        // ─── INTERVENCIÓN EN CAMPO ───
                        Forms\Components\Tabs\Tab::make('Intervención en Campo')
                            ->id('campo')
                            ->icon(fn (?Incidencia $record) => in_array(4, static::getLockedTabs($record), true) ? 'heroicon-o-lock-closed' : 'heroicon-o-wrench-screwdriver')
                            ->disabled(fn (?Incidencia $record) => in_array(4, static::getLockedTabs($record), true))
                            ->schema([
                                Forms\Components\Section::make('Checklist de Intervención')
                                    ->description('Se incluye automáticamente en la Orden de Trabajo de Intervención en Campo.')
                                    ->disabled(fn (?Incidencia $record) => in_array(4, static::getLockedTabs($record), true) || !IncidenciaAccess::canEditarCampo(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Repeater::make('checklist_intervencion')
                                            ->label('Pasos Ejecutados y Pruebas')
                                            ->defaultItems(0)
                                            ->schema([
                                                Forms\Components\TextInput::make('paso')
                                                    ->label('Paso / Verificación')
                                                    ->required(fn (?Incidencia $record) => $record !== null && $record->tieneCampoHabilitado())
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
                                    ->disabled(fn (?Incidencia $record) => in_array(4, static::getLockedTabs($record), true) || !IncidenciaAccess::canEditarCampo(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Repeater::make('materiales_usados')
                                            ->label('Repuestos / Materiales (con serial)')
                                            ->defaultItems(0)
                                            ->schema([
                                                Forms\Components\TextInput::make('nombre')
                                                    ->label('Material / Repuesto')
                                                    ->required(fn (?Incidencia $record) => $record !== null && $record->tieneCampoHabilitado())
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
                                                    ->default(0),
                                            ])
                                            ->columns(5)
                                            ->addActionLabel('Agregar material'),
                                    ]),

                                Forms\Components\Section::make('Evidencia Fotográfica Obligatoria (Antes / Después) y Acta de Conformidad')
                                    ->columns(2)
                                    ->disabled(fn (?Incidencia $record) => in_array(4, static::getLockedTabs($record), true) || !IncidenciaAccess::canEditarCampo(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\FileUpload::make('fotos_antes')
                                            ->label('Fotos ANTES de la intervención')
                                            ->image()
                                            ->multiple()
                                            ->live()
                                            ->required(fn (?Incidencia $record) => $record !== null && $record->tieneCampoHabilitado())
                                            ->disk('public')
                                            ->directory('incidencias/fotos-antes')
                                            ->openable()
                                            ->downloadable(),

                                        Forms\Components\FileUpload::make('fotos_despues')
                                            ->label('Fotos DESPUÉS y etiquetado')
                                            ->image()
                                            ->multiple()
                                            ->live()
                                            ->required(fn (?Incidencia $record) => $record !== null && $record->tieneCampoHabilitado())
                                            ->disk('public')
                                            ->directory('incidencias/fotos-despues')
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
                                            ->required(fn (?Incidencia $record, Get $get) => $record !== null && $record->tieneCampoHabilitado() && in_array($get('acta_conformidad_estado'), ['conforme', 'no_conforme'], true))
                                            ->disk('public')
                                            ->directory('incidencias/actas')
                                            ->openable()
                                            ->downloadable(),

                                        Forms\Components\Toggle::make('resuelta_primera_visita')
                                            ->label('¿Resuelto en primera visita?'),

                                        Forms\Components\Textarea::make('acta_conformidad_notas')
                                            ->label('Notas del Acta / No Conformidad')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                    ]),

                                Forms\Components\Section::make('Segunda Intervención y Escalamiento a Nivel 3')
                                    ->description('Registra si se necesita una segunda visita o escalar a Inversiones y/o Desarrollo Tecnológico.')
                                    ->columns(2)
                                    ->disabled(fn (?Incidencia $record) => in_array(4, static::getLockedTabs($record), true) || !IncidenciaAccess::canEditarCampo(auth()->user(), $record))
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
                                            ->required(fn (?Incidencia $record, Get $get) => $record !== null && $record->tieneCampoHabilitado() && (bool) $get('escalada_nivel_3'))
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

                        // ─── CIERRE (3 ROLES) ───
                        Forms\Components\Tabs\Tab::make('Cierre')
                            ->id('cierre')
                            ->icon(fn (?Incidencia $record) => in_array(5, static::getLockedTabs($record), true) ? 'heroicon-o-lock-closed' : 'heroicon-o-check-badge')
                            ->disabled(fn (?Incidencia $record) => in_array(5, static::getLockedTabs($record), true))
                            ->schema([
                                Forms\Components\Section::make('Técnico / Especialista · Cierre Técnico')
                                    ->description('Campos obligatorios para culminar la incidencia técnicamente.')
                                    ->columns(2)
                                    ->disabled(fn (?Incidencia $record) => in_array(5, static::getLockedTabs($record), true) || !IncidenciaAccess::canEditarCierreTecnico(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Textarea::make('causa_raiz_definitiva')
                                            ->label('Causa Raíz Definitiva')
                                            ->required(fn (?Incidencia $record) => IncidenciaAccess::isTecnico(auth()->user()) && $record?->estado === 'Resuelta')
                                            ->rows(3),

                                        Forms\Components\Textarea::make('solucion')
                                            ->label('Solución Aplicada')
                                            ->required(fn (?Incidencia $record) => IncidenciaAccess::isTecnico(auth()->user()) && $record?->estado === 'Resuelta')
                                            ->rows(3),

                                        Forms\Components\DateTimePicker::make('fecha_resolucion')
                                            ->label('Fecha y Hora de Solución Técnica')
                                            ->required(fn (?Incidencia $record) => IncidenciaAccess::isTecnico(auth()->user()) && $record?->estado === 'Resuelta')
                                            ->native(false),

                                        Forms\Components\DatePicker::make('proximo_mantenimiento')
                                            ->label('Próximo Mantenimiento Recomendado')
                                            ->native(false),
                                    ]),

                                Forms\Components\Section::make('Comercial · Horas Automáticas, Costos, Facturación y Conformidad')
                                    ->description('Las horas se calculan automáticamente a partir de las intervenciones registradas en las ventanas anteriores.')
                                    ->columns(4)
                                    ->disabled(fn (?Incidencia $record) => in_array(5, static::getLockedTabs($record), true) || !IncidenciaAccess::canEditarCierreComercial(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\TextInput::make('horas_centro_gestion')
                                            ->label('Horas CG (Auto)')
                                            ->numeric()
                                            ->disabled()
                                            ->dehydrated(true)
                                            ->default(0),

                                        Forms\Components\TextInput::make('horas_soporte_id')
                                            ->label('Horas Diagnóstico (Auto)')
                                            ->numeric()
                                            ->disabled()
                                            ->dehydrated(true)
                                            ->default(0),

                                        Forms\Components\TextInput::make('horas_operaciones')
                                            ->label('Horas Campo (Auto)')
                                            ->numeric()
                                            ->disabled()
                                            ->dehydrated(true)
                                            ->default(0),

                                        Forms\Components\Placeholder::make('total_horas')
                                            ->label('Total Horas')
                                            ->content(fn (?Incidencia $record) => number_format($record?->total_horas_invertidas ?? 0, 2) . ' h'),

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
                                            ->label('Repuestos / Mat. ($)')
                                            ->numeric()
                                            ->prefix('$')
                                            ->default(0),

                                        Forms\Components\TextInput::make('monto_facturado')
                                            ->label('Facturado al Cliente ($)')
                                            ->numeric()
                                            ->prefix('$')
                                            ->required(fn (?Incidencia $record) => $record !== null && $record->estado === 'Revisada_Supervisor'),

                                        Forms\Components\Textarea::make('detalle_gastos')
                                            ->label('Detalle de Gastos Operativos')
                                            ->columnSpanFull()
                                            ->rows(2),

                                        Forms\Components\Toggle::make('conformidad_cliente')
                                            ->label('Conformidad del cliente (obligatoria)')
                                            ->rules(fn (?Incidencia $record) => ($record !== null && $record->estado === 'Revisada_Supervisor') ? ['accepted'] : [])
                                            ->default(false),

                                        Forms\Components\Select::make('confirmacion_cliente_via')
                                            ->label('Canal de Confirmación')
                                            ->options([
                                                'firma_sitio' => 'Firma en Sitio',
                                                'whatsapp'    => 'WhatsApp / Chatwoot',
                                                'llamada'     => 'Llamada Telefónica',
                                                'correo'      => 'Correo Electrónico',
                                            ])
                                            ->required(fn (?Incidencia $record) => $record !== null && $record->estado === 'Revisada_Supervisor')
                                            ->native(false)
                                            ->columnSpan(3),

                                        Forms\Components\Textarea::make('observaciones_cierre_comercial')
                                            ->label('Observaciones del Cierre Comercial')
                                            ->required(fn (?Incidencia $record) => $record !== null && $record->estado === 'Revisada_Supervisor')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                    ]),

                                Forms\Components\Section::make('Supervisor · Dictamen Final')
                                    ->description('Al registrar el dictamen del supervisor la incidencia pasa a VºBº Supervisor para el cierre comercial.')
                                    ->disabled(fn (?Incidencia $record) => in_array(5, static::getLockedTabs($record), true) || !IncidenciaAccess::canEditarCierreSupervisor(auth()->user()))
                                    ->schema([
                                        Forms\Components\Textarea::make('notas_supervisor')
                                            ->label('Dictamen del Supervisor')
                                            ->required(fn (?Incidencia $record) => IncidenciaAccess::isSupervisorOrAdmin(auth()->user()) && $record?->estado === 'Resuelta')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        // ─── ANÁLISIS POST-INCIDENTE Y BASE DE CONOCIMIENTO ───
                        Forms\Components\Tabs\Tab::make('Análisis Post-Incidente y Base de Conocimiento')
                            ->id('post-incidente')
                            ->icon(fn (?Incidencia $record) => in_array(6, static::getLockedTabs($record), true) ? 'heroicon-o-lock-closed' : 'heroicon-o-light-bulb')
                            ->disabled(fn (?Incidencia $record) => in_array(6, static::getLockedTabs($record), true))
                            ->schema([
                                Forms\Components\Section::make('Análisis Post-Incidente y Base de Conocimiento')
                                    ->description('Completado por Comercial, Técnico/Especialista involucrado o Supervisor una vez cerrada la incidencia.')
                                    ->columns(2)
                                    ->disabled(fn (?Incidencia $record) => in_array(6, static::getLockedTabs($record), true) || !IncidenciaAccess::canAgregarAnalisisPostIncidente(auth()->user(), $record))
                                    ->schema([
                                        Forms\Components\Toggle::make('postmortem_completado')
                                            ->label('Análisis Post-Incidente completado'),

                                        Forms\Components\Toggle::make('es_reincidente')
                                            ->label('¿Es incidencia reincidente?'),

                                        Forms\Components\Textarea::make('leccion_aprendida')
                                            ->label('Lección Aprendida')
                                            ->required(fn (?Incidencia $record) => $record !== null && $record->estado === 'Cerrada')
                                            ->rows(3),

                                        Forms\Components\Textarea::make('accion_correctiva')
                                            ->label('Acción Correctiva')
                                            ->required(fn (?Incidencia $record) => $record !== null && $record->estado === 'Cerrada')
                                            ->rows(3),

                                        Forms\Components\Select::make('postmortem_responsable_id')
                                            ->label('Responsable del análisis')
                                            ->relationship('postmortemResponsable', 'name')
                                            ->searchable()
                                            ->preload(),

                                        Forms\Components\Toggle::make('actualizo_base_conocimiento')
                                            ->label('¿Actualizar Base de Conocimiento (KB)?')
                                            ->live(),

                                        Forms\Components\Select::make('kb_origen_incidencia_id')
                                            ->label('Tomar procedimiento existente (opcional)')
                                            ->options(function (?Incidencia $record) {
                                                return Incidencia::query()
                                                    ->whereNotNull('kb_titulo')
                                                    ->where('kb_titulo', '!=', '')
                                                    ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                                                    ->latest('id')
                                                    ->get()
                                                    ->mapWithKeys(fn ($inc) => [$inc->id => "{$inc->codigo} · {$inc->kb_titulo}"]);
                                            })
                                            ->searchable()
                                            ->live()
                                            ->visible(fn (Get $get) => (bool) $get('actualizo_base_conocimiento'))
                                            ->placeholder('Seleccionar artículo existente o redactar uno nuevo...')
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                if (!$state) {
                                                    return;
                                                }
                                                $origen = Incidencia::find($state);
                                                if ($origen) {
                                                    $set('kb_titulo', $origen->kb_titulo);
                                                    $set('kb_procedimiento', $origen->kb_procedimiento);
                                                }
                                            })
                                            ->columnSpanFull(),

                                        Forms\Components\TextInput::make('kb_titulo')
                                            ->label('Título del Artículo / Procedimiento (KB)')
                                            ->required(fn (?Incidencia $record, Get $get) => $record !== null && $record->estado === 'Cerrada' && (bool) $get('actualizo_base_conocimiento'))
                                            ->visible(fn (Get $get) => (bool) $get('actualizo_base_conocimiento'))
                                            ->columnSpanFull(),

                                        Forms\Components\Textarea::make('kb_procedimiento')
                                            ->label('Acción / Procedimiento Realizado (KB)')
                                            ->required(fn (?Incidencia $record, Get $get) => $record !== null && $record->estado === 'Cerrada' && (bool) $get('actualizo_base_conocimiento'))
                                            ->visible(fn (Get $get) => (bool) $get('actualizo_base_conocimiento'))
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        Forms\Components\Textarea::make('propuesta_mejora')
                                            ->label('Propuesta de Mejora (configuración, repuesto crítico, formación)')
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
                    ->label('Ticket / Canal')
                    ->searchable()
                    ->sortable()
                    ->weight('font-bold')
                    ->copyable()
                    ->badge()
                    ->color(fn (Incidencia $record) => $record->canal_entrada === 'via_directa_dueno' ? 'warning' : 'gray')
                    ->description(fn (Incidencia $record) => $record->canal_entrada === 'via_directa_dueno'
                        ? ($record->formalizacion_vencida ? '⚠ Vía directa (>24h)' : '⚡ Vía directa dueño')
                        : 'Canal formal CG'),

                Tables\Columns\TextColumn::make('prioridad')
                    ->label('P1–P4')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'Critica' => 'P1 Crítico',
                        'Alta'    => 'P2 Alto',
                        'Media'   => 'P3 Medio',
                        'Baja'    => 'P4 Bajo',
                        default   => $state,
                    })
                    ->colors([
                        'danger'  => fn ($state) => in_array($state, ['Alta', 'Critica'], true),
                        'warning' => 'Media',
                        'success' => 'Baja',
                    ]),

                Tables\Columns\TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->colors([
                        'warning' => ['Registro_Diferido', 'En_Progreso', 'En_Espera'],
                        'gray'    => 'Pendiente',
                        'info'    => ['Asignada', 'En_Diagnostico'],
                        'primary' => 'Resuelta',
                        'success' => ['Revisada_Supervisor', 'Cerrada'],
                        'danger'  => 'Cancelada',
                    ])
                    ->formatStateUsing(fn ($state) => Incidencia::ESTADO_LABELS[$state] ?? $state),

                Tables\Columns\TextColumn::make('titulo')
                    ->label('Asunto / Cliente')
                    ->searchable()
                    ->limit(28)
                    ->tooltip(fn ($record) => $record->titulo)
                    ->description(fn (Incidencia $record) => trim(($record->cliente?->nombre ?? '') . ($record->ubicacion?->nombre ? ' · ' . $record->ubicacion->nombre : ''))),

                Tables\Columns\TextColumn::make('tipo')
                    ->label('Servicio / Dpto.')
                    ->badge()
                    ->colors([
                        'primary' => 'CCTV',
                        'success' => ['SACI', 'Alarma'],
                        'info'    => 'Control_Acceso',
                        'warning' => 'Redes',
                        'danger'  => 'Gestion_Remota',
                    ])
                    ->description(fn (Incidencia $record) => Incidencia::DEPARTAMENTO_LABELS[$record->departamento_asignado] ?? 'Por asignar'),

                Tables\Columns\TextColumn::make('ordenes_trabajo_count')
                    ->counts('ordenesTrabajo')
                    ->label('OTs')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('tecnico.name')
                    ->label('Responsable')
                    ->placeholder('Sin asignar')
                    ->formatStateUsing(function ($state, Incidencia $record) {
                        if ($record->tecnico && $record->brigada) {
                            return "{$record->tecnico->name} ({$record->brigada->nombre})";
                        }
                        if ($record->tecnico) {
                            return $record->tecnico->name;
                        }
                        if ($record->brigada) {
                            return "Brigada: {$record->brigada->nombre}";
                        }
                        return 'Sin asignar';
                    })
                    ->searchable(),

                Tables\Columns\TextColumn::make('fecha_resolucion')
                    ->label('SLA / Resolución')
                    ->sortable()
                    ->formatStateUsing(function ($state, Incidencia $record) {
                        if ($record->fecha_resolucion) {
                            return "⏱ {$record->tiempo_resolucion_texto}";
                        }
                        if ($record->estado === 'Registro_Diferido' && $record->limite_formalizacion_at) {
                            return 'Formalizar: ' . $record->limite_formalizacion_at->format('d/m H:i');
                        }
                        if ($record->fecha_limite) {
                            return 'SLA: ' . $record->fecha_limite->format('d/m H:i');
                        }
                        return 'Sin SLA';
                    })
                    ->badge(fn (Incidencia $record) => !empty($record->fecha_resolucion) || $record->formalizacion_vencida)
                    ->color(function (Incidencia $record) {
                        if ($record->formalizacion_vencida) {
                            return 'danger';
                        }
                        if ($record->fecha_resolucion) {
                            return $record->cumplio_sla === false ? 'danger' : 'success';
                        }
                        if ($record->esta_vencida) {
                            return 'danger';
                        }
                        if ($record->horas_restantes !== null && $record->horas_restantes <= 2) {
                            return 'warning';
                        }
                        return 'info';
                    })
                    ->description(function (Incidencia $record) {
                        if ($record->estado === 'Pendiente' && !$record->fecha_limite) {
                            return 'Pendiente de asignación';
                        }
                        if ($record->fecha_resolucion) {
                            return $record->cumplio_sla === false ? '⚠ Superó SLA' : '✓ En SLA';
                        }
                        if ($record->estado === 'Registro_Diferido') {
                            return $record->formalizacion_vencida ? '¡Vencido plazo 24h!' : "Quedan {$record->horas_para_formalizar}h para formalizar";
                        }
                        if ($record->esta_vencida) {
                            return "¡Vencida hace {$record->horas_vencida}h!";
                        }
                        return $record->horas_restantes !== null ? "Restan {$record->horas_restantes}h" : "Abierta hace {$record->tiempo_transcurrido_texto}";
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('canal_entrada')
                    ->label('Canal de Entrada')
                    ->options([
                        'formal'            => 'Canal Formal (CG)',
                        'via_directa_dueno' => 'Vía Directa del Dueño',
                    ]),

                Tables\Filters\SelectFilter::make('estado')
                    ->options(Incidencia::ESTADO_LABELS)
                    ->multiple(),

                Tables\Filters\SelectFilter::make('prioridad')
                    ->label('Criticidad (P1–P4)')
                    ->options(Incidencia::PRIORIDAD_LABELS),

                Tables\Filters\SelectFilter::make('tipo')
                    ->options([
                        'CCTV'           => 'CCTV',
                        'SACI'           => 'SACI',
                        'Alarma'         => 'Alarma',
                        'Control_Acceso' => 'Control de Acceso',
                        'Redes'          => 'Redes',
                        'Gestion_Remota' => 'Gestión Remota',
                    ]),

                Tables\Filters\Filter::make('reincidentes')
                    ->label('Solo Reincidentes')
                    ->query(fn (Builder $query) => $query->where('es_reincidente', true)),

                Tables\Filters\Filter::make('vencidas_sla')
                    ->label('SLA Vencido')
                    ->query(fn (Builder $query) => $query->where('fecha_limite', '<', now())->whereNotIn('estado', ['Resuelta', 'Revisada_Supervisor', 'Cerrada', 'Cancelada'])),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    // ─── Técnico / Especialista: Pedir asignación de incidencia sin asignar ───
                    Tables\Actions\Action::make('pedir_asignacion')
                        ->label('Pedir asignación')
                        ->icon('heroicon-m-hand-raised')
                        ->color('warning')
                        ->visible(fn (Incidencia $record) => IncidenciaAccess::canPedirAsignacion(auth()->user(), $record))
                        ->requiresConfirmation()
                        ->modalHeading('Pedir asignación')
                        ->modalDescription('Se notificará al supervisor y al comercial para que evalúen asignarte esta incidencia.')
                        ->action(function (Incidencia $record) {
                            $user = auth()->user();
                            if (!$user || !IncidenciaAccess::canPedirAsignacion($user, $record)) {
                                Notification::make()->title('No puedes pedir asignación en esta incidencia')->danger()->send();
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
                            Notification::make()->title('Solicitud enviada')->body("Se notificó al supervisor y comercial sobre {$record->codigo}.")->success()->send();
                        }),

                    // ─── Supervisor / Admin: Tomar incidencia disponible ───
                    Tables\Actions\Action::make('tomar_incidencia')
                        ->label('Tomar incidencia')
                        ->icon('heroicon-m-hand-raised')
                        ->color('primary')
                        ->visible(fn (Incidencia $record) => IncidenciaAccess::canTomar(auth()->user(), $record))
                        ->requiresConfirmation()
                        ->modalHeading('Tomar Incidencia')
                        ->modalDescription('Quedarás asignado como responsable y se notificará al equipo supervisor y comercial.')
                        ->action(function (Incidencia $record) {
                            $user = auth()->user();
                            if (!$user || !IncidenciaAccess::canTomar($user, $record)) {
                                Notification::make()->title('No puedes tomar esta incidencia')->danger()->send();
                                return;
                            }
                            $record->update([
                                'tecnico_id' => $user->id,
                                'fecha_asignacion' => $record->fecha_asignacion ?: now(),
                                'estado' => $record->estado === 'Pendiente' ? 'Asignada' : $record->estado,
                            ]);
                            $record->registrarDocumento(
                                2,
                                'acuse_recibo',
                                "Incidencia tomada por {$user->name}",
                                "El supervisor {$user->name} tomó la incidencia {$record->codigo}.",
                                null,
                                false
                            );
                            IncidenciaNotificationService::notificarIncidenciaTomada($record, $user);
                            Notification::make()->title("Tomaste {$record->codigo}")->success()->send();
                        }),

                    // ─── Formalizar Vía Directa → Sin Asignar ───
                    Tables\Actions\Action::make('formalizar_cg')
                        ->label('Formalizar')
                    ->icon('heroicon-m-inbox-arrow-down')
                    ->color('warning')
                    ->visible(fn (Incidencia $record) => $record->estado === 'Registro_Diferido' && IncidenciaAccess::canCrear(auth()->user()))
                    ->form([
                        Forms\Components\Select::make('prioridad')
                            ->label('Criticidad / SLA')
                            ->options(Incidencia::PRIORIDAD_LABELS)
                            ->default(fn (Incidencia $record) => $record->prioridad)
                            ->required(),
                        Forms\Components\Toggle::make('requiere_diagnostico_previo')
                            ->label('¿Requiere diagnóstico remoto previo?')
                            ->default(false),
                        Forms\Components\Toggle::make('es_retroactiva')
                            ->label('¿Acción ya ejecutada (OT retroactiva)?')
                            ->default(fn (Incidencia $record) => (bool) $record->es_retroactiva),
                    ])
                    ->action(function (Incidencia $record, array $data) {
                        if (!IncidenciaAccess::canCrear(auth()->user())) {
                            Notification::make()->title('Permiso denegado')->danger()->send();
                            return;
                        }
                        $record->update(array_merge(
                            Incidencia::camposResetSinAsignar(),
                            [
                                'estado'                      => 'Pendiente',
                                'prioridad'                   => $data['prioridad'],
                                'requiere_diagnostico_previo' => $data['requiere_diagnostico_previo'] ?? false,
                                'es_retroactiva'              => $data['es_retroactiva'] ?? false,
                                'formalizado_en_cg_at'        => now(),
                                'formalizado_por'             => auth()->id(),
                            ]
                        ));

                        $record->registrarDocumento(
                            1,
                            'ticket',
                            "Ticket formal {$record->codigo} (desde vía directa)",
                            'Formalizado por ' . (auth()->user()?->name ?? 'Comercial') . ' · Prioridad: ' . Incidencia::PRIORIDAD_LABELS[$data['prioridad']],
                            null,
                            true
                        );

                        Notification::make()
                            ->title('Ticket formalizado')
                            ->body("{$record->codigo} pasó a Sin Asignar.")
                            ->success()
                            ->send();
                    }),

                // ─── Asignación y emisión de OT ───
                Tables\Actions\Action::make('emitir_ot')
                    ->label('Emitir OT')
                    ->icon('heroicon-m-paper-airplane')
                    ->color('info')
                    ->visible(fn (Incidencia $record) => in_array($record->estado, ['Pendiente', 'Asignada'], true) && IncidenciaAccess::canAsignar(auth()->user(), $record))
                    ->form([
                        Forms\Components\Select::make('departamento_destino')
                            ->label('Departamento Destino')
                            ->options([
                                'Soporte_ID'              => 'Soporte I+D (Diagnóstico remoto)',
                                'Operacion_Instalaciones' => 'Operación e Instalaciones (Campo)',
                            ])
                            ->default(fn (Incidencia $record) => $record->requiere_diagnostico_previo ? 'Soporte_ID' : 'Operacion_Instalaciones')
                            ->required(),
                        Forms\Components\Select::make('tecnico_id')
                            ->label('Especialista / Técnico')
                            ->options(fn () => static::getUsuariosOperativosQuery()->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('brigada_id')
                            ->label('Brigada (Opcional)')
                            ->relationship('brigada', 'nombre')
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('ventana_horaria')
                            ->label('Ventana Horaria')
                            ->default(fn (Incidencia $record) => $record->ventana_horaria),
                        Forms\Components\Textarea::make('alcance')
                            ->label('Alcance / Instrucciones de la OT')
                            ->required()
                            ->rows(2),
                        Forms\Components\Textarea::make('contexto_equipo')
                            ->label('Paquete de Contexto (Historial, Accesos, Notas)')
                            ->rows(2),
                    ])
                    ->action(function (Incidencia $record, array $data) {
                        if (!IncidenciaAccess::canAsignar(auth()->user(), $record)) {
                            Notification::make()->title('Permiso denegado')->danger()->send();
                            return;
                        }
                        $tipoOt = $record->es_retroactiva
                            ? 'retroactiva'
                            : ($data['departamento_destino'] === 'Soporte_ID' ? 'diagnostico' : 'campo');

                        $ot = OrdenTrabajo::create([
                            'incidencia_id'        => $record->id,
                            'tipo_ot'              => $tipoOt,
                            'departamento_destino' => $data['departamento_destino'],
                            'especialista_id'      => $data['tecnico_id'],
                            'brigada_id'           => $data['brigada_id'] ?? null,
                            'alcance'              => $data['alcance'],
                            'sla_objetivo_at'      => $record->fecha_limite,
                            'ventana_horaria'      => $data['ventana_horaria'] ?? null,
                            'contacto_sitio'       => $record->contacto_local,
                            'telefono_sitio'       => $record->telefono_local,
                            'contexto_equipo'      => $data['contexto_equipo'] ?? null,
                            'es_retroactiva'       => (bool) $record->es_retroactiva,
                        ]);

                        $record->update([
                            'tecnico_id'            => $data['tecnico_id'],
                            'brigada_id'            => $data['brigada_id'] ?? null,
                            'departamento_asignado' => $data['departamento_destino'],
                            'ventana_horaria'       => $data['ventana_horaria'] ?? $record->ventana_horaria,
                            'estado'                => $data['departamento_destino'] === 'Soporte_ID' ? 'En_Diagnostico' : 'Asignada',
                            'fecha_asignacion'      => now(),
                        ]);

                        $record->registrarDocumento(
                            2,
                            'ot',
                            "Orden de Trabajo {$ot->numero_ot}",
                            "Emitida hacia {$data['departamento_destino']} · Alcance: {$data['alcance']}",
                            null,
                            true
                        );

                        $tecnico = User::find($data['tecnico_id']);
                        if ($tecnico) {
                            IncidenciaNotificationService::notificarIncidenciaAsignada($record, $tecnico, auth()->user());
                        }
                        IncidenciaNotificationService::notificarOtEmitida($ot, auth()->user());

                        Notification::make()
                            ->title("OT {$ot->numero_ot} emitida")
                            ->body("Incidencia {$record->codigo} distribuida y notificada correctamente.")
                            ->success()
                            ->send();
                    }),

                // ─── Vista previa, Descarga e Impresión de la última OT ───
                Tables\Actions\Action::make('vista_previa_ultima_ot')
                    ->label('Vista Previa OT')
                    ->icon('heroicon-m-eye')
                    ->color('info')
                    ->visible(fn (Incidencia $record) => $record->ordenesTrabajo->isNotEmpty())
                    ->url(function (Incidencia $record) {
                        $ot = $record->ordenesTrabajo->sortByDesc('id')->first();
                        return $ot ? route('ordenes-trabajo.preview', $ot) : null;
                    })
                    ->openUrlInNewTab(),

                Tables\Actions\Action::make('descargar_ultima_ot_pdf')
                    ->label('Descargar OT (PDF)')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->color('success')
                    ->visible(function (Incidencia $record) {
                        $ot = $record->ordenesTrabajo->sortByDesc('id')->first();
                        return $ot && IncidenciaAccess::canDescargarOImprimirOt(auth()->user(), $ot);
                    })
                    ->url(function (Incidencia $record) {
                        $ot = $record->ordenesTrabajo->sortByDesc('id')->first();
                        return $ot ? route('ordenes-trabajo.pdf', $ot) : null;
                    })
                    ->openUrlInNewTab(),

                Tables\Actions\Action::make('imprimir_ultima_ot')
                    ->label('Imprimir OT')
                    ->icon('heroicon-m-printer')
                    ->color('gray')
                    ->visible(function (Incidencia $record) {
                        $ot = $record->ordenesTrabajo->sortByDesc('id')->first();
                        return $ot && IncidenciaAccess::canDescargarOImprimirOt(auth()->user(), $ot);
                    })
                    ->url(function (Incidencia $record) {
                        $ot = $record->ordenesTrabajo->sortByDesc('id')->first();
                        return $ot ? route('ordenes-trabajo.imprimir', $ot) : null;
                    })
                    ->openUrlInNewTab(),

                // ─── Registrar Diagnóstico Técnico ───
                Tables\Actions\Action::make('diagnostico_id')
                    ->label('Diagnóstico I+D')
                    ->icon('heroicon-m-cpu-chip')
                    ->color('info')
                    ->visible(fn (Incidencia $record) => in_array($record->estado, ['Asignada', 'En_Diagnostico'], true)
                        && IncidenciaAccess::canEditarDatos(auth()->user(), $record)
                        && (IncidenciaAccess::isTecnico(auth()->user()) || IncidenciaAccess::isSupervisorOrAdmin(auth()->user())))
                    ->form([
                        Forms\Components\Textarea::make('diagnostico')
                            ->label('Informe de Diagnóstico')
                            ->required()
                            ->rows(2),
                        Forms\Components\Textarea::make('diagnostico_pruebas_logs')
                            ->label('Pruebas / Logs')
                            ->rows(2),
                        Forms\Components\Textarea::make('propuesta_solucion')
                            ->label('Propuesta de Solución')
                            ->required()
                            ->rows(2),
                        Forms\Components\Toggle::make('requiere_visita_campo')
                            ->label('¿Derivar OT a Operación e Instalaciones (Campo)?')
                            ->default(true),
                    ])
                    ->action(function (Incidencia $record, array $data) {
                        if (!IncidenciaAccess::canEditarDatos(auth()->user(), $record) || IncidenciaAccess::isComercial(auth()->user())) {
                            Notification::make()->title('Permiso denegado')->danger()->send();
                            return;
                        }
                        $requiereCampo = (bool) ($data['requiere_visita_campo'] ?? false);
                        $record->update([
                            'diagnostico'              => $data['diagnostico'],
                            'diagnostico_pruebas_logs' => $data['diagnostico_pruebas_logs'] ?? null,
                            'propuesta_solucion'       => $data['propuesta_solucion'],
                            'diagnostico_fecha'        => now(),
                            'diagnostico_por'          => auth()->id(),
                            'requiere_visita_campo'    => $requiereCampo,
                            'departamento_asignado'    => $requiereCampo ? 'Operacion_Instalaciones' : $record->departamento_asignado,
                            'estado'                   => $requiereCampo ? 'En_Progreso' : 'Resuelta',
                        ]);

                        $record->registrarDocumento(
                            3,
                            'informe_diagnostico',
                            'Informe de Diagnóstico I+D',
                            $data['diagnostico'] . ' | Propuesta: ' . $data['propuesta_solucion'],
                            null,
                            true
                        );

                        if ($requiereCampo) {
                            $ot = OrdenTrabajo::create([
                                'incidencia_id'        => $record->id,
                                'tipo_ot'              => 'campo',
                                'departamento_destino' => 'Operacion_Instalaciones',
                                'especialista_id'      => $record->tecnico_id,
                                'brigada_id'           => $record->brigada_id,
                                'alcance'              => 'Derivada desde I+D: ' . $data['propuesta_solucion'],
                                'sla_objetivo_at'      => $record->fecha_limite,
                                'ventana_horaria'      => $record->ventana_horaria,
                                'contacto_sitio'       => $record->contacto_local,
                                'telefono_sitio'       => $record->telefono_local,
                            ]);
                            $record->registrarDocumento(3, 'ot', "OT derivada a campo {$ot->numero_ot}", $ot->alcance, null, true);
                            IncidenciaNotificationService::notificarOtEmitida($ot, auth()->user());
                        }

                        Notification::make()->title('Diagnóstico I+D registrado')->success()->send();
                    }),

                // ─── Escalar / Reprogramar si NO se resolvió en primera visita ───
                Tables\Actions\Action::make('escalar_reprogramar')
                    ->label('Reprogramar')
                    ->icon('heroicon-m-arrow-path')
                    ->color('warning')
                    ->visible(fn (Incidencia $record) => in_array($record->estado, ['Asignada', 'En_Progreso', 'En_Espera'], true)
                        && IncidenciaAccess::canEditarDatos(auth()->user(), $record)
                        && (IncidenciaAccess::isTecnico(auth()->user()) || IncidenciaAccess::isSupervisorOrAdmin(auth()->user())))
                    ->form([
                        Forms\Components\Textarea::make('causa_raiz_parcial')
                            ->label('Informe de Causa Raíz Parcial (qué se descartó)')
                            ->required()
                            ->rows(2),
                        Forms\Components\Textarea::make('plan_accion')
                            ->label('Plan de Acción (Nueva OT)')
                            ->required()
                            ->rows(2),
                        Forms\Components\Textarea::make('motivo_reprogramacion')
                            ->label('Justificación de Reprogramación')
                            ->required()
                            ->rows(2),
                    ])
                    ->action(function (Incidencia $record, array $data) {
                        if (!IncidenciaAccess::canEditarDatos(auth()->user(), $record) || IncidenciaAccess::isComercial(auth()->user())) {
                            Notification::make()->title('Permiso denegado')->danger()->send();
                            return;
                        }
                        $ot = OrdenTrabajo::create([
                            'incidencia_id'         => $record->id,
                            'tipo_ot'               => 'reprogramacion',
                            'departamento_destino'  => 'Operacion_Instalaciones',
                            'especialista_id'       => $record->tecnico_id,
                            'brigada_id'            => $record->brigada_id,
                            'alcance'               => $data['plan_accion'],
                            'causa_raiz_parcial'    => $data['causa_raiz_parcial'],
                            'plan_accion'           => $data['plan_accion'],
                            'motivo_reprogramacion' => $data['motivo_reprogramacion'],
                            'resuelta_primera_visita' => false,
                            'estado_ot'             => 'emitida',
                        ]);

                        $record->update([
                            'estado'                  => 'En_Espera',
                            'resuelta_primera_visita' => false,
                            'visitas_count'           => ((int) $record->visitas_count) + 1,
                        ]);

                        $record->registrarDocumento(
                            4,
                            'causa_raiz_parcial',
                            "Reprogramación / Causa raíz parcial ({$ot->numero_ot})",
                            $data['causa_raiz_parcial'] . ' | Plan: ' . $data['plan_accion'] . ' | Justif.: ' . $data['motivo_reprogramacion'],
                            null,
                            true
                        );

                        IncidenciaNotificationService::notificarOtEmitida($ot, auth()->user());

                        Notification::make()
                            ->title('Reprogramada con nueva OT')
                            ->body("Se generó {$ot->numero_ot} para la siguiente visita.")
                            ->warning()
                            ->send();
                    }),

                // ─── Culminar Intervención ───
                Tables\Actions\Action::make('resolver')
                    ->label('Culminar')
                    ->icon('heroicon-m-check-circle')
                    ->color('primary')
                    ->visible(fn (Incidencia $record) => in_array($record->estado, ['Asignada', 'En_Progreso', 'En_Espera'], true)
                        && IncidenciaAccess::canEditarDatos(auth()->user(), $record)
                        && (IncidenciaAccess::isTecnico(auth()->user()) || IncidenciaAccess::isSupervisorOrAdmin(auth()->user())))
                    ->form([
                        Forms\Components\DateTimePicker::make('fecha_resolucion')
                            ->label('Fecha y Hora Real de Resolución')
                            ->default(now())
                            ->required()
                            ->native(false),

                        Forms\Components\Toggle::make('resuelta_primera_visita')
                            ->label('¿Resuelto en primera visita?')
                            ->default(fn (Incidencia $record) => ((int) $record->visitas_count) <= 1),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('gasto_transporte')->label('Transporte ($)')->numeric()->prefix('$')->default(0),
                                Forms\Components\TextInput::make('gasto_almuerzo')->label('Almuerzo ($)')->numeric()->prefix('$')->default(0),
                                Forms\Components\TextInput::make('costo_estimado')->label('Repuestos / Mat. ($)')->numeric()->prefix('$')->default(0),
                                Forms\Components\TextInput::make('monto_facturado')->label('Facturado ($)')->numeric()->prefix('$'),
                            ]),

                        Forms\Components\Textarea::make('causa_raiz_definitiva')
                            ->label('Causa Raíz Definitiva')
                            ->required()
                            ->rows(2),

                        Forms\Components\Textarea::make('solucion')
                            ->label('Informe Final de Resolución')
                            ->required()
                            ->rows(2),
                    ])
                    ->action(function (Incidencia $record, array $data) {
                        if (!IncidenciaAccess::canEditarDatos(auth()->user(), $record) || IncidenciaAccess::isComercial(auth()->user())) {
                            Notification::make()->title('Permiso denegado')->danger()->send();
                            return;
                        }
                        $record->update([
                            'estado'                  => 'Resuelta',
                            'causa_raiz_definitiva'   => $data['causa_raiz_definitiva'],
                            'solucion'                => $data['solucion'],
                            'resuelta_primera_visita' => $data['resuelta_primera_visita'] ?? true,
                            'costo_estimado'          => $data['costo_estimado'] ?? 0,
                            'gasto_transporte'        => $data['gasto_transporte'] ?? 0,
                            'gasto_almuerzo'          => $data['gasto_almuerzo'] ?? 0,
                            'monto_facturado'         => $data['monto_facturado'] ?? null,
                            'fecha_resolucion'        => $data['fecha_resolucion'] ?? now(),
                        ]);

                        $record->registrarDocumento(5, 'informe_final', 'Informe Final de Resolución', $data['solucion'], null, true);

                        Notification::make()->title('Incidencia Culminada')->body('Pasa a revisión / cierre.')->success()->send();
                    }),

                // ─── Cambio rápido de estado (Solo Supervisor / Comercial / Admin) ───
                Tables\Actions\Action::make('cambiar_estado')
                    ->label('Cambiar estado')
                    ->icon('heroicon-m-arrows-right-left')
                    ->color('primary')
                    ->visible(fn () => static::canCambiarEstado())
                    ->form([
                        Forms\Components\Select::make('estado')
                            ->label('Nuevo Estado')
                            ->options(Incidencia::ESTADO_LABELS)
                            ->default(fn (Incidencia $record) => $record->estado)
                            ->required()
                            ->native(false),
                    ])
                    ->action(function (Incidencia $record, array $data) {
                        if (!static::canCambiarEstado()) {
                            Notification::make()->title('Permiso denegado')->danger()->send();
                            return;
                        }
                        $anterior = $record->estado;
                        $nuevo = $data['estado'];
                        if ($anterior === $nuevo) {
                            return;
                        }
                        $updates = ['estado' => $nuevo];
                        $extra = '';
                        if ($nuevo === 'Pendiente') {
                            $updates = array_merge($updates, Incidencia::camposResetSinAsignar());
                            $extra = ' · Se limpiaron los datos de distribución y SLA.';
                        }
                        if ($nuevo === 'Revisada_Supervisor' && !$record->fecha_revision_supervisor) {
                            $updates['fecha_revision_supervisor'] = now();
                            $updates['revisado_por'] = auth()->id();
                        }
                        if ($nuevo === 'Resuelta' && !$record->fecha_resolucion) {
                            $updates['fecha_resolucion'] = now();
                        }
                        if ($nuevo === 'Cerrada' && !$record->fecha_cierre) {
                            $updates['fecha_cierre'] = now();
                        }
                        $record->update($updates);
                        $record->registrarDocumento(
                            $record->tramo_actual,
                            'ticket',
                            'Cambio de estado',
                            (Incidencia::ESTADO_LABELS[$anterior] ?? $anterior) . ' → ' . (Incidencia::ESTADO_LABELS[$nuevo] ?? $nuevo) . ' · Por: ' . (auth()->user()?->name ?? 'Usuario') . $extra,
                            null,
                            false
                        );
                        Notification::make()->title('Estado actualizado')->body($extra !== '' ? ltrim($extra, ' ·') : null)->success()->send();
                    }),

                // ─── VºBº Supervisor ───
                Tables\Actions\Action::make('aprobar_supervisor')
                    ->label('VºBº')
                    ->icon('heroicon-m-shield-check')
                    ->color('success')
                    ->visible(fn (Incidencia $record) => $record->estado === 'Resuelta' && IncidenciaAccess::isSupervisorOrAdmin(auth()->user()))
                    ->form([
                        Forms\Components\Textarea::make('notas_supervisor')
                            ->label('Dictamen Técnico y Validación de Gastos')
                            ->required()
                            ->rows(2),
                    ])
                    ->action(function (Incidencia $record, array $data) {
                        if (!IncidenciaAccess::isSupervisorOrAdmin(auth()->user())) {
                            Notification::make()->title('Permiso denegado')->danger()->send();
                            return;
                        }
                        $record->update([
                            'estado'                    => 'Revisada_Supervisor',
                            'revisado_por'              => auth()->id(),
                            'fecha_revision_supervisor' => now(),
                            'notas_supervisor'          => $data['notas_supervisor'],
                        ]);

                        Notification::make()->title('Visto Bueno Otorgado')->success()->send();
                    }),

                // ─── Cierre Comercial + Confirmación Cliente ───
                Tables\Actions\Action::make('cierre_comercial')
                    ->label('Validar Cierre')
                    ->icon('heroicon-m-document-check')
                    ->color('success')
                    ->visible(fn (Incidencia $record) => IncidenciaAccess::canValidarCierre(auth()->user(), $record))
                    ->form([
                        Forms\Components\Toggle::make('conformidad_cliente')
                            ->label('¿Cliente conforme con el servicio?')
                            ->default(true),
                        Forms\Components\Select::make('confirmacion_cliente_via')
                            ->label('Vía de Confirmación')
                            ->options([
                                'firma_sitio' => 'Firma en Sitio',
                                'whatsapp'    => 'WhatsApp / Chatwoot',
                                'llamada'     => 'Llamada',
                                'correo'      => 'Correo',
                            ])
                            ->default('whatsapp')
                            ->required(),
                        Forms\Components\Textarea::make('observaciones_cierre_comercial')
                            ->label('Observaciones de Cierre')
                            ->rows(2),
                    ])
                    ->action(function (Incidencia $record, array $data) {
                        if (!IncidenciaAccess::canValidarCierre(auth()->user(), $record)) {
                            Notification::make()->title('Permiso denegado')->danger()->send();
                            return;
                        }
                        $record->update([
                            'estado'                         => 'Cerrada',
                            'cerrado_por'                    => auth()->id(),
                            'conformidad_cliente'            => $data['conformidad_cliente'] ?? true,
                            'confirmacion_cliente_via'       => $data['confirmacion_cliente_via'],
                            'confirmacion_cliente_fecha'     => now(),
                            'observaciones_cierre_comercial' => $data['observaciones_cierre_comercial'] ?? null,
                            'fecha_cierre'                   => now(),
                        ]);

                        $record->registrarDocumento(
                            5,
                            'confirmacion_cliente',
                            'Confirmación de cierre del cliente',
                            'Vía: ' . $data['confirmacion_cliente_via'] . ' · ' . ($data['observaciones_cierre_comercial'] ?? 'Sin observaciones.'),
                            null,
                            true
                        );

                        Notification::make()->title('Incidencia Cerrada')->success()->send();
                    }),

                // ─── Análisis Post-Incidente y Base de Conocimiento ───
                Tables\Actions\Action::make('postmortem')
                    ->label('Análisis Post-Incidente')
                    ->icon('heroicon-m-light-bulb')
                    ->color('gray')
                    ->visible(fn (Incidencia $record) => IncidenciaAccess::canAgregarAnalisisPostIncidente(auth()->user(), $record) && !$record->postmortem_completado)
                    ->form([
                        Forms\Components\Textarea::make('leccion_aprendida')->label('Lección Aprendida')->required()->rows(2),
                        Forms\Components\Textarea::make('accion_correctiva')->label('Acción Correctiva')->required()->rows(2),
                        Forms\Components\Toggle::make('es_reincidente')->label('¿Incidencia reincidente?'),
                        Forms\Components\Toggle::make('actualizo_base_conocimiento')->label('¿Actualizar Base de Conocimiento (KB)?')->live(),
                        Forms\Components\Select::make('kb_origen_incidencia_id')
                            ->label('Tomar procedimiento existente (opcional)')
                            ->options(fn (Incidencia $record) => Incidencia::query()
                                ->whereNotNull('kb_titulo')
                                ->where('kb_titulo', '!=', '')
                                ->where('id', '!=', $record->id)
                                ->latest('id')
                                ->get()
                                ->mapWithKeys(fn ($inc) => [$inc->id => "{$inc->codigo} · {$inc->kb_titulo}"]))
                            ->searchable()
                            ->live()
                            ->visible(fn (Get $get) => (bool) $get('actualizo_base_conocimiento'))
                            ->afterStateUpdated(function (Set $set, $state) {
                                if (!$state) {
                                    return;
                                }
                                $origen = Incidencia::find($state);
                                if ($origen) {
                                    $set('kb_titulo', $origen->kb_titulo);
                                    $set('kb_procedimiento', $origen->kb_procedimiento);
                                }
                            }),
                        Forms\Components\TextInput::make('kb_titulo')
                            ->label('Título artículo KB')
                            ->required(fn (Get $get) => (bool) $get('actualizo_base_conocimiento'))
                            ->visible(fn (Get $get) => (bool) $get('actualizo_base_conocimiento')),
                        Forms\Components\Textarea::make('kb_procedimiento')
                            ->label('Acción / Procedimiento Realizado (KB)')
                            ->required(fn (Get $get) => (bool) $get('actualizo_base_conocimiento'))
                            ->visible(fn (Get $get) => (bool) $get('actualizo_base_conocimiento'))
                            ->rows(2),
                        Forms\Components\Textarea::make('propuesta_mejora')->label('Propuesta de Mejora')->rows(2),
                    ])
                    ->action(function (Incidencia $record, array $data) {
                        if (!IncidenciaAccess::canAgregarAnalisisPostIncidente(auth()->user(), $record)) {
                            Notification::make()->title('Permiso denegado')->danger()->send();
                            return;
                        }
                        $kbTitulo = $data['kb_titulo'] ?? null;
                        $kbProc = $data['kb_procedimiento'] ?? null;
                        if (!empty($data['actualizo_base_conocimiento']) && !empty($data['kb_origen_incidencia_id'])) {
                            $origen = Incidencia::find($data['kb_origen_incidencia_id']);
                            if ($origen) {
                                $kbTitulo = $kbTitulo ?: $origen->kb_titulo;
                                $kbProc = $kbProc ?: $origen->kb_procedimiento;
                            }
                        }
                        $record->update([
                            'postmortem_completado'       => true,
                            'postmortem_fecha'            => now(),
                            'postmortem_responsable_id'   => auth()->id(),
                            'leccion_aprendida'           => $data['leccion_aprendida'],
                            'accion_correctiva'           => $data['accion_correctiva'],
                            'es_reincidente'              => $data['es_reincidente'] ?? false,
                            'actualizo_base_conocimiento' => $data['actualizo_base_conocimiento'] ?? false,
                            'kb_origen_incidencia_id'     => $data['kb_origen_incidencia_id'] ?? null,
                            'kb_titulo'                   => $kbTitulo,
                            'kb_procedimiento'            => $kbProc,
                            'propuesta_mejora'            => $data['propuesta_mejora'] ?? null,
                        ]);

                        $record->registrarDocumento(6, 'leccion_aprendida', 'Análisis Post-Incidente', $data['leccion_aprendida'], null, false);
                        Notification::make()->title('Análisis Post-Incidente registrado')->success()->send();
                    }),

                    Tables\Actions\EditAction::make()
                        ->label(fn (Incidencia $record) => IncidenciaAccess::canEditarDatos(auth()->user(), $record) ? 'Editar' : 'Ver / Revisar'),
                ])
                    ->icon('heroicon-m-ellipsis-horizontal')
                    ->label('Acciones')
                    ->tooltip('Acciones')
                    ->color('gray'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => IncidenciaAccess::isSupervisorOrAdmin(auth()->user())),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\OrdenesTrabajoRelationManager::class,
            RelationManagers\DocumentosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListIncidencias::route('/'),
            'kanban' => Pages\KanbanIncidencias::route('/kanban'),
            'create' => Pages\CreateIncidencia::route('/create'),
            'edit'   => Pages\EditIncidencia::route('/{record}/edit'),
        ];
    }
}
