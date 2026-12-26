<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ampliar tabla incidencias con Tramos 0–6 del flujo DataPlus
        Schema::table('incidencias', function (Blueprint $table) {
            // Tramo 0: Entrada y Vía Directa del Dueño
            if (!Schema::hasColumn('incidencias', 'canal_entrada')) {
                $table->string('canal_entrada', 40)->default('formal')->after('codigo'); // formal | via_directa_dueno
            }
            if (!Schema::hasColumn('incidencias', 'origen_incidencia')) {
                $table->string('origen_incidencia', 40)->default('cliente')->after('canal_entrada'); // cliente | monitorizacion | dueno | tecnico | correo | telefono | whatsapp
            }
            if (!Schema::hasColumn('incidencias', 'notificado_por_id')) {
                $table->foreignId('notificado_por_id')->nullable()->after('creado_por')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('incidencias', 'notificado_por_nombre')) {
                $table->string('notificado_por_nombre')->nullable()->after('notificado_por_id');
            }
            if (!Schema::hasColumn('incidencias', 'fecha_via_directa')) {
                $table->dateTime('fecha_via_directa')->nullable()->after('fecha_reporte');
            }
            if (!Schema::hasColumn('incidencias', 'limite_formalizacion_at')) {
                $table->dateTime('limite_formalizacion_at')->nullable()->after('fecha_via_directa');
            }
            if (!Schema::hasColumn('incidencias', 'formalizado_en_cg_at')) {
                $table->dateTime('formalizado_en_cg_at')->nullable()->after('limite_formalizacion_at');
            }
            if (!Schema::hasColumn('incidencias', 'formalizado_por')) {
                $table->foreignId('formalizado_por')->nullable()->after('formalizado_en_cg_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('incidencias', 'es_retroactiva')) {
                $table->boolean('es_retroactiva')->default(false)->after('formalizado_por');
            }

            // Tramo 1: Triaje y Matriz de Clasificación (Centro de Gestión)
            if (!Schema::hasColumn('incidencias', 'departamento_asignado')) {
                $table->string('departamento_asignado', 60)->nullable()->after('tipo'); // Centro_Gestion | Soporte_ID | Operacion_Instalaciones
            }
            if (!Schema::hasColumn('incidencias', 'tipo_atencion')) {
                $table->string('tipo_atencion', 30)->default('campo')->after('departamento_asignado'); // remoto | campo | mixto
            }
            if (!Schema::hasColumn('incidencias', 'requiere_diagnostico_previo')) {
                $table->boolean('requiere_diagnostico_previo')->default(false)->after('tipo_atencion');
            }
            if (!Schema::hasColumn('incidencias', 'ventana_horaria')) {
                $table->string('ventana_horaria', 100)->nullable()->after('telefono_local');
            }
            if (!Schema::hasColumn('incidencias', 'evidencias_entrada')) {
                $table->json('evidencias_entrada')->nullable()->after('descripcion');
            }

            // Tramo 3: Diagnóstico (Soporte I+D)
            if (!Schema::hasColumn('incidencias', 'diagnostico_pruebas_logs')) {
                $table->text('diagnostico_pruebas_logs')->nullable()->after('diagnostico');
            }
            if (!Schema::hasColumn('incidencias', 'diagnostico_causa_preliminar')) {
                $table->text('diagnostico_causa_preliminar')->nullable()->after('diagnostico_pruebas_logs');
            }
            if (!Schema::hasColumn('incidencias', 'propuesta_solucion')) {
                $table->text('propuesta_solucion')->nullable()->after('diagnostico_causa_preliminar');
            }
            if (!Schema::hasColumn('incidencias', 'repuestos_sugeridos')) {
                $table->text('repuestos_sugeridos')->nullable()->after('propuesta_solucion');
            }
            if (!Schema::hasColumn('incidencias', 'tiempo_estimado_horas')) {
                $table->decimal('tiempo_estimado_horas', 6, 2)->nullable()->after('repuestos_sugeridos');
            }
            if (!Schema::hasColumn('incidencias', 'diagnostico_fecha')) {
                $table->dateTime('diagnostico_fecha')->nullable()->after('tiempo_estimado_horas');
            }
            if (!Schema::hasColumn('incidencias', 'diagnostico_por')) {
                $table->foreignId('diagnostico_por')->nullable()->after('diagnostico_fecha')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('incidencias', 'requiere_visita_campo')) {
                $table->boolean('requiere_visita_campo')->default(true)->after('diagnostico_por');
            }

            // Tramo 4: Intervención en Campo (Operación e Instalaciones)
            if (!Schema::hasColumn('incidencias', 'checklist_intervencion')) {
                $table->json('checklist_intervencion')->nullable()->after('solucion');
            }
            if (!Schema::hasColumn('incidencias', 'materiales_usados')) {
                $table->json('materiales_usados')->nullable()->after('checklist_intervencion');
            }
            if (!Schema::hasColumn('incidencias', 'fotos_antes')) {
                $table->json('fotos_antes')->nullable()->after('materiales_usados');
            }
            if (!Schema::hasColumn('incidencias', 'fotos_despues')) {
                $table->json('fotos_despues')->nullable()->after('fotos_antes');
            }
            if (!Schema::hasColumn('incidencias', 'acta_conformidad_estado')) {
                $table->string('acta_conformidad_estado', 30)->default('pendiente')->after('conformidad_cliente'); // pendiente | conforme | no_conforme
            }
            if (!Schema::hasColumn('incidencias', 'acta_conformidad_firma_nombre')) {
                $table->string('acta_conformidad_firma_nombre')->nullable()->after('acta_conformidad_estado');
            }
            if (!Schema::hasColumn('incidencias', 'acta_conformidad_fecha')) {
                $table->dateTime('acta_conformidad_fecha')->nullable()->after('acta_conformidad_firma_nombre');
            }
            if (!Schema::hasColumn('incidencias', 'acta_conformidad_notas')) {
                $table->text('acta_conformidad_notas')->nullable()->after('acta_conformidad_fecha');
            }
            if (!Schema::hasColumn('incidencias', 'acta_conformidad_archivo')) {
                $table->string('acta_conformidad_archivo')->nullable()->after('acta_conformidad_notas');
            }
            if (!Schema::hasColumn('incidencias', 'resuelta_primera_visita')) {
                $table->boolean('resuelta_primera_visita')->nullable()->after('acta_conformidad_archivo');
            }
            if (!Schema::hasColumn('incidencias', 'visitas_count')) {
                $table->unsignedSmallInteger('visitas_count')->default(1)->after('resuelta_primera_visita');
            }

            // Tramo 5: Cierre, Confirmación, Tiempos y Costes por Departamento
            if (!Schema::hasColumn('incidencias', 'causa_raiz_definitiva')) {
                $table->text('causa_raiz_definitiva')->nullable()->after('solucion');
            }
            if (!Schema::hasColumn('incidencias', 'confirmacion_cliente_via')) {
                $table->string('confirmacion_cliente_via', 40)->nullable()->after('observaciones_cierre_comercial'); // correo | llamada | whatsapp | firma_sitio
            }
            if (!Schema::hasColumn('incidencias', 'confirmacion_cliente_fecha')) {
                $table->dateTime('confirmacion_cliente_fecha')->nullable()->after('confirmacion_cliente_via');
            }
            if (!Schema::hasColumn('incidencias', 'confirmacion_cliente_detalle')) {
                $table->text('confirmacion_cliente_detalle')->nullable()->after('confirmacion_cliente_fecha');
            }
            if (!Schema::hasColumn('incidencias', 'proximo_mantenimiento')) {
                $table->date('proximo_mantenimiento')->nullable()->after('confirmacion_cliente_detalle');
            }
            if (!Schema::hasColumn('incidencias', 'horas_centro_gestion')) {
                $table->decimal('horas_centro_gestion', 6, 2)->default(0)->nullable()->after('detalle_gastos');
            }
            if (!Schema::hasColumn('incidencias', 'horas_soporte_id')) {
                $table->decimal('horas_soporte_id', 6, 2)->default(0)->nullable()->after('horas_centro_gestion');
            }
            if (!Schema::hasColumn('incidencias', 'horas_operaciones')) {
                $table->decimal('horas_operaciones', 6, 2)->default(0)->nullable()->after('horas_soporte_id');
            }

            // Tramo 6: Post-mortem y Mejora Continua
            if (!Schema::hasColumn('incidencias', 'postmortem_completado')) {
                $table->boolean('postmortem_completado')->default(false)->after('horas_operaciones');
            }
            if (!Schema::hasColumn('incidencias', 'leccion_aprendida')) {
                $table->text('leccion_aprendida')->nullable()->after('postmortem_completado');
            }
            if (!Schema::hasColumn('incidencias', 'accion_correctiva')) {
                $table->text('accion_correctiva')->nullable()->after('leccion_aprendida');
            }
            if (!Schema::hasColumn('incidencias', 'postmortem_responsable_id')) {
                $table->foreignId('postmortem_responsable_id')->nullable()->after('accion_correctiva')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('incidencias', 'actualizo_base_conocimiento')) {
                $table->boolean('actualizo_base_conocimiento')->default(false)->after('postmortem_responsable_id');
            }
            if (!Schema::hasColumn('incidencias', 'kb_titulo')) {
                $table->string('kb_titulo')->nullable()->after('actualizo_base_conocimiento');
            }
            if (!Schema::hasColumn('incidencias', 'kb_procedimiento')) {
                $table->text('kb_procedimiento')->nullable()->after('kb_titulo');
            }
            if (!Schema::hasColumn('incidencias', 'es_reincidente')) {
                $table->boolean('es_reincidente')->default(false)->after('kb_procedimiento');
            }
            if (!Schema::hasColumn('incidencias', 'propuesta_mejora')) {
                $table->text('propuesta_mejora')->nullable()->after('es_reincidente');
            }
            if (!Schema::hasColumn('incidencias', 'postmortem_fecha')) {
                $table->dateTime('postmortem_fecha')->nullable()->after('propuesta_mejora');
            }
        });

        // 2. Actualizar CHECK / ENUM constraints de estado y tipo para PostgreSQL / MySQL
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE incidencias DROP CONSTRAINT IF EXISTS incidencias_estado_check');
            DB::statement("ALTER TABLE incidencias ADD CONSTRAINT incidencias_estado_check CHECK (estado::text IN ('Registro_Diferido', 'Pendiente', 'Asignada', 'En_Diagnostico', 'En_Progreso', 'En_Espera', 'Resuelta', 'Revisada_Supervisor', 'Cerrada', 'Cancelada'))");

            DB::statement('ALTER TABLE incidencias DROP CONSTRAINT IF EXISTS incidencias_tipo_check');
            DB::statement("ALTER TABLE incidencias ADD CONSTRAINT incidencias_tipo_check CHECK (tipo::text IN ('CCTV', 'SACI', 'Alarma', 'Control_Acceso', 'Redes', 'Gestion_Remota'))");
        } elseif ($driver === 'mysql') {
            DB::statement("ALTER TABLE incidencias MODIFY COLUMN estado ENUM('Registro_Diferido', 'Pendiente', 'Asignada', 'En_Diagnostico', 'En_Progreso', 'En_Espera', 'Resuelta', 'Revisada_Supervisor', 'Cerrada', 'Cancelada') NOT NULL DEFAULT 'Pendiente'");
            DB::statement("ALTER TABLE incidencias MODIFY COLUMN tipo ENUM('CCTV', 'SACI', 'Alarma', 'Control_Acceso', 'Redes', 'Gestion_Remota') NOT NULL DEFAULT 'CCTV'");
        }

        // 3. Tabla de Órdenes de Trabajo (OT) vinculadas a Incidencias (soporta OT inicial, derivada, retroactiva y reprogramada)
        if (!Schema::hasTable('ordenes_trabajo')) {
            Schema::create('ordenes_trabajo', function (Blueprint $table) {
                $table->id();
                $table->string('numero_ot', 40)->unique();
                $table->foreignId('incidencia_id')->constrained('incidencias')->cascadeOnDelete();
                $table->string('tipo_ot', 30)->default('campo'); // diagnostico | campo | reprogramacion | retroactiva
                $table->string('departamento_destino', 60)->default('Operacion_Instalaciones'); // Soporte_ID | Operacion_Instalaciones
                $table->foreignId('especialista_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('brigada_id')->nullable()->constrained('brigadas')->nullOnDelete();
                $table->text('alcance')->nullable();
                $table->dateTime('sla_objetivo_at')->nullable();
                $table->string('ventana_horaria', 100)->nullable();
                $table->string('contacto_sitio', 150)->nullable();
                $table->string('telefono_sitio', 60)->nullable();
                $table->text('contexto_equipo')->nullable();
                $table->string('estado_ot', 30)->default('emitida'); // emitida | acusada | en_ejecucion | completada | reprogramada | cancelada
                $table->dateTime('acuse_recibo_at')->nullable();
                $table->foreignId('acuse_recibo_por')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('hora_inicio_visita')->nullable();
                $table->dateTime('hora_fin_visita')->nullable();
                $table->boolean('firmada_cliente')->default(false);
                $table->string('firma_cliente_nombre')->nullable();
                $table->string('ot_firmada_archivo')->nullable();
                $table->boolean('resuelta_primera_visita')->nullable();
                $table->text('causa_raiz_parcial')->nullable();
                $table->text('plan_accion')->nullable();
                $table->text('motivo_reprogramacion')->nullable();
                $table->boolean('es_retroactiva')->default(false);
                $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['incidencia_id', 'estado_ot']);
            });
        }

        // 4. Tabla de Documentos y Trazabilidad por Tramo (0–6)
        if (!Schema::hasTable('incidencia_documentos')) {
            Schema::create('incidencia_documentos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('incidencia_id')->constrained('incidencias')->cascadeOnDelete();
                $table->unsignedTinyInteger('tramo')->default(0); // 0..6
                $table->string('tipo_documento', 60); // registro_entrada | notificacion_via_directa | ticket | ficha_cliente | evidencia | ot | paquete_contexto | acuse_recibo | informe_diagnostico | propuesta_solucion | ot_firmada | checklist | registro_materiales | fotos_antes | fotos_despues | acta_conformidad | causa_raiz_parcial | informe_final | confirmacion_cliente | leccion_aprendida | kb_articulo | propuesta_mejora
                $table->string('titulo');
                $table->text('resumen')->nullable();
                $table->string('archivo_path')->nullable();
                $table->boolean('obligatorio')->default(false);
                $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['incidencia_id', 'tramo']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('incidencia_documentos');
        Schema::dropIfExists('ordenes_trabajo');
    }
};
