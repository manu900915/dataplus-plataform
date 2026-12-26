<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Orden de Trabajo {{ $ot->numero_ot }}</title>
    <style>
        @page {
            margin: 18mm 14mm 16mm 14mm;
        }

        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 9.5px;
            color: #1e293b;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }

        .w-full { width: 100%; border-collapse: collapse; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: "DejaVu Sans Mono", "Courier New", monospace; }
        .muted { color: #64748b; }
        .bold { font-weight: bold; }

        /* Header */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5px solid #0ea5e9;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .header-logo img {
            max-height: 46px;
            max-width: 190px;
        }
        .brand-title {
            font-size: 20px;
            font-weight: bold;
            color: #0284c7;
            margin: 0;
        }
        .brand-sub {
            font-size: 8.5px;
            color: #64748b;
            margin-top: 2px;
        }
        .ot-box {
            border: 1.5px solid #0f172a;
            background-color: #f8fafc;
            padding: 8px 10px;
            text-align: right;
        }
        .ot-box-label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #475569;
            font-weight: bold;
        }
        .ot-box-num {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            margin: 2px 0;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            border-radius: 3px;
            border: 1px solid #cbd5e1;
            background-color: #e2e8f0;
            color: #1e293b;
        }
        .badge-warning { background-color: #fef3c7; border-color: #f59e0b; color: #92400e; }
        .badge-danger { background-color: #fee2e2; border-color: #ef4444; color: #991b1b; }
        .badge-info { background-color: #e0f2fe; border-color: #0ea5e9; color: #075985; }
        .badge-success { background-color: #dcfce7; border-color: #22c55e; color: #166534; }

        /* Section headers */
        .section-title {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 4px 8px;
            margin-top: 10px;
            margin-bottom: 0;
        }

        /* Info grids */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        .info-table td {
            border: 1px solid #cbd5e1;
            padding: 4.5px 7px;
            vertical-align: top;
        }
        .field-label {
            font-size: 7px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            display: block;
            margin-bottom: 1px;
        }
        .field-val {
            font-size: 9px;
            color: #0f172a;
        }

        /* Text blocks */
        .text-block {
            border: 1px solid #cbd5e1;
            border-top: none;
            padding: 6px 8px;
            background-color: #f8fafc;
            min-height: 22px;
        }

        /* Data tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            background-color: #e2e8f0;
            color: #0f172a;
            font-size: 7.5px;
            text-transform: uppercase;
            border: 1px solid #94a3b8;
            padding: 4px 6px;
            text-align: left;
        }
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            font-size: 8.5px;
            vertical-align: top;
        }
        .blank-row td {
            height: 15px;
        }
        .checkbox {
            display: inline-block;
            width: 9px;
            height: 9px;
            border: 1px solid #334155;
            text-align: center;
            line-height: 9px;
            font-size: 8px;
            font-weight: bold;
        }

        /* Signatures */
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            page-break-inside: avoid;
        }
        .sig-table td {
            width: 48%;
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            vertical-align: top;
        }
        .sig-spacer {
            width: 4%;
            border: none !important;
        }
        .sig-line {
            border-top: 1px solid #334155;
            margin-top: 32px;
            padding-top: 3px;
            font-size: 8px;
            color: #475569;
            text-align: center;
        }

        /* Footer */
        .footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            font-size: 7.5px;
            color: #64748b;
        }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('images/logo-dataplus.png');
        $logoBase64 = file_exists($logoPath) ? base64_encode(file_get_contents($logoPath)) : null;

        $tipoOtLabel = match ($ot->tipo_ot) {
            'diagnostico'    => 'Diagnóstico (Soporte I+D)',
            'campo'          => 'Intervención en Campo',
            'reprogramacion' => 'Reprogramación / Escalamiento',
            'retroactiva'    => 'Retroactiva (Vía Directa)',
            default          => ucfirst((string) $ot->tipo_ot),
        };

        $estadoOtLabel = match ($ot->estado_ot) {
            'emitida'      => 'Emitida (Por Acusar)',
            'acusada'      => 'Acusada por Dpto.',
            'en_ejecucion' => 'En Ejecución',
            'completada'   => 'Completada',
            'reprogramada' => 'Reprogramada',
            'cancelada'    => 'Cancelada',
            default        => ucfirst((string) $ot->estado_ot),
        };

        $estadoBadgeClass = match ($ot->estado_ot) {
            'completada'   => 'badge-success',
            'reprogramada' => 'badge-warning',
            'cancelada'    => 'badge-danger',
            'acusada', 'en_ejecucion' => 'badge-info',
            default        => '',
        };

        $deptoLabel = $ot->departamento_destino === 'Soporte_ID'
            ? 'Soporte I+D'
            : 'Operación e Instalaciones';

        $prioridadLabel = $incidencia
            ? (\App\Models\Incidencia::PRIORIDAD_LABELS[$incidencia->prioridad] ?? $incidencia->prioridad)
            : 'N/A';

        $prioridadBadge = match ($incidencia?->prioridad) {
            'Critica' => 'badge-danger',
            'Alta'    => 'badge-warning',
            default   => 'badge-info',
        };

        $checklist = is_array($incidencia?->checklist_intervencion) ? $incidencia->checklist_intervencion : [];
        $materiales = is_array($incidencia?->materiales_usados) ? $incidencia->materiales_usados : [];

        $servicioDetalle = 'No especificado';
        if ($incidencia?->servicio) {
            $serv = $incidencia->servicio;
            $servicioDetalle = match ($serv->tipo) {
                'CCTV'           => 'CCTV · ' . ($serv->cctv_marca ?? 'DVR/NVR') . ($serv->cctv_canales ? " ({$serv->cctv_canales} CH)" : ''),
                'SACI'           => 'SACI · ' . ($serv->saci_marca ?? 'Alarma') . ($serv->saci_solucion ? " ({$serv->saci_solucion})" : ''),
                'Gestion_Remota' => 'Gestión Remota · ' . ($serv->gr_tipo_solucion ?? 'Router'),
                default          => (string) $serv->tipo,
            };
        } elseif ($incidencia?->tipo) {
            $servicioDetalle = str_replace('_', ' ', (string) $incidencia->tipo);
        }
    @endphp

    {{-- Header --}}
    <table class="header-table">
        <tr>
            <td style="width: 58%; vertical-align: middle;">
                <div class="header-logo">
                    @if($logoBase64)
                        <img src="data:image/png;base64,{{ $logoBase64 }}" alt="Dataplus">
                    @else
                        <div class="brand-title">Dataplus</div>
                    @endif
                </div>
                <div class="brand-sub">Dataplus S.R.L. · Soluciones Tecnológicas · Atención de Incidencias</div>
            </td>
            <td style="width: 42%; vertical-align: middle;">
                <div class="ot-box">
                    <div class="ot-box-label">Orden de Trabajo (OT)</div>
                    <div class="ot-box-num mono">{{ $ot->numero_ot }}</div>
                    <div style="margin-top: 3px;">
                        <span class="badge {{ $estadoBadgeClass }}">{{ $estadoOtLabel }}</span>
                        @if($ot->es_retroactiva)
                            <span class="badge badge-danger">Retroactiva</span>
                        @endif
                    </div>
                    <div style="font-size: 7.5px; color: #475569; margin-top: 3px;">
                        Ticket: <strong class="mono">{{ $incidencia?->codigo ?? 'N/A' }}</strong>
                        · Emitida: {{ $ot->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }}
                    </div>
                </div>
            </td>
        </tr>
    </table>

    {{-- 1. Datos del Cliente, Sede y Equipo --}}
    <div class="section-title">1. Datos del Cliente, Sede y Servicio Afectado</div>
    <table class="info-table">
        <tr>
            <td style="width: 50%;">
                <span class="field-label">Cliente</span>
                <span class="field-val bold">{{ $incidencia?->cliente?->nombre ?? 'N/A' }}</span>
                @if($incidencia?->cliente?->codigo)
                    <span class="muted mono" style="font-size: 8px;"> ({{ $incidencia->cliente->codigo }})</span>
                @endif
            </td>
            <td style="width: 28%;">
                <span class="field-label">Sede / Ubicación</span>
                <span class="field-val">{{ $incidencia?->ubicacion?->nombre ?? 'Sede Principal' }}</span>
            </td>
            <td style="width: 22%;">
                <span class="field-label">Criticidad / SLA</span>
                <span class="badge {{ $prioridadBadge }}">{{ $prioridadLabel }}</span>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <span class="field-label">Dirección</span>
                <span class="field-val">{{ $incidencia?->direccion_incidencia ?: ($incidencia?->ubicacion?->direccion ?: ($incidencia?->cliente?->direccion ?: 'Por confirmar en sitio')) }}</span>
            </td>
            <td>
                <span class="field-label">Ventana Horaria</span>
                <span class="field-val">{{ $ot->ventana_horaria ?: ($incidencia?->ventana_horaria ?: 'A coordinar') }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="field-label">Contacto en Sitio</span>
                <span class="field-val">{{ $ot->contacto_sitio ?: ($incidencia?->contacto_local ?: 'N/A') }}</span>
            </td>
            <td>
                <span class="field-label">Teléfono en Sitio</span>
                <span class="field-val mono">{{ $ot->telefono_sitio ?: ($incidencia?->telefono_local ?: ($incidencia?->cliente?->telefono ?: 'N/A')) }}</span>
            </td>
            <td>
                <span class="field-label">Servicio / Equipo</span>
                <span class="field-val">{{ $servicioDetalle }}</span>
            </td>
        </tr>
    </table>

    {{-- 2. Asignación y Control --}}
    <div class="section-title">2. Asignación, Tipo de OT y Acuse de Recibo</div>
    <table class="info-table">
        <tr>
            <td style="width: 28%;">
                <span class="field-label">Tipo de OT</span>
                <span class="field-val bold">{{ $tipoOtLabel }}</span>
            </td>
            <td style="width: 26%;">
                <span class="field-label">Departamento Destino</span>
                <span class="field-val">{{ $deptoLabel }}</span>
            </td>
            <td style="width: 24%;">
                <span class="field-label">Especialista / Técnico</span>
                <span class="field-val">{{ $ot->especialista?->name ?? 'Sin asignar' }}</span>
            </td>
            <td style="width: 22%;">
                <span class="field-label">Brigada</span>
                <span class="field-val">{{ $ot->brigada?->nombre ?? '—' }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="field-label">SLA Objetivo</span>
                <span class="field-val mono">{{ $ot->sla_objetivo_at?->format('d/m/Y H:i') ?? ($incidencia?->fecha_limite?->format('d/m/Y H:i') ?? 'Por definir') }}</span>
            </td>
            <td>
                <span class="field-label">Acuse de Recibo</span>
                <span class="field-val">
                    @if($ot->acuse_recibo_at)
                        {{ $ot->acuse_recibo_at->format('d/m/Y H:i') }} ({{ $ot->receptor?->name ?? 'Responsable' }})
                    @else
                        Pendiente de acuse
                    @endif
                </span>
            </td>
            <td>
                <span class="field-label">Hora Inicio Visita</span>
                <span class="field-val mono">{{ $ot->hora_inicio_visita?->format('d/m/Y H:i') ?? '____ / ____ / ____   __:__' }}</span>
            </td>
            <td>
                <span class="field-label">Hora Fin Visita</span>
                <span class="field-val mono">{{ $ot->hora_fin_visita?->format('d/m/Y H:i') ?? '____ / ____ / ____   __:__' }}</span>
            </td>
        </tr>
    </table>

    {{-- 3. Alcance y Contexto Técnico --}}
    <div class="section-title">3. Incidencia Reportada, Alcance e Instrucciones Técnicas</div>
    <div class="text-block">
        @if($incidencia)
            <div style="margin-bottom: 4px;">
                <span class="field-label">Asunto del Ticket ({{ $incidencia->codigo }})</span>
                <span class="bold">{{ $incidencia->titulo }}</span>
                @if($incidencia->descripcion)
                    <div style="margin-top: 2px; color: #334155;">{{ $incidencia->descripcion }}</div>
                @endif
            </div>
        @endif
        <div style="margin-top: 5px; border-top: 1px dashed #cbd5e1; padding-top: 4px;">
            <span class="field-label">Alcance / Instrucciones de esta OT</span>
            <div>{{ $ot->alcance ?: 'Ejecutar diagnóstico/intervención según reporte del ticket.' }}</div>
        </div>
        @if($ot->contexto_equipo)
            <div style="margin-top: 5px; border-top: 1px dashed #cbd5e1; padding-top: 4px;">
                <span class="field-label">Paquete de Contexto (Historial, Accesos, Planos)</span>
                <div>{{ $ot->contexto_equipo }}</div>
            </div>
        @endif
    </div>

    {{-- 4. Checklist de Intervención --}}
    <div class="section-title">4. Checklist de Intervención en Sitio</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 7%;" class="text-center">OK</th>
                <th style="width: 63%;">Paso / Verificación</th>
                <th style="width: 30%;">Observación</th>
            </tr>
        </thead>
        <tbody>
            @forelse($checklist as $item)
                <tr>
                    <td class="text-center">
                        <span class="checkbox">{{ !empty($item['completado']) ? 'X' : '' }}</span>
                    </td>
                    <td>{{ $item['paso'] ?? 'Verificación' }}</td>
                    <td>{{ $item['notas'] ?? '' }}</td>
                </tr>
            @empty
                @for($i = 0; $i < 4; $i++)
                    <tr class="blank-row">
                        <td class="text-center"><span class="checkbox"></span></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endfor
            @endforelse
        </tbody>
    </table>

    {{-- 5. Materiales y Repuestos --}}
    <div class="section-title">5. Registro de Materiales y Repuestos Utilizados</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 48%;">Descripción / Repuesto</th>
                <th style="width: 24%;">Serial / Código</th>
                <th style="width: 12%;" class="text-center">Cant.</th>
                <th style="width: 16%;" class="text-right">Costo Unit.</th>
            </tr>
        </thead>
        <tbody>
            @forelse($materiales as $mat)
                <tr>
                    <td>{{ $mat['nombre'] ?? $mat['descripcion'] ?? 'Material' }}</td>
                    <td class="mono">{{ $mat['serial'] ?? '—' }}</td>
                    <td class="text-center mono">{{ $mat['cantidad'] ?? 1 }}</td>
                    <td class="text-right mono">
                        {{ isset($mat['costo_unitario']) ? number_format((float) $mat['costo_unitario'], 2) : '—' }}
                    </td>
                </tr>
            @empty
                @for($i = 0; $i < 3; $i++)
                    <tr class="blank-row">
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endfor
            @endforelse
        </tbody>
    </table>

    {{-- 6. Resultado y Escalamiento --}}
    <div class="section-title">6. Resultado de la Visita / Escalamiento o Reprogramación</div>
    <div class="text-block">
        <div style="margin-bottom: 4px;">
            <span class="bold">¿Resuelto en primera visita?</span>
            &nbsp;&nbsp;
            <span class="checkbox">{{ $ot->resuelta_primera_visita === true ? 'X' : '' }}</span> SÍ
            &nbsp;&nbsp;&nbsp;
            <span class="checkbox">{{ $ot->resuelta_primera_visita === false ? 'X' : '' }}</span> NO (Requiere reprogramación / escalamiento)
        </div>
        @if($ot->causa_raiz_parcial || $ot->plan_accion || $ot->motivo_reprogramacion)
            <table class="info-table" style="margin-top: 4px; margin-bottom: 0;">
                <tr>
                    <td style="width: 50%;">
                        <span class="field-label">Causa Raíz Parcial</span>
                        <span class="field-val">{{ $ot->causa_raiz_parcial ?: '—' }}</span>
                    </td>
                    <td style="width: 50%;">
                        <span class="field-label">Plan de Acción / Próxima Visita</span>
                        <span class="field-val">{{ $ot->plan_accion ?: '—' }}</span>
                    </td>
                </tr>
                @if($ot->motivo_reprogramacion)
                    <tr>
                        <td colspan="2">
                            <span class="field-label">Justificación de Reprogramación</span>
                            <span class="field-val">{{ $ot->motivo_reprogramacion }}</span>
                        </td>
                    </tr>
                @endif
            </table>
        @else
            <div style="border-bottom: 1px dotted #94a3b8; height: 14px; margin-top: 2px;">
                <span class="muted" style="font-size: 7.5px;">Observaciones técnicas / plan de acción:</span>
            </div>
            <div style="border-bottom: 1px dotted #94a3b8; height: 14px;"></div>
        @endif
    </div>

    {{-- 7. Firmas y Conformidad --}}
    <table class="sig-table">
        <tr>
            <td>
                <div class="field-label">Por Dataplus S.R.L. (Técnico / Especialista)</div>
                <div style="font-size: 8.5px; margin-top: 2px;">
                    Nombre: <strong>{{ $ot->especialista?->name ?? '____________________________' }}</strong>
                </div>
                <div class="sig-line">Firma y Fecha</div>
            </td>
            <td class="sig-spacer"></td>
            <td>
                <div class="field-label">Acta de Conformidad · Cliente / Responsable en Sitio</div>
                <div style="font-size: 8.5px; margin-top: 2px;">
                    Nombre: <strong>{{ $ot->firma_cliente_nombre ?: '____________________________' }}</strong>
                </div>
                <div class="sig-line">
                    @if($ot->firmada_cliente)
                        ✓ OT marcada como firmada por el cliente
                    @else
                        Firma, Cargo y Fecha (Conforme / Observaciones)
                    @endif
                </div>
            </td>
        </tr>
    </table>

    {{-- Footer --}}
    <div class="footer">
        <table class="w-full">
            <tr>
                <td>Dataplus S.R.L. · Trazabilidad de Incidencias · {{ $ot->numero_ot }} @if($incidencia) / {{ $incidencia->codigo }} @endif</td>
                <td class="text-right">Generado el {{ now()->format('d/m/Y H:i') }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
