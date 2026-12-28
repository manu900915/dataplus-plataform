<?php

namespace App\Filament\Resources\IncidenciaResource\Pages;

use App\Filament\Resources\IncidenciaResource;
use App\Models\Incidencia;
use App\Services\IncidenciaNotificationService;
use App\Support\IncidenciaAccess;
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
                ->visible(fn () => IncidenciaAccess::canCrear(auth()->user()))
                ->url(IncidenciaResource::getUrl('create')),
        ];
    }

    public function getPuedeCambiarEstadoProperty(): bool
    {
        return IncidenciaAccess::isSupervisorOrAdmin(auth()->user());
    }

    public function getRolClaveProperty(): string
    {
        return IncidenciaAccess::roleKey(auth()->user());
    }

    /**
     * Permite que un Técnico/Especialista solicite asignación de una incidencia sin asignar y notifica a supervisores y comercial.
     */
    public function pedirAsignacion(int $incidenciaId): void
    {
        $user = auth()->user();
        $incidencia = Incidencia::find($incidenciaId);

        if (!$user || !$incidencia || !IncidenciaAccess::canPedirAsignacion($user, $incidencia)) {
            Notification::make()
                ->title('Acción no disponible')
                ->body('No puedes solicitar asignación para esta incidencia en este momento.')
                ->danger()
                ->send();
            return;
        }

        $incidencia->registrarDocumento(
            1,
            'solicitud_asignacion',
            "Solicitud de asignación de {$user->name}",
            "El técnico/especialista {$user->name} solicitó que se le asigne la incidencia {$incidencia->codigo} desde el Kanban.",
            null,
            false
        );

        IncidenciaNotificationService::notificarSolicitudAsignacion($incidencia, $user);

        Notification::make()
            ->title('Solicitud enviada')
            ->body("Se notificó al supervisor y al comercial sobre {$incidencia->codigo}.")
            ->success()
            ->send();
    }

    /**
     * Permite que un Supervisor/Admin tome una incidencia sin asignar y dispara notificación.
     */
    public function tomarIncidencia(int $incidenciaId): void
    {
        $user = auth()->user();
        $incidencia = Incidencia::find($incidenciaId);

        if (!$user || !$incidencia || !IncidenciaAccess::canTomar($user, $incidencia)) {
            Notification::make()
                ->title('Acción no disponible')
                ->body('No puedes tomar esta incidencia en este momento.')
                ->danger()
                ->send();
            return;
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
            "El especialista {$user->name} aceptó la incidencia {$incidencia->codigo} desde el Kanban.",
            null,
            false
        );

        IncidenciaNotificationService::notificarIncidenciaTomada($incidencia, $user);

        Notification::make()
            ->title("Tomaste {$incidencia->codigo}")
            ->body('Se notificó al supervisor y al creador.')
            ->success()
            ->send();
    }

    /**
     * Cambia el estado de una incidencia desde el tablero Kanban validando el privilegio según el rol.
     */
    public function moverIncidencia(int $incidenciaId, string $nuevoEstado): void
    {
        if (!array_key_exists($nuevoEstado, Incidencia::ESTADO_LABELS)) {
            Notification::make()
                ->title('Estado inválido')
                ->body('El estado seleccionado no existe en el flujo.')
                ->danger()
                ->send();
            return;
        }

        $incidencia = Incidencia::with('ordenesTrabajo')->find($incidenciaId);
        if (!$incidencia) {
            return;
        }

        if (!IncidenciaAccess::canCambiarEstado(auth()->user(), $incidencia, $nuevoEstado)) {
            Notification::make()
                ->title('Permiso denegado')
                ->body('Tu rol no puede mover esta incidencia a ese estado.')
                ->danger()
                ->send();
            return;
        }

        $estadoAnterior = $incidencia->estado;
        if ($estadoAnterior === $nuevoEstado) {
            return;
        }

        $updates = ['estado' => $nuevoEstado];

        if ($nuevoEstado === 'Pendiente') {
            $updates = array_merge($updates, Incidencia::camposResetSinAsignar());
            if (!$incidencia->formalizado_en_cg_at) {
                $updates['formalizado_en_cg_at'] = now();
                $updates['formalizado_por'] = auth()->id();
            }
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
            $updates['cerrado_por'] = auth()->id();
        }

        $incidencia->update($updates);

        $etiquetaAnt = Incidencia::ESTADO_LABELS[$estadoAnterior] ?? $estadoAnterior;
        $etiquetaNueva = Incidencia::ESTADO_LABELS[$nuevoEstado] ?? $nuevoEstado;
        $usuario = auth()->user()?->name ?? 'Usuario';
        $detalleExtra = $nuevoEstado === 'Pendiente'
            ? ' · Se limpiaron los datos de distribución y SLA.'
            : '';

        $incidencia->registrarDocumento(
            $incidencia->tramo_actual,
            'ticket',
            "Cambio de estado en Kanban",
            "{$etiquetaAnt} → {$etiquetaNueva} · Por: {$usuario}{$detalleExtra}",
            null,
            false
        );

        Notification::make()
            ->title("{$incidencia->codigo} actualizada")
            ->body("Nuevo estado: {$etiquetaNueva}{$detalleExtra}")
            ->success()
            ->send();
    }

    protected function getBaseQuery(): Builder
    {
        $query = Incidencia::query()
            ->with(['cliente', 'ubicacion', 'tecnico', 'ordenesTrabajo', 'documentos']);

        $query = IncidenciaAccess::scopeQueryForUser($query, auth()->user());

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
                'title' => 'Vía Directa',
                'subtitle' => 'Por formalizar ≤24 h',
                'color' => '#f59e0b',
                'items' => $items->where('estado', 'Registro_Diferido')->values(),
            ],
            [
                'key' => 'Pendiente',
                'target_estado' => 'Pendiente',
                'title' => 'Sin Asignar',
                'subtitle' => 'Sin distribución ni SLA',
                'color' => '#94a3b8',
                'items' => $items->where('estado', 'Pendiente')->values(),
            ],
            [
                'key' => 'Asignada',
                'target_estado' => 'Asignada',
                'title' => 'Asignada',
                'subtitle' => 'En espera de diagnóstico',
                'color' => '#38bdf8',
                'items' => $items->where('estado', 'Asignada')->values(),
            ],
            [
                'key' => 'En_Diagnostico',
                'target_estado' => 'En_Diagnostico',
                'title' => 'Diagnóstico Técnico',
                'subtitle' => 'Análisis remoto / plan',
                'color' => '#818cf8',
                'items' => $items->where('estado', 'En_Diagnostico')->values(),
            ],
            [
                'key' => 'En_Progreso',
                'target_estado' => 'En_Progreso',
                'title' => 'Intervención en Campo',
                'subtitle' => 'En sitio / reprogramada',
                'color' => '#2dd4bf',
                'items' => $items->whereIn('estado', ['En_Progreso', 'En_Espera'])->values(),
            ],
            [
                'key' => 'Resuelta',
                'target_estado' => 'Resuelta',
                'title' => 'Cierre',
                'subtitle' => 'Culminada / VºBº supervisor',
                'color' => '#22d3ee',
                'items' => $items->whereIn('estado', ['Resuelta', 'Revisada_Supervisor'])->values(),
            ],
        ];

        if ($this->mostrarCerradas) {
            $columns[] = [
                'key' => 'Cerrada',
                'target_estado' => 'Cerrada',
                'title' => 'Cerradas',
                'subtitle' => 'Análisis Post-Incidente',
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
