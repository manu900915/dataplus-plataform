<?php

namespace App\Http\Controllers;

use App\Models\OrdenTrabajo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;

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
     * Descarga la Orden de Trabajo en formato PDF (solo disponible tras acuse de recibo).
     */
    public function exportarPdf(OrdenTrabajo $ordenTrabajo): Response
    {
        abort_unless(
            $ordenTrabajo->estaAcusada(),
            403,
            'La Orden de Trabajo debe ser acusada por el especialista o departamento antes de descargarla en PDF.'
        );

        return $this->buildPdf($ordenTrabajo)->download($this->safeFilename($ordenTrabajo));
    }

    /**
     * Abre la Orden de Trabajo en PDF inline lista para imprimir (solo disponible tras acuse de recibo).
     */
    public function imprimir(OrdenTrabajo $ordenTrabajo): Response
    {
        abort_unless(
            $ordenTrabajo->estaAcusada(),
            403,
            'La Orden de Trabajo debe ser acusada por el especialista o departamento antes de imprimirla.'
        );

        return $this->buildPdf($ordenTrabajo)->stream($this->safeFilename($ordenTrabajo));
    }

    /**
     * Muestra la vista previa HTML de solo lectura de la Orden de Trabajo (disponible antes y después del acuse).
     */
    public function vistaPrevia(OrdenTrabajo $ordenTrabajo): View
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

        return view('ordenes-trabajo.preview', [
            'ot' => $ordenTrabajo,
            'incidencia' => $ordenTrabajo->incidencia,
        ]);
    }
}
