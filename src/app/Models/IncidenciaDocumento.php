<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidenciaDocumento extends Model
{
    use HasFactory;

    protected $table = 'incidencia_documentos';

    protected $fillable = [
        'incidencia_id',
        'tramo',
        'tipo_documento',
        'titulo',
        'resumen',
        'archivo_path',
        'obligatorio',
        'creado_por',
    ];

    protected $casts = [
        'tramo' => 'integer',
        'obligatorio' => 'boolean',
    ];

    public const TIPOS_LABELS = [
        'registro_entrada'         => 'Registro de Entrada',
        'notificacion_via_directa' => 'Notificación de Vía Directa',
        'ticket'                   => 'Ticket de Incidencia',
        'ficha_cliente'            => 'Ficha Cliente / Sede / Equipo',
        'evidencia'                => 'Evidencia Adjunta',
        'ot'                       => 'Orden de Trabajo (OT)',
        'paquete_contexto'         => 'Paquete de Contexto',
        'acuse_recibo'             => 'Acuse de Recibo Dpto.',
        'solicitud_asignacion'     => 'Solicitud de Asignación',
        'informe_diagnostico'      => 'Informe de Diagnóstico (I+D)',
        'propuesta_solucion'       => 'Propuesta de Solución',
        'ot_firmada'               => 'OT Firmada por Cliente',
        'checklist'                => 'Checklist de Intervención',
        'registro_materiales'      => 'Registro de Materiales',
        'fotos_antes'              => 'Fotos Antes',
        'fotos_despues'            => 'Fotos Después',
        'acta_conformidad'         => 'Acta de Conformidad',
        'causa_raiz_parcial'       => 'Informe Causa Raíz Parcial',
        'informe_final'            => 'Informe Final de Resolución',
        'confirmacion_cliente'     => 'Confirmación del Cliente',
        'leccion_aprendida'        => 'Ficha de Lección Aprendida',
        'kb_articulo'              => 'Base de Conocimiento (KB)',
        'propuesta_mejora'         => 'Propuesta de Mejora',
    ];

    public function incidencia(): BelongsTo
    {
        return $this->belongsTo(Incidencia::class, 'incidencia_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function getTipoLabelAttribute(): string
    {
        return static::TIPOS_LABELS[$this->tipo_documento] ?? $this->tipo_documento;
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (IncidenciaDocumento $doc) {
            if (empty($doc->creado_por)) {
                $doc->creado_por = auth()->id();
            }
        });
    }
}
