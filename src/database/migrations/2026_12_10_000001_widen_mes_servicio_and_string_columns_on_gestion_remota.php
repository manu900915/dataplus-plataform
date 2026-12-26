<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pagos_gestion_remota')) {
            Schema::table('pagos_gestion_remota', function (Blueprint $table) {
                if (Schema::hasColumn('pagos_gestion_remota', 'mes_servicio')) {
                    $table->text('mes_servicio')->change();
                }
                if (Schema::hasColumn('pagos_gestion_remota', 'numero_transaccion')) {
                    $table->string('numero_transaccion', 255)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('suscripciones_gestion_remota')) {
            Schema::table('suscripciones_gestion_remota', function (Blueprint $table) {
                if (Schema::hasColumn('suscripciones_gestion_remota', 'sim_numero')) {
                    $table->string('sim_numero', 255)->nullable()->change();
                }
            });
        }
    }

    public function down(): void
    {
        // No reducir longitudes de columnas para evitar SQLSTATE[22001] sobre registros con múltiples meses.
    }
};
