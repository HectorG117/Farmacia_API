<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Apartado extends Model
{
    protected $fillable = [
        'user_id',
        'producto_id',
        'cantidad',
        'fecha_limite',
        'estado',
    ];

    protected $casts = [
        'fecha_limite' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
