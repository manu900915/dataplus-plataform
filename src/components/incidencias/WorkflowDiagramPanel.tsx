import React from 'react';
import {
  ArrowRight,
  Bell,
  CheckCircle2,
  ClipboardCheck,
  Cpu,
  FileText,
  Lightbulb,
  RefreshCw,
  Send,
  ShieldAlert,
  Wrench,
} from 'lucide-react';
import { Incidencia } from '../../types';
import { DOC_MATRIX, PRIORITY_META } from './workflowHelpers';

interface WorkflowDiagramPanelProps {
  incidencias: Incidencia[];
  onFilterTramo: (tramo: 0 | 1 | 2 | 3 | 4 | 5 | 6 | 'todos') => void;
  onOpenViaDirecta: () => void;
  onOpenFormal: () => void;
}

export const WorkflowDiagramPanel: React.FC<WorkflowDiagramPanelProps> = ({
  incidencias,
  onFilterTramo,
  onOpenViaDirecta,
  onOpenFormal,
}) => {
  const countBy = (pred: (i: Incidencia) => boolean) => incidencias.filter(pred).length;

  const nodes: Array<{
    tramo: 0 | 1 | 2 | 3 | 4 | 5 | 6;
    title: string;
    subtitle: string;
    count: number;
    icon: React.ComponentType<{ className?: string }>;
    accent: string;
    docs: string;
  }> = [
    {
      tramo: 0,
      title: 'Tramo 0 · Vía Directa',
      subtitle: 'Notificación ≤ 24 h al CG',
      count: countBy((i) => i.estado === 'Registro_Diferido'),
      icon: ShieldAlert,
      accent: 'border-amber-500/50 bg-amber-500/10 text-amber-300',
      docs: 'Aviso rápido + Reenvío CG',
    },
    {
      tramo: 1,
      title: 'Tramo 1 · Triaje CG',
      subtitle: 'Ticket + P1–P4 + Evidencia',
      count: countBy((i) => i.estado === 'Pendiente'),
      icon: Bell,
      accent: 'border-slate-600 bg-slate-800/70 text-slate-200',
      docs: 'Ticket ID · Ficha · Matriz',
    },
    {
      tramo: 2,
      title: 'Tramo 2 · Distribución',
      subtitle: 'OT + Contexto + Acuse',
      count: countBy((i) => i.estado === 'Asignada'),
      icon: Send,
      accent: 'border-sky-500/50 bg-sky-500/10 text-sky-300',
      docs: 'OT · Contexto · Acuse',
    },
    {
      tramo: 3,
      title: 'Tramo 3 · Soporte I+D',
      subtitle: 'Diagnóstico / Logs / OT campo',
      count: countBy((i) => i.estado === 'En_Diagnostico'),
      icon: Cpu,
      accent: 'border-indigo-500/50 bg-indigo-500/10 text-indigo-300',
      docs: 'Informe · Logs · Propuesta',
    },
    {
      tramo: 4,
      title: 'Tramo 4 · Campo',
      subtitle: 'Checklist · Materiales · Fotos',
      count: countBy((i) => i.estado === 'En_Progreso' || i.estado === 'En_Espera'),
      icon: Wrench,
      accent: 'border-teal-500/50 bg-teal-500/10 text-teal-300',
      docs: 'OT firmada · Acta · Fotos',
    },
    {
      tramo: 5,
      title: 'Tramo 5 · Cierre',
      subtitle: 'Informe final · Costes · Firma',
      count: countBy((i) => i.estado === 'Resuelta' || i.estado === 'Revisada_Supervisor'),
      icon: CheckCircle2,
      accent: 'border-cyan-500/50 bg-cyan-500/10 text-cyan-300',
      docs: 'Informe final · Confirmación',
    },
    {
      tramo: 6,
      title: 'Tramo 6 · Post-mortem',
      subtitle: 'Lecciones · KB · Mejora',
      count: countBy((i) => i.estado === 'Cerrada'),
      icon: Lightbulb,
      accent: 'border-emerald-500/50 bg-emerald-500/10 text-emerald-300',
      docs: 'Lección aprendida · KB',
    },
  ];

  return (
    <div className="space-y-5">
      {/* Interactive Flow Diagram */}
      <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-5">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
          <div>
            <h3 className="text-sm font-bold text-white flex items-center gap-2">
              <ClipboardCheck className="h-4 w-4 text-teal-400" />
              Mapa del Flujo de Atención de Incidencias — DataPlus
            </h3>
            <p className="text-[11px] text-slate-400 mt-0.5">
              Haz clic en cualquier tramo para filtrar sus tickets. Regla de oro: el ticket formal siempre lo abre el Centro de Gestión.
            </p>
          </div>
          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={onOpenViaDirecta}
              className="rounded-lg bg-amber-500/15 hover:bg-amber-500/25 border border-amber-500/40 text-amber-300 px-3 py-1.5 text-[11px] font-bold cursor-pointer"
            >
              + Aviso Vía Directa (30s)
            </button>
            <button
              type="button"
              onClick={onOpenFormal}
              className="rounded-lg bg-teal-500/15 hover:bg-teal-500/25 border border-teal-500/40 text-teal-300 px-3 py-1.5 text-[11px] font-bold cursor-pointer"
            >
              + Ticket Formal CG
            </button>
          </div>
        </div>

        {/* Horizontal Pipeline Nodes */}
        <div className="flex flex-wrap xl:flex-nowrap items-stretch gap-2 overflow-x-auto pb-2">
          {nodes.map((n, idx) => {
            const Icon = n.icon;
            return (
              <React.Fragment key={n.tramo}>
                <button
                  type="button"
                  onClick={() => onFilterTramo(n.tramo)}
                  className={`flex-1 min-w-[155px] text-left rounded-xl border p-3 transition-all hover:scale-[1.02] cursor-pointer ${n.accent}`}
                >
                  <div className="flex items-center justify-between gap-2 mb-1.5">
                    <Icon className="h-4 w-4 shrink-0" />
                    <span className="rounded-md bg-slate-950/70 px-2 py-0.5 text-[11px] font-mono font-bold text-white">
                      {n.count}
                    </span>
                  </div>
                  <div className="text-[11px] font-bold text-white leading-tight">{n.title}</div>
                  <div className="text-[10px] opacity-85 mt-0.5">{n.subtitle}</div>
                  <div className="text-[9px] text-slate-300/80 mt-2 pt-1.5 border-t border-white/10 font-medium">
                    {n.docs}
                  </div>
                </button>
                {idx < nodes.length - 1 && (
                  <div className="hidden xl:flex items-center text-slate-600 shrink-0">
                    <ArrowRight className="h-4 w-4" />
                  </div>
                )}
              </React.Fragment>
            );
          })}
        </div>

        {/* Escalation / Reprogramming loop note */}
        <div className="mt-3 flex flex-wrap items-center gap-3 text-[11px] text-slate-400 border-t border-slate-800/80 pt-3">
          <span className="inline-flex items-center gap-1.5 text-orange-300 font-semibold">
            <RefreshCw className="h-3.5 w-3.5" />
            Bucle de Escalamiento / Reprogramación:
          </span>
          <span>
            Si no se resuelve en la primera visita (Tramo 4), se genera <strong>Causa raíz parcial + Nueva OT con plan de acción + Justificación</strong> y vuelve a Campo.
          </span>
        </div>
      </div>

      {/* SLA P1-P4 Reference + Document Matrix */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {/* SLA Matrix */}
        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-4 space-y-2.5">
          <h4 className="text-xs font-bold uppercase tracking-wider text-slate-300">
            Criterios de Criticidad y SLA
          </h4>
          {(['Critica', 'Alta', 'Media', 'Baja'] as const).map((p) => {
            const meta = PRIORITY_META[p];
            return (
              <div key={p} className="rounded-lg border border-slate-800 bg-slate-950/70 p-2.5 flex items-center justify-between gap-2">
                <div>
                  <span className={`inline-block rounded border px-1.5 py-0.5 text-[10px] font-bold ${meta.badge}`}>
                    {meta.code} · {meta.label}
                  </span>
                  <p className="text-[11px] text-slate-400 mt-1">{meta.desc}</p>
                </div>
                <span className="font-mono text-xs font-bold text-white shrink-0">{meta.sla}</span>
              </div>
            );
          })}
        </div>

        {/* Document Matrix */}
        <div className="lg:col-span-2 rounded-xl border border-slate-800 bg-slate-900/70 overflow-hidden">
          <div className="px-4 py-3 border-b border-slate-800 flex items-center gap-2">
            <FileText className="h-4 w-4 text-sky-400" />
            <h4 className="text-xs font-bold uppercase tracking-wider text-slate-200">
              Documentos Requeridos por Tramo
            </h4>
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-[11px]">
              <thead className="bg-slate-950/80 text-slate-400 uppercase text-[10px]">
                <tr>
                  <th className="px-3 py-2">Tramo</th>
                  <th className="px-3 py-2">Responsable</th>
                  <th className="px-3 py-2">Documentos Clave</th>
                  <th className="px-3 py-2 text-center">¿Oblig.?</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800/80 text-slate-300">
                {DOC_MATRIX.map((row) => (
                  <tr key={row.tramo} className="hover:bg-slate-800/30">
                    <td className="px-3 py-2 font-semibold text-white whitespace-nowrap">
                      {row.tramo}. {row.nombre}
                    </td>
                    <td className="px-3 py-2 text-slate-400 whitespace-nowrap">{row.responsable}</td>
                    <td className="px-3 py-2">{row.documentos.join(' · ')}</td>
                    <td className="px-3 py-2 text-center">
                      <span
                        className={`rounded px-1.5 py-0.5 text-[10px] font-semibold ${
                          row.obligatorio === 'Sí'
                            ? 'bg-emerald-500/20 text-emerald-300'
                            : row.obligatorio === 'Si aplica'
                            ? 'bg-sky-500/20 text-sky-300'
                            : 'bg-slate-700 text-slate-300'
                        }`}
                      >
                        {row.obligatorio}
                      </span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  );
};
