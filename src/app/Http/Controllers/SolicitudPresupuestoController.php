<?php

namespace App\Http\Controllers;

use App\Models\SolicitudServicio;
use App\Support\SolicitudAccess;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class SolicitudPresupuestoController extends Controller
{
    public function exportarPdf(SolicitudServicio $solicitud): Response
    {
        $user = auth()->user();

        abort_unless(
            SolicitudAccess::canDescargarPresupuestoFinal($user, $solicitud),
            403,
            'Solo los supervisores o administradores pueden visualizar o descargar el presupuesto final.'
        );

        $solicitud->loadMissing([
            'cliente',
            'ubicacion',
            'tipoProyecto',
            'supervisor',
            'comercial',
            'brigada',
            'tecnico',
            'cerrador',
            'ordenesTrabajo',
        ]);

        $calculo = $solicitud->calcularPresupuestoFinal();

        $pdf = Pdf::loadView('solicitudes.presupuesto-final-pdf', [
            'solicitud' => $solicitud,
            'calculo' => $calculo,
        ])
            ->setPaper('letter')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
            ]);

        $clean = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $solicitud->codigo);
        $filename = 'Presupuesto_Final_' . ($clean !== '' ? $clean : $solicitud->id) . '.pdf';

        return $pdf->download($filename);
    }
}
