<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('programacion_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programacion_id')->constrained('programaciones')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('turno', 20);
            $table->foreignId('zona_id')->constrained('zonas')->restrictOnDelete();
            $table->foreignId('vehiculo_id')->constrained('vehiculos')->restrictOnDelete();
            $table->foreignId('conductor_id')->constrained('personals')->restrictOnDelete();
            $table->string('estado', 20)->default('Programado');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['fecha', 'turno']);
            $table->index(['conductor_id', 'fecha']);
            $table->index(['vehiculo_id', 'fecha']);
        });

        Schema::create('programacion_detalle_ayudante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programacion_detalle_id')->constrained('programacion_detalles')->cascadeOnDelete();
            $table->foreignId('personal_id')->constrained('personals')->restrictOnDelete();
            $table->unique(['programacion_detalle_id', 'personal_id'], 'prog_det_ayu_unique');
        });

        Schema::create('programacion_detalle_cambios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programacion_detalle_id')->constrained('programacion_detalles')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo', 30);
            $table->string('origen', 20)->default('individual');
            $table->string('valor_anterior');
            $table->string('valor_nuevo');
            $table->text('motivo');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('programacion_detalle_cambios');
        Schema::dropIfExists('programacion_detalle_ayudante');
        Schema::dropIfExists('programacion_detalles');
    }
};
