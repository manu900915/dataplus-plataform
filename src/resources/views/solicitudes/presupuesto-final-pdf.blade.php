<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Presupuesto Final · {{ $solicitud->codigo }}</title>
    <style>
        @page { margin: 14mm 13mm; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 9.5px;
            color: #1e293b;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2.5px solid #0284c7;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .title {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }
        .subtitle {
            font-size: 8.5px;
            color: #64748b;
            margin-top: 2px;
        }
        .box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .box th {
            background: #0f172a;
            color: #fff;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 5px 7px;
            text-align: left;
            border: 1px solid #0f172a;
        }
        .box td {
            padding: 5px 7px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        .num {
            text-align: right;
            font-family: "DejaVu Sans Mono", monospace;
        }
        .muted { color: #64748b; }
        .total-row td {
            background: #e0f2fe;
            font-weight: bold;
            color: #0c4a6e;
            border-top: 2px solid #0284c7;
        }
        .label {
            font-size: 7.5px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }
        .footer {
            margin-top: 18px;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            font-size: 7.5px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('images/logo-dataplus.png');
        $logoBase64 = file_exists($logoPath) ? base64_encode(file_get_contents($logoPath)) : null;
        $matUsados = is_array($solicitud->materiales_usados) ? $solicitud->materiales_usados : [];
        $eqIni = (float) ($solicitud->presupuesto_inicial_equipos ?? 0);
        $moIni = (float) ($solicitud->presupuesto_inicial_mano_obra ?? 0);
        $matIni = (float) ($solicitud->presupuesto_inicial_materiales ?? 0);
        $matFin = (float) ($calculo['presupuesto_final_materiales'] ?? $matIni);
        $transporte = (float) ($solicitud->gasto_transporte ?? 0);
        $almuerzo = (float) ($solicitud->gasto_almuerzo ?? 0);
        $totalIni = (float) ($calculo['presupuesto_estimado'] ?? ($eqIni + $moIni + $matIni));
        $totalFin = (float) ($calculo['presupuesto_final'] ?? ($eqIni + $moIni + $matFin + $transporte + $almuerzo));
        $diferencia = $totalFin - $totalIni;
    @endphp

    <div class="header">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td>
                    @if($logoBase64)
                        <img src="data:image/png;base64,{{ $logoBase64 }}" alt="Logo" style="max-height:36px; margin-bottom:4px;"><br>
                    @endif
                    <p class="title">PRESUPUESTO FINAL DE SOLICITUD</p>
                    <p class="subtitle">Documento confidencial · Uso exclusivo de Supervisión</p>
                </td>
                <td style="text-align:right; vertical-align:top;">
                    <div style="border:1.5px solid #0f172a; padding:6px 10px; background:#f8fafc; display:inline-block;">
                        <div class="label">Código Solicitud</div>
                        <div style="font-size:13px; font-weight:bold;">{{ $solicitud->codigo }}</div>
                        <div class="muted" style="font-size:8px;">Estado: {{ $solicitud->etapa_label }}</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="box">
        <tr>
            <th colspan="4">Datos Generales</th>
        </tr>
        <tr>
            <td style="width:25%;"><div class="label">Título</div>{{ $solicitud->titulo }}</td>
            <td style="width:25%;"><div class="label">Cliente</div>{{ $solicitud->cliente?->nombre ?? 'Sin asignar' }} @if($solicitud->tipo_cliente) ({{ \App\Models\SolicitudServicio::TIPO_CLIENTE_LABELS[$solicitud->tipo_cliente] ?? $solicitud->tipo_cliente }}) @endif</td>
            <td style="width:25%;"><div class="label">Tipo de Solicitud</div>{{ $solicitud->tipoProyecto?->nombre ?? 'General' }}</td>
            <td style="width:25%;"><div class="label">Alcance</div>{{ \App\Models\SolicitudServicio::ALCANCE_LABELS[$solicitud->alcance_tipo] ?? 'No definido' }}</td>
        </tr>
        <tr>
            <td><div class="label">Contacto</div>{{ $solicitud->nombre_contacto ?: '-' }} ({{ $solicitud->numero_contacto ?: '-' }})</td>
            <td><div class="label">Supervisor</div>{{ $solicitud->supervisor?->name ?? '-' }}</td>
            <td><div class="label">Comercial</div>{{ $solicitud->comercial?->name ?? '-' }}</td>
            <td><div class="label">Brigada / Jefe</div>{{ $solicitud->brigada?->nombre ?? ($solicitud->tecnico?->name ?? '-') }}</td>
        </tr>
        <tr>
            <td><div class="label">Visita Estimada</div>{{ $solicitud->fecha_visita_estimada?->format('d/m/Y H:i') ?? '-' }}</td>
            <td><div class="label">Visita Real</div>{{ $solicitud->fecha_visita_real?->format('d/m/Y H:i') ?? '-' }}</td>
            <td><div class="label">Fecha Solución</div>{{ $solicitud->fecha_resolucion?->format('d/m/Y H:i') ?? '-' }}</td>
            <td><div class="label">Fecha Cierre</div>{{ $solicitud->fecha_cierre?->format('d/m/Y H:i') ?? '-' }}</td>
        </tr>
    </table>

    <table class="box">
        <tr>
            <th>Concepto</th>
            <th class="num" style="width:20%;">Inicial Estimado ($)</th>
            <th class="num" style="width:20%;">Final Real ($)</th>
            <th class="num" style="width:18%;">Variación ($)</th>
        </tr>
        <tr>
            <td>Equipos</td>
            <td class="num">${{ number_format($eqIni, 2) }}</td>
            <td class="num">${{ number_format($eqIni, 2) }}</td>
            <td class="num">$0.00</td>
        </tr>
        <tr>
            <td>Mano de Obra</td>
            <td class="num">${{ number_format($moIni, 2) }}</td>
            <td class="num">${{ number_format($moIni, 2) }}</td>
            <td class="num">$0.00</td>
        </tr>
        <tr>
            <td>Materiales y Repuestos</td>
            <td class="num">${{ number_format($matIni, 2) }}</td>
            <td class="num">${{ number_format($matFin, 2) }}</td>
            <td class="num">{{ $matFin - $matIni >= 0 ? '+' : '' }}${{ number_format($matFin - $matIni, 2) }}</td>
        </tr>
        <tr>
            <td>Gastos de Transporte</td>
            <td class="num">$0.00</td>
            <td class="num">${{ number_format($transporte, 2) }}</td>
            <td class="num">{{ $transporte > 0 ? '+' : '' }}${{ number_format($transporte, 2) }}</td>
        </tr>
        <tr>
            <td>Almuerzo / Dieta</td>
            <td class="num">$0.00</td>
            <td class="num">${{ number_format($almuerzo, 2) }}</td>
            <td class="num">{{ $almuerzo > 0 ? '+' : '' }}${{ number_format($almuerzo, 2) }}</td>
        </tr>
        <tr class="total-row">
            <td>TOTAL PRESUPUESTO</td>
            <td class="num">${{ number_format($totalIni, 2) }}</td>
            <td class="num">${{ number_format($totalFin, 2) }}</td>
            <td class="num">{{ $diferencia >= 0 ? '+' : '' }}${{ number_format($diferencia, 2) }}</td>
        </tr>
        @if($solicitud->monto_facturado !== null)
            <tr>
                <td colspan="3" style="font-weight:bold;">Monto Facturado al Cliente</td>
                <td class="num" style="font-weight:bold;">${{ number_format((float) $solicitud->monto_facturado, 2) }}</td>
            </tr>
        @endif
    </table>

    @if(count($matUsados) > 0)
        <table class="box">
            <tr>
                <th>Material / Repuesto Utilizado en Instalación</th>
                <th style="width:18%;">Serial / Lote</th>
                <th class="num" style="width:10%;">Cant.</th>
                <th class="num" style="width:15%;">Costo Unit.</th>
                <th class="num" style="width:15%;">Subtotal</th>
            </tr>
            @foreach($matUsados as $m)
                @php
                    $cant = (float) ($m['cantidad'] ?? 1);
                    $unit = (float) ($m['costo_unitario'] ?? 0);
                @endphp
                <tr>
                    <td>{{ $m['nombre'] ?? '-' }}</td>
                    <td>{{ $m['serial'] ?? '-' }}</td>
                    <td class="num">{{ number_format($cant, 2) }}</td>
                    <td class="num">${{ number_format($unit, 2) }}</td>
                    <td class="num">${{ number_format($cant * $unit, 2) }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if($solicitud->notas_supervisor || $solicitud->observaciones_cierre_comercial || $solicitud->solucion)
        <table class="box">
            <tr>
                <th>Observaciones y Dictamen de Cierre</th>
            </tr>
            @if($solicitud->solucion)
                <tr><td><div class="label">Solución / Ejecución Técnica</div>{{ $solicitud->solucion }}</td></tr>
            @endif
            @if($solicitud->observaciones_cierre_comercial)
                <tr><td><div class="label">Observación Comercial sobre la Instalación</div>{{ $solicitud->observaciones_cierre_comercial }}</td></tr>
            @endif
            @if($solicitud->notas_supervisor)
                <tr><td><div class="label">Dictamen del Supervisor</div>{{ $solicitud->notas_supervisor }}</td></tr>
            @endif
        </table>
    @endif

    <div class="footer">
        Generado el {{ now()->format('d/m/Y H:i') }} · {{ auth()->user()?->name ?? 'Sistema' }} · Documento restringido a Supervisión
    </div>
</body>
</html>
