<?php

namespace App\Http\Controllers;

use App\Models\OrdenTrabajo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class OrdenTrabajoController extends Controller
{
    private function buildPdf(OrdenTrabajo $ordenTrabajo)
    {
        $ordenTrabajo->load([
            'incidencia.cliente',
            'incidencia.ubicacion',
            'incidencia.servicio',
            'especialista',
            'brigada',
            'receptor',
            'creador',
        ]);

        return Pdf::loadView('ordenes-trabajo.pdf', [
            'ot' => $ordenTrabajo,
            'incidencia' => $ordenTrabajo->incidencia,
        ])
            ->setPaper('letter')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
            ]);
    }

    private function safeFilename(OrdenTrabajo $ordenTrabajo): string
    {
        $clean = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $ordenTrabajo->numero_ot);
        return ($clean !== '' ? $clean : 'OT_' . $ordenTrabajo->id) . '.pdf';
    }

    /**
     * Descarga la Orden de Trabajo en formato PDF.
     */
    public function exportarPdf(OrdenTrabajo $ordenTrabajo): Response
    {
        return $this->buildPdf($ordenTrabajo)->download($this->safeFilename($ordenTrabajo));
    }

    /**
     * Abre la Orden de Trabajo en PDF inline lista para imprimir desde el navegador.
     */
    public function imprimir(OrdenTrabajo $ordenTrabajo): Response
    {
        return $this->buildPdf($ordenTrabajo)->stream($this->safeFilename($ordenTrabajo));
    }
}
