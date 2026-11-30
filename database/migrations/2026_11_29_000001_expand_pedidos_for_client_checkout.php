<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('estado_pago', 30)->default('pendiente')->after('estado');
            $table->string('metodo_pago')->nullable()->after('estado_pago');
            $table->dateTime('fecha_pago')->nullable()->after('metodo_pago');
            $table->string('referencia_pago')->nullable()->after('fecha_pago');
            $table->string('confirmacion_pago')->nullable()->after('referencia_pago');
            $table->text('observaciones')->nullable()->after('confirmacion_pago');
        });

        Schema::create('pedido_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->foreignId('producto_id')->nullable()->constrained('productos')->nullOnDelete();
            $table->string('producto');
            $table->unsignedInteger('cantidad');
            $table->decimal('precio', 10, 2);
            $table->decimal('importe', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedido_detalles');

        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn([
                'estado_pago',
                'metodo_pago',
                'fecha_pago',
                'referencia_pago',
                'confirmacion_pago',
                'observaciones',
            ]);
        });
    }
};
