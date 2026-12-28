<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Incidencia;
use App\Models\OrdenTrabajo;
use App\Models\User;
use App\Services\IncidenciaNotificationService;
use App\Support\IncidenciaAccess;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrdenTrabajoApiController extends Controller
{
    /**
     * Emite una nueva Orden de Trabajo para una incidencia (notifica al especialista y supervisores).
     */
    public function store(Request $request, Incidencia $incidencia): JsonResponse
    {
        $user = $request->user();
        $this->authorizeIncidenciaVisibility($user, $incidencia);
        $incidencia->loadMissing('ordenesTrabajo');

        $puedeEmitir = IncidenciaAccess::isSupervisorOrAdmin($user)
            || IncidenciaAccess::canAsignar($user, $incidencia)
            || (IncidenciaAccess::isTecnico($user) && IncidenciaAccess::canEditarDatos($user, $incidencia));

        if (!$puedeEmitir) {
            return response()->json([
                'message' => 'No tienes permisos para emitir Órdenes de Trabajo en esta incidencia.',
            ], 403);
        }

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

        $especialistaId = $validated['especialista_id'] ?? $incidencia->tecnico_id;

        $ot = OrdenTrabajo::create([
            'incidencia_id' => $incidencia->id,
            'tipo_ot' => $tipoOt,
            'departamento_destino' => $validated['departamento_destino'],
            'especialista_id' => $especialistaId,
            'brigada_id' => $validated['brigada_id'] ?? $incidencia->brigada_id,
            'alcance' => $validated['alcance'],
            'sla_objetivo_at' => $incidencia->fecha_limite,
            'ventana_horaria' => $validated['ventana_horaria'] ?? $incidencia->ventana_horaria,
            'contacto_sitio' => $incidencia->contacto_local,
            'telefono_sitio' => $incidencia->telefono_local,
            'contexto_equipo' => $validated['contexto_equipo'] ?? null,
            'estado_ot' => 'emitida',
            'es_retroactiva' => (bool) ($validated['es_retroactiva'] ?? $incidencia->es_retroactiva),
            'creado_por' => $user->id,
        ]);

        $incidencia->registrarDocumento(
            2,
            'ot',
            "Orden de Trabajo {$ot->numero_ot}",
            "Emitida vía API hacia {$ot->departamento_destino} · Alcance: {$ot->alcance}",
            null,
            true
        );

        $ot->load(['incidencia.creador', 'especialista:id,name', 'brigada:id,nombre', 'receptor:id,name']);

        if (!empty($especialistaId) && (int) $especialistaId !== (int) $incidencia->tecnico_id) {
            $incidencia->update([
                'tecnico_id' => $especialistaId,
                'fecha_asignacion' => $incidencia->fecha_asignacion ?: now(),
            ]);
            $tecnico = User::find($especialistaId);
            if ($tecnico) {
                IncidenciaNotificationService::notificarIncidenciaAsignada($incidencia, $tecnico, $user);
            }
        }

        IncidenciaNotificationService::notificarOtEmitida($ot, $user);

        return response()->json([
            'message' => "Orden de Trabajo {$ot->numero_ot} emitida.",
            'data' => $this->serializeOt($ot, $user),
        ], 201);
    }

    /**
     * Devuelve el detalle de una OT con indicador de acuse, permisos de descarga y checklist.
     */
    public function show(Request $request, OrdenTrabajo $ordenTrabajo): JsonResponse
    {
        $user = $request->user();
        $ordenTrabajo->load([
            'incidencia.cliente',
            'incidencia.ubicacion',
            'incidencia.servicio',
            'especialista:id,name,email',
            'brigada:id,nombre',
            'receptor:id,name,email',
            'creador:id,name',
        ]);

        if ($ordenTrabajo->incidencia) {
            $this->authorizeIncidenciaVisibility($user, $ordenTrabajo->incidencia);
        }

        return response()->json([
            'data' => $this->serializeOt($ordenTrabajo, $user),
            'checklist_fases' => Incidencia::CHECKLIST_OT_FASES,
        ]);
    }

    /**
     * Registra el acuse de recibo de una OT (solo Técnico/Especialista o Supervisor/Admin).
     */
    public function acusar(Request $request, OrdenTrabajo $ordenTrabajo): JsonResponse
    {
        $user = $request->user();
        $ordenTrabajo->loadMissing('incidencia.creador');

        if ($ordenTrabajo->incidencia) {
            $this->authorizeIncidenciaVisibility($user, $ordenTrabajo->incidencia);
        }

        if (!IncidenciaAccess::isSupervisorOrAdmin($user) && !IncidenciaAccess::isTecnico($user)) {
            return response()->json([
                'message' => 'Solo el Técnico/Especialista o un Supervisor/Administrador pueden acusar recibo de una OT.',
            ], 403);
        }

        if (empty($ordenTrabajo->acuse_recibo_at)) {
            $ordenTrabajo->update([
                'acuse_recibo_at' => now(),
                'acuse_recibo_por' => $user->id,
                'estado_ot' => $ordenTrabajo->estado_ot === 'emitida' ? 'acusada' : $ordenTrabajo->estado_ot,
            ]);

            $ordenTrabajo->incidencia?->registrarDocumento(
                2,
                'acuse_recibo',
                "Acuse de recibo {$ordenTrabajo->numero_ot}",
                'Recibida por ' . ($user->name ?? 'Responsable') . ' el ' . now()->format('d/m/Y H:i'),
                null,
                true
            );

            IncidenciaNotificationService::notificarOtAcusada($ordenTrabajo, $user);
        }

        $ordenTrabajo->load(['incidencia', 'especialista:id,name', 'brigada:id,nombre', 'receptor:id,name']);

        return response()->json([
            'message' => 'Acuse de recibo registrado. Descarga PDF e impresión habilitadas para el técnico.',
            'data' => $this->serializeOt($ordenTrabajo, $user),
        ]);
    }

    /**
     * Vista previa HTML de 2 hojas (respetando visibilidad y señalando si descarga/impresión están bloqueadas).
     */
    public function vistaPrevia(Request $request, OrdenTrabajo $ordenTrabajo): View
    {
        $user = $request->user();
        $ordenTrabajo->load([
            'incidencia.cliente',
            'incidencia.ubicacion',
            'incidencia.servicio',
            'especialista',
            'brigada',
            'receptor',
            'creador',
        ]);

        if ($ordenTrabajo->incidencia) {
            $this->authorizeIncidenciaVisibility($user, $ordenTrabajo->incidencia);
        }

        $puedeDescargar = IncidenciaAccess::canDescargarOImprimirOt($user, $ordenTrabajo);
        $motivoBloqueo = IncidenciaAccess::motivoBloqueoDescargaOt($user, $ordenTrabajo);

        return view('ordenes-trabajo.preview', [
            'ot' => $ordenTrabajo,
            'incidencia' => $ordenTrabajo->incidencia,
            'puedeDescargar' => $puedeDescargar,
            'motivoBloqueoDescarga' => $motivoBloqueo,
        ]);
    }

    /**
     * Descarga el PDF de 2 hojas de la OT según las reglas de rol.
     */
    public function exportarPdf(Request $request, OrdenTrabajo $ordenTrabajo): Response
    {
        $user = $request->user();
        $ordenTrabajo->loadMissing('incidencia');

        if ($ordenTrabajo->incidencia) {
            $this->authorizeIncidenciaVisibility($user, $ordenTrabajo->incidencia);
        }

        abort_unless(
            IncidenciaAccess::canDescargarOImprimirOt($user, $ordenTrabajo),
            403,
            IncidenciaAccess::motivoBloqueoDescargaOt($user, $ordenTrabajo) ?? 'No autorizado.'
        );

        return $this->buildPdf($ordenTrabajo)->download($this->safeFilename($ordenTrabajo));
    }

    /**
     * Devuelve el PDF inline listo para imprimir según las reglas de rol.
     */
    public function imprimir(Request $request, OrdenTrabajo $ordenTrabajo): Response
    {
        $user = $request->user();
        $ordenTrabajo->loadMissing('incidencia');

        if ($ordenTrabajo->incidencia) {
            $this->authorizeIncidenciaVisibility($user, $ordenTrabajo->incidencia);
        }

        abort_unless(
            IncidenciaAccess::canDescargarOImprimirOt($user, $ordenTrabajo),
            403,
            IncidenciaAccess::motivoBloqueoDescargaOt($user, $ordenTrabajo) ?? 'No autorizado.'
        );

        return $this->buildPdf($ordenTrabajo)->stream($this->safeFilename($ordenTrabajo));
    }

    private function authorizeIncidenciaVisibility(?User $user, Incidencia $incidencia): void
    {
        $visible = IncidenciaAccess::scopeQueryForUser(
            Incidencia::query()->whereKey($incidencia->id),
            $user
        )->exists();

        abort_unless($visible, 403, 'No tienes permisos para consultar los documentos de esta incidencia.');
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

    private function serializeOt(OrdenTrabajo $ot, ?User $user = null): array
    {
        $ot->loadMissing('incidencia');
        $acusada = $ot->estaAcusada();
        $puedeDescargar = IncidenciaAccess::canDescargarOImprimirOt($user, $ot);
        $data = $ot->toArray();
        $data['esta_acusada'] = $acusada;
        $data['puede_descargar'] = $puedeDescargar;
        $data['motivo_bloqueo_descarga'] = IncidenciaAccess::motivoBloqueoDescargaOt($user, $ot);
        $data['preview_url'] = url("/api/ordenes-trabajo/{$ot->id}/vista-previa");
        $data['pdf_url'] = $puedeDescargar ? url("/api/ordenes-trabajo/{$ot->id}/pdf") : null;
        $data['imprimir_url'] = $puedeDescargar ? url("/api/ordenes-trabajo/{$ot->id}/imprimir") : null;
        return $data;
    }
}
