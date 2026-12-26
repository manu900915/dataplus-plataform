import { jsPDF } from 'jspdf';
import { Incidencia, OrdenTrabajo } from '../../types';
import { DEPARTAMENTO_LABELS, OT_CHECKLIST_FASES, PRIORITY_META, SERVICE_LABELS } from './workflowHelpers';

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

const safeOtName = (ot: OrdenTrabajo) =>
  (ot.numero_ot || 'OT').replace(/[^A-Za-z0-9\-_]/g, '_') + '.pdf';

const escapeHtml = (value: string) =>
  value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

const buildSavedChecklistMap = (inc: Incidencia) => {
  const map = new Map<string, { completado: boolean; notas: string }>();
  (inc.checklist_intervencion || []).forEach((item) => {
    const key = (item.paso || '').trim().toLowerCase();
    if (key) {
      map.set(key, { completado: Boolean(item.completado), notas: item.notas || '' });
    }
  });
  return map;
};

/**
 * Descarga la Orden de Trabajo en 2 hojas PDF reales usando jsPDF.
 * Hoja 1: Datos, Asignación, Alcance y Checklist por fases (Antes / Durante / Cierre).
 * Hoja 2: Registro de Materiales (14 filas), Resultado, Nota del responsable técnico y Firmas.
 */
export function downloadOtPdf(inc: Incidencia, ot: OrdenTrabajo): void {
  const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'letter' });
  const pageW = doc.internal.pageSize.getWidth();
  const margin = 13;
  const contentW = pageW - margin * 2;
  let y = 14;

  const sectionHeader = (title: string) => {
    doc.setFillColor(15, 23, 42);
    doc.rect(margin, y, contentW, 5.8, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(8);
    doc.text(title.toUpperCase(), margin + 2.5, y + 4);
    doc.setTextColor(15, 23, 42);
    y += 5.8;
  };

  const kvRow = (pairs: Array<{ label: string; value: string; w: number }>, minH = 9) => {
    let x = margin;
    doc.setDrawColor(203, 213, 225);
    let maxLines = 1;
    const wrapped = pairs.map((p) => {
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(8);
      const lines = doc.splitTextToSize(p.value || '—', p.w - 3.5) as string[];
      if (lines.length > maxLines) maxLines = lines.length;
      return lines;
    });
    const rowH = Math.max(minH, 4.8 + maxLines * 3.5);
    pairs.forEach((p, idx) => {
      doc.rect(x, y, p.w, rowH);
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(6);
      doc.setTextColor(100, 116, 139);
      doc.text(p.label.toUpperCase(), x + 2, y + 2.9);
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(8);
      doc.setTextColor(15, 23, 42);
      doc.text(wrapped[idx], x + 2, y + 6.3);
      x += p.w;
    });
    y += rowH;
  };

  const drawFooter = () => {
    doc.setDrawColor(203, 213, 225);
    doc.line(margin, 267, pageW - margin, 267);
    doc.setFontSize(6.8);
    doc.setTextColor(100, 116, 139);
    doc.text(
      `Dataplus S.R.L. · Trazabilidad de Incidencias · ${ot.numero_ot} / ${inc.codigo} · Generado: ${new Date().toLocaleString()}`,
      margin,
      271
    );
  };

  // ════════════════════════════════════════════════════════════════
  // HOJA 1
  // ════════════════════════════════════════════════════════════════
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(18);
  doc.setTextColor(2, 132, 199);
  doc.text('Dataplus', margin, y + 3.5);
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(7.5);
  doc.setTextColor(100, 116, 139);
  doc.text('Dataplus S.R.L. · Soluciones Tecnológicas · Atención de Incidencias', margin, y + 8.5);

  const boxW = 74;
  const boxX = pageW - margin - boxW;
  doc.setFillColor(248, 250, 252);
  doc.setDrawColor(15, 23, 42);
  doc.rect(boxX, y - 3.5, boxW, 16, 'FD');
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(6.8);
  doc.setTextColor(71, 85, 105);
  doc.text('ORDEN DE TRABAJO (OT) · HOJA 1 DE 2', boxX + boxW - 2.5, y + 0.2, { align: 'right' });
  doc.setFontSize(12.5);
  doc.setTextColor(15, 23, 42);
  doc.text(ot.numero_ot, boxX + boxW - 2.5, y + 5.8, { align: 'right' });
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(7);
  doc.text(
    `${ESTADO_OT_LABELS[ot.estado_ot] || ot.estado_ot} · Ticket: ${inc.codigo}`,
    boxX + boxW - 2.5,
    y + 10.2,
    { align: 'right' }
  );

  y += 14.5;
  doc.setDrawColor(14, 165, 233);
  doc.setLineWidth(0.7);
  doc.line(margin, y, pageW - margin, y);
  doc.setLineWidth(0.2);
  y += 3.5;

  // 1. Cliente y Sede
  sectionHeader('1. Datos del Cliente, Sede y Servicio Afectado');
  const pMeta = PRIORITY_META[inc.prioridad];
  kvRow([
    { label: 'Cliente', value: inc.cliente_nombre, w: contentW * 0.48 },
    { label: 'Sede / Ubicación', value: inc.ubicacion_nombre || 'Sede Principal', w: contentW * 0.30 },
    { label: 'Criticidad / SLA', value: `${pMeta.code} · ${pMeta.label} (${pMeta.sla})`, w: contentW * 0.22 },
  ]);
  kvRow([
    { label: 'Dirección', value: inc.direccion_incidencia || 'Por confirmar en sitio', w: contentW * 0.68 },
    { label: 'Ventana Horaria', value: ot.ventana_horaria || inc.ventana_horaria || 'A coordinar', w: contentW * 0.32 },
  ]);
  kvRow([
    { label: 'Contacto en Sitio', value: ot.contacto_sitio || inc.contacto_local || 'N/A', w: contentW * 0.40 },
    { label: 'Teléfono en Sitio', value: ot.telefono_sitio || inc.telefono_local || 'N/A', w: contentW * 0.30 },
    { label: 'Servicio', value: SERVICE_LABELS[inc.tipo] || inc.tipo, w: contentW * 0.30 },
  ]);
  y += 3;

  // 2. Asignación y Control
  sectionHeader('2. Asignación, Tipo de OT y Acuse de Recibo');
  kvRow([
    { label: 'Tipo de OT', value: TIPO_OT_LABELS[ot.tipo_ot] || ot.tipo_ot, w: contentW * 0.30 },
    { label: 'Departamento Destino', value: DEPARTAMENTO_LABELS[ot.departamento_destino] || ot.departamento_destino, w: contentW * 0.34 },
    { label: 'Especialista / Técnico', value: ot.especialista_nombre || 'Sin asignar', w: contentW * 0.36 },
  ]);
  kvRow([
    {
      label: 'SLA Objetivo',
      value: ot.sla_objetivo_at ? new Date(ot.sla_objetivo_at).toLocaleString() : 'Por definir',
      w: contentW * 0.34,
    },
    {
      label: 'Acuse de Recibo',
      value: ot.acuse_recibo_at
        ? `${new Date(ot.acuse_recibo_at).toLocaleString()} (${ot.acuse_recibo_por || 'Resp.'})`
        : 'Pendiente de acuse',
      w: contentW * 0.38,
    },
    {
      label: 'Inicio / Fin Visita',
      value: '___/___  __:__ - __:__',
      w: contentW * 0.28,
    },
  ]);
  y += 3;

  // 3. Alcance
  sectionHeader('3. Incidencia Reportada y Alcance Técnico');
  kvRow([{ label: `Asunto (${inc.codigo})`, value: `${inc.titulo}${inc.descripcion ? ` — ${inc.descripcion}` : ''}`, w: contentW }]);
  kvRow([{ label: 'Alcance / Instrucciones de la OT', value: ot.alcance, w: contentW }]);
  if (ot.contexto_equipo) {
    kvRow([{ label: 'Paquete de Contexto (Historial, Accesos, Planos)', value: ot.contexto_equipo, w: contentW }]);
  }
  y += 3;

  // 4. Checklist por fases (Antes / Durante / Cierre)
  sectionHeader('4. Checklist de Intervención');
  const savedMap = buildSavedChecklistMap(inc);
  doc.setFillColor(226, 232, 240);
  doc.setDrawColor(148, 163, 184);
  doc.rect(margin, y, contentW * 0.08, 5.5, 'FD');
  doc.rect(margin + contentW * 0.08, y, contentW * 0.56, 5.5, 'FD');
  doc.rect(margin + contentW * 0.64, y, contentW * 0.36, 5.5, 'FD');
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(7);
  doc.text('OK', margin + contentW * 0.04, y + 3.8, { align: 'center' });
  doc.text('PUNTO DE VERIFICACIÓN', margin + contentW * 0.08 + 2, y + 3.8);
  doc.text('OBSERVACIONES', margin + contentW * 0.64 + 2, y + 3.8);
  y += 5.5;

  OT_CHECKLIST_FASES.forEach((grupo) => {
    doc.setFillColor(224, 242, 254);
    doc.setDrawColor(148, 163, 184);
    doc.rect(margin, y, contentW, 5.4, 'FD');
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(7.5);
    doc.setTextColor(7, 89, 133);
    doc.text(grupo.fase.toUpperCase(), margin + 2.2, y + 3.7);
    doc.setTextColor(15, 23, 42);
    y += 5.4;

    grupo.pasos.forEach((pasoLabel) => {
      const match = savedMap.get(pasoLabel.trim().toLowerCase());
      const rowH = 6.2;
      doc.setDrawColor(203, 213, 225);
      doc.rect(margin, y, contentW * 0.08, rowH);
      doc.rect(margin + contentW * 0.08, y, contentW * 0.56, rowH);
      doc.rect(margin + contentW * 0.64, y, contentW * 0.36, rowH);

      // checkbox
      const cbSize = 3;
      const cbX = margin + (contentW * 0.08 - cbSize) / 2;
      const cbY = y + (rowH - cbSize) / 2;
      doc.setDrawColor(51, 65, 85);
      doc.rect(cbX, cbY, cbSize, cbSize);
      if (match?.completado) {
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(7);
        doc.text('X', cbX + 1.5, cbY + 2.4, { align: 'center' });
      }
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(7.8);
      doc.text(pasoLabel, margin + contentW * 0.08 + 2, y + 4.2);
      if (match?.notas) {
        doc.text(match.notas.slice(0, 38), margin + contentW * 0.64 + 2, y + 4.2);
      }
      y += rowH;
    });
  });

  drawFooter();

  // ════════════════════════════════════════════════════════════════
  // HOJA 2
  // ════════════════════════════════════════════════════════════════
  doc.addPage();
  y = 14;

  // Repeat compact header
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(10);
  doc.setTextColor(2, 132, 199);
  doc.text('Dataplus S.R.L.', margin, y + 2);
  doc.setTextColor(15, 23, 42);
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(8.2);
  doc.text(` · OT: ${ot.numero_ot} · Ticket: ${inc.codigo} · Cliente: ${inc.cliente_nombre}`, margin + 27, y + 2);
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(7.5);
  doc.setTextColor(100, 116, 139);
  doc.text('HOJA 2 DE 2', pageW - margin, y + 2, { align: 'right' });
  y += 4.5;
  doc.setDrawColor(14, 165, 233);
  doc.setLineWidth(0.6);
  doc.line(margin, y, pageW - margin, y);
  doc.setLineWidth(0.2);
  y += 4.5;

  // 5. Registro de Materiales y Repuestos Utilizados (14 filas)
  sectionHeader('5. Registro de Materiales y Repuestos Utilizados');
  const colNum = contentW * 0.06;
  const colDesc = contentW * 0.44;
  const colSer = contentW * 0.24;
  const colCant = contentW * 0.11;
  const colCost = contentW * 0.15;

  doc.setFillColor(226, 232, 240);
  doc.setDrawColor(148, 163, 184);
  doc.rect(margin, y, colNum, 6, 'FD');
  doc.rect(margin + colNum, y, colDesc, 6, 'FD');
  doc.rect(margin + colNum + colDesc, y, colSer, 6, 'FD');
  doc.rect(margin + colNum + colDesc + colSer, y, colCant, 6, 'FD');
  doc.rect(margin + colNum + colDesc + colSer + colCant, y, colCost, 6, 'FD');
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(7);
  doc.setTextColor(15, 23, 42);
  doc.text('#', margin + colNum / 2, y + 4, { align: 'center' });
  doc.text('DESCRIPCIÓN / MATERIAL / REPUESTO', margin + colNum + 2, y + 4);
  doc.text('SERIAL / CÓDIGO', margin + colNum + colDesc + 2, y + 4);
  doc.text('CANT.', margin + colNum + colDesc + colSer + colCant / 2, y + 4, { align: 'center' });
  doc.text('COSTO UNIT.', margin + contentW - 2, y + 4, { align: 'right' });
  y += 6;

  const mats = inc.materiales_usados || [];
  const totalMatRows = Math.max(14, mats.length);
  for (let i = 0; i < totalMatRows; i++) {
    const m = mats[i];
    const rowH = 8.2;
    doc.setDrawColor(203, 213, 225);
    doc.rect(margin, y, colNum, rowH);
    doc.rect(margin + colNum, y, colDesc, rowH);
    doc.rect(margin + colNum + colDesc, y, colSer, rowH);
    doc.rect(margin + colNum + colDesc + colSer, y, colCant, rowH);
    doc.rect(margin + colNum + colDesc + colSer + colCant, y, colCost, rowH);
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(7.5);
    doc.setTextColor(100, 116, 139);
    doc.text(String(i + 1), margin + colNum / 2, y + 5.2, { align: 'center' });
    doc.setTextColor(15, 23, 42);
    if (m) {
      doc.setFontSize(8);
      doc.text(String(m.nombre || '').slice(0, 48), margin + colNum + 2, y + 5.2);
      doc.text(String(m.serial || '—').slice(0, 22), margin + colNum + colDesc + 2, y + 5.2);
      doc.text(String(m.cantidad ?? 1), margin + colNum + colDesc + colSer + colCant / 2, y + 5.2, { align: 'center' });
      doc.text(
        m.costo_unitario != null ? Number(m.costo_unitario).toFixed(2) : '—',
        margin + contentW - 2,
        y + 5.2,
        { align: 'right' }
      );
    }
    y += rowH;
  }
  y += 4;

  // 6. Resultado de la visita / Escalamiento
  sectionHeader('6. Resultado de la Visita / Escalamiento o Reprogramación');
  doc.setDrawColor(203, 213, 225);
  doc.rect(margin, y, contentW, 8.5);
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(8);
  doc.text('¿Resuelto en primera visita?', margin + 2.5, y + 5.4);
  doc.setFont('helvetica', 'normal');
  doc.text('[   ] SÍ        [   ] NO (Requiere reprogramación / escalamiento)', margin + 46, y + 5.4);
  y += 8.5;
  if (ot.causa_raiz_parcial || ot.plan_accion || ot.motivo_reprogramacion) {
    kvRow([
      { label: 'Causa Raíz Parcial', value: ot.causa_raiz_parcial || '—', w: contentW * 0.5 },
      { label: 'Plan de Acción / Próxima Visita', value: ot.plan_accion || '—', w: contentW * 0.5 },
    ]);
    if (ot.motivo_reprogramacion) {
      kvRow([{ label: 'Justificación de Reprogramación', value: ot.motivo_reprogramacion, w: contentW }]);
    }
  }
  y += 4;

  // 7. Nota del responsable técnico
  sectionHeader('7. Nota del Responsable Técnico');
  const notaBoxH = 44;
  doc.setDrawColor(203, 213, 225);
  doc.rect(margin, y, contentW, notaBoxH);
  doc.setDrawColor(148, 163, 184);
  for (let l = 1; l <= 5; l++) {
    const ly = y + l * 7.2;
    doc.line(margin + 3, ly, pageW - margin - 3, ly);
  }
  y += notaBoxH + 8;

  // 8. Firmas
  const sigW = (contentW - 8) / 2;
  doc.setDrawColor(203, 213, 225);
  doc.rect(margin, y, sigW, 28);
  doc.rect(margin + sigW + 8, y, sigW, 28);
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(7);
  doc.setTextColor(100, 116, 139);
  doc.text('POR DATAPLUS S.R.L. (TÉCNICO / ESPECIALISTA)', margin + 3, y + 4.5);
  doc.text('CONFORMIDAD CLIENTE / RESPONSABLE EN SITIO', margin + sigW + 11, y + 4.5);
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(8.2);
  doc.setTextColor(15, 23, 42);
  doc.text(`Nombre: ${ot.especialista_nombre || '________________________'}`, margin + 3, y + 9.5);
  doc.text(`Nombre: ${ot.firma_cliente_nombre || '________________________'}`, margin + sigW + 11, y + 9.5);
  doc.setDrawColor(51, 65, 85);
  doc.line(margin + 6, y + 21.5, margin + sigW - 6, y + 21.5);
  doc.line(margin + sigW + 14, y + 21.5, margin + sigW * 2 + 2, y + 21.5);
  doc.setFontSize(7);
  doc.setTextColor(71, 85, 105);
  doc.text('Firma y Fecha', margin + sigW / 2, y + 25.5, { align: 'center' });
  doc.text(
    ot.firmada_cliente ? 'OT marcada como firmada' : 'Firma, Cargo y Fecha',
    margin + sigW + 8 + sigW / 2,
    y + 25.5,
    { align: 'center' }
  );

  drawFooter();
  doc.save(safeOtName(ot));
}

/**
 * Imprime la Orden de Trabajo en 2 hojas mediante un iframe oculto (sin window.open).
 */
export function printOt(inc: Incidencia, ot: OrdenTrabajo): void {
  const pMeta = PRIORITY_META[inc.prioridad];
  const savedMap = buildSavedChecklistMap(inc);

  const checklistHtml = OT_CHECKLIST_FASES.map((grupo) => {
    const rows = grupo.pasos
      .map((paso) => {
        const match = savedMap.get(paso.trim().toLowerCase());
        return `<tr>
          <td style="text-align:center;">${match?.completado ? '☑' : '☐'}</td>
          <td>${escapeHtml(paso)}</td>
          <td>${escapeHtml(match?.notas || '')}</td>
        </tr>`;
      })
      .join('');
    return `<tr class="phase"><td colspan="3">${escapeHtml(grupo.fase)}</td></tr>${rows}`;
  }).join('');

  const mats = inc.materiales_usados || [];
  const totalMatRows = Math.max(14, mats.length);
  const matRows = Array.from({ length: totalMatRows }, (_, idx) => {
    const m = mats[idx];
    return `<tr class="mat">
      <td style="text-align:center;color:#64748b;">${idx + 1}</td>
      <td>${m ? escapeHtml(m.nombre || '') : ''}</td>
      <td>${m ? escapeHtml(m.serial || '—') : ''}</td>
      <td style="text-align:center;">${m ? (m.cantidad ?? 1) : ''}</td>
      <td style="text-align:right;">${m && m.costo_unitario != null ? Number(m.costo_unitario).toFixed(2) : ''}</td>
    </tr>`;
  }).join('');

  const html = `<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>OT ${escapeHtml(ot.numero_ot)}</title>
  <style>
    @page { margin: 12mm; }
    body { font-family: Arial, sans-serif; font-size: 10px; color: #0f172a; margin: 0; }
    h1 { color: #0284c7; margin: 0; font-size: 20px; }
    .head { display: flex; justify-content: space-between; border-bottom: 2px solid #0ea5e9; padding-bottom: 8px; margin-bottom: 10px; }
    .box { border: 1.5px solid #0f172a; padding: 6px 10px; text-align: right; background: #f8fafc; }
    .sec { background: #0f172a; color: #fff; font-size: 9px; font-weight: bold; text-transform: uppercase; padding: 4px 8px; margin-top: 9px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 2px; }
    th, td { border: 1px solid #cbd5e1; padding: 4px 6px; font-size: 9.2px; text-align: left; }
    th { background: #e2e8f0; text-transform: uppercase; font-size: 8px; }
    tr.phase td { background: #e0f2fe; color: #075985; font-weight: bold; text-transform: uppercase; font-size: 8.5px; }
    tr.mat td { height: 22px; }
    .lbl { display: block; font-size: 7.5px; color: #64748b; text-transform: uppercase; font-weight: bold; }
    .page-break { page-break-before: always; }
    .p2head { display: flex; justify-content: space-between; border-bottom: 2px solid #0ea5e9; padding-bottom: 5px; margin-bottom: 10px; font-size: 10px; }
    .nota { border: 1px solid #cbd5e1; border-top: none; padding: 6px 10px 10px; }
    .line-row { border-bottom: 1px dotted #94a3b8; height: 22px; }
    .sigs { display: flex; gap: 16px; margin-top: 18px; }
    .sig { flex: 1; border: 1px solid #cbd5e1; padding: 10px; }
    .sigline { border-top: 1px solid #334155; margin-top: 38px; text-align: center; font-size: 8.5px; padding-top: 3px; }
  </style>
</head>
<body>
  <div class="head">
    <div>
      <h1>Dataplus</h1>
      <div style="font-size:9px;color:#64748b;">Dataplus S.R.L. · Soluciones Tecnológicas · Atención de Incidencias</div>
    </div>
    <div class="box">
      <div style="font-size:8px;text-transform:uppercase;color:#475569;">Orden de Trabajo · Hoja 1 de 2</div>
      <div style="font-size:15px;font-weight:bold;">${escapeHtml(ot.numero_ot)}</div>
      <div style="font-size:8.5px;">${escapeHtml(ESTADO_OT_LABELS[ot.estado_ot] || ot.estado_ot)} · Ticket: ${escapeHtml(inc.codigo)}</div>
    </div>
  </div>
  <div class="sec">1. Datos del Cliente, Sede y Servicio</div>
  <table>
    <tr>
      <td><span class="lbl">Cliente</span><strong>${escapeHtml(inc.cliente_nombre)}</strong></td>
      <td><span class="lbl">Sede</span>${escapeHtml(inc.ubicacion_nombre || 'Sede Principal')}</td>
      <td><span class="lbl">Criticidad / SLA</span>${escapeHtml(`${pMeta.code} · ${pMeta.label} (${pMeta.sla})`)}</td>
    </tr>
    <tr>
      <td colspan="2"><span class="lbl">Dirección</span>${escapeHtml(inc.direccion_incidencia || 'Por confirmar')}</td>
      <td><span class="lbl">Ventana Horaria</span>${escapeHtml(ot.ventana_horaria || inc.ventana_horaria || 'A coordinar')}</td>
    </tr>
    <tr>
      <td><span class="lbl">Contacto</span>${escapeHtml(ot.contacto_sitio || inc.contacto_local || 'N/A')}</td>
      <td><span class="lbl">Teléfono</span>${escapeHtml(ot.telefono_sitio || inc.telefono_local || 'N/A')}</td>
      <td><span class="lbl">Servicio</span>${escapeHtml(SERVICE_LABELS[inc.tipo] || inc.tipo)}</td>
    </tr>
  </table>
  <div class="sec">2. Asignación y Alcance</div>
  <table>
    <tr>
      <td><span class="lbl">Tipo OT</span>${escapeHtml(TIPO_OT_LABELS[ot.tipo_ot] || ot.tipo_ot)}</td>
      <td><span class="lbl">Departamento</span>${escapeHtml(DEPARTAMENTO_LABELS[ot.departamento_destino] || ot.departamento_destino)}</td>
      <td><span class="lbl">Especialista</span>${escapeHtml(ot.especialista_nombre || 'Sin asignar')}</td>
    </tr>
    <tr>
      <td colspan="3"><span class="lbl">Alcance / Instrucciones</span>${escapeHtml(ot.alcance)}</td>
    </tr>
    ${ot.contexto_equipo ? `<tr><td colspan="3"><span class="lbl">Contexto</span>${escapeHtml(ot.contexto_equipo)}</td></tr>` : ''}
  </table>
  <div class="sec">3. Checklist de Intervención</div>
  <table><thead><tr><th style="width:8%;text-align:center;">OK</th><th style="width:55%;">Punto de Verificación</th><th>Observaciones</th></tr></thead><tbody>${checklistHtml}</tbody></table>

  <div class="page-break"></div>
  <div class="p2head">
    <div><strong style="color:#0284c7;">Dataplus S.R.L.</strong> · OT: <strong>${escapeHtml(ot.numero_ot)}</strong> · Ticket: <strong>${escapeHtml(inc.codigo)}</strong> · Cliente: <strong>${escapeHtml(inc.cliente_nombre)}</strong></div>
    <div style="color:#64748b;font-weight:bold;font-size:8.5px;">HOJA 2 DE 2</div>
  </div>
  <div class="sec">4. Registro de Materiales y Repuestos Utilizados</div>
  <table><thead><tr><th style="width:6%;text-align:center;">#</th><th style="width:44%;">Descripción / Material / Repuesto</th><th style="width:24%;">Serial / Código</th><th style="width:11%;text-align:center;">Cant.</th><th style="width:15%;text-align:right;">Costo Unit.</th></tr></thead><tbody>${matRows}</tbody></table>
  <div class="sec">5. Resultado de la Visita</div>
  <div style="border:1px solid #cbd5e1;border-top:none;padding:6px 8px;">
    <strong>¿Resuelto en primera visita?</strong> &nbsp;&nbsp; ☐ SÍ &nbsp;&nbsp; ☐ NO (Requiere reprogramación / escalamiento)
  </div>
  <div class="sec">6. Nota del Responsable Técnico</div>
  <div class="nota">${'<div class="line-row"></div>'.repeat(6)}</div>
  <div class="sigs">
    <div class="sig"><span class="lbl">Por Dataplus S.R.L. (Técnico / Especialista)</span>Nombre: <strong>${escapeHtml(ot.especialista_nombre || '')}</strong><div class="sigline">Firma y Fecha</div></div>
    <div class="sig"><span class="lbl">Conformidad Cliente / Responsable en Sitio</span>Nombre: <strong>${escapeHtml(ot.firma_cliente_nombre || '')}</strong><div class="sigline">Firma, Cargo y Fecha</div></div>
  </div>
</body>
</html>`;

  const iframe = document.createElement('iframe');
  iframe.style.position = 'fixed';
  iframe.style.right = '0';
  iframe.style.bottom = '0';
  iframe.style.width = '0';
  iframe.style.height = '0';
  iframe.style.border = '0';
  document.body.appendChild(iframe);
  const win = iframe.contentWindow;
  if (win) {
    win.document.open();
    win.document.write(html);
    win.document.close();
    setTimeout(() => {
      win.focus();
      win.print();
      setTimeout(() => iframe.remove(), 1000);
    }, 150);
  }
}
