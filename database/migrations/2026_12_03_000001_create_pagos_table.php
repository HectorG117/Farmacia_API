<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pedido_id')->nullable()->constrained('pedidos')->nullOnDelete();
            $table->string('numero_serie', 60)->unique();
            $table->string('metodo_pago', 40);
            $table->date('fecha_pago');
            $table->time('hora_pago');
            $table->decimal('monto', 12, 2);
            $table->string('estado', 30)->default('PENDIENTE');
            $table->string('referencia_pasarela', 120)->nullable();
            $table->text('respuesta_pasarela')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'estado']);
            $table->index('pedido_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
