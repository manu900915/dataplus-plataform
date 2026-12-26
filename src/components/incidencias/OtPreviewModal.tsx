import React from 'react';
import { Download, Eye, Lock, Printer, X } from 'lucide-react';
import { Incidencia, OrdenTrabajo } from '../../types';
import { downloadOtPdf, printOt } from './otPdf';
import {
  DEPARTAMENTO_LABELS,
  OT_CHECKLIST_FASES,
  PRIORITY_META,
  SERVICE_LABELS,
} from './workflowHelpers';

const TIPO_OT_LABELS: Record<string, string> = {
  diagnostico: 'Diagnóstico (Soporte I+D)',
  campo: 'Intervención en Campo',
  reprogramacion: 'Reprogramación / Escalamiento',
  retroactiva: 'Retroactiva (Vía Directa)',
};

const ESTADO_OT_LABELS: Record<string, string> = {
  emitida: 'Emitida (Por Acusar)',
  acusada: 'Acusada por Dpto.',
  en_ejecucion: 'En Ejecución',
  completada: 'Completada',
  reprogramada: 'Reprogramada',
  cancelada: 'Cancelada',
};

interface OtPreviewModalProps {
  incidencia: Incidencia;
  ot: OrdenTrabajo;
  onClose: () => void;
}

export const OtPreviewModal: React.FC<OtPreviewModalProps> = ({
  incidencia,
  ot,
  onClose,
}) => {
  const acusada =
    Boolean(ot.acuse_recibo_at) ||
    ['acusada', 'en_ejecucion', 'completada', 'reprogramada'].includes(ot.estado_ot);

  const pMeta = PRIORITY_META[incidencia.prioridad];
  const savedMap = new Map<string, { completado: boolean; notas: string }>();
  (incidencia.checklist_intervencion || []).forEach((item) => {
    const key = (item.paso || '').trim().toLowerCase();
    if (key) {
      savedMap.set(key, { completado: Boolean(item.completado), notas: item.notas || '' });
    }
  });

  const mats = incidencia.materiales_usados || [];
  const totalMatRows = Math.max(14, mats.length);

  return (
    <div
      onClick={onClose}
      className="fixed inset-0 z-[70] flex flex-col bg-slate-950/90 backdrop-blur-sm"
    >
      {/* Top bar */}
      <div
        onClick={(e) => e.stopPropagation()}
        className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 bg-slate-950 px-4 py-2.5"
      >
        <div className="flex flex-wrap items-center gap-2">
          <span className="inline-flex items-center gap-1.5 text-xs font-bold text-white">
            <Eye className="h-4 w-4 text-sky-400" />
            Vista Previa · {ot.numero_ot}
          </span>
          {acusada ? (
            <span className="rounded-md border border-emerald-500/40 bg-emerald-500/15 px-2 py-0.5 text-[11px] font-semibold text-emerald-300">
              ✓ Acusada · Descarga PDF e impresión habilitadas
            </span>
          ) : (
            <span className="inline-flex items-center gap-1 rounded-md border border-amber-500/40 bg-amber-500/15 px-2 py-0.5 text-[11px] font-semibold text-amber-300">
              <Lock className="h-3 w-3" />
              Sin acuse · Solo vista previa (PDF e impresión bloqueados)
            </span>
          )}
        </div>

        <div className="flex items-center gap-2">
          {acusada ? (
            <>
              <button
                type="button"
                onClick={() => downloadOtPdf(incidencia, ot)}
                className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 px-3 py-1.5 text-xs font-bold text-slate-950 cursor-pointer"
              >
                <Download className="h-3.5 w-3.5" />
                Descargar PDF
              </button>
              <button
                type="button"
                onClick={() => printOt(incidencia, ot)}
                className="inline-flex items-center gap-1.5 rounded-lg border border-slate-700 bg-slate-800 hover:bg-slate-700 px-3 py-1.5 text-xs font-bold text-slate-200 cursor-pointer"
              >
                <Printer className="h-3.5 w-3.5" />
                Imprimir
              </button>
            </>
          ) : (
            <>
              <span className="inline-flex items-center gap-1 rounded-lg border border-slate-800 bg-slate-900 px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 cursor-not-allowed">
                <Lock className="h-3 w-3" />
                PDF bloqueado
              </span>
              <span className="inline-flex items-center gap-1 rounded-lg border border-slate-800 bg-slate-900 px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 cursor-not-allowed">
                <Lock className="h-3 w-3" />
                Impresión bloqueada
              </span>
            </>
          )}
          <button
            type="button"
            onClick={onClose}
            className="rounded-lg border border-slate-700 bg-slate-900 hover:bg-slate-800 p-1.5 text-slate-300 cursor-pointer"
          >
            <X className="h-4 w-4" />
          </button>
        </div>
      </div>

      {/* Scrollable 2-Sheet Document Preview */}
      <div
        onClick={(e) => e.stopPropagation()}
        className="flex-1 overflow-y-auto p-4 sm:p-6 space-y-6"
      >
        {/* HOJA 1 */}
        <div className="relative mx-auto max-w-[820px] rounded-md bg-white p-6 sm:p-8 text-slate-900 shadow-2xl overflow-hidden text-[11px]">
          {!acusada && (
            <div className="pointer-events-none select-none absolute inset-0 flex items-center justify-center z-0">
              <span className="-rotate-25 text-4xl sm:text-5xl font-black tracking-widest text-amber-500/15 whitespace-nowrap">
                VISTA PREVIA · SIN ACUSE
              </span>
            </div>
          )}
          <div className="relative z-10 space-y-3">
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b-2 border-sky-500 pb-3">
              <div>
                <h2 className="text-2xl font-extrabold text-sky-600 leading-none">Dataplus</h2>
                <p className="text-[10px] text-slate-500 mt-1">
                  Dataplus S.R.L. · Soluciones Tecnológicas · Atención de Incidencias
                </p>
              </div>
              <div className="border-2 border-slate-900 bg-slate-50 px-3 py-2 text-right">
                <div className="text-[9px] font-bold uppercase tracking-wider text-slate-600">
                  Orden de Trabajo (OT) · Hoja 1 de 2
                </div>
                <div className="font-mono text-base font-extrabold text-slate-900">{ot.numero_ot}</div>
                <div className="text-[9px] text-slate-600">
                  {ESTADO_OT_LABELS[ot.estado_ot] || ot.estado_ot} · Ticket: <strong>{incidencia.codigo}</strong>
                </div>
              </div>
            </div>

            <div>
              <div className="bg-slate-900 px-2 py-1 text-[9.5px] font-bold uppercase tracking-wider text-white">
                1. Datos del Cliente, Sede y Servicio Afectado
              </div>
              <table className="w-full border-collapse text-[10.5px]">
                <tbody>
                  <tr>
                    <td className="border border-slate-300 px-2 py-1.5 w-1/2">
                      <span className="block text-[8px] font-bold uppercase text-slate-500">Cliente</span>
                      <strong>{incidencia.cliente_nombre}</strong>
                    </td>
                    <td className="border border-slate-300 px-2 py-1.5 w-[28%]">
                      <span className="block text-[8px] font-bold uppercase text-slate-500">Sede / Ubicación</span>
                      {incidencia.ubicacion_nombre || 'Sede Principal'}
                    </td>
                    <td className="border border-slate-300 px-2 py-1.5 w-[22%]">
                      <span className="block text-[8px] font-bold uppercase text-slate-500">Criticidad / SLA</span>
                      {pMeta.code} · {pMeta.label} ({pMeta.sla})
                    </td>
                  </tr>
                  <tr>
                    <td colSpan={2} className="border border-slate-300 px-2 py-1.5">
                      <span className="block text-[8px] font-bold uppercase text-slate-500">Dirección</span>
                      {incidencia.direccion_incidencia || 'Por confirmar en sitio'}
                    </td>
                    <td className="border border-slate-300 px-2 py-1.5">
                      <span className="block text-[8px] font-bold uppercase text-slate-500">Ventana Horaria</span>
                      {ot.ventana_horaria || incidencia.ventana_horaria || 'A coordinar'}
                    </td>
                  </tr>
                  <tr>
                    <td className="border border-slate-300 px-2 py-1.5">
                      <span className="block text-[8px] font-bold uppercase text-slate-500">Contacto en Sitio</span>
                      {ot.contacto_sitio || incidencia.contacto_local || 'N/A'}
                    </td>
                    <td className="border border-slate-300 px-2 py-1.5">
                      <span className="block text-[8px] font-bold uppercase text-slate-500">Teléfono en Sitio</span>
                      <span className="font-mono">{ot.telefono_sitio || incidencia.telefono_local || 'N/A'}</span>
                    </td>
                    <td className="border border-slate-300 px-2 py-1.5">
                      <span className="block text-[8px] font-bold uppercase text-slate-500">Servicio</span>
                      {SERVICE_LABELS[incidencia.tipo]}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div>
              <div className="bg-slate-900 px-2 py-1 text-[9.5px] font-bold uppercase tracking-wider text-white">
                2. Asignación y Acuse de Recibo
              </div>
              <table className="w-full border-collapse text-[10.5px]">
                <tbody>
                  <tr>
                    <td className="border border-slate-300 px-2 py-1.5">
                      <span className="block text-[8px] font-bold uppercase text-slate-500">Tipo OT</span>
                      <strong>{TIPO_OT_LABELS[ot.tipo_ot] || ot.tipo_ot}</strong>
                    </td>
                    <td className="border border-slate-300 px-2 py-1.5">
                      <span className="block text-[8px] font-bold uppercase text-slate-500">Departamento</span>
                      {DEPARTAMENTO_LABELS[ot.departamento_destino]}
                    </td>
                    <td className="border border-slate-300 px-2 py-1.5">
                      <span className="block text-[8px] font-bold uppercase text-slate-500">Especialista</span>
                      {ot.especialista_nombre || 'Sin asignar'}
                    </td>
                    <td className="border border-slate-300 px-2 py-1.5">
                      <span className="block text-[8px] font-bold uppercase text-slate-500">Acuse</span>
                      {ot.acuse_recibo_at ? (
                        new Date(ot.acuse_recibo_at).toLocaleString()
                      ) : (
                        <span className="font-bold text-amber-700">Pendiente</span>
                      )}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div>
              <div className="bg-slate-900 px-2 py-1 text-[9.5px] font-bold uppercase tracking-wider text-white">
                3. Alcance Técnico
              </div>
              <div className="border border-t-0 border-slate-300 bg-slate-50 p-2 text-[10.5px]">
                <div><strong>{incidencia.titulo}</strong> — {ot.alcance}</div>
                {ot.contexto_equipo && (
                  <div className="mt-1 border-t border-dashed border-slate-300 pt-1 text-slate-700">
                    {ot.contexto_equipo}
                  </div>
                )}
              </div>
            </div>

            <div>
              <div className="bg-slate-900 px-2 py-1 text-[9.5px] font-bold uppercase tracking-wider text-white">
                4. Checklist de Intervención
              </div>
              <table className="w-full border-collapse text-[10px]">
                <thead>
                  <tr className="bg-slate-200 text-[9px] uppercase">
                    <th className="border border-slate-400 px-2 py-1 text-center w-12">OK</th>
                    <th className="border border-slate-400 px-2 py-1 text-left w-[55%]">Punto de Verificación</th>
                    <th className="border border-slate-400 px-2 py-1 text-left">Observaciones</th>
                  </tr>
                </thead>
                <tbody>
                  {OT_CHECKLIST_FASES.map((grupo) => (
                    <React.Fragment key={grupo.fase}>
                      <tr className="bg-sky-100 text-sky-900 font-bold uppercase text-[9.5px]">
                        <td colSpan={3} className="border border-slate-400 px-2 py-1">{grupo.fase}</td>
                      </tr>
                      {grupo.pasos.map((paso) => {
                        const match = savedMap.get(paso.trim().toLowerCase());
                        return (
                          <tr key={paso}>
                            <td className="border border-slate-300 px-2 py-1 text-center font-bold">
                              {match?.completado ? '☑' : '☐'}
                            </td>
                            <td className="border border-slate-300 px-2 py-1">{paso}</td>
                            <td className="border border-slate-300 px-2 py-1 text-slate-600">
                              {match?.notas || ''}
                            </td>
                          </tr>
                        );
                      })}
                    </React.Fragment>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        </div>

        {/* HOJA 2 */}
        <div className="relative mx-auto max-w-[820px] rounded-md bg-white p-6 sm:p-8 text-slate-900 shadow-2xl overflow-hidden text-[11px]">
          {!acusada && (
            <div className="pointer-events-none select-none absolute inset-0 flex items-center justify-center z-0">
              <span className="-rotate-25 text-4xl sm:text-5xl font-black tracking-widest text-amber-500/15 whitespace-nowrap">
                VISTA PREVIA · SIN ACUSE
              </span>
            </div>
          )}
          <div className="relative z-10 space-y-3">
            <div className="flex items-center justify-between border-b-2 border-sky-500 pb-2 text-[11px]">
              <div>
                <strong className="text-sky-600">Dataplus S.R.L.</strong> · OT: <strong className="font-mono">{ot.numero_ot}</strong> · Ticket: <strong className="font-mono">{incidencia.codigo}</strong> · Cliente: <strong>{incidencia.cliente_nombre}</strong>
              </div>
              <span className="text-[9px] font-bold uppercase text-slate-500">Hoja 2 de 2</span>
            </div>

            <div>
              <div className="bg-slate-900 px-2 py-1 text-[9.5px] font-bold uppercase tracking-wider text-white">
                5. Registro de Materiales y Repuestos Utilizados
              </div>
              <table className="w-full border-collapse text-[10px]">
                <thead>
                  <tr className="bg-slate-200 text-[9px] uppercase">
                    <th className="border border-slate-400 px-2 py-1 text-center w-10">#</th>
                    <th className="border border-slate-400 px-2 py-1 text-left w-[44%]">Descripción / Material / Repuesto</th>
                    <th className="border border-slate-400 px-2 py-1 text-left w-[24%]">Serial / Código</th>
                    <th className="border border-slate-400 px-2 py-1 text-center w-[11%]">Cant.</th>
                    <th className="border border-slate-400 px-2 py-1 text-right w-[15%]">Costo Unit.</th>
                  </tr>
                </thead>
                <tbody>
                  {Array.from({ length: totalMatRows }, (_, idx) => {
                    const m = mats[idx];
                    return (
                      <tr key={idx} className="h-6">
                        <td className="border border-slate-300 px-2 py-1 text-center font-mono text-slate-500">{idx + 1}</td>
                        <td className="border border-slate-300 px-2 py-1">{m ? m.nombre : ''}</td>
                        <td className="border border-slate-300 px-2 py-1 font-mono">{m ? (m.serial || '—') : ''}</td>
                        <td className="border border-slate-300 px-2 py-1 text-center font-mono">{m ? m.cantidad : ''}</td>
                        <td className="border border-slate-300 px-2 py-1 text-right font-mono">
                          {m && m.costo_unitario != null ? Number(m.costo_unitario).toFixed(2) : ''}
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            <div>
              <div className="bg-slate-900 px-2 py-1 text-[9.5px] font-bold uppercase tracking-wider text-white">
                6. Resultado de la Visita
              </div>
              <div className="border border-t-0 border-slate-300 bg-slate-50 px-2.5 py-2 text-[10.5px]">
                <strong>¿Resuelto en primera visita?</strong> &nbsp;&nbsp; ☐ SÍ &nbsp;&nbsp; ☐ NO (Requiere reprogramación / escalamiento)
              </div>
            </div>

            <div>
              <div className="bg-slate-900 px-2 py-1 text-[9.5px] font-bold uppercase tracking-wider text-white">
                7. Nota del Responsable Técnico
              </div>
              <div className="border border-t-0 border-slate-300 px-3 pb-3 pt-1">
                {Array.from({ length: 6 }, (_, i) => (
                  <div key={i} className="h-5 border-b border-dotted border-slate-400" />
                ))}
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
              <div className="border border-slate-300 p-3">
                <span className="block text-[8px] font-bold uppercase text-slate-500">Por Dataplus S.R.L. (Técnico / Especialista)</span>
                <div className="text-[10.5px] mt-0.5">Nombre: <strong>{ot.especialista_nombre || '______________________'}</strong></div>
                <div className="mt-9 border-t border-slate-700 pt-1 text-center text-[9px] text-slate-600">Firma y Fecha</div>
              </div>
              <div className="border border-slate-300 p-3">
                <span className="block text-[8px] font-bold uppercase text-slate-500">Conformidad Cliente / Responsable en Sitio</span>
                <div className="text-[10.5px] mt-0.5">Nombre: <strong>{ot.firma_cliente_nombre || '______________________'}</strong></div>
                <div className="mt-9 border-t border-slate-700 pt-1 text-center text-[9px] text-slate-600">
                  {ot.firmada_cliente ? '✓ OT marcada como firmada' : 'Firma, Cargo y Fecha'}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};
