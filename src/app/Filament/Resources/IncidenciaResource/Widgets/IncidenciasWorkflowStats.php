<?php

namespace App\Filament\Resources\IncidenciaResource\Widgets;

use App\Models\Incidencia;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class IncidenciasWorkflowStats extends BaseWidget
{
    protected function getStats(): array
    {
        try {
            $total = Incidencia::count();
            $abiertas = Incidencia::whereNotIn('estado', ['Cerrada', 'Cancelada'])->count();
            $viaDirectaCount = Incidencia::where('canal_entrada', 'via_directa_dueno')->count();
            $pendientesFormalizar = Incidencia::where('estado', 'Registro_Diferido')
                ->whereNull('formalizado_en_cg_at')
                ->count();
            $vencidasFormalizar = Incidencia::where('estado', 'Registro_Diferido')
                ->whereNull('formalizado_en_cg_at')
                ->whereNotNull('limite_formalizacion_at')
                ->where('limite_formalizacion_at', '<', now())
                ->count();

            $pctViaDirecta = $total > 0 ? round(($viaDirectaCount / $total) * 100, 1) : 0;
            $pctFormal = $total > 0 ? round(100 - $pctViaDirecta, 1) : 100;

            $resueltasConSla = Incidencia::whereNotNull('fecha_resolucion')
                ->whereNotNull('fecha_limite')
                ->get(['fecha_resolucion', 'fecha_limite']);
            $cumplieronSla = $resueltasConSla->filter(fn ($i) => $i->fecha_resolucion->lte($i->fecha_limite))->count();
            $tasaSla = $resueltasConSla->count() > 0 ? round(($cumplieronSla / $resueltasConSla->count()) * 100, 1) : 100;

            $reincidentes = Incidencia::where('es_reincidente', true)->count();
            $postmortemPend = Incidencia::where('estado', 'Cerrada')
                ->where('postmortem_completado', false)
                ->count();

            return [
                Stat::make('Incidencias Activas', (string) $abiertas)
                    ->description("{$total} totales registradas")
                    ->descriptionIcon('heroicon-m-ticket')
                    ->color($abiertas > 0 ? 'info' : 'success'),

                Stat::make('Vía Directa vs. Formal', "{$pctViaDirecta}% / {$pctFormal}%")
                    ->description("{$viaDirectaCount} por vía directa del dueño")
                    ->descriptionIcon('heroicon-m-arrows-right-left')
                    ->color($pctViaDirecta > 30 ? 'danger' : ($pctViaDirecta > 15 ? 'warning' : 'success')),

                Stat::make('Por Formalizar (≤24h)', (string) $pendientesFormalizar)
                    ->description($vencidasFormalizar > 0 ? "¡{$vencidasFormalizar} vencida(s) >24h!" : 'Regla de oro Centro de Gestión')
                    ->descriptionIcon('heroicon-m-clock')
                    ->color($vencidasFormalizar > 0 ? 'danger' : ($pendientesFormalizar > 0 ? 'warning' : 'success')),

                Stat::make('Cumplimiento SLA', "{$tasaSla}%")
                    ->description("{$cumplieronSla}/{$resueltasConSla->count()} en plazo (P1:1h · P2:4h · P3:24h · P4:72h)")
                    ->descriptionIcon('heroicon-m-check-badge')
                    ->color($tasaSla >= 90 ? 'success' : ($tasaSla >= 75 ? 'warning' : 'danger')),

                Stat::make('Reincidencias / Post-Incidente', "{$reincidentes} / {$postmortemPend}")
                    ->description('Reincidentes · Cerradas sin análisis')
                    ->descriptionIcon('heroicon-m-light-bulb')
                    ->color($reincidentes > 0 ? 'warning' : 'gray'),
            ];
        } catch (\Throwable $e) {
            return [
                Stat::make('Incidencias', '—')
                    ->description('Ejecuta migraciones para habilitar métricas')
                    ->color('gray'),
            ];
        }
    }
}
