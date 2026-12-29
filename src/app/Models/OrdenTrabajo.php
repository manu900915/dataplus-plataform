<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrdenTrabajo extends Model
{
    use HasFactory;

    protected $table = 'ordenes_trabajo';

    protected $fillable = [
        'numero_ot',
        'incidencia_id',
        'solicitud_servicio_id',
        'tipo_ot',
        'departamento_destino',
        'especialista_id',
        'brigada_id',
        'alcance',
        'sla_objetivo_at',
        'ventana_horaria',
        'contacto_sitio',
        'telefono_sitio',
        'contexto_equipo',
        'estado_ot',
        'acuse_recibo_at',
        'acuse_recibo_por',
        'hora_inicio_visita',
        'hora_fin_visita',
        'firmada_cliente',
        'firma_cliente_nombre',
        'ot_firmada_archivo',
        'resuelta_primera_visita',
        'causa_raiz_parcial',
        'plan_accion',
        'motivo_reprogramacion',
        'es_retroactiva',
        'creado_por',
    ];

    protected $casts = [
        'sla_objetivo_at' => 'datetime',
        'acuse_recibo_at' => 'datetime',
        'hora_inicio_visita' => 'datetime',
        'hora_fin_visita' => 'datetime',
        'firmada_cliente' => 'boolean',
        'resuelta_primera_visita' => 'boolean',
        'es_retroactiva' => 'boolean',
    ];

    public function incidencia(): BelongsTo
    {
        return $this->belongsTo(Incidencia::class, 'incidencia_id');
    }

    public function solicitudServicio(): BelongsTo
    {
        return $this->belongsTo(SolicitudServicio::class, 'solicitud_servicio_id');
    }

    public function especialista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'especialista_id');
    }

    public function brigada(): BelongsTo
    {
        return $this->belongsTo(Brigada::class, 'brigada_id');
    }

    public function receptor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acuse_recibo_por');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function estaAcusada(): bool
    {
        return !empty($this->acuse_recibo_at)
            || in_array($this->estado_ot, ['acusada', 'en_ejecucion', 'completada', 'reprogramada'], true);
    }

    public static function generarNumeroOt(): string
    {
        $year = now()->year;
        $next = static::whereYear('created_at', $year)->count() + 1;
        $numero = "OT-{$year}-" . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        while (static::where('numero_ot', $numero)->exists()) {
            $next++;
            $numero = "OT-{$year}-" . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        }
        return $numero;
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (OrdenTrabajo $ot) {
            if (empty($ot->numero_ot)) {
                $ot->numero_ot = static::generarNumeroOt();
            }
            if (empty($ot->creado_por)) {
                $ot->creado_por = auth()->id();
            }
        });
    }
}
