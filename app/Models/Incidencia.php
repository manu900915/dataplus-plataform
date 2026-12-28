<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incidencia extends Model
{
    use HasFactory;

    public const SLA_HORAS = [
        'Critica' => 1,   // P1 (Crítico): ≤ 1 h
        'Alta'    => 4,   // P2 (Alto): ≤ 4 h
        'Media'   => 24,  // P3 (Medio): ≤ 24 h
        'Baja'    => 72,  // P4 (Bajo): ≤ 72 h
    ];

    public const PRIORIDAD_LABELS = [
        'Critica' => 'P1 · Crítico (≤1 h)',
        'Alta'    => 'P2 · Alto (≤4 h)',
        'Media'   => 'P3 · Medio (≤24 h)',
        'Baja'    => 'P4 · Bajo (≤72 h)',
    ];

    public const ESTADO_LABELS = [
        'Registro_Diferido'   => '0. Aviso Vía Directa (≤24h)',
        'Pendiente'           => '1. Triaje (Centro Gestión)',
        'Asignada'            => '2. Distribución / OT Emitida',
        'En_Diagnostico'      => '3. Diagnóstico (Soporte I+D)',
        'En_Progreso'         => '4. Intervención en Campo',
        'En_Espera'           => '4. Escalamiento / Reprogramada',
        'Resuelta'            => '5. Culminada (Por Revisar)',
        'Revisada_Supervisor' => '5. VºBº Supervisor (Por Cerrar)',
        'Cerrada'             => '6. Cerrada / Análisis Post-Incidente',
        'Cancelada'           => 'Cancelada',
    ];

    public const DEPARTAMENTO_LABELS = [
        'Centro_Gestion'          => 'Centro de Gestión',
        'Soporte_ID'              => 'Soporte I+D',
        'Operacion_Instalaciones' => 'Operación e Instalaciones',
    ];

    protected $fillable = [
        'codigo',
        'canal_entrada',
        'origen_incidencia',
        'tipo',
        'departamento_asignado',
        'tipo_atencion',
        'requiere_diagnostico_previo',
        'cliente_id',
        'cliente_ubicacion_id',
        'servicio_id',
        'direccion_incidencia',
        'contacto_local',
        'telefono_local',
        'ventana_horaria',
        'titulo',
        'descripcion',
        'evidencias_entrada',
        // Tramo 3 - Diagnóstico I+D
        'diagnostico',
        'diagnostico_pruebas_logs',
        'diagnostico_causa_preliminar',
        'propuesta_solucion',
        'repuestos_sugeridos',
        'tiempo_estimado_horas',
        'diagnostico_fecha',
        'diagnostico_por',
        'requiere_visita_campo',
        // Asignación y revisión
        'tecnico_id',
        'brigada_id',
        'revisado_por',
        'fecha_revision_supervisor',
        'notas_supervisor',
        // Estado y prioridad
        'estado',
        'prioridad',
        // Fechas y SLA
        'fecha_reporte',
        'fecha_via_directa',
        'limite_formalizacion_at',
        'formalizado_en_cg_at',
        'formalizado_por',
        'es_retroactiva',
        'fecha_asignacion',
        'fecha_inicio_trabajo',
        'fecha_limite',
        'fecha_resolucion',
        'fecha_cierre',
        // Tramo 4 - Campo
        'solucion',
        'checklist_intervencion',
        'materiales_usados',
        'fotos_antes',
        'fotos_despues',
        'notas_internas',
        'requiere_repuestos',
        'conformidad_cliente',
        'acta_conformidad_estado',
        'acta_conformidad_firma_nombre',
        'acta_conformidad_fecha',
        'acta_conformidad_notas',
        'acta_conformidad_archivo',
        'resuelta_primera_visita',
        'visitas_count',
        // Tramo 5 - Cierre, tiempos y costes
        'causa_raiz_definitiva',
        'observaciones_cierre_comercial',
        'confirmacion_cliente_via',
        'confirmacion_cliente_fecha',
        'confirmacion_cliente_detalle',
        'proximo_mantenimiento',
        'costo_estimado',
        'gasto_transporte',
        'gasto_almuerzo',
        'monto_facturado',
        'detalle_gastos',
        'horas_centro_gestion',
        'horas_soporte_id',
        'horas_operaciones',
        // Tramo 6 - Post-mortem y mejora
        'postmortem_completado',
        'leccion_aprendida',
        'accion_correctiva',
        'postmortem_responsable_id',
        'actualizo_base_conocimiento',
        'kb_titulo',
        'kb_procedimiento',
        'es_reincidente',
        'propuesta_mejora',
        'postmortem_fecha',
        // Auditoría
        'creado_por',
        'notificado_por_id',
        'notificado_por_nombre',
        'cerrado_por',
    ];

    protected $casts = [
        'fecha_reporte' => 'datetime',
        'fecha_via_directa' => 'datetime',
        'limite_formalizacion_at' => 'datetime',
        'formalizado_en_cg_at' => 'datetime',
        'fecha_asignacion' => 'datetime',
        'fecha_inicio_trabajo' => 'datetime',
        'fecha_limite' => 'datetime',
        'diagnostico_fecha' => 'datetime',
        'acta_conformidad_fecha' => 'datetime',
        'fecha_resolucion' => 'datetime',
        'fecha_revision_supervisor' => 'datetime',
        'confirmacion_cliente_fecha' => 'datetime',
        'fecha_cierre' => 'datetime',
        'proximo_mantenimiento' => 'date',
        'postmortem_fecha' => 'datetime',
        'evidencias_entrada' => 'array',
        'checklist_intervencion' => 'array',
        'materiales_usados' => 'array',
        'fotos_antes' => 'array',
        'fotos_despues' => 'array',
        'requiere_diagnostico_previo' => 'boolean',
        'requiere_visita_campo' => 'boolean',
        'requiere_repuestos' => 'boolean',
        'conformidad_cliente' => 'boolean',
        'resuelta_primera_visita' => 'boolean',
        'es_retroactiva' => 'boolean',
        'postmortem_completado' => 'boolean',
        'actualizo_base_conocimiento' => 'boolean',
        'es_reincidente' => 'boolean',
        'visitas_count' => 'integer',
        'tiempo_estimado_horas' => 'decimal:2',
        'horas_centro_gestion' => 'decimal:2',
        'horas_soporte_id' => 'decimal:2',
        'horas_operaciones' => 'decimal:2',
        'costo_estimado' => 'decimal:2',
        'gasto_transporte' => 'decimal:2',
        'gasto_almuerzo' => 'decimal:2',
        'monto_facturado' => 'decimal:2',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(ClienteUbicacion::class, 'cliente_ubicacion_id');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }

    public function brigada(): BelongsTo
    {
        return $this->belongsTo(Brigada::class, 'brigada_id');
    }

    public function supervisorRevisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }

    public function diagnosticoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diagnostico_por');
    }

    public function formalizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'formalizado_por');
    }

    public function notificador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'notificado_por_id');
    }

    public function postmortemResponsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'postmortem_responsable_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function cerrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }

    public function ordenesTrabajo(): HasMany
    {
        return $this->hasMany(OrdenTrabajo::class, 'incidencia_id')->latest('id');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(IncidenciaDocumento::class, 'incidencia_id')->orderBy('tramo')->latest('id');
    }

    public static function slaHorasPorPrioridad(?string $prioridad): int
    {
        return static::SLA_HORAS[$prioridad] ?? 24;
    }

    /**
     * Checklist estándar de Orden de Trabajo organizado por fases (Antes, Durante y Cierre).
     */
    public const CHECKLIST_OT_FASES = [
        'Antes de comenzar' => [
            'Materiales disponibles',
            'Herramientas disponibles',
            'Equipos comprobados',
            'Seguridad verificada',
            'Cliente informado / trabajo aceptado',
        ],
        'Durante la ejecución' => [
            'Instalación según diseño',
            'Materiales adicionales registrados',
            'Cambios de diseño',
            'Pruebas realizadas',
            'Evidencia fotográfica',
        ],
        'Cierre' => [
            'Puesta en marcha',
            'Limpieza',
            'Material sobrante contabilizado',
            'Herramientas contabilizadas',
            'Cliente recibe explicación',
            'Trabajo conforme',
            'OT cerrada',
        ],
    ];

    public static function defaultChecklistPorTipo(?string $tipo): array
    {
        $items = [];
        foreach (static::CHECKLIST_OT_FASES as $fase => $pasos) {
            foreach ($pasos as $paso) {
                $items[] = [
                    'fase' => $fase,
                    'paso' => $paso,
                    'completado' => false,
                    'notas' => '',
                ];
            }
        }

        return $items;
    }

    public function registrarDocumento(int $tramo, string $tipoDocumento, string $titulo, ?string $resumen = null, ?string $archivoPath = null, bool $obligatorio = false): IncidenciaDocumento
    {
        return $this->documentos()->create([
            'tramo' => $tramo,
            'tipo_documento' => $tipoDocumento,
            'titulo' => $titulo,
            'resumen' => $resumen,
            'archivo_path' => $archivoPath,
            'obligatorio' => $obligatorio,
            'creado_por' => auth()->id(),
        ]);
    }

    public function fueAceptadaPorTecnico(): bool
    {
        if (!empty($this->tecnico_id)) {
            return true;
        }

        if (in_array($this->estado, ['Asignada', 'En_Diagnostico', 'En_Progreso', 'En_Espera', 'Resuelta', 'Revisada_Supervisor', 'Cerrada', 'Cancelada'], true)) {
            return true;
        }

        if ($this->relationLoaded('ordenesTrabajo')) {
            return $this->ordenesTrabajo->contains(fn (OrdenTrabajo $ot) => $ot->estaAcusada());
        }

        return $this->ordenesTrabajo()
            ->where(function ($q) {
                $q->whereNotNull('acuse_recibo_at')
                    ->orWhereIn('estado_ot', ['acusada', 'en_ejecucion', 'completada', 'reprogramada']);
            })
            ->exists();
    }

    public function getTramoActualAttribute(): int
    {
        if ($this->postmortem_completado) {
            return 6;
        }
        return match ($this->estado) {
            'Registro_Diferido' => 0,
            'Pendiente' => 1,
            'Asignada' => 2,
            'En_Diagnostico' => 3,
            'En_Progreso', 'En_Espera' => 4,
            'Resuelta', 'Revisada_Supervisor' => 5,
            'Cerrada' => 6,
            default => 1,
        };
    }

    public function getPrioridadEtiquetaAttribute(): string
    {
        return static::PRIORIDAD_LABELS[$this->prioridad] ?? (string) $this->prioridad;
    }

    public function getFormalizacionVencidaAttribute(): bool
    {
        return $this->canal_entrada === 'via_directa_dueno'
            && !$this->formalizado_en_cg_at
            && $this->limite_formalizacion_at
            && now()->gt($this->limite_formalizacion_at);
    }

    public function getHorasParaFormalizarAttribute(): ?int
    {
        if ($this->canal_entrada !== 'via_directa_dueno' || $this->formalizado_en_cg_at || !$this->limite_formalizacion_at) {
            return null;
        }
        if (now()->gt($this->limite_formalizacion_at)) {
            return 0;
        }
        return (int) now()->diffInHours($this->limite_formalizacion_at, false);
    }

    /**
     * Helpers de gastos operativos y horas por departamento
     */
    public function getTotalGastosOperativosAttribute(): float
    {
        return (float) ($this->gasto_transporte ?? 0) + (float) ($this->gasto_almuerzo ?? 0);
    }

    public function getTotalCostoIntervencionAttribute(): float
    {
        return (float) ($this->costo_estimado ?? 0) + $this->total_gastos_operativos;
    }

    public function getTotalHorasInvertidasAttribute(): float
    {
        return (float) ($this->horas_centro_gestion ?? 0)
            + (float) ($this->horas_soporte_id ?? 0)
            + (float) ($this->horas_operaciones ?? 0);
    }

    /**
     * Helpers de estado y SLA
     */
    public function getEstaVencidaAttribute(): bool
    {
        if (in_array($this->estado, ['Resuelta', 'Revisada_Supervisor', 'Cerrada', 'Cancelada'], true)) {
            return false;
        }

        return $this->fecha_limite && now()->gt($this->fecha_limite);
    }

    public function getHorasRestantesAttribute(): ?int
    {
        if (!$this->fecha_limite || in_array($this->estado, ['Resuelta', 'Revisada_Supervisor', 'Cerrada', 'Cancelada'], true)) {
            return null;
        }

        if (now()->gt($this->fecha_limite)) {
            return 0;
        }

        return (int) now()->diffInHours($this->fecha_limite, false);
    }

    public function getHorasVencidaAttribute(): ?int
    {
        if (!$this->esta_vencida || !$this->fecha_limite) {
            return null;
        }

        return max(1, (int) $this->fecha_limite->diffInHours(now()));
    }

    public function getTiempoResolucionTextoAttribute(): ?string
    {
        if (!$this->fecha_resolucion) {
            return null;
        }

        $inicio = $this->fecha_reporte ?? $this->created_at;
        if (!$inicio) {
            return null;
        }

        return static::formatearMinutos(max(1, $inicio->diffInMinutes($this->fecha_resolucion)));
    }

    public function getTiempoIntervencionTextoAttribute(): ?string
    {
        if (!$this->fecha_inicio_trabajo || !$this->fecha_resolucion) {
            return null;
        }

        return static::formatearMinutos(max(1, $this->fecha_inicio_trabajo->diffInMinutes($this->fecha_resolucion)));
    }

    public function getTiempoTranscurridoTextoAttribute(): string
    {
        $inicio = $this->fecha_reporte ?? $this->created_at;
        if (!$inicio) {
            return '-';
        }

        return static::formatearMinutos(max(1, $inicio->diffInMinutes(now())));
    }

    protected static function formatearMinutos(int $minutos): string
    {
        $dias = intdiv($minutos, 1440);
        $horas = intdiv($minutos % 1440, 60);
        $restoMinutos = $minutos % 60;

        $partes = [];
        if ($dias > 0) $partes[] = "{$dias}d";
        if ($horas > 0) $partes[] = "{$horas}h";
        if ($restoMinutos > 0 || empty($partes)) $partes[] = "{$restoMinutos}m";

        return implode(' ', $partes);
    }

    public function getCumplioSlaAttribute(): ?bool
    {
        if (!$this->fecha_resolucion || !$this->fecha_limite) {
            return null;
        }

        return $this->fecha_resolucion->lte($this->fecha_limite);
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Incidencia $incidencia) {
            if (empty($incidencia->codigo)) {
                $year = now()->year;
                $next = static::whereYear('created_at', $year)->count() + 1;
                $codigo = "INC-{$year}-" . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
                while (static::where('codigo', $codigo)->exists()) {
                    $next++;
                    $codigo = "INC-{$year}-" . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
                }
                $incidencia->codigo = $codigo;
            }

            if (empty($incidencia->creado_por)) {
                $incidencia->creado_por = auth()->id() ?? 1;
            }

            if (empty($incidencia->fecha_reporte)) {
                $incidencia->fecha_reporte = now();
            }

            if (empty($incidencia->canal_entrada)) {
                $incidencia->canal_entrada = 'formal';
            }

            // Vía directa del dueño: requiere formalización en Centro de Gestión ≤ 24h
            if ($incidencia->canal_entrada === 'via_directa_dueno') {
                if (empty($incidencia->origen_incidencia)) {
                    $incidencia->origen_incidencia = 'dueno';
                }
                if (empty($incidencia->fecha_via_directa)) {
                    $incidencia->fecha_via_directa = now();
                }
                if (empty($incidencia->limite_formalizacion_at)) {
                    $incidencia->limite_formalizacion_at = $incidencia->fecha_via_directa->copy()->addHours(24);
                }
                if (empty($incidencia->estado)) {
                    $incidencia->estado = 'Registro_Diferido';
                }
            } else {
                if (empty($incidencia->formalizado_en_cg_at)) {
                    $incidencia->formalizado_en_cg_at = now();
                }
                if (empty($incidencia->formalizado_por) && auth()->check()) {
                    $incidencia->formalizado_por = auth()->id();
                }
                if (!empty($incidencia->tecnico_id)) {
                    if (empty($incidencia->estado) || $incidencia->estado === 'Pendiente') {
                        $incidencia->estado = 'Asignada';
                    }
                    if (empty($incidencia->fecha_asignacion)) {
                        $incidencia->fecha_asignacion = now();
                    }
                } elseif (empty($incidencia->estado)) {
                    $incidencia->estado = 'Pendiente';
                }
            }

            // Asignación por defecto de departamento según matriz de clasificación
            if (empty($incidencia->departamento_asignado)) {
                $incidencia->departamento_asignado = $incidencia->requiere_diagnostico_previo
                    ? 'Soporte_ID'
                    : ($incidencia->estado === 'Registro_Diferido' ? 'Centro_Gestion' : 'Operacion_Instalaciones');
            }

            // SLA exacto según criticidad P1–P4 (1h / 4h / 24h / 72h)
            if (empty($incidencia->fecha_limite)) {
                $horas = static::slaHorasPorPrioridad($incidencia->prioridad);
                $base = $incidencia->fecha_reporte ?? now();
                $incidencia->fecha_limite = $base->copy()->addHours($horas);
            }

            // Checklist inicial por servicio si no se proporcionó
            if (empty($incidencia->checklist_intervencion)) {
                $incidencia->checklist_intervencion = static::defaultChecklistPorTipo($incidencia->tipo);
            }
        });

        static::created(function (Incidencia $incidencia) {
            try {
                if ($incidencia->canal_entrada === 'via_directa_dueno') {
                    $incidencia->registrarDocumento(
                        0,
                        'notificacion_via_directa',
                        'Aviso rápido · Vía directa del dueño',
                        'Recibido el ' . ($incidencia->fecha_via_directa?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'))
                        . '. Plazo de formalización en Centro de Gestión: '
                        . ($incidencia->limite_formalizacion_at?->format('d/m/Y H:i') ?? '≤24h'),
                        null,
                        true
                    );
                } else {
                    $incidencia->registrarDocumento(
                        1,
                        'ticket',
                        "Ticket formal {$incidencia->codigo}",
                        "Abierto en Centro de Gestión · Prioridad " . ($incidencia->prioridad_etiqueta) . " · Servicio {$incidencia->tipo}.",
                        null,
                        true
                    );
                }
            } catch (\Throwable $e) {
                // Evitar romper creación si aún no corre la migración de incidencia_documentos
            }
        });

        static::updating(function (Incidencia $incidencia) {
            if ($incidencia->isDirty('tecnico_id') && $incidencia->tecnico_id) {
                if (!$incidencia->fecha_asignacion) {
                    $incidencia->fecha_asignacion = now();
                }
                if ($incidencia->estado === 'Pendiente') {
                    $incidencia->estado = 'Asignada';
                }
            }

            if ($incidencia->isDirty('estado') && $incidencia->estado === 'En_Progreso' && !$incidencia->fecha_inicio_trabajo) {
                $incidencia->fecha_inicio_trabajo = now();
            }

            if ($incidencia->isDirty('estado') && $incidencia->estado === 'Resuelta' && !$incidencia->fecha_resolucion) {
                $incidencia->fecha_resolucion = now();
            }

            if ($incidencia->isDirty('estado') && $incidencia->estado === 'Revisada_Supervisor' && !$incidencia->fecha_revision_supervisor) {
                $incidencia->fecha_revision_supervisor = now();
                $incidencia->revisado_por = auth()->id();
            }

            if ($incidencia->isDirty('estado') && $incidencia->estado === 'Cerrada' && !$incidencia->fecha_cierre) {
                $incidencia->fecha_cierre = now();
                if (!$incidencia->cerrado_por) {
                    $incidencia->cerrado_por = auth()->id();
                }
            }

            if ($incidencia->isDirty('postmortem_completado') && $incidencia->postmortem_completado && !$incidencia->postmortem_fecha) {
                $incidencia->postmortem_fecha = now();
            }

            // Sumar costo de materiales si fueron actualizados y hay items con costo
            if ($incidencia->isDirty('materiales_usados') && is_array($incidencia->materiales_usados) && count($incidencia->materiales_usados) > 0) {
                $sumaMat = 0.0;
                foreach ($incidencia->materiales_usados as $mat) {
                    $cant = (float) ($mat['cantidad'] ?? 1);
                    $costo = (float) ($mat['costo_unitario'] ?? 0);
                    $sumaMat += $cant * $costo;
                }
                if ($sumaMat > 0 && !$incidencia->isDirty('costo_estimado')) {
                    $incidencia->costo_estimado = round($sumaMat, 2);
                }
            }
        });
    }
}
