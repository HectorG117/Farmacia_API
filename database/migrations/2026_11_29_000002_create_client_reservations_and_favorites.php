<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apartados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->unsignedInteger('cantidad');
            $table->dateTime('fecha_limite');
            $table->string('estado', 30)->default('Pendiente');
            $table->timestamps();
            $table->index(['producto_id', 'estado', 'fecha_limite']);
            $table->index(['user_id', 'estado']);
        });

        Schema::create('reservaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('medico_id');
            $table->date('fecha');
            $table->time('hora');
            $table->string('estado', 30)->default('Pendiente');
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->foreign('medico_id')->references('id_medico')->on('medicos')->restrictOnDelete();
            $table->index(['medico_id', 'fecha', 'hora', 'estado']);
            $table->index(['user_id', 'estado']);
        });

        Schema::create('favoritos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->string('origen', 20)->default('manual');
            $table->timestamps();
            $table->unique(['user_id', 'producto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favoritos');
        Schema::dropIfExists('reservaciones');
        Schema::dropIfExists('apartados');
    }
};
