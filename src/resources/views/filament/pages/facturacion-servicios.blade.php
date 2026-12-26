<x-filament-panels::page>
    @php
        /** @var array $payload */
        $payload = $this->buildClientPayload();
    @endphp

    {{-- ============================================================
         ESTILOS AUTO-CONTENIDOS Y HOMOGÉNEOS CON EL DISEÑO DE LA PLATAFORMA
         ============================================================ --}}
    <style>
        [x-cloak] { display: none !important; }
        @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        @keyframes dpModalIn { from { opacity: 0; transform: translateY(6px) scale(0.985); } to { opacity: 1; transform: translateY(0) scale(1); } }

        .dp-fact-wrap {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #f1f5f9;
            width: 100%;
            position: relative;
        }

        /* ─── Contenedor de Filtros del Módulo ─── */
        .dp-filter-box {
            border-radius: 1rem;
            border: 1px solid #1e293b;
            background: rgba(15, 23, 42, 0.95);
            padding: 1.5rem;
            margin-bottom: 2rem !important;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.25);
        }

        .dp-filter-nav {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            overflow-x: auto;
            margin-bottom: 1.25rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #1e293b;
        }

        .dp-period-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border-radius: 0.6rem;
            padding: 0.6rem 1.25rem;
            font-size: 0.8rem;
            font-weight: 700;
            border: none;
            background: transparent;
            color: #94a3b8;
            cursor: pointer;
            transition: background 0.12s ease, color 0.12s ease;
            white-space: nowrap;
        }

        .dp-period-btn:hover {
            background: rgba(30, 41, 59, 0.8);
            color: #f1f5f9;
        }

        .dp-period-btn.active {
            background: linear-gradient(90deg, #0ea5e9 0%, #0284c7 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.35);
        }

        .dp-period-btn.active-rose {
            background: linear-gradient(90deg, #f43f5e 0%, #e11d48 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(244, 63, 94, 0.35);
        }

        .dp-inputs-row {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
            align-items: flex-end;
        }

        @media (min-width: 640px) {
            .dp-inputs-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (min-width: 1024px) {
            .dp-inputs-row { grid-template-columns: 2fr 1.2fr 1.2fr 1.6fr; }
        }

        .dp-input-group {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .dp-input-label {
            font-size: 0.725rem;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .dp-input-field {
            background-color: #020617;
            border: 1px solid #334155;
            border-radius: 0.5rem;
            padding: 0.55rem 0.85rem;
            color: #ffffff;
            font-size: 0.825rem;
            outline: none;
            transition: border-color 0.12s ease;
            width: 100%;
            box-sizing: border-box;
        }

        .dp-input-field:focus {
            border-color: #38bdf8;
        }

        select.dp-input-field,
        select.dp-select-field {
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            background-color: #020617 !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%2394a3b8' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e") !important;
            background-position: right 0.75rem center !important;
            background-repeat: no-repeat !important;
            background-size: 1.15rem 1.15rem !important;
            padding-right: 2.5rem !important;
            cursor: pointer;
        }

        select.dp-input-field option,
        select.dp-select-field option {
            background-color: #0f172a !important;
            color: #ffffff !important;
        }

        /* ─── Botones de Acción ─── */
        .dp-btn-group-actions {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            flex-wrap: wrap;
        }

        .dp-btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            border-radius: 0.5rem;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
            padding: 0.6rem 1.25rem;
            font-size: 0.825rem;
            font-weight: 700;
            cursor: pointer;
            border: none;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3);
            transition: transform 0.12s ease, background 0.12s ease;
            height: 38px;
            text-decoration: none;
            white-space: nowrap;
        }

        .dp-btn-primary:hover {
            transform: translateY(-1px);
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
        }

        .dp-btn-emerald {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            border-radius: 0.5rem;
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: #ffffff;
            padding: 0.5rem 1rem;
            font-size: 0.775rem;
            font-weight: 700;
            cursor: pointer;
            border: none;
            box-shadow: 0 4px 10px rgba(5, 150, 105, 0.25);
            transition: transform 0.12s ease, background 0.12s ease;
            white-space: nowrap;
        }

        .dp-btn-emerald:hover {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            transform: translateY(-1px);
        }

        .dp-btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            border-radius: 0.5rem;
            background: rgba(30, 41, 59, 0.9);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.4);
            padding: 0.5rem 0.9rem;
            font-size: 0.775rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.12s ease, border-color 0.12s ease, color 0.12s ease;
            white-space: nowrap;
        }

        .dp-btn-secondary:hover {
            background: rgba(56, 189, 248, 0.15);
            border-color: #38bdf8;
            color: #ffffff;
        }

        /* ─── Hero / Encabezado Principal ─── */
        .dp-rep-hero {
            position: relative;
            overflow: hidden;
            border-radius: 1.25rem;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 55%, #075985 100%);
            padding: 2rem 2.25rem;
            color: #ffffff;
            box-shadow: 0 20px 25px -5px rgba(8, 47, 73, 0.35);
            margin-bottom: 2rem !important;
        }

        .dp-rep-hero-content {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            justify-content: space-between;
        }

        @media (min-width: 768px) {
            .dp-rep-hero-content {
                flex-direction: row;
                align-items: center;
            }
        }

        .dp-rep-hero-tag {
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: rgba(224, 242, 254, 0.9);
            margin: 0;
        }

        .dp-rep-hero-title {
            margin-top: 0.35rem;
            font-size: 1.85rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            color: #ffffff;
            line-height: 1.2;
        }

        .dp-rep-hero-sub {
            margin-top: 0.5rem;
            font-size: 0.875rem;
            color: rgba(224, 242, 254, 0.9);
            font-weight: 500;
        }

        .dp-rep-hero-badge {
            text-align: right;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 0.85rem;
            padding: 0.85rem 1.35rem;
            backdrop-filter: blur(10px);
            min-width: 220px;
        }

        /* ─── Grids de Tarjetas KPI Superiores ─── */
        .dp-stat-grid-4 {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1.25rem;
            margin-bottom: 2.25rem !important;
        }

        @media (min-width: 640px) {
            .dp-stat-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (min-width: 1024px) {
            .dp-stat-grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }

        .dp-stat-card {
            border-radius: 1rem;
            border: 1px solid #1e293b;
            background: rgba(15, 23, 42, 0.85);
            padding: 1.35rem 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.15);
            transition: border-color 0.15s ease, transform 0.15s ease;
        }

        .dp-stat-card:hover {
            border-color: rgba(56, 189, 248, 0.45);
            transform: translateY(-2px);
        }

        .dp-stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .dp-stat-label {
            font-size: 0.775rem;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .dp-stat-num {
            font-size: 1.65rem;
            font-weight: 800;
            color: #ffffff;
            margin-top: 0.6rem;
            line-height: 1.15;
            letter-spacing: -0.02em;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        .dp-stat-hint {
            font-size: 0.725rem;
            color: #94a3b8;
            margin-top: 0.35rem;
        }

        /* ─── Paneles de Contenido ─── */
        .dp-panel {
            border-radius: 1rem;
            border: 1px solid #1e293b;
            background: rgba(15, 23, 42, 0.85);
            padding: 1.75rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.15);
            margin-bottom: 2rem !important;
        }

        .dp-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.35rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid rgba(30, 41, 59, 0.8);
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .dp-panel-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }

        /* ─── Tablas de Datos ─── */
        .dp-table-wrap {
            overflow-x: auto;
            border-radius: 0.75rem;
            border: 1px solid #1e293b;
            background: rgba(2, 6, 23, 0.65);
        }

        .dp-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.775rem;
            text-align: left;
        }

        .dp-table th {
            background: rgba(15, 23, 42, 0.9);
            color: #94a3b8;
            padding: 0.75rem 1rem;
            font-weight: 600;
            border-bottom: 1px solid #1e293b;
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 0.05em;
        }

        .dp-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid rgba(30, 41, 59, 0.6);
            color: #f1f5f9;
        }

        .dp-table tr:last-child td {
            border-bottom: none;
        }

        .dp-table tr:hover td {
            background: rgba(30, 41, 59, 0.4);
        }

        /* ─── Modales Flotantes DataPlus (0ms Alpine) ─── */
        .dp-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: rgba(2, 6, 23, 0.86);
            backdrop-filter: blur(6px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
            overflow-y: auto;
        }

        .dp-modal-card {
            background: #0f172a;
            border: 1px solid #1e293b;
            border-radius: 1rem;
            width: 100%;
            max-width: 620px;
            max-height: 92vh;
            overflow-y: auto;
            padding: 1.65rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8);
            color: #f1f5f9;
            position: relative;
            margin: auto;
            animation: dpModalIn 0.12s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .dp-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 0.9rem;
            border-bottom: 1px solid #1e293b;
            margin-bottom: 1.1rem;
        }

        .dp-modal-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin: 0;
        }

        .dp-modal-close-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0.35rem;
            border-radius: 0.4rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.12s ease;
        }

        .dp-modal-close-btn:hover {
            color: #ffffff;
            background: rgba(30, 41, 59, 0.6);
        }

        .dp-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.725rem;
            font-weight: 700;
        }

        .dp-badge-emerald {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .dp-badge-amber {
            background: rgba(245, 158, 11, 0.15);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .dp-badge-rose {
            background: rgba(244, 63, 94, 0.15);
            color: #fb7185;
            border: 1px solid rgba(244, 63, 94, 0.3);
        }

        .dp-badge-sky {
            background: rgba(14, 165, 233, 0.15);
            color: #38bdf8;
            border: 1px solid rgba(14, 165, 233, 0.35);
        }

        .dp-loc-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.12rem 0.45rem;
            border-radius: 0.35rem;
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            background: rgba(56, 189, 248, 0.14);
            color: #7dd3fc;
            border: 1px solid rgba(56, 189, 248, 0.28);
        }

        .dp-loc-pill-res {
            background: rgba(168, 85, 247, 0.14);
            color: #d8b4fe;
            border-color: rgba(168, 85, 247, 0.28);
        }

        .dp-months-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.4rem;
        }

        @media (max-width: 540px) {
            .dp-months-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        .dp-month-chip {
            padding: 0.38rem 0.5rem;
            border-radius: 0.45rem;
            font-size: 0.72rem;
            font-weight: 700;
            border: 1px solid #334155;
            background: #020617;
            color: #94a3b8;
            cursor: pointer;
            text-align: center;
            transition: all 0.1s ease;
        }

        .dp-month-chip:hover {
            border-color: #38bdf8;
            color: #e2e8f0;
        }

        .dp-month-chip.selected {
            background: rgba(16, 185, 129, 0.2);
            border-color: #10b981;
            color: #34d399;
            box-shadow: 0 0 0 1px rgba(16, 185, 129, 0.25);
        }
    </style>

    <script>
        if (!window.facturacionFastPanel) {
            window.facturacionFastPanel = function ($wire, initialPayload) {
                const MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

                return {
                    // Pestaña & filtros 100% locales (0ms)
                    activeTab: 'cobros',
                    busqueda: '',
                    filtroMoneda: 'todas',
                    filtroEstado: 'todos',
                    periodoReporte: 'mensual',

                    // Estado hidratado desde servidor
                    metricas: initialPayload.metricas || {},
                    subs: Array.isArray(initialPayload.suscripciones) ? initialPayload.suscripciones : [],
                    pagosSemana: Array.isArray(initialPayload.pagosSemana) ? initialPayload.pagosSemana : [],
                    reportes: initialPayload.reportes || {},
                    clientes: Array.isArray(initialPayload.clientes) ? initialPayload.clientes : [],
                    defaultReceptor: initialPayload.defaultReceptor || 'Responsable Finanzas',
                    todayIso: initialPayload.todayIso || new Date().toISOString().slice(0, 10),

                    // Estados de carga únicamente para acciones de escritura / red
                    busyAction: null,
                    chatwootBusyKey: null,

                    // Modales 0ms Alpine
                    modalNuevaOpen: false,
                    modalEditarOpen: false,
                    modalPagoOpen: false,
                    modalReciboOpen: false,
                    modalVisorOpen: false,

                    // Formularios reactivos locales (0ms sin roundtrip)
                    newForm: {},
                    newMesesYear: String(new Date().getFullYear()),
                    newCustomMes: '',
                    newError: '',

                    editForm: {},
                    editMesesYear: String(new Date().getFullYear()),
                    editCustomMes: '',

                    pagoForm: {},
                    pagoMesesYear: String(new Date().getFullYear()),
                    pagoCustomMes: '',
                    pagoSubRef: null,

                    reciboActual: null,
                    comprobanteActual: null,

                    init() {
                        this.resetNewForm();
                    },

                    syncFromServer(payload) {
                        if (!payload) return;
                        this.metricas = payload.metricas || {};
                        this.subs = Array.isArray(payload.suscripciones) ? payload.suscripciones : [];
                        this.pagosSemana = Array.isArray(payload.pagosSemana) ? payload.pagosSemana : [];
                        this.reportes = payload.reportes || {};
                        this.clientes = Array.isArray(payload.clientes) ? payload.clientes : [];
                        if (payload.defaultReceptor) this.defaultReceptor = payload.defaultReceptor;
                        if (payload.todayIso) this.todayIso = payload.todayIso;
                    },

                    money(val) {
                        const n = Number(val || 0);
                        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    },

                    escapeHtml(str) {
                        return String(str ?? '')
                            .replace(/&/g, '&amp;')
                            .replace(/</g, '&lt;')
                            .replace(/>/g, '&gt;')
                            .replace(/"/g, '&quot;')
                            .replace(/'/g, '&#039;');
                    },

                    mesesPorAnio(year) {
                        const y = String(year || '2026');
                        return MESES.map((m) => ({ short: m.slice(0, 3), label: `${m} ${y}` }));
                    },

                    parseMesOrder(label) {
                        const txt = String(label || '').trim().toLowerCase();
                        const yearMatch = txt.match(/(20\d{2})/);
                        const year = yearMatch ? Number(yearMatch[1]) : null;
                        const mIdx = MESES.findIndex((m) => txt.includes(m.toLowerCase()));
                        if (mIdx >= 0 && year !== null) {
                            return year * 100 + (mIdx + 1);
                        }
                        return null;
                    },

                    sortMesesList(arr) {
                        return [...arr].sort((a, b) => {
                            const ordA = this.parseMesOrder(a);
                            const ordB = this.parseMesOrder(b);
                            if (ordA !== null && ordB !== null) return ordA - ordB;
                            if (ordA !== null) return -1;
                            if (ordB !== null) return 1;
                            return 0;
                        });
                    },

                    toggleMesInArray(arr, label) {
                        const list = Array.isArray(arr) ? [...arr] : [];
                        const idx = list.indexOf(label);
                        if (idx >= 0) {
                            list.splice(idx, 1);
                        } else {
                            list.push(label);
                        }
                        return this.sortMesesList(list);
                    },

                    get filteredSubs() {
                        const q = String(this.busqueda || '').trim().toLowerCase();
                        return this.subs.filter((sub) => {
                            if (this.filtroMoneda !== 'todas' && sub.moneda !== this.filtroMoneda) return false;
                            if (this.filtroEstado !== 'todos') {
                                if (this.filtroEstado === 'cobrados' && sub.estado_cobro_mes_actual !== 'Al_Dia') return false;
                                if (this.filtroEstado === 'pendientes' && sub.estado_cobro_mes_actual !== 'Pendiente') return false;
                                if (this.filtroEstado === 'mora' && !(sub.estado_cobro_mes_actual === 'En_Mora' || sub.tiene_deuda)) return false;
                            }
                            if (q) {
                                const hay = [
                                    sub.codigo,
                                    sub.cliente_nombre,
                                    sub.ubicacion_nombre,
                                    sub.cliente_telefono,
                                    sub.tipo_solucion,
                                    sub.sim_numero,
                                ].join(' ').toLowerCase();
                                if (!hay.includes(q)) return false;
                            }
                            return true;
                        });
                    },

                    get deudores() {
                        return this.subs
                            .filter((s) => s.tiene_deuda || Number(s.deuda_acumulada || 0) > 0 || Number(s.meses_deuda_count || 0) > 0)
                            .sort((a, b) => Number(b.deuda_acumulada || 0) - Number(a.deuda_acumulada || 0));
                    },

                    get reporteActual() {
                        return this.reportes[this.periodoReporte] || { filas: [] };
                    },

                    get metaTexto() {
                        switch (this.periodoReporte) {
                            case 'anual': return 'Meta Anual ($294k CUP)';
                            case 'semestral': return 'Meta Semestral ($147k CUP)';
                            case 'trimestral': return 'Meta Trimestral ($73.5k CUP)';
                            default: return 'Meta Mensual (~$24.5k CUP)';
                        }
                    },

                    renderReportSvgInner() {
                        const filas = Array.isArray(this.reporteActual?.filas) ? this.reporteActual.filas : [];
                        const cant = filas.length;
                        const svgW = 860, svgH = 220, padX = 55, padY = 32;
                        const innerW = svgW - padX * 2;
                        const innerH = svgH - padY * 2;
                        const metaMonto = this.periodoReporte === 'anual' ? 294000 : this.periodoReporte === 'semestral' ? 147000 : this.periodoReporte === 'trimestral' ? 73500 : 24500;
                        const montos = filas.map((f) => Number(f.cup_cobrado || 0));
                        montos.push(metaMonto);
                        const maxCUP = Math.max(...montos, 1000) * 1.15;
                        const metaY = Math.max(padY, Math.min(svgH - padY, svgH - padY - ((metaMonto / maxCUP) * innerH)));

                        let html = '';
                        for (let g = 0; g <= 4; g++) {
                            const gy = padY + (g * (innerH / 4));
                            const valG = maxCUP - (g * (maxCUP / 4));
                            html += `<line x1="${padX}" y1="${gy}" x2="${svgW - padX}" y2="${gy}" stroke="#1e293b" stroke-width="1" stroke-dasharray="3 3" />`;
                            html += `<text x="${padX - 8}" y="${gy + 4}" fill="#64748b" font-size="9" text-anchor="end" font-family="monospace">$${(valG / 1000).toFixed(1)}k</text>`;
                        }

                        html += `<line x1="${padX}" y1="${metaY}" x2="${svgW - padX}" y2="${metaY}" stroke="#fbbf24" stroke-width="1.5" stroke-dasharray="4 4" opacity="0.8" />`;
                        html += `<text x="${svgW - padX + 8}" y="${metaY + 3}" fill="#fbbf24" font-size="9" font-family="monospace">Meta</text>`;

                        const puntos = filas.map((f, idx) => {
                            const x = cant > 1 ? padX + (idx / (cant - 1)) * innerW : padX + innerW / 2;
                            const monto = Number(f.cup_cobrado || 0);
                            const y = Math.max(padY, Math.min(svgH - padY, svgH - padY - ((monto / maxCUP) * innerH)));
                            return {
                                x: Number(x.toFixed(2)),
                                y: Number(y.toFixed(2)),
                                monto,
                                label: this.escapeHtml(f.etiqueta || f.periodo || `P${idx}`)
                            };
                        });

                        if (puntos.length > 0) {
                            const poly = puntos.map((p) => `${p.x},${p.y}`).join(' ');
                            const area = `${puntos[0].x},${svgH - padY} ${poly} ${puntos[puntos.length - 1].x},${svgH - padY}`;
                            html += `<polygon points="${area}" fill="url(#chartGradient)" />`;
                            html += `<polyline points="${poly}" fill="none" stroke="#10b981" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />`;
                        }

                        for (const pt of puntos) {
                            html += `<circle cx="${pt.x}" cy="${pt.y}" r="4.5" fill="#020617" stroke="#10b981" stroke-width="2.5" />`;
                            html += `<text x="${pt.x}" y="${svgH - 8}" fill="#94a3b8" font-size="10" text-anchor="middle" font-family="sans-serif">${pt.label}</text>`;
                            html += `<text x="${pt.x}" y="${pt.y - 8}" fill="#ffffff" font-size="9" text-anchor="middle" font-weight="bold" font-family="monospace">$${Math.round(pt.monto).toLocaleString('en-US')}</text>`;
                        }

                        return html;
                    },

                    waRecordatorioUrl(sub, isDeudor = false) {
                        const tel = String(sub.cliente_telefono || '').replace(/[^0-9]/g, '');
                        const loc = sub.ubicacion_nombre ? ` (${sub.ubicacion_nombre})` : '';
                        const txt = isDeudor
                            ? `Hola ${sub.cliente_nombre}, le contactamos de DataPlus para recordarle que presenta ${sub.meses_deuda_count || 1} meses pendientes de pago por su servicio de Gestión Remota${loc}. El monto total es de $${this.money(sub.monto_a_cobrar)} ${sub.moneda}. Le solicitamos realizar la liquidación a la brevedad.`
                            : `Hola ${sub.cliente_nombre}, le contactamos de DataPlus para recordarle el pago de su servicio de Gestión Remota${loc} por un total de $${this.money(sub.monto_a_cobrar)} ${sub.moneda}. Recuerde enviar el comprobante de su transferencia a este chat. ¡Muchas gracias!`;
                        return `https://wa.me/${tel}?text=${encodeURIComponent(txt)}`;
                    },

                    waReciboUrl(rec) {
                        if (!rec) return '#';
                        const tel = String(rec.cliente_telefono || '').replace(/[^0-9]/g, '');
                        const txt = `*DATAPLUS - RECIBO DE PAGO*\nRecibo: ${rec.codigo_pago}\nCliente: ${rec.cliente_nombre}\nMes(es): ${rec.mes_nombre}\nMonto: $${this.money(rec.monto_pagado)} ${rec.moneda}\n¡Pago verificado y registrado exitosamente!`;
                        return `https://wa.me/${tel}?text=${encodeURIComponent(txt)}`;
                    },

                    // ─── MODAL NUEVA SUSCRIPCIÓN (0ms) ───
                    resetNewForm() {
                        this.newError = '';
                        this.newCustomMes = '';
                        this.newMesesYear = '2026';
                        this.newForm = {
                            cliente_id: '',
                            cliente_ubicacion_id: '',
                            cliente_nombre: '',
                            ubicacion_nombre: '',
                            ubicacion_tipo: 'negocio',
                            cliente_telefono: '',
                            sim_numero: '',
                            tipo_solucion: 'Router 4G LTE Huawei B310',
                            moneda: 'CUP',
                            monto_mensual: 0,
                            periodicidad_pago: 'mensual',
                            meses_periodo: 1,
                            estado_cobro: 'pendiente',
                            meses_pagados: [],
                            deuda_acumulada: 0,
                            meses_deuda_count: 0,
                            monto_pagado_inicial: '',
                            metodo_pago_inicial: 'transferencia',
                            fecha_pago_inicial: this.todayIso,
                            referencia_pago_inicial: '',
                            notas: '',
                        };
                    },

                    openNewModal() {
                        this.resetNewForm();
                        this.modalNuevaOpen = true;
                    },

                    get newClientLocations() {
                        if (!this.newForm.cliente_id) return [];
                        const cli = this.clientes.find((c) => String(c.id) === String(this.newForm.cliente_id));
                        return cli && Array.isArray(cli.ubicaciones) ? cli.ubicaciones : [];
                    },

                    onSelectNewCliente() {
                        const cli = this.clientes.find((c) => String(c.id) === String(this.newForm.cliente_id));
                        if (!cli) {
                            this.newForm.cliente_ubicacion_id = '';
                            return;
                        }
                        this.newForm.cliente_nombre = cli.nombre;
                        if (cli.telefono) this.newForm.cliente_telefono = cli.telefono;
                        this.newForm.cliente_ubicacion_id = '';
                        if (cli.ubicaciones && cli.ubicaciones.length === 1) {
                            this.newForm.cliente_ubicacion_id = String(cli.ubicaciones[0].id);
                            this.onSelectNewUbicacion();
                        }
                    },

                    onSelectNewUbicacion() {
                        const ub = this.newClientLocations.find((u) => String(u.id) === String(this.newForm.cliente_ubicacion_id));
                        if (!ub) return;
                        this.newForm.ubicacion_nombre = ub.nombre;
                        this.newForm.ubicacion_tipo = ub.tipo || 'negocio';
                        if (ub.contacto_telefono) {
                            this.newForm.cliente_telefono = ub.contacto_telefono;
                        }
                    },

                    onNewPeriodicidadChange() {
                        if (this.newForm.periodicidad_pago === 'trimestral') {
                            this.newForm.meses_periodo = 3;
                        } else if (this.newForm.periodicidad_pago === 'personalizado') {
                            this.newForm.meses_periodo = Math.max(2, Number(this.newForm.meses_periodo || 2));
                        } else {
                            this.newForm.meses_periodo = 1;
                        }
                    },

                    toggleNewMesPagado(label) {
                        const next = this.toggleMesInArray(this.newForm.meses_pagados, label);
                        this.newForm.meses_pagados = next;
                        if (next.length > 0 && this.newForm.estado_cobro === 'pendiente') {
                            this.newForm.estado_cobro = 'cobrado';
                        } else if (next.length === 0 && this.newForm.estado_cobro === 'cobrado') {
                            this.newForm.estado_cobro = 'pendiente';
                        }
                    },

                    addNewCustomMes() {
                        const val = String(this.newCustomMes || '').trim();
                        if (!val) return;
                        if (!this.newForm.meses_pagados.includes(val)) {
                            this.newForm.meses_pagados = [...this.newForm.meses_pagados, val];
                        }
                        if (this.newForm.estado_cobro === 'pendiente') {
                            this.newForm.estado_cobro = 'cobrado';
                        }
                        this.newCustomMes = '';
                    },

                    calcNewMeses() {
                        if (this.newForm.periodicidad_pago === 'trimestral') return 3;
                        if (this.newForm.periodicidad_pago === 'personalizado') return Math.max(1, Number(this.newForm.meses_periodo || 1));
                        return 1;
                    },

                    calcNewTotal() {
                        return Math.max(0, Number(this.newForm.monto_mensual || 0)) * this.calcNewMeses();
                    },

                    async submitNewSub() {
                        if (!String(this.newForm.cliente_nombre || '').trim()) {
                            this.newError = 'El nombre del cliente / empresa es obligatorio.';
                            return;
                        }
                        this.newError = '';
                        this.busyAction = 'new';
                        try {
                            await $wire.crearSuscripcionPayload(this.newForm);
                            this.modalNuevaOpen = false;
                        } finally {
                            this.busyAction = null;
                        }
                    },

                    // ─── MODAL EDITAR SUSCRIPCIÓN (0ms) ───
                    openEditModal(sub) {
                        this.editCustomMes = '';
                        this.editMesesYear = '2026';
                        this.editForm = {
                            id: sub.id,
                            codigo: sub.codigo,
                            cliente_nombre: sub.cliente_nombre || '',
                            ubicacion_nombre: sub.ubicacion_nombre || '',
                            ubicacion_tipo: sub.ubicacion_tipo || 'negocio',
                            cliente_telefono: sub.cliente_telefono || '',
                            tipo_solucion: sub.tipo_solucion || 'Router 4G LTE',
                            sim_numero: sub.sim_numero || '',
                            moneda: sub.moneda || 'CUP',
                            monto_mensual: Number(sub.monto_mensual || 0),
                            periodicidad_pago: sub.periodicidad_pago || 'mensual',
                            meses_periodo: Number(sub.meses_periodo || 1),
                            deuda_acumulada: Number(sub.deuda_acumulada || 0),
                            meses_deuda_count: Number(sub.meses_deuda_count || 0),
                            dia_pago_limite: Number(sub.dia_pago_limite || 15),
                            meses_pagados: Array.isArray(sub.meses_pagados) ? [...sub.meses_pagados] : [],
                            estado_cobro: sub.estado_cobro || 'pendiente',
                            notas: sub.notas || '',
                            activo: Boolean(sub.activo),
                        };
                        this.modalEditarOpen = true;
                    },

                    onEditPeriodicidadChange() {
                        if (this.editForm.periodicidad_pago === 'trimestral') {
                            this.editForm.meses_periodo = 3;
                        } else if (this.editForm.periodicidad_pago === 'personalizado') {
                            this.editForm.meses_periodo = Math.max(2, Number(this.editForm.meses_periodo || 2));
                        } else {
                            this.editForm.meses_periodo = 1;
                        }
                    },

                    toggleEditMesPagado(label) {
                        const next = this.toggleMesInArray(this.editForm.meses_pagados, label);
                        this.editForm.meses_pagados = next;
                        if (next.length > 0 && this.editForm.estado_cobro === 'pendiente' && Number(this.editForm.deuda_acumulada || 0) <= 0) {
                            this.editForm.estado_cobro = 'cobrado';
                        } else if (next.length === 0 && this.editForm.estado_cobro === 'cobrado') {
                            this.editForm.estado_cobro = 'pendiente';
                        }
                    },

                    addEditCustomMes() {
                        const val = String(this.editCustomMes || '').trim();
                        if (!val) return;
                        if (!this.editForm.meses_pagados.includes(val)) {
                            this.editForm.meses_pagados = [...this.editForm.meses_pagados, val];
                        }
                        this.editCustomMes = '';
                    },

                    calcEditMeses() {
                        if (this.editForm.periodicidad_pago === 'trimestral') return 3;
                        if (this.editForm.periodicidad_pago === 'personalizado') return Math.max(1, Number(this.editForm.meses_periodo || 1));
                        return 1;
                    },

                    calcEditPeriodoTotal() {
                        return Math.max(0, Number(this.editForm.monto_mensual || 0)) * this.calcEditMeses();
                    },

                    calcEditTotal() {
                        return this.calcEditPeriodoTotal() + Math.max(0, Number(this.editForm.deuda_acumulada || 0));
                    },

                    async submitEditSub() {
                        this.busyAction = 'edit';
                        try {
                            await $wire.guardarEdicionPayload(this.editForm);
                            this.modalEditarOpen = false;
                        } finally {
                            this.busyAction = null;
                        }
                    },

                    // ─── MODAL REGISTRAR COBRO (0ms) ───
                    openPagoModal(sub) {
                        this.pagoSubRef = sub;
                        this.pagoCustomMes = '';
                        this.pagoMesesYear = '2026';
                        this.pagoForm = {
                            suscripcion_id: sub.id,
                            monto_pagado: Number(sub.monto_a_cobrar || 0),
                            fecha_pago: this.todayIso,
                            metodo_pago: 'transferencia',
                            numero_transaccion: '',
                            efectivo_quien_recibe: this.defaultReceptor,
                            efectivo_quien_entrega: sub.cliente_display || sub.cliente_nombre,
                            meses_pagados: ['Octubre 2026'],
                            mes_servicio: 'Octubre 2026',
                            notas: '',
                        };
                        this.modalPagoOpen = true;
                    },

                    togglePagoMes(label) {
                        const next = this.toggleMesInArray(this.pagoForm.meses_pagados, label);
                        this.pagoForm.meses_pagados = next;
                        this.pagoForm.mes_servicio = next.join(', ');
                    },

                    addPagoCustomMes() {
                        const val = String(this.pagoCustomMes || '').trim();
                        if (!val) return;
                        if (!this.pagoForm.meses_pagados.includes(val)) {
                            this.pagoForm.meses_pagados = [...this.pagoForm.meses_pagados, val];
                            this.pagoForm.mes_servicio = this.pagoForm.meses_pagados.join(', ');
                        }
                        this.pagoCustomMes = '';
                    },

                    async submitPago() {
                        this.busyAction = 'pago';
                        try {
                            await $wire.guardarPagoPayload(this.pagoForm);
                            this.modalPagoOpen = false;
                        } finally {
                            this.busyAction = null;
                        }
                    },

                    // ─── MODAL RECIBO OFICIAL (0ms) ───
                    openReciboModal(subOrId) {
                        const sub = typeof subOrId === 'object'
                            ? subOrId
                            : this.subs.find((s) => Number(s.id) === Number(subOrId));
                        if (!sub) return;

                        const up = sub.ultimo_pago;
                        const mesesLabel = (sub.meses_pagados && sub.meses_pagados.length > 0)
                            ? sub.meses_pagados.join(', ')
                            : (up?.mes_servicio || 'Mes en curso');

                        this.reciboActual = {
                            sub_id: sub.id,
                            codigo_pago: up?.codigo_pago || `REC-${sub.codigo}`,
                            cliente_nombre: sub.cliente_display || sub.cliente_nombre,
                            ubicacion_nombre: sub.ubicacion_nombre || '',
                            cliente_telefono: sub.cliente_telefono || '',
                            servicio_nombre: `Gestión Remota (${sub.periodicidad_label})`,
                            periodicidad: sub.periodicidad_label,
                            mes_nombre: mesesLabel,
                            fecha_pago: up?.fecha_pago || this.todayIso,
                            metodo_pago: up?.metodo_pago || 'Pendiente',
                            numero_transaccion: up?.numero_transaccion || 'N/A',
                            monto_pagado: up ? Number(up.monto_pagado) : Number(sub.monto_a_cobrar || 0),
                            moneda: sub.moneda || 'CUP',
                            notas: up?.notas || sub.notas || '',
                        };
                        this.modalReciboOpen = true;
                    },

                    openComprobanteModal(pago) {
                        this.comprobanteActual = {
                            url: pago.comprobante_url || '',
                            referencia: pago.numero_transaccion || pago.codigo_pago || 'N/A',
                            cliente: pago.cliente_display || pago.cliente_nombre || 'N/A',
                        };
                        this.modalVisorOpen = true;
                    },

                    // ─── ACCIONES SERVIDOR ───
                    async syncClientes() {
                        this.busyAction = 'sync';
                        try {
                            await $wire.sincronizarClientes();
                        } finally {
                            this.busyAction = null;
                        }
                    },

                    async resetFacturacion() {
                        this.busyAction = 'reset';
                        try {
                            await $wire.reiniciarDatosFacturacion();
                        } finally {
                            this.busyAction = null;
                        }
                    },

                    async sendChatwoot(id, type = 'cobro') {
                        this.chatwootBusyKey = `${type}-${id}`;
                        try {
                            if (type === 'deudor') {
                                await $wire.enviarWhatsAppDeudorChatwoot(id);
                            } else if (type === 'recibo') {
                                await $wire.enviarReciboChatwoot(id);
                            } else {
                                await $wire.enviarWhatsAppChatwoot(id);
                            }
                        } finally {
                            this.chatwootBusyKey = null;
                        }
                    },

                    closeTopModal() {
                        if (this.modalVisorOpen) { this.modalVisorOpen = false; return; }
                        if (this.modalReciboOpen) { this.modalReciboOpen = false; return; }
                        if (this.modalEditarOpen) { this.modalEditarOpen = false; return; }
                        if (this.modalPagoOpen) { this.modalPagoOpen = false; return; }
                        if (this.modalNuevaOpen) { this.modalNuevaOpen = false; return; }
                    }
                };
            };
        }
    </script>

    <div class="dp-fact-wrap"
         wire:ignore
         x-data="facturacionFastPanel($wire, @js($payload))"
         x-on:facturacion-updated.window="syncFromServer($event.detail.payload)"
         x-on:keydown.escape.window="closeTopModal()">

        {{-- ================= PANEL DE FILTROS & NAVEGACIÓN SUPERIOR (0ms) ================= --}}
        <div class="dp-filter-box">
            <div class="dp-filter-nav">
                <button type="button"
                        @click="activeTab = 'cobros'"
                        :class="{ 'active': activeTab === 'cobros' }"
                        class="dp-period-btn">
                    <x-heroicon-o-table-cells style="width: 1rem; height: 1rem;" />
                    <span>Control de Cobros Mensuales (<span x-text="subs.length"></span>)</span>
                </button>
                <button type="button"
                        @click="activeTab = 'semana'"
                        :class="{ 'active': activeTab === 'semana' }"
                        class="dp-period-btn">
                    <x-heroicon-o-check-circle style="width: 1rem; height: 1rem;" />
                    <span>Pagaron esta Semana (<span x-text="pagosSemana.length"></span>)</span>
                </button>
                <button type="button"
                        @click="activeTab = 'deudores'"
                        :class="{ 'active-rose': activeTab === 'deudores' }"
                        class="dp-period-btn">
                    <x-heroicon-o-exclamation-triangle style="width: 1rem; height: 1rem;" />
                    <span>Mayores Deudores (<span x-text="deudores.length"></span>)</span>
                </button>
                <button type="button"
                        @click="activeTab = 'reporte'"
                        :class="{ 'active': activeTab === 'reporte' }"
                        class="dp-period-btn">
                    <x-heroicon-o-chart-bar style="width: 1rem; height: 1rem;" />
                    <span>Evolución & Comparativa Anual</span>
                </button>
            </div>

            <div class="dp-inputs-row">
                <div class="dp-input-group">
                    <label class="dp-input-label">Buscar Cliente / Locación / Código / SIM</label>
                    <input type="text"
                           x-model="busqueda"
                           placeholder="Ej. Erlinda, Don JulioRest, SUB-040, 5395..."
                           class="dp-input-field" />
                </div>

                <div class="dp-input-group">
                    <label class="dp-input-label">Moneda</label>
                    <select x-model="filtroMoneda" class="dp-input-field dp-select-field">
                        <option value="todas">Todas las Monedas</option>
                        <option value="CUP">Pesos Cubanos (CUP)</option>
                        <option value="USD">Dólares (USD)</option>
                    </select>
                </div>

                <div class="dp-input-group">
                    <label class="dp-input-label">Estado de Cobro</label>
                    <select x-model="filtroEstado" class="dp-input-field dp-select-field">
                        <option value="todos">Todos los Estados</option>
                        <option value="cobrados">Cobrados (Al Día)</option>
                        <option value="pendientes">Pendientes (Días 1-15)</option>
                        <option value="mora">En Mora (Vencidos)</option>
                    </select>
                </div>

                <div class="dp-input-group" style="min-width: 320px;">
                    <label class="dp-input-label" style="opacity: 0;">Acciones de Gestión</label>
                    <div class="dp-btn-group-actions" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <button type="button"
                                @click="syncClientes()"
                                :disabled="busyAction === 'sync'"
                                class="dp-btn-secondary"
                                style="height: 38px; padding: 0.45rem 0.75rem; font-size: 0.75rem; border-color: rgba(56, 189, 248, 0.4); color: #38bdf8;"
                                title="Sincronizar todos los clientes y locaciones registrados hacia Facturación">
                            <span x-show="busyAction !== 'sync'" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                <x-heroicon-m-arrow-path style="width: 0.95rem; height: 0.95rem;" />
                                <span>Sincronizar Clientes</span>
                            </span>
                            <span x-show="busyAction === 'sync'" x-cloak style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                <svg style="animation: spin 1s linear infinite; width: 0.85rem; height: 0.85rem;" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" style="opacity: 0.25;"></circle><path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" style="opacity: 0.75;"></path></svg>
                                <span>Sincronizando...</span>
                            </span>
                        </button>

                        <button type="button"
                                wire:confirm="¿Estás seguro de que deseas reiniciar los datos de facturación? Se limpiarán los cobros de prueba y todos los clientes quedarán listados con mensualidad y deuda en $0.00 para llenado contable."
                                wire:click="reiniciarDatosFacturacion"
                                class="dp-btn-secondary"
                                style="height: 38px; padding: 0.45rem 0.75rem; font-size: 0.75rem; border-color: rgba(244, 63, 94, 0.35); color: #fb7185;"
                                title="Limpiar datos de prueba y comenzar con clientes en base 0">
                            <x-heroicon-m-trash style="width: 0.95rem; height: 0.95rem;" />
                            <span>Limpiar y Base 0</span>
                        </button>

                        <button type="button"
                                @click="openNewModal()"
                                class="dp-btn-primary"
                                style="height: 38px; padding: 0.45rem 0.85rem; font-size: 0.75rem;"
                                title="Crear nueva suscripción de servicio de Gestión Remota">
                            <x-heroicon-m-plus style="width: 1rem; height: 1rem; stroke-width: 2.5;" />
                            <span>Nueva Suscripción</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================= HERO BANNER PRINCIPAL ================= --}}
        <div class="dp-rep-hero">
            <div class="dp-rep-hero-content">
                <div>
                    <p class="dp-rep-hero-tag">
                        Periodo de Cobro: Octubre 2026 · Mes Adelantado
                    </p>
                    <h1 class="dp-rep-hero-title">Facturación de Gestión Remota & Servicios Recurrentes</h1>
                    <p class="dp-rep-hero-sub">
                        DataPlus S.R.L. ·
                        <template x-if="metricas.periodoVencido">
                            <strong style="color: #fecdd3;">Plazo Vencido: Cuentas no liquidadas en mora</strong>
                        </template>
                        <template x-if="!metricas.periodoVencido">
                            <span>Plazo en curso: <strong style="color: #bae6fd;" x-text="(metricas.diasRestantes15 || 0) + ' días restantes'"></strong> (Día <span x-text="metricas.diaDelMes || 1"></span> de 15)</span>
                        </template>
                        · Norma operativa: Liquidación en los primeros 15 días del mes.
                    </p>
                </div>
                <div class="dp-rep-hero-badge">
                    <p style="font-size: 0.65rem; text-transform: uppercase; font-weight: 700; color: #e0f2fe; margin: 0;">Recaudado Mes en Curso</p>
                    <p style="font-size: 1.65rem; font-weight: 800; color: #ffffff; margin: 0.25rem 0 0; line-height: 1; font-family: ui-monospace, monospace;">
                        $<span x-text="money(metricas.recaudadoCup)"></span> <span style="font-size: 0.85rem; color: #7dd3fc;">CUP</span>
                    </p>
                    <p x-show="Number(metricas.recaudadoUsd || 0) > 0"
                       x-cloak
                       style="font-size: 0.8rem; font-weight: 700; color: #38bdf8; margin: 0.35rem 0 0; font-family: ui-monospace, monospace;">
                        +$<span x-text="money(metricas.recaudadoUsd)"></span> USD
                    </p>
                </div>
            </div>
        </div>

        {{-- ================= 4 TARJETAS KPI ================= --}}
        <div class="dp-stat-grid-4">
            <div class="dp-stat-card">
                <div class="dp-stat-top">
                    <span class="dp-stat-label">Recaudado Octubre (CUP)</span>
                    <div style="border-radius: 0.5rem; padding: 0.45rem; background: rgba(16, 185, 129, 0.15); color: #34d399;">
                        <x-heroicon-o-banknotes style="width: 1.1rem; height: 1.1rem;" />
                    </div>
                </div>
                <p class="dp-stat-num" style="color: #34d399;">$<span x-text="money(metricas.recaudadoCup)"></span></p>
                <p class="dp-stat-hint">
                    Pendiente por recaudar: <strong style="color: #fbbf24;">$<span x-text="money(metricas.pendienteCup)"></span> CUP</strong>
                </p>
            </div>

            <div class="dp-stat-card">
                <div class="dp-stat-top">
                    <span class="dp-stat-label">Recaudado Octubre (USD)</span>
                    <div style="border-radius: 0.5rem; padding: 0.45rem; background: rgba(14, 165, 233, 0.15); color: #38bdf8;">
                        <x-heroicon-o-currency-dollar style="width: 1.1rem; height: 1.1rem;" />
                    </div>
                </div>
                <p class="dp-stat-num" style="color: #38bdf8;">$<span x-text="money(metricas.recaudadoUsd)"></span></p>
                <p class="dp-stat-hint">
                    Pendiente: <strong style="color: #38bdf8;">$<span x-text="money(metricas.pendienteUsd)"></span> USD</strong>
                </p>
            </div>

            <div class="dp-stat-card">
                <div class="dp-stat-top">
                    <span class="dp-stat-label">Deuda Acumulada</span>
                    <div style="border-radius: 0.5rem; padding: 0.45rem; background: rgba(244, 63, 94, 0.15); color: #fb7185;">
                        <x-heroicon-o-exclamation-triangle style="width: 1.1rem; height: 1.1rem;" />
                    </div>
                </div>
                <p class="dp-stat-num" style="color: #fb7185;">$<span x-text="money(metricas.deudaCup)"></span> <span style="font-size: 0.75rem; color: #94a3b8;">CUP</span></p>
                <p class="dp-stat-hint">
                    <strong style="color: #fb7185;"><span x-text="metricas.totalDeudores || 0"></span> cuentas en mora</strong>
                    <span x-show="Number(metricas.deudaUsd || 0) > 0" x-cloak>(+$<span x-text="money(metricas.deudaUsd)"></span> USD)</span>
                </p>
            </div>

            <div class="dp-stat-card">
                <div class="dp-stat-top">
                    <span class="dp-stat-label">Parque Gestión Remota</span>
                    <div style="border-radius: 0.5rem; padding: 0.45rem; background: rgba(168, 85, 247, 0.15); color: #c084fc;">
                        <x-heroicon-o-signal style="width: 1.1rem; height: 1.1rem;" />
                    </div>
                </div>
                <p class="dp-stat-num" style="color: #c084fc;"><span x-text="metricas.totalRouters ?? subs.length"></span> <span style="font-size: 0.75rem; color: #94a3b8;">Servicios</span></p>
                <p class="dp-stat-hint">
                    <span x-text="metricas.alDiaCount || 0"></span> cobros al día (<span x-text="metricas.porcentajeAlDia || 0"></span>% cumplimiento)
                </p>
            </div>
        </div>

        {{-- ================= TAB 1: CONTROL DE COBROS MENSUALES (0ms) ================= --}}
        <div x-show="activeTab === 'cobros'" class="dp-panel">
            <div class="dp-panel-header">
                <h3 class="dp-panel-title">
                    <x-heroicon-o-receipt-percent style="width: 1.1rem; height: 1.1rem; color: #38bdf8;" />
                    Planilla General de Cobros de Gestión Remota & Servicios Recurrentes
                </h3>
                <span style="font-size: 0.75rem; color: #38bdf8; font-weight: 700; background: rgba(14, 165, 233, 0.15); padding: 0.25rem 0.75rem; border-radius: 0.35rem; border: 1px solid rgba(14, 165, 233, 0.3);">
                    <span x-text="filteredSubs.length"></span> Servicios Mostrados
                </span>
            </div>

            <div class="dp-table-wrap">
                <table class="dp-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Cliente / Negocio · Locación</th>
                            <th>Solución / SIM</th>
                            <th style="text-align: right;">Mensualidad / Ciclo</th>
                            <th style="text-align: right;">Deuda Previa</th>
                            <th style="text-align: right; color: #ffffff;">Total Exigible</th>
                            <th style="text-align: center;">Estado</th>
                            <th style="text-align: center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="sub in filteredSubs" :key="sub.id">
                            <tr>
                                <td style="font-family: ui-monospace, monospace; font-weight: 700; color: #38bdf8; white-space: nowrap;" x-text="sub.codigo"></td>

                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                        <span style="font-weight: 800; color: #ffffff;"
                                              x-text="sub.ubicacion_nombre ? sub.ubicacion_nombre : sub.cliente_nombre"></span>
                                        <template x-if="sub.ubicacion_nombre">
                                            <span class="dp-loc-pill"
                                                  :class="{ 'dp-loc-pill-res': sub.ubicacion_tipo === 'residencial' }"
                                                  x-text="sub.ubicacion_tipo === 'residencial' ? 'Residencia' : 'Negocio'"></span>
                                        </template>
                                    </div>
                                    <div x-show="sub.ubicacion_nombre && sub.ubicacion_nombre.toLowerCase() !== sub.cliente_nombre.toLowerCase()"
                                         style="font-size: 0.72rem; color: #94a3b8; margin-top: 2px;">
                                        Titular: <strong style="color: #cbd5e1;" x-text="sub.cliente_nombre"></strong>
                                    </div>
                                    <div x-show="sub.cliente_telefono"
                                         style="font-size: 0.7rem; color: #94a3b8; font-family: ui-monospace, monospace; margin-top: 2px;">
                                        ☎ <span x-text="sub.cliente_telefono"></span>
                                    </div>
                                </td>

                                <td>
                                    <div style="color: #f1f5f9; font-weight: 500;" x-text="sub.tipo_solucion"></div>
                                    <div style="font-size: 0.7rem; color: #64748b; font-family: ui-monospace, monospace; margin-top: 2px;">
                                        SIM: <span x-text="sub.sim_numero || 'Sin asignar'"></span>
                                    </div>
                                    <div x-show="sub.meses_pagados && sub.meses_pagados.length > 0"
                                         style="font-size: 0.68rem; color: #34d399; margin-top: 3px; font-weight: 600;">
                                        Pagado: <span x-text="(sub.meses_pagados || []).join(', ')"></span>
                                    </div>
                                </td>

                                <td style="text-align: right; font-family: ui-monospace, monospace; font-weight: 600; color: #e2e8f0; white-space: nowrap;">
                                    <div>$<span x-text="money(sub.tarifa_mensual)"></span> <span x-text="sub.moneda"></span>/mes</div>
                                    <div style="font-size: 0.68rem; color: #38bdf8; font-family: sans-serif; margin-top: 2px;">
                                        <span x-text="sub.periodicidad_label"></span>
                                        <template x-if="Number(sub.meses_periodo || 1) > 1">
                                            <span> · <strong style="font-family: ui-monospace, monospace; color: #a5f3fc;">$<span x-text="money(sub.monto_periodo)"></span></strong></span>
                                        </template>
                                    </div>
                                </td>

                                <td style="text-align: right; font-family: ui-monospace, monospace; white-space: nowrap;">
                                    <template x-if="sub.tiene_deuda && Number(sub.deuda_acumulada) > 0">
                                        <div>
                                            <span style="color: #fb7185; font-weight: 700;">+$<span x-text="money(sub.deuda_acumulada)"></span></span>
                                            <div style="font-size: 0.65rem; color: #94a3b8;" x-text="'(' + (sub.meses_deuda_count || 0) + 'm)'"></div>
                                        </div>
                                    </template>
                                    <template x-if="!(sub.tiene_deuda && Number(sub.deuda_acumulada) > 0)">
                                        <span style="color: #64748b;">$0.00</span>
                                    </template>
                                </td>

                                <td style="text-align: right; font-family: ui-monospace, monospace; font-weight: 800; color: #ffffff; font-size: 0.85rem; white-space: nowrap;">
                                    $<span x-text="money(sub.monto_a_cobrar)"></span> <span x-text="sub.moneda"></span>
                                </td>

                                <td style="text-align: center; white-space: nowrap;">
                                    <template x-if="sub.estado_cobro_mes_actual === 'En_Mora'">
                                        <span class="dp-badge dp-badge-rose">
                                            <x-heroicon-m-exclamation-triangle style="width: 0.9rem; height: 0.9rem;" />
                                            <span>En Mora</span>
                                        </span>
                                    </template>
                                    <template x-if="sub.estado_cobro_mes_actual === 'Al_Dia'">
                                        <span class="dp-badge dp-badge-emerald">
                                            <x-heroicon-m-check style="width: 0.9rem; height: 0.9rem; stroke-width: 2.5;" />
                                            <span>Cobrado</span>
                                        </span>
                                    </template>
                                    <template x-if="sub.estado_cobro_mes_actual === 'Pendiente'">
                                        <span class="dp-badge dp-badge-amber">
                                            <x-heroicon-m-clock style="width: 0.9rem; height: 0.9rem;" />
                                            <span>Pendiente (1-15)</span>
                                        </span>
                                    </template>
                                </td>

                                <td style="text-align: center; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 0.35rem; justify-content: center;">
                                        <button type="button"
                                                @click="openEditModal(sub)"
                                                class="dp-btn-secondary"
                                                style="height: 32px; padding: 0.35rem 0.65rem; font-size: 0.75rem; border-color: rgba(56, 189, 248, 0.35); color: #38bdf8;"
                                                title="Editar mensualidad, meses pagados, locación y deuda">
                                            <x-heroicon-m-pencil-square style="width: 0.9rem; height: 0.9rem;" />
                                            <span>Editar</span>
                                        </button>

                                        <template x-if="sub.estado_cobro_mes_actual === 'Al_Dia'">
                                            <button type="button"
                                                    @click="openReciboModal(sub)"
                                                    class="dp-btn-secondary"
                                                    style="height: 32px; padding: 0.35rem 0.65rem; font-size: 0.75rem;"
                                                    title="Ver Recibo Oficial de Cobro">
                                                <x-heroicon-m-receipt-percent style="width: 0.9rem; height: 0.9rem;" />
                                                <span>Recibo</span>
                                            </button>
                                        </template>
                                        <template x-if="sub.estado_cobro_mes_actual !== 'Al_Dia'">
                                            <button type="button"
                                                    @click="openPagoModal(sub)"
                                                    class="dp-btn-emerald"
                                                    style="height: 32px; padding: 0.35rem 0.75rem; font-size: 0.75rem;"
                                                    title="Registrar cobranza efectuada">
                                                <x-heroicon-m-credit-card style="width: 0.9rem; height: 0.9rem;" />
                                                <span>Cobrar</span>
                                            </button>
                                        </template>

                                        <template x-if="sub.cliente_telefono">
                                            <div style="display: inline-flex; align-items: center; gap: 0.3rem;">
                                                <button type="button"
                                                        @click="sendChatwoot(sub.id, 'cobro')"
                                                        :disabled="chatwootBusyKey === ('cobro-' + sub.id)"
                                                        title="Enviar recordatorio oficial por WhatsApp (Chatwoot Asistencia Técnica)"
                                                        style="display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem; height: 32px; padding: 0 0.6rem; border-radius: 0.5rem; background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); font-size: 0.75rem; font-weight: 600; cursor: pointer;">
                                                    <span x-show="chatwootBusyKey !== ('cobro-' + sub.id)" style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                                        <x-heroicon-m-chat-bubble-left-ellipsis style="width: 0.95rem; height: 0.95rem;" />
                                                        <span>Chatwoot</span>
                                                    </span>
                                                    <span x-show="chatwootBusyKey === ('cobro-' + sub.id)" x-cloak style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                                        <svg style="animation: spin 1s linear infinite; width: 0.85rem; height: 0.85rem;" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" style="opacity: 0.25;"></circle><path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" style="opacity: 0.75;"></path></svg>
                                                        <span>Enviando...</span>
                                                    </span>
                                                </button>
                                                <a :href="waRecordatorioUrl(sub, false)"
                                                   target="_blank"
                                                   title="Abrir en WhatsApp Web directo"
                                                   style="display: inline-flex; align-items: center; justify-content: center; height: 32px; padding: 0 0.45rem; border-radius: 0.5rem; background: rgba(100, 116, 139, 0.2); color: #94a3b8; border: 1px solid rgba(100, 116, 139, 0.3); text-decoration: none;">
                                                    <x-heroicon-m-arrow-top-right-on-square style="width: 0.85rem; height: 0.85rem;" />
                                                </a>
                                            </div>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <tr x-show="filteredSubs.length === 0">
                            <td colspan="8" style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
                                No se encontraron suscripciones con los filtros seleccionados.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ================= TAB 2: PAGARON ESTA SEMANA (0ms) ================= --}}
        <div x-show="activeTab === 'semana'" x-cloak class="dp-panel">
            <div class="dp-panel-header">
                <h3 class="dp-panel-title">
                    <x-heroicon-o-check-circle style="width: 1.1rem; height: 1.1rem; color: #34d399;" />
                    Clientes con Pago Registrado esta Semana
                </h3>
                <span style="font-size: 0.75rem; color: #34d399; font-weight: 700; background: rgba(16, 185, 129, 0.15); padding: 0.25rem 0.75rem; border-radius: 0.35rem; border: 1px solid rgba(16, 185, 129, 0.3);">
                    <span x-text="pagosSemana.length"></span> Cobros Liquidados
                </span>
            </div>

            <div class="dp-table-wrap">
                <table class="dp-table">
                    <thead>
                        <tr>
                            <th>Código Pago</th>
                            <th>Cliente / Locación</th>
                            <th>Meses / Justificación</th>
                            <th>Fecha de Pago</th>
                            <th>Método / Vía</th>
                            <th style="text-align: right;">Monto Liquidado</th>
                            <th style="text-align: center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="pago in pagosSemana" :key="pago.id">
                            <tr>
                                <td style="font-family: ui-monospace, monospace; font-weight: 700; color: #38bdf8;" x-text="pago.codigo_pago"></td>
                                <td>
                                    <div style="font-weight: 800; color: #ffffff;" x-text="pago.ubicacion_nombre || pago.cliente_nombre"></div>
                                    <div x-show="pago.ubicacion_nombre && pago.ubicacion_nombre.toLowerCase() !== pago.cliente_nombre.toLowerCase()"
                                         style="font-size: 0.7rem; color: #94a3b8;">
                                        Titular: <span x-text="pago.cliente_nombre"></span>
                                    </div>
                                </td>
                                <td>
                                    <div style="color: #e2e8f0; font-weight: 600;" x-text="pago.mes_servicio"></div>
                                    <div x-show="pago.notas" style="font-size: 0.7rem; color: #94a3b8;" x-text="pago.notas"></div>
                                </td>
                                <td style="font-family: ui-monospace, monospace; color: #94a3b8;" x-text="pago.fecha_pago"></td>
                                <td>
                                    <span class="dp-badge dp-badge-emerald" x-text="pago.metodo_pago"></span>
                                </td>
                                <td style="text-align: right; font-family: ui-monospace, monospace; font-weight: 800; color: #34d399; font-size: 0.85rem;">
                                    +$<span x-text="money(pago.monto_pagado)"></span> <span x-text="pago.moneda"></span>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; gap: 0.35rem;">
                                        <button type="button"
                                                @click="openReciboModal(pago.suscripcion_id)"
                                                class="dp-btn-secondary">
                                            <x-heroicon-m-receipt-percent style="width: 0.9rem; height: 0.9rem;" />
                                            <span>Recibo</span>
                                        </button>
                                        <button type="button"
                                                x-show="pago.comprobante_url"
                                                @click="openComprobanteModal(pago)"
                                                class="dp-btn-secondary"
                                                style="color: #7dd3fc;">
                                            <x-heroicon-m-photo style="width: 0.9rem; height: 0.9rem;" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <tr x-show="pagosSemana.length === 0">
                            <td colspan="7" style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
                                No hay cobros registrados en los últimos 7 días.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ================= TAB 3: MAYORES DEUDORES (0ms) ================= --}}
        <div x-show="activeTab === 'deudores'" x-cloak class="dp-panel">
            <div class="dp-panel-header">
                <h3 class="dp-panel-title">
                    <x-heroicon-o-exclamation-triangle style="width: 1.1rem; height: 1.1rem; color: #fb7185;" />
                    Clientes con Deuda Acumulada y Cuentas en Mora
                </h3>
                <span style="font-size: 0.75rem; color: #fb7185; font-weight: 700; background: rgba(244, 63, 94, 0.15); padding: 0.25rem 0.75rem; border-radius: 0.35rem; border: 1px solid rgba(244, 63, 94, 0.3);">
                    <span x-text="deudores.length"></span> Cuentas en Mora
                </span>
            </div>

            <div class="dp-stat-grid-4" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
                <template x-for="d in deudores" :key="d.id">
                    <div class="dp-stat-card" style="border-color: rgba(244, 63, 94, 0.35); background: rgba(15, 23, 42, 0.9);">
                        <div class="dp-stat-top">
                            <span class="dp-badge dp-badge-rose" x-text="d.codigo"></span>
                            <span style="font-size: 0.75rem; font-weight: 700; color: #fb7185; font-family: ui-monospace, monospace;">
                                <span x-text="d.meses_deuda_count || 0"></span> meses atrasados
                            </span>
                        </div>
                        <h4 style="margin: 0.75rem 0 0.15rem; font-size: 0.95rem; font-weight: 800; color: #ffffff;"
                            x-text="d.ubicacion_nombre || d.cliente_nombre"></h4>
                        <p x-show="d.ubicacion_nombre && d.ubicacion_nombre.toLowerCase() !== d.cliente_nombre.toLowerCase()"
                           style="font-size: 0.72rem; color: #cbd5e1; margin: 0 0 0.2rem;">
                            Titular: <span x-text="d.cliente_nombre"></span>
                        </p>
                        <p style="font-size: 0.75rem; color: #94a3b8; margin: 0 0 1rem;" x-text="d.tipo_solucion"></p>
                        <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #1e293b; padding-top: 0.75rem; gap: 0.5rem; flex-wrap: wrap;">
                            <div>
                                <span style="font-size: 0.65rem; text-transform: uppercase; color: #94a3b8; font-weight: 600; display: block;">Total con mora:</span>
                                <span style="font-size: 1.15rem; font-weight: 900; color: #fb7185; font-family: ui-monospace, monospace;">
                                    $<span x-text="money(d.monto_a_cobrar)"></span> <span x-text="d.moneda"></span>
                                </span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                <template x-if="d.cliente_telefono">
                                    <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                        <button type="button"
                                                @click="sendChatwoot(d.id, 'deudor')"
                                                :disabled="chatwootBusyKey === ('deudor-' + d.id)"
                                                title="Enviar aviso por WhatsApp desde Asistencia Técnica"
                                                style="display: inline-flex; align-items: center; justify-content: center; gap: 0.3rem; height: 32px; padding: 0 0.6rem; border-radius: 0.5rem; background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); font-size: 0.75rem; font-weight: 600; cursor: pointer;">
                                            <span x-show="chatwootBusyKey !== ('deudor-' + d.id)" style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                                <x-heroicon-m-chat-bubble-left-ellipsis style="width: 0.95rem; height: 0.95rem;" />
                                                <span>Chatwoot</span>
                                            </span>
                                            <span x-show="chatwootBusyKey === ('deudor-' + d.id)" x-cloak>Enviando...</span>
                                        </button>
                                        <a :href="waRecordatorioUrl(d, true)"
                                           target="_blank"
                                           title="Abrir en WhatsApp Web directo"
                                           style="display: inline-flex; align-items: center; justify-content: center; height: 32px; padding: 0 0.45rem; border-radius: 0.5rem; background: rgba(100, 116, 139, 0.2); color: #94a3b8; border: 1px solid rgba(100, 116, 139, 0.3); text-decoration: none;">
                                            <x-heroicon-m-arrow-top-right-on-square style="width: 0.85rem; height: 0.85rem;" />
                                        </a>
                                    </div>
                                </template>
                                <button type="button"
                                        @click="openEditModal(d)"
                                        class="dp-btn-secondary"
                                        style="height: 32px; padding: 0.35rem 0.65rem; font-size: 0.75rem; border-color: rgba(56, 189, 248, 0.35); color: #38bdf8;">
                                    <x-heroicon-m-pencil-square style="width: 0.85rem; height: 0.85rem;" />
                                    <span>Editar</span>
                                </button>
                                <button type="button"
                                        @click="openPagoModal(d)"
                                        class="dp-btn-primary"
                                        style="height: 32px; padding: 0.35rem 0.8rem; font-size: 0.75rem; background: linear-gradient(135deg, #f43f5e 0%, #e11d48 100%); box-shadow: 0 4px 10px rgba(244, 63, 94, 0.3);">
                                    Cobrar
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <div x-show="deudores.length === 0" style="grid-column: 1 / -1; text-align: center; padding: 3rem 1rem; color: #64748b;">
                    Excelente: No existen clientes con mora registrada.
                </div>
            </div>
        </div>

        {{-- ================= TAB 4: REPORTE TEMPORAL CON GRÁFICA (0ms) ================= --}}
        <div x-show="activeTab === 'reporte'" x-cloak class="dp-panel">
            <div class="dp-panel-header">
                <div>
                    <h3 class="dp-panel-title">
                        <x-heroicon-o-presentation-chart-line style="width: 1.1rem; height: 1.1rem; color: #38bdf8;" />
                        Evolución Temporal & Comparativa de Recaudación (2026)
                    </h3>
                    <p style="font-size: 0.75rem; color: #94a3b8; margin: 0.25rem 0 0;">
                        Comportamiento histórico y cumplimiento mensual del servicio de Gestión Remota.
                    </p>
                </div>

                <div style="display: flex; gap: 0.35rem; background: #020617; padding: 0.25rem; border-radius: 0.5rem; border: 1px solid #1e293b;">
                    <button type="button" @click="periodoReporte = 'mensual'" :class="{ 'active': periodoReporte === 'mensual' }" class="dp-period-btn" style="padding: 0.35rem 0.75rem; font-size: 0.75rem;">Mensual</button>
                    <button type="button" @click="periodoReporte = 'trimestral'" :class="{ 'active': periodoReporte === 'trimestral' }" class="dp-period-btn" style="padding: 0.35rem 0.75rem; font-size: 0.75rem;">Trimestral</button>
                    <button type="button" @click="periodoReporte = 'semestral'" :class="{ 'active': periodoReporte === 'semestral' }" class="dp-period-btn" style="padding: 0.35rem 0.75rem; font-size: 0.75rem;">Semestral</button>
                    <button type="button" @click="periodoReporte = 'anual'" :class="{ 'active': periodoReporte === 'anual' }" class="dp-period-btn" style="padding: 0.35rem 0.75rem; font-size: 0.75rem;">Anual</button>
                </div>
            </div>

            <div style="background: rgba(2, 6, 23, 0.75); border: 1px solid #1e293b; border-radius: 0.75rem; padding: 1.5rem; margin-bottom: 1.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #1e293b; padding-bottom: 0.75rem; margin-bottom: 1rem; font-size: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
                    <div style="display: flex; gap: 1.5rem; align-items: center; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <span style="width: 14px; height: 3px; background: #34d399; border-radius: 2px;"></span>
                            <span style="color: #e2e8f0; font-weight: 600;">Recaudación CUP</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <span style="width: 14px; height: 2px; border-bottom: 2px dashed #38bdf8;"></span>
                            <span style="color: #7dd3fc;">Recaudación USD</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <span style="width: 14px; height: 1.5px; border-bottom: 1.5px dotted #fbbf24;"></span>
                            <span style="color: #94a3b8;" x-text="metaTexto"></span>
                        </div>
                    </div>
                    <div style="color: #94a3b8; font-family: ui-monospace, monospace;">
                        Año Fiscal 2026 · Mes actual: <strong style="color: #34d399;">Octubre</strong>
                    </div>
                </div>

                <div style="width: 100%; overflow-x: auto;">
                    <svg viewBox="0 0 860 220" style="width: 100%; min-width: 650px; height: auto;" preserveAspectRatio="xMidYMid meet">
                        <defs>
                            <linearGradient id="chartGradient" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#10b981" stop-opacity="0.35" />
                                <stop offset="100%" stop-color="#10b981" stop-opacity="0.0" />
                            </linearGradient>
                        </defs>
                        <g x-html="renderReportSvgInner()"></g>
                    </svg>
                </div>
            </div>

            <div class="dp-table-wrap">
                <table class="dp-table">
                    <thead>
                        <tr>
                            <th>Período</th>
                            <th style="text-align: right;">Recaudado CUP</th>
                            <th style="text-align: right;">Recaudado USD</th>
                            <th style="text-align: right;">Cobros Realizados</th>
                            <th style="text-align: center;">% Cumplimiento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(f, idx) in (reporteActual.filas || [])" :key="idx">
                            <tr>
                                <td style="font-weight: 700; color: #ffffff;" x-text="f.periodo || f.etiqueta || 'Período'"></td>
                                <td style="text-align: right; font-family: ui-monospace, monospace; color: #34d399; font-weight: 700;">
                                    $<span x-text="money(f.cup_cobrado)"></span> CUP
                                </td>
                                <td style="text-align: right; font-family: ui-monospace, monospace; color: #38bdf8;">
                                    $<span x-text="money(f.usd_cobrado)"></span> USD
                                </td>
                                <td style="text-align: right; font-family: ui-monospace, monospace; color: #e2e8f0;" x-text="f.total_cobros || 0"></td>
                                <td style="text-align: center;">
                                    <span class="dp-badge"
                                          :class="Number(f.porcentaje_meta || 0) >= 80 ? 'dp-badge-emerald' : 'dp-badge-amber'"
                                          x-text="(f.porcentaje_meta || 0) + '%'"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ============================================================
             MODALES FLOTANTES EN ALPINE.JS (APERTURA EN 0ms SIN LAG)
             ============================================================ --}}

        {{-- ─── MODAL 1: REGISTRAR COBRANZA ─── --}}
        <div x-show="modalPagoOpen"
             x-cloak
             x-on:click.self="modalPagoOpen = false"
             class="dp-modal-overlay">
            <div x-on:click.stop class="dp-modal-card">
                <div class="dp-modal-header">
                    <div>
                        <h3 class="dp-modal-title">
                            <x-heroicon-o-credit-card style="width: 1.35rem; height: 1.35rem; color: #34d399;" />
                            <span>Registrar Cobranza de Gestión Remota</span>
                        </h3>
                        <p x-show="pagoSubRef" style="font-size: 0.75rem; color: #7dd3fc; margin: 0.25rem 0 0; font-weight: 700;"
                           x-text="pagoSubRef ? ((pagoSubRef.ubicacion_nombre || pagoSubRef.cliente_nombre) + (pagoSubRef.ubicacion_nombre && pagoSubRef.ubicacion_nombre !== pagoSubRef.cliente_nombre ? ' · Titular: ' + pagoSubRef.cliente_nombre : '')) : ''"></p>
                    </div>
                    <button type="button" @click="modalPagoOpen = false" class="dp-modal-close-btn">
                        <x-heroicon-m-x-mark style="width: 1.25rem; height: 1.25rem;" />
                    </button>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.9rem; font-size: 0.8rem;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Monto Pagado</label>
                            <input x-model="pagoForm.monto_pagado" type="number" step="0.01" class="dp-input-field" style="font-family: monospace; font-weight: 700; font-size: 0.95rem; color: #34d399;" />
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Fecha del Pago</label>
                            <input x-model="pagoForm.fecha_pago" type="date" class="dp-input-field" />
                        </div>
                    </div>

                    {{-- Meses reales liquidados en este cobro --}}
                    <div style="background: rgba(2, 6, 23, 0.65); border: 1px solid #1e293b; border-radius: 0.6rem; padding: 0.75rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <label class="dp-input-label" style="margin: 0;">Mes(es) que liquida este pago</label>
                            <select x-model="pagoMesesYear" style="background: #0f172a; border: 1px solid #334155; color: #e2e8f0; border-radius: 0.35rem; font-size: 0.7rem; padding: 0.15rem 0.45rem;">
                                <option value="2025">2025</option>
                                <option value="2026">2026</option>
                                <option value="2027">2027</option>
                            </select>
                        </div>
                        <div class="dp-months-grid">
                            <template x-for="m in mesesPorAnio(pagoMesesYear)" :key="'p-' + m.label">
                                <button type="button"
                                        @click="togglePagoMes(m.label)"
                                        :class="{ 'selected': (pagoForm.meses_pagados || []).includes(m.label) }"
                                        class="dp-month-chip"
                                        x-text="m.short + ' ' + pagoMesesYear.slice(-2)"></button>
                            </template>
                        </div>
                        <div style="display: flex; gap: 0.4rem; margin-top: 0.5rem;">
                            <input type="text" x-model="pagoCustomMes" @keydown.enter.prevent="addPagoCustomMes()" placeholder="Otro mes / detalle..." class="dp-input-field" style="padding: 0.35rem 0.6rem; font-size: 0.75rem;" />
                            <button type="button" @click="addPagoCustomMes()" class="dp-btn-secondary" style="padding: 0.35rem 0.65rem; font-size: 0.72rem;">Agregar</button>
                        </div>
                        <div x-show="(pagoForm.meses_pagados || []).length > 0" x-cloak style="font-size: 0.72rem; color: #34d399; font-weight: 600; margin-top: 0.45rem;">
                            Meses seleccionados (<span x-text="(pagoForm.meses_pagados || []).length"></span>):
                            <span style="color: #e2e8f0;" x-text="(pagoForm.meses_pagados || []).join(', ')"></span>
                        </div>
                    </div>

                    <div class="dp-input-group">
                        <label class="dp-input-label">Vía / Método de Pago</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                            <button type="button"
                                    @click="pagoForm.metodo_pago = 'transferencia'"
                                    :style="pagoForm.metodo_pago === 'transferencia' ? 'border-color:#0ea5e9; background:rgba(14,165,233,0.2); color:#38bdf8;' : 'border-color:#334155; background:#020617; color:#94a3b8;'"
                                    style="padding: 0.6rem; border-radius: 0.5rem; font-weight: 700; font-size: 0.775rem; cursor: pointer; border: 1px solid #334155;">
                                Transferencia (Transfermóvil / EnZona)
                            </button>
                            <button type="button"
                                    @click="pagoForm.metodo_pago = 'efectivo'"
                                    :style="pagoForm.metodo_pago === 'efectivo' ? 'border-color:#0ea5e9; background:rgba(14,165,233,0.2); color:#38bdf8;' : 'border-color:#334155; background:#020617; color:#94a3b8;'"
                                    style="padding: 0.6rem; border-radius: 0.5rem; font-weight: 700; font-size: 0.775rem; cursor: pointer; border: 1px solid #334155;">
                                Pago en Efectivo (Cobro en Sitio)
                            </button>
                        </div>
                    </div>

                    <div x-show="pagoForm.metodo_pago === 'transferencia'" class="dp-input-group">
                        <label class="dp-input-label">Número de Transacción / Operación</label>
                        <input x-model="pagoForm.numero_transaccion" type="text" placeholder="Ej. TRF-5918234" class="dp-input-field" style="font-family: monospace;" />
                    </div>

                    <div x-show="pagoForm.metodo_pago === 'efectivo'" style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Quién Recibe (DataPlus)</label>
                            <input x-model="pagoForm.efectivo_quien_recibe" type="text" class="dp-input-field" />
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Quién Entrega</label>
                            <input x-model="pagoForm.efectivo_quien_entrega" type="text" placeholder="Nombre de quien entrega" class="dp-input-field" />
                        </div>
                    </div>

                    <div class="dp-input-group">
                        <label class="dp-input-label">Observaciones / Justificación del Pago</label>
                        <input x-model="pagoForm.notas" type="text" placeholder="Ej. Pago verificado por WhatsApp correspondiente al mes indicado" class="dp-input-field" />
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.6rem; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #1e293b;">
                    <button type="button" @click="modalPagoOpen = false" class="dp-btn-secondary">
                        Cancelar
                    </button>
                    <button type="button"
                            @click="submitPago()"
                            :disabled="busyAction === 'pago'"
                            class="dp-btn-primary"
                            style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
                        <x-heroicon-m-check style="width: 1.1rem; height: 1.1rem; stroke-width: 2.5;" />
                        <span x-text="busyAction === 'pago' ? 'Registrando...' : 'Confirmar Cobro'"></span>
                    </button>
                </div>
            </div>
        </div>

        {{-- ─── MODAL 2: VISOR DE COMPROBANTE ─── --}}
        <div x-show="modalVisorOpen && comprobanteActual"
             x-cloak
             x-on:click.self="modalVisorOpen = false"
             class="dp-modal-overlay">
            <div x-on:click.stop class="dp-modal-card">
                <div class="dp-modal-header">
                    <h3 class="dp-modal-title">
                        <x-heroicon-o-photo style="width: 1.35rem; height: 1.35rem; color: #38bdf8;" />
                        <span>Comprobante de WhatsApp</span>
                    </h3>
                    <button type="button" @click="modalVisorOpen = false" class="dp-modal-close-btn">
                        <x-heroicon-m-x-mark style="width: 1.25rem; height: 1.25rem;" />
                    </button>
                </div>
                <div style="text-align: center;">
                    <template x-if="comprobanteActual && comprobanteActual.url">
                        <img :src="comprobanteActual.url" alt="Comprobante" style="max-height: 380px; width: auto; margin: 0 auto; border-radius: 0.5rem; border: 1px solid #334155;" />
                    </template>
                    <template x-if="!(comprobanteActual && comprobanteActual.url)">
                        <div style="padding: 3rem 1rem; color: #64748b;">No hay imagen adjunta.</div>
                    </template>
                    <p style="font-size: 0.75rem; color: #94a3b8; font-family: monospace; margin-top: 0.75rem;">
                        Ref: <span x-text="comprobanteActual?.referencia || 'N/A'"></span> · Cliente: <span x-text="comprobanteActual?.cliente || 'N/A'"></span>
                    </p>
                </div>
                <div style="display: flex; justify-content: flex-end; margin-top: 1.25rem; border-top: 1px solid #1e293b; padding-top: 0.75rem;">
                    <button type="button" @click="modalVisorOpen = false" class="dp-btn-secondary">
                        Cerrar Visor
                    </button>
                </div>
            </div>
        </div>

        {{-- ─── MODAL 3: RECIBO OFICIAL DATAPLUS ─── --}}
        <div x-show="modalReciboOpen && reciboActual"
             x-cloak
             x-on:click.self="modalReciboOpen = false"
             class="dp-modal-overlay">
            <div x-on:click.stop class="dp-modal-card" style="max-width: 520px;">
                <div class="dp-modal-header">
                    <h3 class="dp-modal-title">
                        <x-heroicon-o-receipt-percent style="width: 1.35rem; height: 1.35rem; color: #38bdf8;" />
                        <span>Recibo Oficial de Pago</span>
                    </h3>
                    <button type="button" @click="modalReciboOpen = false" class="dp-modal-close-btn">
                        <x-heroicon-m-x-mark style="width: 1.25rem; height: 1.25rem;" />
                    </button>
                </div>

                <div style="background: #020617; border: 1px solid #334155; border-radius: 0.75rem; padding: 1.25rem; font-family: monospace; font-size: 0.75rem;">
                    <div style="text-align: center; border-bottom: 1px solid #1e293b; padding-bottom: 0.75rem; margin-bottom: 0.75rem;">
                        <h4 style="font-size: 1rem; font-weight: 900; color: #ffffff; margin: 0;">DATAPLUS S.R.L.</h4>
                        <p style="font-size: 0.7rem; color: #94a3b8; margin: 2px 0 0;">Gestión Remota & Soluciones de Conectividad</p>
                        <span class="dp-badge dp-badge-emerald" style="margin-top: 6px;">PAGO VERIFICADO Y REGISTRADO</span>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.45rem; color: #cbd5e1;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748b;">No. Recibo:</span>
                            <span style="color: #ffffff; font-weight: 700;" x-text="reciboActual?.codigo_pago || ''"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; gap: 0.75rem;">
                            <span style="color: #64748b;">Cliente / Locación:</span>
                            <span style="color: #ffffff; font-weight: 700; text-align: right;" x-text="reciboActual?.cliente_nombre || ''"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748b;">Servicio:</span>
                            <span style="color: #ffffff;" x-text="reciboActual?.servicio_nombre || 'Gestión Remota'"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748b;">Periodicidad:</span>
                            <span style="color: #38bdf8;" x-text="reciboActual?.periodicidad || 'Mensual (1 mes)'"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; gap: 0.75rem;">
                            <span style="color: #64748b;">Mes(es) Liquidado(s):</span>
                            <span style="color: #34d399; font-weight: 700; text-align: right;" x-text="reciboActual?.mes_nombre || ''"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748b;">Fecha de Pago:</span>
                            <span style="color: #ffffff;" x-text="reciboActual?.fecha_pago || ''"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748b;">Método:</span>
                            <span style="color: #ffffff;" x-text="reciboActual?.metodo_pago || ''"></span>
                        </div>
                        <div x-show="reciboActual?.notas" style="border-top: 1px dashed #1e293b; padding-top: 0.4rem; margin-top: 0.15rem; color: #94a3b8;">
                            <span style="color: #64748b;">Observaciones / Justificación:</span>
                            <div style="color: #e2e8f0; margin-top: 2px; font-family: sans-serif;" x-text="reciboActual?.notas || ''"></div>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-top: 1px solid #1e293b; padding-top: 0.6rem; margin-top: 0.2rem; font-size: 0.85rem;">
                            <span style="color: #ffffff; font-weight: 700;">Monto Abonado:</span>
                            <span style="color: #34d399; font-weight: 900; font-size: 1rem;">
                                $<span x-text="money(reciboActual?.monto_pagado || 0)"></span> <span x-text="reciboActual?.moneda || 'CUP'"></span>
                            </span>
                        </div>
                    </div>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 1.25rem; border-top: 1px solid #1e293b; padding-top: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <button type="button"
                                @click="sendChatwoot(reciboActual?.sub_id, 'recibo')"
                                :disabled="chatwootBusyKey === ('recibo-' + reciboActual?.sub_id)"
                                class="dp-btn-emerald"
                                title="Enviar comprobante oficial por WhatsApp desde Asistencia Técnica">
                            <span x-show="chatwootBusyKey !== ('recibo-' + reciboActual?.sub_id)" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                <x-heroicon-m-chat-bubble-left-ellipsis style="width: 1rem; height: 1rem;" />
                                <span>Enviar por WhatsApp (Chatwoot)</span>
                            </span>
                            <span x-show="chatwootBusyKey === ('recibo-' + reciboActual?.sub_id)" x-cloak style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                <svg style="animation: spin 1s linear infinite; width: 0.9rem; height: 0.9rem;" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" style="opacity: 0.25;"></circle><path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" style="opacity: 0.75;"></path></svg>
                                <span>Enviando...</span>
                            </span>
                        </button>

                        <a :href="waReciboUrl(reciboActual)"
                           target="_blank"
                           class="dp-btn-secondary"
                           style="text-decoration: none; padding: 0.5rem 0.75rem;"
                           title="Abrir en WhatsApp Web directo">
                            <x-heroicon-m-arrow-top-right-on-square style="width: 0.9rem; height: 0.9rem;" />
                            <span>Web</span>
                        </a>
                    </div>

                    <button type="button" @click="modalReciboOpen = false" class="dp-btn-secondary">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>

        {{-- ─── MODAL 4: NUEVA SUSCRIPCIÓN (LOCACIÓN + MESES REALMENTE PAGADOS + JUSTIFICACIÓN) ─── --}}
        <div x-show="modalNuevaOpen"
             x-cloak
             x-on:click.self="modalNuevaOpen = false"
             class="dp-modal-overlay">
            <div x-on:click.stop class="dp-modal-card" style="max-width: 650px;">
                <div class="dp-modal-header">
                    <h3 class="dp-modal-title">
                        <x-heroicon-o-plus-circle style="width: 1.35rem; height: 1.35rem; color: #38bdf8;" />
                        <span>Nueva Suscripción de Gestión Remota</span>
                    </h3>
                    <button type="button" @click="modalNuevaOpen = false" class="dp-modal-close-btn">
                        <x-heroicon-m-x-mark style="width: 1.25rem; height: 1.25rem;" />
                    </button>
                </div>

                <div x-show="newError" x-cloak style="margin-bottom: 0.85rem; padding: 0.55rem 0.85rem; border-radius: 0.5rem; background: rgba(244, 63, 94, 0.15); border: 1px solid rgba(244, 63, 94, 0.4); color: #fda4af; font-size: 0.78rem; font-weight: 600;" x-text="newError"></div>

                <div style="display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.8rem;">
                    {{-- Selección rápida de Cliente y Locación existente --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; background: rgba(2, 6, 23, 0.55); border: 1px solid #1e293b; border-radius: 0.6rem; padding: 0.75rem;">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Cliente Registrado (Opcional)</label>
                            <select x-model="newForm.cliente_id" @change="onSelectNewCliente()" class="dp-input-field dp-select-field">
                                <option value="">— Escribir cliente manual —</option>
                                <template x-for="cli in clientes" :key="cli.id">
                                    <option :value="cli.id" x-text="cli.nombre"></option>
                                </template>
                            </select>
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Negocio / Residencia Existente</label>
                            <select x-model="newForm.cliente_ubicacion_id" @change="onSelectNewUbicacion()" :disabled="newClientLocations.length === 0" class="dp-input-field dp-select-field">
                                <option value="">— Seleccionar locación —</option>
                                <template x-for="ub in newClientLocations" :key="ub.id">
                                    <option :value="ub.id" x-text="ub.nombre + ' (' + (ub.tipo === 'residencial' ? 'Residencia' : 'Negocio') + ')'"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Nombre del Cliente / Titular *</label>
                            <input x-model="newForm.cliente_nombre" type="text" placeholder="Ej. Erlinda" class="dp-input-field" />
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Negocio / Residencia (Locación)</label>
                            <input x-model="newForm.ubicacion_nombre" type="text" placeholder="Ej. Don JulioRest, Casa Guanabacoa" class="dp-input-field" />
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.75rem;">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Tipo de Locación</label>
                            <select x-model="newForm.ubicacion_tipo" class="dp-input-field dp-select-field">
                                <option value="negocio">Negocio</option>
                                <option value="residencial">Residencia</option>
                            </select>
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Teléfono de Contacto</label>
                            <input x-model="newForm.cliente_telefono" type="text" placeholder="+53 5284 9102" class="dp-input-field" />
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Número de SIM / Línea</label>
                            <input x-model="newForm.sim_numero" type="text" placeholder="5352849102" class="dp-input-field" />
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1.4fr 0.8fr 1fr; gap: 0.75rem;">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Solución / Equipo Instalado</label>
                            <select x-model="newForm.tipo_solucion" class="dp-input-field dp-select-field">
                                <option value="Router 4G LTE Huawei B310">Router 4G LTE Huawei B310</option>
                                <option value="Router 4G LTE Huawei B311">Router 4G LTE Huawei B311</option>
                                <option value="Router+Modem">Router+Modem</option>
                                <option value="Router4g">Router4g</option>
                                <option value="Router 4G LTE TP-Link MR6400">Router 4G LTE TP-Link MR6400</option>
                                <option value="Enlace Ubiquiti AirMax">Enlace Ubiquiti AirMax</option>
                                <option value="Sistema DVR / NVR CCTV IP">Sistema DVR / NVR CCTV IP</option>
                            </select>
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Moneda</label>
                            <select x-model="newForm.moneda" class="dp-input-field dp-select-field">
                                <option value="CUP">CUP</option>
                                <option value="USD">USD</option>
                            </select>
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Precio Mensualidad</label>
                            <input x-model="newForm.monto_mensual" type="number" step="0.01" min="0" class="dp-input-field" style="font-family: monospace; font-weight: 700; color: #38bdf8;" />
                        </div>
                    </div>

                    <div style="display: grid; gap: 0.75rem;" :style="newForm.periodicidad_pago === 'personalizado' ? 'grid-template-columns: 2fr 1fr;' : 'grid-template-columns: 1fr;'">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Periodicidad de Pago</label>
                            <select x-model="newForm.periodicidad_pago" @change="onNewPeriodicidadChange()" class="dp-input-field dp-select-field">
                                <option value="mensual">Mensual (1 mes)</option>
                                <option value="trimestral">Trimestral (3 meses)</option>
                                <option value="personalizado">Personalizado</option>
                            </select>
                        </div>
                        <div x-show="newForm.periodicidad_pago === 'personalizado'" class="dp-input-group">
                            <label class="dp-input-label">Meses</label>
                            <input x-model="newForm.meses_periodo" type="number" step="1" min="1" max="60" class="dp-input-field" style="font-family: monospace; font-weight: 700;" />
                        </div>
                    </div>

                    <div style="background: rgba(30, 41, 59, 0.4); border: 1px dashed rgba(56, 189, 248, 0.3); border-radius: 0.5rem; padding: 0.55rem 0.85rem; display: flex; justify-content: space-between; align-items: center; font-size: 0.75rem;">
                        <span style="color: #94a3b8;">Total por ciclo (<span x-text="calcNewMeses()"></span> <span x-text="calcNewMeses() === 1 ? 'mes' : 'meses'"></span>):</span>
                        <span style="font-family: monospace; font-size: 0.95rem; font-weight: 800; color: #38bdf8;">
                            $<span x-text="money(calcNewTotal())"></span> <span x-text="newForm.moneda"></span>
                        </span>
                    </div>

                    {{-- SECCIÓN: MESES QUE REALMENTE PAGÓ EL CLIENTE + ESTADO --}}
                    <div style="background: rgba(2, 6, 23, 0.65); border: 1px solid #1e293b; border-radius: 0.65rem; padding: 0.85rem; display: flex; flex-direction: column; gap: 0.65rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                            <div>
                                <span class="dp-input-label" style="color: #34d399; display: block;">Mes(es) Realmente Pagados por el Cliente</span>
                                <span style="font-size: 0.7rem; color: #94a3b8;">Marca únicamente los meses que el cliente ya liquidó (opcional)</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.45rem;">
                                <select x-model="newMesesYear" style="background: #0f172a; border: 1px solid #334155; color: #e2e8f0; border-radius: 0.35rem; font-size: 0.72rem; padding: 0.25rem 0.5rem;">
                                    <option value="2025">2025</option>
                                    <option value="2026">2026</option>
                                    <option value="2027">2027</option>
                                </select>
                                <select x-model="newForm.estado_cobro" style="background: #0f172a; border: 1px solid #334155; color: #e2e8f0; border-radius: 0.35rem; font-size: 0.72rem; padding: 0.25rem 0.5rem;">
                                    <option value="pendiente">Estado: Pendiente</option>
                                    <option value="cobrado">Estado: Ya Pagó (Cobrado)</option>
                                    <option value="vencido">Estado: En Mora / Deuda</option>
                                </select>
                            </div>
                        </div>

                        <div class="dp-months-grid">
                            <template x-for="m in mesesPorAnio(newMesesYear)" :key="'n-' + m.label">
                                <button type="button"
                                        @click="toggleNewMesPagado(m.label)"
                                        :class="{ 'selected': (newForm.meses_pagados || []).includes(m.label) }"
                                        class="dp-month-chip"
                                        x-text="m.short + ' ' + newMesesYear.slice(-2)"></button>
                            </template>
                        </div>

                        <div style="display: flex; gap: 0.45rem; align-items: center;">
                            <input type="text"
                                   x-model="newCustomMes"
                                   @keydown.enter.prevent="addNewCustomMes()"
                                   placeholder="Añadir mes o período personalizado (ej. Julio-Septiembre 2026)"
                                   class="dp-input-field"
                                   style="padding: 0.4rem 0.65rem; font-size: 0.75rem;" />
                            <button type="button" @click="addNewCustomMes()" class="dp-btn-secondary" style="padding: 0.4rem 0.7rem; font-size: 0.72rem;">Añadir</button>
                        </div>

                        <div x-show="(newForm.meses_pagados || []).length > 0" x-cloak style="font-size: 0.73rem; color: #34d399; font-weight: 600;">
                            Meses seleccionados (<span x-text="newForm.meses_pagados.length"></span>):
                            <span style="color: #e2e8f0;" x-text="newForm.meses_pagados.join(', ')"></span>
                        </div>

                        <div x-show="newForm.estado_cobro === 'cobrado'" x-cloak style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.6rem; padding-top: 0.4rem; border-top: 1px dashed #1e293b;">
                            <div class="dp-input-group">
                                <label class="dp-input-label" style="font-size: 0.65rem;">Monto Abonado (Opc.)</label>
                                <input x-model="newForm.monto_pagado_inicial" type="number" step="0.01" min="0" :placeholder="money(Number(newForm.monto_mensual || 0) * Math.max(1, (newForm.meses_pagados || []).length || calcNewMeses()))" class="dp-input-field" style="padding: 0.4rem 0.6rem; font-family: monospace;" />
                            </div>
                            <div class="dp-input-group">
                                <label class="dp-input-label" style="font-size: 0.65rem;">Vía de Pago</label>
                                <select x-model="newForm.metodo_pago_inicial" class="dp-input-field dp-select-field" style="padding: 0.4rem 0.6rem;">
                                    <option value="transferencia">Transferencia</option>
                                    <option value="efectivo">Efectivo</option>
                                </select>
                            </div>
                            <div class="dp-input-group">
                                <label class="dp-input-label" style="font-size: 0.65rem;">Fecha / Ref.</label>
                                <input x-model="newForm.fecha_pago_inicial" type="date" class="dp-input-field" style="padding: 0.4rem 0.6rem;" />
                            </div>
                        </div>

                        <div x-show="newForm.estado_cobro === 'vencido'" x-cloak style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem; padding-top: 0.4rem; border-top: 1px dashed rgba(244,63,94,0.3);">
                            <div class="dp-input-group">
                                <label class="dp-input-label" style="font-size: 0.65rem; color: #fb7185;">Deuda Previa Acumulada</label>
                                <input x-model="newForm.deuda_acumulada" type="number" step="0.01" min="0" class="dp-input-field" style="padding: 0.4rem 0.6rem; font-family: monospace; color: #fb7185;" />
                            </div>
                            <div class="dp-input-group">
                                <label class="dp-input-label" style="font-size: 0.65rem; color: #fb7185;">Meses en Mora</label>
                                <input x-model="newForm.meses_deuda_count" type="number" min="0" class="dp-input-field" style="padding: 0.4rem 0.6rem;" />
                            </div>
                        </div>
                    </div>

                    <div class="dp-input-group">
                        <label class="dp-input-label">Observaciones / Justificación de los Meses Pagados</label>
                        <textarea x-model="newForm.notas" rows="2" placeholder="Justifique los meses pagados o acuerdo comercial (ej. Pagó Octubre y Noviembre adelantados vía Transfermóvil, ref #...)" class="dp-input-field"></textarea>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.6rem; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #1e293b;">
                    <button type="button" @click="modalNuevaOpen = false" class="dp-btn-secondary">
                        Cancelar
                    </button>
                    <button type="button"
                            @click="submitNewSub()"
                            :disabled="busyAction === 'new'"
                            class="dp-btn-primary">
                        <x-heroicon-m-check style="width: 1.1rem; height: 1.1rem; stroke-width: 2.5;" />
                        <span x-text="busyAction === 'new' ? 'Guardando...' : 'Crear Suscripción'"></span>
                    </button>
                </div>
            </div>
        </div>

        {{-- ─── MODAL 5: EDITAR SUSCRIPCIÓN (0ms ALPINE) ─── --}}
        <div x-show="modalEditarOpen"
             x-cloak
             x-on:click.self="modalEditarOpen = false"
             class="dp-modal-overlay">
            <div x-on:click.stop class="dp-modal-card" style="max-width: 650px;">
                <div class="dp-modal-header">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <x-heroicon-o-pencil-square style="width: 1.35rem; height: 1.35rem; color: #38bdf8;" />
                        <div>
                            <h3 class="dp-modal-title">Editar Parámetros de Facturación</h3>
                            <p style="font-size: 0.75rem; color: #94a3b8; margin: 0.2rem 0 0;">
                                Locación, mensualidad, periodicidad, meses pagados y deuda previa
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="modalEditarOpen = false" class="dp-modal-close-btn">
                        <x-heroicon-m-x-mark style="width: 1.25rem; height: 1.25rem;" />
                    </button>
                </div>

                {{-- Tarjeta de Identificación --}}
                <div style="background: rgba(15, 23, 42, 0.8); border: 1px solid #1e293b; border-radius: 0.5rem; padding: 0.75rem 1rem; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
                    <div>
                        <span style="font-size: 0.7rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Cliente / Locación</span>
                        <div style="font-size: 0.95rem; font-weight: 800; color: #ffffff;"
                             x-text="editForm.ubicacion_nombre ? editForm.ubicacion_nombre : editForm.cliente_nombre"></div>
                        <div x-show="editForm.ubicacion_nombre && editForm.ubicacion_nombre.toLowerCase() !== (editForm.cliente_nombre || '').toLowerCase()"
                             style="font-size: 0.72rem; color: #94a3b8;">
                            Titular: <span x-text="editForm.cliente_nombre"></span>
                        </div>
                    </div>
                    <span class="dp-badge dp-badge-sky" style="font-family: monospace;" x-text="editForm.codigo || ('ID #' + editForm.id)"></span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.8rem;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr 0.75fr; gap: 0.75rem;">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Titular / Cliente</label>
                            <input x-model="editForm.cliente_nombre" type="text" class="dp-input-field" />
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Negocio / Residencia</label>
                            <input x-model="editForm.ubicacion_nombre" type="text" placeholder="Ej. Don JulioRest" class="dp-input-field" />
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Tipo</label>
                            <select x-model="editForm.ubicacion_tipo" class="dp-input-field dp-select-field">
                                <option value="negocio">Negocio</option>
                                <option value="residencial">Residencia</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 0.75rem;">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Precio de la Mensualidad (1 mes)</label>
                            <input x-model="editForm.monto_mensual" type="number" step="0.01" min="0" class="dp-input-field" style="font-family: monospace; font-weight: 800; font-size: 0.95rem; color: #34d399;" />
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Moneda</label>
                            <select x-model="editForm.moneda" class="dp-input-field dp-select-field">
                                <option value="CUP">CUP ($)</option>
                                <option value="USD">USD ($)</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: grid; gap: 0.75rem;" :style="editForm.periodicidad_pago === 'personalizado' ? 'grid-template-columns: 2fr 1fr;' : 'grid-template-columns: 1fr;'">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Periodicidad de Pago</label>
                            <select x-model="editForm.periodicidad_pago" @change="onEditPeriodicidadChange()" class="dp-input-field dp-select-field">
                                <option value="mensual">Mensual (1 mes)</option>
                                <option value="trimestral">Trimestral (3 meses)</option>
                                <option value="personalizado">Personalizado</option>
                            </select>
                        </div>
                        <div x-show="editForm.periodicidad_pago === 'personalizado'" class="dp-input-group">
                            <label class="dp-input-label">Cantidad de Meses</label>
                            <input x-model="editForm.meses_periodo" type="number" step="1" min="1" max="60" class="dp-input-field" style="font-family: monospace; font-weight: 700;" />
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 0.75rem;">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Deuda Previa Acumulada</label>
                            <input x-model="editForm.deuda_acumulada" type="number" step="0.01" min="0" class="dp-input-field" style="font-family: monospace; font-weight: 800; font-size: 0.95rem; color: #fb7185;" />
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Meses de Mora</label>
                            <input x-model="editForm.meses_deuda_count" type="number" step="1" min="0" class="dp-input-field" />
                        </div>
                    </div>

                    <div style="background: rgba(30, 41, 59, 0.4); border: 1px dashed rgba(56, 189, 248, 0.3); border-radius: 0.5rem; padding: 0.65rem 0.85rem; display: flex; justify-content: space-between; align-items: center; font-size: 0.75rem;">
                        <div>
                            <div style="color: #94a3b8;">Total Exigible al Cliente:</div>
                            <div style="font-size: 0.7rem; color: #64748b; font-family: monospace;">
                                ($<span x-text="money(editForm.monto_mensual)"></span> × <span x-text="calcEditMeses()"></span>m = $<span x-text="money(calcEditPeriodoTotal())"></span>) + Deuda $<span x-text="money(editForm.deuda_acumulada)"></span>
                            </div>
                        </div>
                        <span style="font-family: monospace; font-size: 1rem; font-weight: 800; color: #38bdf8;">
                            $<span x-text="money(calcEditTotal())"></span> <span x-text="editForm.moneda"></span>
                        </span>
                    </div>

                    {{-- Meses Realmente Pagados en Edición --}}
                    <div style="background: rgba(2, 6, 23, 0.65); border: 1px solid #1e293b; border-radius: 0.6rem; padding: 0.75rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; gap: 0.5rem; flex-wrap: wrap;">
                            <label class="dp-input-label" style="margin: 0; color: #34d399;">Mes(es) Pagados Registrados</label>
                            <div style="display: flex; gap: 0.4rem;">
                                <select x-model="editMesesYear" style="background: #0f172a; border: 1px solid #334155; color: #e2e8f0; border-radius: 0.35rem; font-size: 0.7rem; padding: 0.2rem 0.45rem;">
                                    <option value="2025">2025</option>
                                    <option value="2026">2026</option>
                                    <option value="2027">2027</option>
                                </select>
                                <select x-model="editForm.estado_cobro" style="background: #0f172a; border: 1px solid #334155; color: #e2e8f0; border-radius: 0.35rem; font-size: 0.7rem; padding: 0.2rem 0.45rem;">
                                    <option value="pendiente">Estado: Pendiente</option>
                                    <option value="cobrado">Estado: Cobrado</option>
                                    <option value="vencido">Estado: En Mora</option>
                                </select>
                            </div>
                        </div>
                        <div class="dp-months-grid">
                            <template x-for="m in mesesPorAnio(editMesesYear)" :key="'e-' + m.label">
                                <button type="button"
                                        @click="toggleEditMesPagado(m.label)"
                                        :class="{ 'selected': (editForm.meses_pagados || []).includes(m.label) }"
                                        class="dp-month-chip"
                                        x-text="m.short + ' ' + editMesesYear.slice(-2)"></button>
                            </template>
                        </div>
                        <div style="display: flex; gap: 0.4rem; margin-top: 0.5rem;">
                            <input type="text" x-model="editCustomMes" @keydown.enter.prevent="addEditCustomMes()" placeholder="Agregar período personalizado..." class="dp-input-field" style="padding: 0.35rem 0.6rem; font-size: 0.74rem;" />
                            <button type="button" @click="addEditCustomMes()" class="dp-btn-secondary" style="padding: 0.35rem 0.65rem; font-size: 0.72rem;">Agregar</button>
                        </div>
                        <div x-show="(editForm.meses_pagados || []).length > 0" x-cloak style="font-size: 0.72rem; color: #34d399; font-weight: 600; margin-top: 0.45rem;">
                            Meses seleccionados (<span x-text="(editForm.meses_pagados || []).length"></span>):
                            <span style="color: #e2e8f0;" x-text="(editForm.meses_pagados || []).join(', ')"></span>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Teléfono (WhatsApp / Chatwoot)</label>
                            <input x-model="editForm.cliente_telefono" type="text" placeholder="+53 5284 9102" class="dp-input-field" />
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Número de SIM / Línea</label>
                            <input x-model="editForm.sim_numero" type="text" placeholder="5352849102" class="dp-input-field" />
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 0.75rem;">
                        <div class="dp-input-group">
                            <label class="dp-input-label">Solución Técnica / Router</label>
                            <input x-model="editForm.tipo_solucion" type="text" placeholder="Router 4G LTE Huawei B310" class="dp-input-field" />
                        </div>
                        <div class="dp-input-group">
                            <label class="dp-input-label">Día Límite de Cobro</label>
                            <input x-model="editForm.dia_pago_limite" type="number" min="1" max="31" class="dp-input-field" />
                        </div>
                    </div>

                    <div class="dp-input-group">
                        <label class="dp-input-label">Observaciones Contables / Justificación</label>
                        <textarea x-model="editForm.notas" rows="2" placeholder="Ej. Tarifa acordada en contrato. Justificación de meses pagados..." class="dp-input-field"></textarea>
                    </div>

                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; color: #e2e8f0; font-size: 0.75rem; cursor: pointer; margin-top: 0.25rem;">
                        <input x-model="editForm.activo" type="checkbox" style="width: 1rem; height: 1rem; accent-color: #38bdf8;" />
                        <span>Servicio activo y facturable para este cliente</span>
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.6rem; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #1e293b;">
                    <button type="button" @click="modalEditarOpen = false" class="dp-btn-secondary">
                        Cancelar
                    </button>
                    <button type="button"
                            @click="submitEditSub()"
                            :disabled="busyAction === 'edit'"
                            class="dp-btn-primary">
                        <x-heroicon-m-check style="width: 1.1rem; height: 1.1rem; stroke-width: 2.5;" />
                        <span x-text="busyAction === 'edit' ? 'Guardando...' : 'Guardar Parámetros'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
