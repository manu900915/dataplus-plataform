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

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('FlujoIncidencia')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        // ─── TRAMO 0 & 1: Entrada, Vía Directa y Triaje (Centro de Gestión) ───
                        Forms\Components\Tabs\Tab::make('0–1 · Entrada y Triaje')
                            ->icon('heroicon-o-inbox-arrow-down')
                            ->disabled(fn (?Incidencia $record) => $record !== null && !IncidenciaAccess::canEditarDatos(auth()->user(), $record))
                            ->schema([
                                Forms\Components\Section::make('Canal de Entrada y Regla de Vía Directa')
                                    ->description('Regla de oro: el ticket formal siempre lo abre el Centro de Gestión. La vía directa del dueño se formaliza en ≤ 24 h.')
                                    ->columns(3)
                                    ->schema([
                                        Forms\Components\Select::make('canal_entrada')
                                            ->label('Canal de Entrada')
                                            ->options([
                                                'formal'            => 'Canal Formal (→ Centro de Gestión)',
                                                'via_directa_dueno' => 'Vía Directa del Dueño (Registro diferido ≤24h)',
                                            ])
                                            ->default('formal')
                                            ->required()
                                            ->native(false)
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                if ($state === 'via_directa_dueno') {
                                                    $set('origen_incidencia', 'dueno');
                                                    $set('estado', 'Registro_Diferido');
                                                    $set('fecha_via_directa', now()->format('Y-m-d H:i'));
                                                    $set('limite_formalizacion_at', now()->addHours(24)->format('Y-m-d H:i'));
                                                } else {
                                                    $set('estado', 'Pendiente');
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
                                            ->helperText('Marcar si ya se ejecutó la acción antes de abrir el ticket formal.'),

                                        Forms\Components\DateTimePicker::make('fecha_via_directa')
                                            ->label('Fecha/Hora Recibida (Vía Directa)')
                                            ->visible(fn (Get $get) => $get('canal_entrada') === 'via_directa_dueno')
                                            ->native(false),

                                        Forms\Components\DateTimePicker::make('limite_formalizacion_at')
                                            ->label('Límite Formalización CG (≤24h)')
                                            ->visible(fn (Get $get) => $get('canal_entrada') === 'via_directa_dueno')
                                            ->native(false),

                                        Forms\Components\TextInput::make('notificado_por_nombre')
                                            ->label('Recibida por (Jefe Dpto. / Espec.)')
                                            ->visible(fn (Get $get) => $get('canal_entrada') === 'via_directa_dueno')
                                            ->maxLength(255),
                                    ]),

                                Forms\Components\Section::make('Ficha de Cliente, Sede y Equipo Afectado')
                                    ->columns(3)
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
                                                if ($state) {
                                                    $ubicaciones = ClienteUbicacion::where('cliente_id', $state)->get();
                                                    if ($ubicaciones->count() === 1) {
                                                        $ub = $ubicaciones->first();
                                                        $set('cliente_ubicacion_id', $ub->id);
                                                        $set('direccion_incidencia', $ub->direccion);
                                                        $set('contacto_local', $ub->contacto_nombre);
                                                        $set('telefono_local', $ub->contacto_telefono);
                                                        return;
                                                    }
                                                }
                                                $set('cliente_ubicacion_id', null);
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
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                $set('servicio_id', null);
                                                if ($state) {
                                                    $ubicacion = ClienteUbicacion::find($state);
                                                    if ($ubicacion) {
                                                        $set('direccion_incidencia', $ubicacion->direccion);
                                                        $set('contacto_local', $ubicacion->contacto_nombre);
                                                        $set('telefono_local', $ubicacion->contacto_telefono);
                                                    }
                                                }
                                            }),

                                        Forms\Components\Select::make('servicio_id')
                                            ->label('Servicio / Equipo Instalado')
                                            ->options(function (Get $get) {
                                                $ubicacionId = $get('cliente_ubicacion_id');
                                                $clienteId = $get('cliente_id');
                                                $query = Servicio::query();

                                                if ($ubicacionId) {
                                                    $query->where('cliente_ubicacion_id', $ubicacionId);
                                                } elseif ($clienteId) {
                                                    $query->whereHas('ubicacion', fn ($q) => $q->where('cliente_id', $clienteId));
                                                } else {
                                                    return [];
                                                }

                                                return $query->get()->mapWithKeys(function ($serv) {
                                                    $detalle = match ($serv->tipo) {
                                                        'CCTV'           => 'CCTV: ' . ($serv->cctv_marca ?? 'DVR/NVR') . ' (' . ($serv->cctv_canales ? $serv->cctv_canales . ' CH' : 'Cámaras') . ')',
                                                        'SACI'           => 'SACI: ' . ($serv->saci_marca ?? 'Alarma') . ' (' . ($serv->saci_solucion ?? 'Sistema') . ')',
                                                        'Gestion_Remota' => 'Gestión Remota: ' . ($serv->gr_tipo_solucion ?? 'Router'),
                                                        default          => "{$serv->tipo} - Estado: {$serv->estado}",
                                                    };
                                                    return [$serv->id => $detalle];
                                                });
                                            })
                                            ->searchable()
                                            ->live()
                                            ->placeholder('Seleccione equipo/servicio...')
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
                                            ->label('Ventana Horaria de Acceso')
                                            ->placeholder('Ej. Lun–Vie 09:00 - 15:00')
                                            ->maxLength(100),

                                        Forms\Components\TextInput::make('direccion_incidencia')
                                            ->label('Dirección de Intervención')
                                            ->columnSpanFull()
                                            ->maxLength(255),
                                    ]),

                                Forms\Components\Section::make('Matriz de Clasificación, Criticidad P1–P4 y SLA')
                                    ->columns(3)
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
                                            ->native(false),

                                        Forms\Components\Select::make('prioridad')
                                            ->label('Criticidad / SLA Objetivo')
                                            ->options(Incidencia::PRIORIDAD_LABELS)
                                            ->required()
                                            ->default('Media')
                                            ->native(false)
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                $horas = Incidencia::slaHorasPorPrioridad($state);
                                                $set('fecha_limite', now()->addHours($horas)->format('Y-m-d H:i'));
                                            }),

                                        Forms\Components\Select::make('estado')
                                            ->label('Estado en el Flujo')
                                            ->options(Incidencia::ESTADO_LABELS)
                                            ->required()
                                            ->default('Pendiente')
                                            ->disabled(fn (?Incidencia $record) => $record !== null && !static::canCambiarEstado())
                                            ->dehydrated(fn (?Incidencia $record) => $record === null || static::canCambiarEstado())
                                            ->helperText(fn (?Incidencia $record) => ($record !== null && !static::canCambiarEstado())
                                                ? 'Solo Supervisor, Comercial o Administrador pueden cambiar el estado.'
                                                : null)
                                            ->native(false),

                                        Forms\Components\Select::make('departamento_asignado')
                                            ->label('Departamento Responsable')
                                            ->options(Incidencia::DEPARTAMENTO_LABELS)
                                            ->default('Operacion_Instalaciones')
                                            ->native(false),

                                        Forms\Components\Select::make('tipo_atencion')
                                            ->label('Tipo de Atención')
                                            ->options([
                                                'remoto' => 'Remoto / Diagnóstico (Soporte I+D)',
                                                'campo'  => 'Campo / Instalación (Operación e Instal.)',
                                                'mixto'  => 'Mixto (Diagnóstico I+D → Campo)',
                                            ])
                                            ->default('campo')
                                            ->native(false)
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                if ($state === 'remoto' || $state === 'mixto') {
                                                    $set('requiere_diagnostico_previo', true);
                                                    $set('departamento_asignado', 'Soporte_ID');
                                                }
                                            }),

                                        Forms\Components\Toggle::make('requiere_diagnostico_previo')
                                            ->label('¿Requiere diagnóstico técnico previo (I+D)?')
                                            ->default(false),
                                    ]),

                                Forms\Components\Section::make('Descripción del Síntoma y Evidencia Inicial')
                                    ->schema([
                                        Forms\Components\TextInput::make('titulo')
                                            ->label('Asunto / Título de la Falla')
                                            ->required()
                                            ->placeholder('Ej: Pérdida de señal en cámara entrada principal')
                                            ->maxLength(255),

                                        Forms\Components\Textarea::make('descripcion')
                                            ->label('Descripción Literal del Síntoma')
                                            ->required()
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

                        // ─── TRAMO 2: Distribución y Tiempos SLA ───
                        Forms\Components\Tabs\Tab::make('2 · Distribución y SLA')
                            ->icon('heroicon-o-paper-airplane')
                            ->disabled(fn (?Incidencia $record) => $record !== null && !IncidenciaAccess::canEditarDatos(auth()->user(), $record))
                            ->schema([
                                Forms\Components\Section::make('Asignación y Control de SLA')
                                    ->columns(3)
                                    ->schema([
                                        Forms\Components\Select::make('tecnico_id')
                                            ->label('Especialista / Técnico Responsable')
                                            ->relationship('tecnico', 'name', fn (Builder $query) => static::getUsuariosOperativosQuery())
                                            ->searchable()
                                            ->preload()
                                            ->placeholder('Seleccione responsable...'),

                                        Forms\Components\Select::make('brigada_id')
                                            ->label('Brigada Asignada')
                                            ->relationship('brigada', 'nombre')
                                            ->searchable()
                                            ->preload()
                                            ->placeholder('Sin brigada (opcional)'),

                                        Forms\Components\DateTimePicker::make('fecha_limite')
                                            ->label('Fecha Límite (SLA)')
                                            ->native(false),

                                        Forms\Components\DateTimePicker::make('fecha_reporte')
                                            ->label('Fecha/Hora de Reporte')
                                            ->default(now())
                                            ->native(false),

                                        Forms\Components\DateTimePicker::make('fecha_asignacion')
                                            ->label('Fecha/Hora de Distribución')
                                            ->native(false),

                                        Forms\Components\Placeholder::make('metrica_sla')
                                            ->label('Estado Actual del SLA')
                                            ->content(function (?Incidencia $record): string {
                                                if (!$record) {
                                                    return 'Se calculará al guardar';
                                                }
                                                if ($record->fecha_resolucion) {
                                                    if ($record->cumplio_sla === true) {
                                                        return '✅ CUMPLIDO (' . ($record->tiempo_resolucion_texto ?? '') . ')';
                                                    }
                                                    if ($record->cumplio_sla === false) {
                                                        return '❌ EXCEDIDO (superó el plazo SLA)';
                                                    }
                                                    return 'Resuelta (sin límite configurado)';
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

                        // ─── TRAMO 3: Diagnóstico (Soporte I+D) ───
                        Forms\Components\Tabs\Tab::make('3 · Diagnóstico I+D')
                            ->icon('heroicon-o-cpu-chip')
                            ->disabled(fn (?Incidencia $record) => $record !== null && !IncidenciaAccess::canEditarDatos(auth()->user(), $record))
                            ->schema([
                                Forms\Components\Section::make('Informe de Diagnóstico Técnico (Soporte I+D)')
                                    ->description('Documenta el síntoma reproducido, pruebas/logs, causa preliminar y propuesta de solución.')
                                    ->columns(2)
                                    ->schema([
                                        Forms\Components\Textarea::make('diagnostico')
                                            ->label('Informe de Diagnóstico / Síntoma Reproducido')
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        Forms\Components\Textarea::make('diagnostico_pruebas_logs')
                                            ->label('Registro de Pruebas / Logs')
                                            ->rows(3),

                                        Forms\Components\Textarea::make('diagnostico_causa_preliminar')
                                            ->label('Causa Raíz Preliminar / Hipótesis')
                                            ->rows(3),

                                        Forms\Components\Textarea::make('propuesta_solucion')
                                            ->label('Propuesta de Solución (Remoto vs. Campo y Riesgos)')
                                            ->rows(3),

                                        Forms\Components\Textarea::make('repuestos_sugeridos')
                                            ->label('Repuestos / Herramientas Sugeridas')
                                            ->rows(3),

                                        Forms\Components\TextInput::make('tiempo_estimado_horas')
                                            ->label('Tiempo Estimado (h)')
                                            ->numeric()
                                            ->step(0.5),

                                        Forms\Components\Toggle::make('requiere_visita_campo')
                                            ->label('¿Requiere derivar OT a Campo (Operación e Instalaciones)?')
                                            ->default(true),
                                    ]),
                            ]),

                        // ─── TRAMO 4: Intervención en Campo ───
                        Forms\Components\Tabs\Tab::make('4 · Campo e Intervención')
                            ->icon('heroicon-o-wrench-screwdriver')
                            ->disabled(fn (?Incidencia $record) => $record !== null && !IncidenciaAccess::canEditarDatos(auth()->user(), $record))
                            ->schema([
                                Forms\Components\Section::make('Checklist de Intervención')
                                    ->schema([
                                        Forms\Components\Repeater::make('checklist_intervencion')
                                            ->label('Pasos Ejecutados y Pruebas')
                                            ->schema([
                                                Forms\Components\TextInput::make('paso')
                                                    ->label('Paso / Verificación')
                                                    ->required()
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

                                Forms\Components\Section::make('Registro de Materiales y Repuestos Usados')
                                    ->schema([
                                        Forms\Components\Repeater::make('materiales_usados')
                                            ->label('Repuestos / Materiales (con serial)')
                                            ->schema([
                                                Forms\Components\TextInput::make('nombre')
                                                    ->label('Material / Repuesto')
                                                    ->required()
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

                                Forms\Components\Section::make('Evidencia Fotográfica (Antes / Después) y Acta de Conformidad')
                                    ->columns(2)
                                    ->schema([
                                        Forms\Components\FileUpload::make('fotos_antes')
                                            ->label('Fotos ANTES de la intervención')
                                            ->image()
                                            ->multiple()
                                            ->disk('public')
                                            ->directory('incidencias/fotos-antes')
                                            ->openable()
                                            ->downloadable(),

                                        Forms\Components\FileUpload::make('fotos_despues')
                                            ->label('Fotos DESPUÉS y etiquetado')
                                            ->image()
                                            ->multiple()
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
                                            ->native(false),

                                        Forms\Components\TextInput::make('acta_conformidad_firma_nombre')
                                            ->label('Responsable que Firma en Sitio'),

                                        Forms\Components\FileUpload::make('acta_conformidad_archivo')
                                            ->label('Acta de Conformidad Escaneada / Foto')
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
                            ]),

                        // ─── TRAMO 5: Cierre, Costes y Horas ───
                        Forms\Components\Tabs\Tab::make('5 · Cierre y Costes')
                            ->icon('heroicon-o-check-badge')
                            ->schema([
                                Forms\Components\Section::make('Informe Final de Resolución')
                                    ->columns(2)
                                    ->schema([
                                        Forms\Components\Textarea::make('causa_raiz_definitiva')
                                            ->label('Causa Raíz Definitiva')
                                            ->rows(3),

                                        Forms\Components\Textarea::make('solucion')
                                            ->label('Solución Aplicada / Informe Final')
                                            ->rows(3),

                                        Forms\Components\DateTimePicker::make('fecha_resolucion')
                                            ->label('Fecha/Hora de Resolución Técnica')
                                            ->native(false),

                                        Forms\Components\DatePicker::make('proximo_mantenimiento')
                                            ->label('Próximo Mantenimiento Recomendado')
                                            ->native(false),
                                    ]),

                                Forms\Components\Section::make('Horas por Departamento y Costes Imputables')
                                    ->columns(4)
                                    ->schema([
                                        Forms\Components\TextInput::make('horas_centro_gestion')
                                            ->label('Horas CG')
                                            ->numeric()
                                            ->default(0),

                                        Forms\Components\TextInput::make('horas_soporte_id')
                                            ->label('Horas I+D')
                                            ->numeric()
                                            ->default(0),

                                        Forms\Components\TextInput::make('horas_operaciones')
                                            ->label('Horas Operaciones')
                                            ->numeric()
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
                                            ->label('Facturado Cliente ($)')
                                            ->numeric()
                                            ->prefix('$'),

                                        Forms\Components\Textarea::make('detalle_gastos')
                                            ->label('Detalle de Gastos Operativos')
                                            ->columnSpanFull()
                                            ->rows(2),
                                    ]),

                                Forms\Components\Section::make('VºBº Supervisor y Confirmación del Cliente')
                                    ->columns(2)
                                    ->schema([
                                        Forms\Components\Textarea::make('notas_supervisor')
                                            ->label('Dictamen Técnico del Supervisor')
                                            ->rows(2)
                                            ->columnSpanFull(),

                                        Forms\Components\Toggle::make('conformidad_cliente')
                                            ->label('¿Cliente conforme con el servicio?')
                                            ->default(true),

                                        Forms\Components\Select::make('confirmacion_cliente_via')
                                            ->label('Canal de Confirmación')
                                            ->options([
                                                'firma_sitio' => 'Firma en Sitio',
                                                'whatsapp'    => 'WhatsApp / Chatwoot',
                                                'llamada'     => 'Llamada Telefónica',
                                                'correo'      => 'Correo Electrónico',
                                            ])
                                            ->native(false),

                                        Forms\Components\Textarea::make('observaciones_cierre_comercial')
                                            ->label('Observaciones de Cierre Comercial')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        // ─── TRAMO 6: Análisis Post-Incidente y Mejora Continua ───
                        Forms\Components\Tabs\Tab::make('6 · Análisis Post-Incidente y KB')
                            ->icon('heroicon-o-light-bulb')
                            ->disabled(fn (?Incidencia $record) => $record !== null && !IncidenciaAccess::canAgregarAnalisisPostIncidente(auth()->user(), $record))
                            ->schema([
                                Forms\Components\Section::make('Análisis Post-Incidente y Base de Conocimiento')
                                    ->columns(2)
                                    ->schema([
                                        Forms\Components\Toggle::make('postmortem_completado')
                                            ->label('Análisis Post-Incidente completado'),

                                        Forms\Components\Toggle::make('es_reincidente')
                                            ->label('¿Es incidencia reincidente?'),

                                        Forms\Components\Textarea::make('leccion_aprendida')
                                            ->label('Lección Aprendida / Conclusiones')
                                            ->rows(3),

                                        Forms\Components\Textarea::make('accion_correctiva')
                                            ->label('Acción Correctiva Definida')
                                            ->rows(3),

                                        Forms\Components\Select::make('postmortem_responsable_id')
                                            ->label('Responsable del análisis')
                                            ->relationship('postmortemResponsable', 'name')
                                            ->searchable()
                                            ->preload(),

                                        Forms\Components\Toggle::make('actualizo_base_conocimiento')
                                            ->label('¿Actualizó la Base de Conocimiento (KB)?'),

                                        Forms\Components\TextInput::make('kb_titulo')
                                            ->label('Título Artículo KB / Procedimiento')
                                            ->columnSpanFull(),

                                        Forms\Components\Textarea::make('kb_procedimiento')
                                            ->label('Procedimiento Técnico (KB)')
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
                    ->label('Tramo / Estado')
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
                    // ─── Acción para Técnico / Especialista: Tomar incidencia disponible ───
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
                                "El especialista {$user->name} aceptó la incidencia {$record->codigo}.",
                                null,
                                false
                            );
                            IncidenciaNotificationService::notificarIncidenciaTomada($record, $user);
                            Notification::make()->title("Tomaste {$record->codigo}")->success()->send();
                        }),

                    // ─── Tramo 0 → 1: Formalizar Vía Directa en Centro de Gestión ───
                    Tables\Actions\Action::make('formalizar_cg')
                        ->label('Formalizar CG')
                    ->icon('heroicon-m-inbox-arrow-down')
                    ->color('warning')
                    ->visible(fn (Incidencia $record) => $record->estado === 'Registro_Diferido' && IncidenciaAccess::canCrear(auth()->user()))
                    ->form([
                        Forms\Components\Select::make('prioridad')
                            ->label('Criticidad / SLA')
                            ->options(Incidencia::PRIORIDAD_LABELS)
                            ->default(fn (Incidencia $record) => $record->prioridad)
                            ->required(),
                        Forms\Components\Select::make('departamento_asignado')
                            ->label('Departamento Destino')
                            ->options(Incidencia::DEPARTAMENTO_LABELS)
                            ->default('Operacion_Instalaciones')
                            ->required(),
                        Forms\Components\Toggle::make('requiere_diagnostico_previo')
                            ->label('¿Requiere diagnóstico previo en Soporte I+D?')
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
                        $horas = Incidencia::slaHorasPorPrioridad($data['prioridad']);
                        $record->update([
                            'estado'                      => 'Pendiente',
                            'prioridad'                   => $data['prioridad'],
                            'departamento_asignado'       => $data['departamento_asignado'],
                            'requiere_diagnostico_previo' => $data['requiere_diagnostico_previo'] ?? false,
                            'es_retroactiva'              => $data['es_retroactiva'] ?? false,
                            'formalizado_en_cg_at'        => now(),
                            'formalizado_por'             => auth()->id(),
                            'fecha_limite'                => now()->addHours($horas),
                        ]);

                        $record->registrarDocumento(
                            1,
                            'ticket',
                            "Ticket formal {$record->codigo} (desde vía directa)",
                            'Formalizado en Centro de Gestión por ' . (auth()->user()?->name ?? 'CG') . ' · SLA: ' . Incidencia::PRIORIDAD_LABELS[$data['prioridad']],
                            null,
                            true
                        );

                        Notification::make()
                            ->title('Ticket formalizado en Centro de Gestión')
                            ->body("{$record->codigo} pasó a Tramo 1 (Triaje).")
                            ->success()
                            ->send();
                    }),

                // ─── Tramo 1 → 2: Distribuir y emitir OT ───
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

                // ─── Tramo 3: Registrar Diagnóstico I+D (y derivar OT a campo si aplica) ───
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

                // ─── Tramo 4: Escalar / Reprogramar si NO se resolvió en primera visita ───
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

                // ─── Tramo 4 → 5: Culminar Intervención ───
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
                            (Incidencia::ESTADO_LABELS[$anterior] ?? $anterior) . ' → ' . (Incidencia::ESTADO_LABELS[$nuevo] ?? $nuevo) . ' · Por: ' . (auth()->user()?->name ?? 'Usuario'),
                            null,
                            false
                        );
                        Notification::make()->title('Estado actualizado')->success()->send();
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

                // ─── Tramo 5: Cierre Comercial + Confirmación Cliente ───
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

                // ─── Tramo 6: Análisis Post-Incidente y Lección Aprendida ───
                Tables\Actions\Action::make('postmortem')
                    ->label('Análisis Post-Incidente')
                    ->icon('heroicon-m-light-bulb')
                    ->color('gray')
                    ->visible(fn (Incidencia $record) => IncidenciaAccess::canAgregarAnalisisPostIncidente(auth()->user(), $record) && !$record->postmortem_completado)
                    ->form([
                        Forms\Components\Textarea::make('leccion_aprendida')->label('Conclusiones / Lección Aprendida')->required()->rows(2),
                        Forms\Components\Textarea::make('accion_correctiva')->label('Acción Correctiva')->rows(2),
                        Forms\Components\Toggle::make('es_reincidente')->label('¿Incidencia reincidente?'),
                        Forms\Components\Toggle::make('actualizo_base_conocimiento')->label('¿Actualizó Base de Conocimiento (KB)?'),
                        Forms\Components\TextInput::make('kb_titulo')->label('Título artículo KB'),
                        Forms\Components\Textarea::make('propuesta_mejora')->label('Propuesta de Mejora')->rows(2),
                    ])
                    ->action(function (Incidencia $record, array $data) {
                        if (!IncidenciaAccess::canAgregarAnalisisPostIncidente(auth()->user(), $record)) {
                            Notification::make()->title('Permiso denegado')->danger()->send();
                            return;
                        }
                        $record->update([
                            'postmortem_completado'       => true,
                            'postmortem_fecha'            => now(),
                            'postmortem_responsable_id'   => auth()->id(),
                            'leccion_aprendida'           => $data['leccion_aprendida'],
                            'accion_correctiva'           => $data['accion_correctiva'] ?? null,
                            'es_reincidente'              => $data['es_reincidente'] ?? false,
                            'actualizo_base_conocimiento' => $data['actualizo_base_conocimiento'] ?? false,
                            'kb_titulo'                   => $data['kb_titulo'] ?? null,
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
