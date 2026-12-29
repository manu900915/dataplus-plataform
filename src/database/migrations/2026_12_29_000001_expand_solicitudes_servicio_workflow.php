<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        // 1. Ampliar solicitudes_servicio y volver nullable cliente_id y descripcion
        Schema::table('solicitudes_servicio', function (Blueprint $table) {
            if (!Schema::hasColumn('solicitudes_servicio', 'nombre_contacto')) {
                $table->string('nombre_contacto', 150)->nullable()->after('codigo');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'numero_contacto')) {
                $table->string('numero_contacto', 60)->nullable()->after('nombre_contacto');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'origen_conocimiento')) {
                $table->string('origen_conocimiento', 40)->nullable()->after('numero_contacto');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'via_contacto')) {
                $table->string('via_contacto', 30)->nullable()->after('origen_conocimiento');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'fecha_visita_estimada')) {
                $table->dateTime('fecha_visita_estimada')->nullable()->after('prioridad');
            }

            // Presupuesto y diseño (solo Supervisor)
            if (!Schema::hasColumn('solicitudes_servicio', 'tiene_presupuesto_diseno')) {
                $table->boolean('tiene_presupuesto_diseno')->default(false)->after('fecha_visita_estimada');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'fecha_visita_real')) {
                $table->dateTime('fecha_visita_real')->nullable()->after('tiene_presupuesto_diseno');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'presupuesto_inicial_equipos')) {
                $table->decimal('presupuesto_inicial_equipos', 12, 2)->nullable()->default(0)->after('fecha_visita_real');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'presupuesto_inicial_mano_obra')) {
                $table->decimal('presupuesto_inicial_mano_obra', 12, 2)->nullable()->default(0)->after('presupuesto_inicial_equipos');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'presupuesto_inicial_materiales')) {
                $table->decimal('presupuesto_inicial_materiales', 12, 2)->nullable()->default(0)->after('presupuesto_inicial_mano_obra');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'descripcion_ejecucion')) {
                $table->text('descripcion_ejecucion')->nullable()->after('presupuesto_inicial_materiales');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'planos_diseno')) {
                $table->json('planos_diseno')->nullable()->after('descripcion_ejecucion');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'geolocalizacion')) {
                $table->string('geolocalizacion', 255)->nullable()->after('planos_diseno');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'alcance_tipo')) {
                $table->string('alcance_tipo', 20)->nullable()->after('geolocalizacion'); // gran | menor
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'aprobado_cliente')) {
                $table->boolean('aprobado_cliente')->nullable()->after('alcance_tipo');
            }

            // Distribución
            if (!Schema::hasColumn('solicitudes_servicio', 'asignar_brigada')) {
                $table->boolean('asignar_brigada')->default(false)->after('estado');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'brigada_id')) {
                $table->foreignId('brigada_id')->nullable()->after('asignar_brigada')->constrained('brigadas')->nullOnDelete();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'tecnico_id')) {
                $table->foreignId('tecnico_id')->nullable()->after('brigada_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'equipamiento_preorden')) {
                $table->json('equipamiento_preorden')->nullable()->after('comercial_id');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'materiales_preorden')) {
                $table->json('materiales_preorden')->nullable()->after('equipamiento_preorden');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'tipo_cliente')) {
                $table->string('tipo_cliente', 30)->nullable()->after('cliente_ubicacion_id'); // vip | caso_social | socio
            }

            // Instalación (idéntico a Intervención en Campo de Incidencias)
            if (!Schema::hasColumn('solicitudes_servicio', 'checklist_intervencion')) {
                $table->json('checklist_intervencion')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'materiales_usados')) {
                $table->json('materiales_usados')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'fotos_antes')) {
                $table->json('fotos_antes')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'fotos_despues')) {
                $table->json('fotos_despues')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'acta_conformidad_estado')) {
                $table->string('acta_conformidad_estado', 30)->nullable()->default('pendiente');
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'acta_conformidad_firma_nombre')) {
                $table->string('acta_conformidad_firma_nombre', 150)->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'acta_conformidad_fecha')) {
                $table->dateTime('acta_conformidad_fecha')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'acta_conformidad_notas')) {
                $table->text('acta_conformidad_notas')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'acta_conformidad_archivo')) {
                $table->string('acta_conformidad_archivo', 255)->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'resuelta_primera_visita')) {
                $table->boolean('resuelta_primera_visita')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'requiere_segunda_intervencion')) {
                $table->boolean('requiere_segunda_intervencion')->default(false);
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'escalada_nivel_3')) {
                $table->boolean('escalada_nivel_3')->default(false);
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'nivel_3_departamento')) {
                $table->string('nivel_3_departamento', 40)->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'nivel_3_notas')) {
                $table->text('nivel_3_notas')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'fecha_inicio_instalacion')) {
                $table->dateTime('fecha_inicio_instalacion')->nullable();
            }

            // Cerrado + Presupuesto Final
            if (!Schema::hasColumn('solicitudes_servicio', 'causa_raiz_definitiva')) {
                $table->text('causa_raiz_definitiva')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'solucion')) {
                $table->text('solucion')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'fecha_resolucion')) {
                $table->dateTime('fecha_resolucion')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'proximo_mantenimiento')) {
                $table->date('proximo_mantenimiento')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'observaciones_cierre_comercial')) {
                $table->text('observaciones_cierre_comercial')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'conformidad_cliente')) {
                $table->boolean('conformidad_cliente')->nullable()->default(false);
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'confirmacion_cliente_via')) {
                $table->string('confirmacion_cliente_via', 40)->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'gasto_transporte')) {
                $table->decimal('gasto_transporte', 12, 2)->nullable()->default(0);
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'gasto_almuerzo')) {
                $table->decimal('gasto_almuerzo', 12, 2)->nullable()->default(0);
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'costo_estimado')) {
                $table->decimal('costo_estimado', 12, 2)->nullable()->default(0);
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'monto_facturado')) {
                $table->decimal('monto_facturado', 12, 2)->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'detalle_gastos')) {
                $table->text('detalle_gastos')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'presupuesto_final_materiales')) {
                $table->decimal('presupuesto_final_materiales', 12, 2)->nullable()->default(0);
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'presupuesto_final')) {
                $table->decimal('presupuesto_final', 12, 2)->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'fecha_cierre')) {
                $table->dateTime('fecha_cierre')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'cerrado_por')) {
                $table->foreignId('cerrado_por')->nullable()->constrained('users')->nullOnDelete();
            }

            // Análisis Posterior y Base de Conocimiento
            if (!Schema::hasColumn('solicitudes_servicio', 'postmortem_completado')) {
                $table->boolean('postmortem_completado')->default(false);
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'es_reincidente')) {
                $table->boolean('es_reincidente')->default(false);
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'problematicas_proceso')) {
                $table->text('problematicas_proceso')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'nuevas_soluciones')) {
                $table->text('nuevas_soluciones')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'leccion_aprendida')) {
                $table->text('leccion_aprendida')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'accion_correctiva')) {
                $table->text('accion_correctiva')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'postmortem_responsable_id')) {
                $table->foreignId('postmortem_responsable_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'postmortem_fecha')) {
                $table->dateTime('postmortem_fecha')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'actualizo_base_conocimiento')) {
                $table->boolean('actualizo_base_conocimiento')->default(false);
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'kb_titulo')) {
                $table->string('kb_titulo', 255)->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'kb_procedimiento')) {
                $table->text('kb_procedimiento')->nullable();
            }
            if (!Schema::hasColumn('solicitudes_servicio', 'propuesta_mejora')) {
                $table->text('propuesta_mejora')->nullable();
            }
        });

        // Permitir cliente_id y descripcion nulos (el cliente se define en Distribución y descripcion es opcional)
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE solicitudes_servicio ALTER COLUMN cliente_id DROP NOT NULL');
            DB::statement('ALTER TABLE solicitudes_servicio ALTER COLUMN descripcion DROP NOT NULL');
            DB::statement('ALTER TABLE solicitudes_servicio DROP CONSTRAINT IF EXISTS solicitudes_estado_check');
            DB::statement("ALTER TABLE solicitudes_servicio ADD CONSTRAINT solicitudes_estado_check CHECK (estado IN ('Entrada', 'Aprobada', 'No_Aprobada', 'Asignada', 'No_Asignada', 'Instalacion', 'Cerrada', 'Analisis_Posterior', 'Pendiente_Aprobacion', 'Rechazada', 'Convertida_Proyecto'))");
            DB::statement("ALTER TABLE solicitudes_servicio ALTER COLUMN estado SET DEFAULT 'Entrada'");
        } elseif ($driver === 'mysql') {
            DB::statement('ALTER TABLE solicitudes_servicio MODIFY COLUMN cliente_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE solicitudes_servicio MODIFY COLUMN descripcion TEXT NULL');
            DB::statement("ALTER TABLE solicitudes_servicio MODIFY COLUMN estado VARCHAR(40) NOT NULL DEFAULT 'Entrada'");
        }

        // Migrar estados heredados al nuevo flujo
        DB::table('solicitudes_servicio')->where('estado', 'Pendiente_Aprobacion')->update(['estado' => 'Entrada']);
        DB::table('solicitudes_servicio')->where('estado', 'Rechazada')->update(['estado' => 'No_Aprobada']);

        // 2. Permitir que ordenes_trabajo pueda vincularse a una Solicitud (incidencia_id nullable + solicitud_servicio_id)
        if (Schema::hasTable('ordenes_trabajo')) {
            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE ordenes_trabajo ALTER COLUMN incidencia_id DROP NOT NULL');
            } elseif ($driver === 'mysql') {
                DB::statement('ALTER TABLE ordenes_trabajo MODIFY COLUMN incidencia_id BIGINT UNSIGNED NULL');
            }

            Schema::table('ordenes_trabajo', function (Blueprint $table) {
                if (!Schema::hasColumn('ordenes_trabajo', 'solicitud_servicio_id')) {
                    $table->foreignId('solicitud_servicio_id')
                        ->nullable()
                        ->after('incidencia_id')
                        ->constrained('solicitudes_servicio')
                        ->cascadeOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (Schema::hasTable('ordenes_trabajo') && Schema::hasColumn('ordenes_trabajo', 'solicitud_servicio_id')) {
            Schema::table('ordenes_trabajo', function (Blueprint $table) {
                $table->dropForeign(['solicitud_servicio_id']);
                $table->dropColumn('solicitud_servicio_id');
            });
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE solicitudes_servicio DROP CONSTRAINT IF EXISTS solicitudes_estado_check');
            DB::statement("ALTER TABLE solicitudes_servicio ADD CONSTRAINT solicitudes_estado_check CHECK (estado IN ('Pendiente_Aprobacion', 'Aprobada', 'Rechazada', 'Convertida_Proyecto'))");
        }
    }
};
