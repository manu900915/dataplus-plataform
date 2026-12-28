<x-filament-panels::page>
    <style>
        .dp-ikb-root {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            width: 100%;
        }
        .dp-ikb-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 0.75rem;
            background: rgba(15, 23, 42, 0.75);
            border: 1px solid rgba(148, 163, 184, 0.16);
        }
        .dp-ikb-filters {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }
        .dp-ikb-input,
        .dp-ikb-select {
            background-color: #0b1220;
            color: #e2e8f0;
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 0.5rem;
            padding: 0.42rem 0.7rem;
            font-size: 0.78rem;
            outline: none;
        }
        .dp-ikb-select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            padding-right: 2.1rem;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%2394a3b8' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
            background-position: right 0.55rem center;
            background-repeat: no-repeat;
            background-size: 1.15em 1.15em;
            cursor: pointer;
        }
        .dp-ikb-input:focus,
        .dp-ikb-select:focus {
            border-color: #00e5a3;
        }
        .dp-ikb-role-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
        }
        .dp-ikb-role-ok {
            background: rgba(16, 185, 129, 0.15);
            color: #6ee7b7;
            border: 1px solid rgba(16, 185, 129, 0.35);
        }
        .dp-ikb-role-lock {
            background: rgba(245, 158, 11, 0.14);
            color: #fcd34d;
            border: 1px solid rgba(245, 158, 11, 0.35);
        }
        .dp-ikb-board {
            display: flex;
            gap: 0.85rem;
            overflow-x: auto;
            padding-bottom: 0.75rem;
            align-items: flex-start;
        }
        .dp-ikb-col {
            min-width: 268px;
            max-width: 295px;
            flex: 1 0 268px;
            border-radius: 0.85rem;
            background: #0c1424;
            border: 1px solid rgba(148, 163, 184, 0.15);
            display: flex;
            flex-direction: column;
            max-height: 74vh;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .dp-ikb-col.drag-over {
            border-color: #00e5a3;
            box-shadow: 0 0 0 2px rgba(0, 229, 163, 0.25);
        }
        .dp-ikb-col-head {
            padding: 0.65rem 0.8rem;
            border-bottom: 1px solid rgba(148, 163, 184, 0.12);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            border-top-left-radius: 0.85rem;
            border-top-right-radius: 0.85rem;
        }
        .dp-ikb-col-title {
            font-size: 0.8rem;
            font-weight: 700;
            color: #f8fafc;
        }
        .dp-ikb-col-sub {
            font-size: 0.66rem;
            color: #94a3b8;
            margin-top: 1px;
        }
        .dp-ikb-count {
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 800;
            background: rgba(255, 255, 255, 0.08);
            color: #f8fafc;
        }
        .dp-ikb-col-body {
            padding: 0.6rem;
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
            overflow-y: auto;
            min-height: 110px;
        }
        .dp-ikb-card {
            background: #111c33;
            border: 1px solid rgba(148, 163, 184, 0.18);
            border-radius: 0.7rem;
            padding: 0.68rem;
            display: flex;
            flex-direction: column;
            gap: 0.42rem;
            transition: transform 0.12s ease, border-color 0.12s ease;
        }
        .dp-ikb-card:hover {
            border-color: rgba(56, 189, 248, 0.55);
        }
        .dp-ikb-card[draggable="true"] {
            cursor: grab;
        }
        .dp-ikb-card[draggable="true"]:active {
            cursor: grabbing;
            opacity: 0.75;
        }
        .dp-ikb-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.35rem;
        }
        .dp-ikb-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.74rem;
            font-weight: 800;
            color: #2dd4bf;
        }
        .dp-ikb-badge {
            font-size: 0.62rem;
            font-weight: 700;
            padding: 0.1rem 0.4rem;
            border-radius: 0.35rem;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .dp-ikb-p1 { background: rgba(244, 63, 94, 0.2); color: #fda4af; border: 1px solid rgba(244, 63, 94, 0.4); }
        .dp-ikb-p2 { background: rgba(245, 158, 11, 0.2); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.4); }
        .dp-ikb-p3 { background: rgba(56, 189, 248, 0.18); color: #7dd3fc; border: 1px solid rgba(56, 189, 248, 0.35); }
        .dp-ikb-p4 { background: rgba(148, 163, 184, 0.18); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.3); }
        .dp-ikb-title {
            font-size: 0.8rem;
            font-weight: 600;
            color: #f1f5f9;
            line-height: 1.25;
        }
        .dp-ikb-meta {
            font-size: 0.7rem;
            color: #94a3b8;
            line-height: 1.3;
        }
        .dp-ikb-substatus {
            display: inline-block;
            font-size: 0.62rem;
            font-weight: 700;
            padding: 0.1rem 0.42rem;
            border-radius: 0.35rem;
            background: rgba(99, 102, 241, 0.2);
            color: #c7d2fe;
            border: 1px solid rgba(99, 102, 241, 0.35);
            width: fit-content;
        }
        .dp-ikb-overdue {
            font-size: 0.66rem;
            font-weight: 700;
            color: #fb7185;
        }
        .dp-ikb-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.35rem;
            padding-top: 0.35rem;
            border-top: 1px solid rgba(148, 163, 184, 0.12);
        }
        .dp-ikb-link {
            font-size: 0.68rem;
            font-weight: 600;
            padding: 0.18rem 0.48rem;
            border-radius: 0.35rem;
            border: 1px solid rgba(148, 163, 184, 0.24);
            color: #e2e8f0;
            background: rgba(255, 255, 255, 0.04);
            text-decoration: none;
        }
        .dp-ikb-link:hover {
            background: rgba(56, 189, 248, 0.16);
            border-color: rgba(56, 189, 248, 0.45);
        }
        .dp-ikb-link-pdf {
            color: #6ee7b7;
            border-color: rgba(16, 185, 129, 0.4);
            background: rgba(16, 185, 129, 0.12);
        }
        .dp-ikb-state-select {
            width: 100%;
            margin-top: 0.25rem;
            background-color: #0b1220;
            color: #cbd5e1;
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 0.4rem;
            padding: 0.28rem 1.85rem 0.28rem 0.45rem;
            font-size: 0.69rem;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%2394a3b8' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
            background-position: right 0.4rem center;
            background-repeat: no-repeat;
            background-size: 1.05em 1.05em;
            cursor: pointer;
        }
        .dp-ikb-empty {
            border: 1px dashed rgba(148, 163, 184, 0.22);
            border-radius: 0.6rem;
            padding: 1rem 0.6rem;
            text-align: center;
            font-size: 0.7rem;
            color: #64748b;
        }
    </style>

    @php
        $columns = $this->getColumns();
        $puedeCambiarEstado = $this->puedeCambiarEstado;
        $rolClave = $this->rolClave;
        $estadoOptions = $this->getEstadosOptions();
    @endphp

    <div
        class="dp-ikb-root"
        x-data="{
            draggedId: null,
            overCol: null,
            onDragStart(id, e) {
                this.draggedId = id;
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', String(id));
            },
            onDrop(targetEstado) {
                if (!this.draggedId) return;
                const id = this.draggedId;
                this.draggedId = null;
                this.overCol = null;
                $wire.moverIncidencia(id, targetEstado);
            }
        }"
    >
        {{-- Toolbar --}}
        <div class="dp-ikb-toolbar">
            <div class="dp-ikb-filters">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="busqueda"
                    placeholder="Buscar código, asunto, cliente..."
                    class="dp-ikb-input"
                    style="min-width: 220px;"
                />
                <select wire:model.live="filtroPrioridad" class="dp-ikb-select">
                    <option value="todas">Todas las criticidades</option>
                    <option value="Critica">P1 · Crítica (≤1h)</option>
                    <option value="Alta">P2 · Alta (≤4h)</option>
                    <option value="Media">P3 · Media (≤24h)</option>
                    <option value="Baja">P4 · Baja (≤72h)</option>
                </select>
                <select wire:model.live="filtroServicio" class="dp-ikb-select">
                    <option value="todos">Todos los servicios</option>
                    <option value="CCTV">CCTV</option>
                    <option value="SACI">SACI</option>
                    <option value="Alarma">Alarma</option>
                    <option value="Control_Acceso">Control de Acceso</option>
                    <option value="Redes">Redes</option>
                    <option value="Gestion_Remota">Gestión Remota</option>
                </select>
                <label style="display:inline-flex;align-items:center;gap:0.35rem;font-size:0.74rem;color:#cbd5e1;cursor:pointer;">
                    <input type="checkbox" wire:model.live="mostrarCerradas" />
                    Mostrar cerradas
                </label>
            </div>

            @if($rolClave === 'supervisor')
                <span class="dp-ikb-role-pill dp-ikb-role-ok">
                    ✓ Supervisor · Control total sobre incidencias y documentos
                </span>
            @elseif($rolClave === 'comercial')
                <span class="dp-ikb-role-pill dp-ikb-role-lock">
                    Comercial · Alta, revisión, cierre y descarga al cerrar
                </span>
            @elseif($rolClave === 'tecnico')
                <span class="dp-ikb-role-pill dp-ikb-role-ok">
                    Técnico · Toma incidencias, ejecuta y culmina
                </span>
            @else
                <span class="dp-ikb-role-pill dp-ikb-role-lock">
                    🔒 Solo lectura
                </span>
            @endif
        </div>

        {{-- Kanban Columns --}}
        <div class="dp-ikb-board">
            @foreach($columns as $col)
                <div
                    class="dp-ikb-col"
                    @if($puedeCambiarEstado)
                        :class="{ 'drag-over': overCol === '{{ $col['key'] }}' }"
                        @dragover.prevent="overCol = '{{ $col['key'] }}'"
                        @dragleave="if (overCol === '{{ $col['key'] }}') overCol = null"
                        @drop.prevent="onDrop('{{ $col['target_estado'] }}')"
                    @endif
                >
                    <div class="dp-ikb-col-head" style="border-top: 3px solid {{ $col['color'] }};">
                        <div>
                            <div class="dp-ikb-col-title">{{ $col['title'] }}</div>
                            <div class="dp-ikb-col-sub">{{ $col['subtitle'] }}</div>
                        </div>
                        <span class="dp-ikb-count">{{ $col['items']->count() }}</span>
                    </div>

                    <div class="dp-ikb-col-body">
                        @forelse($col['items'] as $inc)
                            @php
                                $prioClass = match($inc->prioridad) {
                                    'Critica' => 'dp-ikb-p1',
                                    'Alta'    => 'dp-ikb-p2',
                                    'Media'   => 'dp-ikb-p3',
                                    default   => 'dp-ikb-p4',
                                };
                                $prioShort = match($inc->prioridad) {
                                    'Critica' => 'P1 · 1h',
                                    'Alta'    => 'P2 · 4h',
                                    'Media'   => 'P3 · 24h',
                                    default   => 'P4 · 72h',
                                };
                                $ultimaOt = $inc->ordenesTrabajo
                                    ->sortByDesc('id')
                                    ->first();
                                $puedeDescargarOt = $ultimaOt
                                    && \App\Support\IncidenciaAccess::canDescargarOImprimirOt(auth()->user(), $ultimaOt);
                                $puedePedirAsignacion = \App\Support\IncidenciaAccess::canPedirAsignacion(auth()->user(), $inc);
                                $puedeTomar = \App\Support\IncidenciaAccess::canTomar(auth()->user(), $inc);
                                $slaVencido = $inc->fecha_limite
                                    && $inc->fecha_limite->isPast()
                                    && !in_array($inc->estado, ['Pendiente', 'Resuelta', 'Revisada_Supervisor', 'Cerrada', 'Cancelada'], true);
                                $convocadosCount = count($inc->tecnicos_convocados_ids ?? []);
                            @endphp
                            <div
                                class="dp-ikb-card"
                                @if($puedeCambiarEstado)
                                    draggable="true"
                                    @dragstart="onDragStart({{ $inc->id }}, $event)"
                                @endif
                            >
                                <div class="dp-ikb-card-top">
                                    <span class="dp-ikb-code">{{ $inc->codigo }}</span>
                                    <span class="dp-ikb-badge {{ $prioClass }}">{{ $prioShort }}</span>
                                </div>

                                @if($inc->canal_entrada === 'via_directa_dueno')
                                    <span class="dp-ikb-badge dp-ikb-p2" style="width:fit-content;">⚡ Vía Directa</span>
                                @endif

                                @if($inc->escalada_nivel_3)
                                    <span class="dp-ikb-badge dp-ikb-p1" style="width:fit-content;">
                                        Nivel 3: {{ \App\Models\Incidencia::NIVEL_3_LABELS[$inc->nivel_3_departamento] ?? 'Escalada' }}
                                    </span>
                                @elseif($inc->requiere_segunda_intervencion)
                                    <span class="dp-ikb-badge dp-ikb-p2" style="width:fit-content;">2ª Intervención</span>
                                @endif

                                @if(in_array($inc->estado, ['En_Espera', 'Revisada_Supervisor', 'Cancelada'], true))
                                    <span class="dp-ikb-substatus">
                                        {{ \App\Models\Incidencia::ESTADO_LABELS[$inc->estado] ?? $inc->estado }}
                                    </span>
                                @endif

                                <div class="dp-ikb-title">{{ $inc->titulo }}</div>

                                <div class="dp-ikb-meta">
                                    <strong>{{ $inc->cliente?->nombre ?? 'Cliente' }}</strong>
                                    @if($inc->ubicacion?->nombre)
                                        · {{ $inc->ubicacion->nombre }}
                                    @endif
                                    <br>
                                    {{ str_replace('_', ' ', (string) $inc->tipo) }}
                                    @if($inc->tecnico?->name)
                                        · {{ $inc->tecnico->name }}
                                    @endif
                                    @if($convocadosCount > 0)
                                        (+{{ $convocadosCount }})
                                    @endif
                                    <br>
                                    {{ $inc->ordenesTrabajo->count() }} OT · {{ $inc->documentos->count() }} doc
                                </div>

                                @if($slaVencido)
                                    <div class="dp-ikb-overdue">⚠ SLA vencido ({{ $inc->fecha_limite->format('d/m H:i') }})</div>
                                @elseif($inc->estado === 'Registro_Diferido' && $inc->formalizacion_vencida)
                                    <div class="dp-ikb-overdue">⚠ Plazo 24h de formalización vencido</div>
                                @endif

                                <div class="dp-ikb-actions">
                                    <a
                                        href="{{ \App\Filament\Resources\IncidenciaResource::getUrl('edit', ['record' => $inc]) }}"
                                        class="dp-ikb-link"
                                    >
                                        {{ \App\Support\IncidenciaAccess::canEditarDatos(auth()->user(), $inc) ? 'Editar' : 'Revisar' }}
                                    </a>
                                    @if($puedePedirAsignacion)
                                        <button
                                            type="button"
                                            wire:click="pedirAsignacion({{ $inc->id }})"
                                            class="dp-ikb-link"
                                            style="color:#fde68a;border-color:rgba(245,158,11,0.45);background:rgba(245,158,11,0.14);cursor:pointer;"
                                        >
                                            Pedir asignación
                                        </button>
                                    @endif
                                    @if($puedeTomar)
                                        <button
                                            type="button"
                                            wire:click="tomarIncidencia({{ $inc->id }})"
                                            class="dp-ikb-link"
                                            style="color:#bae6fd;border-color:rgba(56,189,248,0.45);background:rgba(56,189,248,0.14);cursor:pointer;"
                                        >
                                            Tomar
                                        </button>
                                    @endif
                                    @if($ultimaOt)
                                        <a
                                            href="{{ route('ordenes-trabajo.preview', $ultimaOt) }}"
                                            target="_blank"
                                            class="dp-ikb-link"
                                            style="color:#7dd3fc;border-color:rgba(56,189,248,0.38);background:rgba(56,189,248,0.1);"
                                        >
                                            Ver OT
                                        </a>
                                    @endif
                                    @if($puedeDescargarOt)
                                        <a
                                            href="{{ route('ordenes-trabajo.pdf', $ultimaOt) }}"
                                            target="_blank"
                                            class="dp-ikb-link dp-ikb-link-pdf"
                                        >
                                            PDF OT
                                        </a>
                                        <a
                                            href="{{ route('ordenes-trabajo.imprimir', $ultimaOt) }}"
                                            target="_blank"
                                            class="dp-ikb-link"
                                        >
                                            Imprimir
                                        </a>
                                    @endif
                                </div>

                                @if($puedeCambiarEstado)
                                    <select
                                        class="dp-ikb-state-select"
                                        aria-label="Cambiar estado de {{ $inc->codigo }}"
                                        wire:change="moverIncidencia({{ $inc->id }}, $event.target.value)"
                                    >
                                        @foreach($estadoOptions as $val => $lbl)
                                            <option value="{{ $val }}" @selected($inc->estado === $val)>
                                                {{ $lbl }}
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                        @empty
                            <div class="dp-ikb-empty">Sin incidencias</div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
