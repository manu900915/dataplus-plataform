<?php

namespace App\Http\Controllers;

use App\Models\OrdenTrabajo;
use App\Support\IncidenciaAccess;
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
     * Descarga la Orden de Trabajo en formato PDF según el rol:
     * - Supervisor/Admin: siempre.
     * - Comercial: solo cuando la incidencia está Cerrada.
     * - Técnico/Especialista: solo cuando la OT ha sido acusada.
     */
    public function exportarPdf(OrdenTrabajo $ordenTrabajo): Response
    {
        $ordenTrabajo->loadMissing('incidencia');
        $user = auth()->user();

        abort_unless(
            IncidenciaAccess::canDescargarOImprimirOt($user, $ordenTrabajo),
            403,
            IncidenciaAccess::motivoBloqueoDescargaOt($user, $ordenTrabajo) ?? 'No autorizado.'
        );

        return $this->buildPdf($ordenTrabajo)->download($this->safeFilename($ordenTrabajo));
    }

    /**
     * Abre la Orden de Trabajo en PDF inline lista para imprimir según el rol.
     */
    public function imprimir(OrdenTrabajo $ordenTrabajo): Response
    {
        $ordenTrabajo->loadMissing('incidencia');
        $user = auth()->user();

        abort_unless(
            IncidenciaAccess::canDescargarOImprimirOt($user, $ordenTrabajo),
            403,
            IncidenciaAccess::motivoBloqueoDescargaOt($user, $ordenTrabajo) ?? 'No autorizado.'
        );

        return $this->buildPdf($ordenTrabajo)->stream($this->safeFilename($ordenTrabajo));
    }

    /**
     * Muestra la vista previa HTML de solo lectura de la Orden de Trabajo.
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

        $user = auth()->user();
        $puedeDescargar = IncidenciaAccess::canDescargarOImprimirOt($user, $ordenTrabajo);
        $motivoBloqueo = IncidenciaAccess::motivoBloqueoDescargaOt($user, $ordenTrabajo);

        return view('ordenes-trabajo.preview', [
            'ot' => $ordenTrabajo,
            'incidencia' => $ordenTrabajo->incidencia,
            'puedeDescargar' => $puedeDescargar,
            'motivoBloqueoDescarga' => $motivoBloqueo,
        ]);
    }
}
