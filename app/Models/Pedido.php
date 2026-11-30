<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'producto',
        'monto',
        'detalles',
        'estado',
        'estado_pago',
        'metodo_pago',
        'fecha_pago',
        'referencia_pago',
        'confirmacion_pago',
        'observaciones',
    ];

    /**
     * Relación inversa con el usuario propietario.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function detallesPedido(): HasMany
    {
        return $this->hasMany(PedidoDetalle::class);
    }
}