<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SolicitudServicio extends Model
{
    use HasFactory;

    protected $table = 'solicitudes_servicio';

    public const ESTADO_LABELS = [
        'Entrada'            => 'Entrada',
        'Aprobada'           => 'Aprobada',
        'No_Aprobada'        => 'No Aprobada',
        'Asignada'           => 'Asignada',
        'No_Asignada'        => 'No Asignada',
        'Instalacion'        => 'Instalación',
        'Cerrada'            => 'Cerrada',
        'Analisis_Posterior' => 'Análisis Posterior',
    ];

    public const ORIGEN_LABELS = [
        'redes_sociales' => 'Redes Sociales',
        'internet'       => 'Internet',
        'otro_cliente'   => 'Por otro cliente',
        'otro'           => 'Otro',
    ];

    public const VIA_CONTACTO_LABELS = [
        'whatsapp'  => 'WhatsApp',
        'red_movil' => 'Red Móvil',
    ];

    public const ALCANCE_LABELS = [
        'gran'  => 'Gran alcance',
        'menor' => 'Menor alcance',
    ];

    public const TIPO_CLIENTE_LABELS = [
        'vip'         => 'VIP',
        'caso_social' => 'Caso Social',
        'socio'       => 'Socio',
    ];

    protected $fillable = [
        'codigo',
        // Entrada - Datos generales
        'nombre_contacto',
        'numero_contacto',
        'origen_conocimiento',
        'via_contacto',
        'titulo',
        'tipo_proyecto_id',
        'prioridad',
        'descripcion',
        'fecha_visita_estimada',
        // Entrada - Presupuesto y diseño (solo Supervisor)
        'tiene_presupuesto_diseno',
        'fecha_visita_real',
        'presupuesto_inicial_equipos',
        'presupuesto_inicial_mano_obra',
        'presupuesto_inicial_materiales',
        'presupuesto_estimado',
        'descripcion_ejecucion',
        'planos_diseno',
        'geolocalizacion',
        'alcance_tipo',
        'aprobado_cliente',
        // Estado y Distribución
        'estado',
        'asignar_brigada',
        'brigada_id',
        'tecnico_id',
        'supervisor_id',
        'comercial_id',
        'equipamiento_preorden',
        'materiales_preorden',
        'cliente_id',
        'cliente_ubicacion_id',
        'tipo_cliente',
        'fecha_aprobacion',
        'notas_supervisor',
        'proyecto_id',
        // Instalación
        'checklist_intervencion',
        'materiales_usados',
        'fotos_antes',
        'fotos_despues',
        'acta_conformidad_estado',
        'acta_conformidad_firma_nombre',
        'acta_conformidad_fecha',
        'acta_conformidad_notas',
        'acta_conformidad_archivo',
        'resuelta_primera_visita',
        'requiere_segunda_intervencion',
        'escalada_nivel_3',
        'nivel_3_departamento',
        'nivel_3_notas',
        'fecha_inicio_instalacion',
        // Cerrado + Presupuesto Final
        'causa_raiz_definitiva',
        'solucion',
        'fecha_resolucion',
        'proximo_mantenimiento',
        'observaciones_cierre_comercial',
        'conformidad_cliente',
        'confirmacion_cliente_via',
        'gasto_transporte',
        'gasto_almuerzo',
        'costo_estimado',
        'monto_facturado',
        'detalle_gastos',
        'presupuesto_final_materiales',
        'presupuesto_final',
        'fecha_cierre',
        'cerrado_por',
        // Análisis Posterior
        'postmortem_completado',
        'es_reincidente',
        'problematicas_proceso',
        'nuevas_soluciones',
        'leccion_aprendida',
        'accion_correctiva',
        'postmortem_responsable_id',
        'postmortem_fecha',
        'actualizo_base_conocimiento',
        'kb_titulo',
        'kb_procedimiento',
        'propuesta_mejora',
    ];

    protected $casts = [
        'fecha_visita_estimada' => 'datetime',
        'fecha_visita_real' => 'datetime',
        'fecha_aprobacion' => 'datetime',
        'fecha_inicio_instalacion' => 'datetime',
        'acta_conformidad_fecha' => 'datetime',
        'fecha_resolucion' => 'datetime',
        'proximo_mantenimiento' => 'date',
        'fecha_cierre' => 'datetime',
        'postmortem_fecha' => 'datetime',
        'tiene_presupuesto_diseno' => 'boolean',
        'aprobado_cliente' => 'boolean',
        'asignar_brigada' => 'boolean',
        'resuelta_primera_visita' => 'boolean',
        'requiere_segunda_intervencion' => 'boolean',
        'escalada_nivel_3' => 'boolean',
        'conformidad_cliente' => 'boolean',
        'postmortem_completado' => 'boolean',
        'es_reincidente' => 'boolean',
        'actualizo_base_conocimiento' => 'boolean',
        'presupuesto_inicial_equipos' => 'decimal:2',
        'presupuesto_inicial_mano_obra' => 'decimal:2',
        'presupuesto_inicial_materiales' => 'decimal:2',
        'presupuesto_estimado' => 'decimal:2',
        'gasto_transporte' => 'decimal:2',
        'gasto_almuerzo' => 'decimal:2',
        'costo_estimado' => 'decimal:2',
        'monto_facturado' => 'decimal:2',
        'presupuesto_final_materiales' => 'decimal:2',
        'presupuesto_final' => 'decimal:2',
        'planos_diseno' => 'array',
        'equipamiento_preorden' => 'array',
        'materiales_preorden' => 'array',
        'checklist_intervencion' => 'array',
        'materiales_usados' => 'array',
        'fotos_antes' => 'array',
        'fotos_despues' => 'array',
    ];

    // ─── Relaciones ───
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(ClienteUbicacion::class, 'cliente_ubicacion_id');
    }

    public function comercial(): BelongsTo
    {
        return $this->belongsTo(User::class, 'comercial_id');
    }

    public function tipoProyecto(): BelongsTo
    {
        return $this->belongsTo(TipoProyecto::class, 'tipo_proyecto_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function brigada(): BelongsTo
    {
        return $this->belongsTo(Brigada::class, 'brigada_id');
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }

    public function cerrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }

    public function postmortemResponsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'postmortem_responsable_id');
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    public function ordenesTrabajo(): HasMany
    {
        return $this->hasMany(OrdenTrabajo::class, 'solicitud_servicio_id')->latest('id');
    }

    // ─── Cálculos de Presupuesto ───
    public function getCostoMaterialesUsadosAttribute(): float
    {
        $items = is_array($this->materiales_usados) ? $this->materiales_usados : [];
        $total = 0.0;
        foreach ($items as $mat) {
            $cant = (float) ($mat['cantidad'] ?? 1);
            $costo = (float) ($mat['costo_unitario'] ?? 0);
            $total += $cant * $costo;
        }
        return round($total, 2);
    }

    public function calcularPresupuestoInicial(): float
    {
        return round(
            (float) ($this->presupuesto_inicial_equipos ?? 0)
            + (float) ($this->presupuesto_inicial_mano_obra ?? 0)
            + (float) ($this->presupuesto_inicial_materiales ?? 0),
            2
        );
    }

    public function calcularPresupuestoFinal(): array
    {
        $equipos = (float) ($this->presupuesto_inicial_equipos ?? 0);
        $manoObra = (float) ($this->presupuesto_inicial_mano_obra ?? 0);
        $matInicial = (float) ($this->presupuesto_inicial_materiales ?? 0);
        $matUsados = $this->costo_materiales_usados;
        $matFinal = $matUsados > 0 ? $matUsados : $matInicial;
        $transporte = (float) ($this->gasto_transporte ?? 0);
        $almuerzo = (float) ($this->gasto_almuerzo ?? 0);

        return [
            'presupuesto_estimado' => round($equipos + $manoObra + $matInicial, 2),
            'presupuesto_final_materiales' => round($matFinal, 2),
            'presupuesto_final' => round($equipos + $manoObra + $matFinal + $transporte + $almuerzo, 2),
        ];
    }

    public function getEtapaLabelAttribute(): string
    {
        return static::ESTADO_LABELS[$this->estado] ?? (string) $this->estado;
    }

    // ─── Validadores del asistente (wizard) ───
    public function tieneEntradaGeneralCompleta(): bool
    {
        return trim((string) $this->nombre_contacto) !== ''
            && trim((string) $this->numero_contacto) !== ''
            && !empty($this->origen_conocimiento)
            && trim((string) $this->titulo) !== ''
            && !empty($this->tipo_proyecto_id);
    }

    public function tienePresupuestoDisenoCompleto(): bool
    {
        if (!$this->tiene_presupuesto_diseno) {
            return true;
        }
        return !empty($this->fecha_visita_real)
            && $this->presupuesto_inicial_equipos !== null
            && $this->presupuesto_inicial_mano_obra !== null
            && $this->presupuesto_inicial_materiales !== null
            && trim((string) $this->descripcion_ejecucion) !== '';
    }

    public function tieneEntradaCompleta(): bool
    {
        return $this->tieneEntradaGeneralCompleta() && $this->tienePresupuestoDisenoCompleto();
    }

    public function tieneDistribucionHabilitada(): bool
    {
        return $this->tieneEntradaCompleta()
            && !in_array($this->estado, ['No_Aprobada', 'Rechazada'], true)
            && (
                in_array($this->estado, ['Aprobada', 'Asignada', 'No_Asignada', 'Instalacion', 'Cerrada', 'Analisis_Posterior', 'Convertida_Proyecto'], true)
                || $this->aprobado_cliente === true
            );
    }

    public function tieneDistribucionCompleta(): bool
    {
        return !empty($this->cliente_id)
            && !empty($this->supervisor_id)
            && !empty($this->comercial_id)
            && (!empty($this->brigada_id) || !empty($this->tecnico_id));
    }

    public function tieneInstalacionHabilitada(): bool
    {
        return in_array($this->estado, ['Asignada', 'Instalacion', 'Cerrada', 'Analisis_Posterior', 'Convertida_Proyecto'], true)
            || ($this->tieneDistribucionCompleta() && !empty($this->brigada_id));
    }

    public function tieneCerradoHabilitado(): bool
    {
        return in_array($this->estado, ['Instalacion', 'Cerrada', 'Analisis_Posterior'], true)
            || ($this->tieneInstalacionHabilitada() && !empty($this->fotos_antes) && !empty($this->fotos_despues));
    }

    public function tieneAnalisisHabilitado(): bool
    {
        return in_array($this->estado, ['Cerrada', 'Analisis_Posterior'], true);
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (SolicitudServicio $solicitud) {
            if (empty($solicitud->codigo)) {
                $year = now()->year;
                $count = static::whereYear('created_at', $year)->count() + 1;
                $codigo = "SOL-{$year}-" . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
                while (static::where('codigo', $codigo)->exists()) {
                    $count++;
                    $codigo = "SOL-{$year}-" . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
                }
                $solicitud->codigo = $codigo;
            }

            if (empty($solicitud->comercial_id)) {
                $solicitud->comercial_id = auth()->id() ?? 1;
            }

            if ($solicitud->tiene_presupuesto_diseno) {
                $solicitud->presupuesto_estimado = $solicitud->calcularPresupuestoInicial();
                $solicitud->estado = $solicitud->aprobado_cliente ? 'Aprobada' : 'No_Aprobada';
                if ($solicitud->aprobado_cliente && !$solicitud->fecha_aprobacion) {
                    $solicitud->fecha_aprobacion = now();
                }
            } elseif (empty($solicitud->estado)) {
                $solicitud->estado = 'Entrada';
            }

            $pres = $solicitud->calcularPresupuestoFinal();
            $solicitud->presupuesto_final_materiales = $pres['presupuesto_final_materiales'];
            $solicitud->presupuesto_final = $pres['presupuesto_final'];
        });

        static::updating(function (SolicitudServicio $solicitud) {
            // Recalcular presupuesto inicial y final automáticamente
            if ($solicitud->tiene_presupuesto_diseno || $solicitud->isDirty(['presupuesto_inicial_equipos', 'presupuesto_inicial_mano_obra', 'presupuesto_inicial_materiales'])) {
                $inicial = $solicitud->calcularPresupuestoInicial();
                if ($inicial > 0 || $solicitud->tiene_presupuesto_diseno) {
                    $solicitud->presupuesto_estimado = $inicial;
                }
            }

            $pres = $solicitud->calcularPresupuestoFinal();
            $solicitud->presupuesto_final_materiales = $pres['presupuesto_final_materiales'];
            $solicitud->presupuesto_final = $pres['presupuesto_final'];
            if ($solicitud->isDirty('materiales_usados') && $solicitud->costo_materiales_usados > 0) {
                $solicitud->costo_estimado = $solicitud->costo_materiales_usados;
            }

            // Fase: Entrada -> Aprobada / No_Aprobada (según switch aprobado_cliente en Presupuesto y diseño)
            if (
                $solicitud->isDirty(['tiene_presupuesto_diseno', 'aprobado_cliente'])
                && $solicitud->tiene_presupuesto_diseno
                && in_array($solicitud->estado, ['Entrada', 'Aprobada', 'No_Aprobada', 'Pendiente_Aprobacion'], true)
            ) {
                if ($solicitud->aprobado_cliente) {
                    $solicitud->estado = 'Aprobada';
                    if (!$solicitud->fecha_aprobacion) {
                        $solicitud->fecha_aprobacion = now();
                    }
                } else {
                    $solicitud->estado = 'No_Aprobada';
                }
            }

            // Fase: Distribución -> Asignada / No_Asignada (según switch asignar_brigada y brigada_id)
            if (
                $solicitud->isDirty(['asignar_brigada', 'brigada_id'])
                && in_array($solicitud->estado, ['Aprobada', 'Asignada', 'No_Asignada'], true)
            ) {
                if ($solicitud->asignar_brigada && !empty($solicitud->brigada_id)) {
                    $solicitud->estado = 'Asignada';
                } elseif (!$solicitud->asignar_brigada || empty($solicitud->brigada_id)) {
                    $solicitud->estado = 'No_Asignada';
                }
            }

            // Marcar inicio de instalación si hay evidencia/checklist/materiales
            if (
                $solicitud->estado === 'Asignada'
                && $solicitud->isDirty(['checklist_intervencion', 'materiales_usados', 'fotos_antes', 'fotos_despues'])
                && (
                    !empty($solicitud->checklist_intervencion)
                    || !empty($solicitud->materiales_usados)
                    || !empty($solicitud->fotos_antes)
                    || !empty($solicitud->fotos_despues)
                )
            ) {
                $solicitud->estado = 'Instalacion';
                if (!$solicitud->fecha_inicio_instalacion) {
                    $solicitud->fecha_inicio_instalacion = now();
                }
            }

            // Cerrado automático al registrar dictamen del supervisor y solución técnica
            if (
                in_array($solicitud->estado, ['Asignada', 'Instalacion'], true)
                && $solicitud->isDirty(['notas_supervisor', 'fecha_cierre'])
                && !empty(trim((string) $solicitud->notas_supervisor))
                && !empty(trim((string) $solicitud->solucion))
                && !empty($solicitud->fecha_resolucion)
            ) {
                $solicitud->estado = 'Cerrada';
                if (!$solicitud->fecha_cierre) {
                    $solicitud->fecha_cierre = now();
                }
                if (!$solicitud->cerrado_por) {
                    $solicitud->cerrado_por = auth()->id();
                }
            }

            // Fase final: Análisis Posterior
            if (
                $solicitud->estado === 'Cerrada'
                && $solicitud->isDirty(['postmortem_completado', 'problematicas_proceso', 'nuevas_soluciones', 'leccion_aprendida', 'accion_correctiva'])
                && ($solicitud->postmortem_completado || !empty(trim((string) $solicitud->problematicas_proceso)) || !empty(trim((string) $solicitud->leccion_aprendida)))
            ) {
                $solicitud->estado = 'Analisis_Posterior';
                $solicitud->postmortem_completado = true;
                if (!$solicitud->postmortem_fecha) {
                    $solicitud->postmortem_fecha = now();
                }
                if (!$solicitud->postmortem_responsable_id) {
                    $solicitud->postmortem_responsable_id = auth()->id();
                }
            }
        });
    }
}
