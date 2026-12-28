<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Orden de Trabajo {{ $ot->numero_ot }}</title>
    <style>
        @page {
            margin: 14mm 13mm 14mm 13mm;
        }

        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 8.8px;
            color: #1e293b;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }

        .w-full { width: 100%; border-collapse: collapse; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: "DejaVu Sans Mono", "Courier New", monospace; }
        .muted { color: #64748b; }
        .bold { font-weight: bold; }

        /* Page break */
        .page-break {
            page-break-before: always;
        }

        /* Header */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5px solid #0ea5e9;
            padding-bottom: 7px;
            margin-bottom: 9px;
        }
        .header-logo img {
            max-height: 40px;
            max-width: 175px;
        }
        .brand-title {
            font-size: 18px;
            font-weight: bold;
            color: #0284c7;
            margin: 0;
        }
        .brand-sub {
            font-size: 8px;
            color: #64748b;
            margin-top: 2px;
        }
        .ot-box {
            border: 1.5px solid #0f172a;
            background-color: #f8fafc;
            padding: 6px 9px;
            text-align: right;
        }
        .ot-box-label {
            font-size: 7.5px;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #475569;
            font-weight: bold;
        }
        .ot-box-num {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            margin: 1px 0;
        }

        /* Compact repeat header for Page 2 */
        .p2-header {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0ea5e9;
            margin-bottom: 10px;
            padding-bottom: 5px;
        }
        .p2-header td {
            padding: 2px 0;
            font-size: 8.5px;
        }

        .badge {
            display: inline-block;
            padding: 1.5px 5px;
            font-size: 7px;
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
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 3.5px 7px;
            margin-top: 8px;
            margin-bottom: 0;
        }

        /* Checklist phase header */
        .phase-row td {
            background-color: #e0f2fe;
            color: #075985;
            font-weight: bold;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 3px 6px;
            border: 1px solid #94a3b8;
        }

        /* Info grids */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2px;
        }
        .info-table td {
            border: 1px solid #cbd5e1;
            padding: 3.5px 6px;
            vertical-align: top;
        }
        .field-label {
            font-size: 6.5px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            display: block;
            margin-bottom: 1px;
        }
        .field-val {
            font-size: 8.5px;
            color: #0f172a;
        }

        /* Text blocks */
        .text-block {
            border: 1px solid #cbd5e1;
            border-top: none;
            padding: 5px 7px;
            background-color: #f8fafc;
        }

        /* Data tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            background-color: #e2e8f0;
            color: #0f172a;
            font-size: 7.2px;
            text-transform: uppercase;
            border: 1px solid #94a3b8;
            padding: 3.5px 6px;
            text-align: left;
        }
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 3px 6px;
            font-size: 8.2px;
            vertical-align: middle;
        }
        .checklist-table td {
            padding: 2.7px 6px;
            font-size: 8px;
        }
        .mat-row td {
            height: 21px;
            padding: 3px 6px;
        }
        .checkbox {
            display: inline-block;
            width: 9px;
            height: 9px;
            border: 1px solid #334155;
            text-align: center;
            line-height: 9px;
            font-size: 7.5px;
            font-weight: bold;
        }

        /* Technical note ruled box */
        .nota-box {
            border: 1px solid #cbd5e1;
            border-top: none;
            padding: 6px 10px 10px 10px;
            background-color: #ffffff;
        }
        .ruled-line {
            border-bottom: 1px dotted #94a3b8;
            height: 19px;
        }

        /* Signatures */
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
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
            margin-top: 34px;
            padding-top: 3px;
            font-size: 7.8px;
            color: #475569;
            text-align: center;
        }

        /* Footer */
        .footer {
            position: fixed;
            bottom: -9mm;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 3px;
            font-size: 7px;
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

        $checklistSaved = is_array($incidencia?->checklist_intervencion) ? $incidencia->checklist_intervencion : [];
        $savedMap = [];
        foreach ($checklistSaved as $item) {
            $rawPaso = trim((string) ($item['paso'] ?? ''));
            $norm = mb_strtolower($rawPaso);
            if ($norm !== '') {
                $savedMap[$norm] = [
                    'completado' => !empty($item['completado']),
                    'notas' => trim((string) ($item['notas'] ?? '')),
                ];
            }
        }

        $fases = \App\Models\Incidencia::CHECKLIST_OT_FASES;

        $materiales = is_array($incidencia?->materiales_usados) ? $incidencia->materiales_usados : [];
        $minMaterialRows = 14;
        $blankMatRows = max(0, $minMaterialRows - count($materiales));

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

        $esOtCampo = in_array($ot->tipo_ot, ['campo', 'reprogramacion'], true)
            || ($ot->tipo_ot === 'retroactiva' && ($incidencia?->requiere_visita_campo ?? true));

        $convocadosIds = $incidencia?->tecnicos_convocados_ids ?? [];
        $convocadosNombres = !empty($convocadosIds)
            ? \App\Models\User::whereIn('id', $convocadosIds)->pluck('name')->implode(', ')
            : null;

        $satisfaccionRemotaLabel = \App\Models\Incidencia::SATISFACCION_REMOTA_LABELS[$incidencia?->satisfaccion_remota_estado ?? 'pendiente'] ?? 'Pendiente';
    @endphp

    {{-- Fixed Footer (all pages) --}}
    <div class="footer">
        <table class="w-full">
            <tr>
                <td>Dataplus S.R.L. · Trazabilidad de Incidencias · {{ $ot->numero_ot }} @if($incidencia) / {{ $incidencia->codigo }} @endif</td>
                <td class="text-right">Generado el {{ now()->format('d/m/Y H:i') }}</td>
            </tr>
        </table>
    </div>

    {{-- ════════════════════════════════════════════════════════════════ --}}
    {{-- HOJA 1: DATOS, ASIGNACIÓN, ALCANCE Y CHECKLIST POR FASES        --}}
    {{-- ════════════════════════════════════════════════════════════════ --}}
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
                    <div class="ot-box-label">Orden de Trabajo (OT) · {{ $esOtCampo ? 'Hoja 1 de 2' : 'Acción Remota' }}</div>
                    <div class="ot-box-num mono">{{ $ot->numero_ot }}</div>
                    <div style="margin-top: 2px;">
                        <span class="badge {{ $estadoBadgeClass }}">{{ $estadoOtLabel }}</span>
                        @if($ot->es_retroactiva)
                            <span class="badge badge-danger">Retroactiva</span>
                        @endif
                    </div>
                    <div style="font-size: 7.2px; color: #475569; margin-top: 2px;">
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
                    <span class="muted mono" style="font-size: 7.5px;"> ({{ $incidencia->cliente->codigo }})</span>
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
        @if($convocadosNombres)
            <tr>
                <td colspan="4">
                    <span class="field-label">Técnicos / Especialistas Convocados</span>
                    <span class="field-val">{{ $convocadosNombres }}</span>
                </td>
            </tr>
        @endif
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
                <span class="field-val mono">{{ $ot->hora_inicio_visita?->format('d/m/Y H:i') ?? '___/___/____  __:__' }}</span>
            </td>
            <td>
                <span class="field-label">Hora Fin Visita</span>
                <span class="field-val mono">{{ $ot->hora_fin_visita?->format('d/m/Y H:i') ?? '___/___/____  __:__' }}</span>
            </td>
        </tr>
    </table>

    {{-- 3. Alcance y Contexto Técnico --}}
    <div class="section-title">3. Incidencia Reportada, Alcance e Instrucciones Técnicas</div>
    <div class="text-block">
        @if($incidencia)
            <div style="margin-bottom: 3px;">
                <span class="field-label">Asunto del Ticket ({{ $incidencia->codigo }})</span>
                <span class="bold">{{ $incidencia->titulo }}</span>
                @if($incidencia->descripcion)
                    <div style="margin-top: 1px; color: #334155;">{{ $incidencia->descripcion }}</div>
                @endif
            </div>
        @endif
        <div style="margin-top: 4px; border-top: 1px dashed #cbd5e1; padding-top: 3px;">
            <span class="field-label">Alcance / Instrucciones de esta OT</span>
            <div>{{ $ot->alcance ?: 'Ejecutar diagnóstico/intervención según reporte del ticket.' }}</div>
        </div>
        @if($ot->contexto_equipo)
            <div style="margin-top: 4px; border-top: 1px dashed #cbd5e1; padding-top: 3px;">
                <span class="field-label">Paquete de Contexto (Historial, Accesos, Planos)</span>
                <div>{{ $ot->contexto_equipo }}</div>
            </div>
        @endif
    </div>

    @if($esOtCampo)
        {{-- 4. Checklist de Intervención (3 Fases) --}}
        <div class="section-title">4. Checklist de Intervención</div>
        <table class="data-table checklist-table">
            <thead>
                <tr>
                    <th style="width: 7%;" class="text-center">OK</th>
                    <th style="width: 55%;">Punto de Verificación</th>
                    <th style="width: 38%;">Observaciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($fases as $nombreFase => $pasosFase)
                    <tr class="phase-row">
                        <td colspan="3">{{ $nombreFase }}</td>
                    </tr>
                    @foreach($pasosFase as $pasoLabel)
                        @php
                            $match = $savedMap[mb_strtolower($pasoLabel)] ?? null;
                            $hecho = $match['completado'] ?? false;
                            $nota = $match['notas'] ?? '';
                        @endphp
                        <tr>
                            <td class="text-center">
                                <span class="checkbox">{{ $hecho ? 'X' : '' }}</span>
                            </td>
                            <td>{{ $pasoLabel }}</td>
                            <td>{{ $nota }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>

        {{-- ════════════════════════════════════════════════════════════════ --}}
        {{-- HOJA 2: MATERIALES, RESULTADO, NOTA TÉCNICA Y FIRMAS            --}}
        {{-- ════════════════════════════════════════════════════════════════ --}}
        <div class="page-break"></div>

        <table class="p2-header">
            <tr>
                <td>
                    <strong style="color: #0284c7; font-size: 11px;">Dataplus S.R.L.</strong>
                    &nbsp;·&nbsp; Orden de Trabajo <strong class="mono">{{ $ot->numero_ot }}</strong>
                    @if($incidencia)
                        &nbsp;·&nbsp; Ticket <strong class="mono">{{ $incidencia->codigo }}</strong>
                    @endif
                    &nbsp;·&nbsp; Cliente: <strong>{{ $incidencia?->cliente?->nombre ?? 'N/A' }}</strong>
                </td>
                <td class="text-right muted bold" style="text-transform: uppercase; font-size: 7.5px;">
                    Hoja 2 de 2
                </td>
            </tr>
        </table>

        {{-- 5. Registro de Materiales y Repuestos Utilizados --}}
        <div class="section-title" style="margin-top: 2px;">5. Registro de Materiales y Repuestos Utilizados</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 6%;" class="text-center">#</th>
                    <th style="width: 44%;">Descripción / Material / Repuesto</th>
                    <th style="width: 24%;">Serial / Código</th>
                    <th style="width: 11%;" class="text-center">Cant.</th>
                    <th style="width: 15%;" class="text-right">Costo Unit.</th>
                </tr>
            </thead>
            <tbody>
                @php $rowNum = 1; @endphp
                @foreach($materiales as $mat)
                    <tr class="mat-row">
                        <td class="text-center muted mono">{{ $rowNum++ }}</td>
                        <td>{{ $mat['nombre'] ?? $mat['descripcion'] ?? 'Material' }}</td>
                        <td class="mono">{{ $mat['serial'] ?? '—' }}</td>
                        <td class="text-center mono">{{ $mat['cantidad'] ?? 1 }}</td>
                        <td class="text-right mono">
                            {{ isset($mat['costo_unitario']) ? number_format((float) $mat['costo_unitario'], 2) : '—' }}
                        </td>
                    </tr>
                @endforeach
                @for($i = 0; $i < $blankMatRows; $i++)
                    <tr class="mat-row">
                        <td class="text-center muted mono">{{ $rowNum++ }}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endfor
            </tbody>
        </table>
    @else
        {{-- OT de Diagnóstico / Acción Remota: sin Checklist ni Materiales --}}
        <div class="section-title">4. Diagnóstico Remoto y Satisfacción del Cliente</div>
        <div class="text-block">
            @if($incidencia?->diagnostico)
                <div style="margin-bottom: 4px;">
                    <span class="field-label">Informe Diagnóstico / Síntomas Reproducidos</span>
                    <div>{{ $incidencia->diagnostico }}</div>
                </div>
            @endif
            @if($incidencia?->propuesta_solucion)
                <div style="margin-bottom: 4px; border-top: 1px dashed #cbd5e1; padding-top: 3px;">
                    <span class="field-label">Propuesta de Solución / Solución Aplicada</span>
                    <div>{{ $incidencia->propuesta_solucion }}</div>
                </div>
            @endif
            <table class="info-table" style="margin-top: 5px; margin-bottom: 0;">
                <tr>
                    <td style="width: 35%;">
                        <span class="field-label">Tiempo Estimado</span>
                        <span class="field-val mono">{{ $incidencia?->tiempo_estimado_horas !== null ? $incidencia->tiempo_estimado_horas . ' h' : '—' }}</span>
                    </td>
                    <td style="width: 35%;">
                        <span class="field-label">Satisfacción del Cliente</span>
                        <span class="field-val bold">{{ $satisfaccionRemotaLabel }}</span>
                    </td>
                    <td style="width: 30%;">
                        <span class="field-label">Evidencia Adjunta</span>
                        <span class="field-val">{{ !empty($incidencia?->satisfaccion_remota_evidencia) ? 'Sí (archivo adjunto)' : 'Pendiente' }}</span>
                    </td>
                </tr>
                @if($incidencia?->satisfaccion_remota_notas)
                    <tr>
                        <td colspan="3">
                            <span class="field-label">Observaciones</span>
                            <span class="field-val">{{ $incidencia->satisfaccion_remota_notas }}</span>
                        </td>
                    </tr>
                @endif
            </table>
        </div>
    @endif

    @if($incidencia?->escalada_nivel_3 || $incidencia?->requiere_segunda_intervencion)
        <div class="section-title">Escalamiento / Seguimiento Especial</div>
        <div class="text-block">
            @if($incidencia?->requiere_segunda_intervencion)
                <div><strong>Requiere segunda intervención en campo.</strong></div>
            @endif
            @if($incidencia?->escalada_nivel_3)
                <div><strong>Escalada a Nivel 3:</strong> {{ \App\Models\Incidencia::NIVEL_3_LABELS[$incidencia->nivel_3_departamento] ?? 'Por definir' }}</div>
            @endif
            @if($incidencia?->nivel_3_notas)
                <div style="margin-top: 3px;">{{ $incidencia->nivel_3_notas }}</div>
            @endif
        </div>
    @endif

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
        @endif
    </div>

    {{-- 7. Nota del responsable técnico --}}
    <div class="section-title">7. Nota del Responsable Técnico</div>
    <div class="nota-box">
        @for($l = 0; $l < 6; $l++)
            <div class="ruled-line"></div>
        @endfor
    </div>

    {{-- 8. Firmas y Conformidad --}}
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
</body>
</html>
