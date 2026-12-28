<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Incidencia;
use App\Models\User;
use App\Services\IncidenciaNotificationService;
use App\Support\IncidenciaAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IncidenciaApiController extends Controller
{
    /**
     * Catálogos y reglas de flujo (estados, criticidades SLA, departamentos, checklist en 3 fases).
     */
    public function meta(Request $request): JsonResponse
    {
        $user = $request->user();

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
            'role_key' => IncidenciaAccess::roleKey($user),
            'can_crear_incidencias' => IncidenciaAccess::canCrear($user),
            'can_cambiar_estado' => IncidenciaAccess::isSupervisorOrAdmin($user),
            'can_gestionar_flujo' => IncidenciaAccess::isSupervisorOrAdmin($user),
        ]);
    }

    /**
     * Lista incidencias visibles según el rol con filtros para tabla y tablero Kanban.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(100, max(1, (int) $request->query('per_page', 50)));
        $search = trim((string) $request->query('search', ''));
        $estado = $request->query('estado');
        $prioridad = $request->query('prioridad');
        $tipo = $request->query('tipo');
        $soloActivas = filter_var($request->query('solo_activas', false), FILTER_VALIDATE_BOOLEAN);

        $query = IncidenciaAccess::scopeQueryForUser(Incidencia::query(), $user)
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
            $op = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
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
        $paginator->getCollection()->transform(fn (Incidencia $inc) => $this->serializeIncidencia($inc, $user));

        return response()->json($paginator);
    }

    /**
     * Detalle completo de una incidencia con OTs, documentos y permisos efectivos del usuario.
     */
    public function show(Request $request, Incidencia $incidencia): JsonResponse
    {
        $user = $request->user();
        $this->authorizeVisibility($user, $incidencia);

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
            'data' => $this->serializeIncidencia($incidencia, $user),
            'checklist_ot_fases' => Incidencia::CHECKLIST_OT_FASES,
        ]);
    }

    /**
     * Crea una nueva incidencia (formal o vía directa ≤ 24h) — solo Comercial o Supervisor/Admin.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!IncidenciaAccess::canCrear($user)) {
            return response()->json([
                'message' => 'Solo los roles Comercial o Supervisor/Administrador pueden registrar incidencias.',
            ], 403);
        }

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

        $validated['creado_por'] = $user->id;
        if (($validated['canal_entrada'] ?? 'formal') === 'via_directa_dueno') {
            $validated['estado'] = 'Registro_Diferido';
            $validated['fecha_via_directa'] = now();
            $validated['limite_formalizacion_at'] = now()->addHours(24);
            $validated['notificado_por_id'] = $user->id;
            $validated['notificado_por_nombre'] = $validated['notificado_por_nombre'] ?? $user->name;
        }

        $incidencia = Incidencia::create($validated);

        if (!empty($incidencia->tecnico_id)) {
            $tecnico = User::find($incidencia->tecnico_id);
            if ($tecnico) {
                IncidenciaNotificationService::notificarIncidenciaAsignada($incidencia, $tecnico, $user);
            }
        }

        $incidencia->load(['cliente', 'ubicacion', 'servicio', 'tecnico', 'brigada', 'ordenesTrabajo', 'documentos']);

        return response()->json([
            'message' => 'Incidencia creada correctamente.',
            'data' => $this->serializeIncidencia($incidencia, $user),
        ], 201);
    }

    /**
     * Permite a un técnico/especialista (o supervisor) tomar una incidencia disponible.
     */
    public function tomar(Request $request, Incidencia $incidencia): JsonResponse
    {
        $user = $request->user();
        $this->authorizeVisibility($user, $incidencia);

        if (!IncidenciaAccess::canTomar($user, $incidencia)) {
            return response()->json([
                'message' => 'Esta incidencia no está disponible para ser tomada o no tienes permisos para tomarla.',
            ], 403);
        }

        $incidencia->update([
            'tecnico_id' => $user->id,
            'fecha_asignacion' => $incidencia->fecha_asignacion ?: now(),
            'estado' => $incidencia->estado === 'Pendiente' ? 'Asignada' : $incidencia->estado,
        ]);

        $incidencia->registrarDocumento(
            2,
            'acuse_recibo',
            "Incidencia tomada por {$user->name}",
            "El especialista {$user->name} aceptó la incidencia {$incidencia->codigo} vía API / Móvil.",
            null,
            false
        );

        IncidenciaNotificationService::notificarIncidenciaTomada($incidencia, $user);

        $incidencia->load(['cliente', 'ubicacion', 'servicio', 'tecnico', 'brigada', 'ordenesTrabajo', 'documentos']);

        return response()->json([
            'message' => "Incidencia {$incidencia->codigo} tomada correctamente.",
            'data' => $this->serializeIncidencia($incidencia, $user),
        ]);
    }

    /**
     * Actualiza datos operativos, cierre comercial o Análisis Post-Incidente respetando los permisos por rol.
     */
    public function update(Request $request, Incidencia $incidencia): JsonResponse
    {
        $user = $request->user();
        $this->authorizeVisibility($user, $incidencia);
        $incidencia->loadMissing('ordenesTrabajo');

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

        $camposAnalisis = [
            'postmortem_completado',
            'leccion_aprendida',
            'accion_correctiva',
            'es_reincidente',
            'actualizo_base_conocimiento',
            'kb_titulo',
            'kb_procedimiento',
            'propuesta_mejora',
        ];
        $camposCierreComercial = [
            'conformidad_cliente',
            'confirmacion_cliente_via',
            'observaciones_cierre_comercial',
        ];
        $camposAsignacion = ['tecnico_id', 'brigada_id', 'departamento_asignado'];

        $keys = array_keys($validated);
        $soloAnalisis = !empty($keys) && empty(array_diff($keys, $camposAnalisis));
        $soloCierre = !empty($keys) && empty(array_diff($keys, array_merge($camposCierreComercial, ['estado'])));

        if (array_key_exists('estado', $validated) && $validated['estado'] !== $incidencia->estado) {
            if (!IncidenciaAccess::canCambiarEstado($user, $incidencia, $validated['estado'])) {
                return response()->json([
                    'message' => 'No tienes permisos para cambiar la incidencia a ese estado en este momento.',
                ], 403);
            }
        }

        if (!IncidenciaAccess::isSupervisorOrAdmin($user)) {
            $tocaAnalisis = !empty(array_intersect($keys, $camposAnalisis));
            if ($tocaAnalisis && !IncidenciaAccess::canAgregarAnalisisPostIncidente($user, $incidencia)) {
                return response()->json([
                    'message' => 'Solo puedes registrar el Análisis Post-Incidente cuando la incidencia esté Cerrada.',
                ], 403);
            }

            $tocaAsignacion = array_key_exists('tecnico_id', $validated)
                && (int) ($validated['tecnico_id'] ?? 0) !== (int) ($incidencia->tecnico_id ?? 0);
            if ($tocaAsignacion && !IncidenciaAccess::canAsignar($user, $incidencia)) {
                return response()->json([
                    'message' => 'No tienes permisos para asignar o reasignar técnicos en esta incidencia.',
                ], 403);
            }

            if ($soloAnalisis) {
                // Comercial o Supervisor autorizado para Análisis Post-Incidente en Cerrada
            } elseif ($soloCierre && IncidenciaAccess::canValidarCierre($user, $incidencia)) {
                // Comercial validando el cierre tras revisión de Supervisor
                $validated['cerrado_por'] = $user->id;
                $validated['confirmacion_cliente_fecha'] = now();
                if (($validated['estado'] ?? null) === 'Cerrada' && !$incidencia->fecha_cierre) {
                    $validated['fecha_cierre'] = now();
                }
            } elseif (!IncidenciaAccess::canEditarDatos($user, $incidencia)) {
                return response()->json([
                    'message' => IncidenciaAccess::isComercial($user)
                        ? 'Esta incidencia ya fue aceptada por el técnico. Como Comercial solo puedes revisar su avance hasta validar el cierre y completar el Análisis Post-Incidente.'
                        : 'No tienes permisos para editar los datos de esta incidencia.',
                ], 403);
            }
        }

        if (array_key_exists('postmortem_completado', $validated) && $validated['postmortem_completado'] && !$incidencia->postmortem_completado) {
            $validated['postmortem_fecha'] = now();
            $validated['postmortem_responsable_id'] = $user->id;
        }

        $tecnicoAnterior = (int) ($incidencia->tecnico_id ?? 0);
        $incidencia->update($validated);

        if (
            array_key_exists('tecnico_id', $validated)
            && !empty($incidencia->tecnico_id)
            && (int) $incidencia->tecnico_id !== $tecnicoAnterior
        ) {
            $tecnico = User::find($incidencia->tecnico_id);
            if ($tecnico) {
                IncidenciaNotificationService::notificarIncidenciaAsignada($incidencia, $tecnico, $user);
            }
        }

        $incidencia->load(['cliente', 'ubicacion', 'servicio', 'tecnico', 'brigada', 'ordenesTrabajo', 'documentos']);

        return response()->json([
            'message' => 'Incidencia actualizada correctamente.',
            'data' => $this->serializeIncidencia($incidencia, $user),
        ]);
    }

    /**
     * Cambio de estado para el tablero Kanban respetando las reglas por rol.
     */
    public function cambiarEstado(Request $request, Incidencia $incidencia): JsonResponse
    {
        $user = $request->user();
        $this->authorizeVisibility($user, $incidencia);
        $incidencia->loadMissing('ordenesTrabajo');

        $validated = $request->validate([
            'estado' => ['required', Rule::in(array_keys(Incidencia::ESTADO_LABELS))],
            'notas_supervisor' => ['nullable', 'string'],
        ]);

        $anterior = $incidencia->estado;
        $nuevo = $validated['estado'];

        if (!IncidenciaAccess::canCambiarEstado($user, $incidencia, $nuevo)) {
            return response()->json([
                'message' => 'No tienes privilegio para mover esta incidencia al estado solicitado.',
            ], 403);
        }

        if ($anterior !== $nuevo) {
            $updates = ['estado' => $nuevo];
            if (!empty($validated['notas_supervisor']) && IncidenciaAccess::isSupervisorOrAdmin($user)) {
                $updates['notas_supervisor'] = $validated['notas_supervisor'];
            }
            if ($nuevo === 'Revisada_Supervisor' && !$incidencia->fecha_revision_supervisor) {
                $updates['fecha_revision_supervisor'] = now();
                $updates['revisado_por'] = $user->id;
            }
            if ($nuevo === 'Resuelta' && !$incidencia->fecha_resolucion) {
                $updates['fecha_resolucion'] = now();
            }
            if ($nuevo === 'Cerrada' && !$incidencia->fecha_cierre) {
                $updates['fecha_cierre'] = now();
                $updates['cerrado_por'] = $user->id;
            }

            $incidencia->update($updates);

            $incidencia->registrarDocumento(
                $incidencia->tramo_actual,
                'ticket',
                'Cambio de estado (API / Móvil)',
                (Incidencia::ESTADO_LABELS[$anterior] ?? $anterior)
                    . ' → ' . (Incidencia::ESTADO_LABELS[$nuevo] ?? $nuevo)
                    . ' · Por: ' . ($user->name ?? 'Usuario'),
                null,
                false
            );
        }

        $incidencia->load(['cliente', 'ubicacion', 'servicio', 'tecnico', 'brigada', 'ordenesTrabajo', 'documentos']);

        return response()->json([
            'message' => 'Estado actualizado correctamente.',
            'data' => $this->serializeIncidencia($incidencia, $user),
        ]);
    }

    private function authorizeVisibility(?User $user, Incidencia $incidencia): void
    {
        $visible = IncidenciaAccess::scopeQueryForUser(
            Incidencia::query()->whereKey($incidencia->id),
            $user
        )->exists();

        abort_unless($visible, 403, 'No tienes permisos para consultar esta incidencia.');
    }

    private function serializeIncidencia(Incidencia $inc, ?User $user = null): array
    {
        $inc->loadMissing('ordenesTrabajo');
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
        $data['fue_aceptada_por_tecnico'] = $inc->fueAceptadaPorTecnico();
        $data['puede_tomar'] = IncidenciaAccess::canTomar($user, $inc);
        $data['puede_editar'] = IncidenciaAccess::canEditarDatos($user, $inc);
        $data['puede_asignar'] = IncidenciaAccess::canAsignar($user, $inc);
        $data['puede_validar_cierre'] = IncidenciaAccess::canValidarCierre($user, $inc);
        $data['puede_analisis_post_incidente'] = IncidenciaAccess::canAgregarAnalisisPostIncidente($user, $inc);

        if ($inc->relationLoaded('ordenesTrabajo')) {
            $data['ordenes_trabajo'] = $inc->ordenesTrabajo->map(function ($ot) use ($inc, $user) {
                $ot->setRelation('incidencia', $inc);
                $puedeDescargar = IncidenciaAccess::canDescargarOImprimirOt($user, $ot);
                $arr = $ot->toArray();
                unset($arr['incidencia']);
                $arr['esta_acusada'] = $ot->estaAcusada();
                $arr['puede_descargar'] = $puedeDescargar;
                $arr['motivo_bloqueo_descarga'] = IncidenciaAccess::motivoBloqueoDescargaOt($user, $ot);
                $arr['preview_url'] = url("/api/ordenes-trabajo/{$ot->id}/vista-previa");
                $arr['pdf_url'] = $puedeDescargar ? url("/api/ordenes-trabajo/{$ot->id}/pdf") : null;
                $arr['imprimir_url'] = $puedeDescargar ? url("/api/ordenes-trabajo/{$ot->id}/imprimir") : null;
                return $arr;
            })->values()->all();
        }

        return $data;
    }
}
