import React, { useMemo, useState } from 'react';
import {
  Download,
  Eye,
  Lock,
  Printer,
  Search,
  ShieldCheck,
} from 'lucide-react';
import {
  Incidencia,
  IncidentStatus,
  IncidentType,
  OrdenTrabajo,
  Priority,
} from '../../types';
import { downloadOtPdf, printOt } from './otPdf';
import { OtPreviewModal } from './OtPreviewModal';
import {
  formatRemaining,
  PRIORITY_META,
  SERVICE_LABELS,
  STATUS_META,
} from './workflowHelpers';

export type KanbanRole = 'supervisor' | 'comercial' | 'admin' | 'lectura';

const ROLE_LABELS: Record<KanbanRole, string> = {
  supervisor: 'Supervisor',
  comercial: 'Comercial',
  admin: 'Administrador',
  lectura: 'Técnico / Solo lectura',
};

const COLUMNS: Array<{
  key: string;
  targetEstado: IncidentStatus;
  title: string;
  subtitle: string;
  accent: string;
  estados: IncidentStatus[];
}> = [
  {
    key: 'Registro_Diferido',
    targetEstado: 'Registro_Diferido',
    title: '0 · Vía Directa',
    subtitle: 'Por formalizar ≤24 h',
    accent: 'border-t-amber-500',
    estados: ['Registro_Diferido'],
  },
  {
    key: 'Pendiente',
    targetEstado: 'Pendiente',
    title: '1 · Triaje CG',
    subtitle: 'Clasificación y SLA',
    accent: 'border-t-slate-400',
    estados: ['Pendiente'],
  },
  {
    key: 'Asignada',
    targetEstado: 'Asignada',
    title: '2 · Distribución / OT',
    subtitle: 'OT emitida al dpto.',
    accent: 'border-t-sky-400',
    estados: ['Asignada'],
  },
  {
    key: 'En_Diagnostico',
    targetEstado: 'En_Diagnostico',
    title: '3 · Diagnóstico I+D',
    subtitle: 'Análisis remoto / logs',
    accent: 'border-t-indigo-400',
    estados: ['En_Diagnostico'],
  },
  {
    key: 'En_Progreso',
    targetEstado: 'En_Progreso',
    title: '4 · Campo / Espera',
    subtitle: 'Intervención o reprog.',
    accent: 'border-t-teal-400',
    estados: ['En_Progreso', 'En_Espera'],
  },
  {
    key: 'Resuelta',
    targetEstado: 'Resuelta',
    title: '5 · VºBº / Cierre',
    subtitle: 'Resuelta / Revisada',
    accent: 'border-t-cyan-400',
    estados: ['Resuelta', 'Revisada_Supervisor'],
  },
  {
    key: 'Cerrada',
    targetEstado: 'Cerrada',
    title: '6 · Cerrada / Cancel.',
    subtitle: 'Finalizadas y KB',
    accent: 'border-t-emerald-500',
    estados: ['Cerrada', 'Cancelada'],
  },
];

interface IncidenciasKanbanBoardProps {
  incidencias: Incidencia[];
  onChangeEstado: (inc: Incidencia, nuevoEstado: IncidentStatus, actorLabel: string) => void;
  onOpenDetail: (inc: Incidencia) => void;
}

export const IncidenciasKanbanBoard: React.FC<IncidenciasKanbanBoardProps> = ({
  incidencias,
  onChangeEstado,
  onOpenDetail,
}) => {
  const [role, setRole] = useState<KanbanRole>('supervisor');
  const [search, setSearch] = useState('');
  const [priorityFilter, setPriorityFilter] = useState<string>('todos');
  const [serviceFilter, setServiceFilter] = useState<string>('todos');
  const [showClosed, setShowClosed] = useState(true);
  const [draggedId, setDraggedId] = useState<string | null>(null);
  const [overCol, setOverCol] = useState<string | null>(null);
  const [previewTarget, setPreviewTarget] = useState<{ inc: Incidencia; ot: OrdenTrabajo } | null>(null);

  const canChangeEstado = role === 'supervisor' || role === 'comercial' || role === 'admin';

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return incidencias.filter((inc) => {
      if (priorityFilter !== 'todos' && inc.prioridad !== priorityFilter) return false;
      if (serviceFilter !== 'todos' && inc.tipo !== serviceFilter) return false;
      if (q) {
        const hay = `${inc.codigo} ${inc.titulo} ${inc.cliente_nombre} ${inc.ubicacion_nombre || ''}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });
  }, [incidencias, search, priorityFilter, serviceFilter]);

  const visibleCols = showClosed ? COLUMNS : COLUMNS.filter((c) => c.key !== 'Cerrada');

  const handleDrop = (targetEstado: IncidentStatus) => {
    if (!canChangeEstado || !draggedId) {
      setDraggedId(null);
      setOverCol(null);
      return;
    }
    const target = incidencias.find((i) => i.id === draggedId);
    setDraggedId(null);
    setOverCol(null);
    if (target && target.estado !== targetEstado) {
      onChangeEstado(target, targetEstado, ROLE_LABELS[role]);
    }
  };

  return (
    <div className="space-y-4">
      {/* Toolbar & Privilege Indicator */}
      <div className="flex flex-col xl:flex-row xl:items-center justify-between gap-3 rounded-xl border border-slate-800 bg-slate-900/70 p-3">
        <div className="flex flex-wrap items-center gap-2">
          <div className="relative">
            <Search className="absolute left-2.5 top-2 h-3.5 w-3.5 text-slate-400" />
            <input
              type="text"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Buscar código, asunto, cliente..."
              className="rounded-lg border border-slate-800 bg-slate-950 pl-8 pr-3 py-1.5 text-xs text-slate-200 placeholder-slate-500 focus:border-teal-500 focus:outline-none w-56"
            />
          </div>
          <select
            value={priorityFilter}
            onChange={(e) => setPriorityFilter(e.target.value)}
            className="rounded-lg border border-slate-800 bg-slate-950 px-2.5 py-1.5 text-xs text-slate-300"
          >
            <option value="todos">Todas las criticidades</option>
            {(['Critica', 'Alta', 'Media', 'Baja'] as Priority[]).map((p) => (
              <option key={p} value={p}>{PRIORITY_META[p].code} · {PRIORITY_META[p].label} ({PRIORITY_META[p].sla})</option>
            ))}
          </select>
          <select
            value={serviceFilter}
            onChange={(e) => setServiceFilter(e.target.value)}
            className="rounded-lg border border-slate-800 bg-slate-950 px-2.5 py-1.5 text-xs text-slate-300"
          >
            <option value="todos">Todos los servicios</option>
            {(Object.keys(SERVICE_LABELS) as IncidentType[]).map((s) => (
              <option key={s} value={s}>{SERVICE_LABELS[s]}</option>
            ))}
          </select>
          <label className="inline-flex items-center gap-1.5 text-[11px] text-slate-300 cursor-pointer ml-1">
            <input
              type="checkbox"
              checked={showClosed}
              onChange={(e) => setShowClosed(e.target.checked)}
              className="accent-teal-500"
            />
            Mostrar cerradas
          </label>
        </div>

        <div className="flex flex-wrap items-center gap-2">
          <div className="flex items-center gap-1.5 text-[11px] text-slate-400">
            <span>Vista como:</span>
            <select
              value={role}
              onChange={(e) => setRole(e.target.value as KanbanRole)}
              className="rounded-lg border border-slate-700 bg-slate-950 px-2 py-1 text-[11px] font-semibold text-slate-200"
            >
              {(Object.keys(ROLE_LABELS) as KanbanRole[]).map((r) => (
                <option key={r} value={r}>{ROLE_LABELS[r]}</option>
              ))}
            </select>
          </div>
          {canChangeEstado ? (
            <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/35 bg-emerald-500/15 px-3 py-1 text-[11px] font-semibold text-emerald-300">
              <ShieldCheck className="h-3.5 w-3.5" />
              Puede cambiar estados
            </span>
          ) : (
            <span className="inline-flex items-center gap-1.5 rounded-full border border-amber-500/35 bg-amber-500/15 px-3 py-1 text-[11px] font-semibold text-amber-300">
              <Lock className="h-3.5 w-3.5" />
              Solo lectura · Supervisor, Comercial o Admin
            </span>
          )}
        </div>
      </div>

      {/* Kanban Columns */}
      <div className="flex gap-3 overflow-x-auto pb-3 items-start">
        {visibleCols.map((col) => {
          const colItems = filtered.filter((inc) => col.estados.includes(inc.estado));
          const isOver = canChangeEstado && overCol === col.key;
          return (
            <div
              key={col.key}
              onDragOver={
                canChangeEstado
                  ? (e) => {
                      e.preventDefault();
                      setOverCol(col.key);
                    }
                  : undefined
              }
              onDragLeave={
                canChangeEstado
                  ? () => {
                      if (overCol === col.key) setOverCol(null);
                    }
                  : undefined
              }
              onDrop={
                canChangeEstado
                  ? (e) => {
                      e.preventDefault();
                      handleDrop(col.targetEstado);
                    }
                  : undefined
              }
              className={`w-[268px] shrink-0 rounded-xl border border-t-[3px] ${col.accent} bg-slate-900/90 flex flex-col max-h-[70vh] transition-all ${
                isOver ? 'border-teal-400 ring-2 ring-teal-500/25' : 'border-slate-800'
              }`}
            >
              <div className="flex items-center justify-between gap-2 border-b border-slate-800/80 px-3 py-2.5">
                <div>
                  <div className="text-xs font-bold text-white">{col.title}</div>
                  <div className="text-[10px] text-slate-400">{col.subtitle}</div>
                </div>
                <span className="rounded-full bg-slate-800 px-2 py-0.5 font-mono text-[11px] font-bold text-slate-200">
                  {colItems.length}
                </span>
              </div>

              <div className="p-2 space-y-2 overflow-y-auto min-h-[120px]">
                {colItems.length === 0 ? (
                  <div className="rounded-lg border border-dashed border-slate-800 py-6 text-center text-[11px] text-slate-500">
                    Sin incidencias
                  </div>
                ) : (
                  colItems.map((inc) => {
                    const pMeta = PRIORITY_META[inc.prioridad];
                    const ultimaOt = (inc.ordenes_trabajo || [])[0];
                    const otAcusada = (inc.ordenes_trabajo || []).find(
                      (o) =>
                        Boolean(o.acuse_recibo_at) ||
                        ['acusada', 'en_ejecucion', 'completada', 'reprogramada'].includes(o.estado_ot)
                    );
                    const slaRem = !inc.fecha_resolucion ? formatRemaining(inc.fecha_limite) : null;
                    return (
                      <div
                        key={inc.id}
                        draggable={canChangeEstado}
                        onDragStart={
                          canChangeEstado
                            ? (e) => {
                                setDraggedId(inc.id);
                                e.dataTransfer.effectAllowed = 'move';
                              }
                            : undefined
                        }
                        onDragEnd={() => {
                          setDraggedId(null);
                          setOverCol(null);
                        }}
                        className={`rounded-lg border border-slate-800 bg-slate-950/90 p-2.5 space-y-1.5 transition-colors hover:border-sky-500/50 ${
                          canChangeEstado ? 'cursor-grab active:cursor-grabbing' : ''
                        }`}
                      >
                        <div className="flex items-center justify-between gap-1.5">
                          <span className="font-mono text-[11px] font-bold text-teal-400">{inc.codigo}</span>
                          <span className={`rounded border px-1.5 py-0.5 text-[9px] font-bold ${pMeta.badge}`}>
                            {pMeta.code} · {pMeta.sla}
                          </span>
                        </div>

                        {inc.canal_entrada === 'via_directa_dueno' && (
                          <span className="inline-block rounded border border-amber-500/40 bg-amber-500/15 px-1.5 py-0.5 text-[9px] font-bold text-amber-300">
                            ⚡ Vía Directa
                          </span>
                        )}

                        {(['En_Espera', 'Revisada_Supervisor', 'Cancelada'] as IncidentStatus[]).includes(inc.estado) && (
                          <span className={`inline-block rounded border px-1.5 py-0.5 text-[9px] font-semibold ${STATUS_META[inc.estado].badge}`}>
                            {STATUS_META[inc.estado].label}
                          </span>
                        )}

                        <div className="text-xs font-semibold text-white leading-snug">{inc.titulo}</div>

                        <div className="text-[10px] text-slate-400 leading-relaxed">
                          <strong className="text-slate-300">{inc.cliente_nombre}</strong>
                          {inc.ubicacion_nombre ? ` · ${inc.ubicacion_nombre}` : ''}
                          <br />
                          {SERVICE_LABELS[inc.tipo]}
                          {inc.tecnico_nombre ? ` · ${inc.tecnico_nombre}` : ''}
                          <br />
                          {inc.ordenes_trabajo?.length || 0} OT · {inc.documentos?.length || 0} doc
                        </div>

                        {slaRem?.overdue && (
                          <div className="text-[10px] font-bold text-rose-400">
                            ⚠ SLA vencido ({slaRem.text})
                          </div>
                        )}

                        <div className="flex flex-wrap items-center gap-1.5 border-t border-slate-800/80 pt-1.5">
                          <button
                            type="button"
                            onClick={() => onOpenDetail(inc)}
                            className="rounded border border-slate-700 bg-slate-800 hover:bg-slate-700 px-2 py-0.5 text-[10px] font-semibold text-slate-200 cursor-pointer"
                          >
                            Gestionar
                          </button>
                          {ultimaOt && (
                            <button
                              type="button"
                              onClick={() => setPreviewTarget({ inc, ot: ultimaOt })}
                              title="Vista previa de la OT (disponible antes del acuse)"
                              className="inline-flex items-center gap-1 rounded border border-sky-500/40 bg-sky-500/10 hover:bg-sky-500/20 px-2 py-0.5 text-[10px] font-semibold text-sky-300 cursor-pointer"
                            >
                              <Eye className="h-3 w-3" />
                              Ver OT
                            </button>
                          )}
                          {otAcusada && (
                            <>
                              <button
                                type="button"
                                onClick={() => downloadOtPdf(inc, otAcusada)}
                                className="inline-flex items-center gap-1 rounded border border-emerald-500/40 bg-emerald-500/15 hover:bg-emerald-500/25 px-2 py-0.5 text-[10px] font-semibold text-emerald-300 cursor-pointer"
                              >
                                <Download className="h-3 w-3" />
                                PDF OT
                              </button>
                              <button
                                type="button"
                                onClick={() => printOt(inc, otAcusada)}
                                className="inline-flex items-center gap-1 rounded border border-slate-700 bg-slate-900 hover:bg-slate-800 px-2 py-0.5 text-[10px] font-semibold text-slate-200 cursor-pointer"
                              >
                                <Printer className="h-3 w-3" />
                                Imprimir
                              </button>
                            </>
                          )}
                        </div>

                        {canChangeEstado && (
                          <select
                            value={inc.estado}
                            onChange={(e) =>
                              onChangeEstado(inc, e.target.value as IncidentStatus, ROLE_LABELS[role])
                            }
                            aria-label={`Cambiar estado de ${inc.codigo}`}
                            className="w-full rounded border border-slate-700 bg-slate-900 px-2 py-1 text-[10px] text-slate-300"
                          >
                            {(Object.keys(STATUS_META) as IncidentStatus[]).map((st) => (
                              <option key={st} value={st}>{STATUS_META[st].label}</option>
                            ))}
                          </select>
                        )}
                      </div>
                    );
                  })
                )}
              </div>
            </div>
          );
        })}
      </div>
      {previewTarget && (
        <OtPreviewModal
          incidencia={previewTarget.inc}
          ot={previewTarget.ot}
          onClose={() => setPreviewTarget(null)}
        />
      )}
    </div>
  );
};
