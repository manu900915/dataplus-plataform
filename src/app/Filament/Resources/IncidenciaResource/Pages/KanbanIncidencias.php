<?php

namespace App\Filament\Resources\IncidenciaResource\Pages;

use App\Filament\Resources\IncidenciaResource;
use App\Models\Incidencia;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Builder;

class KanbanIncidencias extends Page
{
    protected static string $resource = IncidenciaResource::class;

    protected static string $view = 'filament.resources.incidencia-resource.pages.kanban-incidencias';

    protected static ?string $title = 'Seguimiento de Incidencias (Kanban)';

    protected static ?string $navigationIcon = 'heroicon-o-view-columns';

    protected static ?string $navigationLabel = 'Kanban Incidencias';

    public string $busqueda = '';
    public string $filtroPrioridad = 'todas';
    public string $filtroServicio = 'todos';
    public bool $mostrarCerradas = true;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('vista_tabla')
                ->label('Vista Tabla')
                ->icon('heroicon-m-table-cells')
                ->color('gray')
                ->url(IncidenciaResource::getUrl('index')),

            Action::make('nuevo_ticket')
                ->label('Nuevo Ticket Formal')
                ->icon('heroicon-m-plus')
                ->color('primary')
                ->url(IncidenciaResource::getUrl('create')),
        ];
    }

    public function getPuedeCambiarEstadoProperty(): bool
    {
        return IncidenciaResource::canCambiarEstado();
    }

    /**
     * Cambia el estado de una incidencia desde el tablero Kanban (drag & drop o selector).
     * Solo Supervisor, Comercial o Administrador tienen privilegio para ejecutarlo.
     */
    public function moverIncidencia(int $incidenciaId, string $nuevoEstado): void
    {
        if (!IncidenciaResource::canCambiarEstado()) {
            Notification::make()
                ->title('Permiso denegado')
                ->body('Solo los roles Supervisor, Comercial o Administrador pueden cambiar el estado de una incidencia.')
                ->danger()
                ->send();
            return;
        }

        if (!array_key_exists($nuevoEstado, Incidencia::ESTADO_LABELS)) {
            Notification::make()
                ->title('Estado inválido')
                ->body('El estado seleccionado no existe en el flujo.')
                ->danger()
                ->send();
            return;
        }

        $incidencia = Incidencia::find($incidenciaId);
        if (!$incidencia) {
            return;
        }

        $estadoAnterior = $incidencia->estado;
        if ($estadoAnterior === $nuevoEstado) {
            return;
        }

        $updates = ['estado' => $nuevoEstado];

        if ($nuevoEstado === 'Pendiente' && !$incidencia->formalizado_en_cg_at) {
            $updates['formalizado_en_cg_at'] = now();
            $updates['formalizado_por'] = auth()->id();
        }
        if ($nuevoEstado === 'Asignada' && !$incidencia->fecha_asignacion) {
            $updates['fecha_asignacion'] = now();
        }
        if ($nuevoEstado === 'Resuelta' && !$incidencia->fecha_resolucion) {
            $updates['fecha_resolucion'] = now();
        }
        if ($nuevoEstado === 'Revisada_Supervisor' && !$incidencia->fecha_revision_supervisor) {
            $updates['fecha_revision_supervisor'] = now();
            $updates['revisado_por'] = auth()->id();
        }
        if ($nuevoEstado === 'Cerrada' && !$incidencia->fecha_cierre) {
            $updates['fecha_cierre'] = now();
        }

        $incidencia->update($updates);

        $etiquetaAnt = Incidencia::ESTADO_LABELS[$estadoAnterior] ?? $estadoAnterior;
        $etiquetaNueva = Incidencia::ESTADO_LABELS[$nuevoEstado] ?? $nuevoEstado;
        $usuario = auth()->user()?->name ?? 'Usuario';

        $incidencia->registrarDocumento(
            $incidencia->tramo_actual,
            'ticket',
            "Cambio de estado en Kanban",
            "{$etiquetaAnt} → {$etiquetaNueva} · Por: {$usuario}",
            null,
            false
        );

        Notification::make()
            ->title("{$incidencia->codigo} actualizada")
            ->body("Nuevo estado: {$etiquetaNueva}")
            ->success()
            ->send();
    }

    protected function getBaseQuery(): Builder
    {
        $query = Incidencia::query()
            ->with(['cliente', 'ubicacion', 'tecnico', 'ordenesTrabajo', 'documentos']);

        $term = trim($this->busqueda);
        if ($term !== '') {
            $query->where(function (Builder $q) use ($term) {
                $like = '%' . $term . '%';
                $q->where('codigo', 'like', $like)
                    ->orWhere('titulo', 'like', $like)
                    ->orWhereHas('cliente', fn (Builder $c) => $c->where('nombre', 'like', $like))
                    ->orWhereHas('ubicacion', fn (Builder $u) => $u->where('nombre', 'like', $like));
            });
        }

        if ($this->filtroPrioridad !== 'todas') {
            $query->where('prioridad', $this->filtroPrioridad);
        }

        if ($this->filtroServicio !== 'todos') {
            $query->where('tipo', $this->filtroServicio);
        }

        return $query;
    }

    public function getColumns(): array
    {
        $items = $this->getBaseQuery()
            ->orderByDesc('updated_at')
            ->get();

        $columns = [
            [
                'key' => 'Registro_Diferido',
                'target_estado' => 'Registro_Diferido',
                'title' => '0 · Vía Directa',
                'subtitle' => 'Por formalizar ≤24 h',
                'color' => '#f59e0b',
                'items' => $items->where('estado', 'Registro_Diferido')->values(),
            ],
            [
                'key' => 'Pendiente',
                'target_estado' => 'Pendiente',
                'title' => '1 · Triaje CG',
                'subtitle' => 'Clasificación y SLA',
                'color' => '#94a3b8',
                'items' => $items->where('estado', 'Pendiente')->values(),
            ],
            [
                'key' => 'Asignada',
                'target_estado' => 'Asignada',
                'title' => '2 · Distribución / OT',
                'subtitle' => 'OT emitida al dpto.',
                'color' => '#38bdf8',
                'items' => $items->where('estado', 'Asignada')->values(),
            ],
            [
                'key' => 'En_Diagnostico',
                'target_estado' => 'En_Diagnostico',
                'title' => '3 · Diagnóstico I+D',
                'subtitle' => 'Análisis remoto / logs',
                'color' => '#818cf8',
                'items' => $items->where('estado', 'En_Diagnostico')->values(),
            ],
            [
                'key' => 'En_Progreso',
                'target_estado' => 'En_Progreso',
                'title' => '4 · Campo / Espera',
                'subtitle' => 'Intervención o reprog.',
                'color' => '#2dd4bf',
                'items' => $items->whereIn('estado', ['En_Progreso', 'En_Espera'])->values(),
            ],
            [
                'key' => 'Resuelta',
                'target_estado' => 'Resuelta',
                'title' => '5 · VºBº / Cierre',
                'subtitle' => 'Resuelta / Revisada',
                'color' => '#22d3ee',
                'items' => $items->whereIn('estado', ['Resuelta', 'Revisada_Supervisor'])->values(),
            ],
        ];

        if ($this->mostrarCerradas) {
            $columns[] = [
                'key' => 'Cerrada',
                'target_estado' => 'Cerrada',
                'title' => '6 · Cerrada / Cancel.',
                'subtitle' => 'Finalizadas y KB',
                'color' => '#10b981',
                'items' => $items->whereIn('estado', ['Cerrada', 'Cancelada'])->values(),
            ];
        }

        return $columns;
    }

    public function getEstadosOptions(): array
    {
        return Incidencia::ESTADO_LABELS;
    }
}
