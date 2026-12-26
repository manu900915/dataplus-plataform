import {
  ChecklistItem,
  DepartamentoIncidencia,
  Incidencia,
  IncidentStatus,
  IncidentType,
  Priority,
} from '../../types';

export const SLA_HOURS: Record<Priority, number> = {
  Critica: 1, // P1 (Crítico): ≤ 1 h
  Alta: 4,    // P2 (Alto): ≤ 4 h
  Media: 24,  // P3 (Medio): ≤ 24 h
  Baja: 72,   // P4 (Bajo): ≤ 72 h
};

export const PRIORITY_META: Record<Priority, { code: string; label: string; sla: string; desc: string; badge: string }> = {
  Critica: {
    code: 'P1',
    label: 'Crítico',
    sla: '≤ 1 h',
    desc: 'Sistema caído en sede con operación activa',
    badge: 'bg-rose-500/20 text-rose-300 border-rose-500/40',
  },
  Alta: {
    code: 'P2',
    label: 'Alto',
    sla: '≤ 4 h',
    desc: 'Degradación parcial o riesgo de seguridad',
    badge: 'bg-amber-500/20 text-amber-300 border-amber-500/40',
  },
  Media: {
    code: 'P3',
    label: 'Medio',
    sla: '≤ 24 h',
    desc: 'Incidencia sin impacto operativo inmediato',
    badge: 'bg-sky-500/20 text-sky-300 border-sky-500/40',
  },
  Baja: {
    code: 'P4',
    label: 'Bajo',
    sla: '≤ 72 h',
    desc: 'Consulta / mejora',
    badge: 'bg-slate-700/80 text-slate-300 border-slate-600',
  },
};

export const STATUS_META: Record<IncidentStatus, { label: string; tramo: number; badge: string }> = {
  Registro_Diferido: {
    label: '0 · Vía Directa (≤24h)',
    tramo: 0,
    badge: 'bg-amber-500/20 text-amber-300 border-amber-500/40',
  },
  Pendiente: {
    label: '1 · Triaje CG',
    tramo: 1,
    badge: 'bg-slate-700/80 text-slate-200 border-slate-600',
  },
  Asignada: {
    label: '2 · OT Emitida',
    tramo: 2,
    badge: 'bg-sky-500/20 text-sky-300 border-sky-500/40',
  },
  En_Diagnostico: {
    label: '3 · Diagnóstico I+D',
    tramo: 3,
    badge: 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40',
  },
  En_Progreso: {
    label: '4 · Campo',
    tramo: 4,
    badge: 'bg-teal-500/20 text-teal-300 border-teal-500/40',
  },
  En_Espera: {
    label: '4 · Reprogramada',
    tramo: 4,
    badge: 'bg-orange-500/20 text-orange-300 border-orange-500/40',
  },
  Resuelta: {
    label: '5 · Por Revisar',
    tramo: 5,
    badge: 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40',
  },
  Revisada_Supervisor: {
    label: '5 · VºBº Sup.',
    tramo: 5,
    badge: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
  },
  Cerrada: {
    label: '6 · Cerrada',
    tramo: 6,
    badge: 'bg-emerald-600/25 text-emerald-200 border-emerald-500/40',
  },
  Cancelada: {
    label: 'Cancelada',
    tramo: 5,
    badge: 'bg-rose-500/15 text-rose-400 border-rose-500/30',
  },
};

export const DEPARTAMENTO_LABELS: Record<DepartamentoIncidencia, string> = {
  Centro_Gestion: 'Centro de Gestión',
  Soporte_ID: 'Soporte I+D',
  Operacion_Instalaciones: 'Operación e Instalaciones',
};

export const SERVICE_LABELS: Record<IncidentType, string> = {
  CCTV: 'CCTV',
  SACI: 'SACI',
  Alarma: 'Alarma',
  Control_Acceso: 'Control de Acceso',
  Redes: 'Redes',
  Gestion_Remota: 'Gestión Remota',
};

export const DOC_MATRIX: Array<{
  tramo: number;
  nombre: string;
  responsable: string;
  documentos: string[];
  obligatorio: string;
}> = [
  {
    tramo: 0,
    nombre: 'Entrada / Vía Directa',
    responsable: 'Cualquiera (CG / Jefe Dpto.)',
    documentos: ['Registro de entrada', 'Notificación de vía directa (≤24h al CG)'],
    obligatorio: 'Sí',
  },
  {
    tramo: 1,
    nombre: 'Registro y Triaje',
    responsable: 'Centro de Gestión',
    documentos: ['Ticket (ID único + SLA P1–P4)', 'Ficha cliente/sede/equipo', 'Evidencia adjunta', 'Matriz de clasificación'],
    obligatorio: 'Sí',
  },
  {
    tramo: 2,
    nombre: 'Distribución',
    responsable: 'Centro de Gestión → Dpto.',
    documentos: ['Orden de Trabajo (OT)', 'Paquete de contexto', 'Acuse de recibo'],
    obligatorio: 'Sí',
  },
  {
    tramo: 3,
    nombre: 'Diagnóstico',
    responsable: 'Soporte I+D',
    documentos: ['Informe de diagnóstico', 'Registro pruebas/logs', 'Propuesta de solución', 'OT derivada a campo'],
    obligatorio: 'Si aplica',
  },
  {
    tramo: 4,
    nombre: 'Intervención en Campo',
    responsable: 'Operación e Instalaciones',
    documentos: ['OT firmada', 'Checklist', 'Materiales/seriales', 'Fotos antes/después', 'Acta conformidad', 'Causa raíz parcial (si reprog.)'],
    obligatorio: 'Si aplica',
  },
  {
    tramo: 5,
    nombre: 'Cierre',
    responsable: 'Centro de Gestión',
    documentos: ['Informe final resolución', 'Confirmación del cliente', 'Actualización historial', 'Registro tiempo y costes'],
    obligatorio: 'Sí',
  },
  {
    tramo: 6,
    nombre: 'Post-mortem y Mejora',
    responsable: 'Soporte I+D + CG',
    documentos: ['Ficha lección aprendida', 'Actualización KB', 'Propuesta mejora', 'Informe mensual'],
    obligatorio: 'Recomendado',
  },
];

export const DOC_TYPE_LABELS: Record<string, string> = {
  registro_entrada: 'Registro de Entrada',
  notificacion_via_directa: 'Notificación Vía Directa',
  ticket: 'Ticket de Incidencia',
  ficha_cliente: 'Ficha Cliente / Sede / Equipo',
  evidencia: 'Evidencia Adjunta',
  ot: 'Orden de Trabajo (OT)',
  paquete_contexto: 'Paquete de Contexto',
  acuse_recibo: 'Acuse de Recibo',
  informe_diagnostico: 'Informe de Diagnóstico',
  propuesta_solucion: 'Propuesta de Solución',
  ot_firmada: 'OT Firmada por Cliente',
  checklist: 'Checklist de Intervención',
  registro_materiales: 'Registro de Materiales',
  fotos_antes: 'Fotos Antes',
  fotos_despues: 'Fotos Después',
  acta_conformidad: 'Acta de Conformidad',
  causa_raiz_parcial: 'Causa Raíz Parcial',
  informe_final: 'Informe Final',
  confirmacion_cliente: 'Confirmación Cliente',
  leccion_aprendida: 'Lección Aprendida',
  kb_articulo: 'Base de Conocimiento (KB)',
  propuesta_mejora: 'Propuesta de Mejora',
};

export function getDefaultChecklist(tipo: IncidentType): ChecklistItem[] {
  let pasos: string[];
  switch (tipo) {
    case 'CCTV':
      pasos = [
        'Verificar alimentación y voltaje en cámaras / DVR / NVR',
        'Revisar discos duros y estado de grabación continua',
        'Inspeccionar conectores RJ45 / BNC, cableado y puertos PoE',
        'Validar acceso remoto por app y respaldo de red',
        'Comprobar enfoque, ángulo e iluminación nocturna IR',
      ];
      break;
    case 'SACI':
    case 'Alarma':
      pasos = [
        'Revisar alimentación principal, batería de respaldo y fusibles',
        'Probar sensores PIR, magnéticos y perimetrales por zona',
        'Validar sirena, transmisor y enlace con central/app',
        'Verificar registro de eventos y ausencia de falsas alarmas',
        'Prueba de armado / desarmado con responsable en sitio',
      ];
      break;
    case 'Control_Acceso':
      pasos = [
        'Verificar alimentación de controladora, cerraduras y fuente',
        'Probar lectores biométricos / RFID y pulsadores de salida',
        'Validar sincronización de usuarios/horarios en software',
        'Comprobar apertura de emergencia y respaldo eléctrico',
      ];
      break;
    case 'Redes':
    case 'Gestion_Remota':
      pasos = [
        'Verificar enlace WAN/LTE, señal y saldo de SIM',
        'Revisar tablas de enrutamiento, túnel VPN y firewall',
        'Ejecutar pruebas de ping, latencia y pérdida de paquetes',
        'Validar respaldo de configuración y monitoreo remoto',
      ];
      break;
    default:
      pasos = [
        'Inspección física inicial y alimentación',
        'Reproducción de la falla',
        'Aplicación de corrección / reemplazo',
        'Pruebas integrales con el cliente',
      ];
  }
  return pasos.map((paso) => ({ paso, completado: false, notas: '' }));
}

export function getTramoOfIncidencia(inc: Incidencia): number {
  if (inc.postmortem_completado) return 6;
  return STATUS_META[inc.estado]?.tramo ?? 1;
}

export function formatRemaining(targetIso?: string): { text: string; overdue: boolean; hoursLeft: number } | null {
  if (!targetIso) return null;
  const diffMs = new Date(targetIso).getTime() - Date.now();
  const absMin = Math.round(Math.abs(diffMs) / 60000);
  const h = Math.floor(absMin / 60);
  const m = absMin % 60;
  const txt = h > 0 ? `${h}h ${m}m` : `${m}m`;
  return {
    text: diffMs < 0 ? `Vencida hace ${txt}` : `Quedan ${txt}`,
    overdue: diffMs < 0,
    hoursLeft: diffMs / 3600000,
  };
}

export function exportIncidenciasCsv(incidencias: Incidencia[]): void {
  const headers = [
    'Codigo',
    'Canal_Entrada',
    'Origen',
    'Servicio',
    'Prioridad',
    'SLA_Horas',
    'Estado',
    'Departamento',
    'Cliente',
    'Sede',
    'Titulo',
    'Tecnico',
    'OTs_Emitidas',
    'Primera_Visita',
    'Reincidente',
    'Horas_CG',
    'Horas_ID',
    'Horas_Ops',
    'Gasto_Transporte',
    'Gasto_Almuerzo',
    'Costo_Materiales',
    'Monto_Facturado',
    'SLA_Cumplido',
    'PostMortem',
    'Fecha_Reporte',
    'Fecha_Resolucion',
  ];

  const escape = (v: unknown) => {
    const str = String(v ?? '').replace(/"/g, '""');
    return `"${str}"`;
  };

  const rows = incidencias.map((i) => [
    i.codigo,
    i.canal_entrada === 'via_directa_dueno' ? 'Via Directa Dueno' : 'Canal Formal CG',
    i.origen_incidencia || 'cliente',
    i.tipo,
    PRIORITY_META[i.prioridad]?.code || i.prioridad,
    SLA_HOURS[i.prioridad] ?? 24,
    i.estado,
    i.departamento_asignado || '',
    i.cliente_nombre,
    i.ubicacion_nombre || '',
    i.titulo,
    i.tecnico_nombre || '',
    i.ordenes_trabajo?.length || 0,
    i.resuelta_primera_visita === undefined ? '' : i.resuelta_primera_visita ? 'Si' : 'No',
    i.es_reincidente ? 'Si' : 'No',
    i.horas_centro_gestion || 0,
    i.horas_soporte_id || 0,
    i.horas_operaciones || 0,
    i.gasto_transporte || 0,
    i.gasto_almuerzo || 0,
    i.costo_estimado || 0,
    i.monto_facturado || 0,
    i.cumplio_sla === undefined ? '' : i.cumplio_sla ? 'Si' : 'No',
    i.postmortem_completado ? 'Si' : 'No',
    i.fecha_reporte,
    i.fecha_resolucion || '',
  ]);

  const csv = [headers.join(','), ...rows.map((r) => r.map(escape).join(','))].join('\n');
  const blob = new Blob([`\uFEFF${csv}`], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `incidencias_dataplus_${new Date().toISOString().slice(0, 10)}.csv`;
  a.click();
  URL.revokeObjectURL(url);
}
