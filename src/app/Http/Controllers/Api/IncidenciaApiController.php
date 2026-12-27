<?php

namespace App\Http\Controllers\Api;

use App\Filament\Resources\IncidenciaResource;
use App\Http\Controllers\Controller;
use App\Models\Incidencia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IncidenciaApiController extends Controller
{
    /**
     * Catálogos y reglas de flujo (estados, criticidades SLA, departamentos, checklist en 3 fases).
     */
    public function meta(Request $request): JsonResponse
    {
        return response()->json([
            'estados' => Incidencia::ESTADO_LABELS,
            'prioridades' => Incidencia::PRIORIDAD_LABELS,
            'sla_horas' => Incidencia::SLA_HORAS,
            'departamentos' => Incidencia::DEPARTAMENTO_LABELS,
            'checklist_ot_fases' => Incidencia::CHECKLIST_OT_FASES,
            'servicios' => [
                'CCTV' => 'CCTV (Videovigilancia)',
                'SACI' => 'SACI (Alarma Contra Intrusión/Incendio)',
                'Alarma' => 'Alarma (General)',
                'Control_Acceso' => 'Control de Acceso',
                'Redes' => 'Redes y Telecomunicaciones',
                'Gestion_Remota' => 'Gestión Remota / Enlaces',
            ],
            'can_cambiar_estado' => IncidenciaResource::canCambiarEstado($request->user()),
        ]);
    }

    /**
     * Lista incidencias con filtros para la tabla y el tablero Kanban de la APK.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->query('per_page', 50)));
        $search = trim((string) $request->query('search', ''));
        $estado = $request->query('estado');
        $prioridad = $request->query('prioridad');
        $tipo = $request->query('tipo');
        $soloActivas = filter_var($request->query('solo_activas', false), FILTER_VALIDATE_BOOLEAN);

        $query = Incidencia::query()
            ->with([
                'cliente:id,codigo,nombre,nombre_comercial,telefono,email',
                'ubicacion:id,cliente_id,nombre,direccion,contacto_nombre,contacto_telefono',
                'servicio:id,tipo,estado,cctv_marca,cctv_canales,saci_marca,saci_solucion,gr_tipo_solucion',
                'tecnico:id,name,email',
                'brigada:id,nombre',
                'ordenesTrabajo.especialista:id,name',
                'ordenesTrabajo.receptor:id,name',
                'documentos',
            ])
            ->latest('id');

        if ($search !== '') {
            $op = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like, $op) {
                $q->where('codigo', $op, $like)
                    ->orWhere('titulo', $op, $like)
                    ->orWhereHas('cliente', fn ($c) => $c->where('nombre', $op, $like));
            });
        }

        if (is_string($estado) && array_key_exists($estado, Incidencia::ESTADO_LABELS)) {
            $query->where('estado', $estado);
        } elseif ($soloActivas) {
            $query->whereNotIn('estado', ['Cerrada', 'Cancelada']);
        }

        if (is_string($prioridad) && array_key_exists($prioridad, Incidencia::PRIORIDAD_LABELS)) {
            $query->where('prioridad', $prioridad);
        }

        if (is_string($tipo) && in_array($tipo, ['CCTV', 'SACI', 'Alarma', 'Control_Acceso', 'Redes', 'Gestion_Remota'], true)) {
            $query->where('tipo', $tipo);
        }

        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->transform(fn (Incidencia $inc) => $this->serializeIncidencia($inc));

        return response()->json($paginator);
    }

    /**
     * Detalle completo de una incidencia con OTs, documentos y checklist por fases.
     */
    public function show(Incidencia $incidencia): JsonResponse
    {
        $incidencia->load([
            'cliente',
            'ubicacion',
            'servicio',
            'tecnico:id,name,email',
            'brigada:id,nombre',
            'ordenesTrabajo.especialista:id,name',
            'ordenesTrabajo.brigada:id,nombre',
            'ordenesTrabajo.receptor:id,name',
            'documentos.autor:id,name',
        ]);

        return response()->json([
            'data' => $this->serializeIncidencia($incidencia),
            'checklist_ot_fases' => Incidencia::CHECKLIST_OT_FASES,
        ]);
    }

    /**
     * Crea una nueva incidencia (formal o vía directa ≤ 24h) con cálculo automático de SLA P1–P4.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'canal_entrada' => ['nullable', Rule::in(['formal', 'via_directa_dueno'])],
            'origen_incidencia' => ['nullable', 'string', 'max:50'],
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            'cliente_ubicacion_id' => ['nullable', 'integer', 'exists:cliente_ubicaciones,id'],
            'servicio_id' => ['nullable', 'integer', 'exists:servicios,id'],
            'tipo' => ['required', Rule::in(['CCTV', 'SACI', 'Alarma', 'Control_Acceso', 'Redes', 'Gestion_Remota'])],
            'prioridad' => ['required', Rule::in(array_keys(Incidencia::PRIORIDAD_LABELS))],
            'departamento_asignado' => ['nullable', Rule::in(array_keys(Incidencia::DEPARTAMENTO_LABELS))],
            'tipo_atencion' => ['nullable', Rule::in(['remoto', 'campo', 'mixto'])],
            'requiere_diagnostico_previo' => ['nullable', 'boolean'],
            'es_retroactiva' => ['nullable', 'boolean'],
            'notificado_por_nombre' => ['nullable', 'string', 'max:255'],
            'direccion_incidencia' => ['nullable', 'string', 'max:255'],
            'contacto_local' => ['nullable', 'string', 'max:100'],
            'telefono_local' => ['nullable', 'string', 'max:50'],
            'ventana_horaria' => ['nullable', 'string', 'max:100'],
            'titulo' => ['required', 'string', 'max:255'],
            'descripcion' => ['required', 'string'],
            'tecnico_id' => ['nullable', 'integer', 'exists:users,id'],
            'brigada_id' => ['nullable', 'integer', 'exists:brigadas,id'],
        ]);

        $validated['creado_por'] = $request->user()->id;

        $incidencia = Incidencia::create($validated);
        $incidencia->load(['cliente', 'ubicacion', 'servicio', 'tecnico', 'brigada', 'ordenesTrabajo', 'documentos']);

        return response()->json([
            'message' => 'Incidencia creada correctamente.',
            'data' => $this->serializeIncidencia($incidencia),
        ], 201);
    }

    /**
     * Actualiza datos operativos de una incidencia (diagnóstico, checklist, materiales, costes, cierre).
     * Protege el cambio de estado: solo Supervisor, Comercial o Administrador pueden modificarlo.
     */
    public function update(Request $request, Incidencia $incidencia): JsonResponse
    {
        $validated = $request->validate([
            'estado' => ['sometimes', Rule::in(array_keys(Incidencia::ESTADO_LABELS))],
            'prioridad' => ['sometimes', Rule::in(array_keys(Incidencia::PRIORIDAD_LABELS))],
            'departamento_asignado' => ['sometimes', Rule::in(array_keys(Incidencia::DEPARTAMENTO_LABELS))],
            'tecnico_id' => ['nullable', 'integer', 'exists:users,id'],
            'brigada_id' => ['nullable', 'integer', 'exists:brigadas,id'],
            'contacto_local' => ['nullable', 'string', 'max:100'],
            'telefono_local' => ['nullable', 'string', 'max:50'],
            'ventana_horaria' => ['nullable', 'string', 'max:100'],
            'direccion_incidencia' => ['nullable', 'string', 'max:255'],
            'diagnostico' => ['nullable', 'string'],
            'diagnostico_pruebas_logs' => ['nullable', 'string'],
            'diagnostico_causa_preliminar' => ['nullable', 'string'],
            'propuesta_solucion' => ['nullable', 'string'],
            'repuestos_sugeridos' => ['nullable', 'string'],
            'tiempo_estimado_horas' => ['nullable', 'numeric', 'min:0'],
            'requiere_visita_campo' => ['nullable', 'boolean'],
            'checklist_intervencion' => ['nullable', 'array'],
            'checklist_intervencion.*.fase' => ['nullable', 'string', 'max:100'],
            'checklist_intervencion.*.paso' => ['required_with:checklist_intervencion', 'string', 'max:255'],
            'checklist_intervencion.*.completado' => ['required_with:checklist_intervencion', 'boolean'],
            'checklist_intervencion.*.notas' => ['nullable', 'string', 'max:500'],
            'materiales_usados' => ['nullable', 'array'],
            'materiales_usados.*.nombre' => ['required_with:materiales_usados', 'string', 'max:255'],
            'materiales_usados.*.serial' => ['nullable', 'string', 'max:120'],
            'materiales_usados.*.cantidad' => ['nullable', 'numeric', 'min:0'],
            'materiales_usados.*.costo_unitario' => ['nullable', 'numeric', 'min:0'],
            'acta_conformidad_estado' => ['nullable', Rule::in(['pendiente', 'conforme', 'no_conforme'])],
            'acta_conformidad_firma_nombre' => ['nullable', 'string', 'max:255'],
            'acta_conformidad_notas' => ['nullable', 'string'],
            'resuelta_primera_visita' => ['nullable', 'boolean'],
            'causa_raiz_definitiva' => ['nullable', 'string'],
            'solucion' => ['nullable', 'string'],
            'horas_centro_gestion' => ['nullable', 'numeric', 'min:0'],
            'horas_soporte_id' => ['nullable', 'numeric', 'min:0'],
            'horas_operaciones' => ['nullable', 'numeric', 'min:0'],
            'gasto_transporte' => ['nullable', 'numeric', 'min:0'],
            'gasto_almuerzo' => ['nullable', 'numeric', 'min:0'],
            'costo_estimado' => ['nullable', 'numeric', 'min:0'],
            'monto_facturado' => ['nullable', 'numeric', 'min:0'],
            'conformidad_cliente' => ['nullable', 'boolean'],
            'confirmacion_cliente_via' => ['nullable', 'string', 'max:50'],
            'observaciones_cierre_comercial' => ['nullable', 'string'],
            'postmortem_completado' => ['nullable', 'boolean'],
            'leccion_aprendida' => ['nullable', 'string'],
            'accion_correctiva' => ['nullable', 'string'],
            'es_reincidente' => ['nullable', 'boolean'],
            'actualizo_base_conocimiento' => ['nullable', 'boolean'],
            'kb_titulo' => ['nullable', 'string', 'max:255'],
            'kb_procedimiento' => ['nullable', 'string'],
            'propuesta_mejora' => ['nullable', 'string'],
        ]);

        if (array_key_exists('estado', $validated) && $validated['estado'] !== $incidencia->estado) {
            if (!IncidenciaResource::canCambiarEstado($request->user())) {
                return response()->json([
                    'message' => 'Solo los roles Supervisor, Comercial o Administrador pueden cambiar el estado de una incidencia.',
                ], 403);
            }
        }

        $incidencia->update($validated);
        $incidencia->load(['cliente', 'ubicacion', 'servicio', 'tecnico', 'brigada', 'ordenesTrabajo', 'documentos']);

        return response()->json([
            'message' => 'Incidencia actualizada correctamente.',
            'data' => $this->serializeIncidencia($incidencia),
        ]);
    }

    /**
     * Cambio de estado para el tablero Kanban (solo Supervisor, Comercial o Administrador).
     */
    public function cambiarEstado(Request $request, Incidencia $incidencia): JsonResponse
    {
        if (!IncidenciaResource::canCambiarEstado($request->user())) {
            return response()->json([
                'message' => 'No tienes privilegio para cambiar el estado. Solo Supervisor, Comercial o Administrador.',
            ], 403);
        }

        $validated = $request->validate([
            'estado' => ['required', Rule::in(array_keys(Incidencia::ESTADO_LABELS))],
            'notas_supervisor' => ['nullable', 'string'],
        ]);

        $anterior = $incidencia->estado;
        $nuevo = $validated['estado'];

        if ($anterior !== $nuevo) {
            $updates = ['estado' => $nuevo];
            if (!empty($validated['notas_supervisor'])) {
                $updates['notas_supervisor'] = $validated['notas_supervisor'];
            }
            $incidencia->update($updates);

            $incidencia->registrarDocumento(
                $incidencia->tramo_actual,
                'ticket',
                'Cambio de estado (API / Móvil)',
                (Incidencia::ESTADO_LABELS[$anterior] ?? $anterior)
                    . ' → ' . (Incidencia::ESTADO_LABELS[$nuevo] ?? $nuevo)
                    . ' · Por: ' . ($request->user()?->name ?? 'Usuario'),
                null,
                false
            );
        }

        $incidencia->load(['cliente', 'ubicacion', 'servicio', 'tecnico', 'brigada', 'ordenesTrabajo', 'documentos']);

        return response()->json([
            'message' => 'Estado actualizado correctamente.',
            'data' => $this->serializeIncidencia($incidencia),
        ]);
    }

    private function serializeIncidencia(Incidencia $inc): array
    {
        $data = $inc->toArray();
        $data['tramo_actual'] = $inc->tramo_actual;
        $data['prioridad_etiqueta'] = $inc->prioridad_etiqueta;
        $data['esta_vencida'] = $inc->esta_vencida;
        $data['horas_restantes'] = $inc->horas_restantes;
        $data['horas_vencida'] = $inc->horas_vencida;
        $data['formalizacion_vencida'] = $inc->formalizacion_vencida;
        $data['horas_para_formalizar'] = $inc->horas_para_formalizar;
        $data['cumplio_sla'] = $inc->cumplio_sla;
        $data['total_horas_invertidas'] = $inc->total_horas_invertidas;
        $data['total_costo_intervencion'] = $inc->total_costo_intervencion;

        if ($inc->relationLoaded('ordenesTrabajo')) {
            $data['ordenes_trabajo'] = $inc->ordenesTrabajo->map(function ($ot) {
                $arr = $ot->toArray();
                $arr['esta_acusada'] = $ot->estaAcusada();
                $arr['preview_url'] = url("/api/ordenes-trabajo/{$ot->id}/vista-previa");
                $arr['pdf_url'] = $ot->estaAcusada() ? url("/api/ordenes-trabajo/{$ot->id}/pdf") : null;
                $arr['imprimir_url'] = $ot->estaAcusada() ? url("/api/ordenes-trabajo/{$ot->id}/imprimir") : null;
                return $arr;
            })->values()->all();
        }

        return $data;
    }
}
