import { jsPDF } from 'jspdf';
import { Incidencia, OrdenTrabajo } from '../../types';
import { DEPARTAMENTO_LABELS, PRIORITY_META, SERVICE_LABELS } from './workflowHelpers';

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

/**
 * Descarga la Orden de Trabajo como un archivo PDF real usando jsPDF.
 */
export function downloadOtPdf(inc: Incidencia, ot: OrdenTrabajo): void {
  const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'letter' });
  const pageW = doc.internal.pageSize.getWidth();
  const margin = 14;
  const contentW = pageW - margin * 2;
  let y = 16;

  const ensureSpace = (needed: number) => {
    if (y + needed > 260) {
      doc.addPage();
      y = 16;
    }
  };

  const sectionHeader = (title: string) => {
    ensureSpace(12);
    doc.setFillColor(15, 23, 42);
    doc.rect(margin, y, contentW, 6.5, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(8.5);
    doc.text(title.toUpperCase(), margin + 2.5, y + 4.5);
    doc.setTextColor(15, 23, 42);
    y += 9;
  };

  const kvRow = (pairs: Array<{ label: string; value: string; w: number }>) => {
    ensureSpace(12);
    let x = margin;
    doc.setDrawColor(203, 213, 225);
    let maxLines = 1;
    const wrapped = pairs.map((p) => {
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(8.5);
      const lines = doc.splitTextToSize(p.value || '—', p.w - 4) as string[];
      if (lines.length > maxLines) maxLines = lines.length;
      return lines;
    });
    const rowH = Math.max(10, 5.5 + maxLines * 3.8);
    pairs.forEach((p, idx) => {
      doc.rect(x, y, p.w, rowH);
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(6.5);
      doc.setTextColor(100, 116, 139);
      doc.text(p.label.toUpperCase(), x + 2, y + 3.2);
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(8.5);
      doc.setTextColor(15, 23, 42);
      doc.text(wrapped[idx], x + 2, y + 7);
      x += p.w;
    });
    y += rowH;
  };

  // Header
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(19);
  doc.setTextColor(2, 132, 199);
  doc.text('Dataplus', margin, y + 4);
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(8);
  doc.setTextColor(100, 116, 139);
  doc.text('Dataplus S.R.L. · Soluciones Tecnológicas · Atención de Incidencias', margin, y + 9);

  // OT Box
  const boxW = 72;
  const boxX = pageW - margin - boxW;
  doc.setFillColor(248, 250, 252);
  doc.setDrawColor(15, 23, 42);
  doc.rect(boxX, y - 4, boxW, 18, 'FD');
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(7);
  doc.setTextColor(71, 85, 105);
  doc.text('ORDEN DE TRABAJO (OT)', boxX + boxW - 3, y, { align: 'right' });
  doc.setFontSize(13);
  doc.setTextColor(15, 23, 42);
  doc.text(ot.numero_ot, boxX + boxW - 3, y + 6, { align: 'right' });
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(7.5);
  doc.text(
    `${ESTADO_OT_LABELS[ot.estado_ot] || ot.estado_ot} · Ticket: ${inc.codigo}`,
    boxX + boxW - 3,
    y + 11,
    { align: 'right' }
  );

  y += 17;
  doc.setDrawColor(14, 165, 233);
  doc.setLineWidth(0.7);
  doc.line(margin, y, pageW - margin, y);
  doc.setLineWidth(0.2);
  y += 5;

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
      value: '____/____  __:__  -  __:__',
      w: contentW * 0.28,
    },
  ]);
  y += 3;

  // 3. Alcance
  sectionHeader('3. Incidencia Reportada y Alcance Técnico');
  kvRow([
    { label: `Asunto (${inc.codigo})`, value: `${inc.titulo}${inc.descripcion ? ` — ${inc.descripcion}` : ''}`, w: contentW },
  ]);
  kvRow([
    { label: 'Alcance / Instrucciones de la OT', value: ot.alcance, w: contentW },
  ]);
  if (ot.contexto_equipo) {
    kvRow([{ label: 'Paquete de Contexto (Historial, Accesos, Planos)', value: ot.contexto_equipo, w: contentW }]);
  }
  y += 3;

  // 4. Checklist
  sectionHeader('4. Checklist de Intervención en Sitio');
  const checklist = inc.checklist_intervencion || [];
  if (checklist.length === 0) {
    for (let i = 0; i < 4; i++) {
      kvRow([
        { label: 'OK', value: '[  ]', w: contentW * 0.1 },
        { label: 'Verificación', value: '', w: contentW * 0.6 },
        { label: 'Observación', value: '', w: contentW * 0.3 },
      ]);
    }
  } else {
    checklist.forEach((c) => {
      ensureSpace(8);
      doc.setDrawColor(203, 213, 225);
      doc.rect(margin, y, contentW * 0.1, 6.5);
      doc.rect(margin + contentW * 0.1, y, contentW * 0.6, 6.5);
      doc.rect(margin + contentW * 0.7, y, contentW * 0.3, 6.5);
      doc.setFontSize(8);
      doc.text(c.completado ? '[X]' : '[  ]', margin + 3, y + 4.5);
      doc.text(String(c.paso || '').slice(0, 65), margin + contentW * 0.1 + 2, y + 4.5);
      doc.text(String(c.notas || '').slice(0, 32), margin + contentW * 0.7 + 2, y + 4.5);
      y += 6.5;
    });
  }
  y += 3;

  // 5. Materiales
  sectionHeader('5. Registro de Materiales y Repuestos');
  const mats = inc.materiales_usados || [];
  if (mats.length === 0) {
    for (let i = 0; i < 3; i++) {
      kvRow([
        { label: 'Descripción', value: '', w: contentW * 0.52 },
        { label: 'Serial', value: '', w: contentW * 0.24 },
        { label: 'Cant.', value: '', w: contentW * 0.10 },
        { label: 'Costo U.', value: '', w: contentW * 0.14 },
      ]);
    }
  } else {
    mats.forEach((m) => {
      ensureSpace(7);
      doc.setDrawColor(203, 213, 225);
      doc.rect(margin, y, contentW * 0.52, 6.5);
      doc.rect(margin + contentW * 0.52, y, contentW * 0.24, 6.5);
      doc.rect(margin + contentW * 0.76, y, contentW * 0.10, 6.5);
      doc.rect(margin + contentW * 0.86, y, contentW * 0.14, 6.5);
      doc.setFontSize(8);
      doc.text(String(m.nombre || '').slice(0, 50), margin + 2, y + 4.5);
      doc.text(String(m.serial || '—').slice(0, 22), margin + contentW * 0.52 + 2, y + 4.5);
      doc.text(String(m.cantidad ?? 1), margin + contentW * 0.76 + 3, y + 4.5);
      doc.text(m.costo_unitario != null ? Number(m.costo_unitario).toFixed(2) : '—', margin + contentW * 0.86 + 2, y + 4.5);
      y += 6.5;
    });
  }
  y += 3;

  // 6. Resultado / Escalamiento
  if (ot.causa_raiz_parcial || ot.plan_accion || ot.motivo_reprogramacion) {
    sectionHeader('6. Escalamiento / Reprogramación');
    kvRow([
      { label: 'Causa Raíz Parcial', value: ot.causa_raiz_parcial || '—', w: contentW * 0.5 },
      { label: 'Plan de Acción', value: ot.plan_accion || '—', w: contentW * 0.5 },
    ]);
    if (ot.motivo_reprogramacion) {
      kvRow([{ label: 'Justificación', value: ot.motivo_reprogramacion, w: contentW }]);
    }
    y += 3;
  }

  // 7. Firmas
  ensureSpace(34);
  const sigW = (contentW - 8) / 2;
  doc.setDrawColor(203, 213, 225);
  doc.rect(margin, y, sigW, 26);
  doc.rect(margin + sigW + 8, y, sigW, 26);
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(7);
  doc.setTextColor(100, 116, 139);
  doc.text('POR DATAPLUS S.R.L. (TÉCNICO / ESPECIALISTA)', margin + 3, y + 4);
  doc.text('CONFORMIDAD CLIENTE / RESPONSABLE EN SITIO', margin + sigW + 11, y + 4);
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(8.5);
  doc.setTextColor(15, 23, 42);
  doc.text(`Nombre: ${ot.especialista_nombre || '________________________'}`, margin + 3, y + 9);
  doc.text(`Nombre: ${ot.firma_cliente_nombre || '________________________'}`, margin + sigW + 11, y + 9);
  doc.setDrawColor(51, 65, 85);
  doc.line(margin + 6, y + 20, margin + sigW - 6, y + 20);
  doc.line(margin + sigW + 14, y + 20, margin + sigW * 2 + 2, y + 20);
  doc.setFontSize(7);
  doc.setTextColor(71, 85, 105);
  doc.text('Firma y Fecha', margin + sigW / 2, y + 24, { align: 'center' });
  doc.text(ot.firmada_cliente ? 'OT marcada como firmada' : 'Firma, Cargo y Fecha', margin + sigW + 8 + sigW / 2, y + 24, { align: 'center' });

  // Footer
  doc.setFontSize(7);
  doc.setTextColor(100, 116, 139);
  doc.text(`Dataplus S.R.L. · ${ot.numero_ot} / ${inc.codigo} · Generado: ${new Date().toLocaleString()}`, margin, 270);

  doc.save(safeOtName(ot));
}

/**
 * Imprime la Orden de Trabajo mediante un iframe oculto (sin window.open).
 */
export function printOt(inc: Incidencia, ot: OrdenTrabajo): void {
  const pMeta = PRIORITY_META[inc.prioridad];
  const checklistRows = (inc.checklist_intervencion || [])
    .map(
      (c) => `<tr>
        <td style="text-align:center;">${c.completado ? '☑' : '☐'}</td>
        <td>${escapeHtml(c.paso || '')}</td>
        <td>${escapeHtml(c.notas || '')}</td>
      </tr>`
    )
    .join('') || '<tr><td style="text-align:center;">☐</td><td style="height:22px;"></td><td></td></tr>'.repeat(4);

  const matRows = (inc.materiales_usados || [])
    .map(
      (m) => `<tr>
        <td>${escapeHtml(m.nombre || '')}</td>
        <td>${escapeHtml(m.serial || '—')}</td>
        <td style="text-align:center;">${m.cantidad ?? 1}</td>
        <td style="text-align:right;">${m.costo_unitario != null ? Number(m.costo_unitario).toFixed(2) : '—'}</td>
      </tr>`
    )
    .join('') || '<tr><td style="height:20px;"></td><td></td><td></td><td></td></tr>'.repeat(3);

  const html = `<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>OT ${escapeHtml(ot.numero_ot)}</title>
  <style>
    body { font-family: Arial, sans-serif; font-size: 11px; color: #0f172a; margin: 18px; }
    h1 { color: #0284c7; margin: 0; font-size: 22px; }
    .head { display: flex; justify-content: space-between; border-bottom: 2px solid #0ea5e9; padding-bottom: 10px; margin-bottom: 12px; }
    .box { border: 1.5px solid #0f172a; padding: 8px 12px; text-align: right; background: #f8fafc; }
    .sec { background: #0f172a; color: #fff; font-size: 10px; font-weight: bold; text-transform: uppercase; padding: 4px 8px; margin-top: 12px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 7px; font-size: 10px; text-align: left; }
    th { background: #e2e8f0; text-transform: uppercase; font-size: 9px; }
    .lbl { display: block; font-size: 8px; color: #64748b; text-transform: uppercase; font-weight: bold; }
    .sigs { display: flex; gap: 16px; margin-top: 18px; }
    .sig { flex: 1; border: 1px solid #cbd5e1; padding: 10px; }
    .line { border-top: 1px solid #334155; margin-top: 36px; text-align: center; font-size: 9px; padding-top: 3px; }
  </style>
</head>
<body>
  <div class="head">
    <div>
      <h1>Dataplus</h1>
      <div style="font-size:10px;color:#64748b;">Dataplus S.R.L. · Soluciones Tecnológicas · Atención de Incidencias</div>
    </div>
    <div class="box">
      <div style="font-size:9px;text-transform:uppercase;color:#475569;">Orden de Trabajo</div>
      <div style="font-size:16px;font-weight:bold;">${escapeHtml(ot.numero_ot)}</div>
      <div style="font-size:9px;">${escapeHtml(ESTADO_OT_LABELS[ot.estado_ot] || ot.estado_ot)} · Ticket: ${escapeHtml(inc.codigo)}</div>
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
  <table><thead><tr><th style="width:10%;text-align:center;">OK</th><th>Verificación</th><th style="width:30%;">Observación</th></tr></thead><tbody>${checklistRows}</tbody></table>
  <div class="sec">4. Materiales y Repuestos</div>
  <table><thead><tr><th>Descripción</th><th style="width:22%;">Serial</th><th style="width:12%;text-align:center;">Cant.</th><th style="width:15%;text-align:right;">Costo U.</th></tr></thead><tbody>${matRows}</tbody></table>
  <div class="sigs">
    <div class="sig"><span class="lbl">Por Dataplus S.R.L.</span>${escapeHtml(ot.especialista_nombre || '')}<div class="line">Firma y Fecha</div></div>
    <div class="sig"><span class="lbl">Conformidad Cliente</span>${escapeHtml(ot.firma_cliente_nombre || '')}<div class="line">Firma, Cargo y Fecha</div></div>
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
