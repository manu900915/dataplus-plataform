import React from 'react';
import { BarChart3, Download, Lightbulb, ShieldAlert, CheckCircle2, RefreshCw } from 'lucide-react';
import { Incidencia, IncidentType, Priority } from '../../types';
import { exportIncidenciasCsv, PRIORITY_META, SERVICE_LABELS } from './workflowHelpers';

interface InformeMensualPanelProps {
  incidencias: Incidencia[];
}

export const InformeMensualPanel: React.FC<InformeMensualPanelProps> = ({ incidencias }) => {
  const total = incidencias.length;
  const viaDirecta = incidencias.filter((i) => i.canal_entrada === 'via_directa_dueno').length;
  const formal = total - viaDirecta;
  const pctViaDirecta = total > 0 ? Math.round((viaDirecta / total) * 100) : 0;
  const pctFormal = total > 0 ? 100 - pctViaDirecta : 100;

  const conSla = incidencias.filter((i) => i.fecha_resolucion && i.fecha_limite);
  const enSla = conSla.filter((i) => new Date(i.fecha_resolucion!).getTime() <= new Date(i.fecha_limite!).getTime()).length;
  const tasaSla = conSla.length > 0 ? Math.round((enSla / conSla.length) * 100) : 100;

  const conPrimeraVisita = incidencias.filter((i) => i.resuelta_primera_visita !== undefined);
  const resueltasPrimera = conPrimeraVisita.filter((i) => i.resuelta_primera_visita).length;
  const tasaPrimeraVisita = conPrimeraVisita.length > 0 ? Math.round((resueltasPrimera / conPrimeraVisita.length) * 100) : 100;

  const reincidentes = incidencias.filter((i) => i.es_reincidente).length;
  const kbActualizadas = incidencias.filter((i) => i.actualizo_base_conocimiento).length;
  const lecciones = incidencias.filter((i) => i.postmortem_completado).length;

  const tiempoPromedioHrs = (() => {
    const resueltas = incidencias.filter((i) => i.fecha_resolucion && i.fecha_reporte);
    if (resueltas.length === 0) return '0.0';
    const sumHrs = resueltas.reduce(
      (acc, i) => acc + Math.max(0.1, (new Date(i.fecha_resolucion!).getTime() - new Date(i.fecha_reporte).getTime()) / 3600000),
      0
    );
    return (sumHrs / resueltas.length).toFixed(1);
  })();

  const horasCG = incidencias.reduce((a, i) => a + Number(i.horas_centro_gestion || 0), 0);
  const horasID = incidencias.reduce((a, i) => a + Number(i.horas_soporte_id || 0), 0);
  const horasOps = incidencias.reduce((a, i) => a + Number(i.horas_operaciones || 0), 0);
  const costoTotal = incidencias.reduce(
    (a, i) => a + Number(i.costo_estimado || 0) + Number(i.gasto_transporte || 0) + Number(i.gasto_almuerzo || 0),
    0
  );
  const facturadoTotal = incidencias.reduce((a, i) => a + Number(i.monto_facturado || 0), 0);

  const byService: IncidentType[] = ['CCTV', 'SACI', 'Alarma', 'Control_Acceso', 'Redes', 'Gestion_Remota'];
  const byPriority: Priority[] = ['Critica', 'Alta', 'Media', 'Baja'];

  return (
    <div className="space-y-5">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-slate-800 bg-slate-900/70 p-4">
        <div>
          <h3 className="text-sm font-bold text-white flex items-center gap-2">
            <BarChart3 className="h-4 w-4 text-teal-400" />
            Informe Mensual de Incidencias & Mejora Continua
          </h3>
          <p className="text-[11px] text-slate-400 mt-0.5">
            Volumen por servicio, cumplimiento SLA (P1–P4), proporción vía directa vs. formal, reincidencias, horas y costes por departamento.
          </p>
        </div>
        <button
          type="button"
          onClick={() => exportIncidenciasCsv(incidencias)}
          className="inline-flex items-center gap-1.5 rounded-lg bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold px-3.5 py-2 text-xs cursor-pointer shrink-0"
        >
          <Download className="h-3.5 w-3.5" />
          Exportar CSV / Excel
        </button>
      </div>

      {/* KPI Row */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-4">
          <div className="flex items-center justify-between text-slate-400 text-[11px]">
            <span>Vía Directa vs. Formal</span>
            <ShieldAlert className="h-4 w-4 text-amber-400" />
          </div>
          <div className="mt-2 text-xl font-bold font-mono text-white">
            {pctViaDirecta}% <span className="text-xs text-slate-500 font-normal">/ {pctFormal}%</span>
          </div>
          <div className="mt-2 h-2 rounded-full bg-slate-800 overflow-hidden flex">
            <div className="bg-amber-500 h-full" style={{ width: `${pctViaDirecta}%` }} />
            <div className="bg-teal-500 h-full" style={{ width: `${pctFormal}%` }} />
          </div>
          <div className="text-[10px] text-slate-400 mt-1.5">
            {viaDirecta} vía directa · {formal} canal formal CG
          </div>
        </div>

        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-4">
          <div className="flex items-center justify-between text-slate-400 text-[11px]">
            <span>Cumplimiento SLA</span>
            <CheckCircle2 className="h-4 w-4 text-emerald-400" />
          </div>
          <div className="mt-2 text-xl font-bold font-mono text-emerald-400">{tasaSla}%</div>
          <div className="text-[10px] text-slate-400 mt-2">
            {enSla}/{conSla.length} resueltas dentro de plazo · Media: {tiempoPromedioHrs}h
          </div>
        </div>

        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-4">
          <div className="flex items-center justify-between text-slate-400 text-[11px]">
            <span>1ª Visita / Reincidencias</span>
            <RefreshCw className="h-4 w-4 text-sky-400" />
          </div>
          <div className="mt-2 text-xl font-bold font-mono text-sky-400">
            {tasaPrimeraVisita}% <span className="text-xs text-rose-400 font-normal">· {reincidentes} reinc.</span>
          </div>
          <div className="text-[10px] text-slate-400 mt-2">
            {resueltasPrimera}/{conPrimeraVisita.length} resueltas en la primera visita
          </div>
        </div>

        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-4">
          <div className="flex items-center justify-between text-slate-400 text-[11px]">
            <span>Post-mortem & KB</span>
            <Lightbulb className="h-4 w-4 text-indigo-400" />
          </div>
          <div className="mt-2 text-xl font-bold font-mono text-indigo-300">
            {lecciones} <span className="text-xs text-slate-400 font-normal">· {kbActualizadas} KB</span>
          </div>
          <div className="text-[10px] text-slate-400 mt-2">
            Costes: ${costoTotal.toFixed(2)} · Facturado: ${facturadoTotal.toFixed(2)}
          </div>
        </div>
      </div>

      {/* Breakdown Grids */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {/* By Service */}
        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-4 space-y-2.5">
          <h4 className="text-xs font-bold uppercase tracking-wider text-slate-300">Volumen por Servicio</h4>
          {byService.map((svc) => {
            const count = incidencias.filter((i) => i.tipo === svc).length;
            const pct = total > 0 ? Math.round((count / total) * 100) : 0;
            return (
              <div key={svc} className="space-y-1">
                <div className="flex justify-between text-[11px]">
                  <span className="text-slate-300">{SERVICE_LABELS[svc]}</span>
                  <span className="font-mono text-white font-semibold">{count} ({pct}%)</span>
                </div>
                <div className="h-1.5 rounded-full bg-slate-800 overflow-hidden">
                  <div className="h-full bg-teal-500 rounded-full" style={{ width: `${pct}%` }} />
                </div>
              </div>
            );
          })}
        </div>

        {/* By Priority / SLA */}
        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-4 space-y-2.5">
          <h4 className="text-xs font-bold uppercase tracking-wider text-slate-300">Criticidad P1–P4 y SLA</h4>
          {byPriority.map((p) => {
            const items = incidencias.filter((i) => i.prioridad === p);
            const resolved = items.filter((i) => i.fecha_resolucion && i.fecha_limite);
            const ok = resolved.filter((i) => new Date(i.fecha_resolucion!).getTime() <= new Date(i.fecha_limite!).getTime()).length;
            const meta = PRIORITY_META[p];
            return (
              <div key={p} className="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-950/60 px-3 py-2">
                <div className="flex items-center gap-2">
                  <span className={`rounded border px-1.5 py-0.5 text-[10px] font-bold ${meta.badge}`}>{meta.code}</span>
                  <div>
                    <div className="text-[11px] font-semibold text-white">{meta.label} ({meta.sla})</div>
                    <div className="text-[10px] text-slate-400">{items.length} ticket(s)</div>
                  </div>
                </div>
                <span className="font-mono text-[11px] text-emerald-400">
                  {resolved.length > 0 ? `${Math.round((ok / resolved.length) * 100)}% SLA` : '—'}
                </span>
              </div>
            );
          })}
        </div>

        {/* Hours & Costs by Dept */}
        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-4 space-y-3">
          <h4 className="text-xs font-bold uppercase tracking-wider text-slate-300">Horas y Costes Imputables</h4>
          <div className="space-y-2 text-[11px]">
            <div className="flex justify-between rounded-lg bg-slate-950/60 px-3 py-2 border border-slate-800">
              <span className="text-slate-400">Centro de Gestión</span>
              <span className="font-mono font-bold text-white">{horasCG.toFixed(1)} h</span>
            </div>
            <div className="flex justify-between rounded-lg bg-slate-950/60 px-3 py-2 border border-slate-800">
              <span className="text-slate-400">Soporte I+D</span>
              <span className="font-mono font-bold text-indigo-300">{horasID.toFixed(1)} h</span>
            </div>
            <div className="flex justify-between rounded-lg bg-slate-950/60 px-3 py-2 border border-slate-800">
              <span className="text-slate-400">Operación e Instalaciones</span>
              <span className="font-mono font-bold text-teal-300">{horasOps.toFixed(1)} h</span>
            </div>
            <div className="flex justify-between rounded-lg bg-slate-950/60 px-3 py-2 border border-slate-800">
              <span className="text-slate-400">Costo Total (Mat. + Campo)</span>
              <span className="font-mono font-bold text-amber-300">${costoTotal.toFixed(2)}</span>
            </div>
            <div className="flex justify-between rounded-lg bg-emerald-500/10 px-3 py-2 border border-emerald-500/30">
              <span className="text-emerald-300 font-semibold">Total Facturado</span>
              <span className="font-mono font-bold text-emerald-300">${facturadoTotal.toFixed(2)}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};
