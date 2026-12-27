<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Incidencia;
use App\Models\OrdenTrabajo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrdenTrabajoApiController extends Controller
{
    /**
     * Emite una nueva Orden de Trabajo para una incidencia.
     */
    public function store(Request $request, Incidencia $incidencia): JsonResponse
    {
        $validated = $request->validate([
            'tipo_ot' => ['nullable', Rule::in(['diagnostico', 'campo', 'reprogramacion', 'retroactiva'])],
            'departamento_destino' => ['required', Rule::in(['Soporte_ID', 'Operacion_Instalaciones'])],
            'especialista_id' => ['nullable', 'integer', 'exists:users,id'],
            'brigada_id' => ['nullable', 'integer', 'exists:brigadas,id'],
            'alcance' => ['required', 'string'],
            'ventana_horaria' => ['nullable', 'string', 'max:100'],
            'contexto_equipo' => ['nullable', 'string'],
            'es_retroactiva' => ['nullable', 'boolean'],
        ]);

        $tipoOt = $validated['tipo_ot']
            ?? (!empty($validated['es_retroactiva']) || $incidencia->es_retroactiva
                ? 'retroactiva'
                : ($validated['departamento_destino'] === 'Soporte_ID' ? 'diagnostico' : 'campo'));

        $ot = OrdenTrabajo::create([
            'incidencia_id' => $incidencia->id,
            'tipo_ot' => $tipoOt,
            'departamento_destino' => $validated['departamento_destino'],
            'especialista_id' => $validated['especialista_id'] ?? $incidencia->tecnico_id,
            'brigada_id' => $validated['brigada_id'] ?? $incidencia->brigada_id,
            'alcance' => $validated['alcance'],
            'sla_objetivo_at' => $incidencia->fecha_limite,
            'ventana_horaria' => $validated['ventana_horaria'] ?? $incidencia->ventana_horaria,
            'contacto_sitio' => $incidencia->contacto_local,
            'telefono_sitio' => $incidencia->telefono_local,
            'contexto_equipo' => $validated['contexto_equipo'] ?? null,
            'estado_ot' => 'emitida',
            'es_retroactiva' => (bool) ($validated['es_retroactiva'] ?? $incidencia->es_retroactiva),
            'creado_por' => $request->user()->id,
        ]);

        $incidencia->registrarDocumento(
            2,
            'ot',
            "Orden de Trabajo {$ot->numero_ot}",
            "Emitida vía API hacia {$ot->departamento_destino} · Alcance: {$ot->alcance}",
            null,
            true
        );

        $ot->load(['especialista:id,name', 'brigada:id,nombre', 'receptor:id,name']);

        return response()->json([
            'message' => "Orden de Trabajo {$ot->numero_ot} emitida.",
            'data' => $this->serializeOt($ot),
        ], 201);
    }

    /**
     * Devuelve el detalle de una OT con indicador de acuse y checklist por fases.
     */
    public function show(OrdenTrabajo $ordenTrabajo): JsonResponse
    {
        $ordenTrabajo->load([
            'incidencia.cliente',
            'incidencia.ubicacion',
            'incidencia.servicio',
            'especialista:id,name,email',
            'brigada:id,nombre',
            'receptor:id,name,email',
            'creador:id,name',
        ]);

        return response()->json([
            'data' => $this->serializeOt($ordenTrabajo),
            'checklist_fases' => Incidencia::CHECKLIST_OT_FASES,
        ]);
    }

    /**
     * Registra el acuse de recibo de una OT (desbloquea descarga PDF e impresión).
     */
    public function acusar(Request $request, OrdenTrabajo $ordenTrabajo): JsonResponse
    {
        if (empty($ordenTrabajo->acuse_recibo_at)) {
            $ordenTrabajo->update([
                'acuse_recibo_at' => now(),
                'acuse_recibo_por' => $request->user()->id,
                'estado_ot' => $ordenTrabajo->estado_ot === 'emitida' ? 'acusada' : $ordenTrabajo->estado_ot,
            ]);

            $ordenTrabajo->incidencia?->registrarDocumento(
                2,
                'acuse_recibo',
                "Acuse de recibo {$ordenTrabajo->numero_ot}",
                'Recibida por ' . ($request->user()?->name ?? 'Responsable') . ' el ' . now()->format('d/m/Y H:i'),
                null,
                true
            );
        }

        $ordenTrabajo->load(['especialista:id,name', 'brigada:id,nombre', 'receptor:id,name']);

        return response()->json([
            'message' => 'Acuse de recibo registrado. Descarga PDF e impresión habilitadas.',
            'data' => $this->serializeOt($ordenTrabajo),
        ]);
    }

    /**
     * Vista previa HTML de 2 hojas (disponible siempre, incluso antes del acuse).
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

    /**
     * Descarga el PDF de 2 hojas de la OT (bloqueado con 403 hasta que esté acusada).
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
     * Devuelve el PDF inline listo para imprimir (bloqueado con 403 hasta que esté acusada).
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

    private function serializeOt(OrdenTrabajo $ot): array
    {
        $acusada = $ot->estaAcusada();
        $data = $ot->toArray();
        $data['esta_acusada'] = $acusada;
        $data['preview_url'] = url("/api/ordenes-trabajo/{$ot->id}/vista-previa");
        $data['pdf_url'] = $acusada ? url("/api/ordenes-trabajo/{$ot->id}/pdf") : null;
        $data['imprimir_url'] = $acusada ? url("/api/ordenes-trabajo/{$ot->id}/imprimir") : null;
        return $data;
    }
}
