@php
    $acusada = $ot->estaAcusada();
    $puedeDescargar = isset($puedeDescargar) ? (bool) $puedeDescargar : \App\Support\IncidenciaAccess::canDescargarOImprimirOt(auth()->user(), $ot);
    $motivoBloqueoDescarga = $motivoBloqueoDescarga ?? \App\Support\IncidenciaAccess::motivoBloqueoDescargaOt(auth()->user(), $ot);
    $watermarkTexto = !$acusada ? 'VISTA PREVIA · SIN ACUSE' : 'SOLO LECTURA · SIN CIERRE';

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
        $norm = mb_strtolower(trim((string) ($item['paso'] ?? '')));
        if ($norm !== '') {
            $savedMap[$norm] = [
                'completado' => !empty($item['completado']),
                'notas' => trim((string) ($item['notas'] ?? '')),
            ];
        }
    }

    $fases = \App\Models\Incidencia::CHECKLIST_OT_FASES;
    $materiales = is_array($incidencia?->materiales_usados) ? $incidencia->materiales_usados : [];
    $blankMatRows = max(0, 14 - count($materiales));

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
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vista Previa · {{ $ot->numero_ot }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background: #0f172a;
            color: #1e293b;
            margin: 0;
            padding: 0 12px 40px;
        }
        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            margin: 0 -12px 18px;
            padding: 10px 18px;
            background: #020617;
            border-bottom: 1px solid rgba(148, 163, 184, 0.2);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            color: #e2e8f0;
        }
        .banner-warn {
            background: rgba(245, 158, 11, 0.16);
            color: #fcd34d;
            border: 1px solid rgba(245, 158, 11, 0.45);
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .banner-ok {
            background: rgba(16, 185, 129, 0.16);
            color: #6ee7b7;
            border: 1px solid rgba(16, 185, 129, 0.45);
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .tb-actions { display: flex; align-items: center; gap: 8px; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
        }
        .btn-pdf { background: #10b981; color: #022c22; }
        .btn-pdf:hover { background: #34d399; }
        .btn-print { background: #1e293b; color: #e2e8f0; border-color: #475569; }
        .btn-print:hover { background: #334155; }
        .btn-close { background: transparent; color: #94a3b8; border-color: #334155; }
        .btn-close:hover { color: #fff; }
        .btn-disabled {
            background: #1e293b;
            color: #64748b;
            border-color: #334155;
            cursor: not-allowed;
        }

        .sheet {
            position: relative;
            max-width: 820px;
            margin: 0 auto 22px;
            background: #ffffff;
            color: #1e293b;
            padding: 28px 30px;
            border-radius: 6px;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45);
            overflow: hidden;
            font-size: 11px;
            line-height: 1.35;
        }
        .watermark {
            position: absolute;
            top: 44%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 52px;
            font-weight: 900;
            letter-spacing: 6px;
            color: rgba(245, 158, 11, 0.12);
            white-space: nowrap;
            pointer-events: none;
            user-select: none;
            z-index: 2;
        }
        .sheet-content { position: relative; z-index: 3; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
        .muted { color: #64748b; }
        .bold { font-weight: 700; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }

        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            border-bottom: 3px solid #0ea5e9;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .brand-title { font-size: 24px; font-weight: 800; color: #0284c7; margin: 0; }
        .brand-sub { font-size: 10px; color: #64748b; margin-top: 2px; }
        .ot-box {
            border: 2px solid #0f172a;
            background: #f8fafc;
            padding: 8px 12px;
            text-align: right;
            min-width: 240px;
        }
        .ot-box-label { font-size: 9px; text-transform: uppercase; letter-spacing: 0.7px; color: #475569; font-weight: 700; }
        .ot-box-num { font-size: 17px; font-weight: 800; color: #0f172a; margin: 2px 0; }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            border-radius: 3px;
            border: 1px solid #cbd5e1;
            background: #e2e8f0;
            color: #1e293b;
        }
        .badge-warning { background: #fef3c7; border-color: #f59e0b; color: #92400e; }
        .badge-danger { background: #fee2e2; border-color: #ef4444; color: #991b1b; }
        .badge-info { background: #e0f2fe; border-color: #0ea5e9; color: #075985; }
        .badge-success { background: #dcfce7; border-color: #22c55e; color: #166534; }

        .section-title {
            background: #0f172a;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 5px 8px;
            margin-top: 12px;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; vertical-align: top; }
        th { background: #e2e8f0; color: #0f172a; font-size: 9px; text-transform: uppercase; text-align: left; }
        .field-label { display: block; font-size: 8px; text-transform: uppercase; color: #64748b; font-weight: 700; margin-bottom: 1px; }
        .phase-row td { background: #e0f2fe; color: #075985; font-weight: 700; font-size: 9.5px; text-transform: uppercase; }
        .text-block { border: 1px solid #cbd5e1; border-top: none; padding: 7px 9px; background: #f8fafc; }
        .checkbox {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 1.5px solid #334155;
            text-align: center;
            line-height: 11px;
            font-size: 9px;
            font-weight: 800;
        }
        .mat-row td { height: 24px; }
        .nota-box { border: 1px solid #cbd5e1; border-top: none; padding: 6px 12px 12px; }
        .ruled-line { border-bottom: 1px dotted #94a3b8; height: 22px; }
        .sigs { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-top: 18px; }
        .sig { border: 1px solid #cbd5e1; padding: 10px 12px; }
        .sig-line { border-top: 1px solid #334155; margin-top: 38px; padding-top: 4px; text-align: center; font-size: 9.5px; color: #475569; }
        .p2-head { display: flex; justify-content: space-between; border-bottom: 2px solid #0ea5e9; padding-bottom: 6px; margin-bottom: 10px; font-size: 11px; }

        .no-print-msg { display: none; }
        @media print {
            @if(!$puedeDescargar)
                .sheet, .topbar { display: none !important; }
                body { background: #fff; color: #000; padding: 40px; }
                .no-print-msg { display: block !important; font-size: 16px; text-align: center; font-weight: bold; }
            @else
                .topbar { display: none !important; }
                body { background: #fff; padding: 0; }
                .sheet { box-shadow: none; margin: 0; border-radius: 0; page-break-after: always; }
                .sheet:last-of-type { page-break-after: auto; }
            @endif
        }
    </style>
</head>
<body>
    <div class="no-print-msg">
        {{ $motivoBloqueoDescarga ?: "No tienes permiso para imprimir ni descargar esta Orden de Trabajo ({$ot->numero_ot})." }}
    </div>

    {{-- Top Bar --}}
    <div class="topbar">
        @if($puedeDescargar)
            <div class="banner-ok">✓ Descarga en PDF e impresión habilitadas</div>
        @else
            <div class="banner-warn">👁 Vista Previa · {{ $motivoBloqueoDescarga }}</div>
        @endif
        <div class="tb-actions">
            @if($puedeDescargar)
                <a href="{{ route('ordenes-trabajo.pdf', $ot) }}" class="btn btn-pdf">⬇ Descargar PDF</a>
                <a href="{{ route('ordenes-trabajo.imprimir', $ot) }}" target="_blank" class="btn btn-print">🖨 Imprimir OT</a>
            @else
                <span class="btn btn-disabled" title="{{ $motivoBloqueoDescarga }}">🔒 PDF bloqueado</span>
                <span class="btn btn-disabled" title="{{ $motivoBloqueoDescarga }}">🔒 Impresión bloqueada</span>
            @endif
            <button type="button" onclick="window.close()" class="btn btn-close">Cerrar</button>
        </div>
    </div>

    {{-- HOJA 1 --}}
    <div class="sheet">
        @if(!$puedeDescargar)
            <div class="watermark">{{ $watermarkTexto }}</div>
        @endif
        <div class="sheet-content">
            <div class="header-row">
                <div>
                    @if($logoBase64)
                        <img src="data:image/png;base64,{{ $logoBase64 }}" alt="Dataplus" style="max-height:46px;max-width:190px;">
                    @else
                        <div class="brand-title">Dataplus</div>
                    @endif
                    <div class="brand-sub">Dataplus S.R.L. · Soluciones Tecnológicas · Atención de Incidencias</div>
                </div>
                <div class="ot-box">
                    <div class="ot-box-label">Orden de Trabajo (OT) · {{ $esOtCampo ? 'Hoja 1 de 2' : 'Acción Remota' }}</div>
                    <div class="ot-box-num mono">{{ $ot->numero_ot }}</div>
                    <div>
                        <span class="badge {{ $estadoBadgeClass }}">{{ $estadoOtLabel }}</span>
                        @if($ot->es_retroactiva)
                            <span class="badge badge-danger">Retroactiva</span>
                        @endif
                    </div>
                    <div style="font-size:9px;color:#475569;margin-top:3px;">
                        Ticket: <strong class="mono">{{ $incidencia?->codigo ?? 'N/A' }}</strong> · Emitida: {{ $ot->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }}
                    </div>
                </div>
            </div>

            <div class="section-title">1. Datos del Cliente, Sede y Servicio Afectado</div>
            <table>
                <tr>
                    <td style="width:50%;">
                        <span class="field-label">Cliente</span>
                        <strong>{{ $incidencia?->cliente?->nombre ?? 'N/A' }}</strong>
                        @if($incidencia?->cliente?->codigo)
                            <span class="muted mono" style="font-size:9px;">({{ $incidencia->cliente->codigo }})</span>
                        @endif
                    </td>
                    <td style="width:28%;"><span class="field-label">Sede / Ubicación</span>{{ $incidencia?->ubicacion?->nombre ?? 'Sede Principal' }}</td>
                    <td style="width:22%;"><span class="field-label">Criticidad / SLA</span><span class="badge {{ $prioridadBadge }}">{{ $prioridadLabel }}</span></td>
                </tr>
                <tr>
                    <td colspan="2"><span class="field-label">Dirección</span>{{ $incidencia?->direccion_incidencia ?: ($incidencia?->ubicacion?->direccion ?: ($incidencia?->cliente?->direccion ?: 'Por confirmar en sitio')) }}</td>
                    <td><span class="field-label">Ventana Horaria</span>{{ $ot->ventana_horaria ?: ($incidencia?->ventana_horaria ?: 'A coordinar') }}</td>
                </tr>
                <tr>
                    <td><span class="field-label">Contacto en Sitio</span>{{ $ot->contacto_sitio ?: ($incidencia?->contacto_local ?: 'N/A') }}</td>
                    <td><span class="field-label">Teléfono en Sitio</span><span class="mono">{{ $ot->telefono_sitio ?: ($incidencia?->telefono_local ?: ($incidencia?->cliente?->telefono ?: 'N/A')) }}</span></td>
                    <td><span class="field-label">Servicio / Equipo</span>{{ $servicioDetalle }}</td>
                </tr>
            </table>

            <div class="section-title">2. Asignación, Tipo de OT y Acuse de Recibo</div>
            <table>
                <tr>
                    <td style="width:28%;"><span class="field-label">Tipo de OT</span><strong>{{ $tipoOtLabel }}</strong></td>
                    <td style="width:26%;"><span class="field-label">Departamento Destino</span>{{ $deptoLabel }}</td>
                    <td style="width:24%;"><span class="field-label">Especialista / Técnico</span>{{ $ot->especialista?->name ?? 'Sin asignar' }}</td>
                    <td style="width:22%;"><span class="field-label">Brigada</span>{{ $ot->brigada?->nombre ?? '—' }}</td>
                </tr>
                @if($convocadosNombres)
                    <tr>
                        <td colspan="4"><span class="field-label">Técnicos / Especialistas Convocados</span>{{ $convocadosNombres }}</td>
                    </tr>
                @endif
                <tr>
                    <td><span class="field-label">SLA Objetivo</span><span class="mono">{{ $ot->sla_objetivo_at?->format('d/m/Y H:i') ?? ($incidencia?->fecha_limite?->format('d/m/Y H:i') ?? 'Por definir') }}</span></td>
                    <td>
                        <span class="field-label">Acuse de Recibo</span>
                        @if($ot->acuse_recibo_at)
                            {{ $ot->acuse_recibo_at->format('d/m/Y H:i') }} ({{ $ot->receptor?->name ?? 'Responsable' }})
                        @else
                            <span style="color:#b45309;font-weight:700;">Pendiente de acuse</span>
                        @endif
                    </td>
                    <td><span class="field-label">Hora Inicio Visita</span><span class="mono">{{ $ot->hora_inicio_visita?->format('d/m/Y H:i') ?? '___/___/____ __:__' }}</span></td>
                    <td><span class="field-label">Hora Fin Visita</span><span class="mono">{{ $ot->hora_fin_visita?->format('d/m/Y H:i') ?? '___/___/____ __:__' }}</span></td>
                </tr>
            </table>

            <div class="section-title">3. Incidencia Reportada, Alcance e Instrucciones Técnicas</div>
            <div class="text-block">
                @if($incidencia)
                    <div style="margin-bottom:5px;">
                        <span class="field-label">Asunto del Ticket ({{ $incidencia->codigo }})</span>
                        <strong>{{ $incidencia->titulo }}</strong>
                        @if($incidencia->descripcion)
                            <div style="margin-top:2px;color:#334155;">{{ $incidencia->descripcion }}</div>
                        @endif
                    </div>
                @endif
                <div style="margin-top:5px;border-top:1px dashed #cbd5e1;padding-top:4px;">
                    <span class="field-label">Alcance / Instrucciones de esta OT</span>
                    <div>{{ $ot->alcance ?: 'Ejecutar diagnóstico/intervención según reporte del ticket.' }}</div>
                </div>
                @if($ot->contexto_equipo)
                    <div style="margin-top:5px;border-top:1px dashed #cbd5e1;padding-top:4px;">
                        <span class="field-label">Paquete de Contexto (Historial, Accesos, Planos)</span>
                        <div>{{ $ot->contexto_equipo }}</div>
                    </div>
                @endif
            </div>

            @if($esOtCampo)
                <div class="section-title">4. Checklist de Intervención</div>
                <table>
                    <thead>
                        <tr>
                            <th style="width:7%;" class="text-center">OK</th>
                            <th style="width:55%;">Punto de Verificación</th>
                            <th style="width:38%;">Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($fases as $nombreFase => $pasosFase)
                            <tr class="phase-row"><td colspan="3">{{ $nombreFase }}</td></tr>
                            @foreach($pasosFase as $pasoLabel)
                                @php
                                    $match = $savedMap[mb_strtolower($pasoLabel)] ?? null;
                                @endphp
                                <tr>
                                    <td class="text-center"><span class="checkbox">{{ !empty($match['completado']) ? 'X' : '' }}</span></td>
                                    <td>{{ $pasoLabel }}</td>
                                    <td>{{ $match['notas'] ?? '' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="section-title">4. Diagnóstico Remoto y Satisfacción del Cliente</div>
                <div class="text-block">
                    @if($incidencia?->diagnostico)
                        <div style="margin-bottom:5px;">
                            <span class="field-label">Informe Diagnóstico / Síntomas Reproducidos</span>
                            <div>{{ $incidencia->diagnostico }}</div>
                        </div>
                    @endif
                    @if($incidencia?->propuesta_solucion)
                        <div style="margin-bottom:5px;border-top:1px dashed #cbd5e1;padding-top:4px;">
                            <span class="field-label">Propuesta de Solución / Solución Aplicada</span>
                            <div>{{ $incidencia->propuesta_solucion }}</div>
                        </div>
                    @endif
                    <table style="margin-top:6px;">
                        <tr>
                            <td style="width:35%;"><span class="field-label">Tiempo Estimado</span><span class="mono">{{ $incidencia?->tiempo_estimado_horas !== null ? $incidencia->tiempo_estimado_horas . ' h' : '—' }}</span></td>
                            <td style="width:35%;"><span class="field-label">Satisfacción del Cliente</span><strong>{{ $satisfaccionRemotaLabel }}</strong></td>
                            <td style="width:30%;"><span class="field-label">Evidencia Adjunta</span>
                                @if(!empty($incidencia?->satisfaccion_remota_evidencia))
                                    <a href="{{ asset('storage/' . $incidencia->satisfaccion_remota_evidencia) }}" target="_blank" style="color:#0284c7;font-weight:700;">Ver evidencia ↗</a>
                                @else
                                    Pendiente
                                @endif
                            </td>
                        </tr>
                        @if($incidencia?->satisfaccion_remota_notas)
                            <tr>
                                <td colspan="3"><span class="field-label">Observaciones</span>{{ $incidencia->satisfaccion_remota_notas }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- HOJA 2 --}}
    <div class="sheet">
        @if(!$puedeDescargar)
            <div class="watermark">{{ $watermarkTexto }}</div>
        @endif
        <div class="sheet-content">
            <div class="p2-head">
                <div>
                    <strong style="color:#0284c7;">Dataplus S.R.L.</strong> · Orden de Trabajo <strong class="mono">{{ $ot->numero_ot }}</strong>
                    @if($incidencia) · Ticket <strong class="mono">{{ $incidencia->codigo }}</strong> @endif
                    · Cliente: <strong>{{ $incidencia?->cliente?->nombre ?? 'N/A' }}</strong>
                </div>
                <div class="muted bold" style="text-transform:uppercase;font-size:9px;">{{ $esOtCampo ? 'Hoja 2 de 2' : 'Cierre y Firmas' }}</div>
            </div>

            @if($esOtCampo)
                <div class="section-title" style="margin-top:0;">5. Registro de Materiales y Repuestos Utilizados</div>
                <table>
                    <thead>
                        <tr>
                            <th style="width:6%;" class="text-center">#</th>
                            <th style="width:44%;">Descripción / Material / Repuesto</th>
                            <th style="width:24%;">Serial / Código</th>
                            <th style="width:11%;" class="text-center">Cant.</th>
                            <th style="width:15%;" class="text-right">Costo Unit.</th>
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
                                <td class="text-right mono">{{ isset($mat['costo_unitario']) ? number_format((float) $mat['costo_unitario'], 2) : '—' }}</td>
                            </tr>
                        @endforeach
                        @for($i = 0; $i < $blankMatRows; $i++)
                            <tr class="mat-row">
                                <td class="text-center muted mono">{{ $rowNum++ }}</td>
                                <td></td><td></td><td></td><td></td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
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
                        <div style="margin-top:3px;">{{ $incidencia->nivel_3_notas }}</div>
                    @endif
                </div>
            @endif

            <div class="section-title">6. Resultado de la Visita / Escalamiento o Reprogramación</div>
            <div class="text-block">
                <span class="bold">¿Resuelto en primera visita?</span>
                &nbsp;&nbsp;<span class="checkbox">{{ $ot->resuelta_primera_visita === true ? 'X' : '' }}</span> SÍ
                &nbsp;&nbsp;&nbsp;<span class="checkbox">{{ $ot->resuelta_primera_visita === false ? 'X' : '' }}</span> NO (Requiere reprogramación / escalamiento)
            </div>

            <div class="section-title">7. Nota del Responsable Técnico</div>
            <div class="nota-box">
                @for($l = 0; $l < 6; $l++)
                    <div class="ruled-line"></div>
                @endfor
            </div>

            <div class="sigs">
                <div class="sig">
                    <span class="field-label">Por Dataplus S.R.L. (Técnico / Especialista)</span>
                    Nombre: <strong>{{ $ot->especialista?->name ?? '____________________________' }}</strong>
                    <div class="sig-line">Firma y Fecha</div>
                </div>
                <div class="sig">
                    <span class="field-label">Acta de Conformidad · Cliente / Responsable en Sitio</span>
                    Nombre: <strong>{{ $ot->firma_cliente_nombre ?: '____________________________' }}</strong>
                    <div class="sig-line">{{ $ot->firmada_cliente ? '✓ OT marcada como firmada por el cliente' : 'Firma, Cargo y Fecha (Conforme / Observaciones)' }}</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
