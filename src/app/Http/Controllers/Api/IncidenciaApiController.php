<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Incidencia;
use App\Models\OrdenTrabajo;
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
            'nivel_3_departamentos' => Incidencia::NIVEL_3_LABELS,
            'satisfaccion_remota_estados' => Incidencia::SATISFACCION_REMOTA_LABELS,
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
        if (empty(trim((string) ($validated['ventana_horaria'] ?? '')))) {
            $validated['ventana_horaria'] = '09:00';
        }
        if (($validated['canal_entrada'] ?? 'formal') === 'via_directa_dueno') {
            $validated['estado'] = 'Registro_Diferido';
            $validated['fecha_via_directa'] = now();
            $validated['limite_formalizacion_at'] = now()->addHours(24);
            $validated['notificado_por_id'] = $user->id;
            $validated['notificado_por_nombre'] = $validated['notificado_por_nombre'] ?? $user->name;
        } else {
            $validated['estado'] = 'Pendiente';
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
     * Permite a un técnico/especialista solicitar asignación de una incidencia sin asignar.
     */
    public function pedirAsignacion(Request $request, Incidencia $incidencia): JsonResponse
    {
        $user = $request->user();
        $this->authorizeVisibility($user, $incidencia);

        if (!IncidenciaAccess::canPedirAsignacion($user, $incidencia)) {
            return response()->json([
                'message' => 'Solo los técnicos o especialistas pueden solicitar asignación de una incidencia Sin Asignar.',
            ], 403);
        }

        $incidencia->registrarDocumento(
            1,
            'solicitud_asignacion',
            "Solicitud de asignación de {$user->name}",
            "El técnico/especialista {$user->name} solicitó que se le asigne la incidencia {$incidencia->codigo} vía API / Móvil.",
            null,
            false
        );

        IncidenciaNotificationService::notificarSolicitudAsignacion($incidencia, $user);

        return response()->json([
            'message' => "Solicitud de asignación enviada para {$incidencia->codigo}.",
            'data' => $this->serializeIncidencia($incidencia->fresh(['cliente', 'ubicacion', 'servicio', 'tecnico', 'brigada', 'ordenesTrabajo', 'documentos']), $user),
        ]);
    }

    /**
     * Permite a un supervisor/admin tomar una incidencia disponible.
     */
    public function tomar(Request $request, Incidencia $incidencia): JsonResponse
    {
        $user = $request->user();
        $this->authorizeVisibility($user, $incidencia);

        if (!IncidenciaAccess::canTomar($user, $incidencia)) {
            return response()->json([
                'message' => 'Solo un Supervisor o Administrador puede tomar directamente una incidencia. Los técnicos deben usar pedir-asignacion.',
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
            'tecnicos_convocados' => ['nullable', 'array'],
            'tecnicos_convocados.*' => ['integer', 'exists:users,id'],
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
            'satisfaccion_remota_estado' => ['nullable', Rule::in(array_keys(Incidencia::SATISFACCION_REMOTA_LABELS))],
            'satisfaccion_remota_notas' => ['nullable', 'string'],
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
            'requiere_segunda_intervencion' => ['nullable', 'boolean'],
            'escalada_nivel_3' => ['nullable', 'boolean'],
            'nivel_3_departamento' => ['nullable', Rule::in(array_keys(Incidencia::NIVEL_3_LABELS))],
            'nivel_3_notas' => ['nullable', 'string'],
            'causa_raiz_definitiva' => ['nullable', 'string'],
            'solucion' => ['nullable', 'string'],
            'fecha_resolucion' => ['nullable', 'date'],
            'notas_supervisor' => ['nullable', 'string'],
            'horas_centro_gestion' => ['nullable', 'numeric', 'min:0'],
            'horas_soporte_id' => ['nullable', 'numeric', 'min:0'],
            'horas_operaciones' => ['nullable', 'numeric', 'min:0'],
            'gasto_transporte' => ['nullable', 'numeric', 'min:0'],
            'gasto_almuerzo' => ['nullable', 'numeric', 'min:0'],
            'costo_estimado' => ['nullable', 'numeric', 'min:0'],
            'monto_facturado' => ['nullable', 'numeric', 'min:0'],
            'detalle_gastos' => ['nullable', 'string'],
            'conformidad_cliente' => ['nullable', 'boolean'],
            'confirmacion_cliente_via' => ['nullable', 'string', 'max:50'],
            'observaciones_cierre_comercial' => ['nullable', 'string'],
            'postmortem_completado' => ['nullable', 'boolean'],
            'leccion_aprendida' => ['nullable', 'string'],
            'accion_correctiva' => ['nullable', 'string'],
            'es_reincidente' => ['nullable', 'boolean'],
            'actualizo_base_conocimiento' => ['nullable', 'boolean'],
            'kb_origen_incidencia_id' => ['nullable', 'integer', 'exists:incidencias,id'],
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
            'kb_origen_incidencia_id',
            'kb_titulo',
            'kb_procedimiento',
            'propuesta_mejora',
        ];
        $camposCierreComercial = [
            'gasto_transporte',
            'gasto_almuerzo',
            'costo_estimado',
            'monto_facturado',
            'detalle_gastos',
            'conformidad_cliente',
            'confirmacion_cliente_via',
            'observaciones_cierre_comercial',
        ];
        $camposCierreTecnico = [
            'causa_raiz_definitiva',
            'solucion',
            'fecha_resolucion',
        ];
        $camposCierreSupervisor = ['notas_supervisor'];
        $camposEntrada = [
            'prioridad',
            'contacto_local',
            'telefono_local',
            'direccion_incidencia',
        ];
        $camposDiagnostico = [
            'diagnostico',
            'diagnostico_pruebas_logs',
            'diagnostico_causa_preliminar',
            'propuesta_solucion',
            'repuestos_sugeridos',
            'tiempo_estimado_horas',
            'satisfaccion_remota_estado',
            'satisfaccion_remota_notas',
        ];
        $camposCampo = [
            'checklist_intervencion',
            'materiales_usados',
            'acta_conformidad_estado',
            'acta_conformidad_firma_nombre',
            'acta_conformidad_notas',
            'resuelta_primera_visita',
            'requiere_segunda_intervencion',
            'escalada_nivel_3',
            'nivel_3_departamento',
            'nivel_3_notas',
        ];
        $camposAsignacion = ['tecnico_id', 'tecnicos_convocados', 'brigada_id', 'departamento_asignado'];
        $camposSolicitarCampo = ['requiere_visita_campo'];
        $camposVentanaHoraria = ['ventana_horaria'];

        $keys = array_keys($validated);
        $camposOperativos = array_diff(
            $keys,
            $camposAnalisis,
            $camposCierreComercial,
            $camposCierreTecnico,
            $camposCierreSupervisor,
            $camposEntrada,
            $camposDiagnostico,
            $camposCampo,
            $camposAsignacion,
            $camposSolicitarCampo,
            $camposVentanaHoraria,
            ['estado', 'horas_centro_gestion', 'horas_soporte_id', 'horas_operaciones']
        );

        if (array_key_exists('estado', $validated) && $validated['estado'] !== $incidencia->estado) {
            if (!IncidenciaAccess::canCambiarEstado($user, $incidencia, $validated['estado'])) {
                return response()->json([
                    'message' => 'No tienes permisos para cambiar la incidencia a ese estado en este momento.',
                ], 403);
            }
        }

        // Regla global: si el responsable final es Comercial, nunca puede ir a Intervención en Campo
        $tecnicoFinalId = array_key_exists('tecnico_id', $validated) ? $validated['tecnico_id'] : $incidencia->tecnico_id;
        $tecnicoFinal = !empty($tecnicoFinalId) ? User::find($tecnicoFinalId) : null;
        if ($tecnicoFinal && IncidenciaAccess::isComercial($tecnicoFinal)) {
            if (!empty($validated['requiere_visita_campo'])) {
                return response()->json([
                    'message' => 'Una incidencia asignada a Comercial solo puede atenderse por diagnóstico remoto, no como intervención de campo.',
                ], 422);
            }
            $validated['requiere_visita_campo'] = false;
        }

        if (!IncidenciaAccess::isSupervisorOrAdmin($user)) {
            $tocaVentana = array_key_exists('ventana_horaria', $validated)
                && trim((string) ($validated['ventana_horaria'] ?? '')) !== trim((string) ($incidencia->ventana_horaria ?? ''));
            if ($tocaVentana && !IncidenciaAccess::canEditarVentanaHoraria($user)) {
                return response()->json([
                    'message' => 'Solo Comercial o Supervisor pueden modificar la ventana horaria.',
                ], 403);
            }

            if (!empty(array_intersect($keys, $camposEntrada)) && !IncidenciaAccess::canEditarEntrada($user, $incidencia)) {
                return response()->json([
                    'message' => 'No tienes permisos para editar los datos de Entrada de esta incidencia.',
                ], 403);
            }

            if (!empty(array_intersect($keys, $camposAsignacion)) && !IncidenciaAccess::canAsignar($user, $incidencia)) {
                return response()->json([
                    'message' => 'No tienes permisos para asignar o reasignar responsables en esta incidencia.',
                ], 403);
            }

            if (!empty(array_intersect($keys, $camposDiagnostico)) && !IncidenciaAccess::canEditarDiagnostico($user, $incidencia)) {
                return response()->json([
                    'message' => IncidenciaAccess::isComercial($user)
                        ? 'Como Comercial solo puedes visualizar el diagnóstico cuando la incidencia está asignada a un técnico o especialista.'
                        : 'No tienes permisos para editar el diagnóstico técnico de esta incidencia.',
                ], 403);
            }

            if (!empty(array_intersect($keys, $camposCampo)) && !IncidenciaAccess::canEditarCampo($user, $incidencia)) {
                return response()->json([
                    'message' => IncidenciaAccess::isComercial($user)
                        ? 'Como Comercial solo puedes visualizar la intervención en campo.'
                        : 'No tienes permisos para editar la intervención en campo de esta incidencia.',
                ], 403);
            }

            if (!empty(array_intersect($keys, $camposCierreSupervisor))) {
                return response()->json([
                    'message' => 'Solo el Supervisor o Administrador puede registrar el dictamen del supervisor.',
                ], 403);
            }

            if (!empty(array_intersect($keys, $camposAnalisis)) && !IncidenciaAccess::canAgregarAnalisisPostIncidente($user, $incidencia)) {
                return response()->json([
                    'message' => 'Solo puedes registrar el Análisis Post-Incidente cuando la incidencia esté Cerrada (Comercial, Supervisor o Técnico involucrado).',
                ], 403);
            }

            if (!empty(array_intersect($keys, $camposSolicitarCampo)) && !IncidenciaAccess::canSolicitarCampo($user, $incidencia)) {
                return response()->json([
                    'message' => 'No tienes permisos para derivar a campo esta incidencia.',
                ], 403);
            }

            if (!empty(array_intersect($keys, $camposCierreTecnico)) && !IncidenciaAccess::canEditarCierreTecnico($user, $incidencia)) {
                return response()->json([
                    'message' => 'No tienes permisos para completar el cierre técnico de esta incidencia.',
                ], 403);
            }

            $tocaCierreComercial = !empty(array_intersect($keys, $camposCierreComercial));
            if ($tocaCierreComercial && !IncidenciaAccess::canEditarCierreComercial($user, $incidencia)) {
                return response()->json([
                    'message' => 'El cierre comercial solo puede ser completado por Comercial cuando la incidencia esté solucionada o por un Supervisor.',
                ], 403);
            }

            if ($tocaCierreComercial && IncidenciaAccess::canValidarCierre($user, $incidencia)) {
                $validated['cerrado_por'] = $user->id;
                $validated['confirmacion_cliente_fecha'] = now();
                if (($validated['estado'] ?? null) === 'Cerrada' && !$incidencia->fecha_cierre) {
                    $validated['fecha_cierre'] = now();
                }
            }

            if (!empty($camposOperativos) && !IncidenciaAccess::canEditarDatos($user, $incidencia)) {
                return response()->json([
                    'message' => 'No tienes permisos para editar los datos de esta incidencia.',
                ], 403);
            }
        }

        // Autocompletar procedimiento KB existente si se seleccionó kb_origen_incidencia_id
        if (!empty($validated['actualizo_base_conocimiento']) && !empty($validated['kb_origen_incidencia_id'])) {
            $origen = Incidencia::find($validated['kb_origen_incidencia_id']);
            if ($origen) {
                if (empty(trim((string) ($validated['kb_titulo'] ?? '')))) {
                    $validated['kb_titulo'] = $origen->kb_titulo;
                }
                if (empty(trim((string) ($validated['kb_procedimiento'] ?? '')))) {
                    $validated['kb_procedimiento'] = $origen->kb_procedimiento;
                }
            }
        }

        if (
            IncidenciaAccess::canAgregarAnalisisPostIncidente($user, $incidencia)
            && !empty(trim((string) ($validated['leccion_aprendida'] ?? $incidencia->leccion_aprendida)))
            && !empty(trim((string) ($validated['accion_correctiva'] ?? $incidencia->accion_correctiva)))
            && (!array_key_exists('postmortem_completado', $validated) || $validated['postmortem_completado'] === true)
        ) {
            $validated['postmortem_completado'] = true;
            $validated['postmortem_fecha'] = $incidencia->postmortem_fecha ?: now();
            $validated['postmortem_responsable_id'] = $incidencia->postmortem_responsable_id ?: $user->id;
        } elseif (array_key_exists('postmortem_completado', $validated) && $validated['postmortem_completado'] && !$incidencia->postmortem_completado) {
            $validated['postmortem_fecha'] = now();
            $validated['postmortem_responsable_id'] = $user->id;
        }

        if (array_key_exists('ventana_horaria', $validated) && empty(trim((string) ($validated['ventana_horaria'] ?? '')))) {
            $validated['ventana_horaria'] = '09:00';
        }

        // Recalcular horas automáticamente a partir de las intervenciones registradas
        $temp = clone $incidencia;
        $temp->fill($validated);
        $horas = $temp->calcularHorasAutomaticas();
        $validated['horas_centro_gestion'] = $horas['horas_centro_gestion'];
        $validated['horas_soporte_id'] = $horas['horas_soporte_id'];
        $validated['horas_operaciones'] = $horas['horas_operaciones'];

        $tecnicoAnterior = (int) ($incidencia->tecnico_id ?? 0);
        $convocadosAnteriores = $incidencia->tecnicos_convocados_ids;
        $requiereCampoAnterior = (bool) $incidencia->requiere_visita_campo;
        $asignacionCompletaAnterior = $incidencia->tieneAsignacionCompleta();
        $estadoAnterior = $incidencia->estado;

        $incidencia->update($validated);
        $incidencia->refresh();

        $nuevoTecnicoId = (int) ($incidencia->tecnico_id ?? 0);
        if ($nuevoTecnicoId > 0 && $nuevoTecnicoId !== $tecnicoAnterior) {
            $tecnico = User::find($nuevoTecnicoId);
            if ($tecnico) {
                IncidenciaNotificationService::notificarIncidenciaAsignada($incidencia, $tecnico, $user);
            }
        }

        // Notificar nuevos técnicos convocados adicionales
        $nuevosConvocados = array_diff($incidencia->tecnicos_convocados_ids, $convocadosAnteriores);
        foreach ($nuevosConvocados as $uid) {
            if ($uid === $nuevoTecnicoId) {
                continue;
            }
            $convocado = User::find($uid);
            if ($convocado) {
                IncidenciaNotificationService::notificarIncidenciaAsignada($incidencia, $convocado, $user);
            }
        }

        // Activar OT automáticamente al completar Asignación o al derivar a Campo
        $asignacionRecienCompletada = !$asignacionCompletaAnterior && $incidencia->tieneAsignacionCompleta();
        $pasoACampo = !$requiereCampoAnterior && (bool) $incidencia->requiere_visita_campo;

        if ($asignacionRecienCompletada && !$incidencia->requiere_visita_campo) {
            $tieneOtDiag = $incidencia->ordenesTrabajo()->where('tipo_ot', 'diagnostico')->exists();
            if (!$tieneOtDiag) {
                $ot = OrdenTrabajo::create([
                    'incidencia_id'        => $incidencia->id,
                    'tipo_ot'              => 'diagnostico',
                    'departamento_destino' => 'Soporte_ID',
                    'especialista_id'      => $incidencia->tecnico_id,
                    'brigada_id'           => $incidencia->brigada_id,
                    'alcance'              => $incidencia->propuesta_solucion ?: $incidencia->diagnostico,
                    'sla_objetivo_at'      => $incidencia->fecha_limite,
                    'ventana_horaria'      => $incidencia->ventana_horaria,
                    'contacto_sitio'       => $incidencia->contacto_local,
                    'telefono_sitio'       => $incidencia->telefono_local,
                    'es_retroactiva'       => (bool) $incidencia->es_retroactiva,
                ]);
                $incidencia->registrarDocumento(
                    2,
                    'ot',
                    "Orden de Trabajo {$ot->numero_ot} (Diagnóstico remoto)",
                    'Activada automáticamente al completar Asignación (API / Móvil). Sin checklist ni materiales.',
                    null,
                    true
                );
                IncidenciaNotificationService::notificarOtEmitida($ot, $user);
            }
        } elseif (($pasoACampo || ($asignacionRecienCompletada && $incidencia->requiere_visita_campo)) && !in_array($incidencia->estado, ['Cerrada', 'Cancelada'], true)) {
            $tieneOtCampo = $incidencia->ordenesTrabajo()->where('tipo_ot', 'campo')->exists();
            if (!$tieneOtCampo) {
                $ot = OrdenTrabajo::create([
                    'incidencia_id'        => $incidencia->id,
                    'tipo_ot'              => 'campo',
                    'departamento_destino' => 'Operacion_Instalaciones',
                    'especialista_id'      => $incidencia->tecnico_id,
                    'brigada_id'           => $incidencia->brigada_id,
                    'alcance'              => $incidencia->propuesta_solucion ?: ($incidencia->diagnostico ?: $incidencia->descripcion),
                    'sla_objetivo_at'      => $incidencia->fecha_limite,
                    'ventana_horaria'      => $incidencia->ventana_horaria,
                    'contacto_sitio'       => $incidencia->contacto_local,
                    'telefono_sitio'       => $incidencia->telefono_local,
                    'es_retroactiva'       => (bool) $incidencia->es_retroactiva,
                ]);
                $incidencia->registrarDocumento(
                    4,
                    'ot',
                    "Orden de Trabajo {$ot->numero_ot} (Intervención en Campo)",
                    'Activada con Checklist de Intervención y Registro de Materiales (API / Móvil).',
                    null,
                    true
                );
                IncidenciaNotificationService::notificarOtEmitida($ot, $user);
            }
        }

        if ($incidencia->estado !== $estadoAnterior) {
            $incidencia->registrarDocumento(
                $incidencia->tramo_actual,
                'ticket',
                'Avance automático del flujo (API / Móvil)',
                (Incidencia::ESTADO_LABELS[$estadoAnterior] ?? $estadoAnterior)
                    . ' → ' . (Incidencia::ESTADO_LABELS[$incidencia->estado] ?? $incidencia->estado)
                    . ' · Por: ' . ($user?->name ?? 'Usuario'),
                null,
                false
            );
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
            $extra = '';
            if ($nuevo === 'Pendiente') {
                $updates = array_merge($updates, Incidencia::camposResetSinAsignar());
                $extra = ' · Se limpiaron los datos de distribución y SLA.';
            }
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
                    . ' · Por: ' . ($user->name ?? 'Usuario')
                    . $extra,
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
        $data['etapa_label'] = $inc->etapa_label;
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
        $data['asignada_a_comercial'] = $inc->esAsignadaAComercial();
        $data['puede_pedir_asignacion'] = IncidenciaAccess::canPedirAsignacion($user, $inc);
        $data['puede_tomar'] = IncidenciaAccess::canTomar($user, $inc);
        $data['puede_editar_entrada'] = IncidenciaAccess::canEditarEntrada($user, $inc);
        $data['puede_editar'] = IncidenciaAccess::canEditarDatos($user, $inc);
        $data['puede_asignar'] = IncidenciaAccess::canAsignar($user, $inc);
        $data['puede_editar_diagnostico'] = IncidenciaAccess::canEditarDiagnostico($user, $inc);
        $data['puede_editar_campo'] = IncidenciaAccess::canEditarCampo($user, $inc);
        $data['puede_solicitar_campo'] = IncidenciaAccess::canSolicitarCampo($user, $inc);
        $data['puede_editar_cierre_tecnico'] = IncidenciaAccess::canEditarCierreTecnico($user, $inc);
        $data['puede_editar_cierre_comercial'] = IncidenciaAccess::canEditarCierreComercial($user, $inc);
        $data['puede_editar_cierre_supervisor'] = IncidenciaAccess::canEditarCierreSupervisor($user);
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
