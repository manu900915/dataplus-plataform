import React, { useState } from 'react';
import {
  AlertTriangle,
  Check,
  CheckCircle2,
  ClipboardCheck,
  Cpu,
  Download,
  Eye,
  FileText,
  Lightbulb,
  Plus,
  Printer,
  RefreshCw,
  Send,
  ShieldAlert,
  Trash2,
  Upload,
  Wrench,
  X,
} from 'lucide-react';
import { downloadOtPdf, printOt } from './otPdf';
import { OtPreviewModal } from './OtPreviewModal';
import {
  DepartamentoIncidencia,
  Incidencia,
  IncidenciaDocumento,
  IncidentType,
  MaterialUsado,
  OrdenTrabajo,
  Priority,
} from '../../types';
import {
  DEPARTAMENTO_LABELS,
  DOC_TYPE_LABELS,
  formatRemaining,
  getDefaultChecklist,
  PRIORITY_META,
  SERVICE_LABELS,
  SLA_HOURS,
  STATUS_META,
} from './workflowHelpers';

interface IncidenciaDetailModalProps {
  incidencia: Incidencia;
  onClose: () => void;
  onUpdate: (updated: Incidencia) => void;
}

type StepTab = 't0' | 't1' | 't2' | 't3' | 't4' | 't5' | 't6' | 'docs';

export const IncidenciaDetailModal: React.FC<IncidenciaDetailModalProps> = ({
  incidencia,
  onClose,
  onUpdate,
}) => {
  const [draft, setDraft] = useState<Incidencia>(() => ({
    ...incidencia,
    checklist_intervencion:
      incidencia.checklist_intervencion && incidencia.checklist_intervencion.length > 0
        ? incidencia.checklist_intervencion
        : getDefaultChecklist(incidencia.tipo),
    materiales_usados: incidencia.materiales_usados || [],
    fotos_antes: incidencia.fotos_antes || [],
    fotos_despues: incidencia.fotos_despues || [],
    ordenes_trabajo: incidencia.ordenes_trabajo || [],
    documentos: incidencia.documentos || [],
  }));

  const [tab, setTab] = useState<StepTab>(() => {
    const tr = STATUS_META[incidencia.estado]?.tramo ?? 1;
    return `t${tr}` as StepTab;
  });

  // New OT form
  const [otDepto, setOtDepto] = useState<'Soporte_ID' | 'Operacion_Instalaciones'>(
    draft.requiere_diagnostico_previo ? 'Soporte_ID' : 'Operacion_Instalaciones'
  );
  const [otEspecialista, setOtEspecialista] = useState(draft.tecnico_nombre || '');
  const [otAlcance, setOtAlcance] = useState('');
  const [otContexto, setOtContexto] = useState('');

  // New Material form
  const [matNombre, setMatNombre] = useState('');
  const [matSerial, setMatSerial] = useState('');
  const [matCant, setMatCant] = useState(1);
  const [matCosto, setMatCosto] = useState(0);

  // Escalation / Reprogramming form
  const [showReprog, setShowReprog] = useState(false);
  const [reprogCausa, setReprogCausa] = useState('');
  const [reprogPlan, setReprogPlan] = useState('');
  const [reprogMotivo, setReprogMotivo] = useState('');

  // New manual doc
  const [docTramo, setDocTramo] = useState(1);
  const [docTipo, setDocTipo] = useState('evidencia');
  const [docTitulo, setDocTitulo] = useState('');
  const [docResumen, setDocResumen] = useState('');

  // Custom checklist step
  const [newPaso, setNewPaso] = useState('');

  // Read-only OT preview modal
  const [previewOt, setPreviewOt] = useState<OrdenTrabajo | null>(null);

  const addDoc = (
    current: Incidencia,
    tramo: number,
    tipo_documento: string,
    titulo: string,
    resumen?: string,
    obligatorio = false,
    archivo_nombre?: string,
    archivo_url?: string
  ): IncidenciaDocumento[] => [
    ...(current.documentos || []),
    {
      id: `doc-${Date.now()}-${Math.floor(Math.random() * 1000)}`,
      tramo,
      tipo_documento,
      titulo,
      resumen,
      archivo_nombre,
      archivo_url,
      obligatorio,
      creado_por: 'Centro de Gestión',
      created_at: new Date().toISOString(),
    },
  ];

  const commit = (updated: Incidencia) => {
    setDraft(updated);
    onUpdate(updated);
  };

  const makeOtNumber = (list: OrdenTrabajo[]) =>
    `OT-${new Date().getFullYear()}-${String(list.length + 1).padStart(4, '0')}`;

  const handleFormalizarCG = () => {
    const slaH = SLA_HOURS[draft.prioridad] ?? 24;
    const nowIso = new Date().toISOString();
    const updated: Incidencia = {
      ...draft,
      estado: 'Pendiente',
      formalizado_en_cg_at: nowIso,
      formalizado_por: 'Centro de Gestión',
      fecha_limite: new Date(Date.now() + slaH * 3600000).toISOString(),
      documentos: addDoc(
        draft,
        1,
        'ticket',
        `Ticket formal ${draft.codigo} (desde vía directa)`,
        `Formalizado en Centro de Gestión · SLA ${PRIORITY_META[draft.prioridad].code} (${PRIORITY_META[draft.prioridad].sla}).`,
        true
      ),
    };
    commit(updated);
    setTab('t1');
  };

  const handleEmitirOT = () => {
    if (!otAlcance.trim()) return;
    const list = draft.ordenes_trabajo || [];
    const ot: OrdenTrabajo = {
      id: `ot-${Date.now()}`,
      numero_ot: makeOtNumber(list),
      tipo_ot: draft.es_retroactiva ? 'retroactiva' : otDepto === 'Soporte_ID' ? 'diagnostico' : 'campo',
      departamento_destino: otDepto,
      especialista_nombre: otEspecialista || draft.tecnico_nombre || 'Sin asignar',
      alcance: otAlcance.trim(),
      sla_objetivo_at: draft.fecha_limite,
      ventana_horaria: draft.ventana_horaria,
      contacto_sitio: draft.contacto_local,
      telefono_sitio: draft.telefono_local,
      contexto_equipo: otContexto.trim() || undefined,
      estado_ot: 'emitida',
      firmada_cliente: false,
      es_retroactiva: Boolean(draft.es_retroactiva),
      created_at: new Date().toISOString(),
    };
    const updated: Incidencia = {
      ...draft,
      departamento_asignado: otDepto,
      tecnico_nombre: ot.especialista_nombre,
      estado: otDepto === 'Soporte_ID' ? 'En_Diagnostico' : 'Asignada',
      fecha_asignacion: new Date().toISOString(),
      ordenes_trabajo: [ot, ...list],
      documentos: addDoc(
        draft,
        2,
        'ot',
        `Orden de Trabajo ${ot.numero_ot}`,
        `Destino: ${DEPARTAMENTO_LABELS[otDepto]} · Alcance: ${ot.alcance}`,
        true
      ),
    };
    commit(updated);
    setOtAlcance('');
    setOtContexto('');
  };

  const handleAcuseOt = (otId: string) => {
    const target = (draft.ordenes_trabajo || []).find((o) => o.id === otId);
    if (!target) return;
    const nextOts = (draft.ordenes_trabajo || []).map((o) =>
      o.id === otId
        ? {
            ...o,
            estado_ot: 'acusada' as const,
            acuse_recibo_at: new Date().toISOString(),
            acuse_recibo_por: o.especialista_nombre || 'Responsable Dpto.',
          }
        : o
    );
    commit({
      ...draft,
      ordenes_trabajo: nextOts,
      documentos: addDoc(
        draft,
        2,
        'acuse_recibo',
        `Acuse de recibo ${target.numero_ot}`,
        `Recibida por ${target.especialista_nombre || 'Responsable Dpto.'}`,
        true
      ),
    });
  };

  const handleSaveDiagnostico = (derivarCampo: boolean) => {
    const list = draft.ordenes_trabajo || [];
    let nextOts = list;
    let nextDocs = addDoc(
      draft,
      3,
      'informe_diagnostico',
      'Informe de Diagnóstico (Soporte I+D)',
      `${draft.diagnostico || 'Diagnóstico registrado'} · Propuesta: ${draft.propuesta_solucion || 'N/A'}`,
      true
    );

    if (derivarCampo) {
      const ot: OrdenTrabajo = {
        id: `ot-${Date.now()}`,
        numero_ot: makeOtNumber(list),
        tipo_ot: 'campo',
        departamento_destino: 'Operacion_Instalaciones',
        especialista_nombre: draft.tecnico_nombre || 'Brigada Campo',
        alcance: `Derivada desde I+D: ${draft.propuesta_solucion || draft.diagnostico || draft.titulo}`,
        sla_objetivo_at: draft.fecha_limite,
        ventana_horaria: draft.ventana_horaria,
        contacto_sitio: draft.contacto_local,
        telefono_sitio: draft.telefono_local,
        estado_ot: 'emitida',
        firmada_cliente: false,
        created_at: new Date().toISOString(),
      };
      nextOts = [ot, ...list];
      nextDocs = [
        ...nextDocs,
        {
          id: `doc-${Date.now()}-ot`,
          tramo: 3,
          tipo_documento: 'ot',
          titulo: `OT derivada a campo ${ot.numero_ot}`,
          resumen: ot.alcance,
          obligatorio: true,
          creado_por: 'Soporte I+D',
          created_at: new Date().toISOString(),
        },
      ];
    }

    commit({
      ...draft,
      diagnostico_fecha: new Date().toISOString(),
      diagnostico_por: 'Soporte I+D',
      requiere_visita_campo: derivarCampo,
      departamento_asignado: derivarCampo ? 'Operacion_Instalaciones' : draft.departamento_asignado,
      estado: derivarCampo ? 'En_Progreso' : 'Resuelta',
      fecha_resolucion: derivarCampo ? draft.fecha_resolucion : new Date().toISOString(),
      ordenes_trabajo: nextOts,
      documentos: nextDocs,
    });

    setTab(derivarCampo ? 't4' : 't5');
  };

  const handleAddMaterial = () => {
    if (!matNombre.trim()) return;
    const item: MaterialUsado = {
      nombre: matNombre.trim(),
      serial: matSerial.trim() || undefined,
      cantidad: Math.max(1, Number(matCant) || 1),
      costo_unitario: Math.max(0, Number(matCosto) || 0),
    };
    const nextMats = [...(draft.materiales_usados || []), item];
    const totalMatCost = nextMats.reduce((a, m) => a + m.cantidad * m.costo_unitario, 0);
    setDraft({
      ...draft,
      materiales_usados: nextMats,
      requiere_repuestos: true,
      costo_estimado: Number(totalMatCost.toFixed(2)),
    });
    setMatNombre('');
    setMatSerial('');
    setMatCant(1);
    setMatCosto(0);
  };

  const handlePhotoUpload = (kind: 'antes' | 'despues', files: FileList | null) => {
    if (!files || files.length === 0) return;
    Array.from(files).forEach((file) => {
      const reader = new FileReader();
      reader.onload = () => {
        const url = String(reader.result || '');
        if (!url) return;
        setDraft((prev) => ({
          ...prev,
          [kind === 'antes' ? 'fotos_antes' : 'fotos_despues']: [
            ...((kind === 'antes' ? prev.fotos_antes : prev.fotos_despues) || []),
            url,
          ],
        }));
      };
      reader.readAsDataURL(file);
    });
  };

  const handleReprogramar = () => {
    if (!reprogCausa.trim() || !reprogPlan.trim() || !reprogMotivo.trim()) return;
    const list = draft.ordenes_trabajo || [];
    const ot: OrdenTrabajo = {
      id: `ot-${Date.now()}`,
      numero_ot: makeOtNumber(list),
      tipo_ot: 'reprogramacion',
      departamento_destino: 'Operacion_Instalaciones',
      especialista_nombre: draft.tecnico_nombre || 'Brigada Campo',
      alcance: reprogPlan.trim(),
      causa_raiz_parcial: reprogCausa.trim(),
      plan_accion: reprogPlan.trim(),
      motivo_reprogramacion: reprogMotivo.trim(),
      resuelta_primera_visita: false,
      estado_ot: 'emitida',
      firmada_cliente: false,
      created_at: new Date().toISOString(),
    };
    commit({
      ...draft,
      estado: 'En_Espera',
      resuelta_primera_visita: false,
      visitas_count: (draft.visitas_count || 1) + 1,
      ordenes_trabajo: [ot, ...list],
      documentos: addDoc(
        draft,
        4,
        'causa_raiz_parcial',
        `Escalamiento / Reprogramación (${ot.numero_ot})`,
        `Causa parcial: ${ot.causa_raiz_parcial} · Plan: ${ot.plan_accion} · Justif.: ${ot.motivo_reprogramacion}`,
        true
      ),
    });
    setShowReprog(false);
    setReprogCausa('');
    setReprogPlan('');
    setReprogMotivo('');
  };

  const handleCulminarCampo = () => {
    commit({
      ...draft,
      estado: 'Resuelta',
      fecha_resolucion: draft.fecha_resolucion || new Date().toISOString(),
      resuelta_primera_visita: draft.resuelta_primera_visita ?? (draft.visitas_count || 1) <= 1,
      cumplio_sla: draft.fecha_limite
        ? Date.now() <= new Date(draft.fecha_limite).getTime()
        : true,
      documentos: addDoc(
        draft,
        4,
        'acta_conformidad',
        'Checklist + Acta de Conformidad en Campo',
        `Estado acta: ${draft.acta_conformidad_estado || 'conforme'} · Materiales: ${(draft.materiales_usados || []).length}`,
        true
      ),
    });
    setTab('t5');
  };

  const handleCerrarDefinitivo = () => {
    const resolvedAt = draft.fecha_resolucion || new Date().toISOString();
    const cumplio = draft.fecha_limite
      ? new Date(resolvedAt).getTime() <= new Date(draft.fecha_limite).getTime()
      : true;
    commit({
      ...draft,
      estado: 'Cerrada',
      fecha_resolucion: resolvedAt,
      fecha_cierre: new Date().toISOString(),
      confirmacion_cliente_fecha: new Date().toISOString(),
      conformidad_cliente: draft.conformidad_cliente ?? true,
      cumplio_sla: cumplio,
      cerrado_por: 'Centro de Gestión',
      documentos: addDoc(
        draft,
        5,
        'informe_final',
        'Informe Final de Resolución y Cierre',
        `Causa raíz: ${draft.causa_raiz_definitiva || 'N/A'} · Solución: ${draft.solucion || 'N/A'} · SLA: ${cumplio ? 'Cumplido' : 'Excedido'}`,
        true
      ),
    });
    setTab('t6');
  };

  const handleSavePostmortem = () => {
    let nextDocs = addDoc(
      draft,
      6,
      'leccion_aprendida',
      'Ficha de Lección Aprendida',
      draft.leccion_aprendida || 'Post-mortem registrado.',
      false
    );
    if (draft.actualizo_base_conocimiento && draft.kb_titulo) {
      nextDocs = [
        ...nextDocs,
        {
          id: `doc-${Date.now()}-kb`,
          tramo: 6,
          tipo_documento: 'kb_articulo',
          titulo: `KB: ${draft.kb_titulo}`,
          resumen: draft.kb_procedimiento,
          obligatorio: false,
          creado_por: 'Soporte I+D + CG',
          created_at: new Date().toISOString(),
        },
      ];
    }
    commit({
      ...draft,
      postmortem_completado: true,
      postmortem_fecha: new Date().toISOString(),
      postmortem_responsable: 'Soporte I+D + CG',
      documentos: nextDocs,
    });
  };

  const handleAddManualDoc = () => {
    if (!docTitulo.trim()) return;
    commit({
      ...draft,
      documentos: addDoc(draft, docTramo, docTipo, docTitulo.trim(), docResumen.trim() || undefined, false),
    });
    setDocTitulo('');
    setDocResumen('');
  };

  const formalizInfo =
    draft.canal_entrada === 'via_directa_dueno' && !draft.formalizado_en_cg_at
      ? formatRemaining(draft.limite_formalizacion_at)
      : null;

  const slaInfo = !draft.fecha_resolucion ? formatRemaining(draft.fecha_limite) : null;

  const steps: Array<{ id: StepTab; label: string; short: string; icon: React.ComponentType<{ className?: string }> }> = [
    { id: 't0', label: '0. Entrada', short: 'T0', icon: ShieldAlert },
    { id: 't1', label: '1. Triaje CG', short: 'T1', icon: ClipboardCheck },
    { id: 't2', label: `2. OTs (${draft.ordenes_trabajo?.length || 0})`, short: 'T2', icon: Send },
    { id: 't3', label: '3. I+D', short: 'T3', icon: Cpu },
    { id: 't4', label: '4. Campo', short: 'T4', icon: Wrench },
    { id: 't5', label: '5. Cierre', short: 'T5', icon: CheckCircle2 },
    { id: 't6', label: '6. Post-mortem', short: 'T6', icon: Lightbulb },
    { id: 'docs', label: `Docs (${draft.documentos?.length || 0})`, short: 'Docs', icon: FileText },
  ];

  const totalCosto =
    Number(draft.costo_estimado || 0) + Number(draft.gasto_transporte || 0) + Number(draft.gasto_almuerzo || 0);

  return (
    <div
      onClick={onClose}
      className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/85 p-3 sm:p-4 backdrop-blur-sm"
    >
      <div
        onClick={(e) => e.stopPropagation()}
        className="w-full max-w-5xl max-h-[92vh] flex flex-col rounded-2xl border border-slate-800 bg-slate-900 shadow-2xl overflow-hidden"
      >
        {/* Modal Header */}
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 bg-slate-950/80 px-5 py-3.5">
          <div className="min-w-0">
            <div className="flex flex-wrap items-center gap-2">
              <span className="font-mono text-sm font-bold text-teal-400">{draft.codigo}</span>
              <span className={`rounded border px-1.5 py-0.5 text-[10px] font-bold ${PRIORITY_META[draft.prioridad].badge}`}>
                {PRIORITY_META[draft.prioridad].code} · {PRIORITY_META[draft.prioridad].sla}
              </span>
              <span className={`rounded border px-2 py-0.5 text-[10px] font-semibold ${STATUS_META[draft.estado].badge}`}>
                {STATUS_META[draft.estado].label}
              </span>
              {draft.canal_entrada === 'via_directa_dueno' && (
                <span className="rounded border border-amber-500/40 bg-amber-500/15 px-1.5 py-0.5 text-[10px] font-bold text-amber-300">
                  ⚡ Vía Directa Dueño
                </span>
              )}
              {draft.es_reincidente && (
                <span className="rounded border border-rose-500/40 bg-rose-500/15 px-1.5 py-0.5 text-[10px] font-bold text-rose-300">
                  Reincidente
                </span>
              )}
            </div>
            <h3 className="text-sm font-bold text-white truncate mt-1">
              {draft.titulo} — <span className="text-slate-400 font-medium">{draft.cliente_nombre}</span>
            </h3>
          </div>
          <div className="flex items-center gap-2">
            {slaInfo && (
              <span
                className={`rounded-lg border px-2 py-1 text-[10px] font-mono font-bold ${
                  slaInfo.overdue
                    ? 'border-rose-500/40 bg-rose-500/15 text-rose-300'
                    : 'border-sky-500/30 bg-sky-500/10 text-sky-300'
                }`}
              >
                SLA: {slaInfo.text}
              </span>
            )}
            <button
              type="button"
              onClick={onClose}
              className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white cursor-pointer"
            >
              <X className="h-5 w-5" />
            </button>
          </div>
        </div>

        {/* 7-Tramo Stepper Navigation */}
        <div className="flex items-center gap-1 overflow-x-auto border-b border-slate-800 bg-slate-950/50 px-4 py-2">
          {steps.map((s) => {
            const Icon = s.icon;
            const active = tab === s.id;
            return (
              <button
                key={s.id}
                type="button"
                onClick={() => setTab(s.id)}
                className={`inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-2.5 py-1.5 text-[11px] font-semibold transition-all cursor-pointer ${
                  active
                    ? 'bg-teal-500 text-slate-950 shadow-sm'
                    : 'text-slate-400 hover:bg-slate-800 hover:text-slate-200'
                }`}
              >
                <Icon className="h-3.5 w-3.5" />
                <span>{s.label}</span>
              </button>
            );
          })}
        </div>

        {/* Body Content */}
        <div className="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
          {/* ─── TRAMO 0: Entrada & Vía Directa ─── */}
          {tab === 't0' && (
            <div className="space-y-4">
              {formalizInfo && (
                <div
                  className={`rounded-xl border p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 ${
                    formalizInfo.overdue
                      ? 'border-rose-500/50 bg-rose-500/10'
                      : 'border-amber-500/40 bg-amber-500/10'
                  }`}
                >
                  <div>
                    <div className="font-bold text-white flex items-center gap-2">
                      <AlertTriangle className="h-4 w-4 text-amber-300" />
                      Regla de Oro · Pendiente de Formalizar en Centro de Gestión ({formalizInfo.text})
                    </div>
                    <p className="text-[11px] text-slate-300 mt-1">
                      La vía directa del dueño adelanta la acción, pero el ticket formal debe ser abierto en Centro de Gestión en ≤ 24 h.
                    </p>
                  </div>
                  <button
                    type="button"
                    onClick={handleFormalizarCG}
                    className="rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold px-4 py-2 text-xs cursor-pointer shrink-0"
                  >
                    Formalizar Ticket en CG
                  </button>
                </div>
              )}

              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div className="rounded-xl border border-slate-800 bg-slate-950/60 p-3">
                  <div className="text-[10px] uppercase text-slate-400">Canal de Entrada</div>
                  <div className="font-bold text-white mt-1">
                    {draft.canal_entrada === 'via_directa_dueno' ? '⚡ Vía Directa del Dueño' : '📥 Canal Formal (CG)'}
                  </div>
                </div>
                <div className="rounded-xl border border-slate-800 bg-slate-950/60 p-3">
                  <div className="text-[10px] uppercase text-slate-400">Origen</div>
                  <div className="font-bold text-white mt-1 capitalize">{draft.origen_incidencia || 'cliente'}</div>
                </div>
                <div className="rounded-xl border border-slate-800 bg-slate-950/60 p-3">
                  <div className="text-[10px] uppercase text-slate-400">Formalización CG</div>
                  <div className="font-bold text-emerald-400 mt-1">
                    {draft.formalizado_en_cg_at
                      ? new Date(draft.formalizado_en_cg_at).toLocaleString()
                      : 'Pendiente (≤24h)'}
                  </div>
                </div>
              </div>

              <div className="rounded-xl border border-slate-800 bg-slate-950/60 p-4 space-y-2">
                <div className="text-[11px] font-bold text-slate-300">Descripción Literal Recibida</div>
                <p className="text-slate-200 leading-relaxed">{draft.descripcion}</p>
                <label className="inline-flex items-center gap-2 pt-2 text-slate-300 cursor-pointer">
                  <input
                    type="checkbox"
                    checked={Boolean(draft.es_retroactiva)}
                    onChange={(e) => setDraft({ ...draft, es_retroactiva: e.target.checked })}
                    className="rounded border-slate-700 bg-slate-900 accent-teal-500"
                  />
                  <span>Intervención retroactiva (se ejecutó antes de formalizar → requiere OT retroactiva)</span>
                </label>
              </div>
            </div>
          )}

          {/* ─── TRAMO 1: Registro y Triaje (CG) ─── */}
          {tab === 't1' && (
            <div className="space-y-4">
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Servicio Afectado</label>
                  <select
                    value={draft.tipo}
                    onChange={(e) => {
                      const nextTipo = e.target.value as IncidentType;
                      setDraft({ ...draft, tipo: nextTipo });
                    }}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  >
                    {(Object.keys(SERVICE_LABELS) as IncidentType[]).map((t) => (
                      <option key={t} value={t}>{SERVICE_LABELS[t]}</option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Criticidad / SLA</label>
                  <select
                    value={draft.prioridad}
                    onChange={(e) => {
                      const p = e.target.value as Priority;
                      setDraft({
                        ...draft,
                        prioridad: p,
                        fecha_limite: new Date(new Date(draft.fecha_reporte).getTime() + SLA_HOURS[p] * 3600000).toISOString(),
                      });
                    }}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  >
                    {(['Critica', 'Alta', 'Media', 'Baja'] as Priority[]).map((p) => (
                      <option key={p} value={p}>
                        {PRIORITY_META[p].code} · {PRIORITY_META[p].label} ({PRIORITY_META[p].sla})
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Departamento Asignado</label>
                  <select
                    value={draft.departamento_asignado || 'Operacion_Instalaciones'}
                    onChange={(e) => setDraft({ ...draft, departamento_asignado: e.target.value as DepartamentoIncidencia })}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  >
                    {(Object.keys(DEPARTAMENTO_LABELS) as DepartamentoIncidencia[]).map((d) => (
                      <option key={d} value={d}>{DEPARTAMENTO_LABELS[d]}</option>
                    ))}
                  </select>
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Contacto en Sitio</label>
                  <input
                    type="text"
                    value={draft.contacto_local || ''}
                    onChange={(e) => setDraft({ ...draft, contacto_local: e.target.value })}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Teléfono</label>
                  <input
                    type="text"
                    value={draft.telefono_local || ''}
                    onChange={(e) => setDraft({ ...draft, telefono_local: e.target.value })}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Ventana Horaria</label>
                  <input
                    type="text"
                    placeholder="Ej. 09:00 - 15:00"
                    value={draft.ventana_horaria || ''}
                    onChange={(e) => setDraft({ ...draft, ventana_horaria: e.target.value })}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Dirección / Sede</label>
                  <input
                    type="text"
                    value={draft.direccion_incidencia || ''}
                    onChange={(e) => setDraft({ ...draft, direccion_incidencia: e.target.value })}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                </div>
                <div className="flex items-end pb-2">
                  <label className="inline-flex items-center gap-2 text-slate-200 cursor-pointer">
                    <input
                      type="checkbox"
                      checked={Boolean(draft.requiere_diagnostico_previo)}
                      onChange={(e) =>
                        setDraft({
                          ...draft,
                          requiere_diagnostico_previo: e.target.checked,
                          departamento_asignado: e.target.checked ? 'Soporte_ID' : 'Operacion_Instalaciones',
                        })
                      }
                      className="accent-teal-500"
                    />
                    <span>Requiere diagnóstico técnico previo (Soporte I+D)</span>
                  </label>
                </div>
              </div>
            </div>
          )}

          {/* ─── TRAMO 2: Distribución & Órdenes de Trabajo (OT) ─── */}
          {tab === 't2' && (
            <div className="space-y-4">
              <div className="rounded-xl border border-slate-800 bg-slate-950/70 p-4 space-y-3">
                <h4 className="font-bold text-white flex items-center gap-2">
                  <Send className="h-4 w-4 text-sky-400" />
                  Emitir Nueva Orden de Trabajo (OT)
                </h4>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <select
                    value={otDepto}
                    onChange={(e) => setOtDepto(e.target.value as 'Soporte_ID' | 'Operacion_Instalaciones')}
                    className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-slate-200"
                  >
                    <option value="Operacion_Instalaciones">Operación e Instalaciones (Campo)</option>
                    <option value="Soporte_ID">Soporte I+D (Diagnóstico remoto)</option>
                  </select>
                  <input
                    type="text"
                    placeholder="Especialista / Brigada responsable"
                    value={otEspecialista}
                    onChange={(e) => setOtEspecialista(e.target.value)}
                    className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-slate-200"
                  />
                </div>
                <textarea
                  rows={2}
                  placeholder="Alcance e instrucciones técnicas de la OT..."
                  value={otAlcance}
                  onChange={(e) => setOtAlcance(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-slate-200"
                />
                <input
                  type="text"
                  placeholder="Paquete de contexto (historial equipo, accesos, planos, notas)..."
                  value={otContexto}
                  onChange={(e) => setOtContexto(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-slate-200"
                />
                <div className="flex justify-end">
                  <button
                    type="button"
                    onClick={handleEmitirOT}
                    className="inline-flex items-center gap-1.5 rounded-lg bg-sky-500 hover:bg-sky-400 text-slate-950 font-bold px-4 py-1.5 text-xs cursor-pointer"
                  >
                    <Plus className="h-3.5 w-3.5" />
                    Emitir OT
                  </button>
                </div>
              </div>

              <div className="space-y-2">
                <h4 className="text-[11px] font-bold uppercase text-slate-400">Historial de Órdenes de Trabajo</h4>
                {(draft.ordenes_trabajo || []).length === 0 ? (
                  <div className="rounded-xl border border-dashed border-slate-700 p-5 text-center text-slate-400">
                    Aún no se han emitido Órdenes de Trabajo para este ticket.
                  </div>
                ) : (
                  (draft.ordenes_trabajo || []).map((ot) => (
                    <div key={ot.id} className="rounded-xl border border-slate-800 bg-slate-950/60 p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                      <div>
                        <div className="flex flex-wrap items-center gap-2">
                          <span className="font-mono font-bold text-sky-400">{ot.numero_ot}</span>
                          <span className="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] font-semibold text-slate-200 uppercase">
                            {ot.tipo_ot}
                          </span>
                          <span className="text-[10px] text-slate-400">
                            {DEPARTAMENTO_LABELS[ot.departamento_destino]} · {ot.especialista_nombre}
                          </span>
                        </div>
                        <p className="text-slate-300 mt-1">{ot.alcance}</p>
                        {ot.acuse_recibo_at && (
                          <div className="text-[10px] text-emerald-400 mt-1">
                            ✓ Acuse de recibo: {new Date(ot.acuse_recibo_at).toLocaleString()} ({ot.acuse_recibo_por})
                          </div>
                        )}
                      </div>
                      <div className="flex flex-wrap items-center gap-1.5 shrink-0">
                        <button
                          type="button"
                          onClick={() => setPreviewOt(ot)}
                          title="Vista previa de la Orden de Trabajo (disponible antes del acuse)"
                          className="inline-flex items-center gap-1 rounded-lg border border-sky-500/35 bg-sky-500/10 hover:bg-sky-500/20 text-sky-300 px-2.5 py-1.5 text-[11px] font-bold cursor-pointer"
                        >
                          <Eye className="h-3.5 w-3.5" />
                          Vista Previa
                        </button>
                        {(Boolean(ot.acuse_recibo_at) ||
                          ['acusada', 'en_ejecucion', 'completada', 'reprogramada'].includes(ot.estado_ot)) ? (
                          <>
                            <button
                              type="button"
                              onClick={() => downloadOtPdf(draft, ot)}
                              title="Descargar Orden de Trabajo en PDF"
                              className="inline-flex items-center gap-1 rounded-lg border border-emerald-500/40 bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-300 px-2.5 py-1.5 text-[11px] font-bold cursor-pointer"
                            >
                              <Download className="h-3.5 w-3.5" />
                              PDF
                            </button>
                            <button
                              type="button"
                              onClick={() => printOt(draft, ot)}
                              title="Imprimir Orden de Trabajo"
                              className="inline-flex items-center gap-1 rounded-lg border border-slate-700 bg-slate-800 hover:bg-slate-700 text-slate-200 px-2.5 py-1.5 text-[11px] font-bold cursor-pointer"
                            >
                              <Printer className="h-3.5 w-3.5" />
                              Imprimir
                            </button>
                          </>
                        ) : (
                          <button
                            type="button"
                            onClick={() => handleAcuseOt(ot.id)}
                            className="rounded-lg border border-sky-500/40 bg-sky-500/15 hover:bg-sky-500/25 text-sky-300 px-3 py-1.5 text-[11px] font-bold cursor-pointer"
                          >
                            Acusar Recibo
                          </button>
                        )}
                      </div>
                    </div>
                  ))
                )}
              </div>
            </div>
          )}

          {/* ─── TRAMO 3: Diagnóstico Soporte I+D ─── */}
          {tab === 't3' && (
            <div className="space-y-3">
              <div>
                <label className="block text-[10px] uppercase text-slate-400 mb-1">Informe de Diagnóstico / Síntoma Reproducido</label>
                <textarea
                  rows={2}
                  value={draft.diagnostico || ''}
                  onChange={(e) => setDraft({ ...draft, diagnostico: e.target.value })}
                  placeholder="Describe cómo se reprodujo el problema y hallazgos iniciales..."
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                />
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Registro de Pruebas / Logs</label>
                  <textarea
                    rows={3}
                    value={draft.diagnostico_pruebas_logs || ''}
                    onChange={(e) => setDraft({ ...draft, diagnostico_pruebas_logs: e.target.value })}
                    placeholder="Pings, logs de DVR/NVR, alarmas, captura de errores..."
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200 font-mono text-[11px]"
                  />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Causa Raíz Preliminar / Hipótesis</label>
                  <textarea
                    rows={3}
                    value={draft.diagnostico_causa_preliminar || ''}
                    onChange={(e) => setDraft({ ...draft, diagnostico_causa_preliminar: e.target.value })}
                    placeholder="Hipótesis técnica principal..."
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                </div>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div className="sm:col-span-2">
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Propuesta de Solución (Remoto vs. Campo y Riesgos)</label>
                  <textarea
                    rows={2}
                    value={draft.propuesta_solucion || ''}
                    onChange={(e) => setDraft({ ...draft, propuesta_solucion: e.target.value })}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Tiempo Estimado (h)</label>
                  <input
                    type="number"
                    step="0.5"
                    min="0"
                    value={draft.tiempo_estimado_horas || ''}
                    onChange={(e) => setDraft({ ...draft, tiempo_estimado_horas: Number(e.target.value) })}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                </div>
              </div>
              <div className="flex flex-wrap justify-end gap-2 pt-2 border-t border-slate-800">
                <button
                  type="button"
                  onClick={() => handleSaveDiagnostico(false)}
                  className="rounded-lg bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-500/40 text-emerald-300 font-bold px-3.5 py-2 text-xs cursor-pointer"
                >
                  Resuelto Remotamente → Ir a Cierre
                </button>
                <button
                  type="button"
                  onClick={() => handleSaveDiagnostico(true)}
                  className="rounded-lg bg-indigo-500 hover:bg-indigo-400 text-white font-bold px-3.5 py-2 text-xs cursor-pointer"
                >
                  Derivar OT a Campo (Operación e Instal.)
                </button>
              </div>
            </div>
          )}

          {/* ─── TRAMO 4: Intervención en Campo ─── */}
          {tab === 't4' && (
            <div className="space-y-4">
              {/* Checklist */}
              <div className="rounded-xl border border-slate-800 bg-slate-950/60 p-4 space-y-2.5">
                <div className="flex items-center justify-between">
                  <h4 className="font-bold text-white">Checklist de Intervención ({SERVICE_LABELS[draft.tipo]})</h4>
                  <span className="text-[11px] font-mono text-teal-400">
                    {(draft.checklist_intervencion || []).filter((c) => c.completado).length}/
                    {(draft.checklist_intervencion || []).length} completados
                  </span>
                </div>
                {(draft.checklist_intervencion || []).map((c, idx) => (
                  <div key={idx} className="flex items-start gap-2 rounded-lg border border-slate-800/80 bg-slate-900/70 p-2">
                    <input
                      type="checkbox"
                      checked={c.completado}
                      onChange={(e) => {
                        const next = [...(draft.checklist_intervencion || [])];
                        next[idx] = { ...next[idx], completado: e.target.checked };
                        setDraft({ ...draft, checklist_intervencion: next });
                      }}
                      className="mt-1 accent-teal-500 cursor-pointer"
                    />
                    <div className="flex-1 min-w-0">
                      <div className={`text-[11px] font-medium ${c.completado ? 'line-through text-slate-500' : 'text-slate-200'}`}>
                        {c.paso}
                      </div>
                      <input
                        type="text"
                        placeholder="Nota u observación (opcional)"
                        value={c.notas || ''}
                        onChange={(e) => {
                          const next = [...(draft.checklist_intervencion || [])];
                          next[idx] = { ...next[idx], notas: e.target.value };
                          setDraft({ ...draft, checklist_intervencion: next });
                        }}
                        className="mt-1 w-full rounded bg-slate-950 border border-slate-800 px-2 py-1 text-[10px] text-slate-300"
                      />
                    </div>
                  </div>
                ))}
                <div className="flex gap-2">
                  <input
                    type="text"
                    placeholder="Agregar paso adicional al checklist..."
                    value={newPaso}
                    onChange={(e) => setNewPaso(e.target.value)}
                    onKeyDown={(e) => {
                      if (e.key === 'Enter' && newPaso.trim()) {
                        e.preventDefault();
                        setDraft({
                          ...draft,
                          checklist_intervencion: [
                            ...(draft.checklist_intervencion || []),
                            { paso: newPaso.trim(), completado: false, notas: '' },
                          ],
                        });
                        setNewPaso('');
                      }
                    }}
                    className="flex-1 rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-[11px] text-slate-200"
                  />
                  <button
                    type="button"
                    onClick={() => {
                      if (!newPaso.trim()) return;
                      setDraft({
                        ...draft,
                        checklist_intervencion: [
                          ...(draft.checklist_intervencion || []),
                          { paso: newPaso.trim(), completado: false, notas: '' },
                        ],
                      });
                      setNewPaso('');
                    }}
                    className="rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 px-3 py-1.5 text-[11px] font-semibold cursor-pointer"
                  >
                    + Paso
                  </button>
                </div>
              </div>

              {/* Materiales usados */}
              <div className="rounded-xl border border-slate-800 bg-slate-950/60 p-4 space-y-2.5">
                <h4 className="font-bold text-white">Registro de Materiales y Repuestos (con Serial)</h4>
                <div className="grid grid-cols-2 sm:grid-cols-5 gap-2">
                  <input
                    type="text"
                    placeholder="Repuesto / Material"
                    value={matNombre}
                    onChange={(e) => setMatNombre(e.target.value)}
                    className="col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-[11px] text-slate-200"
                  />
                  <input
                    type="text"
                    placeholder="Serial / Lote"
                    value={matSerial}
                    onChange={(e) => setMatSerial(e.target.value)}
                    className="rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-[11px] text-slate-200 font-mono"
                  />
                  <input
                    type="number"
                    min="1"
                    placeholder="Cant."
                    value={matCant}
                    onChange={(e) => setMatCant(Number(e.target.value))}
                    className="rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-[11px] text-slate-200"
                  />
                  <div className="flex gap-1">
                    <input
                      type="number"
                      min="0"
                      step="0.01"
                      placeholder="$ Unit."
                      value={matCosto}
                      onChange={(e) => setMatCosto(Number(e.target.value))}
                      className="w-full rounded-lg border border-slate-700 bg-slate-900 px-2 py-1.5 text-[11px] text-slate-200"
                    />
                    <button
                      type="button"
                      onClick={handleAddMaterial}
                      className="rounded-lg bg-teal-500 text-slate-950 font-bold px-2.5 cursor-pointer"
                    >
                      <Plus className="h-3.5 w-3.5" />
                    </button>
                  </div>
                </div>
                {(draft.materiales_usados || []).length > 0 && (
                  <div className="divide-y divide-slate-800 rounded-lg border border-slate-800 overflow-hidden">
                    {(draft.materiales_usados || []).map((m, i) => (
                      <div key={i} className="flex items-center justify-between px-3 py-1.5 bg-slate-900/60 text-[11px]">
                        <span className="text-slate-200">
                          {m.nombre} {m.serial ? <span className="font-mono text-slate-400">· S/N: {m.serial}</span> : null}
                        </span>
                        <div className="flex items-center gap-3">
                          <span className="font-mono text-teal-400">
                            {m.cantidad} × ${m.costo_unitario.toFixed(2)} = ${(m.cantidad * m.costo_unitario).toFixed(2)}
                          </span>
                          <button
                            type="button"
                            onClick={() => {
                              const next = (draft.materiales_usados || []).filter((_, idx) => idx !== i);
                              const total = next.reduce((a, x) => a + x.cantidad * x.costo_unitario, 0);
                              setDraft({ ...draft, materiales_usados: next, costo_estimado: Number(total.toFixed(2)) });
                            }}
                            className="text-rose-400 hover:text-rose-300 cursor-pointer"
                          >
                            <Trash2 className="h-3.5 w-3.5" />
                          </button>
                        </div>
                      </div>
                    ))}
                  </div>
                )}
              </div>

              {/* Fotos Antes / Después */}
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                {(['antes', 'despues'] as const).map((kind) => {
                  const arr = (kind === 'antes' ? draft.fotos_antes : draft.fotos_despues) || [];
                  return (
                    <div key={kind} className="rounded-xl border border-slate-800 bg-slate-950/60 p-3 space-y-2">
                      <div className="flex items-center justify-between">
                        <span className="font-bold text-slate-200 uppercase text-[10px]">
                          Fotos {kind === 'antes' ? 'ANTES' : 'DESPUÉS'} ({arr.length})
                        </span>
                        <label className="inline-flex items-center gap-1 rounded bg-slate-800 hover:bg-slate-700 px-2 py-1 text-[10px] font-semibold text-teal-300 cursor-pointer">
                          <Upload className="h-3 w-3" />
                          Subir
                          <input type="file" accept="image/*" multiple className="hidden" onChange={(e) => handlePhotoUpload(kind, e.target.files)} />
                        </label>
                      </div>
                      {arr.length > 0 && (
                        <div className="flex flex-wrap gap-2">
                          {arr.map((src, i) => (
                            <img key={i} src={src} alt={`${kind}-${i}`} className="h-16 w-16 rounded-lg object-cover border border-slate-700" />
                          ))}
                        </div>
                      )}
                    </div>
                  );
                })}
              </div>

              {/* Acta de Conformidad */}
              <div className="rounded-xl border border-slate-800 bg-slate-950/60 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Acta de Conformidad</label>
                  <select
                    value={draft.acta_conformidad_estado || 'pendiente'}
                    onChange={(e) =>
                      setDraft({
                        ...draft,
                        acta_conformidad_estado: e.target.value as 'pendiente' | 'conforme' | 'no_conforme',
                      })
                    }
                    className="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-slate-200"
                  >
                    <option value="pendiente">Pendiente</option>
                    <option value="conforme">Conforme (Firmada por cliente)</option>
                    <option value="no_conforme">No Conforme (Con observaciones)</option>
                  </select>
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Nombre de quien firma en sitio</label>
                  <input
                    type="text"
                    value={draft.acta_conformidad_firma_nombre || ''}
                    onChange={(e) => setDraft({ ...draft, acta_conformidad_firma_nombre: e.target.value })}
                    className="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-slate-200"
                  />
                </div>
              </div>

              {/* ¿Resuelto en primera visita? */}
              <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-800 pt-3">
                <button
                  type="button"
                  onClick={() => setShowReprog((v) => !v)}
                  className="inline-flex items-center gap-1.5 rounded-lg border border-orange-500/40 bg-orange-500/15 hover:bg-orange-500/25 text-orange-300 font-bold px-3.5 py-2 text-xs cursor-pointer"
                >
                  <RefreshCw className="h-3.5 w-3.5" />
                  No resuelto → Escalar / Reprogramar
                </button>
                <button
                  type="button"
                  onClick={handleCulminarCampo}
                  className="inline-flex items-center gap-1.5 rounded-lg bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold px-4 py-2 text-xs cursor-pointer"
                >
                  <Check className="h-4 w-4" />
                  Resuelto → Pasar a Cierre (Tramo 5)
                </button>
              </div>

              {showReprog && (
                <div className="rounded-xl border border-orange-500/40 bg-orange-500/10 p-4 space-y-2.5">
                  <h4 className="font-bold text-orange-200">Escalamiento / Reprogramación (Genera Nueva OT)</h4>
                  <textarea
                    rows={2}
                    placeholder="Informe de causa raíz parcial (qué se descartó, qué falta)..."
                    value={reprogCausa}
                    onChange={(e) => setReprogCausa(e.target.value)}
                    className="w-full rounded-lg border border-orange-500/30 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                  <textarea
                    rows={2}
                    placeholder="Plan de acción para la nueva OT..."
                    value={reprogPlan}
                    onChange={(e) => setReprogPlan(e.target.value)}
                    className="w-full rounded-lg border border-orange-500/30 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                  <input
                    type="text"
                    placeholder="Justificación de reprogramación..."
                    value={reprogMotivo}
                    onChange={(e) => setReprogMotivo(e.target.value)}
                    className="w-full rounded-lg border border-orange-500/30 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                  <div className="flex justify-end">
                    <button
                      type="button"
                      onClick={handleReprogramar}
                      className="rounded-lg bg-orange-500 hover:bg-orange-400 text-slate-950 font-bold px-4 py-1.5 text-xs cursor-pointer"
                    >
                      Emitir Nueva OT de Reprogramación
                    </button>
                  </div>
                </div>
              )}
            </div>
          )}

          {/* ─── TRAMO 5: Cierre, Costes y Horas ─── */}
          {tab === 't5' && (
            <div className="space-y-4">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Causa Raíz Definitiva</label>
                  <textarea
                    rows={3}
                    value={draft.causa_raiz_definitiva || ''}
                    onChange={(e) => setDraft({ ...draft, causa_raiz_definitiva: e.target.value })}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Informe Final de Resolución</label>
                  <textarea
                    rows={3}
                    value={draft.solucion || ''}
                    onChange={(e) => setDraft({ ...draft, solucion: e.target.value })}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                </div>
              </div>

              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 rounded-xl border border-slate-800 bg-slate-950/60 p-4">
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Horas CG</label>
                  <input type="number" step="0.5" min="0" value={draft.horas_centro_gestion || 0} onChange={(e) => setDraft({ ...draft, horas_centro_gestion: Number(e.target.value) })} className="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-slate-200" />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Horas I+D</label>
                  <input type="number" step="0.5" min="0" value={draft.horas_soporte_id || 0} onChange={(e) => setDraft({ ...draft, horas_soporte_id: Number(e.target.value) })} className="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-slate-200" />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Horas Campo</label>
                  <input type="number" step="0.5" min="0" value={draft.horas_operaciones || 0} onChange={(e) => setDraft({ ...draft, horas_operaciones: Number(e.target.value) })} className="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-slate-200" />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Próx. Mant.</label>
                  <input type="date" value={draft.proximo_mantenimiento || ''} onChange={(e) => setDraft({ ...draft, proximo_mantenimiento: e.target.value })} className="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-slate-200" />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Transporte ($)</label>
                  <input type="number" step="0.01" min="0" value={draft.gasto_transporte || 0} onChange={(e) => setDraft({ ...draft, gasto_transporte: Number(e.target.value) })} className="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-slate-200" />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Almuerzo ($)</label>
                  <input type="number" step="0.01" min="0" value={draft.gasto_almuerzo || 0} onChange={(e) => setDraft({ ...draft, gasto_almuerzo: Number(e.target.value) })} className="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-slate-200" />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Materiales ($)</label>
                  <input type="number" step="0.01" min="0" value={draft.costo_estimado || 0} onChange={(e) => setDraft({ ...draft, costo_estimado: Number(e.target.value) })} className="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-slate-200" />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Facturado ($)</label>
                  <input type="number" step="0.01" min="0" value={draft.monto_facturado || 0} onChange={(e) => setDraft({ ...draft, monto_facturado: Number(e.target.value) })} className="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-emerald-300 font-bold" />
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Canal Confirmación Cliente</label>
                  <select
                    value={draft.confirmacion_cliente_via || 'whatsapp'}
                    onChange={(e) =>
                      setDraft({
                        ...draft,
                        confirmacion_cliente_via: e.target.value as 'correo' | 'llamada' | 'whatsapp' | 'firma_sitio',
                      })
                    }
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  >
                    <option value="firma_sitio">Firma en Sitio</option>
                    <option value="whatsapp">WhatsApp / Chatwoot</option>
                    <option value="llamada">Llamada Telefónica</option>
                    <option value="correo">Correo Electrónico</option>
                  </select>
                </div>
                <div className="flex items-end pb-2 justify-between">
                  <label className="inline-flex items-center gap-2 text-slate-200 cursor-pointer">
                    <input
                      type="checkbox"
                      checked={draft.conformidad_cliente ?? true}
                      onChange={(e) => setDraft({ ...draft, conformidad_cliente: e.target.checked })}
                      className="accent-emerald-500"
                    />
                    <span>Cliente conforme</span>
                  </label>
                  <span className="font-mono text-xs text-amber-300">Costo total: ${totalCosto.toFixed(2)}</span>
                </div>
              </div>

              <div className="flex justify-end pt-2 border-t border-slate-800">
                <button
                  type="button"
                  onClick={handleCerrarDefinitivo}
                  className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold px-4 py-2 text-xs cursor-pointer"
                >
                  <CheckCircle2 className="h-4 w-4" />
                  Cerrar Ticket y Registrar Confirmación
                </button>
              </div>
            </div>
          )}

          {/* ─── TRAMO 6: Post-mortem & KB ─── */}
          {tab === 't6' && (
            <div className="space-y-3">
              <div className="flex flex-wrap gap-4">
                <label className="inline-flex items-center gap-2 text-slate-200 cursor-pointer">
                  <input type="checkbox" checked={Boolean(draft.es_reincidente)} onChange={(e) => setDraft({ ...draft, es_reincidente: e.target.checked })} className="accent-rose-500" />
                  <span>¿Incidencia reincidente?</span>
                </label>
                <label className="inline-flex items-center gap-2 text-slate-200 cursor-pointer">
                  <input type="checkbox" checked={Boolean(draft.actualizo_base_conocimiento)} onChange={(e) => setDraft({ ...draft, actualizo_base_conocimiento: e.target.checked })} className="accent-indigo-500" />
                  <span>¿Actualizó la Base de Conocimiento (KB)?</span>
                </label>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Ficha de Lección Aprendida</label>
                  <textarea rows={3} value={draft.leccion_aprendida || ''} onChange={(e) => setDraft({ ...draft, leccion_aprendida: e.target.value })} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200" />
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Acción Correctiva</label>
                  <textarea rows={3} value={draft.accion_correctiva || ''} onChange={(e) => setDraft({ ...draft, accion_correctiva: e.target.value })} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200" />
                </div>
              </div>
              {draft.actualizo_base_conocimiento && (
                <div className="space-y-2 rounded-xl border border-indigo-500/30 bg-indigo-500/10 p-3">
                  <input type="text" placeholder="Título del artículo KB / procedimiento" value={draft.kb_titulo || ''} onChange={(e) => setDraft({ ...draft, kb_titulo: e.target.value })} className="w-full rounded-lg border border-indigo-500/30 bg-slate-950 px-3 py-1.5 text-slate-200" />
                  <textarea rows={2} placeholder="Pasos del procedimiento..." value={draft.kb_procedimiento || ''} onChange={(e) => setDraft({ ...draft, kb_procedimiento: e.target.value })} className="w-full rounded-lg border border-indigo-500/30 bg-slate-950 px-3 py-1.5 text-slate-200" />
                </div>
              )}
              <div>
                <label className="block text-[10px] uppercase text-slate-400 mb-1">Propuesta de Mejora (configuración, repuesto crítico, formación)</label>
                <textarea rows={2} value={draft.propuesta_mejora || ''} onChange={(e) => setDraft({ ...draft, propuesta_mejora: e.target.value })} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200" />
              </div>
              <div className="flex justify-end pt-2 border-t border-slate-800">
                <button
                  type="button"
                  onClick={handleSavePostmortem}
                  className="inline-flex items-center gap-1.5 rounded-lg bg-indigo-500 hover:bg-indigo-400 text-white font-bold px-4 py-2 text-xs cursor-pointer"
                >
                  <Lightbulb className="h-4 w-4" />
                  {draft.postmortem_completado ? 'Actualizar Post-mortem' : 'Completar Post-mortem'}
                </button>
              </div>
            </div>
          )}

          {/* ─── TAB DOCUMENTOS (TRAZABILIDAD) ─── */}
          {tab === 'docs' && (
            <div className="space-y-4">
              <div className="rounded-xl border border-slate-800 bg-slate-950/60 p-4 space-y-2.5">
                <h4 className="font-bold text-white">Adjuntar Documento a la Trazabilidad</h4>
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
                  <select value={docTramo} onChange={(e) => setDocTramo(Number(e.target.value))} className="rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-slate-200">
                    {[0, 1, 2, 3, 4, 5, 6].map((t) => (
                      <option key={t} value={t}>Tramo {t}</option>
                    ))}
                  </select>
                  <select value={docTipo} onChange={(e) => setDocTipo(e.target.value)} className="rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-slate-200 sm:col-span-2">
                    {Object.entries(DOC_TYPE_LABELS).map(([k, v]) => (
                      <option key={k} value={k}>{v}</option>
                    ))}
                  </select>
                </div>
                <input type="text" placeholder="Título del documento..." value={docTitulo} onChange={(e) => setDocTitulo(e.target.value)} className="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-slate-200" />
                <div className="flex gap-2">
                  <input type="text" placeholder="Resumen o notas..." value={docResumen} onChange={(e) => setDocResumen(e.target.value)} className="flex-1 rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-slate-200" />
                  <button type="button" onClick={handleAddManualDoc} className="rounded-lg bg-teal-500 text-slate-950 font-bold px-3.5 py-1.5 cursor-pointer">
                    Agregar
                  </button>
                </div>
              </div>

              <div className="space-y-2">
                {(draft.documentos || []).length === 0 ? (
                  <div className="rounded-xl border border-dashed border-slate-700 p-5 text-center text-slate-400">
                    Sin documentos registrados todavía.
                  </div>
                ) : (
                  [...(draft.documentos || [])]
                    .sort((a, b) => a.tramo - b.tramo)
                    .map((d) => (
                      <div key={d.id} className="rounded-xl border border-slate-800 bg-slate-950/60 p-3 flex items-start justify-between gap-3">
                        <div>
                          <div className="flex flex-wrap items-center gap-2">
                            <span className="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] font-bold text-teal-300">
                              Tramo {d.tramo}
                            </span>
                            <span className="text-[10px] text-slate-400">{DOC_TYPE_LABELS[d.tipo_documento] || d.tipo_documento}</span>
                            {d.obligatorio && (
                              <span className="rounded bg-emerald-500/20 px-1.5 py-0.5 text-[9px] font-bold text-emerald-300">
                                Obligatorio
                              </span>
                            )}
                          </div>
                          <div className="font-semibold text-white mt-1">{d.titulo}</div>
                          {d.resumen && <p className="text-[11px] text-slate-400 mt-0.5">{d.resumen}</p>}
                        </div>
                        <span className="text-[10px] text-slate-500 whitespace-nowrap">
                          {new Date(d.created_at).toLocaleString()}
                        </span>
                      </div>
                    ))
                )}
              </div>
            </div>
          )}
        </div>

        {/* Footer */}
        <div className="flex items-center justify-between gap-3 border-t border-slate-800 bg-slate-950/80 px-5 py-3">
          <div className="text-[11px] text-slate-400">
            Visitas: <strong className="text-white">{draft.visitas_count || 1}</strong> · OTs:{' '}
            <strong className="text-white">{draft.ordenes_trabajo?.length || 0}</strong> · Docs:{' '}
            <strong className="text-white">{draft.documentos?.length || 0}</strong>
          </div>
          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={onClose}
              className="rounded-lg border border-slate-700 bg-slate-800 hover:bg-slate-700 px-4 py-1.5 text-xs font-medium text-slate-200 cursor-pointer"
            >
              Cerrar
            </button>
            <button
              type="button"
              onClick={() => {
                onUpdate(draft);
                onClose();
              }}
              className="rounded-lg bg-teal-500 hover:bg-teal-400 px-5 py-1.5 text-xs font-bold text-slate-950 cursor-pointer"
            >
              Guardar Cambios
            </button>
          </div>
        </div>
      </div>
      {previewOt && (
        <OtPreviewModal
          incidencia={draft}
          ot={previewOt}
          onClose={() => setPreviewOt(null)}
        />
      )}
    </div>
  );
};
