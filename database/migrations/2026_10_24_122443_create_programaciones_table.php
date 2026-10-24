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
        Schema::create('programaciones', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->nullable()->unique();
            $table->foreignId('grupo_personal_id')->nullable()->constrained('grupos_personal')->nullOnDelete();
            $table->string('grupo_nombre', 120);
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->string('turno', 20);
            $table->foreignId('zona_id')->constrained('zonas')->restrictOnDelete();
            $table->foreignId('vehiculo_id')->constrained('vehiculos')->restrictOnDelete();
            $table->foreignId('conductor_id')->constrained('personals')->restrictOnDelete();
            $table->json('dias');
            $table->string('estado', 20)->default('Programada');
            $table->timestamps();
        });

        Schema::create('programacion_ayudante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programacion_id')->constrained('programaciones')->cascadeOnDelete();
            $table->foreignId('personal_id')->constrained('personals')->restrictOnDelete();
            $table->unique(['programacion_id', 'personal_id']);
        });

        Schema::create('programacion_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programacion_id')->constrained('programaciones')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('accion', 30);
            $table->text('detalle')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('programacion_historial');
        Schema::dropIfExists('programacion_ayudante');
        Schema::dropIfExists('programaciones');
    }
};
