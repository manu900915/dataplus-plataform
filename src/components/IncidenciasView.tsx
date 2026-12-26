import React, { useMemo, useState } from 'react';
import {
  AlertCircle,
  BarChart3,
  Bolt,
  CheckCircle2,
  Clock,
  Columns3,
  Download,
  ExternalLink,
  GitBranch,
  Lightbulb,
  MapPin,
  Plus,
  Search,
  ShieldAlert,
  UserPlus,
  X,
} from 'lucide-react';
import {
  Cliente,
  DepartamentoIncidencia,
  Incidencia,
  IncidentStatus,
  IncidentType,
  OrigenIncidencia,
  Priority,
} from '../types';
import { IncidenciaDetailModal } from './incidencias/IncidenciaDetailModal';
import { IncidenciasKanbanBoard } from './incidencias/IncidenciasKanbanBoard';
import { InformeMensualPanel } from './incidencias/InformeMensualPanel';
import { WorkflowDiagramPanel } from './incidencias/WorkflowDiagramPanel';
import {
  DEPARTAMENTO_LABELS,
  exportIncidenciasCsv,
  formatRemaining,
  getDefaultChecklist,
  getTramoOfIncidencia,
  PRIORITY_META,
  SERVICE_LABELS,
  SLA_HOURS,
  STATUS_META,
} from './incidencias/workflowHelpers';

interface IncidenciasViewProps {
  incidencias: Incidencia[];
  clientes: Cliente[];
  onAddIncidencia: (inc: Incidencia) => void;
  onUpdateIncidencia: (inc: Incidencia) => void;
  onAddCliente?: (cli: Omit<Cliente, 'id' | 'codigo' | 'created_at'>) => Cliente;
  onNavigateClientes?: () => void;
}

const CREATE_CLIENTE_OPTION = '__crear_cliente__';

type MainView = 'tickets' | 'kanban' | 'flujo' | 'informe';
type TramoFilter = 'todos' | 0 | 1 | 2 | 3 | 4 | 5 | 6;

export const IncidenciasView: React.FC<IncidenciasViewProps> = ({
  incidencias,
  clientes,
  onAddIncidencia,
  onUpdateIncidencia,
  onAddCliente,
  onNavigateClientes,
}) => {
  const [mainView, setMainView] = useState<MainView>('tickets');
  const [tramoFilter, setTramoFilter] = useState<TramoFilter>('todos');
  const [searchTerm, setSearchTerm] = useState('');
  const [typeFilter, setTypeFilter] = useState<string>('todos');
  const [priorityFilter, setPriorityFilter] = useState<string>('todos');
  const [canalFilter, setCanalFilter] = useState<string>('todos');

  const [showCreateModal, setShowCreateModal] = useState(false);
  const [showViaDirectaModal, setShowViaDirectaModal] = useState(false);
  const [selectedIncidencia, setSelectedIncidencia] = useState<Incidencia | null>(null);

  // Formal Ticket Form
  const [clienteId, setClienteId] = useState('');
  const [ubicacionNombre, setUbicacionNombre] = useState('');
  const [direccion, setDireccion] = useState('');
  const [contactoLocal, setContactoLocal] = useState('');
  const [telefonoLocal, setTelefonoLocal] = useState('');
  const [ventanaHoraria, setVentanaHoraria] = useState('');
  const [origen, setOrigen] = useState<OrigenIncidencia>('cliente');
  const [tipo, setTipo] = useState<IncidentType>('CCTV');
  const [prioridad, setPrioridad] = useState<Priority>('Media');
  const [departamento, setDepartamento] = useState<DepartamentoIncidencia>('Operacion_Instalaciones');
  const [requiereDiag, setRequiereDiag] = useState(false);
  const [titulo, setTitulo] = useState('');
  const [descripcion, setDescripcion] = useState('');
  const [tecnicoNombre, setTecnicoNombre] = useState('');

  // Quick Vía Directa Form (30s)
  const [vdClienteId, setVdClienteId] = useState('');
  const [vdClienteNombreManual, setVdClienteNombreManual] = useState('');
  const [vdTipo, setVdTipo] = useState<IncidentType>('CCTV');
  const [vdTitulo, setVdTitulo] = useState('');
  const [vdDescripcion, setVdDescripcion] = useState('');
  const [vdNotificador, setVdNotificador] = useState('');
  const [vdRetroactiva, setVdRetroactiva] = useState(false);

  // Quick Create Cliente Modal
  const [quickClientTarget, setQuickClientTarget] = useState<'formal' | 'via_directa' | null>(null);
  const [qcTipoPersona, setQcTipoPersona] = useState<'juridica' | 'natural'>('juridica');
  const [qcNombre, setQcNombre] = useState('');
  const [qcNombreComercial, setQcNombreComercial] = useState('');
  const [qcTelefono, setQcTelefono] = useState('');
  const [qcEmail, setQcEmail] = useState('');
  const [qcUbicacionNombre, setQcUbicacionNombre] = useState('');
  const [qcUbicacionTipo, setQcUbicacionTipo] = useState<'negocio' | 'residencial'>('negocio');
  const [qcDireccion, setQcDireccion] = useState('');

  const handleOpenCrearCliente = (target: 'formal' | 'via_directa') => {
    if (onAddCliente) {
      setQuickClientTarget(target);
    } else if (onNavigateClientes) {
      setShowCreateModal(false);
      setShowViaDirectaModal(false);
      onNavigateClientes();
    }
  };

  const handleCreateQuickCliente = (e: React.FormEvent) => {
    e.preventDefault();
    if (!qcNombre.trim() || !onAddCliente || !quickClientTarget) return;
    const ubNombre = qcUbicacionNombre.trim();
    const tempUbId = `ub-${Date.now()}`;
    const newCli = onAddCliente({
      tipo_persona: qcTipoPersona,
      nombre: qcNombre.trim(),
      nombre_comercial: qcNombreComercial.trim() || undefined,
      telefono: qcTelefono.trim() || undefined,
      email: qcEmail.trim() || undefined,
      direccion: qcDireccion.trim() || undefined,
      activo: true,
      ubicaciones: ubNombre
        ? [
            {
              id: tempUbId,
              cliente_id: '',
              nombre: ubNombre,
              tipo: qcUbicacionTipo,
              direccion: qcDireccion.trim() || undefined,
              contacto_nombre: qcNombre.trim(),
              contacto_telefono: qcTelefono.trim() || undefined,
              activo: true,
            },
          ]
        : [],
    });

    if (quickClientTarget === 'formal') {
      setClienteId(newCli.id);
      setUbicacionNombre(ubNombre || 'Sede Principal');
      setDireccion(qcDireccion.trim());
      setContactoLocal(qcNombre.trim());
      setTelefonoLocal(qcTelefono.trim());
    } else {
      setVdClienteId(newCli.id);
      setVdClienteNombreManual('');
    }

    setQuickClientTarget(null);
    setQcTipoPersona('juridica');
    setQcNombre('');
    setQcNombreComercial('');
    setQcTelefono('');
    setQcEmail('');
    setQcUbicacionNombre('');
    setQcUbicacionTipo('negocio');
    setQcDireccion('');
  };

  const handleClientChange = (cId: string) => {
    if (cId === CREATE_CLIENTE_OPTION) {
      handleOpenCrearCliente('formal');
      return;
    }
    setClienteId(cId);
    const cli = clientes.find((c) => c.id === cId);
    if (cli) {
      const firstUb = cli.ubicaciones[0];
      setUbicacionNombre(firstUb?.nombre || 'Sede Principal');
      setDireccion(firstUb?.direccion || cli.direccion || '');
      setContactoLocal(firstUb?.contacto_nombre || cli.nombre);
      setTelefonoLocal(firstUb?.contacto_telefono || cli.telefono || '');
    }
  };

  const nextCode = () =>
    `INC-${new Date().getFullYear()}-${String(incidencias.length + 1).padStart(4, '0')}`;

  const handleCreateFormal = (e: React.FormEvent) => {
    e.preventDefault();
    if (!titulo.trim()) return;
    const cli = clientes.find((c) => c.id === clienteId);
    const nowIso = new Date().toISOString();
    const slaH = SLA_HOURS[prioridad] ?? 24;
    const code = nextCode();

    const newInc: Incidencia = {
      id: `inc-${Date.now()}`,
      codigo: code,
      canal_entrada: 'formal',
      origen_incidencia: origen,
      tipo,
      departamento_asignado: requiereDiag ? 'Soporte_ID' : departamento,
      tipo_atencion: requiereDiag ? 'mixto' : 'campo',
      requiere_diagnostico_previo: requiereDiag,
      cliente_id: clienteId || `cli-manual-${Date.now()}`,
      cliente_nombre: cli ? cli.nombre : contactoLocal || 'Cliente',
      ubicacion_nombre: ubicacionNombre || 'Sede Principal',
      direccion_incidencia: direccion,
      contacto_local: contactoLocal,
      telefono_local: telefonoLocal,
      ventana_horaria: ventanaHoraria,
      titulo: titulo.trim(),
      descripcion: descripcion.trim(),
      tecnico_nombre: tecnicoNombre.trim() || undefined,
      estado: 'Pendiente',
      prioridad,
      fecha_reporte: nowIso,
      formalizado_en_cg_at: nowIso,
      formalizado_por: 'Centro de Gestión',
      fecha_limite: new Date(Date.now() + slaH * 3600000).toISOString(),
      checklist_intervencion: getDefaultChecklist(tipo),
      materiales_usados: [],
      fotos_antes: [],
      fotos_despues: [],
      ordenes_trabajo: [],
      documentos: [
        {
          id: `doc-${Date.now()}`,
          tramo: 1,
          tipo_documento: 'ticket',
          titulo: `Ticket formal ${code}`,
          resumen: `Abierto en Centro de Gestión · ${PRIORITY_META[prioridad].code} (${PRIORITY_META[prioridad].sla}) · ${SERVICE_LABELS[tipo]}`,
          obligatorio: true,
          creado_por: 'Centro de Gestión',
          created_at: nowIso,
        },
      ],
      requiere_repuestos: false,
      visitas_count: 1,
      creado_por: 'Centro de Gestión',
    };

    onAddIncidencia(newInc);
    setShowCreateModal(false);
    setTitulo('');
    setDescripcion('');
    setVentanaHoraria('');
    setTecnicoNombre('');
  };

  const handleCreateViaDirecta = (e: React.FormEvent) => {
    e.preventDefault();
    if (!vdTitulo.trim() || !vdDescripcion.trim()) return;
    const cli = clientes.find((c) => c.id === vdClienteId);
    const nowIso = new Date().toISOString();
    const limitIso = new Date(Date.now() + 24 * 3600000).toISOString();
    const code = nextCode();

    const newInc: Incidencia = {
      id: `inc-${Date.now()}`,
      codigo: code,
      canal_entrada: 'via_directa_dueno',
      origen_incidencia: 'dueno',
      tipo: vdTipo,
      departamento_asignado: 'Centro_Gestion',
      cliente_id: vdClienteId || `cli-manual-${Date.now()}`,
      cliente_nombre: cli ? cli.nombre : vdClienteNombreManual.trim() || 'Cliente (Vía directa)',
      ubicacion_nombre: cli?.ubicaciones[0]?.nombre || 'Por confirmar',
      contacto_local: cli?.ubicaciones[0]?.contacto_nombre || cli?.nombre,
      telefono_local: cli?.ubicaciones[0]?.contacto_telefono || cli?.telefono,
      titulo: vdTitulo.trim(),
      descripcion: vdDescripcion.trim(),
      notificado_por_nombre: vdNotificador.trim() || 'Jefe de Dpto. / Especialista',
      es_retroactiva: vdRetroactiva,
      estado: 'Registro_Diferido',
      prioridad: 'Alta',
      fecha_reporte: nowIso,
      fecha_via_directa: nowIso,
      limite_formalizacion_at: limitIso,
      fecha_limite: new Date(Date.now() + SLA_HOURS.Alta * 3600000).toISOString(),
      checklist_intervencion: getDefaultChecklist(vdTipo),
      materiales_usados: [],
      fotos_antes: [],
      fotos_despues: [],
      ordenes_trabajo: [],
      documentos: [
        {
          id: `doc-${Date.now()}`,
          tramo: 0,
          tipo_documento: 'notificacion_via_directa',
          titulo: `Aviso rápido · Vía directa del dueño (${code})`,
          resumen: `Recibido por ${vdNotificador.trim() || 'Especialista'}. Plazo para formalizar en Centro de Gestión: ${new Date(limitIso).toLocaleString()}.`,
          obligatorio: true,
          creado_por: vdNotificador.trim() || 'Especialista',
          created_at: nowIso,
        },
      ],
      requiere_repuestos: false,
      visitas_count: 1,
      creado_por: vdNotificador.trim() || 'Especialista',
    };

    onAddIncidencia(newInc);
    setShowViaDirectaModal(false);
    setVdTitulo('');
    setVdDescripcion('');
    setVdNotificador('');
    setVdClienteNombreManual('');
    setVdRetroactiva(false);
    setTramoFilter(0);
    setMainView('tickets');
  };

  // Derived Metrics
  const stats = useMemo(() => {
    const total = incidencias.length;
    const abiertas = incidencias.filter((i) => i.estado !== 'Cerrada' && i.estado !== 'Cancelada').length;
    const viaDirecta = incidencias.filter((i) => i.canal_entrada === 'via_directa_dueno').length;
    const pctViaDirecta = total > 0 ? Math.round((viaDirecta / total) * 100) : 0;
    const pendFormalizar = incidencias.filter((i) => i.estado === 'Registro_Diferido').length;
    const conSla = incidencias.filter((i) => i.fecha_resolucion && i.fecha_limite);
    const enSla = conSla.filter(
      (i) => new Date(i.fecha_resolucion!).getTime() <= new Date(i.fecha_limite!).getTime()
    ).length;
    const tasaSla = conSla.length > 0 ? Math.round((enSla / conSla.length) * 100) : 100;
    const reincidentes = incidencias.filter((i) => i.es_reincidente).length;
    return { total, abiertas, viaDirecta, pctViaDirecta, pendFormalizar, tasaSla, reincidentes };
  }, [incidencias]);

  const filtered = useMemo(() => {
    const q = searchTerm.toLowerCase().trim();
    return incidencias.filter((inc) => {
      if (tramoFilter !== 'todos' && getTramoOfIncidencia(inc) !== tramoFilter) return false;
      if (typeFilter !== 'todos' && inc.tipo !== typeFilter) return false;
      if (priorityFilter !== 'todos' && inc.prioridad !== priorityFilter) return false;
      if (canalFilter !== 'todos' && (inc.canal_entrada || 'formal') !== canalFilter) return false;
      if (q) {
        const hay = `${inc.codigo} ${inc.titulo} ${inc.cliente_nombre} ${inc.ubicacion_nombre || ''} ${inc.tecnico_nombre || ''}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });
  }, [incidencias, tramoFilter, typeFilter, priorityFilter, canalFilter, searchTerm]);

  const tramoTabs: Array<{ id: TramoFilter; label: string; count: number; tooltip: string }> = [
    { id: 'todos', label: 'Todas', count: incidencias.length, tooltip: 'Muestra todas las incidencias registradas en el sistema.' },
    { id: 0, label: '0 · Vía Directa', count: incidencias.filter((i) => getTramoOfIncidencia(i) === 0).length, tooltip: 'Avisos recibidos directo del dueño, pendientes de formalizar en ≤24 h.' },
    { id: 1, label: '1 · Triaje CG', count: incidencias.filter((i) => getTramoOfIncidencia(i) === 1).length, tooltip: 'Tickets recién abiertos pendientes de clasificar y asignar SLA.' },
    { id: 2, label: '2 · OT', count: incidencias.filter((i) => getTramoOfIncidencia(i) === 2).length, tooltip: 'Tickets asignados con Orden de Trabajo emitida al departamento.' },
    { id: 3, label: '3 · I+D', count: incidencias.filter((i) => getTramoOfIncidencia(i) === 3).length, tooltip: 'Incidencias en análisis técnico remoto o pruebas por Soporte I+D.' },
    { id: 4, label: '4 · Campo', count: incidencias.filter((i) => getTramoOfIncidencia(i) === 4).length, tooltip: 'Intervenciones en sitio o reprogramadas tras la primera visita.' },
    { id: 5, label: '5 · Cierre', count: incidencias.filter((i) => getTramoOfIncidencia(i) === 5).length, tooltip: 'Incidencias resueltas pendientes de revisión y cierre comercial.' },
    { id: 6, label: '6 · Post-mortem', count: incidencias.filter((i) => getTramoOfIncidencia(i) === 6).length, tooltip: 'Tickets cerrados con costes y lecciones aprendidas documentadas.' },
  ];

  return (
    <div className="space-y-5">
      {/* Header Bar */}
      <div className="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
        <div>
          <h2 className="text-xl font-bold text-white tracking-tight flex items-center gap-2">
            <AlertCircle className="h-5 w-5 text-teal-400" />
            Flujo de Atención de Incidencias — DataPlus
          </h2>
          <p className="text-xs text-slate-400 mt-0.5">
            Trazabilidad completa Tramos 0–6: Vía directa (≤24h), Triaje P1–P4, Órdenes de Trabajo, Diagnóstico I+D, Campo, Cierre y Post-mortem.
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2">
          <button
            type="button"
            onClick={() => exportIncidenciasCsv(incidencias)}
            className="inline-flex items-center gap-1.5 rounded-lg border border-slate-700 bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold px-3 py-2 text-xs cursor-pointer"
          >
            <Download className="h-3.5 w-3.5" />
            CSV
          </button>
          <button
            type="button"
            onClick={() => setShowViaDirectaModal(true)}
            className="inline-flex items-center gap-1.5 rounded-lg bg-amber-500/20 hover:bg-amber-500/30 border border-amber-500/40 text-amber-300 font-bold px-3.5 py-2 text-xs cursor-pointer"
          >
            <Bolt className="h-3.5 w-3.5" />
            Aviso Vía Directa (30s)
          </button>
          <button
            type="button"
            onClick={() => setShowCreateModal(true)}
            className="inline-flex items-center gap-1.5 rounded-lg bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold px-4 py-2 text-xs shadow-md shadow-teal-500/20 cursor-pointer"
          >
            <Plus className="h-4 w-4" />
            Nuevo Ticket Formal
          </button>
        </div>
      </div>

      {/* KPI Strip */}
      <div className="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-3.5">
          <div className="text-[10px] uppercase text-slate-400 font-semibold">Activas / Total</div>
          <div className="text-xl font-bold font-mono text-white mt-1">
            {stats.abiertas} <span className="text-xs text-slate-500 font-normal">/ {stats.total}</span>
          </div>
        </div>
        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-3.5">
          <div className="text-[10px] uppercase text-slate-400 font-semibold flex items-center gap-1">
            <ShieldAlert className="h-3 w-3 text-amber-400" />
            Vía Directa vs. Formal
          </div>
          <div className="text-xl font-bold font-mono text-amber-300 mt-1">
            {stats.pctViaDirecta}% <span className="text-xs text-teal-400 font-normal">/ {100 - stats.pctViaDirecta}%</span>
          </div>
        </div>
        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-3.5">
          <div className="text-[10px] uppercase text-slate-400 font-semibold flex items-center gap-1">
            <Clock className="h-3 w-3 text-sky-400" />
            Por Formalizar (≤24h)
          </div>
          <div className={`text-xl font-bold font-mono mt-1 ${stats.pendFormalizar > 0 ? 'text-amber-300' : 'text-emerald-400'}`}>
            {stats.pendFormalizar}
          </div>
        </div>
        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-3.5">
          <div className="text-[10px] uppercase text-slate-400 font-semibold flex items-center gap-1">
            <CheckCircle2 className="h-3 w-3 text-emerald-400" />
            Cumplimiento SLA
          </div>
          <div className="text-xl font-bold font-mono text-emerald-400 mt-1">{stats.tasaSla}%</div>
        </div>
        <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-3.5">
          <div className="text-[10px] uppercase text-slate-400 font-semibold flex items-center gap-1">
            <Lightbulb className="h-3 w-3 text-indigo-400" />
            Reincidencias
          </div>
          <div className="text-xl font-bold font-mono text-rose-300 mt-1">{stats.reincidentes}</div>
        </div>
      </div>

      {/* Main View Switcher */}
      <div className="flex flex-wrap items-center gap-2 border-b border-slate-800 pb-2">
        <button
          type="button"
          onClick={() => setMainView('tickets')}
          className={`inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold cursor-pointer ${
            mainView === 'tickets' ? 'bg-teal-500 text-slate-950' : 'bg-slate-900 text-slate-300 border border-slate-800 hover:bg-slate-800'
          }`}
        >
          <AlertCircle className="h-3.5 w-3.5" />
          Bandeja de Incidencias ({incidencias.length})
        </button>
        <button
          type="button"
          onClick={() => setMainView('kanban')}
          className={`inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold cursor-pointer ${
            mainView === 'kanban' ? 'bg-teal-500 text-slate-950' : 'bg-slate-900 text-slate-300 border border-slate-800 hover:bg-slate-800'
          }`}
        >
          <Columns3 className="h-3.5 w-3.5" />
          Seguimiento Kanban
        </button>
        <button
          type="button"
          onClick={() => setMainView('flujo')}
          className={`inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold cursor-pointer ${
            mainView === 'flujo' ? 'bg-teal-500 text-slate-950' : 'bg-slate-900 text-slate-300 border border-slate-800 hover:bg-slate-800'
          }`}
        >
          <GitBranch className="h-3.5 w-3.5" />
          Diagrama y Documentos por Tramo
        </button>
        <button
          type="button"
          onClick={() => setMainView('informe')}
          className={`inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold cursor-pointer ${
            mainView === 'informe' ? 'bg-teal-500 text-slate-950' : 'bg-slate-900 text-slate-300 border border-slate-800 hover:bg-slate-800'
          }`}
        >
          <BarChart3 className="h-3.5 w-3.5" />
          Informe Mensual & Métricas
        </button>
      </div>

      {/* Sub-view: Seguimiento Kanban */}
      {mainView === 'kanban' && (
        <IncidenciasKanbanBoard
          incidencias={incidencias}
          onOpenDetail={(inc) => setSelectedIncidencia(inc)}
          onChangeEstado={(inc, nuevoEstado: IncidentStatus, actorLabel: string) => {
            const nowIso = new Date().toISOString();
            const antLabel = STATUS_META[inc.estado]?.label || inc.estado;
            const newLabel = STATUS_META[nuevoEstado]?.label || nuevoEstado;
            const updated: Incidencia = {
              ...inc,
              estado: nuevoEstado,
              formalizado_en_cg_at:
                nuevoEstado === 'Pendiente' && !inc.formalizado_en_cg_at ? nowIso : inc.formalizado_en_cg_at,
              fecha_asignacion:
                nuevoEstado === 'Asignada' && !inc.fecha_asignacion ? nowIso : inc.fecha_asignacion,
              fecha_resolucion:
                nuevoEstado === 'Resuelta' && !inc.fecha_resolucion ? nowIso : inc.fecha_resolucion,
              fecha_revision_supervisor:
                nuevoEstado === 'Revisada_Supervisor' && !inc.fecha_revision_supervisor
                  ? nowIso
                  : inc.fecha_revision_supervisor,
              fecha_cierre:
                nuevoEstado === 'Cerrada' && !inc.fecha_cierre ? nowIso : inc.fecha_cierre,
              documentos: [
                ...(inc.documentos || []),
                {
                  id: `doc-${Date.now()}`,
                  tramo: STATUS_META[nuevoEstado]?.tramo ?? 1,
                  tipo_documento: 'ticket',
                  titulo: 'Cambio de estado en Kanban',
                  resumen: `${antLabel} → ${newLabel} · Por: ${actorLabel}`,
                  obligatorio: false,
                  creado_por: actorLabel,
                  created_at: nowIso,
                },
              ],
            };
            onUpdateIncidencia(updated);
          }}
        />
      )}

      {/* Sub-view 1: Interactive Flow Diagram & Doc Matrix */}
      {mainView === 'flujo' && (
        <WorkflowDiagramPanel
          incidencias={incidencias}
          onFilterTramo={(t) => {
            setTramoFilter(t);
            setMainView('tickets');
          }}
          onOpenViaDirecta={() => setShowViaDirectaModal(true)}
          onOpenFormal={() => setShowCreateModal(true)}
        />
      )}

      {/* Sub-view 2: Monthly Report */}
      {mainView === 'informe' && <InformeMensualPanel incidencias={incidencias} />}

      {/* Sub-view 3: Ticket Pipeline Table */}
      {mainView === 'tickets' && (
        <div className="space-y-4">
          {/* Tramo Tabs */}
          <div className="flex items-center gap-1.5 overflow-x-auto pb-1">
            {tramoTabs.map((t) => (
              <button
                key={String(t.id)}
                type="button"
                title={t.tooltip}
                onClick={() => setTramoFilter(t.id)}
                className={`inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg border px-2.5 py-1.5 text-[11px] font-semibold cursor-pointer ${
                  tramoFilter === t.id
                    ? 'border-teal-500 bg-teal-500/15 text-teal-300'
                    : 'border-slate-800 bg-slate-900/70 text-slate-400 hover:text-white'
                }`}
              >
                <span>{t.label}</span>
                <span className="rounded bg-slate-950/70 px-1.5 py-0.5 text-[10px] font-mono text-white">
                  {t.count}
                </span>
              </button>
            ))}
          </div>

          {/* Search & Filters */}
          <div className="grid grid-cols-1 sm:grid-cols-4 gap-3 rounded-xl border border-slate-800 bg-slate-900/60 p-3">
            <div className="relative">
              <Search className="absolute left-3 top-2.5 h-3.5 w-3.5 text-slate-400" />
              <input
                type="text"
                placeholder="Buscar código, asunto, cliente..."
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                className="w-full rounded-lg border border-slate-800 bg-slate-950 pl-9 pr-3 py-1.5 text-xs text-slate-200 placeholder-slate-500 focus:border-teal-500 focus:outline-none"
              />
            </div>
            <select
              value={canalFilter}
              onChange={(e) => setCanalFilter(e.target.value)}
              className="rounded-lg border border-slate-800 bg-slate-950 px-2.5 py-1.5 text-xs text-slate-300"
            >
              <option value="todos">Todos los canales</option>
              <option value="formal">Canal Formal (CG)</option>
              <option value="via_directa_dueno">Vía Directa del Dueño</option>
            </select>
            <select
              value={typeFilter}
              onChange={(e) => setTypeFilter(e.target.value)}
              className="rounded-lg border border-slate-800 bg-slate-950 px-2.5 py-1.5 text-xs text-slate-300"
            >
              <option value="todos">Todos los servicios</option>
              {(Object.keys(SERVICE_LABELS) as IncidentType[]).map((s) => (
                <option key={s} value={s}>{SERVICE_LABELS[s]}</option>
              ))}
            </select>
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
          </div>

          {/* Table */}
          <div className="rounded-xl border border-slate-800 bg-slate-900/70 overflow-hidden">
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs">
                <thead className="border-b border-slate-800 bg-slate-950/80 text-[10px] font-semibold text-slate-400 uppercase tracking-wider">
                  <tr>
                    <th className="px-4 py-3">Ticket / Canal</th>
                    <th className="px-4 py-3">Asunto & Cliente</th>
                    <th className="px-4 py-3">Servicio / Dpto.</th>
                    <th className="px-4 py-3">P1–P4 / SLA</th>
                    <th className="px-4 py-3">Tramo / Estado</th>
                    <th className="px-4 py-3">OTs / Docs</th>
                    <th className="px-4 py-3 text-center">Acción</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-800 text-slate-200">
                  {filtered.length > 0 ? (
                    filtered.map((inc) => {
                      const pMeta = PRIORITY_META[inc.prioridad];
                      const sMeta = STATUS_META[inc.estado];
                      const formRem =
                        inc.estado === 'Registro_Diferido' ? formatRemaining(inc.limite_formalizacion_at) : null;
                      const slaRem = !inc.fecha_resolucion ? formatRemaining(inc.fecha_limite) : null;
                      return (
                        <tr key={inc.id} className="hover:bg-slate-800/40 transition-colors">
                          <td className="px-4 py-3 whitespace-nowrap">
                            <div className="font-mono font-bold text-teal-400">{inc.codigo}</div>
                            <span
                              className={`inline-block mt-0.5 rounded px-1.5 py-0.5 text-[9px] font-bold ${
                                inc.canal_entrada === 'via_directa_dueno'
                                  ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30'
                                  : 'bg-slate-800 text-slate-300'
                              }`}
                            >
                              {inc.canal_entrada === 'via_directa_dueno' ? '⚡ Vía directa' : 'Formal CG'}
                            </span>
                          </td>
                          <td className="px-4 py-3 max-w-xs">
                            <div className="font-semibold text-white truncate">{inc.titulo}</div>
                            <div className="text-[11px] text-slate-400 flex items-center gap-1 mt-0.5">
                              <MapPin className="h-3 w-3 shrink-0" />
                              <span className="truncate">
                                {inc.cliente_nombre}
                                {inc.ubicacion_nombre ? ` · ${inc.ubicacion_nombre}` : ''}
                              </span>
                            </div>
                          </td>
                          <td className="px-4 py-3 whitespace-nowrap">
                            <div className="text-[11px] font-semibold text-slate-200">{SERVICE_LABELS[inc.tipo]}</div>
                            <div className="text-[10px] text-slate-400">
                              {inc.departamento_asignado ? DEPARTAMENTO_LABELS[inc.departamento_asignado] : 'Sin asignar'}
                            </div>
                          </td>
                          <td className="px-4 py-3 whitespace-nowrap">
                            <span className={`rounded border px-1.5 py-0.5 text-[10px] font-bold ${pMeta.badge}`}>
                              {pMeta.code} · {pMeta.sla}
                            </span>
                            {formRem ? (
                              <div className={`text-[10px] mt-1 font-mono ${formRem.overdue ? 'text-rose-400 font-bold' : 'text-amber-300'}`}>
                                Formalizar: {formRem.text}
                              </div>
                            ) : inc.fecha_resolucion ? (
                              <div className={`text-[10px] mt-1 ${inc.cumplio_sla === false ? 'text-rose-400' : 'text-emerald-400'}`}>
                                {inc.cumplio_sla === false ? '⚠ SLA excedido' : '✓ SLA cumplido'}
                              </div>
                            ) : slaRem ? (
                              <div className={`text-[10px] mt-1 font-mono ${slaRem.overdue ? 'text-rose-400 font-bold' : 'text-slate-400'}`}>
                                {slaRem.text}
                              </div>
                            ) : null}
                          </td>
                          <td className="px-4 py-3 whitespace-nowrap">
                            <span className={`rounded border px-2 py-0.5 text-[10px] font-semibold ${sMeta.badge}`}>
                              {sMeta.label}
                            </span>
                          </td>
                          <td className="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-slate-300">
                            {inc.ordenes_trabajo?.length || 0} OT · {inc.documentos?.length || 0} doc
                          </td>
                          <td className="px-4 py-3 text-center whitespace-nowrap">
                            <button
                              type="button"
                              onClick={() => setSelectedIncidencia(inc)}
                              className="rounded-lg bg-teal-500/15 hover:bg-teal-500/25 text-teal-300 border border-teal-500/30 px-2.5 py-1 text-[11px] font-bold cursor-pointer"
                            >
                              Gestionar
                            </button>
                          </td>
                        </tr>
                      );
                    })
                  ) : (
                    <tr>
                      <td colSpan={7} className="px-4 py-10 text-center text-slate-400">
                        <p className="text-sm font-medium text-slate-300">Sin incidencias en este tramo.</p>
                        <p className="text-[11px] mt-1">
                          Usa <strong>Aviso Vía Directa (30s)</strong> o <strong>Nuevo Ticket Formal</strong> para iniciar el flujo Tramos 0–6.
                        </p>
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {/* Detail Modal */}
      {selectedIncidencia && (
        <IncidenciaDetailModal
          incidencia={selectedIncidencia}
          onClose={() => setSelectedIncidencia(null)}
          onUpdate={(updated) => {
            setSelectedIncidencia(updated);
            onUpdateIncidencia(updated);
          }}
        />
      )}

      {/* Modal: Aviso Rápido Vía Directa del Dueño (30s) */}
      {showViaDirectaModal && (
        <div
          onClick={() => setShowViaDirectaModal(false)}
          className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm"
        >
          <div
            onClick={(e) => e.stopPropagation()}
            className="w-full max-w-lg rounded-2xl border border-amber-500/40 bg-slate-900 shadow-2xl overflow-hidden"
          >
            <div className="flex items-center justify-between border-b border-slate-800 bg-amber-500/10 px-5 py-3.5">
              <div>
                <h3 className="text-sm font-bold text-amber-300 flex items-center gap-2">
                  <Bolt className="h-4 w-4" />
                  Aviso Rápido · Vía Directa del Dueño
                </h3>
                <p className="text-[10px] text-slate-300 mt-0.5">
                  Formulario de 30 segundos. Centro de Gestión formalizará el ticket en ≤ 24 h.
                </p>
              </div>
              <button type="button" onClick={() => setShowViaDirectaModal(false)} className="text-slate-400 hover:text-white cursor-pointer">
                <X className="h-5 w-5" />
              </button>
            </div>
            <form onSubmit={handleCreateViaDirecta} className="p-5 space-y-3 text-xs">
              <div>
                <div className="flex items-center justify-between mb-1">
                  <label className="text-[10px] uppercase text-slate-400">Cliente</label>
                  {(onAddCliente || onNavigateClientes) && (
                    <button
                      type="button"
                      onClick={() => handleOpenCrearCliente('via_directa')}
                      className="inline-flex items-center gap-1 text-[10px] font-semibold text-teal-400 hover:text-teal-300 cursor-pointer"
                    >
                      <UserPlus className="h-3 w-3" />
                      Crear cliente nuevo
                    </button>
                  )}
                </div>
                <select
                  value={vdClienteId}
                  onChange={(e) => {
                    if (e.target.value === CREATE_CLIENTE_OPTION) {
                      handleOpenCrearCliente('via_directa');
                      return;
                    }
                    setVdClienteId(e.target.value);
                  }}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                >
                  <option value="">-- Escribir cliente manualmente --</option>
                  <option value={CREATE_CLIENTE_OPTION}>＋ Crear nuevo cliente...</option>
                  {clientes.map((c) => (
                    <option key={c.id} value={c.id}>{c.nombre}</option>
                  ))}
                </select>
                {!vdClienteId && (
                  <input
                    type="text"
                    placeholder="Nombre del cliente / sede"
                    value={vdClienteNombreManual}
                    onChange={(e) => setVdClienteNombreManual(e.target.value)}
                    required={!vdClienteId}
                    className="mt-2 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                )}
              </div>
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Servicio</label>
                  <select value={vdTipo} onChange={(e) => setVdTipo(e.target.value as IncidentType)} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200">
                    {(Object.keys(SERVICE_LABELS) as IncidentType[]).map((s) => (
                      <option key={s} value={s}>{SERVICE_LABELS[s]}</option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Recibido por</label>
                  <input type="text" placeholder="Nombre jefe Dpto./espec." value={vdNotificador} onChange={(e) => setVdNotificador(e.target.value)} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200" />
                </div>
              </div>
              <input type="text" required placeholder="Resumen breve de la falla" value={vdTitulo} onChange={(e) => setVdTitulo(e.target.value)} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200" />
              <textarea rows={2} required placeholder="Me llegó por vía directa: descripción literal..." value={vdDescripcion} onChange={(e) => setVdDescripcion(e.target.value)} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200" />
              <label className="inline-flex items-center gap-2 text-slate-300 cursor-pointer">
                <input type="checkbox" checked={vdRetroactiva} onChange={(e) => setVdRetroactiva(e.target.checked)} className="accent-amber-500" />
                <span>Acción ya ejecutada (documentar con OT retroactiva)</span>
              </label>
              <div className="flex justify-end gap-2 pt-2 border-t border-slate-800">
                <button type="button" onClick={() => setShowViaDirectaModal(false)} className="rounded-lg border border-slate-700 bg-slate-800 px-4 py-1.5 text-slate-300 cursor-pointer">
                  Cancelar
                </button>
                <button type="submit" className="rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold px-4 py-1.5 cursor-pointer">
                  Enviar Aviso al CG
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Modal: Nuevo Ticket Formal (Centro de Gestión) */}
      {showCreateModal && (
        <div
          onClick={() => setShowCreateModal(false)}
          className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm"
        >
          <div
            onClick={(e) => e.stopPropagation()}
            className="w-full max-w-2xl max-h-[90vh] flex flex-col rounded-2xl border border-slate-800 bg-slate-900 shadow-2xl overflow-hidden"
          >
            <div className="flex items-center justify-between border-b border-slate-800 bg-slate-950/70 px-5 py-3.5">
              <h3 className="text-sm font-bold text-white flex items-center gap-2">
                <AlertCircle className="h-4 w-4 text-teal-400" />
                Tramo 1 · Registrar Ticket Formal (Centro de Gestión)
              </h3>
              <button type="button" onClick={() => setShowCreateModal(false)} className="text-slate-400 hover:text-white cursor-pointer">
                <X className="h-5 w-5" />
              </button>
            </div>
            <form onSubmit={handleCreateFormal} className="overflow-y-auto p-5 space-y-3 text-xs">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <div className="flex items-center justify-between mb-1">
                    <label className="text-[10px] uppercase text-slate-400">Cliente</label>
                    {(onAddCliente || onNavigateClientes) && (
                      <button
                        type="button"
                        onClick={() => handleOpenCrearCliente('formal')}
                        className="inline-flex items-center gap-1 text-[10px] font-semibold text-teal-400 hover:text-teal-300 cursor-pointer"
                      >
                        <UserPlus className="h-3 w-3" />
                        Crear cliente nuevo
                      </button>
                    )}
                  </div>
                  <select value={clienteId} onChange={(e) => handleClientChange(e.target.value)} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200">
                    <option value="">-- Seleccione o escriba contacto --</option>
                    <option value={CREATE_CLIENTE_OPTION}>＋ Crear nuevo cliente...</option>
                    {clientes.map((c) => (
                      <option key={c.id} value={c.id}>{c.nombre}</option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Origen</label>
                  <select value={origen} onChange={(e) => setOrigen(e.target.value as OrigenIncidencia)} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200">
                    <option value="cliente">Cliente</option>
                    <option value="monitorizacion">Monitorización / Alertas</option>
                    <option value="telefono">Teléfono</option>
                    <option value="correo">Correo electrónico</option>
                    <option value="whatsapp">WhatsApp / Chatwoot</option>
                    <option value="tecnico">Técnico en sitio</option>
                    <option value="dueno">Dueño (canal formalizado)</option>
                  </select>
                </div>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Servicio</label>
                  <select value={tipo} onChange={(e) => setTipo(e.target.value as IncidentType)} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200">
                    {(Object.keys(SERVICE_LABELS) as IncidentType[]).map((s) => (
                      <option key={s} value={s}>{SERVICE_LABELS[s]}</option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Criticidad / SLA</label>
                  <select value={prioridad} onChange={(e) => setPrioridad(e.target.value as Priority)} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200">
                    {(['Critica', 'Alta', 'Media', 'Baja'] as Priority[]).map((p) => (
                      <option key={p} value={p}>{PRIORITY_META[p].code} · {PRIORITY_META[p].label} ({PRIORITY_META[p].sla})</option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Departamento</label>
                  <select value={departamento} onChange={(e) => setDepartamento(e.target.value as DepartamentoIncidencia)} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200">
                    {(Object.keys(DEPARTAMENTO_LABELS) as DepartamentoIncidencia[]).map((d) => (
                      <option key={d} value={d}>{DEPARTAMENTO_LABELS[d]}</option>
                    ))}
                  </select>
                </div>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="text" placeholder="Sede / Ubicación" value={ubicacionNombre} onChange={(e) => setUbicacionNombre(e.target.value)} className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200" />
                <input type="text" placeholder="Contacto en sitio" value={contactoLocal} onChange={(e) => setContactoLocal(e.target.value)} className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200" />
                <input type="text" placeholder="Ventana horaria (09:00-15:00)" value={ventanaHoraria} onChange={(e) => setVentanaHoraria(e.target.value)} className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200" />
              </div>
              <input type="text" required placeholder="Asunto / Título de la falla" value={titulo} onChange={(e) => setTitulo(e.target.value)} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200" />
              <textarea rows={2} required placeholder="Descripción literal del síntoma..." value={descripcion} onChange={(e) => setDescripcion(e.target.value)} className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200" />
              <label className="inline-flex items-center gap-2 text-slate-300 cursor-pointer">
                <input type="checkbox" checked={requiereDiag} onChange={(e) => setRequiereDiag(e.target.checked)} className="accent-indigo-500" />
                <span>Requiere diagnóstico técnico previo en Soporte I+D</span>
              </label>
              <div className="flex justify-end gap-2 pt-3 border-t border-slate-800">
                <button type="button" onClick={() => setShowCreateModal(false)} className="rounded-lg border border-slate-700 bg-slate-800 px-4 py-1.5 text-slate-300 cursor-pointer">
                  Cancelar
                </button>
                <button type="submit" className="rounded-lg bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold px-5 py-1.5 cursor-pointer">
                  Abrir Ticket Formal
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Modal: Crear Nuevo Cliente rápido (sin perder los datos de la incidencia) */}
      {quickClientTarget && (
        <div
          onClick={() => setQuickClientTarget(null)}
          className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/85 p-4 backdrop-blur-sm"
        >
          <div
            onClick={(e) => e.stopPropagation()}
            className="w-full max-w-lg rounded-2xl border border-teal-500/40 bg-slate-900 shadow-2xl overflow-hidden"
          >
            <div className="flex items-center justify-between border-b border-slate-800 bg-teal-500/10 px-5 py-3.5">
              <div>
                <h3 className="text-sm font-bold text-teal-300 flex items-center gap-2">
                  <UserPlus className="h-4 w-4" />
                  Crear Nuevo Cliente
                </h3>
                <p className="text-[10px] text-slate-300 mt-0.5">
                  Se guardará en el sistema y quedará seleccionado automáticamente en esta incidencia.
                </p>
              </div>
              <button type="button" onClick={() => setQuickClientTarget(null)} className="text-slate-400 hover:text-white cursor-pointer">
                <X className="h-5 w-5" />
              </button>
            </div>
            <form onSubmit={handleCreateQuickCliente} className="p-5 space-y-3 text-xs">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Tipo de persona</label>
                  <select
                    value={qcTipoPersona}
                    onChange={(e) => setQcTipoPersona(e.target.value as 'juridica' | 'natural')}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  >
                    <option value="juridica">Jurídica (Empresa / Negocio)</option>
                    <option value="natural">Natural (Particular)</option>
                  </select>
                </div>
                <div>
                  <label className="block text-[10px] uppercase text-slate-400 mb-1">Teléfono principal</label>
                  <input
                    type="tel"
                    placeholder="Ej: 52345678"
                    value={qcTelefono}
                    onChange={(e) => setQcTelefono(e.target.value)}
                    className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                  />
                </div>
              </div>
              <div>
                <label className="block text-[10px] uppercase text-slate-400 mb-1">Nombre / Razón social *</label>
                <input
                  type="text"
                  required
                  placeholder="Ej: Restaurante El Mirador / Juan Pérez"
                  value={qcNombre}
                  onChange={(e) => setQcNombre(e.target.value)}
                  className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                />
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <input
                  type="text"
                  placeholder="Nombre comercial (opcional)"
                  value={qcNombreComercial}
                  onChange={(e) => setQcNombreComercial(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                />
                <input
                  type="email"
                  placeholder="Correo electrónico (opcional)"
                  value={qcEmail}
                  onChange={(e) => setQcEmail(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                />
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <input
                  type="text"
                  placeholder="Primera sede / ubicación (opcional)"
                  value={qcUbicacionNombre}
                  onChange={(e) => setQcUbicacionNombre(e.target.value)}
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                />
                <select
                  value={qcUbicacionTipo}
                  onChange={(e) => setQcUbicacionTipo(e.target.value as 'negocio' | 'residencial')}
                  className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
                >
                  <option value="negocio">Sede: Negocio</option>
                  <option value="residencial">Sede: Residencia</option>
                </select>
              </div>
              <input
                type="text"
                placeholder="Dirección (opcional)"
                value={qcDireccion}
                onChange={(e) => setQcDireccion(e.target.value)}
                className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-200"
              />
              <div className="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-800">
                {onNavigateClientes ? (
                  <button
                    type="button"
                    onClick={() => {
                      setQuickClientTarget(null);
                      setShowCreateModal(false);
                      setShowViaDirectaModal(false);
                      onNavigateClientes();
                    }}
                    className="inline-flex items-center gap-1 text-[11px] font-semibold text-sky-400 hover:text-sky-300 cursor-pointer"
                  >
                    <ExternalLink className="h-3.5 w-3.5" />
                    Ir al módulo de Clientes
                  </button>
                ) : (
                  <span />
                )}
                <div className="flex items-center gap-2">
                  <button
                    type="button"
                    onClick={() => setQuickClientTarget(null)}
                    className="rounded-lg border border-slate-700 bg-slate-800 px-4 py-1.5 text-slate-300 cursor-pointer"
                  >
                    Cancelar
                  </button>
                  <button
                    type="submit"
                    className="rounded-lg bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold px-4 py-1.5 cursor-pointer"
                  >
                    Crear y seleccionar
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};
