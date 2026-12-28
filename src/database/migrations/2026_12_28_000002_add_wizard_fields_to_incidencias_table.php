<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('incidencias')) {
            return;
        }

        Schema::table('incidencias', function (Blueprint $table) {
            if (!Schema::hasColumn('incidencias', 'tecnicos_convocados')) {
                $table->json('tecnicos_convocados')->nullable()->after('tecnico_id');
            }
            if (!Schema::hasColumn('incidencias', 'satisfaccion_remota_estado')) {
                $table->string('satisfaccion_remota_estado', 30)->nullable()->after('requiere_visita_campo');
            }
            if (!Schema::hasColumn('incidencias', 'satisfaccion_remota_evidencia')) {
                $table->string('satisfaccion_remota_evidencia')->nullable()->after('satisfaccion_remota_estado');
            }
            if (!Schema::hasColumn('incidencias', 'satisfaccion_remota_notas')) {
                $table->text('satisfaccion_remota_notas')->nullable()->after('satisfaccion_remota_evidencia');
            }
            if (!Schema::hasColumn('incidencias', 'requiere_segunda_intervencion')) {
                $table->boolean('requiere_segunda_intervencion')->default(false)->after('resuelta_primera_visita');
            }
            if (!Schema::hasColumn('incidencias', 'escalada_nivel_3')) {
                $table->boolean('escalada_nivel_3')->default(false)->after('requiere_segunda_intervencion');
            }
            if (!Schema::hasColumn('incidencias', 'nivel_3_departamento')) {
                $table->string('nivel_3_departamento', 60)->nullable()->after('escalada_nivel_3');
            }
            if (!Schema::hasColumn('incidencias', 'nivel_3_notas')) {
                $table->text('nivel_3_notas')->nullable()->after('nivel_3_departamento');
            }
            if (!Schema::hasColumn('incidencias', 'kb_origen_incidencia_id')) {
                $table->unsignedBigInteger('kb_origen_incidencia_id')->nullable()->index()->after('actualizo_base_conocimiento');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('incidencias')) {
            return;
        }

        Schema::table('incidencias', function (Blueprint $table) {
            $cols = [
                'tecnicos_convocados',
                'satisfaccion_remota_estado',
                'satisfaccion_remota_evidencia',
                'satisfaccion_remota_notas',
                'requiere_segunda_intervencion',
                'escalada_nivel_3',
                'nivel_3_departamento',
                'nivel_3_notas',
                'kb_origen_incidencia_id',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('incidencias', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
