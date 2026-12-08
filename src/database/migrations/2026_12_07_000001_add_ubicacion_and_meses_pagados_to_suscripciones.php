<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('suscripciones_gestion_remota')) {
            Schema::table('suscripciones_gestion_remota', function (Blueprint $table) {
                if (!Schema::hasColumn('suscripciones_gestion_remota', 'cliente_ubicacion_id')) {
                    $table->foreignId('cliente_ubicacion_id')
                        ->nullable()
                        ->after('cliente_id')
                        ->constrained('cliente_ubicaciones')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('suscripciones_gestion_remota', 'ubicacion_nombre')) {
                    $table->string('ubicacion_nombre', 255)
                        ->nullable()
                        ->after('cliente_nombre');
                }
                if (!Schema::hasColumn('suscripciones_gestion_remota', 'ubicacion_tipo')) {
                    $table->string('ubicacion_tipo', 50)
                        ->nullable()
                        ->after('ubicacion_nombre');
                }
                if (!Schema::hasColumn('suscripciones_gestion_remota', 'meses_pagados')) {
                    $table->text('meses_pagados')
                        ->nullable()
                        ->after('ultimo_mes_pagado');
                }
            });

            // Backfill de ubicaciones existentes desde servicios -> cliente_ubicaciones
            if (Schema::hasTable('servicios') && Schema::hasTable('cliente_ubicaciones')) {
                $subs = DB::table('suscripciones_gestion_remota')
                    ->whereNotNull('servicio_id')
                    ->get(['id', 'servicio_id', 'cliente_ubicacion_id', 'ubicacion_nombre', 'cliente_telefono']);

                foreach ($subs as $sub) {
                    $srv = DB::table('servicios')
                        ->where('id', $sub->servicio_id)
                        ->first(['cliente_ubicacion_id']);

                    if (!$srv || !$srv->cliente_ubicacion_id) {
                        continue;
                    }

                    $ub = DB::table('cliente_ubicaciones')
                        ->where('id', $srv->cliente_ubicacion_id)
                        ->first(['id', 'nombre', 'tipo', 'contacto_telefono']);

                    if (!$ub) {
                        continue;
                    }

                    $updates = [];
                    if (empty($sub->cliente_ubicacion_id)) {
                        $updates['cliente_ubicacion_id'] = $ub->id;
                    }
                    if (empty($sub->ubicacion_nombre) && !empty($ub->nombre)) {
                        $updates['ubicacion_nombre'] = $ub->nombre;
                    }
                    if (!empty($ub->tipo)) {
                        $updates['ubicacion_tipo'] = $ub->tipo;
                    }
                    if (empty($sub->cliente_telefono) && !empty($ub->contacto_telefono)) {
                        $updates['cliente_telefono'] = $ub->contacto_telefono;
                    }

                    if (!empty($updates)) {
                        DB::table('suscripciones_gestion_remota')
                            ->where('id', $sub->id)
                            ->update($updates);
                    }
                }
            }
        }

        if (Schema::hasTable('pagos_gestion_remota')) {
            Schema::table('pagos_gestion_remota', function (Blueprint $table) {
                if (!Schema::hasColumn('pagos_gestion_remota', 'ubicacion_nombre')) {
                    $table->string('ubicacion_nombre', 255)
                        ->nullable()
                        ->after('cliente_nombre');
                }
            });

            if (Schema::hasTable('suscripciones_gestion_remota')) {
                $pagos = DB::table('pagos_gestion_remota')
                    ->whereNull('ubicacion_nombre')
                    ->get(['id', 'suscripcion_id']);

                foreach ($pagos as $pago) {
                    if (!$pago->suscripcion_id) {
                        continue;
                    }
                    $ubName = DB::table('suscripciones_gestion_remota')
                        ->where('id', $pago->suscripcion_id)
                        ->value('ubicacion_nombre');

                    if (!empty($ubName)) {
                        DB::table('pagos_gestion_remota')
                            ->where('id', $pago->id)
                            ->update(['ubicacion_nombre' => $ubName]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pagos_gestion_remota') && Schema::hasColumn('pagos_gestion_remota', 'ubicacion_nombre')) {
            Schema::table('pagos_gestion_remota', function (Blueprint $table) {
                $table->dropColumn('ubicacion_nombre');
            });
        }

        if (Schema::hasTable('suscripciones_gestion_remota')) {
            Schema::table('suscripciones_gestion_remota', function (Blueprint $table) {
                if (Schema::hasColumn('suscripciones_gestion_remota', 'cliente_ubicacion_id')) {
                    $table->dropForeign(['cliente_ubicacion_id']);
                    $table->dropColumn('cliente_ubicacion_id');
                }
                foreach (['ubicacion_nombre', 'ubicacion_tipo', 'meses_pagados'] as $col) {
                    if (Schema::hasColumn('suscripciones_gestion_remota', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
