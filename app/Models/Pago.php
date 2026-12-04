<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    use HasFactory;

    public const ESTADO_PENDIENTE = 'PENDIENTE';
    public const ESTADO_PROCESANDO = 'PROCESANDO';
    public const ESTADO_APROBADO = 'APROBADO';
    public const ESTADO_RECHAZADO = 'RECHAZADO';
    public const ESTADO_CANCELADO = 'CANCELADO';
    public const ESTADO_REEMBOLSADO = 'REEMBOLSADO';

    protected $table = 'pagos';

    protected $fillable = [
        'user_id',
        'pedido_id',
        'numero_serie',
        'metodo_pago',
        'fecha_pago',
        'hora_pago',
        'monto',
        'estado',
        'referencia_pasarela',
        'respuesta_pasarela',
    ];

    protected function casts(): array
    {
        return [
            'fecha_pago' => 'date',
            'monto' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
}
